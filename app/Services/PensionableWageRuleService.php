<?php

namespace App\Services;

use App\Models\ActuarialStudy;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\PensionableWageRule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PensionableWageRuleService
{
    /**
     * استرجاع القاعدة اللائحية السارية لوعاء الأجر في تاريخ محدد
     */
    public function ruleAsOf(Carbon|\DateTimeInterface|string|null $date = null): PensionableWageRule
    {
        $d = $date ? Carbon::parse($date)->format('Y-m-d') : date('Y-m-d');

        $rule = PensionableWageRule::effectiveAsOf($d)->first();

        if ($rule) {
            return $rule;
        }

        // إذا لم توجد قاعدة مسجلة في قاعدة البيانات، إنشاء أو استرجاع القاعدة التأسيسية الافتراضية للقرار 548
        return $this->getOrCreateFallbackRule($d);
    }

    /**
     * احتساب وعاء الأجر التأميني المعتمد للعضو وفق القاعدة السارية
     *
     * @return array{
     *     wage: float,
     *     raw_calculated_wage: float,
     *     rule_id: int|null,
     *     rule_code: string,
     *     rule_name: string,
     *     calculation_method: string,
     *     method_label: string,
     *     effective_from: string|null,
     *     decision_number: string|null,
     *     cap_applied: bool,
     *     cap_amount: float|null,
     *     min_applied: bool,
     *     min_amount: float|null,
     *     breakdown: array,
     *     formula_explanation: string
     * }
     */
    public function resolvePensionableWage(
        Member $member,
        Carbon $settlementDate,
        ?ActuarialStudy $study = null,
        ?PensionableWageRule $explicitRule = null,
        ?Carbon $approvalDate = null
    ): array {
        $rule = $explicitRule ?: $this->ruleAsOf($settlementDate);
        $method = $rule->calculation_method;

        $rawCalculatedWage = 0.0;
        $breakdown = [];
        $explanation = '';

        switch ($method) {
            case 'average_months':
                $monthsCount = max(1, (int) ($rule->months_count ?: 24));
                $result = $this->calculateAverageMonthsWage($member, $settlementDate, $monthsCount, $approvalDate);
                $rawCalculatedWage = $result['average'];
                $breakdown = $result['breakdown'];
                $explanation = "متوسط الأجور لآخر ({$monthsCount}) شهراً من تاريخ التسوية ({$settlementDate->format('Y-m-d')})";
                break;

            case 'average_years':
                $yearsCount = max(1, (int) ($rule->years_count ?: 2));
                $result = $this->calculateAverageYearsWage($member, $settlementDate, $yearsCount, $approvalDate);
                $rawCalculatedWage = $result['average'];
                $breakdown = $result['breakdown'];
                $explanation = "متوسط الأجور لآخر ({$yearsCount}) سنوات من تاريخ التسوية";
                break;

            case 'actuarial_study_escalated':
                $result = $this->calculateActuarialStudyWage($member, $settlementDate, $study, $approvalDate);
                $rawCalculatedWage = $result['salary'];
                $breakdown = $result['breakdown'];
                $explanation = $result['source'];
                break;

            case 'highest_historical':
                $result = $this->calculateHighestHistoricalWage($member, $settlementDate, $approvalDate);
                $rawCalculatedWage = $result['highest'];
                $breakdown = $result['breakdown'];
                $explanation = "أعلى أجر تاريخي مسجل للعضو حتى تاريخ التسوية";
                break;

            case 'latest_effective':
            default:
                $salaryDetails = $member->activeSalaryDetailsAsOf($settlementDate, $approvalDate);
                $activeSalary = (float) ($salaryDetails['salary'] ?? 0);
                if ($activeSalary <= 0) {
                    $activeSalary = (float) ($member->basic_salary ?? 0);
                }
                $rawCalculatedWage = $activeSalary;
                $breakdown = [
                    'active_salary' => $activeSalary,
                    'reference_date' => $settlementDate->format('Y-m-d'),
                    'approval_limit' => $approvalDate?->format('Y-m-d'),
                    'salary_details' => $salaryDetails,
                ];
                $title = $salaryDetails['title'] ?? "الأجر الوظيفي الساري في تاريخ التسوية ({$settlementDate->format('Y-m-d')})";
                $explanation = $title;
                if (! empty($salaryDetails['decision_number'])) {
                    $explanation .= " - قرار ({$salaryDetails['decision_number']})";
                }
                if (! empty($salaryDetails['approval_date'])) {
                    $explanation .= " [اعتماد: {$salaryDetails['approval_date']}]";
                }
                break;
        }

        // تطبيق ضوابط السقف والحد الأدنى الاكتواري إن وجدت
        $finalWage = $rawCalculatedWage;
        $capApplied = false;
        $minApplied = false;

        if ($rule->cap_amount !== null && (float) $rule->cap_amount > 0) {
            $cap = (float) $rule->cap_amount;
            if ($finalWage > $cap) {
                $finalWage = $cap;
                $capApplied = true;
                $explanation .= " - تم تطبيق سقف الأجر المعتمد ({$cap} ج.م)";
            }
        }

        if ($rule->min_amount !== null && (float) $rule->min_amount > 0) {
            $min = (float) $rule->min_amount;
            if ($finalWage < $min && $finalWage > 0) {
                $finalWage = $min;
                $minApplied = true;
                $explanation .= " - تم تطبيق الحد الأدنى للأجر المعتمد ({$min} ج.م)";
            }
        }

        $finalWage = round($finalWage, 2);

        return [
            'wage' => $finalWage,
            'raw_calculated_wage' => round($rawCalculatedWage, 2),
            'rule_id' => $rule->id,
            'rule_code' => $rule->code,
            'rule_name' => $rule->name,
            'calculation_method' => $rule->calculation_method,
            'method_label' => $rule->method_label,
            'effective_from' => $rule->effective_from?->format('Y-m-d'),
            'decision_number' => $rule->decision_number,
            'cap_applied' => $capApplied,
            'cap_amount' => $rule->cap_amount ? (float) $rule->cap_amount : null,
            'min_applied' => $minApplied,
            'min_amount' => $rule->min_amount ? (float) $rule->min_amount : null,
            'breakdown' => $breakdown,
            'formula_explanation' => $explanation,
        ];
    }

    /**
     * احتساب متوسط أجر آخر (N) شهراً بدقة متناهية
     */
    protected function calculateAverageMonthsWage(Member $member, Carbon $settlementDate, int $monthsCount, ?Carbon $approvalDate = null): array
    {
        $breakdown = [];
        $totalSum = '0.0000';
        $currentMonth = $settlementDate->copy()->startOfMonth();

        for ($i = 0; $i < $monthsCount; $i++) {
            $monthDate = $currentMonth->copy()->subMonths($i);
            $monthStr = $monthDate->format('Y-m');

            // 1. فحص إذا كان هناك اشتراك شهري مسجل فيه الأجر الفعلي
            $subSalary = DB::table('monthly_subscriptions')
                ->where('member_id', $member->id)
                ->where('year', $monthDate->year)
                ->where('month', $monthDate->month)
                ->value('basic_salary');

            if ($subSalary && (float) $subSalary > 0) {
                $wage = (float) $subSalary;
                $source = 'اشتراك شهري مسجل';
            } else {
                // 2. فحص الأجر الساري في ذلك الشهر من جدول الأجور
                $wage = $member->activeSalaryAsOf($monthDate->endOfMonth(), $approvalDate);
                if ($wage <= 0) {
                    $wage = (float) ($member->basic_salary ?? 0);
                }
                $source = 'الأجر الساري في الشهر';
            }

            $totalSum = bcadd($totalSum, (string) $wage, 4);

            $breakdown[] = [
                'month' => $monthStr,
                'wage' => $wage,
                'source' => $source,
            ];
        }

        $averageStr = bcdiv($totalSum, (string) $monthsCount, 4);
        $average = round((float) $averageStr, 2);

        return [
            'average' => $average,
            'total_sum' => (float) $totalSum,
            'months_count' => $monthsCount,
            'breakdown' => array_reverse($breakdown), // عرض بالترتيب الزمني التصاعدي
        ];
    }

    /**
     * احتساب متوسط أجر آخر (N) سنوات
     */
    protected function calculateAverageYearsWage(Member $member, Carbon $settlementDate, int $yearsCount, ?Carbon $approvalDate = null): array
    {
        $breakdown = [];
        $totalSum = '0.0000';

        for ($i = 0; $i < $yearsCount; $i++) {
            $yearDate = $settlementDate->copy()->subYears($i);
            $year = $yearDate->year;

            // أجر نهاية تلك السنة
            $yearEndWage = $member->activeSalaryAsOf($yearDate->copy()->endOfYear(), $approvalDate);
            if ($yearEndWage <= 0) {
                $yearEndWage = (float) ($member->basic_salary ?? 0);
            }

            $totalSum = bcadd($totalSum, (string) $yearEndWage, 4);

            $breakdown[] = [
                'year' => $year,
                'wage' => $yearEndWage,
                'source' => "أجر نهاية عام {$year}",
            ];
        }

        $averageStr = bcdiv($totalSum, (string) $yearsCount, 4);
        $average = round((float) $averageStr, 2);

        return [
            'average' => $average,
            'total_sum' => (float) $totalSum,
            'years_count' => $yearsCount,
            'breakdown' => array_reverse($breakdown),
        ];
    }

    /**
     * احتساب الأجر وفق الدراسة الاكتوارية والتصعيد السنوي المركب
     */
    protected function calculateActuarialStudyWage(Member $member, Carbon $settlementDate, ?ActuarialStudy $study, ?Carbon $approvalDate = null): array
    {
        if (! $study || ! $study->reference_salary_date) {
            $salDetails = $member->activeSalaryDetailsAsOf($settlementDate, $approvalDate);
            $active = (float) ($salDetails['salary'] ?? 0);
            $wage = $active > 0 ? $active : (float) ($member->basic_salary ?? 0);

            return [
                'salary' => $wage,
                'source' => 'الأجر الساري لعدم وجود دراسة اكتوارية سارية بتاريخ التسوية',
                'breakdown' => ['reference_date' => $settlementDate->format('Y-m-d'), 'salary_details' => $salDetails],
            ];
        }

        $refDate = $study->reference_salary_date;

        if ($settlementDate->lt($refDate)) {
            $salDetails = $member->activeSalaryDetailsAsOf($settlementDate, $approvalDate);
            $active = (float) ($salDetails['salary'] ?? 0);
            $wage = $active > 0 ? $active : (float) ($member->basic_salary ?? 0);

            return [
                'salary' => $wage,
                'source' => 'الأجر الساري في تاريخ التسوية (التسوية تسبق تاريخ مرجع الدراسة)',
                'breakdown' => ['reference_date' => $settlementDate->format('Y-m-d'), 'salary_details' => $salDetails],
            ];
        }

        $refDetails = $member->activeSalaryDetailsAsOf($refDate, $approvalDate);
        $refSalary = (float) ($refDetails['salary'] ?? 0);
        if ($refSalary <= 0) {
            $refDetails = $member->activeSalaryDetailsAsOf($settlementDate, $approvalDate);
            $refSalary = (float) ($refDetails['salary'] ?? 0);
            if ($refSalary <= 0) {
                $refSalary = (float) ($member->basic_salary ?? 0);
            }
        }

        if ($study->hasEscalationAsOf($settlementDate)) {
            $activeDetails = $member->activeSalaryDetailsAsOf($settlementDate, $approvalDate);
            $activeAtSettlement = (float) ($activeDetails['salary'] ?? 0);
            if ($activeAtSettlement > $refSalary) {
                $title = $activeDetails['title'] ?? "أجر معتمد مسجل متضمناً الزيادة المقررة بنسبة {$study->annual_escalation_rate}%";
                if (! empty($activeDetails['decision_number'])) {
                    $title .= " - قرار ({$activeDetails['decision_number']})";
                }
                if (! empty($activeDetails['approval_date'])) {
                    $title .= " [اعتماد: {$activeDetails['approval_date']}]";
                }

                return [
                    'salary' => $activeAtSettlement,
                    'source' => $title,
                    'breakdown' => [
                        'reference_salary' => $refSalary,
                        'escalated_salary' => $activeAtSettlement,
                        'escalation_rate' => $study->annual_escalation_rate,
                        'salary_details' => $activeDetails,
                    ],
                ];
            }

            $years = (int) $study->getEscalationYearsCount($settlementDate);
            $annualRate = (string) $study->annual_escalation_rate;
            $rateFraction = bcdiv($annualRate, '100', 8);
            $growthFactor = bcadd('1', $rateFraction, 8);

            $compounded = (string) $refSalary;
            for ($y = 0; $y < $years; $y++) {
                $compounded = bcmul($compounded, $growthFactor, 8);
            }
            $escalatedSalary = round((float) $compounded, 2);

            return [
                'salary' => $escalatedSalary,
                'source' => "أجر تاريخ {$refDate->format('Y-m-d')} مع تصعيد سنوي {$study->annual_escalation_rate}% لعدد {$years} سنة",
                'breakdown' => [
                    'reference_salary' => $refSalary,
                    'years_count' => $years,
                    'escalation_rate' => $study->annual_escalation_rate,
                    'escalated_salary' => $escalatedSalary,
                    'salary_details' => $refDetails,
                ],
            ];
        }

        return [
            'salary' => $refSalary,
            'source' => "الأجر المعتمد للدراسة بتاريخ {$refDate->format('Y-m-d')}",
            'breakdown' => ['reference_salary' => $refSalary, 'salary_details' => $refDetails],
        ];
    }

    /**
     * استخراج أعلى أجر وظيفي تاريخي مسجل للعضو
     */
    protected function calculateHighestHistoricalWage(Member $member, Carbon $settlementDate, ?Carbon $approvalDate = null): array
    {
        $maxSalary = MemberSalary::where('member_id', $member->id)
            ->leftJoin('salary_updates', function ($join) {
                $join->on('member_salaries.salary_update_id', '=', 'salary_updates.id')
                    ->orWhere(function ($q) {
                        $q->whereNull('member_salaries.salary_update_id')
                            ->whereColumn('member_salaries.salary_date', '=', 'salary_updates.salary_date');
                    });
            })
            ->leftJoin('salary_updates as base_su', 'salary_updates.base_salary_update_id', '=', 'base_su.id')
            ->where(function ($q) use ($settlementDate) {
                $q->whereDate(DB::raw('COALESCE(member_salaries.effective_from, member_salaries.effective_date, member_salaries.salary_date)'), '<=', $settlementDate->toDateString());
            })
            ->when($approvalDate, function ($q) use ($approvalDate) {
                $q->where(function ($sub) use ($approvalDate) {
                    $sub->whereRaw('COALESCE(salary_updates.approval_date, base_su.approval_date) IS NULL')
                        ->orWhereRaw('DATE(COALESCE(salary_updates.approval_date, base_su.approval_date)) <= ?', [$approvalDate->toDateString()]);
                });
            })
            ->orderByDesc('member_salaries.basic_salary')
            ->select('member_salaries.*')
            ->first();

        $wage = $maxSalary ? (float) $maxSalary->basic_salary : $member->activeSalaryAsOf($settlementDate, $approvalDate);
        if ($wage <= 0) {
            $wage = (float) ($member->basic_salary ?? 0);
        }

        return [
            'highest' => $wage,
            'breakdown' => [
                'highest_salary' => $wage,
                'salary_date' => $maxSalary?->salary_date?->format('Y-m-d') ?? $settlementDate->format('Y-m-d'),
                'title' => $maxSalary?->title ?? 'الأجر الساري',
            ],
        ];
    }

    /**
     * استرجاع أو إنشاء القاعدة التأسيسية كمسار بديل آمن (Fallback)
     */
    protected function getOrCreateFallbackRule(string $dateStr): PensionableWageRule
    {
        $rule = PensionableWageRule::where('code', 'WAGE_RULE_CURRENT_FUNCTIONAL')->first();

        if ($rule) {
            return $rule;
        }

        return PensionableWageRule::create([
            'name' => 'قاعدة الأجر الوظيفي الساري عند الخروج (اللائحة 548)',
            'code' => 'WAGE_RULE_CURRENT_FUNCTIONAL',
            'calculation_method' => 'latest_effective',
            'effective_from' => '1994-06-01',
            'is_active' => true,
            'description' => 'القاعدة الأصلية المعتمدة لوعاء حساب الميزة التأمينية (الأجر الأساسي / الوظيفي الساري في تاريخ نهاية الخدمة).',
            'decision_number' => 'قرار 548 لسنة 1994',
            'legal_reference' => 'المادة 12 والمادة 14 من اللائحة التنفيذية للصندوق',
        ]);
    }

    /**
     * إعادة معايرة وضبط التتابع الزمني للقواعد لتفادي الفجوات والتداخلات
     */
    public function recalibrateRuleTimelines(): void
    {
        $rules = PensionableWageRule::where('is_active', true)
            ->orderBy('effective_from', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $count = $rules->count();
        for ($i = 0; $i < $count; $i++) {
            $current = $rules[$i];
            if (isset($rules[$i + 1])) {
                $nextFrom = Carbon::parse($rules[$i + 1]->effective_from);
                $expectedTo = $nextFrom->copy()->subDay()->format('Y-m-d');
                if ($current->effective_to?->format('Y-m-d') !== $expectedTo) {
                    $current->update(['effective_to' => $expectedTo]);
                }
            } else {
                // القاعدة الأحدث ليس لها تاريخ نهاية (سارية حتى تاريخه)
                if ($current->effective_to !== null) {
                    $current->update(['effective_to' => null]);
                }
            }
        }
    }
}

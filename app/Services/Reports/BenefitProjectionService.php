<?php

namespace App\Services\Reports;

use App\Models\AuditLog;
use App\Models\Member;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use DomainException;
use InvalidArgumentException;

class BenefitProjectionService
{
    public const MANDATORY_DISCLAIMER = 'قيمة تقديرية غير ملزمة، محسوبة بقواعد اليوم، وتتغير بتغير الأجر والقواعد والخدمة الفعلية حتى تاريخ الاستحقاق.';

    public function __construct(
        protected BenefitCalculationService $calculationService
    ) {}

    /**
     * تنفيذ إسقاط ومحاكاة لمستحقات ميزة تأمينية مستقبلية لعضو محدد
     *
     * @param array $input [member_id, scenario, as_of_date, assumed_salary_growth_pct]
     */
    public function project(array $input): array
    {
        // 1. القيد الإلزامي: منع الإسقاط الجماعي وقصره على عضو واحد فقط
        if (!isset($input['member_id']) || is_array($input['member_id'])) {
            throw new InvalidArgumentException('محظور تشغيل الإسقاط لأكثر من عضو واحد في الطلب الواحد.');
        }

        $memberId = (int) $input['member_id'];
        $member = Member::findOrFail($memberId);

        $scenario = $input['scenario'] ?? 'retirement_at_60';
        $assumedSalaryGrowthPct = (float) ($input['assumed_salary_growth_pct'] ?? 0.0);

        // 2. تحديد تاريخ الإسقاط الافتراضي بناءً على السيناريو
        $asOfDate = $this->resolveScenarioDate($member, $scenario, $input['as_of_date'] ?? null);
        $reason = $this->resolveScenarioReason($scenario);

        // 3. محاكاة الأجر في تاريخ الإسقاط (إن تم تحديد نسبة نمو سنوي للأجر)
        $simulatedMember = clone $member;
        if ($assumedSalaryGrowthPct > 0 && $asOfDate->isFuture()) {
            $yearsDiff = max(0, Carbon::now()->diffInYears($asOfDate));
            $growthFactor = pow(1 + ($assumedSalaryGrowthPct / 100), $yearsDiff);
            $simulatedMember->basic_salary = round((float) bcmul((string) $member->basic_salary, (string) $growthFactor, 4), 2);
        }

        // 4. استدعاء دالة الحساب المعتمدة نفسها مع تفعيل وضع المحاكاة وعدم التسجيل المالي
        $options = [
            'simulate' => true,
            'loan_settlement_type' => 'without_interest',
            'assumed_salary_growth_pct' => $assumedSalaryGrowthPct,
        ];

        $calcResult = $this->calculationService->calculateForMember(
            $simulatedMember,
            $asOfDate,
            $reason,
            $options
        );

        // 5. توثيق عملية الإسقاط في سجل التدقيق لأغراض الرقابة وتتبع الاستعلامات
        $this->logProjectionRun($member, $scenario, $asOfDate, $calcResult);

        // 6. تشكيل النتيجة مع التحذير الإلزامي الصارم
        return [
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'employee_id' => $member->employee_id,
                'current_basic_salary' => (float) $member->basic_salary,
                'simulated_basic_salary' => (float) $simulatedMember->basic_salary,
                'join_date' => $member->join_date?->format('Y-m-d'),
                'birth_date' => $member->birth_date?->format('Y-m-d'),
            ],
            'scenario' => [
                'key' => $scenario,
                'name_ar' => $this->getScenarioNameAr($scenario),
                'as_of_date' => $asOfDate->format('Y-m-d'),
                'assumed_salary_growth_pct' => $assumedSalaryGrowthPct,
            ],
            'projection' => [
                'basic_benefit' => (float) ($calcResult['result']['basic_benefit'] ?? 0),
                'previous_service_benefit' => (float) ($calcResult['result']['previous_service_benefit'] ?? 0),
                'total_benefit_before_deductions' => (float) ($calcResult['result']['total_benefit'] ?? 0),
                'loan_settlement_deduction' => (float) ($calcResult['settlement']['total_deducted'] ?? 0),
                'net_projected_amount' => (float) ($calcResult['settlement']['net_payable'] ?? $calcResult['result']['net_benefit'] ?? 0),
                'total_subscription_years' => (float) ($calcResult['summary']['actual_years'] ?? 0),
                'exit_age' => (int) ($calcResult['summary']['exit_age'] ?? 0),
            ],
            'calculation_details' => $calcResult,
            'is_official' => false,
            'disclaimer' => self::MANDATORY_DISCLAIMER,
        ];
    }

    /**
     * تحديد تاريخ الاستحقاق الافتراضي وفق السيناريو
     */
    protected function resolveScenarioDate(Member $member, string $scenario, ?string $asOfDateInput): Carbon
    {
        if ($asOfDateInput) {
            return Carbon::parse($asOfDateInput);
        }

        return match ($scenario) {
            'retirement_at_60' => $member->birth_date
                ? $member->birth_date->copy()->addYears(60)
                : Carbon::now()->addYears(5),
            'resignation_today' => Carbon::now(),
            'death_hypothetical' => Carbon::now(),
            'group_exit_hypothetical' => Carbon::now(),
            default => Carbon::now(),
        };
    }

    /**
     * تعيين سبب الاستحقاق المناظر للسيناريو
     */
    protected function resolveScenarioReason(string $scenario): string
    {
        return match ($scenario) {
            'retirement_at_60' => 'retirement',
            'resignation_today' => 'resignation',
            'death_hypothetical' => 'death',
            'group_exit_hypothetical' => 'group_exit',
            default => 'retirement',
        };
    }

    /**
     * الاسم الوصفي بالعربية للسيناريو
     */
    protected function getScenarioNameAr(string $scenario): string
    {
        return match ($scenario) {
            'retirement_at_60' => 'بلوغ سن التقاعد القانونية (60 عاماً)',
            'resignation_today' => 'الاستقالة أو الخروج المبكر في تاريخه',
            'death_hypothetical' => 'افتراض وفاة أثناء الخدمة (ميزة كاملة)',
            'group_exit_hypothetical' => 'خروج جماعي / خصخصة',
            default => 'سيناريو استحقاق افتراضي',
        };
    }

    /**
     * توثيق عملية الإسقاط في سجل التدقيق المالي
     */
    protected function logProjectionRun(Member $member, string $scenario, Carbon $asOfDate, array $calcResult): void
    {
        try {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'reports.projection.run',
                'route_name' => request()?->route()?->getName() ?: 'reports.projection.run',
                'method' => request()?->method() ?: 'POST',
                'response_status' => 200,
                'ip_address' => request()?->ip() ?: '127.0.0.1',
                'auditable_type' => Member::class,
                'auditable_id' => $member->id,
                'metadata' => [
                    'scenario' => $scenario,
                    'as_of_date' => $asOfDate->format('Y-m-d'),
                    'net_projected_amount' => $calcResult['settlement']['net_payable'] ?? $calcResult['result']['net_benefit'] ?? 0,
                    'is_simulation' => true,
                ],
            ]);
        } catch (\Throwable $e) {
            logger()->error('فشل توثيق استعلام إسقاط الميزة التأمينية: ' . $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\Setting;
use App\Services\ComplianceService;
use App\Services\TafqeetService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ComplianceController extends Controller
{
    protected ComplianceService $complianceService;

    public function __construct(ComplianceService $complianceService)
    {
        $this->complianceService = $complianceService;
    }

    /**
     * لوحة السلامة الرقابية والامتثال اللائحي الشاملة
     */
    public function index(Request $request): View
    {
        $asOfDate = $request->filled('as_of') ? Carbon::parse($request->input('as_of')) : null;
        $metrics = $this->complianceService->getComplianceMetrics($asOfDate);
        $alerts = $this->complianceService->getSmartAlerts($asOfDate);

        return view('compliance.index', compact('metrics', 'alerts', 'asOfDate'));
    }

    /**
     * طباعة التقرير الرقابي الرسمي للامتثال اللائحي
     */
    public function printReport(Request $request): View
    {
        $asOfDate = $request->filled('as_of') ? Carbon::parse($request->input('as_of')) : null;
        $metrics = $this->complianceService->getComplianceMetrics($asOfDate);
        $alerts = $this->complianceService->getSmartAlerts($asOfDate);

        return view('compliance.print', compact('metrics', 'alerts', 'asOfDate'));
    }

    /**
     * طباعة خطاب الإنذار الرسمي للمتأخر عن السداد (المادة 7)
     */
    public function printWarningLetter(Member $member): View
    {
        // التحقق من أن العضو متأخر فعلياً عن السداد لشهرين متتاليين وفق المادة 7 لمنع طباعة إنذارات باطلة أو كيدية (CMP-02)
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');

        $hasRecentPayment = MonthlySubscription::where('member_id', $member->id)
            ->where('year', $currentYear)
            ->where('month', '>=', max(1, $currentMonth - 1))
            ->where('is_paid', true)
            ->exists();

        if ($hasRecentPayment) {
            abort(403, 'لا يمكن إصدار خطاب إنذار رسمي لعضو منتظم في السداد ولا توجد عليه متأخرات لشهرين متتاليين وفق المادة 7.');
        }

        // 1. تحديد اشتراكات العضو المسددة وتاريخ آخر سداد
        $joinDate = $member->join_date ? Carbon::parse($member->join_date)->startOfMonth() : Carbon::create(1994, 6, 1)->startOfMonth();

        $paidSubs = DB::table('monthly_subscriptions')
            ->where('member_id', $member->id)
            ->where('is_paid', 1)
            ->get()
            ->keyBy(fn ($s) => $s->year . '-' . str_pad($s->month, 2, '0', STR_PAD_LEFT));

        $lastPaidSub = DB::table('monthly_subscriptions')
            ->where('member_id', $member->id)
            ->where('is_paid', 1)
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->first();

        // تاريخ بداية فترة الانقطاع الأخيرة المتصلة (فترة إنذار المادة 7)
        if ($lastPaidSub) {
            $streakStartDate = Carbon::create($lastPaidSub->year, $lastPaidSub->month, 1)->addMonth()->startOfMonth();
        } else {
            $streakStartDate = $joinDate->copy();
        }

        // الإعدادات اللائحية لغرامات التأخير وتكلفة الفرصة البديلة
        $enableDelayPenalty = filter_var(
            Setting::where('key', 'enable_loan_delay_penalty')->value('value') ?? fund_rule('enable_loan_delay_penalty', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $delayPenaltyRate = (float) (
            Setting::where('key', 'loan_delay_penalty_percentage')->value('value') ?? fund_rule('loan_delay_penalty_percentage', 0.00)
        );

        $enableOpportunityCost = filter_var(
            Setting::where('key', 'enable_loan_opportunity_cost')->value('value') ?? fund_rule('enable_loan_opportunity_cost', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $opportunityCostRate = (float) (
            Setting::where('key', 'loan_delay_rate')->value('value') ?? fund_rule('loan_delay_rate', 0.00)
        );

        $arabicMonths = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'إبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];

        $overdueMonths = [];
        $historicalArrearsByYear = [];

        $cursor = $joinDate->copy();
        $targetEndDate = Carbon::today()->endOfMonth();

        while ($cursor->lessThanOrEqualTo($targetEndDate)) {
            $curY = (int) $cursor->year;
            $curM = (int) $cursor->month;

            $existing = MonthlySubscription::where('member_id', $member->id)
                ->where('year', $curY)
                ->where('month', $curM)
                ->first();

            $isPaid = $existing && (bool) $existing->is_paid;

            if (! $isPaid) {
                // استدعاء الأجر الساري في تلك الفترة تحديداً
                $monthDate = $cursor->copy()->startOfMonth();
                $wage = (float) $member->activeSalaryAsOf($monthDate);
                if ($wage <= 0 && (float) $member->basic_salary > 0) {
                    $wage = (float) $member->basic_salary;
                }

                // حساب نسبة الاستقطاع اللائحية بحسب الشريحة العمرية في تلك الفترة تحديداً
                $rateInfo = $member->getDeductionRateAsOf($monthDate, (bool) $member->is_seconded);
                $pct = (float) ($rateInfo['percentage'] ?? 6.0);
                if ($pct <= 0) {
                    $pct = 6.0;
                }

                $statutorySubAmount = round(($wage * $pct) / 100, 2);

                if ($existing && (float) $existing->subscription_amount > 0) {
                    $amount = (float) $existing->subscription_amount;
                    if ((float) $existing->basic_salary > 0) {
                        $wage = (float) $existing->basic_salary;
                    }
                    if ((float) $existing->deduction_percentage > 0) {
                        $pct = (float) $existing->deduction_percentage;
                    }
                } else {
                    $amount = $statutorySubAmount;
                }

                // عدد أشهر التأخير
                $dueDate = $monthDate->copy()->endOfMonth();
                $delayMonths = max(1, (int) $dueDate->diffInMonths(Carbon::today()));

                // غرامة التأخير
                $penalty = 0.0;
                if ($enableDelayPenalty && $delayPenaltyRate > 0) {
                    $penalty = round($amount * ($delayPenaltyRate / 100), 2);
                }

                // تكلفة الفرصة البديلة
                $oppCost = 0.0;
                if ($enableOpportunityCost && $opportunityCostRate > 0) {
                    $oppCost = round($amount * ($opportunityCostRate / 100) * ($delayMonths / 12), 2);
                }

                if ($cursor->greaterThanOrEqualTo($streakStartDate)) {
                    // فترة الانقطاع الأخيرة المتصلة (الموجبة لإنذار المادة 7)
                    $overdueMonths[] = [
                        'year' => $curY,
                        'month' => $curM,
                        'month_name' => ($arabicMonths[$curM] ?? $curM) . ' ' . $curY,
                        'wage' => $wage,
                        'percentage' => $pct,
                        'amount' => $amount,
                        'delay_months' => $delayMonths,
                        'penalty' => $penalty,
                        'opportunity_cost' => $oppCost,
                        'total' => round($amount + $penalty + $oppCost, 2),
                    ];
                } else {
                    // متأخرات تاريخية سابقة عالقة
                    if (! isset($historicalArrearsByYear[$curY])) {
                        $historicalArrearsByYear[$curY] = [
                            'year' => $curY,
                            'wage' => $wage,
                            'percentage' => $pct,
                            'unpaid_months' => 0,
                            'total_amount' => 0.0,
                            'penalty' => 0.0,
                            'opportunity_cost' => 0.0,
                            'grand_total' => 0.0,
                        ];
                    }
                    $historicalArrearsByYear[$curY]['unpaid_months']++;
                    $historicalArrearsByYear[$curY]['total_amount'] = round($historicalArrearsByYear[$curY]['total_amount'] + $amount, 2);
                    $historicalArrearsByYear[$curY]['penalty'] = round($historicalArrearsByYear[$curY]['penalty'] + $penalty, 2);
                    $historicalArrearsByYear[$curY]['opportunity_cost'] = round($historicalArrearsByYear[$curY]['opportunity_cost'] + $oppCost, 2);
                    $historicalArrearsByYear[$curY]['grand_total'] = round($historicalArrearsByYear[$curY]['total_amount'] + $historicalArrearsByYear[$curY]['penalty'] + $historicalArrearsByYear[$curY]['opportunity_cost'], 2);
                }
            }

            $cursor->addMonth();
        }

        // إذا كانت فترة الانقطاع الأخيرة فارغة، نعتمد كافة الأشهر غير المسددة
        if (empty($overdueMonths) && ! empty($historicalArrearsByYear)) {
            $latestYear = max(array_keys($historicalArrearsByYear));
        }

        $totalSubscriptions = round(array_sum(array_column($overdueMonths, 'amount')), 2);
        $totalPenalties = round(array_sum(array_column($overdueMonths, 'penalty')), 2);
        $totalOpportunityCost = round(array_sum(array_column($overdueMonths, 'opportunity_cost')), 2);
        $grandTotal = round($totalSubscriptions + $totalPenalties + $totalOpportunityCost, 2);

        $historicalTotalSubscriptions = round(array_sum(array_column($historicalArrearsByYear, 'total_amount')), 2);
        $historicalTotalPenalties = round(array_sum(array_column($historicalArrearsByYear, 'penalty')), 2);
        $historicalTotalOpportunityCost = round(array_sum(array_column($historicalArrearsByYear, 'opportunity_cost')), 2);
        $historicalGrandTotal = round($historicalTotalSubscriptions + $historicalTotalPenalties + $historicalTotalOpportunityCost, 2);

        $overallTotalSubscriptions = round($totalSubscriptions + $historicalTotalSubscriptions, 2);
        $overallTotalPenalties = round($totalPenalties + $historicalTotalPenalties, 2);
        $overallTotalOpportunityCost = round($totalOpportunityCost + $historicalTotalOpportunityCost, 2);
        $overallGrandTotal = round($overallTotalSubscriptions + $overallTotalPenalties + $overallTotalOpportunityCost, 2);
        $overallGrandTotalInWords = TafqeetService::inWords($overallGrandTotal);
        $grandTotalInWords = TafqeetService::inWords($grandTotal);

        $monthsCount = count($overdueMonths);
        $historicalMonthsCount = (int) array_sum(array_column($historicalArrearsByYear, 'unpaid_months'));
        $totalAllUnpaidMonthsCount = $monthsCount + $historicalMonthsCount;

        $firstOverdueMonth = ! empty($overdueMonths) ? $overdueMonths[0]['month_name'] : null;
        $lastOverdueMonth = ! empty($overdueMonths) ? end($overdueMonths)['month_name'] : null;

        $activeSalary = (float) $member->activeSalaryAsOf(now());
        if ($activeSalary <= 0 && (float) $member->basic_salary > 0) {
            $activeSalary = (float) $member->basic_salary;
        }
        $currentDeductionRate = (float) ($member->getDeductionRateAsOf(now(), (bool) $member->is_seconded)['percentage'] ?? 6.0);

        // البنوك المعتمدة وحسابات الصندوق
        $banks = Bank::orderBy('name')->get();

        return view('compliance.warning_letter', compact(
            'member',
            'activeSalary',
            'currentDeductionRate',
            'overdueMonths',
            'historicalArrearsByYear',
            'totalSubscriptions',
            'totalPenalties',
            'totalOpportunityCost',
            'grandTotal',
            'grandTotalInWords',
            'historicalTotalSubscriptions',
            'historicalTotalPenalties',
            'historicalTotalOpportunityCost',
            'historicalGrandTotal',
            'overallTotalSubscriptions',
            'overallTotalPenalties',
            'overallTotalOpportunityCost',
            'overallGrandTotal',
            'overallGrandTotalInWords',
            'monthsCount',
            'historicalMonthsCount',
            'totalAllUnpaidMonthsCount',
            'firstOverdueMonth',
            'lastOverdueMonth',
            'enableDelayPenalty',
            'delayPenaltyRate',
            'enableOpportunityCost',
            'opportunityCostRate',
            'banks'
        ));
    }
}

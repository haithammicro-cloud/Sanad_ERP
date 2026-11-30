<?php

namespace App\Services\Reports;

use App\Models\BenefitClaim;
use App\Models\Investment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Reports\Finance\BalanceSheetReport;
use App\Reports\Investments\AssetAllocationReport;
use App\Support\Reports\Format;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReportDashboardService
{
    /**
     * استرجاع بيانات لوحة المؤشرات التنفيذية (مع الكاش لمدة 10 دقائق ودعم التحديث الفوري)
     */
    public function getDashboardData(bool $forceRefresh = false): array
    {
        $cacheKey = 'reports_executive_dashboard_data';

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 600, function () {
            return $this->computeData();
        });
    }

    /**
     * الحسابات التجميعية لمؤشرات الأداء ورسوم اللوحة
     */
    protected function computeData(): array
    {
        $now = Carbon::now();
        $currentYear = $now->year;
        $currentMonth = $now->month;
        $brand = ReportBrand::current();

        // ==========================================
        // 1. بطاقات المؤشرات التنفيذية الرئيسية (KPIs)
        // ==========================================
        // أ. الأعضاء النشطون
        $activeMembersCount = Member::count();

        // ب. تحصيل الاشتراكات للشهر الحالي ومنذ بداية السنة
        $currentMonthCollection = (string) (MonthlySubscription::where('is_paid', true)
            ->where('year', $currentYear)
            ->where('month', $currentMonth)
            ->sum('subscription_amount') ?? '0.00');

        $ytdCollection = (string) (MonthlySubscription::where('is_paid', true)
            ->where('year', $currentYear)
            ->sum('subscription_amount') ?? '0.00');

        // ج. رصيد القروض والسلف القائمة السارية
        $activeLoansBalance = '0.00';
        try {
            $totalActive = Loan::where('status', 'active')->sum('requested_loan_amount');
            $totalPaid = DB::table('loan_installments')
                ->join('loans', 'loans.id', '=', 'loan_installments.loan_id')
                ->where('loans.status', 'active')
                ->where('loan_installments.is_paid', true)
                ->sum('loan_installments.paid_amount');
            $activeLoansBalance = (string) max(0, bcsub((string) $totalActive, (string) $totalPaid, 2));
        } catch (\Throwable $e) {}

        // د. المنصرف من المزايا التأمينية ونهاية الخدمة منذ بداية السنة
        $ytdBenefitsDisbursed = '0.00';
        try {
            $ytdBenefitsDisbursed = (string) (BenefitClaim::whereIn('status', ['approved', 'paid'])
                ->whereYear('settlement_date', $currentYear)
                ->sum('calculated_amount') ?? '0.00');
        } catch (\Throwable $e) {}

        // هـ. القيمة الإجمالية للمحفظة الاستثمارية الحالية
        $investmentsValue = '0.00';
        try {
            $investmentsValue = (string) (Investment::where('status', 'active')
                ->whereDate('start_date', '<=', $now->format('Y-m-d'))
                ->sum('current_value') ?? '0.00');
        } catch (\Throwable $e) {}

        // و. إجمالي الأصول من قائمة المركز المالي (الميزانية العمومية كما في تاريخه)
        $totalAssets = '0.00';
        try {
            $bsReport = new BalanceSheetReport();
            $bsData = $bsReport->calculate(['as_of_date' => $now->format('Y-m-d')]);
            $totalAssets = $bsData['total_assets_current'] ?? '0.00';
        } catch (\Throwable $e) {}

        // ==========================================
        // 2. الرسوم البيانية (Charts Data)
        // ==========================================
        // الرسم 1: اتجاه التحصيل الشهري للسنة الحالية (Bar Chart)
        $monthlyCollectionLabels = [];
        $monthlyCollectionValues = [];

        $rawCollections = MonthlySubscription::where('is_paid', true)
            ->where('year', $currentYear)
            ->selectRaw('month as m, SUM(subscription_amount) as total')
            ->groupBy('month')
            ->pluck('total', 'm')
            ->toArray();

        for ($m = 1; $m <= 12; $m++) {
            $monthlyCollectionLabels[] = Format::monthName($m);
            $monthlyCollectionValues[] = (float) ($rawCollections[$m] ?? 0);
        }

        // الرسم 2: توزيع الأعضاء حسب النوع الديموغرافي (Doughnut Chart)
        $memberStatusLabels = [];
        $memberStatusValues = [];
        try {
            $totalMembers = Member::count();
            if ($totalMembers > 0) {
                $males = Member::whereIn('gender', ['male', 'ذكر', 'm', '1'])->count();
                $females = Member::whereIn('gender', ['female', 'أنثى', 'انثى', 'f', '2'])->count();
                $other = max(0, $totalMembers - $males - $females);

                $memberStatusLabels = ['أعضاء (ذكور)', 'عضوات (إناث)'];
                $memberStatusValues = [$males, $females];
                if ($other > 0) {
                    $memberStatusLabels[] = 'غير محدد النوع';
                    $memberStatusValues[] = $other;
                }
            }
        } catch (\Throwable $e) {}

        if (empty($memberStatusLabels)) {
            $memberStatusLabels = ['أعضاء مسجلون'];
            $memberStatusValues = [max(0, $activeMembersCount)];
        }

        // الرسم 3: توزيع الأصول الاستثمارية (Doughnut Chart)
        $assetLabels = [];
        $assetValues = [];
        try {
            $allocReport = new AssetAllocationReport();
            $allocData = $allocReport->calculate(['as_of_date' => $now->format('Y-m-d')]);
            $assetLabels = $allocData['chart_labels'] ?? [];
            $assetValues = $allocData['chart_values'] ?? [];
        } catch (\Throwable $e) {}

        // الرسم 4: القروض حسب الحالة والنوع (Bar Chart)
        $loanStatusLabels = [];
        $loanStatusValues = [];
        try {
            $rawLoans = Loan::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get();

            foreach ($rawLoans as $l) {
                $label = match ($l->status) {
                    'active'    => 'سارية ونشطة',
                    'completed' => 'مسددة بالكامل',
                    'pending'   => 'قيد المراجعة',
                    'approved'  => 'معتمدة بانتظار الصرف',
                    default     => $l->status ?: 'حالة أخرى',
                };
                $loanStatusLabels[] = $label;
                $loanStatusValues[] = (int) $l->count;
            }
        } catch (\Throwable $e) {}

        if (empty($loanStatusLabels)) {
            $loanStatusLabels = ['سارية ونشطة', 'مسددة'];
            $loanStatusValues = [0, 0];
        }

        // لوحة الألوان الموحدة من الهوية المؤسسية
        $brandPalette = [
            'primary'   => $brand->primary ?? '#1A5276',
            'secondary' => $brand->secondary ?? '#0D9488',
            'accent'    => $brand->accent ?? '#D97706',
            'success'   => '#059669',
            'danger'    => '#DC2626',
            'info'      => '#0284C7',
            'purple'    => '#7C3AED',
            'chartBg'   => [
                $brand->primary ?? '#1A5276',
                $brand->secondary ?? '#0D9488',
                $brand->accent ?? '#D97706',
                '#059669',
                '#7C3AED',
                '#DC2626',
                '#475569',
            ],
        ];

        return [
            'cached_at' => $now->format('Y-m-d H:i:s'),
            'kpis' => [
                'active_members' => [
                    'title' => 'الأعضاء النشطون',
                    'value' => number_format($activeMembersCount),
                    'unit' => 'عضو مسجل',
                    'icon' => 'fas fa-users',
                    'color' => 'primary',
                    'available' => true,
                ],
                'current_month_collection' => [
                    'title' => 'تحصيل شهر ' . Format::monthName($currentMonth),
                    'value' => number_format((float) $currentMonthCollection, 2),
                    'unit' => 'ج.م',
                    'icon' => 'fas fa-receipt',
                    'color' => 'info',
                    'available' => true,
                ],
                'ytd_collection' => [
                    'title' => 'تحصيل الاشتراكات لسنة ' . $currentYear,
                    'value' => number_format((float) $ytdCollection, 2),
                    'unit' => 'ج.م',
                    'icon' => 'fas fa-hand-holding-usd',
                    'color' => 'success',
                    'available' => true,
                ],
                'active_loans_balance' => [
                    'title' => 'رصيد القروض والسلف القائمة',
                    'value' => number_format((float) $activeLoansBalance, 2),
                    'unit' => 'ج.م',
                    'icon' => 'fas fa-landmark-dollar',
                    'color' => 'warning',
                    'available' => true,
                ],
                'ytd_benefits_disbursed' => [
                    'title' => 'المزايا المنصرفة لسنة ' . $currentYear,
                    'value' => number_format((float) $ytdBenefitsDisbursed, 2),
                    'unit' => 'ج.م',
                    'icon' => 'fas fa-award',
                    'color' => 'danger',
                    'available' => true,
                ],
                'investments_value' => [
                    'title' => 'قيمة المحفظة الاستثمارية',
                    'value' => number_format((float) $investmentsValue, 2),
                    'unit' => 'ج.م',
                    'icon' => 'fas fa-coins',
                    'color' => 'secondary',
                    'available' => bccomp($investmentsValue, '0', 2) > 0 || Investment::exists(),
                ],
                'total_assets' => [
                    'title' => 'إجمالي الأصول (المركز المالي)',
                    'value' => number_format((float) $totalAssets, 2),
                    'unit' => 'ج.م',
                    'icon' => 'fas fa-scale-balanced',
                    'color' => 'dark',
                    'available' => bccomp($totalAssets, '0', 2) > 0,
                ],
            ],
            'charts' => [
                'monthly_collection' => [
                    'labels' => $monthlyCollectionLabels,
                    'values' => $monthlyCollectionValues,
                ],
                'members_status' => [
                    'labels' => $memberStatusLabels,
                    'values' => $memberStatusValues,
                ],
                'asset_allocation' => [
                    'labels' => $assetLabels,
                    'values' => $assetValues,
                ],
                'loans_by_status' => [
                    'labels' => $loanStatusLabels,
                    'values' => $loanStatusValues,
                ],
            ],
            'brandPalette' => $brandPalette,
        ];
    }
}

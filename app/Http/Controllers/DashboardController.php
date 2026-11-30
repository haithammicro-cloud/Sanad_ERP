<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankStatement;
use App\Models\BenefitClaim;
use App\Models\Investment;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\Voucher;
use App\Services\ComplianceService;
use App\Services\MonthlyRegulatoryReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(ComplianceService $complianceService)
    {
        $currentYear = (int) date('Y');

        // مؤشرات السلامة الرقابية والتنبيهات الذكية (تخزين مؤقت سريع)
        $complianceMetrics = Cache::remember("dashboard_compliance_metrics_{$currentYear}", 120, function () use ($complianceService) {
            return $complianceService->getComplianceMetrics();
        });

        // التنبيهات الذكية (استعلامات مفهرسة سريعة ~100ms)
        $smartAlerts = $complianceService->getSmartAlerts();

        // تنبيهات الإجراءات والتقارير الرقابية الشهرية ومواعيد التسليم للجهات
        $regulatoryAlerts = app(MonthlyRegulatoryReportService::class)->getDashboardAlertSummary();

        // 1. إحصائيات الأعضاء
        $membersCount = Cache::remember('dashboard_members_count', 60, fn () => Member::count());

        // 2. إجمالي الاشتراكات المسددة (استعلام مجمع لحوالي 787 ألف حركة اشتراك - كاش 5 دقائق)
        $totalSubscriptions = Cache::remember('dashboard_total_subscriptions', 300, function () {
            return (float) MonthlySubscription::where('is_paid', true)->sum('subscription_amount');
        });

        // 3. محفظة القروض النشطة
        $activeLoansCount = Cache::remember('dashboard_active_loans_count', 60, fn () => Loan::where('status', 'active')->count());
        $activeLoansAmount = Cache::remember('dashboard_active_loans_amount', 60, fn () => (float) Loan::where('status', 'active')->sum('requested_loan_amount'));

        // 4. إجمالي المزايا المنصرفة
        $totalBenefitsPaid = Cache::remember('dashboard_total_benefits_paid', 120, fn () => (float) BenefitClaim::where('status', 'paid')->sum('calculated_amount'));

        // 5. مؤشرات السيولة والأرصدة البنكية الدفترية (استعلام مجمع واحد)
        $cashAndBankBalance = Cache::remember('dashboard_cash_and_bank_balance', 120, function () {
            return (float) (JournalEntryLine::whereHas('account', fn ($q) => $q->where('code', 'like', '11%'))
                ->selectRaw('SUM(debit) - SUM(credit) as bal')
                ->value('bal') ?? 0);
        });

        // إجمالي الاستثمارات القائمة
        $totalInvestments = Cache::remember('dashboard_total_investments', 180, function () {
            $invVal = (float) Investment::where('status', 'active')->sum('current_value');
            return $invVal > 0 ? $invVal : (float) Investment::sum('capital');
        });

        // 6. مؤشرات متابعة الأقساط والتعثر
        $overdueInstallmentsCount = Cache::remember('dashboard_overdue_count', 60, function () {
            return LoanInstallment::where('is_paid', false)->where('due_date', '<', date('Y-m-d'))->count();
        });
        $overdueInstallmentsAmount = Cache::remember('dashboard_overdue_amount', 60, function () {
            return (float) LoanInstallment::where('is_paid', false)->where('due_date', '<', date('Y-m-d'))->sum(DB::raw('principal_amount + interest_amount'));
        });
        $paidInstallmentsThisMonth = Cache::remember('dashboard_paid_this_month', 60, function () {
            return (float) LoanInstallment::where('is_paid', true)->whereBetween('paid_at', [date('Y-m-01'), date('Y-m-t')])->sum(DB::raw('COALESCE(paid_amount, principal_amount + interest_amount)'));
        });

        // 7. كشوف البنوك المفتوحة
        $openBankStatementsCount = Cache::remember('dashboard_open_statements_count', 60, fn () => BankStatement::where('status', 'open')->count());

        // 8. المهام العاجلة: أعضاء بلغوا سن المعاش القانوني وفق اللائحة ولم يصرفوا مستحقاتهم (DSH-02)
        $retirementAge = (int) (app(\App\Services\FundConfigService::class)->ruleAsOf('retirement_age', now()) ?: 60);
        $retirementLimit = Carbon::now()->subYears($retirementAge)->format('Y-m-d');
        $retirementEligibleMembers = Member::where('birth_date', '<=', $retirementLimit)
            ->whereNotNull('birth_date')
            // استبعاد الأعضاء الذين صُرفت أو اعتُمدت لهم مطالبات مزايا بالفعل
            ->whereDoesntHave('benefitClaims', fn ($q) => $q->whereIn('status', ['paid', 'approved']))
            // استبعاد المتوفين والمنسحبين من قوائم المعاش العادية
            ->whereDoesntHave('benefitClaims', fn ($q) => $q->whereIn('case_type', ['death', 'resignation', 'withdrawal']))
            ->where(function ($q) {
                $q->whereNull('notes')
                    ->orWhere(function ($sub) {
                        $sub->where('notes', 'not like', '%وفاة%')
                            ->where('notes', 'not like', '%انسحاب%')
                            ->where('notes', 'not like', '%استقالة%');
                    });
            })
            ->orderBy('birth_date', 'asc')
            ->take(5)
            ->get();

        // 9. آخر النشاطات المسجلة (آخر القروض وأحدث السندات)
        $recentLoans = Loan::with(['member', 'checks'])->orderBy('id', 'desc')->take(4)->get();
        $recentVouchers = Voucher::with('member')->orderBy('id', 'desc')->take(4)->get();

        // 10. تجهيز بيانات الرسوم البيانية عبر تجميع SQL مباشر وسريع مع كاش 5 دقائق
        $chartData = Cache::remember("dashboard_chart_data_{$currentYear}", 300, function () use ($currentYear) {
            $yearStart = "{$currentYear}-01-01";
            $yearEnd = "{$currentYear}-12-31";

            $isSqlite = DB::connection()->getDriverName() === 'sqlite';
            $monthSql = $isSqlite
                ? "CAST(strftime('%m', journal_entries.date) AS INTEGER)"
                : "MONTH(journal_entries.date)";

            $revLines = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
                ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
                ->where('accounts.code', 'like', '4%')
                ->whereBetween('journal_entries.date', [$yearStart, $yearEnd])
                ->selectRaw("{$monthSql} as m, SUM(journal_entry_lines.credit - journal_entry_lines.debit) as rev")
                ->groupBy(DB::raw($monthSql))
                ->pluck('rev', 'm')
                ->toArray();

            $expLines = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
                ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
                ->where('accounts.code', 'like', '5%')
                ->whereBetween('journal_entries.date', [$yearStart, $yearEnd])
                ->selectRaw("{$monthSql} as m, SUM(journal_entry_lines.debit - journal_entry_lines.credit) as exp")
                ->groupBy(DB::raw($monthSql))
                ->pluck('exp', 'm')
                ->toArray();

            $monthlyRevenue = array_fill(1, 12, 0.0);
            $monthlyExpenses = array_fill(1, 12, 0.0);
            foreach ($revLines as $m => $val) {
                $monthlyRevenue[$m] = max(0, round((float) $val, 2));
            }
            foreach ($expLines as $m => $val) {
                $monthlyExpenses[$m] = max(0, round((float) $val, 2));
            }

            return compact('monthlyRevenue', 'monthlyExpenses');
        });

        $monthlyRevenue = $chartData['monthlyRevenue'];
        $monthlyExpenses = $chartData['monthlyExpenses'];

        // 11. أرصدة البنوك المشتقة من الحساب الخاص بكل بنك (كاش دقيقة)
        $bankData = Cache::remember('dashboard_bank_balances', 60, function () {
            $bankLabels = [];
            $bankBalances = [];

            $banksList = Bank::all();
            foreach ($banksList as $b) {
                $bankLabels[] = $b->name;
                $bBalance = (float) $b->balanceAsOf();
                $bankBalances[] = max(0, round($bBalance, 2));
            }

            return compact('bankLabels', 'bankBalances');
        });

        $bankLabels = $bankData['bankLabels'];
        $bankBalances = $bankData['bankBalances'];

        return view('dashboard', compact(
            'currentYear',
            'membersCount',
            'totalSubscriptions',
            'activeLoansCount',
            'activeLoansAmount',
            'totalBenefitsPaid',
            'cashAndBankBalance',
            'totalInvestments',
            'overdueInstallmentsCount',
            'overdueInstallmentsAmount',
            'paidInstallmentsThisMonth',
            'openBankStatementsCount',
            'retirementEligibleMembers',
            'recentLoans',
            'recentVouchers',
            'monthlyRevenue',
            'monthlyExpenses',
            'bankLabels',
            'bankBalances',
            'complianceMetrics',
            'smartAlerts',
            'regulatoryAlerts'
        ));
    }
}

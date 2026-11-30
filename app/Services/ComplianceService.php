<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BenefitClaim;
use App\Models\Checkbook;
use App\Models\Investment;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MonthlySubscription;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ComplianceService
{
    /**
     * استرجاع كود الحساب التشغيلي المسند في إعدادات الصندوق أو الكود الاحتياطي (CP-01)
     */
    protected function resolveAccountCode(string $operationKey, string $fallbackCode): string
    {
        $id = fund_account_id($operationKey, $fallbackCode);
        if ($id) {
            $account = Account::find($id);
            if ($account) {
                return $account->code;
            }
        }

        return $fallbackCode;
    }

    /**
     * حساب مؤشرات السلامة الرقابية والحدود اللائحية الإلزامية
     */
    public function getComplianceMetrics(Carbon|\DateTimeInterface|string|null $asOfDate = null): array
    {
        $asOf = $asOfDate ? Carbon::parse($asOfDate) : Carbon::now();
        $currentYear = (int) $asOf->format('Y');
        $yearStart = "{$currentYear}-01-01";
        $yearEnd = $asOf->format('Y-m-d');

        $loansAccountCode = $this->resolveAccountCode('loans_asset', '1103');
        $pettyCashAccountCode = $this->resolveAccountCode('cash_treasury', '1102');
        $benefitExpenseCode = $this->resolveAccountCode('benefit_settlement_expense', '5101');

        // 1. إجمالي أموال الصندوق = رصيد البنوك والنقدية + رصيد الاستثمارات
        // مع توحيد فلترة التاريخ والحالة ومعالجة أزواج العكس (CP-01 & XC-01 & CMP-03)
        $liquidBalance = (float) (JournalEntryLine::join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->where('accounts.is_active', true)
            ->where(function ($q) {
                $q->where('accounts.type', 'asset')
                    ->orWhere(function ($sub) {
                        $sub->whereNull('accounts.type')->where('accounts.code', 'like', '1%');
                    });
            })
            ->where('accounts.code', 'like', '11%')
            ->where('accounts.code', '!=', $loansAccountCode)
            ->whereDate('journal_entries.date', '<=', $yearEnd)
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->selectRaw('SUM(journal_entry_lines.debit) - SUM(journal_entry_lines.credit) as bal')
            ->value('bal') ?? 0);

        $investmentsBalance = (float) Investment::where('status', 'active')
            ->where(function ($q) use ($yearEnd) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $yearEnd);
            })
            ->sum('current_value');
        if ($investmentsBalance == 0) {
            $investmentsBalance = (float) Investment::where(function ($q) use ($yearEnd) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $yearEnd);
            })->sum('capital');
        }

        $totalFundAssets = max(0, $liquidBalance + $investmentsBalance);

        // 2. محفظة القروض وسقف النسبة المقررة بلائحة الصندوق (المادة 17 بند 12 - T-18)
        $maxLoanRatio = (float) fund_rule('max_loan_percentage_fund', 25.0);
        $activeLoansPrincipal = (float) Loan::where('status', 'active')
            ->where(function ($q) use ($yearEnd) {
                $q->whereNull('loan_date')->orWhereDate('loan_date', '<=', $yearEnd);
            })
            ->sum('requested_loan_amount');
        $loansCeilingAmount = $totalFundAssets * ($maxLoanRatio / 100);
        $loansRatio = $totalFundAssets > 0 ? round(($activeLoansPrincipal / $totalFundAssets) * 100, 2) : 0;

        $loansStatus = 'safe';
        if ($loansRatio > $maxLoanRatio) {
            $loansStatus = 'danger';
        } elseif ($loansRatio >= ($maxLoanRatio * 0.8)) {
            $loansStatus = 'warning';
        }

        // 3. سقف المصروفات الإدارية المقررة باللائحة من الاشتراكات (المادة 21 - T-18)
        $adminLimitPct = (float) fund_rule('admin_expenses_limit', 3.0);
        $yearSubscriptions = (float) MonthlySubscription::where('is_paid', true)
            ->where('year', $currentYear)
            ->where(function ($q) use ($asOf) {
                $q->whereNull('paid_at')->orWhereDate('paid_at', '<=', $asOf->toDateString());
            })
            ->sum('subscription_amount');

        // المصروفات الإدارية والعمومية من القيود (المصروفات بخلاف المزايا التأمينية 5101)
        $yearAdminExpenses = (float) (JournalEntryLine::join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->where('accounts.is_active', true)
            ->where(function ($q) {
                $q->where('accounts.type', 'expense')
                    ->orWhere(function ($sub) {
                        $sub->whereNull('accounts.type')->where('accounts.code', 'like', '5%');
                    });
            })
            ->where('accounts.code', '!=', $benefitExpenseCode) // استبعاد المزايا التأمينية
            ->whereBetween('journal_entries.date', [$yearStart, $yearEnd])
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->selectRaw('SUM(journal_entry_lines.debit) - SUM(journal_entry_lines.credit) as exp')
            ->value('exp') ?? 0);

        $adminExpensesCeiling = $yearSubscriptions * ($adminLimitPct / 100);
        $adminExpensesRatio = $yearSubscriptions > 0 ? round(($yearAdminExpenses / $yearSubscriptions) * 100, 2) : 0;

        $adminStatus = 'safe';
        if ($adminExpensesRatio > $adminLimitPct) {
            $adminStatus = 'danger';
        } elseif ($adminExpensesRatio >= ($adminLimitPct * 0.83)) {
            $adminStatus = 'warning';
        }

        // 4. سقف العهدة النقدية بالخزينة (المادة 18)
        $maxPettyCash = (float) fund_rule('max_cash_on_hand', 500.0);
        $maxSingleCashExpense = (float) fund_rule('max_single_cash_expense', 100.0);

        $pettyCashBalance = (float) (JournalEntryLine::join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->where('accounts.is_active', true)
            ->where('accounts.code', $pettyCashAccountCode)
            ->whereDate('journal_entries.date', '<=', $yearEnd)
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->selectRaw('SUM(journal_entry_lines.debit) - SUM(journal_entry_lines.credit) as bal')
            ->value('bal') ?? 0);

        $pettyCashStatus = ($pettyCashBalance <= $maxPettyCash) ? 'safe' : 'danger';

        // 5. عتبة طلبات المزايا والخروج الجماعي 20% (المادة 12 مكرر 3)
        $maxExitLimit = (float) fund_rule('collective_exit_threshold_pct', 20.0);
        $yearBenefitsPaid = (float) BenefitClaim::whereIn('status', ['paid', 'approved'])
            ->whereYear('settlement_date', $currentYear)
            ->whereDate('settlement_date', '<=', $yearEnd)
            ->sum('calculated_amount');

        $exitRatio = $totalFundAssets > 0 ? round(($yearBenefitsPaid / $totalFundAssets) * 100, 2) : 0;
        $exitStatus = 'safe';
        if ($exitRatio > $maxExitLimit) {
            $exitStatus = 'danger';
        } elseif ($exitRatio >= ($maxExitLimit * 0.75)) {
            $exitStatus = 'warning';
        }

        return [
            'total_fund_assets' => $totalFundAssets,
            'liquid_balance' => $liquidBalance,
            'investments_balance' => $investmentsBalance,

            'loans_ceiling' => [
                'article' => 'المادة 17 بند (12)',
                'title' => 'سقف محفظة القروض والسلف',
                'description' => "ألا يجاوز إجمالي القروض الممنوحة للأعضاء في أي وقت نسبة {$maxLoanRatio}% من إجمالي أموال الصندوق.",
                'current_value' => $activeLoansPrincipal,
                'ceiling_amount' => $loansCeilingAmount,
                'ratio' => $loansRatio,
                'max_limit' => $maxLoanRatio,
                'status' => $loansStatus,
                'available_margin' => max(0, $loansCeilingAmount - $activeLoansPrincipal),
            ],

            'admin_expenses' => [
                'article' => 'المادة 21',
                'title' => 'سقف المصروفات الإدارية والعمومية',
                'description' => "ألا تزيد المصروفات الإدارية في أي سنة مالية على {$adminLimitPct}% من جملة الاشتراكات المحصلة.",
                'current_value' => $yearAdminExpenses,
                'ceiling_amount' => $adminExpensesCeiling,
                'year_subscriptions' => $yearSubscriptions,
                'ratio' => $adminExpensesRatio,
                'max_limit' => $adminLimitPct,
                'status' => $adminStatus,
                'available_margin' => max(0, $adminExpensesCeiling - $yearAdminExpenses),
            ],

            'petty_cash' => [
                'article' => 'المادة 18',
                'title' => 'سقف العهدة النقدية في الخزينة',
                'description' => "تحتفظ أمانة الصندوق بعهدة نقدية لا تجاوز {$maxPettyCash} ج، ولا يجاوز الصرف النقدي {$maxSingleCashExpense} ج للمصروف الواحد.",
                'current_value' => $pettyCashBalance,
                'max_limit' => $maxPettyCash,
                'max_single_cash_expense' => $maxSingleCashExpense,
                'status' => $pettyCashStatus,
            ],

            'liquidity_exit' => [
                'article' => 'المادة 12 مكرر (3)',
                'title' => 'مؤشر أمان السيولة والخروج التراكمي',
                'description' => "مراقبة سحوبات ومزايا الأعضاء التراكمية لضمان عدم تخطيها {$maxExitLimit}% لتجنب اختلال التوازن المالي.",
                'current_value' => $yearBenefitsPaid,
                'ratio' => $exitRatio,
                'max_limit' => $maxExitLimit,
                'status' => $exitStatus,
            ],
        ];
    }

    /**
     * استخراج التنبيهات الاستباقية الذكية
     */
    public function getSmartAlerts(Carbon|\DateTimeInterface|string|null $asOfDate = null): array
    {
        $today = $asOfDate ? Carbon::parse($asOfDate)->startOfDay() : Carbon::today();
        $targetDate = $today->copy()->addDays(180);

        // 1. الأعضاء المقتربين من سن التقاعد (سن 60) خلال الـ 180 يوماً القادمة
        $minBirthDate = $today->copy()->subYears(63)->toDateString();
        $maxBirthDate = $targetDate->copy()->subYears(60)->toDateString();

        $approachingQuery = Member::whereBetween('birth_date', [$minBirthDate, $maxBirthDate]);
        $totalApproaching = (clone $approachingQuery)->count();

        $approachingRetirement = (clone $approachingQuery)
            ->with(['loans' => fn ($q) => $q->where('status', 'active')->with(['installments' => fn ($iq) => $iq->where('status', '!=', 'paid')])])
            ->take(10)
            ->get()
            ->map(function ($member) use ($today) {
                $retirementDate = Carbon::parse($member->birth_date)->addYears(60);
                $daysRemaining = $today->diffInDays($retirementDate, false);

                $activeLoan = $member->loans->first();
                $unpaidBalance = $activeLoan ? $activeLoan->installments->sum('principal_amount') : 0;

                return [
                    'member' => $member,
                    'retirement_date' => $retirementDate->format('Y-m-d'),
                    'days_remaining' => (int) $daysRemaining,
                    'is_already_reached' => $daysRemaining <= 0,
                    'has_loan' => $unpaidBalance > 0,
                    'loan_balance' => (float) $unpaidBalance,
                ];
            });

        // 2. تنبيه المتأخرين عن السداد لشهرين متتاليين (المادة 7) - استعلام فهرسي سريع للأعضاء العاملين
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');
        $startMonth = max(1, $currentMonth - 1);

        $paidMemberIds = DB::table('monthly_subscriptions')
            ->where('year', $currentYear)
            ->where('month', '>=', $startMonth)
            ->where('is_paid', true)
            ->distinct()
            ->pluck('member_id')
            ->toArray();

        // حصر الأعضاء النشطين فقط الذين لم يبلغوا سن المعاش وغير مسددين
        $delinquentQuery = Member::whereNotIn('id', $paidMemberIds)
            ->where(function ($q) {
                $q->whereNull('retirement_date')->orWhere('retirement_date', '>', now());
            });

        $totalDelinquent = (clone $delinquentQuery)->count();
        $delinquentMembers = (clone $delinquentQuery)->take(10)->get();

        // 3. دفاتر الشيكات الحقيقية المشرفة على النفاد (<= 5 شيكات متاحة) مع استبعاد الدفاتر التاريخية الافتراضية ذات الرصيد غير المولد (مثل HIST-DEFAULT)
        $criticalCheckbooks = Checkbook::with('bank')
            ->where('status', 'active')
            ->where('book_number', '!=', 'HIST-DEFAULT')
            ->withCount([
                'checks as total_generated_count',
                'checks as available_count' => fn ($q) => $q->where('status', 'available'),
            ])
            ->get()
            ->filter(fn ($cb) => $cb->total_generated_count > 0 && $cb->available_count <= 5)
            ->values();

        return [
            'approaching_retirement' => $approachingRetirement,
            'approaching_retirement_total' => $totalApproaching,
            'delinquent_members' => $delinquentMembers,
            'delinquent_members_total' => $totalDelinquent,
            'critical_checkbooks' => $criticalCheckbooks,
        ];
    }
}

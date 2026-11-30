<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\MonthlyClosing;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonthlyClosingController extends Controller
{
    /**
     * قائمة الشهور المحاسبية وسجل الإغلاقات (قراءة بلا آثار جانبية - MC-03)
     */
    public function index(Request $request): View
    {
        $year = (int) ($request->get('year', date('Y')));

        $closings = MonthlyClosing::where('year', $year)
            ->orderBy('month', 'asc')
            ->get();

        // قراءة كافة السنوات المالية المسجلة بالنظام لضمان ظهورها في القائمة المنسدلة
        $financialYears = \App\Models\FinancialPeriod::orderBy('year', 'desc')->pluck('year');
        $closingYears = MonthlyClosing::select('year')->distinct()->orderBy('year', 'desc')->pluck('year');
        $years = $financialYears->merge($closingYears)->unique()->sortDesc()->values();
        if ($years->isEmpty()) {
            $years = collect([$year]);
        }
        if (! $years->contains($year)) {
            $years->prepend($year);
        }

        $financialPeriod = \App\Models\FinancialPeriod::where('year', $year)->first();

        return view('monthly-closings.index', compact('closings', 'year', 'years', 'financialPeriod'));
    }

    /**
     * تهيئة شهور سنة مالية صراحةً عبر إجراء POST منفصل (MC-03)
     */
    public function initializeYear(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('financial_period.close') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتهيئة شهور السنة المالية.');

        $validated = $request->validate([
            'year' => 'required|integer|min:1994|max:2100',
        ]);

        $year = (int) $validated['year'];

        // التحقق من أن السنة المالية ليست مقفلة (MC-03)
        $financialPeriod = \App\Models\FinancialPeriod::where('year', $year)->first();
        if ($financialPeriod && $financialPeriod->status === 'closed') {
            return back()->with('error', "لا يمكن تهيئة شهور سنة مالية مقفلة بالفعل ({$year}).");
        }

        DB::transaction(function () use ($year) {
            for ($m = 1; $m <= 12; $m++) {
                $start = Carbon::createFromDate($year, $m, 1)->startOfMonth();
                $end = Carbon::createFromDate($year, $m, 1)->endOfMonth();
                MonthlyClosing::firstOrCreate(
                    ['year' => $year, 'month' => $m],
                    [
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'status' => 'open',
                        'created_by' => auth()->id(),
                    ]
                );
            }
        });

        return redirect()->route('monthly_closings.index', ['year' => $year])
            ->with('success', "تمت تهيئة شهور السنة المالية ({$year}) بنجاح.");
    }

    /**
     * فحص ومراجعة الشهر المحاسبي قبل الإقفال
     */
    public function show(MonthlyClosing $monthlyClosing): View
    {
        $data = $this->gatherMonthData($monthlyClosing->year, $monthlyClosing->month);

        return view('monthly-closings.show', compact('monthlyClosing', 'data'));
    }

    /**
     * تنفيذ إغلاق الشهر وقفل الحركات وتوليد اللقطة
     */
    public function executeClosing(Request $request, MonthlyClosing $monthlyClosing): RedirectResponse
    {
        $request->validate([
            'closing_notes' => 'nullable|string|max:1000',
        ]);

        // التحقق من أن السنة المالية مفتوحة وليست مقفلة (MC-03)
        $financialPeriod = \App\Models\FinancialPeriod::where('year', $monthlyClosing->year)->first();
        if ($financialPeriod && $financialPeriod->status === 'closed') {
            return back()->with('error', "لا يمكن إغلاق شهر تابع لسنة مالية مقفلة بالفعل ({$monthlyClosing->year}).");
        }

        $data = $this->gatherMonthData($monthlyClosing->year, $monthlyClosing->month);

        try {
            DB::transaction(function () use ($monthlyClosing, $data, $request) {
                $lockedClosing = MonthlyClosing::where('id', $monthlyClosing->id)->lockForUpdate()->firstOrFail();

                if ($lockedClosing->status === 'closed') {
                    throw new \DomainException('هذا الشهر مغلق بالفعل.');
                }

                $period = \App\Models\FinancialPeriod::where('year', $lockedClosing->year)->first();
                if ($period && $period->status === 'closed') {
                    throw new \DomainException("لا يمكن إغلاق شهر تابع لسنة مالية مقفلة ({$lockedClosing->year}).");
                }

                $lockedClosing->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                    'closed_by' => auth()->id(),
                    'closing_notes' => $request->closing_notes,
                    'summary_data' => $data,
                ]);

                // فتح أو تجهيز الشهر التالي تلقائياً إن كانت سنته مفتوحة
                $nextMonthDate = Carbon::createFromDate($lockedClosing->year, $lockedClosing->month, 1)->addMonth();
                $nextPeriod = \App\Models\FinancialPeriod::where('year', $nextMonthDate->year)->first();
                if (! $nextPeriod || $nextPeriod->status !== 'closed') {
                    MonthlyClosing::firstOrCreate(
                        ['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month],
                        [
                            'starts_at' => $nextMonthDate->copy()->startOfMonth(),
                            'ends_at' => $nextMonthDate->copy()->endOfMonth(),
                            'status' => 'open',
                            'created_by' => auth()->id(),
                        ]
                    );
                }
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('monthly_closings.show', $monthlyClosing)
            ->with('success', "تم إغلاق شهر ({$monthlyClosing->month}/{$monthlyClosing->year}) بنجاح وقفل كافة الحركات المالية التابعة له.");
    }

    /**
     * إعادة فتح الشهر (للمدراء فقط في الحالات الطارئة)
     */
    public function reopen(Request $request, MonthlyClosing $monthlyClosing): RedirectResponse
    {
        $request->validate([
            'reopen_reason' => 'required|string|min:5|max:1000',
        ], [
            'reopen_reason.required' => 'يجب إدخال سبب إعادة فتح الشهر المحاسبي بصورة واضحة لتوثيق التدقيق.',
            'reopen_reason.min' => 'يجب ألا يقل سبب إعادة الفتح عن 5 أحرف.',
        ]);

        try {
            DB::transaction(function () use ($monthlyClosing, $request) {
                $lockedClosing = MonthlyClosing::where('id', $monthlyClosing->id)->lockForUpdate()->firstOrFail();

                if ($lockedClosing->status !== 'closed') {
                    throw new \DomainException('الشهر غير مغلق.');
                }

                $period = \App\Models\FinancialPeriod::where('year', $lockedClosing->year)->first();
                if ($period && $period->status === 'closed') {
                    throw new \DomainException("لا يمكن إعادة فتح شهر تابع لسنة مالية مقفلة بالفعل ({$lockedClosing->year}). يجب إعادة فتح السنة أولاً.");
                }

                \App\Traits\HasApproval::checkNotSelf($lockedClosing->closed_by ?? $lockedClosing->created_by, auth()->id(), 'إعادة فتح الشهر المحاسبي');

                $lockedClosing->update([
                    'status' => 'open',
                    'closed_at' => null,
                    'closed_by' => null,
                    'summary_data' => null, // تفريغ اللقطة السابقة لضمان عدم طباعة بيانات قديمة بعد إعادة الفتح (MC-02)
                    'reopened_at' => now(),
                    'reopened_by' => auth()->id(),
                    'reopen_reason' => $request->reopen_reason,
                    'closing_notes' => trim(($lockedClosing->closing_notes ?? '').' | تم إعادة الفتح بواسطة '.auth()->user()->name.' لسبب: '.$request->reopen_reason),
                ]);
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "تمت إعادة فتح الشهر المحاسبي ({$monthlyClosing->month}/{$monthlyClosing->year}).");
    }

    /**
     * طباعة ملف إغلاق الشهر المحاسبي الشامل
     */
    public function printReport(MonthlyClosing $monthlyClosing): View
    {
        // إذا كان الشهر مفتوحاً أو معاد فتحه يتم تجميع البيانات الحية الطازجة دائماً (MC-02)
        $data = ($monthlyClosing->status === 'closed' && ! empty($monthlyClosing->summary_data))
            ? $monthlyClosing->summary_data
            : $this->gatherMonthData($monthlyClosing->year, $monthlyClosing->month);

        return view('monthly-closings.print', compact('monthlyClosing', 'data'));
    }

    /**
     * تجميع كافة البيانات والعمليات المحاسبية للشهر
     */
    private function gatherMonthData(int $year, int $month): array
    {
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth()->format('Y-m-d');
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');

        // 1. الاشتراكات المحصلة (مشتقة من قيود اليومية أو جدول الاشتراكات المسددة)
        $subsJournal = (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->whereBetween('journal_entries.date', [$startDate, $endDate])
            ->where('journal_entries.status', '!=', 'reversed')
            ->where('accounts.code', 'like', '4101%')
            ->selectRaw('SUM(journal_entry_lines.credit) - SUM(journal_entry_lines.debit) as total')
            ->value('total');

        $subsTableQuery = DB::table('monthly_subscriptions')
            ->where('is_paid', true)
            ->where(function ($q) use ($startDate, $endDate, $year, $month) {
                $q->whereBetween('deduction_date', [$startDate, $endDate])
                    ->orWhere(function ($sub) use ($year, $month) {
                        $sub->whereNull('deduction_date')
                            ->where('year', $year)
                            ->where('month', $month);
                    });
            });

        $totalSubscriptions = $subsJournal > 0 ? round((float) $subsJournal, 2) : round((float) $subsTableQuery->sum('subscription_amount'), 2);
        $subscriptionsCount = $subsTableQuery->count();

        // 2. القروض المنصرفة خلال الشهر (مشتقة من قيود اليومية أو تاريخ ومبلغ الصرف الفعلي)
        $loansDisbursedJournal = (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->whereBetween('journal_entries.date', [$startDate, $endDate])
            ->where('journal_entries.status', '!=', 'reversed')
            ->where('accounts.code', 'like', '1103%')
            ->where('journal_entries.reference_type', Loan::class)
            ->sum('journal_entry_lines.debit');

        $loansTableQuery = Loan::where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('check_issue_date', [$startDate, $endDate])
                ->orWhere(function ($sub) use ($startDate, $endDate) {
                    $sub->whereNull('check_issue_date')
                        ->whereBetween('loan_date', [$startDate, $endDate]);
                });
        })->whereIn('status', ['approved', 'active', 'completed', 'disbursed']);

        $totalLoansDisbursed = $loansDisbursedJournal > 0
            ? round((float) $loansDisbursedJournal, 2)
            : round((float) ($loansTableQuery->sum('requested_loan_amount') ?? 0), 2);
        $loansCount = $loansTableQuery->count();

        // 3. أقساط القروض المحصلة خلال الشهر (بالاعتماد على تاريخ السداد الفعلي paid_at / paid_date وقيود اليومية وليس تاريخ الاستحقاق due_date)
        $installmentsJournal = (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->whereBetween('journal_entries.date', [$startDate, $endDate])
            ->where('journal_entries.status', '!=', 'reversed')
            ->where('journal_entries.reference_type', LoanInstallment::class)
            ->where('journal_entry_lines.debit', '>', 0)
            ->sum('journal_entry_lines.debit');

        $installmentsTableQuery = LoanInstallment::where('is_paid', true)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('paid_at', [$startDate, $endDate])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->whereNull('paid_at')
                            ->whereBetween('paid_date', [$startDate, $endDate]);
                    });
            });

        $totalInstallmentsCollected = $installmentsJournal > 0
            ? round((float) $installmentsJournal, 2)
            : round((float) $installmentsTableQuery->sum('paid_amount'), 2);
        $installmentsCount = $installmentsTableQuery->count();

        // 4. المزايا التأمينية المنصرفة
        $benefitsJournal = (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->whereBetween('journal_entries.date', [$startDate, $endDate])
            ->where('journal_entries.status', '!=', 'reversed')
            ->where('accounts.code', 'like', '5101%')
            ->sum('journal_entry_lines.debit');

        $claimsTableQuery = BenefitClaim::whereBetween('settlement_date', [$startDate, $endDate])
            ->where('status', 'paid');

        $totalBenefitsPaid = $benefitsJournal > 0 ? round((float) $benefitsJournal, 2) : round((float) $claimsTableQuery->sum('calculated_amount'), 2);
        $benefitsCount = $claimsTableQuery->count();

        // 5. سندات القبض والصرف
        $vouchersPaid = (float) Voucher::whereBetween('voucher_date', [$startDate, $endDate])
            ->where('type', 'payment')->sum('amount');
        $vouchersReceived = (float) Voucher::whereBetween('voucher_date', [$startDate, $endDate])
            ->where('type', 'receipt')->sum('amount');

        // 6. قيود اليومية المحاسبية
        $entries = JournalEntry::whereBetween('date', [$startDate, $endDate])
            ->with('lines.account')
            ->get();
        $totalDebits = round((float) $entries->sum('total_debit'), 2);
        $totalCredits = round((float) $entries->sum('total_credit'), 2);

        // 7. أرصدة البنوك في نهاية الشهر المشتقة من واقع الدفاتر
        $banks = Bank::all()->map(fn ($b) => [
            'name' => $b->name,
            'account_number' => $b->account_number,
            'current_balance' => (float) $b->balanceAsOf($endDate),
        ])->all();

        // 8. صافي التدفق النقدي الشهري (مشتق من حركات حسابات البنوك والخزينة في دفتر اليومية مع استبعاد القيود المعكوسة)
        $bankDebits = (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->whereBetween('journal_entries.date', [$startDate, $endDate])
            ->where('journal_entries.status', '!=', 'reversed')
            ->whereNull('journal_entries.reversed_by_id')
            ->whereNull('journal_entries.reversal_of_id')
            ->where(function ($q) {
                $q->where('accounts.code', 'like', '1101%')
                    ->orWhere('accounts.code', 'like', '1102%');
            })
            ->sum('journal_entry_lines.debit');

        $bankCredits = (float) DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->whereBetween('journal_entries.date', [$startDate, $endDate])
            ->where('journal_entries.status', '!=', 'reversed')
            ->whereNull('journal_entries.reversed_by_id')
            ->whereNull('journal_entries.reversal_of_id')
            ->where(function ($q) {
                $q->where('accounts.code', 'like', '1101%')
                    ->orWhere('accounts.code', 'like', '1102%');
            })
            ->sum('journal_entry_lines.credit');

        if ($bankDebits > 0 || $bankCredits > 0) {
            $totalInflows = round($bankDebits, 2);
            $totalOutflows = round($bankCredits, 2);
            $netMonthlyCashFlow = round((float) bcsub((string) $totalInflows, (string) $totalOutflows, 4), 2);
        } else {
            // بديل العمليات المباشرة شامل السندات
            $vouchersPaidPosted = (float) Voucher::whereBetween('voucher_date', [$startDate, $endDate])
                ->where('type', 'payment')
                ->where('status', '!=', 'cancelled')
                ->sum('amount');
            $vouchersReceivedPosted = (float) Voucher::whereBetween('voucher_date', [$startDate, $endDate])
                ->where('type', 'receipt')
                ->where('status', '!=', 'cancelled')
                ->sum('amount');

            $totalInflows = round((float) bcadd(bcadd((string) $totalSubscriptions, (string) $totalInstallmentsCollected, 4), (string) $vouchersReceivedPosted, 4), 2);
            $totalOutflows = round((float) bcadd(bcadd((string) $totalLoansDisbursed, (string) $totalBenefitsPaid, 4), (string) $vouchersPaidPosted, 4), 2);
            $netMonthlyCashFlow = round((float) bcsub((string) $totalInflows, (string) $totalOutflows, 4), 2);
        }

        return [
            'period' => "{$month}/{$year}",
            'start_date' => $startDate,
            'end_date' => $endDate,
            'subscriptions' => [
                'total_amount' => $totalSubscriptions,
                'count' => $subscriptionsCount,
            ],
            'loans_disbursed' => [
                'total_amount' => $totalLoansDisbursed,
                'count' => $loansCount,
            ],
            'installments_collected' => [
                'total_amount' => $totalInstallmentsCollected,
                'count' => $installmentsCount,
            ],
            'benefits_paid' => [
                'total_amount' => $totalBenefitsPaid,
                'count' => $benefitsCount,
            ],
            'cash_flow' => [
                'total_inflows' => $totalInflows,
                'total_outflows' => $totalOutflows,
                'net_flow' => $netMonthlyCashFlow,
            ],
            'journal_entries' => [
                'count' => $entries->count(),
                'total_debit' => $totalDebits,
                'total_credit' => $totalCredits,
            ],
            'banks' => $banks,
        ];
    }
}

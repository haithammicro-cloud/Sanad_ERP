<?php

namespace App\Http\Controllers;

use App\Enums\InstallmentStatus;
use App\Enums\LoanStatus;
use App\Exports\InstallmentsTemplateExport;
use App\FinancialPeriodService;
use App\Imports\InstallmentsImport;
use App\Models\ActuarialStudy;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Department;
use App\Models\Entity;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanMemo;
use App\Models\LoanSettlement;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Voucher;
use App\Services\AcceleratedLoanSettlementService;
use App\Services\AccountingService;
use App\Services\FundConfigService;
use App\Services\LoanApprovalService;
use App\Services\LoanInstallmentService;
use App\Services\SequenceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class LoanController extends Controller
{
    // 1. شاشة المذكرات والقروض المعلقة
    public function approvals()
    {
        $pendingLoans = Loan::where('status', 'pending')
            ->whereNull('loan_memo_id')
            ->with('member')
            ->get();

        $memos = LoanMemo::with(['loans' => fn ($q) => $q->orderBy('id'), 'loans.member'])->orderBy('id', 'desc')->get();
        $checkbooks = Checkbook::with(['bank', 'checks' => fn ($q) => $q->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')])->get();
        $banks = Bank::all();

        return view('loans.approvals', compact('pendingLoans', 'memos', 'checkbooks', 'banks'));
    }

    // 2. طباعة المذكرة للاعتماد
    public function printMemo($id)
    {
        $memo = LoanMemo::with([
            'loans.member.departmentRef',
            'loans.member.jobTitleRef',
        ])->findOrFail($id);

        $memberIdsMissingPaid = $memo->loans
            ->filter(fn ($l) => ! $l->total_paid_subscriptions && $l->member_id)
            ->pluck('member_id')
            ->unique()
            ->values();

        $paidSubsByMember = $memberIdsMissingPaid->isNotEmpty()
            ? DB::table('monthly_subscriptions')
                ->whereIn('member_id', $memberIdsMissingPaid)
                ->where('is_paid', true)
                ->groupBy('member_id')
                ->selectRaw('member_id, SUM(subscription_amount) as paid_sum')
                ->pluck('paid_sum', 'member_id')
            : collect();

        $totals = [
            'paid_subscriptions' => 0.0,
            'allowed_amount' => 0.0,
            'requested_amount' => 0.0,
            'first_installment' => 0.0,
            'monthly_installment' => 0.0,
        ];

        foreach ($memo->loans as $loan) {
            $paidSubs = (float) ($loan->total_paid_subscriptions ?: ($paidSubsByMember[$loan->member_id] ?? 0));
            $allowedAmt = (float) ($loan->allowed_loan_amount ?: ($paidSubs * 0.75));
            $requestedAmt = (float) $loan->requested_loan_amount;
            $firstInst = (float) ($loan->first_installment ?: $loan->monthly_installment);
            $monthlyInst = (float) $loan->monthly_installment;

            $loan->setAttribute('computed_paid_subscriptions', $paidSubs);
            $loan->setAttribute('computed_allowed_amount', $allowedAmt);
            $loan->setAttribute('computed_first_installment', $firstInst);

            $totals['paid_subscriptions'] += $paidSubs;
            $totals['allowed_amount'] += $allowedAmt;
            $totals['requested_amount'] += $requestedAmt;
            $totals['first_installment'] += $firstInst;
            $totals['monthly_installment'] += $monthlyInst;
        }

        return view('loans.print_memo', compact('memo', 'totals'));
    }

    // 3. الاعتماد الشامل (إصدار شيكات متتالية، سندات صرف، قيود محاسبية، وجدول الأقساط)
    public function approveMemo(Request $request, $id, LoanApprovalService $approvalService)
    {
        $request->validate([
            'payment_method' => PaymentMethod::validationRule(required: false, onlyCodes: ['cheque', 'bank_transfer']),
            'checkbook_id' => 'nullable|exists:checkbooks,id',
            'bank_id' => 'nullable|exists:banks,id',
            'start_check_number' => 'nullable|string|max:50',
            'loan_checks' => 'nullable|array',
            'loan_checks.*' => 'nullable|string|max:50',
        ]);

        $memo = LoanMemo::with(['loans' => fn ($q) => $q->orderBy('id'), 'loans.member'])->findOrFail($id);
        $paymentMethod = $request->input('payment_method', ($request->filled('checkbook_id') ? 'cheque' : 'bank_transfer'));

        try {
            $approvalService->approveMemo(
                memo: $memo,
                paymentMethod: $paymentMethod,
                checkbookId: $request->filled('checkbook_id') ? (int) $request->checkbook_id : null,
                bankId: $request->filled('bank_id') ? (int) $request->bank_id : null,
                approverId: (int) auth()->id(),
                startCheckNumber: $request->input('start_check_number') ?: null,
                loanCheckNumbers: $request->input('loan_checks', [])
            );

            return back()->with('success', 'تم اعتماد المذكرة، إصدار الشيكات، تسجيل القيود المحاسبية، وتوليد جدول الأقساط بنجاح.');
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // 4. إنشاء مذكرة جديدة أو الضم لمذكرة مسودة قائمة
    public function storeMemo(Request $request)
    {
        $request->validate([
            'loan_ids' => 'required|array|min:1',
            'loan_ids.*' => 'integer|exists:loans,id',
            'target_memo_id' => 'required',
        ]);

        // تحقق صارم من أهلية القروض المطلوب ضمها (LN-07): يجب أن تكون pending وغير مربوطة بمذكرة أخرى
        $invalidLoans = Loan::whereIn('id', $request->loan_ids)
            ->where(function ($q) use ($request) {
                $q->where('status', '!=', 'pending');
                if ($request->target_memo_id !== 'new') {
                    $q->orWhere(function ($sq) use ($request) {
                        $sq->whereNotNull('loan_memo_id')
                            ->where('loan_memo_id', '!=', $request->target_memo_id);
                    });
                } else {
                    $q->orWhereNotNull('loan_memo_id');
                }
            })->pluck('id')->toArray();

        if (! empty($invalidLoans)) {
            return back()->with('error', 'تعذر ضم القروض: بعض القروض المحددة ليست بحالة انتظار (pending) أو مربوطة بالفعل بمذكرات أخرى.');
        }

        if ($request->target_memo_id !== 'new') {
            $memo = LoanMemo::findOrFail($request->target_memo_id);
            if ($memo->status != 'draft') {
                return back()->with('error', 'لا يمكن الإضافة لمذكرة معتمدة.');
            }

            Loan::whereIn('id', $request->loan_ids)->update(['loan_memo_id' => $memo->id]);

            return back()->with('success', "تمت إضافة القروض المحددة إلى المذكرة ({$memo->serial_number}) بنجاح.");
        }

        $serialNumber = app(SequenceService::class)->nextLoanMemoSerial();

        DB::transaction(function () use ($request, $serialNumber) {
            $memo = LoanMemo::create([
                'serial_number' => $serialNumber,
                'memo_date' => date('Y-m-d'),
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            Loan::whereIn('id', $request->loan_ids)->update(['loan_memo_id' => $memo->id]);
        });

        return back()->with('success', 'تم إنشاء مذكرة القروض برقم '.$serialNumber.' بنجاح.');
    }

    // 5. استبعاد قرض فردي من المذكرة
    public function removeLoanFromMemo($loanId)
    {
        $loan = Loan::findOrFail($loanId);

        if ($loan->status !== 'pending') {
            return back()->with('error', 'لا يمكن استبعاد قرض تم اعتماده أو صرفه بالفعل.');
        }

        if ($loan->memo && $loan->memo->status != 'draft') {
            return back()->with('error', 'لا يمكن تعديل أو استبعاد قرض من مذكرة تم اعتمادها بالفعل.');
        }

        $loan->update(['loan_memo_id' => null]);

        return back()->with('success', 'تم استبعاد القرض وإعادته لقائمة الانتظار بنجاح.');
    }

    // 5.ب حذف مذكرة قروض مسودة وإعادة القروض لقائمة الانتظار (LN-11)
    public function destroyMemo($id)
    {
        $memo = LoanMemo::with('loans')->findOrFail($id);

        if ($memo->status !== 'draft') {
            return back()->with('error', 'لا يمكن حذف مذكرة تم اعتمادها أو معالجتها.');
        }

        $hasNonPendingLoans = $memo->loans()->where('status', '!=', 'pending')->exists();
        if ($hasNonPendingLoans) {
            return back()->with('error', 'لا يمكن حذف المذكرة لاحتوائها على قروض معتمدة أو نشطة.');
        }

        DB::transaction(function () use ($memo) {
            $detachedCount = $memo->loans()->count();
            Loan::where('loan_memo_id', $memo->id)->update(['loan_memo_id' => null]);
            $memo->delete();

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'loan_memo.destroy',
                'route_name' => 'loans.memos.destroy',
                'method' => 'DELETE',
                'ip_address' => request()->ip(),
                'auditable_type' => LoanMemo::class,
                'auditable_id' => $memo->id,
                'metadata' => [
                    'serial_number' => $memo->serial_number,
                    'detached_loans_count' => $detachedCount,
                ],
            ]);
        });

        return back()->with('success', 'تم حذف مذكرة القروض بنجاح وإعادة القروض لقائمة الانتظار.');
    }

    // 6. عرض سجل القروض مع محرك البحث الشامل
    public function index(Request $request)
    {
        $query = Loan::with(['member', 'checks', 'settlement'])->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('member', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('check_number')) {
            $query->where('check_number', 'like', '%'.$request->check_number.'%');
        }

        $loans = $query->paginate(20)->appends($request->all());

        return view('loans.index', compact('loans'));
    }

    // 7. إنشاء طلب قرض
    public function create($memberId = null)
    {
        // 1. الشاشة الافتراضية للبحث
        if (! $memberId) {
            return view('loans.create', [
                'member' => null,
                'totalPaidSubscriptions' => 0,
                'allowedLoanAmount' => 0,
                'interestRate' => (float) $this->settingValue('loan_interest_rate', 12.5),
                'maxDuration' => (int) $this->settingValue('loan_max_duration_months', 36),
            ]);
        }

        $member = Member::with(['departmentRef', 'entityRef'])->findOrFail($memberId);

        // [الحاجز الأمني 1]: التحقق من عدم وجود قروض معلقة أو قيد الإجراء
        $hasPendingLoan = Loan::where('member_id', $member->id)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($hasPendingLoan) {
            return redirect()->route('loans.index')->with('error', 'رفض أمني: هذا العضو لديه طلب قرض قيد الإجراء أو الاعتماد. لا يمكن تقديم طلب جديد حتى يتم البت فيه.');
        }

        // فحص وجود قرض نشط مؤهل لإعادة التمويل والمقاصة
        $activeLoan = Loan::with('installments')
            ->where('member_id', $member->id)
            ->where('status', 'active')
            ->first();

        $settlementPayoff = 0;
        $unpaidPrincipal = 0;
        $waivedInterest = 0;
        $delayPenalty = 0;
        $remainingMonthsCount = 0;

        if ($activeLoan) {
            $unpaidInstallments = $activeLoan->installments->where('is_paid', false);
            $unpaidPrincipal = round((float) $unpaidInstallments->sum('principal_amount'), 2);
            $waivedInterest = round((float) $unpaidInstallments->sum('interest_amount'), 2);
            $delayPenalty = round((float) $unpaidInstallments->sum('delay_penalty'), 2);
            $settlementPayoff = round($unpaidPrincipal + $delayPenalty, 2);
            $remainingMonthsCount = $unpaidInstallments->count();
        }

        // 2. جلب إجمالي الاشتراكات المسددة
        $totalPaidSubscriptions = DB::table('monthly_subscriptions')
            ->where('member_id', $member->id)
            ->where('is_paid', 1)
            ->sum('subscription_amount');

        // 3. القاعدة: يسمح بصرف قرض لا يتعدى النسبة المقررة بلائحة الصندوق (افتراضياً 75%)
        $memberLoanPercentage = (string) $this->settingValue('max_loan_percentage_member', 75);
        $baseAllowedAmount = bcdiv(bcmul((string) $totalPaidSubscriptions, $memberLoanPercentage, 4), '100', 4);
        $units = bcdiv($baseAllowedAmount, '500', 0);
        $allowedLoanAmount = (float) bcmul($units, '500', 2);

        // 5. الثوابت المقروءة من إعدادات اللائحة المعتمدة
        $interestRate = (float) $this->settingValue('loan_interest_rate', 12.5);
        $maxDuration = (int) $this->settingValue('loan_max_duration_months', 36);

        return view('loans.create', compact(
            'member',
            'totalPaidSubscriptions',
            'allowedLoanAmount',
            'interestRate',
            'maxDuration',
            'activeLoan',
            'settlementPayoff',
            'unpaidPrincipal',
            'waivedInterest',
            'delayPenalty',
            'remainingMonthsCount'
        ));
    }

    /**
     * طباعة بيان عروض ومقارنة مدد سداد القرض للمشترك (Quotation & Comparison Statement)
     */
    public function printQuotation(Request $request, $memberId)
    {
        $member = Member::with(['departmentRef', 'entityRef'])->findOrFail($memberId);

        // 1. جلب إجمالي الاشتراكات المسددة
        $totalPaidSubscriptions = (float) DB::table('monthly_subscriptions')
            ->where('member_id', $member->id)
            ->where('is_paid', 1)
            ->sum('subscription_amount');

        // 2. حساب الحد الأقصى المسموح للقرض (75% مقربة لوحدات 500 ج.م)
        $memberLoanPercentage = (string) $this->settingValue('max_loan_percentage_member', 75);
        $baseAllowedAmount = bcdiv(bcmul((string) $totalPaidSubscriptions, $memberLoanPercentage, 4), '100', 4);
        $units = bcdiv($baseAllowedAmount, '500', 0);
        $allowedLoanAmount = (float) bcmul($units, '500', 2);

        // 3. معدل الفائدة وأقصى مدة
        $interestRate = (float) $this->settingValue('loan_interest_rate', 12.5);
        $maxDuration = (int) $this->settingValue('loan_max_duration_months', 36);

        // 4. فحص وجود قرض نشط مؤهل للتسوية بالمقاصة
        $activeLoan = Loan::with('installments')
            ->where('member_id', $member->id)
            ->where('status', 'active')
            ->first();

        $settlementPayoff = 0;
        $unpaidPrincipal = 0;
        $waivedInterest = 0;
        $delayPenalty = 0;
        $remainingMonthsCount = 0;
        $settlementMode = $request->input('settlement_mode', 'without_interest');

        if ($activeLoan) {
            $unpaidInstallments = $activeLoan->installments->where('is_paid', false);
            $unpaidPrincipal = round((float) $unpaidInstallments->sum('principal_amount'), 2);
            $waivedInterest = round((float) $unpaidInstallments->sum('interest_amount'), 2);
            $delayPenalty = round((float) $unpaidInstallments->sum('delay_penalty'), 2);
            
            if ($settlementMode === 'with_interest') {
                $settlementPayoff = round($unpaidPrincipal + $waivedInterest + $delayPenalty, 2);
            } else {
                $settlementPayoff = round($unpaidPrincipal + $delayPenalty, 2);
            }
            $remainingMonthsCount = $unpaidInstallments->count();
        }

        // المبلغ المطلوب للمقارنة: إذا تم تمريره في الطلب، أو الافتراضي هو الحد الأقصى المسموح
        $requestedAmount = $request->filled('amount') && (float) $request->amount > 0
            ? min((float) $request->amount, $allowedLoanAmount)
            : $allowedLoanAmount;

        if ($requestedAmount <= 0) {
            $requestedAmount = $allowedLoanAmount > 0 ? $allowedLoanAmount : 10000;
        }

        // 5. توليد شرائح المقارنة: دعم التحديد المرن للمدد من الطلب
        $standardTiers = [12, 18, 24, 30, 36];
        if ($request->filled('durations')) {
            $requestedDurations = array_values(array_filter(array_map('intval', explode(',', $request->input('durations')))));
            if (!empty($requestedDurations)) {
                $standardTiers = $requestedDurations;
            }
        }
        $tiers = array_values(array_filter($standardTiers, fn ($m) => $m > 0));
        if (empty($tiers)) {
            $tiers = [12, 18, 24, 30, 36];
        }

        $fundConfigService = app(FundConfigService::class);
        $comparisonTiers = [];

        foreach ($tiers as $months) {
            $annualRate = bcdiv((string) $interestRate, '100', 6);
            $durationYears = bcdiv((string) $months, '12', 6);
            $interestFactor = bcmul($annualRate, $durationYears, 6);
            $interestAmount = round((float) bcmul((string) $requestedAmount, $interestFactor, 4), 2);
            $totalWithInterest = round($requestedAmount + $interestAmount, 2);

            $schedule = $fundConfigService->calculateLoanInstallmentSchedule(
                $requestedAmount,
                $totalWithInterest,
                $months,
                now()
            );

            $monthlyInstallment = $schedule['regular_total'];
            $firstInstallment = $schedule['first_total'];

            $netDisbursed = $settlementPayoff > 0
                ? max(0, round($requestedAmount - $settlementPayoff, 2))
                : $requestedAmount;

            $comparisonTiers[] = [
                'months' => $months,
                'years_label' => ($months / 12) == 1 ? 'سنة واحدة' : (($months / 12) == 2 ? 'سنتان' : (($months / 12) == 3 ? '3 سنوات' : ($months / 12).' سنة')),
                'principal' => $requestedAmount,
                'interest_rate' => $interestRate,
                'interest_amount' => $interestAmount,
                'total_amount' => $totalWithInterest,
                'monthly_installment' => $monthlyInstallment,
                'first_installment' => $firstInstallment,
                'net_disbursed' => $netDisbursed,
            ];
        }

        return view('loans.print_quotation', compact(
            'member',
            'totalPaidSubscriptions',
            'allowedLoanAmount',
            'requestedAmount',
            'interestRate',
            'maxDuration',
            'activeLoan',
            'settlementPayoff',
            'unpaidPrincipal',
            'waivedInterest',
            'delayPenalty',
            'remainingMonthsCount',
            'comparisonTiers',
            'settlementMode'
        ));
    }

    // 8. حفظ طلب القرض
    public function store(Request $request)
    {
        $request->validate([
            'member_id' => 'required|exists:members,id',
            'requested_loan_amount' => 'required|numeric|min:0.01',
            'duration_months' => 'required|integer|min:1|max:'.min((int) $this->settingValue('loan_max_duration_months', 36, $request->loan_date), 36),
            'loan_date' => 'required|date',
            'is_refinance' => 'nullable|boolean',
            'settled_loan_id' => 'nullable|exists:loans,id',
        ]);

        return DB::transaction(function () use ($request) {
            // قفل تشاؤمي على سجل العضو لمنع أي سباق تزامني لفتح أكثر من قرض (G3A-01)
            $member = Member::where('id', $request->member_id)->lockForUpdate()->firstOrFail();

            $isRefinance = $request->boolean('is_refinance');
            $settledLoanId = $request->input('settled_loan_id');
            $settlementPayoff = 0;
            $unpaidPrincipal = 0;
            $waivedInterest = 0;
            $netDisbursed = null;

            if ($isRefinance) {
                if (! $settledLoanId) {
                    return redirect()->back()->withErrors(['error' => 'يرجى تحديد القرض القائم المراد تسويته بالمقاصة.']);
                }

                $hasOtherPendingLoan = Loan::where('member_id', $member->id)
                    ->whereIn('status', ['pending', 'approved'])
                    ->lockForUpdate()
                    ->exists();

                if ($hasOtherPendingLoan) {
                    return redirect()->route('loans.index')->with('error', 'رفض أمني: العضو لديه طلب قرض آخر قيد المراجعة أو الاعتماد.');
                }

                $activeLoan = Loan::with('installments')
                    ->where('id', $settledLoanId)
                    ->where('member_id', $member->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (! $activeLoan) {
                    return redirect()->back()->withErrors(['error' => 'تعذر العثور على القرض القائم أو أن حالته لا تسمح بالسداد المعجل والمقاصة.']);
                }

                $unpaidInstallments = $activeLoan->installments->where('is_paid', false);
                $unpaidPrincipal = round((float) $unpaidInstallments->sum('principal_amount'), 2);
                $waivedInterest = round((float) $unpaidInstallments->sum('interest_amount'), 2);
                $delayPenalty = round((float) $unpaidInstallments->sum('delay_penalty'), 2);

                $settlementMode = $request->input('settlement_mode', 'without_interest');
                $settlementInterest = 0.0;
                $settlementWaivedInterest = $waivedInterest;

                if ($settlementMode === 'with_interest') {
                    $settlementPayoff = round($unpaidPrincipal + $waivedInterest + $delayPenalty, 2);
                    $settlementInterest = $waivedInterest;
                    $settlementWaivedInterest = 0.0;
                } else {
                    $settlementPayoff = round($unpaidPrincipal + $delayPenalty, 2);
                }

                $requestedAmount = (string) $request->requested_loan_amount;

                if (bccomp($requestedAmount, (string) $settlementPayoff, 2) <= 0) {
                    return redirect()->back()->withErrors(['error' => 'مبلغ القرض الجديد المطلوب ('.number_format($requestedAmount, 2).' ج.م) يجب أن يكون أكبر من إجمالي مبلغ تسوية القرض القائم ('.number_format($settlementPayoff, 2).' ج.م) لصرف صافي التمويل للعضو.']);
                }

                $netDisbursed = round((float) $requestedAmount - (float) $settlementPayoff, 2);
            } else {
                // [الحاجز الأمني 2]: حماية ثنائية بقفل تشاؤمي لمنع إنشاء قرض ثانٍ
                $hasActiveLoan = Loan::where('member_id', $member->id)
                    ->whereIn('status', ['pending', 'approved', 'active'])
                    ->lockForUpdate()
                    ->exists();

                if ($hasActiveLoan) {
                    return redirect()->route('loans.index')->with('error', 'خطأ فادح: محاولة احتيال أو تجاوز للائحة. العضو لديه قرض قائم بالفعل.');
                }
            }

            $totalPaidSubscriptions = DB::table('monthly_subscriptions')
                ->where('member_id', $member->id)
                ->where('is_paid', true)
                ->sum('subscription_amount');
            $loanDate = $request->loan_date ? \Carbon\Carbon::parse($request->loan_date) : now();
            $memberLoanPercentage = (string) $this->settingValue('max_loan_percentage_member', 75, $loanDate);
            $baseAllowed = bcdiv(bcmul((string) $totalPaidSubscriptions, $memberLoanPercentage, 4), '100', 4);
            $units = bcdiv($baseAllowed, '500', 0);
            $allowedLoanAmount = (float) bcmul($units, '500', 2);
            $requestedAmount = (string) $request->requested_loan_amount;
            $interestRate = (string) $this->settingValue('loan_interest_rate', 12.5, $loanDate);

            if (bccomp($requestedAmount, (string) $allowedLoanAmount, 2) > 0) {
                return redirect()->back()->withErrors(['error' => 'قيمة القرض المطلوبة تتجاوز الحد المسموح به بناءً على الاشتراكات المسددة.']);
            }

            $durationMonths = (int) $request->duration_months;
            $annualRate = bcdiv($interestRate, '100', 4);
            $durationYears = bcdiv((string) $durationMonths, '12', 4);
            $interestFactor = bcmul($annualRate, $durationYears, 4);
            $multiplier = bcadd('1', $interestFactor, 4);
            $totalAmount = round((float) bcmul($requestedAmount, $multiplier, 4), 2);

            $schedule = app(FundConfigService::class)->calculateLoanInstallmentSchedule(
                $requestedAmount,
                $totalAmount,
                $durationMonths,
                $loanDate
            );
            $monthlyInstallment = $schedule['regular_total'];
            $firstInstallment = $schedule['first_total'];

            Loan::create([
                'member_id' => $member->id,
                'total_paid_subscriptions' => $totalPaidSubscriptions,
                'allowed_loan_amount' => $allowedLoanAmount,
                'requested_loan_amount' => $requestedAmount,
                'interest_rate' => $interestRate,
                'duration_months' => $request->duration_months,
                'total_amount_with_interest' => $totalAmount,
                'monthly_installment' => $monthlyInstallment,
                'first_installment' => $firstInstallment,
                'loan_date' => $request->loan_date,
                'status' => 'pending',
                'is_refinance' => $isRefinance,
                'settled_loan_id' => $settledLoanId,
                'settlement_amount' => $settlementPayoff,
                'settlement_principal' => $unpaidPrincipal,
                'settlement_interest' => $settlementInterest ?? 0,
                'settlement_waived_interest' => $settlementWaivedInterest ?? $waivedInterest,
                'net_disbursed_amount' => $netDisbursed,
                'created_by' => auth()->id(),
            ]);

            return redirect()->route('loans.approvals')->with('success', 'تم حفظ طلب القرض وإرساله للاعتماد.');
        });
    }

    // 9. اعتماد طلب القرض الفردي
    public function approve(Request $request, $id, LoanApprovalService $approvalService)
    {
        $validated = $request->validate([
            'payment_method' => PaymentMethod::validationRule(required: false, onlyCodes: ['cheque', 'bank_transfer']),
            'checkbook_id' => 'nullable|exists:checkbooks,id',
            'bank_id' => 'nullable|exists:banks,id',
            'check_number' => 'nullable|string|max:50',
            'manual_check_number' => 'nullable|string|max:50',
            'check_id' => 'nullable|integer',
        ]);

        try {
            $loan = Loan::with(['member.department', 'installments'])->findOrFail($id);
            $paymentMethod = $request->input('payment_method', ($request->filled('checkbook_id') ? 'cheque' : 'cheque'));
            $checkbookId = $request->filled('checkbook_id') ? (int) $request->checkbook_id : null;
            $bankId = $request->filled('bank_id') ? (int) $request->bank_id : null;
            $manualCheckNumber = $request->input('check_number') ?: ($request->input('manual_check_number') ?: null);
            $manualCheckId = $request->filled('check_id') ? (int) $request->input('check_id') : null;

            $result = $approvalService->approveSingleLoan(
                loan: $loan,
                approverId: (int) auth()->id(),
                paymentMethod: $paymentMethod,
                checkbookId: $checkbookId,
                bankId: $bankId,
                manualCheckNumber: $manualCheckNumber,
                manualCheckId: $manualCheckId
            );
            $check = $result['check'];
            $entry = $result['journal_entry'];
            $checkNumber = $check?->check_number ?? $result['check_number'] ?? $loan->check_number;

            if ($request->boolean('return_to_loan') || $request->input('redirect_to') === 'loans.show') {
                return redirect()->route('loans.show', $loan->id)->with('success', 'تم اعتماد القرض، وإصدار '.($check ? 'الشيك رقم ('.$checkNumber.')' : 'التحويل رقم ('.$checkNumber.')').'، وتوليد الأقساط بنجاح.');
            }

            return redirect()->route('accounting.voucher.print', [
                'id' => $entry->id,
                'law_text' => 'تم اعتماد وصرف القرض للعضو المذكور بموجب '.($check ? 'شيك رقم ('.$checkNumber.')' : 'تحويل رقم ('.$checkNumber.')').' بناءً على استيفاء الشروط وتسديد الحد الأدنى من الاشتراكات المقررة باللائحة.',
            ])->with('success', 'تم اعتماد القرض، وإصدار '.($check ? 'الشيك رقم ('.$checkNumber.')' : 'التحويل رقم ('.$checkNumber.')').'، وتوليد الأقساط بنجاح.');
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // 10. رفض طلب القرض
    public function reject($id): RedirectResponse
    {
        return DB::transaction(function () use ($id): RedirectResponse {
            $loan = Loan::query()->lockForUpdate()->findOrFail($id);
            if ($loan->status !== 'pending') {
                return back()->withErrors(['error' => 'لا يمكن رفض هذا الطلب في حالته الحالية.']);
            }

            \App\Traits\HasApproval::checkNotSelf($loan->created_by, auth()->id(), 'رفض طلب القرض');

            $loan->update(['status' => LoanStatus::REJECTED->value]);

            return redirect()->route('loans.approvals')->with('success', 'تم رفض طلب القرض بنجاح.');
        });
    }

    // 11. تطبيق غرامات التأخير (قابلة للضبط من الإعدادات: تراكمية شهرية أو مقطوعة على إجمالي المتأخرات)
    public function applyDelayPenalties(LoanInstallmentService $installmentService)
    {
        $installmentService->applyDelayPenalties();

        return redirect()->back()->with('success', 'تم فحص وتطبيق مصروف التأخير على الأقساط المتأخرة بنجاح.');
    }

    // 12. تقرير وجدول الأقساط
    public function installmentsReport($id)
    {
        $loan = Loan::with(['member.department', 'installments' => function ($q) {
            $q->orderBy('installment_number', 'asc');
        }])->findOrFail($id);

        $principal = (string) $loan->requested_loan_amount;
        $total = (string) $loan->total_amount_with_interest;
        $interest = round((float) bcsub($total, $principal, 4), 2);
        $duration = (int) $loan->duration_months;

        $schedule = app(FundConfigService::class)->calculateLoanInstallmentSchedule(
            $principal,
            $total,
            $duration,
            $loan->loan_date
        );
        $regularTotal = $schedule['regular_total'];
        $firstTotal = $schedule['first_total'];

        $isProjected = false;

        if ($loan->installments->isNotEmpty()) {
            $installments = $loan->installments;

            $firstInst = $installments->firstWhere('installment_number', 1);
            if ($firstInst) {
                // التصحيح: جمع أصل المبلغ والفائدة بدلاً من البحث عن عمود غير موجود
                $firstTotal = round((float) bcadd((string) $firstInst->principal_amount, (string) $firstInst->interest_amount, 4), 2);
            }

            if ($installments->count() > 1) {
                $secondInst = $installments->where('installment_number', '>', 1)->first();
                if ($secondInst) {
                    $regularTotal = round((float) bcadd((string) $secondInst->principal_amount, (string) $secondInst->interest_amount, 4), 2);
                }
            }
        } else {
            $isProjected = true;
            $installments = collect();
            $startDate = $loan->loan_date ? Carbon::parse($loan->loan_date) : now();

            for ($i = 1; $i <= $duration; $i++) {
                $dueDate = $startDate->copy()->addMonths($i)->format('Y-m-d');
                $row = $schedule['rows'][$i] ?? ['principal' => 0.0, 'interest' => 0.0, 'total' => 0.0];

                $installments->push((object) [
                    'installment_number' => $i,
                    'due_date' => $dueDate,
                    'principal_amount' => $row['principal'],
                    'interest_amount' => $row['interest'],
                    'penalty_amount' => 0,
                    'total_installment' => $row['total'],
                    'is_paid' => false,
                    'paid_at' => null,
                ]);
            }
        }

        $totalPaidAll = 0.0;
        $totalPenaltyAll = 0.0;
        $totalRemainingAll = 0.0;
        $paidInstallmentsCount = 0;
        $partialInstallmentsCount = 0;
        $unpaidInstallmentsCount = 0;
        $installmentSummaries = [];

        foreach ($installments as $idx => $instItem) {
            $itemPrin = (float) ($instItem->principal_amount ?? 0);
            $itemInt = (float) ($instItem->interest_amount ?? 0);
            $itemPen = (float) (($instItem->penalty_amount ?? 0) > 0 ? $instItem->penalty_amount : ($instItem->delay_penalty ?? 0));
            $itemBaseReq = ($itemPrin > 0 || $itemInt > 0)
                ? round((float) bcadd((string) $itemPrin, (string) $itemInt, 4), 2)
                : (float) ($instItem->amount ?? ($instItem->installment_amount ?? 0));
            // إجمالي المطلوب للقسط شامل أصل القسط والفائدة والغرامة مرة واحدة فقط
            $itemReq = round((float) bcadd((string) $itemBaseReq, (string) $itemPen, 4), 2);
            $isItemPaid = (bool) ($instItem->is_paid ?? false) || (($instItem->status ?? '') === 'paid');
            $itemPaid = $isItemPaid
                ? (float) (($instItem->paid_amount ?? 0) > 0 ? $instItem->paid_amount : $itemReq)
                : (float) ($instItem->paid_amount ?? 0);
            $itemRem = $isItemPaid ? 0.0 : max(0.0, round((float) bcsub((string) $itemReq, (string) $itemPaid, 4), 2));
            $isPartial = ! $isItemPaid && $itemPaid > 0;

            $installmentSummaries[$idx] = [
                'principal' => $itemPrin,
                'interest' => $itemInt,
                'penalty' => $itemPen,
                'required' => $itemReq,
                'is_paid' => $isItemPaid,
                'paid' => $itemPaid,
                'remaining' => $itemRem,
                'is_partial' => $isPartial,
            ];

            $totalPaidAll += $itemPaid;
            $totalPenaltyAll += $itemPen;
            $totalRemainingAll += $itemRem;

            if ($isItemPaid) {
                $paidInstallmentsCount++;
            } elseif ($isPartial) {
                $partialInstallmentsCount++;
            } else {
                $unpaidInstallmentsCount++;
            }
        }

        return view('loans.installments_report', compact(
            'loan',
            'installments',
            'principal',
            'interest',
            'total',
            'duration',
            'firstTotal',
            'regularTotal',
            'isProjected',
            'totalPaidAll',
            'totalPenaltyAll',
            'totalRemainingAll',
            'paidInstallmentsCount',
            'partialInstallmentsCount',
            'unpaidInstallmentsCount',
            'installmentSummaries'
        ));
    }

    // 13. السداد المعجل
    public function settlementForm(Loan $loan)
    {
        $loan->load(['member', 'installments']);

        return view('loans.settle', compact('loan'));
    }

    public function settle(Request $request, Loan $loan, AcceleratedLoanSettlementService $service, FinancialPeriodService $periods): RedirectResponse
    {
        $validated = $request->validate([
            'settlement_date' => 'required|date',
            'include_future_interest' => 'required|boolean',
            'delay_penalty_responsibility' => 'required|in:member,fund,none',
            'payment_method' => PaymentMethod::validationRule(),
            'exempt_months' => 'nullable|integer|min:0',
        ]);
        $periods->assertOpen($validated['settlement_date']);

        $exemptMonths = $request->filled('exempt_months') ? (int) $validated['exempt_months'] : null;

        try {
            $settlement = $service->settle(
                $loan,
                Carbon::parse($validated['settlement_date']),
                (bool) $validated['include_future_interest'],
                $validated['delay_penalty_responsibility'],
                $validated['payment_method'],
                $exemptMonths
            );

            return redirect()->route('loans.index')->with('success', 'تم تنفيذ السداد المعجل وإصدار سند القبض والمخالصة رقم '.$settlement->clearance_number.'.');
        } catch (\Throwable $exception) {
            return back()->withErrors(['error' => $exception->getMessage()])->withInput();
        }
    }

    public function settlementShow(LoanSettlement $settlement)
    {
        $settlement->load(['loan.member', 'member', 'voucher']);

        return view('loans.settlement', compact('settlement'));
    }

    // 14. حذف أو إلغاء القرض وعكس كافة القيود المحاسبية ومعالجة الشيكات غير المصروفة قبل التسليم
    public function destroy(
        $id,
        ?\App\Services\LoanCancellationService $cancellationService = null,
        ?FinancialPeriodService $periods = null,
        ?AccountingService $accountingService = null
    ): RedirectResponse {
        $req = request();
        $validated = $req->validate([
            'cancel_mode' => 'nullable|in:delete,revert_pending',
            'check_action' => 'nullable|in:cancel,release',
            'cancellation_reason' => 'nullable|string|max:500',
        ]);

        $cancellationService = $cancellationService ?? new \App\Services\LoanCancellationService(
            $periods ?? app(FinancialPeriodService::class),
            $accountingService ?? app(AccountingService::class)
        );

        $loan = Loan::with(['installments.journalEntry', 'settlement', 'checks'])->findOrFail($id);

        try {
            $result = $cancellationService->cancel($loan, $validated, auth()->user());

            if ($result['cancel_mode'] === 'revert_pending') {
                return redirect()
                    ->route('loans.show', $loan->id)
                    ->with('success', 'تم إلغاء صرف القرض وعكس القيود المحاسبية وإرجاع الطلب لحالة الانتظار بنجاح.');
            }

            return redirect()
                ->route('loans.index')
                ->with('success', 'تم حذف القرض وعكس كافة القيود المحاسبية المرتبطة به بنجاح.');
        } catch (\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    private function settingValue(string $key, mixed $fallback, \Carbon\Carbon|\DateTimeInterface|string|null $date = null): mixed
    {
        $d = $date ? \Carbon\Carbon::parse($date) : \Carbon\Carbon::today();

        // 1. الأسبقية الأولى: الدراسة الاكتوارية السارية تاريخياً في تاريخ العملية (SET-04 / LN-09)
        $study = app(FundConfigService::class)->actuarialStudyAsOf($d);
        if ($study) {
            if ($key === 'max_loan_percentage_member' && $study->max_loan_percentage_of_contributions !== null) {
                return (float) $study->max_loan_percentage_of_contributions;
            }
            if (($key === 'loan_max_duration_months' || $key === 'loan_max_term_months') && $study->max_loan_duration_months !== null) {
                return (int) $study->max_loan_duration_months;
            }
            if ($key === 'loan_interest_rate' && $study->loan_interest_rate !== null) {
                return (float) $study->loan_interest_rate;
            }
            if ($key === 'loan_delay_rate' && $study->loan_delay_penalty_rate !== null) {
                return (float) $study->loan_delay_penalty_rate;
            }
        }

        $bylawKey = match ($key) {
            'loan_max_duration_months' => 'loan_max_term_months',
            'loan_max_term_months' => 'loan_max_duration_months',
            default => $key,
        };

        // 2. الأسبقية الثانية: جدول الإعدادات التشغيلية النشطة في النظام (Settings)
        $settingVal = Setting::where('key', $key)->value('value');
        if ($settingVal === null && $bylawKey !== $key) {
            $settingVal = Setting::where('key', $bylawKey)->value('value');
        }
        if ($settingVal !== null) {
            return is_numeric($settingVal) ? (float) $settingVal : $settingVal;
        }

        // 3. الأسبقية الثالثة: النسخة اللائحية السارية وقواعد اللائحة التأسيسية 1994 (FundConfigService::ruleAsOf)
        try {
            $ruleVal = app(FundConfigService::class)->ruleAsOf($key, $d, null);
        } catch (\App\Exceptions\BylawRuleMissingException $e) {
            $ruleVal = null;
        }

        if ($ruleVal === null && $bylawKey !== $key) {
            try {
                $ruleVal = app(FundConfigService::class)->ruleAsOf($bylawKey, $d, null);
            } catch (\App\Exceptions\BylawRuleMissingException $e) {
                $ruleVal = null;
            }
        }

        if ($ruleVal !== null) {
            return is_numeric($ruleVal) ? (float) $ruleVal : $ruleVal;
        }

        // 4. القيمة الاحتياطية
        return $fallback;
    }

    // 15. تحصيل القسط اليدوي الفردي الأصلي
    public function payInstallment($id, LoanInstallmentService $installmentService)
    {
        try {
            $result = $installmentService->payInstallment((int) $id);
            $entry = $result['journal_entry'];

            return redirect()->route('accounting.voucher.print', [
                'id' => $entry->id,
                'law_text' => 'تم تحصيل القسط الشهري للقرض وتوجيه المبالغ لحسابات الإيرادات وأصل الدين حسب اللائحة.',
            ])->with('success', 'تم تحصيل القسط بنجاح وتوليد سند القبض.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // 16. تحديث بيانات تتبع الشيك
    public function updateCheckTracking(Request $request, $id, \App\Services\LoanApprovalService $approvalService)
    {
        $validated = $request->validate([
            'check_delivery_date' => 'nullable|date',
            'check_cashing_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $loan = Loan::findOrFail($id);

        $approvalService->updateCheckTracking($loan, array_merge($validated, ['notes' => $request->notes]), auth()->id());

        return back()->with('success', 'تم تحديث بيانات متابعة الشيك وحالة القرض بنجاح.');
    }

    // 17. عرض شاشة رفع ملف الإكسيل
    public function uploadExcelView()
    {
        return view('loans.upload_installments');
    }

    // 18. معالجة ملف الإكسيل المرفوع
    public function processExcelUpload(Request $request)
    {
        $validated = $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls,csv|max:10240',
            'target_year' => 'required|integer|min:2000|max:2100',
            'target_month' => 'required|integer|min:1|max:12',
            'carry_variance_to_next' => 'nullable|boolean',
        ], [
            'target_year.required' => 'سنة التحصيل المستهدفة مطلوبة.',
            'target_year.integer' => 'سنة التحصيل المستهدفة يجب أن تكون رقماً صحيحاً.',
            'target_year.min' => 'سنة التحصيل غير صالحة.',
            'target_year.max' => 'سنة التحصيل غير صالحة.',
            'target_month.required' => 'شهر التحصيل المستهدف مطلوب.',
            'target_month.integer' => 'شهر التحصيل المستهدف يجب أن يكون رقماً صحيحاً بين 1 و 12.',
            'target_month.min' => 'شهر التحصيل غير صالح.',
            'target_month.max' => 'شهر التحصيل غير صالح.',
        ]);

        $targetDate = sprintf('%04d-%02d-01', (int) $validated['target_year'], (int) $validated['target_month']);
        app(\App\FinancialPeriodService::class)->assertOpen($targetDate);

        $carryVariance = $request->boolean('carry_variance_to_next');
        $import = new InstallmentsImport((int) $validated['target_year'], (int) $validated['target_month'], $carryVariance);

        try {
            DB::transaction(function () use ($import, $request) {
                Excel::import($import, $request->file('excel_file'));
            });

            $report = $import->getReport();
            session()->flash('installments_import_report', $report);

            // توثيق سجل تدقيق صريح لدفعة تحصيل الأقساط (Batch Audit Log)
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'batch_import_loan_installments',
                'route_name' => 'loans.installments.process_upload',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => Loan::class,
                'metadata' => [
                    'target_year' => (int) $validated['target_year'],
                    'target_month' => (int) $validated['target_month'],
                    'carry_variance_to_next' => $carryVariance,
                    'filename' => $request->file('excel_file')?->getClientOriginalName(),
                    'total_rows' => $report['total_rows'] ?? 0,
                    'processed_count' => $report['processed_count'] ?? 0,
                    'skipped_count' => $report['skipped_count'] ?? 0,
                    'total_amount' => $report['total_amount'] ?? 0.0,
                ],
            ]);

            $successMsg = "تمت معالجة ملف استقطاعات أقساط القروض لشهر {$validated['target_month']}-{$validated['target_year']}. تم بنجاح تحصيل {$report['processed_count']} قسطاً بمبلغ إجمالي " . number_format($report['total_amount'], 2) . " ج.م.";
            if (!empty($report['skipped_count'])) {
                $successMsg .= " (تنبيه: تم تجاوز {$report['skipped_count']} سطراً لم تطابق شروط التحصيل، تفاصيلها بجدول الفحص أدناه).";
            }

            return redirect()->route('loans.installments.import_report', [
                'year' => (int) $validated['target_year'],
                'month' => (int) $validated['target_month'],
            ])->with('success', $successMsg);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return back()->with('error', 'حدث خطأ أثناء معالجة الملف: ' . $e->getMessage());
        }
    }

    /**
     * عرض تقرير فحص ومطابقة استيراد أقساط القروض الشهرية
     */
    public function installmentsImportReport(Request $request)
    {
        $year = (int) $request->input('year', 2026);
        $month = (int) $request->input('month', 10);

        $importReport = session('installments_import_report');

        // إذا لم يكن التقرير موجوداً في الجلسة، نقوم بتوليد تقرير فحص وتدقيق شامل للشهر المطلوب من قاعدة البيانات
        if (!$importReport || (int)($importReport['target_year'] ?? 0) !== $year || (int)($importReport['target_month'] ?? 0) !== $month) {
            $installments = LoanInstallment::whereYear('due_date', $year)
                ->whereMonth('due_date', $month)
                ->with(['loan.member.entity', 'loan.member.departmentRef', 'journalEntry'])
                ->get();

            $paidInstallments = $installments->filter(fn($i) => (bool)$i->is_paid || (float)($i->paid_amount ?? 0) > 0);
            $unpaidInstallments = $installments->filter(fn($i) => !(bool)$i->is_paid && (float)($i->paid_amount ?? 0) <= 0);

            $totalAmountCollected = (float) $paidInstallments->sum(fn($i) => (float)($i->paid_amount ?: $i->total_installment));
            $totalPrincipalCollected = (float) $paidInstallments->sum('principal_amount');
            $totalInterestCollected = (float) $paidInstallments->sum('interest_amount');

            $processedRecords = $paidInstallments->values()->map(function ($inst, $idx) {
                return [
                    'row' => $idx + 1,
                    'member_id' => $inst->loan?->member_id,
                    'member_name' => $inst->loan?->member?->name ?? 'غير محدد',
                    'national_id' => $inst->loan?->member?->national_id,
                    'employee_id' => $inst->loan?->member?->employee_id ?: $inst->loan?->member?->code,
                    'entity_name' => $inst->loan?->member?->entity?->name,
                    'loan_id' => $inst->loan_id,
                    'installment_number' => $inst->installment_number,
                    'expected_amount' => (float) $inst->total_installment,
                    'paid_amount' => (float) ($inst->paid_amount ?: $inst->total_installment),
                    'status' => $inst->status,
                    'paid_at' => $inst->paid_at ? Carbon::parse($inst->paid_at)->format('Y-m-d') : null,
                    'notes' => $inst->notes ?: 'مسدد ومطابق في النظام',
                    'journal_entry_id' => $inst->journal_entry_id,
                ];
            })->toArray();

            $unmatchedRecords = $unpaidInstallments->values()->map(function ($inst, $idx) use ($year, $month) {
                return [
                    'row' => $idx + 1,
                    'name' => $inst->loan?->member?->name ?? 'غير محدد',
                    'national_id' => $inst->loan?->member?->national_id,
                    'employee_id' => $inst->loan?->member?->employee_id ?: $inst->loan?->member?->code,
                    'entity_name' => $inst->loan?->member?->entity?->name,
                    'amount' => (float) $inst->total_installment,
                    'reason' => "قسط مستحق لشهر {$month}-{$year} ولم يتم تسجيل استقطاعه أو تحصيله بعد (المطلوب: " . number_format($inst->total_installment, 2) . " ج.م)",
                ];
            })->toArray();

            $importReport = [
                'target_year' => $year,
                'target_month' => $month,
                'total_rows' => $installments->count(),
                'processed_count' => $paidInstallments->count(),
                'skipped_count' => $unpaidInstallments->count(),
                'total_amount' => $totalAmountCollected,
                'total_principal' => $totalPrincipalCollected,
                'total_interest' => $totalInterestCollected,
                'processed_records' => $processedRecords,
                'unmatched_records' => $unmatchedRecords,
                'source' => 'database_audit',
            ];
        }

        return view('loans.import_report', compact('importReport', 'year', 'month'));
    }

    /**
     * نافذة تسجيل ومتابعة أقساط القروض الشهرية للجهات والإدارات والأفراد
     */
    public function departmentBatchView(Request $request)
    {
        $entities = Entity::with('departments')->orderBy('name')->get();
        $departments = Department::select('id', 'name', 'entity_id')->orderBy('name')->get();

        $entityId = $request->input('entity_id');
        $departmentId = $request->input('department_id');
        $entityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        $departmentIds = array_values(array_filter(array_map('intval', (array) $request->input('department_ids', []))));

        if ($entityId && !in_array((int)$entityId, $entityIds)) {
            $entityIds[] = (int) $entityId;
        }
        if ($departmentId && !in_array((int)$departmentId, $departmentIds)) {
            $departmentIds[] = (int) $departmentId;
        }

        $year = (int) $request->input('year', 2026);
        $month = (int) $request->input('month', 10);
        $status = $request->input('status', 'all');
        $search = $request->input('search');

        $installmentsQuery = LoanInstallment::whereYear('due_date', $year)
            ->whereMonth('due_date', $month)
            ->with([
                'loan.member.entity',
                'loan.member.departmentRef',
                'journalEntry',
            ]);

        // تصفية حسب الجهات أو الإدارات
        if (!empty($entityIds) || !empty($departmentIds)) {
            $installmentsQuery->whereHas('loan.member', function ($mq) use ($entityIds, $departmentIds) {
                if (!empty($entityIds)) {
                    $mq->whereIn('entity_id', $entityIds);
                }
                if (!empty($departmentIds)) {
                    $mq->whereIn('department_id', $departmentIds);
                }
            });
        }

        // تصفية حسب نص البحث
        if (!empty($search)) {
            $installmentsQuery->whereHas('loan.member', function ($mq) use ($search) {
                $mq->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // تصفية حسب الحالة
        if ($status === 'unpaid') {
            $installmentsQuery->where('is_paid', false)->where('status', '!=', 'paid');
        } elseif ($status === 'paid') {
            $installmentsQuery->where(function ($q) {
                $q->where('is_paid', true)->orWhere('status', 'paid');
            });
        } elseif ($status === 'delayed') {
            $installmentsQuery->where('is_paid', false)->where('due_date', '<', now()->format('Y-m-d'));
        }

        $installments = $installmentsQuery->orderBy('due_date')->get();

        // إحصائيات المؤشرات
        $totalDueCount = $installments->count();
        $totalDueAmount = (float) $installments->sum(fn($i) => $i->total_installment);
        $paidInstallments = $installments->filter(fn($i) => (bool)$i->is_paid || (float)($i->paid_amount ?? 0) > 0);
        $unpaidInstallments = $installments->filter(fn($i) => !(bool)$i->is_paid && (float)($i->paid_amount ?? 0) <= 0);

        $totalPaidCount = $paidInstallments->count();
        $totalPaidAmount = (float) $paidInstallments->sum(fn($i) => (float)($i->paid_amount ?: $i->total_installment));
        $totalUnpaidCount = $unpaidInstallments->count();
        $totalUnpaidAmount = (float) $unpaidInstallments->sum(fn($i) => $i->total_installment);

        $totalPrincipalCollected = (float) $paidInstallments->sum('principal_amount');
        $totalInterestCollected = (float) $paidInstallments->sum('interest_amount');

        $stats = [
            'total_due_count' => $totalDueCount,
            'total_due_amount' => $totalDueAmount,
            'total_paid_count' => $totalPaidCount,
            'total_paid_amount' => $totalPaidAmount,
            'total_unpaid_count' => $totalUnpaidCount,
            'total_unpaid_amount' => $totalUnpaidAmount,
            'total_principal_collected' => $totalPrincipalCollected,
            'total_interest_collected' => $totalInterestCollected,
        ];

        return view('loans.department_batch', compact(
            'entities',
            'departments',
            'entityIds',
            'departmentIds',
            'year',
            'month',
            'status',
            'search',
            'installments',
            'stats'
        ));
    }

    /**
     * حفظ السداد الجماعي للأقساط المدخلة في جدول المتابعة
     */
    public function saveDepartmentBatch(Request $request)
    {
        $rows = $request->input('installments', []);
        if (empty($rows)) {
            return back()->with('error', 'لم يتم إرسال أي أقساط للحفظ.');
        }

        $savedCount = 0;
        $totalAmount = 0.0;

        DB::transaction(function () use ($rows, &$savedCount, &$totalAmount) {
            foreach ($rows as $instId => $data) {
                if (!isset($data['paid_amount']) || trim((string)$data['paid_amount']) === '') {
                    continue;
                }
                $paidAmt = (float) round((float) str_replace(',', '', (string)$data['paid_amount']), 2);
                if ($paidAmt <= 0) {
                    continue;
                }

                $installment = LoanInstallment::lockForUpdate()->find($instId);
                if (!$installment || $installment->is_paid) {
                    continue;
                }

                $paidDate = !empty($data['paid_at']) ? $data['paid_at'] : now()->format('Y-m-d');
                $notes = $data['notes'] ?? 'تحصيل من نافذة إدارة الأقساط الشهرية';

                $expectedAmount = (float) round((float) ($installment->total_installment ?? ($installment->principal_amount + $installment->interest_amount)), 2);
                $isFullyPaid = bccomp((string)$paidAmt, (string)$expectedAmount, 2) >= 0;

                $installment->update([
                    'paid_amount' => $paidAmt,
                    'paid_at' => $paidDate,
                    'paid_date' => $paidDate,
                    'notes' => $notes,
                    'is_paid' => $isFullyPaid ? 1 : 0,
                    'status' => $isFullyPaid ? 'paid' : 'pending',
                ]);

                self::createInstallmentJournalEntry($installment, $paidDate, $paidAmt, 0);

                if ($installment->loan && $installment->loan->status === 'approved') {
                    $installment->loan->update(['status' => 'active']);
                }

                $savedCount++;
                $totalAmount = (float) bcadd((string)$totalAmount, (string)$paidAmt, 2);
            }
        });

        return back()->with('success', "تم بنجاح حفظ وتحصيل {$savedCount} قسطاً بمبلغ إجمالي " . number_format($totalAmount, 2) . " ج.م وتوليد القيود المحاسبية وسندات القبض.");
    }

    /**
     * سداد الأقساط المحددة بالكامل آلياً
     */
    public function settleSelectedBatch(Request $request)
    {
        $installmentIds = $request->input('selected_ids', []);
        if (empty($installmentIds)) {
            return back()->with('error', 'يجب تحديد قسط واحد على الأقل للسداد.');
        }

        $paidDate = $request->input('batch_paid_date', now()->format('Y-m-d'));
        $settledCount = 0;
        $totalAmount = 0.0;

        DB::transaction(function () use ($installmentIds, $paidDate, &$settledCount, &$totalAmount) {
            foreach ($installmentIds as $id) {
                $installment = LoanInstallment::with('loan')->lockForUpdate()->find($id);
                if (!$installment || $installment->is_paid) {
                    continue;
                }

                $dueAmount = (float) round((float) ($installment->total_installment ?? ($installment->principal_amount + $installment->interest_amount)), 2);

                $installment->update([
                    'paid_amount' => $dueAmount,
                    'paid_at' => $paidDate,
                    'paid_date' => $paidDate,
                    'notes' => 'سداد مطابق ومكتمل عبر نافذة متابعة الأقساط الشهرية',
                    'is_paid' => 1,
                    'status' => 'paid',
                ]);

                self::createInstallmentJournalEntry($installment, $paidDate, $dueAmount, 0);

                if ($installment->loan && $installment->loan->status === 'approved') {
                    $installment->loan->update(['status' => 'active']);
                }

                $settledCount++;
                $totalAmount = (float) bcadd((string)$totalAmount, (string)$dueAmount, 2);
            }
        });

        return back()->with('success', "تم سداد واعتماد {$settledCount} قسطاً بإجمالي " . number_format($totalAmount, 2) . " ج.م بنجاح.");
    }

    /**
     * تصدير كشف أقساط الجهات والإدارات كملف CSV/Excel
     */
    public function exportDepartmentBatchExcel(Request $request)
    {
        $year = (int) $request->input('year', 2026);
        $month = (int) $request->input('month', 10);
        $entityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        $departmentIds = array_values(array_filter(array_map('intval', (array) $request->input('department_ids', []))));
        $status = $request->input('status', 'all');

        $installmentsQuery = LoanInstallment::whereYear('due_date', $year)
            ->whereMonth('due_date', $month)
            ->with(['loan.member.entity', 'loan.member.departmentRef']);

        if (!empty($entityIds)) {
            $installmentsQuery->whereHas('loan.member', fn($q) => $q->whereIn('entity_id', $entityIds));
        }
        if (!empty($departmentIds)) {
            $installmentsQuery->whereHas('loan.member', fn($q) => $q->whereIn('department_id', $departmentIds));
        }

        if ($status === 'unpaid') {
            $installmentsQuery->where('is_paid', false);
        } elseif ($status === 'paid') {
            $installmentsQuery->where('is_paid', true);
        }

        $installments = $installmentsQuery->orderBy('due_date')->get();

        $filename = "loan_installments_{$year}_{$month}.csv";
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($installments) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel UTF-8
            fputcsv($handle, ['الرقم القومي', 'اسم العضو', 'كود الموظف', 'الجهة', 'رقم القرض', 'رقم القسط', 'أصل القسط', 'فائدة القسط', 'إجمالي القسط', 'المسدد', 'حالة السداد']);

            foreach ($installments as $inst) {
                fputcsv($handle, [
                    $inst->loan?->member?->national_id,
                    $inst->loan?->member?->name,
                    $inst->loan?->member?->employee_id ?: $inst->loan?->member?->code,
                    $inst->loan?->member?->entity?->name,
                    $inst->loan_id,
                    $inst->installment_number,
                    $inst->principal_amount,
                    $inst->interest_amount,
                    $inst->total_installment,
                    $inst->paid_amount,
                    $inst->is_paid ? 'مسدد' : 'غير مسدد',
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // 19. التعديل اليدوي المتقدم للقسط من الجدول
    public function updateInstallment(Request $request, $id)
    {
        $validated = $request->validate([
            'is_paid' => 'nullable|boolean',
            'paid_at' => 'nullable|date',
            'paid_amount' => 'nullable|numeric|min:0|decimal:0,2',
            'penalty_amount' => 'nullable|numeric|min:0|decimal:0,2',
            'notes' => 'nullable|string|max:500',
            'carry_variance_to_next' => 'nullable|boolean',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $installment = LoanInstallment::lockForUpdate()->findOrFail($id);

            $isPaid = (bool) $request->is_paid;
            $paidDate = $request->paid_at ?? now()->format('Y-m-d');
            $paidAmount = $request->filled('paid_amount') ? (float) $request->paid_amount : null;
            $penalty = $request->filled('penalty_amount') ? (float) $request->penalty_amount : 0.0;
            $notes = $request->notes;

            $wasPaid = (bool) $installment->is_paid || $installment->status === InstallmentStatus::PAID->value;

            if ($isPaid && ! $wasPaid && $request->boolean('carry_variance_to_next') && $paidAmount !== null) {
                try {
                    $result = app(LoanInstallmentService::class)->settleInstallmentWithCarryForward(
                        installment: $installment,
                        paidAmount: $paidAmount,
                        paidDate: $paidDate,
                        penalty: $penalty,
                        notes: $notes
                    );

                    return back()->with('success', $result['summary_message']);
                } catch (\RuntimeException $e) {
                    return back()->with('error', $e->getMessage());
                }
            }

            if ($isPaid) {
                // 1. التحقق الصارم من الفترة المالية لتاريخ السداد
                app(\App\FinancialPeriodService::class)->assertOpen($paidDate);

                // 2. التحقق من الفصل بين المهام (Maker-Checker)
                $loan = $installment->loan;
                if ($loan) {
                    \App\Traits\HasApproval::checkNotSelf(
                        $loan->created_by,
                        auth()->id(),
                        "تحصيل قسط القرض رقم {$loan->id}"
                    );
                }

                // سداد القسط أو تحديث قسط مسدد
                $updateData = [
                    'is_paid' => 1,
                    'status' => InstallmentStatus::PAID->value,
                    'paid_at' => $paidDate,
                    'paid_date' => $paidDate,
                    'paid_amount' => $paidAmount,
                    'penalty_amount' => $penalty,
                    'notes' => $notes ?: $installment->notes,
                ];

                $installment->update($updateData);

                // إنشاء أو تحديث القيد المحاسبي وسند القبض
                if (! empty($installment->journal_entry_id)) {
                    $originalEntry = JournalEntry::find($installment->journal_entry_id);
                    if ($originalEntry && $originalEntry->status !== 'reversed') {
                        $expectedBase = $paidAmount ?? ($installment->principal_amount + $installment->interest_amount);
                        $expectedTotal = (float) round($expectedBase + $penalty, 2);
                        $currentEntryTotal = (float) round($originalEntry->lines()->where('debit', '>', 0)->sum('debit'), 2);

                        if (abs($expectedTotal - $currentEntryTotal) > 0.01 || $originalEntry->date !== $paidDate) {
                            app(\App\FinancialPeriodService::class)->assertOpen($originalEntry->date);
                            app(\App\Services\AccountingService::class)->reverseJournalEntry(
                                $originalEntry,
                                "إلغاء قيد تحصيل قسط رقم {$installment->id} بسبب تعديل المبلغ/الغرامة"
                            );

                            $entryId = self::createInstallmentJournalEntry($installment, $paidDate, $paidAmount, $penalty);
                            if ($entryId) {
                                $installment->update(['journal_entry_id' => $entryId]);
                            }
                        }
                    } else {
                        $entryId = self::createInstallmentJournalEntry($installment, $paidDate, $paidAmount, $penalty);
                        if ($entryId) {
                            $installment->update(['journal_entry_id' => $entryId]);
                        }
                    }
                } else {
                    $entryId = self::createInstallmentJournalEntry($installment, $paidDate, $paidAmount, $penalty);
                    if ($entryId) {
                        $installment->update(['journal_entry_id' => $entryId]);
                    }
                }

                // فحص إذا كانت كافة أقساط القرض قد سُدِّدت بالكامل لإكمال القرض
                if ($loan) {
                    $remainingUnpaid = $loan->installments()
                        ->where('id', '!=', $installment->id)
                        ->where('status', '!=', InstallmentStatus::PAID->value)
                        ->count();

                    if ($remainingUnpaid === 0) {
                        $loan->update(['status' => 'completed']);
                    }
                }

                $message = 'تم حفظ التعديلات وإثبات القسط بنجاح.';
            } else {
                // إلغاء سداد القسط (Unpay) مع عكس القيد المحاسبي إن وُجد (CONC-04)
                if ($wasPaid && $installment->journal_entry_id) {
                    $originalEntry = JournalEntry::find($installment->journal_entry_id);
                    if ($originalEntry && $originalEntry->status !== 'reversed') {
                        app(\App\FinancialPeriodService::class)->assertOpen($originalEntry->date);
                        app(\App\FinancialPeriodService::class)->assertOpen(now()->format('Y-m-d'));

                        $accountingService = app(AccountingService::class);
                        $accountingService->reverseJournalEntry(
                            entry: $originalEntry,
                            reason: "إلغاء تحصيل قسط القرض رقم ({$installment->installment_number}) للقرض رقم ({$installment->loan_id})",
                            reversalDate: now()->format('Y-m-d'),
                            userId: auth()->id()
                        );
                    }
                    \App\Models\Voucher::where('journal_entry_id', $installment->journal_entry_id)->delete();
                }

                $updateData = [
                    'is_paid' => 0,
                    'status' => InstallmentStatus::PENDING->value,
                    'paid_at' => null,
                    'payment_date' => null,
                    'paid_amount' => null,
                    'penalty_amount' => 0,
                    'journal_entry_id' => null,
                    'notes' => $notes ?: $installment->notes,
                ];

                $installment->update($updateData);

                // إذا كان القرض مكتمل، يعود إلى نشط لأن هناك قسطاً أصبح غير مسدد
                $loan = $installment->loan;
                if ($loan && $loan->status === 'completed') {
                    $loan->update(['status' => 'active']);
                }

                $message = 'تم إلغاء سداد القسط وعكس القيد المحاسبي بنجاح.';
            }

            return back()->with('success', $message);
        });
    }

    // 20. تنزيل نموذج الإكسيل الموحد (.xlsx)
    public function downloadInstallmentsTemplate()
    {
        return Excel::download(new InstallmentsTemplateExport, 'نموذج_تحصيل_أقساط_القروض.xlsx');
    }

    // 21. توليد قيد اليومية التلقائي وسند القبض لتحصيل القسط
    public static function createInstallmentJournalEntry($installment, $paidDate = null, $paidAmount = null, $penalty = 0)
    {
        return app(LoanInstallmentService::class)->createInstallmentJournalEntry($installment, $paidDate, $paidAmount, $penalty);
    }

    /**
     * عرض ملف وتفاصيل ومرفقات القرض
     */
    public function show($id)
    {
        $loan = Loan::with([
            'member.entity',
            'member.departmentRef',
            'guarantor.entity',
            'guarantor.departmentRef',
            'installments',
            'attachments',
            'checks.checkbook.bank',
            'memo',
            'settledLoan',
            'refinancingLoan',
            'settlement',
        ])->findOrFail($id);

        $journalEntry = JournalEntry::with('lines.account')
            ->where('reference_type', Loan::class)
            ->where('reference_id', $loan->id)
            ->latest('id')
            ->first();

        $voucher = null;
        if ($journalEntry) {
            $voucher = Voucher::where('journal_entry_id', $journalEntry->id)
                ->where('type', 'payment')
                ->first();
        }

        $check = Check::where('payable_type', Loan::class)
            ->where('payable_id', $loan->id)
            ->latest('id')
            ->first();

        $activeCheckbooks = $loan->status === 'pending'
            ? Checkbook::where('status', 'active')->with(['bank', 'checks' => fn ($q) => $q->where('status', 'available')])->get()
            : collect();
        $banks = $loan->status === 'pending'
            ? Bank::where('is_active', true)->get()
            : collect();

        return view('loans.show', compact('loan', 'journalEntry', 'voucher', 'check', 'activeCheckbooks', 'banks'));
    }

    /**
     * الحزمة المالية الشاملة للقرض والقيود المحاسبية (Dossier)
     */
    public function dossier($id)
    {
        $loan = Loan::with([
            'member.entity',
            'member.departmentRef',
            'guarantor.entity',
            'guarantor.departmentRef',
            'installments',
            'attachments',
            'checks.checkbook.bank',
            'memo',
            'settledLoan',
            'refinancingLoan',
            'settlement',
        ])->findOrFail($id);

        $journalEntry = JournalEntry::with('lines.account')
            ->where('reference_type', Loan::class)
            ->where('reference_id', $loan->id)
            ->latest('id')
            ->first();

        $voucher = null;
        if ($journalEntry) {
            $voucher = Voucher::where('journal_entry_id', $journalEntry->id)
                ->where('type', 'payment')
                ->first();
        }

        $check = Check::where('payable_type', Loan::class)
            ->where('payable_id', $loan->id)
            ->latest('id')
            ->first();

        return view('loans.dossier', compact('loan', 'journalEntry', 'voucher', 'check'));
    }
}

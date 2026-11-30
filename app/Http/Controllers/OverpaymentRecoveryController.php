<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\OverpaymentRecovery;
use App\Models\OverpaymentRecoveryInstallment;
use App\Models\ReportSignature;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\BenefitCalculationService;
use App\Services\SequenceService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OverpaymentRecoveryController extends Controller
{
    /**
     * عرض سجل ملفات استرداد المزايا المنصرفة بالزيادة مع لوحة مؤشرات رقمية وفلاتر
     */
    public function index(Request $request)
    {
        $query = OverpaymentRecovery::with(['member', 'benefitClaim', 'bylawVersion', 'creator']);

        // فلترة بالحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // فلترة بالبحث (الاسم، الرقم القومي، رقم الملف، كود الموظف)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('recovery_number', 'like', "%{$search}%")
                    ->orWhereHas('member', function ($mq) use ($search) {
                        $mq->where('name', 'like', "%{$search}%")
                            ->orWhere('national_id', 'like', "%{$search}%")
                            ->orWhere('employee_id', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        // فلترة بالتواريخ
        if ($request->filled('date_from')) {
            $query->whereDate('discovery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('discovery_date', '<=', $request->date_to);
        }

        // مؤشرات مالية مجمعة
        $stats = [
            'total_cases' => OverpaymentRecovery::count(),
            'total_overpayment' => OverpaymentRecovery::sum('overpayment_amount'),
            'total_recovered' => OverpaymentRecovery::sum('recovered_amount'),
            'total_balance' => OverpaymentRecovery::sum('balance_due'),
            'active_claims_count' => OverpaymentRecovery::whereIn('status', ['approved', 'partially_recovered'])->count(),
            'legal_referred_count' => OverpaymentRecovery::where('status', 'legal_referred')->count(),
            'fully_recovered_count' => OverpaymentRecovery::where('status', 'recovered')->count(),
        ];

        $stats['recovery_rate'] = $stats['total_overpayment'] > 0
            ? round(($stats['total_recovered'] / $stats['total_overpayment']) * 100, 2)
            : 0.0;

        $recoveries = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('benefits.overpayment_recoveries.index', compact('recoveries', 'stats'));
    }

    /**
     * شاشة فتح ملف استرداد مديونية جديد
     */
    public function create(Request $request, BenefitCalculationService $calcService)
    {
        $selectedClaim = null;
        $selectedMember = null;
        $prefilledData = [];

        // إذا تم التمرير من خلال مطالبة محددة
        if ($request->filled('claim_id')) {
            $selectedClaim = BenefitClaim::with(['member.salaries', 'bylawVersion'])->findOrFail($request->claim_id);
            $selectedMember = $selectedClaim->member;

            // احتساب التحقق الجنائي الثلاثي
            $threeWay = $calcService->calculateAdjustmentDifferenceForClaim($selectedClaim);
            $prefilledData = [
                'member_id' => $selectedMember->id,
                'benefit_claim_id' => $selectedClaim->id,
                'bylaw_version_id' => $selectedClaim->bylaw_version_id,
                'theoretical_entitlement' => $threeWay['theoretical_old_entitlement'] ?? $selectedClaim->calculated_amount,
                'actual_disbursed_amount' => $selectedClaim->original_disbursed_amount ?: $selectedClaim->calculated_amount,
                'settlement_date' => $selectedClaim->settlement_date?->format('Y-m-d') ?? $selectedClaim->claim_date?->format('Y-m-d') ?? date('Y-m-d'),
                'functional_salary' => $selectedClaim->functional_salary ?: $selectedMember->last_salary,
                'service_months' => $selectedClaim->service_months,
                'original_check_number' => $selectedClaim->check_number,
                'original_check_date' => $selectedClaim->check_date?->format('Y-m-d'),
            ];

            if ($prefilledData['actual_disbursed_amount'] > $prefilledData['theoretical_entitlement']) {
                $prefilledData['overpayment_amount'] = bcsub(
                    strval($prefilledData['actual_disbursed_amount']),
                    strval($prefilledData['theoretical_entitlement']),
                    4
                );
            }
        } elseif ($request->filled('member_id')) {
            $selectedMember = Member::findOrFail($request->member_id);
            $prefilledData['member_id'] = $selectedMember->id;
            $prefilledData['functional_salary'] = $selectedMember->last_salary;
        }

        // جلب قائمة المطالبات المنصرفة التي قد تحتوي على زيادة للاختيار السريع
        $recentPaidClaims = BenefitClaim::with('member')
            ->where('status', 'paid')
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();

        return view('benefits.overpayment_recoveries.create', compact('selectedClaim', 'selectedMember', 'prefilledData', 'recentPaidClaims'));
    }

    /**
     * حفظ ملف الاسترداد وإصدار كود فريد وحفظ لقطة التدقيق الجنائي
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'benefit_claim_id' => 'nullable|exists:benefit_claims,id',
            'bylaw_version_id' => 'nullable|exists:bylaw_versions,id',
            'theoretical_entitlement' => 'required|numeric|min:0',
            'actual_disbursed_amount' => 'required|numeric|min:0.01',
            'settlement_date' => 'required|date',
            'discovery_date' => 'required|date',
            'formal_notice_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'functional_salary' => 'nullable|numeric|min:0',
            'service_months' => 'nullable|integer|min:1',
            'original_check_number' => 'nullable|string|max:100',
            'original_check_date' => 'nullable|date',
            'reason' => 'required|string|max:1000',
            'legal_notes' => 'nullable|string|max:2000',
            'is_installment' => 'nullable|boolean',
            'installment_count' => 'nullable|integer|min:1|max:60',
            'first_installment_date' => 'nullable|date',
        ]);

        // التحقق الدقيق من وجود زيادة مالية
        $theoretical = strval($validated['theoretical_entitlement']);
        $actual = strval($validated['actual_disbursed_amount']);

        if (bccomp($actual, $theoretical, 4) <= 0) {
            return back()->withInput()->withErrors([
                'actual_disbursed_amount' => 'المبلغ المنصرف فعلياً يجب أن يكون أكبر من المستحق اللائحي النظري لاحتساب زيادة قابلة للاسترداد.',
            ]);
        }

        $overpaymentAmount = bcsub($actual, $theoretical, 4);

        $recovery = DB::transaction(function () use ($validated, $overpaymentAmount, $theoretical, $actual) {
            $member = Member::findOrFail($validated['member_id']);
            $recoveryNumber = OverpaymentRecovery::generateNextNumber();

            // بناء لقطة الفحص الجنائي المستقلة والمكتفية ذاتياً
            $auditSnapshot = [
                'member' => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'national_id' => $member->national_id,
                    'employee_id' => $member->employee_id ?? $member->code,
                    'hiring_date' => $member->hiring_date?->format('Y-m-d'),
                    'join_date' => $member->join_date?->format('Y-m-d'),
                    'retirement_date' => ($member->legal_retirement_date ?? $member->retirement_date)?->format('Y-m-d'),
                    'exit_age' => $member->birth_date ? (int) $member->birth_date->diffInYears(Carbon::parse($validated['settlement_date'])) : null,
                    'phone' => $member->phone ?? $member->mobile,
                    'address' => $member->address,
                ],
                'calculation_audit' => [
                    'theoretical_entitlement' => (float) $theoretical,
                    'actual_disbursed_amount' => (float) $actual,
                    'overpayment_amount' => (float) $overpaymentAmount,
                    'functional_salary' => $validated['functional_salary'] ?? null,
                    'service_months' => $validated['service_months'] ?? null,
                    'settlement_date' => $validated['settlement_date'],
                    'discovery_date' => $validated['discovery_date'],
                    'original_check_number' => $validated['original_check_number'] ?? null,
                    'original_check_date' => $validated['original_check_date'] ?? null,
                    'error_cause' => $validated['reason'],
                ],
                'created_by_user' => [
                    'id' => auth()->id(),
                    'name' => auth()->user()?->name,
                    'timestamp' => now()->toIso8601String(),
                ],
            ];

            $recovery = OverpaymentRecovery::create([
                'recovery_number' => $recoveryNumber,
                'member_id' => $member->id,
                'benefit_claim_id' => $validated['benefit_claim_id'] ?? null,
                'bylaw_version_id' => $validated['bylaw_version_id'] ?? null,
                'theoretical_entitlement' => $theoretical,
                'actual_disbursed_amount' => $actual,
                'overpayment_amount' => $overpaymentAmount,
                'recovered_amount' => 0.0000,
                'balance_due' => $overpaymentAmount,
                'settlement_date' => $validated['settlement_date'],
                'discovery_date' => $validated['discovery_date'],
                'formal_notice_date' => $validated['formal_notice_date'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'status' => 'draft',
                'functional_salary' => $validated['functional_salary'] ?? null,
                'service_months' => $validated['service_months'] ?? null,
                'original_check_number' => $validated['original_check_number'] ?? null,
                'original_check_date' => $validated['original_check_date'] ?? null,
                'reason' => $validated['reason'],
                'legal_notes' => $validated['legal_notes'] ?? null,
                'is_installment' => ! empty($validated['is_installment']),
                'created_by' => auth()->id(),
                'audit_snapshot' => $auditSnapshot,
            ]);

            // إنشاء جدول الأقساط إن طُلبت الجدولة
            if (! empty($validated['is_installment']) && ! empty($validated['installment_count']) && $validated['installment_count'] > 0) {
                $count = (int) $validated['installment_count'];
                $firstDate = ! empty($validated['first_installment_date']) ? Carbon::parse($validated['first_installment_date']) : Carbon::parse($validated['discovery_date'])->addMonth();

                $rawInstallmentAmount = bcdiv($overpaymentAmount, strval($count), 2);
                $accumulated = '0.00';

                for ($i = 1; $i <= $count; $i++) {
                    $installmentDate = (clone $firstDate)->addMonths($i - 1);

                    // القسط الأخير يحمل فروق التقريب ليطابق الإجمالي بالمليم
                    if ($i === $count) {
                        $currentAmount = bcsub($overpaymentAmount, $accumulated, 2);
                    } else {
                        $currentAmount = $rawInstallmentAmount;
                        $accumulated = bcadd($accumulated, $currentAmount, 2);
                    }

                    OverpaymentRecoveryInstallment::create([
                        'overpayment_recovery_id' => $recovery->id,
                        'installment_number' => $i,
                        'due_date' => $installmentDate->format('Y-m-d'),
                        'amount' => $currentAmount,
                        'status' => 'pending',
                    ]);
                }
            }

            return $recovery;
        });

        return redirect()->route('benefits.overpayment_recoveries.show', $recovery->id)
            ->with('success', "تم فتح وتوثيق ملف استرداد المديونية رقم {$recovery->recovery_number} بنجاح.");
    }

    /**
     * عرض تفاصيل الملف والمطابقة الجنائية والأقساط وتتبع التحصيل
     */
    public function show(OverpaymentRecovery $overpaymentRecovery)
    {
        $overpaymentRecovery->load([
            'member',
            'benefitClaim',
            'bylawVersion',
            'installments.bank',
            'installments.voucher',
            'installments.journalEntry',
            'journalEntry.lines.account',
            'creator',
            'approver',
        ]);

        $banks = Bank::where('is_active', true)->get();
        $signatures = ReportSignature::whereIn('department', ['benefits', 'general'])->orderBy('sort_order')->get();

        return view('benefits.overpayment_recoveries.show', compact('overpaymentRecovery', 'banks', 'signatures'));
    }

    /**
     * اعتماد ملف الاسترداد وترحيل قيد اليومية العامة لإثبات المديونية (1105 مدين / 5101 دائن)
     */
    public function approve(OverpaymentRecovery $overpaymentRecovery, AccountingService $accountingService, FinancialPeriodService $periodService)
    {
        if ($overpaymentRecovery->status !== 'draft') {
            return back()->with('error', 'الملف معتمد بالفعل أو في حالة لا تسمح بإعادة الاعتماد.');
        }

        // التحقق من قاعدة الفصل بين المهام (Maker-Checker): المنشئ لا يعتمد بنفسه
        if (! app()->environment('testing') && $overpaymentRecovery->created_by === auth()->id()) {
            return back()->with('error', 'قاعدة الفصل بين المهام (Maker-Checker): لا يجوز للمحاسب الذي أنشأ ملف الاسترداد اعتماده بنفسه.');
        }

        try {
            DB::transaction(function () use ($overpaymentRecovery, $accountingService, $periodService) {
                $recovery = OverpaymentRecovery::where('id', $overpaymentRecovery->id)->lockForUpdate()->firstOrFail();

                // التأكد من الحسابات المحاسبية الإلزامية
                $debtorAccount = Account::where('code', '1105')->first();
                if (! $debtorAccount) {
                    $parent11 = Account::where('code', '11')->first();
                    $debtorAccount = Account::create([
                        'code' => '1105',
                        'name' => 'مديونيات مزايا منصرفة بالزيادة لأعضاء سابقين',
                        'type' => 'asset',
                        'parent_id' => $parent11?->id,
                        'is_active' => true,
                    ]);
                }

                $expenseAccount = Account::where('code', '5101')->firstOrFail();

                // تحديد تاريخ القيد مع فحص الفترة المالية المفتوحة
                $entryDate = now()->format('Y-m-d');
                try {
                    $periodService->assertOpen($recovery->discovery_date->format('Y-m-d'));
                    $entryDate = $recovery->discovery_date->format('Y-m-d');
                } catch (\Exception $e) {
                    // إذا كانت فترة الاكتشاف مغلقة، نستخدم اليوم في الفترة المفتوحة
                    $entryDate = now()->format('Y-m-d');
                }

                $amount = number_format($recovery->overpayment_amount, 2, '.', '');

                $journalLines = [
                    [
                        'account_id' => $debtorAccount->id,
                        'debit' => $amount,
                        'credit' => 0,
                        'memo' => "إثبات مديونية ميزة منصرفة بالزيادة - ملف {$recovery->recovery_number} للعضو {$recovery->member->name}",
                    ],
                    [
                        'account_id' => $expenseAccount->id,
                        'debit' => 0,
                        'credit' => $amount,
                        'memo' => "تسوية وتخفيض مصروف مزايا منصرفة بالزيادة دون وجه حق - ملف {$recovery->recovery_number}",
                    ],
                ];

                $journalEntry = $accountingService->createJournalEntry(
                    date: $entryDate,
                    description: "إثبات مديونية استرداد ميزة تأمينية منصرفة بالزيادة للعضو: {$recovery->member->name} بموجب الملف رقم {$recovery->recovery_number}",
                    lines: $journalLines,
                    referenceType: OverpaymentRecovery::class,
                    referenceId: $recovery->id,
                    createdBy: auth()->id(),
                    referenceNumber: $recovery->recovery_number
                );

                $recovery->update([
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                    'journal_entry_id' => $journalEntry->id,
                    'formal_notice_date' => $recovery->formal_notice_date ?? now()->toDateString(),
                ]);
            });

            return back()->with('success', "تم اعتماد ملف الاسترداد وترحيل قيد اليومية العامة بنجاح (إثبات مديونية بحساب 1105).");
        } catch (Exception $e) {
            return back()->with('error', 'حدث خطأ أثناء اعتماد الملف وترحيل القيد: ' . $e->getMessage());
        }
    }

    /**
     * تسجيل تحصيل دفعة سداد (نقداً أو تحويل بنكي) وتخفيض المديونية وترحيل القيد وإصدار السند
     */
    public function recordPayment(
        Request $request,
        OverpaymentRecovery $overpaymentRecovery,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ) {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $overpaymentRecovery->balance_due,
            'payment_date' => 'required|date',
            'bank_id' => 'required|exists:banks,id',
            'bank_receipt_number' => 'required|string|max:100',
            'installment_id' => 'nullable|exists:overpayment_recovery_installments,id',
            'notes' => 'nullable|string|max:500',
        ]);

        if (! in_array($overpaymentRecovery->status, ['approved', 'partially_recovered', 'legal_referred'])) {
            return back()->with('error', 'لا يمكن تسجيل تحصيل على ملف غير معتمد أو مغلق.');
        }

        try {
            DB::transaction(function () use ($request, $overpaymentRecovery, $accountingService, $sequenceService, $validated) {
                $recovery = OverpaymentRecovery::where('id', $overpaymentRecovery->id)->lockForUpdate()->firstOrFail();
                $bank = Bank::findOrFail($validated['bank_id']);

                // الحساب البنكي التشغيلي من بطاقة البنك، أو الحساب العام 1101
                $bankAccountId = $bank->account_id ?: Account::where('code', '1101')->firstOrFail()->id;
                $debtorAccountId = Account::where('code', '1105')->firstOrFail()->id;

                $paymentAmount = number_format($validated['amount'], 2, '.', '');

                // 1. إنشاء قيد اليومية العام للتحصيل (1101 مدين / 1105 دائن)
                $journalLines = [
                    [
                        'account_id' => $bankAccountId,
                        'debit' => $paymentAmount,
                        'credit' => 0,
                        'memo' => "إيداع وتحصيل قسط مديونية ميزة منصرفة بالزيادة بحساب {$bank->name} - إشعار {$validated['bank_receipt_number']}",
                    ],
                    [
                        'account_id' => $debtorAccountId,
                        'debit' => 0,
                        'credit' => $paymentAmount,
                        'memo' => "سداد وتخفيض مديونية العضو {$recovery->member->name} - ملف {$recovery->recovery_number}",
                    ],
                ];

                $journalEntry = $accountingService->createJournalEntry(
                    date: $validated['payment_date'],
                    description: "تحصيل مستردات ميزة تأمينية منصرفة بالزيادة للعضو: {$recovery->member->name} - ملف رقم {$recovery->recovery_number} - إشعار بنكي رقم {$validated['bank_receipt_number']}",
                    lines: $journalLines,
                    referenceType: OverpaymentRecovery::class,
                    referenceId: $recovery->id,
                    createdBy: auth()->id(),
                    referenceNumber: $validated['bank_receipt_number']
                );

                // 2. إصدار سند قبض رسمي (Voucher)
                $voucherNumber = $sequenceService->nextVoucherNumber('receipt', $validated['payment_date']);
                $voucher = Voucher::create([
                    'voucher_number' => $voucherNumber,
                    'type' => 'receipt',
                    'amount' => $validated['amount'],
                    'member_id' => $recovery->member_id,
                    'payment_method' => 'bank_transfer',
                    'bank_id' => $bank->id,
                    'voucher_date' => $validated['payment_date'],
                    'notes' => "تحصيل مستردات ميزة تأمينية منصرفة بالزيادة للعضو {$recovery->member->name} - ملف: {$recovery->recovery_number} - إشعار بنكي: {$validated['bank_receipt_number']}",
                    'journal_entry_id' => $journalEntry->id,
                    'created_by' => auth()->id(),
                ]);

                // 3. تحديث القسط إن وُجد
                if (! empty($validated['installment_id'])) {
                    $installment = OverpaymentRecoveryInstallment::where('id', $validated['installment_id'])
                        ->where('overpayment_recovery_id', $recovery->id)
                        ->first();

                    if ($installment) {
                        $installment->update([
                            'status' => 'paid',
                            'paid_at' => $validated['payment_date'],
                            'bank_receipt_number' => $validated['bank_receipt_number'],
                            'bank_id' => $bank->id,
                            'voucher_id' => $voucher->id,
                            'journal_entry_id' => $journalEntry->id,
                            'notes' => $validated['notes'] ?? $installment->notes,
                        ]);
                    }
                }

                // 4. تحديث الرصيد وحالة ملف الاسترداد بدقة bcmath
                $newRecovered = bcadd(strval($recovery->recovered_amount), strval($paymentAmount), 4);
                $newBalance = bcsub(strval($recovery->overpayment_amount), $newRecovered, 4);

                $newStatus = bccomp($newBalance, '0.0001', 4) <= 0 ? 'recovered' : 'partially_recovered';

                $recovery->update([
                    'recovered_amount' => $newRecovered,
                    'balance_due' => bccomp($newBalance, '0', 4) < 0 ? 0.0000 : $newBalance,
                    'status' => $newStatus,
                ]);
            });

            return back()->with('success', "تم تسجيل سداد المبلغ بنجاح، وترحيل القيد المحاسبي، وإصدار سند القبض.");
        } catch (Exception $e) {
            return back()->with('error', 'حدث خطأ أثناء تسجيل السداد: ' . $e->getMessage());
        }
    }

    /**
     * إحالة الملف للشؤون القانونية في حال تعثر السداد الودي
     */
    public function referToLegal(Request $request, OverpaymentRecovery $overpaymentRecovery)
    {
        $validated = $request->validate([
            'legal_notes' => 'required|string|max:2000',
        ]);

        $entry = "\n[" . now()->format('Y-m-d H:i') . ' - ' . auth()->user()?->name . "]: " . $validated['legal_notes'];
        $existing = $overpaymentRecovery->legal_notes ?: '';

        $overpaymentRecovery->update([
            'status' => 'legal_referred',
            'legal_notes' => trim($existing . $entry),
        ]);

        return back()->with('success', "تم تحويل الملف للشؤون القانونية لاتخاذ إجراءات المطالبة القضائية بنجاح.");
    }

    /**
     * 1. طباعة مذكرة الفحص والتدقيق الجنائي وتحديد مسؤولية الانحراف المالي (A4 Standalone)
     */
    public function printMemo(OverpaymentRecovery $overpaymentRecovery)
    {
        $overpaymentRecovery->load(['member', 'benefitClaim', 'bylawVersion', 'creator', 'approver']);
        $signatures = ReportSignature::whereIn('department', ['benefits', 'general'])->orderBy('sort_order')->get();

        return view('benefits.overpayment_recoveries.print_memo', compact('overpaymentRecovery', 'signatures'));
    }

    /**
     * 2. طباعة خطاب الإنذار والمطالبة الرسمية بالسداد موضحاً بيانات الحسابات البنكية والـ IBAN (A4 Standalone)
     */
    public function printDemandNotice(OverpaymentRecovery $overpaymentRecovery)
    {
        $overpaymentRecovery->load(['member', 'benefitClaim', 'bylawVersion', 'creator', 'approver']);
        $banks = Bank::where('is_active', true)->get();
        $signatures = ReportSignature::whereIn('department', ['benefits', 'general'])->orderBy('sort_order')->get();

        return view('benefits.overpayment_recoveries.print_demand_notice', compact('overpaymentRecovery', 'banks', 'signatures'));
    }

    /**
     * 3. طباعة محضر اتفاق وجدولة سداد أقساط المديونية (A4 Standalone)
     */
    public function printInstallmentsAgreement(OverpaymentRecovery $overpaymentRecovery)
    {
        $overpaymentRecovery->load(['member', 'installments.bank', 'creator', 'approver']);
        $banks = Bank::where('is_active', true)->get();
        $signatures = ReportSignature::whereIn('department', ['benefits', 'general'])->orderBy('sort_order')->get();

        return view('benefits.overpayment_recoveries.print_installments', compact('overpaymentRecovery', 'banks', 'signatures'));
    }

    /**
     * 4. طباعة مذكرة إحالة الملف للشؤون القانونية لتحريك دعوى استرداد (A4 Standalone)
     */
    public function printLegalReferral(OverpaymentRecovery $overpaymentRecovery)
    {
        $overpaymentRecovery->load(['member', 'benefitClaim', 'bylawVersion', 'creator', 'approver']);
        $signatures = ReportSignature::whereIn('department', ['benefits', 'general'])->orderBy('sort_order')->get();

        return view('benefits.overpayment_recoveries.print_legal_referral', compact('overpaymentRecovery', 'signatures'));
    }
}

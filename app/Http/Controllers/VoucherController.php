<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Models\Voucher;
use App\Models\VoucherType;
use App\Services\AccountingService;
use App\Services\SequenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        $vouchers = Voucher::with(['member', 'items', 'voucherType'])->latest('voucher_date')->paginate(10);

        return view('vouchers.index', compact('vouchers'));
    }

    public function create(): View
    {
        $accounts = Account::where('is_active', true)->orderBy('code')->get();
        $voucherTypes = VoucherType::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        return view('vouchers.create', compact('accounts', 'voucherTypes'));
    }

    public function store(Request $request, FinancialPeriodService $periods, AccountingService $accountingService, SequenceService $sequenceService): RedirectResponse
    {
        $validated = $request->validate([
            'voucher_number' => 'nullable|string|max:50|unique:vouchers,voucher_number',
            'voucher_type_id' => 'nullable|exists:voucher_types,id',
            'type' => 'nullable|required_without:voucher_type_id|in:receipt,payment',
            'amount' => 'required|numeric|decimal:0,2|min:0.01',
            'member_id' => 'nullable|exists:members,id',
            'payment_method' => PaymentMethod::validationRule(),
            'voucher_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'items' => 'nullable|array',
            'items.*.category' => 'nullable|string',
            'items.*.description' => 'required_with:items|string',
            'items.*.amount' => 'required_with:items|numeric|decimal:0,2|min:0.01',
            'items.*.account_id' => 'nullable|exists:accounts,id',
            'items.*.payment_method' => PaymentMethod::validationRule(required: false),
        ]);
        $periods->assertOpen($validated['voucher_date']);

        // إذا تم اختيار نوع السند، يتم اشتقاق نوعه أو التحقق من اتساقه التام (VCH-03)
        if (! empty($validated['voucher_type_id'])) {
            $vType = VoucherType::findOrFail($validated['voucher_type_id']);
            if (empty($validated['type'])) {
                $validated['type'] = $vType->type;
            } elseif ($validated['type'] !== $vType->type) {
                return back()->withInput()->withErrors([
                    'type' => 'نوع السند المدخل لا يتطابق مع تصنيف نوع السند المختار (قبض/صرف).',
                ]);
            }
        }

        // إذا تم إرسال بنود مجمعة، نتأكد من مطابقة إجمالي البنود لمبلغ السند بمصدر تقريب موحد أولاً قبل فحص السقف (VCH-01 / CALC-06)
        $hasItems = ! empty($validated['items']) && count($validated['items']) > 0;
        if ($hasItems) {
            $itemComponents = [];
            $totalSum = '0.00';
            foreach ($validated['items'] as $item) {
                $roundedAmount = round((float) $item['amount'], 2);
                $item['amount'] = $roundedAmount;
                $itemComponents[] = $item;
                $totalSum = bcadd($totalSum, (string) $roundedAmount, 2);
            }
            $validated['items'] = $itemComponents;
            $validated['amount'] = (float) $totalSum;
        }

        // ضابط المادة 18 من اللائحة (BYL-04 / VCH-01): الحد الأقصى للصرف النقدي 100 جنيه يُفحص على المبلغ النهائي المحسوب
        if ($validated['type'] === 'payment' && $validated['payment_method'] === 'cash') {
            $maxCashPayment = (float) fund_rule('max_cash_payment_amount', 100.0);
            if ($validated['amount'] > $maxCashPayment) {
                return back()->withInput()->withErrors([
                    'amount' => "وفقاً للمادة 18 من اللائحة، الحد الأقصى للصرف النقدي هو {$maxCashPayment} ج.م، ولا يجوز صرف مبالغ أكبر إلا بشيك أو تحويل بنكي.",
                ]);
            }
        }

        DB::beginTransaction();
        try {
            // إذا أدخل المستخدم رقم السند يدوياً يتم اعتماده، وإلا يتم توليده تلقائياً
            if (! empty($validated['voucher_number'])) {
                $validated['voucher_number'] = trim($validated['voucher_number']);
            } else {
                $validated['voucher_number'] = $sequenceService->nextVoucherNumber($validated['type'], $validated['voucher_date']);
            }

            $voucher = Voucher::create([
                'voucher_number' => $validated['voucher_number'],
                'voucher_type_id' => $validated['voucher_type_id'] ?? null,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'member_id' => $validated['member_id'] ?? null,
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
                'voucher_date' => $validated['voucher_date'],
                'created_by' => auth()->id(),
            ]);

            // إنشاء البنود التفصيلية وتوليد قيد اليومية المركب
            if ($hasItems) {
                // تحديد حساب وسيلة الدفع ديناميكياً من سجل طرق الدفع وربط شجرة الحسابات
                $treasuryAccount = PaymentMethod::resolveAccount($validated['payment_method']);

                $journalLines = [];

                if ($validated['type'] === 'receipt') {
                    // في سند القبض: الخزينة/البنك مدين بالمبلغ الإجمالي
                    $journalLines[] = [
                        'account_id' => $treasuryAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'memo' => "تحصيل سند قبض رقم {$voucher->voucher_number}",
                    ];
                }

                foreach ($validated['items'] as $itemData) {
                    $accountId = $itemData['account_id'] ?? null;
                    if (! $accountId) {
                        $accountId = match ($itemData['category'] ?? 'other') {
                            'subscription' => fund_account_id('subscriptions_revenue', '4101'),
                            'loan_installment' => fund_account_id('member_loans_asset', '1103'),
                            'loan_interest' => fund_account_id('loan_admin_fees_revenue', '4104'),
                            'loan_penalty' => fund_account_id('delay_interest_revenue', '4105'),
                            'membership_fee' => fund_account_id('membership_fees_revenue', '4102'),
                            'admin_expense' => fund_account_id('admin_expense', '5105'),
                            'bank_charges' => fund_account_id('bank_charges', '5102'),
                            default => ($validated['type'] === 'receipt' ? fund_account_id('subscriptions_revenue', '4101') : fund_account_id('admin_expense', '5105')),
                        };
                        $accountId = $accountId ?: $treasuryAccount->id;
                    }

                    $voucher->items()->create([
                        'account_id' => $accountId,
                        'category' => $itemData['category'] ?? 'other',
                        'description' => $itemData['description'],
                        'amount' => round((float) $itemData['amount'], 2),
                        'payment_method' => $itemData['payment_method'] ?? null,
                    ]);

                    if ($validated['type'] === 'receipt') {
                        // في سند القبض: كل بند يمثل طرفاً دائناً
                        $journalLines[] = [
                            'account_id' => $accountId,
                            'debit' => 0,
                            'credit' => round((float) $itemData['amount'], 2),
                            'memo' => $itemData['description'],
                        ];
                    } else {
                        // في سند الصرف: كل بند يمثل طرفاً مديناً (مصروف أو التزام)
                        $journalLines[] = [
                            'account_id' => $accountId,
                            'debit' => round((float) $itemData['amount'], 2),
                            'credit' => 0,
                            'memo' => $itemData['description'],
                        ];
                    }
                }

                if ($validated['type'] === 'payment') {
                    // في سند الصرف: الخزينة/البنك دائن بالمبلغ الإجمالي
                    $journalLines[] = [
                        'account_id' => $treasuryAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'memo' => "صرف بموجب سند صرف رقم {$voucher->voucher_number}",
                    ];
                }

                // توليد قيد اليومية العام المركب آلياً
                $entry = $accountingService->createJournalEntry(
                    date: $validated['voucher_date'],
                    description: ($validated['type'] === 'receipt' ? 'قيد سند قبض مجمع رقم ' : 'قيد سند صرف مجمع رقم ').$voucher->voucher_number,
                    lines: $journalLines,
                    referenceType: Voucher::class,
                    referenceId: $voucher->id
                );

                $voucher->update(['journal_entry_id' => $entry->id]);
            }

            DB::commit();

            return redirect()->route('vouchers.index')->with('success', 'تم حفظ السند المالي وتوليد بنوده وقيوده بنجاح.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء حفظ السند: '.$e->getMessage()])->withInput();
        }
    }

    public function show(Voucher $voucher): View
    {
        $voucher->load(['member', 'account', 'loanSettlement', 'items.account', 'journalEntry.lines.account', 'voucherType']);

        return view('vouchers.show', compact('voucher'));
    }

    public function print(Voucher $voucher): View
    {
        $voucher->load(['member', 'account', 'items.account', 'journalEntry.lines.account', 'voucherType']);

        return view('vouchers.print', compact('voucher'));
    }

    public function edit(Voucher $voucher): View
    {
        $voucher->load(['items.account', 'voucherType']);
        $members = Member::select('id', 'name')->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('code')->get();
        $voucherTypes = VoucherType::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        return view('vouchers.edit', compact('voucher', 'members', 'accounts', 'voucherTypes'));
    }

    public function update(Request $request, Voucher $voucher, FinancialPeriodService $periods, AccountingService $accountingService): RedirectResponse
    {
        if ($voucher->loanSettlement()->exists() || $voucher->benefitClaim()->exists()) {
            return back()->withErrors(['error' => 'لا يمكن تعديل سند مرتبط بتسوية أو مطالبة مصروفة.']);
        }

        if (! $request->filled('voucher_number')) {
            $request->merge(['voucher_number' => $voucher->voucher_number]);
        }

        $validated = $request->validate([
            'voucher_number' => ['required', 'string', 'max:50', Rule::unique('vouchers', 'voucher_number')->ignore($voucher->id)],
            'voucher_type_id' => 'nullable|exists:voucher_types,id',
            'type' => 'required|in:receipt,payment',
            'amount' => 'required|numeric|decimal:0,2|min:0.01',
            'member_id' => 'nullable|exists:members,id',
            'payment_method' => PaymentMethod::validationRule(includeCode: $voucher->payment_method),
            'voucher_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'items' => 'nullable|array',
            'items.*.category' => 'nullable|string',
            'items.*.description' => 'required_with:items|string',
            'items.*.amount' => 'required_with:items|numeric|decimal:0,2|min:0.01',
            'items.*.account_id' => 'nullable|exists:accounts,id',
            'items.*.payment_method' => PaymentMethod::validationRule(required: false, includeCode: $voucher->payment_method),
        ]);
        $periods->assertOpen($validated['voucher_date']);

        $hasItems = ! empty($validated['items']) && count($validated['items']) > 0;
        if ($hasItems) {
            $itemComponents = [];
            $totalSum = '0.00';
            foreach ($validated['items'] as $item) {
                $roundedAmount = round((float) $item['amount'], 2);
                $item['amount'] = $roundedAmount;
                $itemComponents[] = $item;
                $totalSum = bcadd($totalSum, (string) $roundedAmount, 2);
            }
            $validated['items'] = $itemComponents;
            $validated['amount'] = (float) $totalSum;
        }

        // ضابط المادة 18 من اللائحة (BYL-04 / VCH-01): الحد الأقصى للصرف النقدي 100 جنيه يُفحص على المبلغ النهائي المحسوب
        if ($validated['type'] === 'payment' && $validated['payment_method'] === 'cash') {
            $maxCashPayment = (float) fund_rule('max_cash_payment_amount', 100.0);
            if ($validated['amount'] > $maxCashPayment) {
                return back()->withInput()->withErrors([
                    'amount' => "وفقاً للمادة 18 من اللائحة، الحد الأقصى للصرف النقدي هو {$maxCashPayment} ج.م، ولا يجوز صرف مبالغ أكبر إلا بشيك أو تحويل بنكي.",
                ]);
            }
        }

        DB::beginTransaction();
        try {

            $voucher->update([
                'voucher_number' => trim($validated['voucher_number']),
                'voucher_type_id' => $validated['voucher_type_id'] ?? null,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'member_id' => $validated['member_id'] ?? null,
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
                'voucher_date' => $validated['voucher_date'],
            ]);

            // تحديث البنود المتعددة
            if ($hasItems) {
                $voucher->items()->delete();

                // تحديد حساب وسيلة الدفع ديناميكياً من سجل طرق الدفع وربط شجرة الحسابات
                $treasuryAccount = PaymentMethod::resolveAccount($validated['payment_method']);

                $journalLines = [];

                if ($validated['type'] === 'receipt') {
                    $journalLines[] = [
                        'account_id' => $treasuryAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'memo' => "تحصيل سند قبض رقم {$voucher->voucher_number}",
                    ];
                }

                foreach ($validated['items'] as $itemData) {
                    $accountId = $itemData['account_id'] ?? null;
                    if (! $accountId) {
                        $accountId = match ($itemData['category'] ?? 'other') {
                            'subscription' => fund_account_id('subscriptions_revenue', '4101'),
                            'loan_installment' => fund_account_id('member_loans_asset', '1103'),
                            'loan_interest' => fund_account_id('loan_admin_fees_revenue', '4104'),
                            'loan_penalty' => fund_account_id('delay_interest_revenue', '4105'),
                            'membership_fee' => fund_account_id('membership_fees_revenue', '4102'),
                            'admin_expense' => fund_account_id('admin_expense', '5105'),
                            'bank_charges' => fund_account_id('bank_charges', '5102'),
                            default => ($validated['type'] === 'receipt' ? fund_account_id('subscriptions_revenue', '4101') : fund_account_id('admin_expense', '5105')),
                        };
                        $accountId = $accountId ?: $treasuryAccount->id;
                    }

                    $voucher->items()->create([
                        'account_id' => $accountId,
                        'category' => $itemData['category'] ?? 'other',
                        'description' => $itemData['description'],
                        'amount' => round((float) $itemData['amount'], 2),
                        'payment_method' => $itemData['payment_method'] ?? null,
                    ]);

                    if ($validated['type'] === 'receipt') {
                        $journalLines[] = [
                            'account_id' => $accountId,
                            'debit' => 0,
                            'credit' => round((float) $itemData['amount'], 2),
                            'memo' => $itemData['description'],
                        ];
                    } else {
                        $journalLines[] = [
                            'account_id' => $accountId,
                            'debit' => round((float) $itemData['amount'], 2),
                            'credit' => 0,
                            'memo' => $itemData['description'],
                        ];
                    }
                }

                if ($validated['type'] === 'payment') {
                    $journalLines[] = [
                        'account_id' => $treasuryAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'memo' => "صرف بموجب سند صرف رقم {$voucher->voucher_number}",
                    ];
                }

                if ($voucher->journal_entry_id && $voucher->journalEntry) {
                    $oldEntry = $voucher->journalEntry;
                    if ($oldEntry->status !== 'reversed') {
                        $accountingService->reverseJournalEntry($oldEntry, "إلغاء أثر القيد لتعديل السند المالي رقم {$voucher->voucher_number}");
                    }
                }

                $entry = $accountingService->createJournalEntry(
                    date: $validated['voucher_date'],
                    description: ($validated['type'] === 'receipt' ? 'قيد سند قبض مجمع رقم ' : 'قيد سند صرف مجمع رقم ').$voucher->voucher_number,
                    lines: $journalLines,
                    referenceType: Voucher::class,
                    referenceId: $voucher->id
                );
                $voucher->update(['journal_entry_id' => $entry->id]);
            } elseif ($voucher->items()->exists()) {
                // منع حذف بنود سند مالي قائم دون إرسال بنوده لتحديث القيد المتزن (VCH-02)
                throw new \RuntimeException('لا يمكن تعديل سند متعدد البنود دون إرسال بنوده لتحديث القيد المحاسبي المتزن.');
            } elseif ($voucher->journal_entry_id && $voucher->journalEntry) {
                // تحديث القيد المحاسبي لسند مالي فردي/مباشر لمنع انفصال السند عن الدفتر (VCH-02)
                $oldEntry = $voucher->journalEntry;
                // تحديد حساب وسيلة الدفع (خزينة أم بنك) عبر الربط المحاسبي الديناميكي مع منع الإنشاء الصامت (VCH-05)
                $treasuryAccount = $validated['payment_method'] === 'cash'
                    ? fund_account('default_cash', '1102')
                    : fund_account('default_bank', '1101');

                $oldTreasuryId = fund_account_id($voucher->getOriginal('payment_method') === 'cash' ? 'default_cash' : 'default_bank', '1102');
                $counterpartLine = $oldEntry->lines->first(function ($line) use ($oldTreasuryId) {
                    return $line->account_id != $oldTreasuryId;
                });
                $counterpartAccountId = $voucher->account_id ?? $counterpartLine?->account_id;

                if (! $counterpartAccountId) {
                    $counterpartAccountId = $validated['type'] === 'receipt'
                        ? fund_account_id('subscriptions_revenue', '4101')
                        : fund_account_id('admin_expense', '5105');
                }

                if ($oldEntry->status !== 'reversed') {
                    $accountingService->reverseJournalEntry($oldEntry, "إلغاء أثر القيد لتعديل السند المالي رقم {$voucher->voucher_number}");
                }

                $journalLines = [];
                if ($validated['type'] === 'receipt') {
                    $journalLines[] = [
                        'account_id' => $treasuryAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'memo' => "تحصيل سند قبض رقم {$voucher->voucher_number}",
                    ];
                    $journalLines[] = [
                        'account_id' => $counterpartAccountId,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'memo' => "إيراد سند قبض رقم {$voucher->voucher_number}",
                    ];
                } else {
                    $journalLines[] = [
                        'account_id' => $counterpartAccountId,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'memo' => "مصروف سند صرف رقم {$voucher->voucher_number}",
                    ];
                    $journalLines[] = [
                        'account_id' => $treasuryAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'memo' => "صرف بموجب سند صرف رقم {$voucher->voucher_number}",
                    ];
                }

                $entry = $accountingService->createJournalEntry(
                    date: $validated['voucher_date'],
                    description: ($validated['type'] === 'receipt' ? 'قيد سند قبض رقم ' : 'قيد سند صرف رقم ').$voucher->voucher_number,
                    lines: $journalLines,
                    referenceType: Voucher::class,
                    referenceId: $voucher->id
                );
                $voucher->update(['journal_entry_id' => $entry->id]);
            }

            DB::commit();

            return redirect()->route('vouchers.show', $voucher)->with('success', 'تم تحديث السند المالي بنجاح.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء تحديث السند: '.$e->getMessage()])->withInput();
        }
    }

    public function destroy(Voucher $voucher, FinancialPeriodService $periods, ?AccountingService $accountingService = null): RedirectResponse
    {
        try {
            return DB::transaction(function () use ($voucher, $periods, $accountingService): RedirectResponse {
                $lockedVoucher = Voucher::query()->lockForUpdate()->findOrFail($voucher->id);

                \App\Traits\HasApproval::checkNotSelf($lockedVoucher->created_by, auth()->id(), 'إلغاء أو حذف السند المالي');

                if ($lockedVoucher->loanSettlement()->exists() || $lockedVoucher->benefitClaim()->exists() || $lockedVoucher->monthlySubscriptions()->exists()) {
                    return back()->withErrors(['error' => 'لا يمكن حذف سند مرتبط بتسوية أو مطالبة مصروفة أو اشتراكات مسددة.']);
                }
                $periods->assertOpen($lockedVoucher->voucher_date);

                if ($lockedVoucher->journal_entry_id && $lockedVoucher->journalEntry) {
                    $accountingService = $accountingService ?? app(AccountingService::class);
                    if ($lockedVoucher->journalEntry->status !== 'reversed') {
                        $accountingService->reverseJournalEntry($lockedVoucher->journalEntry, "إلغاء أثر قيد السند المالي المحذوف رقم {$lockedVoucher->voucher_number}");
                    }
                }

                // تنظيف المرجع المتبادل لمنع ترك مرجع يتيم بعد حذف السند المالي (VCH-06)
                JournalEntry::where('reference_type', Voucher::class)
                    ->where('reference_id', $lockedVoucher->id)
                    ->update([
                        'reference_type' => null,
                        'reference_id' => null,
                    ]);

                $lockedVoucher->delete();

                return redirect()->route('vouchers.index')->with('success', 'تم حذف السند المالي بنجاح.');
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'حدث خطأ أثناء حذف السند المالي: '.$e->getMessage()]);
        }
    }
}

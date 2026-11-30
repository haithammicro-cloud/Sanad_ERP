<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Loan;
use App\Models\Voucher;
use RuntimeException;

class CheckDisbursementService
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * جلب أرقام الشيكات التالية المتاحة للدفتر (للعرض المسبق ولشيكات الورثة)
     */
    public function nextAvailableCheckNumbers(int|Checkbook $checkbook, int $limit = 1): array
    {
        $bookId = $checkbook instanceof Checkbook ? $checkbook->id : $checkbook;

        return Check::where('checkbook_id', $bookId)
            ->where('status', 'available')
            ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
            ->limit(max(1, $limit))
            ->pluck('check_number')
            ->map(fn ($n) => (string) $n)
            ->all();
    }

    /**
     * رقم الشيك التالي المتاح بالدفتر
     */
    public function nextAvailableCheckNumber(int|Checkbook $checkbook): ?string
    {
        return $this->nextAvailableCheckNumbers($checkbook, 1)[0] ?? null;
    }

    /**
     * عدد الشيكات المتاحة المتبقية بالدفتر
     */
    public function remainingAvailableChecks(int|Checkbook $checkbook): int
    {
        $bookId = $checkbook instanceof Checkbook ? $checkbook->id : $checkbook;

        return Check::where('checkbook_id', $bookId)
            ->where('status', 'available')
            ->count();
    }

    /**
     * تخصيص وإصدار شيك بنكي من دفتر شيكات محدد بقفل تشاؤمي
     * يتيح الاختيار اليدوي لرقم الشيك أو تحديد معرف الشيك مباشرة، مع السلوك الاحتياطي التلقائي
     */
    public function issueCheck(
        int|Checkbook $checkbook,
        float $amount,
        string $beneficiaryName = '',
        ?string $nationalId = null,
        ?string $relationship = null,
        ?string $payableType = null,
        ?int $payableId = null,
        ?string $writingDate = null,
        string $status = 'issued',
        ?string $expectedCheckNumber = null,
        $payable = null,
        ?string $manualCheckNumber = null,
        ?int $manualCheckId = null
    ): Check {
        $bookId = $checkbook instanceof Checkbook ? $checkbook->id : $checkbook;

        $book = Checkbook::query()->lockForUpdate()->findOrFail($bookId);

        $availableCount = Check::where('checkbook_id', $book->id)->where('status', 'available')->count();
        if ($availableCount === 0) {
            throw new RuntimeException("نفدت الشيكات المتاحة في الدفتر رقم ({$book->book_number})، يرجى اختيار دفتر آخر أو فتح دفتر جديد.");
        }

        $physicalCheck = null;

        // التحقق من ضابط سياسة الصندوق لاختيار الشيك (تلقائي تسلسلي إلزامي vs يدوي متاح)
        $isManualAllowed = app(FundConfigService::class)->isManualCheckSelectionEnabled();
        if (! $isManualAllowed && (! empty($manualCheckNumber) || ! empty($manualCheckId))) {
            $nextSeqCheck = Check::where('checkbook_id', $book->id)
                ->where('status', 'available')
                ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
                ->first();

            $isMismatch = false;
            if ($manualCheckId && $nextSeqCheck && $manualCheckId != $nextSeqCheck->id) {
                $isMismatch = true;
            } elseif (! empty($manualCheckNumber) && $nextSeqCheck) {
                $cleanManual = preg_replace('/\D/', '', (string) $manualCheckNumber);
                $cleanSeq = preg_replace('/\D/', '', (string) $nextSeqCheck->check_number);
                if ($cleanManual !== $cleanSeq && ! str_contains((string) $nextSeqCheck->check_number, (string) $manualCheckNumber)) {
                    $isMismatch = true;
                }
            }

            if ($isMismatch) {
                throw new RuntimeException("تم تعطيل التحديد اليدوي للشيكات لائحياً وفق سياسة الصندوق الحالية. يجب صرف الشيكات بالتسلسل الآلي الإلزامي (الشيك التالي المستحق: {$nextSeqCheck?->check_number}).");
            }
        }

        // 1. إذا تم تحديد معرف الشيك المختار يدوياً
        if ($manualCheckId) {
            $physicalCheck = Check::where('checkbook_id', $book->id)
                ->where('id', $manualCheckId)
                ->lockForUpdate()
                ->first();

            if (! $physicalCheck) {
                throw new RuntimeException("الشيك المحدد غير مسجل في دفتر الشيكات رقم ({$book->book_number}).");
            }

            if ($physicalCheck->status !== 'available') {
                throw new RuntimeException("الشيك رقم ({$physicalCheck->check_number}) غير متاح للاستخدام (حالته الحالية: {$physicalCheck->status}). يرجى اختيار شيك آخر متاح.");
            }
        }
        // 2. إذا تم إدخال/اختيار رقم الشيك يدوياً صراحة
        elseif (! empty($manualCheckNumber)) {
            $cleaned = trim((string) $manualCheckNumber);
            $cleanNum = preg_replace('/\D/', '', $cleaned);
            $unpadded = $cleanNum !== '' ? (ltrim($cleanNum, '0') ?: '0') : '';

            // 2.أ الأولوية للمطابقة الدقيقة التامة أولاً لمنع أي التباس مع شيكات أخرى
            $physicalCheck = Check::where('checkbook_id', $book->id)
                ->where('status', 'available')
                ->where(function ($q) use ($cleaned, $cleanNum) {
                    $q->where('check_number', $cleaned);
                    if ($cleanNum !== '') {
                        $q->orWhere('check_number', $cleanNum)
                          ->orWhereRaw('CAST(check_number AS UNSIGNED) = ?', [(int) $cleanNum]);
                    }
                })
                ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
                ->lockForUpdate()
                ->first();

            // 2.ب مطابقة النهاية الرقمية فقط إذا أدخل المستخدم الأرقام الأخيرة (مثل 393205)
            if (! $physicalCheck && $cleanNum !== '') {
                $physicalCheck = Check::where('checkbook_id', $book->id)
                    ->where('status', 'available')
                    ->where(function ($q) use ($cleanNum, $unpadded) {
                        $q->where('check_number', 'like', '%' . $cleanNum);
                        if ($unpadded !== $cleanNum) {
                            $q->orWhere('check_number', 'like', '%' . $unpadded);
                        }
                    })
                    ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
                    ->lockForUpdate()
                    ->first();
            }

            if (! $physicalCheck) {
                $existingCheck = Check::where('checkbook_id', $book->id)
                    ->where(function ($q) use ($cleaned, $cleanNum, $unpadded) {
                        $q->where('check_number', $cleaned);
                        if ($cleanNum !== '') {
                            $q->orWhere('check_number', $cleanNum)
                              ->orWhere('check_number', 'like', '%' . $cleanNum)
                              ->orWhereRaw('CAST(check_number AS UNSIGNED) = ?', [(int) $cleanNum]);
                            if ($unpadded !== $cleanNum) {
                                $q->orWhere('check_number', 'like', '%' . $unpadded);
                            }
                        }
                    })
                    ->first();

                if ($existingCheck) {
                    throw new RuntimeException("الشيك رقم ({$existingCheck->check_number}) غير متاح للاستخدام (حالته الحالية: {$existingCheck->status}). يرجى اختيار شيك آخر متاح.");
                }

                throw new RuntimeException("رقم الشيك ({$cleaned}) غير مسجل ضمن أوراق دفتر الشيكات رقم ({$book->book_number}). يرجى التحقق من الرقم أو اختيار شيك من القائمة.");
            }
        }
        // 3. في حال تمرير expectedCheckNumber فقط (التحقق التتابعي الموروث لمنع سباق التزامن)
        elseif (! empty($expectedCheckNumber)) {
            $next = Check::where('checkbook_id', $book->id)
                ->where('status', 'available')
                ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
                ->lockForUpdate()
                ->first();

            $expectedClean = preg_replace('/\D/', '', trim((string) $expectedCheckNumber));
            $nextClean = preg_replace('/\D/', '', trim((string) ($next?->check_number ?? '')));

            $matches = ($expectedClean !== '' && $nextClean !== '' && (int) $expectedClean === (int) $nextClean)
                || trim((string) $expectedCheckNumber) === trim((string) ($next?->check_number ?? ''));

            if (! $matches) {
                throw new RuntimeException("رقم الشيك المتوقع ({$expectedCheckNumber}) لا يطابق رقم الشيك التالي في الدفتر ({$next->check_number}). يرجى التحقق.");
            }

            $physicalCheck = $next;
        }
        // 4. السلوك الافتراضي التلقائي: سحب أول شيك متاح
        else {
            $physicalCheck = Check::where('checkbook_id', $book->id)
                ->where('status', 'available')
                ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
                ->lockForUpdate()
                ->first();

            if (! $physicalCheck) {
                throw new RuntimeException("نفدت الشيكات المتاحة في الدفتر رقم ({$book->book_number})، يرجى اختيار دفتر آخر أو فتح دفتر جديد.");
            }
        }

        // حارس منع تكرار رقم الشيك لعضوين أو قرضين نشطين
        if ($payableType === Loan::class && $payableId) {
            $duplicateLoan = Loan::where('check_number', $physicalCheck->check_number)
                ->where('id', '!=', $payableId)
                ->whereNull('deleted_at')
                ->whereIn('status', ['pending', 'approved', 'active', 'overdue'])
                ->exists();
            if ($duplicateLoan) {
                throw new RuntimeException("تم استخدام رقم الشيك ({$physicalCheck->check_number}) بالفعل لقرض آخر نشط؛ لا يجوز تكرار رقم الشيك لأكثر من عضو.");
            }
        }

        $physicalCheck->update([
            'status' => $status,
            'amount' => $amount,
            'beneficiary_name' => $beneficiaryName,
            'national_id' => $nationalId,
            'relationship' => $relationship,
            'writing_date' => $writingDate ?: now()->format('Y-m-d'),
            'payable_type' => $payableType,
            'payable_id' => $payableId,
            'created_by' => auth()->id() ?? $physicalCheck->created_by,
        ]);

        // تحديث حالة الدفتر إذا نفدت أوراقه بالكامل
        $remaining = Check::where('checkbook_id', $book->id)->where('status', 'available')->count();
        if ($remaining === 0) {
            $book->update(['status' => 'exhausted']);
        }

        return $physicalCheck;
    }

    /**
     * صرف قرض محدد: تخصيص الشيك/رقم التحويل + إنشاء سند الصرف + إثبات القيد المحاسبي المزدوج
     */
    public function disburseLoan(
        Loan $loan,
        string $paymentMethod,
        ?int $checkbookId,
        Account $bankAccount,
        Account $loanAccount,
        ?string $memoSerialNumber = null,
        ?string $manualCheckNumber = null,
        ?int $manualCheckId = null
    ): array {
        $checkNumber = null;
        $check = null;
        $disbursedAmount = (float) ($loan->net_disbursed_amount ?: $loan->requested_loan_amount);

        if ($paymentMethod === 'cheque') {
            $check = $this->issueCheck(
                checkbook: $checkbookId,
                amount: $disbursedAmount,
                beneficiaryName: $loan->member->name,
                nationalId: $loan->member->national_id,
                relationship: 'العضو المقترض',
                payableType: Loan::class,
                payableId: $loan->id,
                writingDate: now()->format('Y-m-d'),
                status: 'issued',
                manualCheckNumber: $manualCheckNumber,
                manualCheckId: $manualCheckId
            );
            $checkNumber = $check->check_number;
        } else {
            $checkNumber = 'TRF-'.now()->format('Ymd').'-'.$loan->id;
        }

        $loan->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'check_number' => $checkNumber,
            'check_issue_date' => now()->format('Y-m-d'),
        ]);

        // إصدار سند صرف رسمي للقرض
        $memoText = $memoSerialNumber ? " بموجب المذكرة {$memoSerialNumber}" : '';
        $methodText = $paymentMethod === 'cheque' ? " بشيك رقم ({$checkNumber})" : " بتحويل بنكي ({$checkNumber})";

        // إذا كان القرض إعادة تمويل بمقاصة لحظية للقرض السابق
        if ($loan->is_refinance && $loan->settled_loan_id) {
            $settledLoan = Loan::with('installments')->lockForUpdate()->find($loan->settled_loan_id);
            $settleVoucher = null;
            $clearanceNumber = 'CLR-'.date('Ymd').'-'.$loan->settled_loan_id;

            if ($settledLoan) {
                // إغلاق وتسوية أقساط القرض السابق
                $settledLoan->installments()->where('is_paid', false)->update([
                    'is_paid' => true,
                    'paid_at' => now()->format('Y-m-d'),
                    'notes' => 'تسوية معجلة بمقاصة من القرض الجديد رقم #'.$loan->id,
                ]);

                // تحديث حالة القرض السابق إلى مكتمل
                $settledLoan->update([
                    'status' => 'completed',
                ]);

                // توثيق مخالصة رسمية للقرض السابق
                $loanSettlement = \App\Models\LoanSettlement::create([
                    'loan_id' => $settledLoan->id,
                    'member_id' => $settledLoan->member_id,
                    'voucher_id' => null,
                    'journal_entry_id' => null,
                    'settlement_date' => now()->format('Y-m-d'),
                    'include_future_interest' => ($loan->settlement_interest > 0),
                    'delay_penalty_responsibility' => 'member',
                    'total_remaining_months' => $settledLoan->installments()->count(),
                    'exempt_months' => $settledLoan->installments()->count(),
                    'interest_paid_months' => 0,
                    'unpaid_principal_amount' => $loan->settlement_principal,
                    'future_interest_amount' => $loan->settlement_interest,
                    'waived_interest_amount' => $loan->settlement_waived_interest,
                    'delay_penalty_amount' => 0,
                    'total_amount' => $loan->settlement_amount,
                    'clearance_number' => $clearanceNumber,
                    'rule_version' => 'refinance_rollover',
                    'snapshot' => [
                        'refinancing_new_loan_id' => $loan->id,
                        'requested_loan_amount' => $loan->requested_loan_amount,
                        'settlement_amount' => $loan->settlement_amount,
                        'net_disbursed_amount' => $loan->net_disbursed_amount,
                        'settled_at' => now()->toIso8601String(),
                    ],
                ]);

                // سند قبض لتسوية القرض السابق بالمقاصة
                $settleVoucher = Voucher::create([
                    'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', now()->format('Y-m-d')),
                    'type' => 'receipt',
                    'amount' => $loan->settlement_amount,
                    'member_id' => $loan->member_id,
                    'payment_method' => 'bank_transfer',
                    'voucher_date' => now()->format('Y-m-d'),
                    'notes' => "سداد معجل للقرض رقم ({$settledLoan->id}) بمقاصة خصماً من القرض الجديد (#{$loan->id}) - مخالصة: {$clearanceNumber}",
                    'created_by' => auth()->id(),
                ]);

                $loanSettlement->update(['voucher_id' => $settleVoucher->id]);
            }

            // سند صرف القرض الجديد موضحاً به الصافي والخصم
            $voucher = Voucher::create([
                'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('payment', now()->format('Y-m-d')),
                'type' => 'payment',
                'amount' => $loan->requested_loan_amount,
                'member_id' => $loan->member_id,
                'payment_method' => $paymentMethod === 'cheque' ? 'cheque' : 'bank_transfer',
                'voucher_date' => now()->format('Y-m-d'),
                'notes' => "صرف قرض إعادة تمويل{$memoText} للعضو: {$loan->member->name}{$methodText} بصافي شيك (" . number_format($loan->net_disbursed_amount, 2) . " ج.م) بعد خصم تسوية القرض السابق (#{$loan->settled_loan_id}) بمبلغ (" . number_format($loan->settlement_amount, 2) . " ج.م)",
            ]);

            // إثبات القيد المحاسبي المزدوج المركب المتوازن
            $lines = [
                [
                    'account_id' => $loanAccount->id,
                    'debit' => $loan->requested_loan_amount,
                    'credit' => 0,
                    'memo' => "إثبات مديونية أصل القرض الجديد (#{$loan->id})",
                ],
                [
                    'account_id' => $loanAccount->id,
                    'debit' => 0,
                    'credit' => $loan->settlement_principal,
                    'memo' => "تسوية وإقفال أصل القرض السابق (#{$loan->settled_loan_id}) بمقاصة",
                ],
            ];

            if ($loan->settlement_interest > 0) {
                $interestAccount = fund_account('loan_admin_fees_revenue', '4104');
                $lines[] = [
                    'account_id' => $interestAccount->id,
                    'debit' => 0,
                    'credit' => $loan->settlement_interest,
                    'memo' => "عوائد/فوائد تسوية القرض السابق (#{$loan->settled_loan_id})",
                ];
            }

            // إثبات أي غرامات تأخير مستحقة على القرض السابق
            $penaltyAmount = round((float) $loan->settlement_amount - ((float) $loan->settlement_principal + (float) $loan->settlement_interest), 2);
            if ($penaltyAmount > 0) {
                $penaltyAccount = fund_account('delay_interest_revenue', '4105');
                $lines[] = [
                    'account_id' => $penaltyAccount->id,
                    'debit' => 0,
                    'credit' => $penaltyAmount,
                    'memo' => "غرامات تأخير تسوية القرض السابق (#{$loan->settled_loan_id})",
                ];
            }

            $lines[] = [
                'account_id' => $bankAccount->id,
                'debit' => 0,
                'credit' => $loan->net_disbursed_amount,
                'memo' => "صرف صافي القرض الجديد من البنك - " . ($paymentMethod === 'cheque' ? "شيك رقم {$checkNumber}" : "تحويل {$checkNumber}"),
            ];

            $entry = $this->accountingService->createJournalEntry(
                date: now()->format('Y-m-d'),
                description: "اعتماد وصرف قرض إعادة تمويل{$memoText} للعضو: {$loan->member->name} مع تسوية مقاصة للقرض السابق (#{$loan->settled_loan_id}) - صافي الشيك: (" . number_format($loan->net_disbursed_amount, 2) . " ج.م)",
                lines: $lines,
                referenceType: Loan::class,
                referenceId: $loan->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);
            if ($settleVoucher) {
                $settleVoucher->update(['journal_entry_id' => $entry->id]);
            }
            if (isset($loanSettlement)) {
                $loanSettlement->update(['journal_entry_id' => $entry->id]);
            }

            return [
                'loan' => $loan,
                'check' => $check,
                'check_number' => $checkNumber,
                'voucher' => $voucher,
                'journal_entry' => $entry,
            ];
        }

        $voucher = Voucher::create([
            'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('payment', now()->format('Y-m-d')),
            'type' => 'payment',
            'amount' => $loan->requested_loan_amount,
            'member_id' => $loan->member_id,
            'payment_method' => $paymentMethod === 'cheque' ? 'cheque' : 'bank_transfer',
            'voucher_date' => now()->format('Y-m-d'),
            'notes' => "صرف قرض{$memoText} للعضو: {$loan->member->name}{$methodText}",
        ]);

        // إثبات القيد المحاسبي المزدوج
        $entry = $this->accountingService->createJournalEntry(
            date: now()->format('Y-m-d'),
            description: "اعتماد وصرف قرض{$memoText} للعضو: {$loan->member->name}".($paymentMethod === 'cheque' ? " شيك رقم ({$checkNumber})" : " تحويل رقم ({$checkNumber})"),
            lines: [
                [
                    'account_id' => $loanAccount->id,
                    'debit' => $loan->requested_loan_amount,
                    'credit' => 0,
                    'memo' => 'إثبات مديونية أصل القرض - '.($paymentMethod === 'cheque' ? "شيك رقم {$checkNumber}" : "تحويل {$checkNumber}"),
                ],
                [
                    'account_id' => $bankAccount->id,
                    'debit' => 0,
                    'credit' => $loan->requested_loan_amount,
                    'memo' => 'صرف قيمة القرض من البنك - '.($paymentMethod === 'cheque' ? "شيك رقم {$checkNumber}" : "تحويل {$checkNumber}"),
                ],
            ],
            referenceType: Loan::class,
            referenceId: $loan->id
        );

        $voucher->update(['journal_entry_id' => $entry->id]);

        return [
            'loan' => $loan,
            'check' => $check,
            'check_number' => $checkNumber,
            'voucher' => $voucher,
            'journal_entry' => $entry,
        ];
    }
}

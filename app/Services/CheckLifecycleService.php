<?php

namespace App\Services;

use App\FinancialPeriodService;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BankStatementLine;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckLifecycleService
{
    public function __construct(
        protected AccountingService $accountingService,
        protected FinancialPeriodService $financialPeriodService
    ) {}

    /**
     * Stage 2: الاعتماد الإداري للشيك (Approve)
     */
    public function approve(Check $check, ?string $notes = null, ?User $user = null): Check
    {
        $user = $user ?? auth()->user();
        $userId = $user?->id;

        // Maker-Checker enforcement
        $isStrict = config('sanad.enforce_maker_checker') === true;
        if (($isStrict || ! $user?->isSuperAdmin()) && $check->created_by && (int) $check->created_by === (int) $userId) {
            abort(403, 'غير مصرح للمستخدم الذي قام بتحرير وإصدار الشيك باعتماده (Maker-Checker).');
        }

        return DB::transaction(function () use ($check, $notes, $userId) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);

            if ($lockedCheck->status === 'approved') {
                return $lockedCheck;
            }

            if (! in_array($lockedCheck->status, ['issued', 'used'], true)) {
                throw ValidationException::withMessages([
                    'status' => "لا يمكن اعتماد شيك في حالة ({$lockedCheck->status})؛ الاعتماد متاح فقط للشيكات المحررة.",
                ]);
            }

            $lockedCheck->update([
                'status' => 'approved',
                'approved_by' => $userId,
                'approved_at' => now(),
                'approval_notes' => $notes,
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'checks.approve',
                'auditable_type' => Check::class,
                'auditable_id' => $lockedCheck->id,
                'metadata' => [
                    'check_number' => $lockedCheck->check_number,
                    'notes' => $notes,
                ],
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * Stage 3: تسليم الشيك للمستفيد / الوارث (Deliver / Hand Over)
     */
    public function deliver(
        Check $check,
        string|Carbon $deliveryDate,
        ?string $reference = null,
        ?string $notes = null,
        ?User $user = null
    ): Check {
        $user = $user ?? auth()->user();
        $userId = $user?->id;

        return DB::transaction(function () use ($check, $deliveryDate, $reference, $notes, $userId) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);

            if ($lockedCheck->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'يجب اعتماد الشيك إدارياً أولاً قبل تسليمه للمستفيد (لا يمكن تخطي المرحلة 2).',
                ]);
            }

            $date = $deliveryDate instanceof Carbon ? $deliveryDate->toDateString() : $deliveryDate;

            $lockedCheck->update([
                'status' => 'handed_over',
                'delivery_date' => $date,
                'delivered_by' => $userId,
                'delivery_reference' => $reference,
                'delivery_notes' => $notes,
            ]);

            // مزامنة تاريخ التسليم مع القرض المرتبط إن وُجد
            if ($lockedCheck->payable_type === Loan::class && $lockedCheck->payable_id) {
                $loan = Loan::find($lockedCheck->payable_id);
                if ($loan) {
                    $loan->update(['check_delivery_date' => $date]);
                }
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'checks.deliver',
                'auditable_type' => Check::class,
                'auditable_id' => $lockedCheck->id,
                'metadata' => [
                    'check_number' => $lockedCheck->check_number,
                    'delivery_date' => $date,
                    'delivery_reference' => $reference,
                ],
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * Stage 4: مراجعة ومطابقة الشيك مع كشف الحساب البنكي (Bank Statement Review)
     */
    public function reviewBank(
        Check $check,
        BankStatementLine $line,
        string|Carbon $reviewDate,
        ?string $notes = null,
        ?User $user = null
    ): Check {
        $user = $user ?? auth()->user();
        $userId = $user?->id;

        return DB::transaction(function () use ($check, $line, $reviewDate, $notes, $userId) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);
            $lockedLine = BankStatementLine::lockForUpdate()->findOrFail($line->id);

            if ($lockedCheck->status !== 'handed_over') {
                throw ValidationException::withMessages([
                    'status' => 'يجب تسليم الشيك للمستفيد أولاً قبل مطابقته بكشف الحساب (لا يمكن تخطي المرحلة 3).',
                ]);
            }

            // التحقق من تطابق البنك
            if ($lockedCheck->bank_id !== $lockedLine->bank_id) {
                throw ValidationException::withMessages([
                    'bank_statement_line_id' => 'سطر كشف الحساب ينتمي لبنك مختلف عن بنك إصدار الشيك.',
                ]);
            }

            // التحقق من أن كشف الحساب مفتوح
            $statement = $lockedLine->statement;
            if ($statement && in_array($statement->status, ['reconciled', 'closed'], true)) {
                throw ValidationException::withMessages([
                    'bank_statement_line_id' => 'لا يمكن ربط الشيك بسطر في كشف حساب بنكي مقفل أو تمت تسويته.',
                ]);
            }

            $date = $reviewDate instanceof Carbon ? $reviewDate->toDateString() : $reviewDate;

            $lockedCheck->update([
                'status' => 'bank_reviewed',
                'bank_statement_line_id' => $lockedLine->id,
                'bank_reviewed_by' => $userId,
                'bank_reviewed_at' => $date,
                'bank_review_notes' => $notes,
            ]);

            $lockedLine->update([
                'check_id' => $lockedCheck->id,
                'is_reconciled' => true,
                'reconciled_at' => $date,
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'checks.review_bank',
                'auditable_type' => Check::class,
                'auditable_id' => $lockedCheck->id,
                'metadata' => [
                    'check_number' => $lockedCheck->check_number,
                    'bank_statement_line_id' => $lockedLine->id,
                    'review_date' => $date,
                ],
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * Stage 5: تأكيد صرف وخصم الشيك من البنك نهائياً (Clear / Confirm Cashed)
     */
    public function clear(
        Check $check,
        string|Carbon $cashingDate,
        ?BankStatementLine $line = null,
        ?User $user = null
    ): Check {
        $user = $user ?? auth()->user();
        $userId = $user?->id;

        return DB::transaction(function () use ($check, $cashingDate, $line, $userId) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);

            if ($lockedCheck->status !== 'bank_reviewed') {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن تأكيد الصرف النهائي للشيك إلا بعد اجتياز مرحلة المطابقة مع كشف الحساب البنكي (المرحلة 4).',
                ]);
            }

            $date = $cashingDate instanceof Carbon ? $cashingDate->toDateString() : $cashingDate;

            $lockedCheck->update([
                'status' => 'cashed',
                'cashing_date' => $date,
                'cleared_by' => $userId,
                'cleared_at' => now(),
            ]);

            // مزامنة حالة القرض إن وُجد
            if ($lockedCheck->payable_type === Loan::class && $lockedCheck->payable_id) {
                $loan = Loan::find($lockedCheck->payable_id);
                if ($loan) {
                    $loan->update([
                        'check_cashing_date' => $date,
                        'status' => \App\Enums\LoanStatus::ACTIVE->value,
                    ]);
                }
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'checks.clear',
                'auditable_type' => Check::class,
                'auditable_id' => $lockedCheck->id,
                'metadata' => [
                    'check_number' => $lockedCheck->check_number,
                    'cashing_date' => $date,
                ],
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * رد الشيك قبل الصرف البنكي (Return Check)
     */
    public function returnCheck(Check $check, string $reason, ?User $user = null): Check
    {
        $user = $user ?? auth()->user();
        $userId = $user?->id;

        if (empty(trim($reason))) {
            throw ValidationException::withMessages(['return_reason' => 'يجب توضيح سبب رد الشيك.']);
        }

        // Maker-Checker
        $isStrict = config('sanad.enforce_maker_checker') === true;
        if (($isStrict || ! $user?->isSuperAdmin()) && $check->created_by && (int) $check->created_by === (int) $userId) {
            abort(403, 'غير مصرح للمستخدم الذي أصدر الشيك برده ذاتياً.');
        }

        return DB::transaction(function () use ($check, $reason, $userId) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);

            if ($lockedCheck->status === 'cashed') {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن رد شيك تم صرفه وتحصيله فعلياً من البنك (المرحلة 5 نهائية).',
                ]);
            }

            if ($lockedCheck->status === 'returned') {
                throw ValidationException::withMessages(['status' => 'الشيك مردود بالفعل مسبقاً.']);
            }

            if ($lockedCheck->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'الشيك ملغي بالفعل ولا يمكن رده.']);
            }

            $previousStage = $lockedCheck->status;

            // عكس القيد المحاسبي المرتبط
            $reversalJe = null;
            $origJe = $this->findAssociatedJournalEntry($lockedCheck);
            if ($origJe && $origJe->status !== 'reversed') {
                $reversalJe = $this->accountingService->reverseJournalEntry(
                    $origJe,
                    "رد الشيك رقم ({$lockedCheck->check_number}): {$reason}",
                    now()->toDateString(),
                    $userId
                );
            }

            // إعادة رصيد البنك
            if ($lockedCheck->amount > 0 && $lockedCheck->bank_id) {
                Bank::where('id', $lockedCheck->bank_id)->increment('current_balance', (float) $lockedCheck->amount);
            }

            // وسم السند بـ [ملغى / رد الشيك] لضمان اتساق التدقيق المالي
            $vouchers = Voucher::where(function ($q) use ($lockedCheck) {
                if ($lockedCheck->payable_type === BenefitClaim::class && $lockedCheck->payable_id) {
                    $q->where('benefit_claim_id', $lockedCheck->payable_id);
                }
                $q->orWhere('notes', 'like', "%{$lockedCheck->check_number}%");
            })->get();

            foreach ($vouchers as $v) {
                $notes = (string) $v->notes;
                if (! str_contains($notes, 'ملغى') && ! str_contains($notes, 'عكسي')) {
                    $v->update(['notes' => trim($notes.' [ملغى / رد الشيك]')]);
                }
            }

            // إعادة حالة المطالبة أو القرض إلى معتمد (approved)
            if ($lockedCheck->payable_type === BenefitClaim::class && $lockedCheck->payable_id) {
                $claim = BenefitClaim::find($lockedCheck->payable_id);
                if ($claim) {
                    $claim->update([
                        'status' => 'approved',
                        'review_notes' => trim(($claim->review_notes ?? '')." | تم رد الشيك رقم ({$lockedCheck->check_number}) لسبب: {$reason}"),
                    ]);
                }
            } elseif ($lockedCheck->payable_type === Loan::class && $lockedCheck->payable_id) {
                $loan = Loan::find($lockedCheck->payable_id);
                if ($loan) {
                    $loan->update([
                        'status' => \App\Enums\LoanStatus::APPROVED->value,
                        'notes' => trim(($loan->notes ?? '')." | تم رد الشيك رقم ({$lockedCheck->check_number}) لسبب: {$reason}"),
                    ]);
                }
            }

            $lockedCheck->update([
                'status' => 'returned',
                'returned_by' => $userId,
                'returned_at' => now(),
                'return_reason' => $reason,
                'return_stage' => $previousStage,
                'reversal_journal_entry_id' => $reversalJe?->id,
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'checks.return',
                'auditable_type' => Check::class,
                'auditable_id' => $lockedCheck->id,
                'metadata' => [
                    'check_number' => $lockedCheck->check_number,
                    'reason' => $reason,
                    'previous_stage' => $previousStage,
                    'reversal_journal_entry_id' => $reversalJe?->id,
                ],
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * إلغاء الشيك نهائياً (Cancel Check)
     */
    public function cancelCheck(Check $check, string $reason, ?User $user = null): Check
    {
        $user = $user ?? auth()->user();
        $userId = $user?->id;

        if (empty(trim($reason))) {
            throw ValidationException::withMessages(['cancellation_reason' => 'يجب توضيح سبب إلغاء الشيك.']);
        }

        // Maker-Checker
        $isStrict = config('sanad.enforce_maker_checker') === true;
        if (($isStrict || ! $user?->isSuperAdmin()) && $check->created_by && (int) $check->created_by === (int) $userId) {
            abort(403, 'غير مصرح للمستخدم الذي أصدر الشيك بإلغائه ذاتياً.');
        }

        return DB::transaction(function () use ($check, $reason, $userId) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);

            if ($lockedCheck->status === 'cancelled') {
                throw new Exception('الشيك ملغي بالفعل.');
            }

            if ($lockedCheck->status === 'cashed') {
                throw new Exception('لا يمكن إلغاء شيك تم صرفه وتحصيله فعلياً من البنك.');
            }

            $reversalJe = null;
            if ($lockedCheck->status !== 'available') {
                // عكس القيد المحاسبي
                $origJe = $this->findAssociatedJournalEntry($lockedCheck);
                if ($origJe && $origJe->status !== 'reversed') {
                    $reversalJe = $this->accountingService->reverseJournalEntry(
                        $origJe,
                        "إلغاء الشيك رقم ({$lockedCheck->check_number}): {$reason}",
                        now()->toDateString(),
                        $userId
                    );
                }

                // استرجاع رصيد البنك
                if ($lockedCheck->amount > 0 && $lockedCheck->bank_id) {
                    Bank::where('id', $lockedCheck->bank_id)->increment('current_balance', (float) $lockedCheck->amount);
                }

                // وسم السند بـ [ملغى]
                $vouchers = Voucher::where(function ($q) use ($lockedCheck) {
                    if ($lockedCheck->payable_type === BenefitClaim::class && $lockedCheck->payable_id) {
                        $q->where('benefit_claim_id', $lockedCheck->payable_id);
                    }
                    $q->orWhere('notes', 'like', "%{$lockedCheck->check_number}%");
                })->get();

                foreach ($vouchers as $v) {
                    $notes = (string) $v->notes;
                    if (! str_contains($notes, '[ملغى]')) {
                        $v->update(['notes' => trim($notes.' [ملغى]')]);
                    }
                }

                // إرجاع المطالبة لحالة معتمدة
                if ($lockedCheck->payable_type === BenefitClaim::class && $lockedCheck->payable_id) {
                    $claim = BenefitClaim::find($lockedCheck->payable_id);
                    if ($claim) {
                        $claim->update([
                            'status' => 'approved',
                            'review_notes' => trim(($claim->review_notes ?? '')." | تم إلغاء الشيك رقم ({$lockedCheck->check_number}) لسبب: {$reason}"),
                        ]);
                    }
                } elseif ($lockedCheck->payable_type === Loan::class && $lockedCheck->payable_id) {
                    $loan = Loan::find($lockedCheck->payable_id);
                    if ($loan) {
                        $loan->update([
                            'status' => \App\Enums\LoanStatus::APPROVED->value,
                            'notes' => trim(($loan->notes ?? '')." | تم إلغاء الشيك رقم ({$lockedCheck->check_number}) لسبب: {$reason}"),
                        ]);
                    }
                }
            }

            $lockedCheck->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'reversal_journal_entry_id' => $reversalJe?->id,
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'checks.cancel',
                'auditable_type' => Check::class,
                'auditable_id' => $lockedCheck->id,
                'metadata' => [
                    'check_number' => $lockedCheck->check_number,
                    'reason' => $reason,
                    'reversal_journal_entry_id' => $reversalJe?->id,
                ],
            ]);

            return $lockedCheck->fresh();
        });
    }

    /**
     * استبدال الشيك بشيك بديل (Replace Check)
     */
    public function replaceCheck(Check $check, array $data, ?User $user = null): array
    {
        $user = $user ?? auth()->user();
        $userId = $user?->id;

        $reason = $data['cancellation_reason'] ?? '';
        if (empty(trim($reason))) {
            throw ValidationException::withMessages(['cancellation_reason' => 'يجب توضيح سبب استبدال الشيك.']);
        }

        // Maker-Checker
        $isStrict = config('sanad.enforce_maker_checker') === true;
        if (($isStrict || ! $user?->isSuperAdmin()) && $check->created_by && (int) $check->created_by === (int) $userId) {
            abort(403, 'غير مصرح للمستخدم الذي أصدر الشيك باستبداله ذاتياً.');
        }

        return DB::transaction(function () use ($check, $data, $reason, $userId) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);

            if ($lockedCheck->status === 'cashed') {
                throw new Exception('لا يمكن استبدال شيك تم صرفه وتحصيله فعلياً من البنك.');
            }

            if ($lockedCheck->replaced_by_check_id) {
                throw new Exception('تم استبدال هذا الشيك مسبقاً بشيك بديل.');
            }

            if (! empty($data['replacement_check_id'])) {
                $newCheck = Check::lockForUpdate()->findOrFail($data['replacement_check_id']);
                if ($newCheck->status !== 'available' || $newCheck->id === $lockedCheck->id) {
                    throw new Exception('الشيك البديل المختار غير متاح للاستخدام.');
                }
            } elseif (! empty($data['checkbook_id'])) {
                $newCheck = Check::where('checkbook_id', $data['checkbook_id'])
                    ->where('status', 'available')
                    ->where('id', '!=', $lockedCheck->id)
                    ->orderByRaw('CAST(check_number AS UNSIGNED) ASC')
                    ->lockForUpdate()
                    ->first();
            } else {
                throw new Exception('يجب تحديد دفتر الشيكات أو الشيك البديل.');
            }

            if (! $newCheck) {
                throw new Exception('لا يوجد شيكات متاحة في دفتر الشيكات المختار لإصدار الشيك البديل.');
            }

            $amount = $lockedCheck->amount;
            $writingDate = $data['writing_date'] ?? now()->toDateString();
            $beneficiaryName = $data['beneficiary_name'] ?? $lockedCheck->beneficiary_name;
            $isCrossBank = ($newCheck->bank_id !== $lockedCheck->bank_id);

            // في حالة الاستبدال عبر بنكين مختلفين
            if ($isCrossBank) {
                $oldBank = Bank::findOrFail($lockedCheck->bank_id);
                $newBank = Bank::findOrFail($newCheck->bank_id);

                // عكس قيد البنك القديم
                $origJe = $this->findAssociatedJournalEntry($lockedCheck);
                if ($origJe && $origJe->status !== 'reversed') {
                    $this->accountingService->reverseJournalEntry(
                        $origJe,
                        "استبدال شيك بين بنكين مختلفين: إلغاء شيك بنك {$oldBank->name} رقم {$lockedCheck->check_number}",
                        now()->toDateString(),
                        $userId
                    );
                }

                // استرجاع رصيد البنك القديم وخصم رصيد البنك الجديد
                $oldBank->increment('current_balance', (float) $amount);
                $newBank->decrement('current_balance', (float) $amount);

                // إنشاء القيد الجديد على البنك الجديد
                $newBankAccountId = $newBank->account_id;
                $debitAccountId = null;

                if ($origJe) {
                    // البحث عن حساب الطرف المدين الأصلي (مصروف المزايا أو القروض)
                    $debitLine = $origJe->lines()->where('debit', '>', 0)->first();
                    $debitAccountId = $debitLine?->account_id;
                }

                if (! $debitAccountId) {
                    $debitAccountId = ($lockedCheck->payable_type === Loan::class)
                        ? \App\Models\Account::where('code', '1103')->value('id')
                        : \App\Models\Account::where('code', '5101')->value('id');
                }

                if ($debitAccountId && $newBankAccountId) {
                    $newJe = $this->accountingService->createJournalEntry(
                        date: $writingDate,
                        description: "إصدار شيك بديل رقم {$newCheck->check_number} على بنك {$newBank->name} بدل الشيك {$lockedCheck->check_number}",
                        lines: [
                            [
                                'account_id' => $debitAccountId,
                                'debit' => $amount,
                                'credit' => 0,
                                'memo' => "إصدار شيك بديل رقم {$newCheck->check_number} (بدل {$lockedCheck->check_number})",
                            ],
                            [
                                'account_id' => $newBankAccountId,
                                'debit' => 0,
                                'credit' => $amount,
                                'memo' => "صرف شيك بديل رقم {$newCheck->check_number} من {$newBank->name}",
                            ],
                        ],
                        referenceType: $lockedCheck->payable_type,
                        referenceId: $lockedCheck->payable_id,
                        createdBy: $userId
                    );

                    if ($lockedCheck->payable_type === BenefitClaim::class && $lockedCheck->payable_id) {
                        Voucher::where('benefit_claim_id', $lockedCheck->payable_id)
                            ->update(['journal_entry_id' => $newJe->id]);
                    }
                }
            } elseif ($lockedCheck->payable_type === Loan::class && $lockedCheck->payable_id) {
                $loan = Loan::find($lockedCheck->payable_id);
                if ($loan) {
                    $loan->update([
                        'check_number' => $newCheck->check_number,
                        'bank_id' => $newCheck->bank_id,
                    ]);
                }
            }

            // 1. تحديث الشيك الجديد البديل
            $newCheck->update([
                'status' => 'issued',
                'amount' => $amount,
                'beneficiary_name' => $beneficiaryName,
                'national_id' => $data['national_id'] ?? $lockedCheck->national_id,
                'relationship' => $lockedCheck->relationship,
                'writing_date' => $writingDate,
                'payable_type' => $lockedCheck->payable_type,
                'payable_id' => $lockedCheck->payable_id,
                'original_check_id' => $lockedCheck->id,
                'created_by' => $userId ?? $lockedCheck->created_by,
            ]);

            // 2. إلغاء الشيك القديم
            $lockedCheck->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'replaced_by_check_id' => $newCheck->id,
            ]);

            // 3. تحديث مراجع المطالبة وسند الميزة
            if ($lockedCheck->payable_type === BenefitClaim::class && $lockedCheck->payable_id) {
                $claim = BenefitClaim::find($lockedCheck->payable_id);
                if ($claim) {
                    // تحديث رقم الشيك في BenefitVoucher
                    BenefitVoucher::where('benefit_claim_id', $claim->id)->update([
                        'cheque_number' => $newCheck->check_number,
                    ]);

                    // تحديث اللقطة snapshot['issued_checks']
                    $snap = $claim->snapshot ?? [];
                    if (! empty($snap['issued_checks'])) {
                        foreach ($snap['issued_checks'] as &$chkSnap) {
                            if (($chkSnap['check_number'] ?? null) == $lockedCheck->check_number) {
                                $chkSnap['check_number'] = $newCheck->check_number;
                                $chkSnap['bank_id'] = $newCheck->bank_id;
                                $chkSnap['checkbook_id'] = $newCheck->checkbook_id;
                            }
                        }
                        unset($chkSnap);
                        $claim->update(['snapshot' => $snap]);
                    }
                }
            } elseif ($lockedCheck->payable_type === Loan::class && $lockedCheck->payable_id) {
                $loan = Loan::find($lockedCheck->payable_id);
                if ($loan) {
                    $loan->update([
                        'check_number' => $newCheck->check_number,
                        'bank_id' => $newCheck->bank_id,
                    ]);
                }
            }

            // 4. تحديث ملاحظات السندات المرتبطة
            $vouchers = Voucher::where(function ($q) use ($lockedCheck) {
                if ($lockedCheck->payable_type === BenefitClaim::class && $lockedCheck->payable_id) {
                    $q->where('benefit_claim_id', $lockedCheck->payable_id);
                }
                $q->orWhere('notes', 'like', "%{$lockedCheck->check_number}%");
            })->get();

            $checkNumPattern = '/(?<!\d)'.preg_quote($lockedCheck->check_number, '/').'(?!\d)/u';
            $replacementText = $newCheck->check_number." (بدل الشيك الملغي {$lockedCheck->check_number})";

            foreach ($vouchers as $v) {
                if ($v->notes && preg_match($checkNumPattern, $v->notes)) {
                    $v->update([
                        'notes' => preg_replace($checkNumPattern, $replacementText, $v->notes, 1),
                    ]);
                }
            }

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'checks.replace',
                'auditable_type' => Check::class,
                'auditable_id' => $lockedCheck->id,
                'metadata' => [
                    'old_check_id' => $lockedCheck->id,
                    'old_check_number' => $lockedCheck->check_number,
                    'new_check_id' => $newCheck->id,
                    'new_check_number' => $newCheck->check_number,
                    'reason' => $reason,
                ],
            ]);

            return [
                'old_check' => $lockedCheck->fresh(),
                'new_check' => $newCheck->fresh(),
            ];
        });
    }

    /**
     * استرجاع القيد المحاسبي المرتبط بالشيك
     */
    protected function findAssociatedJournalEntry(Check $check): ?JournalEntry
    {
        if ($check->payable_type && $check->payable_id) {
            $je = JournalEntry::where('reference_type', $check->payable_type)
                ->where('reference_id', $check->payable_id)
                ->where('status', '!=', 'reversed')
                ->latest('id')
                ->first();

            if ($je) {
                return $je;
            }
        }

        // البحث عبر سند الصرف المرتبط
        $voucher = Voucher::where(function ($q) use ($check) {
            if ($check->payable_type === BenefitClaim::class && $check->payable_id) {
                $q->where('benefit_claim_id', $check->payable_id);
            }
            $q->orWhere('notes', 'like', "%{$check->check_number}%");
        })->whereNotNull('journal_entry_id')->latest('id')->first();

        if ($voucher?->journal_entry_id) {
            return JournalEntry::where('id', $voucher->journal_entry_id)
                ->where('status', '!=', 'reversed')
                ->first();
        }

        return null;
    }
}

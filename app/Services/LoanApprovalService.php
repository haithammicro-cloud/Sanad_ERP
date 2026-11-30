<?php

namespace App\Services;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Loan;
use App\Models\LoanMemo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class LoanApprovalService
{
    public function __construct(
        protected CheckDisbursementService $disbursementService,
        protected AccountingService $accountingService,
        protected FinancialPeriodService $periodService,
        protected FundConfigService $fundConfigService
    ) {}

    /**
     * اعتماد وصرف مذكرة قروض مجمعة
     *
     * @param  array<int|string, string|null>  $loanCheckNumbers  تخصيص أرقام شيكات فردية لقروض المذكرة [loan_id => check_number]
     */
    public function approveMemo(
        LoanMemo $memo,
        string $paymentMethod,
        ?int $checkbookId,
        ?int $bankId,
        int $approverId,
        ?string $startCheckNumber = null,
        array $loanCheckNumbers = []
    ): LoanMemo {
        if ($memo->status !== 'draft') {
            throw new RuntimeException('هذه المذكرة معتمدة مسبقاً.');
        }

        // فرض مبدأ الفصل بين المهام (Maker-Checker) مع إتاحة الاستمرار لمدير النظام
        $approver = User::find($approverId);
        $isStrict = config('sanad.enforce_maker_checker') === true;
        if ($this->fundConfigService->isMakerCheckerEnforced()
            && ($isStrict || ! ($approver?->hasRole('super_admin')))
            && $memo->created_by
            && (int) $memo->created_by === $approverId) {
            abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ مذكرة القروض اعتمادها وصرفها بنفسه.');
        }

        $this->periodService->assertOpen(now()->format('Y-m-d'));

        $bankAccount = null;
        $loanAccount = fund_account('loans_asset', '1103');
        $pendingMemoLoans = $memo->loans->where('status', 'pending')->values();

        if ($pendingMemoLoans->isEmpty()) {
            throw new RuntimeException('لا يمكن اعتماد مذكرة لا تحتوي على أي قروض معلقة.');
        }

        if ($paymentMethod === 'cheque') {
            if (! $checkbookId) {
                throw new RuntimeException('يرجى اختيار دفتر الشيكات لصرف القروض بشيكات بنكية.');
            }
            $checkbook = Checkbook::with('bank')->findOrFail($checkbookId);
            if ($checkbook->bank && $checkbook->bank->account_id) {
                $bankAccount = Account::find($checkbook->bank->account_id);
            }

            $availableCount = Check::where('checkbook_id', $checkbookId)
                ->where('status', 'available')
                ->count();

            if ($availableCount < $pendingMemoLoans->count()) {
                throw new RuntimeException('عفواً، عدد أوراق الشيكات المتاحة في الدفتر لا تكفي لعدد القروض المعلقة في هذه المذكرة.');
            }
        } else {
            if ($bankId) {
                $bank = Bank::find($bankId);
                if ($bank && $bank->account_id) {
                    $bankAccount = Account::find($bank->account_id);
                }
            }
        }

        if (! $bankAccount) {
            $bankAccount = fund_account('default_bank', '1101');
        }

        return DB::transaction(function () use ($memo, $paymentMethod, $checkbookId, $loanAccount, $bankAccount, $approverId, $startCheckNumber, $loanCheckNumbers) {
            $lockedMemo = LoanMemo::with(['loans' => fn ($q) => $q->orderBy('id'), 'loans.member'])
                ->lockForUpdate()
                ->findOrFail($memo->id);

            if ($lockedMemo->status !== 'draft') {
                throw new RuntimeException('هذه المذكرة معتمدة مسبقاً ولا يجوز إعادة اعتمادها.');
            }

            $pendingLoans = $lockedMemo->loans->where('status', 'pending')->values();
            $assignedCheckByLoanId = [];

            if ($paymentMethod === 'cheque' && $checkbookId) {
                $isManualAllowed = $this->fundConfigService->isManualCheckSelectionEnabled();

                $orderedAvailable = Check::where('checkbook_id', $checkbookId)
                    ->where('status', 'available')
                    ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
                    ->lockForUpdate()
                    ->get()
                    ->values();

                // 1. فحص التخصيص الفردي للشيكات لكل قرض إن وُجد
                $explicitCleanInputs = [];
                foreach ($pendingLoans as $pLoan) {
                    $rawInput = trim((string) ($loanCheckNumbers[$pLoan->id] ?? $loanCheckNumbers[(string) $pLoan->id] ?? ''));
                    if ($rawInput !== '') {
                        $explicitCleanInputs[$pLoan->id] = $rawInput;
                    }
                }

                if (! $isManualAllowed && (! empty($startCheckNumber) || ! empty($explicitCleanInputs))) {
                    $firstSeq = $orderedAvailable->first();
                    if (! empty($startCheckNumber) && $firstSeq && ! $this->checkMatchesInput($firstSeq->check_number, $startCheckNumber)) {
                        throw new RuntimeException("تم تعطيل التحديد اليدوي للشيكات لائحياً وفق سياسة الصندوق الحالية. يجب صرف مذكرات القروض بالتسلسل الآلي الإلزامي بدءاً من الشيك رقم ({$firstSeq->check_number}).");
                    }

                    foreach ($pendingLoans as $idx => $pLoan) {
                        if (isset($explicitCleanInputs[$pLoan->id])) {
                            $expectedSeq = $orderedAvailable->get($idx);
                            if (! $expectedSeq || ! $this->checkMatchesInput($expectedSeq->check_number, $explicitCleanInputs[$pLoan->id])) {
                                throw new RuntimeException("تم تعطيل التحديد اليدوي للشيكات لائحياً؛ الشيك المستحق للقرض (#{$pLoan->id}) هو ({$expectedSeq?->check_number}).");
                            }
                        }
                    }
                }

                // 2. حجز الأرقام المخصصة صراحةً مع منع التكرار داخل نفس المذكرة أو مع قروض نشطة أخرى
                $reservedCheckIds = [];
                $reservedCheckNumbers = [];
                foreach ($explicitCleanInputs as $loanId => $rawCheckNum) {
                    $matched = $orderedAvailable->first(fn (Check $chk) => $this->checkMatchesInput($chk->check_number, $rawCheckNum));
                    if (! $matched) {
                        throw new RuntimeException("رقم الشيك ({$rawCheckNum}) المحدد للقرض (#{$loanId}) غير متاح أو غير مسجل في دفتر الشيكات المختار.");
                    }
                    if (in_array($matched->id, $reservedCheckIds, true) || in_array((string) $matched->check_number, $reservedCheckNumbers, true)) {
                        throw new RuntimeException("لا يمكن تخصيص نفس رقم الشيك ({$matched->check_number}) لأكثر من قرض داخل نفس المذكرة.");
                    }
                    $usedByOtherLoan = Loan::where('check_number', $matched->check_number)
                        ->whereNotIn('id', $pendingLoans->pluck('id'))
                        ->whereNull('deleted_at')
                        ->whereIn('status', ['approved', 'active', 'overdue'])
                        ->exists();
                    if ($usedByOtherLoan) {
                        throw new RuntimeException("رقم الشيك ({$matched->check_number}) مصروف بالفعل لقرض آخر نشط؛ يرجى اختيار رقم شيك مختلف.");
                    }
                    $reservedCheckIds[] = $matched->id;
                    $reservedCheckNumbers[] = (string) $matched->check_number;
                    $assignedCheckByLoanId[$loanId] = $matched->check_number;
                }

                // 3. تحديد نقطة البداية للتعيين التلقائي لبقية القروض غير المحددة يدوياً
                $remainingPool = $orderedAvailable->reject(fn (Check $chk) => in_array($chk->id, $reservedCheckIds, true))->values();

                if (! empty($startCheckNumber) && count($assignedCheckByLoanId) < $pendingLoans->count()) {
                    $startIndex = $orderedAvailable->search(fn (Check $chk) => $this->checkMatchesInput($chk->check_number, $startCheckNumber));
                    if ($startIndex === false) {
                        throw new RuntimeException("رقم الشيك الابتدائي ({$startCheckNumber}) غير متاح أو غير مسجل في دفتر الشيكات المختار.");
                    }
                    $remainingPool = $orderedAvailable->slice($startIndex)
                        ->reject(fn (Check $chk) => in_array($chk->id, $reservedCheckIds, true))
                        ->values();
                }

                $unassignedLoansCount = $pendingLoans->filter(fn (Loan $l) => ! isset($assignedCheckByLoanId[$l->id]))->count();
                if ($remainingPool->count() < $unassignedLoansCount) {
                    throw new RuntimeException('عدد أوراق الشيكات المتاحة بدءاً من رقم الشيك المحدد لا يكفي لتغطية باقي قروض المذكرة.');
                }

                $poolCursor = 0;
                foreach ($pendingLoans as $pLoan) {
                    if (! isset($assignedCheckByLoanId[$pLoan->id])) {
                        $assignedCheckByLoanId[$pLoan->id] = $remainingPool->get($poolCursor)->check_number;
                        $poolCursor++;
                    }
                }
            }

            foreach ($lockedMemo->loans as $loan) {
                $lockedLoan = Loan::with('member')->lockForUpdate()->findOrFail($loan->id);
                if ($lockedLoan->status !== 'pending') {
                    continue;
                }

                $memoCheckNumber = $assignedCheckByLoanId[$lockedLoan->id] ?? null;

                $this->disbursementService->disburseLoan(
                    loan: $lockedLoan,
                    paymentMethod: $paymentMethod,
                    checkbookId: $checkbookId,
                    bankAccount: $bankAccount,
                    loanAccount: $loanAccount,
                    memoSerialNumber: $lockedMemo->serial_number,
                    manualCheckNumber: $memoCheckNumber
                );

                $this->generateInstallments($lockedLoan);
            }

            $lockedMemo->update([
                'status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => now(),
            ]);

            return $lockedMemo;
        });
    }

    private function checkMatchesInput(string $storedCheckNumber, string $userInput): bool
    {
        $cleanInput = trim($userInput);
        $digitsInput = preg_replace('/\D/', '', $cleanInput);
        $cleanStored = trim($storedCheckNumber);
        $digitsStored = preg_replace('/\D/', '', $cleanStored);

        if ($cleanStored === $cleanInput) {
            return true;
        }
        if ($digitsInput === '' || $digitsStored === '') {
            return false;
        }
        if ((int) $digitsStored === (int) $digitsInput) {
            return true;
        }

        // مطابقة النهاية فقط عندما يدخل المستخدم الأرقام الأخيرة من رقم الشيك (مثل 393205 بدلاً من 991700393205)
        $unpaddedInput = ltrim($digitsInput, '0') ?: '0';

        return strlen($digitsInput) < strlen($digitsStored)
            && str_ends_with($digitsStored, $digitsInput);
    }

    /**
     * اعتماد وصرف طلب قرض فردي مع دعم الاختيار اليدوي للشيك
     */
    public function approveSingleLoan(
        Loan $loan,
        int $approverId,
        string $paymentMethod = 'cheque',
        ?int $checkbookId = null,
        ?int $bankId = null,
        ?string $manualCheckNumber = null,
        ?int $manualCheckId = null
    ): array {
        if ($loan->status !== 'pending') {
            throw new RuntimeException('لا يمكن اعتماد هذا الطلب في حالته الحالية.');
        }

        $approver = User::find($approverId);
        $isStrict = config('sanad.enforce_maker_checker') === true;
        if ($this->fundConfigService->isMakerCheckerEnforced()
            && ($isStrict || ! ($approver?->hasRole('super_admin')))
            && $loan->created_by
            && (int) $loan->created_by === $approverId) {
            abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ طلب القرض اعتماده وصرفه بنفسه.');
        }

        $this->periodService->assertOpen(now()->format('Y-m-d'));

        return DB::transaction(function () use ($loan, $paymentMethod, $checkbookId, $bankId, $approverId, $manualCheckNumber, $manualCheckId) {
            $lockedLoan = Loan::with('member')->lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->status !== 'pending') {
                throw new RuntimeException('لا يمكن اعتماد هذا الطلب لأن حالته لم تعد معلقة (قد يكون معتمداً بالفعل).');
            }

            // فحص كحارس أخير لمنع تكرار نشر قيد الصرف لنفس القرض
            $existingEntry = \App\Models\JournalEntry::where('reference_type', Loan::class)
                ->where('reference_id', $lockedLoan->id)
                ->exists();
            if ($existingEntry) {
                throw new RuntimeException('يوجد قيد صرف مسجل مسبقاً لهذا القرض.');
            }

            $selectedCheckbookId = $checkbookId;
            $bankAccount = null;
            $loanAccount = fund_account('loans_asset', '1103');

            if ($paymentMethod === 'cheque') {
                if ($selectedCheckbookId) {
                    $checkbook = Checkbook::with('bank')->findOrFail($selectedCheckbookId);
                } else {
                    // اختيار أول دفتر متاح به شيكات صالحة
                    $availableCheck = Check::where('status', 'available')
                        ->orderBy('id', 'asc')
                        ->lockForUpdate()
                        ->first();
                    if (! $availableCheck) {
                        throw new RuntimeException('لا توجد أوراق شيكات متاحة للصرف! يرجى إضافة وفتح دفتر شيكات جديد من إدارة الحسابات البنكية أولاً.');
                    }
                    $selectedCheckbookId = $availableCheck->checkbook_id;
                    $checkbook = Checkbook::with('bank')->find($selectedCheckbookId);
                }

                if ($checkbook && $checkbook->bank && $checkbook->bank->account_id) {
                    $bankAccount = Account::find($checkbook->bank->account_id);
                }
            } else {
                if ($bankId) {
                    $bank = Bank::find($bankId);
                    if ($bank && $bank->account_id) {
                        $bankAccount = Account::find($bank->account_id);
                    }
                }
            }

            if (! $bankAccount) {
                $bankAccount = fund_account('default_bank', '1101');
            }

            // استخدام CheckDisbursementService لتوحيد سند الصرف والقيد المحاسبي وربط الشيك
            $disbursement = $this->disbursementService->disburseLoan(
                loan: $lockedLoan,
                paymentMethod: $paymentMethod,
                checkbookId: $selectedCheckbookId,
                bankAccount: $bankAccount,
                loanAccount: $loanAccount,
                manualCheckNumber: $manualCheckNumber,
                manualCheckId: $manualCheckId
            );

            // توليد جدول الأقساط وتنشيط القرض
            $this->generateInstallments($lockedLoan);
            $lockedLoan->update([
                'status' => 'active',
                'approved_by' => $approverId,
                'approved_at' => now(),
            ]);

            return [
                'loan' => $lockedLoan,
                'check' => $disbursement['check'],
                'check_number' => $disbursement['check_number'],
                'voucher' => $disbursement['voucher'],
                'journal_entry' => $disbursement['journal_entry'],
            ];
        });
    }

    /**
     * توليد جدول الأقساط الشهرية للقرض وفق خوارزمية الاستهلاك اللائحية
     */
    public function generateInstallments(Loan $loan): void
    {
        $duration = (int) $loan->duration_months;
        $total = (string) $loan->total_amount_with_interest;
        $principal = (string) $loan->requested_loan_amount;

        if ($duration <= 0 || $loan->installments()->count() > 0) {
            return;
        }

        $schedule = $this->fundConfigService->calculateLoanInstallmentSchedule(
            $principal,
            $total,
            $duration,
            $loan->loan_date
        );

        $startDate = $loan->loan_date ? Carbon::parse($loan->loan_date) : now();
        $tableColumns = Schema::getColumnListing('loan_installments');

        for ($i = 1; $i <= $duration; $i++) {
            $dueDate = $startDate->copy()->addMonths($i)->format('Y-m-d');
            $row = $schedule['rows'][$i] ?? ['principal' => 0.0, 'interest' => 0.0, 'total' => 0.0];
            $curTotal = $row['total'];
            $curPrincipal = $row['principal'];
            $curInterest = $row['interest'];

            $instData = [];

            if (in_array('installment_number', $tableColumns)) {
                $instData['installment_number'] = $i;
            }
            if (in_array('due_date', $tableColumns)) {
                $instData['due_date'] = $dueDate;
            }
            if (in_array('installment_date', $tableColumns)) {
                $instData['installment_date'] = $dueDate;
            }
            if (in_array('member_id', $tableColumns)) {
                $instData['member_id'] = $loan->member_id;
            }
            if (in_array('principal_amount', $tableColumns)) {
                $instData['principal_amount'] = $curPrincipal;
            }
            if (in_array('interest_amount', $tableColumns)) {
                $instData['interest_amount'] = $curInterest;
            }
            if (in_array('delay_penalty', $tableColumns)) {
                $instData['delay_penalty'] = 0;
            }

            if (in_array('amount', $tableColumns)) {
                $instData['amount'] = $curTotal;
            } elseif (in_array('installment_amount', $tableColumns)) {
                $instData['installment_amount'] = $curTotal;
            } elseif (in_array('total_installment', $tableColumns)) {
                $instData['total_installment'] = $curTotal;
            }

            if (in_array('is_paid', $tableColumns)) {
                $instData['is_paid'] = 0;
            } elseif (in_array('status', $tableColumns)) {
                $instData['status'] = 'pending';
            }

            $loan->installments()->create($instData);
        }
    }

    /**
     * تحديث بيانات تتبع وصرف شيك القرض مع حوكمة الفصل بين المهام (Maker-Checker)
     */
    public function updateCheckTracking(Loan $loan, array $data, int $userId): Loan
    {
        $user = User::find($userId);
        if ($this->fundConfigService->isMakerCheckerEnforced()
            && ! ($user?->hasRole('super_admin'))
            && $loan->created_by
            && (int) $loan->created_by === $userId) {
            abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ القرض تحديث بيانات تتبع وصرف شيكه بنفسه.');
        }

        // منع تعديل تتبع شيك لقرض مكتمل أو مرفوض أو مسودة (LN-06)
        $allowedStatuses = [\App\Enums\LoanStatus::APPROVED->value, \App\Enums\LoanStatus::ACTIVE->value, 'approved', 'active'];
        if (! in_array($loan->status, $allowedStatuses, true)) {
            abort(422, "لا يمكن تحديث تتبع الشيك لقرض بحالة '{$loan->status}'. التحديث متاح فقط للقروض المعتمدة والنشطة.");
        }

        // لا يمكن إدخال تاريخ الصرف لشيك لم يجتز مرحلة المطابقة مع كشف الحساب البنكي (المرحلة 4)
        if (! empty($data['check_cashing_date'])) {
            $hasUnreviewedCheck = $loan->checks()
                ->where('status', '!=', 'cancelled')
                ->where('status', '!=', 'cashed')
                ->where('status', '!=', 'bank_reviewed')
                ->exists();
            if ($hasUnreviewedCheck) {
                abort(422, 'لا يمكن إدخال تاريخ الصرف البنكي لشيك لم يتم مطابقته بعد مع كشف الحساب البنكي (المرحلة 4).');
            }
        }

        return DB::transaction(function () use ($loan, $data, $allowedStatuses) {
            $lockedLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if (! in_array($lockedLoan->status, $allowedStatuses, true)) {
                abort(422, "لا يمكن تحديث تتبع الشيك لقرض بحالة '{$lockedLoan->status}'. التحديث متاح فقط للقروض المعتمدة والنشطة.");
            }

            $updateData = [];

            if (array_key_exists('check_delivery_date', $data) && $data['check_delivery_date'] !== null) {
                $updateData['check_delivery_date'] = $data['check_delivery_date'];
            }

            if (array_key_exists('check_cashing_date', $data) && $data['check_cashing_date'] !== null) {
                $updateData['check_cashing_date'] = $data['check_cashing_date'];
            }

            if (array_key_exists('notes', $data) && $data['notes'] !== null) {
                $updateData['notes'] = $data['notes'];
            }

            // إذا كان القرض معتمداً وتم صرف الشيك، ينتقل إلى نشط
            $effectiveDeliveryDate = $updateData['check_delivery_date'] ?? $lockedLoan->check_delivery_date;
            $effectiveCashingDate = $updateData['check_cashing_date'] ?? $lockedLoan->check_cashing_date;

            if (! empty($effectiveCashingDate) && $lockedLoan->status === \App\Enums\LoanStatus::APPROVED->value) {
                $updateData['status'] = \App\Enums\LoanStatus::ACTIVE->value;
            }

            if (! empty($updateData)) {
                $lockedLoan->update($updateData);
            }

            // مزامنة سجل الشيك المرتبط بالقرض في دفتر الشيكات دون تجاوز الشيك الملغي أو المصروف مسبقاً
            $linkedChecks = Check::where('payable_type', Loan::class)
                ->where('payable_id', $lockedLoan->id)
                ->where('status', '!=', 'cancelled')
                ->lockForUpdate()
                ->get();

            foreach ($linkedChecks as $chk) {
                if ($chk->status === 'cashed') {
                    continue;
                }

                $chkUpdate = [];
                if (! empty($updateData['check_delivery_date'])) {
                    $chkUpdate['delivery_date'] = $updateData['check_delivery_date'];
                }
                if (! empty($updateData['check_cashing_date'])) {
                    $chkUpdate['cashing_date'] = $updateData['check_cashing_date'];
                }

                if (! empty($effectiveCashingDate) && $chk->status === 'bank_reviewed') {
                    $chkUpdate['status'] = 'cashed';
                } elseif (! empty($effectiveDeliveryDate) && in_array($chk->status, ['issued', 'used', 'approved'], true)) {
                    $chkUpdate['status'] = 'handed_over';
                }

                if (! empty($chkUpdate)) {
                    $chk->update($chkUpdate);
                }
            }

            return $lockedLoan->fresh(['checks']);
        });
    }
}

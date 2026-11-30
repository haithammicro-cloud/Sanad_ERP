<?php

namespace App\Services;

use App\FinancialPeriodService;
use App\Models\AuditLog;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanSettlement;
use App\Models\User;
use App\Models\Voucher;
use App\Traits\HasApproval;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * محرك إلغاء وحذف القروض وعكس قيودها المحاسبية ومعالجة أوراق الشيكات قبل التسليم.
 * يلتزم بحظر الحذف المادي للقيود اليومية (Reversal Only) واستخدام الأقفال التشاؤمية.
 */
class LoanCancellationService
{
    public function __construct(
        protected FinancialPeriodService $periods,
        protected AccountingService $accountingService
    ) {}

    /**
     * إلغاء/حذف قرض وعكس كافة قيوده وسنداته ومعالجة الشيك غير المصروف.
     *
     * @param  array{
     *     cancel_mode?: 'delete'|'revert_pending',
     *     check_action?: 'cancel'|'release',
     *     cancellation_reason?: string|null
     * }  $options
     *
     * @throws DomainException
     */
    public function cancel(Loan $loan, array $options, User $actor): array
    {
        $cancelMode = ($options['cancel_mode'] ?? 'delete') === 'revert_pending' ? 'revert_pending' : 'delete';
        $checkAction = ($options['check_action'] ?? 'cancel') === 'release' ? 'release' : 'cancel';
        $reason = trim((string) ($options['cancellation_reason'] ?? ''));

        $loan->loadMissing(['installments.journalEntry', 'settlement', 'checks']);

        if ($loan->created_by) {
            HasApproval::checkNotSelf($loan->created_by, $actor->id, 'إلغاء أو حذف القرض');
        }

        if ($loan->settlement()->exists()) {
            throw new DomainException('لا يمكن حذف قرض مسوى أو مرتبط بتسوية معتمدة.');
        }

        $linkedChecks = $this->resolveLinkedChecks($loan);

        $cashedCheck = $linkedChecks->first(fn (Check $chk) => $chk->status === 'cashed');
        if ($cashedCheck || ! empty($loan->check_cashing_date)) {
            throw new DomainException('لا يمكن حذف قرض تم صرف شيكه من البنك فعلياً.');
        }

        $handedOverCheck = $linkedChecks->first(fn (Check $chk) => $chk->status === 'handed_over' || ! empty($chk->delivery_date));
        if ($checkAction === 'release' && ($handedOverCheck || ! empty($loan->check_delivery_date))) {
            throw new DomainException('لا يمكن إعادة ورقة الشيك كمتاحة بالدفتر بعد تسليمها للمستفيد؛ يمكن إعدامها كملغاة فقط.');
        }

        $loanDate = $loan->start_date?->format('Y-m-d')
            ?? $loan->loan_date?->format('Y-m-d')
            ?? $loan->created_at?->format('Y-m-d')
            ?? now()->format('Y-m-d');

        $this->periods->assertOpen($loanDate);

        // قيود صرف القرض
        $loanEntries = JournalEntry::where(function ($q) use ($loan) {
            $q->whereIn('reference_type', [Loan::class, 'App\Models\Loan'])
                ->where('reference_id', $loan->id);
        })
            ->where('status', '!=', 'reversed')
            ->get();

        foreach ($loanEntries as $entry) {
            $this->periods->assertOpen($entry->date);
        }

        // قيود الأقساط المحصلة
        $installmentIds = $loan->installments->pluck('id');
        $installmentJeIds = $loan->installments->pluck('journal_entry_id')->filter();

        $installmentEntries = JournalEntry::where(function ($q) use ($installmentIds, $installmentJeIds) {
            $q->where(function ($sub) use ($installmentIds) {
                $sub->whereIn('reference_type', [LoanInstallment::class, 'App\Models\LoanInstallment'])
                    ->whereIn('reference_id', $installmentIds);
            });
            if ($installmentJeIds->isNotEmpty()) {
                $q->orWhereIn('id', $installmentJeIds);
            }
        })
            ->where('status', '!=', 'reversed')
            ->get();

        foreach ($installmentEntries as $entry) {
            $this->periods->assertOpen($entry->date);
        }

        $reasonSuffix = $reason !== '' ? " ({$reason})" : '';

        return DB::transaction(function () use (
            $loan,
            $loanEntries,
            $installmentEntries,
            $cancelMode,
            $checkAction,
            $reason,
            $reasonSuffix,
            $actor
        ) {
            $lockedLoan = Loan::with(['installments', 'settledLoan'])->lockForUpdate()->findOrFail($loan->id);

            // 1. عكس قيود الأقساط المحصلة أولاً
            foreach ($installmentEntries as $entry) {
                $this->accountingService->reverseJournalEntry(
                    $entry,
                    "إلغاء أثر قسط القرض #{$lockedLoan->id}{$reasonSuffix}"
                );
            }

            // 2. عكس قيود صرف القرض
            foreach ($loanEntries as $entry) {
                $this->accountingService->reverseJournalEntry(
                    $entry,
                    "إلغاء أثر قيد صرف القرض #{$lockedLoan->id}{$reasonSuffix}"
                );
            }

            // 3. معالجة أوراق الشيكات غير المصروفة المرتبطة بالقرض
            $activeChecks = $this->resolveLinkedChecks($lockedLoan, lockForUpdate: true)
                ->filter(fn (Check $chk) => in_array($chk->status, ['used', 'issued', 'handed_over'], true));

            $affectedChecks = [];
            foreach ($activeChecks as $chk) {
                if ($checkAction === 'release') {
                    $chk->update([
                        'status' => 'available',
                        'amount' => null,
                        'beneficiary_name' => null,
                        'national_id' => null,
                        'relationship' => null,
                        'writing_date' => null,
                        'issue_date' => null,
                        'delivery_date' => null,
                        'cashing_date' => null,
                        'payable_type' => null,
                        'payable_id' => null,
                        'notes' => trim(($chk->notes ? $chk->notes.' | ' : '')."تمت إتاحة الورقة مجدداً بعد إلغاء القرض #{$lockedLoan->id}{$reasonSuffix}"),
                    ]);

                    if ($chk->checkbook_id) {
                        Checkbook::where('id', $chk->checkbook_id)
                            ->where('status', 'exhausted')
                            ->update(['status' => 'active']);
                    }
                } else {
                    $chk->update([
                        'status' => 'cancelled',
                        'cancellation_reason' => "إلغاء الشيك بسبب إلغاء القرض رقم {$lockedLoan->id}{$reasonSuffix}",
                        'cancelled_at' => now(),
                        'cancelled_by' => $actor->id,
                    ]);
                }

                $affectedChecks[] = [
                    'check_id' => $chk->id,
                    'check_number' => $chk->check_number,
                    'action' => $checkAction,
                ];
            }

            // 4. توثيق إلغاء السندات المرتبطة دون حذف مادي (يحافظ على مسار التدقيق ويفسّر الحالة في sanad:verify-integrity)
            $allEntryIds = $installmentEntries->pluck('id')->merge($loanEntries->pluck('id'))->filter()->unique()->values();
            if ($allEntryIds->isNotEmpty()) {
                $vouchers = Voucher::whereIn('journal_entry_id', $allEntryIds)->lockForUpdate()->get();
                foreach ($vouchers as $voucher) {
                    $noteTag = "ملغى بالقيد العكسي لإلغاء القرض #{$lockedLoan->id}{$reasonSuffix}";
                    $voucher->update([
                        'notes' => trim(($voucher->notes ? $voucher->notes.' | ' : '').$noteTag),
                    ]);
                }
            }

            // 5. عكس تسوية القرض السابق في حال كان القرض إعادة تمويل (is_refinance)
            if ($lockedLoan->is_refinance && $lockedLoan->settled_loan_id) {
                $settledLoan = Loan::with('installments')->lockForUpdate()->find($lockedLoan->settled_loan_id);
                if ($settledLoan) {
                    $marker = 'تسوية معجلة بمقاصة من القرض الجديد رقم #'.$lockedLoan->id;
                    $instColumns = Schema::getColumnListing('loan_installments');
                    $restoreData = [
                        'is_paid' => false,
                        'paid_at' => null,
                        'notes' => null,
                    ];
                    if (in_array('status', $instColumns, true)) {
                        $restoreData['status'] = 'pending';
                    }

                    $settledLoan->installments()
                        ->where('notes', $marker)
                        ->update($restoreData);

                    if ($settledLoan->status === 'completed') {
                        $settledLoan->update(['status' => 'active']);
                    }
                }

                if ($loanEntries->isNotEmpty()) {
                    LoanSettlement::whereIn('journal_entry_id', $loanEntries->pluck('id'))->delete();
                }
            }

            // 6. الحذف الناعم للأقساط وتحديد مصير القرض وتحديث حالة المذكرة المرتبطة بدقة
            $lockedLoan->installments()->delete();
            $memoId = $lockedLoan->loan_memo_id;

            if ($cancelMode === 'revert_pending') {
                $lockedLoan->update([
                    'status' => 'pending',
                    'approved_by' => null,
                    'approved_at' => null,
                    'check_number' => null,
                    'check_issue_date' => null,
                    'check_delivery_date' => null,
                    'check_cashing_date' => null,
                    'notes' => trim(($lockedLoan->notes ? $lockedLoan->notes."\n" : '').'['.now()->format('Y-m-d')."] تم إلغاء الصرف وإرجاع القرض لحالة انتظار الاعتماد{$reasonSuffix}"),
                ]);

                // إبقاء القرض ضمن مذكرته وإعادة المذكرة إلى مسودة إذا كانت معتمدة حتى يتمكن المستخدم من تعديل الشيكات وإعادة الاعتماد
                if ($memoId) {
                    $parentMemo = \App\Models\LoanMemo::lockForUpdate()->find($memoId);
                    if ($parentMemo && $parentMemo->status !== 'draft') {
                        $parentMemo->update([
                            'status' => 'draft',
                            'approved_by' => null,
                            'approved_at' => null,
                        ]);
                    }
                }
            } else {
                $lockedLoan->update(['loan_memo_id' => null]);
                $lockedLoan->delete();

                // إذا كانت المذكرة معتمدة ولم يتبق بها أي قروض معتمدة/نشطة (أو أصبحت فارغة)، تُعاد لمسودة لتفادي بقاء مذكرة فارغة مقفلة
                if ($memoId) {
                    $parentMemo = \App\Models\LoanMemo::lockForUpdate()->find($memoId);
                    if ($parentMemo && $parentMemo->status !== 'draft') {
                        $hasActiveOrCompletedRemaining = $parentMemo->loans()
                            ->whereIn('status', ['approved', 'active', 'completed', 'overdue'])
                            ->exists();

                        if (! $hasActiveOrCompletedRemaining) {
                            $parentMemo->update([
                                'status' => 'draft',
                                'approved_by' => null,
                                'approved_at' => null,
                            ]);
                        }
                    }
                }
            }

            // 7. توثيق سجل التدقيق الصريح
            AuditLog::create([
                'user_id' => $actor->id,
                'action' => $cancelMode === 'revert_pending' ? 'cancel_loan_to_pending' : 'delete_loan',
                'route_name' => 'loans.destroy',
                'method' => request()->method(),
                'ip_address' => request()->ip(),
                'auditable_type' => Loan::class,
                'auditable_id' => $lockedLoan->id,
                'metadata' => [
                    'loan_id' => $lockedLoan->id,
                    'member_id' => $lockedLoan->member_id,
                    'loan_amount' => $lockedLoan->requested_loan_amount ?? $lockedLoan->amount,
                    'cancel_mode' => $cancelMode,
                    'check_action' => $checkAction,
                    'cancellation_reason' => $reason !== '' ? $reason : null,
                    'reversed_loan_entries' => $loanEntries->pluck('id')->toArray(),
                    'reversed_installment_entries' => $installmentEntries->pluck('id')->toArray(),
                    'affected_checks' => $affectedChecks,
                ],
            ]);

            return [
                'cancel_mode' => $cancelMode,
                'check_action' => $checkAction,
                'affected_checks' => $affectedChecks,
            ];
        });
    }

    private function resolveLinkedChecks(Loan $loan, bool $lockForUpdate = false)
    {
        $query = Check::where(function ($q) use ($loan) {
            $q->where(function ($sq) use ($loan) {
                $sq->where('payable_type', Loan::class)
                    ->where('payable_id', $loan->id);
            });
            if ($loan->check_number) {
                $q->orWhere('check_number', $loan->check_number);
            }
        });

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}

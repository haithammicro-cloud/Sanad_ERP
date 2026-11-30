<?php

namespace App\Console\Commands;

use App\FinancialPeriodService;
use App\Models\AuditLog;
use App\Models\JournalEntry;
use App\Models\MonthlySubscription;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\SequenceService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SanadRepairReversedBatchSubscriptionsCommand extends Command
{
    protected $signature = 'sanad:repair-reversed-batch-subscriptions
                            {--dry-run : Preview affected batches without modifying the database}';

    protected $description = 'Restore active accounting entries and batch vouchers for paid subscriptions stranded on reversed batch journal entries';

    public function handle(
        AccountingService $accountingService,
        FinancialPeriodService $periods,
        SequenceService $sequenceService
    ): int {
        $dryRun = (bool) $this->option('dry-run');

        $affectedJeIds = MonthlySubscription::where('is_paid', true)
            ->whereNotNull('journal_entry_id')
            ->whereHas('journalEntry', fn ($q) => $q->where('status', 'reversed'))
            ->distinct()
            ->orderBy('journal_entry_id')
            ->pluck('journal_entry_id');

        if ($affectedJeIds->isEmpty()) {
            $this->info('✅ لا توجد اشتراكات مسددة مرتبطة بقيود مجمعة معكوسة. السجلات متوافقة 100%.');

            return self::SUCCESS;
        }

        $totalSubs = MonthlySubscription::where('is_paid', true)
            ->whereIn('journal_entry_id', $affectedJeIds)
            ->count();

        $totalSubsSum = (float) MonthlySubscription::where('is_paid', true)
            ->whereIn('journal_entry_id', $affectedJeIds)
            ->sum('subscription_amount');

        $this->info("تم رصد ({$affectedJeIds->count()}) قيداً مجمعاً معكوساً مرتبطاً بعدد ({$totalSubs}) اشتراكاً مسدداً بإجمالي ".number_format($totalSubsSum, 2).' ج.م.');

        if ($dryRun) {
            $this->warn('وضع المعاينة (--dry-run): لم يتم إجراء أي تعديل على قاعدة البيانات.');

            return self::SUCCESS;
        }

        $repairedBatches = 0;
        $relinkedSubs = 0;
        $linkedOrphanCancelVouchers = 0;
        $totalRestored = '0.0000';

        DB::transaction(function () use (
            $affectedJeIds,
            $accountingService,
            $periods,
            $sequenceService,
            &$repairedBatches,
            &$relinkedSubs,
            &$linkedOrphanCancelVouchers,
            &$totalRestored
        ) {
            foreach ($affectedJeIds as $jeId) {
                $origJe = JournalEntry::with('lines')->lockForUpdate()->find($jeId);
                if (! $origJe || $origJe->status !== 'reversed') {
                    continue;
                }

                $paidSubs = MonthlySubscription::where('journal_entry_id', $origJe->id)
                    ->where('is_paid', true)
                    ->lockForUpdate()
                    ->get(['id', 'subscription_amount', 'month', 'year']);

                if ($paidSubs->isEmpty()) {
                    continue;
                }

                $paidSum = '0.0000';
                foreach ($paidSubs as $s) {
                    $paidSum = bcadd($paidSum, (string) $s->subscription_amount, 4);
                }

                $paidAmountRounded = round((float) $paidSum, 2);
                if ($paidAmountRounded <= 0) {
                    continue;
                }

                $debitLine = $origJe->lines->firstWhere('debit', '>', 0);
                $creditLine = $origJe->lines->firstWhere('credit', '>', 0);
                $debitAccId = $debitLine?->account_id ?? fund_account('default_bank', '1101')?->id;
                $creditAccId = $creditLine?->account_id ?? fund_account('subscriptions_revenue', '4101')?->id;

                if (! $debitAccId || ! $creditAccId) {
                    throw new \RuntimeException("تعذر تحديد حسابات الترحيل للقيد المجمع #{$origJe->id}.");
                }

                $entryDate = $this->resolveSafePostingDate($origJe, $periods);
                $origVoucher = Voucher::where('journal_entry_id', $origJe->id)->first();

                if ($origVoucher && $origJe->reversed_by_id) {
                    $linkedOrphanCancelVouchers += Voucher::whereNull('journal_entry_id')
                        ->where('notes', 'like', "%{$origVoucher->voucher_number}%")
                        ->update(['journal_entry_id' => $origJe->reversed_by_id]);
                }

                $voucherNumber = $this->allocateUniqueVoucherNumber($sequenceService, $entryDate);
                $samplePeriod = $paidSubs->first();
                $periodLabel = $samplePeriod ? "{$samplePeriod->month}/{$samplePeriod->year}" : $entryDate;

                $newVoucher = Voucher::create([
                    'voucher_number' => $voucherNumber,
                    'type' => 'receipt',
                    'amount' => $paidAmountRounded,
                    'member_id' => null,
                    'payment_method' => $origVoucher?->payment_method ?? 'bank_transfer',
                    'voucher_date' => $entryDate,
                    'notes' => "سند قبض مجمع مصحح لاشتراكات شهر {$periodLabel} ({$paidSubs->count()} اشتراكاً مستمراً) — إعادة إثبات بعد استبعاد الاشتراكات الملغاة من القيد #{$origJe->id}",
                    'created_by' => auth()->id() ?? $origJe->created_by,
                    'approved_by' => null,
                ]);

                $newJe = $accountingService->createJournalEntry(
                    date: $entryDate,
                    description: "قيد إعادة إثبات تحصيل اشتراكات الأعضاء المجمعة المستمرة لشهر ({$periodLabel}) — مصحح عن القيد المعكوس #{$origJe->id} ({$paidSubs->count()} اشتراكاً)",
                    lines: [
                        [
                            'account_id' => $debitAccId,
                            'debit' => $paidAmountRounded,
                            'credit' => 0,
                            'memo' => "إعادة إثبات تحصيل اشتراكات شهر {$periodLabel} الفعلية ({$paidSubs->count()} عضواً)",
                        ],
                        [
                            'account_id' => $creditAccId,
                            'debit' => 0,
                            'credit' => $paidAmountRounded,
                            'memo' => "إيراد اشتراكات شهر {$periodLabel} الفعلية (مصحح عن #{$origJe->id})",
                        ],
                    ],
                    referenceType: Voucher::class,
                    referenceId: $newVoucher->id,
                    createdBy: auth()->id() ?? $origJe->created_by
                );

                $newVoucher->update(['journal_entry_id' => $newJe->id]);

                $subIds = $paidSubs->pluck('id')->all();
                foreach (array_chunk($subIds, 500) as $chunk) {
                    MonthlySubscription::whereIn('id', $chunk)->update([
                        'journal_entry_id' => $newJe->id,
                        'voucher_id' => $newVoucher->id,
                    ]);
                }

                $repairedBatches++;
                $relinkedSubs += count($subIds);
                $totalRestored = bcadd($totalRestored, bcadd('0', (string) $paidAmountRounded, 4), 4);
            }

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'sanad.repair_reversed_batch_subscriptions',
                'auditable_type' => JournalEntry::class,
                'auditable_id' => null,
                'metadata' => [
                    'repaired_batches' => $repairedBatches,
                    'relinked_subscriptions' => $relinkedSubs,
                    'linked_orphan_cancel_vouchers' => $linkedOrphanCancelVouchers,
                    'total_restored_amount' => number_format((float) $totalRestored, 2, '.', ''),
                ],
            ]);
        });

        $this->info("✅ اكتمل الإصلاح الجنائي بنجاح: تم إعادة إثبات ({$repairedBatches}) قيداً مجمعاً لعدد ({$relinkedSubs}) اشتراكاً مسدداً بإجمالي ".number_format((float) $totalRestored, 2).' ج.م.');
        if ($linkedOrphanCancelVouchers > 0) {
            $this->line("   تم ربط ({$linkedOrphanCancelVouchers}) سند صرف عكسي جزئي بقيد العكس المرجعي الخاص بها.");
        }

        return self::SUCCESS;
    }

    private function resolveSafePostingDate(JournalEntry $origJe, FinancialPeriodService $periods): string
    {
        if ($origJe->date) {
            $candidate = Carbon::parse($origJe->date);

            try {
                $periods->assertOpen($candidate);

                return $candidate->toDateString();
            } catch (\Throwable) {
                // إذا كانت الفترة الأصلية مغلقة نرحّل قيد التسوية بتاريخ اليوم المفتوح
            }
        }

        return now()->toDateString();
    }

    private function allocateUniqueVoucherNumber(SequenceService $sequenceService, string $date): string
    {
        do {
            $number = $sequenceService->nextVoucherNumber('receipt', $date);
        } while (Voucher::where('voucher_number', $number)->exists());

        return $number;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\MonthlySubscription;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SanadPostHistoricalLedgerCommand extends Command
{
    protected $signature = 'sanad:post-historical-ledger
                            {--dry-run : Simulate posting and show numbers without modifying database}
                            {--force : Execute the posting without interactive prompt}';

    protected $description = 'Generate and post balanced double-entry vouchers for historical subscriptions and loans (1994-2026) to the General Ledger';

    public function handle(): int
    {
        $this->info('====================================================================');
        $this->info('  ترحيل الحركات التاريخية إلى دفتر اليومية العامة وميزان المراجعة  ');
        $this->info('  صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548) ');
        $this->info('====================================================================');
        $this->newLine();

        $dryRun = (bool) $this->option('dry-run');
        if ($dryRun) {
            $this->warn('⚠️ وضع المحاكاة (Dry Run): لن يتم إجراء أي تعديل فعلي على قاعدة البيانات.');
        }

        // 1. التحقق من الحسابات المطلوبة في شجرة الحسابات
        $bankAccount = Account::where('code', '1101')->first();
        $loanAccount = Account::where('code', '1103')->first();
        $subsRevAccount = Account::where('code', '4101')->first();
        $loanInterestRevAccount = Account::where('code', '4104')->first();
        $loanPenaltyRevAccount = Account::where('code', '4105')->first();

        if (! $bankAccount || ! $loanAccount || ! $subsRevAccount || ! $loanInterestRevAccount) {
            $this->error('❌ خطأ: الحسابات المحاسبية الأساسية (1101, 1103, 4101, 4104) غير موجودة في شجرة الحسابات.');
            return self::FAILURE;
        }

        // 2. إحصاء المعاملات المستهدفة
        $unpostedSubsBatches = DB::table('monthly_subscriptions')
            ->where('is_paid', 1)
            ->whereNull('journal_entry_id')
            ->selectRaw("year, month, COUNT(*) as cnt, SUM(subscription_amount) as total_amt")
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $unpostedLoans = Loan::with('member')
            ->whereIn('status', ['approved', 'active', 'overdue', 'paid', 'completed'])
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('journal_entries')
                    ->where('journal_entries.reference_type', Loan::class)
                    ->whereColumn('journal_entries.reference_id', 'loans.id')
                    ->where('journal_entries.status', '!=', 'reversed');
            })
            ->get();

        $unpostedInstBatches = DB::table('loan_installments')
            ->where('is_paid', 1)
            ->whereNull('journal_entry_id')
            ->selectRaw("SUBSTRING(paid_date, 1, 7) as ym, COUNT(*) as cnt, SUM(principal_amount) as princ, SUM(interest_amount) as intr, SUM(delay_penalty) as pen, SUM(paid_amount) as paid")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $totalSubAmount = '0.00';
        foreach ($unpostedSubsBatches as $sb) {
            $totalSubAmount = bcadd($totalSubAmount, (string) $sb->total_amt, 2);
        }

        $totalLoanPrincipal = '0.00';
        foreach ($unpostedLoans as $l) {
            $p = (string) ($l->requested_loan_amount ?: ($l->allowed_loan_amount ?: 0));
            $totalLoanPrincipal = bcadd($totalLoanPrincipal, $p, 2);
        }

        $totalInstPaid = '0.00';
        $totalInstPrinc = '0.00';
        $totalInstIntr = '0.00';
        $totalInstPen = '0.00';
        foreach ($unpostedInstBatches as $ib) {
            $totalInstPaid = bcadd($totalInstPaid, (string) $ib->paid, 2);
            $totalInstPrinc = bcadd($totalInstPrinc, (string) $ib->princ, 2);
            $totalInstIntr = bcadd($totalInstIntr, (string) $ib->intr, 2);
            $totalInstPen = bcadd($totalInstPen, (string) $ib->pen, 2);
        }

        $this->table(
            ['البند التشغيلي', 'عدد الدفعات / السجلات', 'إجمالي المبلغ (ج.م)'],
            [
                ['اشتراكات الأعضاء الدورية (1994-2026)', $unpostedSubsBatches->count() . ' شهراً', number_format($totalSubAmount, 2)],
                ['سلف وقروض الأعضاء المنصرفة', $unpostedLoans->count() . ' قرضاً', number_format($totalLoanPrincipal, 2)],
                ['أقساط السلف المحصلة', $unpostedInstBatches->count() . ' شهراً', number_format($totalInstPaid, 2)],
            ]
        );

        if ($unpostedSubsBatches->isEmpty() && $unpostedLoans->isEmpty() && $unpostedInstBatches->isEmpty()) {
            $this->info('✅ كافة الاشتراكات والقروض والأقساط مرحلة بالكامل مسبقاً إلى دفتر اليومية العامة.');
            return self::SUCCESS;
        }

        if (! $dryRun && ! $this->option('force')) {
            if (! $this->confirm('هل أنت متأكد من رغبتك في توليد وترحيل قيود اليومية العامة لهذه الحركات التاريخية؟', true)) {
                $this->warn('تم إلغاء العملية بناءً على طلبك.');
                return self::SUCCESS;
            }
        }

        if ($dryRun) {
            $this->info('انتهت المحاكاة بنجاح دون أخطاء.');
            return self::SUCCESS;
        }

        $this->info('🔄 جاري بدء الترحيل المحاسبي الذري...');

        $adminUserId = DB::table('users')->value('id') ?? 1;

        DB::beginTransaction();

        try {
            // 3. تهيئة الفترات المالية السنوية (1994 - 2026) لضمان اتساق الحوكمة
            for ($yr = 1994; $yr <= 2026; $yr++) {
                FinancialPeriod::firstOrCreate(
                    ['year' => $yr],
                    [
                        'starts_at' => "{$yr}-01-01",
                        'ends_at' => "{$yr}-12-31",
                        'status' => 'open',
                        'notes' => 'سنة مالية معتمدة وفق لائحة الصندوق',
                    ]
                );
            }

            // 4. ترحيل اشتراكات الأعضاء (393 دفعة شهرية)
            $this->line('⏳ ترحيل اشتراكات الأعضاء الدورية (1994-2026)...');
            $subsBar = $this->output->createProgressBar($unpostedSubsBatches->count());
            $subsBar->start();

            foreach ($unpostedSubsBatches as $sb) {
                $year = (int) $sb->year;
                $month = (int) $sb->month;
                $amount = bcadd('0', (string) $sb->total_amt, 4);

                if (bccomp($amount, '0.0000', 4) <= 0) {
                    $subsBar->advance();
                    continue;
                }

                $entryDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
                $paddedMonth = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
                $baseVoucherNumber = "REC-{$year}{$paddedMonth}-SUB";
                $voucherNumber = $baseVoucherNumber;
                $suffix = 1;
                while (Voucher::where('voucher_number', $voucherNumber)->exists()) {
                    $suffix++;
                    $voucherNumber = "{$baseVoucherNumber}-{$suffix}";
                }

                // سند قبض رسمي
                $voucher = Voucher::create([
                    'voucher_number' => $voucherNumber,
                    'type' => 'receipt',
                    'amount' => (float) $amount,
                    'voucher_date' => $entryDate,
                    'payment_method' => 'bank_transfer',
                    'notes' => "توريد استقطاعات اشتراكات الأعضاء المجمعة لشهر {$month}/{$year}",
                    'created_by' => $adminUserId,
                    'approved_by' => $adminUserId,
                    'approved_at' => $entryDate,
                ]);

                // قيد اليومية العامة
                $entry = JournalEntry::create([
                    'date' => $entryDate,
                    'description' => "إثبات تحصيل وتوريد اشتراكات الأعضاء المجمعة لشهر {$month}/{$year}",
                    'status' => 'posted',
                    'reference_type' => Voucher::class,
                    'reference_id' => $voucher->id,
                    'reference_number' => $voucherNumber,
                    'created_by' => $adminUserId,
                    'approved_by' => $adminUserId,
                    'approved_at' => $entryDate,
                ]);

                // أطراف القيد: مدين بنك، دائن إيراد اشتراكات
                $entry->lines()->create([
                    'account_id' => $bankAccount->id,
                    'debit' => $amount,
                    'credit' => '0.0000',
                    'memo' => "تحصيل استقطاعات اشتراكات شهر {$month}/{$year}",
                ]);

                $entry->lines()->create([
                    'account_id' => $subsRevAccount->id,
                    'debit' => '0.0000',
                    'credit' => $amount,
                    'memo' => "إيراد اشتراكات الأعضاء لشهر {$month}/{$year}",
                ]);

                $voucher->update(['journal_entry_id' => $entry->id]);

                // ربط سجلات الاشتراكات بالقيد وسند القبض
                DB::table('monthly_subscriptions')
                    ->where('year', $year)
                    ->where('month', $month)
                    ->where('is_paid', 1)
                    ->whereNull('journal_entry_id')
                    ->update([
                        'journal_entry_id' => $entry->id,
                        'voucher_id' => $voucher->id,
                    ]);

                $subsBar->advance();
            }
            $subsBar->finish();
            $this->newLine();

            // 5. ترحيل السلف والقروض المنصرفة (924 قرضاً)
            $this->line('⏳ ترحيل سلف وقروض الأعضاء المنصرفة...');
            $loansBar = $this->output->createProgressBar($unpostedLoans->count());
            $loansBar->start();

            foreach ($unpostedLoans as $loan) {
                $principal = (string) ($loan->requested_loan_amount ?: ($loan->allowed_loan_amount ?: 0));
                $principal = bcadd('0', $principal, 4);

                if (bccomp($principal, '0.0000', 4) <= 0) {
                    $loansBar->advance();
                    continue;
                }

                $loanDate = $loan->loan_date ? Carbon::parse($loan->loan_date)->toDateString() : '2024-01-01';
                $cleanDate = str_replace('-', '', $loanDate);
                $voucherNumber = "PAY-{$cleanDate}-L{$loan->id}";
                $memberName = $loan->member?->name ?? 'عضو صندوق';
                $checkText = $loan->check_number ? " بموجب الشيك ({$loan->check_number})" : '';

                // سند صرف رسمي
                $voucher = Voucher::create([
                    'voucher_number' => $voucherNumber,
                    'type' => 'payment',
                    'amount' => (float) $principal,
                    'member_id' => $loan->member_id,
                    'voucher_date' => $loanDate,
                    'payment_method' => 'cheque',
                    'notes' => "صرف سلفة للعضو: {$memberName}{$checkText}",
                    'created_by' => $adminUserId,
                    'approved_by' => $adminUserId,
                    'approved_at' => $loanDate,
                ]);

                // قيد اليومية العامة
                $entry = JournalEntry::create([
                    'date' => $loanDate,
                    'description' => "اعتماد وصرف سلفة للعضو: {$memberName} رقم (L-{$loan->id}){$checkText}",
                    'status' => 'posted',
                    'reference_type' => Loan::class,
                    'reference_id' => $loan->id,
                    'reference_number' => $voucherNumber,
                    'created_by' => $adminUserId,
                    'approved_by' => $adminUserId,
                    'approved_at' => $loanDate,
                ]);

                // أطراف القيد: مدين سلف وقروض (1103)، دائن بنك (1101)
                $entry->lines()->create([
                    'account_id' => $loanAccount->id,
                    'debit' => $principal,
                    'credit' => '0.0000',
                    'memo' => "إثبات مديونية أصل السلفة - {$memberName}",
                ]);

                $entry->lines()->create([
                    'account_id' => $bankAccount->id,
                    'debit' => '0.0000',
                    'credit' => $principal,
                    'memo' => "صرف قيمة السلفة من البنك - {$memberName}",
                ]);

                $voucher->update(['journal_entry_id' => $entry->id]);

                $loansBar->advance();
            }
            $loansBar->finish();
            $this->newLine();

            // 6. ترحيل أقساط السلف المحصلة (59 دفعة شهرية)
            $this->line('⏳ ترحيل أقساط السلف المحصلة...');
            $instBar = $this->output->createProgressBar($unpostedInstBatches->count());
            $instBar->start();

            foreach ($unpostedInstBatches as $ib) {
                $ym = $ib->ym;
                $princ = bcadd('0', (string) $ib->princ, 4);
                $intr = bcadd('0', (string) $ib->intr, 4);
                $pen = bcadd('0', (string) $ib->pen, 4);
                $paid = bcadd('0', (string) $ib->paid, 4);

                if (bccomp($paid, '0.0000', 4) <= 0) {
                    $instBar->advance();
                    continue;
                }

                $parts = explode('-', $ym);
                $year = (int) ($parts[0] ?? date('Y'));
                $month = (int) ($parts[1] ?? 1);
                $entryDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
                $cleanYm = str_replace('-', '', $ym);
                $voucherNumber = "REC-{$cleanYm}-INST";

                // سند قبض رسمي
                $voucher = Voucher::create([
                    'voucher_number' => $voucherNumber,
                    'type' => 'receipt',
                    'amount' => (float) $paid,
                    'voucher_date' => $entryDate,
                    'payment_method' => 'bank_transfer',
                    'notes' => "تحصيل أقساط سلف الأعضاء المجمعة لشهر {$month}/{$year}",
                    'created_by' => $adminUserId,
                    'approved_by' => $adminUserId,
                    'approved_at' => $entryDate,
                ]);

                // قيد اليومية العامة
                $entry = JournalEntry::create([
                    'date' => $entryDate,
                    'description' => "تحصيل وإقفال أقساط سلف الأعضاء لشهر {$month}/{$year}",
                    'status' => 'posted',
                    'reference_type' => Voucher::class,
                    'reference_id' => $voucher->id,
                    'reference_number' => $voucherNumber,
                    'created_by' => $adminUserId,
                    'approved_by' => $adminUserId,
                    'approved_at' => $entryDate,
                ]);

                // أطراف القيد:
                // مدين: البنك بإجمالي المبلغ المحصل
                $entry->lines()->create([
                    'account_id' => $bankAccount->id,
                    'debit' => $paid,
                    'credit' => '0.0000',
                    'memo' => "تحصيل أقساط سلف شهر {$month}/{$year}",
                ]);

                // دائن: سلف وقروض الأعضاء (1103) بجزء أصل القرض
                $entry->lines()->create([
                    'account_id' => $loanAccount->id,
                    'debit' => '0.0000',
                    'credit' => $princ,
                    'memo' => "سداد أصل سلف شهر {$month}/{$year}",
                ]);

                // دائن: أتعاب وعوائد السلف (4104) بجزء الفائدة
                if (bccomp($intr, '0.0000', 4) > 0) {
                    $entry->lines()->create([
                        'account_id' => $loanInterestRevAccount->id,
                        'debit' => '0.0000',
                        'credit' => $intr,
                        'memo' => "عائد أتعاب سلف شهر {$month}/{$year}",
                    ]);
                }

                // دائن: غرامات التأخير (4105) إن وجدت
                if (bccomp($pen, '0.0000', 4) > 0 && $loanPenaltyRevAccount) {
                    $entry->lines()->create([
                        'account_id' => $loanPenaltyRevAccount->id,
                        'debit' => '0.0000',
                        'credit' => $pen,
                        'memo' => "غرامات تأخير أقساط سلف شهر {$month}/{$year}",
                    ]);
                }

                $voucher->update(['journal_entry_id' => $entry->id]);

                // ربط الأقساط بالقيد وسند القبض
                DB::table('loan_installments')
                    ->whereRaw("SUBSTRING(paid_date, 1, 7) = ?", [$ym])
                    ->where('is_paid', 1)
                    ->whereNull('journal_entry_id')
                    ->update(['journal_entry_id' => $entry->id]);

                $instBar->advance();
            }
            $instBar->finish();
            $this->newLine();

            // 7. تحديث رصيد البنوك
            $affectedBanks = Bank::where('account_id', $bankAccount->id)->get();
            foreach ($affectedBanks as $bank) {
                $bank->updateQuietly(['current_balance' => $bank->balanceAsOf()]);
            }

            // 8. تسجيل التدقيق الجنائي للدفعة
            AuditLog::create([
                'user_id' => $adminUserId,
                'action' => 'historical_ledger_posting',
                'route_name' => 'artisan:sanad:post-historical-ledger',
                'method' => 'CLI',
                'response_status' => 200,
                'ip_address' => '127.0.0.1',
                'auditable_type' => 'App\Models\JournalEntry',
                'auditable_id' => null,
                'input' => [
                    'subscriptions_batches' => $unpostedSubsBatches->count(),
                    'subscriptions_total' => $totalSubAmount,
                    'loans_count' => $unpostedLoans->count(),
                    'loans_total' => $totalLoanPrincipal,
                    'installments_batches' => $unpostedInstBatches->count(),
                    'installments_total' => $totalInstPaid,
                ],
                'metadata' => [
                    'timestamp' => now()->toIso8601String(),
                    'note' => 'ترحيل وتوليد القيود والسندات التاريخية لبيانات 32 عاماً وفق معايير الحوكمة وقرار 548',
                ],
            ]);

            DB::commit();

            $this->newLine();
            $this->info('✅ تم إكمال الترحيل المحاسبي والتثبيت الجنائي بنجاح 100%.');

        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('❌ حدث خطأ أثناء الترحيل المحاسبي وتم التراجع عن كافة العمليات: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

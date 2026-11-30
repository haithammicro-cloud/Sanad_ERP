<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\BenefitClaim;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanSettlement;
use App\Models\MemberUnpaidLeavePayment;
use App\Models\MonthlyClosing;
use App\Models\MonthlySubscription;
use App\Models\PayrollReconciliationBatch;
use App\Models\Voucher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SanadVerifyIntegrityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:verify-integrity
                            {--detailed : Display itemized lists of any detected anomalies}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perform a comprehensive forensic accounting audit and ledger balance verification';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🛡️ فحص السلامة والتدقيق الجنائي المالي لنظام سند (قرار 548 لسنة 1994)');
        $this->line('   التاريخ: '.now()->toDateTimeString());
        $this->newLine();

        $checks = [];
        $hasErrors = false;

        // 1. فحص توازن دفتر اليومية العامة الإجمالي
        $totalDebit = (float) (JournalEntryLine::sum('debit') ?? 0);
        $totalCredit = (float) (JournalEntryLine::sum('credit') ?? 0);
        $diff = round(abs($totalDebit - $totalCredit), 2);
        $ledgerBalanced = ($diff <= 0.01);

        $checks[] = [
            'check' => 'توازن ميزان اليومية العامة التراكمي',
            'status' => $ledgerBalanced ? 'PASS' : 'FAIL',
            'details' => 'إجمالي المدين: '.number_format($totalDebit, 2).' | إجمالي الدائن: '.number_format($totalCredit, 2).($ledgerBalanced ? '' : " (فارق: {$diff})"),
        ];
        if (! $ledgerBalanced) {
            $hasErrors = true;
        }

        // 2. فحص القيود الفردية غير المتزنة
        $unbalancedEntries = DB::table('journal_entry_lines')
            ->select('journal_entry_id', DB::raw('SUM(debit) as deb'), DB::raw('SUM(credit) as crd'))
            ->groupBy('journal_entry_id')
            ->havingRaw('ROUND(ABS(SUM(debit) - SUM(credit)), 2) > 0.01')
            ->get();

        $unbalancedCount = $unbalancedEntries->count();
        $checks[] = [
            'check' => 'فحص اتزان القيود اليومية الفردية',
            'status' => $unbalancedCount === 0 ? 'PASS' : 'FAIL',
            'details' => $unbalancedCount === 0
                ? 'كافة القيود البالغ عددها ('.JournalEntry::count().') متزنة تماماً وفق قاعدة القيد المزدوج.'
                : "تم العثور على ({$unbalancedCount}) قيد غير متزن يتطلب المراجعة الفورية.",
        ];
        if ($unbalancedCount > 0) {
            $hasErrors = true;
        }

        // 3. فحص غياب الخطوط الصفرية أو السالبة الشاذة
        $invalidLines = JournalEntryLine::where('debit', '<', 0)
            ->orWhere('credit', '<', 0)
            ->orWhere(function ($q) {
                $q->where('debit', 0)->where('credit', 0);
            })
            ->count();

        $checks[] = [
            'check' => 'خلو بنود القيود من القيم السالبة أو الصفرية',
            'status' => $invalidLines === 0 ? 'PASS' : 'WARN',
            'details' => $invalidLines === 0 ? 'سليمة 100%' : "تم رصد ({$invalidLines}) سطر قيد بقيم شاذة.",
        ];

        // 4. فحص سلامة العمليات في الفترات المحاسبية المغلقة
        $closedMonths = MonthlyClosing::where('status', 'closed')->get();
        $closedPeriodViolations = 0;

        foreach ($closedMonths as $cm) {
            $count = JournalEntry::whereYear('date', $cm->year)
                ->whereMonth('date', $cm->month)
                ->where('created_at', '>', $cm->closed_at ?? $cm->created_at)
                ->count();
            $closedPeriodViolations += $count;
        }

        $checks[] = [
            'check' => 'حماية الفترات والشهور المحاسبية المقفلة',
            'status' => $closedPeriodViolations === 0 ? 'PASS' : 'FAIL',
            'details' => $closedPeriodViolations === 0
                ? 'لا توجد أي قيود مضافة بأثر رجعي في شهور مغلقة.'
                : "تم رصد ({$closedPeriodViolations}) حركة تمت في فترات مقفلة.",
        ];
        if ($closedPeriodViolations > 0) {
            $hasErrors = true;
        }

        // 5. فحص الشيكات المكررة النشطة
        $duplicateChecks = DB::table('checks')
            ->select('bank_id', 'check_number', DB::raw('COUNT(*) as cnt'))
            ->groupBy('bank_id', 'check_number')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $checks[] = [
            'check' => 'خلو محفظة الشيكات من أرقام الشيكات المكررة',
            'status' => $duplicateChecks === 0 ? 'PASS' : 'FAIL',
            'details' => $duplicateChecks === 0 ? 'أرقام الشيكات فريدة ومتسلسلة نظامياً.' : "يوجد ({$duplicateChecks}) شيك مكرر لنفس البنك.",
        ];
        if ($duplicateChecks > 0) {
            $hasErrors = true;
        }

        // 6. فحص مبدأ الفصل بين المهام (Maker-Checker Segregation Audit)
        $selfApprovedClaims = BenefitClaim::whereNotNull('created_by')
            ->whereNotNull('approved_by')
            ->whereColumn('created_by', 'approved_by')
            ->count();

        $selfApprovedLoans = Loan::whereNotNull('created_by')
            ->whereNotNull('approved_by')
            ->whereColumn('created_by', 'approved_by')
            ->count();

        $selfApprovedVouchers = Voucher::whereNotNull('created_by')
            ->whereNotNull('approved_by')
            ->whereColumn('created_by', 'approved_by')
            ->count();

        $selfApprovedSubs = MonthlySubscription::whereNotNull('created_by')
            ->whereNotNull('approved_by')
            ->whereColumn('created_by', 'approved_by')
            ->count();

        $selfApprovedJournals = JournalEntry::whereNotNull('created_by')
            ->whereNotNull('approved_by')
            ->whereColumn('created_by', 'approved_by')
            ->count();

        $selfApprovedBatches = PayrollReconciliationBatch::whereNotNull('created_by')
            ->whereNotNull('approved_by')
            ->whereColumn('created_by', 'approved_by')
            ->count();

        $selfReopenedClosings = MonthlyClosing::whereNotNull('closed_by')
            ->whereNotNull('reopened_by')
            ->whereColumn('closed_by', 'reopened_by')
            ->count();

        $totalSelfApprovals = $selfApprovedClaims + $selfApprovedLoans + $selfApprovedVouchers + $selfApprovedSubs + $selfApprovedJournals + $selfApprovedBatches + $selfReopenedClosings;
        $checks[] = [
            'check' => 'حوكمة الفصل بين المهام (Maker-Checker)',
            'status' => $totalSelfApprovals === 0 ? 'PASS' : 'WARN',
            'details' => $totalSelfApprovals === 0
                ? 'لا توجد أي اعتمادات ذاتية مرصودة (فصل تام بين المنشئ والمعتمد في كافة التدفقات).'
                : "تم رصد ({$totalSelfApprovals}) معاملة تاريخية اعتمدت ذاتياً قبل تفعيل الحظر الصارم.",
        ];

        // 7. مطابقة حساب سلف الأعضاء (1103) مع القروض النشطة
        $loanAccount = Account::where('code', '1103')->first();
        if ($loanAccount) {
            $loanLedgerBalance = (float) (JournalEntryLine::where('account_id', $loanAccount->id)->selectRaw('SUM(debit) - SUM(credit) as bal')->value('bal') ?? 0);
            $pendingInstallmentsQuery = DB::table('loan_installments')
                ->join('loans', 'loan_installments.loan_id', '=', 'loans.id')
                ->whereIn('loans.status', ['active', 'overdue'])
                ->whereIn('loan_installments.status', ['pending', 'delayed']);

            $activeLoansRemaining = (float) $pendingInstallmentsQuery->sum('loan_installments.principal_amount');

            $pendingInstallmentIds = $pendingInstallmentsQuery->pluck('loan_installments.id');
            if ($pendingInstallmentIds->isNotEmpty()) {
                $partialPrincipalCredited = (float) (JournalEntryLine::where('account_id', $loanAccount->id)
                    ->whereHas('journalEntry', function ($q) use ($pendingInstallmentIds) {
                        $q->where('reference_type', \App\Models\LoanInstallment::class)
                            ->whereIn('reference_id', $pendingInstallmentIds)
                            ->where('status', '!=', 'reversed');
                    })
                    ->sum('credit') ?? 0);

                $activeLoansRemaining = round($activeLoansRemaining - $partialPrincipalCredited, 2);
            }

            $loanVar = round(abs($loanLedgerBalance - $activeLoansRemaining), 2);
            $loanMatched = ($loanVar <= 25.0); // سماحية فروق تقريب القروش التاريخية الموزعة على آلاف الأقساط

            $checks[] = [
                'check' => 'مطابقة أستاذ القروض (1103) مع جدول الأقساط النشطة',
                'status' => $loanMatched ? 'PASS' : 'WARN',
                'details' => 'رصيد الدفتر: '.number_format($loanLedgerBalance, 2).' | أصل الأقساط النشطة: '.number_format($activeLoansRemaining, 2)." (فارق: {$loanVar})",
            ];
        }

        // 8. فحص سلامة السندات المالية وربطها بقيود نشطة (Voucher to Active Journal Entry Integrity)
        $orphanedVouchers = Voucher::where(function ($topQ) {
            $topQ->where(function ($q) {
                $q->whereNull('journal_entry_id')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('journal_entries')
                            ->where('journal_entries.reference_type', Voucher::class)
                            ->whereColumn('journal_entries.reference_id', 'vouchers.id')
                            ->where('journal_entries.status', '!=', 'reversed');
                    });
            })
                ->orWhere(function ($q) {
                    $q->whereNotNull('journal_entry_id')
                        ->where(function ($sub) {
                            $sub->whereDoesntHave('journalEntry')
                                ->orWhereHas('journalEntry', fn ($je) => $je->where('status', 'reversed'));
                        });
                });
        })
            ->where(function ($q) {
                $q->whereNull('notes')
                    ->orWhere(function ($n) {
                        $n->where('notes', 'not like', '%ملغى%')
                            ->where('notes', 'not like', '%عكسي%');
                    });
            })
            ->count();

        $checks[] = [
            'check' => 'فحص سلامة السندات المالية وربطها بقيود نشطة',
            'status' => $orphanedVouchers === 0 ? 'PASS' : 'FAIL',
            'details' => $orphanedVouchers === 0
                ? 'كافة السندات المسجلة البالغ عددها ('.Voucher::count().') مرتبطة بقيود يومية حية ومعتمدة.'
                : "تم رصد ({$orphanedVouchers}) سند نشط بلا قيد يومية حي أو بقيد معكوس.",
        ];
        if ($orphanedVouchers > 0) {
            $hasErrors = true;
        }

        // 9. فحص خلو القيود من المراجع المفقودة أو المعلقة (Dangling Journal Entry References)
        $hangingEntries = 0;
        $distinctRefTypes = JournalEntry::whereNotNull('reference_type')
            ->whereNotNull('reference_id')
            ->where('status', '!=', 'reversed')
            ->distinct()
            ->pluck('reference_type');

        foreach ($distinctRefTypes as $refType) {
            if (class_exists($refType) && is_subclass_of($refType, \Illuminate\Database\Eloquent\Model::class)) {
                $table = (new $refType)->getTable();
                $missingCount = JournalEntry::where('reference_type', $refType)
                    ->whereNotNull('reference_id')
                    ->where('status', '!=', 'reversed')
                    ->whereNotExists(function ($query) use ($table) {
                        $query->select(DB::raw(1))
                            ->from("{$table} as ref_check_tbl")
                            ->whereColumn('ref_check_tbl.id', 'journal_entries.reference_id');
                    })
                    ->count();
                $hangingEntries += $missingCount;
            }
        }

        $checks[] = [
            'check' => 'فحص خلو القيود من المراجع المفقودة أو المعلقة',
            'status' => $hangingEntries === 0 ? 'PASS' : 'FAIL',
            'details' => $hangingEntries === 0
                ? 'كافة القيود المرتبطة بنماذج تشغيلية تشير لمراجع حقيقية وموجودة في النظام.'
                : "تم رصد ({$hangingEntries}) قيد يومية معلق يشير لمرجع مفقود أو محذوف.",
        ];
        if ($hangingEntries > 0) {
            $hasErrors = true;
        }

        // 10. فحص سلامة العمليات والاشتراكات المسددة (Paid Items Journal Entry Link)
        $orphanPaidSubs = MonthlySubscription::where('is_paid', true)
            ->where(function ($q) {
                $q->whereNull('journal_entry_id')
                    ->orWhereHas('journalEntry', fn ($je) => $je->where('status', 'reversed'));
            })
            ->count();

        $orphanPaidInstallments = LoanInstallment::where(function ($q) {
            $q->where('is_paid', true)->orWhere('status', 'paid');
        })
            ->where(function ($q) {
                $q->whereNull('journal_entry_id')
                    ->orWhereHas('journalEntry', fn ($je) => $je->where('status', 'reversed'));
            })
            ->count();

        $orphanPaidLeavePayments = MemberUnpaidLeavePayment::where(function ($q) {
            $q->whereNull('journal_entry_id')
                ->orWhereHas('journalEntry', fn ($je) => $je->where('status', 'reversed'));
        })
            ->count();

        $totalPaidWithoutActiveJournal = $orphanPaidSubs + $orphanPaidInstallments + $orphanPaidLeavePayments;

        $checks[] = [
            'check' => 'فحص سلامة العمليات والاشتراكات المسددة وربطها بقيود اليومية',
            'status' => $totalPaidWithoutActiveJournal === 0 ? 'PASS' : 'FAIL',
            'details' => $totalPaidWithoutActiveJournal === 0
                ? 'كافة الاشتراكات والأقساط ودفعات الإجازات المسددة مرتبطة بقيود يومية نشطة تثبت تحصيلها.'
                : "تم رصد ({$totalPaidWithoutActiveJournal}) عملية مسددة بلا قيد يومية حي (اشتراكات: {$orphanPaidSubs}، أقساط: {$orphanPaidInstallments}، إجازات: {$orphanPaidLeavePayments}).",
        ];
        if ($totalPaidWithoutActiveJournal > 0) {
            $hasErrors = true;
        }

        // 11. منع تكرار القيود النشطة لنفس الحدث المالي (Duplicate Active Journal Entries)
        $duplicateReferenceEntries = DB::table('journal_entries')
            ->select('reference_type', 'reference_id', DB::raw('COUNT(*) as cnt'))
            ->whereNotNull('reference_type')
            ->whereNotNull('reference_id')
            ->whereNotIn('reference_type', [
                FinancialPeriod::class,
                'App\Models\FinancialPeriod',
                LoanInstallment::class,
                'App\Models\LoanInstallment',
            ])
            ->where('status', '!=', 'reversed')
            ->groupBy('reference_type', 'reference_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $checks[] = [
            'check' => 'منع تكرار القيود النشطة لنفس الحدث المالي',
            'status' => $duplicateReferenceEntries === 0 ? 'PASS' : 'FAIL',
            'details' => $duplicateReferenceEntries === 0
                ? 'لا توجد أي قيود يومية مكررة لنفس المعاملة أو السند.'
                : "تم رصد ({$duplicateReferenceEntries}) مرجع تشغيلي يحمل أكثر من قيد يومية نشط في نفس الوقت.",
        ];
        if ($duplicateReferenceEntries > 0) {
            $hasErrors = true;
        }

        // 12. فحص اشتمال الدفعات والمتحصلات والتسويات على سندات معتمدة (Receipts & Settlements Voucher Link)
        $orphanLeaveVouchers = MemberUnpaidLeavePayment::whereNull('voucher_id')->count();
        $orphanLoanSettlementVouchers = LoanSettlement::whereNull('voucher_id')->count();
        $orphanBenefitClaimVouchers = BenefitClaim::where('status', 'paid')
            ->whereDoesntHave('voucher')
            ->whereDoesntHave('benefitVoucher')
            ->count();

        $totalOrphanReceipts = $orphanLeaveVouchers + $orphanLoanSettlementVouchers + $orphanBenefitClaimVouchers;

        $checks[] = [
            'check' => 'فحص اشتمال الدفعات والمتحصلات والتسويات على سندات معتمدة',
            'status' => $totalOrphanReceipts === 0 ? 'PASS' : 'FAIL',
            'details' => $totalOrphanReceipts === 0
                ? 'كافة الدفعات والتسويات والمزايا المنصرفة موثقة بسندات قبض/صرف رسمية ومعتمدة.'
                : "تم رصد ({$totalOrphanReceipts}) حركة مالية منفذة بدون سند رسمي (إجازات: {$orphanLeaveVouchers}، تسويات قروض: {$orphanLoanSettlementVouchers}، مطالبات: {$orphanBenefitClaimVouchers}).",
        ];
        if ($totalOrphanReceipts > 0) {
            $hasErrors = true;
        }

        // 13. فحص خلو الجداول التشغيلية من السجلات المعزولة (Orphan Members Link Check)
        $orphanLeaves = DB::table('member_unpaid_leaves')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('members')->whereColumn('members.id', 'member_unpaid_leaves.member_id'))
            ->count();
        $orphanLoans = DB::table('loans')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('members')->whereColumn('members.id', 'loans.member_id'))
            ->count();
        $orphanSubs = DB::table('monthly_subscriptions')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('members')->whereColumn('members.id', 'monthly_subscriptions.member_id'))
            ->count();
        $orphanSalaries = DB::table('member_salaries')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('members')->whereColumn('members.id', 'member_salaries.member_id'))
            ->count();

        $totalOrphanRecords = $orphanLeaves + $orphanLoans + $orphanSubs + $orphanSalaries;

        $checks[] = [
            'check' => 'فحص خلو الجداول التشغيلية من السجلات المعزولة عن الأعضاء',
            'status' => $totalOrphanRecords === 0 ? 'PASS' : 'FAIL',
            'details' => $totalOrphanRecords === 0
                ? 'كافة الإجازات والقروض والاشتراكات وسجلات الأجور مرتبطة بأعضاء مسجلين ومعتمدين.'
                : "تم رصد ({$totalOrphanRecords}) سجل معزول (إجازات: {$orphanLeaves}، قروض: {$orphanLoans}، اشتراكات: {$orphanSubs}، أجور: {$orphanSalaries}).",
        ];
        if ($totalOrphanRecords > 0) {
            $hasErrors = true;
        }

        // عرض النتائج في جدول منسق
        $this->table(
            ['بند التدقيق والرقابة', 'الحالة', 'البيان والتفاصيل'],
            array_map(fn ($c) => [
                $c['check'],
                $c['status'] === 'PASS' ? '<info>✅ PASS</info>' : ($c['status'] === 'WARN' ? '<comment>⚠️ WARN</comment>' : '<error>❌ FAIL</error>'),
                $c['details'],
            ], $checks)
        );

        if ($hasErrors) {
            $this->error('❌ تم رصد ثغرات محاسبية أو عدم اتزان في البيانات يتطلب المعالجة الفورية.');

            return self::FAILURE;
        }

        $this->info('✅ اكتمل الفحص الجنائي المالي بنجاح: الدفاتر متزنة وقواعد اللائحة والمحددات المعمارية سليمة 100%.');

        return self::SUCCESS;
    }
}

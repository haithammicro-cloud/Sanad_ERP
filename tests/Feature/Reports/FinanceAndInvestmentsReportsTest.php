<?php

namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Models\AccountReportMapping;
use App\Models\Bank;
use App\Models\FinancialPeriod;
use App\Models\Investment;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Permission;
use App\Models\ReportSnapshot;
use App\Models\Role;
use App\Models\User;
use App\Reports\Finance\BalanceSheetReport;
use App\Reports\Finance\GeneralLedgerReport;
use App\Reports\Finance\IncomeStatementReport;
use App\Reports\Finance\TrialBalanceReport;
use App\Reports\Investments\InvestmentPortfolioReport;
use App\Reports\Support\ReportRegistry;
use App\Reports\Support\ReportSnapshotManager;
use Carbon\Carbon;
use Database\Seeders\AccountReportMappingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinanceAndInvestmentsReportsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Bank $bank;
    protected Account $bankAccount;
    protected Account $subsAccount;
    protected Account $benefitAccount;
    protected Account $invAccount;
    protected Account $reserveAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->user->roles()->attach($adminRole->id);

        // إنشاء شجرة الحسابات الأساسية لاختبارات القوائم المالية
        $this->bankAccount = Account::create(['code' => '1101', 'name' => 'البنوك', 'type' => 'asset', 'is_active' => true]);
        $this->invAccount = Account::create(['code' => '1201', 'name' => 'استثمارات في أذون خزانة', 'type' => 'asset', 'is_active' => true]);
        $this->reserveAccount = Account::create(['code' => '3101', 'name' => 'الاحتياطي العام للصندوق', 'type' => 'equity', 'is_active' => true]);
        $this->subsAccount = Account::create(['code' => '4101', 'name' => 'إيراد اشتراكات الأعضاء', 'type' => 'revenue', 'is_active' => true]);
        $invRevAccount = Account::create(['code' => '4103', 'name' => 'عوائد وأرباح الاستثمارات', 'type' => 'revenue', 'is_active' => true]);
        $this->benefitAccount = Account::create(['code' => '5101', 'name' => 'مزايا تأمينية منصرفة', 'type' => 'expense', 'is_active' => true]);

        // زرع جدول الربط والتصنيف المالي
        $this->seed(AccountReportMappingsSeeder::class);

        $this->bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'العاصمة الإدارية',
            'account_number' => 'EG1234567890123456789012',
            'account_type' => 'current',
            'iban' => 'EG0000000000000000000000000',
            'account_id' => $this->bankAccount->id,
            'is_active' => true,
        ]);
    }

    /**
     * التحقق من تسجيل كافة تقارير المالية والاستثمارات (11 تقريراً)
     */
    public function test_all_11_finance_and_investment_reports_are_registered(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);

        $expectedKeys = [
            'finance.trial_balance',
            'finance.general_ledger',
            'finance.account_statement',
            'finance.income_statement',
            'finance.balance_sheet',
            'finance.cash_flow',
            'investments.portfolio',
            'investments.asset_allocation',
            'investments.returns',
            'investments.maturities',
            'investments.transactions',
        ];

        foreach ($expectedKeys as $key) {
            $this->assertTrue($registry->has($key), "التقرير [{$key}] غير مسجل في السجل المعتمد.");
        }
    }

    /**
     * اختبار اتزان ميزان المراجعة بالقيود المرحلة وتطابق مجموع المدين والدائن
     */
    public function test_trial_balance_balances_with_posted_entries(): void
    {
        // قيد 1: تحصيل اشتراكات (مدين بنك 10,000 / دائن اشتراكات 10,000)
        $je1 = JournalEntry::create([
            'date' => '2026-02-01',
            'description' => 'إثبات تحصيل اشتراكات نقدية',
            'status' => 'posted',
        ]);
        JournalEntryLine::create(['journal_entry_id' => $je1->id, 'account_id' => $this->bankAccount->id, 'debit' => 10000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je1->id, 'account_id' => $this->subsAccount->id, 'debit' => 0.00, 'credit' => 10000.00]);

        // قيد 2: صرف ميزة تأمينية (مدين مزايا 4,000 / دائن بنك 4,000)
        $je2 = JournalEntry::create([
            'date' => '2026-02-15',
            'description' => 'صرف ميزة تأمينية لعضو متقاعد',
            'status' => 'posted',
        ]);
        JournalEntryLine::create(['journal_entry_id' => $je2->id, 'account_id' => $this->benefitAccount->id, 'debit' => 4000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je2->id, 'account_id' => $this->bankAccount->id, 'debit' => 0.00, 'credit' => 4000.00]);

        $report = new TrialBalanceReport();
        $calc = $report->calculate([
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
            'level' => 'all',
            'show_zero' => '0',
        ]);

        $this->assertTrue($calc['is_balanced'], 'ميزان المراجعة يجب أن يكون متزناً تماماً.');
        $this->assertEquals('0.00', $calc['difference']);
        $this->assertEquals($calc['totals']['closing_debit'], $calc['totals']['closing_credit']);
        $this->assertEquals($calc['totals']['period_debit'], $calc['totals']['period_credit']);
    }

    /**
     * اختبار تحقق معادلة الميزانية العمومية: الأصول = الخصوم + حقوق الملكية + فائض الفترة
     */
    public function test_balance_sheet_satisfies_accounting_equation(): void
    {
        // رصيد البنك الصافي = 6,000 مدين
        // إيرادات = 10,000 / مصروفات = 4,000 => فائض الفترة = 6,000
        // الأصول (6,000) = الخصوم (0) + حقوق الملكية (0) + الفائض (6,000)
        $je1 = JournalEntry::create(['date' => '2026-03-01', 'description' => 'قيد اشتراكات', 'status' => 'posted']);
        JournalEntryLine::create(['journal_entry_id' => $je1->id, 'account_id' => $this->bankAccount->id, 'debit' => 10000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je1->id, 'account_id' => $this->subsAccount->id, 'debit' => 0.00, 'credit' => 10000.00]);

        $je2 = JournalEntry::create(['date' => '2026-03-10', 'description' => 'قيد صرف مزايا', 'status' => 'posted']);
        JournalEntryLine::create(['journal_entry_id' => $je2->id, 'account_id' => $this->benefitAccount->id, 'debit' => 4000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je2->id, 'account_id' => $this->bankAccount->id, 'debit' => 0.00, 'credit' => 4000.00]);

        $report = new BalanceSheetReport();
        $calc = $report->calculate([
            'as_of_date' => '2026-03-31',
        ]);

        $this->assertTrue($calc['is_balanced'], 'معادلة الميزانية العمومية يجب أن تتوازن تماماً.');
        $this->assertEquals('0.00', $calc['difference']);
        $this->assertEquals('6000.00', $calc['total_assets_current']);
        $this->assertEquals('6000.00', $calc['period_surplus_current']);
        $this->assertEquals('6000.00', $calc['total_liab_equity_current']);
    }

    /**
     * اختبار الاستبعاد الصارم لقيود المسودة (Drafts) من كافة القوائم المالية
     */
    public function test_draft_entries_are_strictly_excluded(): void
    {
        // قيد مرحل 10,000
        $jePosted = JournalEntry::create(['date' => '2026-01-10', 'description' => 'قيد معتمد', 'status' => 'posted']);
        JournalEntryLine::create(['journal_entry_id' => $jePosted->id, 'account_id' => $this->bankAccount->id, 'debit' => 10000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $jePosted->id, 'account_id' => $this->subsAccount->id, 'debit' => 0.00, 'credit' => 10000.00]);

        // قيد مسودة ضخم (500,000) يجب ألا يظهر في أي قائمة
        $jeDraft = JournalEntry::create(['date' => '2026-01-11', 'description' => 'مسودة قيد وهمي', 'status' => 'draft']);
        JournalEntryLine::create(['journal_entry_id' => $jeDraft->id, 'account_id' => $this->bankAccount->id, 'debit' => 500000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $jeDraft->id, 'account_id' => $this->subsAccount->id, 'debit' => 0.00, 'credit' => 500000.00]);

        $tbReport = new TrialBalanceReport();
        $tbCalc = $tbReport->calculate(['date_from' => '2026-01-01', 'date_to' => '2026-12-31', 'level' => 'all']);
        $this->assertEquals('10000.00', $tbCalc['totals']['closing_debit'], 'ميزان المراجعة يجب أن يستبعد قيود المسودة تماماً.');

        $incReport = new IncomeStatementReport();
        $incCalc = $incReport->calculate(['date_from' => '2026-01-01', 'date_to' => '2026-12-31']);
        $this->assertEquals('10000.00', $incCalc['total_revenues_current'], 'قائمة الإيرادات يجب أن تستبعد المسودات.');

        $bsReport = new BalanceSheetReport();
        $bsCalc = $bsReport->calculate(['as_of_date' => '2026-12-31']);
        $this->assertEquals('10000.00', $bsCalc['total_assets_current'], 'الميزانية العمومية يجب ألا تحتوي مبالغ المسودات.');
    }

    /**
     * مطابقة الأرصدة الثلاثية: رصيد الحساب في الأستاذ = ميزان المراجعة = الميزانية العمومية
     */
    public function test_three_way_reconciliation(): void
    {
        $je = JournalEntry::create(['date' => '2026-04-01', 'description' => 'إيداع بنكي', 'status' => 'posted']);
        JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $this->bankAccount->id, 'debit' => 25000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $this->subsAccount->id, 'debit' => 0.00, 'credit' => 25000.00]);

        // 1. دفتر الأستاذ العام
        $glReport = new GeneralLedgerReport();
        $glRows = iterator_to_array($glReport->rows([
            'account_id' => $this->bankAccount->id,
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
        ]));
        $glBalance = end($glRows)->running_balance;

        // 2. ميزان المراجعة
        $tbReport = new TrialBalanceReport();
        $tbCalc = $tbReport->calculate(['date_from' => '2026-01-01', 'date_to' => '2026-12-31', 'level' => 'all']);
        $tbBankRow = collect($tbCalc['rows'])->firstWhere('id', $this->bankAccount->id);
        $tbBalance = $tbBankRow->closing_debit;

        // 3. الميزانية العمومية
        $bsReport = new BalanceSheetReport();
        $bsCalc = $bsReport->calculate(['as_of_date' => '2026-12-31']);
        $bsBankRow = collect($bsCalc['current_assets'])->firstWhere('code', '1101');
        $bsBalance = $bsBankRow['current'];

        // المطابقة الصارمة الثلاثية
        $this->assertEquals('25000.00', $glBalance);
        $this->assertEquals('25000.00', $tbBalance);
        $this->assertEquals('25000.00', $bsBalance);
        $this->assertEquals($glBalance, $tbBalance);
        $this->assertEquals($tbBalance, $bsBalance);
    }

    /**
     * اختبار آلية التجميد والاعتماد وثبات الأرقام حتى مع إدخال قيود جديدة
     */
    public function test_freezing_mechanism_preserves_numbers(): void
    {
        $je1 = JournalEntry::create(['date' => '2026-05-01', 'description' => 'قيد أولي', 'status' => 'posted']);
        JournalEntryLine::create(['journal_entry_id' => $je1->id, 'account_id' => $this->bankAccount->id, 'debit' => 15000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je1->id, 'account_id' => $this->subsAccount->id, 'debit' => 0.00, 'credit' => 15000.00]);

        $filters = ['date_from' => '2026-01-01', 'date_to' => '2026-05-31', 'level' => 'all', 'show_zero' => '0'];
        $report = new TrialBalanceReport();
        $initialCalc = $report->calculate($filters);

        // اعتماد وتجميد اللقطة
        ReportSnapshotManager::freeze(TrialBalanceReport::key(), '2026', $filters, $initialCalc, $this->user->id);

        // إدخال قيد جديد بعد التجميد في نفس الفترة
        $je2 = JournalEntry::create(['date' => '2026-05-15', 'description' => 'قيد جديد بعد التجميد', 'status' => 'posted']);
        JournalEntryLine::create(['journal_entry_id' => $je2->id, 'account_id' => $this->bankAccount->id, 'debit' => 5000.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je2->id, 'account_id' => $this->subsAccount->id, 'debit' => 0.00, 'credit' => 5000.00]);

        // قراءة التقرير بدون recompute -> يجب أن يقرأ من اللقطة المجمدة (15,000)
        $frozenCalc = $report->calculate($filters);
        $this->assertTrue($frozenCalc['is_frozen']);
        $this->assertEquals('15000.00', $frozenCalc['totals']['closing_debit']);

        // قراءة التقرير مع recompute=1 -> يعيد الحساب الفعلي (20,000)
        request()->merge(['recompute' => '1']);
        $recomputed = $report->calculate($filters);
        $this->assertFalse($recomputed['is_frozen']);
        $this->assertEquals('20000.00', $recomputed['totals']['closing_debit']);
    }

    /**
     * اختبار تقارير الاستثمارات ومحفظة الأصول ومطابقتها
     */
    public function test_investment_portfolio_and_returns_reports(): void
    {
        $inv = Investment::create([
            'title' => 'شهادات استثمار أهلي بلس',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 100000.00,
            'current_value' => 110000.00,
            'annual_return_rate' => 18.50,
            'start_date' => '2026-01-01',
            'maturity_date' => '2026-12-31',
            'status' => 'active',
        ]);

        $portfolioReport = new InvestmentPortfolioReport();
        $rows = iterator_to_array($portfolioReport->rows(['as_of_date' => '2026-06-30']));

        $this->assertCount(1, $rows);
        $this->assertEquals('100000.00', $rows[0]->capital);
        $this->assertEquals('110000.00', $rows[0]->current_value);
        $this->assertEquals('100.00', $rows[0]->portfolio_share);

        // فحص تقرير الاستحقاقات
        $maturities = iterator_to_array((new \App\Reports\Investments\InvestmentMaturitiesReport())->rows(['days_ahead' => 365]));
        $this->assertCount(1, $maturities);
        $this->assertEquals('100000.00', $maturities[0]->capital);
    }

    /**
     * اختبار معاينة وتصدير كافة تقارير المهمة الخامسة (200 OK)
     */
    public function test_all_finance_and_investment_endpoints_render_successfully(): void
    {
        $this->actingAs($this->user);

        $defaultDates = [
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
        ];

        $reports = [
            'finance.trial_balance' => $defaultDates,
            'finance.general_ledger' => array_merge($defaultDates, ['account_id' => $this->bankAccount->id]),
            'finance.account_statement' => array_merge($defaultDates, ['account_id' => $this->bankAccount->id]),
            'finance.income_statement' => $defaultDates,
            'finance.balance_sheet' => ['as_of_date' => '2026-12-31'],
            'finance.cash_flow' => $defaultDates,
            'investments.portfolio' => ['as_of_date' => '2026-12-31'],
            'investments.asset_allocation' => ['as_of_date' => '2026-12-31'],
            'investments.returns' => $defaultDates,
            'investments.maturities' => ['days_ahead' => 90],
            'investments.transactions' => $defaultDates,
        ];

        foreach ($reports as $key => $params) {
            $reportKey = is_int($key) ? $params : $key;
            $filterParams = is_array($params) ? $params : [];

            // معاينة شاشية
            $response = $this->get(route('reports.show', array_merge(['key' => $reportKey], $filterParams)));
            $response->assertStatus(200);

            // تصدير Excel
            $excelRes = $this->get(route('reports.export', array_merge(['key' => $reportKey, 'format' => 'xlsx'], $filterParams)));
            $excelRes->assertStatus(200);

            // تصدير CSV
            $csvRes = $this->get(route('reports.export', array_merge(['key' => $reportKey, 'format' => 'csv'], $filterParams)));
            $csvRes->assertStatus(200);

            // تصدير PDF
            $pdfRes = $this->get(route('reports.export', array_merge(['key' => $reportKey, 'format' => 'pdf'], $filterParams)));
            $pdfRes->assertStatus(200);
        }
    }
}

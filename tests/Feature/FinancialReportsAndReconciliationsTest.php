<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BankStatement;
use App\Models\BankStatementLine;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\ReportSignature;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FinancialReportsAndReconciliationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::first() ?? User::factory()->create();
    }

    public function test_financial_statements_trial_balance_ledger_income_and_balance_sheet_are_accurate_and_balanced()
    {
        $accounting = app(AccountingService::class);

        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $capitalAcc = Account::firstOrCreate(['code' => '3101'], ['name' => 'المال الاحتياطي للصندوق', 'type' => 'equity', 'is_active' => true]);
        $revAcc = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات الشهرية', 'type' => 'revenue', 'is_active' => true]);
        $expAcc = Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات إدارية وعمومية', 'type' => 'expense', 'is_active' => true]);

        // 1. قيد افتتاحي قبل الفترة (2025-12-31): إيداع رأس مال 100,000 ج.م
        $accounting->createJournalEntry(
            date: '2025-12-31',
            description: 'إثبات المال الاحتياطي الافتتاحي',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 100000, 'credit' => 0, 'memo' => 'إيداع بالبنك'],
                ['account_id' => $capitalAcc->id, 'debit' => 0, 'credit' => 100000, 'memo' => 'رأس المال الاحتياطي'],
            ]
        );

        // 2. قيد إيراد اشتراكات خلال الفترة (2026-03-15): 25,000 ج.م
        $accounting->createJournalEntry(
            date: '2026-03-15',
            description: 'تحصيل اشتراكات مارس 2026',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 25000, 'credit' => 0, 'memo' => 'توريد اشتراكات'],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 25000, 'memo' => 'إيراد اشتراكات'],
            ]
        );

        // 3. قيد مصروفات خلال الفترة (2026-03-20): 5,000 ج.م
        $accounting->createJournalEntry(
            date: '2026-03-20',
            description: 'سداد مصروفات إدارية',
            lines: [
                ['account_id' => $expAcc->id, 'debit' => 5000, 'credit' => 0, 'memo' => 'مصروفات إدارية'],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 5000, 'memo' => 'صرف من البنك'],
            ]
        );

        // أ. اختبار ميزان المراجعة (Trial Balance)
        $tbResponse = $this->actingAs($this->user)->get(route('reports.trial_balance', [
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]));
        $tbResponse->assertStatus(200);
        $tbResponse->assertSee('ميزان المراجعة متزن محاسبياً بالكامل');
        $grandTotal = $tbResponse->viewData('grandTotal');
        $this->assertEquals(100000.0, $grandTotal['open_debit']);
        $this->assertEquals(100000.0, $grandTotal['open_credit']);
        $this->assertEquals(30000.0, $grandTotal['period_debit']);
        $this->assertEquals(30000.0, $grandTotal['period_credit']);
        $this->assertEquals(125000.0, $grandTotal['close_debit']);
        $this->assertEquals(125000.0, $grandTotal['close_credit']);

        // ب. اختبار دفتر الأستاذ العام لحساب البنك
        $glResponse = $this->actingAs($this->user)->get(route('reports.general_ledger', [
            'account_id' => $bankAcc->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]));
        $glResponse->assertStatus(200);
        $this->assertEquals(100000.0, $glResponse->viewData('openingBalance'));
        $this->assertCount(2, $glResponse->viewData('entries'));

        // ج. اختبار قائمة الإيرادات والمصروفات (Income Statement)
        $isResponse = $this->actingAs($this->user)->get(route('reports.income_statement', [
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]));
        $isResponse->assertStatus(200);
        $this->assertEquals(25000.0, $isResponse->viewData('totalRevenues'));
        $this->assertEquals(5000.0, $isResponse->viewData('totalExpenses'));
        $this->assertEquals(20000.0, $isResponse->viewData('netSurplus'));

        // د. اختبار الميزانية العمومية (Balance Sheet)
        $bsResponse = $this->actingAs($this->user)->get(route('reports.balance_sheet', [
            'as_of' => '2026-12-31',
        ]));
        $bsResponse->assertStatus(200);
        $bsResponse->assertSee('الميزانية العمومية متزنة تماماً');
        $this->assertEquals(120000.0, $bsResponse->viewData('totalAssets'));
        $this->assertEquals(20000.0, $bsResponse->viewData('retainedEarnings'));
        $this->assertEquals(120000.0, $bsResponse->viewData('totalLiabilitiesAndEquity'));

        // هـ. اختبار تصدير الإكسيل للتقارير الثلاثة والتحقق من الترويسة والمحتوى الداخلي
        $tbExport = $this->actingAs($this->user)->get(route('reports.trial_balance.export', ['start_date' => '2026-01-01', 'end_date' => '2026-12-31']));
        $tbExport->assertStatus(200);
        $this->assertStringContainsString('Trial_Balance_', (string) $tbExport->headers->get('content-disposition'));
        $this->assertStringContainsString('ميزان المراجعة', $tbExport->getContent());
        $this->assertStringContainsString('الإجمالــــــــــي العام:', $tbExport->getContent());

        $glExport = $this->actingAs($this->user)->get(route('reports.general_ledger.export', ['account_id' => $bankAcc->id, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']));
        $glExport->assertStatus(200);
        $this->assertStringContainsString('General_Ledger_', (string) $glExport->headers->get('content-disposition'));
        $this->assertStringContainsString('دفتر الأستاذ العام', $glExport->getContent());
        $this->assertStringContainsString('إجمالي حركات الفترة', $glExport->getContent());

        $isExport = $this->actingAs($this->user)->get(route('reports.income_statement.export', ['start_date' => '2026-01-01', 'end_date' => '2026-12-31']));
        $isExport->assertStatus(200);
        $this->assertStringContainsString('Income_Statement_', (string) $isExport->headers->get('content-disposition'));
        $this->assertStringContainsString('قائمة الإيرادات والمصروفات', $isExport->getContent());
        $this->assertStringContainsString('إجمالي الإيرادات:', $isExport->getContent());
    }

    public function test_banks_export_all_renders_complete_data(): void
    {
        $bank = Bank::create([
            'name' => 'بنك التصدير الشامل',
            'branch' => 'الفرع الرئيسي',
            'account_number' => 'ACC-EXP-999',
            'iban' => 'EG9999999999999999999999999',
            'account_type' => 'current',
            'current_balance' => 750000.00,
            'is_active' => true,
        ]);

        $checkbook = \App\Models\Checkbook::create([
            'bank_name' => 'بنك التصدير الشامل',
            'bank_id' => $bank->id,
            'book_number' => 'BK-EXP-999',
            'start_check_number' => 'CHK-ALL-990',
            'end_check_number' => 'CHK-ALL-999',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-ALL-999',
            'amount' => 12500.00,
            'beneficiary_name' => 'المستفيد من التصدير الشامل',
            'status' => 'issued',
            'issue_date' => '2026-10-15',
        ]);

        $response = $this->actingAs($this->user)->get(route('banks.export.all'));

        $response->assertStatus(200);
        $response->assertSee('تقرير وتفريغ كافة بيانات البنوك والشيكات');
        $response->assertSee('بنك التصدير الشامل');
        $response->assertSee('CHK-ALL-999');
        $response->assertSee('المستفيد من التصدير الشامل');
        $response->assertViewHas('banks');
        $response->assertViewHas('checks');
    }

    public function test_official_signatures_and_vouchers_print_cleanly()
    {
        // 1. إضافة توقيع رسمي عبر المتحكم
        $sigResp = $this->actingAs($this->user)->post(route('settings.signatures.store'), [
            'role' => 'رئيس مجلس إدارة الصندوق',
            'title' => 'المستشار /',
            'name' => 'أحمد محمود عبد الرحمن',
            'sort_order' => 1,
        ]);
        $sigResp->assertRedirect();
        $this->assertDatabaseHas('report_signatures', [
            'role' => 'رئيس مجلس إدارة الصندوق',
            'name' => 'أحمد محمود عبد الرحمن',
        ]);

        // 2. إنشاء سند قبض رسمي وعرضه للطباعة
        $voucherResp = $this->actingAs($this->user)->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 1500.50,
            'payment_method' => 'cash',
            'voucher_date' => '2026-04-10',
            'notes' => 'توريد نقدي لاشتراك عضو',
        ]);
        $voucherResp->assertRedirect(route('vouchers.index'));

        $voucher = Voucher::latest('id')->first();
        $this->assertNotNull($voucher);

        $showResp = $this->actingAs($this->user)->get(route('vouchers.show', $voucher));
        $showResp->assertStatus(200);
        $showResp->assertSee('توريد نقدي لاشتراك عضو');
        $showResp->assertSee('رئيس مجلس إدارة الصندوق');
        $showResp->assertSee('أحمد محمود عبد الرحمن');
    }

    public function test_payroll_reconciliation_commits_balanced_journal_entry_including_loan_penalties_and_variances()
    {
        $member1 = Member::create([
            'name' => 'محمد ابراهيم على',
            'national_id' => '29001011234567',
            'employee_id' => 'EMP-901',
            'status' => 'active',
        ]);

        $member2 = Member::create([
            'name' => 'طارق حسن محمود',
            'national_id' => '29102021234567',
            'employee_id' => 'EMP-902',
            'status' => 'active',
        ]);

        $subId1 = DB::table('monthly_subscriptions')->insertGetId([
            'member_id' => $member1->id,
            'month' => 4,
            'year' => 2026,
            'basic_salary' => 4000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 200.00,
            'is_paid' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $loanId1 = DB::table('loans')->insertGetId([
            'member_id' => $member1->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 15000,
            'requested_loan_amount' => 10000,
            'interest_rate' => 5,
            'total_amount_with_interest' => 10500,
            'duration_months' => 10,
            'monthly_installment' => 1050,
            'first_installment' => 1050,
            'loan_date' => '2026-03-01',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $instCols = Schema::getColumnListing('loan_installments');
        $instData = [
            'loan_id' => $loanId1,
            'member_id' => $member1->id,
            'installment_number' => 1,
            'due_date' => '2026-04-01',
            'principal_amount' => 1000.00,
            'interest_amount' => 50.00,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (in_array('delay_penalty', $instCols)) {
            $instData['delay_penalty'] = 25.00;
        }
        if (in_array('penalty_amount', $instCols)) {
            $instData['penalty_amount'] = 25.00;
        }
        if (in_array('amount', $instCols)) {
            $instData['amount'] = 1075.00;
        }
        if (in_array('installment_amount', $instCols)) {
            $instData['installment_amount'] = 1075.00;
        }
        if (in_array('total_installment', $instCols)) {
            $instData['total_installment'] = 1075.00;
        }
        if (in_array('is_paid', $instCols)) {
            $instData['is_paid'] = 0;
        }

        $instId1 = DB::table('loan_installments')->insertGetId($instData);

        $cacheKey = 'reconciliation_test_'.time();
        $reconciliationData = [
            [
                'member_id' => $member1->id,
                'member_name' => $member1->name,
                'subscription_id' => $subId1,
                'sub_amount' => 200.00,
                'installment_id' => $instId1,
                'loan_principal' => 1000.00,
                'loan_interest' => 50.00,
                'loan_penalty' => 25.00,
                'expected_total' => 1275.00,
                'actual_deducted' => 1200.00, // عجز 75 ج.م
                'diff' => -75.00,
                'status' => 'deficit',
            ],
            [
                'member_id' => $member2->id,
                'member_name' => $member2->name,
                'subscription_id' => null,
                'sub_amount' => 0.00,
                'installment_id' => null,
                'loan_principal' => 0.00,
                'loan_interest' => 0.00,
                'loan_penalty' => 0.00,
                'expected_total' => 0.00,
                'actual_deducted' => 100.00, // زيادة 100 ج.م
                'diff' => 100.00,
                'status' => 'surplus',
            ],
        ];

        Cache::put($cacheKey, [
            'data' => $reconciliationData,
            'summary' => [
                'total_expected' => 1275.00,
                'total_actual' => 1300.00,
                'total_deficit' => 75.00,
                'total_surplus' => 100.00,
                'match_count' => 0,
                'deficit_count' => 1,
                'surplus_count' => 1,
            ],
            'month' => 4,
            'year' => 2026,
        ], 3600);

        $commitResp = $this->actingAs($this->user)->post(route('payroll_reconciliation.commit'), [
            'cache_key' => $cacheKey,
        ]);

        $entry = JournalEntry::latest('id')->first();
        $this->assertNotNull($entry);
        $commitResp->assertRedirect(route('accounting.voucher.print', $entry->id));

        // التحقق من توازن القيد المحاسبي الناتج (1300 بنك + 75 عجز = 1375 مدين | 200 اشتراك + 1000 أصل + 75 فوائد وغرامات + 100 زيادة = 1375 دائن)
        $this->assertEquals(1375.00, (float) $entry->lines()->sum('debit'));
        $this->assertEquals(1375.00, (float) $entry->lines()->sum('credit'));

        // التحقق من تحديث حالة الاشتراك والقسط والقرض
        $this->assertEquals(1, DB::table('monthly_subscriptions')->where('id', $subId1)->value('is_paid'));
        $this->assertEquals('paid', DB::table('loan_installments')->where('id', $instId1)->value('status'));
        $this->assertEquals('completed', DB::table('loans')->where('id', $loanId1)->value('status'));
    }

    public function test_bank_reconciliation_auto_match_and_bulk_adjustments_workflow()
    {
        $accounting = app(AccountingService::class);
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $revAcc = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $expenseAcc = Account::firstOrCreate(['code' => '5102'], ['name' => 'مصاريف وعمولات بنكية', 'type' => 'expense', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الفرع الرئيسي',
            'account_number' => '100200300',
            'account_type' => 'جاري',
            'iban' => 'EG12000300400500600700800900',
            'swift_code' => 'NBEGEGCX',
            'current_balance' => 50000,
        ]);

        // قيد دفتري لإيداع شيك بمبلغ 5000 ج.م بتاريخ 2026-04-05
        $accounting->createJournalEntry(
            date: '2026-04-05',
            description: 'تحصيل شيك رقم CHK-7788',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 5000, 'credit' => 0, 'memo' => 'إيداع شيك CHK-7788'],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 5000, 'memo' => 'إيراد اشتراكات'],
            ]
        );

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-2026-04',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
            'opening_balance' => 0,
            'closing_balance' => 4950, // 5000 إيداع - 50 عمولة بنكية
            'status' => 'open',
        ]);

        // حركة 1: إيداع مطابق للدفاتر (5000 ج.م)
        BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-04-06',
            'description' => 'تحصيل شيك CHK-7788',
            'reference_number' => 'CHK-7788',
            'withdrawal' => 0,
            'deposit' => 5000,
            'is_reconciled' => false,
        ]);

        // حركة 2: عمولة بنكية لم تقيد بالدفاتر بعد (50 ج.م)
        BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-04-28',
            'description' => 'عمولة ومصاريف كشف حساب',
            'reference_number' => 'FEE-01',
            'withdrawal' => 50,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        // 1. تشغيل المطابقة الآلية الذكية
        $this->actingAs($this->user)
            ->post(route('bank_reconciliations.auto_match', $statement->id))
            ->assertRedirect();

        $this->assertEquals(1, $statement->lines()->where('is_reconciled', true)->count());
        $this->assertEquals(1, $statement->lines()->where('is_reconciled', false)->count());

        // 2. توليد قيد التسوية المجمع للحركات البنكية المعلقة (50 ج.م مصاريف بنكية)
        $this->actingAs($this->user)
            ->post(route('bank_reconciliations.bulk_adjustments', $statement->id), [
                'entry_date' => '2026-04-30',
            ])
            ->assertRedirect();

        $this->assertEquals(2, $statement->lines()->where('is_reconciled', true)->count());

        // 3. عرض مذكرة تسوية البنك الرسمية للطباعة والتأكد من تطابق الأرصدة (الفارق = 0)
        $printResp = $this->actingAs($this->user)->get(route('bank_reconciliations.print_report', $statement->id));
        $printResp->assertStatus(200);
        $this->assertEquals(0.0, $printResp->viewData('reconciliationDifference'));
        $this->assertEquals(4950.0, $printResp->viewData('adjustedBankBalance'));
        $this->assertEquals(4950.0, $printResp->viewData('adjustedBookBalance'));
    }

    public function test_reset_test_data_command_rejects_wrong_credentials_and_truncates_safely_with_admin_credentials()
    {
        $accounting = app(AccountingService::class);
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $revAcc = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $expenseAcc = Account::firstOrCreate(['code' => '5102'], ['name' => 'مصاريف وعمولات بنكية', 'type' => 'expense', 'is_active' => true]);

        Member::create([
            'name' => 'عضو تجريبي للحذف',
            'national_id' => '29901011234567',
            'employee_id' => 'EMP-999',
            'status' => 'active',
        ]);

        $accounting->createJournalEntry(
            date: '2026-04-10',
            description: 'قيد تجريبي قبل التصفير',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 1000, 'credit' => 0, 'memo' => 'مدين'],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 1000, 'memo' => 'دائن'],
            ]
        );

        ReportSignature::create([
            'role' => 'أمين الصندوق',
            'title' => 'الأستاذ /',
            'name' => 'محمود سامي',
            'sort_order' => 1,
        ]);

        // 1. تجربة بيانات دخول خاطئة -> يجب أن يفشل ولا يمسح البيانات
        $this->artisan('sanad:reset-test-data', [
            '--username' => 'wrong',
            '--password' => 'wrong',
            '--force' => true,
        ])->assertExitCode(1);

        $this->assertEquals(1, Member::count());
        $this->assertEquals(1, JournalEntry::count());

        // 2. تجربة بيانات الدخول الصحيحة (admin / admin) -> يفرغ الجداول التشغيلية والقيود ويحفظ الإعدادات والحسابات
        $this->artisan('sanad:reset-test-data', [
            '--username' => 'admin',
            '--password' => 'admin',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertEquals(0, Member::count());
        $this->assertEquals(0, JournalEntry::count());
        $this->assertGreaterThanOrEqual(14, Account::count());
        $this->assertEquals(1, ReportSignature::count());
        $this->assertGreaterThanOrEqual(1, User::count());
    }

    public function test_rpt01_journal_report_whitelists_sort_columns_and_prevents_sql_injection(): void
    {
        $this->actingAs($this->user);

        // Try injecting malicious or invalid sort column and sort order
        $response = $this->get(route('reports.journal', [
            'sort_by' => 'non_existent_column; DROP TABLE users;--',
            'sort_order' => 'invalid_order;--',
        ]));

        $response->assertOk();
        $response->assertViewIs('reports.journal');
        $response->assertViewHas('entries');
    }

    public function test_brc01_mutators_reject_modifying_reconciled_statement(): void
    {
        $this->actingAs($this->user);

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_number' => '400500600',
            'account_type' => 'جاري',
            'iban' => 'EG99000300400500600700800999',
            'swift_code' => 'BMIXEGCX',
            'current_balance' => 10000,
        ]);

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-CLOSED-01',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
            'opening_balance' => 10000,
            'closing_balance' => 10000,
            'status' => 'reconciled',
        ]);

        // 1. Reconciled statement: addManualLine is blocked
        $resp = $this->post(route('bank_reconciliations.add_line', $statement->id), [
            'transaction_date' => '2026-05-15',
            'description' => 'حركة غير مسموح بها',
            'type' => 'deposit',
            'amount' => 500,
        ]);
        $resp->assertSessionHas('error');
        $this->assertEquals(0, $statement->lines()->count());

        // 2. Reconciled statement: matchAction is blocked
        $line = BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-05-10',
            'description' => 'حركة قائمة',
            'withdrawal' => 0,
            'deposit' => 300,
            'is_reconciled' => false,
        ]);

        $matchResp = $this->post(route('bank_reconciliations.match_action'), [
            'line_id' => $line->id,
            'action' => 'match',
        ]);
        $matchResp->assertSessionHas('error');
        $this->assertFalse($line->fresh()->is_reconciled);

        // 3. Reconciled statement: autoMatch and bulkAdjustments are blocked
        $this->post(route('bank_reconciliations.auto_match', $statement->id))
            ->assertSessionHas('error');

        $this->post(route('bank_reconciliations.bulk_adjustments', $statement->id))
            ->assertSessionHas('error');

        // 4. Open statement: operations succeed
        $statement->update(['status' => 'open']);

        $openAddResp = $this->post(route('bank_reconciliations.add_line', $statement->id), [
            'transaction_date' => '2026-05-15',
            'description' => 'حركة صحيحة',
            'type' => 'deposit',
            'amount' => 500,
        ]);
        $openAddResp->assertSessionHas('success');
        $this->assertEquals(2, $statement->lines()->count());

        $openMatchResp = $this->post(route('bank_reconciliations.match_action'), [
            'line_id' => $line->id,
            'action' => 'match',
        ]);
        $openMatchResp->assertSessionHas('success');
        $this->assertTrue($line->fresh()->is_reconciled);
    }

    public function test_brc02_destroy_blocks_deletion_of_reconciled_or_journal_linked_statements(): void
    {
        $this->actingAs($this->user);
        $accounting = app(AccountingService::class);

        $bank = Bank::create([
            'name' => 'بنك القاهرة',
            'branch' => 'الفرع الرئيسي',
            'account_number' => '700800900',
            'account_type' => 'جاري',
            'iban' => 'EG88000300400500600700800888',
            'swift_code' => 'BCAIEGCX',
            'current_balance' => 20000,
        ]);

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-PROTECTED-01',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'opening_balance' => 20000,
            'closing_balance' => 20000,
            'status' => 'reconciled',
        ]);

        // 1. Reconciled statement deletion must be rejected
        $deleteResp = $this->delete(route('bank_reconciliations.destroy', $statement->id));
        $deleteResp->assertSessionHas('error');
        $this->assertDatabaseHas('bank_statements', ['id' => $statement->id]);

        // 2. Open statement linked to a journal entry must be rejected
        $statement->update(['status' => 'open']);
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $revAcc = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $expenseAcc = Account::firstOrCreate(['code' => '5102'], ['name' => 'مصاريف وعمولات بنكية', 'type' => 'expense', 'is_active' => true]);

        $entry = $accounting->createJournalEntry(
            date: '2026-06-15',
            description: 'قيد تسوية مرتبط بكشف حساب',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 1000, 'credit' => 0, 'memo' => 'تسوية بنك'],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 1000, 'memo' => 'إيراد'],
            ],
            referenceType: 'BankStatement',
            referenceId: $statement->id
        );

        $deleteResp2 = $this->delete(route('bank_reconciliations.destroy', $statement->id));
        $deleteResp2->assertSessionHas('error');
        $this->assertDatabaseHas('bank_statements', ['id' => $statement->id]);

        // 3. Open statement with no linked journal entries can be safely deleted
        $cleanStatement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-UNLINKED-01',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-31',
            'opening_balance' => 20000,
            'closing_balance' => 20000,
            'status' => 'open',
        ]);

        $deleteResp3 = $this->delete(route('bank_reconciliations.destroy', $cleanStatement->id));
        $deleteResp3->assertRedirect(route('bank_reconciliations.index'));
        $this->assertDatabaseMissing('bank_statements', ['id' => $cleanStatement->id]);
    }

    public function test_fr01_trial_balance_screen_and_excel_export_share_identical_data_and_exclude_reversed_entries()
    {
        $accounting = app(AccountingService::class);

        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $revAcc = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $expenseAcc = Account::firstOrCreate(['code' => '5102'], ['name' => 'مصاريف وعمولات بنكية', 'type' => 'expense', 'is_active' => true]);

        // قيد أساسي
        $accounting->createJournalEntry(
            date: '2026-04-01',
            description: 'قيد إيراد فعلي',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 50000, 'credit' => 0, 'memo' => 'إيراد'],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 50000, 'memo' => 'إيراد'],
            ]
        );

        // قيد خاطئ سيتم عكسه
        $wrongEntry = $accounting->createJournalEntry(
            date: '2026-04-10',
            description: 'قيد بالخطأ',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 10000, 'credit' => 0, 'memo' => 'خطأ'],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 10000, 'memo' => 'خطأ'],
            ]
        );

        $accounting->reverseJournalEntry($wrongEntry, 'تصحيح قيد بالخطأ', reversalDate: '2026-04-15');

        // عرض الشاشة
        $screenResponse = $this->actingAs($this->user)->get(route('reports.trial_balance', [
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
        ]));
        $screenResponse->assertStatus(200);
        $grandTotal = $screenResponse->viewData('grandTotal');

        // تصدير الإكسيل
        $excelResponse = $this->actingAs($this->user)->get(route('reports.trial_balance.export', [
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
        ]));
        $excelResponse->assertStatus(200);
        $excelResponse->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');

        // الحركات: 50,000 + 10,000 (قيد) + 10,000 (عكس) = 70,000 حركات مدين ودائن للفترة
        $this->assertEquals(70000.0, $grandTotal['period_debit']);
        $this->assertEquals(70000.0, $grandTotal['period_credit']);

        // الرصيد الختامي الصافي متطابق (50,000 فقط لأن الـ 10,000 صُفرت بالقيد العكسي)
        $this->assertEquals(50000.0, $grandTotal['close_debit']);
        $this->assertEquals(50000.0, $grandTotal['close_credit']);

        // التأكد من تطابق محتوى ملف الإكسيل مع أرقام الشاشة
        $excelContent = $excelResponse->getContent();
        $this->assertStringContainsString('50000.00', $excelContent);
        $this->assertStringContainsString('70000.00', $excelContent);
        $this->assertStringContainsString('حساب البنك الرئيسي', $excelContent);
        $this->assertStringContainsString('إيرادات الاشتراكات', $excelContent);
    }

    public function test_trs02_reports_group_is_guarded_by_reports_view_and_export_permissions()
    {
        $role = \App\Models\Role::firstOrCreate(['name' => 'plain_employee', 'display_name' => 'موظف عادي']);
        $unprivilegedUser = User::factory()->create();
        $unprivilegedUser->roles()->sync([$role->id]);

        // 1. Unprivileged user is denied access (403)
        $this->actingAs($unprivilegedUser)->get(route('reports.trial_balance'))->assertStatus(403);
        $this->actingAs($unprivilegedUser)->get(route('reports.treasury'))->assertStatus(403);
        $this->actingAs($unprivilegedUser)->get(route('reports.general_ledger'))->assertStatus(403);
        $this->actingAs($unprivilegedUser)->get(route('reports.trial_balance.export'))->assertStatus(403);

        // 2. Granting reports.view allows view but not export
        $viewPerm = \App\Models\Permission::firstOrCreate(['name' => 'reports.view', 'display_name' => 'عرض التقارير']);
        $role->permissions()->sync([$viewPerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $this->actingAs($unprivilegedUser)->get(route('reports.trial_balance'))->assertStatus(200);
        $this->actingAs($unprivilegedUser)->get(route('reports.treasury'))->assertStatus(200);
        $this->actingAs($unprivilegedUser)->get(route('reports.trial_balance.export'))->assertStatus(403);

        // 3. Granting reports.export allows export
        $exportPerm = \App\Models\Permission::firstOrCreate(['name' => 'reports.export', 'display_name' => 'تصدير التقارير']);
        $role->permissions()->sync([$viewPerm->id, $exportPerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $this->actingAs($unprivilegedUser)->get(route('reports.trial_balance.export'))->assertStatus(200);
    }

    public function test_sig01_empty_signatures_table_returns_empty_collection_and_never_generates_defaults(): void
    {
        ReportSignature::truncate();

        // 1. استرجاع التوقيعات عند حذف كافة السجلات يرجع مجموعة فارغة تماماً
        $generalSigs = ReportSignature::getSignaturesFor(ReportSignature::DEPARTMENT_GENERAL);
        $this->assertTrue($generalSigs->isEmpty());

        $benefitSigs = ReportSignature::getSignaturesFor(ReportSignature::DEPARTMENT_BENEFITS);
        $this->assertTrue($benefitSigs->isEmpty());

        // 2. التحقق من أن واجهة إدارة التوقيعات لا تحتوي على أي أداة أو زر لاستعادة توقيعات افتراضية
        $response = $this->actingAs($this->user)->get(route('settings.signatures.index'));
        $response->assertStatus(200);
        $response->assertDontSee('مزامنة التوقيعات لكافة الأقسام');
        $response->assertDontSee('توليد ومزامنة التوقيعات الافتراضية');
    }

    public function test_sig02_crud_does_not_mutate_fund_profile_signers_and_sync_is_scoped_to_general(): void
    {
        $profile = \App\Models\FundProfile::current();
        if (! $profile) {
            $profile = \App\Models\FundProfile::create([
                'fund_name' => 'صندوق التأمين الخاص',
                'signers' => ['accountant' => 'محاسب أصلي ثابت'],
            ]);
        } else {
            $profile->update(['signers' => ['accountant' => 'محاسب أصلي ثابت']]);
        }

        // 1. إضافة توقيع في قسم المزايا (غير عام) يحتوي على كلمة محاسب
        $response = $this->actingAs($this->user)->post(route('settings.signatures.store'), [
            'department' => ReportSignature::DEPARTMENT_BENEFITS,
            'role' => 'محاسب مراجعة المزايا',
            'title' => 'محاسب /',
            'name' => 'محاسب مزايا خارجي',
            'sort_order' => 1,
        ]);
        $response->assertRedirect();

        // التأكد من أن ملف الصندوق لم يتأثر
        $profile->refresh();
        $this->assertEquals('محاسب أصلي ثابت', $profile->signers['accountant'] ?? null);

        // 2. تعديل التوقيع في قسم المزايا لا يغير ملف الصندوق
        $sigBenefits = ReportSignature::where('department', ReportSignature::DEPARTMENT_BENEFITS)->first();
        $this->actingAs($this->user)->put(route('settings.signatures.update', $sigBenefits->id), [
            'department' => ReportSignature::DEPARTMENT_BENEFITS,
            'role' => 'محاسب أول المزايا',
            'title' => 'محاسب /',
            'name' => 'محاسب مزايا معدل',
            'sort_order' => 1,
        ])->assertRedirect();

        $profile->refresh();
        $this->assertEquals('محاسب أصلي ثابت', $profile->signers['accountant'] ?? null);

        // 3. إضافة توقيع في القسم العام وتشغيل المزامنة الصريحة
        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_GENERAL,
            'role' => 'محاسب الصندوق العام المعتمد',
            'title' => 'محاسب /',
            'name' => 'أحمد عبد الرحيم',
            'sort_order' => 99,
        ]);

        $syncResp = $this->actingAs($this->user)->post(route('settings.signatures.sync_fund_profile'));
        $syncResp->assertRedirect(route('settings.signatures.index'));

        $profile->refresh();
        $this->assertEquals('أحمد عبد الرحيم', $profile->signers['accountant'] ?? null);
    }

    public function test_sig03_duplicate_sort_order_within_same_department_is_rejected_with_validation_error(): void
    {
        // 1. إضافة توقيع في قسم القروض بترتيب 1
        $firstResp = $this->actingAs($this->user)->post(route('settings.signatures.store'), [
            'department' => ReportSignature::DEPARTMENT_LOANS,
            'role' => 'محاسب القروض',
            'title' => 'محاسب /',
            'name' => 'خالد إبراهيم',
            'sort_order' => 1,
        ]);
        $firstResp->assertRedirect();

        // 2. محاولة إضافة توقيع آخر في نفس القسم بنفس الترتيب 1 تُرفض بخطأ 422 / validation error
        $dupResp = $this->actingAs($this->user)->post(route('settings.signatures.store'), [
            'department' => ReportSignature::DEPARTMENT_LOANS,
            'role' => 'مراجع القروض',
            'title' => 'أستاذ /',
            'name' => 'سمير علي',
            'sort_order' => 1,
        ]);
        $dupResp->assertSessionHasErrors('sort_order');

        // 3. إضافة توقيع بترتيب 1 في قسم آخر (الاشتراكات) تنجح
        $otherDeptResp = $this->actingAs($this->user)->post(route('settings.signatures.store'), [
            'department' => ReportSignature::DEPARTMENT_SUBSCRIPTIONS,
            'role' => 'محاسب الاشتراكات',
            'title' => 'محاسب /',
            'name' => 'محمود كمال',
            'sort_order' => 1,
        ]);
        $otherDeptResp->assertRedirect();

        // 4. تحديث التوقيع الأول مع الاحتفاظ بنفس الترتيب ينجح
        $firstSig = ReportSignature::where('department', ReportSignature::DEPARTMENT_LOANS)->first();
        $updateSameResp = $this->actingAs($this->user)->put(route('settings.signatures.update', $firstSig->id), [
            'department' => ReportSignature::DEPARTMENT_LOANS,
            'role' => 'محاسب القروض المعتمد',
            'title' => 'محاسب /',
            'name' => 'خالد إبراهيم المعدل',
            'sort_order' => 1,
        ]);
        $updateSameResp->assertRedirect();

        // 5. إضافة توقيع بترتيب 2 ثم محاولة تعديله ليصبح 1 تُرفض
        $secondSig = ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_LOANS,
            'role' => 'مدير القروض',
            'title' => 'أستاذ /',
            'name' => 'عادل توفيق',
            'sort_order' => 2,
        ]);

        $updateConflictResp = $this->actingAs($this->user)->put(route('settings.signatures.update', $secondSig->id), [
            'department' => ReportSignature::DEPARTMENT_LOANS,
            'role' => 'مدير القروض',
            'title' => 'أستاذ /',
            'name' => 'عادل توفيق',
            'sort_order' => 1,
        ]);
        $updateConflictResp->assertSessionHasErrors('sort_order');
    }

    public function test_fr04_excel_export_escapes_html_neutralizes_formulas_and_sanitizes_date_filename(): void
    {
        $account = Account::create([
            'code' => '4999',
            'name' => '=SUM(1,1)<script>alert(1)</script><b>إيراد اختبار</b>',
            'type' => 'revenue',
            'is_active' => true,
        ]);
        $cashAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);

        $accountingService = app(\App\Services\AccountingService::class);
        $entry = $accountingService->createJournalEntry(
            date: '2026-05-15',
            description: '+cmd|calc!A0<b>قيد فحص التصدير</b>',
            lines: [
                ['account_id' => $cashAcc->id, 'debit' => 1000, 'credit' => 0, 'memo' => 'قبض فحص'],
                ['account_id' => $account->id, 'debit' => 0, 'credit' => 1000, 'memo' => '=2+5<script>بند الإيراد</script>'],
            ]
        );

        // 1. فحص تصدير ميزان المراجعة وتطهير اسم الملف وتهريب نصوص HTML وحقن الصيغ
        $tbResp = $this->actingAs($this->user)->get(route('reports.trial_balance.export', [
            'start_date' => '2026-01-01"evil\r\n',
            'end_date' => '2026-12-31',
        ]));
        $tbResp->assertOk();
        $tbContent = $tbResp->getContent();
        // اسم الملف يجب ألا يحتوي على مدخلات التاريخ الخبيثة
        $disposition = $tbResp->headers->get('content-disposition');
        $this->assertStringNotContainsString('evil', $disposition);
        $this->assertStringContainsString('Trial_Balance_', $disposition);

        // عدم وجود وسوم HTML غير مهربة
        $this->assertStringNotContainsString('<script>', $tbContent);
        $this->assertStringNotContainsString('<b>إيراد اختبار</b>', $tbContent);
        $this->assertStringContainsString('&lt;b&gt;إيراد اختبار&lt;/b&gt;', $tbContent);
        // تحييد الصيغة ببادئة علامة الاقتباس (المُهربة في HTML)
        $this->assertStringContainsString("&#039;=SUM", $tbContent);

        // 2. فحص تصدير كشف حساب الأستاذ العام
        $glResp = $this->actingAs($this->user)->get(route('reports.general_ledger.export', [
            'account_id' => $account->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]));
        $glResp->assertOk();
        $glContent = $glResp->getContent();
        $this->assertStringNotContainsString('<script>', $glContent);
        $this->assertStringNotContainsString('<b>قيد فحص التصدير</b>', $glContent);
        $this->assertStringContainsString('&lt;b&gt;', $glContent);
        $this->assertStringContainsString("&#039;=2+5", $glContent);

        // 3. فحص تصدير قائمة الدخل
        $isResp = $this->actingAs($this->user)->get(route('reports.income_statement.export', [
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]));
        $isResp->assertOk();
        $isContent = $isResp->getContent();
        $this->assertStringNotContainsString('<script>', $isContent);
        $this->assertStringContainsString('&lt;b&gt;إيراد اختبار&lt;/b&gt;', $isContent);
    }

    public function test_rpt06_journal_report_differentiates_reversed_and_reversal_entries_and_filters_status(): void
    {
        $cashAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $expAcc = Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات مزايا تأمينية', 'type' => 'expense', 'is_active' => true]);

        $accountingService = app(\App\Services\AccountingService::class);
        $original = $accountingService->createJournalEntry(
            date: '2026-05-10',
            description: 'قيد أصلي تحت الاختبار الرقابي',
            lines: [
                ['account_id' => $expAcc->id, 'debit' => 2500, 'credit' => 0, 'memo' => 'مصروف أصلي'],
                ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => 2500, 'memo' => 'سداد نقدي'],
            ]
        );

        $reversal = $accountingService->reverseJournalEntry(
            entry: $original,
            reason: 'تصحيح خطأ إجرائي في الحسابات',
            userId: $this->user->id
        );

        // 1. استعراض تقرير اليومية العام: يجب التمييز البصري بين القيد المعكوس والقيد العكسي
        $reportResp = $this->actingAs($this->user)->get(route('reports.journal'));
        $reportResp->assertOk();
        $content = $reportResp->getContent();

        $this->assertStringContainsString('معكوس (ملغى)', $content);
        $this->assertStringContainsString('قيد عكسي', $content);
        $this->assertStringContainsString("تم إلغاؤه بالقيد العكسي رقم <strong>#{$reversal->id}</strong>", $content);
        $this->assertStringContainsString("قيد عكسي تسوية للأصل رقم <strong>#{$original->id}</strong>", $content);

        // 2. الفلترة بحالة "معكوس فقط" (status = reversed)
        $reversedFilterResp = $this->actingAs($this->user)->get(route('reports.journal', ['status' => 'reversed']));
        $reversedFilterResp->assertOk();
        $revContent = $reversedFilterResp->getContent();
        $this->assertStringContainsString("قيد أصلي تحت الاختبار الرقابي", $revContent);
        $this->assertStringNotContainsString("قيد عكسي تسوية للأصل رقم", $revContent);

        // 3. الفلترة بحالة "معتمد فقط" (status = posted)
        $postedFilterResp = $this->actingAs($this->user)->get(route('reports.journal', ['status' => 'posted']));
        $postedFilterResp->assertOk();
        $postedContent = $postedFilterResp->getContent();
        $this->assertStringContainsString("قيد عكسي تسوية للأصل رقم <strong>#{$original->id}</strong>", $postedContent);
        $this->assertStringNotContainsString("معكوس (ملغى)", $postedContent);
    }

    public function test_brc04_bulk_adjustments_halts_when_settlement_accounts_missing_without_silent_creation(): void
    {
        $bankAcc = Account::create(['code' => '1101', 'name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك التسوية الرقابي',
            'branch' => 'فرع العاصمة',
            'account_number' => '9988776655',
            'account_type' => 'جاري',
            'iban' => 'EG88000300400500600700800111',
            'swift_code' => 'BDCMEGCX',
            'account_id' => $bankAcc->id,
            'current_balance' => 10000,
        ]);

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-NO-ACC-01',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-31',
            'opening_balance' => 10000,
            'closing_balance' => 9900,
            'status' => 'open',
        ]);

        BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-07-15',
            'description' => 'عمولة بنكية غير مربوطة بحساب',
            'withdrawal' => 100,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        // حذف أي حسابات مصروفات بنكية مسبقة (5102, 5105) لمحاكاة غياب الربط
        Account::whereIn('code', ['5102', '5105'])->delete();

        // 1. محاولة توليد قيود التسوية بدون حساب المصروفات: يجب أن ترفض صراحة
        $resp = $this->actingAs($this->user)->post(route('bank_reconciliations.bulk_adjustments', $statement->id));
        $resp->assertRedirect();
        $resp->assertSessionHas('error');
        $this->assertStringContainsString('حساب المصاريف والعمولات البنكية', session('error'));

        // التأكد من عدم إنشاء أي حساب صامت في شجرة الحسابات وعدم توليد أي قيد تسوية
        $this->assertFalse(Account::where('code', '5105')->exists());
        $this->assertFalse(JournalEntry::where('description', 'like', "%{$statement->statement_number}%")->exists());
    }

    public function test_brc05_bulk_adjustments_supports_regeneration_after_reopen_without_unique_reference_collision(): void
    {
        $admin = $this->createSuperAdmin();

        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $expenseAcc = Account::firstOrCreate(['code' => '5102'], ['name' => 'مصاريف وعمولات بنكية', 'type' => 'expense', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك القاهرة - فرع طلعت حرب',
            'branch' => 'وسط البلد',
            'account_number' => '4455667788',
            'account_type' => 'جاري',
            'iban' => 'EG77000300400500600700800222',
            'swift_code' => 'BCAMEGCX',
            'current_balance' => 20000,
        ]);

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-REOPEN-01',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-31',
            'opening_balance' => 20000,
            'closing_balance' => 19920,
            'status' => 'open',
        ]);

        $line = BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-08-10',
            'description' => 'دمغة ومصاريف كشف دوري',
            'withdrawal' => 80,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        // 1. توليد قيد التسوية المجمع الأول
        $firstResp = $this->actingAs($admin)->post(route('bank_reconciliations.bulk_adjustments', $statement->id));
        $firstResp->assertRedirect();
        $this->assertTrue($line->fresh()->is_reconciled);

        $initialEntry = JournalEntry::where('reference_type', BankStatement::class)
            ->where('reference_id', $statement->id)
            ->where('status', 'posted')
            ->first();
        $this->assertNotNull($initialEntry);
        $firstRefNum = $initialEntry->reference_number;
        $this->assertStringContainsString('JV-BNK-ADJ-', $firstRefNum);

        // 2. إعادة فتح كشف الحساب البنكي
        $reopenResp = $this->actingAs($admin)->post(route('bank_reconciliations.reopen', $statement->id));
        $reopenResp->assertRedirect();
        $this->assertFalse($line->fresh()->is_reconciled);
        $this->assertEquals('reversed', $initialEntry->fresh()->status);

        // 3. إعادة توليد قيد التسوية المجمع مرة أخرى لنفس الكشف
        $secondResp = $this->actingAs($admin)->post(route('bank_reconciliations.bulk_adjustments', $statement->id));
        $secondResp->assertRedirect();
        $this->assertTrue($line->fresh()->is_reconciled);

        // التحقق من توليد قيد تسوية جديد نشط بمرجع تسلسلي فريد دون تعارض مع القيد المعكوس
        $newActiveEntry = JournalEntry::where('reference_type', BankStatement::class)
            ->where('reference_id', $statement->id)
            ->where('status', 'posted')
            ->first();
        $this->assertNotNull($newActiveEntry);
        $this->assertNotEquals($initialEntry->id, $newActiveEntry->id);
        $this->assertStringContainsString($firstRefNum.'-R2', $newActiveEntry->reference_number);
    }

    public function test_brc06_bank_account_resolution_uses_explicit_account_id_and_rejects_ambiguity(): void
    {
        $admin = $this->createSuperAdmin();

        $accountA = Account::create([
            'code' => '110101',
            'name' => 'بنك مصر - حساب العمليات',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $bankA = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'فرع محمد فريد',
            'account_number' => 'ACC-MISR-01',
            'account_type' => 'جاري',
            'iban' => 'EG11000300400500600700800333',
            'swift_code' => 'BMIXEGCX',
            'account_id' => $accountA->id,
            'current_balance' => 50000,
        ]);

        $bankB = Bank::create([
            'name' => 'البنك التجاري الدولي',
            'branch' => 'فرع النيل',
            'account_number' => 'ACC-CIB-01',
            'account_type' => 'جاري',
            'iban' => 'EG22000300400500600700800444',
            'swift_code' => 'CIBEEGCX',
            'account_id' => null, // غير مربوط بحساب محاسبي
            'current_balance' => 30000,
        ]);

        $statementA = BankStatement::create([
            'bank_id' => $bankA->id,
            'statement_number' => 'STMT-MISR-01',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'opening_balance' => 50000,
            'closing_balance' => 50000,
            'status' => 'open',
        ]);

        $statementB = BankStatement::create([
            'bank_id' => $bankB->id,
            'statement_number' => 'STMT-CIB-01',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'opening_balance' => 30000,
            'closing_balance' => 30000,
            'status' => 'open',
        ]);

        // 1. البنك A له حساب محدد: يتم استرجاع الحساب بدقة (110101)
        $this->assertEquals($accountA->id, $bankA->getResolvedAccountId());
        $respA = $this->actingAs($admin)->get(route('bank_reconciliations.workspace', $statementA->id));
        $respA->assertOk();

        // 2. البنك B ليس له حساب وفي ظل تعدد البنوك: يرفض دون تخمين LIKE أو استخدام الحساب الافتراضي
        $this->assertNull($bankB->getResolvedAccountId());
        $respB = $this->actingAs($admin)->get(route('bank_reconciliations.workspace', $statementB->id));
        $respB->assertRedirect();
        $respB->assertSessionHas('error');
        $this->assertStringContainsString("تعذر تحديد الحساب المحاسبي المرتبط بالبنك '{$bankB->name}'", session('error'));
    }

    public function test_brc07_match_action_rejects_line_id_not_belonging_to_target_statement(): void
    {
        $admin = $this->createSuperAdmin();

        $bank = Bank::create([
            'name' => 'بنك فيصل الإسلامي',
            'branch' => 'فرع التحرير',
            'account_number' => 'ACC-FAISAL-01',
            'account_type' => 'جاري',
            'iban' => 'EG33000300400500600700800555',
            'swift_code' => 'FAISEGCX',
            'current_balance' => 40000,
        ]);

        $statement1 = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-FAS-01',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'opening_balance' => 40000,
            'closing_balance' => 40000,
            'status' => 'open',
        ]);

        $statement2 = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-FAS-02',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
            'opening_balance' => 40000,
            'closing_balance' => 40000,
            'status' => 'open',
        ]);

        $lineOfStmt1 = BankStatementLine::create([
            'bank_statement_id' => $statement1->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-01-15',
            'description' => 'إيداع نقدي كشف 1',
            'withdrawal' => 0,
            'deposit' => 1000,
            'is_reconciled' => false,
        ]);

        $lineOfStmt2 = BankStatementLine::create([
            'bank_statement_id' => $statement2->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-02-15',
            'description' => 'إيداع نقدي كشف 2',
            'withdrawal' => 0,
            'deposit' => 2000,
            'is_reconciled' => false,
        ]);

        // 1. محاولة مطابقة سطر ينتمي للكشف 2 مع تمرير معرف الكشف 1: يجب الرفض
        $mismatchResp = $this->actingAs($admin)->post(route('bank_reconciliations.match_action'), [
            'statement_id' => $statement1->id,
            'line_id' => $lineOfStmt2->id,
            'action' => 'match',
        ]);
        $mismatchResp->assertRedirect();
        $mismatchResp->assertSessionHas('error');
        $this->assertStringContainsString('لا تنتمي إلى كشف الحساب المطلوب', session('error'));
        $this->assertFalse($lineOfStmt2->fresh()->is_reconciled);

        // 2. مطابقة السطر التابع للكشف 1 بشكل صحيح: يجب أن ينجح
        $matchResp = $this->actingAs($admin)->post(route('bank_reconciliations.match_action'), [
            'statement_id' => $statement1->id,
            'line_id' => $lineOfStmt1->id,
            'action' => 'match',
        ]);
        $matchResp->assertRedirect();
        $this->assertTrue($lineOfStmt1->fresh()->is_reconciled);
    }

    public function test_brc08_close_statement_blocks_closure_when_lines_unreconciled_or_difference_nonzero(): void
    {
        $admin = $this->createSuperAdmin();

        $bank = Bank::create([
            'name' => 'بنك الإقفال والرقابة',
            'branch' => 'فرع الجيزة',
            'account_number' => 'ACC-CLOSE-01',
            'account_type' => 'جاري',
            'iban' => 'EG44000300400500600700800666',
            'swift_code' => 'CLOSGEGX',
            'current_balance' => 10000,
        ]);

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-CLOSE-VAL-01',
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
            'opening_balance' => 10000,
            'closing_balance' => 10000,
            'status' => 'open',
        ]);

        $line = BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $bank->id,
            'transaction_date' => '2026-03-15',
            'description' => 'إيداع تحت التحصيل',
            'withdrawal' => 0,
            'deposit' => 500,
            'is_reconciled' => false,
        ]);

        // 1. محاولة الإقفال وتوجد حركة غير مسواة: يجب الرفض
        $unrecResp = $this->actingAs($admin)->post(route('bank_reconciliations.close', $statement->id));
        $unrecResp->assertRedirect();
        $unrecResp->assertSessionHas('error');
        $this->assertStringContainsString('حركة معلقة لم تتم تسويتها', session('error'));
        $this->assertEquals('open', $statement->fresh()->status);

        // 2. تسوية السطر لكن رصيد الإقفال غير متطابق (الافتتاحي 10000 + 500 = 10500 بينما الإقفال المسجل 10000)
        $line->update(['is_reconciled' => true]);
        $diffResp = $this->actingAs($admin)->post(route('bank_reconciliations.close', $statement->id));
        $diffResp->assertRedirect();
        $diffResp->assertSessionHas('error');
        $this->assertStringContainsString('يوجد فارق محاسبي غير متطابق', session('error'));
        $this->assertEquals('open', $statement->fresh()->status);

        // 3. تصحيح رصيد الإقفال ليتطابق تماماً (الفارق = 0)
        $statement->update(['closing_balance' => 10500]);
        $successResp = $this->actingAs($admin)->post(route('bank_reconciliations.close', $statement->id));
        $successResp->assertRedirect();
        $successResp->assertSessionHas('success');
        $this->assertEquals('reconciled', $statement->fresh()->status);
    }

    public function test_brc09_bank_reconciliation_routes_are_guarded_by_view_gate(): void
    {
        $guestUser = User::factory()->create(); // مستخدم بدون صلاحية التسوية البنكية

        $bank = Bank::create([
            'name' => 'بنك الحوكمة والصلاحيات',
            'branch' => 'الفرع الرئيسي',
            'account_number' => 'ACC-GATE-01',
            'account_type' => 'جاري',
            'iban' => 'EG55000300400500600700800777',
            'swift_code' => 'GATEEGCX',
            'current_balance' => 50000,
        ]);

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => 'STMT-GATE-01',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
            'opening_balance' => 50000,
            'closing_balance' => 50000,
            'status' => 'open',
        ]);

        // 1. مستخدم بدون صلاحية bank_reconciliation.view: محظور 403 Forbidden
        $this->actingAs($guestUser)->get(route('bank_reconciliations.index'))->assertStatus(403);
        $this->actingAs($guestUser)->get(route('bank_reconciliations.workspace', $statement->id))->assertStatus(403);
        $this->actingAs($guestUser)->get(route('bank_reconciliations.download_template'))->assertStatus(403);
        $this->actingAs($guestUser)->get(route('bank_reconciliations.print_report', $statement->id))->assertStatus(403);

        // 2. مستخدم مدير النظام (Super Admin): مسموح بالوصول
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin)->get(route('bank_reconciliations.index'))->assertOk();
    }
}

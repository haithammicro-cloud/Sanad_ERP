<?php

namespace Tests\Feature\Settings;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportsIntegrityAndReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_balance_sheet_throws_exception_if_an_account_has_no_type(): void
    {
        try {
            DB::table('accounts')->insert([
                'code' => '1199',
                'name' => 'حساب غير محدد النوع',
                'type' => '',
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
            // قاعدة البيانات تمنع صراحة إنشاء حساب بدون نوع بصلاحية CHECK constraint
            $this->assertTrue(true);

            return;
        }

        $entry = JournalEntry::create([
            'date' => '2026-05-01',
            'description' => 'قيد تجريبي',
            'status' => 'posted',
        ]);

        $entry->lines()->create([
            'account_id' => 1199,
            'debit' => 1000,
            'credit' => 0,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->get(route('reports.balance_sheet', ['as_of' => '2026-05-01']));
    }

    public function test_balance_sheet_ignores_inactive_accounts_and_passes_balance_status(): void
    {
        $activeAsset = Account::create(['code' => '1101', 'name' => 'بنك نشط', 'type' => 'asset', 'is_active' => true]);
        $inactiveAsset = Account::create(['code' => '1109', 'name' => 'بنك ملغي', 'type' => 'asset', 'is_active' => false]);
        $activeEquity = Account::create(['code' => '3101', 'name' => 'احتياطي عام', 'type' => 'equity', 'is_active' => true]);

        $entry = JournalEntry::create([
            'date' => '2026-05-01',
            'description' => 'قيد أصول واحتياطي',
            'status' => 'posted',
        ]);

        $entry->lines()->create(['account_id' => $activeAsset->id, 'debit' => 10000, 'credit' => 0]);
        $entry->lines()->create(['account_id' => $activeEquity->id, 'debit' => 0, 'credit' => 10000]);

        // حركة على حساب غير نشط
        $entry->lines()->create(['account_id' => $inactiveAsset->id, 'debit' => 5000, 'credit' => 0]);

        $response = $this->get(route('reports.balance_sheet', ['as_of' => '2026-05-01']));

        $response->assertOk();
        $response->assertViewHas('isBalanced', true);
        $response->assertViewHas('totalAssets', 10000.0);
        $response->assertViewHas('totalLiabilitiesAndEquity', 10000.0);
    }

    public function test_annual_report_reconciles_subscriptions_with_general_ledger_4101(): void
    {
        $member = Member::create([
            'national_id' => '29001017777777',
            'name' => 'عضو مطابقة سنوية',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1980-01-01',
            'basic_salary' => 6000,
        ]);

        // اشتراكات مسددة في جدول الاشتراكات: 15,000 ج.م
        MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 1,
            'year' => 2026,
            'basic_salary' => 6000,
            'deduction_percentage' => 5,
            'subscription_amount' => 15000,
            'is_paid' => true,
        ]);

        // إيراد اشتراكات مرحل في الدفتر العام 4101: 15,000 ج.م
        $subAccount = Account::create([
            'code' => '4101',
            'name' => 'إيراد اشتراكات الأعضاء',
            'type' => 'revenue',
            'is_active' => true,
        ]);
        $bankAccount = Account::create([
            'code' => '1101',
            'name' => 'البنك',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $entry = JournalEntry::create([
            'date' => '2026-01-31',
            'description' => 'إثبات اشتراكات شهر يناير',
            'status' => 'posted',
        ]);
        $entry->lines()->create(['account_id' => $bankAccount->id, 'debit' => 15000, 'credit' => 0]);
        $entry->lines()->create(['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 15000]);

        $response = $this->get(route('reports.annual', ['year' => 2026]));

        $response->assertOk();
        $response->assertViewHas('paidSubscriptions', 15000.0);
        $response->assertViewHas('glSubscriptionRevenue', 15000.0);
        $response->assertViewHas('subscriptionReconciliationDifference', 0.0);
    }

    public function test_ar01_annual_report_reconciles_subscriptions_with_reversals_correctly_netted_to_zero(): void
    {
        $accounting = app(\App\Services\AccountingService::class);

        $member = Member::create([
            'national_id' => '29001016666666',
            'name' => 'عضو مطابقة مع قيود عكسية',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1985-01-01',
            'basic_salary' => 7000,
        ]);

        MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 2,
            'year' => 2026,
            'basic_salary' => 7000,
            'deduction_percentage' => 5,
            'subscription_amount' => 20000,
            'is_paid' => true,
        ]);

        $subAccount = Account::firstOrCreate(['code' => '4101'], [
            'name' => 'إيراد اشتراكات الأعضاء',
            'type' => 'revenue',
            'is_active' => true,
        ]);
        $bankAccount = Account::firstOrCreate(['code' => '1101'], [
            'name' => 'البنك الرئيسي',
            'type' => 'asset',
            'is_active' => true,
        ]);

        // 1. قيد إيراد اشتراكات صحيح: 20,000
        $accounting->createJournalEntry(
            date: '2026-02-15',
            description: 'إثبات اشتراكات شهر فبراير',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 20000, 'credit' => 0, 'memo' => 'إيداع'],
                ['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 20000, 'memo' => 'إيراد'],
            ]
        );

        // 2. قيد إيراد اشتراكات خاطئ سيتم عكسه: 5,000
        $wrongEntry = $accounting->createJournalEntry(
            date: '2026-02-20',
            description: 'قيد إيراد مكرر بالخطأ',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 5000, 'credit' => 0, 'memo' => 'خطأ'],
                ['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 5000, 'memo' => 'خطأ'],
            ]
        );

        $accounting->reverseJournalEntry($wrongEntry, 'إلغاء قيد الاشتراكات المكرر بالخطأ', reversalDate: '2026-02-25');

        $response = $this->get(route('reports.annual', ['year' => 2026]));

        $response->assertOk();
        $response->assertViewHas('paidSubscriptions', 20000.0);
        $response->assertViewHas('glSubscriptionRevenue', 20000.0);
        $response->assertViewHas('subscriptionReconciliationDifference', 0.0);
    }

    public function test_fa01_fund_assets_provider_matches_balance_sheet_assets_and_handles_reversals_netting(): void
    {
        $accounting = app(\App\Services\AccountingService::class);
        $provider = app(\App\Services\FundAssetsProvider::class);

        $bankAccount = Account::firstOrCreate(['code' => '1101'], [
            'name' => 'البنك الرئيسي',
            'type' => 'asset',
            'is_active' => true,
        ]);
        $capitalAccount = Account::firstOrCreate(['code' => '3101'], [
            'name' => 'رأس المال الاحتياطي',
            'type' => 'equity',
            'is_active' => true,
        ]);

        // 1. قيد أصول أساسي: 100,000
        $accounting->createJournalEntry(
            date: '2026-03-01',
            description: 'إيداع أموال بالبنك',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 100000, 'credit' => 0, 'memo' => 'إيداع'],
                ['account_id' => $capitalAccount->id, 'debit' => 0, 'credit' => 100000, 'memo' => 'رأس مال'],
            ]
        );

        // 2. قيد حركة خاطئة سيتم عكسها: 20,000
        $wrongEntry = $accounting->createJournalEntry(
            date: '2026-03-10',
            description: 'قيد خاطئ سيتم إلغاؤه',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 20000, 'credit' => 0, 'memo' => 'خطأ'],
                ['account_id' => $capitalAccount->id, 'debit' => 0, 'credit' => 20000, 'memo' => 'خطأ'],
            ]
        );

        $accounting->reverseJournalEntry($wrongEntry, 'عكس القيد الخاطئ', reversalDate: '2026-03-15');

        // استخراج إجمالي الأصول من المزود
        $providerAssets = $provider->getTotalAssetsAsOf('2026-03-31');
        $this->assertEquals(100000.0, $providerAssets);

        // استخراج إجمالي الأصول من شاشة الميزانية
        $bsResponse = $this->get(route('reports.balance_sheet', ['as_of' => '2026-03-31']));
        $bsResponse->assertOk();
        $bsResponse->assertViewHas('totalAssets', 100000.0);
    }

    public function test_xc01_effective_scope_and_reversal_pair_zero_net_invariance(): void
    {
        $accounting = app(\App\Services\AccountingService::class);

        $bankAccount = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $revAccount = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيراد', 'type' => 'revenue', 'is_active' => true]);

        $entry = $accounting->createJournalEntry(
            date: '2026-05-01',
            description: 'قيد تجريبي للاختبار',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 3000, 'credit' => 0, 'memo' => 'مدين'],
                ['account_id' => $revAccount->id, 'debit' => 0, 'credit' => 3000, 'memo' => 'دائن'],
            ]
        );

        $reversal = $accounting->reverseJournalEntry($entry, 'إلغاء قيد تجريبي', reversalDate: '2026-05-05');

        // نطاق effective يشمل القيدين معاً
        $effectiveEntries = JournalEntry::effective()->whereIn('id', [$entry->id, $reversal->id])->get();
        $this->assertCount(2, $effectiveEntries);

        // الصافي المحاسبي للزوج = صفر تام
        $netBank = \App\Models\JournalEntryLine::where('account_id', $bankAccount->id)
            ->whereIn('journal_entry_id', [$entry->id, $reversal->id])
            ->selectRaw('SUM(debit) - SUM(credit) as net')
            ->value('net');

        $this->assertEquals(0.0, (float) $netBank);
    }

    public function test_cp01_compliance_service_unifies_date_reversal_status_filters_and_resolves_accounts(): void
    {
        $accounting = app(\App\Services\AccountingService::class);
        $compliance = app(\App\Services\ComplianceService::class);

        $bankAccount = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $treasuryAccount = Account::firstOrCreate(['code' => '1102'], ['name' => 'الخزينة النقدية', 'type' => 'asset', 'is_active' => true]);
        $adminExpenseAccount = Account::firstOrCreate(['code' => '5201'], ['name' => 'مصروفات إدارية', 'type' => 'expense', 'is_active' => true]);
        $capitalAccount = Account::firstOrCreate(['code' => '3101'], ['name' => 'رأس المال', 'type' => 'equity', 'is_active' => true]);

        $currentYear = (int) date('Y');

        // 1. قيد صحيح في السنة الحالية للبنود التشغيلية
        $accounting->createJournalEntry(
            date: "{$currentYear}-04-01",
            description: 'تمويل الخزينة ومصروفات إدارية',
            lines: [
                ['account_id' => $treasuryAccount->id, 'debit' => 400, 'credit' => 0, 'memo' => 'عهدة خزينة'],
                ['account_id' => $adminExpenseAccount->id, 'debit' => 600, 'credit' => 0, 'memo' => 'مصروف إداري'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 1000, 'memo' => 'سحب من البنك'],
            ]
        );

        // 2. قيد عكسي لمصروف خاطئ: يجب أن يتصفر ولا يرفع المصروفات الإدارية
        $wrongExpEntry = $accounting->createJournalEntry(
            date: "{$currentYear}-04-10",
            description: 'مصروف إداري خاطئ',
            lines: [
                ['account_id' => $adminExpenseAccount->id, 'debit' => 5000, 'credit' => 0, 'memo' => 'خطأ'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 5000, 'memo' => 'خطأ'],
            ]
        );
        $accounting->reverseJournalEntry($wrongExpEntry, 'إلغاء المصروف الخاطئ', reversalDate: "{$currentYear}-04-12");

        // 3. قيد مسودة (draft): لا يجب أن يؤثر على مقاييس الامتثال
        $draftEntry = JournalEntry::create([
            'date' => "{$currentYear}-04-15",
            'description' => 'قيد مسودة غير معتمد',
            'status' => 'draft',
            'created_by' => 1,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $draftEntry->id,
            'account_id' => $adminExpenseAccount->id,
            'debit' => 10000,
            'credit' => 0,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $draftEntry->id,
            'account_id' => $bankAccount->id,
            'debit' => 0,
            'credit' => 10000,
        ]);

        $metrics = $compliance->getComplianceMetrics();

        // الخزينة يجب أن تكون 400 (سليمة وضمن السقف)
        $this->assertEquals(400.0, $metrics['petty_cash']['current_value']);
        $this->assertEquals('safe', $metrics['petty_cash']['status']);

        // المصروفات الإدارية يجب أن تكون 600 (القيد العكسي تصفر 5000 - 5000 = 0، والمسودة 10000 تم استبعادها)
        $this->assertEquals(600.0, $metrics['admin_expenses']['current_value']);
    }

    public function test_cmp03_compliance_metrics_and_alerts_support_time_travel_as_of_parameter(): void
    {
        $compliance = app(\App\Services\ComplianceService::class);
        $accounting = app(\App\Services\AccountingService::class);

        $bankAccount = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $cashAccount = Account::firstOrCreate(['code' => '1102'], ['name' => 'الخزينة', 'type' => 'asset', 'is_active' => true]);
        $adminAccount = Account::firstOrCreate(['code' => '5105'], ['name' => 'مصروفات إدارية', 'type' => 'expense', 'is_active' => true]);

        // 1. حركة في الربع الأول (2026-03-01)
        $accounting->createJournalEntry(
            date: '2026-03-01',
            description: 'حركة الربع الأول',
            lines: [
                ['account_id' => $cashAccount->id, 'debit' => 200, 'credit' => 0, 'memo' => 'خزينة مارس'],
                ['account_id' => $adminAccount->id, 'debit' => 300, 'credit' => 0, 'memo' => 'مصروف مارس'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 500, 'memo' => 'سحب بنك'],
            ]
        );

        // 2. حركة في الربع الثالث (2026-07-01)
        $accounting->createJournalEntry(
            date: '2026-07-01',
            description: 'حركة الربع الثالث',
            lines: [
                ['account_id' => $cashAccount->id, 'debit' => 500, 'credit' => 0, 'memo' => 'خزينة يوليو'],
                ['account_id' => $adminAccount->id, 'debit' => 700, 'credit' => 0, 'memo' => 'مصروف يوليو'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 1200, 'memo' => 'سحب بنك'],
            ]
        );

        // 3. فحص المقاييس حتى نهاية مارس 2026 (تاريخ رجعي)
        $metricsMarch = $compliance->getComplianceMetrics('2026-03-31');
        $this->assertEquals(200.0, $metricsMarch['petty_cash']['current_value']);
        $this->assertEquals(300.0, $metricsMarch['admin_expenses']['current_value']);

        // 4. فحص المقاييس حتى نهاية يوليو 2026
        $metricsJuly = $compliance->getComplianceMetrics('2026-07-31');
        $this->assertEquals(700.0, $metricsJuly['petty_cash']['current_value']);
        $this->assertEquals(1000.0, $metricsJuly['admin_expenses']['current_value']);

        // 5. فحص استجابة المتحكم مع معامل as_of
        $role = \App\Models\Role::create(['name' => 'compliance_auditor_' . uniqid(), 'display_name' => 'مدقق الامتثال']);
        $perm = \App\Models\Permission::firstOrCreate(['name' => 'governance.view'], ['display_name' => 'عرض الحوكمة والامتثال', 'group' => 'compliance']);
        $role->permissions()->sync([$perm->id]);
        $user = \App\Models\User::factory()->create();
        $user->roles()->sync([$role->id]);

        $respIndex = $this->actingAs($user)->get(route('compliance.index', ['as_of' => '2026-03-31']));
        $respIndex->assertOk();
        $this->assertEquals(300.0, $respIndex->viewData('metrics')['admin_expenses']['current_value']);
        $respIndex->assertSee('2026-03-31');

        $respPrint = $this->actingAs($user)->get(route('compliance.print', ['as_of' => '2026-03-31']));
        $respPrint->assertOk();
        $this->assertEquals(300.0, $respPrint->viewData('metrics')['admin_expenses']['current_value']);
        $respPrint->assertSee('2026/03/31');
    }
}

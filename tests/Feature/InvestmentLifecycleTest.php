<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\FinancialPeriod;
use App\Models\Investment;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Bank $bank;

    protected Account $bankAccount;

    protected Account $investmentAccount;

    protected Account $revenueAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        // إنشاء الفترة المالية
        FinancialPeriod::firstOrCreate(
            ['year' => 2026],
            ['starts_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'status' => 'open']
        );

        // شجرة الحسابات
        $this->bankAccount = Account::firstOrCreate(
            ['code' => '1101'],
            ['name' => 'البنك الأهلي المصري', 'type' => 'asset', 'is_active' => true]
        );

        $this->investmentAccount = Account::firstOrCreate(
            ['code' => '1201'],
            ['name' => 'ودائع وأصول استثمارية', 'type' => 'asset', 'is_active' => true]
        );

        $this->revenueAccount = Account::firstOrCreate(
            ['code' => '4102'],
            ['name' => 'إيرادات استثمارات وفوائد بنكية', 'type' => 'revenue', 'is_active' => true]
        );

        // إنشاء بنك مسجل
        $this->bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'استثماري',
            'account_number' => 'ACC-INV-1001',
            'iban' => 'EG00NBE1001001',
            'current_balance' => 10000000.00,
        ]);
    }

    public function test_can_view_investments_index_and_create_form(): void
    {
        $response = $this->get(route('investments.index'));
        $response->assertOk();
        $response->assertViewIs('investments.index');
        $response->assertViewHasAll(['investments', 'totalCapital', 'totalCurrentValue']);

        $createResponse = $this->get(route('investments.create'));
        $createResponse->assertOk();
        $createResponse->assertViewIs('investments.create');
    }

    public function test_create_investment_stores_record_and_posts_balanced_double_entry(): void
    {
        $response = $this->post(route('investments.store'), [
            'title' => 'شهادات استثمار أهلي بلس',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 1000000.00,
            'current_value' => 1000000.00,
            'annual_return_rate' => 19.50,
            'start_date' => '2026-01-15',
            'maturity_date' => '2029-01-15',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('investments', [
            'title' => 'شهادات استثمار أهلي بلس',
            'bank_id' => $this->bank->id,
            'capital' => 1000000.00,
        ]);

        $investment = Investment::where('title', 'شهادات استثمار أهلي بلس')->first();
        $this->assertNotNull($investment);

        // التحقق من القيد المحاسبي المتوازن وتفاصيله
        $entry = JournalEntry::where('reference_type', 'App\Models\Investment')
            ->where('reference_id', $investment->id)
            ->with('lines')
            ->firstOrFail();

        $this->assertSame('posted', $entry->status);
        $this->assertEquals(1000000.00, (float) $entry->total_debit);
        $this->assertEquals(1000000.00, (float) $entry->total_credit);

        // خط المدين (الأصل الاستثماري)
        $debitLine = $entry->lines->firstWhere('account_id', $this->investmentAccount->id);
        $this->assertNotNull($debitLine);
        $this->assertEquals(1000000.00, (float) $debitLine->debit);
        $this->assertEquals(0.00, (float) $debitLine->credit);

        // خط الدائن (البنك المسحوب منه)
        $creditLine = $entry->lines->firstWhere('account_id', $this->bankAccount->id);
        $this->assertNotNull($creditLine);
        $this->assertEquals(0.00, (float) $creditLine->debit);
        $this->assertEquals(1000000.00, (float) $creditLine->credit);
    }

    public function test_collect_return_increments_current_value_and_posts_balanced_journal_entry(): void
    {
        $investment = Investment::create([
            'title' => 'وديعة سنوية بنك مصر',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 500000.00,
            'current_value' => 500000.00,
            'annual_return_rate' => 15.00,
            'start_date' => '2026-01-01',
            'maturity_date' => '2027-01-01',
        ]);

        $response = $this->post(route('investments.collect_return', $investment->id), [
            'amount' => 37500.00,
            'return_date' => '2026-06-30',
            'notes' => 'تحصيل عائد النصف سنوي',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // التحقق من تحديث القيمة الحالية للاستثمار
        $investment->refresh();
        $this->assertEquals(537500.00, (float) $investment->current_value);

        // التحقق من القيد المحاسبي المتوازن للعائد
        $entry = JournalEntry::where('reference_type', 'App\Models\Investment')
            ->where('reference_id', $investment->id)
            ->whereDate('date', '2026-06-30')
            ->with('lines')
            ->firstOrFail();

        $this->assertSame('posted', $entry->status);
        $this->assertEquals(37500.00, (float) $entry->total_debit);
        $this->assertEquals(37500.00, (float) $entry->total_credit);

        // البنك مدين بالعائد المحصل
        $debitLine = $entry->lines->firstWhere('account_id', $this->bankAccount->id);
        $this->assertNotNull($debitLine);
        $this->assertEquals(37500.00, (float) $debitLine->debit);
        $this->assertEquals(0.00, (float) $debitLine->credit);

        // الإيرادات دائن بالعائد
        $creditLine = $entry->lines->firstWhere('account_id', $this->revenueAccount->id);
        $this->assertNotNull($creditLine);
        $this->assertEquals(0.00, (float) $creditLine->debit);
        $this->assertEquals(37500.00, (float) $creditLine->credit);
    }

    public function test_collect_return_rejects_duplicate_collection_on_same_day(): void
    {
        $investment = Investment::create([
            'title' => 'شهادات استثمار مانعة للتكرار',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 200000.00,
            'current_value' => 200000.00,
            'annual_return_rate' => 12.00,
            'start_date' => '2026-01-01',
        ]);

        // التحصيل الأول
        $firstResponse = $this->post(route('investments.collect_return', $investment->id), [
            'amount' => 10000.00,
            'return_date' => '2026-04-01',
            'notes' => 'التحصيل الأول',
        ]);
        $firstResponse->assertRedirect();
        $firstResponse->assertSessionHas('success');

        // محاولة التحصيل مرة ثانية في نفس اليوم لنفس الاستثمار
        $duplicateResponse = $this->post(route('investments.collect_return', $investment->id), [
            'amount' => 10000.00,
            'return_date' => '2026-04-01',
            'notes' => 'محاولة تحصيل مكرر بنفس التاريخ',
        ]);

        $duplicateResponse->assertSessionHasErrors(['error']);
    }

    public function test_investment_can_be_updated_and_deleted(): void
    {
        $investment = Investment::create([
            'title' => 'أصل استثماري قابل للتعديل',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 100000.00,
            'current_value' => 100000.00,
            'annual_return_rate' => 10.00,
            'start_date' => '2026-02-01',
        ]);

        $updateResponse = $this->put(route('investments.update', $investment->id), [
            'title' => 'أصل استثماري معدل',
            'type' => 'treasury_bills',
            'bank_id' => $this->bank->id,
            'annual_return_rate' => 14.50,
            'maturity_date' => '2027-02-01',
        ]);
        $updateResponse->assertRedirect(route('investments.index'));
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('investments', [
            'id' => $investment->id,
            'title' => 'أصل استثماري معدل',
            'annual_return_rate' => 14.50,
        ]);

        $deleteResponse = $this->delete(route('investments.destroy', $investment->id));
        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('investments', ['id' => $investment->id]);
    }

    public function test_investment_deletion_reverses_all_linked_journal_entries(): void
    {
        // 1. إنشاء استثمار وتوليد قيد الربط
        $storeResponse = $this->post(route('investments.store'), [
            'title' => 'وديعة قابلة للعكس',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 200000.00,
            'current_value' => 200000.00,
            'annual_return_rate' => 12.00,
            'start_date' => '2026-03-01',
        ]);
        $storeResponse->assertRedirect();

        $investment = Investment::where('title', 'وديعة قابلة للعكس')->firstOrFail();

        // 2. تحصيل عائد استثماري وتوليد قيد الإيراد
        $returnResponse = $this->post(route('investments.collect_return', $investment->id), [
            'amount' => 12000.00,
            'return_date' => '2026-06-01',
            'notes' => 'تحصيل عائد نصف سنوي',
        ]);
        $returnResponse->assertRedirect();

        // التأكد من وجود قيدين بحالة posted
        $entries = JournalEntry::where('reference_type', 'App\Models\Investment')
            ->where('reference_id', $investment->id)
            ->get();
        $this->assertCount(2, $entries);
        foreach ($entries as $entry) {
            $this->assertEquals('posted', $entry->status);
            $this->assertNull($entry->reversed_by_id);
        }

        // 3. حذف الاستثمار
        $deleteResponse = $this->delete(route('investments.destroy', $investment->id));
        $deleteResponse->assertRedirect(route('investments.index'));
        $deleteResponse->assertSessionHas('success');

        // التحقق من حذف الاستثمار
        $this->assertDatabaseMissing('investments', ['id' => $investment->id]);

        // التحقق من عكس كلا القيدين
        foreach ($entries as $entry) {
            $refreshed = $entry->fresh();
            $this->assertEquals('reversed', $refreshed->status);
            $this->assertNotNull($refreshed->reversed_by_id);

            // التحقق من وجود القيد العكسي
            $reversingEntry = JournalEntry::find($refreshed->reversed_by_id);
            $this->assertNotNull($reversingEntry);
            $this->assertEquals(JournalEntry::class, $reversingEntry->reference_type);
            $this->assertEquals($refreshed->id, $reversingEntry->reference_id);
        }
    }

    public function test_investment_deletion_blocked_if_period_is_closed(): void
    {
        $closedPeriod = FinancialPeriod::create([
            'year' => 2024,
            'starts_at' => '2024-01-01',
            'ends_at' => '2024-12-31',
            'status' => 'closed',
        ]);

        $investment = Investment::create([
            'title' => 'استثمار في فترة مقفلة',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 50000.00,
            'current_value' => 50000.00,
            'annual_return_rate' => 10.00,
            'start_date' => '2024-05-01',
        ]);

        $response = $this->delete(route('investments.destroy', $investment->id));
        $response->assertSessionHasErrors(['date']);
        $this->assertDatabaseHas('investments', ['id' => $investment->id]);
    }

    public function test_inv_01_investment_creation_blocked_if_period_is_closed(): void
    {
        FinancialPeriod::create([
            'year' => 2023,
            'starts_at' => '2023-01-01',
            'ends_at' => '2023-12-31',
            'status' => 'closed',
        ]);

        $response = $this->post(route('investments.store'), [
            'title' => 'شهادة استثمار مغلقة',
            'type' => 'certificate',
            'bank_id' => $this->bank->id,
            'capital' => 100000,
            'current_value' => 100000,
            'annual_return_rate' => 12.5,
            'start_date' => '2023-06-01',
        ]);

        $response->assertSessionHasErrors(['date']);
        $this->assertDatabaseMissing('investments', ['title' => 'شهادة استثمار مغلقة']);
    }

    public function test_inv_01_investment_return_collection_blocked_if_period_is_closed(): void
    {
        $investment = Investment::create([
            'title' => 'وديعة جارية',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 50000.00,
            'current_value' => 50000.00,
            'annual_return_rate' => 10.00,
            'start_date' => '2026-01-01',
        ]);

        FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'closed',
        ]);

        $response = $this->post(route('investments.collect_return', $investment->id), [
            'amount' => 5000,
            'return_date' => '2025-06-01',
            'notes' => 'عائد في فترة مغلقة',
        ]);

        $response->assertSessionHasErrors(['date']);
        $this->assertEquals(50000.00, (float) $investment->fresh()->current_value);
    }

    public function test_inv02_show_route_does_not_exist(): void
    {
        $this->actingAs($this->user);
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('investments.show'));
    }

    public function test_inv03_investment_routes_enforce_authorization_gates(): void
    {
        $viewer = $this->createUserWithPermissions(['investments.view']);
        $manager = $this->createUserWithPermissions(['investments.manage']);
        $unauthorized = User::factory()->create();

        // 1. Unauthorized user cannot access index or create
        $this->actingAs($unauthorized)->get(route('investments.index'))->assertForbidden();
        $this->actingAs($unauthorized)->get(route('investments.create'))->assertForbidden();

        // 2. Viewer can view index, but cannot access create or store
        $this->actingAs($viewer)->get(route('investments.index'))->assertOk();
        $this->actingAs($viewer)->get(route('investments.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('investments.store'), [])->assertForbidden();

        // 3. Manager can access create
        $this->actingAs($manager)->get(route('investments.create'))->assertOk();
    }

    private function createUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = \App\Models\Role::create([
            'name' => 'role_' . uniqid(),
            'display_name' => 'Custom Role',
        ]);

        $permissionIds = [];
        foreach ($permissions as $permName) {
            $permission = \App\Models\Permission::firstOrCreate(
                ['name' => $permName],
                ['display_name' => $permName, 'group' => 'financial']
            );
            $permissionIds[] = $permission->id;
        }

        $role->permissions()->sync($permissionIds);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_inv05_investment_account_resolves_via_fund_account_without_silent_first_or_create(): void
    {
        $account = fund_account('investments_asset', '1201');
        $this->assertInstanceOf(Account::class, $account);
        $this->assertEquals('1201', $account->code);
    }

    public function test_inv06_creating_investment_generates_payment_voucher(): void
    {
        $response = $this->post(route('investments.store'), [
            'title' => 'شهادات استثمار مع سند صرف',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 300000.00,
            'current_value' => 300000.00,
            'annual_return_rate' => 15.00,
            'start_date' => '2026-02-15',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $investment = Investment::where('title', 'شهادات استثمار مع سند صرف')->firstOrFail();

        // التحقق من إنشاء سند صرف رسمي مرتبط
        $voucher = \App\Models\Voucher::where('type', 'payment')
            ->where('amount', 300000.00)
            ->first();

        $this->assertNotNull($voucher);
        $this->assertNotNull($voucher->journal_entry_id);
    }

    public function test_inv06_updating_bank_on_posted_investment_is_rejected(): void
    {
        $storeResponse = $this->post(route('investments.store'), [
            'title' => 'استثمار محمي من تغيير البنك',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 150000.00,
            'current_value' => 150000.00,
            'annual_return_rate' => 12.00,
            'start_date' => '2026-03-01',
        ]);
        $storeResponse->assertRedirect();

        $investment = Investment::where('title', 'استثمار محمي من تغيير البنك')->firstOrFail();

        $otherBank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'فرع التحرير',
            'account_type' => 'استثماري',
            'account_number' => 'ACC-MISR-2002',
            'iban' => 'EG00MISR2002',
            'current_balance' => 5000000.00,
        ]);

        // محاولة تغيير البنك لاستثمار مرحل
        $response = $this->put(route('investments.update', $investment->id), [
            'title' => 'استثمار محمي من تغيير البنك',
            'type' => 'bank_deposit',
            'bank_id' => $otherBank->id,
            'annual_return_rate' => 12.00,
        ]);

        $response->assertSessionHasErrors(['bank_id']);
        $this->assertEquals($this->bank->id, $investment->fresh()->bank_id);
    }

    public function test_inv07_collecting_return_on_start_date_is_allowed(): void
    {
        $storeResponse = $this->post(route('investments.store'), [
            'title' => 'استثمار مع عائد فوري في نفس اليوم',
            'type' => 'bank_deposit',
            'bank_id' => $this->bank->id,
            'capital' => 400000.00,
            'current_value' => 400000.00,
            'annual_return_rate' => 18.00,
            'start_date' => '2026-05-01',
        ]);
        $storeResponse->assertRedirect();

        $investment = Investment::where('title', 'استثمار مع عائد فوري في نفس اليوم')->firstOrFail();

        // تحصيل عائد مشروع في نفس تاريخ البداية
        $response = $this->post(route('investments.collect_return', $investment->id), [
            'amount' => 5000.00,
            'return_date' => '2026-05-01',
            'notes' => 'عائد فوري عند الربط',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals(405000.00, (float) $investment->fresh()->current_value);

        // التحقق من إنشاء سند قبض رسمي
        $receiptVoucher = \App\Models\Voucher::where('type', 'receipt')
            ->where('amount', 5000.00)
            ->first();
        $this->assertNotNull($receiptVoucher);
        $this->assertNotNull($receiptVoucher->journal_entry_id);

        // محاولة تحصيل عائد مكرر ثانٍ في نفس اليوم تُرفض
        $duplicateResponse = $this->post(route('investments.collect_return', $investment->id), [
            'amount' => 5000.00,
            'return_date' => '2026-05-01',
            'notes' => 'محاولة عائد مكرر حقيقي',
        ]);
        $duplicateResponse->assertSessionHasErrors(['error']);
    }
}

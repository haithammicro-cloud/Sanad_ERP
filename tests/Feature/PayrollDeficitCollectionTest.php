<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PayrollDeficitCollectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->user->roles()->attach($role->id);

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1205'], ['name' => 'عجز استقطاعات رواتب', 'type' => 'asset', 'is_active' => true]);
    }

    public function test_unauthorized_user_cannot_access_collection_pages(): void
    {
        $unauth = User::factory()->create();

        $this->actingAs($unauth)->get(route('payroll_reconciliation.collections.index'))->assertForbidden();
        $this->actingAs($unauth)->get(route('payroll_reconciliation.collections.create'))->assertForbidden();
        $this->actingAs($unauth)->post(route('payroll_reconciliation.collections.store'), [])->assertForbidden();
    }

    public function test_authorized_user_can_view_collections_index_and_create_page(): void
    {
        $responseIndex = $this->actingAs($this->user)->get(route('payroll_reconciliation.collections.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee('تحصيل وتسوية عجز استقطاعات الرواتب');

        $responseCreate = $this->actingAs($this->user)->get(route('payroll_reconciliation.collections.create'));
        $responseCreate->assertOk();
        $responseCreate->assertSee('تسجيل سند قبض تحصيل عجز رواتب');
    }

    public function test_store_collection_generates_receipt_voucher_and_balanced_journal_entry(): void
    {
        $member = Member::create([
            'national_id' => '29501011234599',
            'name' => 'عضو مسدد عجز الرواتب',
            'birth_date' => '1995-01-01',
            'basic_salary' => 6000,
        ]);

        $response = $this->actingAs($this->user)->post(route('payroll_reconciliation.collections.store'), [
            'payer_type' => 'member',
            'payer_name' => $member->name,
            'member_id' => $member->id,
            'amount' => '450.00',
            'payment_method' => 'cash',
            'collection_date' => '2026-09-20',
            'receipt_number' => 'RCP-CASH-1205',
            'notes' => 'سداد نقدي لعجز استقطاع اشتراك شهر أغسطس',
        ]);

        $response->assertRedirect(route('payroll_reconciliation.collections.index'));
        $response->assertSessionHas('success');

        // 1. التحقق من إنشاء سند القبض
        $voucher = Voucher::where('type', 'receipt')->where('amount', 450.00)->first();
        $this->assertNotNull($voucher, 'Receipt voucher must be created');
        $this->assertEquals($member->id, $voucher->member_id);
        $this->assertEquals('2026-09-20', $voucher->voucher_date->format('Y-m-d'));
        $this->assertStringContainsString('تحصيل وتوريد سداد عجز', $voucher->notes);

        // 2. التحقق من إنشاء قيد محاسبي مزدوج ومتزن
        $entry = JournalEntry::find($voucher->journal_entry_id);
        $this->assertNotNull($entry, 'Journal entry must be linked to voucher');
        $this->assertEquals('2026-09-20', $entry->date->format('Y-m-d'));
        $this->assertEquals(450.00, (float) $entry->lines()->sum('debit'));
        $this->assertEquals(450.00, (float) $entry->lines()->sum('credit'));

        // الطرف المدين: حساب 1101 (البنك/الخزينة زاد)
        $acc1101 = Account::where('code', '1101')->first();
        $this->assertEquals(450.00, (float) $entry->lines()->where('account_id', $acc1101->id)->value('debit'));

        // الطرف الدائن: حساب 1205 (عجز الاستقطاعات انخفض)
        $acc1205 = Account::where('code', '1205')->first();
        $this->assertEquals(450.00, (float) $entry->lines()->where('account_id', $acc1205->id)->value('credit'));

        // 3. التحقق من توثيق سجل التدقيق الجنائي
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'payroll_deficit_collection_created',
            'route_name' => 'payroll_reconciliation.collections.store',
            'auditable_id' => $voucher->id,
        ]);

        // 4. فحص السلامة الجنائية
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_collection_fails_when_period_is_closed(): void
    {
        FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'closed',
            'closed_at' => now(),
            'closed_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->post(route('payroll_reconciliation.collections.store'), [
            'payer_type' => 'employer',
            'payer_name' => 'الهيئة العامة للطرق والكباري',
            'amount' => '1200.00',
            'payment_method' => 'bank_transfer',
            'collection_date' => '2025-12-20',
            'notes' => 'محاولة تحصيل عجز في سنة مقفلة',
        ]);

        $response->assertSessionHasErrors('date');
    }
}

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

class PayrollVarianceRefundTest extends TestCase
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
        Account::firstOrCreate(['code' => '2205'], ['name' => 'أمانات وزيادات رواتب', 'type' => 'liability', 'is_active' => true]);
    }

    public function test_unauthorized_user_cannot_access_refund_pages(): void
    {
        $unauth = User::factory()->create();

        $this->actingAs($unauth)->get(route('payroll_reconciliation.refunds.index'))->assertForbidden();
        $this->actingAs($unauth)->get(route('payroll_reconciliation.refunds.create'))->assertForbidden();
        $this->actingAs($unauth)->post(route('payroll_reconciliation.refunds.store'), [])->assertForbidden();
    }

    public function test_authorized_user_can_view_refunds_index_and_create_page(): void
    {
        $responseIndex = $this->actingAs($this->user)->get(route('payroll_reconciliation.refunds.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee('استرداد وصرف الأمانات وزيادات الرواتب');

        $responseCreate = $this->actingAs($this->user)->get(route('payroll_reconciliation.refunds.create'));
        $responseCreate->assertOk();
        $responseCreate->assertSee('إصدار سند صرف استرداد أمانات وزيادات');
    }

    public function test_store_refund_generates_payment_voucher_and_balanced_journal_entry(): void
    {
        $member = Member::create([
            'national_id' => '29501011234588',
            'name' => 'مستفيد استرداد الأمانات',
            'birth_date' => '1995-01-01',
            'basic_salary' => 6000,
        ]);

        $response = $this->actingAs($this->user)->post(route('payroll_reconciliation.refunds.store'), [
            'beneficiary_type' => 'member',
            'beneficiary_name' => $member->name,
            'member_id' => $member->id,
            'amount' => '750.50',
            'payment_method' => 'bank_transfer',
            'refund_date' => '2026-09-15',
            'notes' => 'رد مبالغ مخصومة بالزيادة في كشف مرتبات سبتمبر',
        ]);

        $response->assertRedirect(route('payroll_reconciliation.refunds.index'));
        $response->assertSessionHas('success');

        // 1. التحقق من إنشاء سند الصرف
        $voucher = Voucher::where('type', 'payment')->where('amount', 750.50)->first();
        $this->assertNotNull($voucher, 'Payment voucher must be created');
        $this->assertEquals($member->id, $voucher->member_id);
        $this->assertEquals('2026-09-15', $voucher->voucher_date->format('Y-m-d'));
        $this->assertStringContainsString('استرداد مبالغ أمانات', $voucher->notes);

        // 2. التحقق من إنشاء قيد محاسبي مزدوج ومتزن
        $entry = JournalEntry::find($voucher->journal_entry_id);
        $this->assertNotNull($entry, 'Journal entry must be linked to voucher');
        $this->assertEquals('2026-09-15', $entry->date->format('Y-m-d'));
        $this->assertEquals(750.50, (float) $entry->lines()->sum('debit'));
        $this->assertEquals(750.50, (float) $entry->lines()->sum('credit'));

        // الطرف المدين: حساب 2205
        $acc2205 = Account::where('code', '2205')->first();
        $this->assertEquals(750.50, (float) $entry->lines()->where('account_id', $acc2205->id)->value('debit'));

        // الطرف الدائن: حساب 1101
        $acc1101 = Account::where('code', '1101')->first();
        $this->assertEquals(750.50, (float) $entry->lines()->where('account_id', $acc1101->id)->value('credit'));

        // 3. التحقق من توثيق سجل التدقيق الجنائي
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'payroll_surplus_refund_created',
            'route_name' => 'payroll_reconciliation.refunds.store',
            'auditable_id' => $voucher->id,
        ]);

        // 4. فحص السلامة الجنائية
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_refund_fails_when_period_is_closed(): void
    {
        FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'closed',
            'closed_at' => now(),
            'closed_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->post(route('payroll_reconciliation.refunds.store'), [
            'beneficiary_type' => 'non_member',
            'beneficiary_name' => 'جهة خارجية',
            'amount' => '300.00',
            'payment_method' => 'cash',
            'refund_date' => '2025-12-15',
            'notes' => 'محاولة صرف في شهر مغلق',
        ]);

        $response->assertSessionHasErrors('date');
    }
}

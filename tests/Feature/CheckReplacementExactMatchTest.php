<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckReplacementExactMatchTest extends TestCase
{
    use RefreshDatabase;

    protected User $officer;
    protected User $creator;
    protected Bank $bank;
    protected Checkbook $checkbook;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'check_manager'], ['display_name' => 'Check Manager']);
        $perms = ['checks.issue', 'checks.cancel', 'checks.view', 'checks.replace'];
        foreach ($perms as $p) {
            $perm = Permission::firstOrCreate(['name' => $p], ['display_name' => $p]);
            $role->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $this->creator = User::factory()->create();
        $this->officer = User::factory()->create();
        $this->officer->roles()->attach($role->id);

        $this->bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-CHK-02',
            'iban' => 'EG02020202',
            'current_balance' => 500000,
        ]);

        $this->checkbook = Checkbook::create([
            'bank_id' => $this->bank->id,
            'bank_name' => $this->bank->name,
            'book_number' => 'BK-CHK-02',
            'start_check_number' => '1',
            'end_check_number' => '200',
            'total_checks' => 200,
            'status' => 'active',
        ]);
    }

    public function test_chk02_replacing_check_12_does_not_alter_voucher_with_check_112(): void
    {
        $this->actingAs($this->officer);

        $check12 = Check::create([
            'bank_id' => $this->bank->id,
            'checkbook_id' => $this->checkbook->id,
            'check_number' => '12',
            'amount' => 5000,
            'status' => 'used',
            'created_by' => $this->creator->id,
        ]);

        $checkReplacement = Check::create([
            'bank_id' => $this->bank->id,
            'checkbook_id' => $this->checkbook->id,
            'check_number' => '999',
            'amount' => null,
            'status' => 'available',
        ]);

        $voucherA = Voucher::create([
            'voucher_number' => 'PV-0012',
            'type' => 'payment',
            'amount' => 5000,
            'payment_method' => 'cheque',
            'notes' => 'سند صرف شيك رقم 12 للمستفيد',
            'voucher_date' => '2026-06-01',
        ]);

        $voucherB = Voucher::create([
            'voucher_number' => 'PV-0112',
            'type' => 'payment',
            'amount' => 8000,
            'payment_method' => 'cheque',
            'notes' => 'سند صرف شيك رقم 112 للمستفيد الآخر',
            'voucher_date' => '2026-06-01',
        ]);

        $response = $this->post(route('checks.replace', $check12), [
            'cancellation_reason' => 'تلف الشيك الأصلي',
            'replacement_check_id' => $checkReplacement->id,
        ]);

        $response->assertRedirect();

        $voucherA->refresh();
        $voucherB->refresh();

        // Voucher A should be replaced with 999
        $this->assertStringContainsString('999', $voucherA->notes);
        $this->assertStringContainsString('بدل الشيك الملغي 12', $voucherA->notes);

        // Voucher B must remain UNTOUCHED with 112
        $this->assertEquals('سند صرف شيك رقم 112 للمستفيد الآخر', $voucherB->notes);
    }
}

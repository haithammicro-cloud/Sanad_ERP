<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Account::create(['code' => '1101', 'name' => 'البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '1102', 'name' => 'الخزينة', 'type' => 'asset', 'is_active' => true]);
    }

    public function test_checks_index_displays_list_and_stats(): void
    {
        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '123456789',
            'iban' => 'EG123456789012345678901234567',
            'current_balance' => 500000,
        ]);

        $checkbook = Checkbook::create([
            'bank_name' => 'بنك مصر',
            'bank_id' => $bank->id,
            'book_number' => 'BK-100',
            'start_check_number' => '1001',
            'end_check_number' => '1025',
            'total_checks' => 25,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '1001',
            'status' => 'available',
            'amount' => 0,
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '1002',
            'status' => 'issued',
            'beneficiary_name' => 'أحمد محمود',
            'national_id' => '29001011111111',
            'amount' => 5000,
            'writing_date' => '2026-10-10',
        ]);

        $response = $this->get(route('checks.index'));
        $response->assertOk();
        $response->assertSee('سجل وحركة الشيكات المصرفية');
        $response->assertSee('1001');
        $response->assertSee('1002');
        $response->assertSee('أحمد محمود');
        $response->assertSee('5,000.00');
    }

    public function test_banks_index_displays_checkbooks_and_statements_tabs(): void
    {
        $bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'مدينة نصر',
            'account_type' => 'توفير',
            'account_number' => '987654321',
            'iban' => 'EG987654321012345678901234567',
            'current_balance' => 1000000,
        ]);

        Checkbook::create([
            'bank_name' => 'البنك الأهلي المصري',
            'bank_id' => $bank->id,
            'book_number' => 'BK-200',
            'start_check_number' => '2001',
            'end_check_number' => '2050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        $response = $this->get(route('banks.index'));
        $response->assertOk();
        $response->assertSee('دفاتر الشيكات وحركتها');
        $response->assertSee('كشوف الحسابات البنكية والتسويات');
        $response->assertSee('BK-200');
        $response->assertSee(route('checks.index'));
        $response->assertSee(route('bank_reconciliations.index'));
    }

    public function test_reports_index_displays_statutory_records_in_table_format(): void
    {
        $response = $this->get(route('reports.index'));
        $response->assertOk();
        $response->assertSee('سجلات الصندوق العشرة الإلزامية (المادة 23 من اللائحة التنفيذية - قرار 548 لسنة 1994)');
        $response->assertSee('سجل العضوية');
        $response->assertSee('سجل محاضر المجلس والجمعية');
        $response->assertSee('سجل الأموال المملوكة والاستثمارات');
        $response->assertSee('سجل قروض الأعضاء');
        $response->assertSee('members');
        $response->assertSee('loans');
    }

    /**
     * CHK-01: حظر تغيير حالة الشيك إلى cancelled أو available عبر مسار التتبع
     */
    public function test_chk01_update_tracking_rejects_cancelled_and_available(): void
    {
        $user = User::factory()->create();
        $perm = \App\Models\Permission::firstOrCreate(['name' => 'checks.issue'], ['group' => 'banking', 'display_name' => 'إصدار الشيكات']);
        $role = \App\Models\Role::firstOrCreate(['name' => 'teller_role'], ['display_name' => 'صراف']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '112233',
            'iban' => 'EG112233',
            'current_balance' => 100000,
        ]);

        $checkbook = Checkbook::create([
            'bank_name' => 'بنك مصر',
            'bank_id' => $bank->id,
            'book_number' => 'BK-CHK01',
            'start_check_number' => '3001',
            'end_check_number' => '3025',
            'total_checks' => 25,
            'status' => 'active',
        ]);

        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '3001',
            'status' => 'issued',
            'amount' => 1000,
            'writing_date' => '2026-10-10',
        ]);

        // 1. محاولة ضبط status=cancelled عبر مسار التتبع -> 422
        $resCancelled = $this->actingAs($user)->post(route('checks.tracking', $check), [
            'status' => 'cancelled',
        ]);
        $resCancelled->assertSessionHasErrors(['status']);

        // 2. محاولة ضبط status=available عبر مسار التتبع -> 422
        $resAvailable = $this->actingAs($user)->post(route('checks.tracking', $check), [
            'status' => 'available',
        ]);
        $resAvailable->assertSessionHasErrors(['status']);

        // 3. مسار تتبع شرعي: تسليم الشيك -> handed_over
        $resDelivery = $this->actingAs($user)->post(route('checks.tracking', $check), [
            'delivery_date' => '2026-10-11',
        ]);
        $resDelivery->assertRedirect();
        $check->refresh();
        $this->assertSame('handed_over', $check->status);

        // 4. مطابقة كشف الحساب البنكي (المرحلة 4) ثم صرف الشيك بنكياً -> cashed
        $check->update(['status' => 'bank_reviewed']);
        $resCashing = $this->actingAs($user)->post(route('checks.tracking', $check), [
            'cashing_date' => '2026-10-12',
        ]);
        $resCashing->assertRedirect();
        $check->refresh();
        $this->assertSame('cashed', $check->status);

        // 5. محاولة التلاعب بشيك منصرف بالفعل -> مرفوض
        $resTamper = $this->actingAs($user)->post(route('checks.tracking', $check), [
            'delivery_date' => '2026-10-13',
        ]);
        $resTamper->assertRedirect();
        $resTamper->assertSessionHas('error', 'لا يمكن تعديل أو تغيير حالة شيك تم تحصيله وصرفه بنكياً.');
    }
}

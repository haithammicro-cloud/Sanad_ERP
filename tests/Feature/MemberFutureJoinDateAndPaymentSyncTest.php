<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ClaimPayment;
use App\Models\FinancialPeriod;
use App\Models\Member;
use App\Models\MembershipClaim;
use App\Models\MemberSalary;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberFutureJoinDateAndPaymentSyncTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        FinancialPeriod::firstOrCreate(
            ['year' => (int) date('Y')],
            ['starts_at' => date('Y').'-01-01', 'ends_at' => date('Y').'-12-31', 'status' => 'open']
        );
    }

    public function test_can_create_member_with_future_join_date(): void
    {
        $futureDate = now()->addMonths(3)->format('Y-m-d');

        $response = $this->actingAs($this->admin)->post(route('members.store'), [
            'national_id' => '29001011234567',
            'name' => 'عضو باشتراك مستقبلي',
            'basic_salary' => 4500.00,
            'hiring_date' => '2020-01-01',
            'join_date' => $futureDate,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('members.index'));

        $member = Member::where('national_id', '29001011234567')->first();
        $this->assertNotNull($member);
        $this->assertEquals($futureDate, $member->join_date->format('Y-m-d'));
    }

    public function test_can_create_claim_with_future_join_date(): void
    {
        $futureDate = now()->addMonths(2)->format('Y-m-d');

        $response = $this->actingAs($this->admin)->post(route('members.store_claim'), [
            'national_id' => '29202021234567',
            'name' => 'متقدم بمطالبة مستقبلية',
            'basic_salary' => 3800.00,
            'hiring_date' => '2019-05-01',
            'join_date' => $futureDate,
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['claim_id', 'claim_number', 'total_fee']);

        $claim = MembershipClaim::where('national_id', '29202021234567')->first();
        $this->assertNotNull($claim);
        $this->assertEquals($futureDate, $claim->join_date ? substr($claim->join_date, 0, 10) : '');
    }

    public function test_paying_joining_fee_syncs_member_join_date_to_actual_payment_date(): void
    {
        $futureJoinDate = now()->addMonths(2)->format('Y-m-d');

        $member = Member::create([
            'national_id' => '29303031234567',
            'name' => 'عضو لمزامنة تاريخ السداد',
            'basic_salary' => 4000.00,
            'hiring_date' => '2021-01-01',
            'join_date' => $futureJoinDate,
            'birth_date' => '1993-03-03',
            'retirement_date' => '2053-03-03',
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 4000.00,
            'effective_from' => $futureJoinDate,
            'reason' => 'أجر الانضمام للصندوق',
        ]);

        $actualPaymentDate = now()->format('Y-m-d');

        $payResponse = $this->actingAs($this->admin)->post(route('members.pay_joining_fee', $member->id), [
            'amount' => 1500.00,
            'payment_date' => $actualPaymentDate,
            'receipt_number' => 'REC-SYNC-TEST-99',
            'bank_name' => 'الخزينة الرئيسية',
            'sync_join_date' => '1',
            'notes' => 'سداد فعلي مع مزامنة تاريخ الانضمام',
        ]);

        $payResponse->assertSessionHasNoErrors();
        $payResponse->assertRedirect();

        $member->refresh();
        // تم تحديث تاريخ الانضمام ليطابق تاريخ السداد الفعلي
        $this->assertEquals($actualPaymentDate, $member->join_date->format('Y-m-d'));

        // تم تحديث سريان راتب الانضمام أيضاً
        $salary = MemberSalary::where('member_id', $member->id)->where('reason', 'like', '%الانضمام%')->first();
        $this->assertNotNull($salary);
        $this->assertEquals($actualPaymentDate, $salary->effective_from->format('Y-m-d'));
    }

    public function test_paying_joining_fee_without_sync_keeps_original_join_date(): void
    {
        $futureJoinDate = now()->addMonths(2)->format('Y-m-d');

        $member = Member::create([
            'national_id' => '29606061234567',
            'name' => 'عضو بدون مزامنة تاريخ السداد',
            'basic_salary' => 4000.00,
            'hiring_date' => '2021-01-01',
            'join_date' => $futureJoinDate,
            'birth_date' => '1996-06-06',
            'retirement_date' => '2056-06-06',
        ]);

        $actualPaymentDate = now()->format('Y-m-d');

        $payResponse = $this->actingAs($this->admin)->post(route('members.pay_joining_fee', $member->id), [
            'amount' => 1500.00,
            'payment_date' => $actualPaymentDate,
            'receipt_number' => 'REC-NO-SYNC-TEST-1',
            'bank_name' => 'الخزينة الرئيسية',
            'sync_join_date' => '0',
            'notes' => 'سداد بدون تعديل تاريخ الانضمام',
        ]);

        $payResponse->assertSessionHasNoErrors();
        $member->refresh();
        $this->assertEquals($futureJoinDate, $member->join_date->format('Y-m-d'));
    }

    public function test_edit_view_shows_actual_payment_date_and_update_syncs_salary(): void
    {
        $actualPaymentDate = '2026-11-05';
        $member = Member::create([
            'national_id' => '29404041234567',
            'name' => 'عضو لاختبار شاشة التعديل',
            'basic_salary' => 5000.00,
            'hiring_date' => '2020-01-01',
            'join_date' => '2026-12-01', // تاريخ مستقبلي
            'birth_date' => '1994-04-04',
            'retirement_date' => '2054-04-04',
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 5000.00,
            'effective_from' => '2026-12-01',
            'reason' => 'أجر الانضمام للصندوق',
        ]);

        // تسجيل سند قبض لرسوم الانضمام
        Voucher::create([
            'voucher_number' => 'REC-2026-999',
            'type' => 'receipt',
            'amount' => 2000.00,
            'member_id' => $member->id,
            'voucher_date' => $actualPaymentDate,
            'notes' => 'تحصيل رسوم انضمام للعضو',
        ]);

        // 1. فحص شاشة التعديل
        $editResponse = $this->actingAs($this->admin)->get(route('members.edit', $member->id));
        $editResponse->assertOk();
        $editResponse->assertSee($actualPaymentDate);
        $editResponse->assertSee('مطابقة تاريخ الانضمام');

        // 2. تحديث تاريخ الانضمام ليتطابق مع تاريخ السداد
        $updateResponse = $this->actingAs($this->admin)->put(route('members.update', $member->id), [
            'national_id' => '29404041234567',
            'name' => 'عضو لاختبار شاشة التعديل',
            'hiring_date' => '2020-01-01',
            'join_date' => $actualPaymentDate,
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $member->refresh();
        $this->assertEquals($actualPaymentDate, $member->join_date->format('Y-m-d'));

        // فحص سريان الراتب
        $salary = MemberSalary::where('member_id', $member->id)->where('reason', 'like', '%الانضمام%')->first();
        $this->assertEquals($actualPaymentDate, $salary->effective_from->format('Y-m-d'));
    }
}

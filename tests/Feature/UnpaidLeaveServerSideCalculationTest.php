<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberUnpaidLeave;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnpaidLeaveServerSideCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']);
        $this->admin->roles()->attach($role->id);
        $this->actingAs($this->admin);

        $this->member = Member::create([
            'employee_id' => 'EMP-UL-TEST',
            'name' => 'عضو فحص حسابات الإجازة بدون مرتب',
            'national_id' => '28001011234567',
            'birth_date' => '1980-01-01',
            'hiring_date' => '2005-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 6000.00,
            'status' => 'active',
        ]);
    }

    public function test_hrm06_tampered_periods_subtotal_is_ignored_and_recalculated_server_side(): void
    {
        // راتب 6000 بنسبة 13% = 780 ج.م شهرياً
        // 6 شهور = 4680 ج.م
        // العميل يرسل subtotal مزور = 100.00 و monthly_amount مزور = 10.00
        $tamperedPeriods = [
            [
                'period_index' => 1,
                'start_date' => '2026-01-01',
                'end_date' => '2026-06-30',
                'months_count' => 6,
                'basic_salary' => 6000.00,
                'contribution_percentage' => 13.00,
                'monthly_amount' => 10.00, // مزور
                'subtotal' => 100.00, // مزور
            ],
        ];

        $response = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'periods_breakdown' => $tamperedPeriods,
            'has_delay_penalty' => '0',
            'has_investment_return' => '0',
        ]);

        $response->assertRedirect();

        $leave = MemberUnpaidLeave::latest('id')->first();
        $this->assertNotNull($leave);

        // الخادم يجب أن يرفض قيمة العميل المزورة (100.00) ويحتسب القيمة الحقيقية (4680.00)
        $this->assertEquals(4680.00, (float) $leave->base_amount);
        $this->assertEquals(4680.00, (float) $leave->total_required_amount);

        // التحقق من أن مصفوفة الفترات المحفوظة تم تصحيح مبالغها خادمياً
        $savedPeriods = $leave->periods_breakdown;
        $this->assertEquals(780.00, (float) $savedPeriods[0]['monthly_amount']);
        $this->assertEquals(4680.00, (float) $savedPeriods[0]['subtotal']);
    }

    public function test_hrm07_record_payment_generates_sequential_voucher_numbers_via_sequence_service(): void
    {
        \App\Models\Account::firstOrCreate(['code' => '1102'], ['name' => 'الخزينة', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        \App\Models\FinancialPeriod::firstOrCreate(
            ['year' => 2026],
            ['starts_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'status' => 'open']
        );

        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'UL-2026-0099',
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'months_count' => 6,
            'basic_salary' => 6000.00,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 780.00,
            'base_amount' => 4680.00,
            'total_required_amount' => 4680.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 4680.00,
            'payment_status' => 'unpaid',
            'status' => 'approved',
        ]);

        $res1 = $this->post(route('unpaid_leaves.payments.store', $leave->id), [
            'amount' => 1000.00,
            'payment_date' => '2026-02-01',
            'payment_method' => 'cash',
        ]);
        $res1->assertRedirect();

        $res2 = $this->post(route('unpaid_leaves.payments.store', $leave->id), [
            'amount' => 1000.00,
            'payment_date' => '2026-02-05',
            'payment_method' => 'cash',
        ]);
        $res2->assertRedirect();

        $vouchers = \App\Models\Voucher::where('member_id', $this->member->id)->orderBy('id')->get();
        $this->assertCount(2, $vouchers);

        $this->assertNotEquals($vouchers[0]->voucher_number, $vouchers[1]->voucher_number);
        $this->assertStringNotContainsString('rand', $vouchers[0]->voucher_number);
        $this->assertMatchesRegularExpression('/^[A-Z]+-\d+-\d+$/', $vouchers[0]->voucher_number);
        $this->assertMatchesRegularExpression('/^[A-Z]+-\d+-\d+$/', $vouchers[1]->voucher_number);
    }
}

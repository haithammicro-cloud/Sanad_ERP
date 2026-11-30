<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberUnpaidLeave;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitUnpaidLeaveSettlementTest extends TestCase
{
    use RefreshDatabase;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::create([
            'membership_number' => 'MEM-7701',
            'national_id' => '27501011234567',
            'name' => 'عضو اختبار تسوية متأخرات الإجازة',
            'birth_date' => '1966-09-01',
            'join_date' => '1996-01-01',
            'basic_salary' => 5000,
            'status' => 'active',
        ]);
    }

    public function test_benefit_calculation_automatically_factors_unpaid_leaves_dues_and_delay_interest(): void
    {
        // 1. تسجيل إجازة بدون مرتب مستحقة السداد بمبلغ 3,000 ج.م
        MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2026-99',
            'leave_type' => 'إجازة تعاقد خارجي',
            'start_date' => '2024-01-01',
            'end_date' => '2024-06-30',
            'months_count' => 6,
            'basic_salary' => 5000,
            'contribution_percentage' => 10.0,
            'monthly_subscription_amount' => 500,
            'total_required_amount' => 3000,
            'paid_amount' => 0,
            'remaining_amount' => 3000,
            'payment_status' => 'unpaid',
        ]);

        $service = app(BenefitCalculationService::class);
        $settlementDate = Carbon::parse('2026-09-01');

        $calculation = $service->calculateForMember($this->member, $settlementDate, 'retirement');
        $result = $calculation['result'];

        // التحقق من استنتاج أصل متأخرات الإجازة بدون مرتب
        $this->assertEquals(3000.0, (float) $result['unpaid_secondment_principal']);

        // التحقق من احتساب عائد التأخير اللائحي (12.5% = 375 ج.م)
        $this->assertEquals(375.0, (float) $result['unpaid_secondment_interest']);
        $this->assertEquals(3375.0, (float) $result['secondment_deductions']);

        // التحقق من خصم المبلغ من صافي الميزة المستحقة
        $this->assertEquals(
            round($result['final_benefit'] - 3375.0, 2),
            round($result['net_benefit'], 2)
        );
    }
}

<?php

namespace Tests\Feature;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitFractionDeductionToggleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createSuperAdmin();
        $this->unauthorizedUser = User::factory()->create();
    }

    private function createMember(array $attributes = []): Member
    {
        return Member::create(array_merge([
            'national_id' => (string) random_int(29001010000000, 29001019999999),
            'name' => 'عضو اختبار الكسور',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1960-01-01',
            'basic_salary' => 3140.34,
        ], $attributes));
    }

    private function createClaim(Member $member, array $attributes = []): BenefitClaim
    {
        return BenefitClaim::create(array_merge([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'submitted',
            'calculated_amount' => 14654.62,
            'rule_version' => 'قرار 548 لسنة 1994',
            'snapshot' => [],
        ], $attributes));
    }

    public function test_admin_can_toggle_fraction_deduction_on_claim(): void
    {
        $member = $this->createMember();
        $claim = $this->createClaim($member, ['calculated_amount' => 14654.62]);

        $response = $this->actingAs($this->admin)
            ->post(route('benefits.claims.toggle_fraction_deduction', $claim));

        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHas('success');

        $claim->refresh();
        $this->assertNotNull($claim->snapshot['fraction_deduction'] ?? null);
        $this->assertTrue($claim->snapshot['fraction_deduction']['enabled']);
        $this->assertEquals(0.62, $claim->snapshot['fraction_deduction']['fraction_deducted']);
        $this->assertEquals(14654.00, $claim->snapshot['fraction_deduction']['actual_disbursed_amount']);
        $this->assertEquals('4201', $claim->snapshot['fraction_deduction']['account_code']);

        // Toggle back
        $response2 = $this->actingAs($this->admin)
            ->post(route('benefits.claims.toggle_fraction_deduction', $claim));
        $response2->assertRedirect(route('benefits.claims.show', $claim));

        $claim->refresh();
        $this->assertFalse($claim->snapshot['fraction_deduction']['enabled']);
        $this->assertEquals(0.00, $claim->snapshot['fraction_deduction']['fraction_deducted']);
        $this->assertEquals(14654.62, $claim->snapshot['fraction_deduction']['actual_disbursed_amount']);
    }

    public function test_unauthorized_user_cannot_toggle_fraction_deduction(): void
    {
        $member = $this->createMember();
        $claim = $this->createClaim($member);

        $response = $this->actingAs($this->unauthorizedUser)
            ->post(route('benefits.claims.toggle_fraction_deduction', $claim));

        $response->assertForbidden();
    }

    public function test_cannot_toggle_fraction_deduction_when_claim_is_already_paid(): void
    {
        $member = $this->createMember();
        $claim = $this->createClaim($member, ['status' => 'paid']);

        $response = $this->actingAs($this->admin)
            ->post(route('benefits.claims.toggle_fraction_deduction', $claim));

        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHas('error');
    }

    public function test_show_renders_fraction_deduction_and_integer_tafqeet(): void
    {
        $member = $this->createMember(['name' => 'بدر أحمد محمود']);
        $claim = $this->createClaim($member, [
            'calculated_amount' => 14654.62,
            'snapshot' => [
                'fraction_deduction' => [
                    'enabled' => true,
                    'original_net_amount' => 14654.62,
                    'fraction_deducted' => 0.62,
                    'actual_disbursed_amount' => 14654.00,
                    'account_code' => '4201',
                ],
            ],
        ]);

        $showResponse = $this->actingAs($this->admin)
            ->get(route('benefits.claims.show', $claim));

        $showResponse->assertOk();
        $showResponse->assertSee('14,654.00');
        $showResponse->assertSee('0.62');
        $showResponse->assertSee('4201');
        $showResponse->assertSee('أربعة عشر ألفاً وستمائة وأربعة وخمسون جنيهاً مصرياً لا غير');
    }
}

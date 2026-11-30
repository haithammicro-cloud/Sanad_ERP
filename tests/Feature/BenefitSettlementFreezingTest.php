<?php

namespace Tests\Feature;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitSettlementFreezingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        $this->member = Member::create([
            'membership_number' => 'MEM-FRZ-01',
            'national_id' => '29001019988776',
            'name' => 'عضو اختبار تجميد اللقطة المالية',
            'birth_date' => '1965-05-15',
            'join_date' => '1995-01-01',
            'basic_salary' => 6000.00,
            'status' => 'active',
        ]);
    }

    public function test_submitted_claim_can_be_edited_and_updated(): void
    {
        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-01',
            'status' => 'submitted',
            'calculated_amount' => 120000.00,
            'rule_version' => 'v1',
            'snapshot' => ['result' => ['net_benefit' => 120000.00]],
        ]);

        $this->get(route('benefits.claims.edit', $claim))
            ->assertStatus(200);

        $this->put(route('benefits.claims.update', $claim), [
            'review_notes' => 'ملاحظات تدقيق أولي',
        ])->assertRedirect(route('benefits.claims.show', $claim));

        $this->assertDatabaseHas('benefit_claims', [
            'id' => $claim->id,
            'review_notes' => 'ملاحظات تدقيق أولي',
        ]);
    }

    public function test_paid_claim_cannot_be_edited_or_updated_due_to_settlement_freeze(): void
    {
        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد وتم الصرف',
            'settlement_date' => '2026-09-01',
            'status' => 'paid',
            'calculated_amount' => 120000.00,
            'rule_version' => 'v1',
            'snapshot' => ['result' => ['net_benefit' => 120000.00]],
        ]);

        // محاولة فتح صفحة التعديل -> 422
        $this->get(route('benefits.claims.edit', $claim))
            ->assertStatus(422);

        // محاولة إرسال تحديث للمطالبة المصروفة -> 422
        $this->put(route('benefits.claims.update', $claim), [
            'review_notes' => 'محاولة تعديل بعد الصرف',
        ])->assertStatus(422);
    }

    public function test_rejected_claim_cannot_be_edited_or_updated(): void
    {
        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'case_type' => 'resignation',
            'reason' => 'استقالة مرفوضة',
            'settlement_date' => '2026-09-01',
            'status' => 'rejected',
            'calculated_amount' => 50000.00,
            'rule_version' => 'v1',
            'snapshot' => ['result' => ['net_benefit' => 50000.00]],
        ]);

        $this->get(route('benefits.claims.edit', $claim))
            ->assertStatus(422);

        $this->put(route('benefits.claims.update', $claim), [
            'review_notes' => 'محاولة تعديل مطالبة مرفوضة',
        ])->assertStatus(422);
    }
}

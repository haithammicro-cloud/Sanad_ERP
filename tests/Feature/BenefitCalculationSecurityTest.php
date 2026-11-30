<?php

namespace Tests\Feature;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitCalculationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $benefitUser;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'benefit_officer'], ['display_name' => 'Benefit Officer']);
        $perms = [
            'benefits.view',
            'benefits.create',
            'benefits.calculate',
        ];
        foreach ($perms as $p) {
            $perm = Permission::firstOrCreate(['name' => $p], ['display_name' => $p]);
            $role->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $this->benefitUser = User::factory()->create();
        $this->benefitUser->roles()->attach($role->id);
    }

    public function test_bc02_exaggerated_secondment_delay_interest_is_ignored_or_capped_to_statutory_rule(): void
    {
        $this->actingAs($this->benefitUser);

        $member = Member::create([
            'national_id' => '27001011234567',
            'name' => 'عضو اختبار أمان المزايا',
            'join_date' => '2000-01-01',
            'hiring_date' => '2000-01-01',
            'birth_date' => '1970-01-01',
            'basic_salary' => 5000,
            'status' => 'active',
        ]);

        // Attempting to post a claim with exaggerated secondment_delay_interest (e.g. 999999)
        $response = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'retirement',
            'settlement_date' => '2026-06-01',
            'unpaid_secondment_contributions' => 1000,
            'secondment_delay_interest' => 999999, // Exaggerated input
        ]);

        $response->assertRedirect();
        $claim = BenefitClaim::where('member_id', $member->id)->latest()->first();
        $this->assertNotNull($claim);

        // The snapshot secondment delay interest must not be 999999; it must be calculated using statutory rate (12.5% of 1000 = 125)
        $snapshot = $claim->calculation_snapshot;
        $this->assertLessThan(999999, $snapshot['result']['unpaid_secondment_interest']);
        $this->assertEquals(125.0, (float) $snapshot['result']['unpaid_secondment_interest']);
    }

    public function test_bc03_unauthorized_user_is_forbidden_from_benefit_calculate_member_info_and_claims(): void
    {
        $unauthUser = User::factory()->create();
        $this->actingAs($unauthUser);

        $member = Member::create([
            'national_id' => '28001011234567',
            'name' => 'عضو اختبار حماية PII',
            'join_date' => '2005-01-01',
            'hiring_date' => '2005-01-01',
            'birth_date' => '1980-01-01',
            'basic_salary' => 6000,
            'status' => 'active',
        ]);

        $this->get(route('benefits.calculate'))->assertForbidden();
        $this->get(route('benefits.member_info', $member))->assertForbidden();
        $this->get(route('benefits.claims.index'))->assertForbidden();
    }

    public function test_bc04_missing_subscription_resources_data_blocks_silent_approval_without_verification(): void
    {
        $role = Role::firstOrCreate(['name' => 'benefit_approver'], ['display_name' => 'Benefit Approver']);
        $perms = ['benefits.view', 'benefits.create', 'benefits.approve'];
        foreach ($perms as $p) {
            $perm = Permission::firstOrCreate(['name' => $p], ['display_name' => $p]);
            $role->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $creator = User::factory()->create();
        $approver = User::factory()->create();
        $approver->roles()->attach($role->id);

        $member = Member::create([
            'national_id' => '29001019876543',
            'name' => 'عضو اختبار فحص الموارد',
            'join_date' => '2010-01-01',
            'hiring_date' => '2010-01-01',
            'birth_date' => '1985-01-01',
            'basic_salary' => 8000,
            'status' => 'active',
        ]);

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تقاعد',
            'settlement_date' => '2026-05-01',
            'status' => 'submitted',
            'created_by' => $creator->id,
            'calculated_amount' => 50000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['data' => [], 'result' => []],
            'review_notes' => null, // No verification note
        ]);

        $this->actingAs($approver);

        // Without subscriptions data and without review notes, approval should fail with a form error (not a hard 422)
        $response = $this->from(route('benefits.claims.show', $claim))->post(route('benefits.claims.approve', $claim));
        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHasErrors('error');
        $this->assertSame('submitted', $claim->fresh()->status);

        // With explicit verification confirmation note, approval succeeds
        $responseOk = $this->post(route('benefits.claims.approve', $claim), [
            'confirm_resources_verified' => true,
        ]);
        $responseOk->assertRedirect();
        $this->assertEquals('approved', $claim->fresh()->status);
    }
}

<?php

namespace Tests\Feature\Reports;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Services\BenefitCalculationService;
use App\Services\Reports\BenefitProjectionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class BenefitProjectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected BenefitProjectionService $projectionService;
    protected BenefitCalculationService $calculationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->projectionService = app(BenefitProjectionService::class);
        $this->calculationService = app(BenefitCalculationService::class);

        $this->admin = User::factory()->create();
        $superRole = Role::where('name', 'super_admin')->first();
        $this->admin->roles()->attach($superRole->id);
    }

    public function test_projection_for_member_at_60_uses_actual_calculation_and_matches(): void
    {
        // عضو عمره 55 سنة (مواليد قبل 55 سنة من اليوم)
        $birthDate = Carbon::now()->subYears(55)->startOfYear();
        $joinDate = Carbon::now()->subYears(20)->startOfYear();

        $member = Member::create([
            'name' => 'عضو فحص الإسقاط',
            'national_id' => '27101011234567',
            'birth_date' => $birthDate,
            'join_date' => $joinDate,
            'basic_salary' => 5000,
        ]);

        $projectedDate = $birthDate->copy()->addYears(60);

        $result = $this->projectionService->project([
            'member_id' => $member->id,
            'scenario' => 'retirement_at_60',
            'as_of_date' => $projectedDate->format('Y-m-d'),
        ]);

        // 1. التحقق من تطابق النتيجة مع استدعاء BenefitCalculationService المباشر
        $expectedCalc = $this->calculationService->calculateForMember(
            $member,
            $projectedDate,
            'retirement',
            ['simulate' => true, 'loan_settlement_type' => 'without_interest']
        );

        $expectedNet = (float) ($expectedCalc['settlement']['net_payable'] ?? $expectedCalc['result']['net_benefit'] ?? 0);
        $this->assertEquals($expectedNet, $result['projection']['net_projected_amount']);

        // 2. التحقق من وجود التحذير الإلزامي الصارم
        $this->assertEquals(BenefitProjectionService::MANDATORY_DISCLAIMER, $result['disclaimer']);
        $this->assertFalse($result['is_official']);

        // 3. التحقق من عدم كتابة أي سجل في benefit_claims
        $this->assertDatabaseMissing('benefit_claims', [
            'member_id' => $member->id,
        ]);
    }

    public function test_projection_rejects_multiple_members(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->projectionService->project([
            'member_id' => [1, 2, 3], // محاولة تسريب جماعي
            'scenario' => 'retirement_at_60',
        ]);
    }

    public function test_projection_via_http_endpoint_returns_json_with_disclaimer(): void
    {
        $member = Member::create([
            'name' => 'عضو عبر الواجهة',
            'national_id' => '27501011234567',
            'birth_date' => Carbon::now()->subYears(50),
            'join_date' => Carbon::now()->subYears(15),
            'basic_salary' => 6500,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('reports.projection.run'), [
                'member_id' => $member->id,
                'scenario' => 'retirement_at_60',
            ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('result.disclaimer', BenefitProjectionService::MANDATORY_DISCLAIMER);
        $this->assertGreaterThan(0, $response->json('result.projection.net_projected_amount'));
    }
}

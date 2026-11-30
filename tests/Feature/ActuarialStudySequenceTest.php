<?php

namespace Tests\Feature;

use App\Models\ActuarialStudy;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\SequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActuarialStudySequenceTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']);
        $permission = Permission::firstOrCreate(['name' => 'settings.studies.manage'], ['display_name' => 'Manage Studies']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);

        $this->adminUser = User::factory()->create();
        $this->adminUser->roles()->attach($role->id);
    }

    public function test_set10_study_number_auto_generates_sequentially_via_sequence_service(): void
    {
        $this->actingAs($this->adminUser);

        // First study created without study_number
        $response1 = $this->post(route('actuarial_studies.store'), [
            'study_name' => 'دراسة تجريبية رقم 1',
            'effective_from' => '2030-01-01',
            'effective_to' => '2034-12-31',
            'actual_service_factor' => 2.5,
            'credited_service_factor' => 1.5,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 100,
        ]);

        $response1->assertRedirect();
        $study1 = ActuarialStudy::where('study_name', 'دراسة تجريبية رقم 1')->first();
        $this->assertNotNull($study1);
        $this->assertGreaterThan(0, $study1->study_number);

        // Second study created without study_number
        $response2 = $this->post(route('actuarial_studies.store'), [
            'study_name' => 'دراسة تجريبية رقم 2',
            'effective_from' => '2035-01-01',
            'effective_to' => '2039-12-31',
            'actual_service_factor' => 2.5,
            'credited_service_factor' => 1.5,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 100,
        ]);

        $response2->assertRedirect();
        $study2 = ActuarialStudy::where('study_name', 'دراسة تجريبية رقم 2')->first();
        $this->assertNotNull($study2);
        $this->assertEquals($study1->study_number + 1, $study2->study_number);
    }

    public function test_set12_centralized_overlap_detection_rejects_overlapping_studies(): void
    {
        $this->actingAs($this->adminUser);

        ActuarialStudy::create([
            'study_number' => 88,
            'study_name' => 'دراسة 88',
            'effective_from' => '2040-01-01',
            'effective_to' => '2045-12-31',
            'actual_service_factor' => 2.0,
            'credited_service_factor' => 1.0,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 100,
        ]);

        $this->assertTrue(ActuarialStudy::hasOverlap('2042-01-01', '2043-12-31'));
        $this->assertFalse(ActuarialStudy::hasOverlap('2046-01-01', '2050-12-31'));

        // Attempting to post overlapping study should fail validation
        $response = $this->post(route('actuarial_studies.store'), [
            'study_name' => 'دراسة متداخلة',
            'effective_from' => '2042-01-01',
            'effective_to' => '2044-12-31',
            'actual_service_factor' => 2.0,
            'credited_service_factor' => 1.0,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 100,
        ]);

        $response->assertSessionHasErrors('effective_from');
    }
}

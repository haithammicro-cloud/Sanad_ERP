<?php

namespace Tests\Feature;

use App\Models\ActuarialStudy;
use App\Models\Department;
use App\Models\Entity;
use App\Models\FinancialPeriod;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ActuarialStudySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResourceBypassAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ActuarialStudySeeder::class);
    }

    public function test_unauthorized_user_cannot_bypass_via_actuarial_studies_resource(): void
    {
        $unprivileged = User::factory()->create();
        $study = ActuarialStudy::first();

        // 1. GET /actuarial-studies -> 403
        $this->actingAs($unprivileged)->get('/actuarial-studies')->assertForbidden();

        // 2. GET /actuarial-studies/{id} -> 403
        $this->actingAs($unprivileged)->get("/actuarial-studies/{$study->id}")->assertForbidden();

        // 3. POST /actuarial-studies -> 403 (كانت سابقاً تمر بدون صلاحيات)
        $this->actingAs($unprivileged)->post('/actuarial-studies', [
            'study_number' => 888,
            'study_name' => 'دراسة غير مصرح بها',
            'effective_from' => '2026-01-01',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.5,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
        ])->assertForbidden();

        // 4. PUT /actuarial-studies/{id} -> 403
        $this->actingAs($unprivileged)->put("/actuarial-studies/{$study->id}", [
            'study_name' => 'تعديل غير مصرح به',
        ])->assertForbidden();

        // 5. DELETE /actuarial-studies/{id} -> 403
        $this->actingAs($unprivileged)->delete("/actuarial-studies/{$study->id}")->assertForbidden();
    }

    public function test_unauthorized_user_cannot_access_or_modify_organization_structure(): void
    {
        $unprivileged = User::factory()->create();

        // GET /settings/organization -> 403
        $this->actingAs($unprivileged)->get('/settings/organization')->assertForbidden();

        // POST /settings/organization/store -> 403
        $this->actingAs($unprivileged)->post('/settings/organization/store', [
            'type' => 'department',
            'name' => 'إدارة تجريبية',
        ])->assertForbidden();

        // DELETE /settings/organization/{type}/{id} -> 403
        $this->actingAs($unprivileged)->delete('/settings/organization/department/1')->assertForbidden();
    }

    public function test_unauthorized_user_cannot_access_or_modify_financial_periods_resource(): void
    {
        $unprivileged = User::factory()->create();
        $period = FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);

        // GET /financial-periods -> 403
        $this->actingAs($unprivileged)->get('/financial-periods')->assertForbidden();

        // GET /financial-periods/create -> 403
        $this->actingAs($unprivileged)->get('/financial-periods/create')->assertForbidden();

        // POST /financial-periods -> 403
        $this->actingAs($unprivileged)->post('/financial-periods', [
            'year' => 2027,
            'starts_at' => '2027-01-01',
            'ends_at' => '2027-12-31',
        ])->assertForbidden();

        // GET /financial-periods/{id} -> 403
        $this->actingAs($unprivileged)->get("/financial-periods/{$period->id}")->assertForbidden();

        // GET /financial-periods/{id}/edit -> 403
        $this->actingAs($unprivileged)->get("/financial-periods/{$period->id}/edit")->assertForbidden();

        // PUT /financial-periods/{id} -> 403
        $this->actingAs($unprivileged)->put("/financial-periods/{$period->id}", [
            'status' => 'closed',
        ])->assertForbidden();

        // DELETE /financial-periods/{id} -> 403
        $this->actingAs($unprivileged)->delete("/financial-periods/{$period->id}")->assertForbidden();
    }

    public function test_unauthorized_user_cannot_modify_about_developer(): void
    {
        $unprivileged = User::factory()->create();

        $this->actingAs($unprivileged)->post('/about/developer', [
            'developer_name' => 'مخترق محتمل',
            'developer_email' => 'hacker@example.com',
        ])->assertForbidden();
    }

    public function test_authorized_user_with_specific_permissions_can_perform_actions(): void
    {
        // 1. مستخدم يحمل settings.view
        $viewer = User::factory()->create();
        $viewPerm = Permission::firstOrCreate(['name' => 'settings.view'], ['display_name' => 'عرض الإعدادات', 'group' => 'settings']);
        $viewerRole = Role::firstOrCreate(['name' => 'settings_viewer', 'display_name' => 'مشاهد الإعدادات']);
        $viewerRole->permissions()->syncWithoutDetaching([$viewPerm->id]);
        $viewer->roles()->attach($viewerRole->id);

        $this->actingAs($viewer)->get('/settings/organization')->assertOk();
        $this->actingAs($viewer)->get('/actuarial-studies')->assertOk();

        // 2. مستخدم يحمل settings.globals.manage
        $manager = User::factory()->create();
        $globalsPerm = Permission::firstOrCreate(['name' => 'settings.globals.manage'], ['display_name' => 'إدارة الثوابت', 'group' => 'settings']);
        $managerRole = Role::firstOrCreate(['name' => 'globals_manager', 'display_name' => 'مدير الثوابت']);
        $managerRole->permissions()->syncWithoutDetaching([$globalsPerm->id]);
        $manager->roles()->attach($managerRole->id);

        $response = $this->actingAs($manager)->post('/about/developer', [
            'developer_name' => 'مهندس سند',
            'developer_email' => 'dev@sandoq.local',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('settings', [
            'key' => 'developer_name',
            'value' => 'مهندس سند',
        ]);

        // 3. مستخدم يحمل financial_period.view
        $periodViewer = User::factory()->create();
        $fpPerm = Permission::firstOrCreate(['name' => 'financial_period.view'], ['display_name' => 'عرض الفترات المالية', 'group' => 'financial']);
        $fpRole = Role::firstOrCreate(['name' => 'fp_viewer', 'display_name' => 'مشاهد الفترات']);
        $fpRole->permissions()->syncWithoutDetaching([$fpPerm->id]);
        $periodViewer->roles()->attach($fpRole->id);

        $this->actingAs($periodViewer)->get('/financial-periods')->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\FundOperator;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundOperatorAuthorizationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $unauthorizedUser;
    protected User $viewerUser;
    protected User $managerUser;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $govViewPerm = Permission::firstOrCreate(['name' => 'governance.view'], ['display_name' => 'View Governance']);
        $govManagePerm = Permission::firstOrCreate(['name' => 'governance.manage'], ['display_name' => 'Manage Governance']);

        $unauthRole = Role::firstOrCreate(['name' => 'unauth_gov_user'], ['display_name' => 'Unauth User']);
        $viewerRole = Role::firstOrCreate(['name' => 'gov_viewer'], ['display_name' => 'Gov Viewer']);
        $viewerRole->permissions()->sync([$govViewPerm->id]);

        $managerRole = Role::firstOrCreate(['name' => 'gov_manager'], ['display_name' => 'Gov Manager']);
        $managerRole->permissions()->sync([$govViewPerm->id, $govManagePerm->id]);

        $adminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']);

        $this->unauthorizedUser = User::factory()->create();
        $this->unauthorizedUser->roles()->attach($unauthRole->id);

        $this->viewerUser = User::factory()->create();
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->managerUser = User::factory()->create();
        $this->managerUser->roles()->attach($managerRole->id);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->roles()->attach($adminRole->id);
    }

    public function test_fop01_unauthorized_user_cannot_access_fund_operators(): void
    {
        $this->actingAs($this->unauthorizedUser);

        $operator = FundOperator::create([
            'name' => 'علي حسن',
            'national_id' => '28001011234567',
            'work_nature' => 'محاسب',
            'start_date' => '2023-01-01',
            'is_active' => true,
        ]);

        $this->get(route('fund-operators.index'))->assertForbidden();
        $this->get(route('fund-operators.print'))->assertForbidden();
        $this->get(route('fund-operators.show', $operator->id))->assertForbidden();
        $this->get(route('fund-operators.create'))->assertForbidden();

        $this->post(route('fund-operators.store'), [
            'name' => 'موظف جديد',
            'national_id' => '28501011234567',
            'work_nature' => 'مراجع',
            'start_date' => '2023-01-01',
        ])->assertForbidden();

        $this->delete(route('fund-operators.destroy', $operator->id))->assertForbidden();
    }

    public function test_fop01_viewer_can_view_and_print_but_cannot_manage(): void
    {
        $this->actingAs($this->viewerUser);

        $operator = FundOperator::create([
            'name' => 'علي حسن',
            'national_id' => '28001011234567',
            'work_nature' => 'محاسب',
            'start_date' => '2023-01-01',
            'is_active' => true,
        ]);

        $this->get(route('fund-operators.index'))->assertOk();
        $this->get(route('fund-operators.print'))->assertOk();
        $this->get(route('fund-operators.show', $operator->id))->assertOk();

        $this->get(route('fund-operators.create'))->assertForbidden();
        $this->post(route('fund-operators.store'), [
            'name' => 'موظف جديد',
            'national_id' => '28501011234567',
            'work_nature' => 'مراجع',
            'start_date' => '2023-01-01',
        ])->assertForbidden();

        $this->delete(route('fund-operators.destroy', $operator->id))->assertForbidden();
    }

    public function test_fop02_manager_can_manage_and_destruction_performs_soft_delete_with_audit_trail(): void
    {
        $this->actingAs($this->managerUser);

        $operator = FundOperator::create([
            'name' => 'طارق كمال',
            'national_id' => '28301011234567',
            'work_nature' => 'مدير مالي',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        $response = $this->delete(route('fund-operators.destroy', $operator->id));
        $response->assertRedirect(route('fund-operators.index'));

        // التأكد من الحذف اللين وعدم الحذف الصلب
        $this->assertSoftDeleted('fund_operators', ['id' => $operator->id]);
        $this->assertNotNull(FundOperator::withTrashed()->find($operator->id)->deleted_at);

        // التأكد من توثيق سجل التدقيق
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->managerUser->id,
            'action' => 'fund_operator.delete',
            'auditable_type' => FundOperator::class,
            'auditable_id' => $operator->id,
        ]);
    }
}

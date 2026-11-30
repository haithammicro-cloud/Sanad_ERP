<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckAuthorizationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $unauthorizedUser;
    protected User $viewerUser;
    protected User $managerUser;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $viewPerm = Permission::firstOrCreate(['name' => 'checks.view'], ['display_name' => 'View Checks']);
        $issuePerm = Permission::firstOrCreate(['name' => 'checks.issue'], ['display_name' => 'Issue Checks']);

        $unauthRole = Role::firstOrCreate(['name' => 'unauth_user'], ['display_name' => 'Unauth User']);
        $viewerRole = Role::firstOrCreate(['name' => 'check_viewer'], ['display_name' => 'Check Viewer']);
        $viewerRole->permissions()->sync([$viewPerm->id]);

        $managerRole = Role::firstOrCreate(['name' => 'check_manager'], ['display_name' => 'Check Manager']);
        $managerRole->permissions()->sync([$issuePerm->id]);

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

    public function test_chk04_unauthorized_user_cannot_access_checks_portfolio(): void
    {
        $this->actingAs($this->unauthorizedUser);

        $response = $this->get(route('checks.index'));
        $response->assertForbidden();
    }

    public function test_chk04_authorized_viewer_can_access_checks_portfolio(): void
    {
        $this->actingAs($this->viewerUser);

        $response = $this->get(route('checks.index'));
        $response->assertOk();
    }

    public function test_chk05_unauthorized_user_cannot_access_checkbooks_index_or_create(): void
    {
        $this->actingAs($this->unauthorizedUser);

        $responseIndex = $this->get(route('checkbooks.index'));
        $responseIndex->assertForbidden();

        $responseCreate = $this->get(route('checkbooks.create'));
        $responseCreate->assertForbidden();

        $responseStore = $this->post(route('checkbooks.store'), [
            'bank_name' => 'بنك مصر',
            'start_number' => '100',
            'end_number' => '150',
        ]);
        $responseStore->assertForbidden();
    }

    public function test_chk05_viewer_can_view_checkbooks_but_cannot_create(): void
    {
        $this->actingAs($this->viewerUser);

        $responseIndex = $this->get(route('checkbooks.index'));
        $responseIndex->assertOk();

        $responseCreate = $this->get(route('checkbooks.create'));
        $responseCreate->assertForbidden();
    }

    public function test_chk05_manager_and_super_admin_can_access_checkbooks_management(): void
    {
        $this->actingAs($this->managerUser);

        $responseIndex = $this->get(route('checkbooks.index'));
        $responseIndex->assertOk();

        $responseCreate = $this->get(route('checkbooks.create'));
        $responseCreate->assertOk();

        $this->actingAs($this->superAdmin);

        $responseAdminCreate = $this->get(route('checkbooks.create'));
        $responseAdminCreate->assertOk();
    }
}

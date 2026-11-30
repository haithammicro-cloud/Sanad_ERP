<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsPermissionLockTest extends TestCase
{
    use RefreshDatabase;

    protected User $viewerUser;
    protected User $managerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $viewPerm = Permission::firstOrCreate(['name' => 'settings.view'], ['display_name' => 'View Settings']);
        $managePerm = Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'Manage Rules']);

        $viewerRole = Role::firstOrCreate(['name' => 'viewer_only'], ['display_name' => 'Viewer Only']);
        $viewerRole->permissions()->sync([$viewPerm->id]);

        $managerRole = Role::firstOrCreate(['name' => 'manager_role'], ['display_name' => 'Manager Role']);
        $managerRole->permissions()->sync([$viewPerm->id, $managePerm->id]);

        $this->viewerUser = User::factory()->create();
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->managerUser = User::factory()->create();
        $this->managerUser->roles()->attach($managerRole->id);
    }

    public function test_sg11_view_only_user_sees_read_only_mode_and_no_edit_button(): void
    {
        $this->actingAs($this->viewerUser);

        $response = $this->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('وضع العرض فقط (للقراءة)');
        $response->assertSee('صلاحية عرض فقط');
        $response->assertDontSee('id="btnMasterSettingsEdit"', false);
    }

    public function test_sg11_manager_user_sees_editable_settings_controls(): void
    {
        $this->actingAs($this->managerUser);

        $response = $this->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('id="btnMasterSettingsEdit"', false);
        $response->assertSee('وضع العرض (محمي)');
        $response->assertDontSee('صلاحية عرض فقط');
    }
}

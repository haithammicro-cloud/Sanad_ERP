<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PermissionCatalogEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolePermissionSeeder)->run();
    }

    public function test_every_permission_in_config_catalog_is_enforced_by_at_least_one_route(): void
    {
        $groups = config('permissions.groups', []);
        $allConfigPermissions = [];

        foreach ($groups as $groupKey => $group) {
            foreach ($group['permissions'] as $name => $desc) {
                $allConfigPermissions[] = $name;
            }
        }

        $this->assertNotEmpty($allConfigPermissions, 'Permissions catalog should not be empty');

        $activeRoutePermissions = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $middlewares = $route->gatherMiddleware();
            foreach ($middlewares as $mw) {
                if (is_string($mw) && str_starts_with($mw, 'can:')) {
                    $perm = substr($mw, 4);
                    $activeRoutePermissions[$perm] = true;
                }
            }
        }

        $unmappedPermissions = [];
        foreach ($allConfigPermissions as $perm) {
            if (! isset($activeRoutePermissions[$perm])) {
                $unmappedPermissions[] = $perm;
            }
        }

        $this->assertEmpty(
            $unmappedPermissions,
            'All permissions in config/permissions.php must be enforced by at least one route. Unmapped: ' . implode(', ', $unmappedPermissions)
        );
    }

    public function test_journal_entry_view_permission_is_strictly_enforced(): void
    {
        auth()->logout();
        $unauthorizedUser = User::factory()->create();

        $this->actingAs($unauthorizedUser)
            ->get(route('journal_entries.index'))
            ->assertStatus(403);

        $permission = Permission::where('name', 'journal_entry.view')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'ledger_viewer', 'display_name' => 'مشاهد اليومية']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $unauthorizedUser->roles()->syncWithoutDetaching([$role->id]);

        $this->actingAs($unauthorizedUser->fresh())
            ->get(route('journal_entries.index'))
            ->assertStatus(200);
    }

    public function test_benefits_view_permission_is_strictly_enforced(): void
    {
        auth()->logout();
        $unauthorizedUser = User::factory()->create();

        $this->actingAs($unauthorizedUser)
            ->get(route('benefits.claims.index'))
            ->assertStatus(403);

        $permission = Permission::where('name', 'benefits.view')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'benefits_viewer', 'display_name' => 'مشاهد المزايا']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $unauthorizedUser->roles()->syncWithoutDetaching([$role->id]);

        $this->actingAs($unauthorizedUser->fresh())
            ->get(route('benefits.claims.index'))
            ->assertStatus(200);
    }

    public function test_governance_view_and_manage_permissions_are_strictly_enforced(): void
    {
        auth()->logout();
        $user = User::factory()->create();

        // 1. بدون صلاحية العرض -> 403
        $this->actingAs($user)
            ->get(route('board-members.index'))
            ->assertStatus(403);

        $this->actingAs($user)
            ->get(route('meeting-minutes.index'))
            ->assertStatus(403);

        // 2. منح صلاحية governance.view -> 200 على العرض، 403 على الإنشاء والإدارة
        $viewPerm = Permission::where('name', 'governance.view')->firstOrFail();
        $viewRole = Role::firstOrCreate(['name' => 'gov_viewer', 'display_name' => 'مشاهد الحوكمة']);
        $viewRole->permissions()->sync([$viewPerm->id]);
        $user->roles()->sync([$viewRole->id]);

        $this->actingAs($user->fresh())
            ->get(route('board-members.index'))
            ->assertStatus(200);

        $this->actingAs($user->fresh())
            ->get(route('board-members.create'))
            ->assertStatus(403);

        // 3. منح صلاحية governance.manage -> 200 على شاشة الإضافة
        $managePerm = Permission::where('name', 'governance.manage')->firstOrFail();
        $manageRole = Role::firstOrCreate(['name' => 'gov_manager', 'display_name' => 'مدير الحوكمة']);
        $manageRole->permissions()->sync([$viewPerm->id, $managePerm->id]);
        $user->roles()->sync([$manageRole->id]);

        $this->actingAs($user->fresh())
            ->get(route('board-members.create'))
            ->assertStatus(200);
    }

    public function test_registers_view_permission_is_strictly_enforced(): void
    {
        auth()->logout();
        $unauthorizedUser = User::factory()->create();

        $this->actingAs($unauthorizedUser)
            ->get(route('legal_registers.index'))
            ->assertStatus(403);

        $permission = Permission::where('name', 'registers.view')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'reg_viewer', 'display_name' => 'مشاهد السجلات']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $unauthorizedUser->roles()->syncWithoutDetaching([$role->id]);

        $this->actingAs($unauthorizedUser->fresh())
            ->get(route('legal_registers.index'))
            ->assertStatus(200);
    }

    public function test_forensic_audit_run_permission_is_strictly_enforced(): void
    {
        auth()->logout();
        $unauthorizedUser = User::factory()->create();

        $this->actingAs($unauthorizedUser)
            ->post(route('audit-logs.verify_integrity'))
            ->assertStatus(403);

        $permission = Permission::where('name', 'forensic_audit.run')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'forensic_auditor', 'display_name' => 'مراجع جنائي']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $unauthorizedUser->roles()->syncWithoutDetaching([$role->id]);

        $response = $this->actingAs($unauthorizedUser->fresh())
            ->post(route('audit-logs.verify_integrity'));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('integrity_output');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $unauthorizedUser->id,
            'action' => 'run_forensic_integrity_audit',
        ]);
    }
}

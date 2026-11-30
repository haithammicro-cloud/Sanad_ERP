<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Entity;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationStructureGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $viewPerm = Permission::firstOrCreate(['name' => 'settings.view'], ['display_name' => 'View Settings']);
        $orgPerm = Permission::firstOrCreate(['name' => 'settings.organization.manage'], ['display_name' => 'Manage Org']);

        $adminRole = Role::firstOrCreate(['name' => 'org_admin'], ['display_name' => 'Org Admin']);
        $adminRole->permissions()->sync([$viewPerm->id, $orgPerm->id]);

        $unauthRole = Role::firstOrCreate(['name' => 'unauth_role'], ['display_name' => 'Unauth']);
        // no manage perm

        $this->adminUser = User::factory()->create();
        $this->adminUser->roles()->attach($adminRole->id);

        $this->unauthorizedUser = User::factory()->create();
        $this->unauthorizedUser->roles()->attach($unauthRole->id);
    }

    public function test_sg12_unauthorized_user_is_forbidden_from_managing_organization(): void
    {
        $this->actingAs($this->unauthorizedUser);

        $response = $this->post(route('organization.store'), [
            'type' => 'entity',
            'name' => 'جهة تجريبية',
        ]);

        $response->assertForbidden();
    }

    public function test_sg12_cannot_delete_entity_with_linked_departments(): void
    {
        $this->actingAs($this->adminUser);

        $entity = Entity::create(['name' => 'الهيئة العامة للطرق والكباري', 'type' => 'internal']);
        Department::create(['name' => 'إدارة الكباري', 'entity_id' => $entity->id]);

        $response = $this->delete(route('organization.destroy', ['type' => 'entity', 'id' => $entity->id]));

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('entities', ['id' => $entity->id]);
    }

    public function test_sg12_successful_delete_is_recorded_in_audit_logs(): void
    {
        $this->actingAs($this->adminUser);

        $entity = Entity::create(['name' => 'جهة مؤقتة بلا ارتباطات', 'type' => 'internal']);

        $response = $this->delete(route('organization.destroy', ['type' => 'entity', 'id' => $entity->id]));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('entities', ['id' => $entity->id]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'delete_organization_node',
            'user_id' => $this->adminUser->id,
        ]);
    }
}

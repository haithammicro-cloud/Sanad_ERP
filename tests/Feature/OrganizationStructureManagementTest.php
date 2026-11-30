<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Entity;
use App\Models\JobTitle;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationStructureManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $viewPerm = Permission::firstOrCreate(['name' => 'settings.view'], ['display_name' => 'View Settings']);
        $orgPerm = Permission::firstOrCreate(['name' => 'settings.organization.manage'], ['display_name' => 'Manage Org']);
        $membersPerm = Permission::firstOrCreate(['name' => 'members.manage'], ['display_name' => 'Manage Members']);

        $adminRole = Role::firstOrCreate(['name' => 'org_admin'], ['display_name' => 'Org Admin']);
        $adminRole->permissions()->sync([$viewPerm->id, $orgPerm->id, $membersPerm->id]);

        $unauthRole = Role::firstOrCreate(['name' => 'unauth_role'], ['display_name' => 'Unauth']);

        $this->adminUser = User::factory()->create();
        $this->adminUser->roles()->attach($adminRole->id);

        $this->unauthorizedUser = User::factory()->create();
        $this->unauthorizedUser->roles()->attach($unauthRole->id);
    }

    protected function createMember(array $overrides = []): Member
    {
        static $seq = 1000;
        $seq++;
        return Member::create(array_merge([
            'employee_id' => "EMP-{$seq}",
            'name' => "عضو تجريبي {$seq}",
            'national_id' => "285010101" . str_pad($seq, 5, '0', STR_PAD_LEFT),
            'birth_date' => '1985-01-01',
            'hiring_date' => '2010-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000,
            'is_seconded' => false,
        ], $overrides));
    }

    public function test_can_update_entity_and_syncs_members(): void
    {
        $this->actingAs($this->adminUser);

        $entity = Entity::create(['name' => 'جهة قديمة', 'type' => 'internal']);
        $member = $this->createMember([
            'entity_id' => $entity->id,
            'organization' => 'جهة قديمة',
        ]);

        $response = $this->put(route('organization.update', ['type' => 'entity', 'id' => $entity->id]), [
            'name' => 'الجهة الحديثة المعدلة',
            'entity_type' => 'external',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $entity->refresh();
        $this->assertEquals('الجهة الحديثة المعدلة', $entity->name);
        $this->assertEquals('external', $entity->type);

        $member->refresh();
        $this->assertEquals('الجهة الحديثة المعدلة', $member->organization);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update_organization_node',
            'user_id' => $this->adminUser->id,
        ]);
    }

    public function test_can_update_department_and_change_parent_entity(): void
    {
        $this->actingAs($this->adminUser);

        $entityA = Entity::create(['name' => 'جهة أولى', 'type' => 'internal']);
        $entityB = Entity::create(['name' => 'جهة ثانية', 'type' => 'internal']);

        $dept = Department::create(['name' => 'إدارة التخطيط القديمة', 'entity_id' => $entityA->id]);
        $member = $this->createMember([
            'entity_id' => $entityA->id,
            'department_id' => $dept->id,
            'department' => 'إدارة التخطيط القديمة',
        ]);

        $response = $this->put(route('organization.update', ['type' => 'department', 'id' => $dept->id]), [
            'name' => 'إدارة التخطيط الاستراتيجي',
            'entity_id' => $entityB->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $dept->refresh();
        $this->assertEquals('إدارة التخطيط الاستراتيجي', $dept->name);
        $this->assertEquals($entityB->id, $dept->entity_id);

        $member->refresh();
        $this->assertEquals('إدارة التخطيط الاستراتيجي', $member->department);
        $this->assertEquals($entityB->id, $member->entity_id);
    }

    public function test_can_update_section_and_job_title(): void
    {
        $this->actingAs($this->adminUser);

        $section = Section::create(['name' => 'قسم أ']);
        $jobTitle = JobTitle::create(['name' => 'مهندس أ']);

        $member = $this->createMember([
            'section_id' => $section->id,
            'section' => 'قسم أ',
            'job_title_id' => $jobTitle->id,
            'job_title' => 'مهندس أ',
        ]);

        $this->put(route('organization.update', ['type' => 'section', 'id' => $section->id]), [
            'name' => 'قسم الصيانة الوقائية',
        ])->assertRedirect()->assertSessionHas('success');

        $this->put(route('organization.update', ['type' => 'job_title', 'id' => $jobTitle->id]), [
            'name' => 'مهندس أول صيانة',
        ])->assertRedirect()->assertSessionHas('success');

        $member->refresh();
        $this->assertEquals('قسم الصيانة الوقائية', $member->section);
        $this->assertEquals('مهندس أول صيانة', $member->job_title);
    }

    public function test_unauthorized_user_cannot_update_organization(): void
    {
        $this->actingAs($this->unauthorizedUser);

        $entity = Entity::create(['name' => 'جهة تجريبية', 'type' => 'internal']);

        $response = $this->put(route('organization.update', ['type' => 'entity', 'id' => $entity->id]), [
            'name' => 'محاولة اختراق',
            'entity_type' => 'internal',
        ]);

        $response->assertForbidden();
    }

    public function test_cannot_assign_department_belonging_to_another_entity_to_member(): void
    {
        $this->actingAs($this->adminUser);

        $entityA = Entity::create(['name' => 'الجهة (أ)', 'type' => 'internal']);
        $entityB = Entity::create(['name' => 'الجهة (ب)', 'type' => 'internal']);

        $deptB = Department::create(['name' => 'إدارة تتبع ب حصراً', 'entity_id' => $entityB->id]);

        $member = $this->createMember([
            'entity_id' => $entityA->id,
        ]);

        $response = $this->put(route('members.update', $member->id), [
            'national_id' => $member->national_id,
            'employee_id' => $member->employee_id,
            'name' => $member->name,
            'hiring_date' => $member->hiring_date->format('Y-m-d'),
            'join_date' => $member->join_date->format('Y-m-d'),
            'entity_id' => $entityA->id,
            'department_id' => $deptB->id, // Mismatch! deptB belongs to entityB, but entityA is provided
        ]);

        $response->assertSessionHasErrors(['department_id']);
    }

    public function test_store_department_requires_entity_and_scopes_by_entity(): void
    {
        $this->actingAs($this->adminUser);

        $entityA = Entity::create(['name' => 'الجهة أ', 'type' => 'internal']);
        $entityB = Entity::create(['name' => 'الجهة ب', 'type' => 'internal']);

        // First creation under Entity A
        $response1 = $this->post(route('organization.store'), [
            'type' => 'department',
            'name' => 'الشئون الإدارية',
            'entity_id' => $entityA->id,
        ]);
        $response1->assertRedirect()->assertSessionHas('success');

        // Second creation under Entity B with same name
        $response2 = $this->post(route('organization.store'), [
            'type' => 'department',
            'name' => 'الشئون الإدارية',
            'entity_id' => $entityB->id,
        ]);
        $response2->assertRedirect()->assertSessionHas('success');

        $this->assertEquals(2, Department::where('name', 'الشئون الإدارية')->count());
        $this->assertTrue(Department::where('name', 'الشئون الإدارية')->where('entity_id', $entityA->id)->exists());
        $this->assertTrue(Department::where('name', 'الشئون الإدارية')->where('entity_id', $entityB->id)->exists());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAuthorizationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    private function createMember(): Member
    {
        return Member::create([
            'name' => 'محمد أحمد إبراهيم',
            'national_id' => '28001011234567',
            'employee_id' => 'EMP-1001',
            'job_title' => 'مهندس صيانة',
            'department' => 'الإدارة العامة للطرق',
            'organization' => 'الهيئة العامة للطرق والكباري',
            'hiring_date' => '2005-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 3500.00,
            'is_active' => true,
        ]);
    }

    private function createUserWithPermission(string $permissionName): User
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate(
            ['name' => $permissionName],
            ['display_name' => $permissionName, 'group' => 'members']
        );
        $role = Role::firstOrCreate(
            ['name' => 'role_' . $permissionName],
            ['display_name' => 'Role ' . $permissionName]
        );
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }

    public function test_user_without_members_view_is_forbidden_from_statement_and_print_statement(): void
    {
        $unauthorized = User::factory()->create();
        $member = $this->createMember();

        $this->actingAs($unauthorized)
            ->get(route('members.statement', $member->id))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->get(route('members.print_statement', $member->id))
            ->assertForbidden();
    }

    public function test_user_without_members_view_is_forbidden_from_settlement_and_ajax_search(): void
    {
        $unauthorized = User::factory()->create();
        $member = $this->createMember();

        $this->actingAs($unauthorized)
            ->get(route('members.settlement', $member->id))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->get(route('members.search.ajax', ['q' => 'محمد']))
            ->assertForbidden();
    }

    public function test_user_without_members_view_is_forbidden_from_members_index_and_show(): void
    {
        $unauthorized = User::factory()->create();
        $member = $this->createMember();

        $this->actingAs($unauthorized)
            ->get(route('members.index'))
            ->assertForbidden();

        $this->actingAs($unauthorized)
            ->get(route('members.show', $member->id))
            ->assertForbidden();
    }

    public function test_user_without_members_manage_is_forbidden_from_mutating_members(): void
    {
        $viewer = $this->createUserWithPermission('members.view');
        $member = $this->createMember();

        // 1. Viewer can read index and show
        $this->actingAs($viewer)
            ->get(route('members.index'))
            ->assertOk();

        $this->actingAs($viewer)
            ->get(route('members.show', $member->id))
            ->assertOk();

        // 2. Viewer cannot create or store
        $this->actingAs($viewer)
            ->get(route('members.create'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('members.store'), [
                'name' => 'عضو جديد',
                'national_id' => '29001011234567',
                'hiring_date' => '2010-01-01',
                'join_date' => '2010-01-01',
                'basic_salary' => 4000.00,
            ])
            ->assertForbidden();

        // 3. Viewer cannot edit, update, or destroy
        $this->actingAs($viewer)
            ->get(route('members.edit', $member->id))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->put(route('members.update', $member->id), [
                'name' => 'تعديل الاسم',
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->delete(route('members.destroy', $member->id))
            ->assertForbidden();
    }

    public function test_authorized_user_with_members_view_can_access_member_screens(): void
    {
        $viewer = $this->createUserWithPermission('members.view');
        $member = $this->createMember();

        $this->actingAs($viewer)
            ->get(route('members.statement', $member->id))
            ->assertOk();

        $this->actingAs($viewer)
            ->get(route('members.print_statement', $member->id))
            ->assertOk();

        $response = $this->actingAs($viewer)
            ->get(route('members.search.ajax', ['q' => 'محمد']));
        $response->assertOk();
        $response->assertJsonFragment(['name' => $member->name]);
    }

    /**
     * HRM-01: حماية المسارات التابعة للأعضاء (loans.create_for_member و payroll preview)
     */
    public function test_hrm01_subsidiary_member_routes_require_proper_permissions(): void
    {
        $unauthorized = User::factory()->create();
        $member = $this->createMember();

        // 1. مسار إنشاء قرض لعضو يتطلب can:loans.create
        $this->actingAs($unauthorized)
            ->get(route('loans.create_for_member', $member->id))
            ->assertForbidden();

        // 2. مسار معاينة تسوية الرواتب يتطلب can:subscriptions.post
        $this->actingAs($unauthorized)
            ->post(route('payroll_reconciliation.preview'))
            ->assertForbidden();
    }
}

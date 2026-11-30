<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false; // سنتحكم بالمستخدم يدوياً في كل اختبار
    }

    public function test_user_without_permission_is_forbidden_from_user_management(): void
    {
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)->get(route('settings.users.index'));

        $response->assertForbidden();
    }

    public function test_user_without_permission_is_forbidden_from_creating_manual_journal_entries(): void
    {
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)->get(route('journal_entries.create'));

        $response->assertForbidden();
    }

    public function test_super_admin_can_access_restricted_routes(): void
    {
        $admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام']);
        $admin->roles()->attach($role->id);

        $this->actingAs($admin)->get(route('settings.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('journal_entries.create'))->assertOk();
    }

    public function test_user_without_permission_cannot_store_update_roles_or_destroy_user(): void
    {
        $regularUser = User::factory()->create();
        $targetUser = User::factory()->create();

        // 1. محاولة إنشاء مستخدم بدون صلاحية
        $this->actingAs($regularUser)
            ->post(route('users.store'), [
                'name' => 'مستخدم جديد',
                'email' => 'newuser@sandoq.local',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertForbidden();

        // 2. محاولة تعديل أدوار مستخدم بدون صلاحية
        $this->actingAs($regularUser)
            ->put(route('users.update_roles', $targetUser->id), [
                'roles' => [1],
            ])
            ->assertForbidden();

        // 3. محاولة حذف مستخدم بدون صلاحية
        $this->actingAs($regularUser)
            ->delete(route('users.destroy', $targetUser->id))
            ->assertForbidden();
    }

    public function test_authorized_user_can_manage_users_and_assign_roles(): void
    {
        $perm = Permission::firstOrCreate(
            ['name' => 'users.manage'],
            ['display_name' => 'إدارة المستخدمين', 'group' => 'audit']
        );
        $role = Role::firstOrCreate(['name' => 'user_admin', 'display_name' => 'مسؤول الحسابات']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        $accountantRole = Role::firstOrCreate(['name' => 'accountant', 'display_name' => 'محاسب مالي']);

        $manager = User::factory()->create();
        $manager->roles()->attach($role->id);

        // 1. إنشاء مستخدم جديد بنجاح
        $response = $this->actingAs($manager)->post(route('users.store'), [
            'name' => 'موظف تجريبي',
            'email' => 'employee@sandoq.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'roles' => [$accountantRole->id],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'employee@sandoq.local']);

        $newUser = User::where('email', 'employee@sandoq.local')->first();
        $this->assertDatabaseHas('user_role', [
            'user_id' => $newUser->id,
            'role_id' => $accountantRole->id,
        ]);

        // 2. تحديث أدوار المستخدم
        $newRole = Role::firstOrCreate(['name' => 'auditor', 'display_name' => 'مراجع داخلي']);
        $updateResp = $this->actingAs($manager)->put(route('users.update_roles', $newUser->id), [
            'roles' => [$newRole->id],
        ]);
        $updateResp->assertSessionHasNoErrors();
        $this->assertDatabaseHas('user_role', [
            'user_id' => $newUser->id,
            'role_id' => $newRole->id,
        ]);

        // 3. حذف المستخدم
        $deleteResp = $this->actingAs($manager)->delete(route('users.destroy', $newUser->id));
        $deleteResp->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    }

    public function test_non_super_admin_cannot_escalate_privileges_by_assigning_super_admin(): void
    {
        $perm = Permission::firstOrCreate(
            ['name' => 'users.manage'],
            ['display_name' => 'إدارة المستخدمين', 'group' => 'audit']
        );
        $managerRole = Role::firstOrCreate(['name' => 'user_admin', 'display_name' => 'مسؤول الحسابات']);
        $managerRole->permissions()->syncWithoutDetaching([$perm->id]);

        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير عام النظام']);

        $manager = User::factory()->create();
        $manager->roles()->attach($managerRole->id);

        $targetUser = User::factory()->create();

        // محاولة تصعيد صلاحية عبر updateRoles
        $response = $this->actingAs($manager)->put(route('users.update_roles', $targetUser->id), [
            'roles' => [$superAdminRole->id],
        ]);
        $response->assertStatus(403);

        // محاولة تصعيد صلاحية عبر store
        $storeResp = $this->actingAs($manager)->post(route('users.store'), [
            'name' => 'مستخدم مصعد',
            'email' => 'escalated@sandoq.local',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'roles' => [$superAdminRole->id],
        ]);
        $storeResp->assertStatus(403);
    }

    public function test_update_roles_validates_roles_array_and_existing_ids(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $targetUser = User::factory()->create();

        // 1. Roles is string instead of array
        $response1 = $this->actingAs($superAdmin)->put(route('users.update_roles', $targetUser->id), [
            'roles' => 'abc',
        ]);
        $response1->assertSessionHasErrors(['roles']);

        // 2. Roles contains non-existent id
        $response2 = $this->actingAs($superAdmin)->put(route('users.update_roles', $targetUser->id), [
            'roles' => [99999],
        ]);
        $response2->assertSessionHasErrors(['roles.0']);
    }

    public function test_visiting_users_index_does_not_auto_grant_super_admin(): void
    {
        $perm = Permission::firstOrCreate(
            ['name' => 'users.manage'],
            ['display_name' => 'إدارة المستخدمين', 'group' => 'audit']
        );
        $role = Role::firstOrCreate(['name' => 'user_admin', 'display_name' => 'مسؤول الحسابات']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        $manager = User::factory()->create();
        $manager->roles()->attach($role->id);

        $this->assertFalse($manager->hasRole('super_admin'));

        $this->actingAs($manager)->get(route('settings.users.index'))->assertOk();

        $manager->refresh();
        $this->assertFalse($manager->hasRole('super_admin'));
    }

    public function test_login_page_does_not_contain_hardcoded_admin_credentials(): void
    {
        $response = $this->get(route('login'));
        $response->assertOk();

        $content = $response->getContent();
        $this->assertStringNotContainsString('admin123', $content);
        $this->assertStringNotContainsString('admin@sandoq.local', $content);
    }

    public function test_update_roles_validates_role_ids_exist(): void
    {
        $admin = $this->createSuperAdmin();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('users.update_roles', $targetUser->id), [
            'roles' => [999999],
        ]);

        $response->assertSessionHasErrors(['roles.0']);
    }

    public function test_cannot_revoke_super_admin_from_the_last_super_admin(): void
    {
        // نضمن وجود مدير نظام واحد فقط
        User::query()->delete();
        $soleAdmin = $this->createSuperAdmin();
        $accountantRole = Role::firstOrCreate(['name' => 'accountant', 'display_name' => 'محاسب مالي']);

        $response = $this->actingAs($soleAdmin)->put(route('users.update_roles', $soleAdmin->id), [
            'roles' => [$accountantRole->id],
        ]);

        $response->assertStatus(422);
        $response->assertSessionHasErrors(['roles']);

        $soleAdmin->refresh();
        $this->assertTrue($soleAdmin->hasRole('super_admin'));
    }

    public function test_cannot_destroy_the_last_super_admin(): void
    {
        User::query()->delete();
        $soleAdmin = $this->createSuperAdmin();
        $manager = User::factory()->create();
        $perm = Permission::firstOrCreate(['name' => 'users.manage'], ['display_name' => 'إدارة المستخدمين', 'group' => 'audit']);
        $managerRole = Role::firstOrCreate(['name' => 'user_admin', 'display_name' => 'مسؤول الحسابات']);
        $managerRole->permissions()->syncWithoutDetaching([$perm->id]);
        $manager->roles()->attach($managerRole->id);

        $response = $this->actingAs($manager)->delete(route('users.destroy', $soleAdmin->id));

        $response->assertStatus(422);
        $response->assertSessionHasErrors(['error']);

        $this->assertDatabaseHas('users', ['id' => $soleAdmin->id]);
    }

    /**
     * GOV-02: حظر إعادة تعيين كلمة مرور مدير عام النظام بواسطة مستخدم عادي يحمل users.manage
     */
    public function test_gov02_non_super_admin_cannot_reset_super_admin_password(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $manager = User::factory()->create();
        $perm = Permission::firstOrCreate(['name' => 'users.manage'], ['display_name' => 'إدارة المستخدمين', 'group' => 'audit']);
        $managerRole = Role::firstOrCreate(['name' => 'user_manager_role'], ['display_name' => 'مسؤول المستخدمين']);
        $managerRole->permissions()->syncWithoutDetaching([$perm->id]);
        $manager->roles()->attach($managerRole->id);

        // محاولة إعادة تعيين كلمة مرور super_admin -> 403
        $resSuper = $this->actingAs($manager)->put(route('users.reset_password', $superAdmin->id), [
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ]);
        $resSuper->assertStatus(403);

        // إعادة تعيين كلمة مرور مستخدم عادي -> تنجح
        $regularUser = User::factory()->create();
        $resRegular = $this->actingAs($manager)->put(route('users.reset_password', $regularUser->id), [
            'password' => 'new-secret-456',
            'password_confirmation' => 'new-secret-456',
        ]);
        $resRegular->assertRedirect();
        $resRegular->assertSessionHas('success');
    }

    /**
     * GOV-03: منع غير مدير النظام الأعلى من حذف حساب مدير نظام أعلى
     */
    public function test_gov03_non_super_admin_cannot_delete_super_admin_even_if_multiple_super_admins_exist(): void
    {
        $admin1 = $this->createSuperAdmin();
        $admin2 = $this->createSuperAdmin();

        $manager = User::factory()->create();
        $perm = Permission::firstOrCreate(['name' => 'users.manage'], ['display_name' => 'إدارة المستخدمين', 'group' => 'audit']);
        $managerRole = Role::firstOrCreate(['name' => 'user_manager_role_gov03'], ['display_name' => 'مسؤول المستخدمين']);
        $managerRole->permissions()->syncWithoutDetaching([$perm->id]);
        $manager->roles()->attach($managerRole->id);

        // محاولة مدير مستخدمين عادي حذف super_admin بوجود غيره
        $response = $this->actingAs($manager)->delete(route('users.destroy', $admin1->id));
        $response->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $admin1->id]);

        // مدير نظام أعلى يستطيع حذف super_admin آخر طالما بقي مدير نظام أعلى آخر
        $responseSuper = $this->actingAs($admin2)->delete(route('users.destroy', $admin1->id));
        $responseSuper->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $admin1->id]);
    }
}

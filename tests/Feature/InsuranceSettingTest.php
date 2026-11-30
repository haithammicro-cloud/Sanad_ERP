<?php

namespace Tests\Feature;

use App\Models\InsuranceSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InsuranceSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ins01_insurance_settings_routes_are_wired_and_accessible_with_permissions(): void
    {
        $role = Role::firstOrCreate(['name' => 'regular_staff'], ['display_name' => 'موظف']);
        $unprivilegedUser = User::factory()->create();
        $unprivilegedUser->roles()->sync([$role->id]);

        // 1. لا صلاحيات -> 403
        $this->actingAs($unprivilegedUser)->get(route('insurance.settings.index'))->assertStatus(403);
        $this->actingAs($unprivilegedUser)->post(route('insurance.settings.store'), [
            'category_name' => 'فئة الشباب',
            'age_from' => 20,
            'age_to' => 30,
            'discount_rate' => 1.00,
        ])->assertStatus(403);

        // 2. منح settings.view يسمح بالعرض
        $viewPerm = Permission::firstOrCreate(['name' => 'settings.view'], ['display_name' => 'عرض الإعدادات']);
        $role->permissions()->sync([$viewPerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $resp = $this->actingAs($unprivilegedUser)->get(route('insurance.settings.index'));
        $resp->assertStatus(200);
        $resp->assertSee('إعدادات الميزة التأمينية والشرائح العمرية');

        // 3. منح settings.rules.manage يسمح بالإضافة والحذف
        $managePerm = Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'إدارة القواعد']);
        $role->permissions()->sync([$viewPerm->id, $managePerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $storeResp = $this->actingAs($unprivilegedUser)->post(route('insurance.settings.store'), [
            'category_name' => 'فئة الشباب',
            'age_from' => 20,
            'age_to' => 30,
            'discount_rate' => 1.00,
        ]);
        $storeResp->assertRedirect(route('insurance.settings.index'));
        $this->assertDatabaseHas('insurance_settings', ['category_name' => 'فئة الشباب']);

        $setting = InsuranceSetting::where('category_name', 'فئة الشباب')->first();
        $deleteResp = $this->actingAs($unprivilegedUser)->delete(route('insurance.settings.destroy', $setting->id));
        $deleteResp->assertRedirect(route('insurance.settings.index'));
        $this->assertDatabaseMissing('insurance_settings', ['id' => $setting->id]);
    }

    public function test_ins02_overlapping_insurance_setting_intervals_are_rejected(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin_rules'], ['display_name' => 'مسؤول القواعد']);
        $managePerm = Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'إدارة القواعد']);
        $role->permissions()->sync([$managePerm->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        // 1. إضافة الشريحة الأولى (20 إلى 30)
        InsuranceSetting::create([
            'category_name' => 'شريحة أولى',
            'age_from' => 20,
            'age_to' => 30,
            'discount_rate' => 1.00,
            'is_active' => true,
        ]);

        // 2. محاولة إضافة شريحة متداخلة (25 إلى 35) يجب أن تُرفض
        $respOverlap = $this->actingAs($user)->post(route('insurance.settings.store'), [
            'category_name' => 'شريحة متداخلة',
            'age_from' => 25,
            'age_to' => 35,
            'discount_rate' => 0.95,
        ]);
        $respOverlap->assertSessionHasErrors(['age_from']);
        $this->assertDatabaseMissing('insurance_settings', ['category_name' => 'شريحة متداخلة']);

        // 3. إضافة شريحة غير متداخلة (31 إلى 40) تنجح
        $respClean = $this->actingAs($user)->post(route('insurance.settings.store'), [
            'category_name' => 'شريحة ثانية سليمة',
            'age_from' => 31,
            'age_to' => 40,
            'discount_rate' => 0.95,
        ]);
        $respClean->assertRedirect(route('insurance.settings.index'));
        $this->assertDatabaseHas('insurance_settings', ['category_name' => 'شريحة ثانية سليمة']);
    }
}

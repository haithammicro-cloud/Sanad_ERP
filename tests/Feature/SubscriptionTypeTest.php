<?php

namespace Tests\Feature;

use App\Models\SubscriptionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SubscriptionTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_st01_subscription_types_dead_routes_are_not_registered(): void
    {
        $this->assertFalse(Route::has('subscription.types.create'));
        $this->assertFalse(Route::has('subscription.types.show'));
        $this->assertFalse(Route::has('subscription.types.edit'));

        $this->assertTrue(Route::has('subscription.types.index'));
        $this->assertTrue(Route::has('subscription.types.store'));
        $this->assertTrue(Route::has('subscription.types.update'));
        $this->assertTrue(Route::has('subscription.types.destroy'));
    }

    public function test_st02_subscription_types_writing_routes_are_guarded_by_settings_rules_manage_and_index_by_settings_view(): void
    {
        $role = \App\Models\Role::firstOrCreate(['name' => 'regular_staff'], ['display_name' => 'موظف']);
        $unprivilegedUser = User::factory()->create();
        $unprivilegedUser->roles()->sync([$role->id]);

        // 1. لا صلاحيات -> 403
        $this->actingAs($unprivilegedUser)->get(route('subscription.types.index'))->assertStatus(403);
        $this->actingAs($unprivilegedUser)->post(route('subscription.types.store'), ['name' => 'نوع جديد'])->assertStatus(403);

        // 2. منح settings.view يسمح بالعرض فقط
        $viewPerm = \App\Models\Permission::firstOrCreate(['name' => 'settings.view'], ['display_name' => 'عرض الإعدادات']);
        $role->permissions()->sync([$viewPerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $this->actingAs($unprivilegedUser)->get(route('subscription.types.index'))->assertStatus(200);
        $this->actingAs($unprivilegedUser)->post(route('subscription.types.store'), ['name' => 'نوع جديد'])->assertStatus(403);

        // 3. منح settings.rules.manage يسمح بإنشاء نوع الاشتراك
        $managePerm = \App\Models\Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'إدارة القواعد']);
        $role->permissions()->sync([$viewPerm->id, $managePerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $this->actingAs($unprivilegedUser)->post(route('subscription.types.store'), ['name' => 'نوع جديد'])->assertRedirect();
        $this->assertDatabaseHas('subscription_types', ['name' => 'نوع جديد']);
    }

    public function test_st04_deleting_subscription_type_or_detail_with_linked_subscriptions_is_rejected(): void
    {
        $member = \App\Models\Member::create([
            'national_id' => '28001017777777',
            'name' => 'عضو الاشتراكات',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1980-01-01',
            'basic_salary' => 5000,
        ]);

        $typeWithSubs = SubscriptionType::create(['name' => 'نوع مرتبط باشتراكات']);
        \App\Models\MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $typeWithSubs->id,
            'year' => 2026,
            'month' => 5,
            'basic_salary' => 5000,
            'deduction_percentage' => 10.0,
            'subscription_amount' => 500,
            'is_paid' => true,
        ]);

        // 1. محاولة حذف نوع مرتبط باشتراكات تُرفض
        $resp = $this->delete(route('subscription.types.destroy', $typeWithSubs->id));
        $resp->assertSessionHas('error');
        $this->assertDatabaseHas('subscription_types', ['id' => $typeWithSubs->id]);

        // 2. نوع غير مرتبط باشتراكات يُحذف بنجاح
        $cleanType = SubscriptionType::create(['name' => 'نوع نظيف بلا اشتراكات']);
        $cleanResp = $this->delete(route('subscription.types.destroy', $cleanType->id));
        $cleanResp->assertSessionHas('success');
        $this->assertDatabaseMissing('subscription_types', ['id' => $cleanType->id]);
    }

    public function test_st03_store_and_update_persist_name_en_and_discount_percentage(): void
    {
        $role = \App\Models\Role::firstOrCreate(['name' => 'settings_manager'], ['display_name' => 'مدير إعدادات']);
        $perm = \App\Models\Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'إدارة القواعد']);
        $role->permissions()->sync([$perm->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        // 1. اختبار الإنشاء مع name_en و discount_percentage
        $response = $this->actingAs($user)->post(route('subscription.types.store'), [
            'name' => 'اشتراك استثنائي إضافي',
            'name_en' => 'Exceptional Additional Subscription',
            'discount_percentage' => 12.50,
        ]);
        $response->assertRedirect(route('subscription.types.index'));

        $type = SubscriptionType::where('name', 'اشتراك استثنائي إضافي')->first();
        $this->assertNotNull($type);
        $this->assertEquals('Exceptional Additional Subscription', $type->name_en);
        $this->assertEquals(12.50, (float) $type->discount_percentage);

        // 2. اختبار التعديل مع تحديث name_en و discount_percentage
        $updateResp = $this->actingAs($user)->put(route('subscription.types.update', $type->id), [
            'name' => 'اشتراك استثنائي معدل',
            'name_en' => 'Modified Exceptional Subscription',
            'discount_percentage' => 15.00,
        ]);
        $updateResp->assertRedirect(route('subscription.types.index'));

        $type->refresh();
        $this->assertEquals('اشتراك استثنائي معدل', $type->name);
        $this->assertEquals('Modified Exceptional Subscription', $type->name_en);
        $this->assertEquals(15.00, (float) $type->discount_percentage);
    }

    public function test_st05_subscription_details_crud_via_eloquent_with_existence_validation_and_i18n(): void
    {
        $role = \App\Models\Role::firstOrCreate(['name' => 'settings_manager'], ['display_name' => 'مدير إعدادات']);
        $perm = \App\Models\Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'إدارة القواعد']);
        $role->permissions()->sync([$perm->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        $type = SubscriptionType::create(['name' => 'اشتراك تجريبي للبنود']);

        // 1. محاولة إضافة بند لنوع غير موجود يرجع 404 لا 500
        $notFoundResp = $this->actingAs($user)->post(route('subscription.details.store', 999999), [
            'name' => 'بند شبحي',
        ]);
        $notFoundResp->assertStatus(404);

        // 2. إضافة بند بنجاح مع name_en عبر علاقة النموذج
        $createResp = $this->actingAs($user)->post(route('subscription.details.store', $type->id), [
            'name' => 'حصة العضو الأساسية',
            'name_en' => 'Member Primary Share',
        ]);
        $createResp->assertSessionHas('success');

        $detail = \App\Models\SubscriptionDetail::where('name', 'حصة العضو الأساسية')->first();
        $this->assertNotNull($detail);
        $this->assertEquals($type->id, $detail->subscription_type_id);
        $this->assertEquals('Member Primary Share', $detail->name_en);

        // 3. تعديل البند مع name_en
        $updateResp = $this->actingAs($user)->put(route('subscription.details.update', $detail->id), [
            'name' => 'حصة العضو المعدلة',
            'name_en' => 'Updated Member Share',
        ]);
        $updateResp->assertSessionHas('success');

        $detail->refresh();
        $this->assertEquals('حصة العضو المعدلة', $detail->name);
        $this->assertEquals('Updated Member Share', $detail->name_en);

        // 4. حذف بند غير مرتبط باشتراكات يُحذف بنجاح
        $deleteResp = $this->actingAs($user)->delete(route('subscription.details.destroy', $detail->id));
        $deleteResp->assertSessionHas('success');
        $this->assertDatabaseMissing('subscription_details', ['id' => $detail->id]);
    }
}

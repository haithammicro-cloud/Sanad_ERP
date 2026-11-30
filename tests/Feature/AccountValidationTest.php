<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_creation_validates_type_and_parent_id(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // 1. نوع غير صالح (خارج in:asset,liability,equity,revenue,expense)
        $invalidTypeResponse = $this->post(route('accounts.store'), [
            'code' => '9999',
            'name' => 'حساب اختبار خاطئ',
            'type' => 'bogus_type',
        ]);
        $invalidTypeResponse->assertSessionHasErrors('type');

        // 2. معرّف أب غير موجود
        $invalidParentResponse = $this->post(route('accounts.store'), [
            'code' => '9998',
            'name' => 'حساب اختبار أب وهمي',
            'type' => 'asset',
            'parent_id' => 999999,
        ]);
        $invalidParentResponse->assertSessionHasErrors('parent_id');

        // 3. إضافة حساب صحيح بنوع معتمد
        $validResponse = $this->post(route('accounts.store'), [
            'code' => '1199',
            'name' => 'حساب أصول تجريبي معتمد',
            'type' => 'asset',
        ]);
        $validResponse->assertRedirect();
        $validResponse->assertSessionHas('success');

        $this->assertDatabaseHas('accounts', [
            'code' => '1199',
            'name' => 'حساب أصول تجريبي معتمد',
            'type' => 'asset',
            'is_active' => 1,
        ]);
    }

    public function test_account_store_rejects_duplicate_code(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        Account::create([
            'code' => '1201',
            'name' => 'حساب أصلي',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $response = $this->post(route('accounts.store'), [
            'code' => '1201',
            'name' => 'حساب مكرر بنفس الكود',
            'type' => 'asset',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertEquals(1, Account::where('code', '1201')->count());
    }

    public function test_account_update_successfully_persists_changes(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $account = Account::create([
            'code' => '1301',
            'name' => 'حساب قديم قبل التعديل',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $response = $this->put(route('accounts.update', $account->id), [
            'code' => '1301-MOD',
            'name' => 'حساب محدث بعد التعديل',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'code' => '1301-MOD',
            'name' => 'حساب محدث بعد التعديل',
        ]);
    }

    public function test_acc01_update_without_is_active_preserves_current_active_status(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $account = Account::create([
            'code' => '1305',
            'name' => 'حساب نشط للاختبار',
            'type' => 'asset',
            'is_active' => true,
        ]);

        // 1. تحديث جزئي بحذف حقل is_active تماماً لا يعطل الحساب
        $response = $this->put(route('accounts.update', $account->id), [
            'code' => '1305-UPD',
            'name' => 'حساب نشط بعد التحديث الجزئي',
        ]);
        $response->assertRedirect();

        $account->refresh();
        $this->assertTrue((bool) $account->is_active);
        $this->assertEquals('1305-UPD', $account->code);

        // 2. إرسال is_active صراحة بـ 0 يُعطّل الحساب
        $deactivateResp = $this->put(route('accounts.update', $account->id), [
            'code' => '1305-UPD',
            'name' => 'حساب معطل بعد التحديث الصريح',
            'is_active' => 0,
        ]);
        $deactivateResp->assertRedirect();

        $account->refresh();
        $this->assertFalse((bool) $account->is_active);

        // 3. تحديث جزئي آخر دون إرسال is_active يحافظ على كونه معطلاً
        $keepDeactivatedResp = $this->put(route('accounts.update', $account->id), [
            'code' => '1305-UPD2',
            'name' => 'حساب ما زال معطلاً',
        ]);
        $keepDeactivatedResp->assertRedirect();

        $account->refresh();
        $this->assertFalse((bool) $account->is_active);
    }

    public function test_account_destroy_is_blocked_when_journal_entry_lines_exist(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $account = Account::create([
            'code' => '1401',
            'name' => 'حساب بنك عليه حركات',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $entry = \App\Models\JournalEntry::create([
            'date' => '2026-09-01',
            'description' => 'قيد تجريبي لحماية شجرة الحسابات',
        ]);

        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $account->id,
            'debit' => 500.00,
            'credit' => 0.00,
        ]);

        $response = $this->delete(route('accounts.destroy', $account->id));
        $response->assertSessionHasErrors('error');

        // التأكد من بقاء الحساب في قاعدة البيانات وعدم حذفه
        $this->assertDatabaseHas('accounts', [
            'id' => $account->id,
            'code' => '1401',
        ]);
    }

    public function test_account_destroy_is_blocked_when_children_exist(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $parent = Account::create([
            'code' => '1500',
            'name' => 'حساب أب رئيسي',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $child = Account::create([
            'code' => '1501',
            'name' => 'حساب فرعي تابع للأب',
            'type' => 'asset',
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);

        $response = $this->delete(route('accounts.destroy', $parent->id));
        $response->assertSessionHasErrors('error');

        $this->assertDatabaseHas('accounts', [
            'id' => $parent->id,
        ]);
    }

    public function test_account_destroy_succeeds_when_unused(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $account = Account::create([
            'code' => '1601',
            'name' => 'حساب غير مستخدم يمكن حذفه',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $response = $this->delete(route('accounts.destroy', $account->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('accounts', [
            'id' => $account->id,
        ]);
    }

    public function test_acc03_accounts_index_is_guarded_by_view_accounts_permission(): void
    {
        $role = Role::firstOrCreate(['name' => 'plain_staff'], ['display_name' => 'موظف عادي']);
        $plainUser = User::factory()->create();
        $plainUser->roles()->sync([$role->id]);

        // 1. مستخدم عادي بدون صلاحيات محاسبية -> 403 Forbidden
        $this->actingAs($plainUser)->get(route('accounts.index'))->assertStatus(403);

        // 2. منح صلاحية accounts.view -> 200 OK
        $viewPerm = \App\Models\Permission::firstOrCreate(['name' => 'accounts.view'], ['display_name' => 'عرض شجرة الحسابات']);
        $role->permissions()->sync([$viewPerm->id]);
        $plainUser->unsetRelation('roles');

        $this->actingAs($plainUser)->get(route('accounts.index'))->assertStatus(200);

        // 3. منح صلاحية accounts.manage -> 200 OK
        $managePerm = \App\Models\Permission::firstOrCreate(['name' => 'accounts.manage'], ['display_name' => 'إدارة الحسابات']);
        $role->permissions()->sync([$managePerm->id]);
        $plainUser->unsetRelation('roles');

        $this->actingAs($plainUser)->get(route('accounts.index'))->assertStatus(200);

        // 4. المدير العام -> 200 OK
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin)->get(route('accounts.index'))->assertStatus(200);
    }

    public function test_acc04_destroy_blocks_deletion_of_operationally_mapped_accounts(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // 1. حساب تشغيلي سيادي ثابت (1101) حتى لو لم تسجل عليه قيود بعد
        $bankAccount = Account::create([
            'code' => '1101',
            'name' => 'البنك الرئيسي للصندوق',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $bankDeleteResp = $this->delete(route('accounts.destroy', $bankAccount->id));
        $bankDeleteResp->assertSessionHasErrors('error');
        $this->assertDatabaseHas('accounts', ['id' => $bankAccount->id]);

        // 2. حساب مخصص مُسند في خريطة العمليات بملف الصندوق
        $customMappedAccount = Account::create([
            'code' => '9876',
            'name' => 'حساب عمليات مخصص',
            'type' => 'expense',
            'is_active' => true,
        ]);

        $profile = \App\Models\FundProfile::current();
        if (! $profile) {
            $profile = \App\Models\FundProfile::create([
                'fund_name' => 'صندوق التأمين الخاص',
                'account_mappings' => ['special_operation' => $customMappedAccount->id],
            ]);
        } else {
            $mappings = $profile->account_mappings ?? [];
            $mappings['special_operation'] = $customMappedAccount->id;
            $profile->update(['account_mappings' => $mappings]);
        }

        $customDeleteResp = $this->delete(route('accounts.destroy', $customMappedAccount->id));
        $customDeleteResp->assertSessionHasErrors('error');
        $this->assertDatabaseHas('accounts', ['id' => $customMappedAccount->id]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\BylawVersion;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SettingsSandboxAndRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function grantPermission(User $user, string $permissionName): void
    {
        $perm = Permission::firstOrCreate(
            ['name' => $permissionName],
            ['display_name' => $permissionName, 'group' => 'settings']
        );
        $role = Role::firstOrCreate(['name' => 'manager_'.md5($permissionName), 'display_name' => 'مدير مخصص']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->grantPermission($this->admin, 'settings.view');
        $this->grantPermission($this->admin, 'settings.globals.manage');
        $this->actingAs($this->admin);

        // تحميل الإعدادات الأساسية
        Artisan::call('fund:restore-settings');
    }

    public function test_can_download_reference_word_document(): void
    {
        $response = $this->get(route('settings.reference_doc.download'));
        $response->assertStatus(200);
        $response->assertHeader('content-disposition');
    }

    public function test_can_empty_and_restore_settings_via_web_routes(): void
    {
        $this->assertGreaterThan(0, Setting::count());
        $this->assertGreaterThan(0, BylawVersion::count());

        // 1. تفريغ الإعدادات عبر الويب
        $emptyResponse = $this->post(route('settings.sandbox.empty'));
        $emptyResponse->assertRedirect();
        $emptyResponse->assertSessionHas('warning');

        $this->assertEquals(0, Setting::count());
        $this->assertEquals(0, BylawVersion::count());

        // 2. استعادة الإعدادات عبر الويب
        $restoreResponse = $this->post(route('settings.sandbox.restore'));
        $restoreResponse->assertRedirect();
        $restoreResponse->assertSessionHas('success');

        $this->assertEquals(31, Setting::count());
        $this->assertEquals(2, BylawVersion::count());
    }

    public function test_artisan_commands_empty_and_restore_successfully(): void
    {
        // 1. أمر التفريغ
        $exitCodeEmpty = Artisan::call('fund:empty-settings', ['--force' => true]);
        $this->assertEquals(0, $exitCodeEmpty);
        $this->assertEquals(0, Setting::count());

        // 2. أمر الاسترجاع
        $exitCodeRestore = Artisan::call('fund:restore-settings');
        $this->assertEquals(0, $exitCodeRestore);
        $this->assertEquals(31, Setting::count());
        $this->assertEquals(2, BylawVersion::count());
    }

    /**
     * SG-01: التحقق من حظر تفريغ الإعدادات في بيئة الإنتاج ما لم يُسمح بذلك صراحة
     */
    public function test_empty_settings_command_blocks_production_environment_without_explicit_flag(): void
    {
        $this->app['env'] = 'production';

        // محاولة التفريغ بدون علم الإنتاج: يجب أن يفشل
        $exitBlocked = Artisan::call('fund:empty-settings', ['--force' => true]);
        $this->assertEquals(1, $exitBlocked);

        // التفريغ مع علم الإنتاج الصريح: ينجح
        $exitAllowed = Artisan::call('fund:empty-settings', ['--force' => true, '--allow-production' => true]);
        $this->assertEquals(0, $exitAllowed);
    }

    /**
     * SG-01 & SG-02: حفظ نسخة أمان تلقائية واسترجاع التخصيصات الحقيقية للمستخدم بدقة
     */
    public function test_empty_settings_creates_snapshot_and_restores_custom_user_data(): void
    {
        // 1. تخصيص قيمة محددة للمستخدم
        Setting::updateOrCreate(
            ['key' => 'loan_interest_rate'],
            ['value' => '19.75', 'display_name' => 'فائدة مخصصة', 'type' => 'decimal']
        );

        // 2. تفريغ الإعدادات مع أخذ نسخة أمان تلقائية
        $exitEmpty = Artisan::call('fund:empty-settings', ['--force' => true]);
        $this->assertEquals(0, $exitEmpty);
        $this->assertEquals(0, Setting::count());

        $snapshotFile = storage_path('app/settings_snapshots/settings_snapshot_latest.json');
        $this->assertFileExists($snapshotFile);

        // 3. استرجاع من النسخة الاحتياطية المأخوذة
        $exitRestore = Artisan::call('fund:restore-settings', ['--from-backup' => true]);
        $this->assertEquals(0, $exitRestore);

        // التحقق من استرجاع القيمة المخصصة (19.75) بدلاً من إعادة تعيينها لقيم المصنع (12.5)
        $restoredValue = Setting::where('key', 'loan_interest_rate')->value('value');
        $this->assertEquals('19.75', $restoredValue);

        // 4. استرجاع قيم المصنع اللائحية (Factory Defaults)
        $exitFactory = Artisan::call('fund:restore-settings', ['--factory-defaults' => true]);
        $this->assertEquals(0, $exitFactory);
        $factoryValue = Setting::where('key', 'loan_interest_rate')->value('value');
        $this->assertEquals('12.50', $factoryValue);
    }
}

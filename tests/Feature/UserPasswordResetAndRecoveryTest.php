<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserPasswordResetAndRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    public function test_admin_can_reset_user_password_via_web_and_preserve_roles(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام العام']);
        $admin->roles()->attach($adminRole->id);

        $employee = User::factory()->create(['password' => Hash::make('old_password_123')]);
        $accountantRole = Role::firstOrCreate(['name' => 'accountant', 'display_name' => 'محاسب عام']);
        $employee->roles()->attach($accountantRole->id);

        $this->assertTrue(Hash::check('old_password_123', $employee->password));
        $this->assertTrue($employee->roles->contains('id', $accountantRole->id));

        $response = $this->actingAs($admin)->put(route('users.reset_password', $employee->id), [
            'password' => 'new_secure_pass_456',
            'password_confirmation' => 'new_secure_pass_456',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $employee->refresh();
        $this->assertTrue(Hash::check('new_secure_pass_456', $employee->password));
        $this->assertFalse(Hash::check('old_password_123', $employee->password));

        // التأكد من الحفاظ التام 100% على الصلاحيات والأدوار
        $this->assertTrue($employee->roles->contains('id', $accountantRole->id));
        $this->assertCount(1, $employee->roles);
    }

    public function test_reset_password_requires_confirmation_and_minimum_length(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام العام']);
        $admin->roles()->attach($adminRole->id);

        $employee = User::factory()->create();

        // 1. عدم تطابق التأكيد
        $response1 = $this->actingAs($admin)->put(route('users.reset_password', $employee->id), [
            'password' => 'secret123',
            'password_confirmation' => 'mismatch123',
        ]);
        $response1->assertSessionHasErrors('password');

        // 2. كلمة مرور أقصر من 6 خانات
        $response2 = $this->actingAs($admin)->put(route('users.reset_password', $employee->id), [
            'password' => '12345',
            'password_confirmation' => '12345',
        ]);
        $response2->assertSessionHasErrors('password');
    }

    public function test_emergency_artisan_command_rejects_invalid_pin_and_logs_security_alert(): void
    {
        Config::set('sanad.emergency_pin', '987654');
        $user = User::factory()->create(['email' => 'victim@sanad.test', 'password' => Hash::make('original_pass')]);

        $this->artisan('sanad:reset-password', [
            'email' => 'victim@sanad.test',
            'password' => 'hacked_password_999',
            '--pin' => 'wrong_pin_000',
        ])
            ->expectsOutputToContain('[رفض أمني] رمز الأمان الرئيسي غير صحيح')
            ->assertFailed();

        // التحقق من عدم تغيير كلمة المرور
        $user->refresh();
        $this->assertTrue(Hash::check('original_pass', $user->password));

        // التحقق من تسجيل محاولة الدخول غير المصرح به في سجل التدقيق الجنائي
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'security_alert_unauthorized_cli_recovery',
            'response_status' => 403,
        ]);
    }

    public function test_emergency_artisan_command_resets_password_with_valid_pin_and_preserves_roles(): void
    {
        Config::set('sanad.emergency_pin', '5481994');
        $user = User::factory()->create(['email' => 'auditor@sanad.test']);
        $auditorRole = Role::firstOrCreate(['name' => 'auditor', 'display_name' => 'مراجع مالي']);
        $user->roles()->attach($auditorRole->id);

        $this->artisan('sanad:reset-password', [
            'email' => 'auditor@sanad.test',
            'password' => 'new_emergency_pwd',
            '--pin' => '5481994',
        ])
            ->expectsOutputToContain('مصادقة أمنية معتمدة')
            ->expectsOutputToContain('تم تغيير كلمة المرور للمستخدم')
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue(Hash::check('new_emergency_pwd', $user->password));
        $this->assertTrue($user->roles->contains('id', $auditorRole->id));

        // التحقق من التوثيق الجنائي للعملية الناجحة
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'emergency_password_reset_success',
            'auditable_id' => $user->id,
            'response_status' => 200,
        ]);
    }

    public function test_emergency_artisan_command_with_make_admin_option(): void
    {
        Config::set('sanad.emergency_pin', '5481994');
        $user = User::factory()->create(['email' => 'admin_lost@sanad.test']);

        $this->artisan('sanad:reset-password', [
            'email' => 'admin_lost@sanad.test',
            'password' => 'admin_strong_pass_2026',
            '--pin' => '5481994',
            '--make-admin' => true,
        ])
            ->expectsOutputToContain('تم إسناد دور [مدير النظام العام (Super Admin)]')
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue(Hash::check('admin_strong_pass_2026', $user->password));
        $this->assertTrue($user->hasRole('super_admin'));
    }

    public function test_emergency_artisan_command_fails_if_pin_is_unconfigured(): void
    {
        Config::set('sanad.emergency_pin', null);
        $user = User::factory()->create(['email' => 'victim@sanad.test']);

        $this->artisan('sanad:reset-password', [
            'email' => 'victim@sanad.test',
            'password' => 'some_password_123',
            '--pin' => '5481994',
        ])
            ->expectsOutputToContain('[خطأ أمني فادح] رمز الأمان الرئيسي SANAD_EMERGENCY_PIN غير محدد')
            ->assertFailed();
    }

    public function test_emergency_artisan_command_blocks_default_or_weak_pin_in_production(): void
    {
        Config::set('sanad.emergency_pin', '5481994');
        $this->app->detectEnvironment(fn() => 'production');

        $user = User::factory()->create(['email' => 'victim_prod@sanad.test']);

        $this->artisan('sanad:reset-password', [
            'email' => 'victim_prod@sanad.test',
            'password' => 'some_password_123',
            '--pin' => '5481994',
        ])
            ->expectsOutputToContain('[رفض أمني] يُحظر استخدام الرمز الافتراضي (5481994) أو رمز أقل من 8 خانات في بيئة الإنتاج')
            ->assertFailed();
    }

    public function test_emergency_artisan_command_succeeds_in_production_with_strong_pin(): void
    {
        $strongPin = 'StrongSecretPin2026!';
        Config::set('sanad.emergency_pin', $strongPin);
        $this->app->detectEnvironment(fn() => 'production');

        $user = User::factory()->create(['email' => 'victim_prod_success@sanad.test']);

        $this->artisan('sanad:reset-password', [
            'email' => 'victim_prod_success@sanad.test',
            'password' => 'some_strong_pwd_123',
            '--pin' => $strongPin,
        ])
            ->expectsOutputToContain('مصادقة أمنية معتمدة')
            ->assertSuccessful();
    }
}

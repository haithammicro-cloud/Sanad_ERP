<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SessionAndPasswordLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_password_change_requires_correct_current_password_and_updates_password_and_invalidates_other_sessions(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
            'remember_token' => 'original-remember-token',
        ]);

        $this->actingAs($user);

        // 1. محاولة التغيير بكلمة مرور حالية خاطئة
        $failResponse = $this->put(route('profile.update_password'), [
            'current_password' => 'WrongPassword!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $failResponse->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('OldPassword123!', $user->fresh()->password));

        // 2. محاولة التغيير بنفس كلمة المرور الحالية
        $sameResponse = $this->put(route('profile.update_password'), [
            'current_password' => 'OldPassword123!',
            'password' => 'OldPassword123!',
            'password_confirmation' => 'OldPassword123!',
        ]);

        $sameResponse->assertSessionHasErrors('password');

        // 3. التغيير الصحيح مع الحفاظ على الجلسة الحالية وإبطال الجلسات الأخرى
        $currentSessionId = 'mycurrentsessionid1234567890123456789012';
        $otherSessionId = 'other-device-session-' . Str::random(10);
        $unrelatedSessionId = 'unrelated-session-' . Str::random(10);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                [
                    'id' => $currentSessionId,
                    'user_id' => $user->id,
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Current Browser',
                    'payload' => 'payload1',
                    'last_activity' => time(),
                ],
                [
                    'id' => $otherSessionId,
                    'user_id' => $user->id,
                    'ip_address' => '192.168.1.100',
                    'user_agent' => 'Other Browser',
                    'payload' => 'payload2',
                    'last_activity' => time(),
                ],
                [
                    'id' => $unrelatedSessionId,
                    'user_id' => 999999,
                    'ip_address' => '10.0.0.50',
                    'user_agent' => 'Other User Browser',
                    'payload' => 'payload3',
                    'last_activity' => time(),
                ],
            ]);
        }

        $successResponse = $this->withCookie(config('session.cookie'), $currentSessionId)
            ->put(route('profile.update_password'), [
                'current_password' => 'OldPassword123!',
                'password' => 'NewSecurePassword123!',
                'password_confirmation' => 'NewSecurePassword123!',
            ]);

        $successResponse->assertRedirect();
        $successResponse->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecurePassword123!', $user->password));
        $this->assertNotEquals('original-remember-token', $user->remember_token);

        if (Schema::hasTable('sessions')) {
            // التحقق من حذف الجلسة الأخرى وبقاء الجلسة الحالية وجلسة المستخدم الآخر
            $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
            $this->assertDatabaseHas('sessions', ['id' => $currentSessionId]);
            $this->assertDatabaseHas('sessions', ['id' => $unrelatedSessionId]);
        }

        // التحقق من تسجيل الحركة في سجل التدقيق
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'self_change_password',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
        ]);
    }

    public function test_admin_reset_password_rotates_remember_token_and_invalidates_all_sessions_of_user(): void
    {
        $admin = $this->createSuperAdmin();
        $targetUser = User::factory()->create([
            'password' => Hash::make('TargetOldPassword123!'),
            'remember_token' => 'target-old-remember-token',
        ]);

        $sessionId1 = 'sess-1-' . Str::random(10);
        $sessionId2 = 'sess-2-' . Str::random(10);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                [
                    'id' => $sessionId1,
                    'user_id' => $targetUser->id,
                    'ip_address' => '10.0.0.1',
                    'user_agent' => 'Mobile',
                    'payload' => 'payload-mobile',
                    'last_activity' => time(),
                ],
                [
                    'id' => $sessionId2,
                    'user_id' => $targetUser->id,
                    'ip_address' => '10.0.0.2',
                    'user_agent' => 'Desktop',
                    'payload' => 'payload-desktop',
                    'last_activity' => time(),
                ],
            ]);
        }

        $response = $this->actingAs($admin)->put(route('users.reset_password', $targetUser->id), [
            'password' => 'AdminForcedNewPassword123!',
            'password_confirmation' => 'AdminForcedNewPassword123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $targetUser->refresh();
        $this->assertTrue(Hash::check('AdminForcedNewPassword123!', $targetUser->password));
        $this->assertNotEquals('target-old-remember-token', $targetUser->remember_token);

        if (Schema::hasTable('sessions')) {
            // يجب حذف كافة جلسات المستخدم المستهدف
            $this->assertDatabaseMissing('sessions', ['user_id' => $targetUser->id]);
        }

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'admin_reset_password',
            'auditable_type' => User::class,
            'auditable_id' => $targetUser->id,
        ]);
    }

    public function test_forgot_password_flow_and_token_based_password_reset(): void
    {
        auth()->logout();

        $user = User::factory()->create([
            'email' => 'member.test@sanad.org',
            'password' => Hash::make('OldForgottenPassword123!'),
            'remember_token' => 'original-token',
        ]);

        // 1. عرض شاشة نسيت كلمة المرور
        $getFormResponse = $this->get(route('password.request'));
        $getFormResponse->assertStatus(200);
        $getFormResponse->assertSee('استعادة كلمة المرور');

        // 2. إرسال طلب استعادة كلمة المرور
        $postEmailResponse = $this->post(route('password.email'), [
            'email' => 'member.test@sanad.org',
        ]);

        $postEmailResponse->assertRedirect();
        $postEmailResponse->assertSessionHas('status');

        $resetRecord = DB::table('password_reset_tokens')->where('email', 'member.test@sanad.org')->first();
        $this->assertNotNull($resetRecord);

        // 3. محاكاة وجود جلسة سابقة للمستخدم
        $oldSessionId = 'old-user-session-' . Str::random(8);
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                'id' => $oldSessionId,
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Old Device',
                'payload' => 'payload',
                'last_activity' => time(),
            ]);
        }

        // توليد رمز معروف للاختبار
        $plainToken = Str::random(64);
        DB::table('password_reset_tokens')->where('email', 'member.test@sanad.org')->update([
            'token' => Hash::make($plainToken),
            'created_at' => now(),
        ]);

        // 4. عرض شاشة إعادة تعيين كلمة المرور عبر الرمز
        $getResetResponse = $this->get(route('password.reset', ['token' => $plainToken, 'email' => 'member.test@sanad.org']));
        $getResetResponse->assertStatus(200);
        $getResetResponse->assertSee('تعيين كلمة المرور الجديدة');

        // 5. محاولة إعادة التعيين برمز خاطئ
        $badTokenResponse = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => 'member.test@sanad.org',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $badTokenResponse->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('OldForgottenPassword123!', $user->fresh()->password));

        // 6. إعادة التعيين بالرمز الصحيح
        $goodResetResponse = $this->post(route('password.update'), [
            'token' => $plainToken,
            'email' => 'member.test@sanad.org',
            'password' => 'BrandNewPassword123!',
            'password_confirmation' => 'BrandNewPassword123!',
        ]);

        $goodResetResponse->assertRedirect(route('login'));
        $goodResetResponse->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPassword123!', $user->password));
        $this->assertNotEquals('original-token', $user->remember_token);

        // تم حذف سجل الرمز من جدول password_reset_tokens
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'member.test@sanad.org']);

        // تم إبطال وحذف أي جلسات للمستخدم في جدول sessions
        if (Schema::hasTable('sessions')) {
            $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        }
    }

    public function test_forgot_password_rejects_expired_token(): void
    {
        auth()->logout();

        $user = User::factory()->create([
            'email' => 'expired.test@sanad.org',
            'password' => Hash::make('PasswordBeforeExpiry!'),
        ]);

        $plainToken = Str::random(64);
        DB::table('password_reset_tokens')->insert([
            'email' => 'expired.test@sanad.org',
            'token' => Hash::make($plainToken),
            'created_at' => Carbon::now()->subMinutes(61), // منتهي الصلاحية (> 60 دقيقة)
        ]);

        $response = $this->post(route('password.update'), [
            'token' => $plainToken,
            'email' => 'expired.test@sanad.org',
            'password' => 'NewPasswordShouldFail!',
            'password_confirmation' => 'NewPasswordShouldFail!',
        ]);

        $response->assertSessionHasErrors('email');
        // تأكيد حذف الرمز المنتهي الصلاحية
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'expired.test@sanad.org']);
        $this->assertTrue(Hash::check('PasswordBeforeExpiry!', $user->fresh()->password));
    }
}

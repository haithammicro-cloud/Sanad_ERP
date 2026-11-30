<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginRateLimiterTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    public function test_login_attempts_are_throttled_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'throttletest@sanad.test',
            'password' => Hash::make('correct_password'),
        ]);

        // 5 محاولات فاشلة بكلمة مرور خاطئة
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->post('/login', [
                'email' => 'throttletest@sanad.test',
                'password' => 'wrong_password_'.$i,
            ]);

            // يجب أن تُعاد توجيه مع خطأ
            $response->assertStatus(302);
            $response->assertSessionHasErrors('email');
        }

        // المحاولة السادسة يجب أن تُحظر برمز 429 Too Many Requests
        $response6 = $this->post('/login', [
            'email' => 'throttletest@sanad.test',
            'password' => 'wrong_password_6',
        ]);

        $response6->assertStatus(429);
        $this->assertEquals('5', (string) $response6->headers->get('x-ratelimit-limit'));
        $this->assertEquals('0', (string) $response6->headers->get('x-ratelimit-remaining'));
    }

    public function test_user_can_login_successfully_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'successlogin@sanad.test',
            'password' => Hash::make('ValidSecretPassword123!'),
        ]);

        $response = $this->post('/login', [
            'email' => 'successlogin@sanad.test',
            'password' => 'ValidSecretPassword123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_can_logout_via_http_post(): void
    {
        $user = User::factory()->create([
            'email' => 'logoutuser@sanad.test',
        ]);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}

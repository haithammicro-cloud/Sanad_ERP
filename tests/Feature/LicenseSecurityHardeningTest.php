<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Licensing\HardwareFingerprintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_anonymous_status_call_redacts_hwid(): void
    {
        auth()->logout();

        $response = $this->getJson(route('license.status'));

        $response->assertStatus(200);
        $response->assertJson([
            'hwid' => null,
        ]);
        $response->assertJsonStructure([
            'is_activated',
            'status',
            'message',
            'hwid',
            'ownership',
        ]);
    }

    public function test_status_call_returns_hwid_after_activation_session_initiated(): void
    {
        auth()->logout();

        // 1. Visit activation form to start activation session
        $this->get(route('license.activate'));

        // 2. Call status within same session
        $response = $this->getJson(route('license.status'));

        $response->assertStatus(200);
        $expectedHwid = HardwareFingerprintService::getHwid();
        $this->assertEquals($expectedHwid, $response->json('hwid'));
    }

    public function test_authenticated_user_can_view_hwid_in_status(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->getJson(route('license.status'));

        $response->assertStatus(200);
        $expectedHwid = HardwareFingerprintService::getHwid();
        $this->assertEquals($expectedHwid, $response->json('hwid'));
    }

    public function test_license_activation_rate_limiting_triggers_429_after_5_attempts(): void
    {
        auth()->logout();

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('license.store'), [
                'serial_key' => 'INVALID-KEY-TEST-'.$i,
            ]);
            $this->assertNotEquals(429, $response->status(), "Attempt {$i} was unexpectedly rate limited.");
        }

        // 6th attempt within the same minute should be throttled (HTTP 429)
        $rateLimitedResponse = $this->post(route('license.store'), [
            'serial_key' => 'INVALID-KEY-TEST-6',
        ]);

        $this->assertEquals(429, $rateLimitedResponse->status(), '6th attempt must return HTTP 429 Too Many Requests');
    }
}

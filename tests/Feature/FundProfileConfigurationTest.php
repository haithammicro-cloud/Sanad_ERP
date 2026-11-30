<?php

namespace Tests\Feature;

use App\Models\FundProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundProfileConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_init_fund_profile_creates_profile_with_is_configured_flag(): void
    {
        $exitCode = $this->artisan('sanad:init-fund-profile')->run();
        $this->assertEquals(0, $exitCode);

        $profile = FundProfile::current();
        $this->assertNotNull($profile);
        $this->assertFalse($profile->isConfigured());
        $this->assertFalse((bool) $profile->is_configured);
    }

    public function test_init_fund_profile_with_configured_flag_marks_as_configured(): void
    {
        $exitCode = $this->artisan('sanad:init-fund-profile', ['--configured' => true])->run();
        $this->assertEquals(0, $exitCode);

        $profile = FundProfile::current();
        $this->assertNotNull($profile);
        $this->assertTrue($profile->isConfigured());
        $this->assertTrue((bool) $profile->is_configured);
    }
}

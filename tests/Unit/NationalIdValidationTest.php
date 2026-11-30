<?php

namespace Tests\Unit;

use App\Services\NationalIdService;
use Tests\TestCase;

class NationalIdValidationTest extends TestCase
{
    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    public function test_rejects_invalid_month_13()
    {
        // 31513010108958 has month 13
        $res = NationalIdService::validate('31513010108958');
        $this->assertFalse($res['is_valid']);
        $this->assertStringContainsString('شهر الميلاد', $res['error']);
    }

    public function test_rejects_invalid_day_32()
    {
        // 31501320108958 has day 32
        $res = NationalIdService::validate('31501320108958');
        $this->assertFalse($res['is_valid']);
        $this->assertStringContainsString('يوم الميلاد', $res['error']);
    }

    public function test_rejects_invalid_century_digit()
    {
        // 18401010108958 starts with 1
        $res = NationalIdService::validate('18401010108958');
        $this->assertFalse($res['is_valid']);
    }

    public function test_rejects_invalid_governorate_code()
    {
        // 28401019908958 has governorate 99
        $res = NationalIdService::validate('28401019908958');
        $this->assertFalse($res['is_valid']);
        $this->assertStringContainsString('المحافظة', $res['error']);
    }

    public function test_rejects_under_18_years_old()
    {
        // 31501130108958 is born 2015-01-13 (11 years old)
        $res = NationalIdService::validate('31501130108958');
        $this->assertFalse($res['is_valid']);
        $this->assertStringContainsString('السن القانوني', $res['error']);
    }

    public function test_accepts_valid_egyptian_national_id()
    {
        // 28408190100973: born 1984-08-19, Cairo (01), male, age ~42
        $res = NationalIdService::validate('28408190100973');
        $this->assertTrue($res['is_valid']);
        $this->assertNull($res['error']);
        $this->assertEquals('1984-08-19', $res['data']['birth_date']);
        $this->assertEquals('القاهرة', $res['data']['governorate']);
        $this->assertEquals('ذكر', $res['data']['gender']);
        $this->assertEquals('2044-08-19', $res['data']['retirement_date']);
    }
}

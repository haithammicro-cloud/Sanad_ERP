<?php

namespace Tests\Unit;

use App\Services\TafqeetService;
use PHPUnit\Framework\TestCase;

class TafqeetServiceTest extends TestCase
{
    public function test_zero_amount()
    {
        $this->assertEquals('فقط صفر جنيه مصري لا غير', TafqeetService::inWords(0));
    }

    public function test_simple_pounds()
    {
        $result = TafqeetService::inWords(100);
        $this->assertStringContainsString('مائة', $result);
        $this->assertStringContainsString('جنيهاً مصرياً', $result);
    }

    public function test_complex_amount_with_piasters()
    {
        // 187,318.07
        $result = TafqeetService::inWords(187318.07);
        $this->assertStringContainsString('مائة وسبعة وثمانون ألفاً', $result);
        $this->assertStringContainsString('وثلاثمائة وثمانية عشر جنيهاً مصرياً', $result);
        $this->assertStringContainsString('وسبعة قروش لا غير', $result);
    }

    public function test_thousands_and_hundreds()
    {
        $result = TafqeetService::inWords(25000);
        $this->assertStringContainsString('خمسة وعشرون ألفاً', $result);
    }
}

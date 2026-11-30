<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Services\SettlementService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SettlementServiceTest extends TestCase
{
    public function test_settlement_requires_hiring_and_birth_dates(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new SettlementService)->calculate(new Member);
    }
}

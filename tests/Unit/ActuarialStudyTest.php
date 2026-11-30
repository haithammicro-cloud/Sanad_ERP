<?php

namespace Tests\Unit;

use App\Models\ActuarialStudy;
use Database\Seeders\ActuarialStudySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActuarialStudyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ActuarialStudySeeder::class);
    }

    public function test_all_fourteen_studies_are_seeded(): void
    {
        $this->assertSame(14, ActuarialStudy::count());
    }

    public function test_study_resolution_by_date(): void
    {
        // 1995 -> Study 1 (1994)
        $s1 = ActuarialStudy::getForDate('1995-05-15');
        $this->assertNotNull($s1);
        $this->assertSame(1, $s1->study_number);
        $this->assertSame(0.75, $s1->actual_service_factor);
        $this->assertSame(0.25, $s1->credited_service_factor);
        $this->assertSame(60.0, $s1->resignation_refund_percentage);

        // 1998 -> Study 2 (1997)
        $s2 = ActuarialStudy::getForDate('1998-01-01');
        $this->assertSame(2, $s2->study_number);
        $this->assertSame(1.00, $s2->actual_service_factor);
        $this->assertSame(0.50, $s2->credited_service_factor);

        // 2002 -> Study 3 (2000)
        $s3 = ActuarialStudy::getForDate('2002-06-15');
        $this->assertSame(3, $s3->study_number);
        $this->assertSame(2.25, $s3->actual_service_factor);
        $this->assertSame(0.50, $s3->credited_service_factor);

        // 2005 -> Study 4 (2004)
        $s4 = ActuarialStudy::getForDate('2005-03-20');
        $this->assertSame(4, $s4->study_number);
        $this->assertSame('2004-01-01', $s4->reference_salary_date->format('Y-m-d'));

        // 2012 -> Study 6 (2010)
        $s6 = ActuarialStudy::getForDate('2012-10-10');
        $this->assertSame(6, $s6->study_number);
        $this->assertSame(3.00, $s6->actual_service_factor);
        $this->assertSame(50.0, $s6->resignation_refund_percentage);

        // 2016 -> Study 7 (2015)
        $s7 = ActuarialStudy::getForDate('2016-04-01');
        $this->assertSame(7, $s7->study_number);
        $this->assertSame(3.00, $s7->actual_service_factor);
        $this->assertSame('salary_percentage', $s7->resignation_refund_type);
        $this->assertSame(85.0, $s7->resignation_refund_percentage);

        // 2018 -> Study 8 (2017)
        $s8 = ActuarialStudy::getForDate('2018-05-10');
        $this->assertSame(8, $s8->study_number);
        $this->assertSame(1.50, $s8->actual_service_factor);
        $this->assertSame(0.20, $s8->credited_service_factor);
        $this->assertSame('salary_percentage', $s8->resignation_refund_type);
        $this->assertSame(100.0, $s8->resignation_refund_percentage);

        // 2026 -> Study 14 (2026)
        $s14 = ActuarialStudy::getForDate('2026-02-01');
        $this->assertSame(14, $s14->study_number);
        $this->assertSame(1.50, $s14->actual_service_factor);
        $this->assertSame(0.20, $s14->credited_service_factor);
        $this->assertSame('contributions_percentage', $s14->resignation_refund_type);
        $this->assertSame(80.0, $s14->resignation_refund_percentage);
    }
}

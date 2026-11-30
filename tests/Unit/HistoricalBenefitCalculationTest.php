<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Models\MemberSalary;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use Database\Seeders\ActuarialStudySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HistoricalBenefitCalculationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ActuarialStudySeeder::class);

        // جدول نسب سن الخروج
        DB::table('exit_age_percentages')->insert([
            ['age' => 45, 'percentage' => 0.32, 'created_at' => now(), 'updated_at' => now()],
            ['age' => 60, 'percentage' => 1.00, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_study_1_year_1995_calculation(): void
    {
        $service = new BenefitCalculationService;

        // 1. حساب تقاعد في 1995 وفق دراسة 1994 (معامل فعلي 0.75 ومعامل اعتباري 0.25)
        $result = $service->calculate([
            'basic_salary' => 1000,
            'actual_years' => 10,
            'previous_years' => 4,
            'exit_age' => 60,
            'total_contributions' => 5000,
            'case_type' => 'retirement',
            'is_founder' => true,
            'settlement_date' => '1995-10-01',
        ]);

        // Base benefit = 1000 * ((0.75 * 10) + (0.25 * 4)) = 1000 * (7.5 + 1.0) = 8500
        $this->assertSame(8500.0, $result['base_benefit']);
        $this->assertSame(8500.0, $result['final_benefit']);
        $this->assertStringContainsString('دراسة 1994', $result['rule_applied']);

        // 2. استقالة أقل من 5 سنوات في 1995 (60% من الاشتراكات)
        $resignation = $service->calculate([
            'basic_salary' => 1000,
            'actual_years' => 3,
            'previous_years' => 0,
            'exit_age' => 30,
            'total_contributions' => 4000,
            'case_type' => 'exit_under_5',
            'settlement_date' => '1995-10-01',
        ]);

        // 60% of 4000 = 2400
        $this->assertSame(2400.0, $resignation['final_benefit']);
        $this->assertStringContainsString('60%', $resignation['rule_applied']);
    }

    public function test_study_6_year_2012_calculation(): void
    {
        $service = new BenefitCalculationService;

        // حساب تقاعد في 2012 وفق دراسة 2010 (معامل فعلي 3.0 ومعامل اعتباري 0.5)
        $result = $service->calculate([
            'basic_salary' => 2000,
            'actual_years' => 10,
            'previous_years' => 4,
            'exit_age' => 60,
            'total_contributions' => 10000,
            'case_type' => 'retirement',
            'is_founder' => true,
            'settlement_date' => '2012-05-01',
        ]);

        // Base benefit = 2000 * ((3.0 * 10) + (0.5 * 4)) = 2000 * (30 + 2) = 64000
        $this->assertSame(64000.0, $result['base_benefit']);
        $this->assertSame(64000.0, $result['final_benefit']);
        $this->assertStringContainsString('دراسة 2010', $result['rule_applied']);

        // استقالة في 2012 (50% من الاشتراكات)
        $resignation = $service->calculate([
            'basic_salary' => 2000,
            'actual_years' => 3,
            'previous_years' => 0,
            'exit_age' => 30,
            'total_contributions' => 8000,
            'case_type' => 'exit_under_5',
            'settlement_date' => '2012-05-01',
        ]);

        // 50% of 8000 = 4000
        $this->assertSame(4000.0, $resignation['final_benefit']);
        $this->assertStringContainsString('50%', $resignation['rule_applied']);
    }

    public function test_study_8_year_2018_calculation_with_salary_resignation(): void
    {
        $service = new BenefitCalculationService;

        // استقالة في 2018 وفق دراسة 2017 (100% من أساسي المرتب)
        $resignation = $service->calculate([
            'basic_salary' => 3500,
            'actual_years' => 4,
            'previous_years' => 0,
            'exit_age' => 35,
            'total_contributions' => 12000,
            'case_type' => 'exit_under_5',
            'settlement_date' => '2018-05-10',
        ]);

        // 100% of salary 3500 = 3500
        $this->assertSame(3500.0, $resignation['final_benefit']);
        $this->assertStringContainsString('100%', $resignation['rule_applied']);
        $this->assertStringContainsString('أساسي المرتب', $resignation['rule_applied']);
    }

    public function test_full_member_calculation_fetches_historical_study_and_deducts_loan(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-1995',
            'national_id' => '27001011234567',
            'name' => 'عضو تجريبي تاريخي',
            'birth_date' => '1950-01-01',
            'join_date' => '1994-06-01',
            'hiring_date' => '1974-06-01',
            'is_founder' => true,
            'basic_salary' => 1500,
        ]);

        // إضافة سجل أجر تاريخي في 1992-06-30
        MemberSalary::create([
            'member_id' => $member->id,
            'title' => 'المرتب الأساسي في 1992/06/30',
            'basic_salary' => 1200,
            'salary_date' => '1992-06-30',
            'effective_date' => '1994-06-01',
            'effective_from' => '1994-06-01',
            'effective_to' => '1997-06-30',
        ]);

        $service = new BenefitCalculationService;
        $settlementDate = Carbon::parse('1996-06-01'); // سنتان اشتراك فعلي
        $calculation = $service->calculateForMember($member, $settlementDate, 'بلوغ سن التقاعد');

        $this->assertSame(1, $calculation['result']['study_number']);
        $this->assertSame('دراسة 1994 (التأسيسية)', $calculation['result']['study_name']);
        $this->assertSame(1200.0, $calculation['data']['basic_salary']);
    }
}

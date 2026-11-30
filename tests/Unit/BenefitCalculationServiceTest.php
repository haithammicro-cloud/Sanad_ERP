<?php

namespace Tests\Unit;

use App\Services\BenefitCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BenefitCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_retirement_uses_the_full_base_benefit_without_exit_age_percentage(): void
    {
        $result = (new BenefitCalculationService)->calculate([
            'basic_salary' => 10000,
            'actual_years' => 20,
            'previous_years' => 5,
            'exit_age' => 60,
            'total_contributions' => 0,
            'case_type' => 'retirement',
            'is_founder' => true,
        ]);

        $this->assertSame(310000.0, $result['base_benefit']);
        $this->assertSame(310000.0, $result['final_benefit']);
    }

    public function test_short_service_exit_returns_eighty_percent_of_paid_contributions(): void
    {
        $result = (new BenefitCalculationService)->calculate([
            'basic_salary' => 10000,
            'actual_years' => 4,
            'previous_years' => 0,
            'exit_age' => 35,
            'total_contributions' => 42000,
            'case_type' => 'exit_under_5',
        ]);

        $this->assertSame(33600.0, $result['final_benefit']);
    }

    public function test_death_or_total_disability_applies_the_ten_month_minimum(): void
    {
        $result = (new BenefitCalculationService)->calculate([
            'basic_salary' => 10000,
            'actual_years' => 3,
            'previous_years' => 0,
            'exit_age' => 35,
            'total_contributions' => 0,
            'case_type' => 'death_disability',
        ]);

        $this->assertSame(100000.0, $result['final_benefit']);
    }

    public function test_exit_at_age_forty_five_uses_the_thirty_two_percent_table_rate(): void
    {
        DB::table('exit_age_percentages')->insert([
            'age' => 45,
            'percentage' => 0.32,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = (new BenefitCalculationService)->calculate([
            'basic_salary' => 10000,
            'actual_years' => 10,
            'previous_years' => 0,
            'exit_age' => 45,
            'total_contributions' => 50000,
            'case_type' => 'exit_above_5',
        ]);

        $this->assertSame(48000.0, $result['final_benefit']);
    }

    public function test_compound_escalation_via_bcmath_matches_golden_vectors(): void
    {
        $member = \App\Models\Member::create([
            'national_id' => '29001011234999',
            'employee_id' => 'EMP-CALC05',
            'name' => 'عضو اختبار الترفيع',
            'birth_date' => '1980-01-01',
            'membership_date' => '2000-01-01',
            'basic_salary' => 1000.00,
        ]);

        $refDate = \Carbon\Carbon::parse('2000-01-01');

        \App\Models\MemberSalary::create([
            'member_id' => $member->id,
            'salary_date' => $refDate,
            'effective_from' => $refDate,
            'basic_salary' => 1000.00,
            'variable_salary' => 0.00,
        ]);

        $study = \App\Models\ActuarialStudy::create([
            'study_number' => 777,
            'study_name' => 'دراسة اختبار الترفيع بالـ bcmath',
            'effective_from' => '2000-01-01',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.5,
            'salary_type' => 'basic',
            'reference_salary_date' => $refDate,
            'annual_escalation_rate' => 5.0,
            'escalation_start_date' => '2005-01-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
        ]);

        $service = new BenefitCalculationService;

        // 1 سنة تصعيد (تاريخ 2005-06-01: diffInYears = 0 -> max(1, 1) = 1)
        $res1 = $service->resolveSalaryForStudy($member, $study, \Carbon\Carbon::parse('2005-06-01'));
        $this->assertSame(1050.00, $res1['salary']);

        // 7 سنوات تصعيد (تاريخ 2011-06-01: diffInYears = 6 -> max(1, 7) = 7)
        $res7 = $service->resolveSalaryForStudy($member, $study, \Carbon\Carbon::parse('2011-06-01'));
        $this->assertSame(1407.10, $res7['salary']);

        // 20 سنة تصعيد (تاريخ 2024-06-01: diffInYears = 19 -> max(1, 20) = 20)
        $res20 = $service->resolveSalaryForStudy($member, $study, \Carbon\Carbon::parse('2024-06-01'));
        $this->assertSame(2653.30, $res20['salary']);

        // 30 سنة تصعيد (تاريخ 2034-06-01: diffInYears = 29 -> max(1, 30) = 30)
        $res30 = $service->resolveSalaryForStudy($member, $study, \Carbon\Carbon::parse('2034-06-01'));
        $this->assertSame(4321.94, $res30['salary']);
    }

    /**
     * P0-1a: سجل أجر صدر قراره بتاريخ مرجع الدراسة لكن سريانه لاحق.
     * السلوك المطلوب: لا يُستخدم قبل سريانه؛ يُعتمد الأجر الساري فعلاً في تاريخ التسوية.
     */
    public function test_salary_decided_at_reference_but_effective_later_is_not_used_before_its_effective_date(): void
    {
        $member = \App\Models\Member::create([
            'national_id' => '29001011235001',
            'employee_id' => 'EMP-P01A-01',
            'name' => 'عضو اختبار سريان الأجر',
            'birth_date' => '1980-01-01',
            'membership_date' => '2000-01-01',
            'basic_salary' => 2414.60,
        ]);

        // أجر سارٍ منذ 2014 وأجر آخر صدر قراره 2024-07-01 لكنه سارٍ من 2025-07-30
        \App\Models\MemberSalary::create([
            'member_id' => $member->id,
            'salary_date' => \Carbon\Carbon::parse('2014-01-01'),
            'effective_from' => \Carbon\Carbon::parse('2014-01-01'),
            'basic_salary' => 2414.60,
            'variable_salary' => 0.00,
        ]);

        \App\Models\MemberSalary::create([
            'member_id' => $member->id,
            'salary_date' => \Carbon\Carbon::parse('2024-07-01'),
            'effective_from' => \Carbon\Carbon::parse('2025-07-30'),
            'basic_salary' => 3219.51,
            'variable_salary' => 0.00,
        ]);

        $study = \App\Models\ActuarialStudy::create([
            'study_number' => 778,
            'study_name' => 'دراسة اختبار سريان الأجر',
            'effective_from' => '2024-04-05',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.5,
            'salary_type' => 'basic',
            'reference_salary_date' => '2024-07-01',
            'annual_escalation_rate' => 3.5,
            'escalation_start_date' => '2026-01-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
        ]);

        $result = (new BenefitCalculationService)->resolveSalaryForStudy(
            $member,
            $study,
            \Carbon\Carbon::parse('2024-06-01')
        );

        $this->assertSame(2414.60, $result['salary']);
        $this->assertFalse($result['escalation_applied']);
    }

    /**
     * P0-1a: تسوية تسبق تاريخ مرجع الدراسة.
     * السلوك المطلوب: يُستخدم أجر تاريخ التسوية، ولا يُطبَّق مرجع مستقبلي ولا تصعيد.
     */
    public function test_settlement_before_study_reference_uses_settlement_date_salary(): void
    {
        $member = \App\Models\Member::create([
            'national_id' => '29001011235002',
            'employee_id' => 'EMP-P01A-02',
            'name' => 'عضو اختبار التسوية السابقة للمرجع',
            'birth_date' => '1975-01-01',
            'membership_date' => '1998-01-01',
            'basic_salary' => 2000.00,
        ]);

        \App\Models\MemberSalary::create([
            'member_id' => $member->id,
            'salary_date' => \Carbon\Carbon::parse('2000-01-01'),
            'effective_from' => \Carbon\Carbon::parse('2000-01-01'),
            'basic_salary' => 2000.00,
            'variable_salary' => 0.00,
        ]);

        \App\Models\MemberSalary::create([
            'member_id' => $member->id,
            'salary_date' => \Carbon\Carbon::parse('2024-07-01'),
            'effective_from' => \Carbon\Carbon::parse('2024-07-01'),
            'basic_salary' => 3000.00,
            'variable_salary' => 0.00,
        ]);

        $study = \App\Models\ActuarialStudy::create([
            'study_number' => 779,
            'study_name' => 'دراسة اختبار تسوية سابقة للمرجع',
            'effective_from' => '2024-04-05',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.5,
            'salary_type' => 'basic',
            'reference_salary_date' => '2024-07-01',
            'annual_escalation_rate' => 3.5,
            'escalation_start_date' => '2026-01-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
        ]);

        $result = (new BenefitCalculationService)->resolveSalaryForStudy(
            $member,
            $study,
            \Carbon\Carbon::parse('2022-06-01')
        );

        $this->assertSame(2000.00, $result['salary']);
        $this->assertFalse($result['escalation_applied']);
    }

    /**
     * P0-1a: أجر فعلي أحدث ساري بين المرجع والتسوية يلغي التصعيد التقديري.
     * (حارس انحدار — يمر حالياً ويجب أن يبقى كذلك بعد P0-1b)
     */
    public function test_newer_actual_salary_between_reference_and_settlement_overrides_escalation(): void
    {
        $member = \App\Models\Member::create([
            'national_id' => '29001011235003',
            'employee_id' => 'EMP-P01A-03',
            'name' => 'عضو اختبار الأجر الأحدث',
            'birth_date' => '1970-01-01',
            'membership_date' => '1995-01-01',
            'basic_salary' => 1000.00,
        ]);

        \App\Models\MemberSalary::create([
            'member_id' => $member->id,
            'salary_date' => \Carbon\Carbon::parse('2000-01-01'),
            'effective_from' => \Carbon\Carbon::parse('2000-01-01'),
            'basic_salary' => 1000.00,
            'variable_salary' => 0.00,
        ]);

        \App\Models\MemberSalary::create([
            'member_id' => $member->id,
            'salary_date' => \Carbon\Carbon::parse('2010-01-01'),
            'effective_from' => \Carbon\Carbon::parse('2010-01-01'),
            'basic_salary' => 2000.00,
            'variable_salary' => 0.00,
        ]);

        $study = \App\Models\ActuarialStudy::create([
            'study_number' => 780,
            'study_name' => 'دراسة اختبار الأجر الأحدث',
            'effective_from' => '2000-01-01',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.5,
            'salary_type' => 'basic',
            'reference_salary_date' => '2000-01-01',
            'annual_escalation_rate' => 5.0,
            'escalation_start_date' => '2005-01-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
        ]);

        $result = (new BenefitCalculationService)->resolveSalaryForStudy(
            $member,
            $study,
            \Carbon\Carbon::parse('2011-06-01')
        );

        $this->assertSame(2000.00, $result['salary']);
        $this->assertTrue($result['escalation_applied']);
    }
}

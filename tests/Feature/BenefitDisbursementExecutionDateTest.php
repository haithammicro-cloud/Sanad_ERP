<?php

namespace Tests\Feature;

use App\Models\ActuarialStudy;
use App\Models\BylawVersion;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\SalaryUpdate;
use App\Models\User;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use Database\Seeders\ActuarialSettingSeeder;
use Database\Seeders\ActuarialStudySeeder;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\FundProfileSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitDisbursementExecutionDateTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected BenefitCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(FundProfileSeeder::class);
        $this->seed(BylawVersionSeeder::class);
        $this->seed(ActuarialSettingSeeder::class);
        $this->seed(ActuarialStudySeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->user = $this->createSuperAdmin();
        $this->actingAs($this->user);
        $this->service = app(BenefitCalculationService::class);
    }

    /**
     * فحص دور تاريخ تنفيذ صرف الميزة:
     * تاريخ إنهاء الخدمة للعجز الجزئي: 03-11-2025
     * تاريخ تنفيذ صرف الميزة: 15-02-2026 (بعد اعتماد قرار 15 لسنة 2026 وقبل اعتماد قرار 691 لسنة 2026)
     */
    public function test_disbursement_date_governs_approved_decision_and_retroactive_difference(): void
    {
        $member = Member::create([
            'national_id' => '26804200100221',
            'name' => 'باكينام علي جمال الدين طه محمد',
            'birth_date' => '1968-04-20',
            'hiring_date' => '1990-01-06',
            'join_date' => '1994-06-01',
            'status' => 'active',
            'is_founder' => true,
            'basic_salary' => 3902.54,
        ]);

        // تحديث 1: قرار 15 لسنة 2026 معتمد في 06-01-2026
        $su15 = SalaryUpdate::create([
            'title' => 'الاجر الوظيفي في 01-07-2023 + 3%',
            'decision_number' => '15 لسنة 2026',
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'approval_date' => '2026-01-06',
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $su15->id,
            'basic_salary' => 3902.54,
            'salary_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
            'effective_to' => '2025-07-29',
        ]);

        // تحديث 2: قرار 691 لسنة 2026 معتمد في 09-03-2026 بأثر رجعي من 30-07-2025
        $su691 = SalaryUpdate::create([
            'title' => 'الاجر الوظيفي في 01-07-2024',
            'decision_number' => '691 لسنة 2026',
            'salary_date' => '2024-07-01',
            'effective_date' => '2025-07-30',
            'approval_date' => '2026-03-09',
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $su691->id,
            'basic_salary' => 4167.77,
            'salary_date' => '2024-07-01',
            'effective_from' => '2025-07-30',
            'effective_to' => '2025-12-31',
        ]);

        $settlementDate = Carbon::parse('2025-11-03');
        $disbursementDate = '2026-02-15';

        $options = [
            'disbursement_date' => $disbursementDate,
            'loan_settlement_type' => 'manual',
            'manual_loan_deduction' => 1050.00,
            'custom_deductions' => [
                ['name' => 'مصاريف إدارية ودمغات مقررة', 'amount' => 273.25, 'notes' => 'مصاريف إدارية مقررة']
            ]
        ];

        $calc = $this->service->calculateForMember($member, $settlementDate, 'عجز جزئي مستديم', $options);

        $data = $calc['data'];
        $result = $calc['result'];

        // 1. الأجر الأولي المعتمد في تاريخ تنفيذ الصرف (15-02-2026) هو أجر قرار 15 لسنة 2026
        $this->assertEquals(3902.54, (float) $data['basic_salary']);
        $this->assertEquals('15 لسنة 2026', $data['salary_details']['decision_number']);

        // 2. ميزة العجز الجزئي (أفضل البديلين: المادة 9 لسن 57 = 79%)
        $this->assertEquals(148395.39, (float) $result['final_benefit']);

        // 3. الاستقطاعات والصافي
        $this->assertEquals(1323.25, (float) $result['total_deductions']);
        $this->assertEquals(147072.14, (float) $result['net_benefit']);

        // 4. استحقاق فروق الأثر الرجعي بعد صدور قرار الرقابة 691 لسنة 2026
        $retro = $result['retroactive_entitlement'] ?? [];
        $this->assertTrue((bool) ($retro['is_eligible'] ?? false));
        $this->assertEquals(4167.77, (float) $retro['post_amendment_salary']);
        $this->assertEquals('691 لسنة 2026', $retro['post_amendment_decision']);
        $this->assertEquals(158480.84, (float) $retro['post_amendment_gross']);
        $this->assertEquals(157157.59, (float) $retro['post_amendment_net']);

        // 5. قيمة فرق الأثر الرجعي المطابق للدليل الجنائي بالقرش (10,085.45 ج.م)
        $this->assertEquals(10085.45, (float) $retro['difference_due']);
        $this->assertStringContainsString('عشرة آلاف وخمسة وثمانون جنيهاً', $retro['difference_tafqeet']);
    }
}

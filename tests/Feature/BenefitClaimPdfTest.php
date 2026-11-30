<?php

namespace Tests\Feature;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P1-2a: مذكرة PDF لبيانات المطالبة والعضو.
 */
class BenefitClaimPdfTest extends TestCase
{
    use RefreshDatabase;

    private function makeClaim(): BenefitClaim
    {
        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'محمد أحمد تجريبي',
            'employee_id' => 'EMP-9001',
            'join_date' => '2020-01-01',
            'hiring_date' => '2015-03-01',
            'birth_date' => '1960-01-01',
            'basic_salary' => 10000,
        ]);

        return BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'submitted',
            'calculated_amount' => 12345.67,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => [
                'result' => ['final_benefit' => 12345.67],
                'data' => [],
            ],
        ]);
    }

    public function test_authorized_user_receives_the_claim_pdf(): void
    {
        $claim = $this->makeClaim();

        $response = $this->get(route('benefits.claims.pdf', $claim));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_user_without_benefits_view_permission_is_forbidden(): void
    {
        $claim = $this->makeClaim();

        $this->actingAs(User::factory()->create());

        $this->get(route('benefits.claims.pdf', $claim))->assertForbidden();
    }

    public function test_pdf_template_renders_calculation_breakdown_and_approvals(): void
    {
        $claim = $this->makeClaim();

        $creator = $this->createSuperAdmin(['name' => 'موظف المزايا']);
        $approver = $this->createSuperAdmin(['name' => 'مدير الاعتماد']);

        $claim->update([
            'status' => 'approved',
            'created_by' => $creator->id,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'review_notes' => 'اعتماد نهائي بعد مراجعة المستندات.',
            'snapshot' => [
                'result' => [
                    'final_benefit' => 15000.0,
                    'net_benefit' => 12500.0,
                    'loan_deductions' => 2000.0,
                    'secondment_deductions' => 500.0,
                    'base_benefit' => 15000.0,
                    'case_title' => 'انتهاء الخدمة ببلوغ سن التقاعد القانونية',
                    'rule_applied' => 'المادة 8 بند 1 من القرار 548 لسنة 1994',
                    'study_name' => 'دراسة 2026',
                    'study_number' => 913,
                    'study_period' => '2026/01/01 إلى سارية حتى الآن',
                    'salary_source' => 'قرار أجر معتمد',
                    'salary_reference_date' => '2026-01-01',
                    'detailed_breakdown' => [
                        'actual_duration_text' => '6 سنوات و 8 أشهر (80 شهر)',
                        'actual_factor' => 1.5,
                        'actual_amount' => 15000.0,
                        'previous_duration_text' => '',
                        'previous_factor' => 0.2,
                        'previous_amount' => 0.0,
                    ],
                ],
                'data' => [
                    'basic_salary' => 10000,
                    'actual_years' => 6.67,
                    'previous_years' => 0,
                ],
                'committee' => [
                    'decision' => 'approved',
                    'reference' => 'لجنة المزايا 2026/12',
                    'date' => '2026-09-01',
                    'notes' => 'اعتماد بعد استيفاء المستندات.',
                ],
                'resources_check' => [
                    'skipped' => true,
                    'enforcement_until' => '2026-12-31',
                ],
            ],
        ]);

        $claim = $claim->fresh(['member', 'creator', 'approver', 'bylawVersion', 'actuarialStudy']);

        $html = view('benefits.claims.pdf', [
            'claim' => $claim,
            'result' => $claim->snapshot['result'],
            'data' => $claim->snapshot['data'],
        ])->render();

        $this->assertStringContainsString('تفصيل احتساب الميزة التأمينية', $html);
        $this->assertStringContainsString('خصم تسوية القروض', $html);
        $this->assertStringContainsString('2,000.00', $html);
        $this->assertStringContainsString('12,500.00', $html);
        $this->assertStringContainsString('قرار اللجنة', $html);
        $this->assertStringContainsString('لجنة المزايا 2026/12', $html);
        $this->assertStringContainsString('تم تجاوز الفحص مؤقتاً', $html);
        $this->assertStringContainsString('دراسة 2026', $html);
        $this->assertStringContainsString('موظف المزايا', $html);
        $this->assertStringContainsString('مدير الاعتماد', $html);
        $this->assertStringContainsString('اعتماد نهائي بعد مراجعة المستندات.', $html);
    }

    public function test_pdf_template_renders_claim_and_member_identity_data(): void
    {
        $claim = $this->makeClaim();
        $claim->load(['member', 'member.departmentRef', 'member.jobTitleRef']);

        $html = view('benefits.claims.pdf', [
            'claim' => $claim,
            'result' => $claim->snapshot['result'] ?? [],
            'data' => $claim->snapshot['data'] ?? [],
        ])->render();

        $this->assertStringContainsString('مذكرة صرف ميزة تأمينية', $html);
        $this->assertStringContainsString('محمد أحمد تجريبي', $html);
        $this->assertStringContainsString('29001011234567', $html);
        $this->assertStringContainsString('EMP-9001', $html);
        $this->assertStringContainsString('12,345.67', $html);
        $this->assertStringContainsString('بلوغ سن التقاعد', $html);
        $this->assertStringContainsString('benefit_rules_2026_v1', $html);
    }
}

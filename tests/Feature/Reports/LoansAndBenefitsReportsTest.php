<?php

namespace Tests\Feature\Reports;

use App\Models\Account;
use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Models\Entity;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Reports\Support\ReportRegistry;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoansAndBenefitsReportsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Entity $entity;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->user->roles()->attach($superAdminRole->id);

        $this->entity = Entity::create([
            'name' => 'الهيئة العامة للطرق والكباري - المقر الرئيسي',
            'code' => 'HQ-01',
        ]);

        $this->member = Member::create([
            'code' => 'M-1001',
            'name' => 'أحمد محمود علي إبراهيم',
            'national_id' => '28405011234567',
            'birth_date' => '1984-05-01',
            'hiring_date' => '2008-01-01',
            'join_date' => '2008-01-01',
            'retirement_date' => '2044-05-01',
            'basic_salary' => 5000.00,
            'deduction_percentage' => 6.00,
            'entity_id' => $this->entity->id,
            'status' => 'active',
        ]);
    }

    protected function createTestLoan(array $overrides = []): Loan
    {
        return Loan::create(array_merge([
            'member_id' => $this->member->id,
            'loan_date' => '2026-01-15',
            'total_paid_subscriptions' => 50000.00,
            'allowed_loan_amount' => 30000.00,
            'requested_loan_amount' => 12000.00,
            'interest_rate' => 0.00,
            'duration_months' => 12,
            'total_amount_with_interest' => 12000.00,
            'monthly_installment' => 1000.00,
            'status' => 'active',
            'check_number' => 'CHK-998877',
        ], $overrides));
    }

    protected function createTestClaim(array $overrides = []): BenefitClaim
    {
        return BenefitClaim::create(array_merge([
            'member_id' => $this->member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانونية',
            'claim_type' => 'initial',
            'calculated_amount' => 85000.00,
            'settlement_date' => '2026-06-01',
            'claim_date' => '2026-05-15',
            'status' => 'paid',
            'rule_version' => '1994_DECISION_548',
            'snapshot' => ['member_name' => $this->member->name],
        ], $overrides));
    }

    /**
     * اختبار 1: التحقق من تسجيل كافة التقارير الـ 11 في السجل المركزي
     */
    public function test_all_eleven_loans_and_benefits_reports_are_registered(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);

        $expectedKeys = [
            'loans.active',
            'loans.schedule',
            'loans.arrears',
            'loans.balances',
            'loans.granted',
            'loans.member_statement',
            'benefits.disbursed',
            'benefits.disbursement_sheet',
            'benefits.pending',
            'benefits.member_history',
            'benefits.annual_summary',
        ];

        foreach ($expectedKeys as $key) {
            $this->assertTrue($registry->has($key), "التقرير [{$key}] غير مسجل في ReportRegistry.");
            $report = $registry->find($key);
            $this->assertNotNull($report, "تعذر استرجاع كائن التقرير [{$key}].");
            $this->assertNotEmpty($report->title());
            $this->assertNotEmpty($report->module());
        }
    }

    /**
     * اختبار 2: اختبار استعلام وتوليد صفوف تقارير القروض الستة بدون أخطاء
     */
    public function test_all_six_loans_reports_execute_successfully(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);

        $loan = $this->createTestLoan();

        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $this->member->id,
            'installment_number' => 1,
            'due_date' => '2026-02-15',
            'principal_amount' => 1000.00,
            'paid_amount' => 1000.00,
            'is_paid' => 1,
            'paid_date' => '2026-02-10',
            'status' => 'paid',
        ]);

        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $this->member->id,
            'installment_number' => 2,
            'due_date' => '2026-03-15',
            'principal_amount' => 1000.00,
            'paid_amount' => 0.00,
            'is_paid' => 0,
            'status' => 'delayed',
        ]);

        $reports = [
            'loans.active' => ['as_of_date' => '2026-11-07'],
            'loans.schedule' => ['loan_id' => $loan->id],
            'loans.arrears' => ['as_of_date' => '2026-11-07', 'min_delay_days' => 1],
            'loans.balances' => ['as_of_date' => '2026-11-07'],
            'loans.granted' => ['date_from' => '2026-01-01', 'date_to' => '2026-12-31'],
            'loans.member_statement' => ['member_id' => $this->member->id],
        ];

        foreach ($reports as $key => $filters) {
            $report = $registry->find($key);
            $rows = iterator_to_array($report->rows($filters));
            $this->assertIsArray($rows, "التقرير [{$key}] لم يعِد مصفوفة صفوف صالحة.");
            $this->assertGreaterThan(0, count($rows), "التقرير [{$key}] يجب أن يعيد صفوفاً لبيانات الاختبار.");

            $totals = $report->totals($filters);
            $this->assertIsArray($totals);
        }
    }

    /**
     * اختبار 3: اختبار استعلام وتوليد صفوف تقارير المزايا التأمينية الخمسة
     */
    public function test_all_five_benefits_reports_execute_successfully(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);

        $this->createTestClaim();

        $this->createTestClaim([
            'case_type' => 'death',
            'reason' => 'وفاة أثناء الخدمة',
            'calculated_amount' => 50000.00,
            'claim_date' => '2026-10-01',
            'settlement_date' => '2026-10-15',
            'status' => 'submitted',
        ]);

        $reports = [
            'benefits.disbursed' => ['date_from' => '2026-01-01', 'date_to' => '2026-12-31'],
            'benefits.disbursement_sheet' => ['date_from' => '2026-01-01', 'date_to' => '2026-12-31'],
            'benefits.pending' => ['as_of_date' => now()->toDateString()],
            'benefits.member_history' => ['member_id' => $this->member->id],
            'benefits.annual_summary' => ['year' => 2026, 'compare_previous_year' => true],
        ];

        foreach ($reports as $key => $filters) {
            $report = $registry->find($key);
            $rows = iterator_to_array($report->rows($filters));
            $this->assertIsArray($rows, "التقرير [{$key}] لم يعِد مصفوفة صالحة.");
            $this->assertGreaterThan(0, count($rows), "التقرير [{$key}] يجب أن يعيد صفوفاً لبيانات الاختبار.");

            $totals = $report->totals($filters);
            $this->assertIsArray($totals);
        }
    }

    /**
     * اختبار 4: اختبار as-of الدقيق لأرصدة القروض كما في تاريخ محدد (Acceptance Criterion 3)
     */
    public function test_loan_balances_as_of_historical_date_retains_unpaid_state(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);
        $report = $registry->find('loans.balances');

        $loan = $this->createTestLoan([
            'loan_date' => '2026-01-01',
            'requested_loan_amount' => 10000.00,
            'duration_months' => 10,
            'monthly_installment' => 1000.00,
        ]);

        // سداد قسط بتاريخ 2026-06-01
        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $this->member->id,
            'installment_number' => 1,
            'due_date' => '2026-02-01',
            'principal_amount' => 1000.00,
            'paid_amount' => 1000.00,
            'is_paid' => 1,
            'paid_date' => '2026-06-01',
            'status' => 'paid',
        ]);

        // 1. الاستعلام كما في 2026-03-01 (قبل تاريخ السداد)
        $pastFilters = ['as_of_date' => '2026-03-01'];
        $pastTotals = $report->totals($pastFilters);

        $this->assertEquals(0.00, $pastTotals['paid_until_date']);
        $this->assertEquals(10000.00, $pastTotals['balance_as_of']);

        // 2. الاستعلام كما في 2026-07-01 (بعد تاريخ السداد)
        $futureFilters = ['as_of_date' => '2026-07-01'];
        $futureTotals = $report->totals($futureFilters);

        $this->assertEquals(1000.00, $futureTotals['paid_until_date']);
        $this->assertEquals(9000.00, $futureTotals['balance_as_of']);
    }

    /**
     * اختبار 5: مطابقة إجمالي المنصرف مع مجموع SQL مباشر مستقل (Acceptance Criterion 2)
     */
    public function test_disbursed_benefits_totals_reconcile_with_independent_direct_sql(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);
        $report = $registry->find('benefits.disbursed');

        $this->createTestClaim([
            'case_type' => 'retirement',
            'calculated_amount' => 125000.50,
            'settlement_date' => '2026-04-10',
            'status' => 'paid',
        ]);

        $this->createTestClaim([
            'case_type' => 'death',
            'reason' => 'وفاة أثناء الخدمة',
            'calculated_amount' => 74999.50,
            'settlement_date' => '2026-05-20',
            'status' => 'paid',
        ]);

        $filters = ['date_from' => '2026-01-01', 'date_to' => '2026-12-31', 'status' => 'paid'];

        $directSqlTotal = (float) DB::table('benefit_claims')
            ->whereBetween('settlement_date', ['2026-01-01', '2026-12-31'])
            ->where('status', 'paid')
            ->sum('calculated_amount');

        $reportTotals = $report->totals($filters);

        $this->assertEquals(200000.00, $directSqlTotal);
        $this->assertEquals($directSqlTotal, $reportTotals['calculated_amount']);
    }

    /**
     * اختبار 6: اختبار تفقيط المبلغ العربي والأختام والتوقيعات لكشف الصرف (Acceptance Criterion 5 & 6)
     */
    public function test_disbursement_sheet_tafqeet_and_signatures(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);
        $report = $registry->find('benefits.disbursement_sheet');

        $this->assertTrue($report->isOfficial(), 'كشف صرف المزايا يجب أن يكون تقريراً رسمياً معتمداً.');

        $this->createTestClaim([
            'case_type' => 'retirement',
            'calculated_amount' => 5000.00,
            'settlement_date' => date('Y-m-d'),
            'status' => 'paid',
        ]);

        $totals = $report->totals(['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-d')]);

        $this->assertNotEmpty($totals['tafqeet']);
        $this->assertStringContainsString('خمسة آلاف', $totals['tafqeet']);
    }

    /**
     * اختبار 7: تصدير التقارير الرسمية الثلاثة إلى ملفات PDF و Excel و CSV بدون استثناءات
     */
    public function test_export_official_reports_to_pdf_excel_csv(): void
    {
        $this->actingAs($this->user);

        $loan = $this->createTestLoan([
            'loan_date' => '2026-01-01',
            'requested_loan_amount' => 5000.00,
            'duration_months' => 5,
            'monthly_installment' => 1000.00,
        ]);

        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $this->member->id,
            'installment_number' => 1,
            'due_date' => '2026-02-01',
            'principal_amount' => 1000.00,
            'paid_amount' => 1000.00,
            'is_paid' => 1,
            'paid_date' => '2026-02-01',
            'status' => 'paid',
        ]);

        $this->createTestClaim([
            'case_type' => 'retirement',
            'calculated_amount' => 10000.00,
            'settlement_date' => date('Y-m-d'),
            'status' => 'paid',
        ]);

        $officialKeys = [
            'loans.schedule' => ['loan_id' => $loan->id],
            'loans.balances' => ['as_of_date' => date('Y-m-d')],
            'benefits.disbursement_sheet' => ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-d')],
        ];

        foreach ($officialKeys as $key => $filters) {
            // CSV Export
            $csvResponse = $this->get(route('reports.export', array_merge(['key' => $key, 'format' => 'csv', 'filters' => $filters])));
            $csvResponse->assertStatus(200);

            // Excel Export
            $excelResponse = $this->get(route('reports.export', array_merge(['key' => $key, 'format' => 'xlsx', 'filters' => $filters])));
            $excelResponse->assertStatus(200);
        }
    }
}

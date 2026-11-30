<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MonthlySubscription;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use App\Services\MemberHistoricalMatrixService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberHistoricalMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_historical_matrix_service_calculates_all_years_from_1994_to_current_year(): void
    {
        $member = Member::create([
            'national_id' => '27001011234567',
            'name' => 'مهندس أحمد كمال عبد الرحمن',
            'employee_id' => 'EMP-1994-001',
            'organization' => 'الهيئة العامة للطرق والكباري',
            'department' => 'قطاع الكباري',
            'job_title' => 'كبير مهندسين',
            'hiring_date' => '1990-01-01',
            'join_date' => '1994-06-01',
            'basic_salary' => 5000.00,
            'birth_date' => '1970-01-01',
            'retirement_date' => '2030-01-01',
            'gender' => 'male',
            'is_founder' => 1,
        ]);

        // رواتب وظيفية عبر العقود (1994، 2005، 2015، 2024)
        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 120.00,
            'effective_from' => '1994-06-01',
            'reason' => 'أجر الانضمام التأسيسي (قرار 548 لسنة 1994)',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 450.00,
            'effective_from' => '2005-07-01',
            'reason' => 'ترقية لدرجة مدير إدارة',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 2200.00,
            'effective_from' => '2015-01-01',
            'reason' => 'تعديل جدول الأجور بالقانون 18 لسنة 2015',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 5000.00,
            'effective_from' => '2024-03-01',
            'reason' => 'علاوة الحد الأدنى وتعديل حوافز 2024',
        ]);

        $subType = SubscriptionType::create(['name' => 'اشتراك العاملين الشهري']);
        $subDetail = SubscriptionDetail::create([
            'subscription_type_id' => $subType->id,
            'name' => 'اشتراك أساسي 3%',
        ]);

        // اشتراكات في سنة التأسيس 1994 (شهر 6 مسدد، شهر 7 غير مسدد)
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'year' => 1994,
            'month' => 6,
            'basic_salary' => 120.00,
            'deduction_percentage' => 3.00,
            'subscription_amount' => 50.00,
            'is_paid' => true,
        ]);
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'year' => 1994,
            'month' => 7,
            'basic_salary' => 120.00,
            'deduction_percentage' => 3.00,
            'subscription_amount' => 50.00,
            'is_paid' => false,
        ]);

        // اشتراك في 2024 (شهر 1 مسدد)
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'year' => 2024,
            'month' => 1,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 3.00,
            'subscription_amount' => 150.00,
            'is_paid' => true,
        ]);

        $service = app(MemberHistoricalMatrixService::class);
        $result = $service->getMemberMatrix($member);

        $this->assertArrayHasKey('heatmapMatrix', $result);
        $this->assertArrayHasKey('yearlySummaries', $result);
        $this->assertArrayHasKey('careerTimeline', $result);
        $this->assertArrayHasKey('decades', $result);
        $this->assertArrayHasKey('startYear', $result);
        $this->assertArrayHasKey('currentYear', $result);

        // التأكد من أن السنوات تبدأ من 1994 وتصل لـ 2026
        $years = array_keys($result['yearlySummaries']);
        $this->assertContains(1994, $years);
        $this->assertContains(2000, $years);
        $this->assertContains(2024, $years);
        $this->assertContains((int) date('Y'), $years);

        // فحص تصنيف شهور سنة 1994
        // الشهور 1 إلى 5 قبل الانضمام: pre_service
        $this->assertEquals('pre_service', $result['heatmapMatrix'][1994][1]['status']);
        $this->assertEquals('pre_service', $result['heatmapMatrix'][1994][5]['status']);
        // شهر 6: paid
        $this->assertEquals('paid', $result['heatmapMatrix'][1994][6]['status']);
        $this->assertEquals(50.00, $result['heatmapMatrix'][1994][6]['amount']);
        // شهر 7: unpaid
        $this->assertEquals('unpaid', $result['heatmapMatrix'][1994][7]['status']);
        $this->assertEquals(50.00, $result['heatmapMatrix'][1994][7]['amount']);

        // فحص ملخص سنة 1994
        $rollup1994 = $result['yearlySummaries'][1994];
        $this->assertEquals(100.00, $rollup1994['total_amount']);
        $this->assertEquals(50.00, $rollup1994['paid_amount']);
        $this->assertEquals(50.00, $rollup1994['unpaid_amount']);
        $this->assertEquals(1, $rollup1994['paid_months']);
        $this->assertEquals(1, $rollup1994['unpaid_months']);

        // فحص مسيرة الرواتب
        $this->assertCount(4, $result['careerTimeline']);
        $this->assertEquals(120.00, $result['careerTimeline'][0]['basic_salary']);
        $this->assertEquals(5000.00, $result['careerTimeline'][3]['basic_salary']);
    }

    public function test_member_statement_renders_historical_matrix_and_supports_filtering(): void
    {
        $member = Member::create([
            'national_id' => '27505051234567',
            'name' => 'أحمد محمود ابراهيم',
            'employee_id' => 'EMP-7788',
            'organization' => 'الهيئة العامة للطرق والكباري',
            'department' => 'الإدارة المركزية للصيانة',
            'join_date' => '1994-06-01',
            'basic_salary' => 4500.00,
            'birth_date' => '1975-05-05',
            'gender' => 'male',
        ]);

        $subType = SubscriptionType::create(['name' => 'اشتراك']);
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $subType->id,
            'year' => 2024,
            'month' => 5,
            'basic_salary' => 4500.00,
            'deduction_percentage' => 3.00,
            'subscription_amount' => 120.00,
            'is_paid' => true,
        ]);

        // اختبار العرض الشامل لكشف الحساب
        $response = $this->get(route('members.statement', $member->id));
        $response->assertStatus(200);
        $response->assertSee('مصفوفة سجل اشتراكات العضو التاريخية (1994 -');
        $response->assertSee('أحمد محمود ابراهيم');
        $response->assertSee('2024');

        // اختبار التصفية لسنة محددة (2024)
        $responseFiltered = $this->get(route('members.statement', [$member->id, 'year' => 2024]));
        $responseFiltered->assertStatus(200);
        $responseFiltered->assertSee('تصفية معروضة: سنة 2024 فقط');
    }

    public function test_member_print_statement_renders_executive_32_year_rollup(): void
    {
        $member = Member::create([
            'national_id' => '28001011234567',
            'name' => 'محمد سعيد حسن',
            'employee_id' => 'EMP-5522',
            'organization' => 'الهيئة العامة للطرق والكباري',
            'department' => 'قطاع الكباري',
            'join_date' => '1994-06-01',
            'basic_salary' => 3800.00,
            'birth_date' => '1980-01-01',
            'gender' => 'male',
        ]);

        // طباعة الكشف الشامل
        $responseAll = $this->get(route('members.print_statement', $member->id));
        $responseAll->assertStatus(200);
        $responseAll->assertSee('كشف فحص واعتماد الاشتراكات التقاعدية');
        $responseAll->assertSee('جدول الفحص والمطابقة السنوي التراكمي للاشتراكات');
        $responseAll->assertSee('محمد سعيد حسن');

        // طباعة الملخص فقط
        $responseSummary = $this->get(route('members.print_statement', [$member->id, 'mode' => 'summary']));
        $responseSummary->assertStatus(200);
        $responseSummary->assertSee('جدول الفحص والمطابقة السنوي التراكمي للاشتراكات');

        // طباعة سنة محددة
        $responseYear = $this->get(route('members.print_statement', [$member->id, 'year' => 2023]));
        $responseYear->assertStatus(200);
    }

    public function test_monthly_subscriptions_index_renders_available_years_and_historical_archive(): void
    {
        $response = $this->get(route('subscriptions.index'));
        $response->assertStatus(200);
        $response->assertSee('1994');
        $response->assertSee('2024');
        $response->assertSee('الأرشيف السنوي (32 عاماً)');

        // فتح تبويب الأرشيف التراكمي
        $responseArchive = $this->get(route('subscriptions.index', ['tab' => 'archive']));
        $responseArchive->assertStatus(200);
        $responseArchive->assertSee('الأرشيف السنوي التراكمي لاشتراكات الصندوق (1994 -');
    }

    public function test_subscription_audit_radar_detects_masked_pre_join_and_partial_type_gaps(): void
    {
        $fixedType = SubscriptionType::create(['name' => 'الاشتراكات الثابتة']);
        $varType = SubscriptionType::create(['name' => 'الاشتراكات المتغيرة']);

        $fixedDetail = SubscriptionDetail::create([
            'subscription_type_id' => $fixedType->id,
            'name' => 'المرتب الاساسي',
        ]);
        $varDetail = SubscriptionDetail::create([
            'subscription_type_id' => $varType->id,
            'name' => 'المرتب المتغير',
        ]);

        // عضو انضم رسمياً في 2025-04 لكنه سدد 3 أشهر سابقة للانضمام (2025-01..03)،
        // وله شهران مكتملان (04،05)، شهر ثابت فقط (06)، شهر متغير فقط (07)،
        // و5 أشهر ساقطة بالكامل (08..12) قبل التقاعد في 2025-12-31، مع حركة بعد التقاعد في 2026-01.
        $member = Member::create([
            'national_id' => '28505051239999',
            'name' => 'سعيد فؤاد متولي',
            'employee_id' => 'EMP-AUDIT-999',
            'organization' => 'الهيئة العامة للطرق والكباري',
            'department' => 'قطاع الكباري',
            'join_date' => '2025-04-01',
            'retirement_date' => '2025-12-31',
            'basic_salary' => 4000.00,
            'birth_date' => '1965-12-31',
            'gender' => 'male',
        ]);

        $insertSub = function (int $year, int $month, SubscriptionType $type, SubscriptionDetail $detail, bool $isPaid = true) use ($member): void {
            MonthlySubscription::create([
                'member_id' => $member->id,
                'subscription_type_id' => $type->id,
                'subscription_detail_id' => $detail->id,
                'year' => $year,
                'month' => $month,
                'basic_salary' => 4000.00,
                'deduction_percentage' => 3.00,
                'subscription_amount' => 120.00,
                'is_paid' => $isPaid,
            ]);
        };

        foreach ([1, 2, 3, 4, 5] as $m) {
            $insertSub(2025, $m, $fixedType, $fixedDetail, true);
            $insertSub(2025, $m, $varType, $varDetail, true);
        }
        $insertSub(2025, 6, $fixedType, $fixedDetail, true); // ثابت فقط (ينقصه المتغير)
        $insertSub(2025, 7, $varType, $varDetail, true);   // متغير فقط (ينقصه الثابت)
        $insertSub(2026, 1, $fixedType, $fixedDetail, true); // حركة بعد التقاعد لا تمدد النافذة

        // 1. فحص رادار التدقيق (الفلترة بالسنة والبحث ونوع الفجوة)
        $response = $this->get(route('reports.subscription_audit', [
            'year' => 2025,
            'gap_type' => 'missing_fixed',
            'search' => '28505051239999',
        ]));

        $response->assertStatus(200);
        $response->assertSee('سعيد فؤاد متولي');
        $response->assertSee('الأشهر الساقطة كلياً');

        $membersPaginator = $response->viewData('members');
        $this->assertEquals(1, $membersPaginator->total());
        $audited = $membersPaginator->first();

        $this->assertEquals(12, $audited->expected_months);
        $this->assertEquals(7, $audited->registered_months);
        $this->assertEquals(5, $audited->complete_months);
        $this->assertEquals(1, $audited->only_fixed_months);
        $this->assertEquals(1, $audited->only_var_months);
        $this->assertEquals(5, $audited->missing_months_count);
        $this->assertTrue($audited->has_pre_join_subs);
        $this->assertEquals(3, $audited->pre_join_subs_count);
        $this->assertTrue($audited->is_retired_capped);
        $this->assertEquals([2025 => [8, 9, 10, 11, 12]], $audited->missing_full_list);
        $this->assertEquals([2025 => [7]], $audited->missing_fixed_only_list);
        $this->assertEquals([2025 => [6]], $audited->missing_var_only_list);

        // 2. فحص الرادار غير المفلتر بسنة للتأكد من تقفيل نافذة العضو عند التقاعد وتجاهل 2026-02..11
        $unfiltered = $this->get(route('reports.subscription_audit', [
            'search' => '28505051239999',
        ]));
        $unfiltered->assertStatus(200);
        $auditedUnfiltered = $unfiltered->viewData('members')->first();
        $this->assertEquals(12, $auditedUnfiltered->expected_months);
        $this->assertEquals(7, $auditedUnfiltered->registered_months);
        $this->assertEquals(5, $auditedUnfiltered->missing_months_count);

        // 3. فحص خدمة المصفوفة التاريخية (الشبكة الحرارية) لنفس العضو
        $matrixService = app(MemberHistoricalMatrixService::class);
        $matrix = $matrixService->getMemberMatrix($member, true);

        $this->assertEquals('paid', $matrix['heatmapMatrix'][2025][1]['status']);
        $this->assertStringContainsString('شامل الثابت والمتغير', $matrix['heatmapMatrix'][2025][1]['label']);
        $this->assertStringContainsString('ثابت فقط - ينقصه المتغير', $matrix['heatmapMatrix'][2025][6]['label']);
        $this->assertStringContainsString('متغير فقط - ينقصه الثابت', $matrix['heatmapMatrix'][2025][7]['label']);
        $this->assertEquals('missing', $matrix['heatmapMatrix'][2025][8]['status']);
        $this->assertEquals('post_retirement', $matrix['heatmapMatrix'][2026][2]['status']);
    }

    public function test_subscription_audit_supports_print_modes_and_per_page_controls(): void
    {
        $fixedType = SubscriptionType::create(['name' => 'الاشتراكات الثابتة']);
        $varType = SubscriptionType::create(['name' => 'الاشتراكات المتغيرة']);
        SubscriptionDetail::create(['subscription_type_id' => $fixedType->id, 'name' => 'المرتب الاساسي']);
        SubscriptionDetail::create(['subscription_type_id' => $varType->id, 'name' => 'المرتب المتغير']);

        $member = Member::create([
            'national_id' => '29001011238888',
            'name' => 'عضو اختبار طباعة الرادار',
            'employee_id' => 'EMP-PRT-01',
            'organization' => 'الهيئة العامة للطرق والكباري',
            'department' => 'قطاع الطرق',
            'join_date' => '2025-01-01',
            'retirement_date' => '2025-12-31',
            'basic_salary' => 3500.00,
            'birth_date' => '1965-12-31',
            'gender' => 'male',
        ]);

        // اختبار تمرير per_page وظهور ترويسة وأزرار الطباعة
        $resPerPage = $this->get(route('reports.subscription_audit', [
            'year' => 2025,
            'per_page' => 100,
        ]));
        $resPerPage->assertStatus(200);
        $resPerPage->assertSee('طباعة الجدول الحالي (ملخص)');
        $resPerPage->assertSee('طباعة مع تفاصيل الشهور الناقصة');
        $resPerPage->assertSee('تقرير رادار التدقيق: الأشهر المفقودة والفجوات التأمينية');
        $this->assertEquals(100, $resPerPage->viewData('perPage'));
        $this->assertFalse($resPerPage->viewData('detailsOmittedForSize'));

        // اختبار وضع طباعة كافة النتائج المفلترة (print_all=1) وتفعيل auto_print
        $resPrintAll = $this->get(route('reports.subscription_audit', [
            'year' => 2025,
            'print_all' => 1,
            'auto_print' => 1,
        ]));
        $resPrintAll->assertStatus(200);
        $resPrintAll->assertSee('عضو اختبار طباعة الرادار');
        $resPrintAll->assertSee('printAuditReport(');
        $this->assertTrue($resPrintAll->viewData('isPrintAll'));
    }
}

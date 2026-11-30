<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\Role;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomReportSubscriptionsDesignsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolePermissionSeeder)->run();

        $this->user = User::factory()->create();
        $superAdminRole = Role::where('name', 'super_admin')->first();
        if ($superAdminRole) {
            $this->user->roles()->sync([$superAdminRole->id]);
        }

        // إنشاء إدارة تجريبية
        $dept = Department::firstOrCreate(['name' => 'إدارة المركبات']);

        // إنشاء عضو تجريبي يشابه حالة المستخدم
        $this->member = Member::create([
            'employee_id' => 'EMP-7701',
            'code' => 'MEM-7701',
            'name' => 'محمد جلال محمد العدلي',
            'national_id' => '28004080103531',
            'department' => 'إدارة المركبات',
            'job_title' => 'رئيس قسم التشغيل',
            'birth_date' => '1980-04-08',
            'join_date' => '2010-06-01',
            'hiring_date' => '2005-01-15',
            'basic_salary' => 6000.00,
            'is_founder' => false,
        ]);

        $fixedType = SubscriptionType::firstOrCreate(['name' => 'الاشتراكات الثابتة']);
        $variableType = SubscriptionType::firstOrCreate(['name' => 'الاشتراكات المتغيرة']);

        $basicDetail = SubscriptionDetail::firstOrCreate([
            'subscription_type_id' => $fixedType->id,
            'name' => 'اشتراك أساسي',
        ]);
        $varDetail = SubscriptionDetail::firstOrCreate([
            'subscription_type_id' => $variableType->id,
            'name' => 'اشتراك حوافز',
        ]);

        // اشتراكات شهر 9/2026 (أساسي ومتغير)
        MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $fixedType->id,
            'subscription_detail_id' => $basicDetail->id,
            'year' => 2026,
            'month' => 9,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 10.00,
            'subscription_amount' => 600.00,
            'is_paid' => true,
            'paid_at' => '2026-09-28',
        ]);
        MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $variableType->id,
            'subscription_detail_id' => $varDetail->id,
            'year' => 2026,
            'month' => 9,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 300.00,
            'is_paid' => true,
            'paid_at' => '2026-09-28',
        ]);

        // اشتراكات شهر 8/2026 (غير مسددة)
        MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $fixedType->id,
            'subscription_detail_id' => $basicDetail->id,
            'year' => 2026,
            'month' => 8,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 10.00,
            'subscription_amount' => 600.00,
            'is_paid' => false,
        ]);
    }

    /**
     * التحقق من أن صفحة بناء التقرير المخصص تعرض كشف العضو بالهوية البارزة وخيارات التصاميم المتعددة
     */
    public function test_custom_builder_generates_multiple_designs_with_prominent_member_header(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $response->assertViewHas('targetMember');
        $response->assertViewHas('matrixByMonth');
        $response->assertViewHas('yearlySummaries');
        $response->assertViewHas('groupedByYear');

        // التحقق من ظهور بيانات العضو الأساسية الثلاثة في ترويسة هوية بارزة
        $response->assertSee('محمد جلال محمد العدلي');
        $response->assertSee('28004080103531');
        $response->assertSee('إدارة المركبات');

        // التحقق من وجود خيارات أنماط التصاميم الأربعة
        $response->assertSee('مصفوفي تحليلي شهري');
        $response->assertSee('فحص سنوي اكتواري');
        $response->assertSee('سجل زمني مبوب');
        $response->assertSee('جدول مالي مجمع');
    }

    /**
     * التحقق من طباعة التصميم 1 (المصفوفي التحليلي)
     */
    public function test_custom_print_design_1_matrix_layout(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'layout' => 'matrix',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $response->assertSee('محمد جلال محمد العدلي');
        $response->assertSee('28004080103531');
        $response->assertSee('إدارة المركبات');
        $response->assertSee('جدول الاستقطاعات الشهرية التحليلي والمصفوفي');
        $response->assertSee('اشتراك أساسي');
        $response->assertSee('اشتراك حوافز');
    }

    /**
     * التحقق من طباعة التصميم 2 (الفحص السنوي الاكتواري لـ 32 عاماً)
     */
    public function test_custom_print_design_2_annual_actuarial_layout(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'layout' => 'annual',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $response->assertSee('محمد جلال محمد العدلي');
        $response->assertSee('28004080103531');
        $response->assertSee('إدارة المركبات');
        $response->assertSee('جدول الفحص والمطابقة السنوي الشامل للاشتراكات');
    }

    /**
     * التحقق من طباعة التصميم 3 (السجل الزمني المبوب)
     */
    public function test_custom_print_design_3_chronological_layout(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'layout' => 'chronological',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $response->assertSee('محمد جلال محمد العدلي');
        $response->assertSee('28004080103531');
        $response->assertSee('السجل الزمني التراكمي المبوب لسندات واستقطاعات العضو');
        $response->assertSee('سنة ( 2026 )');
    }

    /**
     * التحقق من طباعة التصميم 4 (الجدول المحسن بدون تكرار سطور العضو)
     */
    public function test_custom_print_design_4_table_layout(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'layout' => 'table',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $response->assertSee('محمد جلال محمد العدلي');
        $response->assertSee('28004080103531');
        $response->assertSee('إدارة المركبات');
    }

    /**
     * حالة عدم وجود نتائج (Empty Search)
     */
    public function test_empty_search_shows_graceful_empty_state(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'اسم_غير_موجود_نهائيا_9999',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $response->assertSee('لا توجد سجلات تطابق محددات البحث المختارة');
    }

    /**
     * حالة البحث الجماعي (Multiple Members) تجمع الصفوف تحت ترويسة كل عضو
     */
    public function test_multiple_members_grouped_cleanly(): void
    {
        $member2 = Member::create([
            'employee_id' => 'EMP-8802',
            'code' => 'MEM-8802',
            'name' => 'أحمد محمود حسن إبراهيم',
            'national_id' => '28509120104444',
            'department' => 'إدارة الكباري',
            'basic_salary' => 7000.00,
        ]);

        MonthlySubscription::create([
            'member_id' => $member2->id,
            'year' => 2026,
            'month' => 9,
            'basic_salary' => 7000.00,
            'deduction_percentage' => 10.00,
            'subscription_amount' => 700.00,
            'is_paid' => true,
        ]);

        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $response->assertSee('محمد جلال محمد العدلي');
        $response->assertSee('أحمد محمود حسن إبراهيم');
        $response->assertSee('28004080103531');
        $response->assertSee('28509120104444');
    }

    /**
     * التحقق من فلاتر الحالة (مسدد فقط / غير مسدد فقط)
     */
    public function test_status_filter_paid_and_unpaid(): void
    {
        // مسدد فقط
        $responsePaid = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'status' => 'paid',
        ]));
        $responsePaid->assertOk();
        $matrixPaid = $responsePaid->viewData('matrixByMonth');
        $this->assertArrayHasKey('2026-09', $matrixPaid);
        $this->assertArrayNotHasKey('2026-08', $matrixPaid);

        // غير مسدد فقط
        $responseUnpaid = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'status' => 'unpaid',
        ]));
        $responseUnpaid->assertOk();
        $matrixUnpaid = $responseUnpaid->viewData('matrixByMonth');
        $this->assertArrayHasKey('2026-08', $matrixUnpaid);
        $this->assertArrayNotHasKey('2026-09', $matrixUnpaid);
    }

    /**
     * التحقق من أن ترويسة العضو تتضمن فئات الخط الأكبر للاسم والرقم القومي والإدارة
     */
    public function test_prominent_larger_font_classes_present_in_print_and_screen(): void
    {
        $responseScreen = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
        ]));
        $responseScreen->assertOk();
        $responseScreen->assertSee('fs-4 fw-bold text-dark'); // الاسم بحجم أكبر
        $responseScreen->assertSee('fs-5 font-monospace fw-bold'); // الرقم القومي
        $responseScreen->assertSee('fs-5 fw-bold text-primary'); // الإدارة

        $responsePrint = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'layout' => 'matrix',
        ]));
        $responsePrint->assertOk();
        $responsePrint->assertSee('member-name-large'); // الاسم بحجم 16pt عريض
        $responsePrint->assertSee('member-nid-large');  // الرقم القومي 13.5pt monospace
        $responsePrint->assertSee('member-dept-large'); // الإدارة 12.5pt
    }

    /**
     * التحقق من تصدير التقرير المخصص CSV مع الحقول الموسعة
     */
    public function test_custom_builder_export_csv(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.export', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'columns' => ['member_name', 'national_id', 'department', 'subscription_detail', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('محمد جلال محمد العدلي', $content);
        $this->assertStringContainsString('28004080103531', $content);
        $this->assertStringContainsString('اشتراك أساسي', $content);
    }

    /**
     * التحقق من اتساق تصفية التاريخ بين الصفوف والمصفوفة الشهرية
     */
    public function test_date_range_filters_subscriptions_consistently_in_matrix_and_rows(): void
    {
        // نحدد الفترة لشهر 9/2026 فقط (يستبعد شهر 8/2026)
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-30',
        ]));

        $response->assertOk();
        $matrix = $response->viewData('matrixByMonth');
        $this->assertArrayHasKey('2026-09', $matrix);
        $this->assertArrayNotHasKey('2026-08', $matrix);

        $summary = $response->viewData('memberSummary');
        $this->assertEquals(900.00, $summary['total_due']); // 600 + 300 فقط
    }

    /**
     * التحقق من ترتيب أعمدة بنود الاشتراك بحيث يظهر الاشتراك الأساسي أولاً
     */
    public function test_matrix_sorts_basic_subscription_column_first(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
        ]));

        $response->assertOk();
        $details = $response->viewData('uniqueDetailNames');
        $this->assertNotEmpty($details);
        $this->assertEquals('اشتراك أساسي', $details[0]);
    }

    /**
     * التحقق من حالة تطابق أكثر من عضو مع معيار البحث (عدم فقدان أي بيانات لعضو)
     */
    public function test_ambiguous_search_matching_multiple_members_renders_grouped_table_without_data_loss(): void
    {
        $member2 = Member::create([
            'employee_id' => 'EMP-7702',
            'code' => 'MEM-7702',
            'name' => 'محمد جلال عبد الفتاح',
            'national_id' => '28004080109999',
            'department' => 'إدارة الطرق',
            'basic_salary' => 6500.00,
        ]);

        MonthlySubscription::create([
            'member_id' => $member2->id,
            'year' => 2026,
            'month' => 9,
            'basic_salary' => 6500.00,
            'deduction_percentage' => 10.00,
            'subscription_amount' => 650.00,
            'is_paid' => true,
        ]);

        // البحث بـ "محمد جلال" يطابق العضوين
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.generate', [
            'module' => 'subscriptions',
            'search' => 'محمد جلال',
            'columns' => ['member_name', 'national_id', 'department', 'month_year', 'subscription_amount', 'is_paid'],
        ]));

        $response->assertOk();
        // نتحقق من ظهور كلا العضوين دون إسقاط أي منهما
        $response->assertSee('محمد جلال محمد العدلي');
        $response->assertSee('محمد جلال عبد الفتاح');
    }
}

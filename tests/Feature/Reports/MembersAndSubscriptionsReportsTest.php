<?php

namespace Tests\Feature\Reports;

use App\Models\Entity;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\Role;
use App\Models\User;
use App\Reports\Support\ReportRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembersAndSubscriptionsReportsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;
    protected Member $sampleMember;
    protected Entity $sampleEntity;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);

        $this->regularUser = User::factory()->create();

        $this->sampleEntity = Entity::create([
            'name' => 'الإدارة المركزية للطرق والكباري',
            'type' => 'internal',
        ]);

        $this->sampleMember = Member::create([
            'code'         => '1001',
            'name'         => 'أحمد محمود علي',
            'national_id'  => '28001011234567',
            'birth_date'   => '1980-01-01',
            'hiring_date'  => '2005-06-01',
            'join_date'    => '2005-07-01',
            'basic_salary' => 5000.00,
            'entity_id'    => $this->sampleEntity->id,
            'gender'       => 'male',
        ]);

        // اشتراكات تجريبية
        MonthlySubscription::create([
            'member_id'            => $this->sampleMember->id,
            'year'                 => 2026,
            'month'                => 1,
            'basic_salary'         => 5000.00,
            'deduction_percentage' => 6.00,
            'subscription_amount'  => 300.00,
            'is_paid'              => true,
            'paid_at'              => '2026-01-15',
        ]);

        MonthlySubscription::create([
            'member_id'            => $this->sampleMember->id,
            'year'                 => 2026,
            'month'                => 2,
            'basic_salary'         => 5000.00,
            'deduction_percentage' => 6.00,
            'subscription_amount'  => 300.00,
            'is_paid'              => true,
            'paid_at'              => '2026-02-15',
        ]);
    }

    /**
     * 1. التحقق من اكتشاف وتسجيل كافة تقارير الأعضاء والاشتراكات العشرة
     */
    public function test_all_10_reports_are_discovered_in_registry(): void
    {
        $registry = app(ReportRegistry::class);

        $keys = [
            'members.roster',
            'members.demographics',
            'members.movement',
            'members.profile',
            'subscriptions.monthly_collection',
            'subscriptions.annual_summary',
            'subscriptions.arrears',
            'subscriptions.gaps',
            'subscriptions.wage_reconciliation',
            'subscriptions.member_statement',
        ];

        foreach ($keys as $key) {
            $this->assertTrue($registry->has($key), "التقرير [{$key}] لم يتم اكتشافه تلقائياً بالسجل.");
        }
    }

    /**
     * 2. التحقق من فتح شاشة المعاينة لكافة التقارير العشرة بنجاح (HTTP 200)
     */
    public function test_all_10_reports_preview_screens_return_200(): void
    {
        $keys = [
            'members.roster',
            'members.demographics',
            'members.movement',
            'members.profile',
            'subscriptions.monthly_collection',
            'subscriptions.annual_summary',
            'subscriptions.arrears',
            'subscriptions.gaps',
            'subscriptions.wage_reconciliation',
            'subscriptions.member_statement',
        ];

        foreach ($keys as $key) {
            $url = "/reports/{$key}";
            if (str_contains($key, 'profile') || str_contains($key, 'statement')) {
                $url .= "?member_id={$this->sampleMember->id}";
            }

            $response = $this->actingAs($this->admin)->get($url);
            $response->assertStatus(200, "فشل فتح شاشة المعاينة للتقرير [{$key}]");
        }
    }

    /**
     * 3. معيار القبول: عضو بلا رقم قومي وبلا تاريخ ميلاد وبلا جهة لا يسبب استثناء ولا يختفي
     */
    public function test_member_without_national_id_or_birth_date_does_not_fail(): void
    {
        // إنشاء عضو ببيانات ناقصة (تم ترحيله بلا رقم قومي وبلا تاريخ ميلاد وبلا جهة)
        $incompleteMember = Member::create([
            'code'         => '9999',
            'name'         => 'عضو تاريخي مجهول الهوية',
            'national_id'  => '00000000000000', // أو قيمة افتراضية للقيود
            'birth_date'   => null,
            'hiring_date'  => null,
            'join_date'    => null,
            'basic_salary' => 0.00,
            'entity_id'    => null,
            'organization' => null,
            'job_title'    => null,
        ]);

        $response = $this->actingAs($this->admin)->get('/reports/members.roster');
        $response->assertStatus(200);
        $response->assertSee('عضو تاريخي مجهول الهوية');
        $response->assertSee('غير مسجل');
    }

    /**
     * 4. مطابقة إجماليات كشف التحصيل الشهري بمجموع SQL مباشر ومستقل
     */
    public function test_monthly_collection_totals_match_direct_sql_sum(): void
    {
        $year = 2026;
        $month = 1;

        $directSqlSum = (float) MonthlySubscription::where('year', $year)
            ->where('month', $month)
            ->sum('subscription_amount');

        $registry = app(ReportRegistry::class);
        $report = $registry->find('subscriptions.monthly_collection');
        $totals = $report->totals(['year' => $year, 'month' => $month]);

        $this->assertEquals($directSqlSum, $totals['subscription_amount']);
    }

    /**
     * 5. مطابقة إجماليات الملخص السنوي بمجموع SQL مباشر ومستقل
     */
    public function test_annual_summary_totals_match_direct_sql_sum(): void
    {
        $year = 2026;

        $directSqlSubsSum = (float) MonthlySubscription::where('year', $year)
            ->where('is_paid', true)
            ->sum('subscription_amount');

        $registry = app(ReportRegistry::class);
        $report = $registry->find('subscriptions.annual_summary');
        $totals = $report->totals(['year' => $year]);

        $this->assertEquals($directSqlSubsSum, $totals['total_subscriptions']);
    }

    /**
     * 6. فحص التصدير بالصيغ الثلاث لكشف التحصيل الشهري وملف العضو الشامل
     */
    public function test_export_pdf_excel_csv_for_members_profile_and_monthly_collection(): void
    {
        // 1. تصدير PDF لملف العضو الشامل (رسمي بـ QR)
        $pdfRes = $this->actingAs($this->admin)->get("/reports/members.profile/export/pdf?member_id={$this->sampleMember->id}");
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');

        // 2. تصدير Excel لكشف التحصيل الشهري
        $excelRes = $this->actingAs($this->admin)->get('/reports/subscriptions.monthly_collection/export/xlsx?year=2026&month=1');
        $excelRes->assertStatus(200);

        // 3. تصدير CSV لكشف حساب اشتراكات عضو
        $csvRes = $this->actingAs($this->admin)->get("/reports/subscriptions.member_statement/export/csv?member_id={$this->sampleMember->id}");
        $csvRes->assertStatus(200);
        $csvRes->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}

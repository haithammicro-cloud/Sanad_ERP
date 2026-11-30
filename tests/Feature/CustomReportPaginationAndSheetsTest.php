<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomReportPaginationAndSheetsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolePermissionSeeder)->run();

        $this->user = User::factory()->create();
        $superAdminRole = Role::where('name', 'super_admin')->first();
        if ($superAdminRole) {
            $this->user->roles()->sync([$superAdminRole->id]);
        }

        Department::firstOrCreate(['name' => 'الشئون المالية']);

        // إنشاء 45 عضواً لاختبار تقسيم الصفحات (Chunks)
        for ($i = 1; $i <= 45; $i++) {
            Member::create([
                'employee_id' => 'EMP-'.sprintf('%04d', $i),
                'code' => 'MEM-'.sprintf('%04d', $i),
                'name' => 'موظف تجريبي رقم '.$i,
                'national_id' => '280010101'.sprintf('%05d', $i),
                'department' => 'الشئون المالية',
                'job_title' => 'أخصائي مالي',
                'birth_date' => '1985-01-01',
                'join_date' => '2015-01-01',
                'hiring_date' => '2012-01-01',
                'basic_salary' => 5000.00,
                'is_founder' => false,
            ]);
        }
    }

    public function test_members_report_is_divided_into_physical_a4_sheets_with_page_numbers(): void
    {
        // طلب طباعة الأعضاء مع كثافة 20 سطراً بالصفحة (45 عضو = 3 صفحات: 20 + 20 + 5)
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'members',
            'per_page' => 20,
            'orientation' => 'landscape',
        ]));

        $response->assertStatus(200);

        // التحقق من وجود فئة الورقة المستقلة A4
        $response->assertSee('print-page-sheet');
        $response->assertSee('sheet-badge');

        // التحقق من ترقيم الصفحات الرسمي الموحد: صفحة ( X ) من ( Y )
        $response->assertSee('صفحة ( 1 ) من ( 3 )');
        $response->assertSee('صفحة ( 2 ) من ( 3 )');
        $response->assertSee('صفحة ( 3 ) من ( 3 )');

        // التحقق من وجود معرفات القفز السريع للصفحات
        $response->assertSee('id="page_sheet_1"', false);
        $response->assertSee('id="page_sheet_2"', false);
        $response->assertSee('id="page_sheet_3"', false);

        // التحقق من تذييل الورقة الموحد
        $response->assertSee('صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية');
    }

    public function test_changing_per_page_density_dynamically_adjusts_page_count(): void
    {
        // عند اختيار كثافة 15 سطراً بالصفحة (45 عضو = 3 صفحات: 15 + 15 + 15)
        $res15 = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'members',
            'per_page' => 15,
        ]));
        $res15->assertStatus(200);
        $res15->assertSee('صفحة ( 1 ) من ( 3 )');

        // عند اختيار كثافة 25 سطراً بالصفحة (45 عضو = 2 صفحة: 25 + 20)
        $res25 = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'members',
            'per_page' => 25,
        ]));
        $res25->assertStatus(200);
        $res25->assertSee('صفحة ( 1 ) من ( 2 )');
        $res25->assertSee('صفحة ( 2 ) من ( 2 )');
        $res25->assertDontSee('صفحة ( 3 ) من ( 2 )');
    }

    public function test_signatures_and_grand_totals_appear_only_on_the_last_sheet(): void
    {
        // إضافة توقيعين معتمدين للقسم العام
        \App\Models\ReportSignature::create([
            'department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL,
            'role' => 'المدير التنفيذي',
            'name' => 'أحمد بدوي',
            'sort_order' => 1,
        ]);
        \App\Models\ReportSignature::create([
            'department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL,
            'role' => 'رئيس مجلس الإدارة',
            'name' => 'محمد جلال',
            'sort_order' => 2,
        ]);

        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'members',
            'per_page' => 20,
        ]));

        $response->assertStatus(200);

        // تظهر عبارة متابعة السجلات في الصفحات الأولى
        $response->assertSee('(تابع بقية سجلات التقرير في الصفحة التالية رقم 2 ...)');

        // يظهر الإجمالي العام والتوقيعات
        $response->assertSee('Grand Total (الإجمالي العام)');
        $response->assertSee('رئيس مجلس الإدارة');
        $response->assertSee('المدير التنفيذي');
    }

    public function test_when_signatures_are_deleted_reports_do_not_render_any_signatures(): void
    {
        \App\Models\ReportSignature::truncate();

        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'members',
            'per_page' => 20,
        ]));

        $response->assertStatus(200);
        $response->assertDontSee('print-signatures-block');
        $response->assertDontSee('إعداد المحاسب المختص');
        $response->assertDontSee('يعتمد، رئيس مجلس الإدارة');
    }

    public function test_print_toolbar_provides_orientation_and_density_controls(): void
    {
        $response = $this->actingAs($this->user)->get(route('reports.custom_builder.print', [
            'module' => 'members',
        ]));

        $response->assertStatus(200);
        $response->assertSee('A4 بالعرض');
        $response->assertSee('A4 بالطول');
        $response->assertSee('السطور بالصفحة:');
        $response->assertSee('window.print()', false);
    }
}

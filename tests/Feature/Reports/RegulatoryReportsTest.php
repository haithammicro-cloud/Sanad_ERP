<?php

namespace Tests\Feature\Reports;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegulatoryReportsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        auth()->logout();
        $response = $this->get(route('reports.regulatory.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_admin_can_access_regulatory_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.regulatory.index'));

        $response->assertStatus(200);
        $response->assertSee('منظومة النماذج والتقارير الرقابية');
        $response->assertSee('نموذج رقم (2) صناديق');
        $response->assertSee('نموذج رقم (6) صناديق');
    }

    public function test_admin_can_view_form2_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.regulatory.form2'));

        $response->assertStatus(200);
        $response->assertSee('نموذج رقم (2) صناديق');
        $response->assertSee('حصر المواد والتعديلات التي تمت الموافقة عليها');
        $response->assertSee('سطر إضافي');
        $response->assertSee('حفظ وتحديث النموذج');
    }

    public function test_admin_can_save_form2(): void
    {
        $postData = [
            'year' => 2026,
            'title' => 'بيان تعديلات اللائحة لعام 2026 - قرار 548',
            'status' => 'draft',
            'notes' => 'ملاحظات تجريبية لاعتماد التعديلات',
            'items' => [
                [
                    'item_no' => 'المادة (7) - الاشتراكات',
                    'current_text' => 'اشتراك شهري 10%',
                    'amended_text' => 'اشتراك شهري 12%',
                    'approval_reference' => 'قرار الجمعية العمومية بتاريخ 2026/05/01',
                    'actuarial_basis' => 'الدراسة الاكتوارية المعتمدة رقم 15',
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('reports.regulatory.form2.save'), $postData);

        $response->assertRedirect();
        $this->assertDatabaseHas('regulatory_reports', [
            'form_code' => 'form_2',
            'year' => 2026,
            'status' => 'draft',
        ]);
    }

    public function test_admin_can_print_and_export_form2(): void
    {
        // 1. Print view
        $printResponse = $this->actingAs($this->admin)->get(route('reports.regulatory.form2.print', ['year' => 2026]));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('نموذج رقم (2) صناديق');

        // 2. Excel export stream
        $exportResponse = $this->actingAs($this->admin)->get(route('reports.regulatory.form2.export', ['year' => 2026]));
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_can_view_form6_page_with_dynamic_data(): void
    {
        $response = $this->actingAs($this->admin)->get(route('reports.regulatory.form6', ['year' => 2026]));

        $response->assertStatus(200);
        $response->assertSee('نموذج رقم (6) صناديق');
        $response->assertSee('حصر المتغيرات في عدد الأعضاء');
        $response->assertSee('عدد الأعضاء بالصندوق في 31 ديسمبر');
        $response->assertSee('إجمالي عدد السادة أعضاء الصندوق في 31 ديسمبر');
    }

    public function test_admin_can_save_form6(): void
    {
        $postData = [
            'year' => 2026,
            'title' => 'حصر المتغيرات في أعداد الأعضاء لعام 2026',
            'status' => 'submitted',
            'notes' => 'تم الحصر والتدقيق المحاسبي السنوي',
            'metrics' => [
                'prior_year_members' => 3850,
                'joined_current_year' => 150,
                'death_exits' => 20,
                'retirement_exits' => 80,
                'total_disability_exits' => 5,
                'partial_disability_exits' => 2,
                'resignation_exits' => 10,
                'other_exits' => 3,
                'total_exits' => 120,
                'ending_members' => 3880,
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('reports.regulatory.form6.save'), $postData);

        $response->assertRedirect();
        $this->assertDatabaseHas('regulatory_reports', [
            'form_code' => 'form_6',
            'year' => 2026,
            'status' => 'submitted',
        ]);
    }

    public function test_admin_can_print_and_export_form6(): void
    {
        // 1. Print view
        $printResponse = $this->actingAs($this->admin)->get(route('reports.regulatory.form6.print', ['year' => 2026]));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('نموذج رقم (6) صناديق');

        // 2. Excel export stream
        $exportResponse = $this->actingAs($this->admin)->get(route('reports.regulatory.form6.export', ['year' => 2026]));
        $exportResponse->assertStatus(200);
        $exportResponse->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

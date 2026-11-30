<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Entity;
use App\Models\JobTitle;
use App\Models\Member;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OrganizationImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);

        $this->regularUser = User::factory()->create();
    }

    protected function createExcelFile(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rIdx => $row) {
            foreach ($row as $cIdx => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
                $rowNumber = $rIdx + 1;
                $sheet->setCellValueExplicit("{$colLetter}{$rowNumber}", (string) $val, DataType::TYPE_STRING);
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'org_test_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile($tempPath, 'test_org_import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_unauthorized_user_cannot_access_import_or_template(): void
    {
        $this->actingAs($this->regularUser)
            ->get(route('organization.template'))
            ->assertForbidden();

        $file = $this->createExcelFile([['test']]);
        $this->actingAs($this->regularUser)
            ->post(route('organization.import'), ['file' => $file])
            ->assertForbidden();
    }

    public function test_admin_can_download_organization_template(): void
    {
        $response = $this->actingAs($this->admin)->get(route('organization.template'));
        $response->assertOk();
        $this->assertTrue(str_contains($response->headers->get('content-disposition'), 'sanad_template_organization_'));
    }

    public function test_admin_can_import_organization_structure_and_link_members(): void
    {
        // 1. إنشاء عضوين برقم قومي
        $nid1 = '28507150101234';
        $nid2 = '29003200201244';

        $member1 = Member::create([
            'national_id' => $nid1,
            'name' => 'عضو أول للاختبار',
            'join_date' => '2015-01-01',
            'basic_salary' => 5000.00,
        ]);

        $member2 = Member::create([
            'national_id' => $nid2,
            'name' => 'عضو ثان للاختبار',
            'join_date' => '2018-05-01',
            'basic_salary' => 6000.00,
        ]);

        // 2. إعداد أسطر ملف الإكسيل
        $header = ['الجهة', 'نوع الجهة', 'القطاع / الإدارة', 'القسم', 'المسمى الوظيفي', 'الرقم القومي', 'الاسم'];
        $rows = [
            $header,
            ['الهيئة العامة للطرق والكباري', 'داخلية', 'قطاع الكباري المستحدث', 'قسم المشروعات الكبرى', 'مهندس كباري أول', $nid1, 'عضو أول للاختبار'],
            ['الهيئة العامة للطرق والكباري', 'داخلية', 'قطاع الكباري المستحدث', 'قسم الصيانة الوقائية', 'فني صيانة وتشغيل', $nid2, 'عضو ثان للاختبار'],
            ['وزارة النقل', 'خارجية', 'قطاع النقل البري والنهري', 'إدارة التخطيط الاستراتيجي', 'باحث تخطيط', '', ''],
        ];

        $file = $this->createExcelFile($rows);

        // 3. رفع الملف واعتماده
        $response = $this->actingAs($this->admin)->post(route('organization.import'), [
            'file' => $file,
            'link_members' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 4. التحقق من إنشاء بنود الهيكل التنظيمي
        $this->assertDatabaseHas('entities', ['name' => 'الهيئة العامة للطرق والكباري', 'type' => 'internal']);
        $this->assertDatabaseHas('entities', ['name' => 'وزارة النقل', 'type' => 'external']);

        $entityInternal = Entity::where('name', 'الهيئة العامة للطرق والكباري')->first();
        $this->assertDatabaseHas('departments', ['name' => 'قطاع الكباري المستحدث', 'entity_id' => $entityInternal->id]);

        $this->assertDatabaseHas('sections', ['name' => 'قسم المشروعات الكبرى']);
        $this->assertDatabaseHas('sections', ['name' => 'قسم الصيانة الوقائية']);

        $this->assertDatabaseHas('job_titles', ['name' => 'مهندس كباري أول']);
        $this->assertDatabaseHas('job_titles', ['name' => 'فني صيانة وتشغيل']);

        // 5. التحقق من تحديث وربط ملفات الأعضاء آلياً
        $member1->refresh();
        $dept = Department::where('name', 'قطاع الكباري المستحدث')->first();
        $sec1 = Section::where('name', 'قسم المشروعات الكبرى')->first();
        $job1 = JobTitle::where('name', 'مهندس كباري أول')->first();

        $this->assertEquals($entityInternal->id, $member1->entity_id);
        $this->assertEquals($dept->id, $member1->department_id);
        $this->assertEquals($sec1->id, $member1->section_id);
        $this->assertEquals($job1->id, $member1->job_title_id);

        // 6. التحقق من تسجيل سجل التدقيق الجنائي
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'organization.import',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_bulk_delete_all_unused_job_titles(): void
    {
        $job1 = JobTitle::create(['name' => 'وظيفة مرتبطة']);
        $job2 = JobTitle::create(['name' => 'وظيفة غير مرتبطة 1']);
        $job3 = JobTitle::create(['name' => 'وظيفة غير مرتبطة 2']);

        // نربط الأولى بعضو
        Member::create([
            'member_code' => 99991,
            'national_id' => '29001011234567',
            'name' => 'عضو للتجربة',
            'job_title_id' => $job1->id,
            'status' => 'active',
            'membership_date' => '2020-01-01',
            'salary' => 5000,
            'basic_salary' => 5000,
        ]);

        $response = $this->actingAs($this->admin)->post(route('organization.bulk_destroy', 'job_title'), [
            'all_unused' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // الوظيفة المرتبطة لا تُحذف
        $this->assertDatabaseHas('job_titles', ['id' => $job1->id]);
        // الوظائف غير المرتبطة تُحذف
        $this->assertDatabaseMissing('job_titles', ['id' => $job2->id]);
        $this->assertDatabaseMissing('job_titles', ['id' => $job3->id]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'bulk_delete_organization_nodes',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_bulk_delete_selected_ids(): void
    {
        $sec1 = Section::create(['name' => 'قسم محدد 1']);
        $sec2 = Section::create(['name' => 'قسم محدد 2']);
        $sec3 = Section::create(['name' => 'قسم غير محدد']);

        $response = $this->actingAs($this->admin)->post(route('organization.bulk_destroy', 'section'), [
            'ids' => [$sec1->id, $sec2->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('sections', ['id' => $sec1->id]);
        $this->assertDatabaseMissing('sections', ['id' => $sec2->id]);
        $this->assertDatabaseHas('sections', ['id' => $sec3->id]);
    }
}

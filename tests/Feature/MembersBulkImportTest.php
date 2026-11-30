<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MembersBulkImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], [
            'display_name' => 'مدير النظام الأعلى',
        ]);
        $this->admin->roles()->attach($role->id);
    }

    protected function createExcelFile(array $rows, string $prefix = 'mem_imp'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIndex => $cols) {
            foreach ($cols as $colIndex => $val) {
                $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1) . ($rowIndex + 1);
                $sheet->setCellValue($cellCoordinate, $val);
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), $prefix) . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile(
            $tempPath,
            'members_test.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_members_import_creates_new_members_successfully(): void
    {
        $this->actingAs($this->admin);

        $file = $this->createExcelFile([
            ['الرقم القومي', 'اسم العضو', 'رقم الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الإدارة', 'الجهة', 'الوظيفة', 'منتدب', 'ملاحظات'],
            ['29101010100115', 'أحمد كمال المنياوي', 'EMP-101', '2015-01-01', '2016-01-01', 'الشؤون القانونية', 'هيئة الطرق', 'باحث قانوني', 'لا', 'ملاحظة 1'],
        ]);

        $response = $this->post(route('members.import'), [
            'file' => $file,
            'duplicate_decision' => 'skip',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'national_id' => '29101010100115',
            'name' => 'أحمد كمال المنياوي',
            'job_title' => 'باحث قانوني',
        ]);
    }

    public function test_members_import_with_skip_decision_skips_existing_national_ids(): void
    {
        $this->actingAs($this->admin);

        Member::create([
            'national_id' => '29101010100115',
            'name' => 'الاسم الأصلي المحفوظ',
            'hiring_date' => '2010-01-01',
            'join_date' => '2011-01-01',
            'job_title' => 'مهندس أول',
            'birth_date' => '1991-01-01',
            'retirement_date' => '2051-01-01',
            'status' => 'active',
        ]);

        $file = $this->createExcelFile([
            ['الرقم القومي', 'اسم العضو', 'رقم الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الإدارة', 'الجهة', 'الوظيفة', 'منتدب', 'ملاحظات'],
            ['29101010100115', 'محاولة تعديل اسم', 'EMP-MOD', '2015-01-01', '2016-01-01', 'إدارة ثانية', 'جهة ثانية', 'مدير', 'لا', 'ملاحظة'],
        ]);

        $response = $this->post(route('members.import'), [
            'file' => $file,
            'duplicate_decision' => 'skip',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $member = Member::where('national_id', '29101010100115')->first();
        $this->assertEquals('الاسم الأصلي المحفوظ', $member->name);
        $this->assertEquals('مهندس أول', $member->job_title);
    }

    public function test_members_import_with_update_decision_updates_existing_member_profile(): void
    {
        $this->actingAs($this->admin);

        $member = Member::create([
            'national_id' => '29101010100115',
            'name' => 'سعيد محمود عبد الله',
            'hiring_date' => '2010-01-01',
            'join_date' => '2011-01-01',
            'job_title' => 'مساعد فني',
            'department' => 'المنطقة الأولى',
            'birth_date' => '1991-01-01',
            'retirement_date' => '2051-01-01',
            'status' => 'active',
        ]);

        $file = $this->createExcelFile([
            ['الرقم القومي', 'اسم العضو', 'رقم الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الإدارة', 'الجهة', 'الوظيفة', 'منتدب', 'ملاحظات'],
            ['29101010100115', 'سعيد محمود عبد الله', 'EMP-UPDATED', '2010-01-01', '2011-01-01', 'الإدارة المركزية للصيانة', 'الهيئة', 'رئيس قسم الصيانة', 'لا', 'تم التحديث'],
        ]);

        $response = $this->post(route('members.import'), [
            'file' => $file,
            'duplicate_decision' => 'update',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $member->refresh();
        $this->assertEquals('رئيس قسم الصيانة', $member->job_title);
        $this->assertEquals('الإدارة المركزية للصيانة', $member->department);
        $this->assertEquals('EMP-UPDATED', $member->employee_id);
    }

    public function test_members_import_with_reject_decision_fails_on_duplicate(): void
    {
        $this->actingAs($this->admin);

        Member::create([
            'national_id' => '29101010100115',
            'name' => 'عضو موجود',
            'hiring_date' => '2010-01-01',
            'join_date' => '2011-01-01',
            'birth_date' => '1991-01-01',
            'retirement_date' => '2051-01-01',
            'status' => 'active',
        ]);

        $file = $this->createExcelFile([
            ['الرقم القومي', 'اسم العضو', 'رقم الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الإدارة', 'الجهة', 'الوظيفة', 'منتدب', 'ملاحظات'],
            ['29101010100115', 'محاولة استيراد مكرر', 'EMP-REJ', '2010-01-01', '2011-01-01', 'إدارة', 'جهة', 'وظيفة', 'لا', ''],
        ]);

        $response = $this->post(route('members.import'), [
            'file' => $file,
            'duplicate_decision' => 'reject',
        ]);

        $response->assertSessionHasErrors(['file']);
    }
}

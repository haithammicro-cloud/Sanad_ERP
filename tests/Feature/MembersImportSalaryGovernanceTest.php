<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MembersImportSalaryGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']);
        $this->admin->roles()->attach($role->id);
    }

    protected function createExcelFile(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIndex => $cols) {
            foreach ($cols as $colIndex => $val) {
                $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1) . ($rowIndex + 1);
                $sheet->setCellValue($cellCoordinate, $val);
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'mem_sal') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile(
            $tempPath,
            'members_sal_test.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_hrm03_member_import_with_salary_creates_member_and_member_salary_record(): void
    {
        $this->actingAs($this->admin);

        $file = $this->createExcelFile([
            ['الرقم القومي', 'اسم العضو', 'رقم الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'المرتب الأساسي', 'الإدارة', 'الجهة', 'الوظيفة', 'منتدب', 'ملاحظات'],
            ['29101010100115', 'أحمد كمال المنياوي', 'EMP-101', '2015-01-01', '2016-01-01', 4500, 'الشؤون القانونية', 'هيئة الطرق', 'باحث قانوني', 'لا', 'ملاحظة 1'],
        ]);

        $response = $this->post(route('members.import'), [
            'file' => $file,
            'duplicate_decision' => 'skip',
        ]);

        $response->assertRedirect();
        $member = Member::where('national_id', '29101010100115')->first();
        $this->assertNotNull($member);
        $this->assertEquals(4500, (float) $member->basic_salary);

        $salaryRecord = MemberSalary::where('member_id', $member->id)->first();
        $this->assertNotNull($salaryRecord);
        $this->assertEquals(4500, (float) $salaryRecord->basic_salary);
        $this->assertEquals('2016-01-01', $salaryRecord->effective_from->format('Y-m-d'));
    }

    public function test_hrm03_member_import_without_salary_creates_baseline_salary_record_and_marks_notes(): void
    {
        $this->actingAs($this->admin);

        $file = $this->createExcelFile([
            ['الرقم القومي', 'اسم العضو', 'رقم الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الإدارة', 'الجهة', 'الوظيفة', 'منتدب', 'ملاحظات'],
            ['29202020200226', 'محمود حسن الخضري', 'EMP-102', '2018-01-01', '2019-01-01', 'الشؤون الإدارية', 'هيئة الطرق', 'أخصائي', 'لا', ''],
        ]);

        $response = $this->post(route('members.import'), [
            'file' => $file,
            'duplicate_decision' => 'skip',
        ]);

        $response->assertRedirect();
        $member = Member::where('national_id', '29202020200226')->first();
        $this->assertNotNull($member);
        $this->assertStringContainsString('تنبيه: تم الاستيراد بدون أجر أساسي', (string) $member->notes);

        $salaryRecord = MemberSalary::where('member_id', $member->id)->first();
        $this->assertNotNull($salaryRecord);
        $this->assertEquals(0, (float) $salaryRecord->basic_salary);
    }
}

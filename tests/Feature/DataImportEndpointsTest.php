<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DataImportEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات إدارية', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'غرامات تأخير', 'type' => 'revenue', 'is_active' => true]);
    }

    public function test_salaries_import_with_valid_excel_updates_member_salaries(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $member = Member::create([
            'name' => 'محمود حسن التجريبي',
            'national_id' => '29101010100115',
            'employee_id' => 'EMP-SAL-01',
            'membership_status' => 'active',
            'join_date' => '2015-01-01',
            'hiring_date' => '2010-01-01',
            'birth_date' => '1991-01-01',
            'basic_salary' => 5000,
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'الرقم القومي');
        $sheet->setCellValue('B1', 'اسم العضو');
        $sheet->setCellValue('C1', 'رقم العضو');
        $sheet->setCellValue('D1', 'الأجر الوظيفي');

        $sheet->setCellValue('A2', '29101010100115');
        $sheet->setCellValue('B2', 'محمود حسن التجريبي');
        $sheet->setCellValue('C2', 'EMP-SAL-01');
        $sheet->setCellValue('D2', 7500.50);

        $tempPath = tempnam(sys_get_temp_dir(), 'sal_test') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile(
            $tempPath,
            'salaries_import.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->post(route('salaries.import'), [
            'title' => 'علاوة دورية 2026',
            'salary_date' => '2026-10-01',
            'effective_date' => '2026-10-01',
            'file' => $file,
        ]);

        @unlink($tempPath);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('member_salaries', [
            'member_id' => $member->id,
            'basic_salary' => 7500.50,
        ]);

        $salaryRecord = MemberSalary::where('member_id', $member->id)->first();
        $this->assertNotNull($salaryRecord);
        $this->assertEquals('2026-10-01', $salaryRecord->salary_date->format('Y-m-d'));
    }

    public function test_salaries_import_rejects_invalid_file_format(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $invalidFile = UploadedFile::fake()->create('salaries.txt', 10, 'text/plain');

        $response = $this->post(route('salaries.import'), [
            'title' => 'علاوة دورية 2026',
            'salary_date' => '2026-10-01',
            'effective_date' => '2026-10-01',
            'file' => $invalidFile,
        ]);

        $response->assertSessionHasErrors(['file']);
    }

    public function test_members_import_with_valid_excel_creates_new_member(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'الرقم القومي');
        $sheet->setCellValue('B1', 'اسم العضو');
        $sheet->setCellValue('C1', 'رقم الموظف');
        $sheet->setCellValue('D1', 'تاريخ التعيين');
        $sheet->setCellValue('E1', 'تاريخ الاشتراك');
        $sheet->setCellValue('F1', 'الإدارة');
        $sheet->setCellValue('G1', 'الجهة');
        $sheet->setCellValue('H1', 'الوظيفة');
        $sheet->setCellValue('I1', 'منتدب');
        $sheet->setCellValue('J1', 'ملاحظات');

        $sheet->setCellValue('A2', '29101010100115');
        $sheet->setCellValue('B2', 'عضو جديد عبر الاستيراد');
        $sheet->setCellValue('C2', 'EMP-NEW-99');
        $sheet->setCellValue('D2', '2012-05-01');
        $sheet->setCellValue('E2', '2015-06-01');
        $sheet->setCellValue('F2', 'إدارة الكباري');
        $sheet->setCellValue('G2', 'الهيئة العامة للطرق');
        $sheet->setCellValue('H2', 'مهندس صيانة');
        $sheet->setCellValue('I2', 'لا');
        $sheet->setCellValue('J2', 'تم الاستيراد بنجاح');

        $tempPath = tempnam(sys_get_temp_dir(), 'mem_test') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile(
            $tempPath,
            'members_import.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->post(route('members.import'), [
            'file' => $file,
        ]);

        @unlink($tempPath);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'national_id' => '29101010100115',
            'name' => 'عضو جديد عبر الاستيراد',
            'employee_id' => 'EMP-NEW-99',
        ]);
    }

    public function test_members_import_rejects_invalid_file_format(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $invalidFile = UploadedFile::fake()->create('members.txt', 10, 'text/plain');

        $response = $this->post(route('members.import'), [
            'file' => $invalidFile,
        ]);

        $response->assertSessionHasErrors(['file']);
    }

    public function test_loans_installments_process_upload_with_valid_excel_pays_installment(): void
    {
        $creator = User::factory()->create(['name' => 'Loan Officer']);
        $checker = $this->createSuperAdmin();
        $this->actingAs($checker);

        $member = Member::create([
            'name' => 'علي عبد الله',
            'national_id' => '29101010100115',
            'employee_id' => 'EMP-LOAN-01',
            'membership_status' => 'active',
            'join_date' => '2010-01-01',
            'hiring_date' => '2005-01-01',
            'birth_date' => '1991-01-01',
            'basic_salary' => 8000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'requested_loan_amount' => 1000,
            'loan_amount' => 1000,
            'interest_rate' => 0,
            'duration_months' => 1,
            'total_amount_with_interest' => 1000,
            'monthly_installment' => 1000,
            'loan_date' => '2026-09-01',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-10-15',
            'principal_amount' => 1000.00,
            'interest_amount' => 0.00,
            'is_paid' => false,
            'status' => 'pending',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'alrkm_alkwmy');
        $sheet->setCellValue('B1', 'kwd_almothf');
        $sheet->setCellValue('C1', 'kym_alkst');

        $sheet->setCellValue('A2', '29101010100115');
        $sheet->setCellValue('B2', 'EMP-LOAN-01');
        $sheet->setCellValue('C2', 1000);

        $tempPath = tempnam(sys_get_temp_dir(), 'inst_test') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile(
            $tempPath,
            'installments_import.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->post(route('loans.installments.process_upload'), [
            'target_year' => 2026,
            'target_month' => 10,
            'excel_file' => $file,
        ]);

        @unlink($tempPath);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('loan_installments', [
            'id' => $installment->id,
            'is_paid' => 1,
            'status' => 'paid',
            'paid_amount' => 1000,
        ]);
    }

    public function test_loans_installments_process_upload_rejects_invalid_file_format(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $invalidFile = UploadedFile::fake()->create('installments.pdf', 10, 'application/pdf');

        $response = $this->post(route('loans.installments.process_upload'), [
            'target_year' => 2026,
            'target_month' => 10,
            'excel_file' => $invalidFile,
        ]);

        $response->assertSessionHasErrors(['excel_file']);
    }

    public function test_loans_installments_download_template_streams_excel_file(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $response = $this->get(route('loans.installments.download_template'));

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }
}

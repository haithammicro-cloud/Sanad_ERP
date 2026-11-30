<?php

namespace Tests\Feature\Migration;

use App\Models\AuditLog;
use App\Models\DataMigrationBatch;
use App\Models\DataMigrationRow;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MonthlySubscription;
use App\Models\Role;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DataMigrationToolkitTest extends TestCase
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

        $tempPath = tempnam(sys_get_temp_dir(), 'mig_test_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile($tempPath, 'test_migration.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_user_without_permission_cannot_access_migration(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('migration.index'));
        $response->assertForbidden();
    }

    public function test_user_with_permission_can_access_migration_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('migration.index'));

        $response->assertOk();
        $response->assertSee('منصة الهجرة التاريخية والفحص الاستباقي الذكي');
        $response->assertSee('1. سجل الأعضاء الأساسي');
        $response->assertSee('2. تدرج الأجور');
        $response->assertSee('3. مصفوفة الاشتراكات');
        $response->assertSee('4. القروض السارية');
    }

    public function test_download_template_for_all_four_types(): void
    {
        $types = ['members', 'salaries', 'subscriptions', 'loans'];

        foreach ($types as $type) {
            $response = $this->actingAs($this->admin)->get(route('migration.template', $type));
            $response->assertOk();
            $this->assertTrue(str_contains($response->headers->get('content-disposition'), "sanad_template_{$type}_"));
        }
    }

    public function test_upload_members_preflight_validates_national_id_duplicates_and_derives_birth_gender(): void
    {
        $header = ['الرقم القومي', 'الاسم', 'الكود', 'التعيين', 'الاشتراك', 'الأجر'];
        $rows = [
            $header,
            ['28507150101234', 'أحمد محمود علي', 'EMP-101', '2010-01-01', '2010-01-01', '5000.00'], // Valid Male
            ['12345', 'خطأ في الرقم القومي', 'EMP-102', '2012-01-01', '2012-01-01', '4000.00'], // Invalid NID
            ['28507150101234', 'تكرار نفس الرقم القومي', 'EMP-103', '2010-01-01', '2010-01-01', '5000.00'], // Duplicate NID
            ['29003200201244', 'فاطمة حسن إبراهيم', 'EMP-104', '2015-05-01', '2015-05-01', '6200.00'], // Valid Female
        ];

        $file = $this->createExcelFile($rows);

        $response = $this->actingAs($this->admin)->post(route('migration.upload', 'members'), [
            'file' => $file,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->assertNotNull($batch);
        $response->assertRedirect(route('migration.show', $batch->id));

        $this->assertEquals(4, $batch->total_rows);
        $this->assertEquals(2, $batch->valid_rows);
        $this->assertEquals(2, $batch->invalid_rows);

        // التحقق من استخراج تاريخ الميلاد والنوع تلقائياً من الرقم القومي دون وجودهما في الإكسيل
        $validRow1 = DataMigrationRow::where('batch_id', $batch->id)->where('row_index', 2)->first();
        $this->assertEquals('valid', $validRow1->validation_status);
        $this->assertEquals('1985-07-15', $validRow1->parsed_data['birth_date']);
        $this->assertEquals('ذكر', $validRow1->parsed_data['gender']);

        $validRow2 = DataMigrationRow::where('batch_id', $batch->id)->where('row_index', 5)->first();
        $this->assertEquals('valid', $validRow2->validation_status);
        $this->assertEquals('1990-03-20', $validRow2->parsed_data['birth_date']);
        $this->assertEquals('أنثى', $validRow2->parsed_data['gender']);

        // التحقق من كشف التكرار في السطر 4
        $duplicateRow = DataMigrationRow::where('batch_id', $batch->id)->where('row_index', 4)->first();
        $this->assertEquals('error', $duplicateRow->validation_status);
    }

    public function test_commit_batch_commits_valid_records_and_skips_errors(): void
    {
        $header = ['الرقم القومي', 'الاسم', 'الكود', 'التعيين', 'الاشتراك', 'الأجر'];
        $rows = [
            $header,
            ['28507150101234', 'أحمد محمود علي', 'EMP-101', '2010-01-01', '2010-01-01', '5000.00'],
            ['12345', 'خطأ في الرقم القومي', 'EMP-102', '2012-01-01', '2012-01-01', '4000.00'],
        ];

        $file = $this->createExcelFile($rows);

        $this->actingAs($this->admin)->post(route('migration.upload', 'members'), [
            'file' => $file,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();

        // تنفيذ عملية الترحيل والاعتماد
        $commitResponse = $this->actingAs($this->admin)->post(route('migration.commit', $batch->id), [
            'skip_errors' => true,
        ]);

        $commitResponse->assertRedirect(route('migration.show', $batch->id));
        $batch->refresh();
        $this->assertEquals('partially_committed', $batch->status);

        // التحقق من إنشاء العضو السليم في جدول الإنتاج الحقيقي members
        $member = Member::where('national_id', '28507150101234')->first();
        $this->assertNotNull($member);
        $this->assertEquals('أحمد محمود علي', $member->name);
        $this->assertEquals('1985-07-15', $member->birth_date->format('Y-m-d'));
        $this->assertEquals(5000.00, (float) $member->basic_salary);

        // التحقق من إنشاء سجل أجر في member_salaries
        $salary = MemberSalary::where('member_id', $member->id)->first();
        $this->assertNotNull($salary);
        $this->assertEquals(5000.00, (float) $salary->basic_salary);

        // التحقق من تسجيل الأثر الجنائي في audit_logs
        $audit = AuditLog::where('action', 'data_migration.commit')->first();
        $this->assertNotNull($audit);
        $this->assertEquals($batch->batch_code, $audit->metadata['batch_code']);
    }

    public function test_upload_and_commit_salaries_recalibrates_member_salary(): void
    {
        $member = Member::create([
            'name' => 'عضو للتدرج الوظيفي',
            'national_id' => '28507150101234',
            'join_date' => '2015-01-01',
            'basic_salary' => 4000.00,
        ]);

        $header = ['الرقم القومي', 'الأجر الجديد'];
        $rows = [
            $header,
            ['28507150101234', '7500.00'],
        ];

        $file = $this->createExcelFile($rows);

        $this->actingAs($this->admin)->post(route('migration.upload', 'salaries'), [
            'file' => $file,
            'effective_date' => '2023-07-01',
            'notes' => 'ترقية وتعديل الأجر الوظيفي',
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->actingAs($this->admin)->post(route('migration.commit', $batch->id));

        $member->refresh();
        $this->assertEquals(7500.00, (float) $member->basic_salary);

        $salaryRecord = MemberSalary::where('member_id', $member->id)->where('basic_salary', 7500.00)->first();
        $this->assertNotNull($salaryRecord);
        $this->assertEquals('2023-07-01', $salaryRecord->effective_date->format('Y-m-d'));
    }

    public function test_upload_and_commit_subscriptions_matrix(): void
    {
        $member = Member::create([
            'name' => 'عضو الاشتراكات',
            'national_id' => '28507150101234',
            'join_date' => '2015-01-01',
            'basic_salary' => 5000.00,
        ]);

        $header = ['الرقم القومي', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'];
        $rows = [
            $header,
            ['28507150101234', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150'],
        ];

        $file = $this->createExcelFile($rows);

        $this->actingAs($this->admin)->post(route('migration.upload', 'subscriptions'), [
            'file' => $file,
            'year' => 2022,
            'is_paid' => 1,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->actingAs($this->admin)->post(route('migration.commit', $batch->id));

        $subsCount = MonthlySubscription::where('member_id', $member->id)->where('year', 2022)->count();
        $this->assertEquals(12, $subsCount);

        $subJan = MonthlySubscription::where('member_id', $member->id)->where('year', 2022)->where('month', 1)->first();
        $this->assertNotNull($subJan);
        $this->assertEquals(150.00, (float) $subJan->subscription_amount);
        $this->assertTrue((bool) $subJan->is_paid);
        $this->assertEquals('2022-01-01', $subJan->deduction_date->format('Y-m-d'));
    }

    public function test_upload_and_commit_loans_generates_loan_and_installments(): void
    {
        $member = Member::create([
            'name' => 'عضو القرض',
            'national_id' => '28507150101234',
            'join_date' => '2015-01-01',
            'basic_salary' => 5000.00,
        ]);

        $header = ['الرقم القومي', 'أصل القرض', 'الرصيد المتبقي', 'القسط', 'الأقساط المتبقية', 'الشيك'];
        $rows = [
            $header,
            ['28507150101234', '20000.00', '8000.00', '500.00', '16', 'CHK-9912'],
        ];

        $file = $this->createExcelFile($rows);

        $this->actingAs($this->admin)->post(route('migration.upload', 'loans'), [
            'file' => $file,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->actingAs($this->admin)->post(route('migration.commit', $batch->id));

        $loan = Loan::where('member_id', $member->id)->first();
        $this->assertNotNull($loan);
        $this->assertEquals(20000.00, (float) $loan->requested_loan_amount);
        $this->assertEquals(500.00, (float) $loan->monthly_installment);
        $this->assertEquals('active', $loan->status);

        $installments = LoanInstallment::where('loan_id', $loan->id)->get();
        $this->assertCount(16, $installments);
        $this->assertEquals(500.00, (float) $installments->first()->principal_amount);
    }

    public function test_export_errors_generates_excel_download(): void
    {
        $batch = DataMigrationBatch::create([
            'batch_code' => 'MIG-ERR-TEST',
            'migration_type' => 'members',
            'original_filename' => 'errors.xlsx',
            'status' => 'validated',
            'total_rows' => 1,
            'invalid_rows' => 1,
            'user_id' => $this->admin->id,
        ]);

        DataMigrationRow::create([
            'batch_id' => $batch->id,
            'row_index' => 2,
            'national_id' => '12345',
            'raw_data' => ['12345', 'اسم معطوب'],
            'parsed_data' => [],
            'validation_status' => 'error',
            'validation_messages' => [
                ['type' => 'error', 'text' => 'الرقم القومي يجب أن يتكون من 14 رقماً'],
            ],
        ]);

        $response = $this->actingAs($this->admin)->get(route('migration.errors', $batch->id));

        $response->assertOk();
        $this->assertTrue(str_contains($response->headers->get('content-disposition'), "migration_errors_batch_{$batch->id}_"));
    }

    public function test_cancel_batch_deletes_staging_rows(): void
    {
        $batch = DataMigrationBatch::create([
            'batch_code' => 'MIG-CNC-TEST',
            'migration_type' => 'members',
            'original_filename' => 'cancel.xlsx',
            'status' => 'validated',
            'total_rows' => 1,
            'user_id' => $this->admin->id,
        ]);

        DataMigrationRow::create([
            'batch_id' => $batch->id,
            'row_index' => 2,
            'national_id' => '28507150101234',
            'raw_data' => ['28507150101234'],
            'parsed_data' => [],
            'validation_status' => 'valid',
            'validation_messages' => [],
        ]);

        $response = $this->actingAs($this->admin)->delete(route('migration.cancel', $batch->id));

        $response->assertRedirect(route('migration.index'));
        $this->assertDatabaseMissing('data_migration_batches', ['id' => $batch->id]);
        $this->assertDatabaseMissing('data_migration_rows', ['batch_id' => $batch->id]);
    }

    public function test_handles_malformed_dual_national_ids_without_crash(): void
    {
        $rows = [
            ['الرقم القومي', 'أصل القرض', 'الرصيد المتبقي', 'القسط الشهري', 'الأقساط المتبقية', 'رقم الشيك'],
            ['27302052100773 / 28302052100773', '10000', '5000', '500', '10', 'CHK-99'],
        ];

        $file = $this->createExcelFile($rows);

        $response = $this->actingAs($this->admin)->post(route('migration.upload', 'loans'), [
            'file' => $file,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->assertNotNull($batch);
        $this->assertEquals(1, $batch->total_rows);
        $this->assertEquals(0, $batch->valid_rows);
        $this->assertEquals(1, $batch->invalid_rows);

        $row = DataMigrationRow::where('batch_id', $batch->id)->first();
        $this->assertEquals('error', $row->validation_status);
        $this->assertEquals('27302052100773 / 28302052100773', $row->national_id);
        $this->assertTrue(str_contains(json_encode($row->validation_messages, JSON_UNESCAPED_UNICODE), 'الرقم القومي غير صالح'));
    }

    public function test_cannot_cancel_partially_committed_batch(): void
    {
        $batch = DataMigrationBatch::create([
            'batch_code' => 'MIG-PRT-TEST',
            'migration_type' => 'loans',
            'original_filename' => 'loans.xlsx',
            'status' => 'partially_committed',
            'total_rows' => 10,
            'valid_rows' => 8,
            'invalid_rows' => 2,
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('migration.cancel', $batch->id));
        $response->assertSessionHasErrors(['msg']);
        $this->assertDatabaseHas('data_migration_batches', ['id' => $batch->id]);
    }

    public function test_batch_view_shows_guidance_alert_when_all_rows_are_rejected(): void
    {
        $batch = DataMigrationBatch::create([
            'batch_code' => 'MIG-REJ-ALL',
            'migration_type' => 'loans',
            'original_filename' => 'loans_all_invalid.xlsx',
            'status' => 'validated',
            'total_rows' => 83,
            'valid_rows' => 0,
            'invalid_rows' => 83,
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('migration.show', $batch->id));
        $response->assertOk();
        $response->assertSee('تنبيه تدقيق جنائي: كافة سطور هذا الملف');
        $response->assertSee('الأرقام القومية للعملاء غير مسجلة في قاعدة بيانات الأعضاء الحالية');
        $response->assertDontSee('اعتماد وترحيل السليم');
    }

    public function test_smart_header_detection_with_title_banner_on_first_row(): void
    {
        $rows = [
            ['صندوق التأمين الخاص - كشف العاملين بالهيئة لعام 2024'], // سطر عنوان مدمج
            ['الرقم القومي', 'اسم العضو الرباعي', 'كود الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الأجر الأساسي'], // سطر الترويسة الفعلي
            ['28507150101234', 'محمود حسن عبد الله', 'EMP-7701', '2010-01-01', '2010-01-01', '4500'],
        ];

        $file = $this->createExcelFile($rows);

        $response = $this->actingAs($this->admin)->post(route('migration.upload', 'members'), [
            'file' => $file,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->assertNotNull($batch);
        $this->assertEquals(1, $batch->total_rows);
        $this->assertEquals(1, $batch->valid_rows);
        $this->assertEquals(0, $batch->invalid_rows);
    }

    public function test_flexible_column_mapping_when_columns_are_reordered(): void
    {
        // ملف إكسيل بترتيب أعمدة مختلف: الاسم أولاً ثم الرقم القومي ثم الكود
        $rows = [
            ['اسم العضو الرباعي', 'الرقم القومي', 'كود الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الأجر الأساسي'],
            ['خالد عبد العزيز السيد', '29003150101234', 'EMP-8802', '15/07/2012', '15/07/2012', '5200'],
        ];

        $file = $this->createExcelFile($rows);

        $response = $this->actingAs($this->admin)->post(route('migration.upload', 'members'), [
            'file' => $file,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->assertNotNull($batch);
        $this->assertEquals(1, $batch->total_rows);
        $this->assertEquals(1, $batch->valid_rows);

        $row = DataMigrationRow::where('batch_id', $batch->id)->first();
        $this->assertEquals('29003150101234', $row->national_id);
        $this->assertEquals('خالد عبد العزيز السيد', $row->parsed_data['name']);
        $this->assertEquals('EMP-8802', $row->parsed_data['employee_id']);
        $this->assertEquals('2012-07-15', substr($row->parsed_data['hiring_date'], 0, 10));
    }

    public function test_recheck_batch_resolves_previously_unmatched_rows_after_member_created(): void
    {
        $nid = '29001010109999';

        // 1. رفع ملف قروض لعضو غير موجود بقاعدة البيانات
        $rows = [
            ['الرقم القومي', 'أصل القرض', 'الرصيد المتبقي', 'القسط الشهري', 'الأقساط المتبقية', 'رقم الشيك'],
            [$nid, '20000', '10000', '500', '20', 'CHK-1122'],
        ];

        $file = $this->createExcelFile($rows);
        $this->actingAs($this->admin)->post(route('migration.upload', 'loans'), [
            'file' => $file,
        ]);

        $batch = DataMigrationBatch::latest('id')->first();
        $this->assertEquals(0, $batch->valid_rows);
        $this->assertEquals(1, $batch->invalid_rows);

        // 2. تسجيل العضو في النظام
        Member::create([
            'national_id' => $nid,
            'name' => 'عضو مستورد لاحقاً',
            'birth_date' => '1990-01-01',
            'basic_salary' => 6000,
            'status' => 'active',
        ]);

        // 3. استدعاء فحص وتدقيق الدفعة
        $response = $this->actingAs($this->admin)->post(route('migration.recheck', $batch->id));
        $response->assertRedirect(route('migration.show', $batch->id));
        $response->assertSessionHas('success');

        $batch->refresh();
        $this->assertEquals(1, $batch->valid_rows);
        $this->assertEquals(0, $batch->invalid_rows);

        $row = DataMigrationRow::where('batch_id', $batch->id)->first();
        $this->assertEquals('valid', $row->validation_status);
        $this->assertNotNull($row->parsed_data['member_id']);
    }

    public function test_auto_recheck_triggered_when_members_batch_is_committed(): void
    {
        $nid = '29001010108888';

        // 1. إنشاء دفعة قروض معلقة لعضو غير مسجل
        $loanRows = [
            ['الرقم القومي', 'أصل القرض', 'الرصيد المتبقي', 'القسط الشهري', 'الأقساط المتبقية', 'رقم الشيك'],
            [$nid, '15000', '7500', '500', '15', 'CHK-3344'],
        ];
        $loanFile = $this->createExcelFile($loanRows);
        $this->actingAs($this->admin)->post(route('migration.upload', 'loans'), ['file' => $loanFile]);
        $loanBatch = DataMigrationBatch::latest('id')->first();
        $this->assertEquals(1, $loanBatch->invalid_rows);

        // 2. رفع واعتماد دفعة أعضاء تحوي نفس الرقم القومي
        $memberRows = [
            ['الرقم القومي', 'اسم العضو الرباعي', 'كود الموظف', 'تاريخ التعيين', 'تاريخ الاشتراك', 'الأجر الأساسي'],
            [$nid, 'عضو دفعة الأعضاء الجديدة', 'EMP-9901', '2015-01-01', '2015-01-01', '5000'],
        ];
        $memberFile = $this->createExcelFile($memberRows);
        $this->actingAs($this->admin)->post(route('migration.upload', 'members'), ['file' => $memberFile]);
        $memberBatch = DataMigrationBatch::latest('id')->first();

        // اعتماد دفعة الأعضاء
        $this->actingAs($this->admin)->post(route('migration.commit', $memberBatch->id));

        // 3. التحقق من أن دفعة القروض السابقة تم فحصها وتحديثها آلياً لتصبح سليمة
        $loanBatch->refresh();
        $this->assertEquals(1, $loanBatch->valid_rows);
        $this->assertEquals(0, $loanBatch->invalid_rows);
    }

    public function test_sanad_relink_orphans_command_executes_successfully(): void
    {
        $this->artisan('sanad:relink-orphans --dry-run')
            ->assertSuccessful();
    }

    public function test_migration_index_filters_batches_by_status_tabs_and_computes_badges(): void
    {
        // 1. Create batches with different statuses
        $batchPending = DataMigrationBatch::create([
            'batch_code' => 'BATCH-TEST-PENDING',
            'migration_type' => 'members',
            'original_filename' => 'pending.xlsx',
            'total_rows' => 10,
            'valid_rows' => 10,
            'invalid_rows' => 0,
            'warning_rows' => 0,
            'status' => 'validated',
            'user_id' => $this->admin->id,
        ]);

        $batchCommitted = DataMigrationBatch::create([
            'batch_code' => 'BATCH-TEST-COMMITTED',
            'migration_type' => 'salaries',
            'original_filename' => 'committed.xlsx',
            'total_rows' => 5,
            'valid_rows' => 5,
            'invalid_rows' => 0,
            'warning_rows' => 0,
            'status' => 'committed',
            'user_id' => $this->admin->id,
        ]);

        $batchCancelled = DataMigrationBatch::create([
            'batch_code' => 'BATCH-TEST-CANCELLED',
            'migration_type' => 'loans',
            'original_filename' => 'cancelled.xlsx',
            'total_rows' => 3,
            'valid_rows' => 0,
            'invalid_rows' => 3,
            'warning_rows' => 0,
            'status' => 'cancelled',
            'user_id' => $this->admin->id,
        ]);

        // Default or ?status=pending shows pending batch
        $resPending = $this->actingAs($this->admin)->get(route('migration.index', ['status' => 'pending']));
        $resPending->assertOk();
        $resPending->assertSee('BATCH-TEST-PENDING');
        $resPending->assertDontSee('BATCH-TEST-COMMITTED');
        $resPending->assertDontSee('BATCH-TEST-CANCELLED');

        // ?status=committed shows committed batch
        $resCommitted = $this->actingAs($this->admin)->get(route('migration.index', ['status' => 'committed']));
        $resCommitted->assertOk();
        $resCommitted->assertSee('BATCH-TEST-COMMITTED');
        $resCommitted->assertDontSee('BATCH-TEST-PENDING');
        $resCommitted->assertDontSee('BATCH-TEST-CANCELLED');

        // ?status=cancelled shows cancelled batch
        $resCancelled = $this->actingAs($this->admin)->get(route('migration.index', ['status' => 'cancelled']));
        $resCancelled->assertOk();
        $resCancelled->assertSee('BATCH-TEST-CANCELLED');
        $resCancelled->assertDontSee('BATCH-TEST-PENDING');
        $resCancelled->assertDontSee('BATCH-TEST-COMMITTED');

        // ?status=all shows all batches
        $resAll = $this->actingAs($this->admin)->get(route('migration.index', ['status' => 'all']));
        $resAll->assertOk();
        $resAll->assertSee('BATCH-TEST-PENDING');
        $resAll->assertSee('BATCH-TEST-COMMITTED');
        $resAll->assertSee('BATCH-TEST-CANCELLED');
    }

    public function test_template_generation_includes_member_name_in_column_b(): void
    {
        $service = app(\App\Services\Migration\DataMigrationService::class);

        $subSheet = $service->generateTemplate('subscriptions')->getActiveSheet();
        $this->assertEquals('الرقم القومي للعضو (14 رقماً)', $subSheet->getCell('A1')->getValue());
        $this->assertEquals('اسم العضو (استرشادي)', $subSheet->getCell('B1')->getValue());
        $this->assertEquals('يناير (1)', $subSheet->getCell('C1')->getValue());

        $loanSheet = $service->generateTemplate('loans')->getActiveSheet();
        $this->assertEquals('الرقم القومي للعضو (14 رقماً)', $loanSheet->getCell('A1')->getValue());
        $this->assertEquals('اسم العضو (استرشادي)', $loanSheet->getCell('B1')->getValue());
        $this->assertEquals('أصل مبلغ القرض المعتمد (جنيه)', $loanSheet->getCell('C1')->getValue());

        $salSheet = $service->generateTemplate('salaries')->getActiveSheet();
        $this->assertEquals('الرقم القومي للعضو (14 رقماً)', $salSheet->getCell('A1')->getValue());
        $this->assertEquals('اسم العضو (استرشادي)', $salSheet->getCell('B1')->getValue());
        $this->assertEquals('الأجر الأساسي الجديد (جنيه)', $salSheet->getCell('C1')->getValue());
    }

    public function test_upload_subscriptions_and_loans_with_member_name_column(): void
    {
        $nid = '28507150101234';
        Member::create([
            'national_id' => $nid,
            'name' => 'أحمد محمود علي',
            'join_date' => '2015-01-01',
            'basic_salary' => 5000.00,
        ]);

        // 1. Subscriptions with Name in Col B
        $subRows = [
            ['الرقم القومي', 'اسم العضو', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
            [$nid, 'أحمد محمود علي', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150'],
        ];
        $subFile = $this->createExcelFile($subRows);
        $this->actingAs($this->admin)->post(route('migration.upload', 'subscriptions'), [
            'file' => $subFile,
            'year' => 2024,
            'is_paid' => 1,
        ]);
        $subBatch = DataMigrationBatch::latest('id')->first();
        $this->assertEquals(1, $subBatch->valid_rows);
        $this->assertEquals(0, $subBatch->invalid_rows);
        $subRow = DataMigrationRow::where('batch_id', $subBatch->id)->first();
        $this->assertEquals(150.0, $subRow->parsed_data['months'][1]);
        $this->assertEquals(150.0, $subRow->parsed_data['months'][12]);

        // 2. Loans with Name in Col B and start_date in Col G
        $loanRows = [
            ['الرقم القومي', 'اسم العضو', 'أصل مبلغ القرض', 'رصيد القرض المتبقي', 'قيمة القسط الشهري', 'عدد الأقساط المتبقية', 'تاريخ بداية القرض', 'رقم الشيك'],
            [$nid, 'أحمد محمود علي', '20000', '8000', '500', '16', '2024-01-01', 'CHK-88901'],
        ];
        $loanFile = $this->createExcelFile($loanRows);
        $this->actingAs($this->admin)->post(route('migration.upload', 'loans'), [
            'file' => $loanFile,
        ]);
        $loanBatch = DataMigrationBatch::latest('id')->first();
        $this->assertEquals(1, $loanBatch->valid_rows);
        $this->assertEquals(0, $loanBatch->invalid_rows);
        $loanRow = DataMigrationRow::where('batch_id', $loanBatch->id)->first();
        $this->assertEquals(20000.0, $loanRow->parsed_data['loan_amount']);
        $this->assertEquals(8000.0, $loanRow->parsed_data['remaining_balance']);
        $this->assertEquals('2024-01-01', $loanRow->parsed_data['loan_date']);
    }

    public function test_upload_and_commit_subscriptions_with_item_and_type_separation(): void
    {
        $typeFixed = SubscriptionType::firstOrCreate(['name' => 'الاشتراكات الثابتة']);
        $detailBasic = SubscriptionDetail::firstOrCreate(['subscription_type_id' => $typeFixed->id, 'name' => 'المرتب الأساسي']);

        $typeVariable = SubscriptionType::firstOrCreate(['name' => 'الاشتراكات المتغيرة']);
        $detailIncentives = SubscriptionDetail::firstOrCreate(['subscription_type_id' => $typeVariable->id, 'name' => 'الحوافز']);

        $nid = '29001011234567';
        $member = Member::create([
            'national_id' => $nid,
            'name' => 'عضو الاشتراكات المتعددة',
            'join_date' => '2015-01-01',
            'basic_salary' => 5000.00,
        ]);

        // 1. الدفعة الأولى: اشتراكات أساسية ثابتة
        $subRows1 = [
            ['الرقم القومي', 'اسم العضو', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
            [$nid, 'عضو الاشتراكات المتعددة', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150', '150'],
        ];
        $file1 = $this->createExcelFile($subRows1);
        $this->actingAs($this->admin)->post(route('migration.upload', 'subscriptions'), [
            'file' => $file1,
            'year' => 2024,
            'is_paid' => 1,
            'subscription_type_id' => $typeFixed->id,
            'subscription_detail_id' => $detailBasic->id,
        ]);

        $batch1 = DataMigrationBatch::latest('id')->first();
        $this->assertEquals(1, $batch1->valid_rows);
        $this->assertEquals($typeFixed->id, $batch1->parameters['subscription_type_id']);
        $this->assertEquals($detailBasic->id, $batch1->parameters['subscription_detail_id']);

        $row1 = DataMigrationRow::where('batch_id', $batch1->id)->first();
        $this->assertEquals($detailBasic->id, $row1->parsed_data['subscription_detail_id']);
        $this->assertEquals('المرتب الأساسي', $row1->parsed_data['detail_name']);

        // اعتماد وترحيل الدفعة الأولى
        $this->actingAs($this->admin)->post(route('migration.commit', $batch1->id));

        // التحقق من ترحيل 12 شهراً بالبند الأساسي
        $this->assertEquals(12, MonthlySubscription::where('member_id', $member->id)
            ->where('year', 2024)
            ->where('subscription_detail_id', $detailBasic->id)
            ->count()
        );
        $subJan = MonthlySubscription::where('member_id', $member->id)->where('year', 2024)->where('month', 1)->first();
        $this->assertNotNull($subJan);
        $this->assertEquals(150.00, (float) $subJan->subscription_amount);

        // 2. الدفعة الثانية: لنفس العضو ونفس السنة ولكن لبند مختلف (الاشتراكات المتغيرة - الحوافز)
        $subRows2 = [
            ['الرقم القومي', 'اسم العضو', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
            [$nid, 'عضو الاشتراكات المتعددة', '50', '50', '50', '50', '50', '50', '50', '50', '50', '50', '50', '50'],
        ];
        $file2 = $this->createExcelFile($subRows2);
        $this->actingAs($this->admin)->post(route('migration.upload', 'subscriptions'), [
            'file' => $file2,
            'year' => 2024,
            'is_paid' => 1,
            'subscription_type_id' => $typeVariable->id,
            'subscription_detail_id' => $detailIncentives->id,
        ]);

        $batch2 = DataMigrationBatch::latest('id')->first();
        $this->assertEquals(1, $batch2->valid_rows);
        $this->actingAs($this->admin)->post(route('migration.commit', $batch2->id));

        // التحقق من ترحيل 12 شهراً لبند الحوافز المستقل
        $this->assertEquals(12, MonthlySubscription::where('member_id', $member->id)
            ->where('year', 2024)
            ->where('subscription_detail_id', $detailIncentives->id)
            ->count()
        );
        $subJanInc = MonthlySubscription::where('member_id', $member->id)
            ->where('year', 2024)
            ->where('month', 1)
            ->where('subscription_detail_id', $detailIncentives->id)
            ->first();
        $this->assertNotNull($subJanInc);
        $this->assertEquals(50.00, (float) $subJanInc->subscription_amount);

        // التحقق من تعايش كلا البندين معاً لنفس العضو في نفس السنة (إجمالي 24 سجلاً مستقلاً)
        $this->assertEquals(24, MonthlySubscription::where('member_id', $member->id)
            ->where('year', 2024)
            ->count()
        );
    }
}

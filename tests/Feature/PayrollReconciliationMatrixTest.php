<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PayrollReconciliationMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::first() ?? User::factory()->create();
    }

    public function test_reconciliation_matrix_loads_with_pagination()
    {
        // إنشاء بعض الأعضاء للتأكد من عمل التبويب
        for ($i = 1; $i <= 30; $i++) {
            Member::create([
                'name' => "عضو تجريبي {$i}",
                'national_id' => '2900101010'.str_pad($i, 4, '0', STR_PAD_LEFT),
                'employee_id' => 'EMP'.$i,
                'status' => 'active',
                'membership_date' => '2020-01-01',
                'department' => 'إدارة الحسابات',
            ]);
        }

        $response = $this->actingAs($this->user)->get(route('payroll_reconciliation.matrix', [
            'month' => 1,
            'year' => 2026,
            'per_page' => 25,
            'load_matrix' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('rows');
        $response->assertViewHas('summary');
        $response->assertSee('مصفوفة استحقاقات وفروق المرتبات');
        $response->assertSee('الصفحة <strong>1</strong> من <strong>2</strong>', false);
    }

    public function test_reconciliation_matrix_shows_on_demand_prompt_when_not_requested()
    {
        Member::create([
            'name' => 'عضو تجريبي 1',
            'national_id' => '29001010100001',
            'employee_id' => 'EMP1',
            'status' => 'active',
            'membership_date' => '2020-01-01',
            'department' => 'الشؤون الإدارية',
        ]);

        // زيارة الصفحة لأول مرة دون طلب صريح
        $response = $this->actingAs($this->user)->get(route('payroll_reconciliation.matrix'));

        $response->assertStatus(200);
        $response->assertViewHas('hasRequested', false);
        $response->assertSee('التحميل عند الطلب');
        $response->assertSee('عرض مصفوفة الاستحقاقات لشهر');
    }

    public function test_reconciliation_matrix_filters_by_stream_subscriptions_and_loans()
    {
        $member = Member::create([
            'name' => 'أحمد محمود',
            'national_id' => '29001010109999',
            'employee_id' => 'EMP99',
            'status' => 'active',
            'membership_date' => '2020-01-01',
            'department' => 'الورش',
        ]);

        DB::table('monthly_subscriptions')->insert([
            'member_id' => $member->id,
            'month' => 5,
            'year' => 2026,
            'basic_salary' => 5000,
            'deduction_percentage' => 5,
            'subscription_amount' => 250,
            'is_paid' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. طلب مصفوفة الاشتراكات فقط
        $subResp = $this->actingAs($this->user)->get(route('payroll_reconciliation.matrix', [
            'month' => 5,
            'year' => 2026,
            'stream' => 'subscriptions',
            'load_matrix' => 1,
        ]));
        $subResp->assertStatus(200);
        $subResp->assertViewHas('stream', 'subscriptions');
        $subResp->assertSee('250.00');

        // 2. طلب مصفوفة القروض فقط (لا توجد قروض لهذا العضو -> إجمالي متوقع 0.00)
        $loanResp = $this->actingAs($this->user)->get(route('payroll_reconciliation.matrix', [
            'month' => 5,
            'year' => 2026,
            'stream' => 'loans',
            'load_matrix' => 1,
        ]));
        $loanResp->assertStatus(200);
        $loanResp->assertViewHas('stream', 'loans');
    }

    public function test_payroll_reconciliation_index_page_loads_with_stream_selectors_and_stages()
    {
        $response = $this->actingAs($this->user)->get(route('payroll_reconciliation.index'));

        $response->assertStatus(200);
        $response->assertSee('المرحلة الأولى: تحديد البند ورفع الملف');
        $response->assertSee('المرحلة الثانية: الفحص والمطابقة الذكية');
        $response->assertSee('المرحلة الثالثة: الاعتماد المالي وسند القبض');
        $response->assertSee('تحديد بند ونوع الاستقطاع المراد مطابقته');
        $response->assertSee('النموذج الموحد (4 أعمدة)');
    }

    public function test_payroll_reconciliation_commit_handles_unidentified_amounts_to_account_2205()
    {
        $member = Member::create([
            'name' => 'سمير كمال',
            'national_id' => '29505051234567',
            'employee_id' => 'EMP-555',
            'status' => 'active',
        ]);

        $subId = DB::table('monthly_subscriptions')->insertGetId([
            'member_id' => $member->id,
            'month' => 6,
            'year' => 2026,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 300.00,
            'is_paid' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cacheKey = 'reconciliation_unidentified_test_'.time();
        $reconciliationData = [
            [
                'member_id' => $member->id,
                'member_name' => $member->name,
                'subscription_id' => $subId,
                'sub_amount' => 300.00,
                'installment_id' => null,
                'loan_principal' => 0.00,
                'loan_interest' => 0.00,
                'loan_penalty' => 0.00,
                'expected_total' => 300.00,
                'actual_deducted' => 300.00,
                'diff' => 0.00,
                'status' => 'match',
            ],
        ];

        // شخص غير عضو تم الخصم منه بالخطأ 150 ج.م
        $unidentifiedRows = [
            [
                'national_id' => '29999999999999',
                'name' => 'موظف غير عضو بالصندوق',
                'employee_id' => 'NON-99',
                'amount' => 150.00,
                'reason' => 'غير مسجل بالصندوق',
            ],
        ];

        Cache::put($cacheKey, [
            'data' => $reconciliationData,
            'unidentified' => $unidentifiedRows,
            'summary' => [
                'total_expected' => 300.00,
                'total_actual' => 300.00,
                'total_deficit' => 0.00,
                'total_surplus' => 0.00,
                'match_count' => 1,
                'deficit_count' => 0,
                'surplus_count' => 0,
                'unidentified_count' => 1,
                'unidentified_amount' => 150.00,
            ],
            'month' => 6,
            'year' => 2026,
            'stream' => 'all',
            'payment_reference' => 'PAY-ORDER-9988',
        ], 3600);

        $commitResp = $this->actingAs($this->user)->post(route('payroll_reconciliation.commit'), [
            'cache_key' => $cacheKey,
        ]);

        $entry = JournalEntry::latest('id')->first();
        $this->assertNotNull($entry);
        $commitResp->assertRedirect(route('accounting.voucher.print', $entry->id));

        // التحقق من توازن القيد المحاسبي بالكامل:
        // مدين البنك 450 (300 عضو + 150 غير عضو)
        // دائن: اشتراكات 300 + أمانات 2205 (150) = 450
        $this->assertEquals(450.00, (float) $entry->lines()->sum('debit'));
        $this->assertEquals(450.00, (float) $entry->lines()->sum('credit'));

        // التحقق من تحديث الاشتراك وربطه بأمر الدفع (G4A-01)
        $sub = DB::table('monthly_subscriptions')->where('id', $subId)->first();
        $this->assertEquals(1, (int) $sub->is_paid);
        $this->assertStringContainsString('أمر دفع: PAY-ORDER-9988', $sub->notes);

        // التحقق من ربط سند القبض بأمر الدفع
        $voucher = Voucher::find($sub->voucher_id);
        $this->assertNotNull($voucher);
        $this->assertStringContainsString('PAY-ORDER-9988', $voucher->notes);
    }

    public function test_payroll_reconciliation_commit_rejects_already_committed_batch()
    {
        $creator = User::factory()->create();
        $checker = $this->createSuperAdmin();

        $batch = \App\Models\PayrollReconciliationBatch::create([
            'batch_uuid' => 'batch_already_committed_uuid',
            'year' => 2026,
            'month' => 7,
            'stream' => 'all',
            'status' => 'committed',
            'created_by' => $creator->id,
            'reconciliation_data' => [
                ['actual_deducted' => 100],
            ],
            'summary' => ['unidentified_amount' => 0],
        ]);

        $response = $this->actingAs($checker)->post(route('payroll_reconciliation.commit'), [
            'cache_key' => 'batch_already_committed_uuid',
        ]);

        $response->assertSessionHasErrors([
            'error' => 'تم اعتماد هذه الدفعة مسبقاً ولا يجوز إعادة اعتمادها.',
        ]);
    }

    public function test_payroll_reconciliation_commit_excludes_already_paid_subscriptions()
    {
        $creator = User::factory()->create();
        $checker = $this->createSuperAdmin();

        $m1 = Member::create([
            'name' => 'عضو تجريبي 101',
            'national_id' => '29001010100101',
            'employee_id' => 'EMP101',
            'status' => 'active',
            'membership_date' => '2020-01-01',
            'department' => 'إدارة الحسابات',
        ]);
        $m2 = Member::create([
            'name' => 'عضو تجريبي 102',
            'national_id' => '29001010100102',
            'employee_id' => 'EMP102',
            'status' => 'active',
            'membership_date' => '2020-01-01',
            'department' => 'إدارة الحسابات',
        ]);

        $sub1Id = DB::table('monthly_subscriptions')->insertGetId([
            'member_id' => $m1->id,
            'year' => 2026,
            'month' => 8,
            'basic_salary' => 2000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 100.00,
            'is_paid' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sub2Id = DB::table('monthly_subscriptions')->insertGetId([
            'member_id' => $m2->id,
            'year' => 2026,
            'month' => 8,
            'basic_salary' => 4000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 200.00,
            'is_paid' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $batchUuid = 'batch_exclude_paid_sub_'.time();
        $batch = \App\Models\PayrollReconciliationBatch::create([
            'batch_uuid' => $batchUuid,
            'year' => 2026,
            'month' => 8,
            'stream' => 'all',
            'status' => 'previewed',
            'created_by' => $creator->id,
            'reconciliation_data' => [
                [
                    'member_id' => $m1->id,
                    'member_name' => $m1->name,
                    'subscription_id' => $sub1Id,
                    'sub_amount' => 100.00,
                    'installment_id' => null,
                    'loan_principal' => 0.00,
                    'loan_interest' => 0.00,
                    'loan_penalty' => 0.00,
                    'expected_total' => 100.00,
                    'actual_deducted' => 100.00,
                    'diff' => 0.00,
                    'status' => 'match',
                ],
                [
                    'member_id' => $m2->id,
                    'member_name' => $m2->name,
                    'subscription_id' => $sub2Id,
                    'sub_amount' => 200.00,
                    'installment_id' => null,
                    'loan_principal' => 0.00,
                    'loan_interest' => 0.00,
                    'loan_penalty' => 0.00,
                    'expected_total' => 200.00,
                    'actual_deducted' => 200.00,
                    'diff' => 0.00,
                    'status' => 'match',
                ],
            ],
            'summary' => [
                'total_expected' => 300.00,
                'total_actual' => 300.00,
                'total_deficit' => 0.00,
                'total_surplus' => 0.00,
                'unidentified_amount' => 0.00,
            ],
        ]);

        // إنشاء سند وقيد مالي حقيقي للاشتراك الأول الذي سُدد سابقاً
        $priorVoucher = Voucher::create([
            'voucher_number' => 'REC-PRIOR-0001',
            'type' => 'receipt',
            'amount' => 100.00,
            'voucher_date' => '2026-08-01',
            'created_by' => $creator->id,
        ]);
        $priorEntry = JournalEntry::create([
            'entry_number' => 'JE-PRIOR-0001',
            'date' => '2026-08-01',
            'description' => 'قيد سداد سابق',
            'status' => 'posted',
            'created_by' => $creator->id,
        ]);

        // سداد الاشتراك الأول فردياً بين العرض والاعتماد
        DB::table('monthly_subscriptions')->where('id', $sub1Id)->update([
            'is_paid' => 1,
            'voucher_id' => $priorVoucher->id,
            'journal_entry_id' => $priorEntry->id,
        ]);

        $response = $this->actingAs($checker)->post(route('payroll_reconciliation.commit'), [
            'cache_key' => $batchUuid,
        ]);

        $entry = JournalEntry::latest('id')->first();
        $this->assertNotNull($entry);
        $this->assertNotEquals($priorEntry->id, $entry->id);

        // التحقق من أن القيد وسند القبض تضمنا 200 ج.م فقط (ما انتقل فعلاً)
        $this->assertEquals(200.00, (float) $entry->lines()->sum('debit'));
        $this->assertEquals(200.00, (float) $entry->lines()->sum('credit'));

        $voucher = Voucher::latest('id')->first();
        $this->assertEquals(200.00, (float) $voucher->amount);

        // الاشتراك الأول لم تتغير روابطه السابقة
        $sub1After = DB::table('monthly_subscriptions')->where('id', $sub1Id)->first();
        $this->assertEquals($priorVoucher->id, $sub1After->voucher_id);
        $this->assertEquals($priorEntry->id, $sub1After->journal_entry_id);

        // الاشتراك الثاني تم سداده وربطه بالقيد والسند الجديد
        $sub2After = DB::table('monthly_subscriptions')->where('id', $sub2Id)->first();
        $this->assertEquals(1, $sub2After->is_paid);
        $this->assertEquals($voucher->id, $sub2After->voucher_id);
        $this->assertEquals($entry->id, $sub2After->journal_entry_id);
    }

    public function test_calc_10_payroll_template_uses_dynamic_member_deduction_percentage(): void
    {
        $member = Member::create([
            'name' => 'عضو نسبة استقطاع ديناميكية 7 بالمئة',
            'national_id' => '29001010107777',
            'employee_id' => 'EMP777',
            'status' => 'active',
            'birth_date' => '1970-01-01',
            'basic_salary' => 10000.00,
        ]);

        \App\Models\MemberSubscriptionEnrollment::create([
            'member_id' => $member->id,
            'start_date' => '2026-01-01',
            'salary_at_enrollment' => 10000.00,
            'age_rate_percentage' => 7.00,
            'initial_claim_amount' => 0.0,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->get(route('payroll_reconciliation.template', [
            'year' => 2026,
            'month' => 8,
            'stream' => 'subscriptions',
        ]));

        $response->assertOk();

        // قراءة محتوى الإكسيل المتدفق والتحقق من حساب الاستقطاع = 10000 * 7% = 700.00
        $streamedContent = $response->streamedContent();
        $tempFile = tempnam(sys_get_temp_dir(), 'payroll_xlsx_');
        file_put_contents($tempFile, $streamedContent);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tempFile);
        $sheet = $spreadsheet->getActiveSheet();

        $foundValue = null;
        for ($row = 2; $row <= $sheet->getHighestRow(); $row++) {
            $nationalId = (string) $sheet->getCell('A'.$row)->getValue();
            if ($nationalId === '29001010107777') {
                $foundValue = (float) $sheet->getCell('D'.$row)->getValue();
                break;
            }
        }

        @unlink($tempFile);

        $this->assertNotNull($foundValue, 'لم يتم العثور على العضو في كشف الإكسيل');
        // القيمة المتوقعة 700.00 (10000 * 7%) وليست 500.00 (الـ 5% القديمة المزوّرة)
        $this->assertEquals(700.00, $foundValue);
    }

    public function test_payroll_reconciliation_preview_processes_excel_and_computes_accurate_summary(): void
    {
        $member = Member::create([
            'name' => 'عضو متطابق للمعاينة',
            'national_id' => '29001010109999',
            'employee_id' => 'EMP999',
            'status' => 'active',
            'membership_date' => '2020-01-01',
            'department' => 'إدارة الحسابات',
        ]);

        DB::table('monthly_subscriptions')->insert([
            'member_id' => $member->id,
            'month' => 5,
            'year' => 2026,
            'deduction_date' => '2026-05-01',
            'basic_salary' => 6000.00,
            'deduction_percentage' => 5.0,
            'subscription_amount' => 300.00,
            'is_paid' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'الرقم القومي');
        $sheet->setCellValue('B1', 'الاسم');
        $sheet->setCellValue('C1', 'كود الموظف');
        $sheet->setCellValue('D1', 'المبلغ المخصوم');

        // صف العضو المسجل والمطابق
        $sheet->setCellValue('A2', '29001010109999');
        $sheet->setCellValue('B2', 'عضو متطابق للمعاينة');
        $sheet->setCellValue('C2', 'EMP999');
        $sheet->setCellValue('D2', 300.00);

        // صف شخص غير مسجل بالصندوق
        $sheet->setCellValue('A3', '29999999999999');
        $sheet->setCellValue('B3', 'موظف غير عضو');
        $sheet->setCellValue('C3', 'NON-99');
        $sheet->setCellValue('D3', 150.00);

        $tempPath = tempnam(sys_get_temp_dir(), 'preview_test_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile(
            $tempPath,
            'preview_test.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($this->user)->post(route('payroll_reconciliation.preview'), [
            'month' => 5,
            'year' => 2026,
            'stream' => 'all',
            'file' => $file,
            'payment_reference' => 'PAY-PREVIEW-01',
        ]);

        @unlink($tempPath);

        $response->assertStatus(200);
        $response->assertViewHas(['reconciliationData', 'unidentifiedRows', 'summary']);

        $summary = $response->viewData('summary');
        $this->assertEquals(300.00, $summary['total_expected']);
        $this->assertEquals(300.00, $summary['total_actual']);
        $this->assertEquals(1, $summary['match_count']);
        $this->assertEquals(1, $summary['unidentified_count']);
        $this->assertEquals(150.00, $summary['unidentified_amount']);
    }

    public function test_payroll_reconciliation_preview_rejects_invalid_file_format(): void
    {
        $fakeTxt = UploadedFile::fake()->create('malicious.php', 10, 'text/php');

        $response = $this->actingAs($this->user)->post(route('payroll_reconciliation.preview'), [
            'month' => 5,
            'year' => 2026,
            'file' => $fakeTxt,
        ]);

        $response->assertSessionHasErrors(['file']);
    }

    public function test_payroll_reconciliation_commit_creates_voucher_and_standardized_journal_entry(): void
    {
        $member = Member::create([
            'name' => 'عضو اعتماد التسوية',
            'national_id' => '29001010108888',
            'employee_id' => 'EMP888',
            'status' => 'active',
            'membership_date' => '2020-01-01',
            'department' => 'إدارة الحسابات',
        ]);

        $subId = DB::table('monthly_subscriptions')->insertGetId([
            'member_id' => $member->id,
            'month' => 6,
            'year' => 2026,
            'deduction_date' => '2026-06-01',
            'basic_salary' => 5000.00,
            'deduction_percentage' => 5.0,
            'subscription_amount' => 250.00,
            'is_paid' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reconciliationData = [
            [
                'member_id' => $member->id,
                'national_id' => $member->national_id,
                'name' => $member->name,
                'status' => 'match',
                'subscription_id' => $subId,
                'sub_amount' => 250.00,
                'sub_already_paid' => false,
                'expected_principal' => 0.0,
                'expected_interest' => 0.0,
                'expected_penalty' => 0.0,
                'actual_deducted' => 250.00,
                'total_expected' => 250.00,
                'diff' => 0.0,
            ],
        ];

        $summary = [
            'total_expected' => 250.00,
            'total_actual' => 250.00,
            'total_diff' => 0.0,
            'total_sub' => 250.00,
            'total_loans' => 0.0,
            'total_penalty' => 0.0,
            'match_count' => 1,
            'diff_count' => 0,
            'unidentified_count' => 0,
            'unidentified_amount' => 0.0,
        ];

        $cacheKey = 'payroll_recon_test_commit_key';
        Cache::put($cacheKey, [
            'month' => 6,
            'year' => 2026,
            'stream' => 'subscriptions',
            'payment_reference' => 'PAY-COMM-01',
            'created_by' => 99999, // user مختلف لضمان مبدأ الفصل بين المهام Maker-Checker
            'data' => $reconciliationData,
            'unidentified' => [],
            'summary' => $summary,
        ], 3600);

        $response = $this->actingAs($this->user)->post(route('payroll_reconciliation.commit'), [
            'cache_key' => $cacheKey,
        ]);

        $entry = JournalEntry::where('reference_type', Voucher::class)->latest('id')->first();
        $this->assertNotNull($entry, 'يجب إنشاء قيد يومية مربوط بسند القبض');
        $this->assertEquals(Voucher::class, $entry->reference_type);

        $voucher = Voucher::find($entry->reference_id);
        $this->assertNotNull($voucher, 'يجب إنشاء سند القبض');
        $this->assertEquals(250.00, (float) $voucher->amount);

        // التحقق من تحديث حالة الاشتراك إلى مسدد
        $this->assertDatabaseHas('monthly_subscriptions', [
            'id' => $subId,
            'is_paid' => 1,
            'journal_entry_id' => $entry->id,
        ]);

        $response->assertRedirect(route('accounting.voucher.print', $entry->id));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\Voucher;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MonthlySubscriptionPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Account::create(['code' => '1101', 'name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '4101', 'name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
    }

    public function test_toggle_payment_creates_voucher_and_double_entry_journal(): void
    {
        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'محمد أحمد',
            'birth_date' => '1990-01-01',
            'basic_salary' => 10000,
        ]);

        $subscription = MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 9,
            'year' => 2026,
            'basic_salary' => 10000,
            'deduction_percentage' => 5,
            'subscription_amount' => 500,
            'is_paid' => false,
        ]);

        $response = $this->post(route('subscriptions.toggle', $subscription->id));
        $response->assertSessionHas('success');

        $subscription->refresh();
        $this->assertTrue((bool) $subscription->is_paid);
        $this->assertNotNull($subscription->voucher_id);
        $this->assertNotNull($subscription->journal_entry_id);

        // Check Voucher
        $voucher = Voucher::find($subscription->voucher_id);
        $this->assertNotNull($voucher);
        $this->assertSame('receipt', $voucher->type);
        $this->assertEquals(500, $voucher->amount);
        $this->assertSame($member->id, $voucher->member_id);

        // Check Journal Entry
        $entry = JournalEntry::with('lines')->find($subscription->journal_entry_id);
        $this->assertNotNull($entry);
        $this->assertCount(2, $entry->lines);

        $bankLine = $entry->lines->firstWhere('account_id', Account::where('code', '1101')->first()->id);
        $this->assertEquals(500, $bankLine->debit);
        $this->assertEquals(0, $bankLine->credit);

        $revenueLine = $entry->lines->firstWhere('account_id', Account::where('code', '4101')->first()->id);
        $this->assertEquals(0, $revenueLine->debit);
        $this->assertEquals(500, $revenueLine->credit);
    }

    public function test_toggle_payment_cancellation_creates_reversal_journal_entry(): void
    {
        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'علي حسن',
            'birth_date' => '1990-01-01',
            'basic_salary' => 8000,
        ]);

        $subscription = MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 9,
            'year' => 2026,
            'basic_salary' => 8000,
            'deduction_percentage' => 5,
            'subscription_amount' => 400,
            'is_paid' => false,
        ]);

        // Pay
        $this->post(route('subscriptions.toggle', $subscription->id));
        $subscription->refresh();
        $initialVoucherId = $subscription->voucher_id;
        $initialJournalId = $subscription->journal_entry_id;

        // Cancel Payment (بواسطة مسؤول/مدقق مالي مستقل وفق مبدأ Maker-Checker)
        $supervisor = \App\Models\User::factory()->create();
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $supervisor->roles()->attach($superRole->id);
        $this->actingAs($supervisor);

        $response = $this->post(route('subscriptions.toggle', $subscription->id));
        $response->assertSessionHas('success');

        $subscription->refresh();
        $this->assertFalse((bool) $subscription->is_paid);
        // CONC-06: تصفير المؤشرات عند الإلغاء لمنع الإشارة لقيود وسندات معكوسة
        $this->assertNull($subscription->voucher_id);
        $this->assertNull($subscription->journal_entry_id);

        // Check original entry marked as reversed
        $originalEntry = JournalEntry::find($initialJournalId);
        $this->assertEquals('reversed', $originalEntry->status);
        $this->assertNotNull($originalEntry->reversed_by_id);

        // Check original voucher marked as canceled and reverse voucher exists
        $voucher = Voucher::find($initialVoucherId);
        $this->assertStringContainsString('سند ملغى', $voucher->notes);
        $this->assertDatabaseHas('vouchers', [
            'type' => 'payment',
            'amount' => 400,
            'member_id' => $member->id,
        ]);

        // Check reversal entry created via reverseJournalEntry
        $reversal = JournalEntry::where('reversal_of_id', $initialJournalId)->first();
        $this->assertNotNull($reversal);
        $this->assertEquals($originalEntry->reversed_by_id, $reversal->id);

        $bankLine = $reversal->lines->firstWhere('account_id', Account::where('code', '1101')->first()->id);
        $this->assertEquals(0, $bankLine->debit);
        $this->assertEquals(400, $bankLine->credit);

        $revenueLine = $reversal->lines->firstWhere('account_id', Account::where('code', '4101')->first()->id);
        $this->assertEquals(400, $revenueLine->debit);
        $this->assertEquals(0, $revenueLine->credit);

        // CONC-06: إعادة السداد في نفس اليوم تنجح عبر SequenceService بدون تعارض مفاتيح
        $payer = \App\Models\User::factory()->create();
        $payer->roles()->attach($superRole->id);
        $this->actingAs($payer);
        $repayResponse = $this->post(route('subscriptions.toggle', $subscription->id));
        $repayResponse->assertSessionHas('success');

        $subscription->refresh();
        $this->assertTrue((bool) $subscription->is_paid);
        $this->assertNotNull($subscription->voucher_id);
        $this->assertNotNull($subscription->journal_entry_id);
        $this->assertNotEquals($initialVoucherId, $subscription->voucher_id);
        $this->assertNotEquals($initialJournalId, $subscription->journal_entry_id);
    }

    public function test_accounting_service_blocks_entry_in_closed_financial_period(): void
    {
        FinancialPeriod::create([
            'name' => 'السنة المالية 2025',
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'closed',
        ]);

        $accountingService = app(AccountingService::class);
        $bankAccount = Account::where('code', '1101')->first();
        $revenueAccount = Account::where('code', '4101')->first();

        $this->expectException(ValidationException::class);

        $accountingService->createJournalEntry(
            date: '2025-06-15',
            description: 'حركة في فترة مغلقة',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 100, 'credit' => 0],
                ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => 100],
            ]
        );
    }

    public function test_excel_import_creates_subscriptions_and_journal_entry(): void
    {
        $member = Member::create([
            'national_id' => '29001011234567',
            'employee_id' => 'EMP-001',
            'name' => 'محمد أحمد',
            'birth_date' => '1990-01-01',
            'basic_salary' => 10000,
        ]);

        $subType = SubscriptionType::create([
            'name' => 'أساسي',
            'discount_percentage' => 5,
        ]);

        $subDetail = SubscriptionDetail::create([
            'subscription_type_id' => $subType->id,
            'name' => 'بند عام',
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'الرقم القومي');
        $sheet->setCellValue('B1', 'اسم العضو');
        $sheet->setCellValue('C1', 'رقم الملف');
        $sheet->setCellValue('D1', 'قيمة الاستقطاع');
        $sheet->setCellValue('A2', '29001011234567');
        $sheet->setCellValue('B2', 'محمد أحمد');
        $sheet->setCellValue('C2', 'EMP-001');
        $sheet->setCellValue('D2', 500);

        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_test').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile(
            $tempPath,
            'test_import.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->post(route('subscriptions.import'), [
            'file' => $file,
            'month' => 10,
            'year' => 2026,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
        ]);

        @unlink($tempPath);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member->id,
            'month' => 10,
            'year' => 2026,
            'subscription_amount' => 500,
            'is_paid' => 1,
        ]);

        $voucher = Voucher::where('type', 'receipt')
            ->where('amount', 500)
            ->first();
        $this->assertNotNull($voucher);

        // التحقق الجنائي المحاسبي: قيد اليومية متزن ومطابق لإجمالي مبالغ الاستيراد
        $entry = JournalEntry::where('reference_type', MonthlySubscription::class)
            ->where('reference_id', $voucher->id)
            ->first();
        $this->assertNotNull($entry);
        $this->assertEquals('2026-10-01', $entry->date->format('Y-m-d'));
        $this->assertCount(2, $entry->lines);

        $bankLine = $entry->lines()->where('account_id', Account::where('code', '1101')->first()->id)->first();
        $revenueLine = $entry->lines()->where('account_id', Account::where('code', '4101')->first()->id)->first();
        $this->assertNotNull($bankLine);
        $this->assertNotNull($revenueLine);
        $this->assertEquals(500.00, $bankLine->debit);
        $this->assertEquals(0.00, $bankLine->credit);
        $this->assertEquals(0.00, $revenueLine->debit);
        $this->assertEquals(500.00, $revenueLine->credit);
        $this->assertEquals($entry->lines()->sum('debit'), $entry->lines()->sum('credit'));
    }

    public function test_subscriptions_export_returns_valid_excel_download_with_data(): void
    {
        $member = Member::create([
            'national_id' => '29001011234999',
            'employee_id' => 'EMP-EXP-01',
            'name' => 'عضو تصدير الاشتراكات',
            'birth_date' => '1990-01-01',
            'basic_salary' => 8000,
        ]);

        MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 11,
            'year' => 2026,
            'deduction_date' => '2026-11-01',
            'basic_salary' => 8000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 400.00,
            'is_paid' => true,
        ]);

        $response = $this->get(route('subscriptions.export', ['month' => 11, 'year' => 2026]));

        $response->assertStatus(200);
        $this->assertStringContainsString('subscriptions_2026_11.xlsx', (string) $response->headers->get('content-disposition'));
        $content = $response->streamedContent();
        $this->assertNotEmpty($content);
    }

    public function test_excel_import_duplicate_decision_flow(): void
    {
        $member = Member::create([
            'national_id' => '29001011234568',
            'employee_id' => 'EMP-002',
            'name' => 'علي حسن',
            'birth_date' => '1985-05-15',
            'basic_salary' => 8000,
        ]);

        $subType = SubscriptionType::firstOrCreate(['name' => 'أساسي'], ['discount_percentage' => 5]);
        $subDetail = SubscriptionDetail::firstOrCreate(['name' => 'بند عام', 'subscription_type_id' => $subType->id]);

        // اشتراك موجود مسبقاً
        MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 11,
            'year' => 2026,
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'basic_salary' => 8000,
            'deduction_percentage' => 5,
            'subscription_amount' => 300,
            'is_paid' => true,
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'الرقم القومي');
        $sheet->setCellValue('B1', 'اسم العضو');
        $sheet->setCellValue('C1', 'رقم الملف');
        $sheet->setCellValue('D1', 'قيمة الاستقطاع');
        $sheet->setCellValue('A2', '29001011234568');
        $sheet->setCellValue('B2', 'علي حسن');
        $sheet->setCellValue('C2', 'EMP-002');
        $sheet->setCellValue('D2', 450);

        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_test').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile(
            $tempPath,
            'test_duplicate.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        // المرحلة 1: رفع واكتشاف التكرار
        $response1 = $this->post(route('subscriptions.import'), [
            'file' => $file,
            'month' => 11,
            'year' => 2026,
            'deduction_date' => '2026-11-01',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
        ]);

        @unlink($tempPath);

        $response1->assertOk();
        $response1->assertViewIs('subscriptions.import_decision');

        // المرحلة 2: اختيار overwrite
        $response2 = $this->post(route('subscriptions.import'), [
            'import_decision' => 'overwrite',
        ]);

        $response2->assertSessionHas('success');

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member->id,
            'month' => 11,
            'year' => 2026,
            'subscription_amount' => 450,
        ]);
    }

    public function test_calc_04_golden_vectors_for_subscription_generation(): void
    {
        $admin = \App\Models\User::factory()->create();
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $admin->roles()->attach($superRole->id);

        $subType = SubscriptionType::firstOrCreate(['name' => 'أساسي'], ['discount_percentage' => 5]);
        $subDetail = SubscriptionDetail::firstOrCreate(['name' => 'بند عام', 'subscription_type_id' => $subType->id]);

        // Vector 1: Salary 3333.37 * 6% = 200.00
        $member1 = Member::create([
            'national_id' => '29001011234561',
            'employee_id' => 'EMP-V1',
            'name' => 'عضو متجه 1',
            'birth_date' => '1985-01-01',
            'basic_salary' => 3333.37,
        ]);
        \App\Models\MemberSubscriptionEnrollment::create([
            'member_id' => $member1->id,
            'start_date' => '2026-01-01',
            'first_payment_date' => '2026-01-01',
            'salary_at_enrollment' => 3333.37,
            'initial_claim_amount' => 0.00,
            'age_rate_percentage' => 6.00,
            'status' => 'active',
        ]);

        // Vector 2: Salary 100.05 * 7.5% = 7.50
        $member2 = Member::create([
            'national_id' => '29001011234562',
            'employee_id' => 'EMP-V2',
            'name' => 'عضو متجه 2',
            'birth_date' => '1980-01-01',
            'basic_salary' => 100.05,
        ]);
        \App\Models\MemberSubscriptionEnrollment::create([
            'member_id' => $member2->id,
            'start_date' => '2026-01-01',
            'first_payment_date' => '2026-01-01',
            'salary_at_enrollment' => 100.05,
            'initial_claim_amount' => 0.00,
            'age_rate_percentage' => 7.50,
            'status' => 'active',
        ]);

        // Vector 3: Salary 0.00 * any = 0.00
        $member3 = Member::create([
            'national_id' => '29001011234563',
            'employee_id' => 'EMP-V3',
            'name' => 'عضو متجه 3',
            'birth_date' => '1995-01-01',
            'basic_salary' => 0.00,
        ]);
        \App\Models\MemberSubscriptionEnrollment::create([
            'member_id' => $member3->id,
            'start_date' => '2026-01-01',
            'first_payment_date' => '2026-01-01',
            'salary_at_enrollment' => 0.00,
            'initial_claim_amount' => 0.00,
            'age_rate_percentage' => 5.00,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->post(route('subscriptions.generate'), [
            'month' => 9,
            'year' => 2026,
            'deduction_date' => '2026-09-01',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member1->id,
            'month' => 9,
            'year' => 2026,
            'basic_salary' => 3333.37,
            'deduction_percentage' => 6.00,
            'subscription_amount' => 200.00,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member2->id,
            'month' => 9,
            'year' => 2026,
            'basic_salary' => 100.05,
            'deduction_percentage' => 7.50,
            'subscription_amount' => 7.50,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member3->id,
            'month' => 9,
            'year' => 2026,
            'basic_salary' => 0.00,
            'subscription_amount' => 0.00,
        ]);
    }

    public function test_conc_11_destroy_and_matrix_safeguards_against_deleting_or_modifying_paid_subscriptions(): void
    {
        $member = Member::create([
            'national_id' => '29001011234560',
            'name' => 'عضو فحص الحذف الذري',
            'birth_date' => '1990-01-01',
            'basic_salary' => 5000,
        ]);

        $subType = SubscriptionType::create(['name' => 'أساسي تجريبي']);
        $subDetail = SubscriptionDetail::create(['subscription_type_id' => $subType->id, 'name' => 'بند تجريبي']);

        $paidSub = MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 1,
            'year' => 2026,
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'basic_salary' => 5000,
            'deduction_percentage' => 5.0,
            'subscription_amount' => 300,
            'is_paid' => true,
            'paid_at' => '2026-01-10',
        ]);

        $entry = \App\Models\JournalEntry::create([
            'date' => '2026-01-01',
            'description' => 'قيد اشتراك تجريبي',
            'status' => 'posted',
        ]);
        $paidSub->update(['journal_entry_id' => $entry->id]);

        // 1. Controller destroy rejects deleting paid subscription
        $delResponse = $this->delete(route('subscriptions.destroy', $paidSub->id));
        $delResponse->assertSessionHasErrors('error');
        $this->assertDatabaseHas('monthly_subscriptions', ['id' => $paidSub->id]);

        // 2. Model hook prevents orphan cascading delete
        try {
            $paidSub->delete();
            $this->fail('Expected DomainException was not thrown on deleting paid subscription');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('لا يمكن حذف اشتراك مسدد بالفعل', $e->getMessage());
        }

        // 3. Matrix update rejects modifying paid subscription amount or zeroing it
        $matrixResponse = $this->post(route('subscriptions.save_member_month', $member->id), [
            'month' => 1,
            'year' => 2026,
            'items' => [
                $subDetail->id => ['amount' => 500],
            ],
        ]);
        $matrixResponse->assertSessionHasErrors('error');

        // 4. updateSingle rejects modifying paid amount
        $singleUpdateResponse = $this->put(route('subscriptions.update_single', $paidSub->id), [
            'deduction_date' => '2026-01-01',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'subscription_amount' => 450,
        ]);
        $singleUpdateResponse->assertSessionHasErrors('error');

        // 5. Unpaid subscription without links can be safely deleted
        $unpaidSub = MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 2,
            'year' => 2026,
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'basic_salary' => 5000,
            'deduction_percentage' => 5.0,
            'subscription_amount' => 300,
            'is_paid' => false,
        ]);

        $this->delete(route('subscriptions.destroy', $unpaidSub->id))->assertRedirect();
        $this->assertDatabaseMissing('monthly_subscriptions', ['id' => $unpaidSub->id]);
    }

    public function test_g2a_01_blocks_creating_or_updating_subscription_during_unpaid_leave_period(): void
    {
        $member = Member::create([
            'national_id' => '29001011234569',
            'name' => 'عضو فحص حظر الإجازة',
            'birth_date' => '1990-01-01',
            'basic_salary' => 6000,
        ]);

        $subType = SubscriptionType::create(['name' => 'نوع تجريبي لإجازة']);
        $subDetail = SubscriptionDetail::create(['subscription_type_id' => $subType->id, 'name' => 'بند تجريبي لإجازة']);

        // تسجيل إجازة بدون مرتب تغطي شهور 3 و 4 و 5 لسنة 2026
        \App\Models\MemberUnpaidLeave::create([
            'member_id' => $member->id,
            'request_number' => 'LV-2026-99',
            'leave_type' => 'unpaid',
            'start_date' => '2026-03-01',
            'end_date' => '2026-05-31',
            'months_count' => 3,
            'basic_salary' => 6000,
            'contribution_percentage' => 10,
            'monthly_subscription_amount' => 600,
            'base_amount' => 1800,
            'total_required_amount' => 1800,
            'paid_amount' => 0,
            'remaining_amount' => 1800,
            'payment_status' => 'unpaid',
        ]);

        // 1. محاولة إضافة اشتراك فردي يدوي (storeSingle) لشهر 4/2026 يجب أن ترفض
        $respStoreSingle = $this->post(route('subscriptions.store_single'), [
            'member_id' => $member->id,
            'month' => 4,
            'year' => 2026,
            'deduction_date' => '2026-04-01',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
            'subscription_amount' => 600,
            'is_paid' => 0,
        ]);
        $respStoreSingle->assertSessionHasErrors('error');
        $this->assertDatabaseMissing('monthly_subscriptions', [
            'member_id' => $member->id,
            'month' => 4,
            'year' => 2026,
        ]);

        // 2. محاولة حفظ اشتراك شهري عبر المصفوفة (saveMemberMonthSubscriptions) ترفض
        $respSaveMonth = $this->post(route('subscriptions.save_member_month', $member->id), [
            'month' => 3,
            'year' => 2026,
            'items' => [
                $subDetail->id => ['amount' => 600],
            ],
        ]);
        $respSaveMonth->assertSessionHasErrors('error');

        // 3. محاولة حفظ اشتراك سنوي عبر المصفوفة (saveMemberYearSubscriptions) ترفض لشهر الإجازة
        $respSaveYear = $this->post(route('subscriptions.save_member_year', $member->id), [
            'year' => 2026,
            'months' => [
                5 => [
                    'items' => [
                        $subDetail->id => ['amount' => 600],
                    ],
                ],
            ],
        ]);
        $respSaveYear->assertSessionHasErrors('error');
    }

    public function test_multi_month_subscription_import_with_idempotent_keys_and_unpaid_leave_guard(): void
    {
        $admin = \App\Models\User::factory()->create();
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $admin->roles()->attach($superRole->id);
        $this->actingAs($admin);

        $subType = SubscriptionType::firstOrCreate(['name' => 'أساسي'], ['discount_percentage' => 5]);
        $subDetail = SubscriptionDetail::firstOrCreate(['name' => 'بند عام', 'subscription_type_id' => $subType->id]);

        $member = Member::create([
            'national_id' => '29001011234599',
            'employee_id' => 'EMP-MULTI-99',
            'name' => 'عضو الاستيراد المتعدد',
            'birth_date' => '1990-01-01',
            'basic_salary' => 6000.00,
            'hiring_date' => '2015-01-01',
            'join_date' => '2016-01-01',
            'settlement_date' => '2050-01-01',
            'deduction_percentage' => 10.00,
            'status' => 'active',
        ]);

        // إجازة بدون مرتب تغطي شهر 8 فقط
        \App\Models\MemberUnpaidLeave::create([
            'member_id' => $member->id,
            'request_number' => 'REQ-LV-99',
            'leave_type' => 'unpaid',
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-31',
            'months_count' => 1,
            'basic_salary' => 6000,
            'contribution_percentage' => 10,
            'monthly_subscription_amount' => 600,
            'base_amount' => 600,
            'total_required_amount' => 600,
            'paid_amount' => 0,
            'remaining_amount' => 600,
            'payment_status' => 'unpaid',
            'notes' => 'شهر 8 معفي من الاستقطاع العادي',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'الرقم القومي');
        $sheet->setCellValue('B1', 'اسم العضو');
        $sheet->setCellValue('C1', 'رقم الموظف');
        $sheet->setCellValue('D1', 'قيمة الاستقطاع');

        $sheet->setCellValue('A2', '29001011234599');
        $sheet->setCellValue('B2', 'عضو الاستيراد المتعدد');
        $sheet->setCellValue('C2', 'EMP-MULTI-99');
        $sheet->setCellValue('D2', 600);

        $tempPath = tempnam(sys_get_temp_dir(), 'sub_multi') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $file = new UploadedFile(
            $tempPath,
            'sub_multi.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        // استيراد للأشهر 7، 8، 9
        $response = $this->post(route('subscriptions.import'), [
            'file' => $file,
            'months' => [7, 8, 9],
            'year' => 2026,
            'deduction_date' => '2026-09-30',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
        ]);

        @unlink($tempPath);

        $response->assertRedirect(route('subscriptions.index', ['month' => 7, 'year' => 2026]));
        $response->assertSessionHas('success');

        // تحقق من إنشاء شهري 7 و 9
        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member->id,
            'month' => 7,
            'year' => 2026,
            'subscription_amount' => 600,
        ]);
        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member->id,
            'month' => 9,
            'year' => 2026,
            'subscription_amount' => 600,
        ]);

        // تحقق من حظر وإنكار شهر 8 نظراً لوجود إجازة بدون مرتب
        $this->assertDatabaseMissing('monthly_subscriptions', [
            'member_id' => $member->id,
            'month' => 8,
            'year' => 2026,
        ]);
    }

    public function test_cancelling_one_member_from_shared_batch_journal_posts_partial_reversal_without_reversing_other_members(): void
    {
        $bankAccount = Account::where('code', '1101')->firstOrFail();
        $revenueAccount = Account::where('code', '4101')->firstOrFail();
        $accountingService = app(AccountingService::class);

        $members = collect(['عضو 1', 'عضو 2', 'عضو 3'])->map(function ($name, $idx) {
            return Member::create([
                'national_id' => '2900101000000' . ($idx + 1),
                'name' => $name,
                'birth_date' => '1990-01-01',
                'basic_salary' => 5000,
            ]);
        });

        $batchVoucher = Voucher::create([
            'voucher_number' => 'REC-202505-SUB',
            'type' => 'receipt',
            'amount' => 1200.00,
            'member_id' => null,
            'payment_method' => 'bank_transfer',
            'voucher_date' => '2025-05-31',
            'notes' => 'سند تحصيل اشتراكات مجمعة لشهر 5/2025',
            'created_by' => auth()->id(),
        ]);

        $batchJe = $accountingService->createJournalEntry(
            date: '2025-05-31',
            description: 'إثبات تحصيل اشتراكات الأعضاء المجمعة لشهر 5/2025',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 1200, 'credit' => 0],
                ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => 1200],
            ],
            referenceType: Voucher::class,
            referenceId: $batchVoucher->id,
            createdBy: auth()->id()
        );
        $batchVoucher->update(['journal_entry_id' => $batchJe->id]);

        $amounts = [300, 400, 500];
        $subs = $members->map(function ($m, $idx) use ($amounts, $batchVoucher, $batchJe) {
            return MonthlySubscription::create([
                'member_id' => $m->id,
                'month' => 5,
                'year' => 2025,
                'basic_salary' => 5000,
                'deduction_percentage' => 5,
                'subscription_amount' => $amounts[$idx],
                'is_paid' => true,
                'paid_at' => '2025-05-31',
                'voucher_id' => $batchVoucher->id,
                'journal_entry_id' => $batchJe->id,
                'created_by' => auth()->id(),
            ]);
        });

        $supervisor = \App\Models\User::factory()->create();
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $supervisor->roles()->attach($superRole->id);
        $this->actingAs($supervisor);

        // إلغاء سداد العضو الأول فقط (300 ج.م) من القيد المجمع
        $this->post(route('subscriptions.toggle', $subs[0]->id))
            ->assertSessionHas('success');

        $subs[0]->refresh();
        $subs[1]->refresh();
        $subs[2]->refresh();
        $batchJe->refresh();
        $batchVoucher->refresh();

        $this->assertFalse((bool) $subs[0]->is_paid);
        $this->assertNull($subs[0]->journal_entry_id);
        $this->assertNull($subs[0]->voucher_id);

        // القيد المجمع والسند المجمع يجب أن يبقيا ساريين لباقي الأعضاء
        $this->assertSame('posted', $batchJe->status);
        $this->assertNull($batchJe->reversed_by_id);
        $this->assertStringNotContainsString('سند ملغى', $batchVoucher->notes);
        $this->assertTrue((bool) $subs[1]->is_paid);
        $this->assertSame($batchJe->id, $subs[1]->journal_entry_id);
        $this->assertTrue((bool) $subs[2]->is_paid);
        $this->assertSame($batchJe->id, $subs[2]->journal_entry_id);

        // سند صرف عكسي جزئي بقيمة 300 فقط مع قيد متزن بقيمة 300
        $partialVoucher = Voucher::where('member_id', $members[0]->id)->where('type', 'payment')->first();
        $this->assertNotNull($partialVoucher);
        $this->assertEquals(300.0, (float) $partialVoucher->amount);
        $this->assertNotNull($partialVoucher->journal_entry_id);

        // صافي رصيد البنك في ميزان المراجعة = 1200 - 300 = 900
        $bankNet = (float) \App\Models\JournalEntryLine::where('account_id', $bankAccount->id)->selectRaw('SUM(debit) - SUM(credit) as bal')->value('bal');
        $this->assertEquals(900.0, round($bankNet, 2));

        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_repair_reversed_batch_subscriptions_command_restores_paid_subs_and_passes_integrity_check(): void
    {
        $bankAccount = Account::where('code', '1101')->firstOrFail();
        $revenueAccount = Account::where('code', '4101')->firstOrFail();
        $accountingService = app(AccountingService::class);

        $members = collect(['عضو أ', 'عضو ب', 'عضو ج'])->map(function ($name, $idx) {
            return Member::create([
                'national_id' => '2890202000000' . ($idx + 1),
                'name' => $name,
                'birth_date' => '1989-02-02',
                'basic_salary' => 5000,
            ]);
        });

        $batchVoucher = Voucher::create([
            'voucher_number' => 'REC-199803-SUB',
            'type' => 'receipt',
            'amount' => 1200.00,
            'member_id' => null,
            'payment_method' => 'bank_transfer',
            'voucher_date' => '1998-03-31',
            'notes' => 'سند تحصيل مجمع تاريخي 3/1998',
            'created_by' => auth()->id(),
        ]);

        $batchJe = $accountingService->createJournalEntry(
            date: '1998-03-31',
            description: 'إثبات تحصيل اشتراكات الأعضاء المجمعة لشهر 3/1998',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 1200, 'credit' => 0],
                ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => 1200],
            ],
            referenceType: Voucher::class,
            referenceId: $batchVoucher->id,
            createdBy: auth()->id()
        );
        $batchVoucher->update(['journal_entry_id' => $batchJe->id]);

        $subs = $members->map(function ($m, $idx) use ($batchVoucher, $batchJe) {
            return MonthlySubscription::create([
                'member_id' => $m->id,
                'month' => 3,
                'year' => 1998,
                'basic_salary' => 5000,
                'deduction_percentage' => 5,
                'subscription_amount' => [300, 400, 500][$idx],
                'is_paid' => true,
                'paid_at' => '1998-03-31',
                'voucher_id' => $batchVoucher->id,
                'journal_entry_id' => $batchJe->id,
                'created_by' => auth()->id(),
            ]);
        });

        // محاكاة الحالة التاريخية المعطوبة: عكس كامل القيد المجمع عند إلغاء عضو واحد (300 ج.م)
        $revJe = $accountingService->reverseJournalEntry($batchJe, 'إلغاء سداد اشتراك عضو واحد 3/1998', now()->toDateString(), auth()->id());
        $batchVoucher->update(['notes' => 'سند ملغى - عكس تاريخي']);
        $subs[0]->update(['is_paid' => false, 'paid_at' => null, 'voucher_id' => null, 'journal_entry_id' => null]);

        Voucher::create([
            'voucher_number' => 'PAY-ORPHAN-CANCEL-1',
            'type' => 'payment',
            'amount' => 300.00,
            'member_id' => $members[0]->id,
            'payment_method' => 'bank_transfer',
            'voucher_date' => now()->toDateString(),
            'journal_entry_id' => null,
            'notes' => 'سند صرف عكسي لتسوية إلغاء سداد اشتراك (سند التحصيل الأصلي رقم: REC-199803-SUB)',
            'created_by' => auth()->id(),
        ]);

        // قبل الإصلاح: الفحص الجنائي يرفض (FAIL = 1)
        $this->artisan('sanad:verify-integrity')->assertExitCode(1);

        // المعاينة الجافة لا تعدل البيانات
        $this->artisan('sanad:repair-reversed-batch-subscriptions --dry-run')->assertExitCode(0);
        $this->assertSame($batchJe->id, $subs[1]->fresh()->journal_entry_id);

        // تنفيذ الإصلاح الجنائي
        $this->artisan('sanad:repair-reversed-batch-subscriptions')->assertExitCode(0);

        $subs[1]->refresh();
        $subs[2]->refresh();
        $this->assertNotEquals($batchJe->id, $subs[1]->journal_entry_id);
        $this->assertSame($subs[1]->journal_entry_id, $subs[2]->journal_entry_id);

        $restoredJe = JournalEntry::with('lines')->findOrFail($subs[1]->journal_entry_id);
        $this->assertSame('posted', $restoredJe->status);
        $this->assertEquals(900.0, (float) $restoredJe->lines->sum('debit'));

        $bankNet = (float) \App\Models\JournalEntryLine::where('account_id', $bankAccount->id)->selectRaw('SUM(debit) - SUM(credit) as bal')->value('bal');
        $this->assertEquals(900.0, round($bankNet, 2));

        // بعد الإصلاح: الفحص الجنائي ينجح 100% وتشغيل الإصلاح مرة ثانية لا يكرر أي قيود (Idempotent)
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
        $this->artisan('sanad:repair-reversed-batch-subscriptions')->assertExitCode(0);
        $this->assertEquals($restoredJe->id, $subs[1]->fresh()->journal_entry_id);
    }
}


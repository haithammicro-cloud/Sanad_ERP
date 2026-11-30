<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\Member;
use App\Models\ReportSignature;
use App\Models\User;
use App\Models\Voucher;
use App\Services\LoanApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanDossierAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createSuperAdmin();
        $this->actingAs($this->admin);

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد ومصاريف القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);

        $this->member = Member::create([
            'code' => 'TEST-3422',
            'national_id' => '26804200100221',
            'name' => 'باكينام علي جمال',
            'hiring_date' => '1990-01-06',
            'join_date' => '1994-06-01',
            'status' => 'active',
            'basic_salary' => 4167.77,
        ]);
    }

    public function test_loan_show_displays_five_stage_workflow_stepper(): void
    {
        $loan = Loan::create([
            'member_id' => $this->member->id,
            'loan_amount' => 50000.00,
            'requested_loan_amount' => 50000.00,
            'installment_amount' => 1050.00,
            'monthly_installment' => 1050.00,
            'first_installment' => 1050.00,
            'total_paid_subscriptions' => 10000.00,
            'allowed_loan_amount' => 50000.00,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 55000.00,
            'duration_months' => 48,
            'loan_date' => '2026-05-01',
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->get(route('loans.show', $loan->id));
        $response->assertStatus(200);
        $response->assertSee('مسار العمل المتتابع للقرض (المراحل الخمس المتتالية)');
        $response->assertSee('إنشاء الطلب');
        $response->assertSee('الاعتماد');
        $response->assertSee('إصدار الشيك');
        $response->assertSee('تسليم الشيك');
        $response->assertSee('صرف الشيك');
        $response->assertSee('إصدار الشيك الآن');
    }

    public function test_loan_five_stage_workflow_tracks_issued_handed_over_and_cashed_bidirectionally(): void
    {
        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '9876543210',
            'iban' => 'EG1234567890123456789098765',
            'is_active' => true,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'CH-LOAN-5STG',
            'start_check_number' => '5001',
            'end_check_number' => '5010',
            'total_checks' => 10,
            'remaining_checks' => 10,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '5001',
            'status' => 'available',
        ]);

        $creator = User::factory()->create();

        $loan = Loan::create([
            'member_id' => $this->member->id,
            'loan_amount' => 20000.00,
            'requested_loan_amount' => 20000.00,
            'installment_amount' => 1000.00,
            'monthly_installment' => 1000.00,
            'first_installment' => 1000.00,
            'total_paid_subscriptions' => 10000.00,
            'allowed_loan_amount' => 20000.00,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 22000.00,
            'duration_months' => 22,
            'loan_date' => '2026-06-01',
            'status' => 'pending',
            'created_by' => $creator->id,
        ]);

        // المرحلة 3: إصدار الشيك والاعتماد
        $result = app(LoanApprovalService::class)->approveSingleLoan(
            loan: $loan,
            approverId: $this->admin->id,
            paymentMethod: 'cheque',
            checkbookId: $checkbook->id
        );

        /** @var Check $issuedCheck */
        $issuedCheck = $result['check']->fresh();
        $loan->refresh();
        $this->assertTrue(in_array($issuedCheck->status, ['issued', 'used'], true));

        $this->get(route('loans.show', $loan->id))
            ->assertOk()
            ->assertSee('تم إصدار الشيك (بالخزينة)')
            ->assertSee('تم تحرير وإصدار الشيك')
            ->assertSee('تسجيل تسليم الشيك')
            ->assertDontSee('تم تسليم الشيك للمستفيد')
            ->assertDontSee('تم صرف الشيك من البنك');

        // المرحلة 4: تسليم الشيك للمستفيد (تحديث القرض يزامن الشيك تلقائياً)
        $this->post(route('loans.check_tracking', $loan->id), [
            'check_delivery_date' => '2026-06-05',
        ])->assertRedirect();

        $issuedCheck->refresh();
        $this->assertSame('handed_over', $issuedCheck->status);
        $this->get(route('loans.show', $loan->id))
            ->assertOk()
            ->assertSee('تم تسليم الشيك للمستفيد')
            ->assertSee('تأكيد صرف الشيك')
            ->assertDontSee('تم صرف الشيك من البنك');

        // مطابقة كشف الحساب البنكي (المرحلة 4)
        $issuedCheck->update(['status' => 'bank_reviewed']);

        // المرحلة 5: صرف الشيك من البنك
        $this->post(route('loans.check_tracking', $loan->id), [
            'check_cashing_date' => '2026-06-08',
        ])->assertRedirect();

        $issuedCheck->refresh();
        $this->assertSame('cashed', $issuedCheck->status);
        $this->get(route('loans.show', $loan->id))
            ->assertOk()
            ->assertSee('تم صرف الشيك من البنك');
    }

    public function test_loan_dossier_renders_all_three_parts_with_voucher_and_gl_entry(): void
    {
        $bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '1234567890',
            'iban' => 'EG123456789012345678901234567',
            'is_active' => true,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'البنك الأهلي المصري',
            'book_number' => 'CH-2026-TEST',
            'start_check_number' => '1001',
            'end_check_number' => '1050',
            'total_checks' => 50,
            'remaining_checks' => 50,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '1001',
            'status' => 'available',
        ]);

        $creator = User::factory()->create();

        $loan = Loan::create([
            'member_id' => $this->member->id,
            'loan_amount' => 30000.00,
            'requested_loan_amount' => 30000.00,
            'installment_amount' => 1000.00,
            'monthly_installment' => 1000.00,
            'first_installment' => 1000.00,
            'total_paid_subscriptions' => 10000.00,
            'allowed_loan_amount' => 30000.00,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 33000.00,
            'duration_months' => 30,
            'loan_date' => '2026-05-01',
            'status' => 'pending',
            'created_by' => $creator->id,
        ]);

        // صرف القرض
        $approvalService = app(LoanApprovalService::class);
        $approvalService->approveSingleLoan(
            loan: $loan,
            approverId: $this->admin->id,
            paymentMethod: 'cheque',
            checkbookId: $checkbook->id
        );

        $loan->refresh();
        $this->assertEquals('active', $loan->status);

        // فتح الحزمة الشاملة
        $response = $this->get(route('loans.dossier', $loan->id));
        $response->assertStatus(200);

        // الجزء الأول: استمارة القرض والإقرار
        $response->assertSee('مستند 1 / 3: استمارة القرض والإقرار');
        $response->assertSee($this->member->name);
        $response->assertSee('إقرار وتعهد المقترض والضامن وتفويض الاستقطاع');

        // الجزء الثاني: سند صرف الشيك
        $response->assertSee('مستند 2 / 3: سند صرف شيك بنكي');
        $response->assertSee('شيك بنكي مسحوب على البنك');
        $response->assertSee('1001');

        // الجزء الثالث: إشعار قيد اليومية العامة
        $response->assertSee('مستند 3 / 3: إشعار قيد اليومية العامة');
        $response->assertSee('1103');
        $response->assertSee('1101');
        $response->assertSee('متوازن 100%');
    }

    public function test_loan_dossier_and_voucher_print_render_department_signatures_without_truncation(): void
    {
        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_LOANS,
            'role' => 'مسؤول السلف والقروض',
            'title' => 'أستاذ',
            'name' => 'هبة الله محمد كامل الشريف',
            'sort_order' => 1,
        ]);
        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_VOUCHERS,
            'role' => 'أمين الخزينة والصرف',
            'title' => 'محاسب',
            'name' => 'سمير عبد الفتاح منصور',
            'sort_order' => 1,
        ]);
        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_FINANCIAL_REPORTS,
            'role' => 'مدير الحسابات الختامية',
            'title' => 'محاسب',
            'name' => 'عادل حسني عبد الجواد',
            'sort_order' => 1,
        ]);

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '555666777',
            'iban' => 'EG12345678901234567890555666',
            'is_active' => true,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'CH-SIG-01',
            'start_check_number' => '7001',
            'end_check_number' => '7005',
            'total_checks' => 5,
            'remaining_checks' => 5,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '7001',
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'member_id' => $this->member->id,
            'loan_amount' => 15000.00,
            'requested_loan_amount' => 15000.00,
            'installment_amount' => 750.00,
            'monthly_installment' => 750.00,
            'first_installment' => 750.00,
            'total_paid_subscriptions' => 10000.00,
            'allowed_loan_amount' => 15000.00,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 16500.00,
            'duration_months' => 22,
            'loan_date' => '2026-05-01',
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);

        app(LoanApprovalService::class)->approveSingleLoan(
            loan: $loan,
            approverId: $this->admin->id,
            paymentMethod: 'cheque',
            checkbookId: $checkbook->id
        );

        $loan->refresh();
        $voucher = Voucher::latest('id')->firstOrFail();

        $this->get(route('loans.dossier', $loan->id))
            ->assertOk()
            ->assertSee('هبة الله محمد كامل الشريف')
            ->assertSee('سمير عبد الفتاح منصور')
            ->assertSee('عادل حسني عبد الجواد')
            ->assertSee('overflow-wrap: break-word')
            ->assertDontSee('text-truncate');

        $this->get(route('vouchers.print', $voucher->id))
            ->assertOk()
            ->assertSee('سمير عبد الفتاح منصور')
            ->assertSee('overflow-wrap: break-word')
            ->assertDontSee('text-truncate');
    }
}

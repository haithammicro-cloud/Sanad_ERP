<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\BylawVersion;
use App\Models\Member;
use App\Models\OverpaymentRecovery;
use App\Models\OverpaymentRecoveryInstallment;
use App\Models\ReportSignature;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OverpaymentRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $auditor;
    protected Bank $bank;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        // إنشاء شجرة الحسابات التشغيلية الأساسية
        $parent11 = Account::firstOrCreate(['code' => '11'], ['name' => 'الأصول المتداولة', 'type' => 'asset', 'is_header' => true]);
        $acc1101 = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنوك', 'type' => 'asset', 'parent_id' => $parent11->id, 'is_active' => true]);
        $acc1105 = Account::firstOrCreate(['code' => '1105'], ['name' => 'مديونيات مزايا منصرفة بالزيادة لأعضاء سابقين', 'type' => 'asset', 'parent_id' => $parent11->id, 'is_active' => true]);
        
        $parent5 = Account::firstOrCreate(['code' => '5'], ['name' => 'المصروفات', 'type' => 'expense', 'is_header' => true]);
        Account::firstOrCreate(['code' => '5101'], ['name' => 'مزايا تأمينية منصرفة', 'type' => 'expense', 'parent_id' => $parent5->id, 'is_active' => true]);

        // مستخدمين بحسب قاعدة Maker-Checker
        $this->admin = $this->createSuperAdmin();
        $this->auditor = User::factory()->create([
            'name' => 'المراجع المالي والتدقيق',
            'email' => 'auditor@sanad.fund',
        ]);

        // بنك رئيسي بحساب تشغيلي
        $this->bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'account_number' => '0093070621919400019',
            'branch' => 'العاصمة',
            'account_type' => 'جاري بعائد',
            'iban' => 'EG390003000930706219194000190',
            'current_balance' => 1000000,
            'account_id' => $acc1101->id,
            'is_active' => true,
        ]);

        // توقيعات معتمدة للتقارير
        ReportSignature::create([
            'department' => 'benefits',
            'role' => 'المراجع',
            'title' => 'محاسب',
            'name' => 'ولاء مصطفى محمد علي',
            'sort_order' => 1,
        ]);

        // عضو نموذج
        $this->member = Member::create([
            'name' => 'أحمد محمود السيد إبراهيم',
            'national_id' => '26501011234567',
            'employee_id' => 'EMP-9988',
            'birth_date' => '1965-01-01',
            'hiring_date' => '1995-05-01',
            'join_date' => '1995-06-01',
            'retirement_date' => '2025-01-01',
            'last_salary' => 12500.00,
            'phone' => '01012345678',
            'address' => 'مدينة نصر - القاهرة',
            'status' => 'retired',
        ]);
    }

    /**
     * اختبار عرض قائمة ملفات الاسترداد والمؤشرات المجمعة
     */
    public function test_can_view_overpayment_recoveries_index_and_stats(): void
    {
        $this->actingAs($this->admin);

        OverpaymentRecovery::create([
            'recovery_number' => 'REC-OVP-2026-0001',
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 100000.00,
            'actual_disbursed_amount' => 125000.00,
            'overpayment_amount' => 25000.00,
            'recovered_amount' => 5000.00,
            'balance_due' => 20000.00,
            'settlement_date' => '2025-02-01',
            'discovery_date' => '2026-03-01',
            'status' => 'approved',
            'reason' => 'صرف بالزيادة نتيجة خطأ في حساب مدة الخدمة',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->get(route('benefits.overpayment_recoveries.index'));

        $response->assertOk();
        $response->assertSee('إدارة استرداد مديونيات المزايا التأمينية المنصرفة بالزيادة');
        $response->assertSee('REC-OVP-2026-0001');
        $response->assertSee('أحمد محمود السيد إبراهيم');
        $response->assertSee('25,000.00');
    }

    /**
     * اختبار فتح ملف استرداد مديونية واحتساب الفروق وجدولة الأقساط
     */
    public function test_can_create_overpayment_recovery_file_with_installments(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 150000.00,
            'actual_disbursed_amount' => 180000.00, // زيادة 30 ألف
            'settlement_date' => '2025-01-15',
            'discovery_date' => '2026-03-10',
            'due_date' => '2026-04-10',
            'functional_salary' => 12500.00,
            'service_months' => 356,
            'original_check_number' => 'CHK-889900',
            'original_check_date' => '2025-01-20',
            'reason' => 'تم احتساب الأجر الوظيفي 15000 ج.م بالخطأ بدلاً من 12500 ج.م',
            'legal_notes' => 'تم التواصل مع العضو هاتفياً وتم الاتفاق على الجدولة',
            'is_installment' => 1,
            'installment_count' => 6, // 30,000 / 6 = 5,000 شهرياً
            'first_installment_date' => '2026-04-01',
        ];

        $response = $this->post(route('benefits.overpayment_recoveries.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('overpayment_recoveries', [
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 150000.00,
            'actual_disbursed_amount' => 180000.00,
            'overpayment_amount' => 30000.00,
            'balance_due' => 30000.00,
            'status' => 'draft',
            'is_installment' => 1,
        ]);

        $recovery = OverpaymentRecovery::where('member_id', $this->member->id)->first();
        $this->assertNotNull($recovery);
        $this->assertStringStartsWith('REC-OVP-', $recovery->recovery_number);
        $this->assertCount(6, $recovery->installments);
        $this->assertEquals(5000.00, $recovery->installments->first()->amount);
    }

    /**
     * اختبار منع إنشاء ملف استرداد إذا كان المنصرف مساوياً أو أقل من المستحق النظري
     */
    public function test_cannot_create_recovery_if_disbursed_is_less_than_theoretical(): void
    {
        $this->actingAs($this->admin);

        $payload = [
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 150000.00,
            'actual_disbursed_amount' => 140000.00, // أقل، هذه فروق مستحقة وليست استرداد
            'settlement_date' => '2025-01-15',
            'discovery_date' => '2026-03-10',
            'reason' => 'خطأ تجريبي',
        ];

        $response = $this->post(route('benefits.overpayment_recoveries.store'), $payload);

        $response->assertSessionHasErrors(['actual_disbursed_amount']);
        $this->assertDatabaseCount('overpayment_recoveries', 0);
    }

    /**
     * اختبار اعتماد الملف وترحيل قيد اليومية العامة لإثبات المديونية (مدين 1105 / دائن 5101)
     */
    public function test_can_approve_recovery_and_post_journal_entry(): void
    {
        $this->actingAs($this->admin);

        $recovery = OverpaymentRecovery::create([
            'recovery_number' => 'REC-OVP-2026-0005',
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 200000.00,
            'actual_disbursed_amount' => 240000.00,
            'overpayment_amount' => 40000.00,
            'recovered_amount' => 0.00,
            'balance_due' => 40000.00,
            'settlement_date' => '2025-06-01',
            'discovery_date' => '2026-03-01',
            'status' => 'draft',
            'reason' => 'صرف بالزيادة بمبلغ 40 ألف جنيه',
            'created_by' => $this->auditor->id,
        ]);

        $response = $this->post(route('benefits.overpayment_recoveries.approve', $recovery->id));

        $response->assertRedirect();
        $recovery->refresh();

        $this->assertEquals('approved', $recovery->status);
        $this->assertNotNull($recovery->approved_at);
        $this->assertNotNull($recovery->journal_entry_id);

        $entry = $recovery->journalEntry;
        $this->assertNotNull($entry);
        $this->assertEquals(40000.00, $entry->total_debit);
        $this->assertEquals(40000.00, $entry->total_credit);

        // التحقق من الحسابات: مدين 1105 / دائن 5101
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entry->id,
            'account_id' => Account::where('code', '1105')->first()->id,
            'debit' => 40000.00,
            'credit' => 0.00,
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entry->id,
            'account_id' => Account::where('code', '5101')->first()->id,
            'debit' => 0.00,
            'credit' => 40000.00,
        ]);
    }

    /**
     * اختبار تسجيل تحصيل بنكي وتخفيض المديونية وإصدار سند قبض وترحيل القيد
     */
    public function test_can_record_bank_receipt_payment_and_reduce_balance(): void
    {
        $this->actingAs($this->admin);

        $recovery = OverpaymentRecovery::create([
            'recovery_number' => 'REC-OVP-2026-0006',
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 100000.00,
            'actual_disbursed_amount' => 120000.00,
            'overpayment_amount' => 20000.00,
            'recovered_amount' => 0.00,
            'balance_due' => 20000.00,
            'settlement_date' => '2025-05-01',
            'discovery_date' => '2026-02-01',
            'status' => 'approved',
            'reason' => 'مديونية 20 ألف',
            'created_by' => $this->admin->id,
            'is_installment' => true,
        ]);

        $installment1 = OverpaymentRecoveryInstallment::create([
            'overpayment_recovery_id' => $recovery->id,
            'installment_number' => 1,
            'due_date' => '2026-03-01',
            'amount' => 10000.00,
            'status' => 'pending',
        ]);

        // تحصيل القسط الأول
        $response = $this->post(route('benefits.overpayment_recoveries.payment', $recovery->id), [
            'amount' => 10000.00,
            'payment_date' => '2026-03-05',
            'bank_id' => $this->bank->id,
            'bank_receipt_number' => 'DEP-BNK-99001',
            'installment_id' => $installment1->id,
            'notes' => 'سداد القسط الأول بإيداع بنكي',
        ]);

        $response->assertRedirect();
        $recovery->refresh();
        $installment1->refresh();

        // 1. فحص تحديث ملف الاسترداد
        $this->assertEquals('partially_recovered', $recovery->status);
        $this->assertEquals(10000.00, $recovery->recovered_amount);
        $this->assertEquals(10000.00, $recovery->balance_due);

        // 2. فحص تحديث القسط
        $this->assertEquals('paid', $installment1->status);
        $this->assertEquals('2026-03-05', $installment1->paid_at->format('Y-m-d'));
        $this->assertEquals('DEP-BNK-99001', $installment1->bank_receipt_number);
        $this->assertNotNull($installment1->voucher_id);

        // 3. فحص صدور سند القبض
        $this->assertDatabaseHas('vouchers', [
            'id' => $installment1->voucher_id,
            'type' => 'receipt',
            'amount' => 10000.00,
            'member_id' => $this->member->id,
        ]);

        // 4. فحص قيد اليومية: مدين 1101 (البنك) / دائن 1105 (تخفيض المديونية)
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $installment1->journal_entry_id,
            'account_id' => Account::where('code', '1101')->first()->id,
            'debit' => 10000.00,
            'credit' => 0.00,
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $installment1->journal_entry_id,
            'account_id' => Account::where('code', '1105')->first()->id,
            'debit' => 0.00,
            'credit' => 10000.00,
        ]);

        // تحصيل القسط الثاني والأخير بالكامل لإغلاق الملف
        $this->post(route('benefits.overpayment_recoveries.payment', $recovery->id), [
            'amount' => 10000.00,
            'payment_date' => '2026-04-05',
            'bank_id' => $this->bank->id,
            'bank_receipt_number' => 'DEP-BNK-99002',
        ]);

        $recovery->refresh();
        $this->assertEquals('recovered', $recovery->status);
        $this->assertEquals(20000.00, $recovery->recovered_amount);
        $this->assertEquals(0.00, $recovery->balance_due);
    }

    /**
     * اختبار إحالة الملف للشؤون القانونية
     */
    public function test_can_refer_recovery_to_legal_affairs(): void
    {
        $this->actingAs($this->admin);

        $recovery = OverpaymentRecovery::create([
            'recovery_number' => 'REC-OVP-2026-0007',
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 50000.00,
            'actual_disbursed_amount' => 70000.00,
            'overpayment_amount' => 20000.00,
            'recovered_amount' => 0.00,
            'balance_due' => 20000.00,
            'settlement_date' => '2025-04-01',
            'discovery_date' => '2026-02-01',
            'status' => 'approved',
            'reason' => 'امتناع العضو عن السداد الودي',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->post(route('benefits.overpayment_recoveries.refer_to_legal', $recovery->id), [
            'legal_notes' => 'انقضت مهلة الإنذار الرسمي دون سداد، يرجى رفع دعوى استرداد غير المستحق.',
        ]);

        $response->assertRedirect();
        $recovery->refresh();

        $this->assertEquals('legal_referred', $recovery->status);
        $this->assertStringContainsString('دعوى استرداد', $recovery->legal_notes);
    }

    /**
     * اختبار استخراج وطباعة المستندات الرسمية الأربعة المكتفية ذاتياً
     */
    public function test_can_render_all_standalone_print_reports(): void
    {
        $this->actingAs($this->admin);

        $recovery = OverpaymentRecovery::create([
            'recovery_number' => 'REC-OVP-2026-0008',
            'member_id' => $this->member->id,
            'theoretical_entitlement' => 80000.00,
            'actual_disbursed_amount' => 95000.00,
            'overpayment_amount' => 15000.00,
            'recovered_amount' => 5000.00,
            'balance_due' => 10000.00,
            'settlement_date' => '2025-03-01',
            'discovery_date' => '2026-02-15',
            'functional_salary' => 12500.00,
            'service_months' => 320,
            'original_check_number' => 'CHK-334455',
            'original_check_date' => '2025-03-05',
            'status' => 'approved',
            'reason' => 'صرف بالزيادة نتيجة خطأ حسابي في مدة الخدمة',
            'is_installment' => true,
            'created_by' => $this->admin->id,
        ]);

        OverpaymentRecoveryInstallment::create([
            'overpayment_recovery_id' => $recovery->id,
            'installment_number' => 1,
            'due_date' => '2026-03-01',
            'amount' => 5000.00,
            'status' => 'paid',
            'bank_receipt_number' => 'DEP-001',
        ]);

        // 1. مذكرة الفحص الجنائي
        $resMemo = $this->get(route('benefits.overpayment_recoveries.print_memo', $recovery->id));
        $resMemo->assertOk();
        $resMemo->assertSee('مذكرة فحص وتدقيق مالي جنائي');
        $resMemo->assertSee('15,000.00');
        $resMemo->assertSee('CHK-334455');
        $resMemo->assertSee('ولاء مصطفى محمد علي');

        // 2. خطاب الإنذار والمطالبة الرسمية مع بيانات IBAN
        $resNotice = $this->get(route('benefits.overpayment_recoveries.print_demand_notice', $recovery->id));
        $resNotice->assertOk();
        $resNotice->assertSee('إنذار ومطالبة رسمية برد مبالغ منصرفة دون وجه حق');
        $resNotice->assertSee('EG390003000930706219194000190'); // IBAN
        $resNotice->assertSee('المادة (181)');

        // 3. محضر اتفاق وجدولة الأقساط
        $resInst = $this->get(route('benefits.overpayment_recoveries.print_installments', $recovery->id));
        $resInst->assertOk();
        $resInst->assertSee('محضر اتفاق وإقرار جدولة سداد مديونية');
        $resInst->assertSee('شرط سقوط الأجل والحلول الفوري');

        // 4. مذكرة الإحالة للشؤون القانونية
        $resLegal = $this->get(route('benefits.overpayment_recoveries.print_legal_referral', $recovery->id));
        $resLegal->assertOk();
        $resLegal->assertSee('رئيس الإدارة المركزية للشؤون القانونية');
        $resLegal->assertSee('تحريك دعوى قضائية لاسترداد مبالغ مالية عامة');
    }
}

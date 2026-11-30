<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\BylawVersion;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\SalaryUpdate;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetroactiveBenefitClaimDifferenceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Bank $bank;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. الدليل المحاسبي
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي المصري', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا التأمينية', 'type' => 'expense']);

        // 2. مستخدم مدير
        $this->admin = $this->createSuperAdmin();

        // 3. بنك الصندوق
        $this->bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'account_number' => '1234567890',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'iban' => 'EG99MISR0000000000001',
            'current_balance' => 5000000,
        ]);

        // إغلاق النسخة التأسيسية قبل سريان التعديل الجديد لمنع تداخل التواريخ
        $v1 = BylawVersion::where('version_no', 1)->first();
        if ($v1) {
            $v1->update(['effective_to' => '2025-09-30']);
        }
    }

    /**
     * اختبار تحديد تواريخ السريان والاعتماد الرقابي للائحة وكشف الأثر الرجعي
     */
    public function test_bylaw_version_can_have_approval_date_and_retroactive_window(): void
    {
        $this->actingAs($this->admin);

        $version = BylawVersion::create([
            'version_no' => 2,
            'effective_from' => '2025-10-01',
            'effective_to' => null,
            'approval_date' => '2026-03-15',
            'decision_number' => 'قرار 548 لسنة 2026',
            'gazette_number' => 'الوقائع المصرية عدد 62',
            'gazette_date' => '2026-03-20',
            'legal_reference' => 'قرار رئيس الهيئة العامة للرقابة المالية',
            'reason' => 'زيادة الميزة التأمينية بأثر رجعي',
            'values' => ['benefit_months' => 150],
        ]);

        $this->assertTrue($version->isRetroactive());
        $window = $version->getRetroactiveTransitionWindow();
        $this->assertEquals('2025-10-01', $window['from']);
        $this->assertEquals('2026-03-15', $window['to']);

        // تحديث البيانات الرقابية عبر المسار
        $response = $this->put(route('settings.fund.bylaw_versions.regulatory_dates', $version->id), [
            'effective_from' => '2025-10-01',
            'approval_date' => '2026-03-18',
            'decision_number' => 'قرار 548 المعدل',
            'gazette_number' => 'عدد 63',
            'legal_reference' => 'تعديل القرار الرقابي',
        ]);

        $response->assertRedirect(route('settings.fund.index', ['tab' => 'bylaws']));
        $version->refresh();
        $this->assertEquals('2026-03-18', $version->approval_date->format('Y-m-d'));
        $this->assertEquals('قرار 548 المعدل', $version->decision_number);
    }

    /**
     * اختبار الإدخال اليدوي لحالة تاريخية مركبة:
     * صرف أولي وقت الخروج باللائحة القديمة (120,000 ج.م في نوفمبر 2025)
     * + صرف فروق لاحقة بقرار الرقابة المالية (30,000 ج.م في مارس 2026)
     * والتحقق من قيود اليومية المستقلة والمتوازنة بالمليم
     */
    public function test_manual_historical_compound_benefit_claim_creates_balanced_original_and_adjustment_entries(): void
    {
        $this->actingAs($this->admin);

        // إنشاء نسخة اللائحة ذات الأثر الرجعي
        $bylaw = BylawVersion::create([
            'version_no' => 2,
            'effective_from' => '2025-10-01',
            'effective_to' => null,
            'approval_date' => '2026-03-15',
            'decision_number' => 'قرار 548 لسنة 2026',
            'legal_reference' => 'قرار الهيئة العامة للرقابة المالية',
            'values' => ['benefit_months' => 150],
        ]);

        $member = Member::create([
            'national_id' => '27001011234567',
            'name' => 'عبد العزيز محمود حسن',
            'hiring_date' => '1990-01-01',
            'join_date' => '1994-06-01',
            'birth_date' => '1965-11-15',
            'membership_status' => 'retired',
            'basic_salary' => 8000,
        ]);

        // إرسال مطالبة إدخال تاريخي مركب
        $response = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2025-11-15',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 120000,
            'historical_check_number' => '10452',
            'historical_check_date' => '2025-11-20',
            'difference_status' => 'paid',
            'retroactive_difference_amount' => 30000,
            'difference_check_number' => '11204',
            'difference_check_date' => '2026-03-25',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 1. فحص المطالبة الأصلية
        $originalClaim = BenefitClaim::where('member_id', $member->id)
            ->where('claim_type', 'original')
            ->first();

        $this->assertNotNull($originalClaim);
        $this->assertEquals('paid', $originalClaim->status);
        $this->assertEquals(120000.00, (float) $originalClaim->calculated_amount);
        $this->assertEquals(120000.00, (float) $originalClaim->original_disbursed_amount);
        $this->assertEquals(30000.00, (float) $originalClaim->retroactive_difference_amount);
        $this->assertTrue((bool) $originalClaim->historical_entry_mode);

        // فحص قيد اليومية للمطالبة الأصلية (120,000 ج.م)
        $origVoucher = Voucher::where('member_id', $member->id)->where('amount', 120000)->first();
        $this->assertNotNull($origVoucher);
        $this->assertEquals('2025-11-20', $origVoucher->voucher_date?->format('Y-m-d') ?? (string)$origVoucher->voucher_date);
        $this->assertNotNull($origVoucher->journal_entry_id);

        $origEntry = $origVoucher->journalEntry;
        $this->assertEquals(120000.00, (float) $origEntry->lines->sum('debit'));
        $this->assertEquals(120000.00, (float) $origEntry->lines->sum('credit'));

        // فحص شيك المطالبة الأصلية (10452)
        $origCheck = Check::where('check_number', '10452')->first();
        $this->assertNotNull($origCheck);
        $this->assertEquals(120000.00, (float) $origCheck->amount);
        $this->assertEquals('2025-11-20', $origCheck->writing_date?->format('Y-m-d') ?? (string)$origCheck->writing_date);

        // 2. فحص مطالبة الفروق التابعة (30,000 ج.م)
        $adjustmentClaim = BenefitClaim::where('parent_claim_id', $originalClaim->id)
            ->where('claim_type', 'adjustment')
            ->first();

        $this->assertNotNull($adjustmentClaim);
        $this->assertEquals('paid', $adjustmentClaim->status);
        $this->assertEquals(30000.00, (float) $adjustmentClaim->calculated_amount);

        // فحص قيد اليومية لمطالبة الفروق (30,000 ج.م في مارس 2026)
        $diffVoucher = Voucher::where('member_id', $member->id)->where('amount', 30000)->first();
        $this->assertNotNull($diffVoucher);
        $this->assertEquals('2026-03-25', $diffVoucher->voucher_date?->format('Y-m-d') ?? (string)$diffVoucher->voucher_date);
        $this->assertNotNull($diffVoucher->journal_entry_id);

        $diffEntry = $diffVoucher->journalEntry;
        $this->assertEquals(30000.00, (float) $diffEntry->lines->sum('debit'));
        $this->assertEquals(30000.00, (float) $diffEntry->lines->sum('credit'));

        // فحص شيك الفروق (11204)
        $diffCheck = Check::where('check_number', '11204')->first();
        $this->assertNotNull($diffCheck);
        $this->assertEquals(30000.00, (float) $diffCheck->amount);
        $this->assertEquals('2026-03-25', $diffCheck->writing_date?->format('Y-m-d') ?? (string)$diffCheck->writing_date);
    }

    /**
     * اختبار إدخال تاريخي مركب مع تعليق الفروق (لم تُصرف بعد في ذمة الصندوق)
     */
    public function test_manual_historical_claim_with_pending_difference_creates_submitted_adjustment_claim(): void
    {
        $this->actingAs($this->admin);

        $bylaw = BylawVersion::create([
            'version_no' => 2,
            'effective_from' => '2025-10-01',
            'effective_to' => null,
            'approval_date' => '2026-03-15',
            'decision_number' => 'قرار 548',
            'values' => ['benefit_months' => 150],
        ]);

        $member = Member::create([
            'national_id' => '27001019999999',
            'name' => 'سمير توفيق خليل',
            'hiring_date' => '1992-01-01',
            'join_date' => '1994-06-01',
            'birth_date' => '1965-12-01',
            'membership_status' => 'retired',
            'basic_salary' => 9000,
        ]);

        $response = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2025-12-01',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 135000,
            'historical_check_number' => '20550',
            'historical_check_date' => '2025-12-05',
            'difference_status' => 'pending', // لم تصرف بعد
            'retroactive_difference_amount' => 25000,
        ]);

        $response->assertRedirect();

        $original = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->first();
        $this->assertEquals('paid', $original->status);
        $this->assertEquals(135000.00, (float) $original->calculated_amount);

        // مطالبة الفروق معلقة وبانتظار الاعتماد والصرف
        $adjustment = BenefitClaim::where('parent_claim_id', $original->id)->first();
        $this->assertNotNull($adjustment);
        $this->assertEquals('submitted', $adjustment->status);
        $this->assertEquals(25000.00, (float) $adjustment->calculated_amount);
    }

    /**
     * اختبار شاشة كشف حصر المستحقين للفروق بأثر رجعي
     */
    public function test_retroactive_differences_management_view_lists_transition_claims(): void
    {
        $this->actingAs($this->admin);

        $bylaw = BylawVersion::create([
            'version_no' => 2,
            'effective_from' => '2025-10-01',
            'effective_to' => null,
            'approval_date' => '2026-03-15',
            'decision_number' => 'قرار 548',
            'values' => ['benefit_months' => 150],
        ]);

        $member = Member::create([
            'national_id' => '27001018888888',
            'name' => 'طارق كمال الدين',
            'hiring_date' => '1995-01-01',
            'join_date' => '1995-01-01',
            'birth_date' => '1965-10-20',
            'membership_status' => 'retired',
            'basic_salary' => 7000,
        ]);

        // مطالبة مدفوعة في نوفمبر 2025
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2025-11-10',
            'status' => 'paid',
            'claim_type' => 'original',
            'created_by' => $this->admin->id,
            'calculated_amount' => 100000,
            'original_disbursed_amount' => 100000,
            'retroactive_difference_amount' => 20000,
            'rule_version' => 'benefit_rules_2026_v1',
            'bylaw_version_id' => $bylaw->id,
            'snapshot' => ['benefit_amount' => 100000],
        ]);

        $response = $this->get(route('benefits.claims.retroactive', ['bylaw_version_id' => $bylaw->id]));
        $response->assertStatus(200);
        $response->assertSee('حصر وتسوية فروق الميزة التأمينية');
        $response->assertSee('طارق كمال الدين');
        $response->assertSee('2025-10-01');
        $response->assertSee('2026-03-15');
        $response->assertSee('فحص الصرف التاريخي');
    }

    /**
     * اختبار احتساب الميزة على القيمة قبل التعديل بناءً على تواريخ الخروج والاعتماد الرقابي،
     * واكتشاف استحقاق صرف فرق أثر رجعي، وإلغاء إضافة عائد تأخير إضافي على صافي متأخرات الإجازة/الإعارة.
     */
    public function test_calculate_uses_pre_amendment_salary_and_flags_retroactive_difference_entitlement(): void
    {
        $this->actingAs($this->admin);

        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue']);

        $member = Member::create([
            'national_id' => '26901011234567',
            'employee_id' => 'EMP-RETRO-CALC',
            'name' => 'محمود عبد الفتاح سالم',
            'hiring_date' => '1994-06-01',
            'join_date' => '2010-01-01',
            'birth_date' => '1965-11-15',
            'basic_salary' => 4000,
            'status' => 'active',
        ]);

        // أجر سابق معتمد في 2024-09-19
        $batchOld = SalaryUpdate::create([
            'title' => 'الأجر الوظيفي في 2023-07-01',
            'salary_date' => '2023-07-01',
            'effective_date' => '2024-06-05',
            'approval_date' => '2024-09-19',
            'decision_number' => 'قرار 2278 لسنة 2024',
            'total_members' => 1,
            'status' => 'active',
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $batchOld->id,
            'basic_salary' => 3000.00,
            'salary_date' => '2023-07-01',
            'effective_date' => '2024-06-05',
            'effective_from' => '2024-06-05',
            'effective_to' => '2025-07-29',
        ]);

        // أجر أحدث سارٍ بأثر رجعي من 2025-07-30 لكن اعتُمِد من الرقابة المالية لاحقاً في 2026-03-09
        $batchNew = SalaryUpdate::create([
            'title' => 'الأجر الوظيفي في 2024-07-01',
            'salary_date' => '2024-07-01',
            'effective_date' => '2025-07-30',
            'approval_date' => '2026-03-09',
            'decision_number' => 'قرار 691 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $batchNew->id,
            'basic_salary' => 4000.00,
            'salary_date' => '2024-07-01',
            'effective_date' => '2025-07-30',
            'effective_from' => '2025-07-30',
            'effective_to' => null,
        ]);

        // 1. فحص نقطة /benefits/member-info بتاريخ خروج 2025-11-15
        $infoRes = $this->get(route('benefits.member_info', ['member' => $member->id, 'settlement_date' => '2025-11-15']));
        $infoRes->assertOk();
        $infoRes->assertJson([
            'basic_salary' => 3000.0,
            'has_retroactive_salary_diff' => true,
        ]);

        // 2. احتساب الميزة عبر POST /benefits/calculate مع صافي متأخرات إجازة بدون مرتب 1,200 ج.م دون عائد إضافي
        $calcRes = $this->post(route('benefits.process'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2025-11-15',
            'unpaid_secondment_contributions' => 1200.00,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0,
        ]);

        $calcRes->assertOk();
        $data = $calcRes->viewData('data');
        $result = $calcRes->viewData('result');

        // يجب أن يكون الاحتساب الأولي على 3000 (قبل التعديل) وليس 4000
        $this->assertEquals(3000.0, (float) $data['basic_salary']);

        // خصم بند 2 يكون 1200.00 فقط بدون أي فائدة 12.5% إضافية، وبالمسمى الدقيق
        $this->assertEquals(0.0, (float) $result['unpaid_secondment_interest']);
        $this->assertEquals(1200.0, (float) $result['secondment_deductions']);
        $this->assertStringContainsString('إجازة خاصة بدون مرتب', $result['secondment_deduction_label']);
        $calcRes->assertSee($result['secondment_deduction_label']);

        // توضيح استحقاق صرف فرق بناءً على قرار 691 لسنة 2026
        $retro = $result['retroactive_entitlement'];
        $this->assertTrue($retro['is_eligible']);
        $this->assertEquals(3000.0, (float) $retro['pre_amendment_salary']);
        $this->assertEquals(4000.0, (float) $retro['post_amendment_salary']);
        $this->assertEquals('قرار 691 لسنة 2026', $retro['post_amendment_decision']);
        $this->assertGreaterThan(0.0, (float) $retro['difference_due']);
        $this->assertEquals(
            round($retro['post_amendment_net'] - $retro['pre_amendment_net'], 2),
            (float) $retro['difference_due']
        );
        $calcRes->assertSee('يستحق صرف فرق');
        $calcRes->assertSee('قرار 691 لسنة 2026');
    }

    /**
     * اختبار الدورة الكاملة من الإنشاء حتى الصرف الفعلي للمطالبة الأصلية (قبل التعديل) ومطالبة فرق الأثر الرجعي
     */
    public function test_end_to_end_retroactive_difference_claim_workflow_from_creation_to_payment(): void
    {
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue']);

        $member = Member::create([
            'national_id' => '26905051234567',
            'employee_id' => 'EMP-RETRO-E2E',
            'name' => 'نبيل حسن ابراهيم',
            'hiring_date' => '2000-01-01',
            'join_date' => '2010-01-01',
            'birth_date' => '1965-11-20',
            'basic_salary' => 4500,
            'status' => 'active',
        ]);

        $batchOld = SalaryUpdate::create([
            'title' => 'أجر قبل القرار',
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-06-05',
            'approval_date' => '2024-09-19',
            'decision_number' => 'قرار 2278',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $batchOld->id,
            'basic_salary' => 3000.00,
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-06-05',
            'effective_from' => '2024-06-05',
            'effective_to' => '2025-07-29',
        ]);

        $batchNew = SalaryUpdate::create([
            'title' => 'أجر معدل بأثر رجعي',
            'salary_date' => '2024-07-01',
            'effective_date' => '2025-07-30',
            'approval_date' => '2026-03-09',
            'decision_number' => 'قرار 691 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $batchNew->id,
            'basic_salary' => 4500.00,
            'salary_date' => '2024-07-01',
            'effective_date' => '2025-07-30',
            'effective_from' => '2025-07-30',
            'effective_to' => null,
        ]);

        // 1. منشئ المطالبة (Maker) ينشئ المطالبة مع طلب إنشاء مطالبة الفرق بالتوازي
        $maker = $this->createSuperAdmin();
        $this->actingAs($maker);

        $storeRes = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2025-11-20',
            'unpaid_secondment_contributions' => 500.00,
            'secondment_deduction_type' => 'secondment',
            'secondment_delay_interest_rate' => 0,
            'create_retroactive_adjustment_claim' => 1,
        ]);
        $storeRes->assertRedirect();

        $originalClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $adjustmentClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'adjustment')->firstOrFail();

        $this->assertEquals(3000.0, (float) $originalClaim->snapshot['data']['basic_salary']);
        $this->assertEquals(500.0, (float) $originalClaim->snapshot['result']['secondment_deductions']);
        $this->assertEquals(0.0, (float) $originalClaim->snapshot['result']['unpaid_secondment_interest']);
        $this->assertGreaterThan(0.0, (float) $originalClaim->retroactive_difference_amount);
        $this->assertEquals((float) $originalClaim->retroactive_difference_amount, (float) $adjustmentClaim->calculated_amount);
        $this->assertEquals($originalClaim->id, $adjustmentClaim->parent_claim_id);

        // 2. تجهيز دفتر شيكات بمستخدم آخر (Checker) للاعتماد والصرف
        $checker = $this->createSuperAdmin();
        $this->actingAs($checker);

        $checkbook = Checkbook::create([
            'bank_id' => $this->bank->id,
            'bank_name' => $this->bank->name,
            'book_number' => 'BK-RETRO-01',
            'start_check_number' => '7001',
            'end_check_number' => '7010',
            'total_checks' => 10,
            'status' => 'active',
        ]);
        Check::create(['bank_id' => $this->bank->id, 'checkbook_id' => $checkbook->id, 'check_number' => '7001', 'status' => 'available']);
        Check::create(['bank_id' => $this->bank->id, 'checkbook_id' => $checkbook->id, 'check_number' => '7002', 'status' => 'available']);

        // 3. اعتماد وصرف المطالبة الأصلية (قبل التعديل)
        $this->post(route('benefits.claims.approve', $originalClaim->id), ['confirm_resources_verified' => 1])->assertRedirect();
        $this->post(route('benefits.claims.pay', $originalClaim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => date('Y-m-d'),
        ])->assertRedirect();

        $originalClaim->refresh();
        $this->assertSame('paid', $originalClaim->status);

        // 4. اعتماد وصرف مطالبة فرق الأثر الرجعي المستحقة حتى مرحلة إصدار الشيك والقيد المتوازن
        $this->post(route('benefits.claims.approve', $adjustmentClaim->id), ['confirm_resources_verified' => 1])->assertRedirect();
        $this->post(route('benefits.claims.pay', $adjustmentClaim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => date('Y-m-d'),
        ])->assertRedirect();

        $adjustmentClaim->refresh();
        $this->assertSame('paid', $adjustmentClaim->status);

        // التحقق من توازن القيد المحاسبي لمطالبة الفرق وعدم تكرار خصم المتأخرات (500) عليه
        $adjEntry = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $adjustmentClaim->id)
            ->with('lines')
            ->firstOrFail();

        $totalDebit = round((float) $adjEntry->lines->sum('debit'), 2);
        $totalCredit = round((float) $adjEntry->lines->sum('credit'), 2);
        $this->assertEquals($totalDebit, $totalCredit);
        $this->assertEquals(round((float) $adjustmentClaim->calculated_amount, 2), $totalDebit);

        // 5. التحقق من شاشة كشف الفروق بالأثر الرجعي لقرارات تعديل الأجور (salary_updates)
        $retroRes = $this->get(route('benefits.claims.retroactive', ['salary_update_id' => $batchNew->id]));
        $retroRes->assertOk();
        $retroRes->assertSee('نبيل حسن ابراهيم');
        $retroRes->assertSee('قرار 691 لسنة 2026');
    }

    public function test_service_exclusion_and_forensic_reconciliation_workflow(): void
    {
        $member = Member::create([
            'name' => 'بدر احمد محمود ابراهيم',
            'employee_id' => 'EMP-581',
            'national_id' => '26601022401493',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'is_founder' => false,
            'status' => 'retired',
        ]);

        $batchOld = SalaryUpdate::create([
            'title' => 'الاجر الوظيفي في 01-07-2023 + 3%',
            'effective_date' => '2025-01-01',
            'approval_date' => '2026-01-06',
            'decision_number' => '15 لسنة 2026',
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $batchOld->id,
            'basic_salary' => 3234.55,
            'salary_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
        ]);

        $batchNew = SalaryUpdate::create([
            'title' => 'الاجر الوظيفي في 01-07-2024 + 3.5%',
            'effective_date' => '2026-01-01',
            'approval_date' => '2026-03-09',
            'decision_number' => '691 لسنة 2026',
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $batchNew->id,
            'basic_salary' => 3575.27,
            'salary_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
        ]);

        // اختبار الخدمة مباشرة مع إسقاط 3 شهور مدة الحبس
        $svc = app(\App\Services\BenefitCalculationService::class);
        $calc = $svc->calculateForMember($member, \Carbon\Carbon::parse('2026-01-02'), 'retirement', [
            'excluded_service_months' => 3,
            'service_exclusion_reason' => 'قرار الهيئة العامة للطرق والكباري بإسقاط مدة الحبس (3 أشهر)',
            'historical_entry_mode' => true,
            'historical_disbursed_amount' => 141512.00,
            'historical_first_disbursed_at' => '2026-02-15',
            'historical_first_check_number' => 'CHK-99124',
        ]);

        $this->assertEquals(354, $calc['data']['total_subscription_months']);
        $this->assertEquals(3, $calc['data']['excluded_service_months']);
        $this->assertEquals(351, $calc['data']['actual_months']);
        $this->assertEquals(29.25, $calc['data']['actual_years']);

        $retro = $calc['result']['retroactive_entitlement'];
        $this->assertTrue($retro['is_eligible']);
        $this->assertEquals(3234.55, $retro['pre_amendment_salary']);
        $this->assertEquals(3575.27, $retro['post_amendment_salary']);
        $this->assertEquals(156864.97, $retro['post_amendment_net']);
        $this->assertEquals(141512.00, $retro['historical_disbursed_amount']);
        $this->assertEquals(15352.97, $retro['difference_due']);

        // اختبار شاشة الحساب والعرض عبر المتحكم
        $res = $this->post(route('benefits.calculate'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'retirement',
            'excluded_service_months' => 3,
            'service_exclusion_reason' => 'قرار الهيئة العامة للطرق والكباري بإسقاط مدة الحبس (3 أشهر)',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_first_disbursed_at' => '2026-02-15',
            'historical_first_check_number' => 'CHK-99124',
        ]);
        $res->assertOk();
        $res->assertSee('مسقط 3 شهر');
        $res->assertSee('141,512.00');
        $res->assertSee('15,352.97');
        $res->assertSee('تقرير الفحص والتدقيق الجنائي');
    }
}

<?php

namespace Tests\Feature;

use App\Models\ActuarialStudy;
use App\Models\BenefitClaim;
use App\Models\BylawVersion;
use App\Models\FinancialPeriod;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitAdjustmentClaimTest extends TestCase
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
        $this->actingAs($this->admin);

        FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);
    }

    public function test_adjustment_claim_creation_maintains_original_claim_immutability(): void
    {
        $member = Member::create([
            'national_id' => '28001011234567',
            'name' => 'عضو مستحق التسوية',
            'birth_date' => '1966-01-01',
            'hiring_date' => '1995-01-01',
            'join_date' => '1995-01-01',
            'basic_salary' => 5000.00,
            'status' => 'active',
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 5000.00,
            'effective_from' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'title' => 'أجر 2024',
        ]);

        $bylaw = BylawVersion::first() ?? BylawVersion::create([
            'version_no' => 99,
            'effective_from' => '2024-01-01',
            'values' => ['factor' => 1],
            'legal_reference' => 'قرار 548',
        ]);

        $study = ActuarialStudy::first() ?? ActuarialStudy::create([
            'study_number' => 1,
            'study_name' => 'دراسة 2024',
            'effective_from' => '2024-01-01',
            'is_active' => true,
        ]);

        // مطالبة أصلية تم صرفها بالكامل بمبلغ 100,000 ج.م
        $originalClaim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-15',
            'status' => 'paid',
            'calculated_amount' => 100000.00,
            'claim_type' => 'original',
            'rule_version' => 'v1_standard',
            'bylaw_version_id' => $bylaw->id,
            'actuarial_study_id' => $study->id,
            'snapshot' => [
                'result' => [
                    'final_benefit' => 100000.00,
                    'net_benefit' => 100000.00,
                ],
            ],
        ]);

        // 1. محاولة إنشاء مطالبة تسوية لمطالبة غير مدفوعة ترفض (422)
        $unpaidClaim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تقاعد',
            'settlement_date' => '2026-09-15',
            'status' => 'submitted',
            'calculated_amount' => 50000.00,
            'rule_version' => 'v1_standard',
            'snapshot' => ['data' => []],
        ]);

        $responseUnpaid = $this->get(route('benefits.claims.adjustments.create', $unpaidClaim->id));
        $responseUnpaid->assertStatus(422);

        // 2. زيادة الأجر الوظيفي بأثر رجعي لسريان الميزة الجديدة اعتباراً من 2026-09-20
        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => 8000.00,
            'effective_from' => '2026-09-20',
            'effective_date' => '2026-09-20',
            'title' => 'تعديل أجر وظيفي سبتمبر 2026',
        ]);

        // 3. عرض شاشة الفروق لمطالبة الصرف الأصلية
        $responseCreate = $this->get(route('benefits.claims.adjustments.create', $originalClaim->id));
        $responseCreate->assertOk();
        $responseCreate->assertSee('المقارنة الحسابية والتدقيق الجنائي');

        // 4. حفظ مطالبة تسوية الفروق
        $responseStore = $this->post(route('benefits.claims.adjustments.store', $originalClaim->id), [
            'settlement_date' => '2026-09-25',
            'reason' => 'فروق تعديل الأجر الوظيفي وسريان اللائحة الجديدة من 2026-09-20',
            'review_notes' => 'محضر جلسة مجلس الإدارة رقم 15 لسنة 2026',
        ]);

        $responseStore->assertRedirect();
        $responseStore->assertSessionHas('success');

        // 5. التحقق الصارم من تجميد المطالبة الأصلية وعدم المساس بأي من أرقامها (Settlement Freezing)
        $originalClaim->refresh();
        $this->assertEquals('paid', $originalClaim->status);
        $this->assertEquals(100000.00, (float) $originalClaim->calculated_amount);
        $this->assertEquals('original', $originalClaim->claim_type);

        // 6. التحقق من وجود مطالبة التسوية المنفصلة كابن مرتبط
        $adjustmentClaim = BenefitClaim::where('parent_claim_id', $originalClaim->id)->first();
        $this->assertNotNull($adjustmentClaim);
        $this->assertEquals('adjustment', $adjustmentClaim->claim_type);
        $this->assertEquals('submitted', $adjustmentClaim->status);
        $this->assertTrue($adjustmentClaim->calculated_amount > 0);
        $this->assertStringContainsString('ADJ-CLM-' . $originalClaim->id, $adjustmentClaim->adjustment_ref);

        // 7. التحقق من تسجيل سجل التدقيق الجنائي
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create_benefit_adjustment_claim',
            'auditable_type' => BenefitClaim::class,
            'auditable_id' => $adjustmentClaim->id,
        ]);

        // 8. اعتماد وصرف مطالبة التسوية بمستخدم معتمد مستقل (Maker-Checker)
        $approver = User::factory()->create();
        $approver->roles()->attach(Role::where('name', 'super_admin')->first()->id);
        $this->actingAs($approver);

        $responseApprove = $this->post(route('benefits.claims.approve', $adjustmentClaim->id), [
            'review_notes' => 'معتمد للصرف بعد تدقيق الفروق',
        ]);
        $responseApprove->assertRedirect();
        $this->assertEquals('approved', $adjustmentClaim->fresh()->status);

        // إعداد البنك ودفتر الشيكات وحسابات الدليل
        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '5101'], ['name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $bank = \App\Models\Bank::firstOrCreate(['account_number' => 'ACC-ADJ-001'], [
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'iban' => 'EG991002003',
            'current_balance' => 5000000,
        ]);

        $checkbook = \App\Models\Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BOOK-ADJ-01',
            'start_check_number' => 'CHK-1001',
            'end_check_number' => 'CHK-1050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        \App\Models\Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-1001',
            'status' => 'available',
        ]);

        $responsePay = $this->post(route('benefits.claims.pay', $adjustmentClaim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-09-26',
        ]);
        $responsePay->assertRedirect();

        // تأكيد صرف مطالبة التسوية وإصدار الشيك وسند الصرف والقيد المحاسبي
        $adjustmentClaim->refresh();
        $this->assertEquals('paid', $adjustmentClaim->status);
        $this->assertDatabaseHas('vouchers', [
            'benefit_claim_id' => $adjustmentClaim->id,
            'type' => 'payment',
            'amount' => $adjustmentClaim->calculated_amount,
        ]);

        // تأكيد نهائي على أن المطالبة الأصلية لم تتأثر إطلاقاً
        $originalClaim->refresh();
        $this->assertEquals(100000.00, (float) $originalClaim->calculated_amount);
        $this->assertEquals('paid', $originalClaim->status);
    }
}

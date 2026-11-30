<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\SalaryUpdate;
use App\Models\User;
use App\Services\SalaryCascadingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalaryLineageAndCascadingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        // إعداد المستخدم الإداري المعتمد
        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        $this->member = Member::create([
            'membership_number' => 'MEM-LINEAGE-01',
            'national_id' => '29001017779991',
            'name' => 'عضو فحص شجرة الأجور',
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 5000.00,
            'status' => 'active',
        ]);
    }

    /**
     * فحص حظر الحذف المادي لسجلات الأعضاء عند حذف دفعة تحديث أجور في الإعدادات
     */
    public function test_deleting_salary_batch_preserves_member_salaries()
    {
        // 1. إنشاء دفعة أجور
        $batch = SalaryUpdate::create([
            'title' => 'دفعة فحص فك الارتباط',
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'total_members' => 1,
            'derivation_type' => 'absolute',
            'status' => 'active',
        ]);

        // 2. إنشاء أجر للعضو مرتبط بالدفعة
        $memberSalary = MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_update_id' => $batch->id,
            'basic_salary' => 6000.00,
            'salary_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'derivation_type' => 'absolute',
        ]);

        $this->assertDatabaseHas('member_salaries', ['id' => $memberSalary->id, 'salary_update_id' => $batch->id]);

        // 3. استدعاء حذف الدفعة عبر Controller
        $response = $this->from(route('salaries.batch'))->delete(route('salaries.batch.destroy', $batch->id));
        $response->assertRedirect(route('salaries.batch'));

        // 4. التحقق من حذف سجل الدفعة التنظيمية
        $this->assertDatabaseMissing('salary_updates', ['id' => $batch->id]);

        // 5. التحقق الحاسم: سجل أجر العضو ما زال موجوداً وسليماً 100% مع فك الارتباط فقط
        $this->assertDatabaseHas('member_salaries', [
            'id' => $memberSalary->id,
            'basic_salary' => 6000.00,
            'salary_update_id' => null,
        ]);
    }

    /**
     * فحص تطبيق الزيادة النسبية الجماعية وتوليد شجرة الأنساب (Lineage Graph)
     */
    public function test_apply_global_increase_creates_derivation_lineage()
    {
        // 1. أجر أساسي أصيل
        $baseBatch = SalaryUpdate::create([
            'title' => 'أجر وظيفي 2023',
            'salary_date' => '2023-01-01',
            'effective_date' => '2023-01-01',
            'total_members' => 1,
        ]);

        $baseSalary = MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_update_id' => $baseBatch->id,
            'basic_salary' => 5000.00,
            'salary_date' => '2023-01-01',
            'effective_from' => '2023-01-01',
            'effective_date' => '2023-01-01',
            'derivation_type' => 'absolute',
        ]);

        // 2. تطبيق زيادة 10% عبر الـ Controller
        $response = $this->from(route('salaries.batch'))->post(route('salaries.global.increase'), [
            'percentage' => 10,
            'base_salary_date' => '2023-01-01',
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'title' => 'علاوة دورية 10%',
        ]);

        $response->assertSessionHas('success');

        // 3. التحقق من إنشاء الدفعة الجديدة ببيانات الاشتقاق
        $newBatch = SalaryUpdate::where('title', 'علاوة دورية 10%')->first();
        $this->assertNotNull($newBatch);
        $this->assertEquals('percentage', $newBatch->derivation_type);
        $this->assertEquals($baseBatch->id, $newBatch->base_salary_update_id);

        // 4. التحقق من أجر العضو المشتق
        $derivedSalary = MemberSalary::where('member_id', $this->member->id)
            ->whereDate('salary_date', '2024-01-01')
            ->first();

        $this->assertNotNull($derivedSalary);
        $this->assertEquals(5500.00, (float) $derivedSalary->basic_salary);
        $this->assertEquals($baseSalary->id, $derivedSalary->parent_salary_id);
        $this->assertEquals($newBatch->id, $derivedSalary->salary_update_id);
        $this->assertEquals('percentage', $derivedSalary->derivation_type);
        $this->assertEquals(10.0000, (float) $derivedSalary->derivation_rate);
        $this->assertTrue($derivedSalary->isDerived());
    }

    /**
     * فحص محرك المعايرة المتسلسلة (Cascading Recalibration Engine) عند تعديل الأجر الأصيل
     */
    public function test_cascading_engine_recalibrates_derived_salaries_recursively()
    {
        // 1. أجر أصيل = 4000
        $sal1 = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 4000.00,
            'salary_date' => '2022-01-01',
            'effective_from' => '2022-01-01',
            'effective_date' => '2022-01-01',
            'derivation_type' => 'absolute',
        ]);

        // 2. أجر مشتق بنسبة 10% من sal1 -> 4400
        $sal2 = MemberSalary::create([
            'member_id' => $this->member->id,
            'parent_salary_id' => $sal1->id,
            'basic_salary' => 4400.00,
            'salary_date' => '2023-01-01',
            'effective_from' => '2023-01-01',
            'effective_date' => '2023-01-01',
            'derivation_type' => 'percentage',
            'derivation_rate' => 10.0000,
        ]);

        // 3. أجر مشتق بنسبة 10% من sal2 -> 4840
        $sal3 = MemberSalary::create([
            'member_id' => $this->member->id,
            'parent_salary_id' => $sal2->id,
            'basic_salary' => 4840.00,
            'salary_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'derivation_type' => 'percentage',
            'derivation_rate' => 10.0000,
        ]);

        // 4. تعديل الأجر الأصيل من 4000 إلى 5000 عبر الـ Controller
        $response = $this->put(route('members.salaries.update', $sal1->id), [
            'basic_salary' => 5000.00,
            'effective_from' => '2022-01-01',
            'reason' => 'تصحيح أجر 2022',
        ]);

        $response->assertSessionHas('success');

        // 5. التحقق من إعادة احتساب sal2 تلقائياً: 5000 + 10% = 5500
        $sal2->refresh();
        $this->assertEquals(5500.00, (float) $sal2->basic_salary);

        // 6. التحقق من إعادة احتساب sal3 تسلسلياً وتلقائياً: 5500 + 10% = 6050
        $sal3->refresh();
        $this->assertEquals(6050.00, (float) $sal3->basic_salary);

        // 7. التحقق من توثيق مسار التدقيق للمعايرة المتسلسلة
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'salary_cascading_recalibration',
        ]);
    }

    /**
     * فحص حماية تجميد الأجر عند صرف المطالبة (Settlement Lock Protection)
     */
    public function test_locked_salaries_cannot_be_modified_or_deleted_and_are_skipped_in_cascading()
    {
        // 1. أجر أصيل
        $sal1 = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 4000.00,
            'salary_date' => '2022-01-01',
            'effective_from' => '2022-01-01',
            'effective_date' => '2022-01-01',
            'derivation_type' => 'absolute',
        ]);

        // 2. أجر مشتق مجمد بسبب صرف ميزة سابقة
        $sal2 = MemberSalary::create([
            'member_id' => $this->member->id,
            'parent_salary_id' => $sal1->id,
            'basic_salary' => 4400.00,
            'salary_date' => '2023-01-01',
            'effective_from' => '2023-01-01',
            'effective_date' => '2023-01-01',
            'derivation_type' => 'percentage',
            'derivation_rate' => 10.0000,
            'is_locked_by_settlement' => true,
            'lock_reason' => 'مجمد لصرف مطالبة ميزة تأمينية رقم #99',
        ]);

        // 3. محاولة تعديل الأجر المجمد مباشرة -> يجب رفضها
        $response = $this->put(route('members.salaries.update', $sal2->id), [
            'basic_salary' => 6000.00,
            'effective_from' => '2023-01-01',
        ]);
        $response->assertSessionHasErrors(['error']);
        $sal2->refresh();
        $this->assertEquals(4400.00, (float) $sal2->basic_salary);

        // 4. محاولة حذف الأجر المجمد مباشرة -> يجب رفضها
        $deleteResponse = $this->delete(route('members.salaries.destroy', $sal2->id));
        $deleteResponse->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('member_salaries', ['id' => $sal2->id]);

        // 5. تعديل sal1 الأصيل -> المحرك يجب أن يتخطى sal2 المجمد صراحة ولا يغيره
        $cascadingService = app(SalaryCascadingService::class);
        $sal1->update(['basic_salary' => 5000.00]);
        $results = $cascadingService->recalibrateCascadingSalaries($sal1);

        $sal2->refresh();
        $this->assertEquals(4400.00, (float) $sal2->basic_salary); // لم يتغير لأنه مجمد
        $change = collect($results)->firstWhere('salary_id', $sal2->id);
        $this->assertNotNull($change);
        $this->assertEquals('locked_skipped', $change['status']);
    }

    /**
     * فحص تجميد سجلات أجور العضو تلقائياً عند صرف مطالبة ميزة تأمينية
     */
    public function test_paying_benefit_claim_locks_member_salaries_prior_to_cutoff()
    {
        // 1. تسجيل أجور للعضو: قبل تاريخ الصرف وبعده
        $salBefore1 = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 5000.00,
            'salary_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_date' => '2024-01-01',
        ]);

        $salBefore2 = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 5500.00,
            'salary_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
            'effective_date' => '2025-01-01',
        ]);

        $salAfter = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 6000.00,
            'salary_date' => '2027-01-01',
            'effective_from' => '2027-01-01',
            'effective_date' => '2027-01-01',
        ]);

        // 2. إنشاء واعتماد مطالبة ميزة تأمينية
        $creator = User::factory()->create();
        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'status' => 'approved',
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'calculated_amount' => 50000.00,
            'rule_version' => 'bylaw_1994_v1',
            'snapshot' => [
                'result' => [
                    'final_benefit' => 50000.00,
                    'loan_deductions' => 0.0,
                    'secondment_deductions' => 0.0,
                ],
            ],
            'created_by' => $creator->id, // مستخدم مختلف لاحترام مبدأ Maker-Checker
        ]);

        // 3. تهيئة متطلبات الصرف المحاسبي والبنكي
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5101'], ['name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك التجميد الجنائي',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-LOCK-01',
            'iban' => 'EG001002003',
            'current_balance' => 5000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BOOK-LOCK-01',
            'start_check_number' => 'CHK-8001',
            'end_check_number' => 'CHK-8050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-8001',
            'status' => 'available',
        ]);

        // 4. صرف المطالبة
        $payResponse = $this->post(route('benefits.claims.pay', $claim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-09-05',
        ]);
        $payResponse->assertRedirect();

        // 5. التحقق الحاسم من تجميد الأجور السابقة للمطالبة
        $salBefore1->refresh();
        $salBefore2->refresh();
        $salAfter->refresh();

        $this->assertTrue((bool) $salBefore1->is_locked_by_settlement);
        $this->assertTrue((bool) $salBefore2->is_locked_by_settlement);
        $this->assertStringContainsString("مطالبة ميزة تأمينية رقم #{$claim->id}", $salBefore1->lock_reason);

        // الأجر المستقبلي بعد تاريخ التسوية لم يجمد
        $this->assertFalse((bool) $salAfter->is_locked_by_settlement);
    }

    /**
     * فحص مسار مزامنة شجرة الأجور المشتقة الجماعية وإعادة احتسابها بالكامل
     */
    public function test_sync_derived_batches_links_and_recalculates_all_derived_member_salaries()
    {
        // 1. إنشاء دفعة أصلية ودفعة مشتقة
        $baseBatch = SalaryUpdate::create([
            'title' => 'الاجر الوظيفي في 2021',
            'salary_date' => '2021-07-01',
            'effective_date' => '2021-07-01',
            'derivation_type' => 'absolute',
            'total_members' => 1,
            'status' => 'active',
        ]);

        $childBatch = SalaryUpdate::create([
            'title' => 'الاجر الوظيفي في 2021 + 3%',
            'salary_date' => '2022-01-01',
            'effective_date' => '2022-01-01',
            'derivation_type' => 'percentage',
            'percentage' => 3.0,
            'base_salary_update_id' => $baseBatch->id,
            'total_members' => 1,
            'status' => 'active',
        ]);

        // 2. تسجيل أجر أساسي للعضو = 3000
        $baseSalary = MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_update_id' => $baseBatch->id,
            'basic_salary' => 3000.00,
            'salary_date' => '2021-07-01',
            'effective_from' => '2021-07-01',
            'effective_date' => '2021-07-01',
            'derivation_type' => 'absolute',
        ]);

        // 3. أجر مشتق غير مربوط مسبقاً (parent_salary_id = null) وبقيمة غير محدثة = 2000
        $childSalary = MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_update_id' => $childBatch->id,
            'parent_salary_id' => null,
            'basic_salary' => 2000.00,
            'salary_date' => '2022-01-01',
            'effective_from' => '2022-01-01',
            'effective_date' => '2022-01-01',
            'derivation_type' => 'absolute',
        ]);

        // 4. استدعاء مسار المزامنة
        $response = $this->from(route('salaries.batch'))->post(route('salaries.batch.sync_derived'));
        $response->assertRedirect(route('salaries.batch'));
        $response->assertSessionHas('success');

        // 5. التحقق من ربط السجل بالأب وإعادة احتسابه: 3000 * 1.03 = 3090.00
        $childSalary->refresh();
        $this->assertEquals($baseSalary->id, $childSalary->parent_salary_id);
        $this->assertEquals('percentage', $childSalary->derivation_type);
        $this->assertEquals(3.0, (float) $childSalary->derivation_rate);
        $this->assertEquals(3090.00, (float) $childSalary->basic_salary);
        $this->assertTrue($childSalary->isDerived());
    }

    /**
     * فحص تعديل دفعة إلى زيادة نسبية ومزامنة أجور الأعضاء وتسلسل المعايرة
     */
    public function test_update_batch_with_percentage_derivation_links_and_recalculates_members()
    {
        $baseBatch = SalaryUpdate::create([
            'title' => 'أجر 2023',
            'salary_date' => '2023-01-01',
            'effective_date' => '2023-01-01',
            'derivation_type' => 'absolute',
            'total_members' => 1,
        ]);

        $childBatch = SalaryUpdate::create([
            'title' => 'أجر 2024 غير منسب',
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'derivation_type' => 'absolute',
            'total_members' => 1,
        ]);

        $baseSalary = MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_update_id' => $baseBatch->id,
            'basic_salary' => 4000.00,
            'salary_date' => '2023-01-01',
            'effective_from' => '2023-01-01',
            'effective_date' => '2023-01-01',
        ]);

        $childSalary = MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_update_id' => $childBatch->id,
            'basic_salary' => 4000.00,
            'salary_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_date' => '2024-01-01',
        ]);

        // تعديل الدفعة عبر updateBatch لتصبح منسبة 5% من أجر 2023
        $response = $this->put(route('salaries.batch.update', $childBatch->id), [
            'title' => 'أجر 2024 منسب 5%',
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'derivation_type' => 'percentage',
            'base_salary_update_id' => $baseBatch->id,
            'percentage' => 5.0,
        ]);

        $response->assertSessionHas('success');

        // التحقق من أجر العضو: 4000 + 5% = 4200.00
        $childSalary->refresh();
        $this->assertEquals($baseSalary->id, $childSalary->parent_salary_id);
        $this->assertEquals('percentage', $childSalary->derivation_type);
        $this->assertEquals(5.0, (float) $childSalary->derivation_rate);
        $this->assertEquals(4200.00, (float) $childSalary->basic_salary);
    }
}

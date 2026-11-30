<?php

namespace Tests\Feature;

use App\Http\Controllers\SalaryUpdateController;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalaryEffectiveDateCalibrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        $this->member = Member::create([
            'membership_number' => 'MEM-CALIB-01',
            'national_id' => '29001017770001',
            'name' => 'عضو فحص المعايرة 1',
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 5000,
            'status' => 'active',
        ]);
    }

    /**
     * اختبار تعديل تاريخ السريان لأجر العضو الفردي وإعادة احتساب تاريخ انتهاء السريان تلقائياً
     */
    public function test_editing_member_salary_effective_date_recalibrates_previous_end_date(): void
    {
        // 1. تسجيل أجرين متعاقبين
        $sal1 = $this->member->salaries()->create([
            'basic_salary' => 4000,
            'effective_from' => '2023-01-01',
            'effective_date' => '2023-01-01',
            'effective_to' => '2023-12-31',
            'reason' => 'أجر 2023',
        ]);

        $sal2 = $this->member->salaries()->create([
            'basic_salary' => 5000,
            'effective_from' => '2024-01-01',
            'effective_date' => '2024-01-01',
            'effective_to' => null,
            'reason' => 'أجر 2024',
        ]);

        // 2. اكتشاف خطأ في تاريخ سريان الأجر الثاني: كان يفترض أن يسري من 2024-07-01 بدلاً من 2024-01-01
        $response = $this->put(route('members.salaries.update', $sal2->id), [
            'basic_salary' => 5000,
            'effective_from' => '2024-07-01',
            'reason' => 'تصحيح تاريخ السريان ليوليو 2024',
        ]);

        $response->assertSessionHas('success');

        // 3. التحقق من أن تاريخ سريان الأجر الثاني تم تعديله بنجاح
        $sal2->refresh();
        $this->assertEquals('2024-07-01', $sal2->effective_from->format('Y-m-d'));
        $this->assertNull($sal2->effective_to);

        // 4. التحقق من أن تاريخ انتهاء سريان الأجر الأول تم تصحيحه آلياً لينتهي في 2024-06-30 (اليوم السابق لتاريخ السريان الجديد)
        $sal1->refresh();
        $this->assertEquals('2024-06-30', $sal1->effective_to->format('Y-m-d'));
    }

    /**
     * اختبار تعديل تاريخ سريان دفعة أجور مجمعة في جدول salary_updates وتعديل سجلات الأعضاء وتواريخ الانتهاء
     */
    public function test_updating_batch_salary_effective_date_cascades_and_recalibrates_all_members(): void
    {
        // إنشاء عضوين
        $member2 = Member::create([
            'membership_number' => 'MEM-CALIB-02',
            'national_id' => '29001017770002',
            'name' => 'عضو فحص المعايرة 2',
            'birth_date' => '1982-01-01',
            'join_date' => '2006-01-01',
            'basic_salary' => 6000,
            'status' => 'active',
        ]);

        // إنشاء دفعتين في جدول salary_updates
        $batch1Id = DB::table('salary_updates')->insertGetId([
            'title' => 'أجر يوليو 2023',
            'salary_date' => '2023-07-01',
            'effective_date' => '2023-07-01',
            'total_members' => 2,
            'avg_salary' => 4500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $batch2Id = DB::table('salary_updates')->insertGetId([
            'title' => 'أجر يوليو 2024',
            'salary_date' => '2024-07-01',
            'effective_date' => '2024-01-01', // تم إدخاله خطأ كـ 01-01 بدلاً من 07-01
            'total_members' => 2,
            'avg_salary' => 5500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // إنشاء سجلات member_salaries للأعضاء
        $m1Sal1 = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 4000,
            'salary_date' => '2023-07-01',
            'effective_date' => '2023-07-01',
            'effective_from' => '2023-07-01',
            'effective_to' => '2023-12-31',
        ]);

        $m1Sal2 = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 5000,
            'salary_date' => '2024-07-01',
            'effective_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_to' => null,
        ]);

        $m2Sal1 = MemberSalary::create([
            'member_id' => $member2->id,
            'basic_salary' => 5000,
            'salary_date' => '2023-07-01',
            'effective_date' => '2023-07-01',
            'effective_from' => '2023-07-01',
            'effective_to' => '2023-12-31',
        ]);

        $m2Sal2 = MemberSalary::create([
            'member_id' => $member2->id,
            'basic_salary' => 6000,
            'salary_date' => '2024-07-01',
            'effective_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_to' => null,
        ]);

        // تعديل تاريخ سريان الدفعة الثانية لتصحيح الخطأ إلى 2024-07-01
        $response = $this->put(route('salaries.batch.update', $batch2Id), [
            'title' => 'أجر يوليو 2024 المعتمد',
            'salary_date' => '2024-07-01',
            'effective_date' => '2024-07-01',
        ]);

        $response->assertSessionHas('success');

        // التحقق من تحديث جدول salary_updates
        $this->assertDatabaseHas('salary_updates', [
            'id' => $batch2Id,
            'effective_date' => '2024-07-01',
            'title' => 'أجر يوليو 2024 المعتمد',
        ]);

        // التحقق من تحديث تاريخ السريان لجميع أجور الأعضاء التابعين للدفعة
        $m1Sal2->refresh();
        $this->assertEquals('2024-07-01', $m1Sal2->effective_date->format('Y-m-d'));
        $this->assertEquals('2024-07-01', $m1Sal2->effective_from->format('Y-m-d'));
        $this->assertNull($m1Sal2->effective_to);

        $m2Sal2->refresh();
        $this->assertEquals('2024-07-01', $m2Sal2->effective_date->format('Y-m-d'));

        // التحقق من تصحيح تاريخ انتهاء سريان الدفعة السابقة للأعضاء لتصبح 2024-06-30
        $m1Sal1->refresh();
        $this->assertEquals('2024-06-30', $m1Sal1->effective_to->format('Y-m-d'));

        $m2Sal1->refresh();
        $this->assertEquals('2024-06-30', $m2Sal1->effective_to->format('Y-m-d'));
    }

    /**
     * اختبار استدعاء زر إعادة المعايرة لجميع الدفعات
     */
    public function test_recalibrate_batches_route_executes_successfully(): void
    {
        $response = $this->post(route('salaries.batch.recalibrate'));
        $response->assertSessionHas('success');
    }

    /**
     * اختبار أن إضافة دفعة أجر مستقبلية (مثل 2027) لا تطغى على الأجر المعتمد الساري حالياً في الإعدادات والواجهة
     */
    public function test_future_salary_batch_does_not_override_active_salary_in_settings_and_view(): void
    {
        // 1. إنشاء دفعة سارية حالياً
        DB::table('salary_updates')->insert([
            'title' => 'أجر 2026 الساري حالياً',
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'total_members' => 10,
            'avg_salary' => 5000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. إنشاء دفعة مجدولة مستقبلياً لعام 2027
        DB::table('salary_updates')->insert([
            'title' => 'أجر 2027 المستقبلي المجدول',
            'salary_date' => '2027-01-01',
            'effective_date' => '2027-01-01',
            'total_members' => 10,
            'avg_salary' => 5500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. إعادة معايرة الدفعات
        SalaryUpdateController::recalibrateBatchTimelines();

        // 4. التحقق من أن الأجر الساري في الإعدادات هو أجر 2026 وليس أجر 2027
        $activeTitle = DB::table('settings')->where('key', 'active_salary_title')->value('value');
        $effectiveDate = DB::table('settings')->where('key', 'salary_effective_date')->value('value');

        $this->assertEquals('أجر 2026 الساري حالياً', $activeTitle);
        $this->assertEquals('2026-01-01', $effectiveDate);

        // 5. التحقق من عرض صفحة إدارة الأجور وتمييز الأجر المستقبلي المجدول بوضوح
        $response = $this->get(route('salaries.batch'));
        $response->assertOk();
        $response->assertViewHas('activeSalaryTitle', 'أجر 2026 الساري حالياً');
        $response->assertViewHas('futureBatch');
        $response->assertSee('أجر مستقبلي مجدول');
        $response->assertSee('2027-01-01');
    }

    /**
     * اختبار أن الأجور المستقبلية لا تغيّر basic_salary الحالي للعضو في جدول members
     */
    public function test_future_salary_does_not_overwrite_member_current_basic_salary(): void
    {
        // 1. تسجيل أجر ساري للعضو في 2026
        $salCurrent = $this->member->salaries()->create([
            'basic_salary' => 5000,
            'effective_from' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'reason' => 'أجر 2026',
        ]);

        // 2. تسجيل أجر مستقبلي للعضو في 2027
        $salFuture = $this->member->salaries()->create([
            'basic_salary' => 7000,
            'effective_from' => '2027-01-01',
            'effective_date' => '2027-01-01',
            'reason' => 'أجر 2027 المستقبلي',
        ]);

        // 3. إعادة معايرة فترات العضو
        MemberSalary::recalibrateTimelineForMember($this->member->id);

        // 4. التحقق من أن الأجر الأساسي الحالي للعضو ما زال 5000 وليس 7000
        $this->member->refresh();
        $this->assertEquals(5000, (float) $this->member->basic_salary);

        // 5. التحقق من دقة الدوال الزمنية: في تاريخ 2026 يُرجع 5000 وفي 2027 يُرجع 7000
        $this->assertEquals(5000, $this->member->activeSalaryAsOf('2026-06-01'));
        $this->assertEquals(7000, $this->member->activeSalaryAsOf('2027-02-01'));
    }

    /**
     * اختبار HRM-10: التأكد من أن تعديل دفعة أجور لا يمس سجلات دفعة أخرى تتداخل معها في التواريخ
     */
    public function test_batch_update_does_not_mutate_salaries_of_another_batch_with_overlapping_dates(): void
    {
        // الدفعة الأولى A: تاريخ اعتماد 2024-01-01 وتاريخ سريان 2024-07-01
        $batchAId = DB::table('salary_updates')->insertGetId([
            'title' => 'دفعة أجور أ 2024',
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-07-01',
            'total_members' => 1,
            'avg_salary' => 5000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $salA = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 5000,
            'salary_date' => '2024-01-01',
            'effective_date' => '2024-07-01',
            'effective_from' => '2024-07-01',
            'notes' => 'دفعة أجور أ 2024',
        ]);

        // الدفعة الثانية B: تاريخ اعتماد 2024-07-01 (مطابق لتاريخ سريان الدفعة الأولى القديم)
        $batchBId = DB::table('salary_updates')->insertGetId([
            'title' => 'دفعة أجور ب 2024',
            'salary_date' => '2024-07-01',
            'effective_date' => '2024-07-01',
            'total_members' => 1,
            'avg_salary' => 6000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $salB = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 6000,
            'salary_date' => '2024-07-01',
            'effective_date' => '2024-07-01',
            'effective_from' => '2024-07-01',
            'notes' => 'دفعة أجور ب 2024',
        ]);

        // تحديث الدفعة A لتاريخ جديد
        $response = $this->put(route('salaries.batch.update', $batchAId), [
            'title' => 'دفعة أجور أ المعدلة',
            'salary_date' => '2024-02-01',
            'effective_date' => '2024-08-01',
        ]);

        $response->assertSessionHas('success');

        // التحقق من تحديث أجر الدفعة A
        $salA->refresh();
        $this->assertEquals('2024-02-01', $salA->salary_date->format('Y-m-d'));
        $this->assertEquals('2024-08-01', $salA->effective_date->format('Y-m-d'));

        // التحقق الحاسم: أجر الدفعة B لم يُمس إطلاقاً وظل محافظاً على تاريخ اعتماده الأصلي
        $salB->refresh();
        $this->assertEquals('2024-07-01', $salB->salary_date->format('Y-m-d'));
        $this->assertEquals('2024-07-01', $salB->effective_date->format('Y-m-d'));
        $this->assertEquals('دفعة أجور ب 2024', $salB->notes);
    }

    /**
     * اختبار HRM-10: رفض تحديث دفعة لا تحتوي على تواريخ مرجعية لمنع التحديث غير المقيد
     */
    public function test_batch_update_rejects_batch_with_missing_reference_dates(): void
    {
        $invalidBatchId = DB::table('salary_updates')->insertGetId([
            'title' => 'دفعة بدون تواريخ',
            'salary_date' => null,
            'effective_date' => '',
            'total_members' => 0,
            'avg_salary' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->put(route('salaries.batch.update', $invalidBatchId), [
            'title' => 'محاولة تحديث',
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
        ]);

        $response->assertSessionHasErrors(['error']);
    }

    /**
     * اختبار توثيق القرار الرقابي وتاريخ صدور القرار والسند القانوني لأجور الأثر الرجعي
     */
    public function test_salary_batch_can_store_approval_date_and_decision_number_for_retroactive_updates(): void
    {
        $batchId = DB::table('salary_updates')->insertGetId([
            'title' => 'علاوة دورية 2026',
            'salary_date' => '2025-10-01',
            'effective_date' => '2025-10-01',
            'total_members' => 50,
            'avg_salary' => 8000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->put(route('salaries.batch.update', $batchId), [
            'title' => 'علاوة دورية 2026 بأثر رجعي',
            'salary_date' => '2025-10-01',
            'effective_date' => '2025-10-01',
            'approval_date' => '2026-03-15',
            'decision_number' => 'قرار وزير النقل رقم 123 لسنة 2026',
            'legal_reference' => 'محضر مجلس إدارة الصندوق المعتمد',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('salary_updates', [
            'id' => $batchId,
            'title' => 'علاوة دورية 2026 بأثر رجعي',
            'approval_date' => '2026-03-15',
            'decision_number' => 'قرار وزير النقل رقم 123 لسنة 2026',
            'legal_reference' => 'محضر مجلس إدارة الصندوق المعتمد',
        ]);

        // التحقق من ظهور البيانات في شاشة العرض
        $viewResponse = $this->get(route('salaries.batch'));
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('قرار وزير النقل رقم 123 لسنة 2026');
        $viewResponse->assertSee('أثر رجعي');
    }

    /**
     * اختبار كشف وإعادة ربط أجور الأعضاء غير المربوطة بالأرشيف (Self-Healing / Relink)
     */
    public function test_relink_batch_reconnects_unlinked_member_salaries_and_recalibrates_timeline(): void
    {
        // 1. إنشاء أجور لأعضاء بتاريخ 2019-07-01 بدون دفعة أرشيفية (salary_update_id = null)
        $mSal = MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 3500,
            'salary_date' => '2019-07-01',
            'effective_date' => '2019-07-01',
            'effective_from' => '2019-07-01',
            'salary_update_id' => null,
            'notes' => 'الاجر الوظيفي في 01-07-2019',
        ]);

        // 2. التحقق من ظهور التنبيه الذكي في شاشة batch
        $viewRes = $this->get(route('salaries.batch'));
        $viewRes->assertStatus(200);
        $viewRes->assertSee('تنبيه أمان وتعافي البيانات');
        $viewRes->assertSee('2019-07-01');

        // 3. إرسال طلب إعادة الربط
        $relinkRes = $this->post(route('salaries.batch.relink'), [
            'salary_date' => '2019-07-01',
            'title' => 'الاجر الوظيفي في 01-07-2019',
            'effective_date' => '2019-07-01',
        ]);

        $relinkRes->assertSessionHas('success');

        // 4. التحقق من إنشاء الدفعة في salary_updates
        $this->assertDatabaseHas('salary_updates', [
            'title' => 'الاجر الوظيفي في 01-07-2019',
            'salary_date' => '2019-07-01',
            'effective_date' => '2019-07-01',
            'total_members' => 1,
        ]);

        // 5. التحقق من ربط أجر العضو بالدفعة المنشأة
        $mSal->refresh();
        $this->assertNotNull($mSal->salary_update_id);
    }
}

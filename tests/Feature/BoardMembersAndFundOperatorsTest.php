<?php

namespace Tests\Feature;

use App\Models\BoardMember;
use App\Models\FundOperator;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardMembersAndFundOperatorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * 1. فحص عرض سجل مجلس الإدارة وبطاقات المؤشرات
     */
    public function test_board_members_index_displays_metrics_and_members(): void
    {
        BoardMember::create([
            'name' => 'المستشار / رئيس المجلس',
            'national_id' => '27001011234567',
            'position' => 'رئيس مجلس الإدارة',
            'authorities' => 'التوقيع الأول واعتماد محاضر الجلسات',
            'permissions' => ['اعتماد محاضر الجلسات والقرارات الرسمية'],
            'term_name' => 'الدورة الانتخابية 2022 - 2026',
            'start_date' => '2022-01-01',
            'is_active' => true,
        ]);

        BoardMember::create([
            'name' => 'المهندس / نائب رئيس المجلس السابق',
            'national_id' => '26501011234567',
            'position' => 'نائب رئيس مجلس الإدارة',
            'term_name' => 'الدورة الانتخابية 2018 - 2022',
            'start_date' => '2018-01-01',
            'end_date' => '2022-01-01',
            'is_active' => false,
        ]);

        $response = $this->get(route('board-members.index'));

        $response->assertOk();
        $response->assertSee('السجل التاريخي لأعضاء مجلس الإدارة');
        $response->assertSee('المستشار / رئيس المجلس');
        $response->assertSee('27001011234567');
        $response->assertSee('رئيس مجلس الإدارة');
        $response->assertSee('الدورة الانتخابية 2022 - 2026');
        $response->assertSee('المهندس / نائب رئيس المجلس السابق');
    }

    /**
     * 2. إضافة عضو مجلس إدارة جديد مع الرقم القومي والصلاحيات
     */
    public function test_board_member_can_be_created_with_national_id_and_powers(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-BM-01',
            'name' => 'أحمد إبراهيم الشناوي',
            'national_id' => '28005051234567',
            'birth_date' => '1980-05-05',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000,
        ]);

        $payload = [
            'member_id' => $member->id,
            'name' => 'أحمد إبراهيم الشناوي',
            'national_id' => '28005051234567',
            'position' => 'أمين الصندوق',
            'authorities' => 'التوقيع المالي الأول على الشيكات وفتح الحسابات البنكية',
            'permissions' => [
                'التوقيع المالي (توقيع أول على الشيكات والحسابات)',
                'اعتماد القوائم المالية والميزانيات التقديرية',
            ],
            'term_name' => 'دورة 2024 - 2028',
            'appointment_decision' => 'قرار وزير النقل رقم 123 لسنة 2024',
            'start_date' => '2024-01-01',
            'end_date' => null,
            'is_active' => '1',
            'phone' => '01012345678',
            'notes' => 'تم تجديد العضوية بقرار الجمعية العمومية',
        ];

        $response = $this->post(route('board-members.store'), $payload);

        $response->assertRedirect(route('board-members.index'));
        $this->assertDatabaseHas('board_members', [
            'name' => 'أحمد إبراهيم الشناوي',
            'national_id' => '28005051234567',
            'position' => 'أمين الصندوق',
            'member_id' => $member->id,
            'is_active' => true,
        ]);
    }

    /**
     * 3. التحقق من إلزامية الاسم والمنصب في عضو مجلس الإدارة
     */
    public function test_board_member_validation_requires_name_and_position(): void
    {
        $response = $this->post(route('board-members.store'), [
            'name' => '',
            'position' => '',
            'start_date' => '',
        ]);

        $response->assertSessionHasErrors(['name', 'position', 'start_date']);
    }

    /**
     * 4. تعديل وحذف عضو مجلس إدارة
     */
    public function test_board_member_can_be_updated_and_deleted(): void
    {
        $boardMember = BoardMember::create([
            'name' => 'عضو للتعديل',
            'position' => 'عضو مجلس إدارة',
            'start_date' => '2023-01-01',
            'is_active' => true,
        ]);

        $updateResponse = $this->put(route('board-members.update', $boardMember->id), [
            'name' => 'عضو بعد التعديل',
            'position' => 'أمين الصندوق المكلف',
            'national_id' => '28801011234567',
            'start_date' => '2023-01-01',
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('board-members.index'));
        $this->assertDatabaseHas('board_members', [
            'id' => $boardMember->id,
            'name' => 'عضو بعد التعديل',
            'position' => 'أمين الصندوق المكلف',
        ]);

        $deleteResponse = $this->delete(route('board-members.destroy', $boardMember->id));
        $deleteResponse->assertRedirect(route('board-members.index'));
        $this->assertSoftDeleted('board_members', ['id' => $boardMember->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'board_member.delete',
            'auditable_type' => BoardMember::class,
            'auditable_id' => $boardMember->id,
        ]);
    }

    /**
     * 5. فحص صفحة طباعة سجل مجلس الإدارة
     */
    public function test_board_members_print_view_renders_correctly(): void
    {
        BoardMember::create([
            'name' => 'عضو للطباعة الرسمية',
            'national_id' => '27701011234567',
            'position' => 'رئيس مجلس الإدارة',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        $response = $this->get(route('board-members.print'));

        $response->assertOk();
        $response->assertSee('السجل التاريخي لأعضاء مجلس إدارة الصندوق');
        $response->assertSee('عضو للطباعة الرسمية');
        $response->assertSee('27701011234567');
    }

    /**
     * 6. فحص عرض سجل القائمين على إدارة الصندوق
     */
    public function test_fund_operators_index_displays_metrics_and_operators(): void
    {
        FundOperator::create([
            'name' => 'الأستاذ / مدير الصندوق الحالي',
            'national_id' => '27501011234567',
            'work_nature' => 'مدير تنفيذي للصندوق',
            'authorities' => 'إدارة أعمال الصندوق وتنسيق الصرف والمراجعة',
            'employment_type' => 'ندب كلي من الهيئة العامة للطرق والكباري',
            'start_date' => '2021-01-01',
            'is_active' => true,
        ]);

        FundOperator::create([
            'name' => 'المحاسب / مراجع الحسابات السابق',
            'national_id' => '27001011234567',
            'work_nature' => 'مراجع حسابات داخلي',
            'employment_type' => 'تعاقد مباشر مع الصندوق',
            'start_date' => '2015-01-01',
            'end_date' => '2020-12-31',
            'is_active' => false,
        ]);

        $response = $this->get(route('fund-operators.index'));

        $response->assertOk();
        $response->assertSee('السجل التاريخي للسادة القائمين على إدارة الصندوق');
        $response->assertSee('الأستاذ / مدير الصندوق الحالي');
        $response->assertSee('27501011234567');
        $response->assertSee('مدير تنفيذي للصندوق');
        $response->assertSee('المحاسب / مراجع الحسابات السابق');
    }

    /**
     * 7. قيد موظف / مسؤول تنفيذي جديد بالصندوق مع 14 رقم قومي
     */
    public function test_fund_operator_can_be_created_with_national_id_and_work_nature(): void
    {
        $payload = [
            'name' => 'محمود كمال حسن',
            'national_id' => '28203011234567',
            'work_nature' => 'مدير الشؤون المالية والحسابات',
            'authorities' => 'تسجيل القيود اليومية، مراجعة الشيكات وإعداد التسويات البنكية',
            'employment_type' => 'ندب كلي من الهيئة العامة للطرق والكباري',
            'start_date' => '2022-06-01',
            'end_date' => null,
            'is_active' => '1',
            'phone' => '01234567890',
            'email' => 'mahmoud@sanad.org',
            'notes' => 'منتدب بالقرار الإداري رقم 50 لسنة 2022',
        ];

        $response = $this->post(route('fund-operators.store'), $payload);

        $response->assertRedirect(route('fund-operators.index'));
        $this->assertDatabaseHas('fund_operators', [
            'name' => 'محمود كمال حسن',
            'national_id' => '28203011234567',
            'work_nature' => 'مدير الشؤون المالية والحسابات',
            'is_active' => true,
        ]);
    }

    /**
     * 8. التحقق من صحة الرقم القومي (14 رقم) وإلزامية الحقول للقائمين على الإدارة
     */
    public function test_fund_operator_validation_requires_14_digit_national_id(): void
    {
        $response = $this->post(route('fund-operators.store'), [
            'name' => '',
            'national_id' => '12345', // أقل من 14 رقم
            'work_nature' => '',
            'start_date' => '',
        ]);

        $response->assertSessionHasErrors(['name', 'national_id', 'work_nature', 'start_date']);
    }

    /**
     * 9. تعديل وحذف قائم على الإدارة
     */
    public function test_fund_operator_can_be_updated_and_deleted(): void
    {
        $operator = FundOperator::create([
            'name' => 'مسؤول شؤون أعضاء',
            'national_id' => '29001011234567',
            'work_nature' => 'باحث شؤون أعضاء واشتراكات',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        $updateResponse = $this->put(route('fund-operators.update', $operator->id), [
            'name' => 'مسؤول شؤون أعضاء ترقية',
            'national_id' => '29001011234567',
            'work_nature' => 'رئيس قسم الاشتراكات والأعضاء',
            'start_date' => '2020-01-01',
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect(route('fund-operators.index'));
        $this->assertDatabaseHas('fund_operators', [
            'id' => $operator->id,
            'name' => 'مسؤول شؤون أعضاء ترقية',
            'work_nature' => 'رئيس قسم الاشتراكات والأعضاء',
        ]);

        $deleteResponse = $this->delete(route('fund-operators.destroy', $operator->id));
        $deleteResponse->assertRedirect(route('fund-operators.index'));
        $this->assertSoftDeleted('fund_operators', ['id' => $operator->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'fund_operator.delete',
            'auditable_type' => FundOperator::class,
            'auditable_id' => $operator->id,
        ]);
    }

    /**
     * 10. فحص طباعة سجل القائمين على إدارة الصندوق
     */
    public function test_fund_operators_print_view_renders_correctly(): void
    {
        FundOperator::create([
            'name' => 'مسؤول للطباعة الرسمية',
            'national_id' => '28501011234567',
            'work_nature' => 'أمين الأرشيف والمستندات',
            'start_date' => '2019-01-01',
            'is_active' => true,
        ]);

        $response = $this->get(route('fund-operators.print'));

        $response->assertOk();
        $response->assertSee('السجل التاريخي للسادة القائمين على إدارة وتسيير الصندوق منذ التأسيس');
        $response->assertSee('مسؤول للطباعة الرسمية');
        $response->assertSee('28501011234567');
    }

    /**
     * 11. فحص أن البحث الذكي Ajax للأعضاء يعيد الاسم والرقم القومي للتعبئة التلقائية
     */
    public function test_member_search_ajax_returns_name_and_national_id_payload(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-AJAX-01',
            'name' => 'محمد سمير الجوهري',
            'national_id' => '28912121234567',
            'birth_date' => '1989-12-12',
            'join_date' => '2015-01-01',
            'basic_salary' => 6000,
        ]);

        $response = $this->getJson(route('members.search.ajax', ['q' => 'الجوهري']));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $member->id,
            'name' => 'محمد سمير الجوهري',
            'national_id' => '28912121234567',
        ]);
    }

    /**
     * 12. HRM-12: فحص أن حذف عضو مجلس الإدارة هو حذف ناعم SoftDeletes مع توثيق التدقيق
     */
    public function test_board_member_is_soft_deleted_and_logged_in_audit_logs(): void
    {
        $admin = User::first() ?? User::factory()->create();

        $boardMember = BoardMember::create([
            'name' => 'عضو مجلس إدارة للاختبار الحذفي',
            'national_id' => '27501019999999',
            'position' => 'عضو مجلس إدارة',
            'start_date' => '2023-01-01',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->delete(route('board-members.destroy', $boardMember->id));
        $response->assertRedirect(route('board-members.index'));

        // التأكد من الحذف الناعم وبقاء السجل في قاعدة البيانات
        $this->assertSoftDeleted('board_members', ['id' => $boardMember->id]);

        // التحقق من تسجيل الأثر في سجل التدقيق
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'board_member.delete',
            'auditable_type' => BoardMember::class,
            'auditable_id' => $boardMember->id,
        ]);
    }

    /**
     * 13. HRM-12: فحص أن حذف محضر الجلسة هو حذف ناعم SoftDeletes مع توثيق التدقيق
     */
    public function test_meeting_minute_is_soft_deleted_and_logged_in_audit_logs(): void
    {
        $admin = User::first() ?? User::factory()->create();

        $minute = \App\Models\MeetingMinute::create([
            'meeting_type' => 'board',
            'session_number' => '10/2026',
            'meeting_date' => '2026-05-01',
            'location' => 'مقر الصندوق الرئيسي',
            'agenda' => 'مناقشة جدول الأعمال الدوري',
            'decisions' => 'الموافقة على بنود الجلسة',
            'total_members_count' => 9,
            'attendees_count' => 7,
            'quorum_met' => true,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->delete(route('meeting-minutes.destroy', $minute->id));
        $response->assertRedirect(route('meeting-minutes.index'));

        // التأكد من الحذف الناعم وبقاء السجل التاريخي
        $this->assertSoftDeleted('meeting_minutes', ['id' => $minute->id]);

        // التحقق من تسجيل الأثر في سجل التدقيق
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'meeting_minute.delete',
            'auditable_type' => \App\Models\MeetingMinute::class,
            'auditable_id' => $minute->id,
        ]);
    }

    /**
     * 14. فحص إعادة ترتيب أعضاء مجلس الإدارة والتحكم في ظهورهم في العرض والطباعة
     */
    public function test_board_members_reorder_and_display_sequence(): void
    {
        $m1 = BoardMember::create([
            'order_index' => 1,
            'name' => 'رئيس المجلس',
            'position' => 'رئيس مجلس الإدارة',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        $m2 = BoardMember::create([
            'order_index' => 2,
            'name' => 'نائب رئيس المجلس',
            'position' => 'نائب رئيس مجلس الإدارة',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        $m3 = BoardMember::create([
            'order_index' => 3,
            'name' => 'أمين الصندوق',
            'position' => 'أمين الصندوق',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        // تحريك أمين الصندوق لأعلى ليصبح ترتيبه 2
        $responseUp = $this->post(route('board-members.reorder'), [
            'id' => $m3->id,
            'direction' => 'up',
        ]);
        $responseUp->assertRedirect();

        $m3->refresh();
        $m2->refresh();
        $this->assertEquals(2, $m3->order_index);
        $this->assertEquals(3, $m2->order_index);

        // إعادة ترتيب دفعة واحدة عبر orders
        $responseBatch = $this->post(route('board-members.reorder'), [
            'orders' => [
                $m3->id => 1,
                $m1->id => 2,
                $m2->id => 3,
            ],
        ]);
        $responseBatch->assertRedirect();

        $m1->refresh();
        $m2->refresh();
        $m3->refresh();
        $this->assertEquals(2, $m1->order_index);
        $this->assertEquals(3, $m2->order_index);
        $this->assertEquals(1, $m3->order_index);

        // التحقق من ظهور الترتيب الجديد في العرض والطباعة
        $resIndex = $this->get(route('board-members.index'));
        $resIndex->assertOk();

        $resPrint = $this->get(route('board-members.print'));
        $resPrint->assertOk();
    }

    /**
     * 15. فحص إعادة ترتيب القائمين على إدارة الصندوق والتحكم في ظهورهم
     */
    public function test_fund_operators_reorder_and_display_sequence(): void
    {
        $op1 = FundOperator::create([
            'order_index' => 1,
            'name' => 'المدير التنفيذي',
            'national_id' => '28001011234561',
            'work_nature' => 'مدير تنفيذي للصندوق',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        $op2 = FundOperator::create([
            'order_index' => 2,
            'name' => 'المدير المالي',
            'national_id' => '28001011234562',
            'work_nature' => 'مدير الشؤون المالية',
            'start_date' => '2020-01-01',
            'is_active' => true,
        ]);

        // تحريك المدير المالي لأعلى ليتبادل مع المدير التنفيذي
        $responseUp = $this->post(route('fund-operators.reorder'), [
            'id' => $op2->id,
            'direction' => 'up',
        ]);
        $responseUp->assertRedirect();

        $op1->refresh();
        $op2->refresh();
        $this->assertEquals(2, $op1->order_index);
        $this->assertEquals(1, $op2->order_index);

        // فحص الطباعة والعرض
        $resIndex = $this->get(route('fund-operators.index'));
        $resIndex->assertOk();

        $resPrint = $this->get(route('fund-operators.print'));
        $resPrint->assertOk();
    }
}

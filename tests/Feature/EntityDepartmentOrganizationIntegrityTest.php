<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Entity;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntityDepartmentOrganizationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($user);
    }

    public function test_entity_has_type_internal_or_external_and_department_belongs_to_entity(): void
    {
        $internalEntity = Entity::create([
            'name' => 'الادارة العامة',
            'type' => 'internal',
        ]);

        $externalEntity = Entity::create([
            'name' => 'وزارة النقل',
            'type' => 'external',
        ]);

        $dept1 = Department::create([
            'name' => 'الشئون المالية',
            'entity_id' => $internalEntity->id,
        ]);

        $dept2 = Department::create([
            'name' => 'ديوان عام الوزارة',
            'entity_id' => $externalEntity->id,
        ]);

        $this->assertTrue($internalEntity->isInternal());
        $this->assertFalse($internalEntity->isExternal());
        $this->assertTrue($externalEntity->isExternal());
        $this->assertFalse($externalEntity->isInternal());

        $this->assertEquals(1, $internalEntity->departments()->count());
        $this->assertEquals($internalEntity->id, $dept1->entity->id);

        $this->assertEquals(1, Entity::internal()->count());
        $this->assertEquals(1, Entity::external()->count());
    }

    public function test_deputation_and_secondment_restricted_to_external_entities(): void
    {
        $internalEntity = Entity::create([
            'name' => 'الطرق السريعة',
            'type' => 'internal',
        ]);

        $externalEntity = Entity::create([
            'name' => 'الهيئة القومية لمترو الانفاق',
            'type' => 'external',
        ]);

        $externalDept = Department::create([
            'name' => 'إدارة التشغيل بالمترو',
            'entity_id' => $externalEntity->id,
        ]);

        $member = Member::create([
            'employee_id' => 'EMP-1001',
            'name' => 'محمود أحمد شاكر',
            'national_id' => '29001011234567',
            'birth_date' => '1990-01-01',
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-01-01',
            'basic_salary' => 8000,
            'is_seconded' => false,
        ]);

        // 1. محاولة انتداب أو إعارة لجهة داخلية -> يجب أن تفشل مع رسالة خطأ
        $responseFail = $this->from(route('members.statement', $member->id))
            ->post(route('members.career_movements.store', $member->id), [
                'movement_type' => 'deputation',
                'start_date' => '2026-05-01',
                'to_entity_id' => $internalEntity->id,
            ]);

        $responseFail->assertSessionHasErrors('to_entity_id');
        $member->refresh();
        $this->assertFalse($member->is_seconded);

        // 2. انتداب أو إعارة لجهة خارجية -> يجب أن تنجح وتطبق الحصة الكاملة وتحدث بيانات العضو
        $responseSuccess = $this->post(route('members.career_movements.store', $member->id), [
            'movement_type' => 'deputation',
            'start_date' => '2026-05-01',
            'to_entity_id' => $externalEntity->id,
            'to_department_id' => $externalDept->id,
            'notes' => 'قرار ندب لجهة خارجية',
        ]);

        $responseSuccess->assertRedirect();
        $member->refresh();
        $this->assertTrue($member->is_seconded);
        $this->assertEquals($externalEntity->id, $member->entity_id);
        $this->assertEquals($externalEntity->name, $member->organization);
        $this->assertEquals($externalDept->id, $member->department_id);
        $this->assertEquals($externalDept->name, $member->department);
    }

    public function test_transfer_restricted_to_internal_entities(): void
    {
        $internalEntity = Entity::create([
            'name' => 'مناطق',
            'type' => 'internal',
        ]);

        $internalDept = Department::create([
            'name' => 'المنطقة المركزية',
            'entity_id' => $internalEntity->id,
        ]);

        $externalEntity = Entity::create([
            'name' => 'وزارة الموارد المائية',
            'type' => 'external',
        ]);

        $member = Member::create([
            'employee_id' => 'EMP-1002',
            'name' => 'سامح خليل إبراهيم',
            'national_id' => '28801011234567',
            'birth_date' => '1988-01-01',
            'hiring_date' => '2012-01-01',
            'join_date' => '2012-01-01',
            'basic_salary' => 9000,
            'is_seconded' => false,
        ]);

        // 1. محاولة نقل داخلي لجهة خارجية -> يجب أن تفشل
        $responseFail = $this->from(route('members.statement', $member->id))
            ->post(route('members.career_movements.store', $member->id), [
                'movement_type' => 'transfer',
                'start_date' => '2026-06-01',
                'to_entity_id' => $externalEntity->id,
            ]);

        $responseFail->assertSessionHasErrors('to_entity_id');

        // 2. نقل داخلي لجهة داخلية -> يجب أن تنجح
        $responseSuccess = $this->post(route('members.career_movements.store', $member->id), [
            'movement_type' => 'transfer',
            'start_date' => '2026-06-01',
            'to_entity_id' => $internalEntity->id,
            'to_department_id' => $internalDept->id,
        ]);

        $responseSuccess->assertRedirect();
        $member->refresh();
        $this->assertFalse($member->is_seconded);
        $this->assertEquals($internalEntity->id, $member->entity_id);
        $this->assertEquals($internalDept->id, $member->department_id);
    }

    public function test_department_must_belong_to_the_selected_entity_on_career_movement(): void
    {
        $entity1 = Entity::create(['name' => 'الادارة العامة', 'type' => 'internal']);
        $entity2 = Entity::create(['name' => 'مناطق', 'type' => 'internal']);

        $dept1 = Department::create(['name' => 'الشئون المالية', 'entity_id' => $entity1->id]);
        $dept2 = Department::create(['name' => 'أسوان', 'entity_id' => $entity2->id]);

        $member = Member::create([
            'employee_id' => 'EMP-1003',
            'name' => 'أيمن عبد العزيز',
            'national_id' => '28501011234567',
            'birth_date' => '1985-01-01',
            'hiring_date' => '2010-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 9500,
        ]);

        // اختيار جهة entity1 مع إدارة تتبع entity2 -> يجب أن يرفض الطلب
        $responseFail = $this->from(route('members.statement', $member->id))
            ->post(route('members.career_movements.store', $member->id), [
                'movement_type' => 'transfer',
                'start_date' => '2026-07-01',
                'to_entity_id' => $entity1->id,
                'to_department_id' => $dept2->id, // تتبع entity2 وليس entity1
            ]);

        $responseFail->assertSessionHasErrors('to_department_id');
    }

    public function test_member_statement_page_renders_tabbed_interface_correctly(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-1004',
            'name' => 'عمر فاروق حسن',
            'national_id' => '28201011234567',
            'birth_date' => '1982-01-01',
            'hiring_date' => '2008-01-01',
            'join_date' => '2008-01-01',
            'basic_salary' => 11000,
        ]);

        $response = $this->get(route('members.statement', $member->id));

        $response->assertOk();
        // التحقق من وجود التبويبات الـ 7 المنظمة
        $response->assertSee('id="tab-summary"', false);
        $response->assertSee('id="tab-matrix"', false);
        $response->assertSee('id="tab-subscriptions"', false);
        $response->assertSee('id="tab-career"', false);
        $response->assertSee('id="tab-leaves"', false);
        $response->assertSee('id="tab-loans"', false);
        $response->assertSee('id="tab-salaries"', false);
        // التحقق من عناصر الربط الهرمي
        $response->assertSee('career_from_entity');
        $response->assertSee('career_to_entity');
        $response->assertSee('career_from_dept');
        $response->assertSee('career_to_dept');
    }

    public function test_organization_settings_can_create_entity_with_type_and_department_with_entity_id(): void
    {
        // 1. إضافة جهة خارجية من الإعدادات
        $res1 = $this->post(route('organization.store'), [
            'type' => 'entity',
            'name' => 'وزارة التخطيط والتنمية الاقتصادية',
            'entity_type' => 'external',
        ]);
        $res1->assertRedirect();
        $this->assertDatabaseHas('entities', [
            'name' => 'وزارة التخطيط والتنمية الاقتصادية',
            'type' => 'external',
        ]);

        $entity = Entity::where('name', 'وزارة التخطيط والتنمية الاقتصادية')->first();

        // 2. إضافة إدارة تابعة لتلك الجهة
        $res2 = $this->post(route('organization.store'), [
            'type' => 'department',
            'name' => 'قطاع التنمية البشرية',
            'entity_id' => $entity->id,
        ]);
        $res2->assertRedirect();
        $this->assertDatabaseHas('departments', [
            'name' => 'قطاع التنمية البشرية',
            'entity_id' => $entity->id,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Department;
use App\Models\Entity;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\Role;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsNotesEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Entity $entity;
    protected Department $department;
    protected Member $member;
    protected SubscriptionDetail $baseDetail;
    protected SubscriptionDetail $varDetail;
    protected Account $bankAccount;
    protected Account $revenueAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']);
        $this->user = User::factory()->create();
        $this->user->roles()->attach($role->id);

        $this->bankAccount = Account::create([
            'code' => '1101',
            'name' => 'حساب البنك الجاري',
            'type' => 'asset',
            'nature' => 'debit',
            'is_active' => true,
        ]);

        $this->revenueAccount = Account::create([
            'code' => '4101',
            'name' => 'حساب إيرادات الاشتراكات',
            'type' => 'revenue',
            'nature' => 'credit',
            'is_active' => true,
        ]);

        $this->entity = Entity::create(['name' => 'الهيئة العامة للطرق والكباري']);
        $this->department = Department::create([
            'entity_id' => $this->entity->id,
            'name' => 'الإدارة المركزية للتنفيذ',
        ]);

        $this->member = Member::create([
            'name' => 'عضو اختبار تجريبي',
            'code' => 'TEST-001',
            'national_id' => '29001011234567',
            'employee_id' => 'EMP-001',
            'entity_id' => $this->entity->id,
            'department_id' => $this->department->id,
            'department' => $this->department->name,
            'basic_salary' => 5000.00,
        ]);

        $fixedType = SubscriptionType::create(['name' => 'اشتراكات ثابتة']);
        $varType = SubscriptionType::create(['name' => 'اشتراكات متغيرة']);

        $this->baseDetail = SubscriptionDetail::create([
            'subscription_type_id' => $fixedType->id,
            'name' => 'المرتب الأساسي',
        ]);

        $this->varDetail = SubscriptionDetail::create([
            'subscription_type_id' => $varType->id,
            'name' => 'حوافز',
        ]);
    }

    /**
     * اختبار الملاحظة 8: إمكانية عكس قيد بنود اشتراكات شهر محدد لعضو (عكس الكل أو بنود محددة)
     */
    public function test_reverse_member_month_subscriptions_all_items(): void
    {
        $creator = User::factory()->create();

        // إنشاء اشتراكين مسددين في نفس الشهر (أساسي + حوافز)
        $sub1 = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $this->baseDetail->subscription_type_id,
            'subscription_detail_id' => $this->baseDetail->id,
            'month' => 5,
            'year' => 2026,
            'deduction_date' => '2026-05-01',
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.00,
            'subscription_amount' => 500.00,
            'is_paid' => true,
            'paid_at' => '2026-05-05',
            'created_by' => $creator->id,
            'approved_by' => $creator->id,
        ]);

        $sub2 = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $this->varDetail->subscription_type_id,
            'subscription_detail_id' => $this->varDetail->id,
            'month' => 5,
            'year' => 2026,
            'deduction_date' => '2026-05-01',
            'basic_salary' => 5000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 250.00,
            'is_paid' => true,
            'paid_at' => '2026-05-05',
            'created_by' => $creator->id,
            'approved_by' => $creator->id,
        ]);

        // عكس قيد كافة بنود الشهر دفعة واحدة
        $response = $this->actingAs($this->user)->post(route('subscriptions.reverse_member_month', $this->member->id), [
            'month' => 5,
            'year' => 2026,
        ]);

        $response->assertRedirect();
        $this->assertFalse((bool) $sub1->fresh()->is_paid);
        $this->assertFalse((bool) $sub2->fresh()->is_paid);
    }

    /**
     * اختبار الملاحظة 8: عكس قيد بند واحد محدد دون المساس بالبند الآخر
     */
    public function test_reverse_member_month_subscriptions_selected_single_item(): void
    {
        $creator = User::factory()->create();

        $sub1 = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $this->baseDetail->subscription_type_id,
            'subscription_detail_id' => $this->baseDetail->id,
            'month' => 6,
            'year' => 2026,
            'deduction_date' => '2026-06-01',
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.00,
            'subscription_amount' => 500.00,
            'is_paid' => true,
            'paid_at' => '2026-06-05',
            'created_by' => $creator->id,
            'approved_by' => $creator->id,
        ]);

        $sub2 = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $this->varDetail->subscription_type_id,
            'subscription_detail_id' => $this->varDetail->id,
            'month' => 6,
            'year' => 2026,
            'deduction_date' => '2026-06-01',
            'basic_salary' => 5000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 250.00,
            'is_paid' => true,
            'paid_at' => '2026-06-05',
            'created_by' => $creator->id,
            'approved_by' => $creator->id,
        ]);

        // عكس قيد البند الثاني فقط (حوافز) عبر تمرير subscription_ids
        $response = $this->actingAs($this->user)->post(route('subscriptions.reverse_member_month', $this->member->id), [
            'month' => 6,
            'year' => 2026,
            'subscription_ids' => [$sub2->id],
        ]);

        $response->assertRedirect();
        $this->assertTrue((bool) $sub1->fresh()->is_paid); // يظل مسدداً
        $this->assertFalse((bool) $sub2->fresh()->is_paid); // تم إلغاء سداده وعكس قيده
    }

    /**
     * اختبار الملاحظة 3: تصفية الاشتراكات بنطاق فترة وجهات متعددة
     */
    public function test_subscriptions_index_range_and_multi_entity_filter(): void
    {
        $response = $this->actingAs($this->user)->get(route('subscriptions.index', [
            'period_type' => 'range',
            'from_month' => 1,
            'from_year' => 2026,
            'to_month' => 10,
            'to_year' => 2026,
            'entity_ids' => [$this->entity->id],
        ]));

        $response->assertOk();
        $response->assertSee('فترة مخصصة');
        $response->assertSee('جهة مختارة');
    }

    /**
     * اختبار الملاحظة 4: شاشة تحصيل استقطاعات الإدارة تبدأ بوضع العرض الآمن المحمي
     */
    public function test_department_batch_view_mode_protection(): void
    {
        $response = $this->actingAs($this->user)->get(route('subscriptions.department_batch', [
            'department_id' => $this->department->id,
            'year' => 2026,
            'month' => 10,
        ]));

        $response->assertOk();
        $response->assertSee('وضع العرض الآمن (محمي)');
        $response->assertSee('تفعيل التعديلات');
        $response->assertSee('btnEnableBatchEdit');
    }

    /**
     * اختبار الملاحظة 5: شاشة مصفوفة المطابقة تعمل بكفاءة وسرعة
     */
    public function test_payroll_reconciliation_matrix_loads_fast(): void
    {
        $response = $this->actingAs($this->user)->get(route('payroll_reconciliation.matrix', [
            'month' => 10,
            'year' => 2026,
            'load_matrix' => 1,
        ]));

        $response->assertOk();
        $response->assertSee('مصفوفة استحقاقات وفروق المرتبات الشهرية');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Department;
use App\Models\Entity;
use App\Models\Member;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlySubscription;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterSubscriptionCollectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Entity $entity;
    protected Department $department;
    protected Member $member;
    protected SubscriptionDetail $detail1;
    protected Account $cashAccount;
    protected Account $revenueAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']);
        $this->user = User::factory()->create();
        $this->user->roles()->attach($role->id);

        $this->cashAccount = Account::create([
            'code' => '1102',
            'name' => 'خزينة الصندوق الرئيسية',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $this->revenueAccount = Account::create([
            'code' => '4101',
            'name' => 'إيرادات اشتراكات الأعضاء',
            'type' => 'revenue',
            'is_active' => true,
        ]);

        PaymentMethod::updateOrCreate(
            ['code' => 'cash'],
            ['name' => 'نقداً بالخزينة', 'account_id' => $this->cashAccount->id, 'is_active' => true]
        );

        $this->entity = Entity::create(['name' => 'منطقة الإسكندرية', 'type' => 'internal']);
        $this->department = Department::create(['name' => 'إدارة الصيانة', 'entity_id' => $this->entity->id]);

        $typeFixed = SubscriptionType::create(['name' => 'الاشتراكات الثابتة']);
        $this->detail1 = SubscriptionDetail::create(['subscription_type_id' => $typeFixed->id, 'name' => 'المرتب الاساسي']);

        $this->member = Member::create([
            'code' => '8001',
            'name' => 'جمال عبد الرحمن علي',
            'national_id' => '27801010101011',
            'department_id' => $this->department->id,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.0,
            'birth_date' => '1978-01-01',
            'join_date' => '2000-01-01',
        ]);
    }

    public function test_counter_collection_view_renders_successfully(): void
    {
        $this->actingAs($this->user);

        // 1. بدون عضو محدد
        $response = $this->get(route('subscriptions.counter_collection'));
        $response->assertOk();
        $response->assertSee('شباك توريد الخزينة المباشر');

        // 2. مع اختيار عضو محدد
        $responseMember = $this->get(route('subscriptions.counter_collection', ['member_id' => $this->member->id]));
        $responseMember->assertOk();
        $responseMember->assertSee('جمال عبد الرحمن علي');
        $responseMember->assertSee('8001');
    }

    public function test_post_counter_payment_for_subscriptions_creates_receipt_voucher_and_gl_entry(): void
    {
        $this->actingAs($this->user);

        $sub1 = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'year' => 2026,
            'month' => 8,
            'subscription_type_id' => $this->detail1->subscription_type_id,
            'subscription_detail_id' => $this->detail1->id,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.0,
            'subscription_amount' => 500.00,
            'is_paid' => false,
            'created_by' => $this->user->id,
        ]);

        $sub2 = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'year' => 2026,
            'month' => 9,
            'subscription_type_id' => $this->detail1->subscription_type_id,
            'subscription_detail_id' => $this->detail1->id,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.0,
            'subscription_amount' => 500.00,
            'is_paid' => false,
            'created_by' => $this->user->id,
        ]);

        $payload = [
            'member_id' => $this->member->id,
            'payment_method' => 'cash',
            'pay_date' => '2026-10-01',
            'subscription_ids' => [$sub1->id, $sub2->id],
            'receipt_reference' => 'إيصال نقدية 994',
        ];

        $response = $this->post(route('subscriptions.counter_collection.pay'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('print_voucher_id');

        // سند القبض الفردي للعضو
        $voucher = Voucher::where('type', 'receipt')
            ->where('member_id', $this->member->id)
            ->where('amount', 1000.00)
            ->first();
        $this->assertNotNull($voucher);

        // القيد المحاسبي المتوازن
        $entry = $voucher->journalEntry;
        $this->assertNotNull($entry);
        $this->assertSame('posted', $entry->status);
        $this->assertEqualsWithDelta(1000.00, (float)$entry->total_debit, 0.001);
        $this->assertEqualsWithDelta(1000.00, (float)$entry->total_credit, 0.001);

        // تحديث الاشتراكات لمسددة
        $this->assertDatabaseHas('monthly_subscriptions', [
            'id' => $sub1->id,
            'is_paid' => true,
            'voucher_id' => $voucher->id,
        ]);
        $this->assertDatabaseHas('monthly_subscriptions', [
            'id' => $sub2->id,
            'is_paid' => true,
            'voucher_id' => $voucher->id,
        ]);
    }

    public function test_post_counter_payment_for_unpaid_leave_updates_balances_and_records_payment(): void
    {
        $this->actingAs($this->user);

        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'REQ-LV-009',
            'leave_type' => 'special_unpaid',
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'months_count' => 6,
            'basic_salary' => 5000.00,
            'contribution_percentage' => 10.0,
            'monthly_subscription_amount' => 500.00,
            'base_amount' => 3000.00,
            'total_required_amount' => 3000.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 3000.00,
            'payment_status' => 'unpaid',
            'created_by' => $this->user->id,
        ]);

        $payload = [
            'member_id' => $this->member->id,
            'payment_method' => 'cash',
            'pay_date' => '2026-07-01',
            'unpaid_leave_id' => $leave->id,
            'leave_payment_amount' => 1500.00, // سداد نصف القيمة
            'receipt_reference' => 'إيصال نقدية 995',
        ];

        $response = $this->post(route('subscriptions.counter_collection.pay'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $leave->refresh();
        $this->assertEquals(1500.00, (float)$leave->paid_amount);
        $this->assertEquals(1500.00, (float)$leave->remaining_amount);
        $this->assertSame('partially_paid', $leave->payment_status);

        $this->assertDatabaseHas('member_unpaid_leave_payments', [
            'member_unpaid_leave_id' => $leave->id,
            'amount' => 1500.00,
            'payment_method' => 'cash',
        ]);
    }
}

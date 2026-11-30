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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentSubscriptionBatchTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Entity $entity;
    protected Department $department;
    protected Member $member1;
    protected Member $member2;
    protected SubscriptionDetail $detail1;
    protected SubscriptionDetail $detail2;
    protected SubscriptionDetail $detail5;
    protected SubscriptionDetail $detail6;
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
            'is_active' => true,
        ]);

        $this->revenueAccount = Account::create([
            'code' => '4101',
            'name' => 'إيرادات اشتراكات الأعضاء',
            'type' => 'revenue',
            'is_active' => true,
        ]);

        PaymentMethod::updateOrCreate(
            ['code' => 'cheque'],
            ['name' => 'شيك مصرفي', 'account_id' => $this->bankAccount->id, 'is_active' => true]
        );

        $this->entity = Entity::create([
            'name' => 'منطقة الإسكندرية',
            'type' => 'internal',
        ]);

        $this->department = Department::create([
            'name' => 'إدارة صيانة الكباري',
            'entity_id' => $this->entity->id,
        ]);

        $typeFixed = SubscriptionType::create(['name' => 'الاشتراكات الثابتة']);
        $typeVar = SubscriptionType::create(['name' => 'الاشتراكات المتغيرة']);

        $this->detail1 = SubscriptionDetail::create(['subscription_type_id' => $typeFixed->id, 'name' => 'المرتب الاساسي']);
        $this->detail2 = SubscriptionDetail::create(['subscription_type_id' => $typeFixed->id, 'name' => 'اشتراك جديد']);
        $this->detail5 = SubscriptionDetail::create(['subscription_type_id' => $typeVar->id, 'name' => 'المرتب المتغير']);
        $this->detail6 = SubscriptionDetail::create(['subscription_type_id' => $typeVar->id, 'name' => 'الحوافز']);

        $this->member1 = Member::create([
            'code' => '9001',
            'name' => 'أحمد محمود حسن',
            'national_id' => '28001010101011',
            'department_id' => $this->department->id,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.0,
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
        ]);

        $this->member2 = Member::create([
            'code' => '9002',
            'name' => 'محمود علي إبراهيم',
            'national_id' => '28502020202022',
            'department_id' => $this->department->id,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 10.0,
            'birth_date' => '1985-02-02',
            'join_date' => '2010-01-01',
        ]);
    }

    public function test_department_batch_view_renders_successfully(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('subscriptions.department_batch', [
            'entity_id' => $this->entity->id,
            'department_id' => $this->department->id,
            'year' => 2026,
            'month' => 10,
        ]));

        $response->assertOk();
        $response->assertSee('حافظة الاستقطاعات الشهرية للجهات والإدارات');
        $response->assertSee('إدارة صيانة الكباري');
        $response->assertSee('أحمد محمود حسن');
        $response->assertSee('محمود علي إبراهيم');
        $response->assertSee('9001');
        $response->assertSee('9002');
    }

    public function test_save_department_batch_draft_successfully(): void
    {
        $this->actingAs($this->user);

        $payload = [
            'department_id' => $this->department->id,
            'year' => 2026,
            'month' => 10,
            'members' => [
                $this->member1->id => [
                    'items' => [
                        $this->detail1->id => 500.00,
                        $this->detail5->id => 150.00,
                        $this->detail6->id => 50.00,
                    ],
                ],
                $this->member2->id => [
                    'items' => [
                        $this->detail1->id => 600.00,
                        $this->detail5->id => 200.00,
                    ],
                ],
            ],
        ];

        $response = $this->post(route('subscriptions.department_batch.save'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member1->id,
            'year' => 2026,
            'month' => 10,
            'subscription_detail_id' => $this->detail1->id,
            'subscription_amount' => 500.00,
            'is_paid' => false,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member2->id,
            'year' => 2026,
            'month' => 10,
            'subscription_detail_id' => $this->detail5->id,
            'subscription_amount' => 200.00,
            'is_paid' => false,
        ]);
    }

    public function test_post_department_batch_payment_creates_voucher_and_balanced_gl_entry(): void
    {
        $this->actingAs($this->user);

        MonthlySubscription::create([
            'member_id' => $this->member1->id,
            'year' => 2026,
            'month' => 10,
            'subscription_type_id' => $this->detail1->subscription_type_id,
            'subscription_detail_id' => $this->detail1->id,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.0,
            'subscription_amount' => 500.00,
            'is_paid' => false,
            'created_by' => $this->user->id,
        ]);

        MonthlySubscription::create([
            'member_id' => $this->member2->id,
            'year' => 2026,
            'month' => 10,
            'subscription_type_id' => $this->detail1->subscription_type_id,
            'subscription_detail_id' => $this->detail1->id,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 10.0,
            'subscription_amount' => 600.00,
            'is_paid' => false,
            'created_by' => $this->user->id,
        ]);

        $payload = [
            'department_id' => $this->department->id,
            'year' => 2026,
            'month' => 10,
            'payment_method' => 'cheque',
            'pay_date' => '2026-10-15',
            'remittance_reference' => 'شيك رقم 123456',
            'remitted_amount' => 1100.00,
        ];

        $response = $this->post(route('subscriptions.department_batch.post_payment'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $voucher = Voucher::where('type', 'receipt')
            ->where('amount', 1100.00)
            ->first();
        $this->assertNotNull($voucher);
        $this->assertNotNull($voucher->journal_entry_id);

        $entry = $voucher->journalEntry;
        $this->assertNotNull($entry);
        $this->assertSame('posted', $entry->status);
        $this->assertEqualsWithDelta(1100.00, (float)$entry->total_debit, 0.001);
        $this->assertEqualsWithDelta(1100.00, (float)$entry->total_credit, 0.001);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member1->id,
            'year' => 2026,
            'month' => 10,
            'is_paid' => true,
            'voucher_id' => $voucher->id,
            'journal_entry_id' => $entry->id,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member2->id,
            'year' => 2026,
            'month' => 10,
            'is_paid' => true,
            'voucher_id' => $voucher->id,
            'journal_entry_id' => $entry->id,
        ]);
    }

    public function test_unpaid_leave_member_is_protected_from_periodic_deductions(): void
    {
        $this->actingAs($this->user);

        MemberUnpaidLeave::create([
            'member_id' => $this->member1->id,
            'request_number' => 'REQ-LV-001',
            'leave_type' => 'special_unpaid',
            'start_date' => '2026-08-01',
            'end_date' => '2026-11-30',
            'months_count' => 4,
            'basic_salary' => 5000.00,
            'contribution_percentage' => 10.0,
            'monthly_subscription_amount' => 500.00,
            'base_amount' => 2000.00,
            'total_required_amount' => 2000.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 2000.00,
            'payment_status' => 'unpaid',
            'created_by' => $this->user->id,
        ]);

        $payload = [
            'department_id' => $this->department->id,
            'year' => 2026,
            'month' => 10,
            'members' => [
                $this->member1->id => [
                    'items' => [
                        $this->detail1->id => 500.00,
                    ],
                ],
                $this->member2->id => [
                    'items' => [
                        $this->detail1->id => 600.00,
                    ],
                ],
            ],
        ];

        $this->post(route('subscriptions.department_batch.save'), $payload);

        $this->assertDatabaseMissing('monthly_subscriptions', [
            'member_id' => $this->member1->id,
            'year' => 2026,
            'month' => 10,
            'subscription_detail_id' => $this->detail1->id,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member2->id,
            'year' => 2026,
            'month' => 10,
            'subscription_detail_id' => $this->detail1->id,
            'subscription_amount' => 600.00,
        ]);
    }

    public function test_export_department_batch_template(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('subscriptions.department_batch.export_template', [
            'department_id' => $this->department->id,
            'year' => 2026,
            'month' => 10,
        ]));

        $response->assertOk();
        $this->assertTrue($response->headers->contains('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));
    }

    public function test_multi_entity_batch_view_and_export(): void
    {
        $this->actingAs($this->user);

        $entity2 = Entity::create(['name' => 'منطقة القناة', 'code' => 'ENT-02']);
        $dept2 = Department::create(['name' => 'إدارة الإسماعيلية', 'code' => 'DEPT-02', 'entity_id' => $entity2->id]);
        $member3 = Member::create([
            'code' => '9003',
            'name' => 'عضو القناة الجديد',
            'national_id' => '29003030303033',
            'entity_id' => $entity2->id,
            'department_id' => $dept2->id,
            'basic_salary' => 8000.00,
            'deduction_percentage' => 10.0,
            'birth_date' => '1990-03-03',
            'join_date' => '2015-01-01',
        ]);

        // اختبار العرض المجمع لعدة جهات
        $response = $this->get(route('subscriptions.department_batch', [
            'entity_ids' => [$this->entity->id, $entity2->id],
            'year' => 2026,
            'month' => 10,
        ]));

        $response->assertOk();
        $response->assertSee($this->member1->name);
        $response->assertSee($member3->name);
        $response->assertSee('منطقة الإسكندرية');
        $response->assertSee('منطقة القناة');

        // اختبار تصدير القالب المجمع لعدة جهات
        $exportResponse = $this->get(route('subscriptions.department_batch.export_template', [
            'entity_ids' => [$this->entity->id, $entity2->id],
            'year' => 2026,
            'month' => 10,
        ]));

        $exportResponse->assertOk();
        $this->assertTrue($exportResponse->headers->contains('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));
    }
}

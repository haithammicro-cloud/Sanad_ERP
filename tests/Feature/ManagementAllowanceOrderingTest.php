<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\BoardMember;
use App\Models\FinancialPeriod;
use App\Models\FundOperator;
use App\Models\ManagementAllowance;
use App\Models\ManagementAllowanceAssignment;
use App\Models\ManagementAllowanceBatch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementAllowanceOrderingTest extends TestCase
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

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5201'], ['name' => 'المصروفات الإدارية والعمومية', 'type' => 'expense', 'is_active' => true]);
    }

    public function test_storing_and_reordering_assignments_controls_generated_batch_order(): void
    {
        $allowance = ManagementAllowance::create([
            'code' => 'MGT-SAL-01',
            'name' => 'مرتبات العاملين',
            'amount' => 3000.00,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $op1 = FundOperator::create([
            'name' => 'أحمد علي',
            'national_id' => '29001010100001',
            'work_nature' => 'أخصائي شؤون مالية',
            'employment_type' => 'full_time',
            'start_date' => '2025-01-01',
            'order_index' => 3,
        ]);
        $op2 = FundOperator::create([
            'name' => 'ولاء مصطفى',
            'national_id' => '29001010100002',
            'work_nature' => 'المدير التنفيذي',
            'employment_type' => 'full_time',
            'start_date' => '2025-01-01',
            'order_index' => 1,
        ]);
        $op3 = FundOperator::create([
            'name' => 'نسمة مجدي',
            'national_id' => '29001010100003',
            'work_nature' => 'محاسبة',
            'employment_type' => 'full_time',
            'start_date' => '2025-01-01',
            'order_index' => 2,
        ]);

        // تخزين التكليفات بترتيب صريح عبر النقطة النهائية
        $this->post(route('management-allowances.assignments.store', $allowance->id), [
            'assignable_type' => FundOperator::class,
            'assignable_id' => $op1->id,
            'sort_order' => 3,
            'effective_from' => '2026-01-01',
        ])->assertRedirect(route('management-allowances.index'));

        $this->post(route('management-allowances.assignments.store', $allowance->id), [
            'assignable_type' => FundOperator::class,
            'assignable_id' => $op2->id,
            'sort_order' => 1,
            'effective_from' => '2026-01-01',
        ])->assertRedirect(route('management-allowances.index'));

        $this->post(route('management-allowances.assignments.store', $allowance->id), [
            'assignable_type' => FundOperator::class,
            'assignable_id' => $op3->id,
            'sort_order' => 2,
            'effective_from' => '2026-01-01',
        ])->assertRedirect(route('management-allowances.index'));

        // توليد دفعة شهر 11/2026 يجب أن يحفظ الترتيب المحدد: ولاء (1)، نسمة (2)، أحمد (3)
        $this->post(route('management-allowances.batches.generate'), [
            'management_allowance_id' => $allowance->id,
            'year' => 2026,
            'month' => 11,
            'payment_date' => '2026-11-15',
        ])->assertRedirect(route('management-allowances.index'));

        $batch = ManagementAllowanceBatch::where('management_allowance_id', $allowance->id)->firstOrFail();
        $names = array_column($batch->items_snapshot, 'recipient_name');
        $this->assertSame(['ولاء مصطفى', 'نسمة مجدي', 'أحمد علي'], $names);

        // إعادة ترتيب التكليفات مع مزامنة الكشوفات غير المصروفة
        $asgn1 = ManagementAllowanceAssignment::where('assignable_id', $op1->id)->firstOrFail();
        $asgn2 = ManagementAllowanceAssignment::where('assignable_id', $op2->id)->firstOrFail();
        $asgn3 = ManagementAllowanceAssignment::where('assignable_id', $op3->id)->firstOrFail();

        $this->put(route('management-allowances.assignments.reorder', $allowance->id), [
            'sort_orders' => [
                $asgn1->id => 1,
                $asgn3->id => 2,
                $asgn2->id => 3,
            ],
            'sync_batches' => '1',
        ])->assertRedirect(route('management-allowances.index'));

        $batch->refresh();
        $syncedNames = array_column($batch->items_snapshot, 'recipient_name');
        $this->assertSame(['أحمد علي', 'نسمة مجدي', 'ولاء مصطفى'], $syncedNames);
        $this->assertSame(1, $asgn1->fresh()->sort_order);
        $this->assertSame(2, $asgn3->fresh()->sort_order);
        $this->assertSame(3, $asgn2->fresh()->sort_order);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'reordered_allowance_assignments',
            'auditable_type' => ManagementAllowance::class,
            'auditable_id' => $allowance->id,
        ]);
    }

    public function test_reordering_batch_items_updates_snapshot_print_order_and_respects_sync_flag(): void
    {
        $allowance = ManagementAllowance::create([
            'code' => 'MGT-EFF-01',
            'name' => 'بدل جهود غير عادية',
            'amount' => 3000.00,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $bm1 = BoardMember::create(['name' => 'يوسف سالم', 'position' => 'عضو', 'start_date' => '2025-01-01']);
        $bm2 = BoardMember::create(['name' => 'إيهاب يحيى', 'position' => 'رئيس', 'start_date' => '2025-01-01']);
        $bm3 = BoardMember::create(['name' => 'باسم حسن', 'position' => 'أمين الصندوق', 'start_date' => '2025-01-01']);

        $a1 = ManagementAllowanceAssignment::create([
            'management_allowance_id' => $allowance->id,
            'assignable_type' => BoardMember::class,
            'assignable_id' => $bm1->id,
            'amount_override' => 2000.00,
            'effective_from' => '2026-01-01',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $a2 = ManagementAllowanceAssignment::create([
            'management_allowance_id' => $allowance->id,
            'assignable_type' => BoardMember::class,
            'assignable_id' => $bm2->id,
            'amount_override' => 5000.00,
            'effective_from' => '2026-01-01',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $a3 = ManagementAllowanceAssignment::create([
            'management_allowance_id' => $allowance->id,
            'assignable_type' => BoardMember::class,
            'assignable_id' => $bm3->id,
            'amount_override' => 3500.00,
            'effective_from' => '2026-01-01',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $this->post(route('management-allowances.batches.generate'), [
            'management_allowance_id' => $allowance->id,
            'year' => 2026,
            'month' => 11,
            'payment_date' => '2026-11-15',
        ])->assertRedirect(route('management-allowances.index'));

        $batch = ManagementAllowanceBatch::where('management_allowance_id', $allowance->id)->firstOrFail();

        // 1. إعادة ترتيب داخل نافذة الدفعة مع تعميم الترتيب على التكليفات (sync_assignments=1)
        // الترتيب الأولي: [0 => يوسف, 1 => إيهاب, 2 => باسم]
        // المطلوب: باسم (index 2 => 1)، يوسف (index 0 => 2)، إيهاب (index 1 => 3)
        $this->put(route('management-allowances.batches.reorder', $batch->id), [
            'sort_orders' => [
                0 => 2,
                1 => 3,
                2 => 1,
            ],
            'sync_assignments' => '1',
        ])->assertRedirect(route('management-allowances.index'));

        $batch->refresh();
        $this->assertSame(10500.00, (float) $batch->total_amount);
        $this->assertSame(3, (int) $batch->recipients_count);
        $this->assertSame(['باسم حسن', 'يوسف سالم', 'إيهاب يحيى'], array_column($batch->items_snapshot, 'recipient_name'));
        $this->assertSame([1, 2, 3], array_column($batch->items_snapshot, 'sort_order'));

        // التحقق من تعميم الترتيب على التكليفات الدائمة
        $this->assertSame(1, $a3->fresh()->sort_order);
        $this->assertSame(2, $a1->fresh()->sort_order);
        $this->assertSame(3, $a2->fresh()->sort_order);

        // 2. إعادة ترتيب جديدة بدون تعميم على التكليفات (sync_assignments=0)
        // الترتيب الحالي في اللقطة: [0 => باسم, 1 => يوسف, 2 => إيهاب]
        $this->put(route('management-allowances.batches.reorder', $batch->id), [
            'sort_orders' => [
                0 => 3,
                1 => 1,
                2 => 2,
            ],
            'sync_assignments' => '0',
        ])->assertRedirect(route('management-allowances.index'));

        $batch->refresh();
        $this->assertSame(['يوسف سالم', 'إيهاب يحيى', 'باسم حسن'], array_column($batch->items_snapshot, 'recipient_name'));
        // التكليفات يجب ألا تتغير لأن sync_assignments = 0
        $this->assertSame(1, $a3->fresh()->sort_order);
        $this->assertSame(2, $a1->fresh()->sort_order);

        // 3. التحقق من عرض الصفحة الرئيسية وتقرير الطباعة حسب الترتيب المعتمد وأوضاع الفرز
        $this->get(route('management-allowances.index'))
            ->assertOk()
            ->assertSeeInOrder(['يوسف سالم', 'إيهاب يحيى', 'باسم حسن']);

        $this->get(route('management-allowances.batches.print', $batch->id))
            ->assertOk()
            ->assertSeeInOrder(['يوسف سالم', 'إيهاب يحيى', 'باسم حسن']);

        $this->get(route('management-allowances.batches.print', ['batch' => $batch->id, 'sort_by' => 'name_asc']))
            ->assertOk()
            ->assertSeeInOrder(['إيهاب يحيى', 'باسم حسن', 'يوسف سالم']);

        $this->get(route('management-allowances.batches.print', ['batch' => $batch->id, 'sort_by' => 'amount_desc']))
            ->assertOk()
            ->assertSeeInOrder(['إيهاب يحيى', 'باسم حسن', 'يوسف سالم']);

        $this->get(route('management-allowances.batches.print', ['batch' => $batch->id, 'sort_by' => 'amount_asc']))
            ->assertOk()
            ->assertSeeInOrder(['يوسف سالم', 'باسم حسن', 'إيهاب يحيى']);

        $this->assertTrue(
            AuditLog::where('action', 'reordered_batch_items')
                ->where('auditable_id', $batch->id)
                ->exists()
        );
    }
}

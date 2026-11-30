<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BoardMember;
use App\Models\FinancialPeriod;
use App\Models\ManagementAllowance;
use App\Models\ManagementAllowanceAssignment;
use App\Models\ManagementAllowanceBatch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementAllowanceTest extends TestCase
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

    public function test_management_allowance_crud_and_assignment(): void
    {
        // 1. إنشاء بند بدل
        $response = $this->post(route('management-allowances.store'), [
            'code' => 'MGT-EXEC-01',
            'name' => 'بدل إدارة تنفيذي',
            'amount' => 3500.00,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'description' => 'بدل مخصص للمدير التنفيذي',
        ]);

        $response->assertRedirect(route('management-allowances.index'));
        $response->assertSessionHas('success');

        $allowance = ManagementAllowance::where('code', 'MGT-EXEC-01')->first();
        $this->assertNotNull($allowance);
        $this->assertEquals(3500.00, (float) $allowance->amount);

        // 2. إنشاء تكليف لعضو مجلس إدارة
        $boardMember = BoardMember::create([
            'name' => 'المهندس طارق الدسوقي',
            'position' => 'عضو مجلس إدارة منتدب',
            'start_date' => '2025-01-01',
        ]);

        $responseAssign = $this->post(route('management-allowances.assignments.store', $allowance->id), [
            'assignable_type' => BoardMember::class,
            'assignable_id' => $boardMember->id,
            'amount_override' => 4000.00,
            'effective_from' => '2026-01-01',
        ]);

        $responseAssign->assertRedirect(route('management-allowances.index'));
        $this->assertDatabaseHas('management_allowance_assignments', [
            'management_allowance_id' => $allowance->id,
            'assignable_id' => $boardMember->id,
            'amount_override' => 4000.00,
        ]);
    }

    public function test_management_allowance_monthly_batch_generation_approval_and_payment(): void
    {
        $allowance = ManagementAllowance::create([
            'code' => 'MGT-COMM-01',
            'name' => 'بدل لجان إدارية',
            'amount' => 2000.00,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $boardMember = BoardMember::create([
            'name' => 'أحمد عبد اللطيف',
            'position' => 'أمين الصندوق',
            'start_date' => '2025-01-01',
        ]);

        ManagementAllowanceAssignment::create([
            'management_allowance_id' => $allowance->id,
            'assignable_type' => BoardMember::class,
            'assignable_id' => $boardMember->id,
            'amount_override' => 2500.00,
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        // 1. توليد الدفعة الشهرية لشهر 5/2026
        $responseGenerate = $this->post(route('management-allowances.batches.generate'), [
            'year' => 2026,
            'month' => 5,
            'payment_date' => '2026-05-25',
        ]);

        $responseGenerate->assertRedirect(route('management-allowances.index'));
        $responseGenerate->assertSessionHas('success');

        $batch = ManagementAllowanceBatch::where('year', 2026)->where('month', 5)->first();
        $this->assertNotNull($batch);
        $this->assertEquals('submitted', $batch->status);
        $this->assertEquals(2500.00, (float) $batch->total_amount);
        $this->assertEquals(1, $batch->recipients_count);

        // 2. اعتماد الدفعة بمستخدم مستقل (Maker-Checker)
        $approver = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin']);
        $approver->roles()->attach($role->id);
        $this->actingAs($approver);

        $responseApprove = $this->post(route('management-allowances.batches.approve', $batch->id));
        $responseApprove->assertRedirect(route('management-allowances.index'));
        $this->assertEquals('approved', $batch->fresh()->status);

        // 3. صرف الدفعة وتوليد سند الصرف والقيد المحاسبي المزدوج
        $responsePay = $this->post(route('management-allowances.batches.pay', $batch->id), [
            'payment_method' => 'bank_transfer',
            'payment_date' => '2026-05-28',
        ]);

        $responsePay->assertRedirect(route('management-allowances.index'));
        $batch->refresh();
        $this->assertEquals('paid', $batch->status);
        $this->assertNotNull($batch->voucher_id);
        $this->assertNotNull($batch->journal_entry_id);

        $this->assertDatabaseHas('vouchers', [
            'id' => $batch->voucher_id,
            'type' => 'payment',
            'amount' => 2500.00,
        ]);

        $this->assertDatabaseHas('journal_entries', [
            'id' => $batch->journal_entry_id,
        ]);
    }

    public function test_management_allowance_per_allowance_independent_batches_and_cancel(): void
    {
        $allowanceSalary = ManagementAllowance::create([
            'code' => 'MGT-SAL-01',
            'name' => 'مرتبات إدارة الصندوق',
            'amount' => 7000.00,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $allowanceEffort = ManagementAllowance::create([
            'code' => 'MGT-EFF-01',
            'name' => 'بدل جهود غير عادية',
            'amount' => 3000.00,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $bm1 = BoardMember::create(['name' => 'عضو 1', 'position' => 'عضو', 'start_date' => '2025-01-01']);
        $bm2 = BoardMember::create(['name' => 'عضو 2', 'position' => 'عضو', 'start_date' => '2025-01-01']);

        ManagementAllowanceAssignment::create([
            'management_allowance_id' => $allowanceSalary->id,
            'assignable_type' => BoardMember::class,
            'assignable_id' => $bm1->id,
            'amount_override' => 7000.00,
            'effective_from' => '2026-01-01',
        ]);

        ManagementAllowanceAssignment::create([
            'management_allowance_id' => $allowanceEffort->id,
            'assignable_type' => BoardMember::class,
            'assignable_id' => $bm2->id,
            'amount_override' => 3000.00,
            'effective_from' => '2026-01-01',
        ]);

        // 1. توليد كشف مستقل لبند المرتبات لشهر 11/2026
        $res1 = $this->post(route('management-allowances.batches.generate'), [
            'year' => 2026,
            'month' => 11,
            'payment_date' => '2026-11-15',
            'management_allowance_id' => $allowanceSalary->id,
        ]);
        $res1->assertRedirect(route('management-allowances.index'));

        // 2. توليد كشف مستقل لبند الجهود غير العادية لنفس شهر 11/2026
        $res2 = $this->post(route('management-allowances.batches.generate'), [
            'year' => 2026,
            'month' => 11,
            'payment_date' => '2026-11-15',
            'management_allowance_id' => $allowanceEffort->id,
        ]);
        $res2->assertRedirect(route('management-allowances.index'));

        // التأكد من وجود الدفعتين المستقلتين لنفس الشهر والسنة
        $batchSalary = ManagementAllowanceBatch::where('year', 2026)->where('month', 11)->where('management_allowance_id', $allowanceSalary->id)->first();
        $batchEffort = ManagementAllowanceBatch::where('year', 2026)->where('month', 11)->where('management_allowance_id', $allowanceEffort->id)->first();

        $this->assertNotNull($batchSalary);
        $this->assertNotNull($batchEffort);
        $this->assertNotEquals($batchSalary->id, $batchEffort->id);
        $this->assertEquals(7000.00, (float) $batchSalary->total_amount);
        $this->assertEquals(3000.00, (float) $batchEffort->total_amount);

        // 3. فحص عرض صفحة الطباعة المستقلة للكشف
        $resPrint = $this->get(route('management-allowances.batches.print', $batchSalary->id));
        $resPrint->assertOk();
        $resPrint->assertSee('مرتبات إدارة الصندوق');

        // 4. فحص إلغاء / حذف دفعة مسودة
        $resDel = $this->delete(route('management-allowances.batches.destroy', $batchEffort->id));
        $resDel->assertRedirect(route('management-allowances.index'));
        $this->assertDatabaseMissing('management_allowance_batches', ['id' => $batchEffort->id]);
    }

    public function test_edit_allowance_modal_renders_and_updates_or_protects_destroy(): void
    {
        $allowance = ManagementAllowance::create([
            'code' => 'MGT-EDIT-01',
            'name' => 'بدل قابل للتعديل',
            'amount' => 1500.00,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        // التحقق من وجود نافذة التعديل المرتبطة بزر الإجراءات
        $this->get(route('management-allowances.index'))
            ->assertOk()
            ->assertSee('id="editAllowanceModal' . $allowance->id . '"', false)
            ->assertSee('data-bs-target="#editAllowanceModal' . $allowance->id . '"', false);

        // تحديث بيانات البند عبر PUT
        $this->put(route('management-allowances.update', $allowance->id), [
            'code' => 'MGT-EDIT-02',
            'name' => 'بدل محدث رسمياً',
            'amount' => 2250.00,
            'allowance_type' => 'fixed',
            'frequency' => 'quarterly',
            'sort_order' => 5,
            'effective_from' => '2026-02-01',
            'description' => 'تحديث قرار مجلس الإدارة',
            'is_active' => 0,
        ])->assertRedirect(route('management-allowances.index'));

        $allowance->refresh();
        $this->assertSame('MGT-EDIT-02', $allowance->code);
        $this->assertSame('بدل محدث رسمياً', $allowance->name);
        $this->assertEquals(2250.00, (float) $allowance->amount);
        $this->assertSame('quarterly', $allowance->frequency);
        $this->assertSame(5, (int) $allowance->sort_order);
        $this->assertFalse((bool) $allowance->is_active);

        // منع حذف البند عند ارتباطه بدفعة مصروفة/معتمدة
        ManagementAllowanceBatch::create([
            'batch_number' => 'MGT-BAT-LOCK-01',
            'management_allowance_id' => $allowance->id,
            'year' => 2026,
            'month' => 11,
            'payment_date' => '2026-11-15',
            'total_amount' => 2250.00,
            'recipients_count' => 1,
            'items_snapshot' => [],
            'status' => 'approved',
            'created_by' => $this->admin->id,
        ]);

        $this->delete(route('management-allowances.destroy', $allowance->id))
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('management_allowances', ['id' => $allowance->id]);
    }
}

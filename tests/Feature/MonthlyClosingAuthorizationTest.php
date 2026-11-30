<?php

namespace Tests\Feature;

use App\Models\MonthlyClosing;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyClosingAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_without_permission_is_forbidden_from_reopening_monthly_closing(): void
    {
        $user = User::factory()->create();

        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 5,
            'starts_at' => '2026-05-01',
            'ends_at' => '2026-05-31',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('monthly_closings.reopen', $closing->id), [
            'reopen_reason' => 'محاولة فتح بدون إذن',
        ]);

        $response->assertForbidden();
    }

    public function test_reopen_requires_valid_reason(): void
    {
        $user = User::factory()->create();
        $perm = Permission::where('name', 'financial_period.reopen')->firstOrFail();
        $role = Role::where('name', 'auditor')->first() ?? Role::create(['name' => 'closing_manager', 'display_name' => 'مدير الإقفال']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 6,
            'starts_at' => '2026-06-01',
            'ends_at' => '2026-06-30',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        // سبب فارغ
        $response = $this->actingAs($user)->post(route('monthly_closings.reopen', $closing->id), [
            'reopen_reason' => '',
        ]);

        $response->assertSessionHasErrors('reopen_reason');
    }

    public function test_authorized_user_can_reopen_monthly_closing_with_audit_trail(): void
    {
        $user = User::factory()->create(['name' => 'أحمد المالي']);
        $perm = Permission::where('name', 'financial_period.reopen')->firstOrFail();
        $role = Role::where('name', 'auditor')->first() ?? Role::create(['name' => 'closing_manager', 'display_name' => 'مدير الإقفال']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 7,
            'starts_at' => '2026-07-01',
            'ends_at' => '2026-07-31',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('monthly_closings.reopen', $closing->id), [
            'reopen_reason' => 'إعادة الفتح لتصحيح قيود تسوية مأمورية الخارج',
        ]);

        $response->assertRedirect();
        $closing->refresh();

        $this->assertEquals('open', $closing->status);
        $this->assertNull($closing->closed_at);
        $this->assertNotNull($closing->reopened_at);
        $this->assertEquals($user->id, $closing->reopened_by);
        $this->assertEquals('إعادة الفتح لتصحيح قيود تسوية مأمورية الخارج', $closing->reopen_reason);
    }

    public function test_calc_09_monthly_closing_snapshot_aligns_with_paid_date_and_ledger(): void
    {
        $user = User::factory()->create(['name' => 'مدير الحسابات']);
        $closePerm = Permission::where('name', 'financial_period.close')->firstOrFail();
        $role = Role::where('name', 'auditor')->first() ?? Role::create(['name' => 'closing_manager', 'display_name' => 'مدير الإقفال']);
        $role->permissions()->syncWithoutDetaching([$closePerm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'حسابات البنوك', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد ومصاريف القروض', 'type' => 'revenue', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);

        $member = \App\Models\Member::create([
            'national_id' => '29001011234777',
            'employee_id' => 'EMP-CLOSING',
            'name' => 'عضو إقفال شهري',
            'birth_date' => '1990-01-01',
        ]);

        $loan = \App\Models\Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 800.00,
            'duration_months' => 1,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 25.0,
            'total_amount_with_interest' => 1000.00,
            'monthly_installment' => 1000.00,
            'status' => 'active',
        ]);

        // قسط يستحق في شهر 9 (2026-09-15)
        $installment = \App\Models\LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-09-15',
            'principal_amount' => 800.00,
            'interest_amount' => 200.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // سداد القسط فعلياً في شهر 10 (2026-10-05)
        $installment->update([
            'paid_at' => '2026-10-05',
            'paid_date' => '2026-10-05',
            'paid_amount' => 1000.00,
            'status' => 'paid',
            'is_paid' => true,
        ]);

        \App\Http\Controllers\LoanController::createInstallmentJournalEntry(
            $installment,
            '2026-10-05',
            1000.00,
            0
        );

        // إنشاء شهري الإقفال لشهر 9 وشهر 10
        $closingM9 = MonthlyClosing::create([
            'year' => 2026,
            'month' => 9,
            'starts_at' => '2026-09-01',
            'ends_at' => '2026-09-30',
            'status' => 'open',
        ]);

        $closingM10 = MonthlyClosing::create([
            'year' => 2026,
            'month' => 10,
            'starts_at' => '2026-10-01',
            'ends_at' => '2026-10-31',
            'status' => 'open',
        ]);

        // تنفيذ إقفال شهر 9
        $this->actingAs($user)->post(route('monthly_closings.execute', $closingM9->id))->assertRedirect();
        $closingM9->refresh();
        $this->assertEquals('closed', $closingM9->status);

        // لقطة شهر 9 تستثني القسط (0.00) لأنه سُدد في شهر 10 رغم استحقاقه في شهر 9
        $snapshotM9 = $closingM9->summary_data;
        $this->assertEquals(0.00, (float) $snapshotM9['installments_collected']['total_amount']);

        // التحقق من مطابقة لقطة شهر 9 مع دفتر اليومية لنفس الفترة (فارق 0.00)
        $m9LedgerInstallments = (float) \Illuminate\Support\Facades\DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->whereBetween('journal_entries.date', ['2026-09-01', '2026-09-30'])
            ->where('journal_entries.reference_type', \App\Models\LoanInstallment::class)
            ->where('journal_entry_lines.debit', '>', 0)
            ->sum('journal_entry_lines.debit');
        $this->assertEquals(0.00, $m9LedgerInstallments);
        $this->assertEquals(0.00, abs((float) $snapshotM9['installments_collected']['total_amount'] - $m9LedgerInstallments));

        // تنفيذ إقفال شهر 10
        $this->actingAs($user)->post(route('monthly_closings.execute', $closingM10->id))->assertRedirect();
        $closingM10->refresh();
        $this->assertEquals('closed', $closingM10->status);

        // لقطة شهر 10 تدرج القسط (1000.00) وفق تاريخ السداد الفعلي
        $snapshotM10 = $closingM10->summary_data;
        $this->assertEquals(1000.00, (float) $snapshotM10['installments_collected']['total_amount']);

        // التحقق من مطابقة لقطة شهر 10 مع دفتر اليومية لنفس الفترة (فارق 0.00)
        $m10LedgerInstallments = (float) \Illuminate\Support\Facades\DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->whereBetween('journal_entries.date', ['2026-10-01', '2026-10-31'])
            ->where('journal_entries.reference_type', \App\Models\LoanInstallment::class)
            ->where('journal_entry_lines.debit', '>', 0)
            ->sum('journal_entry_lines.debit');
        $this->assertEquals(1000.00, $m10LedgerInstallments);
        $this->assertEquals(0.00, abs((float) $snapshotM10['installments_collected']['total_amount'] - $m10LedgerInstallments));
    }

    /**
     * MC-01: صافي التدفق النقدي في لقطة الإقفال يطابق دفتر اليومية ويستبعد القيود المعكوسة تماماً
     */
    public function test_mc01_monthly_closing_cash_flow_matches_ledger_and_excludes_reversed_entries(): void
    {
        $user = User::factory()->create(['name' => 'مراجع الحسابات']);
        $closePerm = Permission::where('name', 'financial_period.close')->firstOrFail();
        $role = Role::where('name', 'auditor')->first() ?? Role::create(['name' => 'closing_manager', 'display_name' => 'مدير الإقفال']);
        $role->permissions()->syncWithoutDetaching([$closePerm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $bankAcc = \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي المصري', 'type' => 'asset', 'is_active' => true]);
        $revenueAcc = \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات اشتراكات الأعضاء', 'type' => 'revenue', 'is_active' => true]);

        $accountingService = app(\App\Services\AccountingService::class);

        // 1. قيد مرحل وسليم خلال شهر 11
        $accountingService->createJournalEntry(
            date: '2026-11-10',
            description: 'تحصيل اشتراكات شهرية في البنك',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 5000.00, 'credit' => 0, 'memo' => 'إيداع بنكي'],
                ['account_id' => $revenueAcc->id, 'debit' => 0, 'credit' => 5000.00, 'memo' => 'اشتراكات'],
            ]
        );

        // 2. قيد معكوس (ملغى) خلال نفس الشهر بمبلغ كبير
        $entryToReverse = $accountingService->createJournalEntry(
            date: '2026-11-12',
            description: 'حركة خاطئة تم إلغاؤها',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 20000.00, 'credit' => 0, 'memo' => 'إيداع خاطئ'],
                ['account_id' => $revenueAcc->id, 'debit' => 0, 'credit' => 20000.00, 'memo' => 'إيراد خاطئ'],
            ]
        );
        $accountingService->reverseJournalEntry($entryToReverse, 'إلغاء قيد خاطئ');

        $closingM11 = MonthlyClosing::create([
            'year' => 2026,
            'month' => 11,
            'starts_at' => '2026-11-01',
            'ends_at' => '2026-11-30',
            'status' => 'open',
        ]);

        $this->actingAs($user)->post(route('monthly_closings.execute', $closingM11->id))->assertRedirect();
        $closingM11->refresh();

        $snapshot = $closingM11->summary_data;

        // التدفقات الداخلة تستثني القيد المعكوس (يظهر 5000 فقط وليس 25000)
        $this->assertEquals(5000.00, (float) $snapshot['cash_flow']['total_inflows']);
        $this->assertEquals(0.00, (float) $snapshot['cash_flow']['total_outflows']);
        $this->assertEquals(5000.00, (float) $snapshot['cash_flow']['net_flow']);
    }

    /**
     * MC-02: إعادة فتح الشهر تفرغ summary_data والطباعة تحسب البيانات الطازجة
     */
    public function test_mc02_reopen_invalidates_summary_data_and_print_renders_fresh_data(): void
    {
        $closer = User::factory()->create(['name' => 'المغلق']);
        $reopener = User::factory()->create(['name' => 'المراجع']);

        $closePerm = Permission::where('name', 'financial_period.close')->firstOrFail();
        $reopenPerm = Permission::where('name', 'financial_period.reopen')->firstOrFail();
        $viewPerm = Permission::where('name', 'financial_period.view')->firstOrFail();

        $role = Role::where('name', 'auditor')->first() ?? Role::create(['name' => 'closing_manager', 'display_name' => 'مدير الإقفال']);
        $role->permissions()->syncWithoutDetaching([$closePerm->id, $reopenPerm->id, $viewPerm->id]);
        $closer->roles()->syncWithoutDetaching([$role->id]);
        $reopener->roles()->syncWithoutDetaching([$role->id]);

        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 8,
            'starts_at' => '2026-08-01',
            'ends_at' => '2026-08-31',
            'status' => 'closed',
            'closed_at' => now(),
            'closed_by' => $closer->id,
            'summary_data' => [
                'cash_flow' => ['net_flow' => 999999.00],
            ],
        ]);

        // إعادة فتح الشهر بواسطة مستخدم مختلف (Maker-Checker)
        $this->actingAs($reopener)->post(route('monthly_closings.reopen', $closing->id), [
            'reopen_reason' => 'إلغاء الإقفال لتعديل بيانات محاسبية',
        ])->assertRedirect();

        $closing->refresh();
        $this->assertSame('open', $closing->status);
        $this->assertNull($closing->summary_data);

        // عند طلب طباعة التقرير، لا يعرض الرقم القديم 999999.00 بل يحسب البيانات الطازجة الحية
        $printResp = $this->actingAs($reopener)->get(route('monthly_closings.print', $closing->id));
        $printResp->assertOk();
        $printResp->assertDontSee('999,999.00');
    }

    /**
     * MC-03: طلب GET على index لا يُنشئ صفوفاً كأثر جانبي، والتهيئة صريحة عبر POST
     */
    public function test_mc03_get_index_has_no_side_effects_and_initialization_is_explicit(): void
    {
        $user = User::factory()->create();
        $viewPerm = Permission::where('name', 'financial_period.view')->firstOrFail();
        $closePerm = Permission::where('name', 'financial_period.close')->firstOrFail();

        $role = Role::where('name', 'auditor')->first() ?? Role::create(['name' => 'closing_manager', 'display_name' => 'مدير الإقفال']);
        $role->permissions()->syncWithoutDetaching([$viewPerm->id, $closePerm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        // 1. طلب GET على سنة غير مسجلة لا يجب أن يُنشئ أي سجلات في قاعدة البيانات
        $response = $this->actingAs($user)->get(route('monthly_closings.index', ['year' => 2030]));
        $response->assertOk();
        $response->assertSee('لا توجد شهور محاسبية مسجلة لسنة (2030)');
        $this->assertSame(0, MonthlyClosing::where('year', 2030)->count());

        // 2. التهيئة الصريحة عبر POST تنشئ 12 شهراً
        $initResp = $this->actingAs($user)->post(route('monthly_closings.initialize'), ['year' => 2030]);
        $initResp->assertRedirect();
        $this->assertSame(12, MonthlyClosing::where('year', 2030)->count());
    }

    /**
     * MC-03: إقفال أو إعادة فتح شهر في سنة مالية مقفلة بالفعل أمر مرفوض تماماً
     */
    public function test_mc03_closing_or_reopening_month_in_closed_financial_period_is_rejected(): void
    {
        $user = User::factory()->create();
        $closePerm = Permission::where('name', 'financial_period.close')->firstOrFail();
        $reopenPerm = Permission::where('name', 'financial_period.reopen')->firstOrFail();

        $role = Role::where('name', 'auditor')->first() ?? Role::create(['name' => 'closing_manager', 'display_name' => 'مدير الإقفال']);
        $role->permissions()->syncWithoutDetaching([$closePerm->id, $reopenPerm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        // سنة مالية مقفلة
        \App\Models\FinancialPeriod::create([
            'year' => 2029,
            'starts_at' => '2029-01-01',
            'ends_at' => '2029-12-31',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $monthOpen = MonthlyClosing::create([
            'year' => 2029,
            'month' => 3,
            'starts_at' => '2029-03-01',
            'ends_at' => '2029-03-31',
            'status' => 'open',
        ]);

        // 1. محاولة إقفال شهر في سنة مقفلة -> مرفوض
        $closeResp = $this->actingAs($user)->post(route('monthly_closings.execute', $monthOpen->id));
        $closeResp->assertSessionHas('error');
        $monthOpen->refresh();
        $this->assertSame('open', $monthOpen->status);

        $monthClosed = MonthlyClosing::create([
            'year' => 2029,
            'month' => 4,
            'starts_at' => '2029-04-01',
            'ends_at' => '2029-04-30',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        // 2. محاولة إعادة فتح شهر في سنة مقفلة -> مرفوض
        $reopenResp = $this->actingAs($user)->post(route('monthly_closings.reopen', $monthClosed->id), [
            'reopen_reason' => 'محاولة فتح شهر في سنة مغلقة',
        ]);
        $reopenResp->assertSessionHas('error');
        $monthClosed->refresh();
        $this->assertSame('closed', $monthClosed->status);
    }
}


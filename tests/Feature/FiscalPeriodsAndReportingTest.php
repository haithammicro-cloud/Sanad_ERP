<?php

namespace Tests\Feature;

use App\Models\FinancialPeriod;
use App\Models\Member;
use App\Models\MemberCareerMovement;
use App\Models\MemberSalary;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiscalPeriodsAndReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], [
            'display_name' => 'مدير النظام الأعلى',
        ]);
        $user->roles()->attach($role->id);
        $this->actingAs($user);
    }

    public function test_financial_periods_index_displays_periods_and_opening_balance_link(): void
    {
        $period = FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);

        $response = $this->get(route('financial-periods.index'));

        $response->assertStatus(200);
        $response->assertSee('2026');
        $response->assertSee('القيد الافتتاحي');
        $response->assertSee(route('journal_entries.create', [
            'type' => 'opening',
            'period_id' => $period->id,
            'year' => 2026,
            'date' => '2026-01-01',
        ]));
    }

    public function test_financial_periods_closing_wizard_renders_correctly(): void
    {
        $period = FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'open',
        ]);

        $response = $this->get(route('financial-periods.closing', $period->id));

        $response->assertStatus(200);
        $response->assertSee('معالج إقفال السنة المالية: 2025');
    }

    public function test_journal_entry_create_page_with_opening_balance_preset(): void
    {
        $response = $this->get(route('journal_entries.create', [
            'type' => 'opening',
            'year' => 2026,
            'date' => '2026-01-01',
        ]));

        $response->assertStatus(200);
        $response->assertSee('القيد الافتتاحي / رصيد أول المدة');
        $response->assertSee('القيد الافتتاحي وإثبات أرصدة أول المدة للسنة المالية 2026');
        $response->assertSee('JV-OPN-2026');
    }

    public function test_custom_report_builder_career_movements(): void
    {
        $member = Member::create([
            'name' => 'أحمد محمود التمامي',
            'national_id' => '29001011234567',
            'basic_salary' => 7500.00,
            'join_date' => '2015-01-01',
            'birth_date' => '1990-01-01',
            'hiring_date' => '2014-01-01',
            'settlement_date' => '2050-01-01',
            'deduction_percentage' => 10.00,
            'is_seconded' => true,
        ]);

        MemberCareerMovement::create([
            'member_id' => $member->id,
            'movement_type' => 'secondment',
            'start_date' => '2026-02-01',
            'end_date' => '2027-01-31',
            'destination_entity' => 'شركة المقاولون العرب الدولية',
            'notes' => 'إعارة لمدة عام قابل للتجديد',
        ]);

        $response = $this->get(route('reports.custom_builder.generate', [
            'module' => 'career_movements',
            'columns' => ['member_name', 'movement_type', 'destination_entity', 'start_date'],
        ]));

        $response->assertStatus(200);
        $response->assertSee('أحمد محمود التمامي');
        $response->assertSee('إعارة خارجية');
        $response->assertSee('شركة المقاولون العرب الدولية');
    }

    public function test_custom_report_builder_salary_history(): void
    {
        $member = Member::create([
            'name' => 'سيد حسن إبراهيم',
            'national_id' => '28505051234567',
            'basic_salary' => 6200.00,
            'join_date' => '2010-05-01',
            'birth_date' => '1985-05-05',
            'hiring_date' => '2009-05-01',
            'settlement_date' => '2045-05-01',
            'deduction_percentage' => 10.00,
            'is_seconded' => false,
        ]);

        MemberSalary::create([
            'member_id' => $member->id,
            'title' => 'علاوة دورية سنوية يوليو 2026',
            'basic_salary' => 6200.00,
            'effective_from' => '2026-07-01',
            'effective_date' => '2026-07-01',
            'reason' => 'علاوة دورية طبقا للقانون 81',
        ]);

        $response = $this->get(route('reports.custom_builder.generate', [
            'module' => 'salary_history',
            'columns' => ['member_name', 'basic_salary', 'effective_date', 'title'],
        ]));

        $response->assertStatus(200);
        $response->assertSee('سيد حسن إبراهيم');
        $response->assertSee('علاوة دورية سنوية يوليو 2026');
        $response->assertSee('6,200');
    }

    public function test_financial_period_store_requires_opening_balance_decision_and_creates_audit_log(): void
    {
        // 1. Missing opening_balance_decision fails validation
        $response = $this->post(route('financial-periods.store'), [
            'year' => 2027,
            'starts_at' => '2027-01-01',
            'ends_at' => '2027-12-31',
            'notes' => 'تأسيس سنة جديدة',
        ]);

        $response->assertSessionHasErrors('opening_balance_decision');
        $this->assertDatabaseMissing('financial_periods', ['year' => 2027]);

        // 2. Valid request succeeds and logs audit
        $response = $this->post(route('financial-periods.store'), [
            'year' => 2027,
            'starts_at' => '2027-01-01',
            'ends_at' => '2027-12-31',
            'opening_balance_decision' => 'carried_forward',
            'notes' => 'تأسيس سنة جديدة معتمدة',
        ]);

        $response->assertRedirect(route('financial-periods.index'));
        $response->assertSessionHas('success');

        $period = FinancialPeriod::where('year', 2027)->first();
        $this->assertNotNull($period);
        $this->assertStringContainsString('ترحيل الأرصدة الافتتاحية تراكمياً من السنة السابقة', $period->notes);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'financial_period_created',
            'auditable_type' => FinancialPeriod::class,
            'auditable_id' => $period->id,
        ]);
    }

    /**
     * GOV-01: حظر تغيير حالة الإقفال أو الفتح يدوياً خارج المعالجات المحاسبية الرسمية
     */
    public function test_gov01_manual_update_cannot_bypass_reopen_or_closing_wizard(): void
    {
        $closedPeriod = FinancialPeriod::create([
            'year' => 2024,
            'starts_at' => '2024-01-01',
            'ends_at' => '2024-12-31',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $openPeriod = FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'open',
        ]);

        // 1. محاولة فتح فترة مغلقة يدوياً دون معالج إعادة الفتح -> مرفوض 422
        $resOpen = $this->put(route('financial-periods.update', $closedPeriod), [
            'status' => 'open',
        ]);
        $resOpen->assertStatus(422);
        $resOpen->assertSessionHasErrors(['status']);

        // 2. محاولة إقفال فترة مفتوحة يدوياً دون معالج الإقفال -> مرفوض 422
        $resClose = $this->put(route('financial-periods.update', $openPeriod), [
            'status' => 'closed',
        ]);
        $resClose->assertStatus(422);
        $resClose->assertSessionHasErrors(['status']);

        // 3. تعديل الملاحظات يدوياً -> ينجح
        $resNotes = $this->put(route('financial-periods.update', $openPeriod), [
            'notes' => 'تحديث ملاحظات تشغيلية',
        ]);
        $resNotes->assertRedirect(route('financial-periods.index'));
        $openPeriod->refresh();
        $this->assertSame('تحديث ملاحظات تشغيلية', $openPeriod->notes);
    }

    /**
     * GOV-01: حظر حذف فترة مالية مسجل بها قيود يومية
     */
    public function test_gov01_period_with_journal_entries_cannot_be_deleted(): void
    {
        $period = FinancialPeriod::create([
            'year' => 2023,
            'starts_at' => '2023-01-01',
            'ends_at' => '2023-12-31',
            'status' => 'open',
        ]);

        \App\Models\JournalEntry::create([
            'entry_number' => 'JV-TEST-2023-01',
            'date' => '2023-06-15',
            'description' => 'قيد تجريبي لحماية الفترة',
            'status' => 'posted',
        ]);

        $resDelete = $this->delete(route('financial-periods.destroy', $period));
        $resDelete->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('financial_periods', ['id' => $period->id]);
    }

    /**
     * FP-03: منع إنشاء فترة مالية تتداخل زمنياً مع فترة مسجلة
     */
    public function test_fp03_overlapping_financial_period_cannot_be_stored(): void
    {
        FinancialPeriod::create([
            'year' => 2027,
            'starts_at' => '2027-01-01',
            'ends_at' => '2027-12-31',
            'status' => 'open',
        ]);

        $response = $this->post(route('financial-periods.store'), [
            'year' => 2028,
            'starts_at' => '2027-11-01',
            'ends_at' => '2028-10-31',
            'opening_balance_decision' => 'zero_balance_initial',
        ]);

        $response->assertSessionHasErrors(['starts_at']);
        $this->assertDatabaseMissing('financial_periods', ['year' => 2028]);
    }

    /**
     * FP-03: حظر حذف فترة مالية مرتبطة بقيود مرجعية (reference_type = FinancialPeriod)
     */
    public function test_fp03_period_with_referenced_journal_entries_cannot_be_deleted(): void
    {
        $period = FinancialPeriod::create([
            'year' => 2028,
            'starts_at' => '2028-01-01',
            'ends_at' => '2028-12-31',
            'status' => 'open',
        ]);

        \App\Models\JournalEntry::create([
            'entry_number' => 'JV-FP-REF-2028',
            'date' => '2029-01-05',
            'description' => 'قيد تسوية مرتبط مرجعياً بالفترة',
            'reference_type' => FinancialPeriod::class,
            'reference_id' => $period->id,
            'status' => 'posted',
        ]);

        $resDelete = $this->delete(route('financial-periods.destroy', $period));
        $resDelete->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('financial_periods', ['id' => $period->id]);
    }

    /**
     * FP-04: إعادة فتح الفترة تعتمد فقط على الربط البنيوي ولا تعكس قيوداً بوصف متشابه
     */
    public function test_fp04_reopen_period_matches_structurally_and_does_not_reverse_arbitrary_entries(): void
    {
        $acc1 = \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'الصندوق', 'type' => 'asset', 'is_active' => true]);
        $acc2 = \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات اشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $period = FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'open',
        ]);

        $accountingService = app(\App\Services\AccountingService::class);

        // 1. قيد إقفال بنيوي سليم مرتبط بالفترة
        $closingEntry = $accountingService->createJournalEntry(
            date: '2025-12-31',
            description: 'قيد إقفال الحسابات الاسمية السنوي 2025',
            lines: [
                ['account_id' => $acc1->id, 'debit' => 1000, 'credit' => 0, 'memo' => 'مدين'],
                ['account_id' => $acc2->id, 'debit' => 0, 'credit' => 1000, 'memo' => 'دائن'],
            ],
            referenceType: FinancialPeriod::class,
            referenceId: $period->id,
            referenceNumber: 'JV-CLS-2025'
        );

        // 2. قيد آخر يحمل وصفاً مشابهاً ولكنه غير مرتبط بنيوياً بالفترة
        $unrelatedEntry = $accountingService->createJournalEntry(
            date: '2025-12-15',
            description: 'مراجعة قيد إقفال الحسابات الاسمية 2025 قيد تسوية داخلي',
            lines: [
                ['account_id' => $acc1->id, 'debit' => 500, 'credit' => 0, 'memo' => 'مدين'],
                ['account_id' => $acc2->id, 'debit' => 0, 'credit' => 500, 'memo' => 'دائن'],
            ],
            referenceType: null,
            referenceId: null,
            referenceNumber: 'JV-UNRELATED-2025'
        );

        // إقفال الفترة استعداداً لاختبار إعادة الفتح
        $period->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        // تنفيذ إعادة فتح الفترة
        $response = $this->post(route('financial-periods.reopen', $period->id));
        $response->assertRedirect();

        $period->refresh();
        $this->assertSame('open', $period->status);

        $closingEntry->refresh();
        $unrelatedEntry->refresh();

        // القيد المرتبط بنيوياً تم عكسه
        $this->assertSame('reversed', $closingEntry->status);

        // القيد غير المرتبط بنيوياً لم يتم عكسه وظل مرحلاً posted
        $this->assertSame('posted', $unrelatedEntry->status);
    }
}

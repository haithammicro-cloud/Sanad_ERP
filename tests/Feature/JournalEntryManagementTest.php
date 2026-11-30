<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalEntryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::first() ?? User::factory()->create();
    }

    public function test_journal_entries_index_loads_with_creation_banner_and_button()
    {
        $response = $this->actingAs($this->user)->get(route('journal_entries.index'));

        $response->assertStatus(200);
        $response->assertSee(route('journal_entries.create'));
        $response->assertSee('إنشاء قيد محاسبي جديد');
    }

    public function test_journal_entries_create_screen_loads_successfully()
    {
        Account::create(['code' => '1101', 'name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '5101', 'name' => 'مصروفات عمومية', 'type' => 'expense', 'is_active' => true]);

        $response = $this->actingAs($this->user)->get(route('journal_entries.create'));

        $response->assertStatus(200);
        $response->assertSee('إنشاء قيد محاسبي جديد (دفتر اليومية العامة)');
        $response->assertSee('1101');
        $response->assertSee('5101');
    }

    public function test_journal_entries_store_creates_balanced_entry()
    {
        $acc1 = Account::create(['code' => '1101', 'name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        $acc2 = Account::create(['code' => '5101', 'name' => 'مصروفات عمومية', 'type' => 'expense', 'is_active' => true]);

        $response = $this->actingAs($this->user)->post(route('journal_entries.store'), [
            'date' => date('Y-m-d'),
            'description' => 'قيد تجريبي لإثبات مصروفات إدارية',
            'account_id' => [$acc1->id, $acc2->id],
            'debit' => [0, 500],
            'credit' => [500, 0],
            'memo' => ['صرف شيك', 'مصروفات إدارية'],
        ]);

        $response->assertRedirect(route('journal_entries.index'));
        $this->assertDatabaseHas('journal_entries', [
            'description' => 'قيد تجريبي لإثبات مصروفات إدارية',
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'account_id' => $acc2->id,
            'debit' => 500,
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'account_id' => $acc1->id,
            'credit' => 500,
        ]);
    }

    public function test_je01_journal_entries_index_statistics_reflect_filtered_query(): void
    {
        $acc1 = Account::create(['code' => '1101', 'name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        $acc2 = Account::create(['code' => '5101', 'name' => 'مصروفات عمومية', 'type' => 'expense', 'is_active' => true]);

        $accounting = app(\App\Services\AccountingService::class);

        // 1. قيد يدوي بتاريخ 2026-02-01 بمبلغ 1000
        $accounting->createJournalEntry(
            date: '2026-02-01',
            description: 'قيد يدوي تجريبي',
            lines: [
                ['account_id' => $acc2->id, 'debit' => 1000, 'credit' => 0, 'memo' => 'مصروف'],
                ['account_id' => $acc1->id, 'debit' => 0, 'credit' => 1000, 'memo' => 'سحب'],
            ]
        );

        // 2. قيد نظام (قرض) بتاريخ 2026-03-01 بمبلغ 2500
        $accounting->createJournalEntry(
            date: '2026-03-01',
            description: 'صرف قرض للعضو',
            lines: [
                ['account_id' => $acc2->id, 'debit' => 2500, 'credit' => 0, 'memo' => 'قرض'],
                ['account_id' => $acc1->id, 'debit' => 0, 'credit' => 2500, 'memo' => 'صرف'],
            ],
            referenceType: 'App\Models\Loan',
            referenceId: 101
        );

        // 3. قيد نظام (اشتراكات) بتاريخ 2026-04-01 بمبلغ 5000
        $accounting->createJournalEntry(
            date: '2026-04-01',
            description: 'تحصيل اشتراكات شهرية',
            lines: [
                ['account_id' => $acc1->id, 'debit' => 5000, 'credit' => 0, 'memo' => 'إيداع اشتراكات'],
                ['account_id' => $acc2->id, 'debit' => 0, 'credit' => 5000, 'memo' => 'إيراد اشتراكات'],
            ],
            referenceType: 'App\Models\MonthlySubscription',
            referenceId: 202
        );

        // أ) استعراض بدون فلاتر: الإحصاءات تعكس كامل القيود الثلاثة (إجمالي 8500)
        $unfilteredResp = $this->actingAs($this->user)->get(route('journal_entries.index'));
        $unfilteredResp->assertOk();
        $unfilteredResp->assertViewHas('totalEntriesCount', 3);
        $unfilteredResp->assertViewHas('manualCount', 1);
        $unfilteredResp->assertViewHas('systemCount', 2);
        $unfilteredResp->assertViewHas('totalDebits', 8500.0);

        // ب) استعراض مع فلتر القيود اليدوية فقط
        $manualResp = $this->actingAs($this->user)->get(route('journal_entries.index', ['reference_type' => 'manual']));
        $manualResp->assertOk();
        $manualResp->assertViewHas('totalEntriesCount', 1);
        $manualResp->assertViewHas('manualCount', 1);
        $manualResp->assertViewHas('systemCount', 0);
        $manualResp->assertViewHas('totalDebits', 1000.0);

        // ج) استعراض مع فلتر التاريخ لشهر مارس (القرض فقط)
        $dateFilteredResp = $this->actingAs($this->user)->get(route('journal_entries.index', [
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-31',
        ]));
        $dateFilteredResp->assertOk();
        $dateFilteredResp->assertViewHas('totalEntriesCount', 1);
        $dateFilteredResp->assertViewHas('manualCount', 0);
        $dateFilteredResp->assertViewHas('systemCount', 1);
        $dateFilteredResp->assertViewHas('totalDebits', 2500.0);
    }

    public function test_je02_store_rejects_zero_entry_and_exact_bcmath_unbalance(): void
    {
        $acc1 = Account::create(['code' => '1101', 'name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        $acc2 = Account::create(['code' => '5101', 'name' => 'مصروفات عمومية', 'type' => 'expense', 'is_active' => true]);

        // 1. محاولة حفظ قيد بأسطر صفرية
        $zeroResp = $this->actingAs($this->user)->post(route('journal_entries.store'), [
            'date' => date('Y-m-d'),
            'description' => 'قيد أصفار غير مقبول',
            'account_id' => [$acc1->id, $acc2->id],
            'debit' => [0, 0],
            'credit' => [0, 0],
        ]);
        $zeroResp->assertSessionHasErrors('error');
        $this->assertStringContainsString('لا يمكن إنشاء قيد محاسبي بقيمة إجمالية صفر أو سالبة', session('errors')->first('error'));

        // 2. محاولة حفظ قيد غير متزن بفرق طفيف أقل من 0.01 (0.005)
        $unbalancedResp = $this->actingAs($this->user)->post(route('journal_entries.store'), [
            'date' => date('Y-m-d'),
            'description' => 'قيد غير متزن بفرق طفيف',
            'account_id' => [$acc1->id, $acc2->id],
            'debit' => [100.005, 0],
            'credit' => [0, 100.000],
        ]);
        $unbalancedResp->assertSessionHasErrors('error');
        $this->assertStringContainsString('القيد غير متزن', session('errors')->first('error'));
    }
}

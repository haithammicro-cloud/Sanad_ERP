<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\Carbon;
use Database\Seeders\FundProfileSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalEntryReversalPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected AccountingService $accounting;
    protected Account $cashAccount;
    protected Account $revenueAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(FundProfileSeeder::class);

        $this->admin = $this->createSuperAdmin();
        $this->accounting = app(AccountingService::class);

        $this->cashAccount = Account::create([
            'code' => '110101',
            'name' => 'خزينة الصندوق الرئيسية',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $this->revenueAccount = Account::create([
            'code' => '410101',
            'name' => 'إيرادات اشتراكات الأعضاء',
            'type' => 'revenue',
            'is_active' => true,
        ]);
    }

    public function test_algebraic_netting_with_effective_scope_and_without_reversals_scope(): void
    {
        // 1. إنشاء قيد أصلي مرحل بمبلغ 1000
        $originalEntry = $this->accounting->createJournalEntry(
            date: '2026-05-01',
            description: 'تحصيل اشتراك تجريبي',
            lines: [
                ['account_id' => $this->cashAccount->id, 'debit' => 1000.00, 'credit' => 0, 'memo' => 'مدين نقدية'],
                ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 1000.00, 'memo' => 'دائن إيراد'],
            ]
        );

        // 2. إنشاء قيد عادي آخر بمبلغ 500
        $activeEntry = $this->accounting->createJournalEntry(
            date: '2026-05-02',
            description: 'تحصيل اشتراك آخر نشط',
            lines: [
                ['account_id' => $this->cashAccount->id, 'debit' => 500.00, 'credit' => 0, 'memo' => 'مدين نقدية'],
                ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 500.00, 'memo' => 'دائن إيراد'],
            ]
        );

        // 3. عكس القيد الأصلي بقيد عكسي رسمي
        $reversalEntry = $this->accounting->reverseJournalEntry(
            entry: $originalEntry,
            reversalDate: '2026-05-03',
            reason: 'إلغاء لخطأ في التحصيل التجريبي'
        );

        // أ. فحص الخيار (أ) المحاسبي: المجموع الجبري لكافة القيود المرحلة والمعكوسة (scopeEffective)
        // أثر القيد الأصلي (+1000) وقيده العكسي (-1000) يتلاشى جبرياً ليتبقى فقط القيد النشط (500)
        $effectiveLines = JournalEntryLine::effective()
            ->where('account_id', $this->cashAccount->id)
            ->get();

        $algebraicNetCash = $effectiveLines->sum('debit') - $effectiveLines->sum('credit');
        $this->assertEquals(500.00, $algebraicNetCash);

        // ب. فحص الخيار (العرض المنقى - withoutReversals):
        // يستبعد القيد الأصلي المعكوس وقيده العكسي معاً، فيتبقى فقط القيد النشط
        $cleanEntries = JournalEntry::withoutReversals()->get();
        $this->assertCount(1, $cleanEntries);
        $this->assertSame($activeEntry->id, $cleanEntries->first()->id);
        $this->assertFalse($cleanEntries->contains('id', $originalEntry->id));
        $this->assertFalse($cleanEntries->contains('id', $reversalEntry->id));
    }

    public function test_journal_report_toggles_hide_reversals_filter(): void
    {
        $originalEntry = $this->accounting->createJournalEntry(
            date: '2026-06-01',
            description: 'قيد سيتم إلغاؤه',
            lines: [
                ['account_id' => $this->cashAccount->id, 'debit' => 200.00, 'credit' => 0],
                ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 200.00],
            ]
        );

        $reversalEntry = $this->accounting->reverseJournalEntry(
            entry: $originalEntry,
            reversalDate: '2026-06-02',
            reason: 'إلغاء رسمي'
        );

        $validEntry = $this->accounting->createJournalEntry(
            date: '2026-06-03',
            description: 'قيد صحيح وساري',
            lines: [
                ['account_id' => $this->cashAccount->id, 'debit' => 700.00, 'credit' => 0],
                ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 700.00],
            ]
        );

        // 1. الاستعلام الافتراضي (الخيار أ - التدقيق الكامل): يرى كافة القيود
        $responseAll = $this->actingAs($this->admin)->get(route('reports.journal'));
        $responseAll->assertStatus(200);
        $entriesAll = $responseAll->viewData('entries');
        $this->assertTrue($entriesAll->contains('id', $originalEntry->id));
        $this->assertTrue($entriesAll->contains('id', $reversalEntry->id));
        $this->assertTrue($entriesAll->contains('id', $validEntry->id));

        // 2. الاستعلام مع تفعيل فلتر إخفاء أزواج العكس (hide_reversals=1):
        $responseClean = $this->actingAs($this->admin)->get(route('reports.journal', ['hide_reversals' => 1]));
        $responseClean->assertStatus(200);
        $entriesClean = $responseClean->viewData('entries');
        $this->assertFalse($entriesClean->contains('id', $originalEntry->id));
        $this->assertFalse($entriesClean->contains('id', $reversalEntry->id));
        $this->assertTrue($entriesClean->contains('id', $validEntry->id));
    }
}

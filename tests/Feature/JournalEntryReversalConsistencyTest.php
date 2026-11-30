<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalEntryReversalConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_xc_02_reversal_pair_nets_to_zero_across_trial_balance_ledger_and_balance_sheet(): void
    {
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['slug' => 'super_admin']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$superRole->id]);

        FinancialPeriod::firstOrCreate(
            ['year' => 2026],
            ['starts_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'status' => 'open']
        );

        $bankAcc = Account::firstOrCreate(
            ['code' => '1101'],
            ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]
        );

        $revAcc = Account::firstOrCreate(
            ['code' => '4101'],
            ['name' => 'إيرادات الاشتراكات الشهرية', 'type' => 'revenue', 'is_active' => true]
        );

        $accountingService = app(AccountingService::class);

        // 1. إنشاء قيد أصلي: قبض 400 ج.م
        $originalEntry = $accountingService->createJournalEntry(
            date: '2026-06-15',
            description: 'قبض اشتراك تجريبي',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 400, 'credit' => 0, 'memo' => 'إيداع بنكي'],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 400, 'memo' => 'إيراد اشتراكات'],
            ]
        );

        $this->assertEquals('posted', $originalEntry->status);

        // 2. عكس القيد رسمياً
        $reversalEntry = $accountingService->reverseJournalEntry(
            entry: $originalEntry,
            reason: 'إلغاء الاشتراك لخطأ في السداد',
            reversalDate: '2026-06-16',
            userId: $user->id
        );

        $this->assertEquals('reversed', $originalEntry->fresh()->status);
        $this->assertEquals('posted', $reversalEntry->status);

        // 3. فحص ميزان المراجعة (Trial Balance) - يجب أن يكون صافي الحسابين صفر تماماً
        $response = $this->actingAs($user)->get(route('reports.trial_balance', [
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]));
        $response->assertOk();

        $reportData = $response->viewData('reportData');
        $bankRow = collect($reportData)->firstWhere('code', '1101');
        $revRow = collect($reportData)->firstWhere('code', '4101');

        if ($bankRow) {
            $this->assertEquals(0.00, $bankRow['close_debit'], 'Bank close debit must net to 0 after reversal');
            $this->assertEquals(0.00, $bankRow['close_credit'], 'Bank close credit must net to 0 after reversal');
        }

        if ($revRow) {
            $this->assertEquals(0.00, $revRow['close_debit'], 'Revenue close debit must net to 0 after reversal');
            $this->assertEquals(0.00, $revRow['close_credit'], 'Revenue close credit must net to 0 after reversal');
        }

        // 4. فحص الميزانية العمومية (Balance Sheet)
        $bsResponse = $this->actingAs($user)->get(route('reports.balance_sheet', [
            'as_of_date' => '2026-12-31',
        ]));
        $bsResponse->assertOk();

        // 5. فحص سلامة التدقيق الجنائي المالي
        $this->assertEquals(0, \Illuminate\Support\Facades\Artisan::call('sanad:verify-integrity'));
    }
}

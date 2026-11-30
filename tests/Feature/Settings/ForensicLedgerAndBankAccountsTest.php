<?php

namespace Tests\Feature\Settings;

use App\Models\Account;
use App\Models\Bank;
use App\Services\AccountingService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForensicLedgerAndBankAccountsTest extends TestCase
{
    use RefreshDatabase;

    protected AccountingService $accounting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->accounting = app(AccountingService::class);
    }

    /**
     * T-36: عند إنشاء حساب بنكي يتم تلقائياً إنشاء حساب فرعي له في شجرة الحسابات تحت 1101
     */
    public function test_creating_bank_automatically_generates_subaccount_under_parent_1101(): void
    {
        $parent = Account::where('code', '1101')->firstOrFail();

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'فرع مدينة نصر',
            'account_type' => 'حساب جاري',
            'account_number' => '1234567890',
            'iban' => 'EG123456789012345678901234567',
            'current_balance' => 500000.00,
        ]);

        $bank->ensureAccount();
        $bank->refresh();

        $this->assertNotNull($bank->account_id);
        $subAccount = Account::find($bank->account_id);
        $this->assertNotNull($subAccount);
        $this->assertEquals($parent->id, $subAccount->parent_id);
        $this->assertStringStartsWith('1101', $subAccount->code);
        $this->assertEquals('بنك مصر - فرع مدينة نصر', $subAccount->name);
        $this->assertEquals('asset', $subAccount->type);
    }

    /**
     * T-39 & T-42: دورة حياة القيد والربط العكسي الرسمي مع القفل التشاؤمي
     */
    public function test_journal_entry_lifecycle_and_reversal_linking(): void
    {
        $bankAccount = Account::where('code', '1101')->first();
        // نستخدم حساباً فرعياً بدون أبناء للترحيل
        $cashAccount = Account::where('code', '1102')->firstOrFail();
        $revenueAccount = Account::where('code', '4101')->firstOrFail();

        $entry = $this->accounting->createJournalEntry(
            date: now()->format('Y-m-d'),
            description: 'قيد تحصيل اشتراكات نقداً',
            lines: [
                ['account_id' => $cashAccount->id, 'debit' => 1500.5500, 'credit' => 0],
                ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => 1500.5500],
            ],
            referenceNumber: 'JV-TEST-001'
        );

        $this->assertEquals('posted', $entry->status);
        $this->assertFalse($entry->isReversed());
        $this->assertEquals('JV-TEST-001', $entry->reference_number);

        // تنفيذ القيد العكسي
        $reversal = $this->accounting->reverseJournalEntry(
            entry: $entry,
            reason: 'خطأ في التوجيه المحاسبي'
        );

        $entry->refresh();
        $this->assertEquals('reversed', $entry->status);
        $this->assertTrue($entry->isReversed());
        $this->assertEquals($reversal->id, $entry->reversed_by_id);
        $this->assertEquals('خطأ في التوجيه المحاسبي', $entry->reversal_reason);

        $this->assertEquals('posted', $reversal->status);
        $this->assertEquals($entry->id, $reversal->reversal_of_id);
        $this->assertEquals('خطأ في التوجيه المحاسبي', $reversal->reversal_reason);

        // محاولة عكس القيد مرة ثانية يجب أن ترفض صراحة
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('تم عكسه وإلغاؤه مسبقاً');
        $this->accounting->reverseJournalEntry($entry, 'محاولة عكس ثانية');
    }

    /**
     * T-40 & T-42: رفض المبالغ السالبة والأسطر مزدوجة الطرفين
     */
    public function test_accounting_service_rejects_negative_amounts_and_dual_sided_lines(): void
    {
        $cashAccount = Account::where('code', '1102')->firstOrFail();
        $revenueAccount = Account::where('code', '4101')->firstOrFail();

        // 1. رفض المبالغ السالبة
        try {
            $this->accounting->createJournalEntry(
                date: now()->format('Y-m-d'),
                description: 'قيد سالب مرفوض',
                lines: [
                    ['account_id' => $cashAccount->id, 'debit' => -100, 'credit' => 0],
                    ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => -100],
                ]
            );
            $this->fail('يجب أن يفشل القيد المحاسبي ذو المبالغ السالبة.');
        } catch (Exception $e) {
            $this->assertStringContainsString('لا يجوز إدخال مبالغ سالبة', $e->getMessage());
        }

        // 2. رفض سطر يحمل مديناً ودائناً معاً
        try {
            $this->accounting->createJournalEntry(
                date: now()->format('Y-m-d'),
                description: 'سطر مزدوج مرفوض',
                lines: [
                    ['account_id' => $cashAccount->id, 'debit' => 100, 'credit' => 50],
                    ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => 50],
                ]
            );
            $this->fail('يجب أن يفشل السطر ذو الطرفين معاً.');
        } catch (Exception $e) {
            $this->assertStringContainsString('لا يجوز أن يحتوي السطر الواحد على مبلغ مدين ودائن', $e->getMessage());
        }
    }

    /**
     * T-42: رفض الترحيل على حسابات رئيسية مجملة لها حسابات فرعية
     */
    public function test_accounting_service_rejects_posting_to_header_accounts_with_children(): void
    {
        $headerAccount = Account::where('code', '11')->firstOrFail(); // الأصول المتداولة
        $revenueAccount = Account::where('code', '4101')->firstOrFail();

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('هو حساب رئيسي مجمل');

        $this->accounting->createJournalEntry(
            date: now()->format('Y-m-d'),
            description: 'ترحيل على حساب رئيسي مرفوض',
            lines: [
                ['account_id' => $headerAccount->id, 'debit' => 1000, 'credit' => 0],
                ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => 1000],
            ]
        );
    }
}

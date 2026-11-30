<?php

namespace Tests\Feature\Settings;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YearEndClosingBalanceSheetTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected AccountingService $accounting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::first() ?? User::factory()->create();
        $this->accounting = app(AccountingService::class);
    }

    /**
     * T-45: التحقق من عدم مضاعفة الميزانية العمومية بعد إقفال السنة المالية وتوليد القيد الافتتاحي
     */
    public function test_year_end_closing_does_not_double_balance_sheet_assets_or_equities(): void
    {
        // 1. تهيئة الحسابات المحاسبية
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        $capitalAcc = Account::firstOrCreate(['code' => '3101'], ['name' => 'المال الاحتياطي العام', 'type' => 'equity', 'is_active' => true]);
        $retainedAcc = Account::firstOrCreate(['code' => '3102'], ['name' => 'فائض النشاط المرحل', 'type' => 'equity', 'is_active' => true]);
        $revAcc = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $expAcc = Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        // 2. إنشاء السنوات المالية 2026 و 2027
        $period2026 = FinancialPeriod::create([
            'year' => 2026,
            'name' => 'السنة المالية 2026',
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'open',
        ]);

        $period2027 = FinancialPeriod::create([
            'year' => 2027,
            'name' => 'السنة المالية 2027',
            'starts_at' => '2027-01-01',
            'ends_at' => '2027-12-31',
            'start_date' => '2027-01-01',
            'end_date' => '2027-12-31',
            'status' => 'open',
        ]);

        // 3. قيد إثبات المال الاحتياطي (100,000 ج.م)
        $this->accounting->createJournalEntry(
            date: '2026-01-01',
            description: 'إثبات رأس المال والمال الاحتياطي',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 100000, 'credit' => 0],
                ['account_id' => $capitalAcc->id, 'debit' => 0, 'credit' => 100000],
            ]
        );

        // 4. قيد تحصيل إيرادات اشتراكات (50,000 ج.م)
        $this->accounting->createJournalEntry(
            date: '2026-06-15',
            description: 'تحصيل اشتراكات النصف الأول',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 50000, 'credit' => 0],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 50000],
            ]
        );

        // 5. قيد صرف مزايا ومصروفات (10,000 ج.م)
        $this->accounting->createJournalEntry(
            date: '2026-09-20',
            description: 'صرف مزايا تأمينية',
            lines: [
                ['account_id' => $expAcc->id, 'debit' => 10000, 'credit' => 0],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 10000],
            ]
        );

        // 6. التحقق من الميزانية العمومية قبل الإقفال في 2026-12-31
        // الأصول = 140,000 | الفائض = 40,000 | رأس المال = 100,000 | الإجمالي = 140,000
        $bs2026 = $this->actingAs($this->user)->get(route('reports.balance_sheet', ['as_of' => '2026-12-31']));
        $bs2026->assertStatus(200);
        $this->assertEquals(140000.0, $bs2026->viewData('totalAssets'));
        $this->assertEquals(40000.0, $bs2026->viewData('retainedEarnings'));
        $this->assertEquals(140000.0, $bs2026->viewData('totalLiabilitiesAndEquity'));

        // 7. تنفيذ إقفال السنة المالية 2026 مع خيار توليد القيد الافتتاحي للعام 2027
        $closeResp = $this->actingAs($this->user)->post(route('financial-periods.execute-closing', $period2026->id), [
            'closing_date' => '2026-12-31',
            'retained_earnings_account_id' => $retainedAcc->id,
            'generate_opening_entry' => true,
        ]);
        $closeResp->assertRedirect();

        // 8. التحقق الحاسم (T-45): الميزانية العمومية في 2027-01-02
        // يجب أن تظل الأصول 140,000 ج.م بالضبط ولا تتضاعف إلى 280,000 ج.م
        $bs2027 = $this->actingAs($this->user)->get(route('reports.balance_sheet', ['as_of' => '2027-01-02']));
        $bs2027->assertStatus(200);
        $this->assertEquals(140000.0, $bs2027->viewData('totalAssets'), 'يجب ألا تتضاعف أصول الميزانية العمومية بعد الإقفال والقيد الافتتاحي');
        $this->assertEquals(140000.0, $bs2027->viewData('totalLiabilitiesAndEquity'), 'يجب أن تظل الميزانية متزنة تماماً');
    }

    /**
     * FP-02: اختبار إقفال الحسابات الاسمية ذات الأرصدة الشاذة واستبعاد القيود المعكوسة (XC-02)
     */
    public function test_fp02_closing_handles_abnormal_balances_and_excludes_reversed_entries(): void
    {
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        $retainedAcc = Account::firstOrCreate(['code' => '3102'], ['name' => 'فائض النشاط المرحل', 'type' => 'equity', 'is_active' => true]);
        $revNormal = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $revAbnormal = Account::firstOrCreate(['code' => '4201'], ['name' => 'عائدات استثمار مستردة', 'type' => 'revenue', 'is_active' => true]);
        $expAcc = Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا', 'type' => 'expense', 'is_active' => true]);

        $period = FinancialPeriod::create([
            'year' => 2028,
            'name' => 'السنة المالية 2028',
            'starts_at' => '2028-01-01',
            'ends_at' => '2028-12-31',
            'status' => 'open',
        ]);

        // 1. إيراد عادي: دائن 20,000
        $this->accounting->createJournalEntry(
            date: '2028-03-01',
            description: 'إيراد عادي',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 20000, 'credit' => 0],
                ['account_id' => $revNormal->id, 'debit' => 0, 'credit' => 20000],
            ]
        );

        // 2. إيراد شاذ (مدين 2,000 بسبب رد/تسوية مبالغ فيها)
        $this->accounting->createJournalEntry(
            date: '2028-04-01',
            description: 'تسوية شاذة على إيراد مسترد',
            lines: [
                ['account_id' => $revAbnormal->id, 'debit' => 2000, 'credit' => 0],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 2000],
            ]
        );

        // 3. مصروف عادي: مدين 8,000
        $this->accounting->createJournalEntry(
            date: '2028-05-01',
            description: 'مصروفات فعلية',
            lines: [
                ['account_id' => $expAcc->id, 'debit' => 8000, 'credit' => 0],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 8000],
            ]
        );

        // 4. قيد معكوس (reversed) بمصروف 50,000 لا يجوز دخوله في الإقفال
        $revEntry = $this->accounting->createJournalEntry(
            date: '2028-06-01',
            description: 'قيد ملغى ومعكوس',
            lines: [
                ['account_id' => $expAcc->id, 'debit' => 50000, 'credit' => 0],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 50000],
            ]
        );
        $this->accounting->reverseJournalEntry($revEntry, 'إلغاء وعكس القيد الخاطئ');

        // تنفيذ الإقفال
        $resp = $this->actingAs($this->user)->post(route('financial-periods.execute-closing', $period->id), [
            'closing_date' => '2028-12-31',
            'retained_earnings_account_id' => $retainedAcc->id,
            'generate_opening_entry' => false,
        ]);
        $resp->assertRedirect();

        // فحص قيد الإقفال المتولد
        $closingEntry = \App\Models\JournalEntry::where('reference_type', FinancialPeriod::class)
            ->where('reference_id', $period->id)
            ->where('reference_number', "JV-CLS-2028")
            ->first();

        $this->assertNotNull($closingEntry, 'يجب توليد قيد إقفال السنة 2028');

        // الحساب الشاذ revAbnormal يجب أن يُقفل بجعله دائناً بـ 2,000
        $abnormalLine = $closingEntry->lines()->where('account_id', $revAbnormal->id)->first();
        $this->assertNotNull($abnormalLine);
        $this->assertEquals(2000.00, (float) $abnormalLine->credit);
        $this->assertEquals(0.00, (float) $abnormalLine->debit);

        // الحساب العادي revNormal يجب أن يُقفل بجعله مديناً بـ 20,000
        $normalRevLine = $closingEntry->lines()->where('account_id', $revNormal->id)->first();
        $this->assertNotNull($normalRevLine);
        $this->assertEquals(20000.00, (float) $normalRevLine->debit);
        $this->assertEquals(0.00, (float) $normalRevLine->credit);

        // حساب المصروف expAcc يجب أن يُقفل بـ 8,000 فقط (دون الـ 50,000 المعكوسة)
        $expLine = $closingEntry->lines()->where('account_id', $expAcc->id)->first();
        $this->assertNotNull($expLine);
        $this->assertEquals(8000.00, (float) $expLine->credit);

        // صافي الفائض المرحل = 20,000 (إيراد) - 2,000 (إيراد شاذ) - 8,000 (مصروف) = 10,000 دائن
        $retainedLine = $closingEntry->lines()->where('account_id', $retainedAcc->id)->first();
        $this->assertNotNull($retainedLine);
        $this->assertEquals(10000.00, (float) $retainedLine->credit);

        // توازن قيد الإقفال التام
        $totalDebit = $closingEntry->lines()->sum('debit');
        $totalCredit = $closingEntry->lines()->sum('credit');
        $this->assertEquals($totalDebit, $totalCredit);
        $this->assertEquals(20000.00, (float) $totalDebit);
    }
}

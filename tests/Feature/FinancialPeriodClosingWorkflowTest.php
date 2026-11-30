<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialPeriodClosingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected AccountingService $accounting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::first() ?? User::factory()->create(['name' => 'المحاسب المعتمد']);
        $this->accounting = app(AccountingService::class);
    }

    public function test_closing_wizard_displays_all_four_stages_and_audit_data(): void
    {
        $period = FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->user)->get(route('financial-periods.closing', $period->id));

        $response->assertStatus(200);
        $response->assertSee('معالج إقفال السنة المالية: 2026');
        $response->assertSee('المرحلة 1');
        $response->assertSee('المراجعة والتدقيق المالي');
        $response->assertSee('المرحلة 2');
        $response->assertSee('الاعتماد المالي والرقابي');
        $response->assertSee('المرحلة 3');
        $response->assertSee('تنفيذ الإقفال السنوي');
        $response->assertSee('المرحلة 4');
        $response->assertSee('الحزمة المالية الشاملة والقيود');
        $response->assertSee('تنفيذ الإقفال وترحيل قيود الحسابات الختامية الآن');
    }

    public function test_closing_execution_creates_balanced_entries_and_redirects_to_dossier(): void
    {
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي التجاري', 'type' => 'asset', 'is_active' => true]);
        $retainedAcc = Account::firstOrCreate(['code' => '3102'], ['name' => 'فائض النشاط المرحل', 'type' => 'equity', 'is_active' => true]);
        $revAcc = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $expAcc = Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $period2026 = FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);

        $period2027 = FinancialPeriod::create([
            'year' => 2027,
            'starts_at' => '2027-01-01',
            'ends_at' => '2027-12-31',
            'status' => 'open',
        ]);

        // حركات محاسبية خلال 2026:
        // إيراد اشتراكات: 100,000 دائن، 100,000 مدين بنك
        $this->accounting->createJournalEntry(
            date: '2026-06-30',
            description: 'تحصيل اشتراكات يونيو 2026',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 100000, 'credit' => 0],
                ['account_id' => $revAcc->id, 'debit' => 0, 'credit' => 100000],
            ]
        );

        // مصروف مزايا: 30,000 مدين، 30,000 دائن بنك
        $this->accounting->createJournalEntry(
            date: '2026-09-30',
            description: 'صرف مزايا تأمينية سبتمبر 2026',
            lines: [
                ['account_id' => $expAcc->id, 'debit' => 30000, 'credit' => 0],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 30000],
            ]
        );

        // تنفيذ الإقفال بالزر المستقل الصريح
        $response = $this->actingAs($this->user)->post(route('financial-periods.execute-closing', $period2026->id), [
            'closing_date' => '2026-12-31',
            'retained_earnings_account_id' => $retainedAcc->id,
            'generate_opening_entry' => true,
            'return_to_dossier' => 1,
        ]);

        // يجب التوجيه مباشرة إلى الحزمة المالية الشاملة (Dossier)
        $response->assertRedirect(route('financial-periods.dossier', $period2026->id));

        $period2026->refresh();
        $this->assertSame('closed', $period2026->status);

        // التحقق من قيد الإقفال السنوي
        $closingEntry = JournalEntry::where('reference_type', FinancialPeriod::class)
            ->where('reference_id', $period2026->id)
            ->where('reference_number', 'JV-CLS-2026')
            ->first();

        $this->assertNotNull($closingEntry);
        $this->assertSame('posted', $closingEntry->status);

        // توازن قيد الإقفال: إيراد 100,000 مدين == مصروف 30,000 + فائض 70,000 دائن
        $this->assertEquals(100000.00, (float) $closingEntry->lines()->sum('debit'));
        $this->assertEquals(100000.00, (float) $closingEntry->lines()->sum('credit'));

        // التحقق من القيد الافتتاحي للعام الجديد
        $openingEntry = JournalEntry::where('reference_type', FinancialPeriod::class)
            ->where('reference_id', $period2027->id)
            ->where('reference_number', 'JV-OPN-2027')
            ->first();

        $this->assertNotNull($openingEntry);
        // رصيد البنك المنقول 70,000 مدين == فائض النشاط 70,000 دائن
        $this->assertEquals(70000.00, (float) $openingEntry->lines()->sum('debit'));
        $this->assertEquals(70000.00, (float) $openingEntry->lines()->sum('credit'));
    }

    public function test_closing_dossier_renders_all_three_documents_with_financial_statements(): void
    {
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي التجاري', 'type' => 'asset', 'is_active' => true]);
        $retainedAcc = Account::firstOrCreate(['code' => '3102'], ['name' => 'فائض النشاط المرحل', 'type' => 'equity', 'is_active' => true]);

        $period = FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'open',
        ]);

        // تسجيل قيد الإقفال أثناء كون الفترة مفتوحة
        $this->accounting->createJournalEntry(
            date: '2025-12-31',
            description: 'قيد إقفال الحسابات الاسمية 2025',
            lines: [
                ['account_id' => $bankAcc->id, 'debit' => 50000, 'credit' => 0, 'memo' => 'مدين'],
                ['account_id' => $retainedAcc->id, 'debit' => 0, 'credit' => 50000, 'memo' => 'دائن'],
            ],
            referenceType: FinancialPeriod::class,
            referenceId: $period->id,
            referenceNumber: 'JV-CLS-2025'
        );

        // إقفال الفترة رسمياً
        $period->update([
            'status' => 'closed',
            'closed_at' => '2025-12-31 23:59:59',
        ]);

        $response = $this->actingAs($this->user)->get(route('financial-periods.dossier', $period->id));

        $response->assertStatus(200);
        // المستند 1: الميزانية العمومية وقائمة الإيرادات والمصروفات
        $response->assertSee('المستند (1 من 3)');
        $response->assertSee('قائمة المركز المالي (الميزانية العمومية الرسمية)');
        $response->assertSee('قائمة الإيرادات والمصروفات وصافي فائض النشاط');

        // المستند 2: ميزان المراجعة الختامي
        $response->assertSee('المستند (2 من 3)');
        $response->assertSee('ميزان المراجعة بالأرصدة والمجاميع للسنة المالية 2025');

        // المستند 3: إشعار قيد اليومية العامة المزدوج لإقفال السنة
        $response->assertSee('المستند (3 من 3)');
        $response->assertSee('إشعار قيد اليومية العامة المعتمد لإقفال الحسابات الاسمية السنوية');
        $response->assertSee('JV-CLS-2025');

        // البصمة الجنائية المشفرة
        $response->assertSee('البصمة الرقمية للتدقيق الجنائي المالي');
        $response->assertSee('SHA-256');

        // التوقيعات الرباعية
        $response->assertSee('المحاسب المختص');
        $response->assertSee('المدير المالي للصندوق');
        $response->assertSee('رئيس مجلس الإدارة');
    }

    public function test_financial_periods_index_shows_dossier_button_for_closed_period(): void
    {
        $period = FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'status' => 'closed',
        ]);

        $response = $this->actingAs($this->user)->get(route('financial-periods.index'));

        $response->assertStatus(200);
        $response->assertSee('الحزمة والقيود');
        $response->assertSee(route('financial-periods.dossier', $period->id));
    }
}

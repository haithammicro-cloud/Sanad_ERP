<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalEntryReversalTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Account $accountAsset;

    protected Account $accountExpense;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->user->roles()->attach($role);
        $this->actingAs($this->user);

        $this->accountAsset = Account::create([
            'code' => '1101',
            'name' => 'البنك الجاري',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $this->accountExpense = Account::create([
            'code' => '5101',
            'name' => 'مصروفات المزايا التأمينية',
            'type' => 'expense',
            'is_active' => true,
        ]);
    }

    public function test_journal_entry_can_be_reversed_with_inverted_lines_and_no_physical_deletion(): void
    {
        $accountingService = app(AccountingService::class);

        // 1. إنشاء قيد يدوي أصلي متزن بقيمة 25,000 ج.م
        $originalEntry = $accountingService->createJournalEntry(
            date: '2026-09-01',
            description: 'قيد إثبات مصروفات أصلية',
            lines: [
                ['account_id' => $this->accountExpense->id, 'debit' => 25000, 'credit' => 0, 'memo' => 'مدين مصروف'],
                ['account_id' => $this->accountAsset->id, 'debit' => 0, 'credit' => 25000, 'memo' => 'دائن بنك'],
            ]
        );

        $this->assertDatabaseHas('journal_entries', ['id' => $originalEntry->id]);
        $this->assertCount(2, $originalEntry->lines);

        // 2. عكس القيد
        $reverseEntry = $accountingService->reverseJournalEntry(
            entry: $originalEntry,
            reason: 'تصحيح قيد يدوي خاطئ بناءً على مراجعة التدقيق'
        );

        // 3. التحقق من بقاء القيد الأصلي دون أي حذف مادي
        $this->assertDatabaseHas('journal_entries', ['id' => $originalEntry->id]);
        $this->assertDatabaseCount('journal_entries', 2);
        $this->assertDatabaseCount('journal_entry_lines', 4);

        // 4. فحص اتزان القيد العكسي وانعكاس المدين والدائن
        $this->assertSame(JournalEntry::class, $reverseEntry->reference_type);
        $this->assertSame($originalEntry->id, (int) $reverseEntry->reference_id);

        $expenseLine = $reverseEntry->lines()->where('account_id', $this->accountExpense->id)->firstOrFail();
        $this->assertSame(0.0, (float) $expenseLine->debit);
        $this->assertSame(25000.0, (float) $expenseLine->credit);

        $assetLine = $reverseEntry->lines()->where('account_id', $this->accountAsset->id)->firstOrFail();
        $this->assertSame(25000.0, (float) $assetLine->debit);
        $this->assertSame(0.0, (float) $assetLine->credit);
    }

    public function test_cannot_reverse_the_same_entry_twice(): void
    {
        $accountingService = app(AccountingService::class);

        $originalEntry = $accountingService->createJournalEntry(
            date: '2026-09-01',
            description: 'قيد تجريبي للاختبار',
            lines: [
                ['account_id' => $this->accountExpense->id, 'debit' => 5000, 'credit' => 0],
                ['account_id' => $this->accountAsset->id, 'debit' => 0, 'credit' => 5000],
            ]
        );

        $accountingService->reverseJournalEntry($originalEntry, 'العكس الأول');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('تم عكسه وإلغاؤه مسبقاً');

        $accountingService->reverseJournalEntry($originalEntry, 'العكس الثاني غير المسموح');
    }

    public function test_destroy_route_performs_reversal_instead_of_physical_deletion(): void
    {
        $accountingService = app(AccountingService::class);

        $originalEntry = $accountingService->createJournalEntry(
            date: '2026-09-01',
            description: 'قيد مراد حذفه من واجهة المستخدم',
            lines: [
                ['account_id' => $this->accountExpense->id, 'debit' => 12000, 'credit' => 0],
                ['account_id' => $this->accountAsset->id, 'debit' => 0, 'credit' => 12000],
            ]
        );

        // استدعاء DELETE route بواسطة مدقق مالي مستقل (Maker-Checker)
        $auditor = User::factory()->create();
        $auditor->roles()->attach(Role::where('name', 'super_admin')->first());
        $this->actingAs($auditor);

        $response = $this->delete(route('journal_entries.destroy', $originalEntry->id), [
            'reason' => 'طلب إلغاء من مدير الحسابات',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // التأكد من بقاء القيد الأصلي في قاعدة البيانات
        $this->assertDatabaseHas('journal_entries', ['id' => $originalEntry->id]);
        $this->assertDatabaseCount('journal_entries', 2); // الأصلي + العكسي
    }

    public function test_cannot_reverse_system_journal_entry_via_destroy_route(): void
    {
        $accountingService = app(AccountingService::class);

        // قيد نظامي مرتبط بنموذج آخر
        $systemEntry = $accountingService->createJournalEntry(
            date: '2026-09-01',
            description: 'قيد نظامي لصرف مطالبة',
            lines: [
                ['account_id' => $this->accountExpense->id, 'debit' => 30000, 'credit' => 0],
                ['account_id' => $this->accountAsset->id, 'debit' => 0, 'credit' => 30000],
            ],
            referenceType: 'App\Models\BenefitClaim',
            referenceId: 999
        );

        $response = $this->delete(route('journal_entries.destroy', $systemEntry->id));
        $response->assertSessionHasErrors('error');

        // التأكد من عدم إنشاء أي قيد عكسي
        $this->assertDatabaseCount('journal_entries', 1);
    }
}

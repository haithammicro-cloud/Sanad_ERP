<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankingAndCareerTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($user);
    }

    public function test_can_store_bank_with_initial_return_rate_and_add_historical_return_rates(): void
    {
        $response = $this->post(route('banks.store'), [
            'name' => 'بنك مصر',
            'branch' => 'فرع قصر النيل',
            'account_type' => 'وديعة استثمارية',
            'account_number' => 'ACC-MISR-9988',
            'iban' => 'EG99MISR00000000009988',
            'current_balance' => 5000000.00,
            'initial_return_rate' => 18.50,
            'effective_from' => '2026-01-01',
            'return_period' => 'شهري',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('banks', ['account_number' => 'ACC-MISR-9988']);
        $bank = Bank::where('account_number', 'ACC-MISR-9988')->first();
        $this->assertNotNull($bank);
        $this->assertDatabaseHas('bank_return_rates', [
            'bank_id' => $bank->id,
            'rate' => 18.50,
        ]);

        // إضافة نسبة عائد جديدة متغيرة
        $res2 = $this->post(route('banks.return_rates.store', $bank->id), [
            'rate' => 19.75,
            'effective_from' => '2026-06-01',
            'return_period' => 'شهري',
            'notes' => 'رفع الفائدة بناء على قرار البنك المركزي',
        ]);

        $res2->assertRedirect();
        $this->assertDatabaseHas('bank_return_rates', [
            'bank_id' => $bank->id,
            'rate' => 19.75,
        ]);
        $this->assertEquals(2, $bank->returnRates()->count());
    }

    public function test_bnk01_bank_opening_balance_creates_journal_entry_and_matches_ledger_balance(): void
    {
        $response = $this->post(route('banks.store'), [
            'name' => 'بنك الإسكندرية',
            'branch' => 'فرع الإسكندرية الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-ALEX-1122',
            'iban' => 'EG99ALEX00000000001122',
            'current_balance' => 75000.00,
            'effective_from' => '2026-01-01',
        ]);

        $response->assertRedirect();
        $bank = Bank::where('account_number', 'ACC-ALEX-1122')->first();
        $this->assertNotNull($bank);

        // التحقق من إنشاء القيد الافتتاحي في اليومية العامة
        $journalEntry = \App\Models\JournalEntry::where('reference_type', Bank::class)
            ->where('reference_id', $bank->id)
            ->first();
        $this->assertNotNull($journalEntry);
        $this->assertEquals(75000.00, $journalEntry->lines()->where('account_id', $bank->account_id)->value('debit'));

        // التحقق من مطابقة رصيد البنك المشتق من الدفاتر مع الرصيد المسجل
        $this->assertEquals(75000.00, $bank->current_balance);
        $this->assertEquals(75000.00, $bank->balanceAsOf());
    }

    public function test_bnk02_checkbook_number_generation_does_not_collide_after_checkbook_deletion(): void
    {
        $bank = Bank::create([
            'name' => 'بنك دفاتر الشيكات',
            'branch' => 'فرع الأوبرا',
            'account_number' => 'ACC-BK-9988',
            'account_type' => 'جاري',
            'iban' => 'EG99OPERA0000000009988',
            'current_balance' => 100000,
        ]);

        // 1. إنشاء الدفتر الأول (يحصل على BK-{bank_id}-001)
        $res1 = $this->post(route('banks.checkbooks.store'), [
            'bank_id' => $bank->id,
            'start_check_number' => '100',
            'end_check_number' => '105',
        ]);
        $res1->assertRedirect();
        $firstBook = Checkbook::where('bank_id', $bank->id)->first();
        $this->assertNotNull($firstBook);
        $this->assertEquals("BK-{$bank->id}-001", $firstBook->book_number);

        // 2. حذف الدفتر الأول وشيكاته
        Check::where('checkbook_id', $firstBook->id)->delete();
        $firstBook->delete();
        $this->assertEquals(0, Checkbook::where('bank_id', $bank->id)->count());

        // 3. إنشاء دفتر جديد بعد الحذف: يجب ألا يتصادم مع الرقم 001 بل يولد الرقم التسلسلي التالي 002
        $res2 = $this->post(route('banks.checkbooks.store'), [
            'bank_id' => $bank->id,
            'start_check_number' => '110',
            'end_check_number' => '115',
        ]);
        $res2->assertRedirect();
        $secondBook = Checkbook::where('bank_id', $bank->id)->first();
        $this->assertNotNull($secondBook);
        $this->assertEquals("BK-{$bank->id}-002", $secondBook->book_number);
    }

    public function test_bnk03_checks_table_enforces_unique_check_number_per_bank_at_database_level(): void
    {
        $bankA = Bank::create([
            'name' => 'بنك التفرّد الأول',
            'branch' => 'فرع النادي',
            'account_number' => 'ACC-UNQ-01',
            'account_type' => 'جاري',
            'iban' => 'EG99UNQ0000000000001',
            'current_balance' => 10000,
        ]);

        $bankB = Bank::create([
            'name' => 'بنك التفرّد الثاني',
            'branch' => 'فرع الميدان',
            'account_number' => 'ACC-UNQ-02',
            'account_type' => 'جاري',
            'iban' => 'EG99UNQ0000000000002',
            'current_balance' => 10000,
        ]);

        $checkbookA = Checkbook::create([
            'bank_id' => $bankA->id,
            'bank_name' => $bankA->name,
            'book_number' => 'BK-UNQ-A',
            'start_check_number' => '500',
            'end_check_number' => '510',
            'total_checks' => 11,
            'status' => 'active',
        ]);

        $checkbookB = Checkbook::create([
            'bank_id' => $bankB->id,
            'bank_name' => $bankB->name,
            'book_number' => 'BK-UNQ-B',
            'start_check_number' => '500',
            'end_check_number' => '510',
            'total_checks' => 11,
            'status' => 'active',
        ]);

        // 1. إدراج الشيك رقم 500 للبنك A
        Check::create([
            'bank_id' => $bankA->id,
            'checkbook_id' => $checkbookA->id,
            'check_number' => '500',
            'status' => 'available',
        ]);

        // 2. إدراج نفس رقم الشيك 500 لبنك آخر مختلف B: ينجح لاختلاف البنك
        $checkB = Check::create([
            'bank_id' => $bankB->id,
            'checkbook_id' => $checkbookB->id,
            'check_number' => '500',
            'status' => 'available',
        ]);
        $this->assertNotNull($checkB->id);

        // 3. محاولة إدراج نفس رقم الشيك 500 لنفس البنك A: يجب أن تفشل على مستوى قيد قاعدة البيانات
        $this->expectException(\Illuminate\Database\QueryException::class);
        Check::create([
            'bank_id' => $bankA->id,
            'checkbook_id' => $checkbookA->id,
            'check_number' => '500',
            'status' => 'available',
        ]);
    }

    public function test_member_career_movement_updates_secondment_status_and_deduction_percentage(): void
    {
        // عضو عمره 35 سنة (الفئة 2: حصة العضو 5%، الحصة الكاملة للإعارة 13%)
        $member = Member::create([
            'employee_id' => 'EMP-MVT-101',
            'name' => 'إبراهيم حسن',
            'national_id' => '29101010100115',
            'birth_date' => Carbon::now()->subYears(35)->format('Y-m-d'),
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-01-01',
            'basic_salary' => 8000.00,
            'is_seconded' => false,
        ]);

        $this->assertFalse($member->is_seconded);
        $this->assertEquals(5.0, $member->deduction_percentage);

        // 1. تسجيل حركة إعارة لجهة خارجية
        $res1 = $this->post(route('members.career_movements.store', $member->id), [
            'movement_type' => 'secondment',
            'start_date' => '2026-01-01',
            'destination_entity' => 'وزارة النقل',
            'notes' => 'إعارة لمدة عام بقرار وزاري',
        ]);

        $res1->assertRedirect();
        $member->refresh();
        $this->assertTrue($member->is_seconded);
        $this->assertEquals(13.0, $member->deduction_percentage);

        // 2. تسجيل حركة إنهاء إعارة والعودة للعمل
        $res2 = $this->post(route('members.career_movements.store', $member->id), [
            'movement_type' => 'secondment_end',
            'start_date' => '2027-01-01',
            'notes' => 'انتهاء مدة الإعارة والعودة للهيئة',
        ]);

        $res2->assertRedirect();
        $member->refresh();
        $this->assertFalse($member->is_seconded);
        $this->assertEquals(5.0, $member->deduction_percentage);
    }

    public function test_check_tracking_update_sets_handed_over_and_cashed_statuses(): void
    {
        $bank = Bank::create([
            'name' => 'الأهلي المصري',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-NBE-7788',
            'iban' => 'EG77NBE00000000007788',
            'current_balance' => 100000.00,
        ]);

        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'start_check_number' => '1001',
            'end_check_number' => '1005',
            'total_checks' => 5,
            'status' => 'active',
            'book_number' => 'BK-01',
        ]);

        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '1001',
            'amount' => 15000.00,
            'writing_date' => '2026-02-01',
            'beneficiary_name' => 'عضو مستحق',
            'status' => 'issued',
        ]);

        // تسليم الشيك للمستفيد
        $res1 = $this->post(route('checks.tracking', $check->id), [
            'delivery_date' => '2026-02-05',
        ]);

        $res1->assertRedirect();
        $check->refresh();
        $this->assertEquals('handed_over', $check->status);
        $this->assertEquals('2026-02-05', $check->delivery_date->format('Y-m-d'));

        // مراجعة كشف الحساب البنكي (المرحلة 4) ثم صرف الشيك بنكياً (المرحلة 5)
        $check->update(['status' => 'bank_reviewed']);
        $res2 = $this->post(route('checks.tracking', $check->id), [
            'cashing_date' => '2026-02-10',
        ]);

        $res2->assertRedirect();
        $check->refresh();
        $this->assertEquals('cashed', $check->status);
        $this->assertEquals('2026-02-10', $check->cashing_date->format('Y-m-d'));
    }

    public function test_calc_08_bank_current_balance_is_derived_from_ledger_with_zero_variance(): void
    {
        $parent = \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'حسابات البنوك', 'type' => 'asset', 'is_active' => true]);
        $equity = \App\Models\Account::firstOrCreate(['code' => '3101'], ['name' => 'رأس المال / الفائض المتراكم', 'type' => 'equity', 'is_active' => true]);
        $revenue = \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $expense = \App\Models\Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك الإسكندرية',
            'branch' => 'فرع طلعت حرب',
            'account_type' => 'جاري',
            'account_number' => 'ACC-ALEX-1001',
            'iban' => 'EG00ALEX00000000001001',
            'current_balance' => 0.00,
        ]);

        $bankAccount = $bank->ensureAccount();
        $accounting = app(\App\Services\AccountingService::class);

        // 5 حركات بنكية متنوعة (إيداعات وسحوبات)
        // حركة 1: إيداع 10000.00
        $e1 = $accounting->createJournalEntry(
            date: '2026-09-01',
            description: 'حركة 1: إيداع بنكي',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 10000.00, 'credit' => 0, 'memo' => 'إيداع'],
                ['account_id' => $equity->id, 'debit' => 0, 'credit' => 10000.00, 'memo' => 'حقوق ملكية'],
            ]
        );

        // حركة 2: سحب/صرف 2500.00
        $e2 = $accounting->createJournalEntry(
            date: '2026-09-05',
            description: 'حركة 2: صرف بنكي',
            lines: [
                ['account_id' => $expense->id, 'debit' => 2500.00, 'credit' => 0, 'memo' => 'مصروف'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 2500.00, 'memo' => 'سحب بنكي'],
            ]
        );

        // حركة 3: إيداع اشتراكات 4200.00
        $e3 = $accounting->createJournalEntry(
            date: '2026-09-10',
            description: 'حركة 3: تحصيل اشتراكات',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 4200.00, 'credit' => 0, 'memo' => 'إيداع اشتراك'],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 4200.00, 'memo' => 'إيراد'],
            ]
        );

        // حركة 4: سحب مزايا 1800.00
        $e4 = $accounting->createJournalEntry(
            date: '2026-09-15',
            description: 'حركة 4: صرف مزايا',
            lines: [
                ['account_id' => $expense->id, 'debit' => 1800.00, 'credit' => 0, 'memo' => 'مصروف مزايا'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 1800.00, 'memo' => 'سحب بنكي'],
            ]
        );

        // حركة 5: إيداع إيرادات 350.50
        $e5 = $accounting->createJournalEntry(
            date: '2026-09-20',
            description: 'حركة 5: عائد استثماري',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 350.50, 'credit' => 0, 'memo' => 'إيداع عائد'],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 350.50, 'memo' => 'إيراد'],
            ]
        );

        // استخراج الرصيد المشتق من دفتر الأستاذ العام مباشرة عبر SQL
        $sqlDerivedBalance = (float) \Illuminate\Support\Facades\DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entry_lines.account_id', $bankAccount->id)
            ->selectRaw('SUM(journal_entry_lines.debit) - SUM(journal_entry_lines.credit) as bal')
            ->value('bal');

        // 10000 - 2500 + 4200 - 1800 + 350.50 = 10250.50
        $expectedBalance = 10250.50;
        $this->assertEquals($expectedBalance, $sqlDerivedBalance);

        // التحقق من أن المعروض على الموديل = المشتق من الدفتر بفارق صفر
        $bank->refresh();
        $this->assertEquals($expectedBalance, (float) $bank->current_balance);
        $this->assertEquals(0.00, abs((float) $bank->current_balance - $sqlDerivedBalance));
        $this->assertEquals($expectedBalance, (float) $bank->balanceAsOf('2026-09-30'));

        // التحقق من أن العمود المخزن في جدول banks تم تحديثه أيضاً ومطابق
        $dbStoredBalance = (float) \Illuminate\Support\Facades\DB::table('banks')->where('id', $bank->id)->value('current_balance');
        $this->assertEquals($expectedBalance, $dbStoredBalance);

        // عكس حركة 5 (350.50) والتحقق من التحديث الفوري المباشر بلا أي تأخير
        $accounting->reverseJournalEntry($e5, 'إلغاء قيد خاطئ');
        $bank->refresh();
        $expectedAfterReversal = 9900.00;
        $this->assertEquals($expectedAfterReversal, (float) $bank->current_balance);
        $this->assertEquals($expectedAfterReversal, (float) \Illuminate\Support\Facades\DB::table('banks')->where('id', $bank->id)->value('current_balance'));
    }

    public function test_bnk04_banks_routes_are_guarded_by_permission_gate(): void
    {
        $plainUser = User::factory()->create();

        // 1. مستخدم عادي بدون صلاحيات: يرفض بكود 403 لكافة المسارات
        $this->actingAs($plainUser)->get(route('banks.index'))->assertStatus(403);
        $this->actingAs($plainUser)->get(route('banks.export.all'))->assertStatus(403);
        $this->actingAs($plainUser)->post(route('banks.store'), [])->assertStatus(403);

        // 2. مستخدم بصلاحية المدير العام: يتاح له الوصول
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin)->get(route('banks.index'))->assertOk();
        $this->actingAs($admin)->get(route('banks.export.all'))->assertOk();
    }
}


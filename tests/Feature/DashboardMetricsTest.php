<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function getSuperAdmin(): User
    {
        $admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام']);
        $admin->roles()->syncWithoutDetaching([$role->id]);

        return $admin;
    }

    /**
     * DSH-01: اختبار عدم مضاعفة أرصدة البنوك بحساب الخزينة المشترك (1101)
     */
    public function test_dsh01_bank_balances_are_not_doubled_by_shared_treasury_account(): void
    {
        $admin = $this->getSuperAdmin();

        // 1. حساب الخزينة العام (1101)
        $treasuryAccount = Account::firstOrCreate(
            ['code' => '1101'],
            ['name' => 'حساب الخزينة والبنوك الرئيسي', 'type' => 'asset']
        );

        // 2. حسابات بنكين فرعيين
        $bankAAccount = Account::firstOrCreate(
            ['code' => '110101'],
            ['name' => 'بنك مصر - فرع الجيزة', 'type' => 'asset', 'parent_id' => $treasuryAccount->id]
        );
        $bankBAccount = Account::firstOrCreate(
            ['code' => '110102'],
            ['name' => 'البنك الأهلي - فرع قصر النيل', 'type' => 'asset', 'parent_id' => $treasuryAccount->id]
        );

        // 3. إنشاء البنكين وربطهما بالحسابات
        $bankA = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الجيزة',
            'account_number' => 'ACC-MISR-001',
            'account_type' => 'current',
            'account_id' => $bankAAccount->id,
            'iban' => 'EG00MISR001',
        ]);
        $bankB = Bank::create([
            'name' => 'البنك الأهلي',
            'branch' => 'قصر النيل',
            'account_number' => 'ACC-NBE-002',
            'account_type' => 'current',
            'account_id' => $bankBAccount->id,
            'iban' => 'EG00NBE002',
        ]);

        $balancingAccount = Account::firstOrCreate(
            ['code' => '3101'],
            ['name' => 'رأس مال الصندوق الاحتياطي', 'type' => 'equity']
        );

        // 4. تسجيل قيود: رصيد لبنك A (10,000) ورصيد لبنك B (20,000) ورصيد منفصل على 1101 (5,000)
        $entryA = JournalEntry::create([
            'entry_number' => 'JE-TEST-001',
            'date' => now()->format('Y-m-d'),
            'description' => 'إيداع بنك مصر',
            'status' => 'posted',
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $entryA->id,
            'account_id' => $bankAAccount->id,
            'debit' => 10000.00,
            'credit' => 0.00,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $entryA->id,
            'account_id' => $balancingAccount->id,
            'debit' => 0.00,
            'credit' => 10000.00,
        ]);

        $entryB = JournalEntry::create([
            'entry_number' => 'JE-TEST-002',
            'date' => now()->format('Y-m-d'),
            'description' => 'إيداع البنك الأهلي',
            'status' => 'posted',
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $entryB->id,
            'account_id' => $bankBAccount->id,
            'debit' => 20000.00,
            'credit' => 0.00,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $entryB->id,
            'account_id' => $balancingAccount->id,
            'debit' => 0.00,
            'credit' => 20000.00,
        ]);

        $entryTreasury = JournalEntry::create([
            'entry_number' => 'JE-TEST-003',
            'date' => now()->format('Y-m-d'),
            'description' => 'إيداع خزينة رئيسية منفصلة',
            'status' => 'posted',
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $entryTreasury->id,
            'account_id' => $treasuryAccount->id,
            'debit' => 5000.00,
            'credit' => 0.00,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $entryTreasury->id,
            'account_id' => $balancingAccount->id,
            'debit' => 0.00,
            'credit' => 5000.00,
        ]);

        // 5. استدعاء صفحة لوحة المعلومات
        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        $bankBalances = $response->viewData('bankBalances');
        $bankLabels = $response->viewData('bankLabels');

        // يجب أن يكون رصيد بنك مصر 10,000 فقط (دون إضافة رصيد الخزينة 5,000)
        // ويجب أن يكون رصيد البنك الأهلي 20,000 فقط
        $this->assertContains('بنك مصر', $bankLabels);
        $this->assertContains('البنك الأهلي', $bankLabels);

        $misrIndex = array_search('بنك مصر', $bankLabels);
        $nbeIndex = array_search('البنك الأهلي', $bankLabels);

        $this->assertEquals(10000.00, $bankBalances[$misrIndex]);
        $this->assertEquals(20000.00, $bankBalances[$nbeIndex]);
    }

    /**
     * DSH-02: اختبار استبعاد المتوفين والمنسحبين والمصروف لهم من قائمة مرشحي المعاش باللوحة
     */
    public function test_dsh02_retirement_eligible_members_excludes_deceased_withdrawn_and_settled_members(): void
    {
        $admin = $this->getSuperAdmin();

        // 1. عضو مؤهل ونشط (سن 63 عاماً)
        $eligibleMember = \App\Models\Member::create([
            'national_id' => '26301011234561',
            'name' => 'عضو مستحق للمعاش',
            'birth_date' => '1963-01-01',
            'hiring_date' => '1990-01-01',
            'join_date' => '1994-06-01',
        ]);

        // 2. عضو متوفى في الملاحظات (سن 64 عاماً)
        $deceasedMemberByNote = \App\Models\Member::create([
            'national_id' => '26201011234562',
            'name' => 'عضو متوفى مدون بالملاحظات',
            'birth_date' => '1962-01-01',
            'hiring_date' => '1990-01-01',
            'join_date' => '1994-06-01',
            'notes' => 'وفاة العضو بتاريخ سابق',
        ]);

        // 3. عضو صرف مستحقاته بالفعل (مطالبة معتمدة مدفوعة)
        $settledMember = \App\Models\Member::create([
            'national_id' => '26101011234563',
            'name' => 'عضو صرف مستحقاته',
            'birth_date' => '1961-01-01',
            'hiring_date' => '1990-01-01',
            'join_date' => '1994-06-01',
        ]);
        \App\Models\BenefitClaim::create([
            'member_id' => $settledMember->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => now()->format('Y-m-d'),
            'status' => 'paid',
            'calculated_amount' => 50000.00,
            'rule_version' => '1994-v1',
            'snapshot' => ['final_salary' => 5000],
        ]);

        // 4. عضو لديه مطالبة وفاة
        $deceasedMemberByClaim = \App\Models\Member::create([
            'national_id' => '26001011234564',
            'name' => 'عضو متوفى بمطالبة وفاة',
            'birth_date' => '1960-01-01',
            'hiring_date' => '1990-01-01',
            'join_date' => '1994-06-01',
        ]);
        \App\Models\BenefitClaim::create([
            'member_id' => $deceasedMemberByClaim->id,
            'case_type' => 'death',
            'reason' => 'وفاة أثناء الخدمة',
            'settlement_date' => now()->format('Y-m-d'),
            'status' => 'submitted',
            'calculated_amount' => 60000.00,
            'rule_version' => '1994-v1',
            'snapshot' => ['final_salary' => 6000],
        ]);

        // استدعاء لوحة المعلومات
        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        $retirementEligibles = $response->viewData('retirementEligibleMembers');
        $eligibleIds = $retirementEligibles->pluck('id')->all();

        // يجب أن يظهر فقط العضو المستحق النشط
        $this->assertContains($eligibleMember->id, $eligibleIds);
        $this->assertNotContains($deceasedMemberByNote->id, $eligibleIds);
        $this->assertNotContains($settledMember->id, $eligibleIds);
        $this->assertNotContains($deceasedMemberByClaim->id, $eligibleIds);
    }
}

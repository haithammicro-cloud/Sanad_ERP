<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BenefitClaim;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanadVerifyIntegrityCommandTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_integrity_command_passes_on_clean_balanced_ledger(): void
    {
        $accCash = Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $accRev = Account::create(['code' => '4101', 'name' => 'الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $entry = JournalEntry::create([
            'date' => '2026-09-01',
            'description' => 'قيد تحصيل اشتراكات متزن',
        ]);

        JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $accCash->id,
            'debit' => 1000.00,
            'credit' => 0.00,
        ]);

        JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $accRev->id,
            'debit' => 0.00,
            'credit' => 1000.00,
        ]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('توازن ميزان اليومية العامة التراكمي')
            ->expectsOutputToContain('اكتمل الفحص الجنائي المالي بنجاح')
            ->assertExitCode(0);
    }

    public function test_integrity_command_fails_when_ledger_is_unbalanced(): void
    {
        $accCash = Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $accRev = Account::create(['code' => '4101', 'name' => 'الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $entry = JournalEntry::create([
            'date' => '2026-09-01',
            'description' => 'قيد غير متزن عمداً للاختبار',
        ]);

        // إدخال خطوط غير متزنة
        JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $accCash->id,
            'debit' => 1000.00,
            'credit' => 0.00,
        ]);

        JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $accRev->id,
            'debit' => 0.00,
            'credit' => 800.00, // فارق 200
        ]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('تم رصد ثغرات محاسبية أو عدم اتزان')
            ->assertExitCode(1);
    }

    public function test_integrity_command_detects_self_approval_maker_checker_violations(): void
    {
        $member = Member::create([
            'membership_number' => 'MEM-MC-01',
            'national_id' => '29001015544332',
            'name' => 'عضو فحص الحوكمة',
            'birth_date' => '1975-01-01',
            'join_date' => '2000-01-01',
            'basic_salary' => 5000.00,
            'status' => 'active',
        ]);

        // مطالبة تم اعتمادها ذاتياً (created_by == approved_by)
        BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'اعتماد ذاتي مخالف',
            'settlement_date' => '2026-09-01',
            'status' => 'approved',
            'calculated_amount' => 50000.00,
            'rule_version' => 'v1',
            'snapshot' => ['result' => ['net_benefit' => 50000.00]],
            'created_by' => $this->user->id,
            'approved_by' => $this->user->id,
        ]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('تم رصد (1) معاملة تاريخية اعتمدت ذاتياً')
            ->assertExitCode(0); // يصدر تحذيراً WARN ولكن لا يكسر الميزان العام ما لم تكن هناك قيود شاذة
    }

    public function test_integrity_command_fails_when_active_voucher_has_no_active_journal_entry(): void
    {
        \App\Models\Voucher::create([
            'voucher_number' => 'REC-ORPHAN-001',
            'type' => 'receipt',
            'amount' => 500.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-01',
            'journal_entry_id' => null,
        ]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('تم رصد (1) سند نشط بلا قيد يومية حي')
            ->assertExitCode(1);
    }

    public function test_integrity_command_fails_when_journal_entry_references_missing_model(): void
    {
        $acc = Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $entry = JournalEntry::create([
            'date' => '2026-10-01',
            'description' => 'قيد معلق بمرجع مفقود',
            'reference_type' => Member::class,
            'reference_id' => 999999, // غير موجود
        ]);

        JournalEntryLine::create(['journal_entry_id' => $entry->id, 'account_id' => $acc->id, 'debit' => 100, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $entry->id, 'account_id' => $acc->id, 'debit' => 0, 'credit' => 100]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('تم رصد (1) قيد يومية معلق يشير لمرجع مفقود أو محذوف')
            ->assertExitCode(1);
    }

    public function test_integrity_command_fails_when_subscription_is_paid_without_active_journal_entry(): void
    {
        $member = Member::create([
            'membership_number' => 'MEM-SUB-01',
            'national_id' => '29001015544333',
            'name' => 'عضو فحص الاشتراكات',
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 6000.00,
            'status' => 'active',
        ]);

        \App\Models\MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => 2026,
            'month' => 10,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 5.0,
            'subscription_amount' => 300.00,
            'is_paid' => true,
            'journal_entry_id' => null, // مدفوع بدون قيد
        ]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('تم رصد (1) عملية مسددة بلا قيد يومية حي')
            ->assertExitCode(1);
    }

    public function test_integrity_command_fails_when_duplicate_active_journal_entries_exist_for_same_reference(): void
    {
        $acc = Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);

        $e1 = JournalEntry::create([
            'date' => '2026-10-01',
            'description' => 'قيد أول',
            'reference_type' => \App\Models\Loan::class,
            'reference_id' => 777,
        ]);
        JournalEntryLine::create(['journal_entry_id' => $e1->id, 'account_id' => $acc->id, 'debit' => 100, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $e1->id, 'account_id' => $acc->id, 'debit' => 0, 'credit' => 100]);

        $e2 = JournalEntry::create([
            'date' => '2026-10-01',
            'description' => 'قيد مكرر لنفس المعاملة',
            'reference_type' => \App\Models\Loan::class,
            'reference_id' => 777,
        ]);
        JournalEntryLine::create(['journal_entry_id' => $e2->id, 'account_id' => $acc->id, 'debit' => 100, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $e2->id, 'account_id' => $acc->id, 'debit' => 0, 'credit' => 100]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('تم رصد (1) مرجع تشغيلي يحمل أكثر من قيد يومية نشط')
            ->assertExitCode(1);
    }

    public function test_integrity_command_fails_when_unpaid_leave_payment_lacks_voucher(): void
    {
        $member = Member::create([
            'membership_number' => 'MEM-LV-01',
            'national_id' => '29001015544334',
            'name' => 'عضو فحص الإجازة',
            'birth_date' => '1982-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 7000.00,
            'status' => 'active',
        ]);

        $leave = \App\Models\MemberUnpaidLeave::create([
            'member_id' => $member->id,
            'request_number' => 'UL-2026-0099',
            'leave_type' => 'إجازة خاصة بدون مرتب',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'months_count' => 12,
            'basic_salary' => 7000.00,
            'contribution_percentage' => 10.0,
            'monthly_subscription_amount' => 700.00,
            'total_required_amount' => 8400.00,
            'paid_amount' => 700.00,
            'remaining_amount' => 7700.00,
            'payment_status' => 'partially_paid',
        ]);

        \App\Models\MemberUnpaidLeavePayment::create([
            'member_unpaid_leave_id' => $leave->id,
            'member_id' => $member->id,
            'payment_number' => 'RCP-TEST-001',
            'payment_date' => '2026-10-01',
            'amount' => 700.00,
            'voucher_id' => null, // دفعة بدون سند قبض
        ]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('تم رصد (1) حركة مالية منفذة بدون سند رسمي')
            ->assertExitCode(1);
    }
}

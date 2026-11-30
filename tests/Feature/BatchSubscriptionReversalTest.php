<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchSubscriptionReversalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '4101', 'name' => 'إيرادات اشتراكات', 'type' => 'revenue', 'is_active' => true]);
    }

    public function test_reverse_batch_subscriptions_for_full_month(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $type = SubscriptionType::create(['name' => 'اشتراك دوري']);
        $detail = SubscriptionDetail::create(['name' => 'اشتراك أساسي', 'subscription_type_id' => $type->id]);

        $m1 = Member::create([
            'national_id' => '29001011234561',
            'name' => 'عضو تجريبي 1',
            'basic_salary' => 5000,
        ]);
        $m2 = Member::create([
            'national_id' => '29001011234562',
            'name' => 'عضو تجريبي 2',
            'basic_salary' => 6000,
        ]);

        $bankAccount = fund_account('default_bank', '1101');
        $subAccount = fund_account('subscriptions_revenue', '4101');

        $entry = app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-10-31',
            description: 'إثبات اشتراكات شهر 10/2026',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 500, 'credit' => 0, 'memo' => 'بنك'],
                ['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 500, 'memo' => 'إيراد'],
            ]
        );

        $sub1 = MonthlySubscription::create([
            'member_id' => $m1->id,
            'year' => 2026,
            'month' => 10,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detail->id,
            'subscription_amount' => 200,
            'basic_salary' => 5000,
            'deduction_percentage' => 10.0,
            'is_paid' => true,
            'paid_at' => '2026-10-31',
            'journal_entry_id' => $entry->id,
        ]);

        $sub2 = MonthlySubscription::create([
            'member_id' => $m2->id,
            'year' => 2026,
            'month' => 10,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detail->id,
            'subscription_amount' => 300,
            'basic_salary' => 6000,
            'deduction_percentage' => 10.0,
            'is_paid' => true,
            'paid_at' => '2026-10-31',
            'journal_entry_id' => $entry->id,
        ]);

        $response = $this->post(route('subscriptions.reverse_batch'), [
            'scope' => 'month',
            'year' => 2026,
            'month' => 10,
            'reason' => 'عكس وإلغاء سداد كامل اشتراكات شهر 10-2026',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $sub1->refresh();
        $sub2->refresh();

        $this->assertFalse((bool) $sub1->is_paid);
        $this->assertFalse((bool) $sub2->is_paid);
        $this->assertNull($sub1->journal_entry_id);
        $this->assertNull($sub2->journal_entry_id);

        $entry->refresh();
        $this->assertSame('reversed', $entry->status);

        // Check reversal payment voucher
        $cancelVoucher = Voucher::where('type', 'payment')->where('amount', 500)->first();
        $this->assertNotNull($cancelVoucher);

        // Check audit log
        $audit = AuditLog::where('action', 'batch_reverse_subscriptions')->latest()->first();
        $this->assertNotNull($audit);
        $this->assertSame('month', $audit->metadata['scope']);
    }

    public function test_reverse_batch_subscriptions_for_specific_item(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $type = SubscriptionType::create(['name' => 'اشتراك دوري']);
        $detailFixed = SubscriptionDetail::create(['name' => 'اشتراك أساسي', 'subscription_type_id' => $type->id]);
        $detailVariable = SubscriptionDetail::create(['name' => 'اشتراك متغير', 'subscription_type_id' => $type->id]);

        $m1 = Member::create([
            'national_id' => '29001011234563',
            'name' => 'عضو تجريبي 3',
            'basic_salary' => 5000,
        ]);

        $bankAccount = fund_account('default_bank', '1101');
        $subAccount = fund_account('subscriptions_revenue', '4101');

        $entry = app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-10-31',
            description: 'إثبات اشتراكات شهر 10/2026',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 300, 'credit' => 0, 'memo' => 'بنك'],
                ['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 300, 'memo' => 'إيراد'],
            ]
        );

        $subFixed = MonthlySubscription::create([
            'member_id' => $m1->id,
            'year' => 2026,
            'month' => 10,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailFixed->id,
            'subscription_amount' => 100,
            'basic_salary' => 5000,
            'deduction_percentage' => 10.0,
            'is_paid' => true,
            'paid_at' => '2026-10-31',
            'journal_entry_id' => $entry->id,
        ]);

        $subVar = MonthlySubscription::create([
            'member_id' => $m1->id,
            'year' => 2026,
            'month' => 10,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailVariable->id,
            'subscription_amount' => 200,
            'basic_salary' => 5000,
            'deduction_percentage' => 10.0,
            'is_paid' => true,
            'paid_at' => '2026-10-31',
            'journal_entry_id' => $entry->id,
        ]);

        // Reverse only the variable subscription item
        $response = $this->post(route('subscriptions.reverse_batch'), [
            'scope' => 'item',
            'year' => 2026,
            'month' => 10,
            'subscription_detail_id' => $detailVariable->id,
            'reason' => 'عكس بند الاشتراك المتغير فقط',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $subFixed->refresh();
        $subVar->refresh();

        // Fixed must remain paid
        $this->assertTrue((bool) $subFixed->is_paid);
        $this->assertNotNull($subFixed->journal_entry_id);

        // Variable must be reversed
        $this->assertFalse((bool) $subVar->is_paid);
        $this->assertNull($subVar->journal_entry_id);
    }

    public function test_reverse_batch_subscriptions_for_specific_entry(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $type = SubscriptionType::create(['name' => 'اشتراك دوري']);
        $detail = SubscriptionDetail::create(['name' => 'اشتراك أساسي', 'subscription_type_id' => $type->id]);

        $m1 = Member::create([
            'national_id' => '29001011234564',
            'name' => 'عضو تجريبي 4',
            'basic_salary' => 5000,
        ]);

        $bankAccount = fund_account('default_bank', '1101');
        $subAccount = fund_account('subscriptions_revenue', '4101');

        $entry = app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-10-31',
            description: 'إثبات قيد مجمع 10/2026',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 250, 'credit' => 0, 'memo' => 'بنك'],
                ['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 250, 'memo' => 'إيراد'],
            ]
        );

        $sub = MonthlySubscription::create([
            'member_id' => $m1->id,
            'year' => 2026,
            'month' => 10,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detail->id,
            'subscription_amount' => 250,
            'basic_salary' => 5000,
            'deduction_percentage' => 5.0,
            'is_paid' => true,
            'paid_at' => '2026-10-31',
            'journal_entry_id' => $entry->id,
        ]);

        $response = $this->post(route('subscriptions.reverse_batch'), [
            'scope' => 'entry',
            'year' => 2026,
            'month' => 10,
            'journal_entry_id' => $entry->id,
            'reason' => 'عكس قيد مجمع محدد',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $sub->refresh();
        $this->assertFalse((bool) $sub->is_paid);
        $this->assertNull($sub->journal_entry_id);

        $entry->refresh();
        $this->assertSame('reversed', $entry->status);
    }

    public function test_reverse_member_month_with_shared_batch_journal_does_not_fail_status_or_double_reverse(): void
    {
        $admin = $this->createSuperAdmin();
        $creator = \App\Models\User::factory()->create();
        $this->actingAs($admin);

        $type = SubscriptionType::create(['name' => 'اشتراك دوري']);
        $detailBase = SubscriptionDetail::create(['name' => 'اشتراك أساسي', 'subscription_type_id' => $type->id]);
        $detailVar = SubscriptionDetail::create(['name' => 'اشتراك متغير', 'subscription_type_id' => $type->id]);

        $member = Member::create([
            'national_id' => '26611052300115',
            'name' => 'عبدالناصر محمود',
            'basic_salary' => 3283.57,
        ]);

        $bankAccount = fund_account('default_bank', '1101');
        $subAccount = fund_account('subscriptions_revenue', '4101');

        $entry = app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2023-03-31',
            description: 'إثبات اشتراكات شهر 3/2023',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 300, 'credit' => 0, 'memo' => 'بنك'],
                ['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 300, 'memo' => 'إيراد'],
            ]
        );

        $voucher = Voucher::create([
            'voucher_number' => 'REC-20230331-0001',
            'type' => 'receipt',
            'amount' => 300,
            'member_id' => $member->id,
            'payment_method' => 'bank_transfer',
            'voucher_date' => '2023-03-31',
            'journal_entry_id' => $entry->id,
            'created_by' => $creator->id,
        ]);

        $sub1 = MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => 2023,
            'month' => 3,
            'deduction_date' => '2023-03-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailBase->id,
            'subscription_amount' => 100,
            'basic_salary' => 3283.57,
            'deduction_percentage' => 7.0,
            'is_paid' => true,
            'paid_at' => '2023-03-31',
            'voucher_id' => $voucher->id,
            'journal_entry_id' => $entry->id,
            'created_by' => $creator->id,
        ]);

        $sub2 = MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => 2023,
            'month' => 3,
            'deduction_date' => '2023-03-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailVar->id,
            'subscription_amount' => 200,
            'basic_salary' => 3283.57,
            'deduction_percentage' => 5.0,
            'is_paid' => true,
            'paid_at' => '2023-03-31',
            'voucher_id' => $voucher->id,
            'journal_entry_id' => $entry->id,
            'created_by' => $creator->id,
        ]);

        // Also test single item when shared (triggers partial reversal createJournalEntry branch)
        $response = $this->post(route('subscriptions.reverse_member_month', $member->id), [
            'month' => 3,
            'year' => 2023,
            'subscription_ids' => [$sub1->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionMissing('error');

        $this->assertFalse((bool) $sub1->fresh()->is_paid);
        $this->assertTrue((bool) $sub2->fresh()->is_paid);

        // Partial reversal voucher = 100
        $this->assertSame(100.0, (float) Voucher::where('type', 'payment')->sum('amount'));

        // Now reverse the remaining item; its entry is no longer shared by any other paid sub,
        // wait: sub1 cleared its journal_entry_id, so only sub2 remains; reversing it reverses $entry cleanly.
        $response2 = $this->post(route('subscriptions.reverse_member_month', $member->id), [
            'month' => 3,
            'year' => 2023,
            'subscription_ids' => [$sub2->id],
        ]);
        $response2->assertRedirect();
        $response2->assertSessionHas('success');
        $this->assertFalse((bool) $sub2->fresh()->is_paid);
    }

    public function test_reverse_batch_for_member_statement_item_across_full_year_and_month(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $type = SubscriptionType::create(['name' => 'اشتراك متغير']);
        $detailTarget = SubscriptionDetail::create(['name' => 'حوافز 5%', 'subscription_type_id' => $type->id]);
        $detailOther = SubscriptionDetail::create(['name' => 'اشتراك أساسي', 'subscription_type_id' => $type->id]);

        $member = Member::create([
            'national_id' => '26611052300999',
            'name' => 'عضو كشف حساب',
            'basic_salary' => 4000,
        ]);
        $otherMember = Member::create([
            'national_id' => '26611052300888',
            'name' => 'عضو آخر',
            'basic_salary' => 4000,
        ]);

        $bankAccount = fund_account('default_bank', '1101');
        $subAccount = fund_account('subscriptions_revenue', '4101');

        $sharedEntry = app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-01-31',
            description: 'قيد مجمع شهر 1/2026',
            lines: [
                ['account_id' => $bankAccount->id, 'debit' => 300, 'credit' => 0, 'memo' => 'بنك'],
                ['account_id' => $subAccount->id, 'debit' => 0, 'credit' => 300, 'memo' => 'إيراد'],
            ]
        );

        $subJanTarget = MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => 2026,
            'month' => 1,
            'deduction_date' => '2026-01-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailTarget->id,
            'subscription_amount' => 100,
            'basic_salary' => 4000,
            'deduction_percentage' => 5.0,
            'is_paid' => true,
            'paid_at' => '2026-01-31',
            'journal_entry_id' => $sharedEntry->id,
        ]);

        $subFebTarget = MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => 2026,
            'month' => 2,
            'deduction_date' => '2026-02-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailTarget->id,
            'subscription_amount' => 150,
            'basic_salary' => 4000,
            'deduction_percentage' => 5.0,
            'is_paid' => true,
            'paid_at' => '2026-02-28',
        ]);

        $subJanOtherItem = MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => 2026,
            'month' => 1,
            'deduction_date' => '2026-01-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailOther->id,
            'subscription_amount' => 100,
            'basic_salary' => 4000,
            'deduction_percentage' => 7.0,
            'is_paid' => true,
            'paid_at' => '2026-01-31',
            'journal_entry_id' => $sharedEntry->id,
        ]);

        $subOtherMember = MonthlySubscription::create([
            'member_id' => $otherMember->id,
            'year' => 2026,
            'month' => 1,
            'deduction_date' => '2026-01-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detailTarget->id,
            'subscription_amount' => 100,
            'basic_salary' => 4000,
            'deduction_percentage' => 5.0,
            'is_paid' => true,
            'paid_at' => '2026-01-31',
            'journal_entry_id' => $sharedEntry->id,
        ]);

        $redirectUrl = route('members.statement', ['id' => $member->id, 'year' => 2026]) . '#tab-subscriptions';

        $response = $this->post(route('subscriptions.reverse_batch'), [
            'member_id' => $member->id,
            'scope' => 'item',
            'year' => 2026,
            'month' => 'all',
            'subscription_detail_id' => $detailTarget->id,
            'reason' => 'عكس بند حوافز 5% لكامل السنة للعضو',
            'redirect_to' => $redirectUrl,
        ]);

        $response->assertRedirect($redirectUrl);
        $response->assertSessionHas('success');

        $this->assertFalse((bool) $subJanTarget->fresh()->is_paid);
        $this->assertFalse((bool) $subFebTarget->fresh()->is_paid);
        $this->assertTrue((bool) $subJanOtherItem->fresh()->is_paid);
        $this->assertTrue((bool) $subOtherMember->fresh()->is_paid);
        $this->assertSame('posted', $sharedEntry->fresh()->status);

        // Member statement page itself loads and contains the new modal button
        $statementPage = $this->get(route('members.statement', ['id' => $member->id, 'year' => 2026]));
        $statementPage->assertOk();
        $statementPage->assertSee('memberBatchReversalModal');
        $statementPage->assertSee('إلغاء السداد بالقيد العكسي (لبند أو شهر كامل)');
    }
}

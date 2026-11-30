<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Member;
use App\Models\MemberSubscriptionEnrollment;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubscriptionEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_enrollment_calculates_and_receipts_the_first_subscription_claim(): void
    {
        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '4101', 'name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'عضو تأسيس',
            'birth_date' => '1990-01-01',
            'join_date' => '2026-09-05',
            'basic_salary' => 10000,
        ]);
        DB::table('contribution_rates')->insert([
            'age_category' => '20 إلى أقل من 40',
            'age_from' => 20,
            'age_to' => 39,
            'member_rate' => 5,
            'full_rate' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post(route('subscription-enrollments.store'), [
            'member_id' => $member->id,
            'first_payment_date' => '2026-09-05',
            'payment_method' => 'bank_transfer',
        ]);

        $response->assertRedirect();

        $enrollment = MemberSubscriptionEnrollment::firstOrFail();

        $this->assertSame(5500.0, $enrollment->initial_claim_amount);
        $this->assertSame('2026-09-05', $enrollment->start_date->toDateString());
        $this->assertSame(5500.0, Voucher::firstOrFail()->amount);
        $this->assertDatabaseHas('audit_logs', ['route_name' => 'subscription-enrollments.store']);

        // التحقق الجنائي المحاسبي: قيد اليومية متزن ومطابق لسند القبض ومسجل باسم العضو
        $entry = \App\Models\JournalEntry::where('reference_type', MemberSubscriptionEnrollment::class)
            ->where('reference_id', $enrollment->id)
            ->first();
        $this->assertNotNull($entry);
        $this->assertEquals(5500.00, $entry->lines()->where('account_id', Account::where('code', '1101')->first()->id)->value('debit'));
        $this->assertEquals(5500.00, $entry->lines()->where('account_id', Account::where('code', '4101')->first()->id)->value('credit'));
        $this->assertEquals($entry->lines()->sum('debit'), $entry->lines()->sum('credit'));
    }

    public function test_monthly_generation_ignores_members_without_active_enrollment(): void
    {
        $subType = \App\Models\SubscriptionType::create(['name' => 'أساسي', 'discount_percentage' => 5]);
        $subDetail = \App\Models\SubscriptionDetail::create(['subscription_type_id' => $subType->id, 'name' => 'عام']);

        $member = Member::create([
            'national_id' => '29001011234568',
            'name' => 'عضو بلا تأسيس',
            'birth_date' => '1990-01-01',
            'basic_salary' => 10000,
        ]);

        $this->post(route('subscriptions.generate'), [
            'month' => 9,
            'year' => 2026,
            'deduction_date' => '2026-09-01',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
        ])->assertRedirect();

        $this->assertDatabaseMissing('monthly_subscriptions', ['member_id' => $member->id]);
    }

    public function test_monthly_generation_successfully_generates_subscriptions_for_enrolled_members(): void
    {
        $subType = \App\Models\SubscriptionType::create(['name' => 'أساسي', 'discount_percentage' => 5]);
        $subDetail = \App\Models\SubscriptionDetail::create(['subscription_type_id' => $subType->id, 'name' => 'عام']);

        $member = Member::create([
            'national_id' => '29001011234599',
            'name' => 'عضو مسجل ونشط',
            'birth_date' => '1990-01-01',
            'join_date' => '2026-01-01',
            'basic_salary' => 10000.00,
        ]);

        MemberSubscriptionEnrollment::create([
            'member_id' => $member->id,
            'status' => 'active',
            'start_date' => '2026-01-01',
            'salary_at_enrollment' => 10000.00,
            'initial_claim_amount' => 5000.00,
            'age_rate_percentage' => 5.0,
            'applied_rates' => ['member_rate' => 5],
        ]);

        $response = $this->post(route('subscriptions.generate'), [
            'month' => 10,
            'year' => 2026,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $subType->id,
            'subscription_detail_id' => $subDetail->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $member->id,
            'month' => 10,
            'year' => 2026,
            'basic_salary' => 10000.00,
            'deduction_percentage' => 5.0,
            'subscription_amount' => 500.00,
        ]);
    }

    public function test_g2a_02_joining_fee_completion_establishes_subscription_trace_and_enrollment(): void
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $subType = \App\Models\SubscriptionType::firstOrCreate(['name' => 'نوع اشتراك تجريبي']);
        $subDetail = \App\Models\SubscriptionDetail::firstOrCreate(
            ['name' => 'بند اشتراك افتراضي'],
            ['subscription_type_id' => $subType->id]
        );

        $claim = \App\Models\MembershipClaim::create([
            'claim_number' => 'CLM-2026-G2A02',
            'national_id' => '29501011234577',
            'name' => 'عضو فحص أثر الانضمام',
            'basic_salary' => 5000.00,
            'join_date' => '2026-06-01',
            'birth_date' => '1995-01-01',
            'retirement_date' => '2055-01-01',
            'age_years' => 31,
            'remaining_years' => 29,
            'base_fee' => 2000.00,
            'variable_fee' => 4800.00,
            'total_fee' => 6800.00,
            'paid_amount' => 0.0,
            'status' => 'pending',
        ]);

        // سداد كامل رسوم الانضمام
        $response = $this->post(route('members.pending_claims.payment', $claim->id), [
            'amount' => '6800.00',
            'payment_date' => '2026-06-15',
            'receipt_number' => 'RCP-G2A02',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $member = Member::where('national_id', '29501011234577')->firstOrFail();

        // 1. التحقق من إنشاء تسجيلة اشتراك نشطة
        $enrollment = MemberSubscriptionEnrollment::where('member_id', $member->id)->first();
        $this->assertNotNull($enrollment, 'MemberSubscriptionEnrollment should be created on fee completion');
        $this->assertEquals('active', $enrollment->status);
        $this->assertEquals('2026-06-15', $enrollment->start_date->format('Y-m-d'));

        // 2. التحقق من تأسيس أول سطر اشتراك للشهر الأول من الانضمام (يونيو 2026) لمنع الفجوات
        $sub = \App\Models\MonthlySubscription::where('member_id', $member->id)
            ->where('year', 2026)
            ->where('month', 6)
            ->first();

        $this->assertNotNull($sub, 'First monthly subscription line should be created for joining month');
        $this->assertEquals(5000.00, (float) $sub->basic_salary);
        $this->assertFalse((bool) $sub->is_paid);
        $this->assertStringContainsString('اشتراك تأسيسي أول', $sub->notes);

        // 3. التحقق من سلامة الفحص الجنائي
        $exitCode = \Illuminate\Support\Facades\Artisan::call('sanad:verify-integrity');
        $this->assertSame(0, $exitCode);
    }
}

<?php

namespace Tests\Feature\Settings;

use App\Models\Account;
use App\Models\BenefitClaim;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\MembershipFee;
use App\Models\MonthlySubscription;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Database\Seeders\MembershipFeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BylawsComplianceVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::first() ?? $this->createSuperAdmin());

        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '1102', 'name' => 'الصندوق والعهدة', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '4101', 'name' => 'إيراد اشتراكات', 'type' => 'revenue', 'is_active' => true]);
        Account::create(['code' => '4102', 'name' => 'رسوم انضمام', 'type' => 'revenue', 'is_active' => true]);
        Account::create(['code' => '5101', 'name' => 'مزايا تأمينية', 'type' => 'expense', 'is_active' => true]);
        Account::create(['code' => '5105', 'name' => 'مصروفات إدارية', 'type' => 'expense', 'is_active' => true]);
    }

    public function test_cash_payment_above_100_egp_is_rejected_per_article_18(): void
    {
        // محاولة صرف 150 ج.م نقداً (المادة 18 تحدد 100 ج.م كحد أقصى للصرف النقدي)
        $response = $this->post(route('vouchers.store'), [
            'type' => 'payment',
            'amount' => 150.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-15',
            'notes' => 'شراء أدوات مكتبية نقداً',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertEquals(0, Voucher::where('payment_method', 'cash')->where('amount', 150)->count());

        // صرف 100 ج.م نقداً مسموح به
        $validResponse = $this->post(route('vouchers.store'), [
            'type' => 'payment',
            'amount' => 100.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-15',
            'notes' => 'صرف نثريات بالحد الأقصى',
        ]);

        $validResponse->assertRedirect();
        $this->assertDatabaseHas('vouchers', [
            'type' => 'payment',
            'payment_method' => 'cash',
            'amount' => 100.00,
        ]);
    }

    public function test_benefit_claim_approval_is_blocked_if_previous_year_fixed_subscriptions_are_below_5_5_million(): void
    {
        $member = Member::create([
            'national_id' => '29001018888888',
            'name' => 'عضو فحص الموارد',
            'join_date' => '2010-01-01',
            'hiring_date' => '2010-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 10000,
        ]);

        // اشتراكات السنة السابقة (2025) بلغت 3 ملايين فقط (أقل من الحد اللائحي 5.5 مليون)
        MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 12,
            'year' => 2025,
            'basic_salary' => 10000,
            'deduction_percentage' => 5,
            'subscription_amount' => 3000000,
            'is_paid' => true,
        ]);

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تقاعد 2026',
            'settlement_date' => '2026-05-01',
            'status' => 'submitted',
            'calculated_amount' => 200000.00,
            'rule_version' => 'bylaw_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 200000.00]],
        ]);

        $approver = $this->createSuperAdmin();
        $this->actingAs($approver);

        $response = $this->from(route('benefits.claims.show', $claim))->post(route('benefits.claims.approve', $claim));

        // يجب رفض الاعتماد لعدم استيفاء الموارد السنوية للسنة السابقة، مع رسالة نموذج واضحة بدل 422
        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('benefit_claims', [
            'id' => $claim->id,
            'status' => 'submitted',
        ]);
    }

    public function test_loan_monthly_delay_penalty_accumulates_per_month_of_delay_per_article_17(): void
    {
        $member = Member::create([
            'national_id' => '29001017777777',
            'name' => 'عضو فحص غرامات القروض',
            'join_date' => '2015-01-01',
            'hiring_date' => '2015-01-01',
            'birth_date' => '1985-01-01',
            'basic_salary' => 8000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'requested_loan_amount' => 12000,
            'interest_rate' => 12.5,
            'duration_months' => 12,
            'total_amount_with_interest' => 13500,
            'monthly_installment' => 1125,
            'first_installment' => 1125,
            'loan_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 1000.00,
            'interest_amount' => 125.00,
            'delay_penalty' => 0.00,
            'due_date' => '2026-08-01',
            'status' => 'pending',
        ]);

        // 1. فحص التأخير بعد شهرين (في 2026-10-01)
        Carbon::setTestNow(Carbon::parse('2026-10-01'));

        $response = $this->post(route('loans.penalties'));
        $response->assertRedirect();

        $installment->refresh();
        $this->assertEquals('delayed', $installment->status);
        // الغرامة = 1000 * (12.5% * 2 شهرين) = 250.00 ج.م
        $this->assertEquals(250.00, (float) $installment->delay_penalty);

        // 2. فحص التأخير بعد شهر إضافي (في 2026-11-01: 3 أشهر تأخير)
        Carbon::setTestNow(Carbon::parse('2026-11-01'));

        $this->post(route('loans.penalties'));
        $installment->refresh();
        // الغرامة تتراكم: 1000 * (12.5% * 3 أشهر) = 375.00 ج.م
        $this->assertEquals(375.00, (float) $installment->delay_penalty);

        Carbon::setTestNow();
    }

    public function test_membership_fees_table_matches_article_4_schedule_per_byl_08(): void
    {
        (new MembershipFeeSeeder)->run();

        // يجب أن يحتوي الجدول على 40 صفاً للأعمار من 21 إلى 60
        $this->assertEquals(40, MembershipFee::count());

        // التحقق من عينات دقيقة وفق جدول المادة 4 من اللائحة
        $fee21 = MembershipFee::where('age', 21)->firstOrFail();
        $this->assertEquals(0.00, (float) $fee21->multiplier_months);
        $this->assertEquals(39, $fee21->remaining_years);

        $fee22 = MembershipFee::where('age', 22)->firstOrFail();
        $this->assertEquals(0.02, (float) $fee22->multiplier_months);
        $this->assertEquals(38, $fee22->remaining_years);

        $fee30 = MembershipFee::where('age', 30)->firstOrFail();
        $this->assertEquals(1.79, (float) $fee30->multiplier_months);
        $this->assertEquals(30, $fee30->remaining_years);

        $fee40 = MembershipFee::where('age', 40)->firstOrFail();
        $this->assertEquals(3.48, (float) $fee40->multiplier_months);
        $this->assertEquals(20, $fee40->remaining_years);

        $fee43 = MembershipFee::where('age', 43)->firstOrFail();
        $this->assertEquals(3.77, (float) $fee43->multiplier_months);
        $this->assertEquals(17, $fee43->remaining_years);

        $fee50 = MembershipFee::where('age', 50)->firstOrFail();
        $this->assertEquals(3.27, (float) $fee50->multiplier_months);
        $this->assertEquals(10, $fee50->remaining_years);

        $fee59 = MembershipFee::where('age', 59)->firstOrFail();
        $this->assertEquals(0.62, (float) $fee59->multiplier_months);
        $this->assertEquals(1, $fee59->remaining_years);

        $fee60 = MembershipFee::where('age', 60)->firstOrFail();
        $this->assertEquals(0.00, (float) $fee60->multiplier_months);
        $this->assertEquals(0, $fee60->remaining_years);
    }

    public function test_loan_delay_penalty_can_be_configured_to_flat_on_overdue_total(): void
    {
        // 1. تفعيل خيار الحساب المقطوع على إجمالي المتأخرات
        Setting::updateOrCreate(
            ['key' => 'loan_delay_calculation_mode'],
            ['value' => 'flat_on_overdue_total', 'display_name' => 'طريقة احتساب غرامة التأخير', 'type' => 'text', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'loan_delay_base'],
            ['value' => 'principal', 'display_name' => 'وعاء احتساب غرامة التأخير', 'type' => 'text', 'effective_from' => '2026-01-01']
        );

        $member = Member::create([
            'national_id' => '29001016666666',
            'name' => 'عضو فحص الغرامة المقطوعة',
            'join_date' => '2015-01-01',
            'hiring_date' => '2015-01-01',
            'birth_date' => '1985-01-01',
            'basic_salary' => 8000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'requested_loan_amount' => 12000,
            'interest_rate' => 12.5,
            'duration_months' => 12,
            'total_amount_with_interest' => 13500,
            'monthly_installment' => 1125,
            'first_installment' => 1125,
            'loan_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 1000.00,
            'interest_amount' => 125.00,
            'delay_penalty' => 0.00,
            'due_date' => '2026-07-01',
            'status' => 'pending',
        ]);

        // بعد 3 أشهر تأخير (في 2026-10-01)
        Carbon::setTestNow(Carbon::parse('2026-10-01'));

        $this->post(route('loans.penalties'))->assertRedirect();

        $installment->refresh();
        // في النمط المقطوع: 1000 * 12.5% = 125.00 ج.م فقط (دون ضرب في عدد الأشهر 3)
        $this->assertEquals(125.00, (float) $installment->delay_penalty);

        // 2. فحص نمط احتساب الغرامة على إجمالي القسط شاملاً الفائدة
        Setting::updateOrCreate(
            ['key' => 'loan_delay_base'],
            ['value' => 'total', 'display_name' => 'وعاء احتساب غرامة التأخير', 'type' => 'text', 'effective_from' => '2026-01-01']
        );
        $this->post(route('loans.penalties'))->assertRedirect();

        $installment->refresh();
        // على الإجمالي (1000 + 125 = 1125): 1125 * 12.5% = 140.63 ج.م
        $this->assertEquals(140.63, (float) $installment->delay_penalty);

        Carbon::setTestNow();
    }

    public function test_both_delay_penalty_and_opportunity_cost_can_be_applied_jointly_with_independent_toggles(): void
    {
        $member = Member::create([
            'national_id' => '29001018888888',
            'name' => 'عضو فحص الخصم المشترك للغرامة والاستثمار',
            'join_date' => '2015-01-01',
            'hiring_date' => '2015-01-01',
            'birth_date' => '1985-01-01',
            'basic_salary' => 8000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'requested_loan_amount' => 12000,
            'interest_rate' => 12.5,
            'duration_months' => 12,
            'total_amount_with_interest' => 13500,
            'monthly_installment' => 1125,
            'first_installment' => 1125,
            'loan_date' => '2026-01-01',
            'status' => 'active',
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 1000.00,
            'interest_amount' => 125.00,
            'delay_penalty' => 0.00,
            'due_date' => '2026-08-01',
            'status' => 'pending',
        ]);

        // بعد شهرين تأخير في 2026-10-01
        Carbon::setTestNow(Carbon::parse('2026-10-01'));

        // 1. تفعيل كلا الخيارين معاً (غرامة 5% + استثمار 12.5%) على أصل المبلغ
        Setting::updateOrCreate(
            ['key' => 'enable_loan_delay_penalty'],
            ['value' => '1', 'display_name' => 'تفعيل تطبيق غرامة التأخير', 'type' => 'boolean', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'loan_delay_penalty_percentage'],
            ['value' => '5.00', 'display_name' => 'نسبة غرامة التأخير', 'type' => 'decimal', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'enable_loan_opportunity_cost'],
            ['value' => '1', 'display_name' => 'تفعيل تطبيق معدل استثمار الفرصة البديلة', 'type' => 'boolean', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'loan_delay_rate'],
            ['value' => '12.50', 'display_name' => 'معدل الفرصة البديلة', 'type' => 'decimal', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'loan_delay_calculation_mode'],
            ['value' => 'monthly_cumulative', 'display_name' => 'طريقة الحساب', 'type' => 'text', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'loan_delay_base'],
            ['value' => 'principal', 'display_name' => 'وعاء الخصم', 'type' => 'text', 'effective_from' => '2026-01-01']
        );

        $this->post(route('loans.penalties'))->assertRedirect();
        $installment->refresh();

        // الحساب: غرامة التأخير (1000 * 5% * 2 = 100) + استثمار الفرصة البديلة (1000 * 12.5% * 2 = 250) = 350.00
        $this->assertEquals(350.00, (float) $installment->delay_penalty);

        // 2. فحص التحويل إلى وعاء إجمالي المتأخرات (total = 1000 + 125 = 1125)
        Setting::updateOrCreate(
            ['key' => 'loan_delay_base'],
            ['value' => 'total', 'display_name' => 'وعاء الخصم', 'type' => 'text', 'effective_from' => '2026-01-01']
        );
        $this->post(route('loans.penalties'))->assertRedirect();
        $installment->refresh();

        // الحساب: غرامة (1125 * 5% * 2 = 112.50) + استثمار (1125 * 12.5% * 2 = 281.25) = 393.75
        $this->assertEquals(393.75, (float) $installment->delay_penalty);

        // 3. تعطيل استثمار الفرصة البديلة والإبقاء على غرامة التأخير فقط (على أصل المبلغ)
        Setting::updateOrCreate(
            ['key' => 'loan_delay_base'],
            ['value' => 'principal', 'display_name' => 'وعاء الخصم', 'type' => 'text', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'enable_loan_opportunity_cost'],
            ['value' => '0', 'display_name' => 'تفعيل تطبيق معدل استثمار الفرصة البديلة', 'type' => 'boolean', 'effective_from' => '2026-01-01']
        );
        $this->post(route('loans.penalties'))->assertRedirect();
        $installment->refresh();

        // الحساب: غرامة فقط (1000 * 5% * 2 = 100.00)
        $this->assertEquals(100.00, (float) $installment->delay_penalty);

        // 4. تعطيل الاثنين معاً
        Setting::updateOrCreate(
            ['key' => 'enable_loan_delay_penalty'],
            ['value' => '0', 'display_name' => 'تفعيل تطبيق غرامة التأخير', 'type' => 'boolean', 'effective_from' => '2026-01-01']
        );
        $this->post(route('loans.penalties'))->assertRedirect();
        $installment->refresh();

        $this->assertEquals(0.00, (float) $installment->delay_penalty);

        Carbon::setTestNow();
    }
}

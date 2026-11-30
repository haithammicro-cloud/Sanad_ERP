<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\PaymentMethod;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use App\Reports\Subscriptions\MemberStatementReport;
use App\Services\MemberHistoricalMatrixService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MemberHistoricalSubscriptionsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected SubscriptionType $fixedType;

    protected SubscriptionType $variableType;

    protected SubscriptionDetail $basicDetail;

    protected SubscriptionDetail $varDetail;

    protected Account $bankAccount;

    protected Account $cashAccount;

    protected Account $subsRevenueAccount;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        $this->bankAccount = Account::create([
            'code' => '1101',
            'name' => 'البنوك',
            'type' => 'asset',
            'nature' => 'debit',
            'is_active' => true,
        ]);

        $this->cashAccount = Account::create([
            'code' => '1102',
            'name' => 'الصندوق والعهدة النقدية',
            'type' => 'asset',
            'nature' => 'debit',
            'is_active' => true,
        ]);

        $this->subsRevenueAccount = Account::create([
            'code' => '4101',
            'name' => 'إيرادات الاشتراكات',
            'type' => 'revenue',
            'nature' => 'credit',
            'is_active' => true,
        ]);

        // تحديث ربط طرق الدفع بالحسابات النشطة
        if (PaymentMethod::where('code', 'bank_transfer')->exists()) {
            PaymentMethod::where('code', 'bank_transfer')->update(['account_id' => $this->bankAccount->id]);
        }
        if (PaymentMethod::where('code', 'cash')->exists()) {
            PaymentMethod::where('code', 'cash')->update(['account_id' => $this->cashAccount->id]);
        }

        $this->variableType = SubscriptionType::create(['name' => 'الاشتراكات المتغيرة']);
        $this->fixedType = SubscriptionType::create(['name' => 'الاشتراكات الثابتة']);

        $this->basicDetail = SubscriptionDetail::create([
            'subscription_type_id' => $this->fixedType->id,
            'name' => 'المرتب الاساسي',
        ]);

        $this->varDetail = SubscriptionDetail::create([
            'subscription_type_id' => $this->variableType->id,
            'name' => 'المرتب المتغير',
        ]);

        foreach ([2009, 2010, (int) date('Y')] as $yr) {
            FinancialPeriod::firstOrCreate(
                ['year' => $yr],
                ['starts_at' => "{$yr}-01-01", 'ends_at' => "{$yr}-12-31", 'status' => 'open']
            );
        }
    }

    public function test_pre_join_date_historical_subscriptions_appear_in_matrix_print_statement_and_annual_report(): void
    {
        $member = Member::create([
            'national_id' => '28209231234567',
            'name' => 'عضو تاريخي قبل تاريخ الانضمام المسجل',
            'hiring_date' => '2005-09-23',
            'join_date' => '2020-12-31',
            'basic_salary' => 3247.78,
            'gender' => 'male',
        ]);

        $je = JournalEntry::create([
            'date' => '2026-11-10',
            'reference_number' => 'JE-HIST-2009',
            'description' => 'سداد اشتراك 2009',
            'status' => 'posted',
        ]);

        // اشتراك مسدد بالكامل في 2009 شهر 1 (ثابت + متغير)
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $this->fixedType->id,
            'subscription_detail_id' => $this->basicDetail->id,
            'year' => 2009,
            'month' => 1,
            'basic_salary' => 577.67,
            'deduction_percentage' => 3.00,
            'subscription_amount' => 17.33,
            'is_paid' => true,
            'paid_at' => '2026-11-10',
            'journal_entry_id' => $je->id,
        ]);

        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $this->variableType->id,
            'subscription_detail_id' => $this->varDetail->id,
            'year' => 2009,
            'month' => 1,
            'basic_salary' => 577.67,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 21.21,
            'is_paid' => true,
            'paid_at' => '2026-11-10',
            'journal_entry_id' => $je->id,
        ]);

        // اشتراك مقيد غير مسدد بعد في 2010 شهر 3
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $this->fixedType->id,
            'subscription_detail_id' => $this->basicDetail->id,
            'year' => 2010,
            'month' => 3,
            'basic_salary' => 600.00,
            'deduction_percentage' => 3.00,
            'subscription_amount' => 18.00,
            'is_paid' => false,
        ]);

        $matrixService = app(MemberHistoricalMatrixService::class);
        $matrix = $matrixService->getMemberMatrix($member);

        // 1. التحقق من ظهور 2009 و 2010 وعدم إسقاطهما كـ pre_service
        $this->assertEquals('paid', $matrix['heatmapMatrix'][2009][1]['status']);
        $this->assertEquals(38.54, round($matrix['heatmapMatrix'][2009][1]['amount'], 2));
        $this->assertEquals(38.54, round($matrix['yearlySummaries'][2009]['paid_amount'], 2));

        $this->assertEquals('unpaid', $matrix['heatmapMatrix'][2010][3]['status']);
        $this->assertEquals(18.00, round($matrix['heatmapMatrix'][2010][3]['amount'], 2));
        $this->assertEquals(18.00, round($matrix['yearlySummaries'][2010]['unpaid_amount'], 2));

        $this->assertEquals(56.54, round($matrix['totalContributionsAll'], 2));
        $this->assertEquals(38.54, round($matrix['totalPaidAmountAll'], 2));
        $this->assertEquals(18.00, round($matrix['totalUnpaidAmountAll'], 2));

        // 2. التحقق من كشف الحساب الشامل #tab-matrix وواجهة الزر الموحد بدون أزرار حفظ لكل شهر
        $stmtResp = $this->get(route('members.statement', ['id' => $member->id, 'year' => 2010]));
        $stmtResp->assertOk();
        $stmtResp->assertSee('38.54');
        $stmtResp->assertSee('غير مسدد: 18.00 ج.م');
        $stmtResp->assertSee('btnSaveFullYearBottom', false);
        $stmtResp->assertDontSee('btnSaveRow_1', false);
        $stmtResp->assertDontSee('btnEditRow_1', false);

        // 3. التحقق من كشف الحساب الشامل A4
        $printResp = $this->get(route('members.print_statement', $member->id));
        $printResp->assertOk();
        $printResp->assertSee('2009');
        $printResp->assertSee('2010');
        $printResp->assertSee('38.54');

        // 4. التحقق من بيان الاشتراكات السنوي المعتمد (ثابت / متغير) حتى بدون full_archive
        $annualResp = $this->get(route('members.reports.annual_subscriptions', $member->id));
        $annualResp->assertOk();
        $annualResp->assertSee('2009');
        $annualResp->assertSee('17.33');
        $annualResp->assertSee('21.21');
        $annualResp->assertSee('2010');
        $annualResp->assertSee('مقيد غير مسدد: 18.00 ج.م');
    }

    public function test_clear_member_cache_with_integer_id_clears_timestamped_matrix_cache(): void
    {
        $member = Member::create([
            'national_id' => '28301011234567',
            'name' => 'عضو اختبار مسح الكاش بالرقم',
            'join_date' => '2015-01-01',
            'basic_salary' => 4000.00,
        ]);
        $member->refresh();

        $service = app(MemberHistoricalMatrixService::class);
        $first = $service->getMemberMatrix($member);
        $this->assertEquals(0.0, $first['totalContributionsAll']);

        // إدراج اشتراك ثم مسح الكاش بتمرير ID فقط (int)
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $this->fixedType->id,
            'subscription_detail_id' => $this->basicDetail->id,
            'year' => 2016,
            'month' => 4,
            'basic_salary' => 4000.00,
            'deduction_percentage' => 3.00,
            'subscription_amount' => 125.00,
            'is_paid' => true,
        ]);

        MemberHistoricalMatrixService::clearMemberCache($member->id);

        $refreshed = $service->getMemberMatrix($member);
        $this->assertEquals(125.00, round($refreshed['totalContributionsAll'], 2));
    }

    public function test_single_save_year_and_single_pay_year_button_post_ledger_and_update_matrix_and_reports(): void
    {
        $member = Member::create([
            'national_id' => '28405051234567',
            'name' => 'عضو حفظ وسداد السنة بزر واحد',
            'hiring_date' => '2008-01-01',
            'join_date' => '2020-01-01',
            'basic_salary' => 3500.00,
        ]);

        // 1. حفظ كامل سنة 2010 (12 شهراً دفعة واحدة)
        $monthsPayload = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthsPayload[$m] = [
                'deduction_date' => sprintf('2010-%02d-01', $m),
                'items' => [
                    $this->basicDetail->id => 20.00,
                    $this->varDetail->id => 30.00,
                ],
            ];
        }

        $saveResp = $this->post(route('subscriptions.save_member_year', $member->id), [
            'year' => 2010,
            'months' => $monthsPayload,
        ]);
        $saveResp->assertRedirect(route('members.statement', ['id' => $member->id, 'year' => 2010]).'#tab-subscriptions');
        $saveResp->assertSessionHas('success');

        $this->assertEquals(24, MonthlySubscription::where('member_id', $member->id)->where('year', 2010)->count());
        $this->assertEquals(600.00, (float) MonthlySubscription::where('member_id', $member->id)->where('year', 2010)->sum('subscription_amount'));

        // 2. سداد وترحيل كافة مستحقات سنة 2010 دفعة واحدة باستخدام خزينة الصندوق (cash -> 1102)
        $payResp = $this->post(route('subscriptions.pay_member_year', $member->id), [
            'year' => 2010,
            'payment_method' => 'cash',
            'payment_date' => '2026-11-10',
        ]);
        $payResp->assertRedirect(route('members.statement', ['id' => $member->id, 'year' => 2010]).'#tab-subscriptions');
        $payResp->assertSessionHas('success');

        $paidCount = MonthlySubscription::where('member_id', $member->id)
            ->where('year', 2010)
            ->where('is_paid', true)
            ->count();
        $this->assertEquals(24, $paidCount);

        // التحقق من توجيه القيود لحساب الصندوق 1102 المرتبط بطريقة الدفع cash
        $entryIds = MonthlySubscription::where('member_id', $member->id)
            ->where('year', 2010)
            ->pluck('journal_entry_id')
            ->filter()
            ->all();
        $this->assertCount(24, $entryIds);
        $debitCashTotal = (float) DB::table('journal_entry_lines')
            ->whereIn('journal_entry_id', $entryIds)
            ->where('account_id', $this->cashAccount->id)
            ->sum('debit');
        $this->assertEquals(600.00, $debitCashTotal);

        // التحقق من التأثير الفوري في مصفوفة الـ 32 عاماً وفي التقرير السنوي المعتمد
        $matrix = app(MemberHistoricalMatrixService::class)->getMemberMatrix($member);
        $this->assertEquals(600.00, round($matrix['yearlySummaries'][2010]['paid_amount'], 2));
        $this->assertEquals(12, $matrix['yearlySummaries'][2010]['paid_months']);

        $annualResp = $this->get(route('members.reports.annual_subscriptions', $member->id));
        $annualResp->assertOk();
        $annualResp->assertSee('2010');
        $annualResp->assertSee('240.00'); // 12 * 20 ثابت
        $annualResp->assertSee('360.00'); // 12 * 30 متغير
        $annualResp->assertSee('600.00');
    }

    public function test_official_member_statement_report_includes_members_beyond_first_200(): void
    {
        DB::table('members')->insert([
            'id' => 3169,
            'national_id' => '28501011234567',
            'name' => 'عضو رقم 3169 في التقرير الرسمي',
            'basic_salary' => 3000.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $report = app(MemberStatementReport::class);
        $filters = $report->filters();
        $memberOptions = $filters[0]->getOptions();

        $this->assertArrayHasKey(3169, $memberOptions);
    }
}

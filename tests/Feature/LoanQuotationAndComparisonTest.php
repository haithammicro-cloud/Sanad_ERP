<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoanQuotationAndComparisonTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createSuperAdmin();
        $this->actingAs($this->user);

        $dept = Department::create(['name' => 'إدارة الكباري المركزية']);

        $this->member = Member::create([
            'name' => 'أحمد إبراهيم محمد',
            'national_id' => '28001011234567',
            'membership_number' => 'MEM-9988',
            'code' => '9988',
            'department_id' => $dept->id,
            'job_title' => 'مهندس أول مشروعات',
            'basic_salary' => 8500.00,
            'hiring_date' => Carbon::parse('2005-03-01'),
            'join_date' => Carbon::parse('2005-04-01'),
        ]);

        // إضافة اشتراكات مسددة (100,000 ج.م -> الحد الأقصى للقرض 75% = 75,000 ج.م)
        DB::table('monthly_subscriptions')->insert([
            'member_id' => $this->member->id,
            'basic_salary' => 8500.00,
            'subscription_amount' => 100000.00,
            'deduction_percentage' => 7.00,
            'is_paid' => 1,
            'year' => 2025,
            'month' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_loan_create_screen_displays_comprehensive_member_data_and_tiers(): void
    {
        $response = $this->get(route('loans.create', ['member' => $this->member->id]));

        $response->assertStatus(200);
        $response->assertSee('أحمد إبراهيم محمد');
        $response->assertSee('28001011234567');
        $response->assertSee('إدارة الكباري المركزية');
        $response->assertSee('مهندس أول مشروعات');
        $response->assertSee('8,500.00'); // الأجر الأساسي
        $response->assertSee('100,000.00'); // الاشتراكات المسددة
        $response->assertSee('75,000.00'); // الحد الأقصى 75%
        $response->assertSee('عروض ومقارنة مدد التقسيط (من 12 إلى 36 شهراً)');
        $response->assertSee('طباعة بيان مقارنة مدد القرض للعضو');
        $response->assertSee('tier_row_12', false);
        $response->assertSee('tier_row_36', false);
    }

    public function test_loan_quotation_print_renders_all_tiers_and_acknowledgement(): void
    {
        $response = $this->get(route('loans.quotation.print', [
            'memberId' => $this->member->id,
            'amount' => 50000,
        ]));

        $response->assertStatus(200);
        $response->assertSee('بيان عروض وبدائل مدد سداد القرض');
        $response->assertSee('أحمد إبراهيم محمد');
        $response->assertSee('50,000.00'); // أصل القرض محل المقارنة
        $response->assertSee('12 شهراً');
        $response->assertSee('36 شهراً');
        $response->assertSee('إقرار واختيار العضو المقترض');
        $response->assertSee('قسم القروض والسلف');
    }

    public function test_pensionable_wage_simulation_returns_valid_json_on_member_search(): void
    {
        $response = $this->postJson(route('settings.pensionable_wage_rules.simulate'), [
            'member_id' => $this->member->id,
            'settlement_date' => '2026-11-15',
            'calculation_method' => 'latest_effective',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'member' => [
                'name' => 'أحمد إبراهيم محمد',
            ],
        ]);
    }

    public function test_pensionable_wage_simulation_returns_json_error_for_non_existent_member(): void
    {
        $response = $this->postJson(route('settings.pensionable_wage_rules.simulate'), [
            'member_id' => 999999,
            'settlement_date' => '2026-11-15',
            'calculation_method' => 'latest_effective',
        ]);

        $response->assertStatus(404);
        $response->assertJson([
            'status' => 'error',
        ]);
    }
}

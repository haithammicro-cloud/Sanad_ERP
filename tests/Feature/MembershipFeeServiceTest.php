<?php

namespace Tests\Feature;

use App\Models\MembershipFee;
use App\Models\Role;
use App\Models\User;
use App\Services\MembershipFeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipFeeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mf01_membership_fee_service_calculates_founder_fee_without_variable_multiplier(): void
    {
        $service = app(MembershipFeeService::class);

        // عضو مؤسس التحق في يوليو 1994 براتب 1000
        $result = $service->calculateJoiningFee(
            birthDate: '1970-01-01',
            joinDate: '1994-07-01',
            wageAtJoin: 1000.0,
            asOfDate: '1994-07-01'
        );

        $this->assertTrue($result['is_founder']);
        $this->assertEquals(0.0, $result['multiplier']);
        $this->assertEquals(500.0, $result['base_fee']);
        $this->assertEquals(0.0, $result['variable_fee']);
        $this->assertEquals(500.0, $result['total_fee']);
    }

    public function test_mf01_membership_fee_service_calculates_regular_joiner_with_variable_multiplier_and_custom_rule(): void
    {
        $service = app(MembershipFeeService::class);

        // إنشاء شريحة رسوم انضمام في جدول membership_fees
        // عمر 40 سنة => متبقي 20 سنة للتقاعد
        MembershipFee::create([
            'age' => 40,
            'remaining_years' => 20,
            'multiplier_months' => 1.75,
        ]);

        // عضو التحق وعمره 40 سنة براتب 4000
        $result = $service->calculateJoiningFee(
            birthDate: '1986-01-01',
            joinDate: '2026-01-01',
            wageAtJoin: 4000.0,
            asOfDate: '2026-01-01'
        );

        $this->assertFalse($result['is_founder']);
        $this->assertEquals(20, $result['remaining_years']);
        $this->assertEquals(1.75, $result['multiplier']);
        $this->assertEquals(2000.0, $result['base_fee']); // 4000 * 0.5
        $this->assertEquals(7000.0, $result['variable_fee']); // 4000 * 1.75
        $this->assertEquals(9000.0, $result['total_fee']);
        $this->assertEquals(9000.0, $result['total_joining_fee']);
    }

    public function test_mf01_member_controller_delegates_to_membership_fee_service_via_ajax_endpoint(): void
    {
        $role = Role::firstOrCreate(['name' => 'hr_staff'], ['display_name' => 'شؤون أعضاء']);
        $perm = \App\Models\Permission::firstOrCreate(['name' => 'members.view'], ['display_name' => 'عرض الأعضاء']);
        $role->permissions()->sync([$perm->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        MembershipFee::create([
            'age' => 30,
            'remaining_years' => 30,
            'multiplier_months' => 0.80,
        ]);

        // استدعاء نقطة النهاية calculateInitialFee بالرقم القومي (تاريخ الميلاد 1996 = سن 30 في 2026)
        $response = $this->actingAs($user)->postJson(route('members.calculate_fee'), [
            'national_id' => '29605151234567',
            'join_date' => '2026-05-15',
            'basic_salary' => 5000,
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'birth_date',
            'retirement_date',
            'exact_years_remaining',
            'base_half_month_fee',
            'variable_fee',
            'total_joining_fee',
        ]);
        $this->assertEquals('2500.00', $response->json('base_half_month_fee'));
        $this->assertEquals('6500.00', $response->json('total_joining_fee'));
    }

    public function test_mf02_linear_interpolation_with_month_fractions_and_day_rounding(): void
    {
        $service = app(MembershipFeeService::class);

        // إنشاء شريحتين متتاليتين: سن 27 (متبقي 33) = 0.98، وسن 28 (متبقي 32) = 1.20
        MembershipFee::create(['age' => 27, 'remaining_years' => 33, 'multiplier_months' => 0.98]);
        MembershipFee::create(['age' => 28, 'remaining_years' => 32, 'multiplier_months' => 1.20]);

        // تاريخ ميلاد 1999-07-14، تاريخ انضمام 2026-11-30 => 27 سنة و 4 شهور و 16 يوماً => تُجبر إلى 5 شهور
        $result = $service->calculateJoiningFee(
            birthDate: '1999-07-14',
            joinDate: '2026-11-30',
            wageAtJoin: 1100.0,
            asOfDate: '2026-11-30'
        );

        $this->assertSame(27, $result['age_years']);
        $this->assertSame(5, $result['extra_months']);
        $this->assertSame(33, $result['remaining_years']);
        $this->assertEquals(0.98, $result['base_multiplier']);
        $this->assertEquals(1.20, $result['next_multiplier']);
        $this->assertEquals(0.22, $result['multiplier_diff']);
        $this->assertEquals(1.0717, $result['applied_multiplier']);
        $this->assertEquals(550.00, $result['base_fee']);
        $this->assertEquals(1178.83, $result['variable_fee']);
        $this->assertEquals(1728.83, $result['total_joining_fee']);
    }

    public function test_mf03_print_claim_renders_payment_details_and_bank_info(): void
    {
        $admin = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($admin);

        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الجاري', 'type' => 'asset']);

        \App\Models\Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'العاصمة',
            'account_number' => '0093070621919400019',
            'account_type' => 'current',
            'iban' => 'EG390003000930706219194000190',
            'account_id' => 1,
            'is_active' => true,
        ]);

        $claim = \App\Models\MembershipClaim::create([
            'claim_number' => 'CLM-2026-TEST01',
            'name' => 'عبدالرحمن سعيد مصطفى محمد',
            'national_id' => '29907142200311',
            'basic_salary' => 1100.00,
            'fixed_fee_months' => 0.5,
            'base_fee' => 550.00,
            'multiplier' => 1.07,
            'variable_fee' => 1178.83,
            'total_fee' => 1728.83,
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);

        $response = $this->get(route('members.pending_claims.print', $claim->id));

        $response->assertOk();
        $response->assertSee('قنوات وبيانات السداد المعتمدة رسمياً');
        $response->assertSee('0093070621919400019');
        $response->assertSee('البنك الأهلي المصري');
        $response->assertSee('عبدالرحمن سعيد مصطفى محمد');
    }

    public function test_mf04_disabling_month_interpolation_setting_uses_base_multiplier_only(): void
    {
        $service = app(MembershipFeeService::class);

        MembershipFee::create(['age' => 27, 'remaining_years' => 33, 'multiplier_months' => 0.98]);
        MembershipFee::create(['age' => 28, 'remaining_years' => 32, 'multiplier_months' => 1.20]);

        // 1) عند تعطيل خيار الاستيفاء الخطي في الإعدادات
        \App\Models\Setting::updateOrCreate(
            ['key' => 'membership_fee_interpolate_months'],
            ['value' => '0', 'display_name' => 'احتساب أثر كسور الشهور', 'type' => 'boolean']
        );

        $resultDisabled = $service->calculateJoiningFee(
            birthDate: '1999-07-14',
            joinDate: '2026-11-30',
            wageAtJoin: 1100.0,
            asOfDate: '2026-11-30'
        );

        $this->assertFalse($resultDisabled['interpolate_months']);
        $this->assertEquals(0.98, $resultDisabled['multiplier']);
        $this->assertEquals(0.98, $resultDisabled['applied_multiplier']);
        $this->assertEquals(550.00, $resultDisabled['base_fee']);
        $this->assertEquals(1078.00, $resultDisabled['variable_fee']); // 1100 * 0.98
        $this->assertEquals(1628.00, $resultDisabled['total_joining_fee']);

        // 2) عند تفعيل خيار الاستيفاء الخطي في الإعدادات
        \App\Models\Setting::updateOrCreate(
            ['key' => 'membership_fee_interpolate_months'],
            ['value' => '1', 'display_name' => 'احتساب أثر كسور الشهور', 'type' => 'boolean']
        );

        $resultEnabled = $service->calculateJoiningFee(
            birthDate: '1999-07-14',
            joinDate: '2026-11-30',
            wageAtJoin: 1100.0,
            asOfDate: '2026-11-30'
        );

        $this->assertTrue($resultEnabled['interpolate_months']);
        $this->assertEquals(1.0717, $resultEnabled['multiplier']);
        $this->assertEquals(1.0717, $resultEnabled['applied_multiplier']);
        $this->assertEquals(550.00, $resultEnabled['base_fee']);
        $this->assertEquals(1178.83, $resultEnabled['variable_fee']);
        $this->assertEquals(1728.83, $resultEnabled['total_joining_fee']);
    }

    public function test_mf05_settings_update_route_can_toggle_month_interpolation(): void
    {
        $admin = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($admin);

        // إرسال طلب الحفظ مع تعطيل الـ checkbox
        $responseDisable = $this->post(route('settings.update'), [
            'has_membership_fee_settings' => '1',
            'settings' => [
                'new_member_fixed_fee_months' => '0.50',
                'base_salary_date' => '2024-01-01',
                // لا يوجد membership_fee_interpolate_months لأنه unchecked
            ],
        ]);

        $responseDisable->assertSessionHasNoErrors();
        $this->assertEquals('0', \App\Models\Setting::where('key', 'membership_fee_interpolate_months')->value('value'));

        // إرسال طلب الحفظ مع تفعيل الـ checkbox
        $responseEnable = $this->post(route('settings.update'), [
            'has_membership_fee_settings' => '1',
            'settings' => [
                'new_member_fixed_fee_months' => '0.50',
                'base_salary_date' => '2024-01-01',
                'membership_fee_interpolate_months' => '1',
            ],
        ]);

        $responseEnable->assertSessionHasNoErrors();
        $this->assertEquals('1', \App\Models\Setting::where('key', 'membership_fee_interpolate_months')->value('value'));
    }
}


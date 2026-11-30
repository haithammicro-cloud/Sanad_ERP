<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\MembershipFee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipFeesBatchUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);
    }

    public function test_can_batch_update_membership_fees(): void
    {
        $fee1 = MembershipFee::create([
            'age' => 25,
            'remaining_years' => 35,
            'multiplier_months' => 0.54,
        ]);

        $fee2 = MembershipFee::create([
            'age' => 26,
            'remaining_years' => 34,
            'multiplier_months' => 0.77,
        ]);

        $fee3 = MembershipFee::create([
            'age' => 27,
            'remaining_years' => 33,
            'multiplier_months' => 0.98,
        ]);

        $payload = [
            'effective_from' => '2026-11-01',
            'fees' => [
                [
                    'id' => $fee1->id,
                    'age' => 25,
                    'remaining_years' => 35,
                    'multiplier_months' => 0.60, // تم تعديل المضاعف
                ],
                [
                    'id' => $fee2->id,
                    'age' => 26,
                    'remaining_years' => 34,
                    'multiplier_months' => 0.85, // تم تعديل المضاعف
                ],
                [
                    'id' => $fee3->id,
                    'age' => 27,
                    'remaining_years' => 33,
                    'multiplier_months' => 1.05, // تم تعديل المضاعف
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->put(route('settings.membershipFees.batchUpdate'), $payload);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('settings.index', ['tab' => 'subscriptions']));

        $fee1->refresh();
        $fee2->refresh();
        $fee3->refresh();

        $this->assertEquals(0.60, (float) $fee1->multiplier_months);
        $this->assertEquals(0.85, (float) $fee2->multiplier_months);
        $this->assertEquals(1.05, (float) $fee3->multiplier_months);

        $this->assertEquals('2026-11-01', $fee1->effective_from);
        $this->assertEquals('2026-11-01', $fee2->effective_from);
        $this->assertEquals('2026-11-01', $fee3->effective_from);

        // التحقق من توثيق سجلات التدقيق
        $this->assertTrue(
            AuditLog::where('action', 'membership_fee.updated')->count() >= 3
        );
    }

    public function test_batch_update_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->put(route('settings.membershipFees.batchUpdate'), [
            'fees' => [
                [
                    'id' => 99999, // غير موجود
                    'age' => -5,
                    'remaining_years' => 30,
                    'multiplier_months' => 200, // يتجاوز 120
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['fees.0.id', 'fees.0.age', 'fees.0.multiplier_months']);
    }

    public function test_settings_subscriptions_tab_renders_batch_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('settings.index', ['tab' => 'subscriptions']));
        $response->assertOk();
        $response->assertSee('batchMembershipFeesForm');
        $response->assertSee('حفظ كافة الشرائح دفعة واحدة');
        $response->assertSee('تاريخ سريان التعديلات للدفعة');
    }
}

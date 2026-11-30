<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\MonthlyClosing;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodClosingConcurrencyGuardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_execute_closing_on_already_closed_month_is_rejected(): void
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام الأعلى']);
        $user->roles()->attach($role->id);

        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 4,
            'starts_at' => '2026-04-01',
            'ends_at' => '2026-04-30',
            'status' => 'closed',
            'closed_at' => now(),
            'closed_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('monthly_closings.execute', $closing->id), [
            'closing_notes' => 'محاولة إغلاق مكررة',
        ]);

        $response->assertSessionHas('error', 'هذا الشهر مغلق بالفعل.');
    }

    public function test_reopen_on_already_open_month_is_rejected(): void
    {
        $user = User::factory()->create();
        $perm = Permission::where('name', 'financial_period.reopen')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'auditor'], ['display_name' => 'مراجع الحسابات']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 4,
            'starts_at' => '2026-04-01',
            'ends_at' => '2026-04-30',
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)->post(route('monthly_closings.reopen', $closing->id), [
            'reopen_reason' => 'إعادة فتح شهر مفتوح أصلاً',
        ]);

        $response->assertSessionHas('error', 'الشهر غير مغلق.');
    }

    public function test_execute_closing_on_already_closed_financial_period_is_rejected(): void
    {
        $user = User::factory()->create();
        $perm = Permission::where('name', 'financial_period.close')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'finance_manager'], ['display_name' => 'المدير المالي']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $period = FinancialPeriod::create([
            'year' => 2025,
            'starts_at' => '2025-01-01',
            'ends_at' => '2025-12-31',
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $retainedAcc = Account::firstOrCreate(['code' => '3102'], ['name' => 'فائض النشاط المرحل', 'type' => 'equity', 'is_active' => true]);

        $response = $this->actingAs($user)->post(route('financial-periods.execute-closing', $period->id), [
            'closing_date' => '2025-12-31',
            'retained_earnings_account_id' => $retainedAcc->id,
        ]);

        $response->assertSessionHas('error', 'هذه السنة المالية مقفلة بالفعل مسبقاً.');
    }

    public function test_reopen_on_already_open_financial_period_is_rejected(): void
    {
        $user = User::factory()->create();
        $perm = Permission::where('name', 'financial_period.reopen')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام الأعلى']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $period = FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'open',
        ]);

        $response = $this->actingAs($user)->post(route('financial-periods.reopen', $period->id));

        $response->assertSessionHas('error', 'السنة المالية غير مقفلة بالفعل.');
    }

    public function test_destroy_on_closed_financial_period_is_rejected(): void
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام الأعلى']);
        $user->roles()->attach($role->id);

        $period = FinancialPeriod::create([
            'year' => 2024,
            'starts_at' => '2024-01-01',
            'ends_at' => '2024-12-31',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $response = $this->actingAs($user)->delete(route('financial-periods.destroy', $period->id));

        $response->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('financial_periods', ['id' => $period->id]);
    }
}

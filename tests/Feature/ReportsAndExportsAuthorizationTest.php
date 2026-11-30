<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndExportsAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        (new RolePermissionSeeder)->run();
    }

    private function createAuditor(): User
    {
        $user = User::factory()->create();
        $role = Role::where('name', 'auditor')->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function createAccountant(): User
    {
        $user = User::factory()->create();
        $role = Role::where('name', 'accountant')->firstOrFail();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_unauthorized_user_is_forbidden_from_reports_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'response_status' => 403,
        ]);
    }

    public function test_auditor_can_view_reports_but_is_forbidden_from_exporting(): void
    {
        $auditor = $this->createAuditor();

        // 1. Auditor can view reports
        $this->actingAs($auditor)
            ->get(route('reports.index'))
            ->assertOk();

        $this->actingAs($auditor)
            ->get(route('reports.trial_balance'))
            ->assertOk();

        $this->actingAs($auditor)
            ->get(route('reports.custom_builder'))
            ->assertOk();

        // 2. Auditor is forbidden from custom builder export (AUTH-06 verification target)
        $this->actingAs($auditor)
            ->get(route('reports.custom_builder.export'))
            ->assertForbidden();

        // 3. Auditor is forbidden from subscriptions export (AUTH-06 verification target)
        $this->actingAs($auditor)
            ->get(route('subscriptions.export'))
            ->assertForbidden();

        // 4. Auditor is forbidden from financial excel exports
        $this->actingAs($auditor)
            ->get(route('reports.trial_balance.export'))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->get(route('reports.general_ledger.export'))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->get(route('reports.income_statement.export'))
            ->assertForbidden();

        // 5. Verification of 403 logged in audit trail
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $auditor->id,
            'response_status' => 403,
        ]);
    }

    public function test_accountant_can_export_reports_and_subscriptions(): void
    {
        $accountant = $this->createAccountant();

        // 1. Accountant can export subscriptions
        $this->actingAs($accountant)
            ->get(route('subscriptions.export'))
            ->assertOk();

        // 2. Accountant can export custom report
        $this->actingAs($accountant)
            ->get(route('reports.custom_builder.export'))
            ->assertOk();

        // 3. Accountant can export trial balance
        $this->actingAs($accountant)
            ->get(route('reports.trial_balance.export'))
            ->assertOk();
    }
}

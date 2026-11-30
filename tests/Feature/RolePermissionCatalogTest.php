<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_03_permission_catalog_seeder_establishes_unified_role_matrix_without_http(): void
    {
        // 1. Run the central catalog seeder
        (new PermissionCatalogSeeder)->run();

        // 2. Verify all standard roles exist
        $superAdmin = Role::where('name', 'super_admin')->first();
        $financialManager = Role::where('name', 'financial_manager')->first();
        $accountant = Role::where('name', 'accountant')->first();
        $auditor = Role::where('name', 'auditor')->first();

        $this->assertNotNull($superAdmin);
        $this->assertNotNull($financialManager);
        $this->assertNotNull($accountant);
        $this->assertNotNull($auditor);

        // 3. Verify permissions count matches config/permissions.php
        $configPermCount = 0;
        foreach (config('permissions.groups', []) as $group) {
            $configPermCount += count($group['permissions'] ?? []);
        }
        $this->assertSame($configPermCount, Permission::count());

        // 4. Financial manager has all permissions
        $this->assertSame($configPermCount, $financialManager->permissions()->count());

        // 5. Accountant has operational permissions (Maker)
        $accountantPermNames = $accountant->permissions()->pluck('name')->all();
        $this->assertContains('bank_reconciliation.view', $accountantPermNames);
        $this->assertContains('bank_reconciliation.manage', $accountantPermNames);
        $this->assertContains('journal_entry.create', $accountantPermNames);
        $this->assertContains('benefits.create', $accountantPermNames);
        $this->assertContains('loans.create', $accountantPermNames);
        $this->assertNotContains('financial_period.close', $accountantPermNames);
        $this->assertNotContains('financial_period.reopen', $accountantPermNames);
        $this->assertNotContains('bank_reconciliation.reopen', $accountantPermNames);

        // 6. Auditor has read-only and audit permissions (Inspector)
        $auditorPermNames = $auditor->permissions()->pluck('name')->all();
        $this->assertContains('bank_reconciliation.view', $auditorPermNames);
        $this->assertContains('journal_entry.view', $auditorPermNames);
        $this->assertContains('audit_logs.view', $auditorPermNames);
        $this->assertContains('forensic_audit.run', $auditorPermNames);
        $this->assertNotContains('bank_reconciliation.manage', $auditorPermNames);
        $this->assertNotContains('journal_entry.create', $auditorPermNames);
        $this->assertNotContains('benefits.create', $auditorPermNames);
        $this->assertNotContains('loans.create', $auditorPermNames);
    }

    public function test_auth_03_auditor_can_view_bank_reconciliations_but_cannot_manage_or_store(): void
    {
        (new PermissionCatalogSeeder)->run();

        $auditorRole = Role::where('name', 'auditor')->firstOrFail();
        $auditorUser = User::factory()->create();
        $auditorUser->roles()->attach($auditorRole->id);

        // Auditor accessing read route -> 200 OK
        $this->actingAs($auditorUser)
            ->get(route('bank_reconciliations.index'))
            ->assertOk();

        // Auditor attempting to store new bank reconciliation -> 403 Forbidden
        $this->actingAs($auditorUser)
            ->post(route('bank_reconciliations.store'), [])
            ->assertStatus(403);
    }

    public function test_auth_03_user_without_bank_reconciliation_view_is_rejected(): void
    {
        (new PermissionCatalogSeeder)->run();

        $plainUser = User::factory()->create();

        $this->actingAs($plainUser)
            ->get(route('bank_reconciliations.index'))
            ->assertStatus(403);
    }
}

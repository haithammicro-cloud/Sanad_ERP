<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicNavigationPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_sees_all_navigation_items_including_rbac_and_backups(): void
    {
        $superAdmin = User::where('email', 'admin@sandoq.local')->first();
        if (! $superAdmin) {
            $superAdmin = User::factory()->create();
            $superRole = Role::where('name', 'super_admin')->first();
            $superAdmin->roles()->sync([$superRole->id]);
        }

        $this->actingAs($superAdmin);

        $view = $this->blade('@include("layouts.navbars.dynamic_nav_menu")');

        $this->assertStringContainsString(route('settings.users.index'), $view);
        $this->assertStringContainsString(route('settings.backups.index'), $view);
        $this->assertStringContainsString(route('audit-logs.index'), $view);
        $this->assertStringContainsString(route('branding.index'), $view);
        $this->assertStringContainsString(route('loans.approvals'), $view);
        $this->assertStringContainsString(route('journal_entries.create'), $view);
        $this->assertStringContainsString(route('members.create'), $view);
    }

    public function test_auditor_sees_audit_and_reports_but_never_rbac_or_backups(): void
    {
        $auditorRole = Role::where('name', 'auditor')->first();
        $auditorUser = User::factory()->create([
            'email' => 'auditor@sandoq.local',
        ]);
        $auditorUser->roles()->sync([$auditorRole->id]);

        $this->actingAs($auditorUser);

        $view = $this->blade('@include("layouts.navbars.dynamic_nav_menu")');

        // Auditor MUST see audit logs, financial reports, members list
        $this->assertStringContainsString(route('audit-logs.index'), $view);
        $this->assertStringContainsString(route('reports.index'), $view);
        $this->assertStringContainsString(route('reports.trial_balance'), $view);
        $this->assertStringContainsString(route('members.index'), $view);
        $this->assertStringContainsString(route('loans.index'), $view);

        // Auditor MUST NOT see RBAC (users manage), backups, branding, or modification actions
        $this->assertStringNotContainsString(route('settings.users.index'), $view);
        $this->assertStringNotContainsString(route('settings.backups.index'), $view);
        $this->assertStringNotContainsString(route('branding.index'), $view);
        $this->assertStringNotContainsString(route('loans.approvals'), $view);
        $this->assertStringNotContainsString(route('loans.create'), $view);
        $this->assertStringNotContainsString(route('benefits.claims.create'), $view);
        $this->assertStringNotContainsString(route('journal_entries.create'), $view);
        $this->assertStringNotContainsString(route('vouchers.create'), $view);
        $this->assertStringNotContainsString(route('members.create'), $view);
    }

    public function test_auditor_visible_navigation_links_never_return_403(): void
    {
        $auditorRole = Role::where('name', 'auditor')->first();
        $auditorUser = User::factory()->create([
            'email' => 'auditor2@sandoq.local',
        ]);
        $auditorUser->roles()->sync([$auditorRole->id]);

        $this->actingAs($auditorUser);

        $renderedHtml = (string) $this->blade('@include("layouts.navbars.dynamic_nav_menu")');

        // Extract all hrefs from the rendered HTML
        preg_match_all('/href="([^"]+)"/', $renderedHtml, $matches);
        $links = array_unique($matches[1] ?? []);

        $this->assertNotEmpty($links, 'يجب أن تحتوي قائمة المراجع على روابط مرئية');

        foreach ($links as $link) {
            // Ignore anchor links or external links
            if ($link === '#' || str_starts_with($link, 'javascript:')) {
                continue;
            }

            $response = $this->get($link);
            $this->assertNotEquals(
                403,
                $response->status(),
                "الرابط المتاح للمراجع في القائمة [{$link}] يعيد خطأ 403 غير مصرح به!"
            );
        }
    }

    public function test_accountant_sees_operational_items_but_not_audit_logs_or_rbac_or_approvals(): void
    {
        $accountantRole = Role::where('name', 'accountant')->first();
        $accountantUser = User::factory()->create([
            'email' => 'accountant@sandoq.local',
        ]);
        $accountantUser->roles()->sync([$accountantRole->id]);

        $this->actingAs($accountantUser);

        $view = $this->blade('@include("layouts.navbars.dynamic_nav_menu")');

        // Accountant CAN see operational creation & view items
        $this->assertStringContainsString(route('journal_entries.create'), $view);
        $this->assertStringContainsString(route('vouchers.create'), $view);
        $this->assertStringContainsString(route('loans.create'), $view);
        $this->assertStringContainsString(route('members.create'), $view);
        $this->assertStringContainsString(route('benefits.claims.create'), $view);

        // Accountant CANNOT see audit logs, approvals, RBAC, backups, or branding
        $this->assertStringNotContainsString(route('audit-logs.index'), $view);
        $this->assertStringNotContainsString(route('loans.approvals'), $view);
        $this->assertStringNotContainsString(route('settings.users.index'), $view);
        $this->assertStringNotContainsString(route('settings.backups.index'), $view);
        $this->assertStringNotContainsString(route('branding.index'), $view);
    }

    public function test_guest_sees_empty_or_safe_navigation_without_errors(): void
    {
        auth()->logout();
        $view = $this->blade('@include("layouts.navbars.dynamic_nav_menu")');

        $this->assertStringNotContainsString(route('settings.users.index'), $view);
        $this->assertStringNotContainsString(route('audit-logs.index'), $view);
        $this->assertStringNotContainsString(route('journal_entries.index'), $view);
    }
}

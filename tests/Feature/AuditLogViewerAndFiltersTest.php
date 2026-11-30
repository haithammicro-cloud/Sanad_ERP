<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogViewerAndFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolePermissionSeeder)->run();
    }

    public function test_audit_logs_viewer_is_strictly_protected_by_audit_logs_view_permission(): void
    {
        auth()->logout();
        $unauthorizedUser = User::factory()->create();

        // 1. مستخدم بدون صلاحية -> 403
        $this->actingAs($unauthorizedUser)
            ->get(route('audit-logs.index'))
            ->assertStatus(403);

        // 2. منح صلاحية audit_logs.view للمستخدم -> 200
        $perm = Permission::where('name', 'audit_logs.view')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'audit_viewer', 'display_name' => 'مشاهد سجلات التدقيق']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $unauthorizedUser->roles()->syncWithoutDetaching([$role->id]);

        $this->actingAs($unauthorizedUser->fresh())
            ->get(route('audit-logs.index'))
            ->assertStatus(200)
            ->assertSee('سجل التدقيق والمراقبة')
            ->assertSee('فلاتر البحث والتدقيق الجنائي');
    }

    public function test_audit_logs_can_be_filtered_by_user_id(): void
    {
        $admin = $this->createSuperAdmin();
        $userA = User::factory()->create(['name' => 'المحاسب أحمد']);
        $userB = User::factory()->create(['name' => 'المراجع خالد']);

        AuditLog::create([
            'user_id' => $userA->id,
            'action' => 'action_user_a',
            'method' => 'POST',
            'ip_address' => '10.0.0.1',
        ]);

        AuditLog::create([
            'user_id' => $userB->id,
            'action' => 'action_user_b',
            'method' => 'POST',
            'ip_address' => '10.0.0.2',
        ]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index', ['user_id' => $userA->id]));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('action', 'action_user_a'));
        $this->assertFalse($logs->contains('action', 'action_user_b'));
    }

    public function test_audit_logs_can_be_filtered_by_action(): void
    {
        $admin = $this->createSuperAdmin();

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'special_export_action',
            'method' => 'GET',
            'ip_address' => '10.0.0.5',
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'regular_view_action',
            'method' => 'GET',
            'ip_address' => '10.0.0.6',
        ]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index', ['action' => 'special_export_action']));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('action', 'special_export_action'));
        $this->assertFalse($logs->contains('action', 'regular_view_action'));
    }

    public function test_audit_logs_can_be_filtered_by_date_range(): void
    {
        $admin = $this->createSuperAdmin();

        $oldLog = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'action_two_days_ago',
            'method' => 'POST',
            'ip_address' => '10.0.0.10',
            'created_at' => Carbon::now()->subDays(2),
        ]);
        // Update raw created_at in case timestamps were touched
        AuditLog::where('id', $oldLog->id)->update(['created_at' => Carbon::now()->subDays(2)]);

        $todayLog = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'action_today',
            'method' => 'POST',
            'ip_address' => '10.0.0.11',
            'created_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index', [
            'date_from' => Carbon::today()->toDateString(),
            'date_to' => Carbon::today()->toDateString(),
        ]));

        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('action', 'action_today'));
        $this->assertFalse($logs->contains('action', 'action_two_days_ago'));
    }

    public function test_audit_logs_can_be_searched_by_ip_address(): void
    {
        $admin = $this->createSuperAdmin();

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'action_from_suspicious_ip',
            'method' => 'POST',
            'ip_address' => '192.168.99.88',
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'action_from_local_ip',
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index', ['search' => '192.168.99.88']));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('ip_address', '192.168.99.88'));
        $this->assertFalse($logs->contains('ip_address', '127.0.0.1'));
    }

    public function test_audit_logs_can_be_searched_by_member_national_id_or_name_in_values(): void
    {
        $admin = $this->createSuperAdmin();

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'update_member_subscription',
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
            'input' => ['national_id' => '28001011234567', 'name' => 'أحمد إبراهيم الموظف'],
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'update_unrelated_setting',
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
            'input' => ['setting_key' => 'general_currency', 'value' => 'EGP'],
        ]);

        // البحث بالرقم القومي
        $response = $this->actingAs($admin)->get(route('audit-logs.index', ['search' => '28001011234567']));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('action', 'update_member_subscription'));
        $this->assertFalse($logs->contains('action', 'update_unrelated_setting'));

        // البحث باسم العضو
        $responseName = $this->actingAs($admin)->get(route('audit-logs.index', ['search' => 'أحمد إبراهيم']));
        $responseName->assertStatus(200);
        $logsName = $responseName->viewData('logs');
        $this->assertTrue($logsName->contains('action', 'update_member_subscription'));
    }

    public function test_audit_logs_can_be_searched_via_auditable_member_link(): void
    {
        $admin = $this->createSuperAdmin();

        $member = \App\Models\Member::create([
            'name' => 'محمود كمال حسن',
            'national_id' => '29005051234567',
            'employee_id' => 'MEM-8877',
            'basic_salary' => 5000.00,
            'birth_date' => Carbon::parse('1990-05-05'),
            'hiring_date' => Carbon::parse('2015-01-01'),
            'join_date' => Carbon::parse('2016-01-01'),
            'status' => 'active',
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'modify_member_record',
            'auditable_type' => 'App\Models\Member',
            'auditable_id' => $member->id,
            'method' => 'PUT',
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'unrelated_action',
            'auditable_type' => 'App\Models\Setting',
            'auditable_id' => 99,
            'method' => 'PUT',
            'ip_address' => '127.0.0.1',
        ]);

        // البحث برقم الموظف أو الرقم القومي للعضو
        $response = $this->actingAs($admin)->get(route('audit-logs.index', ['search' => '29005051234567']));
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('action', 'modify_member_record'));
        $this->assertFalse($logs->contains('action', 'unrelated_action'));
    }
}

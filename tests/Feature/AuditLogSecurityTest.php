<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_filters_sensitive_personal_and_financial_fields(): void
    {
        $user = User::factory()->create();

        // Perform a POST request containing both normal and sensitive fields
        $this->actingAs($user)->post(route('vouchers.store'), [
            'type' => 'receipt',
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-05',
            'amount' => 500,
            'national_id' => '29001011234567',
            'basic_salary' => 4500.50,
            'password' => 'secret123',
            'emergency_pin' => '5481994',
        ]);

        $log = AuditLog::where('route_name', 'vouchers.store')->latest()->first();

        $this->assertNotNull($log, 'AuditLog entry should be recorded.');
        $input = $log->input;

        // Verify sensitive fields are excluded
        $this->assertArrayNotHasKey('national_id', $input);
        $this->assertArrayNotHasKey('basic_salary', $input);
        $this->assertArrayNotHasKey('password', $input);
        $this->assertArrayNotHasKey('emergency_pin', $input);

        // Verify safe fields are retained
        $this->assertArrayHasKey('type', $input);
        $this->assertSame('receipt', $input['type']);
    }

    public function test_aud01_recursive_sanitization_removes_nested_sensitive_fields_at_any_depth(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('vouchers.store'), [
            'type' => 'receipt',
            'voucher_date' => '2026-09-05',
            'amount' => 1000,
            'metadata_nested' => [
                'batch_id' => 999,
                'items' => [
                    [
                        'user_name' => 'موظف تجريبي',
                        'user_password' => 'super_secret',
                        'basic_salary' => 7500,
                        'national_id' => '29001019998877',
                    ],
                ],
                'security' => [
                    'serial_key' => 'SN-12345-XYZ',
                    'emergency_pin' => '0000',
                ],
            ],
        ]);

        $log = AuditLog::where('route_name', 'vouchers.store')->latest()->first();
        $this->assertNotNull($log);
        $input = $log->input;

        $this->assertArrayHasKey('metadata_nested', $input);
        $nested = $input['metadata_nested'];
        $this->assertArrayHasKey('batch_id', $nested);
        $this->assertSame(999, $nested['batch_id']);

        // Check items array
        $this->assertArrayHasKey('items', $nested);
        $firstItem = $nested['items'][0];
        $this->assertArrayHasKey('user_name', $firstItem);
        $this->assertArrayNotHasKey('user_password', $firstItem);
        $this->assertArrayNotHasKey('basic_salary', $firstItem);
        $this->assertArrayNotHasKey('national_id', $firstItem);

        // Check security nested object
        $this->assertArrayHasKey('security', $nested);
        $security = $nested['security'];
        $this->assertArrayNotHasKey('serial_key', $security);
        $this->assertArrayNotHasKey('emergency_pin', $security);
    }

    public function test_audit_logs_index_page_renders_successfully_with_edge_case_payloads(): void
    {
        $user = User::factory()->create();
        $role = \App\Models\Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام']);
        $user->roles()->attach($role->id);

        // 1. Double-encoded JSON string
        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'RESTORE_SETTINGS_SNAPSHOT',
            'route_name' => 'cli.fund.restore-settings',
            'method' => 'CLI',
            'response_status' => 200,
            'ip_address' => '127.0.0.1',
            'auditable_type' => 'App\\Models\\Setting',
            'auditable_id' => 0,
            'input' => json_encode(['command' => 'fund:restore-settings']),
            'metadata' => json_encode(['source' => 'SettingsAndRulesSeeder']),
        ]);

        // 2. Plain string / scalar payload
        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'RAW_CLI_ACTION',
            'route_name' => 'cli.action',
            'method' => 'CLI',
            'response_status' => 200,
            'ip_address' => '127.0.0.1',
            'input' => 'raw_plain_text',
            'metadata' => 'plain_text_meta',
        ]);

        // 3. Null / empty values
        AuditLog::create([
            'user_id' => null,
            'action' => 'security_alert',
            'route_name' => 'cli.sanad:reset-password',
            'method' => 'CLI',
            'response_status' => 403,
            'ip_address' => '127.0.0.1',
            'input' => null,
            'metadata' => null,
        ]);

        $response = $this->actingAs($user)->get(route('audit-logs.index'));
        $response->assertStatus(200);
        $response->assertViewIs('audit-logs.index');
        $response->assertSee('RESTORE_SETTINGS_SNAPSHOT');
    }

    public function test_audit_log_model_always_normalizes_input_and_metadata_to_array(): void
    {
        $log = new AuditLog([
            'input' => '{"foo":"bar"}',
            'metadata' => '"{\\"nested\\":\\"value\\"}"',
        ]);

        $this->assertIsArray($log->input);
        $this->assertEquals(['foo' => 'bar'], $log->input);

        $this->assertIsArray($log->metadata);
        $this->assertEquals(['nested' => 'value'], $log->metadata);
    }

    public function test_audit_log_index_filters_by_route_name_and_auditable_type(): void
    {
        $admin = $this->createSuperAdmin();

        $log1 = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'approve_claim',
            'route_name' => 'benefits.claims.approve',
            'auditable_type' => 'App\Models\BenefitClaim',
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
        ]);

        $log2 = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'store_loan',
            'route_name' => 'loans.memos.store',
            'auditable_type' => 'App\Models\Loan',
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
        ]);

        $responseRoute = $this->actingAs($admin)->get(route('audit-logs.index', ['route_name' => 'benefits.claims']));
        $responseRoute->assertOk();
        $responseRoute->assertSee('approve_claim');
        $responseRoute->assertDontSee('loans.memos.store');

        $responseType = $this->actingAs($admin)->get(route('audit-logs.index', ['auditable_type' => 'Loan']));
        $responseType->assertOk();
        $responseType->assertSee('store_loan');
        $responseType->assertDontSee('benefits.claims.approve');
    }

    public function test_audit_log_index_filters_by_auditable_id(): void
    {
        $admin = $this->createSuperAdmin();

        $log1 = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'action_record_101',
            'auditable_type' => 'App\Models\Member',
            'auditable_id' => 101,
            'ip_address' => '127.0.0.1',
        ]);

        $log2 = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'action_record_202',
            'auditable_type' => 'App\Models\Member',
            'auditable_id' => 202,
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index', ['auditable_id' => 101]));
        $response->assertOk();
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains('id', $log1->id));
        $this->assertFalse($logs->contains('id', $log2->id));
    }

    public function test_auditable_trait_redacts_national_id_in_model_audit_metadata(): void
    {
        $member = \App\Models\Member::create([
            'name' => 'عضو تجريبي للاختبار',
            'membership_number' => 'MEM-AUD-99',
            'national_id' => '29501011234567',
            'birth_date' => '1985-01-01',
            'join_date' => '2015-01-01',
            'basic_salary' => 5000,
        ]);

        $auditLog = AuditLog::where('auditable_type', get_class($member))
            ->where('auditable_id', $member->id)
            ->where('action', 'created')
            ->first();

        $this->assertNotNull($auditLog, 'Audit log should be recorded for member creation');
        $metadata = $auditLog->metadata;
        $this->assertIsArray($metadata);
        $this->assertEquals('***REDACTED***', $metadata['new_values']['national_id'] ?? null);
    }
}

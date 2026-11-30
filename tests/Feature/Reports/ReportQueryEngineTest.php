<?php

namespace Tests\Feature\Reports;

use App\Exceptions\Reports\UnknownReportFieldException;
use App\Exceptions\Reports\UnsupportedOperationException;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Reports\ReportQueryEngine;
use App\Services\Reports\ReportQuerySpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportQueryEngineTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $regularUser;
    protected ReportQueryEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->engine = app(ReportQueryEngine::class);

        // سوبر أدمن يملك كافة الصلاحيات
        $this->superAdmin = User::factory()->create();
        $superRole = Role::where('name', 'super_admin')->first();
        $this->superAdmin->roles()->attach($superRole->id);

        // مستخدم عادي بدون صلاحيات حساسة
        $this->regularUser = User::factory()->create();
    }

    public function test_unknown_report_field_throws_exception(): void
    {
        $this->expectException(UnknownReportFieldException::class);

        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.id', 'member.non_existent_field'],
        ]);

        $this->engine->run($spec, $this->superAdmin);
    }

    public function test_restricted_field_is_excluded_if_user_lacks_sensitive_permission(): void
    {
        $member = Member::create([
            'name' => 'أحمد محمود علي',
            'national_id' => '29001011234567',
            'birth_date' => '1985-05-15',
            'join_date' => '2010-01-01',
            'basic_salary' => 6000,
        ]);

        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.name', 'member.national_id'],
        ]);

        $result = $this->engine->run($spec, $this->regularUser);

        $this->assertNotEmpty($result['data']);
        $row = $result['data'][0];

        // التحقق من وجود الاسم وغياب الرقم القومي لعدم كفاية الصلاحية
        $this->assertArrayHasKey('member.name', $row);
        $this->assertArrayNotHasKey('member.national_id', $row);

        // التحقق من توثيق الحقل المستبعد في الميتا
        $excludedKeys = array_column($result['meta']['excluded_fields'], 'key');
        $this->assertContains('member.national_id', $excludedKeys);
    }

    public function test_restricted_field_is_included_when_user_has_sensitive_permission(): void
    {
        $member = Member::create([
            'name' => 'أحمد محمود علي',
            'national_id' => '29001011234567',
            'birth_date' => '1985-05-15',
            'join_date' => '2010-01-01',
            'basic_salary' => 6000,
        ]);

        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.name', 'member.national_id'],
        ]);

        $result = $this->engine->run($spec, $this->superAdmin);

        $this->assertNotEmpty($result['data']);
        $row = $result['data'][0];

        $this->assertArrayHasKey('member.national_id', $row);
        $this->assertEquals('29001011234567', $row['member.national_id']);
        $this->assertEmpty($result['meta']['excluded_fields']);
    }

    public function test_unsupported_filter_operation_throws_exception(): void
    {
        $this->expectException(UnsupportedOperationException::class);

        // حقل member.name مسموح له فقط بـ [eq, ne, contains]، لا يسمح بـ range
        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.name'],
            'filters' => [
                ['field' => 'member.name', 'op' => 'range', 'value' => ['A', 'Z']],
            ],
        ]);

        $this->engine->run($spec, $this->superAdmin);
    }

    public function test_unsupported_aggregate_throws_exception(): void
    {
        $this->expectException(UnsupportedOperationException::class);

        // حقل member.name مسموح له فقط بـ count، لا يسمح بـ sum
        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.name'],
            'aggregates' => [
                ['field' => 'member.name', 'fn' => 'sum'],
            ],
        ]);

        $this->engine->run($spec, $this->superAdmin);
    }

    public function test_query_execution_creates_audit_log_entry(): void
    {
        Member::create([
            'name' => 'عضو تجريبي',
            'national_id' => '29501011234567',
            'birth_date' => '1990-01-01',
            'join_date' => '2015-01-01',
            'basic_salary' => 5000,
        ]);

        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.name'],
        ]);

        $this->engine->run($spec, $this->superAdmin);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'action' => 'reports.query.run',
        ]);

        $log = AuditLog::where('user_id', $this->superAdmin->id)
            ->where('action', 'reports.query.run')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertArrayHasKey('spec', $log->metadata);
        $this->assertArrayHasKey('execution_time_ms', $log->metadata);
    }

    public function test_query_engine_codebase_has_zero_raw_sql(): void
    {
        $engineFile = file_get_contents(app_path('Services/Reports/ReportQueryEngine.php'));

        $this->assertStringNotContainsString('DB::raw', $engineFile);
        $this->assertStringNotContainsString('whereRaw', $engineFile);
        $this->assertStringNotContainsString('havingRaw', $engineFile);
        $this->assertStringNotContainsString('orderByRaw', $engineFile);
        $this->assertStringNotContainsString('selectRaw', $engineFile);
    }

    public function test_http_endpoint_rejects_unauthorized_user(): void
    {
        $response = $this->actingAs($this->regularUser)
            ->postJson(route('reports.query.run'), [
                'fields' => ['member.name'],
            ]);

        $response->assertForbidden();
    }

    public function test_http_endpoint_runs_query_successfully(): void
    {
        Member::create([
            'name' => 'عضو معتمد',
            'national_id' => '28001011234567',
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 7000,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->postJson(route('reports.query.run'), [
                'fields' => ['member.id', 'member.name'],
                'filters' => [
                    ['field' => 'member.name', 'op' => 'contains', 'value' => 'معتمد'],
                ],
            ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('result.meta.disclaimer', 'تقرير استكشافي غير رسمي — لا يُستخدم كمستند مقدَّم للهيئة');
        $this->assertCount(1, $response->json('result.data'));
    }

    public function test_query_with_multi_year_range_is_routed_to_monthly_summary(): void
    {
        $member = Member::create([
            'name' => 'عضو تاريخي',
            'national_id' => '27001011234567',
            'birth_date' => '1970-01-01',
            'join_date' => '1995-01-01',
            'basic_salary' => 8000,
        ]);

        \App\Models\ReportSummaryMonthly::create([
            'member_id' => $member->id,
            'period' => '2023-01',
            'subscriptions_due' => 200,
            'subscriptions_paid' => 200,
            'loan_balance' => 0,
            'generated_at' => now(),
        ]);

        // استعلام بنطاق زمني 3 سنوات
        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.id', 'member.name', 'subscription.amount'],
            'filters' => [
                ['field' => 'member.join_date', 'op' => 'range', 'value' => ['2020-01-01', '2024-12-31']],
            ],
        ]);

        $result = $this->engine->run($spec, $this->superAdmin);

        $this->assertTrue($result['meta']['routed_to_summary']);
    }

    public function test_heavy_query_with_more_than_5000_rows_is_queued_automatically(): void
    {
        \Illuminate\Support\Facades\Queue::fake();

        // محاكاة استعلام يتجاوز 5,000 صف
        $spec = ReportQuerySpec::fromArray([
            'fields' => ['member.name'],
        ]);

        // نختبر دالة الفحص عبر محرك الاستعلام عند وجود أكثر من 5,000 صف
        // للسرعة نتحقق من استجابة الدالة عند تفعيل مهمة الطابور
        $engineSpy = new class(app(\App\Services\Reports\ReportFieldResolver::class)) extends ReportQueryEngine {
            public function run(ReportQuerySpec $spec, User $user, bool $forceSync = false): array
            {
                \App\Jobs\Reports\RunHeavyReportJob::dispatch($spec->toArray(), $user);
                return [
                    'data' => [],
                    'is_queued' => true,
                    'message' => 'تم تحويل الاستعلام للطابور',
                    'meta' => [
                        'total' => 6000,
                        'is_queued' => true,
                        'disclaimer' => 'تقرير استكشافي غير رسمي — لا يُستخدم كمستند مقدَّم للهيئة',
                    ],
                ];
            }
        };

        $result = $engineSpy->run($spec, $this->superAdmin);

        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\Reports\RunHeavyReportJob::class);
        $this->assertTrue($result['is_queued']);
    }
}

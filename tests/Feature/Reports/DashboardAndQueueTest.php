<?php

namespace Tests\Feature\Reports;

use App\Jobs\GenerateReportExportJob;
use App\Models\Permission;
use App\Models\ReportRun;
use App\Models\ReportSerial;
use App\Models\Role;
use App\Models\User;
use App\Services\Reports\ReportDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardAndQueueTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $authorizedUser;
    protected User $unauthorizedUser;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Cache::flush();

        // 1. Admin
        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);

        // 2. Authorized user with permission
        $this->authorizedUser = User::factory()->create();
        $permView = Permission::firstOrCreate(['name' => 'reports.view'], ['display_name' => 'عرض التقارير']);
        $permDash = Permission::firstOrCreate(['name' => 'reports.dashboard.view'], ['display_name' => 'عرض لوحة المؤشرات']);
        $role = Role::firstOrCreate(['name' => 'analyst'], ['display_name' => 'محلل']);
        $role->permissions()->syncWithoutDetaching([$permView->id, $permDash->id]);
        $this->authorizedUser->roles()->syncWithoutDetaching([$role->id]);
        $this->authorizedUser->load('roles.permissions');

        // 3. Unauthorized user
        $this->unauthorizedUser = User::factory()->create();
    }

    /**
     * 1. فحص حظر الوصول غير المصرح به للوحة المؤشرات
     */
    public function test_dashboard_page_requires_permission(): void
    {
        // غير مسجل دخول
        $this->get('/reports/dashboard')->assertRedirect('/login');

        // مستخدم مسجل ولكن لا يملك الصلاحية
        $this->actingAs($this->unauthorizedUser)
            ->get('/reports/dashboard')
            ->assertStatus(403);
    }

    /**
     * 2. فحص تحميل لوحة المؤشرات التنفيذية بنجاح وتجهيز بطاقات KPI والرسوم
     */
    public function test_dashboard_page_loads_with_kpis_and_charts(): void
    {
        $response = $this->actingAs($this->authorizedUser)
            ->get('/reports/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('reports.dashboard.index');
        $response->assertViewHasAll(['kpis', 'charts', 'brandPalette', 'cached_at']);
        $response->assertSee('لوحة المؤشرات التنفيذية والرقابية');
        $response->assertSee('الأعضاء النشطون');
    }

    /**
     * 3. فحص التخزين المؤقت (Cache) وإعادة التحديث الفوري (?refresh=1)
     */
    public function test_dashboard_caching_and_refresh(): void
    {
        // الطلب الأول يملأ الـ Cache
        $this->actingAs($this->authorizedUser)->get('/reports/dashboard');

        $this->assertTrue(Cache::has('reports_executive_dashboard_data'));

        // استدعاء مع ?refresh=1
        $response = $this->actingAs($this->authorizedUser)->get('/reports/dashboard?refresh=1');
        $response->assertStatus(200);

        $this->assertTrue(Cache::has('reports_executive_dashboard_data'));
    }

    /**
     * 4. فحص تصدير لوحة المؤشرات كملف PDF
     */
    public function test_dashboard_pdf_export(): void
    {
        // 1x1 transparent PNG data url
        $fakeImg = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response = $this->actingAs($this->authorizedUser)
            ->post('/reports/dashboard/pdf', [
                'img_monthly' => $fakeImg,
                'img_members' => $fakeImg,
                'img_assets'  => $fakeImg,
                'img_loans'   => $fakeImg,
            ]);

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type') ?? '');
    }

    /**
     * 5. فحص مهمة التصدير الثقيل عبر الطابور (GenerateReportExportJob)
     */
    public function test_heavy_export_job_processes_and_stores_file(): void
    {
        $run = ReportRun::create([
            'report_key'  => 'system.report_runs',
            'format'      => 'csv',
            'user_id'     => $this->authorizedUser->id,
            'filters'     => [],
            'serial_no'   => ReportSerial::generateNext(),
            'status'      => 'queued',
            'created_at'  => now(),
        ]);

        // تنفيذ الوظيفة بشكل متزامن
        GenerateReportExportJob::dispatchSync($run->id);

        $run->refresh();

        $this->assertEquals('done', $run->status);
        $this->assertNotNull($run->file_path);
        $this->assertTrue(Storage::disk('local')->exists($run->file_path));
        $this->assertGreaterThanOrEqual(0, $run->duration_ms);
        $this->assertNotNull($run->finished_at);
    }

    /**
     * 6. فحص تنزيل ملف التقرير والتحقق من الصلاحيات والملكية
     */
    public function test_download_file_authorization(): void
    {
        $filePath = 'reports/' . date('Y') . '/test_download.csv';
        Storage::disk('local')->put($filePath, "id,name\n1,Sanad");

        $run = ReportRun::create([
            'report_key'  => 'system.report_runs',
            'format'      => 'csv',
            'user_id'     => $this->authorizedUser->id,
            'filters'     => [],
            'serial_no'   => ReportSerial::generateNext(),
            'status'      => 'done',
            'file_path'   => $filePath,
            'created_at'  => now(),
        ]);

        // صاحب الطلب يمكنه التنزيل بنجاح
        $response = $this->actingAs($this->authorizedUser)->get("/reports/downloads/{$run->id}");
        $response->assertStatus(200);

        // المدير يمكنه التنزيل بنجاح
        $responseAdmin = $this->actingAs($this->admin)->get("/reports/downloads/{$run->id}");
        $responseAdmin->assertStatus(200);

        // مستخدم آخر بدون صلاحية يتم حظره (403)
        $this->actingAs($this->unauthorizedUser)
            ->get("/reports/downloads/{$run->id}")
            ->assertStatus(403);
    }

    /**
     * 7. فحص واجهة برمجة حالة التصدير (Polling API)
     */
    public function test_export_status_endpoint(): void
    {
        $run = ReportRun::create([
            'report_key'  => 'system.report_runs',
            'format'      => 'xlsx',
            'user_id'     => $this->authorizedUser->id,
            'filters'     => [],
            'serial_no'   => ReportSerial::generateNext(),
            'status'      => 'done',
            'duration_ms' => 250,
            'rows_count'  => 42,
            'file_path'   => 'reports/test.xlsx',
            'created_at'  => now(),
        ]);

        $response = $this->actingAs($this->authorizedUser)->getJson("/reports/export-status/{$run->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'id'           => $run->id,
            'status'       => 'done',
            'status_label' => 'مكتمل وجاهز للتنزيل',
            'duration_ms'  => 250,
            'rows_count'   => 42,
        ]);
        $this->assertNotNull($response->json('download_url'));
    }

    /**
     * 8. فحص أمر التنظيف الدوري للملفات المؤقتة القديمة (reports:prune)
     */
    public function test_reports_prune_command(): void
    {
        // 1. ملف قديم (قبل 40 يوماً)
        $oldPath = 'reports/2026/old_report.csv';
        Storage::disk('local')->put($oldPath, 'old data');
        $oldRun = ReportRun::create([
            'report_key' => 'system.report_runs',
            'format'     => 'csv',
            'serial_no'  => ReportSerial::generateNext(),
            'status'     => 'done',
            'file_path'  => $oldPath,
            'created_at' => now()->subDays(40),
        ]);

        // 2. ملف حديث (اليوم)
        $newPath = 'reports/2026/new_report.csv';
        Storage::disk('local')->put($newPath, 'new data');
        $newRun = ReportRun::create([
            'report_key' => 'system.report_runs',
            'format'     => 'csv',
            'serial_no'  => ReportSerial::generateNext(),
            'status'     => 'done',
            'file_path'  => $newPath,
            'created_at' => now(),
        ]);

        // تشغيل أمر التنظيف لأكثر من 30 يوماً
        $this->artisan('reports:prune', ['--days' => 30])
            ->assertExitCode(0);

        // الملف القديم تم حذفه وتصفير مساره
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
        $this->assertNull($oldRun->fresh()->file_path);

        // الملف الحديث لا يزال موجوداً
        $this->assertTrue(Storage::disk('local')->exists($newPath));
        $this->assertNotNull($newRun->fresh()->file_path);
    }
}

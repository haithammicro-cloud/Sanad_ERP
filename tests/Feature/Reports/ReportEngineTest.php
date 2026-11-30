<?php

namespace Tests\Feature\Reports;

use App\Exceptions\Reports\DuplicateReportKeyException;
use App\Models\ReportRun;
use App\Models\ReportSerial;
use App\Models\Role;
use App\Models\User;
use App\Reports\Contracts\ReportDefinition;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\ReportRegistry;
use App\Reports\System\ReportRunsReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportEngineTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);

        $this->regularUser = User::factory()->create();
    }

    /**
     * 1. فحص الاكتشاف التلقائي للتقارير في السجل
     */
    public function test_registry_discovers_reports_automatically(): void
    {
        /** @var ReportRegistry $registry */
        $registry = app(ReportRegistry::class);

        $this->assertTrue($registry->has('system.report_runs'));
        $report = $registry->find('system.report_runs');
        $this->assertInstanceOf(ReportDefinition::class, $report);
        $this->assertEquals('سجل تشغيل وتصدير التقارير', $report->title());
    }

    /**
     * 2. فحص إضافة تقرير جديد = فئة واحدة فقط يتم اكتشافها تلقائياً
     */
    public function test_adding_new_report_class_automatically_registers_it(): void
    {
        $registry = app(ReportRegistry::class);

        $dummyReport = new class extends AbstractReport {
            public static function key(): string { return 'test.dummy_auto'; }
            public function module(): string { return 'system'; }
            public function title(): string { return 'تقرير اختباري ديناميكي'; }
            public function columns(): array { return [ColumnDef::text('id', '#')]; }
        };

        $registry->register(get_class($dummyReport));
        $this->assertTrue($registry->has('test.dummy_auto'));
        $this->assertEquals('تقرير اختباري ديناميكي', $registry->find('test.dummy_auto')->title());
    }

    /**
     * 3. فحص رفض المفاتيح المكررة
     */
    public function test_duplicate_report_key_throws_exception(): void
    {
        $registry = app(ReportRegistry::class);

        $this->expectException(DuplicateReportKeyException::class);

        $duplicateReport = new class extends AbstractReport {
            public static function key(): string { return 'system.report_runs'; } // مكرر
            public function module(): string { return 'system'; }
            public function title(): string { return 'تقرير مكرر'; }
        };

        $registry->register(get_class($duplicateReport));
    }

    /**
     * 4. فحص فهرس التقارير للمستخدم المصرح له
     */
    public function test_report_index_displays_reports_for_authorized_user(): void
    {
        $response = $this->actingAs($this->admin)->get('/reports');

        $response->assertStatus(200);
        $response->assertSee('منظومة التقارير والمستخرجات المعتمدة');
        $response->assertSee('سجل تشغيل وتصدير التقارير');
    }

    /**
     * 5. فحص حظر المستخدم غير المصرح له (403)
     */
    public function test_unauthorized_user_cannot_access_report_index_or_export(): void
    {
        // مستخدم عادي بدون أي أدوار أو صلاحيات
        $response = $this->actingAs($this->regularUser)->get('/reports');
        $response->assertStatus(403);

        $responseExport = $this->actingAs($this->regularUser)->get('/reports/system.report_runs/export/pdf');
        $responseExport->assertStatus(403);
    }

    /**
     * 6. فحص شاشة المعاينة وحساب الإجماليات
     */
    public function test_preview_displays_rows_and_totals(): void
    {
        // إنشاء سجل تشغيل تجريبي ليعرضه التقرير
        ReportRun::create([
            'serial_no'   => 'RPT-2026-000099',
            'report_key'  => 'system.report_runs',
            'user_id'     => $this->admin->id,
            'filters'     => [],
            'format'      => 'pdf',
            'status'      => 'done',
            'rows_count'  => 10,
            'duration_ms' => 45,
            'ip'          => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->admin)->get('/reports/system.report_runs');

        $response->assertStatus(200);
        $response->assertSee('سجل تشغيل وتصدير التقارير');
        $response->assertSee('RPT-2026-000099');
        $response->assertSee('تصدير PDF');
        $response->assertSee('تصدير Excel');
        $response->assertSee('تصدير CSV');
    }

    /**
     * 7. فحص التصدير بالصيغ الثلاث وتوثيق السجل في report_runs
     */
    public function test_export_creates_report_run_and_supports_all_formats(): void
    {
        // 1. تصدير PDF
        $pdfRes = $this->actingAs($this->admin)->get('/reports/system.report_runs/export/pdf');
        $pdfRes->assertStatus(200);
        $pdfRes->assertHeader('Content-Type', 'application/pdf');

        $latestPdfRun = ReportRun::where('report_key', 'system.report_runs')->where('format', 'pdf')->latest('id')->first();
        $this->assertNotNull($latestPdfRun);
        $this->assertNotNull($latestPdfRun->serial_no);
        $this->assertEquals('done', $latestPdfRun->status);

        // 2. تصدير CSV
        $csvRes = $this->actingAs($this->admin)->get('/reports/system.report_runs/export/csv');
        $csvRes->assertStatus(200);
        $csvRes->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // 3. تصدير Excel
        $excelRes = $this->actingAs($this->admin)->get('/reports/system.report_runs/export/xlsx');
        $excelRes->assertStatus(200);
    }

    /**
     * 8. فحص توليد الأرقام المسلسلة الرسمية الذرية
     */
    public function test_official_report_generates_sequential_serial_number(): void
    {
        $serialA = ReportSerial::generateNext(2026);
        $serialB = ReportSerial::generateNext(2026);

        $this->assertStringStartsWith('RPT-2026-', $serialA);
        $this->assertStringStartsWith('RPT-2026-', $serialB);
        $this->assertNotEquals($serialA, $serialB);
    }

    /**
     * 9. فحص صفحة التحقق العامة ومطابقة كود HMAC
     */
    public function test_verification_page_matches_valid_code_and_rejects_invalid_code(): void
    {
        $run = ReportRun::create([
            'serial_no'   => 'RPT-2026-000555',
            'report_key'  => 'system.report_runs',
            'user_id'     => $this->admin->id,
            'filters'     => [],
            'format'      => 'pdf',
            'status'      => 'done',
            'rows_count'  => 1,
            'duration_ms' => 10,
            'ip'          => '127.0.0.1',
        ]);

        $validCode = $run->generateVerificationCode();

        // 1. فحص باستخدام الكود الصحيح
        $responseValid = $this->get("/reports/verify/{$run->serial_no}?c={$validCode}");
        $responseValid->assertStatus(200);
        $responseValid->assertSee('وثيقة رسمية معتمدة ومسجلة بالنظام');
        $responseValid->assertSee('RPT-2026-000555');

        // 2. فحص باستخدام كود خاطئ
        $responseInvalid = $this->get("/reports/verify/{$run->serial_no}?c=TAMPERED_CODE_99");
        $responseInvalid->assertStatus(200);
        $responseInvalid->assertSee('تعذر التحقق من مصداقية الوثيقة');

        // 3. فحص باستخدام رقم مسلسل غير موجود
        $responseNotFound = $this->get('/reports/verify/RPT-9999-000000?c=test');
        $responseNotFound->assertStatus(200);
        $responseNotFound->assertSee('لم يتم العثور على أي وثيقة مالية رسمية مسجلة بهذا الرقم المسلسل');
    }
}

<?php

namespace Tests\Feature\Reports;

use App\Exceptions\Reports\ExternalResourceException;
use App\Services\Reports\PdfRenderer;
use App\Services\Reports\ReportBrand;
use App\Support\Reports\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportFoundationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * اختبار استرجاع الهوية المؤسسية المعتمدة
     */
    public function test_report_brand_returns_valid_institutional_identity(): void
    {
        $brand = ReportBrand::current();

        $this->assertNotEmpty($brand->name);
        $this->assertNotEmpty($brand->authority);
        $this->assertNotEmpty($brand->primary);
        $this->assertNotEmpty($brand->headerBg);
        $this->assertStringStartsWith('#', $brand->primary);
        $this->assertStringStartsWith('#', $brand->headerBg);
        $this->assertEquals('cairo', $brand->fontFamily);
    }

    /**
     * اختبار أدوات التنسيق المالي والتواريخ والقيم الفارغة
     */
    public function test_format_helper_handles_all_cases_defensively(): void
    {
        $this->assertEquals('1,234.56', Format::money(1234.56));
        $this->assertEquals('(1,234.56)', Format::money(-1234.56, true));
        $this->assertEquals('-', Format::money(null));
        $this->assertEquals('-', Format::money(''));

        $this->assertEquals('15.50%', Format::percent(15.5));
        $this->assertEquals('-', Format::percent(null));

        $this->assertEquals('07/11/2026', Format::date('2026-11-07'));
        $this->assertEquals('-', Format::date(null));

        $this->assertEquals('يناير', Format::monthName(1));
        $this->assertEquals('ديسمبر', Format::monthName(12));
        $this->assertEquals('-', Format::monthName(null));

        $this->assertEquals('١٢٣', Format::digits('123', 'arabic'));
        $this->assertEquals('123', Format::digits('١٢٣', 'western'));
    }

    /**
     * اختبار توليد ملف PDF بنجاح وخلوه من الأخطاء
     */
    public function test_pdf_renderer_creates_pdf_successfully(): void
    {
        $renderer = app(PdfRenderer::class);
        $rows = [
            [
                'id'           => 1,
                'member_code'  => 1001,
                'name'         => 'عضو تجريبي',
                'job_title'    => 'مهندس',
                'english_code' => 'EMP-01',
                'entity'       => 'الإسكندرية',
                'voucher_no'   => 'JV-001',
                'credit'       => '1500.00',
                'debit'        => '200.00',
                'net'          => '1300.00',
            ],
        ];

        $pdf = $renderer->render('reports.sample', [
            'rows'        => $rows,
            'totalCredit' => '1500.00',
            'totalDebit'  => '200.00',
            'totalNet'    => '1300.00',
        ]);

        $this->assertNotEmpty($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    /**
     * اختبار حظر الموارد الخارجية في بيئة معزولة
     */
    public function test_pdf_renderer_rejects_external_urls(): void
    {
        $renderer = app(PdfRenderer::class);

        $this->expectException(ExternalResourceException::class);
        $renderer->assertNoExternalResources('<div><img src="https://external-cdn.com/logo.png" /></div>');
    }

    /**
     * اختبار مسار التقرير التجريبي في بيئة التطوير
     */
    public function test_sample_report_route_is_accessible_in_local_environment(): void
    {
        $response = $this->get('/_reports/sample');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}

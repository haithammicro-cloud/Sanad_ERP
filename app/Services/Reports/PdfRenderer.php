<?php

namespace App\Services\Reports;

use App\Exceptions\Reports\ExternalResourceException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * المحرك المركزي لتوليد ملفات PDF العربية المتوافقة مع معايير الأمان والمعمارية المعزولة
 */
class PdfRenderer
{
    /**
     * التحقق الصارم من خلو محتوى HTML من أي موارد خارجية (CDN / صور / خطوط / سكربتات)
     */
    public function assertNoExternalResources(string $html): void
    {
        if (app()->environment('local', 'testing')) {
            // فحص src="http...", href="http...", url("http...")
            if (preg_match('/(?:src|href)\s*=\s*["\']\s*https?:\/\//i', $html, $matches) ||
                preg_match('/url\(\s*["\']?\s*https?:\/\//i', $html, $matches)) {
                throw new ExternalResourceException(
                    "خطأ معماري وأمني صارم: تم اكتشاف محاولة تحميل مورد خارجي في تقرير PDF ({$matches[0]}). " .
                    "النظام يعمل في بيئة معزولة تماماً (Air-gapped) ويُحظر أي طلب شبكة خارجي أو استخدام CDNs."
                );
            }
        }
    }

    /**
     * إنشاء كائن mPDF مهيأ بالخطوط والهوية والاتجاه RTL
     */
    public function createMpdfInstance(array $options = []): Mpdf
    {
        @ini_set('pcre.backtrack_limit', '5000000');

        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $paper = config('reports.paper', [
            'format'        => 'A4',
            'margin_top'    => 38,
            'margin_bottom' => 22,
            'margin_side'   => 12,
        ]);

        $tempDir = storage_path('app/mpdf-tmp');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0777, true);
        }

        $fontReportsDir = storage_path('fonts/reports');

        return new Mpdf([
            'mode'             => 'utf-8',
            'format'           => $options['format'] ?? ($paper['format'] ?? 'A4'),
            'orientation'      => $options['orientation'] ?? 'P',
            'directionality'   => 'rtl',
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
            'default_font'     => $options['default_font'] ?? config('reports.fonts.default', 'cairo'),
            'margin_left'      => $options['margin_left'] ?? ($paper['margin_side'] ?? 12),
            'margin_right'     => $options['margin_right'] ?? ($paper['margin_side'] ?? 12),
            'margin_top'       => $options['margin_top'] ?? ($paper['margin_top'] ?? 38),
            'margin_bottom'    => $options['margin_bottom'] ?? ($paper['margin_bottom'] ?? 22),
            'margin_header'    => $options['margin_header'] ?? 8,
            'margin_footer'    => $options['margin_footer'] ?? 8,
            'fontDir'          => array_merge($fontDirs, [$fontReportsDir]),
            'fontdata'         => $fontData + [
                'cairo' => [
                    'R'          => 'Cairo-Regular.ttf',
                    'B'          => 'Cairo-Bold.ttf',
                    'useOTL'     => 0xFF,
                    'useKashida' => 75,
                ],
                'amiri' => [
                    'R'          => 'Amiri-Regular.ttf',
                    'B'          => 'Amiri-Bold.ttf',
                    'useOTL'     => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'tempDir'          => $tempDir,
        ]);
    }

    /**
     * تصيير القالب وإرجاع محتوى PDF كـ binary string
     */
    public function render(string $view, array $data = [], array $options = []): string
    {
        if (! isset($data['brand'])) {
            $data['brand'] = ReportBrand::current();
        }

        $html = View::make($view, $data)->render();
        $this->assertNoExternalResources($html);

        $mpdf = $this->createMpdfInstance($options);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * تصيير تقرير مقسم على دفعات (Batch WriteHTML) للتقارير الكبيرة
     *
     * @param array<int, string> $htmlChunks
     */
    public function renderChunks(array $htmlChunks, array $options = []): string
    {
        $mpdf = $this->createMpdfInstance($options);

        foreach ($htmlChunks as $chunk) {
            $this->assertNoExternalResources($chunk);
            $mpdf->WriteHTML($chunk);
        }

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * عرض التقرير مباشرة في المتصفح
     */
    public function stream(string $view, array $data = [], string $filename = 'report.pdf', array $options = []): Response
    {
        $content = $this->render($view, $data, $options);

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control'       => 'private, max-age=0, must-revalidate',
            'Pragma'              => 'public',
        ]);
    }

    /**
     * تحميل التقرير كملف مرفق
     */
    public function download(string $view, array $data = [], string $filename = 'report.pdf', array $options = []): Response
    {
        $content = $this->render($view, $data, $options);

        return response($content, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'private, max-age=0, must-revalidate',
            'Pragma'              => 'public',
        ]);
    }
}

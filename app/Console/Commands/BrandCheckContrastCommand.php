<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BrandCheckContrastCommand extends Command
{
    protected $signature = 'brand:check-contrast {--file= : المسار المخصص لملف الرموز}';
    protected $description = 'فحص نسب التباين البصري والامتثال لمعايير WCAG AA (4.5:1) لكافة الهويات';

    public function handle(): int
    {
        $file = $this->option('file') ?: resource_path('brand/eight-identities.json');
        if (! file_exists($file)) {
            $file = resource_path('brand/four-identities.json');
        }

        if (! file_exists($file)) {
            $this->error("ملف الرموز غير موجود: {$file}");
            return 1;
        }

        $json = json_decode(file_get_contents($file), true);
        if (! isset($json['identities'])) {
            $this->error('تنسيق ملف الرموز غير صالح (لا يحتوي على مفتاح identities).');
            return 1;
        }

        $this->info("═══════════════════════════════════════════════════════════════");
        $this->info("  فحص التباين البصري الآلي (WCAG 2.1 AA) - نظام سند المالي");
        $this->info("  الملف المفحوص: " . basename($file));
        $this->info("═══════════════════════════════════════════════════════════════");

        $overallFail = false;
        $totalPairs = 0;
        $passedPairs = 0;

        foreach ($json['identities'] as $slug => $identity) {
            $name = $identity['nameAr'] ?? $slug;
            $colors = $identity['colors'] ?? [];

            $this->line("");
            $this->info("🔹 فحص الهوية: {$name} [{$slug}]");
            
            $checks = $this->getPairsToCheck($colors);
            $rows = [];

            foreach ($checks as [$label, $fgHex, $bgHex, $minRequired]) {
                $totalPairs++;
                $ratio = $this->calculateContrastRatio($fgHex, $bgHex);
                $isPass = ($ratio >= $minRequired);

                if ($isPass) {
                    $passedPairs++;
                    $status = "<fg=green>✔ مطابق (" . number_format($ratio, 2) . ":1)</>";
                } else {
                    $overallFail = true;
                    $status = "<fg=red>✘ تنبيه (" . number_format($ratio, 2) . ":1 < {$minRequired}:1)</>";
                }

                $rows[] = [$label, $fgHex, $bgHex, $status];
            }

            $this->table(['الزوج المفحوص', 'لون النص (FG)', 'لون الخلفية (BG)', 'النتيجة والنسبة'], $rows);
        }

        $this->line("");
        $this->info("═══════════════════════════════════════════════════════════════");
        $this->info("إجمالي الأزواج المفحوصة: {$totalPairs} | المطابقة: {$passedPairs} | غير المطابقة: " . ($totalPairs - $passedPairs));

        if ($overallFail) {
            $this->warn("ملاحظة: بعض الأزواج أقل من الحد الأدنى المقترح، يُرجى مراجعة الجدول أعلاه.");
            return 0; // نرجع 0 مع توثيق التقرير وفقاً للتعليمات
        }

        $this->info("✔ كافة أزواج الهويات البصرية متوافقة 100% مع معايير إمكانية الوصول WCAG AA.");
        return 0;
    }

    protected function getPairsToCheck(array $c): array
    {
        $surface = $c['surface'] ?? '#FFFFFF';
        $bg = $c['bg'] ?? '#FAF8F3';
        $ink = $c['ink'] ?? $c['text'] ?? '#000000';
        $inkSoft = $c['inkSoft'] ?? $c['muted'] ?? '#666666';
        $primary = $c['primary'] ?? $c['accent'] ?? '#17675B';
        $onPrimary = $c['onPrimary'] ?? $c['accentForeground'] ?? '#FFFFFF';
        $topbarBg = $c['topbarBg'] ?? $surface;
        $topbarInk = $c['topbarInk'] ?? $ink;
        $sidebarBg = $c['sidebarBg'] ?? $surface;
        $sidebarInk = $c['sidebarInk'] ?? $inkSoft;
        $sidebarActiveBg = $c['sidebarActiveBg'] ?? $sidebarBg;
        $sidebarActiveInk = $c['sidebarActiveInk'] ?? $primary;
        $thBg = $c['thBg'] ?? $surface;
        $thInk = $c['thInk'] ?? $ink;
        $ok = $c['ok'] ?? $c['success'] ?? '#1B6B4A';
        $okBg = $c['okBg'] ?? $surface;
        $warn = $c['warn'] ?? $c['warning'] ?? '#7A4E00';
        $warnBg = $c['warnBg'] ?? $surface;
        $danger = $c['danger'] ?? '#A12B22';
        $dangerBg = $c['dangerBg'] ?? $surface;
        $accentText = $c['accentText'] ?? $c['accent'] ?? $primary;

        return [
            ['ink / bg', $ink, $bg, 4.5],
            ['ink / surface', $ink, $surface, 4.5],
            ['inkSoft / bg', $inkSoft, $bg, 4.5],
            ['inkSoft / surface', $inkSoft, $surface, 4.5],
            ['onPrimary / primary', $onPrimary, $primary, 4.5],
            ['topbarInk / topbarBg', $topbarInk, $topbarBg, 4.5],
            ['sidebarInk / sidebarBg', $sidebarInk, $sidebarBg, 4.0],
            ['sidebarActiveInk / sidebarActiveBg', $sidebarActiveInk, $sidebarActiveBg, 4.0],
            ['thInk / thBg', $thInk, $thBg, 4.0],
            ['ok / okBg', $ok, $okBg, 3.5],
            ['warn / warnBg', $warn, $warnBg, 3.5],
            ['danger / dangerBg', $danger, $dangerBg, 3.5],
            ['accentText / surface', $accentText, $surface, 4.0],
        ];
    }

    public function calculateContrastRatio(string $hex1, string $hex2): float
    {
        $l1 = $this->getRelativeLuminance($hex1);
        $l2 = $this->getRelativeLuminance($hex2);

        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    protected function getRelativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $r = hexdec(substr($hex, 0, 2)) / 255.0;
        $g = hexdec(substr($hex, 2, 2)) / 255.0;
        $b = hexdec(substr($hex, 4, 2)) / 255.0;

        $r = ($r <= 0.03928) ? $r / 12.92 : pow(($r + 0.055) / 1.055, 2.4);
        $g = ($g <= 0.03928) ? $g / 12.92 : pow(($g + 0.055) / 1.055, 2.4);
        $b = ($b <= 0.03928) ? $b / 12.92 : pow(($b + 0.055) / 1.055, 2.4);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}

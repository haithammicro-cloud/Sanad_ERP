<?php

namespace App\Services\Reports;

use App\Models\FundProfile;
use App\Models\Theme;

/**
 * المصدر الموحد والوحيد للهوية البصرية لتقارير صندوق التأمين الخاص
 * يلتزم بالهوية المؤسسية الرسمية على مستوى النظام وليس ثيم المستخدم الفردي
 */
class ReportBrand
{
    public function __construct(
        public readonly string $name,
        public readonly string $authority,
        public readonly ?string $logoPath,
        public readonly string $primary,
        public readonly string $secondary,
        public readonly string $accent,
        public readonly string $text,
        public readonly string $muted,
        public readonly string $border,
        public readonly string $headerBg,
        public readonly string $headerText,
        public readonly string $zebra,
        public readonly string $ok,
        public readonly string $warn,
        public readonly string $danger,
        public readonly string $fontFamily = 'cairo',
        public readonly ?string $decree = null,
        public readonly ?string $supervisory = null,
        public readonly ?string $stampPath = null
    ) {}

    /**
     * استرجاع كائن الهوية البصرية الحالي للصندوق
     */
    public static function current(): self
    {
        $profile = null;
        try {
            $profile = FundProfile::current();
        } catch (\Throwable $e) {
            // في بيئة الاختبارات أو الهجرات الأولى
        }

        $name = $profile?->name ?? 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري';
        $authority = $profile?->entity_name ?? 'الهيئة العامة للطرق والكباري';
        $decree = $profile?->decree_display ?? 'قرار وزير الاقتصاد رقم 548 لسنة 1994';
        $supervisory = $profile?->supervisory_authority ?? 'الهيئة العامة للرقابة المالية (FRA)';

        // استخراج مسار الشعار الحقيقي على القرص (ممنوع روابط HTTP)
        $logoPath = null;
        if (! empty($profile?->logo_path)) {
            $candidateStorage = storage_path('app/public/' . $profile->logo_path);
            $candidatePublic = public_path($profile->logo_path);

            if (file_exists($candidateStorage)) {
                $logoPath = $candidateStorage;
            } elseif (file_exists($candidatePublic)) {
                $logoPath = $candidatePublic;
            }
        }

        // استخراج مسار خاتم الصندوق الحقيقي على القرص
        $stampPath = null;
        if (! empty($profile?->stamp_path)) {
            $candidateStorage = storage_path('app/public/' . $profile->stamp_path);
            $candidatePublic = public_path($profile->stamp_path);

            if (file_exists($candidateStorage)) {
                $stampPath = $candidateStorage;
            } elseif (file_exists($candidatePublic)) {
                $stampPath = $candidatePublic;
            }
        }

        // قراءة ألوان الهوية المؤسسية الرسمية المعتمدة
        $themeColors = [];
        try {
            $theme = Theme::where('slug', 'emplyee_cairo_blue')->first() 
                ?? Theme::where('is_active', true)->first();
            if ($theme && is_array($theme->tokens) && isset($theme->tokens['colors'])) {
                $themeColors = $theme->tokens['colors'];
            }
        } catch (\Throwable $e) {
            // تجاوز أي خطأ
        }

        $primary = config('reports.brand.primary', $themeColors['accent'] ?? '#1A5276');
        $secondary = config('reports.brand.secondary', $themeColors['accentSecondary'] ?? '#2A5A8C');
        $accent = config('reports.brand.accent', '#0D9488');
        $text = config('reports.brand.text', $themeColors['text'] ?? '#1F2937');
        $muted = config('reports.brand.muted', $themeColors['muted'] ?? '#6B7280');
        $border = config('reports.brand.border', '#E5E7EB');
        $headerBg = config('reports.brand.header_bg', $primary);
        $headerText = config('reports.brand.header_text', '#FFFFFF');
        $zebra = config('reports.brand.zebra', '#F9FAFB');
        $ok = config('reports.brand.ok', $themeColors['success'] ?? '#15803D');
        $warn = config('reports.brand.warn', $themeColors['warning'] ?? '#B45309');
        $danger = config('reports.brand.danger', $themeColors['danger'] ?? '#B91C1C');
        $fontFamily = config('reports.fonts.default', 'cairo');

        return new self(
            name: $name,
            authority: $authority,
            logoPath: $logoPath,
            primary: $primary,
            secondary: $secondary,
            accent: $accent,
            text: $text,
            muted: $muted,
            border: $border,
            headerBg: $headerBg,
            headerText: $headerText,
            zebra: $zebra,
            ok: $ok,
            warn: $warn,
            danger: $danger,
            fontFamily: $fontFamily,
            decree: $decree,
            supervisory: $supervisory,
            stampPath: $stampPath
        );
    }

    /**
     * تحويل خصائص الهوية إلى مصفوفة
     */
    public function toArray(): array
    {
        return [
            'name'        => $this->name,
            'authority'   => $this->authority,
            'logoPath'    => $this->logoPath,
            'stampPath'   => $this->stampPath,
            'primary'     => $this->primary,
            'secondary'   => $this->secondary,
            'accent'      => $this->accent,
            'text'        => $this->text,
            'muted'       => $this->muted,
            'border'      => $this->border,
            'headerBg'    => $this->headerBg,
            'headerText'  => $this->headerText,
            'zebra'       => $this->zebra,
            'ok'          => $this->ok,
            'warn'        => $this->warn,
            'danger'      => $this->danger,
            'fontFamily'  => $this->fontFamily,
            'decree'      => $this->decree,
            'supervisory' => $this->supervisory,
        ];
    }
}

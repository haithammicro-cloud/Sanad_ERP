<?php

namespace App\Themes;

use App\Models\Theme;

class ThemeContext
{
    public function __construct(public readonly Theme $theme) {}

    /**
     * قراءة token عبر dot-notation.
     */
    public function token(string $path, mixed $default = null): mixed
    {
        return $this->theme->token($path, $default);
    }

    /**
     * نوع التخطيط (sidebar / topbar / hybrid).
     */
    public function layout(): string
    {
        return (string) $this->token('layout.nav', 'sidebar');
    }

    /**
     * ★ الأهم: تحويل كل tokens إلى CSS Variables.
     * المفاتيح هنا يجب أن تتطابق مع ما نستخدمه في CssGenerator.
     */
    public function cssVars(): array
    {
        $map = [
            // ─── الألوان ───
            '--c-bg' => 'colors.bg',
            '--c-surface' => 'colors.surface',
            '--c-surface-alt' => 'colors.surfaceAlt',
            '--c-text' => 'colors.text',
            '--c-muted' => 'colors.muted',
            '--c-border' => 'colors.border',
            '--c-accent' => 'colors.accent',
            '--c-accent-fg' => 'colors.accentForeground',
            '--c-danger' => 'colors.danger',
            '--c-success' => 'colors.success',
            '--c-warning' => 'colors.warning',
            '--c-info' => 'colors.info',

            // ─── الخطوط ───
            '--font-display' => 'typography.display.family',
            '--font-body' => 'typography.body.family',
            '--font-mono' => 'typography.mono.family',
            '--fw-display' => 'typography.display.weight',
            '--fw-body' => 'typography.body.weight',
            '--tracking-display' => 'typography.display.tracking',
            '--leading-body' => 'typography.body.leading',

            // ─── الأشكال ───
            '--radius' => 'shape.radius',
            '--radius-sm' => 'shape.radiusSm',
            '--border-w' => 'shape.borderWidth',
            '--border-style' => 'shape.borderStyle',

            // ─── العمق والظل ───
            '--shadow' => 'depth.shadow',
            '--shadow-hover' => 'depth.shadowHover',

            // ─── الكثافة ───
            '--density' => 'density.spacing',
            '--control-h' => 'density.controlHeight',

            // ─── الحركة ───
            '--dur' => 'motion.duration',
            '--dur-fast' => 'motion.durationFast',
            '--ease' => 'motion.easing',

            // ─── التخطيط والتوسيع ───
            '--c-accent-sec' => 'colors.accentSecondary',
            '--container-max' => 'layout.containerMax',
            '--content-padding' => 'layout.contentPadding',
            '--header-h' => 'layout.headerHeight',
        ];

        $vars = [];
        foreach ($map as $cssVar => $tokenPath) {
            $value = $this->token($tokenPath);
            if ($value !== null && $value !== '') {
                $vars[$cssVar] = (string) $value;
            }
        }

        return $vars;
    }

    /**
     * رابط الخطوط لتحميلها ديناميكيًا.
     */
    public function fontsUrl(): string
    {
        return (string) $this->theme->meta['fonts_url'] ?? '';
    }
}

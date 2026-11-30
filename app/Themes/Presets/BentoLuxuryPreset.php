<?php

namespace App\Themes\Presets;

use App\Themes\Contracts\ThemePreset;

class BentoLuxuryPreset implements ThemePreset
{
    public static function slug(): string
    {
        return 'bento_luxury';
    }

    public static function name(): string
    {
        return 'سند بينتو بريميوم (المنظومة الفاخرة)';
    }

    public static function family(): string
    {
        return 'executive-luxury';
    }

    public static function description(): string
    {
        return 'تصميم فاخر فريد كلياً مستوحى من Linear و Apple Financials: شبكة بينتو نمطية (Bento Grid)، لمسات ذهب عتيق مذهب (#C29B38) مع كحلي أوبسيديان داكن (#0F172A)، خط Alexandria المعاصر، وقائمة عائمة سفلية.';
    }

    public static function tokens(): array
    {
        return [
            'colors' => [
                'bg'               => '#F1F5F9',
                'surface'          => '#FFFFFF',
                'surfaceAlt'       => '#FBF3E0',
                'text'             => '#0F172A',
                'muted'            => '#64748B',
                'border'           => '#E2E8F0',
                'accent'           => '#0F172A',
                'accentForeground' => '#FFFFFF',
                'accentSecondary'  => '#C29B38',
                'danger'           => '#DC2626',
                'success'          => '#059669',
                'warning'          => '#D97706',
                'info'             => '#0284C7',
            ],
            'typography' => [
                'display' => ['family' => "'Alexandria', sans-serif", 'weight' => 700, 'tracking' => '-0.03em'],
                'body'    => ['family' => "'Alexandria', sans-serif", 'weight' => 400, 'leading' => 1.65],
                'mono'    => ['family' => "'JetBrains Mono', monospace"],
            ],
            'shape' => [
                'radius'      => '18px',
                'radiusSm'    => '10px',
                'borderWidth' => '1px',
                'borderStyle' => 'solid',
            ],
            'depth' => [
                'shadow'      => '0 10px 30px -10px rgba(0, 0, 0, 0.05)',
                'shadowHover' => '0 20px 40px -15px rgba(0, 0, 0, 0.09)',
            ],
            'density' => [
                'spacing'       => 1.05,
                'controlHeight' => '40px',
            ],
            'motion' => [
                'duration'     => '180ms',
                'durationFast' => '90ms',
                'easing'       => 'cubic-bezier(0.16, 1, 0.3, 1)',
            ],
            'layout' => [
                'nav'            => 'bento_luxury_dock',
                'cardStyle'      => 'bento',
                'headerHeight'   => '68px',
                'containerMax'   => '100%',
                'contentPadding' => '1.5rem 2rem',
            ],
        ];
    }

    public static function meta(): array
    {
        return [
            'tags'      => ['bento', 'luxury', 'gold', 'obsidian', 'alexandria', 'apple_finance'],
            'tier'      => 'unslop_institutional',
            'dark_mode' => false,
            'fonts_url' => 'https://fonts.googleapis.com/css2?family=Alexandria:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap',
        ];
    }
}

<?php

namespace App\Themes\Presets;

use App\Themes\Contracts\ThemePreset;

class TablerModernPreset implements ThemePreset
{
    public static function slug(): string
    {
        return 'tabler_modern';
    }

    public static function name(): string
    {
        return 'سند تابلوه (العمليات المالية الحديثة)';
    }

    public static function family(): string
    {
        return 'financial-operations';
    }

    public static function description(): string
    {
        return 'طابع عملياتي مالي فائق النقاء مستوحى من معايير Tabler و FinTech: خلفيات هادئة (#F8FAFC) مع كحلي أزرق سيادي (#0284C7) وأخضر زمردي (#059669)، زوايا ناعمة (10px)، خط Cairo المتوازن، وشريط ملاحة علوي مدمج.';
    }

    public static function tokens(): array
    {
        return [
            'colors' => [
                'bg'               => '#F8FAFC',
                'surface'          => '#FFFFFF',
                'surfaceAlt'       => '#F1F5F9',
                'text'             => '#0F172A',
                'muted'            => '#64748B',
                'border'           => '#E2E8F0',
                'accent'           => '#0284C7',
                'accentForeground' => '#FFFFFF',
                'accentSecondary'  => '#059669',
                'danger'           => '#EF4444',
                'success'          => '#10B981',
                'warning'          => '#F59E0B',
                'info'             => '#0284C7',
            ],
            'typography' => [
                'display' => ['family' => "'Cairo', sans-serif", 'weight' => 700, 'tracking' => '-0.02em'],
                'body'    => ['family' => "'Cairo', sans-serif", 'weight' => 500, 'leading' => 1.6],
                'mono'    => ['family' => "'JetBrains Mono', monospace"],
            ],
            'shape' => [
                'radius'      => '10px',
                'radiusSm'    => '6px',
                'borderWidth' => '1px',
                'borderStyle' => 'solid',
            ],
            'depth' => [
                'shadow'      => '0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05)',
                'shadowHover' => '0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -4px rgba(0, 0, 0, 0.04)',
            ],
            'density' => [
                'spacing'       => 1.0,
                'controlHeight' => '38px',
            ],
            'motion' => [
                'duration'     => '150ms',
                'durationFast' => '75ms',
                'easing'       => 'cubic-bezier(0.16, 1, 0.3, 1)',
            ],
            'layout' => [
                'nav'            => 'tabler_topbar',
                'cardStyle'      => 'clean',
                'headerHeight'   => '64px',
                'containerMax'   => '100%',
                'contentPadding' => '1.25rem 1.5rem',
            ],
        ];
    }

    public static function meta(): array
    {
        return [
            'tags'      => ['tabler', 'fintech', 'clean', 'cairo', 'operations', 'emerald'],
            'tier'      => 'unslop_institutional',
            'dark_mode' => false,
            'fonts_url' => 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap',
        ];
    }
}

<?php

namespace App\Themes\Presets;

use App\Themes\Contracts\ThemePreset;

class SnowVividPreset implements ThemePreset
{
    public static function slug(): string
    {
        return 'snow_vivid';
    }

    public static function name(): string
    {
        return 'الأبيض الثلجي والكارتون المشرق (Snow Vivid Cartoon)';
    }

    public static function family(): string
    {
        return 'cartoon-vivid';
    }

    public static function description(): string
    {
        return 'الهوية الافتراضية الرسمية: أرضية بيضاء ثلجية نقية وموحدة لكافة الشاشات، تباين طباعي فائق الوضوح (عناوين سوداء غامقة ونصوص واضحة)، أيقونات كرتونية ثلاثية الأبعاد بألوان زاهية مبهجة، وتمييز لوني رقمي احترافي للأرباح والخسائر.';
    }

    public static function tokens(): array
    {
        return [
            'colors' => [
                'bg' => '#EEF2F6',  // أبيض ثلجي ناعم مريح يوفر تباين ناصع مع البطاقات البيضاء
                'surface' => '#FFFFFF',  // أسطح بطاقات بيضاء ناصعة
                'surfaceAlt' => '#E2E8F0',  // رمادي ثلجي خفيف للأشرطة والرؤوس
                'text' => '#18181B',  // أسود نقي واضح جداً للنصوص
                'muted' => '#52525B',  // رمادي فحمي مقروء وواضح للنصوص الفرعية
                'border' => '#E2E8F0',  // حدود ناعمة ونظيفة
                'accent' => '#2563EB',  // أزرق ملكي كهربائي زاهي للأزرار الرئيسية
                'accentForeground' => '#FFFFFF',
                'accentSecondary' => '#7C3AED',  // بنفسجي ساطع
                'danger' => '#DC2626',  // أحمر قرمزي زاهي للمبالغ السالبة والخسائر
                'success' => '#059669',  // أخضر زمردي ساطع للمبالغ الموجبة والأرباح
                'warning' => '#D97706',  // كهرماني دافئ
                'info' => '#0284C7',  // سماوي كهربائي زاهي
            ],
            'typography' => [
                'display' => [
                    'family' => "'Readex Pro', 'Cairo', system-ui, sans-serif",
                    'weight' => 800,
                    'tracking' => '-0.015em',
                ],
                'body' => [
                    'family' => "'Readex Pro', 'Cairo', system-ui, sans-serif",
                    'weight' => 500,
                    'leading' => 1.55,
                ],
                'mono' => [
                    'family' => "'JetBrains Mono', 'IBM Plex Mono', monospace",
                ],
            ],
            'shape' => [
                'radius' => '14px',
                'radiusSm' => '8px',
                'borderWidth' => '1px',
                'borderStyle' => 'solid',
            ],
            'depth' => [
                'shadow' => '0 2px 8px -1px rgba(15, 23, 42, 0.05), 0 1px 3px rgba(15, 23, 42, 0.02)',
                'shadowHover' => '0 8px 20px -3px rgba(37, 99, 235, 0.12), 0 2px 6px -1px rgba(15, 23, 42, 0.04)',
            ],
            'density' => [
                'spacing' => 0.85,
                'controlHeight' => '36px',
            ],
            'motion' => [
                'duration' => '180ms',
                'durationFast' => '100ms',
                'easing' => 'cubic-bezier(0.34, 1.56, 0.64, 1)',
            ],
            'layout' => [
                'nav' => 'snow_cartoon_topbar',
                'cardStyle' => 'cartoon_clean',
                'headerHeight' => '58px',
                'containerMax' => '100%',
                'contentPadding' => '1rem 1.25rem',
            ],
        ];
    }

    public static function meta(): array
    {
        return [
            'tags' => ['snow-white', 'cartoon-vivid', 'high-contrast', 'financial-clarity', 'default'],
            'dark_mode' => false,
            'fonts_url' => 'https://fonts.googleapis.com/css2?family=Readex+Pro:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;700&display=swap',
        ];
    }
}

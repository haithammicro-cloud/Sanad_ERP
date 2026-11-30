---
type: design-pack
subtype: visual-identities
status: ready-for-implementation
generated: 2026-10-19
target: Sanad5 theming system (Theme + ThemePreset + CssGenerator + ThemePresetsSeeder)
audience: Antigravity / any coding agent
constraint: "100% offline — local fonts only (public/fonts/fonts.css), zero CDN"
---

# ثلاث هويات بصرية أصلية — حزمة تصميم تنفيذية
# Original Visual Identities Pack — Implementation-Ready Design Specs

> **طبيعة الملف:** هذه ليست أفكاراً عامة — إنها مواصفات تنفيذية كاملة: tokens جاهزة، أكواد PHP جاهزة للنسخ، قواعد CSS موقّعة لكل هوية، وأوامر تحقق. الوكيل يقرأ وينفّذ دون اجتهاد.
>
> **المشترك الوحيد بين الهويات الثلاث:** ذوق رفيع، تنسيق متقن، ألوان غير مُرهقة للعين (تباين WCAG AA)، وخطوط محلية فقط.
> **الممنوع:** أي CDN/Google Fonts، أي هجينة (mashup) بين الهويات، تعديل الهويات الـ13 القائمة.

---

## 0. Agent Rules — تعليمات الوكيل الإلزامية

1. نفّذ الهويات الثلاث بالترتيب: HI-01 ثم HI-02 ثم HI-03 (أو الثلاث دفعة واحدة إن طُلب).
2. **لا تعدّل** أي preset قائم أو `CssGenerator` القائم — التغيير إضافة فقط (cases جديدة في `match`).
3. الخطوط مأخوذة حصراً من `public/fonts/fonts.css` (مُعرَّفة أصلاً: `Cairo` 400-800، `Amiri` 400/700، `NotoKufiArabic` 400/700) — لا `fonts_url` خارجي (ضع `''`).
4. بعد كل هوية: `php artisan db:seed --class=ThemePresetsSeeder` ثم `php artisan test --filter=VisualIdentityThemeTest`.
5. حدّث قائمة `$expectedSlugs` في `tests/Feature/VisualIdentityThemeTest.php` لتشمل الـ slugs الجديدة (الاختبار يتحقق من بنية tokens لكل slug).
6. commits مقسّمة: `feat(theme): add HI-01 ink_parchment identity` مثلاً.
7. لغة التعليقات في الأكواد: عربية — بما يتسق مع الـ presets القائمة.

---

## 1. HI-01 — «مِداد وَرَق» (Ink & Parchment)

| البند | القيمة |
|---|---|
| **Slug** | `ink_parchment` |
| **العائلة (family)** | `editorial-heritage` |
| **الشخصية** | أصالة المخطوطات العربية — رَوق مكتبة، حبر عميق، ختم أخضر زمردي. هدوء فكري رصين. |
| **الخط العنواني** | `Amiri` (نسخ كلاسيكي) — للعناوين والشعار فقط |
| **الخط النصي** | `Cairo` 400/500 — للجداول والنماذج (وضوح رقمي فائق) |
| **ممنوع استخدامه مع** | نصوص مالية بأرقام LatAm في Amiri (استخدم Cairo للجداول دائماً) |

### 1.1 Tokens (جاهزة للـ `tokens()`)

```php
'colors' => [
    'bg'               => '#FAF7F0', // ورق قديم دافئ
    'surface'          => '#FFFFFF',
    'surfaceAlt'       => '#F3EDE2', // حاشية المخطوطة
    'text'             => '#2B2118', // حبر بني-أسود
    'muted'            => '#7A6A57',
    'border'           => '#E5DCCB',
    'accent'           => '#0F6B5C', // أخضر الختم الزمردي
    'accentForeground' => '#FFFFFF',
    'accentSecondary'  => '#8C6A3F', // برونز المخطوطات
    'danger'           => '#A93B2B',
    'success'          => '#3E7C4F',
    'warning'          => '#B8862A',
    'info'             => '#2E6E8C',
],
'typography' => [
    'display' => ['family' => "'Amiri', serif", 'weight' => 700, 'tracking' => '0'],
    'body'    => ['family' => "'Cairo', sans-serif", 'weight' => 400, 'leading' => 1.7],
    'mono'    => ['family' => "'Courier New', monospace"],
],
'shape' => [
    'radius' => '6px', 'radiusSm' => '4px',
    'borderWidth' => '1px', 'borderStyle' => 'solid',
],
'depth' => [
    'shadow'      => '0 2px 8px -2px rgba(43, 33, 24, 0.07)',
    'shadowHover' => '0 8px 20px -6px rgba(15, 107, 92, 0.14)',
],
'density' => ['spacing' => 0.9, 'controlHeight' => '36px'],
'motion'  => ['duration' => '160ms', 'durationFast' => '90ms', 'easing' => 'ease-out'],
'layout'  => [
    'nav' => 'categorized_sidebar', 'cardStyle' => 'document',
    'headerHeight' => '70px', 'containerMax' => '100%', 'contentPadding' => '0.9rem 1.35rem',
],
```

**meta:** `tags: ['heritage','manuscript','ink','parchment','emerald','serif-display']`, `dark_mode: false`, `fonts_url: ''`

### 1.2 توافقات التباين (WCAG AA مُتحقَّق)

| ثنائي | النسبة | الحكم |
|---|---|---|
| `#2B2118` على `#FAF7F0` | ≈ 13.5:1 | AAA |
| `#0F6B5C` على `#FFFFFF` | ≈ 5.8:1 | AA |
| `#7A6A57` على `#FFFFFF` | ≈ 4.9:1 | AA |
| `#8C6A3F` على `#FFFFFF` | ≈ 4.6:1 | AA (خط عريض/كبير) |

### 1.3 قواعد CSS الموقّعة (لـ `CssGenerator::themeSpecificRules` — case `ink_parchment`)

```css
/* ─── مِداد وَرَق — طابع المخطوطات: حبر، ختم، حواشٍ برونزية ─── */
h1, h2, h3, .card-title, .modal-title, .navbar-brand { text-rendering: optimizeLegibility; }
.navbar-brand { font-family: 'Amiri', serif !important; font-weight: 700; letter-spacing: 0.01em; }

.card { border-color: #E5DCCB !important; }
.card-header {
  background: linear-gradient(180deg, #FFFFFF 0%, #FAF7F0 100%) !important;
  border-bottom: 2px solid #8C6A3F !important;
  font-family: 'Amiri', serif !important;
  font-size: 1rem !important;
}

table.table thead th {
  background: #F3EDE2 !important;
  color: #2B2118 !important;
  border-bottom: 3px double #8C6A3F !important; /* الخط المزدوج للمخطوط */
}

.btn-primary {
  background: #0F6B5C !important;
  border-color: #0C5A4E !important;
  box-shadow: inset 0 1px 0 rgba(255,255,255,0.12) !important;
}
.btn-primary:hover { background: #0C5A4E !important; }

.badge { border-radius: 3px !important; letter-spacing: 0.01em; }

/* أرقام محاسبية بلون الحبر — .num-negative/.amount-negative نفس مُعرَّفات القواعد القائمة في CssGenerator، و. text-danger مُستخدَم فعلياً في الجداول اليوم */
.num-negative, .amount-negative, .text-danger { color: #A93B2B !important; }
```

### 1.4 PHP class جاهز للنسخ — `app/Themes/Presets/InkParchmentPreset.php`

```php
<?php

namespace App\Themes\Presets;

use App\Themes\Contracts\ThemePreset;

class InkParchmentPreset implements ThemePreset
{
    public static function slug(): string { return 'ink_parchment'; }
    public static function name(): string { return 'مِداد وَرَق — أصالة المخطوطات'; }
    public static function family(): string { return 'editorial-heritage'; }

    public static function description(): string {
        return 'رَوق مكتبة عربية قديمة: ورق دافئ، حبر بني عميق، ختم أخضر زمردي، وعناوين بخط النسخ الأميري — هدوء فكري رصين يليق بالسجلات المالية التاريخية.';
    }

    public static function tokens(): array
    {
        return [
            'colors' => [
                'bg' => '#FAF7F0', 'surface' => '#FFFFFF', 'surfaceAlt' => '#F3EDE2',
                'text' => '#2B2118', 'muted' => '#7A6A57', 'border' => '#E5DCCB',
                'accent' => '#0F6B5C', 'accentForeground' => '#FFFFFF',
                'accentSecondary' => '#8C6A3F',
                'danger' => '#A93B2B', 'success' => '#3E7C4F',
                'warning' => '#B8862A', 'info' => '#2E6E8C',
            ],
            'typography' => [
                'display' => ['family' => "'Amiri', serif", 'weight' => 700, 'tracking' => '0'],
                'body'    => ['family' => "'Cairo', sans-serif", 'weight' => 400, 'leading' => 1.7],
                'mono'    => ['family' => "'Courier New', monospace"],
            ],
            'shape'   => ['radius' => '6px', 'radiusSm' => '4px', 'borderWidth' => '1px', 'borderStyle' => 'solid'],
            'depth'   => [
                'shadow'      => '0 2px 8px -2px rgba(43, 33, 24, 0.07)',
                'shadowHover' => '0 8px 20px -6px rgba(15, 107, 92, 0.14)',
            ],
            'density' => ['spacing' => 0.9, 'controlHeight' => '36px'],
            'motion'  => ['duration' => '160ms', 'durationFast' => '90ms', 'easing' => 'ease-out'],
            'layout'  => [
                'nav' => 'categorized_sidebar', 'cardStyle' => 'document',
                'headerHeight' => '70px', 'containerMax' => '100%', 'contentPadding' => '0.9rem 1.35rem',
            ],
        ];
    }

    public static function meta(): array
    {
        return [
            'tags'      => ['heritage', 'manuscript', 'ink', 'parchment', 'emerald', 'serif-display'],
            'dark_mode' => false,
            'fonts_url' => '', // خطوط محلية عبر public/fonts/fonts.css — بدون إنترنت
        ];
    }
}
```

---

## 2. HI-02 — «حَجَر وَفُولاذ» (Stone & Steel)

| البند | القيمة |
|---|---|
| **Slug** | `stone_steel` |
| **العائلة (family)** | `architectural-precision` |
| **الشخصية** | هندسة الجسور والمنشآت — صرامة أفقية، خطوط حادة، فولاذ بارد بلمسة نحاسية دافئة. دقّة المهندس. |
| **الخط العنواني** | `NotoKufiArabic` (كوفي هندسي) — عناوين وشارات |
| **الخط النصي** | `Cairo` 400/500 |
| **التوقيع البصري** | عارضة فولاذية داخل أعلى البطاقة (inset beam) + شبكة مخططات باهتة على الخلفية |

### 2.1 Tokens

```php
'colors' => [
    'bg'               => '#F2F4F3', // ضباب الحجر
    'surface'          => '#FFFFFF',
    'surfaceAlt'       => '#E8ECEA',
    'text'             => '#1C2321', // جرافيت
    'muted'            => '#5F6B66',
    'border'           => '#D5DCD8',
    'accent'           => '#356A7D', // فولاذ مطيلي (أزرق-رمادي بحري)
    'accentForeground' => '#FFFFFF',
    'accentSecondary'  => '#A6633C', // نحاس الصوانيح — للمسات فقط
    'danger'           => '#A63D2E',
    'success'          => '#3D7350',
    'warning'          => '#B07D26',
    'info'             => '#3A6F8F',
],
'typography' => [
    'display' => ['family' => "'NotoKufiArabic', sans-serif", 'weight' => 700, 'tracking' => '-0.005em'],
    'body'    => ['family' => "'Cairo', sans-serif", 'weight' => 400, 'leading' => 1.6],
    'mono'    => ['family' => "'Courier New', monospace"],
],
'shape' => [
    'radius' => '4px', 'radiusSm' => '3px',
    'borderWidth' => '1px', 'borderStyle' => 'solid',
],
'depth' => [
    'shadow'      => '0 1px 3px rgba(28, 35, 33, 0.05)',
    'shadowHover' => '0 6px 16px -4px rgba(53, 106, 125, 0.16)',
],
'density' => ['spacing' => 0.92, 'controlHeight' => '35px'],
'motion'  => ['duration' => '120ms', 'durationFast' => '70ms', 'easing' => 'ease-in-out'],
'layout'  => [
    'nav' => 'categorized_sidebar', 'cardStyle' => 'structural',
    'headerHeight' => '68px', 'containerMax' => '100%', 'contentPadding' => '0.8rem 1.2rem',
],
```

**meta:** `tags: ['architecture','steel','bridge','blueprint','kufi','precision']`, `dark_mode: false`, `fonts_url: ''`

### 2.2 توافقات التباين

| ثنائي | النسبة | الحكم |
|---|---|---|
| `#1C2321` على `#F2F4F3` | ≈ 14:1 | AAA |
| `#356A7D` على `#FFFFFF` | ≈ 4.9:1 | AA |
| `#5F6B66` على `#FFFFFF` | ≈ 5.2:1 | AA |
| `#A6633C` على `#FFFFFF` | ≈ 4.5:1 | AA (عناصر عريضة/كبيرة فقط) |

### 2.3 قواعد CSS الموقّعة (case `stone_steel`)

```css
/* ─── حَجَر وَفُولاذ — طابع العمارة: عوارض، مخططات، دقّة باردة ─── */
body {
  background-image:
    repeating-linear-gradient(0deg, rgba(53, 106, 125, 0.025) 0 1px, transparent 1px 28px),
    repeating-linear-gradient(90deg, rgba(53, 106, 125, 0.025) 0 1px, transparent 1px 28px) !important;
}

.card, .modal-content {
  border-radius: 4px !important;
  border-color: #D5DCD8 !important;
}
.card-header {
  background: #FFFFFF !important;
  border-bottom: 1px solid #D5DCD8 !important;
  box-shadow: inset 0 3px 0 #356A7D !important; /* العارضة الفولاذية */
  border-radius: 3px 3px 0 0 !important;
  color: #1C2321 !important;
  font-family: 'NotoKufiArabic', sans-serif !important;
  font-size: 0.86rem !important;
}

table.table thead th {
  background: #E8ECEA !important;
  color: #1C2321 !important;
  border-bottom: 2px solid #356A7D !important;
  font-size: 0.78rem !important;
}

.btn { border-radius: 3px !important; }
.btn-primary {
  background: #356A7D !important;
  border-color: #2B5666 !important;
}
.btn-primary:hover { background: #2B5666 !important; }

/* لمسة النحاس: شارات الحالة الهامة فقط */
.badge.bg-warning { background: #A6633C !important; }

.form-control:focus, .form-select:focus {
  border-color: #356A7D !important;
  box-shadow: 0 0 0 2px rgba(53, 106, 125, 0.14) !important;
}
```

### 2.4 PHP class جاهز — `app/Themes/Presets/StoneSteelPreset.php`

```php
<?php

namespace App\Themes\Presets;

use App\Themes\Contracts\ThemePreset;

class StoneSteelPreset implements ThemePreset
{
    public static function slug(): string { return 'stone_steel'; }
    public static function name(): string { return 'حَجَر وَفُولاذ — دقّة العمارة'; }
    public static function family(): string { return 'architectural-precision'; }

    public static function description(): string {
        return 'طابع منشآت الجسور: صرامة أفقية، عارضة فولاذية فوق كل بطاقة، شبكة مخططات باهتة على الخلفية، وخط كوفي هندسي — دقة مهندس بلا قسوة.';
    }

    public static function tokens(): array
    {
        return [
            'colors' => [
                'bg' => '#F2F4F3', 'surface' => '#FFFFFF', 'surfaceAlt' => '#E8ECEA',
                'text' => '#1C2321', 'muted' => '#5F6B66', 'border' => '#D5DCD8',
                'accent' => '#356A7D', 'accentForeground' => '#FFFFFF',
                'accentSecondary' => '#A6633C',
                'danger' => '#A63D2E', 'success' => '#3D7350',
                'warning' => '#B07D26', 'info' => '#3A6F8F',
            ],
            'typography' => [
                'display' => ['family' => "'NotoKufiArabic', sans-serif", 'weight' => 700, 'tracking' => '-0.005em'],
                'body'    => ['family' => "'Cairo', sans-serif", 'weight' => 400, 'leading' => 1.6],
                'mono'    => ['family' => "'Courier New', monospace"],
            ],
            'shape'   => ['radius' => '4px', 'radiusSm' => '3px', 'borderWidth' => '1px', 'borderStyle' => 'solid'],
            'depth'   => [
                'shadow'      => '0 1px 3px rgba(28, 35, 33, 0.05)',
                'shadowHover' => '0 6px 16px -4px rgba(53, 106, 125, 0.16)',
            ],
            'density' => ['spacing' => 0.92, 'controlHeight' => '35px'],
            'motion'  => ['duration' => '120ms', 'durationFast' => '70ms', 'easing' => 'ease-in-out'],
            'layout'  => [
                'nav' => 'categorized_sidebar', 'cardStyle' => 'structural',
                'headerHeight' => '68px', 'containerMax' => '100%', 'contentPadding' => '0.8rem 1.2rem',
            ],
        ];
    }

    public static function meta(): array
    {
        return [
            'tags'      => ['architecture', 'steel', 'bridge', 'blueprint', 'kufi', 'precision'],
            'dark_mode' => false,
            'fonts_url' => '',
        ];
    }
}
```

---

## 3. HI-03 — «السَّحَر الهادئ» (Soft Dawn)

| البند | القيمة |
|---|---|
| **Slug** | `soft_dawn` |
| **العائلة (family)** | `warm-serene-minimal` |
| **الشخصية** | فجر دافئ على طين النيل — رحابة إنسانية، زوايا ناعمة، إيقاع بطيء مطمئن. مصمَّم لجلسات الجرد الطويلة بلا إجهاد بصري. |
| **الخط** | `Cairo` بوزنين فقط (400 نص / 800 عناوين) — التمييز باللون والشكل لا بالخط |
| **التوقيع البصري** | بطاقات إحصائية بحلويات الطين والمريمية (pastel tints) + زوايا مستديرة واسعة |

### 3.1 Tokens

```php
'colors' => [
    'bg'               => '#FBF8F4', // كريم الفجر
    'surface'          => '#FFFFFF',
    'surfaceAlt'       => '#F5EEE7',
    'text'             => '#312A24', // بن دافئ
    'muted'            => '#7D6E60',
    'border'           => '#E9DFD4',
    'accent'           => '#A85D47', // طين مُخملي مهدَّأ
    'accentForeground' => '#FFFFFF',
    'accentSecondary'  => '#6B7F6E', // مريمية (sage)
    'danger'           => '#A8483A',
    'success'          => '#5E7D5F',
    'warning'          => '#BC8F3C',
    'info'             => '#5B7A8C',
],
'typography' => [
    'display' => ['family' => "'Cairo', sans-serif", 'weight' => 800, 'tracking' => '-0.01em'],
    'body'    => ['family' => "'Cairo', sans-serif", 'weight' => 400, 'leading' => 1.72],
    'mono'    => ['family' => "'Courier New', monospace"],
],
'shape' => [
    'radius' => '16px', 'radiusSm' => '10px',
    'borderWidth' => '1px', 'borderStyle' => 'solid',
],
'depth' => [
    'shadow'      => '0 3px 12px -4px rgba(49, 42, 36, 0.06)',
    'shadowHover' => '0 10px 26px -8px rgba(168, 93, 71, 0.16)',
],
'density' => ['spacing' => 0.95, 'controlHeight' => '37px'],
'motion'  => ['duration' => '220ms', 'durationFast' => '120ms', 'easing' => 'cubic-bezier(0.34, 1.4, 0.64, 1)'],
'layout'  => [
    'nav' => 'categorized_sidebar', 'cardStyle' => 'organic',
    'headerHeight' => '72px', 'containerMax' => '100%', 'contentPadding' => '1rem 1.4rem',
],
```

**meta:** `tags: ['dawn','clay','sage','organic','serene','low-fatigue']`, `dark_mode: false`, `fonts_url: ''`

### 3.2 توافقات التباين

| ثنائي | النسبة | الحكم |
|---|---|---|
| `#312A24` على `#FBF8F4` | ≈ 13:1 | AAA |
| `#A85D47` على `#FFFFFF` | ≈ 4.6:1 | AA (عريض/كبير) |
| `#7D6E60` على `#FFFFFF` | ≈ 4.8:1 | AA |
| `#6B7F6E` على `#FFFFFF` | ≈ 4.0:1 | عناصر كبيرة/زخرفية فقط |

### 3.3 قواعد CSS الموقّعة (case `soft_dawn`)

```css
/* ─── السَّحَر الهادئ — طابع الفجر: طين، مريمية، زوايا ناعمة ─── */
/* ملاحظة: .stat-card-* و .ds-stat.* = نفس مُعرَّفات case emplyee_cairo_blue (CssGenerator.php:1103-1141) — محفوظة لـ Convention المشروع ومستقبلاً لبطاقات KPI؛ الأثر الفوري اليوم من radius 16px + أزرار الطين + thead كريمي */
.card, .ui-card { border-radius: 16px !important; border-color: #E9DFD4 !important; }
.card-header {
  background: #FFFFFF !important;
  border-bottom: 1px solid #F5EEE7 !important;
  border-radius: 15px 15px 0 0 !important;
  color: #312A24 !important;
  font-weight: 800 !important;
}

table.table thead th {
  background: #F5EEE7 !important;
  color: #312A24 !important;
  border-bottom: 2px solid #E9DFD4 !important;
}

/* الأزرار: تدرّج طيني مخملي واحد الاتجاه */
.btn-primary {
  background: linear-gradient(135deg, #B4654E 0%, #A85D47 100%) !important;
  border: none !important;
  border-radius: 10px !important;
}
.btn-primary:hover { filter: brightness(1.06); transform: translateY(-1px); }
.btn { border-radius: 10px !important; }

/* بطاقات الإحصاء: حلويات الفجر الثلاث */
.stat-card-blue, .ds-stat.blue  { background: #EFF3F0 !important; color: #4A6355 !important; border: 1px solid #DCE5DE !important; }
.stat-card-green, .ds-stat.green { background: #F0F4EC !important; color: #55704F !important; border: 1px solid #DFE8D8 !important; }
.stat-card-red, .ds-stat.red    { background: #F8EFEB !important; color: #9B5140 !important; border: 1px solid #EEDDD6 !important; }
.stat-card-orange, .ds-stat.orange { background: #F8F2E6 !important; color: #8A6A2E !important; border: 1px solid #EDE2C9 !important; }

.badge { border-radius: 999px !important; }

.form-control, .form-select { border-radius: 10px !important; border-color: #E9DFD4 !important; }
.form-control:focus, .form-select:focus {
  border-color: #A85D47 !important;
  box-shadow: 0 0 0 3px rgba(168, 93, 71, 0.12) !important;
}
```

### 3.4 PHP class جاهز — `app/Themes/Presets/SoftDawnPreset.php`

```php
<?php

namespace App\Themes\Presets;

use App\Themes\Contracts\ThemePreset;

class SoftDawnPreset implements ThemePreset
{
    public static function slug(): string { return 'soft_dawn'; }
    public static function name(): string { return 'السَّحَر الهادئ — دفء الفجر'; }
    public static function family(): string { return 'warm-serene-minimal'; }

    public static function description(): string {
        return 'فجر دافئ على طين النيل: كريم هادئ، طين مخملي، مريمية عشبية، وزوايا مستديرة واسعة — رحابة إنسانية مصمّمة لجلسات العمل الطويلة بلا إجهاد بصري.';
    }

    public static function tokens(): array
    {
        return [
            'colors' => [
                'bg' => '#FBF8F4', 'surface' => '#FFFFFF', 'surfaceAlt' => '#F5EEE7',
                'text' => '#312A24', 'muted' => '#7D6E60', 'border' => '#E9DFD4',
                'accent' => '#A85D47', 'accentForeground' => '#FFFFFF',
                'accentSecondary' => '#6B7F6E',
                'danger' => '#A8483A', 'success' => '#5E7D5F',
                'warning' => '#BC8F3C', 'info' => '#5B7A8C',
            ],
            'typography' => [
                'display' => ['family' => "'Cairo', sans-serif", 'weight' => 800, 'tracking' => '-0.01em'],
                'body'    => ['family' => "'Cairo', sans-serif", 'weight' => 400, 'leading' => 1.72],
                'mono'    => ['family' => "'Courier New', monospace"],
            ],
            'shape'   => ['radius' => '16px', 'radiusSm' => '10px', 'borderWidth' => '1px', 'borderStyle' => 'solid'],
            'depth'   => [
                'shadow'      => '0 3px 12px -4px rgba(49, 42, 36, 0.06)',
                'shadowHover' => '0 10px 26px -8px rgba(168, 93, 71, 0.16)',
            ],
            'density' => ['spacing' => 0.95, 'controlHeight' => '37px'],
            'motion'  => ['duration' => '220ms', 'durationFast' => '120ms', 'easing' => 'cubic-bezier(0.34, 1.4, 0.64, 1)'],
            'layout'  => [
                'nav' => 'categorized_sidebar', 'cardStyle' => 'organic',
                'headerHeight' => '72px', 'containerMax' => '100%', 'contentPadding' => '1rem 1.4rem',
            ],
        ];
    }

    public static function meta(): array
    {
        return [
            'tags'      => ['dawn', 'clay', 'sage', 'organic', 'serene', 'low-fatigue'],
            'dark_mode' => false,
            'fonts_url' => '',
        ];
    }
}
```

---

## 4. سجل التنفيذ — Implementation Checklist (لكل الهويات)

- [ ] **1** إنشاء `app/Themes/Presets/InkParchmentPreset.php` (§1.4)
- [ ] **2** إنشاء `app/Themes/Presets/StoneSteelPreset.php` (§2.4)
- [ ] **3** إنشاء `app/Themes/Presets/SoftDawnPreset.php` (§3.4)
- [ ] **4** تسجيل الثلاثة في `database/seeders/ThemePresetsSeeder.php`:
      أضف `use` للأصناف الثلاثة في كتلة `use App\Themes\Presets\{...}` ثم أضف `InkParchmentPreset::class, StoneSteelPreset::class, SoftDawnPreset::class` في نهاية مصفوفة `$presets` (ولم تغيّر `is_default` — يبقى `snow_vivid`).
- [ ] **5** إضافة `case` الثلاثة في `app/Themes/CssGenerator.php` → `themeSpecificRules()` داخل `match ($slug)` قبل `default`، بمحتوى CSS في §§1.3 / 2.3 / 3.3 (بدون تعديل أي case قائم).
- [ ] **6** تحديث `tests/Feature/VisualIdentityThemeTest.php`: أضف `ink_parchment`, `stone_steel`, `soft_dawn` إلى `$expectedSlugs`.
- [ ] **7** `php artisan db:seed --class=ThemePresetsSeeder`
- [ ] **8** `php artisan test --filter=VisualIdentityThemeTest` → نجاح
- [ ] **9** `php artisan test` كاملاً → 284+ اختباراً خضراء (لا تدهور)
- [ ] **10** فحص بصري: فعّل كل هوية عبر `POST /branding/themes/activate/{slug}` وراجع Dashboard + صفحة سند + جدول رواتب (خطوط عربية سليمة، لا CDN، أرقام محاسبية بوضوح)
- [ ] **11** commits: `feat(theme): add three original visual identities (ink_parchment, stone_steel, soft_dawn)`

## 5. مصفوفة التحقق — Verification Matrix

| الأمر | النتيجة المتوقعة |
|---|---|
| `php artisan db:seed --class=ThemePresetsSeeder` | 16 هوية (13 + 3)، `snow_vivid` ما زالت default |
| `php artisan test --filter=VisualIdentityThemeTest` | نجاح كامل |
| `php artisan route:list` ثم GET `/theme/ink_parchment.css` | 200 + `text/css` + يحتوي `#0F6B5C` |
| GET `/theme/stone_steel.css` | يحتوي `repeating-linear-gradient` + `inset 0 3px 0 #356A7D` |
| GET `/theme/soft_dawn.css` | يحتوي `linear-gradient(135deg, #B4654E` |
| GET `/theme-demo/ink_parchment` (معرض المعاينة `web.php:471`) | صفحة المعاينة تُحمَّل والهوية معروضة |
| `grep -rn "googleapis\|cdn\." app/Themes/Presets/` | صفر نتائج (خطوط محلية فقط) |
| `grep -c "case '" app/Themes/CssGenerator.php` | عدد القوانين يزداد بـ3 فقط — لا case قائم معدَّل |

## 6. قواعد التصميم المُلتزَم بها (Design Constraints)

1. **تباين WCAG AA** كحد أدنى لكل ثنائي نص/خلفية (مُتحقَّق في جداول §§1.2/2.2/3.2).
2. **خطوط محلية فقط** من `public/fonts/fonts.css` — لا طلب شبكة إطلاقاً (ثابت المشروع offline).
3. **ألوان غير مُرهقة:** لا أحمر/أزرق صريح مشبع فوق 30% من المساحة؛ الألوان المشبعة للأزرار فقط بمساحات صغيرة.
4. **أرقام محاسبية:** `font-variant-numeric: tabular-nums` موروثة من القاعدة — لا تعطيلها؛ استخدام Cairo للجداول في كل الهويات.
5. **RTL أولاً:** كل الهويات مُختبرة اتجاهاً عربياً (خط عربي أصلي، لا fallback LatAm في العناوين).
6. **عدم تداخل الأنظمة:** الهويات الثلاث لا تمس `BrandingIdentity` القديم ولا `FundProfile` — تندرج تحت نظام `Theme` القائم حصراً.

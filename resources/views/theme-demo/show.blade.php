<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="{{ $theme->slug }}" data-layout="{{ $theme->token('layout.nav') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $theme->name }} — معاينة</title>

    {{-- ★ الخطوط المحلية --}}
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    @if($fonts = $theme->meta['fonts_url'] ?? null)
        @if(!preg_match('#^https?://#i', $fonts))
            <link rel="stylesheet" href="{{ $fonts }}">
        @endif
    @endif

    {{-- ★ ملف CSS المُولَّد من الـ tokens --}}
    <link rel="stylesheet" href="{{ route('theme.css', $theme) }}">
</head>
<body>

<div class="ui-container" style="padding-top: 3rem; padding-bottom: 3rem;">

    {{-- ═══ Header ═══ --}}
    <header style="margin-bottom: 3rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem;">
            <span class="ui-badge">{{ $theme->slug }}</span>
            @if($theme->is_default)
                <span class="ui-badge" style="background: var(--c-accent); color: var(--c-accent-fg); border-color: var(--c-accent);">
                    افتراضية
                </span>
            @endif
            @if($theme->is_system)
                <span class="ui-badge">PRESET</span>
            @endif
        </div>

        <h1>{{ $theme->name }}</h1>
        <p style="font-size: 1.125rem; color: var(--c-muted); max-width: 60ch; margin-top: 0.5rem;">
            {{ $theme->description }}
        </p>
    </header>

    {{-- ═══ Row 1: Typography ═══ --}}
    <section style="margin-bottom: 2.5rem;">
        <h2>الخطوط</h2>
        <div class="ui-card">
            <h1 style="margin-bottom: 0.5rem;">عنوان بحجم كبير</h1>
            <h2 style="margin-bottom: 0.5rem;">عنوان فرعي</h2>
            <h3 style="margin-bottom: 1rem;">عنوان ثالث</h3>
            <p style="margin: 0 0 0.75rem; font-size: 1rem;">
                هذه فقرة نصية عادية تعرض الخط الأساسي للسمة. صندوق الزمالة للعاملين بشركة سند المالي
                يُقدّم خدمات اجتماعية وتأمينية شاملة للأعضاء وعائلاتهم.
            </p>
            <p style="margin: 0; color: var(--c-muted); font-size: 0.875rem;">
                نص ثانوي بلون خفيف — يُستخدم للتلميحات والتفاصيل.
            </p>
            <div style="margin-top: 1rem; padding: 0.75rem; background: var(--c-surface-alt); border-radius: var(--radius-sm);">
                <code class="ui-mono" style="font-size: 0.85rem;">
                    {{ $theme->slug }}-theme --v1.0 --accent={{ $theme->token('colors.accent') }}
                </code>
            </div>
        </div>
    </section>

    {{-- ═══ Row 2: Buttons ═══ --}}
    <section style="margin-bottom: 2.5rem;">
        <h2>الأزرار</h2>
        <div class="ui-card" style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
            <button class="ui-btn ui-btn--primary">زر أساسي</button>
            <button class="ui-btn">زر ثانوي</button>
            <button class="ui-btn ui-btn--danger">حذف</button>
            <a href="#" class="ui-btn">رابط كزر</a>
        </div>
    </section>

    {{-- ═══ Row 3: Inputs ═══ --}}
    <section style="margin-bottom: 2.5rem;">
        <h2>الحقول</h2>
        <div class="ui-card" style="display: grid; gap: 1rem;">
            <input type="text" class="ui-input" placeholder="ابحث عن عضو...">
            <input type="text" class="ui-input" value="قيمة معبّأة مسبقًا" readonly>
        </div>
    </section>

    {{-- ═══ Row 4: Cards Grid ═══ --}}
    <section style="margin-bottom: 2.5rem;">
        <h2>البطاقات</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1rem;">
            @foreach([
                ['title' => 'أحمد محمود', 'meta' => 'عضو #1042', 'accent' => true],
                ['title' => 'فاطمة علي',   'meta' => 'عضو #1087', 'accent' => false],
                ['title' => 'محمد سعيد',   'meta' => 'عضو #1113', 'accent' => false],
            ] as $card)
                <div class="ui-card">
                    <div style="display: flex; justify-content: space-between; align-items: start; gap: 1rem;">
                        <div>
                            <h3 style="font-size: 1.05rem; margin: 0 0 0.25rem;">{{ $card['title'] }}</h3>
                            <span style="color: var(--c-muted); font-size: 0.8rem;">{{ $card['meta'] }}</span>
                        </div>
                        <span style="width: 2.5rem; height: 2.5rem; border-radius: {{ $theme->token('shape.radiusSm') }}; background: {{ $card['accent'] ? 'var(--c-accent)' : 'var(--c-surface-alt)' }};"></span>
                    </div>
                    <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--c-border); display: flex; gap: 0.5rem; align-items: center;">
                        <span class="ui-badge">نشط</span>
                        <span class="ui-badge" style="color: var(--c-success);">مدفوع</span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ═══ Footer: Token Debug ═══ --}}
    <footer style="margin-top: 4rem; padding-top: 2rem; border-top: 1px solid var(--c-border);">
        <h3>قيم التصميم (Tokens)</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 0.5rem; font-family: var(--font-mono); font-size: 0.8rem; color: var(--c-muted);">
            @foreach([
                'radius' => $theme->token('shape.radius'),
                'border-width' => $theme->token('shape.borderWidth'),
                'border-style' => $theme->token('shape.borderStyle'),
                'shadow' => $theme->token('depth.shadow'),
                'density' => $theme->token('density.spacing'),
                'control-height' => $theme->token('density.controlHeight'),
                'motion' => $theme->token('motion.duration'),
                'easing' => $theme->token('motion.easing'),
                'layout' => $theme->token('layout.nav'),
            ] as $label => $value)
                <div>
                    <span style="opacity: 0.6;">{{ $label }}:</span>
                    <strong style="color: var(--c-text);">{{ $value }}</strong>
                </div>
            @endforeach
        </div>

        <div style="margin-top: 2rem;">
            <a href="{{ route('theme.demo.index') }}" class="ui-btn">← العودة لكل السمات</a>
        </div>
    </footer>

</div>

</body>
</html>
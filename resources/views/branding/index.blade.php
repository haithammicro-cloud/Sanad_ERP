@extends('layouts.app')

@section('content')
@php
    $currentNav = session('active_nav_override') ?: ($activeTheme?->token('layout.nav') ?? 'tabler_topbar');
    $isTopbarActive = in_array($currentNav, ['tabler_topbar', 'bento_luxury_dock', 'snow_cartoon_topbar', 'topbar', 'unslop_topbar'], true);
@endphp

<style>
    .studio-shell {
        max-width: 1440px;
        margin: 0 auto;
    }
    .studio-hairline {
        border: 1px solid var(--c-border, #E4E4E7);
        border-radius: 12px;
        background-color: var(--c-surface, #FFFFFF);
    }
    .swatch-chip {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        border: 1px solid rgba(15, 23, 42, 0.14);
        flex-shrink: 0;
    }
    .tnum {
        font-variant-numeric: tabular-nums;
    }
</style>

<div class="studio-shell py-2">
    {{-- شريط العنوان والتحكم --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-4 border-bottom gap-3">
        <div>
            <h2 class="mb-1 fw-bold" style="font-size: 22px; color: var(--c-text);">
                <i class="fas fa-swatchbook text-primary me-2"></i>مركز الهوية البصرية وتصميم الواجهات المالية
            </h2>
            <p class="mb-0 text-muted" style="font-size: 13px;">
                الهويات البصرية الثلاث المعتمدة رسمياً لنظام سند المالي والمحاسبي — صندوق التأمين الخاص للعاملين بالطرق والكباري (قرار 548 لسنة 1994)
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('branding.preview') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="fas fa-sliders-h me-1"></i> المعاينة المعيارية المقارنة
            </a>

            @if(session()->has('active_theme_slug') || session()->has('active_nav_override'))
                <form action="{{ route('branding.theme.reset_preview') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-warning rounded-pill px-3 fw-bold">
                        <i class="fas fa-undo me-1"></i> إنهاء المعاينة الحية
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4 shadow-sm border-success">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- كروت الهويات البصرية الثلاث المعتمدة --}}
    <div class="mb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
            <div>
                <h4 class="mb-1 fw-bold" style="font-size: 18px; color: var(--c-text);">
                    الهويات البصرية المعتمدة للنظام (3 هويات حصرية)
                </h4>
                <p class="mb-0 text-muted" style="font-size: 13px;">
                    يمكنك اعتماد أي هوية بنقرة واحدة لتصبح المظهر الرسمي الدائم لكافة مستخدمي المنظومة، أو معاينتها حياً في جلستك الحالية.
                </p>
            </div>
            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 fs-6">
                الهوية النشطة حالياً: <strong>{{ $activeTheme?->name ?? 'الافتراضي' }}</strong>
            </span>
        </div>

        <div class="row g-4">
            @foreach($themes as $theme)
                @php
                    $isDefault = (bool) $theme->is_default;
                    $isPreviewing = (session('active_theme_slug') === $theme->slug);
                    $isCurrent = $isPreviewing || (!$isPreviewing && !session()->has('active_theme_slug') && $isDefault);

                    $bg = $theme->token('colors.bg', '#FAFAFA');
                    $surface = $theme->token('colors.surface', '#FFFFFF');
                    $surfaceAlt = $theme->token('colors.surfaceAlt', '#F4F4F5');
                    $text = $theme->token('colors.text', '#171717');
                    $muted = $theme->token('colors.muted', '#52525B');
                    $border = $theme->token('colors.border', '#E4E4E7');
                    $accent = $theme->token('colors.accent', '#1E3A8A');
                    $accentFg = $theme->token('colors.accentForeground', '#FFFFFF');
                    $accentSec = $theme->token('colors.accentSecondary', $accent);
                    $radius = $theme->token('shape.radius', '12px');
                    $displayFont = $theme->token('typography.display.family', 'Cairo');

                    $badgeLabel = 'هوية معتمدة';
                    $badgeClass = 'bg-secondary';
                    if ($theme->slug === 'tabler_modern') {
                        $badgeLabel = 'الجيل الجديد 2026 • نموذج عملياتي';
                        $badgeClass = 'bg-info text-dark';
                    } elseif ($theme->slug === 'bento_luxury') {
                        $badgeLabel = 'الجيل الجديد 2026 • نموذج فاخر';
                        $badgeClass = 'bg-warning text-dark';
                    } elseif ($theme->slug === 'snow_vivid') {
                        $badgeLabel = 'النمط الكارتوني المشرق';
                        $badgeClass = 'bg-primary text-white';
                    }
                @endphp
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100 shadow-sm {{ $isCurrent ? 'border-2' : 'border' }}" style="border-radius: 16px; {{ $isCurrent ? 'border-color: var(--c-accent, #0284c7) !important; box-shadow: 0 10px 25px -5px rgba(2, 132, 199, 0.25) !important;' : '' }}">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="badge {{ $badgeClass }} mb-2 px-2 py-1 small">{{ $badgeLabel }}</span>
                                    <h5 class="mb-1 fw-bold" style="font-size: 16px; color: var(--c-text);">
                                        {{ $theme->name }}
                                    </h5>
                                </div>
                                @if($isCurrent)
                                    <span class="badge bg-success text-white px-2 py-1">
                                        {{ $isPreviewing ? 'قيد التجربة الحية' : 'مفعل للنظام' }}
                                    </span>
                                @endif
                            </div>

                            <p class="mb-3 text-muted small flex-grow-1" style="line-height: 1.6;">
                                {{ $theme->description }}
                            </p>

                            {{-- عينة الألوان --}}
                            <div class="p-2 mb-3 rounded-3 border bg-light d-flex align-items-center justify-content-between">
                                <span class="small text-muted fw-semibold">لوحة الألوان الأساسية:</span>
                                <div class="d-flex align-items-center gap-1">
                                    <div class="swatch-chip" title="الخلفية" style="background-color: {{ $bg }};"></div>
                                    <div class="swatch-chip" title="السطح" style="background-color: {{ $surface }};"></div>
                                    <div class="swatch-chip" title="اللون السيادي" style="background-color: {{ $accent }};"></div>
                                    <div class="swatch-chip" title="اللون الثانوي" style="background-color: {{ $accentSec }};"></div>
                                </div>
                            </div>

                            {{-- الخطوط المعتمدة --}}
                            <div class="small text-muted mb-3 d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-font me-1"></i> الخط الطباعي:</span>
                                <strong class="text-dark">{{ $displayFont }} + JetBrains Mono</strong>
                            </div>

                            {{-- أزرار الإجراءات --}}
                            <div class="d-flex flex-column gap-2 pt-2 border-top">
                                @if($theme->slug === 'tabler_modern')
                                    <a href="{{ url('preview_sanad_modern_ui.html#tab-ledger') }}" target="_blank" class="btn btn-sm btn-outline-info w-100 fw-bold">
                                        <i class="fas fa-external-link-alt me-1"></i> استعراض النموذج المستقل (اليومية العامة)
                                    </a>
                                @elseif($theme->slug === 'bento_luxury')
                                    <a href="{{ url('preview_sanad_bento_luxury.html') }}" target="_blank" class="btn btn-sm btn-outline-warning text-dark w-100 fw-bold">
                                        <i class="fas fa-external-link-alt me-1"></i> استعراض النموذج المستقل (المحاكي الفاخر)
                                    </a>
                                @endif

                                <div class="d-flex gap-2">
                                    <form action="{{ route('branding.theme.preview', $theme->id) }}" method="POST" class="flex-grow-1">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary w-100 fw-semibold">
                                            <i class="fas fa-eye me-1"></i> تجربة حية
                                        </button>
                                    </form>
                                    <form action="{{ route('branding.theme.activate', $theme->id) }}" method="POST" class="flex-grow-1">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold {{ $isDefault && !session()->has('active_theme_slug') ? 'disabled' : '' }}">
                                            <i class="fas fa-check me-1"></i> اعتماد للنظام
                                        </button>
                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- القسم 2: أكاديمية وقواعد تصميم الواجهات المالية --}}
    <div class="card mb-4 border shadow-sm rounded-4">
        <div class="card-header bg-light py-3">
            <h5 class="mb-0 fw-bold" style="font-size: 16px;">
                <i class="fas fa-graduation-cap text-primary me-2"></i>قواعد وحرفية تصميم الواجهات المالية والمحاسبية لنظام سند (Design Craft)
            </h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-lg-4 col-md-6">
                    <div class="p-3 h-100 studio-hairline">
                        <div class="small fw-bold mb-2 text-primary">القاعدة 1 — وضوح الغرض ودقة البيانات</div>
                        <p class="small mb-0 text-muted">
                            الواجهة المالية تبنى لإعطاء أرقام قطعية دون تشتيت بصري؛ تبرز النتائج المالية والحسابات بأرقام جدولية موحدة (tabular-nums) تمنع التداخل.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="p-3 h-100 studio-hairline">
                        <div class="small fw-bold mb-2 text-primary">القاعدة 2 — توازن الألوان ورمزيتها</div>
                        <p class="small mb-0 text-muted">
                            الأخضر مخصص للمبالغ الدائنة والأرباح والمطابقات المكتملة، والأحمر للمصروفات والمديونيات والعجز، بينما الإطار العام هادئ ومريح للعين أثناء العمل الطويل.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="p-3 h-100 studio-hairline">
                        <div class="small fw-bold mb-2 text-primary">القاعدة 3 — شبكة الـ 4px والانحناءات المتناسقة</div>
                        <p class="small mb-0 text-muted">
                            كل المسافات والأبعاد مبنية بمضاعفات الرقم 4 (8، 12، 16، 24 بكسل) مع الحفاظ على تناسق الحواف الداخلية والخارجية للبطاقات لضمان الإتقان المعماري.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

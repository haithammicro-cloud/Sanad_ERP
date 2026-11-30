{{-- شريط الملاحة والقائمة العائمة بنمط بينتو الفاخر Bento Luxury Edition --}}
<style>
.bento-luxury-header {
    position: sticky;
    top: 0;
    z-index: 1040;
    background: var(--c-surface, rgba(255, 255, 255, 0.98));
    backdrop-filter: blur(16px);
    border-bottom: 1px solid var(--c-border, #e2e8f0);
    padding: 0;
    box-shadow: 0 4px 20px -5px rgba(0,0,0,0.05);
}
.bento-luxury-top-tier {
    padding: 8px 24px;
    border-bottom: 1px solid var(--c-border, #e2e8f0);
}
.bento-luxury-nav-tier {
    padding: 4px 16px;
    background: var(--c-surface-alt, #fafaf9);
    overflow: visible;
}
.bento-luxury-brand {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: var(--c-text, #0f172a);
}
.bento-nav-btn {
    background: transparent;
    color: var(--c-text, #0f172a) !important;
    font-size: 12.5px;
    font-weight: 600;
    border: 1px solid transparent;
    border-radius: var(--radius-sm, 8px);
    padding: 4px 7px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-decoration: none;
    transition: all 0.15s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
}
.bento-nav-btn i {
    font-size: 13px;
    color: var(--c-accent-sec, #c29b38);
}
.bento-nav-btn:hover, .bento-nav-btn:focus {
    background: rgba(194, 155, 56, 0.12);
    color: var(--c-accent, #0f172a) !important;
}
.bento-nav-btn.active {
    background: rgba(194, 155, 56, 0.15);
    color: var(--c-accent, #0f172a) !important;
    border-color: rgba(194, 155, 56, 0.35);
    font-weight: 700;
}
.bento-nav-dropdown {
    background-color: var(--c-surface, #ffffff) !important;
    border: 1px solid var(--c-border, #e2e8f0) !important;
    border-radius: var(--radius, 18px) !important;
    box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.12) !important;
    padding: 10px !important;
    min-width: 240px;
}
.bento-nav-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px !important;
    border-radius: var(--radius-sm, 8px) !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    color: var(--c-text, #0f172a) !important;
}
.bento-nav-item:hover, .bento-nav-item.active {
    background-color: var(--c-surface-alt, #fbf3e0) !important;
    color: var(--c-accent-sec, #c29b38) !important;
}

/* Floating Dock for Bento Luxury */
.bento-floating-dock-container {
    position: fixed;
    bottom: 22px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(15, 23, 42, 0.92);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 40px;
    padding: 6px 16px;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 20px 45px rgba(0,0,0,0.28);
    z-index: 1050;
}
.bento-dock-item {
    background: transparent;
    border: none;
    color: #e2e8f0;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    transition: all 0.2s;
}
.bento-dock-item:hover {
    background: rgba(255, 255, 255, 0.15);
    color: #facc15;
    transform: translateY(-2px);
}
</style>

<div class="bento-luxury-header d-print-none">
    <!-- Top Executive Tier -->
    <div class="bento-luxury-top-tier d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="{{ route('dashboard') }}" class="bento-luxury-brand">
            @if(fund_logo())
                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 38px; max-width: 120px; object-fit: contain; border-radius: 8px;">
            @else
                <div class="p-2 rounded-3 text-white d-flex align-items-center justify-content-center shadow-sm" style="background: linear-gradient(135deg, #0f172a 0%, #0284c7 100%); width: 38px; height: 38px;">
                    <i class="fas fa-balance-scale text-warning fs-5"></i>
                </div>
            @endif
            <div>
                <div class="fw-bold fs-6 lh-1" style="color: var(--c-text);">{{ fund_short_name() ?: (fund_name() ?: 'سَنَد • المنظومة الفاخرة') }}</div>
                <small class="text-muted" style="font-size: 11px;">صندوق التأمين الخاص للعاملين بالطرق والكباري • قرار 548</small>
            </div>
        </a>

        <div class="d-none d-lg-flex align-items-center gap-3">
            <div class="d-flex align-items-center gap-2 border rounded-pill px-3 py-1 bg-light-subtle small">
                <span class="badge bg-success rounded-circle p-1"></span>
                <span>الميزان اليومي: <strong class="text-success font-monospace">متوازن 100%</strong></span>
                <span class="text-muted">|</span>
                <span>الرقابة المالية: <strong class="text-primary font-monospace">قرار 691 لسنة 2026</strong></span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            @can('settings.branding.manage')
            <a href="{{ route('branding.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="fas fa-swatchbook text-warning"></i>
                <span class="d-none d-md-inline">الهوية البصرية</span>
            </a>
            @endcan

            @auth
            <div class="d-flex align-items-center gap-2 border rounded-pill px-3 py-1" style="background: var(--c-surface-alt); border-color: var(--c-border) !important;">
                <i class="fas fa-user-shield text-warning" style="font-size: 12px;"></i>
                <span style="font-size: 12px; font-weight: 600; color: var(--c-text);">{{ auth()->user()->name }}</span>
            </div>
            @endauth
        </div>
    </div>

    <!-- Secondary Navigation Tier: 100% Full Width (All 9 items fit seamlessly inside screen) -->
    <div class="bento-luxury-nav-tier d-flex align-items-center">
        <nav class="d-flex align-items-center flex-wrap gap-1 w-100" aria-label="التنقل الرئيسي المالي">
            @include('layouts.navbars.dynamic_nav_menu', [
                'mode' => 'dropdown_divs',
                'btnClass' => 'bento-nav-btn',
                'dropdownMenuClass' => 'bento-nav-dropdown',
                'dropdownItemClass' => 'bento-nav-item',
                'usePods' => false,
            ])
        </nav>
    </div>
</div>

<!-- Floating Action Dock -->
<div class="bento-floating-dock-container d-print-none">
    <a href="{{ route('dashboard') }}" class="bento-dock-item">
        <i class="fas fa-th-large text-warning"></i> لوحة التحكم
    </a>
    <a href="{{ route('benefits.calculate') }}" class="bento-dock-item">
        <i class="fas fa-calculator text-info"></i> حاسبة المزايا
    </a>
    <a href="{{ Route::has('reports.trial_balance') ? route('reports.trial_balance') : (Route::has('financial-periods.index') ? route('financial-periods.index') : '#') }}" class="bento-dock-item">
        <i class="fas fa-balance-scale text-success"></i> ميزان المراجعة
    </a>
    <button type="button" class="bento-dock-item" onclick="window.print()">
        <i class="fas fa-print text-white"></i> طباعة A4
    </button>
</div>

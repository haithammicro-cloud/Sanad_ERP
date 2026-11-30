{{-- شريط الملاحة العلوي بنمط تابلوه Tabler Modern Operations --}}
<style>
.tabler-topbar-wrapper {
    position: sticky;
    top: 0;
    z-index: 1040;
    background: var(--c-surface, #ffffff);
    border-bottom: 1px solid var(--c-border, #e2e8f0);
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.tabler-header-top {
    min-height: 58px;
    padding: 8px 24px;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    border-bottom: 2px solid var(--c-accent, #0284c7);
}
.tabler-brand-box {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #ffffff;
}
.tabler-ribbon-bar {
    min-height: 44px;
    padding: 3px 16px;
    background: var(--c-surface, #ffffff);
    border-bottom: 1px solid var(--c-border, #e2e8f0);
    overflow: visible;
}
.tabler-nav-btn {
    background: transparent;
    color: var(--c-text, #0f172a) !important;
    font-size: 12.5px;
    font-weight: 600;
    border: 1px solid transparent;
    border-radius: var(--radius-sm, 6px);
    padding: 4px 7px;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-decoration: none;
    transition: all 0.15s ease-in-out;
    white-space: nowrap;
}
.tabler-nav-btn i {
    font-size: 14px;
    color: var(--c-muted, #64748b);
}
.tabler-nav-btn:hover, .tabler-nav-btn:focus {
    background: var(--c-surface-alt, #f1f5f9);
    color: var(--c-accent, #0284c7) !important;
}
.tabler-nav-btn:hover i {
    color: var(--c-accent, #0284c7);
}
.tabler-nav-btn.active {
    background: rgba(2, 132, 199, 0.08);
    color: var(--c-accent, #0284c7) !important;
    border-color: rgba(2, 132, 199, 0.2);
}
.tabler-nav-dropdown {
    background-color: var(--c-surface, #ffffff) !important;
    border: 1px solid var(--c-border, #e2e8f0) !important;
    border-radius: var(--radius, 10px) !important;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1) !important;
    padding: 8px !important;
    min-width: 230px;
}
.tabler-nav-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px !important;
    border-radius: var(--radius-sm, 6px) !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    color: var(--c-text, #0f172a) !important;
}
.tabler-nav-item:hover, .tabler-nav-item.active {
    background-color: var(--c-surface-alt, #f1f5f9) !important;
    color: var(--c-accent, #0284c7) !important;
}
</style>

<div class="tabler-topbar-wrapper d-print-none">
    <!-- Top Executive Header -->
    <div class="tabler-header-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="{{ route('dashboard') }}" class="tabler-brand-box">
            @if(fund_logo())
                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 38px; max-width: 120px; object-fit: contain; border-radius: 6px;">
            @else
                <div class="bg-primary text-white p-2 rounded-2 d-flex align-items-center justify-content-center shadow-sm" style="width: 38px; height: 38px;">
                    <i class="fas fa-shield-alt fs-5"></i>
                </div>
            @endif
            <div>
                <div class="fw-bold text-white fs-6 lh-1">{{ fund_short_name() ?: (fund_name() ?: 'نظام سند المالي والمحاسبي') }}</div>
                <small class="text-white-50" style="font-size: 11px;">صندوق التأمين الخاص للعاملين بالطرق والكباري • قرار 548</small>
            </div>
        </a>

        <div class="d-flex align-items-center gap-3">
            <div class="d-none d-lg-flex align-items-center bg-dark bg-opacity-50 px-3 py-1 rounded-pill border border-secondary border-opacity-25 text-white small gap-2">
                <span class="badge bg-success rounded-circle p-1"></span>
                <span>الميزان اليومي: <strong class="text-success font-monospace">متوازن 100%</strong></span>
                <span class="text-white-50">|</span>
                <span>الرقابة المالية: <strong class="text-info font-monospace">قرار 691 لسنة 2026</strong></span>
            </div>

            @can('settings.branding.manage')
            <a href="{{ route('branding.index') }}" class="btn btn-sm btn-outline-light border-opacity-25 py-1 px-3 d-inline-flex align-items-center gap-2">
                <i class="fas fa-swatchbook"></i>
                <span class="d-none d-md-inline">الهوية والواجهات</span>
            </a>
            @endcan

            @auth
            <div class="d-flex align-items-center gap-2 bg-dark bg-opacity-25 border border-white border-opacity-10 rounded-pill px-3 py-1 text-white">
                <i class="fas fa-user-circle fs-6 text-info"></i>
                <span class="small fw-semibold">{{ auth()->user()->name }}</span>
            </div>
            @endauth
        </div>
    </div>

    <!-- Secondary Ribbon for System Navigation: 100% fits inside screen without overflow -->
    <div class="tabler-ribbon-bar d-flex align-items-center">
        <nav class="d-flex align-items-center flex-wrap gap-1 w-100" aria-label="التنقل المالي">
            @include('layouts.navbars.dynamic_nav_menu', [
                'mode' => 'dropdown_divs',
                'btnClass' => 'tabler-nav-btn',
                'dropdownMenuClass' => 'tabler-nav-dropdown',
                'dropdownItemClass' => 'tabler-nav-item',
                'usePods' => false,
            ])
        </nav>
    </div>
</div>

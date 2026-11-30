{{-- شريط علوي هادئ وفق معايير Unslop — ارتفاع 56px، حدود شعرية، وأيقونات أحادية بدون كبسولات لونية --}}
<style>
.unslop-topbar {
    min-height: 56px;
    background-color: var(--c-surface, #FFFFFF);
    border-bottom: 1px solid var(--c-border, #E4E4E7);
    position: sticky;
    top: 0;
    z-index: 1040;
    padding: 8px 20px;
}
.unslop-top-brand {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: var(--c-text, #171717);
}
.unslop-top-brand-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--c-text, #171717);
    margin: 0;
    line-height: 1.1;
}
.unslop-top-brand-sub {
    font-size: 12px;
    color: var(--c-muted, #52525B);
}
.unslop-top-btn {
    background: transparent;
    color: var(--c-muted, #52525B) !important;
    font-size: 14px;
    font-weight: 500;
    border: 1px solid transparent;
    border-radius: var(--radius-sm, 8px);
    padding: 6px 10px;
    min-height: 36px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    transition: background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                border-color 150ms cubic-bezier(0.22, 1, 0.36, 1);
}
.unslop-top-btn i {
    font-size: 14px;
    color: var(--c-muted, #52525B);
}
.unslop-top-btn:hover, .unslop-top-btn:focus {
    background-color: var(--c-surface-alt, #F4F4F5);
    color: var(--c-text, #171717) !important;
    opacity: 1;
}
.unslop-top-btn.active {
    background-color: var(--c-surface-alt, #F4F4F5);
    color: var(--c-text, #171717) !important;
    border-color: var(--c-border, #E4E4E7);
    font-weight: 600;
}
.unslop-top-btn.active i {
    color: var(--c-accent, #1E3A8A);
}
.unslop-top-dropdown {
    background-color: var(--c-surface, #FFFFFF) !important;
    border: 1px solid var(--c-border, #E4E4E7) !important;
    border-radius: var(--radius, 12px) !important;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08) !important;
    padding: 6px !important;
    min-width: 224px;
}
.unslop-top-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 7px 10px !important;
    border-radius: var(--radius-sm, 8px) !important;
    font-size: 13px !important;
    font-weight: 400 !important;
    color: var(--c-text, #171717) !important;
}
.unslop-top-item i {
    width: 16px;
    text-align: center;
    color: var(--c-muted, #52525B);
}
.unslop-top-item:hover, .unslop-top-item.active {
    background-color: var(--c-surface-alt, #F4F4F5) !important;
    color: var(--c-accent, #1E3A8A) !important;
}
.unslop-top-item:hover i, .unslop-top-item.active i {
    color: var(--c-accent, #1E3A8A) !important;
}
</style>

<header class="unslop-topbar d-print-none">
    <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2 px-0">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="unslop-top-brand me-2">
                @if(fund_logo())
                    <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 36px; max-width: 120px; object-fit: contain; border-radius: 6px;">
                @else
                    <span class="d-inline-flex align-items-center justify-content-center border rounded-2" style="width: 34px; height: 34px; background-color: var(--c-surface-alt); border-color: var(--c-border) !important; color: var(--c-accent);">
                        <i class="fas fa-landmark"></i>
                    </span>
                @endif
                <div>
                    <div class="unslop-top-brand-title">{{ fund_short_name() ?: (fund_name() ?: 'نظام سند المالي') }}</div>
                    <div class="unslop-top-brand-sub">قرار 548 لسنة 1994</div>
                </div>
            </a>

            <div class="vr mx-1 opacity-25 d-none d-xl-block" style="height: 24px;"></div>

            <nav class="d-flex flex-wrap align-items-center gap-1" aria-label="التنقل العلوي">
                @include('layouts.navbars.dynamic_nav_menu', [
                    'mode' => 'dropdown_divs',
                    'btnClass' => 'unslop-top-btn',
                    'dropdownMenuClass' => 'unslop-top-dropdown',
                    'dropdownItemClass' => 'unslop-top-item',
                    'usePods' => false,
                ])
            </nav>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
            @can('settings.branding.manage')
            <form action="{{ route('branding.layout.switch') }}" method="POST" class="m-0">
                @csrf
                <input type="hidden" name="nav_mode" value="unslop_sidebar">
                <button type="submit" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2" title="التبديل إلى الشريط الجانبي (260px)">
                    <i class="fas fa-columns"></i>
                    <span class="d-none d-lg-inline">شريط جانبي</span>
                </button>
            </form>
            <a href="{{ route('branding.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2" title="مركز الهوية البصرية">
                <i class="fas fa-swatchbook"></i>
                <span class="d-none d-xl-inline">الهوية البصرية</span>
            </a>
            @endcan

            @auth
            <div class="d-flex align-items-center gap-2 border rounded-2 px-3 py-1" style="background-color: var(--c-surface-alt); border-color: var(--c-border) !important; min-height: 36px;">
                <i class="fas fa-user" style="font-size: 13px; color: var(--c-muted);"></i>
                <span style="font-size: 13px; font-weight: 500; color: var(--c-text);">{{ auth()->user()->name }}</span>
            </div>
            @endauth
        </div>
    </div>
</header>

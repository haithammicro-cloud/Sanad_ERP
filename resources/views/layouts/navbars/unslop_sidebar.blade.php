{{-- شريط جانبي هادئ وفق معايير Unslop — عرض ثابت 260px، أيقونات موحدة، وهرمية مسافات على شبكة 4px --}}
<style>
.unslop-sidebar {
    width: 260px;
    background-color: var(--c-surface, #FFFFFF);
    border-left: 1px solid var(--c-border, #E4E4E7);
    color: var(--c-text, #171717);
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    z-index: 1030;
}
.unslop-brand-box {
    padding: 16px;
    border-bottom: 1px solid var(--c-border, #E4E4E7);
    display: flex;
    align-items: center;
    gap: 12px;
}
.unslop-brand-glyph {
    width: 36px;
    height: 36px;
    border-radius: var(--radius-sm, 8px);
    background-color: var(--c-surface-alt, #F4F4F5);
    border: 1px solid var(--c-border, #E4E4E7);
    color: var(--c-accent, #1E3A8A);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.unslop-brand-title {
    font-size: 15px;
    font-weight: 600;
    color: var(--c-text, #171717);
    margin: 0;
    line-height: 1.2;
}
.unslop-brand-meta {
    font-size: 12px;
    color: var(--c-muted, #52525B);
    margin-top: 2px;
}
.unslop-sidebar-scroll {
    flex-grow: 1;
    overflow-y: auto;
    padding: 12px;
    scrollbar-width: thin;
}
.unslop-section-label {
    font-size: 12px;
    font-weight: 500;
    color: var(--c-muted, #52525B);
    padding: 0 8px;
    margin-top: 20px;
    margin-bottom: 6px;
}
.unslop-section-label:first-child {
    margin-top: 4px;
}
.unslop-nav-link {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 34px;
    padding: 6px 10px;
    margin-bottom: 2px;
    border-radius: var(--radius-sm, 8px);
    color: var(--c-muted, #52525B) !important;
    font-size: 14px;
    font-weight: 400;
    text-decoration: none;
    border-right: 3px solid transparent;
    transition: background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                color 150ms cubic-bezier(0.22, 1, 0.36, 1);
}
.unslop-nav-link i {
    width: 18px;
    text-align: center;
    font-size: 14px;
    color: var(--c-muted, #52525B);
    flex-shrink: 0;
}
.unslop-nav-link:hover {
    background-color: var(--c-surface-alt, #F4F4F5);
    color: var(--c-text, #171717) !important;
    opacity: 1;
}
.unslop-nav-link:hover i {
    color: var(--c-text, #171717);
}
.unslop-nav-link.active {
    background-color: var(--c-surface-alt, #F4F4F5);
    color: var(--c-text, #171717) !important;
    font-weight: 600;
    border-right-color: var(--c-accent, #1E3A8A);
}
.unslop-nav-link.active i {
    color: var(--c-accent, #1E3A8A);
}
.unslop-sidebar-footer {
    padding: 12px 16px;
    border-top: 1px solid var(--c-border, #E4E4E7);
    background-color: var(--c-surface, #FFFFFF);
}
</style>

<aside class="unslop-sidebar d-print-none">
    <a href="{{ route('dashboard') }}" class="unslop-brand-box text-decoration-none">
        @if(fund_logo())
            <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 36px; max-width: 96px; object-fit: contain; border-radius: 6px;">
        @else
            <span class="unslop-brand-glyph"><i class="fas fa-landmark"></i></span>
        @endif
        <div class="min-w-0">
            <div class="unslop-brand-title text-truncate">{{ fund_short_name() ?: (fund_name() ?: 'نظام سند المالي') }}</div>
            <div class="unslop-brand-meta">قرار 548 لسنة 1994</div>
        </div>
    </a>

    <nav class="unslop-sidebar-scroll" aria-label="القائمة الجانبية">
        @include('layouts.navbars.dynamic_nav_menu', [
            'mode' => 'sidebar',
            'linkClass' => 'unslop-nav-link',
            'sectionTitleClass' => 'unslop-section-label',
        ])
    </nav>

    <div class="unslop-sidebar-footer">
        @can('settings.branding.manage')
        <form action="{{ route('branding.layout.switch') }}" method="POST" class="mb-2">
            @csrf
            <input type="hidden" name="nav_mode" value="unslop_topbar">
            <button type="submit" class="btn btn-sm btn-outline-secondary w-100 d-flex align-items-center justify-content-center gap-2">
                <i class="fas fa-window-maximize"></i>
                <span>التبديل إلى الشريط العلوي (56px)</span>
            </button>
        </form>
        @endcan

        @auth
        <div class="d-flex justify-content-between align-items-center gap-2 pt-1">
            <div class="small text-truncate" style="color: var(--c-text); font-weight: 500;">{{ auth()->user()->name }}</div>
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" title="تسجيل الخروج">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </form>
        </div>
        @endauth
    </div>
</aside>

{{-- الشريط الجانبي المستوحى من هوية Ember / EmberAI — بحث سريع (Ctrl+K) + قطاعات بنقاط حالة لونية --}}
@php
    $isVioletEmber = ($activeTheme?->slug === 'ember_violet');
@endphp
<style>
.ember-sidebar {
    width: 268px;
    background-color: {{ $isVioletEmber ? '#140E33' : '#0F0F10' }};
    border-left: 1px solid {{ $isVioletEmber ? '#2C2470' : 'rgba(237, 237, 237, 0.08)' }};
    color: {{ $isVioletEmber ? '#D6D2FF' : '#EDEDED' }};
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    z-index: 1030;
    padding: 12px 14px;
}
.ember-brand-row {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 36px;
    margin-bottom: 16px;
    text-decoration: none;
}
.ember-brand-mark {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 14px;
    color: #FFFFFF;
    @if($isVioletEmber)
    background: linear-gradient(135deg, #8B5CF6 0%, #3B82F6 100%);
    box-shadow: 0 0 16px rgba(139, 92, 246, 0.55);
    @else
    background: #232325;
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #EDEDED;
    @endif
}
.ember-brand-name {
    font-size: 16px;
    font-weight: 600;
    line-height: 1.1;
    @if($isVioletEmber)
    background: linear-gradient(135deg, #E9D5FF 0%, #60A5FA 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    @else
    color: #EDEDED;
    @endif
}
.ember-pro-badge {
    font-size: 10px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 999px;
    font-variant-numeric: tabular-nums;
    @if($isVioletEmber)
    background: linear-gradient(135deg, #A855F7 0%, #3B82F6 100%);
    box-shadow: 0 0 10px rgba(168, 85, 247, 0.45);
    color: #FFFFFF;
    @else
    background: #232325;
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #A1A1A6;
    @endif
}
.ember-search-box {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 38px;
    padding: 0 10px;
    border-radius: {{ $isVioletEmber ? '999px' : '8px' }};
    margin-bottom: 14px;
    @if($isVioletEmber)
    background-color: #1F1850;
    border: 1px solid #5B4BC4;
    box-shadow: 0 0 16px rgba(139, 92, 246, 0.3);
    @else
    background-color: #19191B;
    border: 1px solid rgba(237, 237, 237, 0.08);
    @endif
}
.ember-search-input {
    background: transparent !important;
    border: none !important;
    outline: none !important;
    box-shadow: none !important;
    color: {{ $isVioletEmber ? '#EFEAFF' : '#EDEDED' }} !important;
    font-size: 13px !important;
    width: 100%;
    padding: 0 !important;
    height: auto !important;
    min-height: 0 !important;
}
.ember-search-input::placeholder {
    color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};
}
.ember-kbd {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 2px 6px;
    font-size: 10px;
    font-weight: 600;
    border-radius: 5px;
    font-variant-numeric: tabular-nums;
    flex-shrink: 0;
    @if($isVioletEmber)
    background: linear-gradient(135deg, #A855F7 0%, #3B82F6 100%);
    color: #FFFFFF;
    @else
    background: #232325;
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #A1A1A6;
    @endif
}
.ember-divider {
    height: 1px;
    margin: 4px -14px 12px;
    background-color: {{ $isVioletEmber ? '#2F2672' : 'rgba(237, 237, 237, 0.08)' }};
}
.ember-nav-scroll {
    flex-grow: 1;
    overflow-y: auto;
    scrollbar-width: thin;
}
.ember-section-label {
    font-size: 11px;
    font-weight: 600;
    color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};
    padding: 4px 8px;
    margin-top: 14px;
    margin-bottom: 4px;
}
.ember-section-label:first-child {
    margin-top: 2px;
}
.ember-nav-link {
    display: flex;
    align-items: center;
    gap: 10px;
    height: 36px;
    padding: 0 10px;
    margin-bottom: 3px;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 500;
    text-decoration: none;
    color: {{ $isVioletEmber ? '#D6D2FF' : '#A1A1A6' }} !important;
    transition: background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
                color 150ms cubic-bezier(0.22, 1, 0.36, 1);
}
.ember-nav-link i {
    width: 18px;
    text-align: center;
    font-size: 14px;
    color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};
    flex-shrink: 0;
}
.ember-nav-link:hover {
    background-color: rgba(255, 255, 255, 0.07);
    color: #FFFFFF !important;
    opacity: 1;
}
.ember-nav-link:hover i {
    color: {{ $isVioletEmber ? '#C4B5FD' : '#EDEDED' }};
}
.ember-nav-link.active {
    color: #FFFFFF !important;
    font-weight: 600;
    @if($isVioletEmber)
    background: linear-gradient(135deg, #7C3AED 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(124, 58, 237, 0.45);
    @else
    background-color: #232325;
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12);
    @endif
}
.ember-nav-link.active i {
    color: #FFFFFF;
}
.ember-sectors-group {
    padding-top: 10px;
    margin-top: 10px;
    border-top: 1px solid {{ $isVioletEmber ? '#2F2672' : 'rgba(237, 237, 237, 0.08)' }};
}
.ember-sector-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 5px 8px;
    font-size: 12.5px;
    color: {{ $isVioletEmber ? '#D6D2FF' : '#A1A1A6' }};
    text-decoration: none;
    border-radius: 6px;
}
.ember-sector-row:hover {
    background-color: rgba(255, 255, 255, 0.05);
    color: #FFFFFF;
}
.ember-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}
</style>

<aside class="ember-sidebar d-print-none">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <a href="{{ route('dashboard') }}" class="ember-brand-row mb-0">
            @if(fund_logo())
                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 32px; max-width: 80px; object-fit: contain; border-radius: 8px;">
            @else
                <span class="ember-brand-mark"><i class="fas fa-layer-group"></i></span>
            @endif
            <span class="ember-brand-name">{{ fund_short_name() ?: 'سند المالي' }}</span>
            <span class="ember-pro-badge">548</span>
        </a>
        @can('settings.branding.manage')
        <form action="{{ route('branding.layout.switch') }}" method="POST" class="m-0">
            @csrf
            <input type="hidden" name="nav_mode" value="unslop_topbar">
            <button type="submit" class="btn btn-sm py-1 px-2 border-0" style="background: rgba(255,255,255,0.06); color: {{ $isVioletEmber ? '#D6D2FF' : '#A1A1A6' }};" title="تبديل للشريط العلوي">
                <i class="fas fa-columns"></i>
            </button>
        </form>
        @endcan
    </div>

    <div class="ember-search-box">
        <i class="fas fa-search" style="font-size: 12px; color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};"></i>
        <input type="text" id="emberSidebarSearch" class="ember-search-input" placeholder="بحث سريع في القوائم..." autocomplete="off">
        <span class="ember-kbd">Ctrl+K</span>
    </div>

    <div class="ember-divider"></div>

    <nav class="ember-nav-scroll" id="emberNavContainer" aria-label="التنقل الرئيسي">
        @include('layouts.navbars.dynamic_nav_menu', [
            'mode' => 'sidebar',
            'linkClass' => 'ember-nav-link',
            'sectionTitleClass' => 'ember-section-label',
        ])
    </nav>

    <div class="ember-sectors-group">
        <div class="ember-section-label mt-0 mb-1">قطاعات الصندوق</div>
        @can('members.view')
        <a href="{{ route('members.index') }}" class="ember-sector-row">
            <span class="d-inline-flex align-items-center gap-2"><span class="ember-dot" style="background:#F59E0B;"></span> الأعضاء</span>
            <span class="tnum" style="font-size: 11px; color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};">1994</span>
        </a>
        @endcan
        @can('benefits.view')
        <a href="{{ route('benefits.claims.index') }}" class="ember-sector-row">
            <span class="d-inline-flex align-items-center gap-2"><span class="ember-dot" style="background:#10B981;"></span> المزايا</span>
            <span class="tnum" style="font-size: 11px; color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};">FRA</span>
        </a>
        @endcan
        @can('loans.view')
        <a href="{{ route('loans.index') }}" class="ember-sector-row">
            <span class="d-inline-flex align-items-center gap-2"><span class="ember-dot" style="background:#3B82F6;"></span> القروض</span>
            <span class="tnum" style="font-size: 11px; color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};">1103</span>
        </a>
        @endcan
        @can('accounting.view')
        <a href="{{ route('journal_entries.index') }}" class="ember-sector-row">
            <span class="d-inline-flex align-items-center gap-2"><span class="ember-dot" style="background:#EC4899;"></span> اليومية</span>
            <span class="tnum" style="font-size: 11px; color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};">GL</span>
        </a>
        @endcan
        @can('settings.branding.manage')
        <a href="{{ route('branding.index') }}" class="ember-sector-row">
            <span class="d-inline-flex align-items-center gap-2"><span class="ember-dot" style="background:#8B5CF6;"></span> الهوية البصرية</span>
            <span class="tnum" style="font-size: 11px; color: {{ $isVioletEmber ? '#968EE0' : '#85858B' }};">UI</span>
        </a>
        @endcan
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('emberSidebarSearch');
    const navBox = document.getElementById('emberNavContainer');
    if (!searchInput || !navBox) return;

    searchInput.addEventListener('input', function() {
        const kw = this.value.trim().toLowerCase();
        navBox.querySelectorAll('.ember-nav-link').forEach(link => {
            const text = link.textContent.trim().toLowerCase();
            link.style.display = (!kw || text.includes(kw)) ? '' : 'none';
        });
    });

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
        }
    });
});
</script>

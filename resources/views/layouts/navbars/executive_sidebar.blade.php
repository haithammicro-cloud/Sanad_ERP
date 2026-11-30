{{-- الفخامة الملكية: شريط جانبي تنفيذي وقور بالزمردي والذهب الخالص --}}
<style>
.luxury-layout-wrapper {
    display: flex;
    min-height: 100vh;
}
.luxury-sidebar {
    width: 280px;
    background: #064E3B;
    background: linear-gradient(180deg, #064E3B 0%, #04392B 100%);
    border-left: 2px solid #D97706;
    color: #FDFBF7;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    z-index: 1030;
    box-shadow: 4px 0 25px rgba(6, 78, 59, 0.15);
}
.luxury-brand-box {
    padding: 1.75rem 1.25rem;
    text-align: center;
    border-bottom: 1px solid rgba(217, 119, 6, 0.35);
    background: rgba(0, 0, 0, 0.12);
}
.luxury-brand-title {
    font-family: var(--font-display, 'Amiri', serif) !important;
    font-size: 1.45rem;
    font-weight: 700;
    color: #FDFBF7;
    margin: 0;
    letter-spacing: 0.03em;
}
.luxury-brand-sub {
    font-size: 0.75rem;
    color: #D97706;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    margin-top: 0.25rem;
    font-weight: 600;
}
.luxury-nav-scroll {
    flex-grow: 1;
    overflow-y: auto;
    padding: 1.25rem 0.75rem;
}
.luxury-section-title {
    font-size: 0.72rem;
    font-weight: 700;
    color: #D97706;
    padding: 0.5rem 0.75rem;
    margin-top: 0.5rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
}
.luxury-nav-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.65rem 0.85rem;
    color: rgba(253, 251, 247, 0.85) !important;
    font-size: 0.92rem;
    border-radius: 6px;
    text-decoration: none;
    transition: all 0.15s ease;
    margin-bottom: 0.2rem;
}
.luxury-nav-link:hover, .luxury-nav-link.active {
    background-color: rgba(217, 119, 6, 0.15);
    color: #FFFFFF !important;
    border-right: 3px solid #D97706;
    padding-right: calc(0.85rem - 3px);
}
.luxury-nav-link i {
    width: 20px;
    text-align: center;
    color: #D97706;
}
.luxury-topbar {
    background-color: #FFFFFF;
    border-bottom: 1px solid #E6DEC9;
    padding: 0.85rem 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
}
</style>

<aside class="luxury-sidebar">
    <div class="luxury-brand-box">
        <div class="fs-2 mb-1">🏛️</div>
        <h2 class="luxury-brand-title">صندوق سند المالي</h2>
        <div class="luxury-brand-sub">صندوق التأمين الخاص التكافلي</div>
    </div>

    <div class="luxury-nav-scroll">
        @include('layouts.navbars.dynamic_nav_menu', [
            'mode' => 'sidebar',
            'linkClass' => 'luxury-nav-link',
            'sectionTitleClass' => 'luxury-section-title',
        ])
    </div>

    <div class="p-3 border-top border-warning border-opacity-25 bg-black bg-opacity-20 d-flex align-items-center justify-content-between">
        @auth
        <div class="d-flex align-items-center gap-2">
            <i class="fas fa-user-shield text-warning"></i>
            <div>
                <div class="small fw-bold text-white mb-0">{{ auth()->user()->name }}</div>
                <div style="font-size: 0.7rem; color: #D97706;">{{ auth()->user()->roles->first()?->display_name ?? 'مستخدم' }}</div>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-warning text-white border-0" title="خروج"><i class="fas fa-sign-out-alt"></i></button>
        </form>
        @endauth
    </div>
</aside>

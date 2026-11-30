{{-- سايبر ماتريكس: شريط ملاحة تكنولوجي مستقبلي مدمج بتوهج فوسفوري --}}
<style>
.cyber-sidebar {
    width: 250px;
    background-color: #0D1424;
    border-left: 1px solid #1E293B;
    color: #E2E8F0;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    z-index: 1030;
    box-shadow: 0 0 20px rgba(0, 255, 163, 0.08);
}
.cyber-brand-box {
    padding: 1.25rem 1rem;
    border-bottom: 1px solid #1E293B;
    background: rgba(0, 255, 163, 0.03);
}
.cyber-brand-text {
    font-family: var(--font-mono, monospace) !important;
    font-size: 1.1rem;
    font-weight: 800;
    color: #00FFA3;
    letter-spacing: 0.05em;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.cyber-status-badge {
    font-family: var(--font-mono, monospace);
    font-size: 0.65rem;
    color: #00E5FF;
    background: rgba(0, 229, 255, 0.1);
    border: 1px solid #00E5FF;
    padding: 0.15rem 0.4rem;
    border-radius: 2px;
}
.cyber-nav-list {
    flex-grow: 1;
    overflow-y: auto;
    padding: 1rem 0.5rem;
}
.cyber-nav-group-title {
    font-family: var(--font-mono, monospace);
    font-size: 0.68rem;
    color: #64748B;
    padding: 0.4rem 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}
.cyber-link {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.55rem 0.75rem;
    color: #94A3B8 !important;
    font-size: 0.88rem;
    border-radius: 4px;
    text-decoration: none;
    transition: all 0.15s linear;
    border: 1px solid transparent;
    margin-bottom: 0.15rem;
}
.cyber-link:hover, .cyber-link.active {
    background: rgba(0, 255, 163, 0.08);
    color: #00FFA3 !important;
    border-color: rgba(0, 255, 163, 0.3);
    box-shadow: 0 0 10px rgba(0, 255, 163, 0.15);
}
.cyber-link i {
    width: 18px;
    color: #00E5FF;
}
.cyber-link:hover i {
    color: #00FFA3;
}
.cyber-footer {
    padding: 0.85rem;
    border-top: 1px solid #1E293B;
    background: rgba(6, 9, 17, 0.8);
    font-family: var(--font-mono, monospace);
}
</style>

<aside class="cyber-sidebar">
    <div class="cyber-brand-box d-flex align-items-center justify-content-between">
        <div class="cyber-brand-text">
            <span>&gt;_</span>
            <span>SANAD.v4</span>
        </div>
        <span class="cyber-status-badge">ONLINE</span>
    </div>

    <div class="cyber-nav-list">
        @include('layouts.navbars.dynamic_nav_menu', [
            'mode' => 'sidebar',
            'linkClass' => 'cyber-link',
            'sectionTitleClass' => 'cyber-nav-group-title',
        ])
    </div>

    <div class="cyber-footer d-flex align-items-center justify-content-between">
        @auth
        <div>
            <div class="text-white small fw-bold mb-0">usr://{{ auth()->user()->name }}</div>
            <span style="font-size: 0.65rem; color: #00FFA3;">[AUTH_LEVEL: {{ auth()->user()->roles->first()?->name ?? 'USER' }}]</span>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger border-0 p-1" title="SIGTERM"><i class="fas fa-power-off"></i></button>
        </form>
        @endauth
    </div>
</aside>

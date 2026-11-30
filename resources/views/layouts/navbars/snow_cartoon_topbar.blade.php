{{-- الهوية الافتراضية الحديثة: شريط علوي كرتوني فائق الأناقة مع قوائم منسدلة واستغلال كامل للمساحة --}}
<style>
.snow-topbar {
    background-color: #FFFFFF;
    border-bottom: 1px solid #E2E8F0;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    position: sticky;
    top: 0;
    z-index: 1040;
    padding: 0.45rem 1.25rem;
}
.snow-brand-link {
    display: inline-flex;
    align-items: center;
    gap: 0.65rem;
    text-decoration: none;
}
.snow-brand-icon {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 50%, #60A5FA 100%);
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    font-size: 1.25rem;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.snow-brand-link:hover .snow-brand-icon {
    transform: rotate(-6deg) scale(1.1);
}
.snow-brand-title {
    font-size: 1.05rem;
    font-weight: 900;
    color: #000000;
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.15;
}
.snow-brand-sub {
    font-size: 0.68rem;
    color: #64748B;
    font-weight: 600;
}

/* ─── أزرار القائمة العلوية الكرتونية ─── */
.snow-nav-btn {
    background: transparent;
    color: #18181B !important;
    font-size: 0.85rem;
    font-weight: 700;
    border: 1px solid transparent;
    border-radius: 10px;
    padding: 0.35rem 0.65rem;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    text-decoration: none;
    transition: all 0.18s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.snow-nav-btn:hover, .snow-nav-btn:focus {
    background-color: #F8FAFC;
    color: #2563EB !important;
    border-color: #E2E8F0;
    transform: translateY(-1px);
}
.snow-nav-btn.active {
    background-color: #EFF6FF;
    color: #1D4ED8 !important;
    border-color: #BFDBFE;
}

/* ─── كبسولات الأيقونات الكرتونية المبهجة ─── */
.cartoon-pod-sm {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    flex-shrink: 0;
    color: #FFFFFF;
    transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.snow-nav-btn:hover .cartoon-pod-sm,
.snow-dropdown-item:hover .cartoon-pod-sm {
    transform: scale(1.2) rotate(-5deg);
}

.pod-gold    { background: linear-gradient(135deg, #FFB800 0%, #FF9500 100%); box-shadow: 0 2px 6px rgba(255, 184, 0, 0.3); }
.pod-sky     { background: linear-gradient(135deg, #00A3FF 0%, #0077FF 100%); box-shadow: 0 2px 6px rgba(0, 163, 255, 0.3); }
.pod-emerald { background: linear-gradient(135deg, #10B981 0%, #059669 100%); box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3); }
.pod-teal    { background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); box-shadow: 0 2px 6px rgba(6, 182, 212, 0.3); }
.pod-coral   { background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%); box-shadow: 0 2px 6px rgba(244, 63, 94, 0.3); }
.pod-purple  { background: linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%); box-shadow: 0 2px 6px rgba(139, 92, 246, 0.3); }
.pod-indigo  { background: linear-gradient(135deg, #6366F1 0%, #4F46E5 100%); box-shadow: 0 2px 6px rgba(99, 102, 241, 0.3); }
.pod-orange  { background: linear-gradient(135deg, #FF6B00 0%, #EA580C 100%); box-shadow: 0 2px 6px rgba(255, 107, 0, 0.3); }
.pod-royal   { background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); box-shadow: 0 2px 6px rgba(37, 99, 235, 0.3); }
.pod-crimson { background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%); box-shadow: 0 2px 6px rgba(220, 38, 38, 0.3); }
.pod-slate   { background: linear-gradient(135deg, #64748B 0%, #475569 100%); box-shadow: 0 2px 6px rgba(100, 116, 139, 0.3); }
.pod-rainbow { background: linear-gradient(135deg, #A855F7 0%, #EC4899 100%); box-shadow: 0 2px 6px rgba(168, 85, 247, 0.3); }

/* ─── القوائم المنسدلة البيضاء الناصعة ─── */
.snow-dropdown-menu {
    background-color: #FFFFFF !important;
    border: 1px solid #E2E8F0 !important;
    border-radius: 14px !important;
    box-shadow: 0 10px 28px -4px rgba(15, 23, 42, 0.12), 0 4px 10px -2px rgba(15, 23, 42, 0.04) !important;
    padding: 0.45rem !important;
    min-width: 220px;
    max-height: calc(100vh - 85px);
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: rgba(100, 116, 139, 0.4) transparent;
}
.snow-dropdown-menu::-webkit-scrollbar {
    width: 6px;
}
.snow-dropdown-menu::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.03);
    border-radius: 4px;
}
.snow-dropdown-menu::-webkit-scrollbar-thumb {
    background-color: rgba(100, 116, 139, 0.35);
    border-radius: 6px;
}
.snow-dropdown-menu::-webkit-scrollbar-thumb:hover {
    background-color: rgba(100, 116, 139, 0.65);
}
.snow-dropdown-item {
    font-size: 0.84rem !important;
    font-weight: 600 !important;
    color: #18181B !important;
    border-radius: 9px !important;
    padding: 0.45rem 0.65rem !important;
    display: flex;
    align-items: center;
    gap: 0.6rem;
    transition: all 0.15s ease;
}
.snow-dropdown-item:hover, .snow-dropdown-item:focus {
    background-color: #F8FAFC !important;
    color: #2563EB !important;
    transform: translateX(-2px);
}
.snow-dropdown-item.active {
    background-color: #EFF6FF !important;
    color: #1D4ED8 !important;
    font-weight: 800 !important;
}
.snow-dropdown-header {
    font-size: 0.72rem;
    font-weight: 800;
    color: #64748B;
    text-transform: uppercase;
    padding: 0.35rem 0.65rem 0.2rem;
}
</style>

<header class="snow-topbar">
    <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-2 px-2">
        
        <!-- الجانب الأيمن: شعار المنظومة ويليه مباشرة أقسام القائمة الرئيسية لتبدأ من أقصى اليمين -->
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- شعار المنظومة -->
            <a href="{{ route('dashboard') }}" class="snow-brand-link me-1">
                @if(fund_logo())
                    <img src="{{ fund_logo() }}" alt="Logo" style="max-height: 40px; max-width: 140px; object-fit: contain;" class="rounded">
                @else
                    <div class="snow-brand-icon">
                        🛡️
                    </div>
                @endif
                <div>
                    <h1 class="snow-brand-title">{{ fund_short_name() ?: (fund_name() ?: 'نظام سند المالي') }}</h1>
                    <div class="snow-brand-sub d-flex align-items-center gap-1">
                        <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#10B981;"></span>
                        <span>صندوق الزمالة والمزايا</span>
                    </div>
                </div>
            </a>

            <!-- فاصل رأسي خفيف بين الشعار وروابط القائمة -->
            <div class="vr mx-1 opacity-25 d-none d-xl-block" style="height: 28px;"></div>

            <!-- روابط القوائم المنسدلة العلوية (تبدأ من اليمين مباشرة بجوار الشعار) -->
            <nav class="d-flex flex-wrap align-items-center gap-1">
                @include('layouts.navbars.dynamic_nav_menu', [
                    'mode' => 'dropdown_divs',
                    'btnClass' => 'snow-nav-btn',
                    'dropdownMenuClass' => 'snow-dropdown-menu',
                    'dropdownItemClass' => 'snow-dropdown-item',
                    'usePods' => true,
                ])
            </nav>
        </div>

        <!-- الجانب الأيسر: بطاقة المستخدم فقط في أقصى جهة اليسار -->
        <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
            @auth
            <div class="d-flex align-items-center gap-2 bg-light border rounded-pill px-3 py-1 shadow-sm">
                <i class="fas fa-user-circle text-primary" style="font-size: 1.15rem;"></i>
                <div class="text-end" style="line-height: 1.1;">
                    <div class="fw-bold" style="font-size: 0.78rem; color: #000;">{{ auth()->user()->name }}</div>
                    <small class="text-muted" style="font-size: 0.68rem;">{{ auth()->user()->roles->first()?->display_name ?? 'مستخدم' }}</small>
                </div>
            </div>
            @endauth
        </div>

    </div>
</header>

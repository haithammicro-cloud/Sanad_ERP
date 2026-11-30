{{-- نيو-بروتاليزم: شريط علوي بنظام الكتل ثلاثية الأبعاد والحدود الحادة --}}
<style>
.brutalist-nav {
    background-color: var(--c-accent, #FFE500);
    border-bottom: 3px solid #000;
    padding: 0.75rem 1.5rem;
    position: relative;
    z-index: 1040;
}
.brutalist-brand {
    background-color: #000;
    color: #FFF !important;
    padding: 0.4rem 1rem;
    font-weight: 900;
    font-size: 1.15rem;
    border: 2px solid #000;
    box-shadow: 3px 3px 0 #000;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
    transition: transform 0.1s ease;
}
.brutalist-brand:hover {
    color: #FFE500 !important;
    transform: translate(-2px, -2px);
    box-shadow: 5px 5px 0 #000;
}
.brutalist-btn {
    background-color: #FFF;
    color: #000 !important;
    font-weight: 700;
    border: 2px solid #000;
    box-shadow: 3px 3px 0 #000;
    padding: 0.4rem 0.85rem;
    border-radius: 0;
    transition: all 0.1s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}
.brutalist-btn:hover, .brutalist-btn:focus {
    background-color: #0052FF;
    color: #FFF !important;
    transform: translate(-2px, -2px);
    box-shadow: 5px 5px 0 #000;
}
.brutalist-dropdown {
    border: 3px solid #000 !important;
    border-radius: 0 !important;
    box-shadow: 6px 6px 0 #000 !important;
    padding: 0.5rem;
    background-color: #FFF !important;
    max-height: calc(100vh - 85px);
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: #000 transparent;
}
.brutalist-dropdown::-webkit-scrollbar {
    width: 6px;
}
.brutalist-dropdown::-webkit-scrollbar-track {
    background: #FFF;
}
.brutalist-dropdown::-webkit-scrollbar-thumb {
    background-color: #000;
}
.brutalist-dropdown .dropdown-item {
    font-weight: 700;
    padding: 0.5rem 1rem;
    border: 1px solid transparent;
    color: #000 !important;
}
.brutalist-dropdown .dropdown-item:hover {
    background-color: #FFE500 !important;
    color: #000 !important;
    border: 1px solid #000;
}
</style>

<header class="brutalist-nav mb-4">
    <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-3">
        <!-- شعار المنظومة -->
        <a href="{{ route('dashboard') }}" class="brutalist-brand">
            @if(fund_logo())
                <img src="{{ fund_logo() }}" alt="Logo" style="max-height: 26px;" class="me-1">
            @else
                <span class="fs-5">🛡️</span>
            @endif
            <span>{{ fund_short_name() ?: (fund_name() ?: 'نظام سند المالي') }}</span>
            <span class="badge bg-danger text-white rounded-0 px-2 py-1 ms-1" style="font-size: 0.65rem; border: 1px solid #FFF;">PRO</span>
        </a>

        <!-- القوائم المركزية بالكتل عبر المصدر الموحد -->
        <nav class="d-flex flex-wrap align-items-center gap-2">
            @include('layouts.navbars.dynamic_nav_menu', [
                'mode' => 'dropdown_divs',
                'btnClass' => 'brutalist-btn',
                'dropdownMenuClass' => 'brutalist-dropdown',
                'dropdownItemClass' => 'dropdown-item',
            ])
        </nav>

        <!-- مستخدم النظام والتحكم -->
        <div class="d-flex align-items-center gap-2">
            @auth
            <div class="bg-white px-2 py-1 border border-2 border-dark text-dark fw-bold small" style="box-shadow: 2px 2px 0 #000;">
                <i class="fas fa-user-circle me-1 text-primary"></i> {{ auth()->user()->name }}
                <span class="badge bg-dark text-white rounded-0 ms-1">{{ auth()->user()->roles->first()?->display_name ?? 'مستخدم' }}</span>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="brutalist-btn bg-danger text-white py-1 px-2" title="خروج"><i class="fas fa-sign-out-alt"></i></button>
            </form>
            @endauth

            <div class="dropdown">
                <button class="brutalist-btn dropdown-toggle py-1 px-3" type="button" data-bs-toggle="dropdown">
                    ⚙️
                </button>
                <ul class="dropdown-menu dropdown-menu-end brutalist-dropdown">
                    <li><a class="dropdown-item fw-bold text-primary" href="{{ route('settings.index') }}">🏛️ إدارة الصندوق واللائحة التنفيذية</a></li>
                    <li><a class="dropdown-item fw-bold text-success" href="{{ route('migration.index') }}">📥 منصة الهجرة التاريخية والفحص الذكي</a></li>
                    <li><a class="dropdown-item" href="{{ route('organization.index') }}">🏢 الهيكل التنظيمي والجهات</a></li>
                    <li><a class="dropdown-item" href="{{ route('actuarial_studies.index') }}">📈 الدراسات الاكتوارية</a></li>
                    <li><a class="dropdown-item fw-bold text-danger" href="{{ route('audit-logs.index') }}">🕵️‍♂️ سجل التدقيق والمراقبة (Audit Logs)</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.signatures.index') }}">✍️ إدارة التوقيعات</a></li>
                    <li><a class="dropdown-item" href="{{ url('/subscription-types') }}">📑 بنود الاشتراكات</a></li>
                    <li><hr class="dropdown-divider border-dark"></li>
                    <li><a class="dropdown-item" href="{{ route('users.index') }}">🛡️ المستخدمين والصلاحيات</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.backups.index') }}">💾 النسخ الاحتياطي</a></li>
                    <li><a class="dropdown-item fw-bold text-info" href="{{ route('ai.dashboard') }}">🤖 المساعد الذكي (AI)</a></li>
                    <li><a class="dropdown-item" href="{{ route('help.index') }}">❓ المساعدة والدليل</a></li>
                    <li><hr class="dropdown-divider border-dark"></li>
                    <li><a class="dropdown-item fw-bold text-dark {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}"><i class="fas fa-info-circle text-primary me-2"></i> عن النظام (About)</a></li>
                </ul>
            </div>
        </div>
    </div>
</header>

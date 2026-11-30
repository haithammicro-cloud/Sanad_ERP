{{-- سكيومورفيزم الواقعية الفيزيائية (Skeuomorphism): لوحة تحكم ميكانيكية بأزرار مجسمة ومؤشرات LED --}}
<style>
.skeuo-deck-wrap {
    max-width: var(--container-max, 1320px);
    margin: 1.25rem auto 1rem;
    padding: 0 1.5rem;
}
.skeuo-chassis {
    background: linear-gradient(180deg, #ECEEF2 0%, #D4D7DF 100%);
    border: 1px solid #B0B5C0;
    border-radius: 26px;
    padding: 1rem 1.5rem;
    box-shadow:
        0 12px 24px rgba(0, 0, 0, 0.22),
        0 3px 6px rgba(0, 0, 0, 0.14),
        inset 0 2px 1px rgba(255, 255, 255, 0.95),
        inset 0 -2px 3px rgba(0, 0, 0, 0.12);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.skeuo-rotary-dial {
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.45rem 1.15rem 0.45rem 0.65rem;
    border-radius: 999px;
    background: #C4C8D2;
    box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.28), 0 1px 0 rgba(255, 255, 255, 0.85);
    text-decoration: none;
    color: #1F242D !important;
    font-weight: 800;
}
.skeuo-knob-circle {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: radial-gradient(circle at 30% 30%, #FFFFFF, #C8CCD4);
    border: 1px solid #9BA1AE;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.28), inset 0 1px 1px #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    color: #FF6B2B;
}
.skeuo-push-btn {
    background: linear-gradient(180deg, #F7F8FA 0%, #D8DCE4 100%);
    border: 1px solid #A6ACB8;
    border-radius: 999px;
    padding: 0.5rem 1.1rem;
    color: #1F242D !important;
    font-weight: 700;
    font-size: 0.86rem;
    box-shadow:
        0 4px 7px rgba(0, 0, 0, 0.18),
        0 1px 2px rgba(0, 0, 0, 0.14),
        inset 0 1px 1px #FFFFFF;
    transition: all 0.1s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}
.skeuo-push-btn:hover, .skeuo-push-btn:focus {
    background: linear-gradient(180deg, #FFFFFF 0%, #E2E5EC 100%);
    color: #FF6B2B !important;
}
.skeuo-push-btn:active, .skeuo-push-btn.show {
    background: #CBD0DA;
    box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.28), 0 1px 0 rgba(255, 255, 255, 0.8);
    transform: translateY(1px);
}
.skeuo-led-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}
.skeuo-led-orange {
    background: #FF6B2B;
    box-shadow: 0 0 8px #FF6B2B, inset 0 1px 1px rgba(255,255,255,0.6);
}
.skeuo-led-green {
    background: #10B981;
    box-shadow: 0 0 8px #10B981, inset 0 1px 1px rgba(255,255,255,0.6);
}
.skeuo-led-blue {
    background: #0284C7;
    box-shadow: 0 0 8px #0284C7, inset 0 1px 1px rgba(255,255,255,0.6);
}
.skeuo-lcd-slot {
    background: #222831;
    color: #10B981;
    font-family: var(--font-mono, monospace);
    font-size: 0.78rem;
    padding: 0.4rem 0.9rem;
    border-radius: 10px;
    border: 1px solid #0F141A;
    box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.65), 0 1px 0 rgba(255, 255, 255, 0.7);
    letter-spacing: 0.04em;
}
.skeuo-dropdown {
    background: linear-gradient(180deg, #F2F4F8 0%, #DCE0E8 100%) !important;
    border: 1px solid #A2A8B5 !important;
    border-radius: 18px !important;
    box-shadow: 0 14px 28px rgba(0, 0, 0, 0.28), inset 0 1px 1px #FFFFFF !important;
    padding: 0.6rem !important;
    max-height: calc(100vh - 85px);
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior: contain;
    scrollbar-width: thin;
}
.skeuo-dropdown .dropdown-item {
    border-radius: 10px;
    padding: 0.5rem 0.9rem;
    font-weight: 600;
    color: #1F242D !important;
}
.skeuo-dropdown .dropdown-item:hover {
    background: linear-gradient(90deg, #FF6B2B 0%, #F97316 100%) !important;
    color: #FFFFFF !important;
    box-shadow: inset 0 1px 2px rgba(0,0,0,0.2);
}
</style>

<div class="skeuo-deck-wrap">
    <div class="skeuo-chassis">
        <!-- القرص الدوار الميكانيكي للشعار -->
        <a href="{{ route('dashboard') }}" class="skeuo-rotary-dial">
            <span class="skeuo-knob-circle"><i class="fas fa-sliders-h"></i></span>
            <span>سند — وحدة التحكم</span>
        </a>

        <!-- أزرار الضغط الفيزيائية بمؤشرات LED -->
        <nav class="d-flex flex-wrap align-items-center gap-2">
            <div class="dropdown">
                <button class="skeuo-push-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <span class="skeuo-led-dot skeuo-led-green"></span>
                    <span>الأعضاء والاشتراكات</span>
                </button>
                <ul class="dropdown-menu skeuo-dropdown">
                    <li><a class="dropdown-item" href="{{ route('members.index') }}">سجل الأعضاء الأساسي</a></li>
                    <li><a class="dropdown-item" href="{{ route('members.pending_claims') }}">المطالبات المعلقة</a></li>
                    <li><a class="dropdown-item" href="{{ route('subscriptions.index') }}">الاشتراكات الشهرية</a></li>
                    <li><a class="dropdown-item" href="{{ route('salaries.batch') }}">إدارة الأجور الجماعية</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="skeuo-push-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <span class="skeuo-led-dot skeuo-led-orange"></span>
                    <span>المزايا والقروض</span>
                </button>
                <ul class="dropdown-menu skeuo-dropdown">
                    <li><a class="dropdown-item" href="{{ route('benefits.claims.index') }}">مطالبات المزايا التأمينية</a></li>
                    <li><a class="dropdown-item" href="{{ route('benefits.calculate') }}">حاسبة المزايا</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.index') }}">سجل القروض والأقساط</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.approvals') }}">مذكرات القروض</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.installments.upload_view') }}">التحصيل المجمع</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="skeuo-push-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <span class="skeuo-led-dot skeuo-led-blue"></span>
                    <span>المالية والحسابات</span>
                </button>
                <ul class="dropdown-menu skeuo-dropdown">
                    <li><a class="dropdown-item" href="{{ route('journal_entries.index') }}">دفتر اليومية العام</a></li>
                    <li><a class="dropdown-item" href="{{ route('payroll_reconciliation.index') }}">تسوية المرتبات</a></li>
                    <li><a class="dropdown-item" href="{{ route('accounts.index') }}">دليل الحسابات</a></li>
                    <li><a class="dropdown-item" href="{{ route('financial-periods.index') }}">الفترات المالية</a></li>
                    <li><a class="dropdown-item" href="{{ route('banks.index') }}">البنوك والشيكات</a></li>
                    <li><a class="dropdown-item" href="{{ route('bank_reconciliations.index') }}">مطابقة الحسابات</a></li>
                    <li><a class="dropdown-item" href="{{ route('investments.index') }}">إدارة الاستثمارات</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="skeuo-push-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <span class="skeuo-led-dot skeuo-led-green"></span>
                    <span>التقارير والهوية</span>
                </button>
                <ul class="dropdown-menu skeuo-dropdown">
                    <li><a class="dropdown-item" href="{{ route('reports.trial_balance') }}">ميزان المراجعة</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.general_ledger') }}">دفتر الأستاذ العام</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.income_statement') }}">الإيرادات والمصروفات</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.balance_sheet') }}">الميزانية العمومية</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.index') }}">مركز التقارير الشامل</a></li>
                    <li><a class="dropdown-item fw-bold" style="color: #FF6B2B !important;" href="{{ route('branding.index') }}">🎨 مركز الهوية البصرية</a></li>
                </ul>
            </div>
        </nav>

        <!-- شاشة LCD غائرة + أزرار الضبط -->
        <div class="d-flex align-items-center gap-2">
            @auth
            <div class="skeuo-lcd-slot d-none d-lg-block">
                OP: {{ strtoupper(mb_substr(auth()->user()->name, 0, 12)) }} ●
            </div>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="skeuo-push-btn px-3 text-danger" title="إيقاف التشغيل"><i class="fas fa-power-off"></i></button>
            </form>
            @endauth

            <a href="{{ route('about') }}" class="skeuo-push-btn px-3 {{ request()->routeIs('about') ? 'active' : '' }}" title="عن النظام (About)"><i class="fas fa-info-circle text-info"></i></a>
            <div class="dropdown">
                <button class="skeuo-push-btn px-3" type="button" data-bs-toggle="dropdown">⚙️</button>
                <ul class="dropdown-menu dropdown-menu-end skeuo-dropdown">
                    <li><a class="dropdown-item fw-bold" href="{{ route('board-members.index') }}">👔 مجلس الإدارة</a></li>
                    <li><a class="dropdown-item fw-bold" href="{{ route('fund-operators.index') }}">💼 إدارة الصندوق</a></li>
                    <li><a class="dropdown-item fw-bold" href="{{ route('meeting-minutes.index') }}">🏛️ محاضر الجلسات</a></li>
                    <li><a class="dropdown-item" href="{{ route('legal_registers.index') }}">⚖️ السجلات القانونية</a></li>
                    <li><a class="dropdown-item fw-bold text-primary" href="{{ route('settings.index') }}">🏛️ اللائحة التنفيذية</a></li>
                    <li><a class="dropdown-item" href="{{ route('branding.index') }}">🎨 الهوية البصرية</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.signatures.index') }}">✍️ التوقيعات</a></li>
                    <li><a class="dropdown-item" href="{{ route('users.index') }}">🛡️ الصلاحيات</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.backups.index') }}">💾 النسخ الاحتياطي</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item fw-bold text-info {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">ℹ️ عن النظام (About)</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>

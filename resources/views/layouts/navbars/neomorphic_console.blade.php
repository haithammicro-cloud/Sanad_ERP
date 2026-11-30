{{-- نيومورفيزم النحت الناعم (Neomorphism): لوحة تحكم ناعمة بارزة من ذات خامة السطح --}}
<style>
.neo-console-wrap {
    max-width: var(--container-max, 1320px);
    margin: 1.25rem auto 1rem;
    padding: 0 1.5rem;
}
.neo-console-bar {
    background: #E0E5EC;
    border-radius: 26px;
    padding: 1rem 1.5rem;
    box-shadow: 9px 9px 18px rgba(163, 177, 198, 0.65), -9px -9px 18px rgba(255, 255, 255, 0.88);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.neo-brand-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.55rem 1.25rem;
    border-radius: 18px;
    background: #E0E5EC;
    box-shadow: inset 4px 4px 8px rgba(163, 177, 198, 0.6), inset -4px -4px 8px rgba(255, 255, 255, 0.85);
    color: #2D3748 !important;
    font-weight: 800;
    text-decoration: none;
}
.neo-btn {
    background: #E0E5EC;
    color: #4A5568 !important;
    border: none;
    border-radius: 14px;
    padding: 0.55rem 1rem;
    font-weight: 700;
    font-size: 0.88rem;
    box-shadow: 5px 5px 10px rgba(163, 177, 198, 0.6), -5px -5px 10px rgba(255, 255, 255, 0.85);
    transition: all 0.18s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    text-decoration: none;
}
.neo-btn:hover, .neo-btn:focus, .neo-btn.show {
    box-shadow: inset 4px 4px 8px rgba(163, 177, 198, 0.65), inset -4px -4px 8px rgba(255, 255, 255, 0.9);
    color: #38A169 !important;
}
.neo-toggle-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 4px 6px 4px 12px;
    border-radius: 999px;
    background: #E0E5EC;
    box-shadow: inset 3px 3px 6px rgba(163, 177, 198, 0.65), inset -3px -3px 6px rgba(255, 255, 255, 0.85);
}
.neo-toggle-knob {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #48BB78;
    box-shadow: 2px 2px 5px rgba(56, 161, 105, 0.4);
}
.neo-dropdown {
    background: #E0E5EC !important;
    border: none !important;
    border-radius: 20px !important;
    box-shadow: 10px 10px 22px rgba(163, 177, 198, 0.75), -10px -10px 22px rgba(255, 255, 255, 0.9) !important;
    padding: 0.75rem !important;
    max-height: calc(100vh - 85px);
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior: contain;
    scrollbar-width: thin;
}
.neo-dropdown .dropdown-item {
    border-radius: 12px;
    padding: 0.55rem 1rem;
    color: #2D3748 !important;
    font-weight: 600;
    margin-bottom: 2px;
}
.neo-dropdown .dropdown-item:hover {
    background: #E0E5EC !important;
    box-shadow: inset 3px 3px 6px rgba(163, 177, 198, 0.6), inset -3px -3px 6px rgba(255, 255, 255, 0.85);
    color: #38A169 !important;
}
</style>

<div class="neo-console-wrap">
    <div class="neo-console-bar">
        <a href="{{ route('dashboard') }}" class="neo-brand-pill">
            <span class="neo-toggle-knob d-inline-block" style="width: 14px; height: 14px;"></span>
            <span>سند — نيومورفيزم</span>
        </a>

        <nav class="d-flex flex-wrap align-items-center gap-2">
            <div class="dropdown">
                <button class="neo-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    👥 شؤون الأعضاء
                </button>
                <ul class="dropdown-menu neo-dropdown">
                    <li><a class="dropdown-item" href="{{ route('members.index') }}">سجل الأعضاء الأساسي</a></li>
                    <li><a class="dropdown-item" href="{{ route('members.pending_claims') }}">⏳ المطالبات المعلقة</a></li>
                    <li><a class="dropdown-item" href="{{ route('subscriptions.index') }}">الاشتراكات الشهرية</a></li>
                    <li><a class="dropdown-item" href="{{ route('salaries.batch') }}">إدارة الأجور الجماعية</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="neo-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    🤝 المزايا والقروض
                </button>
                <ul class="dropdown-menu neo-dropdown">
                    <li><a class="dropdown-item" href="{{ route('benefits.claims.index') }}">مطالبات المزايا</a></li>
                    <li><a class="dropdown-item" href="{{ route('benefits.calculate') }}">حاسبة المزايا</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.index') }}">سجل القروض والأقساط</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.approvals') }}">مذكرات القروض</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.installments.upload_view') }}">التحصيل المجمع</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="neo-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    💰 المالية والحسابات
                </button>
                <ul class="dropdown-menu neo-dropdown">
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
                <button class="neo-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    📈 القوائم والتقارير
                </button>
                <ul class="dropdown-menu neo-dropdown">
                    <li><a class="dropdown-item" href="{{ route('reports.trial_balance') }}">ميزان المراجعة</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.general_ledger') }}">دفتر الأستاذ العام</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.income_statement') }}">الإيرادات والمصروفات</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.balance_sheet') }}">الميزانية العمومية</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.index') }}">مركز التقارير الشامل</a></li>
                    <li><a class="dropdown-item fw-bold" style="color: #38A169 !important;" href="{{ route('branding.index') }}">🎨 مركز الهوية البصرية</a></li>
                </ul>
            </div>
        </nav>

        <div class="d-flex align-items-center gap-2">
            @auth
            <div class="neo-toggle-pill d-none d-md-inline-flex">
                <span class="small fw-bold" style="color: #2D3748;">{{ auth()->user()->name }}</span>
                <span class="neo-toggle-knob"></span>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="neo-btn text-danger" title="خروج"><i class="fas fa-power-off"></i></button>
            </form>
            @endauth

            <a href="{{ route('about') }}" class="neo-btn {{ request()->routeIs('about') ? 'active' : '' }}" title="عن النظام (About)"><i class="fas fa-info-circle text-info"></i></a>
            <div class="dropdown">
                <button class="neo-btn" type="button" data-bs-toggle="dropdown">⚙️</button>
                <ul class="dropdown-menu dropdown-menu-end neo-dropdown">
                    <li><a class="dropdown-item fw-bold" href="{{ route('board-members.index') }}">👔 مجلس الإدارة</a></li>
                    <li><a class="dropdown-item fw-bold" href="{{ route('fund-operators.index') }}">💼 إدارة الصندوق</a></li>
                    <li><a class="dropdown-item fw-bold" href="{{ route('meeting-minutes.index') }}">🏛️ محاضر الجلسات</a></li>
                    <li><a class="dropdown-item" href="{{ route('legal_registers.index') }}">⚖️ السجلات القانونية</a></li>
                    <li><a class="dropdown-item fw-bold text-primary" href="{{ route('settings.index') }}">🏛️ اللائحة التنفيذية</a></li>
                    <li><a class="dropdown-item" href="{{ route('branding.index') }}">🎨 الهوية البصرية</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.signatures.index') }}">✍️ إدارة التوقيعات</a></li>
                    <li><a class="dropdown-item" href="{{ route('users.index') }}">🛡️ المستخدمين والصلاحيات</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.backups.index') }}">💾 النسخ الاحتياطي</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item fw-bold text-info {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">ℹ️ عن النظام (About)</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- الهوية الأصلية (Step 1): شريط جانبي تحريري اكتواري بنظام ألوان OKLCH ورموز هندسية --}}
<style>
.step1-sidebar {
    width: 245px;
    background-color: #FEFEFC;
    border-left: 1px solid #DEE3E5;
    padding: 26px 16px;
    position: sticky;
    top: 0;
    height: 100vh;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    z-index: 1030;
}
.step1-logo {
    font-weight: 700;
    font-size: 1.05rem;
    color: #114952;
    letter-spacing: -0.01em;
}
.step1-logo-sub {
    font-size: 0.75rem;
    color: #7D878C;
    margin-bottom: 22px;
    font-family: var(--font-mono, monospace);
}
.step1-verpill {
    display: inline-block;
    font-family: var(--font-mono, monospace);
    font-size: 0.68rem;
    font-weight: 700;
    color: #1D7D54;
    background: #E8F7EF;
    padding: 2px 9px;
    border-radius: 20px;
}
.step1-nav-scroll {
    flex-grow: 1;
    overflow-y: auto;
    padding-left: 2px;
}
.step1-grp-label {
    font-size: 0.7rem;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #7D878C;
    font-weight: 600;
    margin: 14px 8px 6px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.step1-grp-label::after {
    content: "";
    flex: 1;
    height: 1px;
    background: #DEE3E5;
}
.step1-navitem {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    text-align: right;
    background: transparent;
    border: 0;
    border-radius: 9px;
    padding: 9px 12px;
    font-size: 0.88rem;
    font-weight: 500;
    color: #515B61 !important;
    text-decoration: none;
    transition: background 0.15s cubic-bezier(0.22, 1, 0.36, 1), color 0.15s cubic-bezier(0.22, 1, 0.36, 1);
    margin-bottom: 2px;
}
.step1-navitem:hover {
    background: #F4F2EC;
    color: #1E262B !important;
}
.step1-navitem.active {
    background: #E6F3F5;
    color: #114952 !important;
    font-weight: 600;
}
.step1-sym {
    font-family: var(--font-mono, monospace);
    color: #1F636C;
    font-size: 0.95rem;
    width: 18px;
    text-align: center;
}
</style>

<aside class="step1-sidebar">
    <div>
        <div class="d-flex align-items-center justify-content-between mb-1">
            <div class="step1-logo">صندوق التأمين الخاص</div>
            <span class="step1-verpill">v3 · 2026</span>
        </div>
        <div class="step1-logo-sub">لوحة التشغيل · اللائحة الاكتوارية</div>
    </div>

    <div class="step1-nav-scroll">
        <div class="step1-grp-label">التشغيل والعضوية</div>
        <a href="{{ route('dashboard') }}" class="step1-navitem {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="step1-sym">◈</span> <span>لوحة التحكم الاكتوارية</span>
        </a>
        <a href="{{ route('members.index') }}" class="step1-navitem {{ request()->routeIs('members.index') ? 'active' : '' }}">
            <span class="step1-sym">◍</span> <span>سجل الأعضاء</span>
        </a>
        <a href="{{ route('members.pending_claims') }}" class="step1-navitem {{ request()->routeIs('members.pending_claims') ? 'active' : '' }}">
            <span class="step1-sym" style="color: #B86F14;">◆</span> <span>المطالبات قيد الانتظار</span>
        </a>
        <a href="{{ route('subscriptions.index') }}" class="step1-navitem {{ request()->routeIs('subscriptions.*') ? 'active' : '' }}">
            <span class="step1-sym">▣</span> <span>الاشتراكات الشهرية</span>
        </a>
        <a href="{{ route('salaries.batch') }}" class="step1-navitem">
            <span class="step1-sym">▤</span> <span>الأجور الجماعية</span>
        </a>

        <div class="step1-grp-label">المزايا والقروض</div>
        <a href="{{ route('benefits.claims.index') }}" class="step1-navitem">
            <span class="step1-sym">❖</span> <span>مطالبات المزايا التأمينية</span>
        </a>
        <a href="{{ route('benefits.calculate') }}" class="step1-navitem">
            <span class="step1-sym">∑</span> <span>حاسبة المزايا الاكتوارية</span>
        </a>
        <a href="{{ route('loans.index') }}" class="step1-navitem">
            <span class="step1-sym">◈</span> <span>سجل القروض والأقساط</span>
        </a>
        <a href="{{ route('loans.approvals') }}" class="step1-navitem">
            <span class="step1-sym">✓</span> <span>مذكرات القروض</span>
        </a>
        <a href="{{ route('loans.installments.upload_view') }}" class="step1-navitem">
            <span class="step1-sym">⇡</span> <span>التحصيل المجمع للأقساط</span>
        </a>

        <div class="step1-grp-label">المحاسبة والخزينة</div>
        <a href="{{ route('journal_entries.index') }}" class="step1-navitem">
            <span class="step1-sym">📒</span> <span>دفتر اليومية العام</span>
        </a>
        <a href="{{ route('payroll_reconciliation.index') }}" class="step1-navitem">
            <span class="step1-sym" style="color: #B93829;">⚖</span> <span>تسوية وإقفال المرتبات</span>
        </a>
        <a href="{{ route('accounts.index') }}" class="step1-navitem">
            <span class="step1-sym">⌗</span> <span>دليل الحسابات</span>
        </a>
        <a href="{{ route('financial-periods.index') }}" class="step1-navitem">
            <span class="step1-sym">◷</span> <span>الفترات المالية</span>
        </a>
        <a href="{{ route('banks.index') }}" class="step1-navitem">
            <span class="step1-sym">🏛</span> <span>البنوك ودفاتر الشيكات</span>
        </a>
        <a href="{{ route('bank_reconciliations.index') }}" class="step1-navitem">
            <span class="step1-sym">⇄</span> <span>مطابقة كشف الحساب</span>
        </a>
        <a href="{{ route('investments.index') }}" class="step1-navitem">
            <span class="step1-sym">↗</span> <span>إدارة الاستثمارات</span>
        </a>

        <div class="step1-grp-label">القوائم والرقابة</div>
        <a href="{{ route('reports.trial_balance') }}" class="step1-navitem">
            <span class="step1-sym">⚖</span> <span>ميزان المراجعة</span>
        </a>
        <a href="{{ route('reports.general_ledger') }}" class="step1-navitem">
            <span class="step1-sym">📖</span> <span>دفتر الأستاذ العام</span>
        </a>
        <a href="{{ route('reports.income_statement') }}" class="step1-navitem">
            <span class="step1-sym">📊</span> <span>الإيرادات والمصروفات</span>
        </a>
        <a href="{{ route('reports.balance_sheet') }}" class="step1-navitem">
            <span class="step1-sym">🏛</span> <span>الميزانية العمومية</span>
        </a>
        <a href="{{ route('reports.index') }}" class="step1-navitem">
            <span class="step1-sym">📑</span> <span>مركز التقارير الشامل</span>
        </a>
        <a href="{{ route('board-members.index') }}" class="step1-navitem {{ request()->routeIs('board-members.*') ? 'active' : '' }}">
            <span class="step1-sym">👔</span> <span>مجلس الإدارة</span>
        </a>
        <a href="{{ route('fund-operators.index') }}" class="step1-navitem {{ request()->routeIs('fund-operators.*') ? 'active' : '' }}">
            <span class="step1-sym">💼</span> <span>القائمون على إدارة الصندوق</span>
        </a>
        <a href="{{ route('meeting-minutes.index') }}" class="step1-navitem {{ request()->routeIs('meeting-minutes.*') ? 'active' : '' }}">
            <span class="step1-sym">📜</span> <span>محاضر المجلس والجمعية</span>
        </a>
        <a href="{{ route('settings.index') }}" class="step1-navitem {{ request()->routeIs('settings.*') ? 'active' : '' }}" style="color: #0E7490 !important; font-weight: 700;">
            <span class="step1-sym" style="color: #0E7490;">🏛</span> <span>إدارة الصندوق واللائحة التنفيذية</span>
        </a>
        <a href="{{ route('branding.index') }}" class="step1-navitem {{ request()->routeIs('branding.*') ? 'active' : '' }}" style="color: #7B5EA7 !important; font-weight: 600;">
            <span class="step1-sym" style="color: #7B5EA7;">🎨</span> <span>مركز الهوية البصرية</span>
        </a>
        <a href="{{ route('about') }}" class="step1-navitem {{ request()->routeIs('about') ? 'active' : '' }}" style="color: #0284C7 !important; font-weight: 700;">
            <span class="step1-sym" style="color: #0284C7;">ℹ️</span> <span>عن النظام (About)</span>
        </a>
    </div>

    @auth
    <div class="pt-3 mt-2 border-top d-flex align-items-center justify-content-between" style="border-color: #DEE3E5 !important;">
        <div>
            <div class="fw-bold small" style="color: #1E262B;">{{ auth()->user()->name }}</div>
            <div class="font-monospace" style="font-size: 0.7rem; color: #515B61;">{{ auth()->user()->roles->first()?->display_name ?? 'مستخدم' }}</div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2" title="خروج"><i class="fas fa-sign-out-alt"></i></button>
        </form>
    </div>
    @endauth
</aside>

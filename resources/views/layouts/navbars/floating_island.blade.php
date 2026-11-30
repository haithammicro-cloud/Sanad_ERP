{{-- أورورا الزجاجية: جزيرة ملاحة عائمة بيضاوية ذات زجاج بلوري فائق النعومة --}}
<style>
.aurora-dock-wrapper {
    position: sticky;
    top: 1rem;
    z-index: 1040;
    margin: 0.75rem auto 1.75rem auto;
    max-width: var(--container-max, 1360px);
    padding: 0 1rem;
}
.aurora-dock {
    background: rgba(15, 23, 42, 0.78);
    backdrop-filter: blur(24px) saturate(180%);
    -webkit-backdrop-filter: blur(24px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 9999px;
    padding: 0.5rem 1.25rem;
    box-shadow: 0 12px 36px 0 rgba(0, 0, 0, 0.45), 0 0 20px 0 rgba(139, 92, 246, 0.2);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.aurora-brand {
    color: #FFFFFF !important;
    font-weight: 800;
    font-size: 1.1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    background: linear-gradient(135deg, rgba(139, 92, 246, 0.3) 0%, rgba(236, 72, 153, 0.3) 100%);
    padding: 0.4rem 1.1rem;
    border-radius: 9999px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.2s ease;
}
.aurora-brand:hover {
    box-shadow: 0 0 20px rgba(139, 92, 246, 0.6);
    transform: scale(1.02);
}
.aurora-link-btn {
    color: rgba(248, 250, 252, 0.88) !important;
    font-weight: 600;
    font-size: 0.88rem;
    padding: 0.45rem 0.95rem;
    border-radius: 9999px;
    text-decoration: none;
    border: 1px solid transparent;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    background: transparent;
}
.aurora-link-btn:hover, .aurora-link-btn:focus {
    color: #FFFFFF !important;
    background: rgba(255, 255, 255, 0.12);
    border-color: rgba(255, 255, 255, 0.25);
    box-shadow: 0 4px 15px rgba(139, 92, 246, 0.25);
}
.aurora-dropdown {
    background: rgba(15, 23, 42, 0.92) !important;
    backdrop-filter: blur(28px) !important;
    -webkit-backdrop-filter: blur(28px) !important;
    border: 1px solid rgba(255, 255, 255, 0.18) !important;
    border-radius: 20px !important;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.6), 0 0 25px rgba(236, 72, 153, 0.2) !important;
    padding: 0.75rem;
    max-height: calc(100vh - 95px);
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.3) transparent;
}
.aurora-dropdown::-webkit-scrollbar {
    width: 6px;
}
.aurora-dropdown::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 4px;
}
.aurora-dropdown::-webkit-scrollbar-thumb {
    background-color: rgba(255, 255, 255, 0.3);
    border-radius: 6px;
}
.aurora-dropdown::-webkit-scrollbar-thumb:hover {
    background-color: rgba(255, 255, 255, 0.6);
}
.aurora-dropdown .dropdown-item {
    color: #E2E8F0 !important;
    border-radius: 12px;
    padding: 0.55rem 1rem;
    font-weight: 500;
    transition: all 0.15s ease;
}
.aurora-dropdown .dropdown-item:hover {
    background: linear-gradient(90deg, rgba(139, 92, 246, 0.35) 0%, rgba(236, 72, 153, 0.35) 100%) !important;
    color: #FFFFFF !important;
    transform: translateX(-3px);
}
.aurora-dropdown .dropdown-divider {
    border-color: rgba(255, 255, 255, 0.1) !important;
}
</style>

<div class="aurora-dock-wrapper">
    <div class="aurora-dock">
        <!-- هوية النظام -->
        <a href="{{ route('dashboard') }}" class="aurora-brand">
            <span class="fs-5">✨</span>
            <span style="letter-spacing: 0.5px;">سند أورورا</span>
            <span class="badge rounded-pill bg-gradient px-2 py-1" style="background: linear-gradient(135deg, #8B5CF6, #EC4899); font-size: 0.65rem;">FINTECH</span>
        </a>

        <!-- الروابط الانسيابية -->
        <nav class="d-none d-lg-flex align-items-center gap-1">
            <div class="dropdown">
                <button class="aurora-link-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    👥 شؤون الأعضاء
                </button>
                <ul class="dropdown-menu aurora-dropdown">
                    <li><a class="dropdown-item" href="{{ route('members.index') }}">سجل الأعضاء الأساسي</a></li>
                    <li><a class="dropdown-item" style="color: #F43F5E !important;" href="{{ route('members.pending_claims') }}">⏳ المطالبات قيد الانتظار</a></li>
                    <li><a class="dropdown-item" href="{{ route('subscriptions.index') }}">الاشتراكات الشهرية</a></li>
                    <li><a class="dropdown-item" href="{{ route('salaries.batch') }}">إدارة الأجور الجماعية</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="aurora-link-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    🤝 المزايا والقروض
                </button>
                <ul class="dropdown-menu aurora-dropdown">
                    <li><a class="dropdown-item" href="{{ route('benefits.claims.index') }}">مطالبات المزايا التأمينية</a></li>
                    <li><a class="dropdown-item" href="{{ route('benefits.calculate') }}">حاسبة المزايا</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('loans.index') }}">📋 سجل القروض والأقساط</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.approvals') }}">مذكرات وقروض الأعضاء</a></li>
                    <li><a class="dropdown-item" href="{{ route('loans.installments.upload_view') }}">📥 التحصيل المجمع للأقساط</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="aurora-link-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    💰 المالية والحسابات
                </button>
                <ul class="dropdown-menu aurora-dropdown">
                    <li><a class="dropdown-item" href="{{ route('journal_entries.index') }}">📒 دفتر اليومية العام</a></li>
                    <li><a class="dropdown-item" href="{{ route('journal_entries.create') }}">✍️ إنشاء قيد محاسبي جديد</a></li>
                    <li><a class="dropdown-item" href="{{ route('vouchers.index') }}">🧾 سندات القبض والصرف</a></li>
                    <li><a class="dropdown-item" href="{{ route('vouchers.create') }}">➕ إنشاء سند مالي جديد</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('payroll_reconciliation.index') }}">⚖️ تسوية وإقفال المرتبات</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('accounts.index') }}">📊 دليل الحسابات</a></li>
                    <li><a class="dropdown-item" href="{{ route('financial-periods.index') }}">📅 الفترات المالية</a></li>
                    <li><a class="dropdown-item" href="{{ route('banks.index') }}">🏦 البنوك والشيكات</a></li>
                    <li><a class="dropdown-item" href="{{ route('bank_reconciliations.index') }}">📑 مطابقة الحسابات</a></li>
                    <li><a class="dropdown-item" href="{{ route('investments.index') }}">📈 الاستثمارات والصناديق</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item fw-bold text-danger" href="{{ route('monthly_closings.index') }}">🔒 إغلاق الشهور المحاسبية</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="aurora-link-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    📈 القوائم الختامية
                </button>
                <ul class="dropdown-menu aurora-dropdown">
                    <li><a class="dropdown-item" href="{{ route('reports.trial_balance') }}">⚖️ ميزان المراجعة</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.general_ledger') }}">📖 دفتر الأستاذ العام</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.income_statement') }}">📊 قائمة الإيرادات والمصروفات</a></li>
                    <li><a class="dropdown-item" href="{{ route('reports.balance_sheet') }}">🏛️ الميزانية العمومية</a></li>
                </ul>
            </div>

            <div class="dropdown">
                <button class="aurora-link-btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    📑 الإدارة والتقارير
                </button>
                <ul class="dropdown-menu aurora-dropdown">
                    <li><a class="dropdown-item" href="{{ route('reports.index') }}">📊 مركز التقارير الشامل</a></li>
                    <li><a class="dropdown-item" href="{{ route('attachments.index') }}">🗄️ الأرشيف والمستندات</a></li>
                    <li><a class="dropdown-item" href="{{ route('organization.index') }}">🏢 الهيكل الإداري</a></li>
                    <li><a class="dropdown-item" href="{{ route('board-members.index') }}">👔 مجلس الإدارة</a></li>
                    <li><a class="dropdown-item" href="{{ route('fund-operators.index') }}">💼 القائمون على إدارة الصندوق</a></li>
                    <li><a class="dropdown-item fw-bold" href="{{ route('meeting-minutes.index') }}">🏛️ محاضر مجلس الإدارة والجمعية</a></li>
                    <li><a class="dropdown-item" href="{{ route('legal_registers.index') }}">⚖️ السجلات القانونية (10)</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item fw-bold" style="color: #EC4899 !important;" href="{{ route('branding.index') }}">🎨 مركز الهوية البصرية</a></li>
                </ul>
            </div>
        </nav>

        <!-- أدوات المستخدم والضبط -->
        <div class="d-flex align-items-center gap-2">
            @auth
            <div class="d-none d-md-flex align-items-center gap-2 px-3 py-1 rounded-pill" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.12);">
                <i class="fas fa-circle text-success" style="font-size: 0.55rem;"></i>
                <span class="text-white small fw-bold">{{ auth()->user()->name }}</span>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="aurora-link-btn p-2" title="تسجيل الخروج"><i class="fas fa-power-off text-danger"></i></button>
            </form>
            @endauth

            <div class="dropdown">
                <button class="aurora-link-btn p-2" type="button" data-bs-toggle="dropdown">
                    ⚙️
                </button>
                <ul class="dropdown-menu dropdown-menu-end aurora-dropdown">
                    <li><a class="dropdown-item fw-bold text-primary" href="{{ route('settings.index') }}">🏛️ إدارة الصندوق واللائحة التنفيذية</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.signatures.index') }}">✍️ إدارة التوقيعات</a></li>
                    <li><a class="dropdown-item" href="{{ url('/subscription-types') }}">📑 بنود الاشتراكات</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('users.index') }}">🛡️ المستخدمين والصلاحيات</a></li>
                    <li><a class="dropdown-item" href="{{ route('settings.backups.index') }}">💾 النسخ الاحتياطي</a></li>
                    <li><a class="dropdown-item" href="{{ route('help.index') }}">❓ المساعدة والدليل</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item fw-bold text-info {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}"><i class="fas fa-info-circle me-1"></i> عن النظام (About)</a></li>
                </ul>
            </div>

            <a href="{{ route('about') }}" class="aurora-link-btn p-2 {{ request()->routeIs('about') ? 'active' : '' }}" title="عن النظام (About)">
                <i class="fas fa-info-circle text-info"></i>
            </a>
        </div>
    </div>
</div>

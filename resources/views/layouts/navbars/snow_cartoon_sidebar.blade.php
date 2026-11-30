{{-- الهوية الافتراضية الحديثة: شريط جانبي أبيض ثلجي بأيقونات كرتونية ثلاثية الأبعاد زاهية الألوان --}}
<style>
.snow-sidebar {
    width: 275px;
    background-color: #FFFFFF;
    border-left: 1px solid #E2E8F0;
    color: #18181B;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    z-index: 1030;
    box-shadow: 2px 0 16px rgba(15, 23, 42, 0.03);
    position: sticky;
    top: 0;
    height: 100vh;
}
.snow-brand-box {
    padding: 1.25rem 1.15rem;
    border-bottom: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
    gap: 0.85rem;
    background-color: #FFFFFF;
}
.snow-brand-icon {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 50%, #60A5FA 100%);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    font-size: 1.45rem;
    box-shadow: 0 6px 14px rgba(37, 99, 235, 0.28);
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.snow-brand-box:hover .snow-brand-icon {
    transform: rotate(-6deg) scale(1.1);
}
.snow-brand-title {
    font-size: 1.15rem;
    font-weight: 900;
    color: #000000;
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
}
.snow-brand-subtitle {
    font-size: 0.72rem;
    color: #52525B;
    font-weight: 600;
}
.snow-nav-content {
    flex-grow: 1;
    overflow-y: auto;
    padding: 1rem 0.85rem;
}
.snow-nav-content::-webkit-scrollbar {
    width: 5px;
}
.snow-nav-content::-webkit-scrollbar-thumb {
    background: #E2E8F0;
    border-radius: 10px;
}
.snow-category-tag {
    font-size: 0.75rem;
    font-weight: 800;
    color: #000000;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    padding: 0.6rem 0.75rem 0.25rem;
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}
.snow-category-tag::after {
    content: "";
    flex: 1;
    height: 1px;
    background: #F1F5F9;
}
.snow-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.55rem 0.75rem;
    color: #18181B !important;
    font-size: 0.9rem;
    font-weight: 600;
    border-radius: 13px;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
    margin-bottom: 0.25rem;
    border: 1px solid transparent;
}
.snow-item:hover {
    background-color: #F8FAFC;
    color: #000000 !important;
    transform: translateX(-3px);
    border-color: #E2E8F0;
}
.snow-item.active {
    background: #EFF6FF;
    color: #1D4ED8 !important;
    font-weight: 800;
    border-color: #BFDBFE;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.08);
}

/* ─── كبسولات الأيقونات الكرتونية الزاهية (Vivid Cartoon Squircle Pods) ─── */
.cartoon-icon-pod {
    width: 34px;
    height: 34px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
    color: #FFFFFF;
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease;
}
.snow-item:hover .cartoon-icon-pod {
    transform: scale(1.18) rotate(-4deg);
}
.snow-item.active .cartoon-icon-pod {
    transform: scale(1.1);
}

/* باليتات الألوان الكرتونية الزاهية لكل قطاع */
.pod-gold    { background: linear-gradient(135deg, #FFB800 0%, #FF9500 100%); box-shadow: 0 3px 8px rgba(255, 184, 0, 0.35); }
.pod-sky     { background: linear-gradient(135deg, #00A3FF 0%, #0077FF 100%); box-shadow: 0 3px 8px rgba(0, 163, 255, 0.35); }
.pod-emerald { background: linear-gradient(135deg, #10B981 0%, #059669 100%); box-shadow: 0 3px 8px rgba(16, 185, 129, 0.35); }
.pod-teal    { background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%); box-shadow: 0 3px 8px rgba(6, 182, 212, 0.35); }
.pod-coral   { background: linear-gradient(135deg, #F43F5E 0%, #E11D48 100%); box-shadow: 0 3px 8px rgba(244, 63, 94, 0.35); }
.pod-purple  { background: linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%); box-shadow: 0 3px 8px rgba(139, 92, 246, 0.35); }
.pod-indigo  { background: linear-gradient(135deg, #6366F1 0%, #4F46E5 100%); box-shadow: 0 3px 8px rgba(99, 102, 241, 0.35); }
.pod-orange  { background: linear-gradient(135deg, #FF6B00 0%, #EA580C 100%); box-shadow: 0 3px 8px rgba(255, 107, 0, 0.35); }
.pod-royal   { background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); box-shadow: 0 3px 8px rgba(37, 99, 235, 0.35); }
.pod-crimson { background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%); box-shadow: 0 3px 8px rgba(220, 38, 38, 0.35); }
.pod-slate   { background: linear-gradient(135deg, #64748B 0%, #475569 100%); box-shadow: 0 3px 8px rgba(100, 116, 139, 0.35); }
.pod-rainbow { background: linear-gradient(135deg, #A855F7 0%, #EC4899 100%); box-shadow: 0 3px 8px rgba(168, 85, 247, 0.35); }

.snow-footer {
    padding: 0.9rem 1rem;
    border-top: 1px solid #F1F5F9;
    background-color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.snow-badge-pulse {
    display: inline-block;
    width: 8px;
    height: 8px;
    background-color: #10B981;
    border-radius: 50%;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
}
</style>

<aside class="snow-sidebar">
    <!-- الشعار والترويسة -->
    <a href="{{ route('dashboard') }}" class="snow-brand-box text-decoration-none">
        <div class="snow-brand-icon">
            🛡️
        </div>
        <div>
            <h1 class="snow-brand-title">نظام سند المالي</h1>
            <div class="d-flex align-items-center gap-1 mt-1">
                <span class="snow-badge-pulse"></span>
                <span class="snow-brand-subtitle">صندوق الزمالة والمزايا</span>
            </div>
        </div>
    </a>

    <!-- قائمة الروابط والقطاعات -->
    <div class="snow-nav-content">
        <!-- قطاع المؤشرات الرئيسية -->
        <a href="{{ route('dashboard') }}" class="snow-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-gold">📊</span>
            <span>لوحة القيادة والمؤشرات</span>
        </a>

        <!-- شؤون الأعضاء والاشتراكات -->
        <div class="snow-category-tag">👥 شؤون الأعضاء</div>
        
        <a href="{{ route('members.index') }}" class="snow-item {{ request()->routeIs('members.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-sky">🧑‍💼</span>
            <span>سجل الأعضاء الأساسي</span>
        </a>

        <a href="{{ route('subscription-enrollments.index') }}" class="snow-item {{ request()->routeIs('subscription-enrollments.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-teal">📝</span>
            <span>طلبات وقيد اشتراك الأعضاء</span>
        </a>

        <a href="{{ route('subscriptions.index') }}" class="snow-item {{ request()->routeIs('subscriptions.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-emerald">💰</span>
            <span>الاشتراكات الشهرية</span>
        </a>

        <a href="{{ route('unpaid_leaves.index') }}" class="snow-item {{ request()->routeIs('unpaid_leaves.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-gold">🗓️</span>
            <span>الإجازات بدون مرتب وسدادها</span>
        </a>

        <a href="{{ route('subscription.types.index') }}" class="snow-item {{ request()->routeIs('subscription.types.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-purple">📑</span>
            <span>أنواع وبنود الاشتراكات</span>
        </a>

        <a href="{{ route('salaries.batch') }}" class="snow-item {{ request()->routeIs('salaries.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-teal">📋</span>
            <span>إدارة الأجور والرواتب</span>
        </a>

        <!-- المزايا التكافلية والقروض -->
        <div class="snow-category-tag">🤝 المزايا والتمويل</div>

        <a href="{{ route('benefits.calculate') }}" class="snow-item {{ request()->routeIs('benefits.calculate') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-gold">🧮</span>
            <span>صرف المزايا التأمينية</span>
        </a>

        <a href="{{ route('loans.approvals') }}" class="snow-item {{ request()->routeIs('loans.approvals') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-teal">📝</span>
            <span>مذكرات القروض والاعتمادات</span>
        </a>

        <a href="{{ route('loans.index') }}" class="snow-item {{ request()->routeIs('loans.index') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-purple">💸</span>
            <span>سجل القروض والأقساط</span>
        </a>

        <!-- الدورة المحاسبية والخزينة -->
        <div class="snow-category-tag">⚖️ المالية والخزينة</div>

        <a href="{{ route('journal_entries.index') }}" class="snow-item {{ request()->routeIs('journal_entries.index') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-indigo">⚖️</span>
            <span>القيود المحاسبية اليومية</span>
        </a>

        <a href="{{ route('journal_entries.create') }}" class="snow-item {{ request()->routeIs('journal_entries.create') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-royal">✍️</span>
            <span>إنشاء قيد محاسبي جديد</span>
        </a>

        <a href="{{ route('vouchers.index') }}" class="snow-item {{ request()->routeIs('vouchers.index') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-orange">🧾</span>
            <span>سندات القبض والصرف</span>
        </a>

        <a href="{{ route('voucher-types.index') }}" class="snow-item {{ request()->routeIs('voucher-types.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-coral">⚙️</span>
            <span>أنواع وفئات السندات</span>
        </a>

        <a href="{{ route('payment-methods.index') }}" class="snow-item {{ request()->routeIs('payment-methods.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-teal">💳</span>
            <span>طرق الدفع والحسابات</span>
        </a>

        <a href="{{ route('accounts.index') }}" class="snow-item {{ request()->routeIs('accounts.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-indigo">📑</span>
            <span>دليل وشجرة الحسابات</span>
        </a>

        <a href="{{ route('banks.index') }}" class="snow-item {{ request()->routeIs('banks.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-royal">🏦</span>
            <span>البنوك والتسويات البنكية</span>
        </a>

        <a href="{{ route('checks.index') }}" class="snow-item {{ request()->routeIs('checks.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-teal">💳</span>
            <span>سجل الشيكات الصادرة</span>
        </a>

        <a href="{{ route('financial-periods.index') }}" class="snow-item {{ request()->routeIs('financial-periods.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-amber">📅</span>
            <span>الفترات والسنوات المالية</span>
        </a>

        <a href="{{ route('reports.index') }}" class="snow-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-crimson">📈</span>
            <span>التقارير والقوائم المالية</span>
        </a>

        <!-- الحوكمة وإدارة الصندوق -->
        <div class="snow-category-tag">🏛️ الحوكمة وإدارة الصندوق</div>

        <a href="{{ route('board-members.index') }}" class="snow-item {{ request()->routeIs('board-members.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-indigo">👔</span>
            <span>مجلس الإدارة</span>
        </a>

        <a href="{{ route('fund-operators.index') }}" class="snow-item {{ request()->routeIs('fund-operators.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-emerald">💼</span>
            <span>القائمون على إدارة الصندوق</span>
        </a>

        <a href="{{ route('meeting-minutes.index') }}" class="snow-item {{ request()->routeIs('meeting-minutes.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-gold">📜</span>
            <span>محاضر المجلس والجمعية</span>
        </a>

        <a href="{{ route('legal_registers.index') }}" class="snow-item {{ request()->routeIs('legal_registers.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-teal">⚖️</span>
            <span>السجلات القانونية (10)</span>
        </a>

        <a href="{{ route('complaints.index') }}" class="snow-item {{ request()->routeIs('complaints.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-coral">💬</span>
            <span>سجل شكاوى الأعضاء</span>
        </a>

        <a href="{{ route('lawsuits.index') }}" class="snow-item {{ request()->routeIs('lawsuits.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-indigo">⚖️</span>
            <span>سجل الدعاوى القضائية</span>
        </a>

        <!-- التهيئة والإعدادات -->
        <div class="snow-category-tag">⚙️ المنظومة والنظام</div>

        <a href="{{ route('settings.index') }}" class="snow-item {{ request()->routeIs('settings.index') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-royal">🏛️</span>
            <span class="fw-bold">إدارة الصندوق واللائحة التنفيذية</span>
        </a>

        <a href="{{ route('organization.index') }}" class="snow-item {{ request()->routeIs('organization.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-sky">🏢</span>
            <span>الهيكل التنظيمي والجهات</span>
        </a>

        <a href="{{ route('actuarial_studies.index') }}" class="snow-item {{ request()->routeIs('actuarial_studies.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-purple">📊</span>
            <span>الدراسات الاكتوارية</span>
        </a>

        <a href="{{ route('audit-logs.index') }}" class="snow-item {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-crimson">🕵️‍♂️</span>
            <span class="fw-bold text-danger">سجل التدقيق (Audit Logs)</span>
        </a>

        <a href="{{ route('branding.index') }}" class="snow-item {{ request()->routeIs('branding.*') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-rainbow">🎨</span>
            <span>مركز الهوية البصرية</span>
        </a>

        <a href="{{ route('ai.dashboard') }}" class="snow-item {{ request()->routeIs('ai.dashboard') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-sky">🤖</span>
            <span class="fw-bold text-info">المساعد الذكي (AI)</span>
        </a>

        <a href="{{ route('about') }}" class="snow-item {{ request()->routeIs('about') ? 'active' : '' }}">
            <span class="cartoon-icon-pod pod-indigo">ℹ️</span>
            <span class="fw-bold text-primary">عن النظام (About)</span>
        </a>
    </div>

    <!-- تذييل الشريط -->
    <div class="snow-footer">
        <div class="d-flex align-items-center gap-1">
            <a href="{{ route('about') }}" class="btn btn-sm btn-outline-info py-0 px-2 fw-bold" style="font-size: 0.75rem; border-radius: 8px;">
                ℹ️ عن النظام
            </a>
        </div>
        <a href="{{ route('help.index') }}" class="btn btn-sm btn-outline-secondary py-0 px-2 fw-bold" style="font-size: 0.75rem; border-radius: 8px;">
            ❓ دليل الاستخدام
        </a>
    </div>
</aside>

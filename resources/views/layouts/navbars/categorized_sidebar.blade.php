{{-- المرجان الاسكندنافي: شريط جانبي نظيف فائق السطوع بمجموعات تصنيفية عصرية --}}
<style>
.nordic-sidebar {
    width: 270px;
    background-color: #FFFFFF;
    border-left: 1px solid #E2E8F0;
    color: #0F172A;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    z-index: 1030;
    box-shadow: 2px 0 12px rgba(15, 23, 42, 0.03);
}
.nordic-brand-box {
    padding: 1.5rem 1.25rem;
    border-bottom: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.nordic-brand-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #FF5757 0%, #FF8A8A 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFF;
    font-size: 1.25rem;
    box-shadow: 0 4px 10px rgba(255, 87, 87, 0.25);
}
.nordic-brand-title {
    font-size: 1.15rem;
    font-weight: 800;
    color: #0F172A;
    margin: 0;
}
.nordic-nav-content {
    flex-grow: 1;
    overflow-y: auto;
    padding: 1.25rem 0.85rem;
}
.nordic-category-tag {
    font-size: 0.72rem;
    font-weight: 700;
    color: #94A3B8;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.5rem 0.75rem;
    margin-top: 0.75rem;
}
.nordic-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.6rem 0.85rem;
    color: #475569 !important;
    font-size: 0.9rem;
    font-weight: 500;
    border-radius: 10px;
    text-decoration: none;
    transition: all 0.15s ease;
    margin-bottom: 0.2rem;
}
.nordic-item:hover, .nordic-item.active {
    background-color: #F8FAFC;
    color: #FF5757 !important;
    font-weight: 700;
    transform: translateX(-2px);
}
.nordic-item i {
    width: 20px;
    text-align: center;
    color: #64748B;
    transition: color 0.15s ease;
}
.nordic-item:hover i {
    color: #FF5757;
}
.nordic-footer {
    padding: 1rem;
    border-top: 1px solid #F1F5F9;
    background-color: #F8FAFC;
}
</style>

<aside class="nordic-sidebar">
    <div class="nordic-brand-box">
        @if(fund_logo())
            <img src="{{ fund_logo() }}" alt="Logo" style="max-height: 40px; max-width: 140px; object-fit: contain;" class="rounded">
        @else
            <div class="nordic-brand-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
        @endif
        <div>
            <h1 class="nordic-brand-title">{{ fund_short_name() ?: (fund_name() ?: 'نظام سند المالي') }}</h1>
            <span class="badge bg-primary bg-opacity-10 text-primary py-1 px-2 fw-semibold" style="font-size: 0.7rem;">صندوق الزمالة والمزايا</span>
        </div>
    </div>

    <div class="nordic-nav-content">
        <div class="nordic-category-tag">العمليات التشغيلية</div>
        <a href="{{ route('dashboard') }}" class="nordic-item"><i class="fas fa-chart-pie"></i> <span>لوحة القيادة الرئيسية</span></a>
        <a href="{{ route('members.index') }}" class="nordic-item"><i class="fas fa-user-friends"></i> <span>قاعدة بيانات الأعضاء</span></a>
        <a href="{{ route('subscription-enrollments.index') }}" class="nordic-item"><i class="fas fa-user-check"></i> <span>طلبات وقيد اشتراك الأعضاء</span></a>
        <a href="{{ route('members.pending_claims') }}" class="nordic-item"><i class="fas fa-exclamation-circle text-warning"></i> <span>المطالبات قيد المراجعة</span></a>
        <a href="{{ route('subscriptions.index') }}" class="nordic-item"><i class="fas fa-calendar-check"></i> <span>الاشتراكات الشهرية</span></a>
        <a href="{{ route('unpaid_leaves.index') }}" class="nordic-item"><i class="fas fa-calendar-minus text-info"></i> <span>الإجازات بدون مرتب وسدادها</span></a>
        <a href="{{ route('salaries.batch') }}" class="nordic-item"><i class="fas fa-file-invoice-dollar"></i> <span>الأجور والمرتبات</span></a>

        <div class="nordic-category-tag">المزايا والتمويل</div>
        <a href="{{ route('benefits.claims.index') }}" class="nordic-item"><i class="fas fa-hand-holding-heart"></i> <span>المزايا التأمينية</span></a>
        <a href="{{ route('benefits.calculate') }}" class="nordic-item"><i class="fas fa-calculator"></i> <span>حاسبة الاستحقاقات</span></a>
        <a href="{{ route('loans.index') }}" class="nordic-item"><i class="fas fa-coins"></i> <span>القروض والأقساط</span></a>
        <a href="{{ route('loans.approvals') }}" class="nordic-item"><i class="fas fa-clipboard-check"></i> <span>موافقات اللجان</span></a>
        <a href="{{ route('loans.installments.upload_view') }}" class="nordic-item"><i class="fas fa-upload"></i> <span>التحصيل المجمع</span></a>

        <div class="nordic-category-tag">الإدارة المالية والمحاسبة</div>
        <a href="{{ route('journal_entries.index') }}" class="nordic-item"><i class="fas fa-book"></i> <span>دفتر القيود اليومية</span></a>
        <a href="{{ route('journal_entries.create') }}" class="nordic-item"><i class="fas fa-plus-circle text-primary"></i> <span>إنشاء قيد محاسبي جديد</span></a>
        <a href="{{ route('vouchers.index') }}" class="nordic-item"><i class="fas fa-receipt"></i> <span>سندات القبض والصرف</span></a>
        <a href="{{ route('vouchers.create') }}" class="nordic-item"><i class="fas fa-file-invoice text-success"></i> <span>إنشاء سند مالي جديد</span></a>
        <a href="{{ route('voucher-types.index') }}" class="nordic-item"><i class="fas fa-sliders-h"></i> <span>أنواع وفئات السندات</span></a>
        <a href="{{ route('payment-methods.index') }}" class="nordic-item"><i class="fas fa-credit-card"></i> <span>طرق الدفع والحسابات</span></a>
        <a href="{{ route('payroll_reconciliation.index') }}" class="nordic-item"><i class="fas fa-balance-scale text-danger"></i> <span>تسوية المرتبات</span></a>
        <a href="{{ route('accounts.index') }}" class="nordic-item"><i class="fas fa-project-diagram"></i> <span>دليل الحسابات</span></a>
        <a href="{{ route('financial-periods.index') }}" class="nordic-item"><i class="fas fa-calendar-alt"></i> <span>الفترات المالية</span></a>
        <a href="{{ route('banks.index') }}" class="nordic-item"><i class="fas fa-landmark"></i> <span>البنوك والحسابات الرسمية</span></a>
        <a href="{{ route('checks.index') }}" class="nordic-item"><i class="fas fa-money-check"></i> <span>سجل الشيكات الصادرة</span></a>
        <a href="{{ route('bank_reconciliations.index') }}" class="nordic-item"><i class="fas fa-tasks"></i> <span>مطابقة الحسابات</span></a>
        <a href="{{ route('investments.index') }}" class="nordic-item"><i class="fas fa-chart-line"></i> <span>المحفظة الاستثمارية</span></a>
        <a href="{{ route('monthly_closings.index') }}" class="nordic-item text-danger fw-bold"><i class="fas fa-lock"></i> <span>إغلاق الشهور المحاسبية</span></a>

        <div class="nordic-category-tag">التقارير الرقابية والختامية</div>
        <a href="{{ route('reports.trial_balance') }}" class="nordic-item"><i class="fas fa-balance-scale-right"></i> <span>ميزان المراجعة</span></a>
        <a href="{{ route('reports.general_ledger') }}" class="nordic-item"><i class="fas fa-book-reader"></i> <span>دفتر الأستاذ العام</span></a>
        <a href="{{ route('reports.income_statement') }}" class="nordic-item"><i class="fas fa-receipt"></i> <span>الإيرادات والمصروفات</span></a>
        <a href="{{ route('reports.balance_sheet') }}" class="nordic-item"><i class="fas fa-file-invoice"></i> <span>الميزانية الختامية</span></a>
        <a href="{{ route('reports.regulatory.index') }}" class="nordic-item text-warning fw-bold"><i class="fas fa-file-contract"></i> <span>النماذج الرقابية (FRA 2 & 6)</span></a>
        <a href="{{ route('reports.index') }}" class="nordic-item"><i class="fas fa-chart-bar"></i> <span>مركز التقارير</span></a>

        <div class="nordic-category-tag">النظام والحوكمة</div>
        <a href="{{ route('settings.index') }}" class="nordic-item fw-bold text-primary"><i class="fas fa-building"></i> <span>إدارة الصندوق واللائحة التنفيذية</span></a>
        <a href="{{ route('migration.index') }}" class="nordic-item fw-bold text-success"><i class="fas fa-boxes-packing"></i> <span>منصة الهجرة التاريخية الذكية</span></a>
        <a href="{{ route('organization.index') }}" class="nordic-item"><i class="fas fa-sitemap"></i> <span>الهيكل الإداري</span></a>
        <a href="{{ route('actuarial_studies.index') }}" class="nordic-item"><i class="fas fa-chart-line"></i> <span>الدراسات الاكتوارية</span></a>
        <a href="{{ route('audit-logs.index') }}" class="nordic-item text-danger fw-bold"><i class="fas fa-user-secret"></i> <span>سجل التدقيق والمراقبة (Audit Logs)</span></a>
        <a href="{{ route('board-members.index') }}" class="nordic-item"><i class="fas fa-users-cog"></i> <span>مجلس الإدارة</span></a>
        <a href="{{ route('fund-operators.index') }}" class="nordic-item"><i class="fas fa-id-card-alt"></i> <span>إدارة وتشغيل الصندوق</span></a>
        <a href="{{ route('meeting-minutes.index') }}" class="nordic-item"><i class="fas fa-file-signature"></i> <span>محاضر الجلسات والقرارات</span></a>
        <a href="{{ route('legal_registers.index') }}" class="nordic-item"><i class="fas fa-balance-scale"></i> <span>السجلات القانونية العشرة</span></a>
        <a href="{{ route('attachments.index') }}" class="nordic-item"><i class="fas fa-folder"></i> <span>الأرشيف والمرفقات</span></a>
        <a href="{{ route('branding.index') }}" class="nordic-item" style="color: #FF5757 !important;"><i class="fas fa-paint-brush"></i> <span>مركز الهوية البصرية</span></a>
        <a href="{{ route('ai.dashboard') }}" class="nordic-item fw-bold text-primary"><i class="fas fa-robot"></i> <span>المساعد الذكي (AI)</span></a>
        <a href="{{ route('about') }}" class="nordic-item fw-bold text-info {{ request()->routeIs('about') ? 'active' : '' }}"><i class="fas fa-info-circle"></i> <span>عن النظام (About)</span></a>
    </div>

    <div class="nordic-footer d-flex align-items-center justify-content-between">
        @auth
        <div class="d-flex align-items-center gap-2">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 0.85rem;">
                {{ mb_substr(auth()->user()->name, 0, 1) }}
            </div>
            <div>
                <div class="fw-bold small text-dark mb-0">{{ auth()->user()->name }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">{{ auth()->user()->roles->first()?->display_name ?? 'مستخدم' }}</div>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-sm btn-light text-danger" title="خروج"><i class="fas fa-sign-out-alt"></i></button>
        </form>
        @endauth
    </div>
</aside>

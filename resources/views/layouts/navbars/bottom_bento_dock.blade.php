{{-- هوية جو تولز الباستيل (Joo Bento): ترحيب تفاعلي + إجراءات سريعة باستيل + شريط سفلي عائم + شبكة تطبيقات المزيد --}}
<style>
.joo-header-wrap {
    max-width: var(--container-max, 1280px);
    margin: 0 auto;
    padding: 1.5rem 1.5rem 0.5rem;
}
.joo-circle-btn {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 1px solid #E4ECFA;
    box-shadow: 0 4px 12px rgba(26, 33, 56, 0.06);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #1A2138;
    font-size: 1.1rem;
    text-decoration: none;
    transition: all 0.2s ease;
}
.joo-circle-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(91, 110, 245, 0.18);
    color: #5B6EF5;
}
.joo-xp-bar-card {
    background: #FFFFFF;
    border: 1px solid #E4ECFA;
    border-radius: 22px;
    padding: 0.9rem 1.35rem;
    box-shadow: 0 6px 20px rgba(91, 110, 245, 0.05);
    margin-bottom: 1.25rem;
}
.joo-xp-track {
    height: 8px;
    background: #EBF1FA;
    border-radius: 99px;
    overflow: hidden;
    margin-top: 8px;
}
.joo-xp-fill {
    height: 100%;
    width: 92%;
    background: linear-gradient(90deg, #5B6EF5, #3B82F6);
    border-radius: 99px;
}
.joo-quick-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 12px;
    margin-bottom: 1rem;
}
.joo-pastel-card {
    border-radius: 22px;
    padding: 1rem;
    text-align: center;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
    border: 1px solid rgba(0,0,0,0.03);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}
.joo-pastel-card:hover {
    transform: translateY(-4px) scale(1.02);
}
.joo-pastel-icon {
    width: 48px;
    height: 48px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}
.joo-bottom-dock {
    position: fixed;
    bottom: 18px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1045;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid #DCE5F7;
    border-radius: 9999px;
    padding: 8px 14px;
    box-shadow: 0 14px 40px rgba(26, 33, 56, 0.14);
    display: flex;
    align-items: center;
    gap: 8px;
}
.joo-dock-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 8px 18px;
    border-radius: 9999px;
    text-decoration: none;
    color: #7A86A1 !important;
    font-size: 0.78rem;
    font-weight: 700;
    transition: all 0.2s ease;
    border: 1px solid transparent;
    background: transparent;
}
.joo-dock-item i {
    font-size: 1.15rem;
    margin-bottom: 3px;
}
.joo-dock-item:hover, .joo-dock-item.active {
    background: #EBF2FF;
    color: #3B82F6 !important;
    border-color: #BFDBFE;
}
.joo-bento-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
    gap: 14px;
}
.joo-bento-tile {
    background: #FFFFFF;
    border: 1px solid #E4ECFA;
    border-radius: 24px;
    padding: 1.25rem 1rem;
    text-align: center;
    text-decoration: none;
    color: #1A2138 !important;
    transition: all 0.2s ease;
    display: flex;
    flex-direction: column;
    align-items: center;
    box-shadow: 0 4px 14px rgba(26, 33, 56, 0.04);
}
.joo-bento-tile:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 26px rgba(91, 110, 245, 0.14);
    border-color: #5B6EF5;
}
.joo-bento-tile .tile-icon {
    width: 52px;
    height: 52px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    margin-bottom: 10px;
}
.joo-bento-tile .tile-title {
    font-weight: 800;
    font-size: 0.95rem;
    color: #1A2138;
    margin-bottom: 2px;
}
.joo-bento-tile .tile-sub {
    font-size: 0.74rem;
    color: #7A86A1;
}
body[data-theme="joo_pastel"] {
    padding-bottom: 100px !important;
}
</style>

<div class="joo-header-wrap">
    <!-- السطر العلوي للترحيب والأزرار الدائرية -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
        <div>
            <h2 class="fw-bold mb-1" style="font-size: 1.65rem; color: #1A2138;">
                صباح الفل يا {{ strtoupper(auth()->user()?->name ?? 'MANAGER') }} 👋
            </h2>
            <div class="d-flex align-items-center gap-2 text-muted small">
                <span>منظومة سند الذكية — {{ now()->translatedFormat('l، j F Y') }}</span>
                <span class="badge rounded-pill px-2 py-1" style="background: #EBF2FF; color: #3B82F6;">🇪🇬 مصر • ج.م</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="joo-circle-btn" data-bs-toggle="modal" data-bs-target="#jooBentoDrawer" title="كل الأدوات (JOO TOOLS)">
                <i class="fas fa-th-large text-primary"></i>
            </button>
            <a href="{{ route('about') }}" class="joo-circle-btn {{ request()->routeIs('about') ? 'active' : '' }}" title="عن النظام (About)">
                <i class="fas fa-info-circle text-info"></i>
            </a>
            <div class="dropdown">
                <button class="joo-circle-btn" type="button" data-bs-toggle="dropdown" title="الإعدادات">
                    <i class="fas fa-cog"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="border-radius: 20px;">
                    <li><a class="dropdown-item rounded-3 py-2 fw-bold" href="{{ route('branding.index') }}">🎨 مركز الهوية البصرية</a></li>
                    <li><a class="dropdown-item rounded-3 py-2 fw-bold text-primary" href="{{ route('settings.index') }}">🏛️ إدارة الصندوق واللائحة التنفيذية</a></li>
                    <li><a class="dropdown-item rounded-3 py-2" href="{{ route('settings.signatures.index') }}">✍️ إدارة التوقيعات</a></li>
                    <li><a class="dropdown-item rounded-3 py-2" href="{{ route('users.index') }}">🛡️ المستخدمين والصلاحيات</a></li>
                    <li><a class="dropdown-item rounded-3 py-2" href="{{ route('settings.backups.index') }}">💾 النسخ الاحتياطي</a></li>
                    <li><a class="dropdown-item rounded-3 py-2 fw-bold text-info {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">ℹ️ عن النظام (About)</a></li>
                    @auth
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item rounded-3 py-2 text-danger fw-bold"><i class="fas fa-sign-out-alt me-1"></i> تسجيل الخروج</button>
                        </form>
                    </li>
                    @endauth
                </ul>
            </div>
        </div>
    </div>

    <!-- شريط المستوى والكفاءة مستوحى من الصورة 1 -->
    <div class="joo-xp-bar-card">
        <div class="d-flex align-items-center justify-content-between">
            <div class="fw-bold" style="color: #1A2138;">
                <i class="fas fa-medal text-primary me-1"></i> المستوى 1 — الحوكمة والانضباط الاكتواري
            </div>
            <span class="fw-bold font-monospace" style="color: #3B82F6; font-size: 0.88rem;">XP 100</span>
        </div>
        <div class="joo-xp-track">
            <div class="joo-xp-fill"></div>
        </div>
    </div>

    <!-- إجراءات سريعة بألوان الباستيل الأربع من الصورة 1 -->
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="fw-bold small" style="color: #1A2138;"><i class="fas fa-bolt text-primary me-1"></i> إجراءات سريعة</span>
    </div>
    <div class="joo-quick-strip">
        <a href="{{ route('benefits.calculate') }}" class="joo-pastel-card" style="background: #F3EFFE;">
            <div class="joo-pastel-icon" style="background: #E4DCFD; color: #7C5CFA;"><i class="fas fa-stopwatch"></i></div>
            <span class="fw-bold small" style="color: #1A2138;">حاسبة المزايا</span>
        </a>
        <a href="{{ route('reports.index') }}" class="joo-pastel-card" style="background: #FDF0F5;">
            <div class="joo-pastel-icon" style="background: #FADCE8; color: #EC4899;"><i class="fas fa-file-pdf"></i></div>
            <span class="fw-bold small" style="color: #1A2138;">مركز PDF</span>
        </a>
        <a href="{{ route('loans.installments.upload_view') }}" class="joo-pastel-card" style="background: #E9FBFD;">
            <div class="joo-pastel-icon" style="background: #CFF6FA; color: #06B6D4;"><i class="fas fa-qrcode"></i></div>
            <span class="fw-bold small" style="color: #1A2138;">تحصيل مجمع</span>
        </a>
        <a href="{{ route('journal_entries.index') }}" class="joo-pastel-card" style="background: #FFF6E9;">
            <div class="joo-pastel-icon" style="background: #FFE8C8; color: #F59E0B;"><i class="fas fa-edit"></i></div>
            <span class="fw-bold small" style="color: #1A2138;">قيد يومية</span>
        </a>
    </div>
</div>

<!-- شريط الملاحة السفلي العائم (Bottom Floating Dock) من الصورة 1 و 2 -->
<nav class="joo-bottom-dock">
    <a href="{{ route('dashboard') }}" class="joo-dock-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="fas fa-home"></i>
        <span>البيت</span>
    </a>
    <a href="{{ route('members.index') }}" class="joo-dock-item {{ request()->routeIs('members.*') ? 'active' : '' }}">
        <i class="fas fa-tasks"></i>
        <span>الأعضاء</span>
    </a>
    <a href="{{ route('loans.index') }}" class="joo-dock-item {{ request()->routeIs('loans.*') ? 'active' : '' }}">
        <i class="fas fa-hand-holding-usd"></i>
        <span>القروض</span>
    </a>
    <a href="{{ route('reports.trial_balance') }}" class="joo-dock-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
        <i class="fas fa-chart-line"></i>
        <span>الأرقام</span>
    </a>
    <button type="button" class="joo-dock-item" data-bs-toggle="modal" data-bs-target="#jooBentoDrawer">
        <i class="fas fa-th-large"></i>
        <span>المزيد</span>
    </button>
</nav>

<!-- نافذة «المزيد» بنظام بطاقات البنتو الثلاثية (مطابقة للصورة 2) -->
<div class="modal fade" id="jooBentoDrawer" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0" style="background: #F2F6FC !important; border-radius: 28px !important;">
            <div class="modal-header border-0 pb-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-th-large text-primary fs-4"></i>
                    <h4 class="fw-bold mb-0" style="color: #1A2138;">المزيد — كل أدوات المنظومة</h4>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="joo-bento-grid">
                    <a href="{{ route('branding.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E8EEFF; color: #5B6EF5;"><i class="fas fa-tools"></i></div>
                        <div class="tile-title">SANAD TOOLS</div>
                        <div class="tile-sub">مركز الهوية البصرية</div>
                    </a>
                    <a href="{{ route('members.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E2F8F3; color: #10B981;"><i class="fas fa-users"></i></div>
                        <div class="tile-title">شؤون الأعضاء</div>
                        <div class="tile-sub">قاعدة البيانات الشاملة</div>
                    </a>
                    <a href="{{ route('attachments.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #EEF1F6; color: #64748B;"><i class="fas fa-folder"></i></div>
                        <div class="tile-title">الملفات</div>
                        <div class="tile-sub">الأرشيف والمستندات</div>
                    </a>
                    <a href="{{ route('reports.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #FDECEB; color: #EF4444;"><i class="fas fa-file-pdf"></i></div>
                        <div class="tile-title">PDF والتقارير</div>
                        <div class="tile-sub">مركز المستندات</div>
                    </a>
                    <a href="{{ route('journal_entries.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #F0EBFD; color: #7C5CFA;"><i class="fas fa-book-open"></i></div>
                        <div class="tile-title">دفتر اليومية</div>
                        <div class="tile-sub">القيود المحاسبية</div>
                    </a>
                    <a href="{{ route('journal_entries.create') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E8F5E9; color: #2E7D32;"><i class="fas fa-plus-circle"></i></div>
                        <div class="tile-title">إنشاء قيد محاسبي</div>
                        <div class="tile-sub">قيد يومية يدوي</div>
                    </a>
                    <a href="{{ route('bank_reconciliations.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E5F9FC; color: #06B6D4;"><i class="fas fa-qrcode"></i></div>
                        <div class="tile-title">المطابقة البنكية</div>
                        <div class="tile-sub">فحص الكشوف</div>
                    </a>
                    <a href="{{ route('loans.approvals') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #FFF6E5; color: #F59E0B;"><i class="fas fa-pen-nib"></i></div>
                        <div class="tile-title">مذكرات القروض</div>
                        <div class="tile-sub">اعتماد الصرف</div>
                    </a>
                    <a href="{{ route('benefits.claims.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E8F4FE; color: #0284C7;"><i class="fas fa-envelope-open-text"></i></div>
                        <div class="tile-title">مطالبات المزايا</div>
                        <div class="tile-sub">تسوية الاستحقاقات</div>
                    </a>
                    <a href="{{ route('investments.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E8EEFF; color: #3B82F6;"><i class="fas fa-flag"></i></div>
                        <div class="tile-title">الاستثمارات</div>
                        <div class="tile-sub">عوائد المحفظة</div>
                    </a>
                    <a href="{{ route('board-members.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #FFF8E1; color: #EAB308;"><i class="fas fa-medal"></i></div>
                        <div class="tile-title">مجلس الإدارة</div>
                        <div class="tile-sub">الحوكمة واللجان</div>
                    </a>
                    <a href="{{ route('fund-operators.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E8F4FE; color: #0284C7;"><i class="fas fa-id-card-alt"></i></div>
                        <div class="tile-title">إدارة الصندوق</div>
                        <div class="tile-sub">الجهاز التنفيذي</div>
                    </a>
                    <a href="{{ route('payroll_reconciliation.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E6F9EE; color: #16A34A;"><i class="fas fa-wallet"></i></div>
                        <div class="tile-title">المصاريف والمرتبات</div>
                        <div class="tile-sub">تسوية الأجور</div>
                    </a>
                    <a href="{{ route('reports.balance_sheet') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E6F9EE; color: #15803D;"><i class="fas fa-chart-pie"></i></div>
                        <div class="tile-title">الميزانية</div>
                        <div class="tile-sub">المركز المالي</div>
                    </a>
                    <a href="{{ route('subscriptions.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #F0EBFD; color: #7C5CFA;"><i class="fas fa-calendar-check"></i></div>
                        <div class="tile-title">الاشتراكات</div>
                        <div class="tile-sub">تحصيل شهري</div>
                    </a>
                    <a href="{{ route('accounts.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #E2F8F3; color: #0D9488;"><i class="fas fa-exchange-alt"></i></div>
                        <div class="tile-title">دليل الحسابات</div>
                        <div class="tile-sub">شجرة المحاسبة</div>
                    </a>
                    <a href="{{ route('banks.index') }}" class="joo-bento-tile">
                        <div class="tile-icon" style="background: #FCE7F3; color: #DB2777;"><i class="fas fa-university"></i></div>
                        <div class="tile-title">البنوك والشيكات</div>
                        <div class="tile-sub">دفاتر الصرف</div>
                    </a>
                    <a href="{{ route('about') }}" class="joo-bento-tile" style="border: 2px solid #38BDF8;">
                        <div class="tile-icon" style="background: #E0F2FE; color: #0284C7;"><i class="fas fa-info-circle"></i></div>
                        <div class="tile-title">عن النظام</div>
                        <div class="tile-sub">التعريف والمطور والذكاء</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

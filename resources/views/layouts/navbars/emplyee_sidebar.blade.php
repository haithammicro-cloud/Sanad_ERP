{{-- الهوية المؤسسية البترولية: شريط جانبي كلاسيكي داكن بنمط Gentelella Alela / منظومة العاملين --}}
<style>
.emplyee-sidebar-wrapper {
    width: 255px;
    background-color: #2A3F54;
    color: #E7E7E7;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    z-index: 1030;
    box-shadow: 2px 0 16px rgba(0, 0, 0, 0.15);
    position: sticky;
    top: 0;
    height: 100vh;
    font-family: 'Cairo', 'Readex Pro', sans-serif !important;
}

.emplyee-brand-box {
    padding: 1.15rem 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background-color: #233547;
    text-align: center;
}

.emplyee-brand-title {
    font-size: 1.05rem;
    font-weight: 800;
    color: #FFFFFF;
    margin: 0;
    letter-spacing: -0.01em;
}

.emplyee-user-badge {
    margin-top: 0.5rem;
    padding: 0.4rem 0.6rem;
    background: rgba(0, 0, 0, 0.2);
    border-radius: 6px;
    font-size: 0.74rem;
    color: #BDC3C7;
    text-align: right;
    line-height: 1.35;
}

.emplyee-user-badge .user-label {
    font-size: 0.65rem;
    color: #95A5A6;
    display: block;
}

.emplyee-user-badge .user-name {
    font-weight: 700;
    color: #FFFFFF;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: block;
}

/* زر الهوية البصرية السريع والبارز بأعلى السايدبار */
.emplyee-branding-quick-banner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 0.65rem 0.85rem 0.25rem;
    padding: 0.55rem 0.75rem;
    background: linear-gradient(135deg, #1ABB9C 0%, #16a085 100%);
    color: #FFFFFF !important;
    text-decoration: none;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 700;
    box-shadow: 0 3px 8px rgba(26, 187, 156, 0.3);
    transition: all 0.2s ease;
}

.emplyee-branding-quick-banner:hover {
    background: linear-gradient(135deg, #16a085 0%, #1ABB9C 100%);
    transform: translateY(-1px);
    box-shadow: 0 5px 12px rgba(26, 187, 156, 0.4);
    color: #FFFFFF !important;
}

.emplyee-nav-scroll {
    flex-grow: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 0.5rem 0 1rem;
}

.emplyee-nav-scroll::-webkit-scrollbar {
    width: 4px;
}
.emplyee-nav-scroll::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.15);
    border-radius: 4px;
}

/* قائمة Gentelella الأصلية الخالية تماماً من مشاكل التداخل */
.emplyee-side-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.emplyee-side-menu > li {
    position: relative;
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
}

.emplyee-side-menu > li > a {
    display: flex;
    align-items: center;
    padding: 11px 16px;
    color: #E7E7E7 !important;
    text-decoration: none;
    font-size: 0.86rem;
    font-weight: 600;
    transition: all 0.2s ease;
    cursor: pointer;
    user-select: none;
}

.emplyee-side-menu > li > a:hover {
    background: rgba(255, 255, 255, 0.08) !important;
    color: #FFFFFF !important;
}

.emplyee-side-menu > li.active > a,
.emplyee-side-menu > li.open > a {
    background: linear-gradient(135deg, #1a3a5c, #2a5a8c) !important;
    color: #FFFFFF !important;
    border-right: 4px solid #1ABB9C;
    font-weight: 700;
}

.emplyee-side-menu > li > a i.menu-icon {
    width: 24px;
    text-align: center;
    margin-left: 10px;
    font-size: 0.95rem;
    color: #BDC3C7;
    transition: color 0.2s ease;
}

.emplyee-side-menu > li > a:hover i.menu-icon,
.emplyee-side-menu > li.active > a i.menu-icon,
.emplyee-side-menu > li.open > a i.menu-icon {
    color: #1ABB9C;
}

.emplyee-side-menu > li > a .menu-chevron {
    margin-right: auto;
    margin-left: 0;
    font-size: 0.72rem;
    transition: transform 0.25s ease;
    color: #73879C;
}

.emplyee-side-menu > li.open > a .menu-chevron {
    transform: rotate(180deg);
    color: #1ABB9C;
}

/* القوائم الفرعية بتدفق DOM طبيعي 100% يمنع أي تداخل بصري */
.emplyee-child-menu {
    display: none;
    list-style: none;
    padding: 4px 0;
    margin: 0;
    background-color: #1E282C;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
}

.emplyee-child-menu > li > a {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px 8px 32px;
    color: #BDC3C7 !important;
    text-decoration: none;
    font-size: 0.81rem;
    font-weight: 500;
    transition: all 0.15s ease;
}

.emplyee-child-menu > li > a:hover {
    color: #FFFFFF !important;
    background: rgba(26, 187, 156, 0.12) !important;
    padding-right: 20px;
}

.emplyee-child-menu > li.active > a {
    color: #1ABB9C !important;
    background: rgba(26, 187, 156, 0.18) !important;
    font-weight: 700;
}

.emplyee-child-bullet {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background-color: #73879C;
    display: inline-block;
    transition: background-color 0.2s ease;
}

.emplyee-child-menu > li > a:hover .emplyee-child-bullet,
.emplyee-child-menu > li.active > a .emplyee-child-bullet {
    background-color: #1ABB9C;
}

/* الشريط السفلي للسايدبار */
.emplyee-sidebar-footer {
    display: flex;
    background: #172D44;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.emplyee-sidebar-footer > a {
    flex: 1;
    text-align: center;
    padding: 10px 0;
    color: #73879C !important;
    font-size: 0.95rem;
    transition: all 0.2s;
    text-decoration: none;
}

.emplyee-sidebar-footer > a:hover {
    color: #FFFFFF !important;
    background: #203446;
}

.emplyee-sidebar-footer > a.footer-palette {
    color: #1ABB9C !important;
}
.emplyee-sidebar-footer > a.footer-palette:hover {
    background: #1ABB9C;
    color: #FFFFFF !important;
}
</style>

<aside class="emplyee-sidebar-wrapper">
    <!-- الشعار والترويسة -->
    <div class="emplyee-brand-box">
        <a href="{{ route('dashboard') }}" class="text-decoration-none">
            <h1 class="emplyee-brand-title">
                <i class="fas fa-landmark text-info me-1"></i> {{ fund_short_name() ?: config('app.name', 'نظام سند المالي') }}
            </h1>
        </a>
        <div class="emplyee-user-badge">
            <span class="user-label">اسم المستخدم:</span>
            <span class="user-name">
                <i class="fas fa-user-circle me-1 text-info"></i> {{ auth()->user()->name ?? 'مدير النظام المالي' }}
            </span>
        </div>
    </div>

    <!-- زر الهوية البصرية المباشر والواضح بأعلى القائمة -->
    <a href="{{ route('branding.index') }}" class="emplyee-branding-quick-banner" title="تغيير واختيار الهوية البصرية والثيمات">
        <i class="fas fa-palette"></i>
        <span>🎨 الهويات البصرية والسمات</span>
    </a>

    <!-- محتوى القائمة المتدفقة بسلاسة -->
    <div class="emplyee-nav-scroll">
        <ul class="emplyee-side-menu">
            {{-- 1. لوحة التحكم --}}
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}">
                    <i class="fas fa-tachometer-alt menu-icon"></i>
                    <span>{{ system_term('nav.section.dashboard', 'لوحة التحكم') }}</span>
                </a>
            </li>

            {{-- 2. شؤون الأعضاء --}}
            @php
                $isMembersActive = request()->routeIs('members.*') || request()->routeIs('salaries.*') || request()->routeIs('unpaid_leaves.*') || request()->routeIs('subscription-enrollments.*');
            @endphp
            <li class="has-child {{ $isMembersActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-users menu-icon"></i>
                    <span>{{ system_term('nav.section.members', 'شؤون الأعضاء') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" id="menuMembers" style="{{ $isMembersActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('members.index') ? 'active' : '' }}">
                        <a href="{{ route('members.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>{{ system_term('nav.item.members_index', 'دليل وسجل الأعضاء') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('members.create') ? 'active' : '' }}">
                        <a href="{{ route('members.create') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>{{ system_term('nav.item.members_create', 'إضافة عضو جديد') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('subscription-enrollments.*') ? 'active' : '' }}">
                        <a href="{{ route('subscription-enrollments.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>{{ system_term('nav.item.subscription_enrollments_index', 'طلبات وقيد اشتراك الأعضاء') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('members.pending_claims') ? 'active' : '' }}">
                        <a href="{{ route('members.pending_claims') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="text-warning">{{ system_term('nav.item.members_pending_claims', 'المطالبات المعلقة') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('salaries.*') ? 'active' : '' }}">
                        <a href="{{ route('salaries.batch') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>{{ system_term('nav.item.salaries_batch', 'الأجور وتدرج المرتبات') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('unpaid_leaves.index') ? 'active' : '' }}">
                        <a href="{{ route('unpaid_leaves.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>{{ system_term('nav.item.unpaid_leaves_index', 'الإجازات بدون مرتب وسدادها') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('unpaid_leaves.report') ? 'active' : '' }}">
                        <a href="{{ route('unpaid_leaves.report') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>{{ system_term('nav.item.unpaid_leaves_report', 'تقرير الإجازات والإعارات') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('migration.*') ? 'active' : '' }}">
                        <a href="{{ route('migration.index') }}">
                            <span class="emplyee-child-bullet" style="background-color: #28a745;"></span>
                            <span class="fw-bold text-success"><i class="fas fa-boxes-packing me-1"></i> {{ system_term('nav.item.migration_index', 'منصة الهجرة التاريخية وتدقيق البيانات') }}</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 3. الاشتراكات والمرتبات --}}
            @php
                $isSubsActive = request()->routeIs('subscriptions.*') || request()->routeIs('subscription.types.*') || request()->routeIs('payroll_reconciliation.*');
            @endphp
            <li class="has-child {{ $isSubsActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-file-invoice-dollar menu-icon"></i>
                    <span>{{ system_term('nav.item.salaries_batch', 'الاشتراكات والتسويات') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isSubsActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('subscriptions.*') ? 'active' : '' }}">
                        <a href="{{ route('subscriptions.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>الاشتراكات الشهرية والتوريد</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('subscription.types.*') ? 'active' : '' }}">
                        <a href="{{ route('subscription.types.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>بنود وأنواع الاشتراكات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('payroll_reconciliation.index') ? 'active' : '' }}">
                        <a href="{{ route('payroll_reconciliation.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>تسوية وإقفال المرتبات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('payroll_reconciliation.matrix') ? 'active' : '' }}">
                        <a href="{{ route('payroll_reconciliation.matrix') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>مصفوفة الاستحقاقات والمطابقة</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 4. القروض والأقساط --}}
            @php
                $isLoansActive = request()->routeIs('loans.*');
            @endphp
            <li class="has-child {{ $isLoansActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-hand-holding-usd menu-icon"></i>
                    <span>{{ system_term('nav.section.loans', 'القروض والأقساط') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isLoansActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('loans.index') ? 'active' : '' }}">
                        <a href="{{ route('loans.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>سجل القروض وسداد الأقساط</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('loans.create') ? 'active' : '' }}">
                        <a href="{{ route('loans.create') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>تقديم طلب قرض جديد</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('loans.approvals') ? 'active' : '' }}">
                        <a href="{{ route('loans.approvals') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>مذكرات القروض والاعتمادات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('loans.installments.upload_view') ? 'active' : '' }}">
                        <a href="{{ route('loans.installments.upload_view') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>التحصيل المجمع للأقساط (Excel)</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 5. المزايا التأمينية --}}
            @php
                $isBenefitsActive = request()->routeIs('benefits.*');
            @endphp
            <li class="has-child {{ $isBenefitsActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-percentage menu-icon"></i>
                    <span>{{ system_term('nav.section.benefits', 'المزايا التأمينية') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isBenefitsActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('benefits.claims.index') ? 'active' : '' }}">
                        <a href="{{ route('benefits.claims.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>مطالبات صرف المزايا التأمينية</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('benefits.claims.create') ? 'active' : '' }}">
                        <a href="{{ route('benefits.claims.create') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>تسجيل مطالبة ميزة جديدة</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('benefits.calculate') ? 'active' : '' }}">
                        <a href="{{ route('benefits.calculate') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>حاسبة المزايا ونهاية الخدمة</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 6. البنوك والشيكات --}}
            @php
                $isBanksActive = request()->routeIs('banks.*', 'checkbooks.*', 'checks.*', 'bank_reconciliations.*');
            @endphp
            <li class="has-child {{ $isBanksActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-university menu-icon"></i>
                    <span>{{ system_term('nav.section.banks', 'البنوك والشيكات') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isBanksActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('banks.index') ? 'active' : '' }}">
                        <a href="{{ route('banks.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>الحسابات البنكية الرسمية</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('checkbooks.*') ? 'active' : '' }}">
                        <a href="{{ route('checkbooks.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>دفاتر الشيكات وحركتها</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('checks.*') ? 'active' : '' }}">
                        <a href="{{ route('checks.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>سجل ومتابعة الشيكات الصادرة</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('bank_reconciliations.*') ? 'active' : '' }}">
                        <a href="{{ route('bank_reconciliations.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>كشوف الحساب والتسويات (يدوي / إكسيل)</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.checks') ? 'active' : '' }}">
                        <a href="{{ route('reports.checks') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>تقرير وحركة الشيكات البنكية</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.checkbooks') ? 'active' : '' }}">
                        <a href="{{ route('reports.checkbooks') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>تقرير حركة دفاتر الشيكات</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 7. أوامر الدفع والسندات --}}
            @php
                $isVouchersActive = request()->routeIs('vouchers.*') || request()->routeIs('voucher-types.*') || request()->routeIs('payment-methods.*') || request()->routeIs('management-allowances.*');
            @endphp
            <li class="has-child {{ $isVouchersActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-receipt menu-icon"></i>
                    <span>أوامر الدفع والسندات</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isVouchersActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('vouchers.index') ? 'active' : '' }}">
                        <a href="{{ route('vouchers.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>سجل أوامر الدفع وسندات الصرف</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('vouchers.create') ? 'active' : '' }}">
                        <a href="{{ route('vouchers.create') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>إصدار سند صرف / قبض جديد</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('voucher-types.*') ? 'active' : '' }}">
                        <a href="{{ route('voucher-types.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>أنواع وفئات السندات (قبض/صرف)</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('payment-methods.*') ? 'active' : '' }}">
                        <a href="{{ route('payment-methods.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>طرق الدفع والحسابات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('management-allowances.*') ? 'active' : '' }}">
                        <a href="{{ route('management-allowances.index') }}">
                            <span class="emplyee-child-bullet" style="background-color: #f39c12;"></span>
                            <span class="fw-bold" style="color: #f39c12 !important;"><i class="fas fa-hand-holding-usd me-1"></i> {{ system_term('accounting.management_allowances', 'بدلات ومكافآت') }}</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 8. المحاسبة واليومية العامة --}}
            @php
                $isAccountingActive = request()->routeIs('journal_entries.*') || request()->routeIs('accounts.*') || request()->routeIs('financial-periods.*') || request()->routeIs('monthly_closings.*') || request()->routeIs('investments.*');
            @endphp
            <li class="has-child {{ $isAccountingActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-balance-scale menu-icon"></i>
                    <span>{{ system_term('nav.section.accounting', 'المحاسبة واليومية العامة') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isAccountingActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('journal_entries.index') ? 'active' : '' }}">
                        <a href="{{ route('journal_entries.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>دفتر قيود اليومية العامة</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('journal_entries.create') ? 'active' : '' }}">
                        <a href="{{ route('journal_entries.create') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>تسجيل قيد محاسبي مزدوج</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('accounts.*') ? 'active' : '' }}">
                        <a href="{{ route('accounts.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>دليل وشجرة الحسابات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('investments.*') ? 'active' : '' }}">
                        <a href="{{ route('investments.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>إدارة واستثمارات أموال الصندوق</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('financial-periods.*') ? 'active' : '' }}">
                        <a href="{{ route('financial-periods.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>الفترات المالية والإقفال</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('monthly_closings.*') ? 'active' : '' }}">
                        <a href="{{ route('monthly_closings.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="text-danger fw-bold">إغلاق الشهور المحاسبية</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 9. الحوكمة والشؤون القانونية --}}
            @php
                $isLegalActive = request()->routeIs('legal_registers.*') || request()->routeIs('complaints.*') || request()->routeIs('lawsuits.*') || request()->routeIs('board-members.*') || request()->routeIs('fund-operators.*') || request()->routeIs('management-allowances.*') || request()->routeIs('meeting-minutes.*') || request()->routeIs('compliance.*');
            @endphp
            <li class="has-child {{ $isLegalActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-landmark menu-icon"></i>
                    <span>{{ system_term('nav.section.governance', 'الحوكمة والشؤون القانونية') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isLegalActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('legal_registers.*') ? 'active' : '' }}">
                        <a href="{{ route('legal_registers.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="fw-bold">السجلات القانونية (المادة 23)</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('complaints.*') ? 'active' : '' }}">
                        <a href="{{ route('complaints.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>سجل شكاوى وتظلمات الأعضاء</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('lawsuits.*') ? 'active' : '' }}">
                        <a href="{{ route('lawsuits.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>سجل الدعاوى القضائية والأحكام</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('board-members.*') ? 'active' : '' }}">
                        <a href="{{ route('board-members.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>سجل مجلس الإدارة التاريخي</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('fund-operators.*') ? 'active' : '' }}">
                        <a href="{{ route('fund-operators.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>القائمون على إدارة وتشغيل الصندوق</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('management-allowances.*') ? 'active' : '' }}">
                        <a href="{{ route('management-allowances.index') }}">
                            <span class="emplyee-child-bullet" style="background-color: #f39c12;"></span>
                            <span class="fw-bold" style="color: #f39c12 !important;"><i class="fas fa-hand-holding-usd me-1"></i> {{ system_term('accounting.management_allowances', 'بدلات ومكافآت إدارة الصندوق') }}</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('meeting-minutes.*') ? 'active' : '' }}">
                        <a href="{{ route('meeting-minutes.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>محاضر الاجتماعات والقرارات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('compliance.*') ? 'active' : '' }}">
                        <a href="{{ route('compliance.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="text-primary fw-bold">درع السلامة والرقابة اللائحية</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 10. التقارير والقوائم المالية --}}
            @php
                $isReportsActive = request()->routeIs('reports.*');
            @endphp
            <li class="has-child {{ $isReportsActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-chart-line menu-icon"></i>
                    <span>{{ system_term('nav.section.reports', 'التقارير والمراجعة') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isReportsActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('reports.index') ? 'active' : '' }}">
                        <a href="{{ route('reports.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="fw-bold">مركز التقارير والقوائم المالية</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.trial_balance') ? 'active' : '' }}">
                        <a href="{{ route('reports.trial_balance') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>ميزان المراجعة والأستاذ العام</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.balance_sheet') ? 'active' : '' }}">
                        <a href="{{ route('reports.balance_sheet') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>قائمة المركز المالي والميزانية</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.income_statement') ? 'active' : '' }}">
                        <a href="{{ route('reports.income_statement') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>قائمة الإيرادات والمصروفات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.journal') ? 'active' : '' }}">
                        <a href="{{ route('reports.journal') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>دفتر اليومية العامة المطبوع</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.annual') ? 'active' : '' }}">
                        <a href="{{ route('reports.annual') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>التقرير السنوي الشامل للصندوق</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.treasury') ? 'active' : '' }}">
                        <a href="{{ route('reports.treasury') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>تقرير حركة الخزينة والسيولة</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.subscription_audit') ? 'active' : '' }}">
                        <a href="{{ route('reports.subscription_audit') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>فحص وتدقيق الاشتراكات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.subscription_arrears') ? 'active' : '' }}">
                        <a href="{{ route('reports.subscription_arrears') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>متأخرات وفروق الاشتراكات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.data_gaps') ? 'active' : '' }}">
                        <a href="{{ route('reports.data_gaps') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>فحص وتدقيق فجوات البيانات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('reports.custom_builder') ? 'active' : '' }}">
                        <a href="{{ route('reports.custom_builder') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="text-info fw-bold">صانع التقارير المخصصة</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- 11. إعدادات المنظومة واللائحة --}}
            @php
                $isSettingsActive = request()->routeIs('settings.*') || request()->routeIs('migration.*') || request()->routeIs('organization.*') || request()->routeIs('actuarial_studies.*') || request()->routeIs('audit-logs.*') || request()->routeIs('branding.*') || request()->routeIs('users.*') || request()->routeIs('attachments.*') || request()->routeIs('help.*') || request()->routeIs('about');
            @endphp
            <li class="has-child {{ $isSettingsActive ? 'open' : '' }}">
                <a class="toggle-link">
                    <i class="fas fa-cogs menu-icon"></i>
                    <span>{{ system_term('nav.section.settings', 'إعدادات المنظومة') }}</span>
                    <i class="fas fa-chevron-down menu-chevron"></i>
                </a>
                <ul class="emplyee-child-menu" style="{{ $isSettingsActive ? 'display:block;' : '' }}">
                    <li class="{{ request()->routeIs('settings.index') ? 'active' : '' }}">
                        <a href="{{ route('settings.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="fw-bold">إعدادات الصندوق واللائحة (548)</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('migration.*') ? 'active' : '' }}">
                        <a href="{{ route('migration.index') }}">
                            <span class="emplyee-child-bullet" style="background-color: #28a745;"></span>
                            <span class="fw-bold text-success"><i class="fas fa-boxes-packing me-1"></i> منصة الهجرة التاريخية وتدقيق البيانات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('organization.*') ? 'active' : '' }}">
                        <a href="{{ route('organization.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>الهيكل التنظيمي والجهات والإدارات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('actuarial_studies.*') ? 'active' : '' }}">
                        <a href="{{ route('actuarial_studies.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>الدراسات الاكتوارية وفحص المركز</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                        <a href="{{ route('audit-logs.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="text-danger fw-bold">سجل التدقيق والمراقبة (Audit Logs)</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('settings.signatures.*') ? 'active' : '' }}">
                        <a href="{{ route('settings.signatures.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>إدارة التوقيعات والاعتمادات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <a href="{{ route('users.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>المستخدمين والصلاحيات (RBAC)</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('settings.backups.*') ? 'active' : '' }}">
                        <a href="{{ route('settings.backups.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>النسخ الاحتياطي والأرشيف</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('attachments.*') ? 'active' : '' }}">
                        <a href="{{ route('attachments.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>الأرشيف الإلكتروني والمستندات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('branding.*') ? 'active' : '' }}">
                        <a href="{{ route('branding.index') }}" class="fw-bold" style="color: #1ABB9C !important;">
                            <span class="emplyee-child-bullet" style="background-color: #1ABB9C;"></span>
                            <span>🎨 إدارة الهويات البصرية والسمات</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('ai.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('ai.dashboard') }}" class="fw-bold" style="color: #38bdf8 !important;">
                            <span class="emplyee-child-bullet" style="background-color: #38bdf8;"></span>
                            <span>🤖 المساعد الذكي وتحليل البيانات (AI)</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('help.*') ? 'active' : '' }}">
                        <a href="{{ route('help.index') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span>دليل المساعدة والأسئلة الشائعة</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('about') ? 'active' : '' }}">
                        <a href="{{ route('about') }}">
                            <span class="emplyee-child-bullet"></span>
                            <span class="fw-bold text-primary">عن النظام (About)</span>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>

    <!-- الشريط السفلي السريع -->
    <div class="emplyee-sidebar-footer">
        <a href="{{ route('branding.index') }}" class="footer-palette" title="الهويات البصرية والسمات">
            <i class="fas fa-palette"></i>
        </a>
        <a href="{{ route('settings.index') }}" title="إعدادات اللائحة">
            <i class="fas fa-cog"></i>
        </a>
        <a href="{{ route('about') }}" title="عن النظام (About)">
            <i class="fas fa-info-circle"></i>
        </a>
        <a href="{{ route('help.index') }}" title="دليل المساعدة">
            <i class="fas fa-question-circle"></i>
        </a>
        <a href="{{ route('dashboard') }}" title="الرئيسية">
            <i class="fas fa-home"></i>
        </a>
    </div>
</aside>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // تشغيل كلاسيك أكورديون بدون أي مكتبات خارجية وبدون أي تداخل في العناصر
    var toggleLinks = document.querySelectorAll('.emplyee-side-menu > li.has-child > a.toggle-link');
    
    toggleLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var parentLi = this.closest('li');
            var subMenu = parentLi.querySelector('.emplyee-child-menu');
            if (!subMenu) return;

            var isOpen = parentLi.classList.contains('open');

            if (isOpen) {
                // إغلاق القائمة
                subMenu.style.display = 'none';
                parentLi.classList.remove('open');
            } else {
                // إغلاق بقية القوائم المفتوحة لمنع أي ازدحام
                document.querySelectorAll('.emplyee-side-menu > li.has-child.open').forEach(function(openLi) {
                    if (openLi !== parentLi) {
                        openLi.classList.remove('open');
                        var openSub = openLi.querySelector('.emplyee-child-menu');
                        if (openSub) openSub.style.display = 'none';
                    }
                });

                // فتح القائمة المختارة
                subMenu.style.display = 'block';
                parentLi.classList.add('open');
            }
        });
    });
});
</script>

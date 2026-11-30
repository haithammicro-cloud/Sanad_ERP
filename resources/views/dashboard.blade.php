@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">

    <!-- الترويسة وزر التقرير الشامل -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-0">
                <i class="fas fa-tachometer-alt text-primary me-2"></i>لوحة القيادة والمؤشرات المالية
            </h4>
            <small class="text-muted">الرصد اللحظي للسيولة النقدية، محافظ القروض، وحركة الاشتراكات لعام {{ $currentYear }}</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('reports.general_ledger') }}" class="btn btn-sm btn-outline-dark fw-bold px-3">
                <i class="fas fa-print me-1"></i> تقرير الموقف المالي
            </a>
            <span class="badge bg-light text-dark border px-3 py-2 fs-6">
                <i class="far fa-calendar-alt text-primary me-1"></i> {{ date('l, d F Y') }}
            </span>
        </div>
    </div>

    <!-- درع السلامة الرقابية والحدود اللائحية اللحظية (Bylaw Compliance Guard) -->
    @if(isset($complianceMetrics))
    <div class="card border-0 shadow-sm rounded-3 mb-3 p-3 bg-white border-start border-4 border-primary">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                    <span class="fs-5">🛡️</span> درع السلامة الرقابية والحدود اللائحية اللحظية
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">رقابة حية</span>
                </h6>
                <small class="text-muted" style="font-size: 0.75rem;">مراقبة سقف القروض (25%)، المصروفات الإدارية (3%)، والعهدة النقدية طبقاً للائحة</small>
            </div>
            <div>
                <a href="{{ route('compliance.index') }}" class="btn btn-sm btn-outline-primary fw-bold py-1 px-3" style="font-size: 0.8rem;">
                    لوحة الرقابة الشاملة والإنذارات ←
                </a>
            </div>
        </div>

        <div class="row g-2">
            <!-- سقف القروض -->
            <div class="col-md-3">
                <div class="p-2 border rounded-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-dark" style="font-size: 0.78rem;">سقف القروض (م 17/12)</small>
                        <span class="badge {{ $complianceMetrics['loans_ceiling']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}">
                            {{ $complianceMetrics['loans_ceiling']['ratio'] }}% / 25%
                        </span>
                    </div>
                    <div class="progress" style="height: 5px;">
                        <div class="progress-bar {{ $complianceMetrics['loans_ceiling']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}" 
                             style="width: {{ min(100, ($complianceMetrics['loans_ceiling']['ratio'] / 25) * 100) }}%;"></div>
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.7rem;">
                        المتاح للإقراض: <strong>{{ number_format($complianceMetrics['loans_ceiling']['available_margin'], 2) }} ج</strong>
                    </div>
                </div>
            </div>

            <!-- سقف المصروفات الإدارية -->
            <div class="col-md-3">
                <div class="p-2 border rounded-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-dark" style="font-size: 0.78rem;">المصروفات الإدارية (م 21)</small>
                        <span class="badge {{ $complianceMetrics['admin_expenses']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}">
                            {{ $complianceMetrics['admin_expenses']['ratio'] }}% / 3%
                        </span>
                    </div>
                    <div class="progress" style="height: 5px;">
                        <div class="progress-bar {{ $complianceMetrics['admin_expenses']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}" 
                             style="width: {{ min(100, ($complianceMetrics['admin_expenses']['ratio'] / 3) * 100) }}%;"></div>
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.7rem;">
                        المصروف الفعلي: <strong>{{ number_format($complianceMetrics['admin_expenses']['current_value'], 2) }} ج</strong>
                    </div>
                </div>
            </div>

            <!-- سقف العهدة النقدية -->
            <div class="col-md-3">
                <div class="p-2 border rounded-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-dark" style="font-size: 0.78rem;">العهدة النقدية (م 18)</small>
                        <span class="badge {{ $complianceMetrics['petty_cash']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}">
                            {{ number_format($complianceMetrics['petty_cash']['current_value'], 2) }} ج
                        </span>
                    </div>
                    <div class="progress" style="height: 5px;">
                        <div class="progress-bar {{ $complianceMetrics['petty_cash']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}" 
                             style="width: {{ min(100, ($complianceMetrics['petty_cash']['current_value'] / 500) * 100) }}%;"></div>
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.7rem;">
                        السقف: <strong>500 ج.م</strong> (ما زاد يصرف بشيك)
                    </div>
                </div>
            </div>

            <!-- مؤشر استقرار السيولة -->
            <div class="col-md-3">
                <div class="p-2 border rounded-2 bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-bold text-dark" style="font-size: 0.78rem;">استقرار السيولة (م 12 م 3)</small>
                        <span class="badge {{ $complianceMetrics['liquidity_exit']['status'] == 'safe' ? 'bg-success' : 'bg-warning text-dark' }}">
                            {{ $complianceMetrics['liquidity_exit']['ratio'] }}% / 20%
                        </span>
                    </div>
                    <div class="progress" style="height: 5px;">
                        <div class="progress-bar {{ $complianceMetrics['liquidity_exit']['status'] == 'safe' ? 'bg-success' : 'bg-warning' }}" 
                             style="width: {{ min(100, ($complianceMetrics['liquidity_exit']['ratio'] / 20) * 100) }}%;"></div>
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.7rem;">
                        المزايا: <strong>{{ number_format($complianceMetrics['liquidity_exit']['current_value'], 2) }} ج</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- التنبيهات والمهام العاجلة -->
    @if(isset($regulatoryAlerts) && $regulatoryAlerts['pending_count'] > 0)
    <div class="alert alert-{{ $regulatoryAlerts['urgency'] === 'danger' ? 'danger' : ($regulatoryAlerts['urgency'] === 'warning' ? 'warning' : 'info') }} border-2 shadow-sm mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="fas fa-tasks me-1"></i>
            <strong>التقارير والإجراءات الرقابية لشهر ({{ str_pad($regulatoryAlerts['month'], 2, '0', STR_PAD_LEFT) }} / {{ $regulatoryAlerts['year'] }}):</strong>
            متبقي <strong>{{ $regulatoryAlerts['pending_count'] }}</strong> من {{ $regulatoryAlerts['total_tasks'] }} إجراء واجب إنهاؤه وتسليمه للجهات قبل تاريخ
            <span class="font-monospace fw-bold">{{ $regulatoryAlerts['due_date'] }}</span>
            @if($regulatoryAlerts['overdue_count'] > 0)
                <span class="badge bg-danger ms-1">متأخر ({{ $regulatoryAlerts['overdue_count'] }})</span>
            @elseif($regulatoryAlerts['days_remaining'] >= 0)
                <span class="badge bg-dark ms-1">متبقي {{ $regulatoryAlerts['days_remaining'] }} يوم</span>
            @endif
        </div>
        <a href="{{ route('regulatory.operations.index', ['year' => $regulatoryAlerts['year'], 'month' => $regulatoryAlerts['month']]) }}" class="btn btn-sm btn-dark fw-bold px-3">
            فتح ومتابعة الإجراءات ←
        </a>
    </div>
    @endif

    @if($openBankStatementsCount > 0 || $overdueInstallmentsCount > 0 || $retirementEligibleMembers->count() > 0)
    <div class="row g-2 mb-3">
        @if($openBankStatementsCount > 0)
        <div class="col-md-4">
            <div class="alert alert-warning py-2 px-3 mb-0 d-flex justify-content-between align-items-center border-0 shadow-sm h-100">
                <div>
                    <i class="fas fa-exclamation-circle text-danger fs-5 me-1"></i>
                    <strong>تسوية البنوك:</strong> يوجد (<strong>{{ $openBankStatementsCount }}</strong>) كشف مفتوح.
                </div>
                <a href="{{ route('bank_reconciliations.index') }}" class="btn btn-sm btn-dark fw-bold px-2 py-1">معالجة</a>
            </div>
        </div>
        @endif

        @if($overdueInstallmentsCount > 0)
        <div class="col-md-4">
            <div class="alert alert-danger py-2 px-3 mb-0 d-flex justify-content-between align-items-center border-0 shadow-sm h-100">
                <div>
                    <i class="fas fa-clock text-danger fs-5 me-1"></i>
                    <strong>أقساط متأخرة:</strong> (<strong>{{ $overdueInstallmentsCount }}</strong>) قسط بقيمة {{ number_format($overdueInstallmentsAmount, 2) }}.
                </div>
                <a href="{{ route('loans.index') }}" class="btn btn-sm btn-outline-danger fw-bold px-2 py-1">متابعة</a>
            </div>
        </div>
        @endif

        @if($retirementEligibleMembers->count() > 0)
        <div class="col-md-4">
            <div class="alert alert-info py-2 px-3 mb-0 d-flex justify-content-between align-items-center border-0 shadow-sm h-100">
                <div>
                    <i class="fas fa-user-clock text-primary fs-5 me-1"></i>
                    <strong>استحقاق معاش:</strong> (<strong>{{ $retirementEligibleMembers->count() }}</strong>) أعضاء بلغوا سن المعاش.
                </div>
                <a href="{{ route('benefits.calculate') }}" class="btn btn-sm btn-primary fw-bold px-2 py-1">تصفية الميزة</a>
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- البطاقات الإحصائية الأربع -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-primary border-4 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-bold d-block">إجمالي الأعضاء المسجلين</small>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($membersCount) }}</h3>
                        <a href="{{ route('members.index') }}" class="text-decoration-none small text-primary fw-bold mt-2 d-inline-block">سجل الأعضاء ←</a>
                    </div>
                    <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle">
                        <i class="fas fa-users fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-success border-4 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-bold d-block">رصيد النقدية والبنوك الدفتري</small>
                        <h4 class="fw-bold text-success mb-0 mt-1">{{ number_format($cashAndBankBalance, 2) }} <span class="fs-6 fw-normal">ج.م</span></h4>
                        <a href="{{ route('reports.general_ledger') }}" class="text-decoration-none small text-success fw-bold mt-2 d-inline-block">دفتر الأستاذ ←</a>
                    </div>
                    <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                        <i class="fas fa-university fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-info border-4 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-bold d-block">القروض النشطة ({{ $activeLoansCount }} قرض)</small>
                        <h4 class="fw-bold text-primary mb-0 mt-1">{{ number_format($activeLoansAmount, 2) }} <span class="fs-6 fw-normal">ج.م</span></h4>
                        <a href="{{ route('loans.index') }}" class="text-decoration-none small text-info fw-bold mt-2 d-inline-block">جدول الأقساط ←</a>
                    </div>
                    <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle">
                        <i class="fas fa-hand-holding-usd fs-3"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-warning border-4 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-bold d-block">إجمالي الاشتراكات المسددة</small>
                        <h4 class="fw-bold text-dark mb-0 mt-1">{{ number_format($totalSubscriptions, 2) }} <span class="fs-6 fw-normal">ج.م</span></h4>
                        <a href="{{ route('subscriptions.index') }}" class="text-decoration-none small text-warning text-dark fw-bold mt-2 d-inline-block">كشف الاشتراكات ←</a>
                    </div>
                    <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle">
                        <i class="fas fa-coins fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- الرسوم البيانية -->
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center border-bottom">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-line text-primary me-2"></i>التدفقات النقدية الشهرية (الإيرادات مقابل المصروفات) لعام {{ $currentYear }}</h6>
                    <span class="badge bg-light text-muted border">شهرياً (ج.م)</span>
                </div>
                <div class="card-body p-3">
                    <canvas id="cashFlowChart" style="min-height: 260px; max-height: 300px; width: 100%;"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center border-bottom">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-pie text-success me-2"></i>توزيع السيولة لدى البنوك</h6>
                    <span class="badge bg-light text-muted border">الأرصدة اللحظية</span>
                </div>
                <div class="card-body p-3 d-flex flex-column justify-content-center align-items-center">
                    @if(count($bankLabels) > 0 && array_sum($bankBalances) > 0)
                        <canvas id="bankLiquidityChart" style="max-height: 240px; width: 100%;"></canvas>
                    @else
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-wallet fs-1 mb-2"></i>
                            <p class="small mb-0">لم تسجل حركات بعد لاحتساب نسب البنوك.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- قسم المهام العاجلة وأحدث العمليات المسجلة -->
    <div class="row g-3 mb-4">
        <!-- الأعضاء المستحقين للمزايا (بلوغ سن المعاش) -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-user-shield text-warning me-1"></i> مهام عاجلة: أعضاء بلغوا سن التقاعد القانوني</span>
                    <span class="badge bg-warning text-dark">{{ $retirementEligibleMembers->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped table-hover table-sm mb-0 text-center align-middle" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>كود</th>
                                <th class="text-end pe-3">اسم العضو</th>
                                <th>تاريخ الميلاد</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($retirementEligibleMembers as $member)
                            <tr>
                                <td class="fw-bold">{{ $member->employee_id ?? '---' }}</td>
                                <td class="text-end pe-3 fw-bold text-primary">{{ $member->name }}</td>
                                <td class="font-monospace">{{ $member->birth_date ?? 'غير محدد' }}</td>
                                <td>
                                    <a href="{{ route('benefits.calculate') }}" class="btn btn-sm btn-outline-success py-0 px-2 fw-bold" style="font-size: 0.75rem;">
                                        تصفية ومستحقات
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-3 text-muted">لا توجد حالات استحقاق معاش معلقة حالياً.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- أحدث العمليات والقروض المسجلة -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-history text-info me-1"></i> سجل أحدث القروض المطلوبة</span>
                    <a href="{{ route('loans.index') }}" class="text-white small text-decoration-underline">عرض الكل</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped table-hover table-sm mb-0 text-center align-middle" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-end pe-3">اسم العضو</th>
                                <th>المبلغ</th>
                                <th>التاريخ</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentLoans as $loan)
                            <tr>
                                <td class="text-end pe-3 fw-bold text-dark">{{ $loan->member->name ?? '---' }}</td>
                                <td class="font-monospace text-danger fw-bold">{{ number_format($loan->requested_loan_amount, 2) }}</td>
                                <td class="font-monospace">{{ $loan->loan_date }}</td>
                                <td>
                                    <span class="badge rounded-pill {{ $loan->disbursement_status_badge_class }} px-2 py-1">{{ $loan->disbursement_status_name }}</span>
                                </td>
                            </tr>
                            @empty
                                <x-empty-state colspan="4" title="لا توجد قروض مسجلة حديثاً" message="لم يتم تسجيل أي طلبات قروض جديدة في الفترة الأخيرة." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- بوابات العمليات السريعة -->
    <div class="card shadow-sm border-0 mb-3 bg-white">
        <div class="card-header bg-dark text-white fw-bold py-2 px-3 small d-flex justify-content-between align-items-center">
            <span><i class="fas fa-bolt text-warning me-1"></i> بوابات الإجراءات والعمليات السريعة</span>
            <span class="badge bg-secondary" style="font-size: 0.72rem;">وصول فوري</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-2 text-center mb-3">
                <div class="col-md-3">
                    <a href="{{ route('members.create') }}" class="btn btn-outline-primary w-100 fw-bold py-2">
                        <i class="fas fa-user-plus me-1"></i> تسجيل عضو جديد
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('loans.create') }}" class="btn btn-outline-success w-100 fw-bold py-2">
                        <i class="fas fa-hand-holding-usd me-1"></i> إصدار قرض جديد
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('salaries.batch') }}" class="btn btn-outline-secondary w-100 fw-bold py-2">
                        <i class="fas fa-file-excel me-1"></i> تحديث جماعي للأجور
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('benefits.calculate') }}" class="btn btn-outline-danger w-100 fw-bold py-2">
                        <i class="fas fa-calculator me-1"></i> احتساب وتصفية ميزة
                    </a>
                </div>
            </div>

            <!-- صف الحوكمة والسجلات التاريخية -->
            <div class="p-2 border rounded-3 bg-light-subtle">
                <div class="text-muted small fw-bold mb-2 text-end"><i class="fas fa-landmark text-primary me-1"></i> السجلات التاريخية والحوكمة المؤسسية:</div>
                <div class="row g-2 text-center">
                    <div class="col-md-3">
                        <a href="{{ route('board-members.index') }}" class="btn btn-light border text-primary w-100 fw-bold py-2 shadow-sm">
                            👔 مجلس الإدارة (السجل التاريخي)
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ route('fund-operators.index') }}" class="btn btn-light border text-success w-100 fw-bold py-2 shadow-sm">
                            💼 القائمون على إدارة الصندوق
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ route('meeting-minutes.index') }}" class="btn btn-light border text-dark w-100 fw-bold py-2 shadow-sm">
                            📜 محاضر المجلس والجمعية
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="{{ route('legal_registers.index') }}" class="btn btn-light border text-secondary w-100 fw-bold py-2 shadow-sm">
                            ⚖️ السجلات القانونية (10)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. رسم بياني التدفقات النقدية (Bar Chart)
    const ctxFlow = document.getElementById('cashFlowChart');
    if (ctxFlow) {
        new Chart(ctxFlow, {
            type: 'bar',
            data: {
                labels: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
                datasets: [
                    {
                        label: 'الإيرادات والاشتراكات (ج.م)',
                        data: {!! json_encode(array_values($monthlyRevenue)) !!},
                        backgroundColor: 'rgba(25, 135, 84, 0.7)',
                        borderColor: '#198754',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'المصروفات والمزايا (ج.م)',
                        data: {!! json_encode(array_values($monthlyExpenses)) !!},
                        backgroundColor: 'rgba(220, 53, 69, 0.7)',
                        borderColor: '#dc3545',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', rtl: true, labels: { font: { family: 'Tajawal' } } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { font: { family: 'Tajawal' } } },
                    x: { ticks: { font: { family: 'Tajawal' } } }
                }
            }
        });
    }

    // 2. رسم بياني توزيع السيولة بالبنوك (Doughnut Chart)
    const ctxBank = document.getElementById('bankLiquidityChart');
    if (ctxBank) {
        new Chart(ctxBank, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($bankLabels) !!},
                datasets: [{
                    data: {!! json_encode($bankBalances) !!},
                    backgroundColor: [
                        '#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#6f42c1', '#fd7e14'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', rtl: true, labels: { font: { family: 'Tajawal' } } }
                }
            }
        });
    }
});
</script>
@endsection
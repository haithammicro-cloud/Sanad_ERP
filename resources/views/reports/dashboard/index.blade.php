@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">

    <!-- شريط المسار والعودة وزر التحديث -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">مركز التقارير</a></li>
                <li class="breadcrumb-item active" aria-current="page">لوحة المؤشرات التنفيذية</li>
            </ol>
        </nav>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small">
                <i class="far fa-clock me-1"></i> آخر تحديث: <strong>{{ $cached_at }}</strong>
            </span>
            <a href="{{ route('reports.dashboard', ['refresh' => 1]) }}" class="btn btn-outline-primary btn-sm fw-bold">
                <i class="fas fa-sync-alt me-1"></i> تحديث فوري
            </a>
            <!-- نموذج تصدير اللوحة PDF مع الرسوم البيانية -->
            <form id="exportPdfForm" action="{{ route('reports.dashboard.pdf') }}" method="POST" target="_blank" class="d-inline">
                @csrf
                <input type="hidden" name="img_monthly" id="img_monthly">
                <input type="hidden" name="img_members" id="img_members">
                <input type="hidden" name="img_assets" id="img_assets">
                <input type="hidden" name="img_loans" id="img_loans">
                <button type="submit" class="btn btn-danger btn-sm fw-bold shadow-sm">
                    <i class="fas fa-file-pdf me-1"></i> تصدير اللوحة PDF
                </button>
            </form>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-right me-1"></i> فهرس التقارير
            </a>
        </div>
    </div>

    <!-- ترويسة اللوحة -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h3 class="fw-bold mb-1 text-dark" style="color: #1A5276 !important;">
                    <i class="fas fa-tachometer-alt me-2 text-primary"></i> لوحة المؤشرات التنفيذية والرقابية
                </h3>
                <p class="text-muted mb-0 small">
                    المؤشرات المالية والاكتوارية وحركة العضوية والسيولة النقدية لصندوق التأمين الخاص (قرار وزير الاقتصاد 548 لسنة 1994)
                </p>
            </div>
            <div>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6">
                    <i class="fas fa-shield-alt me-1"></i> بيانات مطابقة للدفاتر المحاسبية
                </span>
            </div>
        </div>
    </div>

    <!-- بطاقات المؤشرات الرئيسية (KPIs) -->
    <div class="row g-3 mb-4">
        @foreach($kpis as $key => $kpi)
            @if(!empty($kpi['available']))
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <div class="card border-0 shadow-sm h-100 position-relative overflow-hidden">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small fw-bold">{{ $kpi['title'] }}</span>
                                <div class="rounded-circle bg-{{ $kpi['color'] }}-subtle text-{{ $kpi['color'] }} p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                    <i class="{{ $kpi['icon'] }} fs-5"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-baseline gap-1">
                                <h4 class="fw-bold mb-0 font-monospace text-dark">{{ $kpi['value'] }}</h4>
                                <small class="text-muted">{{ $kpi['unit'] }}</small>
                            </div>
                        </div>
                        <div class="bg-{{ $kpi['color'] }}" style="height: 4px; width: 100%;"></div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <!-- الرسوم البيانية -->
    <div class="row g-4 mb-4">
        <!-- الرسم 1: اتجاه التحصيل الشهري -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-chart-column text-primary me-2"></i> اتجاه تحصيل الاشتراكات الشهرية للسنة الحالية
                    </h6>
                    <span class="badge bg-light text-muted border font-monospace">12 شهراً</span>
                </div>
                <div class="card-body p-3">
                    <div style="height: 320px;">
                        <canvas id="monthlyCollectionChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- الرسم 2: توزيع الأعضاء حسب الحالة -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-chart-pie text-info me-2"></i> المشتركون حسب الحالة
                    </h6>
                </div>
                <div class="card-body p-3 d-flex align-items-center justify-content-center">
                    <div style="height: 280px; width: 100%;">
                        <canvas id="membersStatusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- الرسم 3: توزيع الأصول والمحفظة الاستثمارية -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-coins text-warning me-2"></i> هيكل وتوزيع الأصول الاستثمارية
                    </h6>
                    <a href="{{ route('reports.show', 'investments.asset_allocation') }}" class="btn btn-link btn-sm text-decoration-none p-0">
                        التقرير التفصيلي <i class="fas fa-chevron-left small ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3 d-flex align-items-center justify-content-center">
                    <div style="height: 280px; width: 100%;">
                        <canvas id="assetAllocationChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- الرسم 4: القروض والسلف حسب الموقف والنوع -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-hand-holding-dollar text-success me-2"></i> أرصدة السلف والقروض القائمة حسب الحالة
                    </h6>
                    <a href="{{ route('reports.show', 'loans.balances') }}" class="btn btn-link btn-sm text-decoration-none p-0">
                        التقرير التفصيلي <i class="fas fa-chevron-left small ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    <div style="height: 280px;">
                        <canvas id="loansStatusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- تضمين مكتبة Chart.js المحلية (Air-Gapped 100% بدون أي روابط خارجية) -->
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const brandPalette = @json($brandPalette);
        const chartsData = @json($charts);

        // ضبط الخط العربي والتوجيه RTL لكافة الرسوم البيانية
        Chart.defaults.font.family = "'Cairo', 'Segoe UI', Tahoma, sans-serif";
        Chart.defaults.plugins.legend.rtl = true;
        Chart.defaults.plugins.legend.textDirection = 'rtl';
        Chart.defaults.plugins.tooltip.rtl = true;
        Chart.defaults.plugins.tooltip.textDirection = 'rtl';

        // 1. اتجاه التحصيل الشهري
        const ctxMonthly = document.getElementById('monthlyCollectionChart').getContext('2d');
        window.chartMonthly = new Chart(ctxMonthly, {
            type: 'bar',
            data: {
                labels: chartsData.monthly_collection.labels,
                datasets: [{
                    label: 'إجمالي التحصيل الشهري (ج.م)',
                    data: chartsData.monthly_collection.values,
                    backgroundColor: brandPalette.primary,
                    borderRadius: 6,
                    maxBarThickness: 36,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) { return Number(value).toLocaleString('ar-EG'); }
                        }
                    }
                }
            }
        });

        // 2. توزيع الأعضاء
        const ctxMembers = document.getElementById('membersStatusChart').getContext('2d');
        window.chartMembers = new Chart(ctxMembers, {
            type: 'doughnut',
            data: {
                labels: chartsData.members_status.labels,
                datasets: [{
                    data: chartsData.members_status.values,
                    backgroundColor: brandPalette.chartBg,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        // 3. توزيع الأصول
        const ctxAssets = document.getElementById('assetAllocationChart').getContext('2d');
        window.chartAssets = new Chart(ctxAssets, {
            type: 'doughnut',
            data: {
                labels: chartsData.asset_allocation.labels,
                datasets: [{
                    data: chartsData.asset_allocation.values,
                    backgroundColor: brandPalette.chartBg,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        // 4. القروض حسب الحالة
        const ctxLoans = document.getElementById('loansStatusChart').getContext('2d');
        window.chartLoans = new Chart(ctxLoans, {
            type: 'bar',
            data: {
                labels: chartsData.loans_by_status.labels,
                datasets: [{
                    label: 'الرصيد المتبقي (ج.م)',
                    data: chartsData.loans_by_status.values,
                    backgroundColor: brandPalette.secondary,
                    borderRadius: 6,
                    maxBarThickness: 45,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) { return Number(value).toLocaleString('ar-EG'); }
                        }
                    }
                }
            }
        });

        // التقاط صور الرسوم البيانية بصيغة Base64 عند طلب تصدير PDF
        const pdfForm = document.getElementById('exportPdfForm');
        if (pdfForm) {
            pdfForm.addEventListener('submit', function (e) {
                try {
                    document.getElementById('img_monthly').value = window.chartMonthly.toBase64Image('image/png', 1);
                    document.getElementById('img_members').value = window.chartMembers.toBase64Image('image/png', 1);
                    document.getElementById('img_assets').value = window.chartAssets.toBase64Image('image/png', 1);
                    document.getElementById('img_loans').value = window.chartLoans.toBase64Image('image/png', 1);
                } catch (err) {
                    console.warn('Could not extract canvas base64 image', err);
                }
            });
        }
    });
</script>
@endsection

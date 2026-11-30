@extends('layouts.app')

@section('title', 'كشف الاستقطاعات السنوي للجهات والإدارات - لعام ' . $year)

@push('styles')
<style>
    @media print {
        .no-print, .main-sidebar, .main-header, .btn, .card-header-actions, .filter-card, .footer {
            display: none !important;
        }
        .content-wrapper, .content, .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
        }
        body {
            background-color: #fff !important;
            font-size: 11pt !important;
            color: #000 !important;
        }
        .print-header {
            display: block !important;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .table {
            border-collapse: collapse !important;
            width: 100% !important;
            margin-bottom: 25px !important;
            page-break-inside: avoid;
        }
        .table th, .table td {
            border: 1px solid #000 !important;
            padding: 5px 8px !important;
            font-size: 10pt !important;
        }
        .table th {
            background-color: #f2f2f2 !important;
            color: #000 !important;
        }
        .table tfoot tr {
            background-color: #e6e6e6 !important;
            font-weight: bold !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
            margin-bottom: 20px !important;
            page-break-inside: avoid;
        }
        .card-header {
            background: transparent !important;
            border-bottom: 1px solid #000 !important;
            padding: 5px 0 !important;
        }
        .entity-break {
            page-break-after: auto;
        }
    }
    .print-header {
        display: none;
    }
    .month-col {
        width: 25%;
        font-weight: 600;
    }
    .amount-col {
        width: 25%;
        text-align: end;
        font-family: 'Consolas', 'Courier New', monospace;
    }
    .table-sub-header {
        background-color: #f8fafc;
        border-right: 4px solid #0d6efd;
    }
    .table tfoot td {
        font-weight: 700;
        font-size: 1.05rem;
    }
    .badge-filter {
        font-size: 0.85rem;
        padding: 5px 10px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4" dir="rtl">

    <!-- ترويسة الطباعة الرسمية -->
    <div class="print-header text-center">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="text-start" style="line-height: 1.4;">
                <h5 class="fw-bold mb-0">الهيئة العامة للطرق والكباري</h5>
                <h6 class="text-muted mb-0">صندوق التأمين الخاص للعاملين (قرار 548 لسنة 1994)</h6>
                <small>إدارة الحسابات وشؤون الاشتراكات</small>
            </div>
            <div class="text-center">
                <h4 class="fw-bold text-decoration-underline mb-1">كشف استقطاعات الاشتراكات السنوي للجهات</h4>
                <div class="fw-bold">للعام المالي: {{ $year }}</div>
            </div>
            <div class="text-end" style="line-height: 1.4;">
                <small>تاريخ الطباعة: {{ date('Y-m-d H:i') }}</small><br>
                <small>المستخدم: {{ auth()->user()->name ?? 'مدير النظام' }}</small>
            </div>
        </div>
    </div>

    <!-- الترويسة وأزرار التحكم -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 no-print">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fas fa-calendar-check text-primary me-2"></i>
                كشف الاستقطاعات السنوي للجهات والإدارات
            </h2>
            <p class="text-muted mb-0">
                عرض وتفصيل استقطاعات الاشتراكات الشهرية (الثابتة والمتغيرة والإجمالي) لكل جهة على مدار العام المالي <strong>{{ $year }}</strong>
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('subscriptions.department_batch', ['year' => $year]) }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-building-user me-1"></i> حافظة استقطاعات الإدارات
            </a>
            <a href="{{ route('subscriptions.index', ['year' => $year]) }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-list me-1"></i> السجل الشهري
            </a>
            @if(!empty($entitiesData))
                <a href="{{ route('subscriptions.annual_entity_report.export', array_merge(request()->all(), ['year' => $year])) }}" class="btn btn-success fw-bold shadow-sm">
                    <i class="fas fa-file-excel me-1"></i> تصدير إلى Excel
                </a>
                <button onclick="window.print()" class="btn btn-dark fw-bold shadow-sm">
                    <i class="fas fa-print me-1"></i> طباعة الكشف
                </button>
            @endif
        </div>
    </div>

    <!-- بطاقة التصفية والفلترة -->
    <div class="card shadow-sm border-0 mb-4 filter-card no-print">
        <div class="card-header bg-light border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-secondary">
                <i class="fas fa-filter me-2 text-primary"></i> معايير العرض والتصفية
            </h6>
            <div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllEntitiesBtn">
                    <i class="fas fa-check-double me-1"></i> تحديد كل الجهات
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllEntitiesBtn">
                    <i class="fas fa-times me-1"></i> إلغاء التحديد
                </button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('subscriptions.annual_entity_report') }}" id="filterForm">
                <input type="hidden" name="submitted" value="1">
                <input type="hidden" name="view_all" id="viewAllInput" value="{{ $isViewAll ? '1' : '0' }}">

                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">العام المالي:</label>
                        <select name="year" class="form-select fw-bold">
                            @foreach($availableYears as $y)
                                <option value="{{ $y }}" {{ (int)$year === (int)$y ? 'selected' : '' }}>
                                    العام المالي {{ $y }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">حالة التوريد والسداد:</label>
                        <select name="status" class="form-select">
                            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>كافة الاشتراكات (المسدد والمعلق)</option>
                            <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>المسددة فقط</option>
                            <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>غير المسددة (المعلقة) فقط</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">الجهة / الجهات المحددة:</label>
                        <select name="entity_ids[]" id="entity_ids_select" class="form-select select2" multiple data-placeholder="اختر جهة أو أكثر (أو اضغط 'عرض كافة الجهات')">
                            @foreach($allEntities as $ent)
                                <option value="{{ $ent->id }}" {{ in_array($ent->id, $selectedEntityIds) ? 'selected' : '' }}>
                                    {{ $ent->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 d-flex flex-column gap-1">
                        <button type="submit" class="btn btn-primary fw-bold w-100" onclick="document.getElementById('viewAllInput').value='0';">
                            <i class="fas fa-search me-1"></i> عرض الكشف
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-bold w-100" onclick="document.getElementById('viewAllInput').value='1'; document.getElementById('filterForm').submit();">
                            <i class="fas fa-layer-group me-1"></i> عرض كافة الجهات
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(!$hasSubmitted)
        <!-- بطاقة توجيهية عند فتح الشاشة أول مرة قبل طلب العرض -->
        <div class="card shadow-sm border-0 text-center py-5 no-print">
            <div class="card-body">
                <div class="mb-3">
                    <span class="badge bg-primary-subtle text-primary p-3 rounded-circle">
                        <i class="fas fa-building fa-3x"></i>
                    </span>
                </div>
                <h4 class="fw-bold text-dark mb-2">استعراض كشف استقطاعات الجهات للعام المالي {{ $year }}</h4>
                <p class="text-muted mb-4 fs-6">
                    يرجى تحديد الجهة أو الجهات المطلوبة من القائمة أعلاه ثم النقر على <strong>«عرض الكشف»</strong>،<br>
                    أو الضغط على <strong>«عرض كافة الجهات»</strong> لاستعراض جميع الجهات المسجلة.
                </p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-primary fw-bold" onclick="document.getElementById('viewAllInput').value='1'; document.getElementById('filterForm').submit();">
                        <i class="fas fa-layer-group me-1"></i> استعراض كافة الجهات دفعة واحدة
                    </button>
                </div>
            </div>
        </div>
    @elseif(empty($entitiesData))
        @if(empty($selectedEntityIds) && !$isViewAll)
            <div class="alert alert-warning shadow-sm border-0 d-flex align-items-center mb-4 no-print">
                <i class="fas fa-exclamation-circle fa-2x me-3"></i>
                <div>
                    <h6 class="fw-bold mb-1">لم يتم تحديد أي جهة</h6>
                    <div>يرجى اختيار جهة واحدة على الأقل من القائمة أعلاه ثم النقر على «عرض الكشف»، أو اختيار «عرض كافة الجهات».</div>
                </div>
            </div>
        @else
            <div class="card shadow-sm border-0 text-center py-5">
                <div class="card-body">
                    <i class="fas fa-folder-open text-muted fa-3x mb-3"></i>
                    <h5 class="fw-bold text-muted">لا توجد بيانات استقطاعات مسجلة للجهات المختارة للعام المالي {{ $year }}</h5>
                    <p class="text-muted mb-0">يرجى تعديل خيارات التصفية أو اختيار عام مالي آخر.</p>
                </div>
            </div>
        @endif
    @else
        <!-- بطاقات الملخص الإجمالي للعام المالي (تظهر فقط عند العرض) -->
        <div class="row g-3 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="card shadow-sm border-0 border-start border-primary border-4 h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small fw-bold mb-1">إجمالي استقطاعات العام المالي {{ $year }}</div>
                        <h3 class="fw-bold text-primary mb-0 font-monospace">
                            {{ number_format($combinedGrandTotal['total'], 2) }} <small class="fs-6 text-muted">ج.م</small>
                        </h3>
                        <div class="small text-muted mt-2">
                            <i class="fas fa-building me-1"></i> عدد الجهات المعروضة: <strong>{{ count($entitiesData) }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card shadow-sm border-0 border-start border-info border-4 h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small fw-bold mb-1">إجمالي بنود الاشتراكات الثابتة</div>
                        <h3 class="fw-bold text-info mb-0 font-monospace">
                            {{ number_format($combinedGrandTotal['fixed'], 2) }} <small class="fs-6 text-muted">ج.م</small>
                        </h3>
                        <div class="small text-muted mt-2">
                            <i class="fas fa-coins me-1"></i> (الأساسي، أول مرة، إجازة، سنوات سابقة)
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card shadow-sm border-0 border-start border-warning border-4 h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small fw-bold mb-1">إجمالي بنود الاشتراكات المتغيرة</div>
                        <h3 class="fw-bold text-warning mb-0 font-monospace">
                            {{ number_format($combinedGrandTotal['variable'], 2) }} <small class="fs-6 text-muted">ج.م</small>
                        </h3>
                        <div class="small text-muted mt-2">
                            <i class="fas fa-chart-line me-1"></i> (المتغير، الحوافز، الدفعة، السهر، المكافآت)
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="card shadow-sm border-0 border-start border-success border-4 h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small fw-bold mb-1">حالة التقرير الحالية</div>
                        <div class="fw-bold fs-5 mb-0 text-success">
                            @if($status === 'paid')
                                <span class="badge bg-success-subtle text-success border border-success">المسدد فعلياً</span>
                            @elseif($status === 'unpaid')
                                <span class="badge bg-danger-subtle text-danger border border-danger">المعلق غير المسدد</span>
                            @else
                                <span class="badge bg-primary-subtle text-primary border border-primary">شامل كافة الحالات</span>
                            @endif
                        </div>
                        <div class="small text-muted mt-2">
                            <i class="fas fa-layer-group me-1"></i> استقطاعات 12 شهراً كاملة
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- إذا كان المعروض أكثر من جهة واحدة، نعرض جدول الإجمالي المجمع لكافة الجهات أولاً --}}
        @if(count($entitiesData) > 1)
            <div class="card shadow-sm border-0 mb-4 border-top border-primary border-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center">
                        <span class="badge bg-primary rounded-pill p-2 me-2">
                            <i class="fas fa-chart-pie fa-lg"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold mb-0 text-primary">الإجمالي المجمع لكافة الجهات المعروضة</h5>
                            <small class="text-muted">مجموع استقطاعات ({{ count($entitiesData) }}) جهة خلال العام المالي {{ $year }}</small>
                        </div>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark border px-3 py-2 fw-bold">
                            إجمالي استقطاعات العام: {{ number_format($combinedGrandTotal['total'], 2) }} ج.م
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover align-middle mb-0 text-center">
                            <thead class="table-primary">
                                <tr>
                                    <th class="month-col py-3 text-start ps-4">الشهور لعام {{ $year }}</th>
                                    <th class="amount-col py-3">قيمة بنود الاشتراكات الثابتة</th>
                                    <th class="amount-col py-3">قيمة بنود الاشتراكات المتغيرة</th>
                                    <th class="amount-col py-3">إجمالي الاشتراكات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($monthNames as $mNum => $mLabel)
                                    @php
                                        $row = $combinedMonths[$mNum];
                                    @endphp
                                    <tr>
                                        <td class="text-start ps-4 fw-bold">
                                            <i class="far fa-calendar-alt text-primary me-2"></i>
                                            {{ $mLabel }}
                                        </td>
                                        <td class="amount-col text-end pe-4 text-info fw-bold">
                                            {{ number_format($row['fixed'], 2) }}
                                        </td>
                                        <td class="amount-col text-end pe-4 text-warning fw-bold">
                                            {{ number_format($row['variable'], 2) }}
                                        </td>
                                        <td class="amount-col text-end pe-4 text-primary fw-bold">
                                            {{ number_format($row['total'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-dark">
                                <tr>
                                    <td class="text-start ps-4 py-3 fw-bold">إجمالي العام المالي {{ $year }}</td>
                                    <td class="amount-col text-end pe-4 py-3 text-info fw-bold font-monospace">
                                        {{ number_format($combinedGrandTotal['fixed'], 2) }}
                                    </td>
                                    <td class="amount-col text-end pe-4 py-3 text-warning fw-bold font-monospace">
                                        {{ number_format($combinedGrandTotal['variable'], 2) }}
                                    </td>
                                    <td class="amount-col text-end pe-4 py-3 text-white fw-bold font-monospace fs-5">
                                        {{ number_format($combinedGrandTotal['total'], 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- تفصيل الجداول الفردية لكل جهة --}}
        @foreach($entitiesData as $ent)
            <div class="card shadow-sm border-0 mb-4 entity-break border-top border-secondary border-2">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center">
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill p-2 me-2 border">
                            <i class="fas fa-building fa-lg"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">
                                الجهة: <span class="text-primary">{{ $ent['name'] }}</span>
                            </h5>
                            <small class="text-muted">استقطاعات الاشتراكات الشهرية لعام {{ $year }}</small>
                        </div>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge bg-primary-subtle text-primary border px-3 py-2 fw-bold">
                            إجمالي الجهة للعام: {{ number_format($ent['totals']['total'], 2) }} ج.م
                        </span>
                        <a href="{{ route('subscriptions.department_batch', ['year' => $year, 'entity_ids' => [$ent['id']]]) }}" class="btn btn-sm btn-outline-secondary no-print" title="فتح في حافظة الاستقطاعات">
                            <i class="fas fa-external-link-alt me-1"></i> فتح الحافظة
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th class="month-col py-3 text-start ps-4">الشهور لعام {{ $year }}</th>
                                    <th class="amount-col py-3">قيمة بنود الاشتراكات الثابتة</th>
                                    <th class="amount-col py-3">قيمة بنود الاشتراكات المتغيرة</th>
                                    <th class="amount-col py-3">إجمالي الاشتراكات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($monthNames as $mNum => $mLabel)
                                    @php
                                        $row = $ent['months'][$mNum];
                                    @endphp
                                    <tr>
                                        <td class="text-start ps-4">
                                            <span class="fw-semibold">{{ $mLabel }}</span>
                                        </td>
                                        <td class="amount-col text-end pe-4 text-info fw-bold">
                                            {{ number_format($row['fixed'], 2) }}
                                        </td>
                                        <td class="amount-col text-end pe-4 text-warning fw-bold">
                                            {{ number_format($row['variable'], 2) }}
                                        </td>
                                        <td class="amount-col text-end pe-4 text-dark fw-bold">
                                            {{ number_format($row['total'], 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-secondary">
                                <tr>
                                    <td class="text-start ps-4 py-3 fw-bold">إجمالي العام ({{ $ent['name'] }})</td>
                                    <td class="amount-col text-end pe-4 py-3 text-info fw-bold font-monospace">
                                        {{ number_format($ent['totals']['fixed'], 2) }}
                                    </td>
                                    <td class="amount-col text-end pe-4 py-3 text-warning fw-bold font-monospace">
                                        {{ number_format($ent['totals']['variable'], 2) }}
                                    </td>
                                    <td class="amount-col text-end pe-4 py-3 text-primary fw-bold font-monospace fs-5">
                                        {{ number_format($ent['totals']['total'], 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    <!-- توقيعات الاعتماد عند الطباعة -->
    <div class="row text-center mt-5 pt-4 d-none d-print-flex" style="page-break-inside: avoid;">
        <div class="col-4">
            <div class="fw-bold mb-5">إعداد وتدقيق الاشتراكات</div>
            <div class="border-top border-dark w-75 mx-auto pt-1 text-muted">الموظف المختص</div>
        </div>
        <div class="col-4">
            <div class="fw-bold mb-5">رئيس قسم الحسابات</div>
            <div class="border-top border-dark w-75 mx-auto pt-1 text-muted">المراجع المالي</div>
        </div>
        <div class="col-4">
            <div class="fw-bold mb-5">مدير عام الصندوق</div>
            <div class="border-top border-dark w-75 mx-auto pt-1 text-muted">يعتمد</div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectAllBtn = document.getElementById('selectAllEntitiesBtn');
        const clearAllBtn = document.getElementById('clearAllEntitiesBtn');
        const entitySelect = document.getElementById('entity_ids_select');

        if (selectAllBtn && entitySelect) {
            selectAllBtn.addEventListener('click', function () {
                for (let i = 0; i < entitySelect.options.length; i++) {
                    entitySelect.options[i].selected = true;
                }
                const viewAllInput = document.getElementById('viewAllInput');
                if (viewAllInput) viewAllInput.value = '0';
                if ($(entitySelect).hasClass('select2-hidden-accessible')) {
                    $(entitySelect).trigger('change');
                }
            });
        }

        if (clearAllBtn && entitySelect) {
            clearAllBtn.addEventListener('click', function () {
                for (let i = 0; i < entitySelect.options.length; i++) {
                    entitySelect.options[i].selected = false;
                }
                const viewAllInput = document.getElementById('viewAllInput');
                if (viewAllInput) viewAllInput.value = '0';
                if ($(entitySelect).hasClass('select2-hidden-accessible')) {
                    $(entitySelect).trigger('change');
                }
            });
        }
    });
</script>
@endpush

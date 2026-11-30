@extends('layouts.app')

@section('content')
@php
    $gapTypeLabels = [
        'all' => 'جميع الأعضاء',
        'any_gap' => 'كل من لديه أي فجوة أو عدم سداد',
        'full_missing' => 'أشهر ساقطة كلياً (بدون ثابت أو متغير)',
        'missing_fixed' => 'أشهر ينقصها الاشتراك الثابت',
        'missing_variable' => 'أشهر ينقصها الاشتراك المتغير',
        'partial_only' => 'فجوات جزئية (ثابت فقط أو متغير فقط)',
        'unpaid' => 'بنود مسجلة غير مسددة',
    ];
    $sortLabels = [
        'missing_desc' => 'الأكثر فجوات أولاً',
        'join_date_asc' => 'تاريخ الانضمام (الأقدم أولاً)',
        'name_asc' => 'أبجدياً بالاسم',
    ];
@endphp

<div id="subscription-audit-report" class="container-fluid py-4" dir="rtl">
    {{-- ترويسة الطباعة الرسمية --}}
    <div class="d-none d-print-block mb-3 border-bottom border-2 border-dark pb-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <div class="fw-bold text-dark" style="font-size: 11pt;">
                الهيئة العامة للطرق والكباري — صندوق التأمين الخاص للعاملين بالهيئة (قرار 548 لسنة 1994)
            </div>
            <div class="text-muted" style="font-size: 9pt;" dir="ltr">
                تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}
            </div>
        </div>
        <h4 class="fw-bold text-dark text-center my-2">تقرير رادار التدقيق: الأشهر المفقودة والفجوات التأمينية</h4>
        <div class="d-flex flex-wrap justify-content-between gap-2 bg-light border rounded px-2 py-1" style="font-size: 8.5pt;">
            <span><strong>الإدارة / المنطقة:</strong> {{ request('department') ?: 'كافة المناطق والإدارات' }}</span>
            <span><strong>السنة المالية:</strong> {{ $yearFilter ?: ('جميع السنوات (1994 - '.date('Y').')') }}</span>
            <span><strong>نوع الفجوة:</strong> {{ $gapTypeLabels[$gapType] ?? $gapType }}</span>
            @if(request('search'))
                <span><strong>بحث:</strong> {{ request('search') }}</span>
            @endif
            <span><strong>النتائج:</strong> {{ number_format($members->total()) }} عضو (معروض {{ number_format($members->count()) }})</span>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 d-print-none">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-radar text-primary me-2"></i>رادار التدقيق: الأشهر المفقودة والفجوات
            </h3>
            <p class="text-muted mb-0">
                فحص شامل لنطاق الاستحقاق الفعلي لكل عضو (من أقدم اشتراك مسجل أو تاريخ الانضمام حتى تاريخ التقاعد/التسوية أو الشهر الحالي) مع التمييز بين الفجوة الكاملة وفجوات الثابت والمتغير.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" onclick="printAuditReport(false)" class="btn btn-primary fw-bold">
                <i class="fas fa-print me-1"></i>طباعة الجدول الحالي (ملخص)
            </button>
            <button type="button"
                    onclick="printAuditReport(true)"
                    class="btn btn-outline-danger fw-bold"
                    @disabled($detailsOmittedForSize)
                    title="{{ $detailsOmittedForSize ? 'متاح حتى 100 عضو في العرض الحالي لتجنب تضخم حجم الطباعة' : 'طباعة الجدول متضمناً بيان الشهور الناقصة لكل عضو' }}">
                <i class="fas fa-list-alt me-1"></i>طباعة مع تفاصيل الشهور الناقصة
            </button>
            @if(! $isPrintAll && $members->total() > $members->count())
                <a href="{{ request()->fullUrlWithQuery(['print_all' => 1, 'auto_print' => 1]) }}"
                   class="btn btn-dark fw-bold">
                    <i class="fas fa-file-alt me-1"></i>طباعة كافة النتائج المفلترة ({{ number_format($members->total()) }})
                </a>
            @elseif($isPrintAll)
                <a href="{{ request()->fullUrlWithQuery(['print_all' => null, 'auto_print' => null]) }}"
                   class="btn btn-outline-secondary fw-bold">
                    <i class="fas fa-compress me-1"></i>العودة للعرض المقسم للصفحات
                </a>
            @endif
        </div>
    </div>

    @if($detailsOmittedForSize)
        <div class="alert alert-warning border-0 shadow-sm mb-3 d-print-none">
            <i class="fas fa-info-circle me-1"></i>
            وضع طباعة كافة النتائج يعرض الجدول الإحصائي الشامل للأعضاء ({{ number_format($members->count()) }} عضواً) بدون قوائم الشهور التفصيلية حفاظاً على سرعة الطباعة؛ ولطباعة التفاصيل الشهرية اختر عرض 25–100 عضو أو استخدم زر البحث/التصفية.
        </div>
    @endif

    {{-- بطاقات المؤشرات الإجمالية (KPI Summary) --}}
    <div class="row g-3 mb-4 audit-kpi-row">
        <div class="col-md-6 col-xl-3 col-print-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body">
                    <div class="text-muted small fw-semibold mb-1">إجمالي الأعضاء المفحوصين</div>
                    <div class="fs-3 fw-bold text-primary">{{ number_format($radarSummary['total_members_audited'] ?? 0) }}</div>
                    <div class="small text-muted mt-1">
                        يشمل الأعضاء ضمن معايير البحث والإدارة
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 col-print-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
                <div class="card-body">
                    <div class="text-muted small fw-semibold mb-1">أعضاء لديهم أشهر ساقطة كلياً</div>
                    <div class="fs-3 fw-bold text-danger">{{ number_format($radarSummary['members_with_full_gaps'] ?? 0) }}</div>
                    <div class="small text-muted mt-1">
                        شهور بدون أي اشتراك ثابت أو متغير
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 col-print-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body">
                    <div class="text-muted small fw-semibold mb-1">أعضاء ينقصهم الاشتراك الثابت فقط</div>
                    <div class="fs-3 fw-bold text-warning">{{ number_format($radarSummary['members_missing_fixed_only'] ?? 0) }}</div>
                    <div class="small text-muted mt-1">
                        شهور مسجل بها المتغير وينقصها الثابت
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3 col-print-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                <div class="card-body">
                    <div class="text-muted small fw-semibold mb-1">أعضاء ينقصهم الاشتراك المتغير فقط</div>
                    <div class="fs-3 fw-bold text-info">{{ number_format($radarSummary['members_missing_var_only'] ?? 0) }}</div>
                    <div class="small text-muted mt-1">
                        شهور مسجل بها الثابت وينقصها المتغير
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(($radarSummary['members_with_pre_join_subs'] ?? 0) > 0)
        <div class="alert alert-info border-0 shadow-sm d-flex align-items-center gap-2 mb-4 d-print-none">
            <i class="fas fa-shield-alt fs-5"></i>
            <div>
                <strong>تصحيح النافذة التأمينية:</strong>
                تم رصد <strong>{{ number_format($radarSummary['members_with_pre_join_subs']) }}</strong> عضواً لديهم اشتراكات مسجلة قبل تاريخ الانضمام الرسمي — تم احتساب نافذتهم بدءاً من أقدم اشتراك مسجل فعلياً لمنع إخفاء الأشهر المفقودة.
            </div>
        </div>
    @endif

    {{-- شريط الفلاتر المتقدمة --}}
    <div class="card shadow-sm border-0 mb-4 d-print-none">
        <div class="card-body">
            <form action="{{ route('reports.subscription_audit') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4 col-lg-3">
                    <label for="search" class="form-label small fw-bold text-muted">بحث عن عضو</label>
                    <input type="text" id="search" name="search" class="form-control"
                           placeholder="الاسم / الرقم القومي / رقم العضوية / الكود..."
                           value="{{ request('search') }}">
                </div>

                <div class="col-md-4 col-lg-2">
                    <label for="gap_type" class="form-label small fw-bold text-muted">نوع الفجوة</label>
                    <select id="gap_type" name="gap_type" class="form-select">
                        @foreach($gapTypeLabels as $val => $label)
                            <option value="{{ $val }}" @selected($gapType === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-lg-2">
                    <label for="department" class="form-label small fw-bold text-muted">المنطقة / الإدارة</label>
                    <select id="department" name="department" class="form-select select2" style="width: 100%;">
                        <option value="">كافة المناطق والإدارات</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" @selected(request('department') === $dept)>{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label for="year" class="form-label small fw-bold text-muted">السنة المالية</label>
                    <select id="year" name="year" class="form-select">
                        <option value="">جميع السنوات (1994 - {{ date('Y') }})</option>
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" @selected((int) $yearFilter === (int) $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label for="sort" class="form-label small fw-bold text-muted">ترتيب النتائج</label>
                    <select id="sort" name="sort" class="form-select">
                        @foreach($sortLabels as $val => $label)
                            <option value="{{ $val }}" @selected($sortBy === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 col-lg-1">
                    <label for="per_page" class="form-label small fw-bold text-muted">عدد الصفوف</label>
                    <select id="per_page" name="per_page" class="form-select">
                        @foreach([25, 50, 100, 250, 500, 1000] as $opt)
                            <option value="{{ $opt }}" @selected((int) $perPage === $opt)>{{ $opt }}</option>
                        @endforeach
                        <option value="5000" @selected((int) $perPage >= 5000 || $isPrintAll)>الكل</option>
                    </select>
                </div>

                <div class="col-12 d-flex flex-wrap gap-2 justify-content-end pt-1">
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="fas fa-search me-1"></i>بحث وفحص
                    </button>
                    <a href="{{ route('reports.subscription_audit') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-undo me-1"></i>إعادة ضبط
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- جدول التدقيق التفصيلي --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center d-print-none">
            <span class="fw-bold text-dark">
                نتائج التدقيق: <span class="badge bg-primary">{{ number_format($members->total()) }}</span> عضو
            </span>
            <span class="small text-muted">
                صفحة {{ $members->currentPage() }} من {{ max(1, $members->lastPage()) }}
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 text-center align-middle audit-print-table">
                    <thead class="table-dark">
                        <tr>
                            <th>م</th>
                            <th>الكود / العضوية</th>
                            <th>اسم العضو والمنطقة</th>
                            <th>الانضمام ونافذة الاستحقاق الفعلي</th>
                            <th>الأشهر المتوقعة</th>
                            <th>المسجل والمكتمل</th>
                            <th class="text-danger">ساقط كلياً</th>
                            <th class="text-warning">ينقصه الثابت</th>
                            <th class="text-info">ينقصه المتغير</th>
                            <th>غير مسدد</th>
                            <th class="d-print-none">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($members as $idx => $member)
                        @php
                            $rowNum = (($members->currentPage() - 1) * $members->perPage()) + $idx + 1;
                        @endphp
                        <tr>
                            <td class="text-muted small fw-semibold">{{ $rowNum }}</td>
                            <td>
                                <div class="fw-bold">{{ $member->employee_id ?: ($member->code ?: '---') }}</div>
                                @if($member->national_id)
                                    <div class="small text-muted" dir="ltr">{{ $member->national_id }}</div>
                                @endif
                            </td>
                            <td class="text-start">
                                <div class="fw-bold text-dark">{{ $member->name }}</div>
                                <div class="small text-muted">{{ $member->department ?: ($member->organization ?: 'غير محدد') }}</div>
                            </td>
                            <td>
                                <div class="small">
                                    <span class="text-muted">الانضمام:</span>
                                    <span class="fw-semibold">{{ $member->join_date ?: 'غير مسجل' }}</span>
                                </div>
                                <div class="small mt-1">
                                    <span class="badge bg-light text-dark border" dir="ltr">
                                        {{ $member->effective_start_label }} &rarr; {{ $member->effective_end_label }}
                                    </span>
                                </div>
                                @if($member->has_pre_join_subs)
                                    <div class="mt-1">
                                        <span class="badge bg-warning text-dark">
                                            @if($member->pre_join_subs_count > 0)
                                                +{{ $member->pre_join_subs_count }} شهر قبل الانضمام
                                            @else
                                                اشتراكات أقدم من تاريخ الانضمام
                                            @endif
                                        </span>
                                    </div>
                                @endif
                                @if($member->is_retired_capped)
                                    <div class="mt-1">
                                        <span class="badge bg-secondary">مقفل بالتقاعد/التسوية</span>
                                    </div>
                                @endif
                            </td>
                            <td class="fw-bold text-primary">{{ number_format($member->expected_months) }}</td>
                            <td>
                                <div class="fw-bold text-success">{{ number_format($member->registered_months) }} شهر</div>
                                <div class="small text-muted">
                                    مكتمل (ثابت+متغير): <strong>{{ number_format($member->complete_months) }}</strong>
                                </div>
                            </td>
                            <td class="fw-bold fs-6 {{ $member->missing_months_count > 0 ? 'text-danger bg-danger bg-opacity-10' : 'text-success' }}">
                                {{ number_format($member->missing_months_count) }}
                            </td>
                            <td class="fw-bold {{ $member->only_var_months > 0 ? 'text-warning bg-warning bg-opacity-10' : 'text-muted' }}">
                                {{ number_format($member->only_var_months) }}
                            </td>
                            <td class="fw-bold {{ $member->only_fixed_months > 0 ? 'text-info bg-info bg-opacity-10' : 'text-muted' }}">
                                {{ number_format($member->only_fixed_months) }}
                            </td>
                            <td class="fw-bold {{ $member->unpaid_items_count > 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format($member->unpaid_items_count) }}
                            </td>
                            <td class="d-print-none">
                                <div class="d-flex flex-column gap-1">
                                    @if(! $detailsOmittedForSize)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger fw-bold"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#gap-details-{{ $member->id }}"
                                                aria-expanded="false"
                                                aria-controls="gap-details-{{ $member->id }}">
                                            <i class="fas fa-calendar-times me-1"></i>تفاصيل الشهور الناقصة
                                        </button>
                                    @endif
                                    <div class="d-flex gap-1 justify-content-center">
                                        <a href="{{ route('members.statement', $member->id) }}#matrix"
                                           class="btn btn-sm btn-dark fw-bold flex-fill">
                                            الشبكة الحرارية
                                        </a>
                                        <a href="{{ route('members.reports.annual_subscriptions', ['id' => $member->id, 'start_year' => $yearFilter ?? 1994, 'end_year' => $yearFilter ?? date('Y')]) }}"
                                           class="btn btn-sm btn-outline-primary fw-bold flex-fill">
                                            البيان السنوي
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @if(! $detailsOmittedForSize)
                        <tr class="collapse audit-details-row" id="gap-details-{{ $member->id }}">
                            <td colspan="11" class="text-start bg-light p-3">
                                @php
                                    $fullList = $member->missing_full_list ?? [];
                                    $fixedList = $member->missing_fixed_only_list ?? [];
                                    $varList = $member->missing_var_only_list ?? [];
                                @endphp

                                @if(empty($fullList) && empty($fixedList) && empty($varList))
                                    <div class="text-success fw-semibold">
                                        <i class="fas fa-check-circle me-1"></i>
                                        لا توجد شهور ناقصة ضمن نطاق التدقيق المحدد.
                                    </div>
                                @else
                                    @if(! empty($fullList))
                                        <div class="mb-2">
                                            <div class="fw-bold text-danger mb-1">
                                                <i class="fas fa-times-circle me-1"></i>
                                                الأشهر الساقطة كلياً (بدون ثابت أو متغير):
                                            </div>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($fullList as $yr => $months)
                                                    <div class="border rounded bg-white px-2 py-1">
                                                        <span class="badge bg-dark me-1">{{ $yr }}</span>
                                                        @foreach($months as $mo)
                                                            <span class="badge bg-danger">{{ str_pad((string) $mo, 2, '0', STR_PAD_LEFT) }}</span>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if(! empty($fixedList))
                                        <div class="mb-2">
                                            <div class="fw-bold text-warning-emphasis mb-1">
                                                <i class="fas fa-exclamation-triangle text-warning me-1"></i>
                                                أشهر سُجل بها المتغير فقط وينقصها الثابت:
                                            </div>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($fixedList as $yr => $months)
                                                    <div class="border rounded bg-white px-2 py-1">
                                                        <span class="badge bg-dark me-1">{{ $yr }}</span>
                                                        @foreach($months as $mo)
                                                            <span class="badge bg-warning text-dark">{{ str_pad((string) $mo, 2, '0', STR_PAD_LEFT) }}</span>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if(! empty($varList))
                                        <div>
                                            <div class="fw-bold text-info-emphasis mb-1">
                                                <i class="fas fa-info-circle text-info me-1"></i>
                                                أشهر سُجل بها الثابت فقط وينقصها المتغير:
                                            </div>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($varList as $yr => $months)
                                                    <div class="border rounded bg-white px-2 py-1">
                                                        <span class="badge bg-dark me-1">{{ $yr }}</span>
                                                        @foreach($months as $mo)
                                                            <span class="badge bg-info text-dark">{{ str_pad((string) $mo, 2, '0', STR_PAD_LEFT) }}</span>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @endif
                        @empty
                        <tr>
                            <td colspan="11" class="py-4 text-muted">لا توجد بيانات متطابقة مع الفلاتر المحددة.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white mt-2 d-print-none">
            {{ $members->links() }}
        </div>
    </div>

    <!-- التوقيعات الرسمية -->
    <div class="mt-4">
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS])
    </div>
</div>

<style>
@media print {
    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    body {
        background: #fff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #subscription-audit-report {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    #subscription-audit-report .audit-kpi-row {
        display: flex !important;
        flex-wrap: nowrap !important;
        gap: 8px !important;
        margin-bottom: 10px !important;
    }

    #subscription-audit-report .audit-kpi-row .col-print-3 {
        flex: 1 1 0 !important;
        width: 25% !important;
        max-width: 25% !important;
    }

    #subscription-audit-report .card {
        box-shadow: none !important;
        border: 1px solid #cbd5e1 !important;
    }

    #subscription-audit-report .audit-kpi-row .card-body {
        padding: 6px 8px !important;
    }

    #subscription-audit-report .audit-kpi-row .fs-3 {
        font-size: 13pt !important;
    }

    #subscription-audit-report .table-responsive {
        overflow: visible !important;
    }

    #subscription-audit-report .audit-print-table {
        font-size: 8pt !important;
        width: 100% !important;
    }

    #subscription-audit-report .audit-print-table thead {
        display: table-header-group !important;
    }

    #subscription-audit-report .audit-print-table th,
    #subscription-audit-report .audit-print-table td {
        padding: 4px 5px !important;
    }

    #subscription-audit-report .audit-print-table tr,
    #subscription-audit-report .print-signatures-block {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    #subscription-audit-report:not(.print-show-details) .audit-details-row {
        display: none !important;
    }

    #subscription-audit-report.print-show-details .audit-details-row {
        display: table-row !important;
        visibility: visible !important;
    }

    #subscription-audit-report.print-show-details .audit-details-row .badge {
        font-size: 7.5pt !important;
        padding: 2px 4px !important;
    }
}
</style>

<script>
function printAuditReport(withDetails) {
    var container = document.getElementById('subscription-audit-report');
    if (container) {
        if (withDetails) {
            container.classList.add('print-show-details');
        } else {
            container.classList.remove('print-show-details');
        }
    }
    window.print();
}

window.addEventListener('afterprint', function () {
    var container = document.getElementById('subscription-audit-report');
    if (container) {
        container.classList.remove('print-show-details');
    }
});

@if(request()->boolean('auto_print'))
window.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
        printAuditReport({{ request()->boolean('with_details') && ! $detailsOmittedForSize ? 'true' : 'false' }});
    }, 300);
});
@endif
</script>
@endsection

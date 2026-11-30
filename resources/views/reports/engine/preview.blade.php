@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">

    <!-- شريط المسار والعودة -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">مركز التقارير</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $report->title() }}</li>
            </ol>
        </nav>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-right me-1"></i> العودة لفهرس التقارير
        </a>
    </div>

    <!-- رأس التقرير وأزرار التصدير -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h3 class="fw-bold mb-0 text-dark" style="color: #1A5276 !important;">
                        {{ $report->title() }}
                    </h3>
                    @if($report->isOfficial())
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="fas fa-stamp me-1"></i> وثيقة رسمية معتمدة (QR)
                        </span>
                    @endif
                    @if($report->isHeavy())
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                            <i class="fas fa-bolt me-1"></i> معالجة خلفية
                        </span>
                    @endif
                </div>
                <p class="text-muted mb-0 small">
                    {{ $report->description() ?: 'تقرير إحصائي ومحاسبي معتمد وفق لائحة الصندوق (قرار 548 لسنة 1994).' }}
                    — <code>{{ $report::key() }}</code>
                </p>
            </div>

            <!-- أزرار التصدير الفوري -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <!-- تصدير PDF -->
                <div class="btn-group">
                    <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'pdf'])) }}" target="_blank" class="btn btn-danger fw-bold shadow-sm">
                        <i class="fas fa-file-pdf me-1"></i> تصدير PDF
                    </a>
                    <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'pdf', 'download' => 1])) }}" class="btn btn-danger dropdown-toggle dropdown-toggle-split" title="تحميل مباشر"></a>
                </div>

                <!-- تصدير Excel -->
                <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'xlsx'])) }}" class="btn btn-success fw-bold shadow-sm">
                    <i class="fas fa-file-excel me-1"></i> تصدير Excel
                </a>

                <!-- تصدير CSV -->
                <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'csv'])) }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                    <i class="fas fa-file-csv me-1"></i> تصدير CSV
                </a>
            </div>
        </div>
    </div>

    <!-- نموذج الفلاتر -->
    @if(!empty($report->filters()))
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center gap-2">
                <i class="fas fa-filter text-primary"></i>
                <h6 class="fw-bold mb-0 text-dark">معايير البحث والفلاتر المعتمدة</h6>
            </div>
            <div class="card-body p-3">
                <form action="{{ route('reports.show', $report::key()) }}" method="GET" class="row g-3">
                    @foreach($report->filters() as $field)
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-bold text-muted mb-1">
                                {{ $field->label }}
                                @if($field->isRequired())
                                    <span class="text-danger">*</span>
                                @endif
                            </label>

                            @if($field->type === 'member' || $field->name === 'member_id')
                                <select name="{{ $field->name }}" id="filter_{{ $field->name }}" class="form-select form-select-sm select2-ajax-members" style="width: 100%;" {{ $field->isRequired() ? 'required' : '' }}>
                                    @php
                                        $selectedMemberId = $filters[$field->name] ?? $field->getDefault();
                                        $selectedMember = !empty($selectedMemberId) ? \App\Models\Member::find($selectedMemberId) : null;
                                    @endphp
                                    @if($selectedMember)
                                        <option value="{{ $selectedMember->id }}" selected>
                                            {{ $selectedMember->code ?: 'M-' . $selectedMember->id }} - {{ $selectedMember->name }} [قومي: {{ $selectedMember->national_id }}]
                                        </option>
                                    @else
                                        <option value="">-- ابحث بالاسم، الرقم القومي، أو الكود --</option>
                                    @endif
                                </select>
                            @elseif($field->type === 'select')
                                @php
                                    $optionsCount = count($field->getOptions());
                                    $useSelect2 = $optionsCount > 35;
                                @endphp
                                <select name="{{ $field->name }}" id="filter_{{ $field->name }}" class="form-select form-select-sm {{ $useSelect2 ? 'select2' : '' }}" style="width: 100%;">
                                    @foreach($field->getOptions() as $optKey => $optVal)
                                        <option value="{{ $optKey }}" {{ (string)($filters[$field->name] ?? '') === (string)$optKey ? 'selected' : '' }}>
                                            {{ $optVal }}
                                        </option>
                                    @endforeach
                                </select>
                            @elseif($field->type === 'date' || $field->type === 'asOfDate')
                                <input type="date" name="{{ $field->name }}" value="{{ $filters[$field->name] ?? '' }}" class="form-control form-control-sm">
                            @elseif($field->type === 'year')
                                <input type="number" name="{{ $field->name }}" min="1990" max="2050" value="{{ $filters[$field->name] ?? '' }}" class="form-control form-control-sm" placeholder="مثال: 2026">
                            @elseif($field->type === 'month')
                                <select name="{{ $field->name }}" id="filter_{{ $field->name }}" class="form-select form-select-sm" style="width: 100%;">
                                    <option value="">كافة الشهور</option>
                                    @for($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ ($filters[$field->name] ?? '') == $m ? 'selected' : '' }}>
                                            {{ \App\Support\Reports\Format::monthName($m) }} ({{ $m }})
                                        </option>
                                    @endfor
                                </select>
                            @else
                                <input type="text" name="{{ $field->name }}" value="{{ $filters[$field->name] ?? '' }}" class="form-control form-control-sm" placeholder="{{ $field->getPlaceholder() ?? '' }}">
                            @endif
                        </div>
                    @endforeach

                    <div class="col-12 d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-4">
                            <i class="fas fa-sync-alt me-1"></i> تطبيق الفلاتر وتحديث المعاينة
                        </button>
                        <a href="{{ route('reports.show', $report::key()) }}" class="btn btn-outline-secondary btn-sm">
                            إعادة ضبط
                        </a>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- تنبيه سقف المعاينة الشاشية -->
    <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2 border-0 shadow-sm">
        <i class="fas fa-info-circle fs-5 text-primary"></i>
        <span><strong>تنبيه تشغيلي:</strong> المعاينة تعرض أول 200 صف فقط لضمان سرعة الاستجابة، صدّر التقرير (PDF أو Excel أو CSV) للحصول على كامل البيانات.</span>
    </div>

    <!-- جدول المعاينة الشاشية -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="fw-bold mb-0 text-dark d-flex align-items-center">
                <i class="fas fa-table text-primary me-2"></i> نتائج المعاينة الشاشية
                <span class="badge bg-secondary-subtle text-secondary border ms-2" id="previewRowCountBadge">
                    عرض {{ count($previewRows) }} صف
                </span>
            </h6>
            @if(count($previewRows) > 0)
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="min-width: 260px; max-width: 340px;">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" id="previewTableSearch" class="form-control border-start-0" placeholder="بحث وتصفية في نتائج المعاينة...">
                        <button type="button" class="btn btn-outline-secondary d-none" id="previewTableSearchClear" title="مسح">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle mb-0 font-monospace" id="previewTable" style="font-size: 0.85rem;">
                    <thead class="table-dark" style="background-color: #1A5276 !important;">
                        <tr>
                            @foreach($report->columns() as $col)
                                <th class="text-center py-2" style="{{ $col->getWidth() ? 'width: ' . $col->getWidth() . ';' : '' }}">
                                    {{ $col->label }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($previewRows as $row)
                            <tr>
                                @foreach($report->columns() as $col)
                                    <td class="text-{{ $col->getAlign() }} {{ $col->type === 'money' ? 'fw-bold' : '' }}">
                                        @php
                                            $rawVal = $col->getValue($row);
                                        @endphp
                                        @if(($col->type === 'status' || $col->type === 'badge') && is_array($rawVal) && isset($rawVal['text']))
                                            <span class="badge bg-{{ $rawVal['class'] ?? 'secondary' }} px-2 py-1">
                                                {{ $rawVal['text'] }}
                                            </span>
                                        @else
                                            {{ $col->formatValue($rawVal, $row) }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($report->columns()) }}" class="text-center py-5 text-muted">
                                    <i class="fas fa-search text-muted fa-2x mb-2 d-block"></i>
                                    لا توجد بيانات مطابقة لمعايير البحث والفلاتر المحددة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($totals) && !empty($previewRows))
                        <tfoot class="table-light border-top-2">
                            <tr class="fw-bold" style="background-color: #E2E8F0 !important;">
                                @foreach($report->columns() as $index => $col)
                                    <td class="text-{{ $col->getAlign() }} {{ $col->type === 'money' ? 'text-primary' : '' }}">
                                        @if(isset($totals[$col->key]))
                                            {{ $col->type === 'money' && is_numeric($totals[$col->key]) ? \App\Support\Reports\Format::money($totals[$col->key]) : $totals[$col->key] }}
                                        @elseif($index === 0)
                                            الإجمالي
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // تفعيل محرك البحث والتصفية اللحظية لجدول المعاينة الشاشية
        const searchInput = document.getElementById('previewTableSearch');
        const clearBtn = document.getElementById('previewTableSearchClear');
        const badge = document.getElementById('previewRowCountBadge');
        const table = document.getElementById('previewTable');

        if (searchInput && table) {
            searchInput.addEventListener('input', function() {
                const term = this.value.trim().toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                let visibleCount = 0;

                if (term.length > 0) {
                    clearBtn?.classList.remove('d-none');
                } else {
                    clearBtn?.classList.add('d-none');
                }

                rows.forEach(function(row) {
                    if (row.cells.length === 1 && row.cells[0].getAttribute('colspan')) return;

                    const text = row.textContent.toLowerCase();
                    if (text.includes(term)) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });

                if (badge) {
                    const totalRows = {{ count($previewRows) }};
                    badge.textContent = term ? `مطابق ${visibleCount} من ${totalRows}` : `عرض ${totalRows} صف`;
                    if (term && visibleCount === 0) {
                        badge.className = 'badge bg-danger-subtle text-danger border ms-2';
                    } else if (term) {
                        badge.className = 'badge bg-success-subtle text-success border ms-2';
                    } else {
                        badge.className = 'badge bg-secondary-subtle text-secondary border ms-2';
                    }
                }
            });

            clearBtn?.addEventListener('click', function() {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
                searchInput.focus();
            });
        }
    });
</script>
@endpush

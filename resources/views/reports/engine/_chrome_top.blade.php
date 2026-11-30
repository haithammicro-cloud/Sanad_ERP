{{-- شريط المسار والعودة --}}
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

{{-- رأس التقرير وأزرار التصدير --}}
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

        {{-- أزرار التصدير الفوري --}}
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="btn-group">
                <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'pdf'])) }}" target="_blank" class="btn btn-danger fw-bold shadow-sm">
                    <i class="fas fa-file-pdf me-1"></i> تصدير PDF
                </a>
                <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'pdf', 'download' => 1])) }}" class="btn btn-danger dropdown-toggle dropdown-toggle-split" title="تحميل مباشر"></a>
            </div>

            <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'xlsx'])) }}" class="btn btn-success fw-bold shadow-sm">
                <i class="fas fa-file-excel me-1"></i> تصدير Excel
            </a>

            <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'csv'])) }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-file-csv me-1"></i> تصدير CSV
            </a>
        </div>
    </div>
</div>

{{-- نموذج الفلاتر --}}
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

                        @if($field->type === 'select')
                            <select name="{{ $field->name }}" class="form-select form-select-sm">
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
                            <select name="{{ $field->name }}" class="form-select form-select-sm">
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

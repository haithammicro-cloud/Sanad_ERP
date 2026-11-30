@extends('layouts.app')

@section('title', 'تقرير فحص ومطابقة استيراد أقساط القروض - شهر ' . ($month ?? $importReport['target_month'] ?? date('m')) . ' لسنة ' . ($year ?? $importReport['target_year'] ?? date('Y')))

@section('content')
<meta name="print-title" content="تقرير فحص وتحصيل أقساط القروض - شهر {{ $month ?? $importReport['target_month'] }} لسنة {{ $year ?? $importReport['target_year'] }}">

<div class="container-fluid py-4 px-3 px-md-4" dir="rtl">
    <!-- رأس التقرير وأزرار الإجراءات -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 p-md-4 rounded-4 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fs-3 text-primary">📊</span>
                <h3 class="fw-bold mb-0 text-dark">تقرير فحص ومطابقة تحصيل أقساط القروض الشهرية</h3>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-1 rounded-pill fw-bold">
                    شهر {{ $month ?? $importReport['target_month'] }} / {{ $year ?? $importReport['target_year'] }}
                </span>
            </div>
            <p class="text-muted small mb-0">
                مراجعة تفصيلية وتدقيق لعملية استقطاع وتحصيل أقساط القروض لشهر <strong>{{ $month ?? $importReport['target_month'] }} / {{ $year ?? $importReport['target_year'] }}</strong> وتأكيد إثباتها في حسابات وأقساط الأعضاء ودفتر اليومية العام.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- اختيار شهر وسنة آخرين -->
            <form action="{{ route('loans.installments.import_report') }}" method="GET" class="d-flex gap-1 align-items-center me-2">
                <select name="year" class="form-select form-select-sm fw-bold">
                    @for($y = date('Y') + 1; $y >= 2020; $y--)
                        <option value="{{ $y }}" {{ ($year ?? $importReport['target_year']) == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <select name="month" class="form-select form-select-sm fw-bold">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ ($month ?? $importReport['target_month']) == $m ? 'selected' : '' }}>شهر {{ $m }}</option>
                    @endfor
                </select>
                <button type="submit" class="btn btn-sm btn-outline-secondary fw-bold px-2">عرض</button>
            </form>

            <button type="button" class="btn btn-outline-secondary px-3 fw-bold rounded-pill shadow-xs" onclick="window.print()">
                <i class="fas fa-print me-1 text-primary"></i> طباعة التقرير
            </button>
            <a href="{{ route('loans.department_batch', ['year' => $year ?? $importReport['target_year'], 'month' => $month ?? $importReport['target_month']]) }}" class="btn btn-outline-primary px-3 fw-bold rounded-pill shadow-xs">
                <i class="fas fa-th-list me-1"></i> متابعة أقساط الجهات
            </a>
            <a href="{{ route('loans.installments.upload_view') }}" class="btn btn-primary px-3 fw-bold rounded-pill shadow-sm">
                <i class="fas fa-cloud-upload-alt me-1"></i> رفع ملف إكسيل جديد
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success fw-bold shadow-sm rounded-4 mb-4">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger fw-bold shadow-sm rounded-4 mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
        </div>
    @endif

    <!-- بطاقات المؤشرات المالية والإحصائية -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-success h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">إجمالي الأقساط المحصلة</span>
                    <h3 class="fw-bold text-success font-monospace mb-1">{{ number_format($importReport['total_amount'] ?? 0, 2) }} <span class="fs-6">ج.م</span></h3>
                    <small class="text-muted font-monospace">{{ \App\Services\TafqeetService::inWords($importReport['total_amount'] ?? 0) }}</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-primary h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">الأقساط المسددة والمطابقة</span>
                    <h3 class="fw-bold text-primary font-monospace mb-1">{{ number_format($importReport['processed_count'] ?? 0) }} <span class="fs-6">قسط</span></h3>
                    <small class="text-muted">أصل القروض: <strong>{{ number_format($importReport['total_principal'] ?? 0, 2) }}</strong> ج.م</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-info h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">الفوائد الإدارية المحصلة</span>
                    <h3 class="fw-bold text-dark font-monospace mb-1">{{ number_format($importReport['total_interest'] ?? 0, 2) }} <span class="fs-6">ج.م</span></h3>
                    <small class="text-muted">إيرادات أتعاب إدارة القروض (حساب 4104)</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 {{ ($importReport['skipped_count'] ?? 0) > 0 ? 'border-warning' : 'border-secondary' }} h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">الصفوف غير المحصلة / المتجاوزة</span>
                    <h3 class="fw-bold {{ ($importReport['skipped_count'] ?? 0) > 0 ? 'text-warning' : 'text-secondary' }} font-monospace mb-1">
                        {{ number_format($importReport['skipped_count'] ?? 0) }} <span class="fs-6">سجل</span>
                    </h3>
                    <small class="text-muted">{{ ($importReport['skipped_count'] ?? 0) > 0 ? 'تتطلب مراجعة الأسباب أدناه' : 'جميع الأقساط المستحقة مسددة ومطابقة' }}</small>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول الأقساط المحصلة بنجاح -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 border-top border-4 border-success">
        <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-success fs-6">
                <i class="fas fa-check-circle me-2"></i> كشف الأقساط التي تم تحصيلها وإثباتها في النظام ({{ count($importReport['processed_records'] ?? []) }})
            </span>
            <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-1 rounded-pill fw-bold">
                إجمالي: {{ number_format($importReport['total_amount'] ?? 0, 2) }} ج.م
            </span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-hover align-middle text-center mb-0">
                <thead class="table-light text-muted small">
                    <tr>
                        <th style="width: 50px;">م</th>
                        <th>كود العضو</th>
                        <th>الرقم القومي</th>
                        <th>اسم العضو</th>
                        <th>الجهة</th>
                        <th>رقم القرض</th>
                        <th>رقم القسط</th>
                        <th>المبلغ المطلوب</th>
                        <th>المبلغ المسدد</th>
                        <th>الحالة</th>
                        <th>ملاحظات السداد</th>
                        <th class="d-print-none">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($importReport['processed_records'] ?? [] as $record)
                        <tr>
                            <td class="text-muted small">{{ $loop->iteration }}</td>
                            <td class="font-monospace fw-bold">{{ $record['employee_id'] ?? '—' }}</td>
                            <td class="font-monospace">{{ $record['national_id'] ?? '—' }}</td>
                            <td class="fw-bold text-start ps-3">{{ $record['member_name'] }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $record['entity_name'] ?? '—' }}</span></td>
                            <td class="font-monospace">#{{ $record['loan_id'] }}</td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary fw-bold">قسط {{ $record['installment_number'] }}</span></td>
                            <td class="font-monospace">{{ number_format($record['expected_amount'] ?? 0, 2) }}</td>
                            <td class="font-monospace fw-bold text-success">{{ number_format($record['paid_amount'] ?? 0, 2) }}</td>
                            <td>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">
                                    {{ $record['status'] === 'paid' ? 'مسدد بالكامل' : 'مسدد' }}
                                </span>
                            </td>
                            <td class="small text-muted text-start pe-3">{{ $record['notes'] ?? '—' }}</td>
                            <td class="d-print-none">
                                <a href="{{ route('loans.installments_report', $record['loan_id']) }}" target="_blank" class="btn btn-sm btn-outline-info py-0 px-2 fw-bold" title="عرض كشف أقساط القرض">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-muted py-4">لا توجد أقساط محصلة مسجلة لهذا الشهر حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- جدول السجلات غير المطابقة أو المتجاوزة مع سبب التجاوز -->
    @if(!empty($importReport['unmatched_records']) && count($importReport['unmatched_records']) > 0)
        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 border-top border-4 border-warning">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger fs-6">
                    <i class="fas fa-exclamation-circle me-2"></i> السجلات والصفوف التي لم يتم تحصيلها أو تم تجاوزها ({{ count($importReport['unmatched_records']) }})
                </span>
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-1 rounded-pill fw-bold">
                    تتطلب المراجعة اليدوية
                </span>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th style="width: 50px;">م</th>
                            <th>الاسم المسجل</th>
                            <th>الرقم القومي</th>
                            <th>كود الموظف</th>
                            <th>الجهة</th>
                            <th>المبلغ بالملف</th>
                            <th>سبب عدم التحصيل / التجاوز</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($importReport['unmatched_records'] as $record)
                            <tr class="table-warning bg-opacity-25">
                                <td class="text-muted small">{{ $loop->iteration }}</td>
                                <td class="fw-bold text-start ps-3">{{ $record['name'] ?? '—' }}</td>
                                <td class="font-monospace">{{ $record['national_id'] ?? '—' }}</td>
                                <td class="font-monospace">{{ $record['employee_id'] ?? '—' }}</td>
                                <td>{{ $record['entity_name'] ?? '—' }}</td>
                                <td class="font-monospace text-dark fw-bold">{{ is_numeric($record['amount'] ?? null) ? number_format((float)$record['amount'], 2) : ($record['amount'] ?? '—') }}</td>
                                <td class="text-danger fw-bold text-start pe-3">
                                    <i class="fas fa-times me-1"></i> {{ $record['reason'] ?? 'سبب غير محدد' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@extends('layouts.app')

@section('title', 'تقرير مراجعة نتائج استيراد الاشتراكات الشهرية')

@section('content')
<div class="container-fluid py-4 px-3 px-md-4" dir="rtl">
    <!-- رأس التقرير وأزرار الإجراءات -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 p-md-4 rounded-4 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fs-3 text-success">📊</span>
                <h3 class="fw-bold mb-0 text-dark">تقرير ومراجعة نتائج استيراد الاشتراكات الشهرية</h3>
                <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-1 rounded-pill fw-bold">
                    تمت المعالجة بنجاح
                </span>
            </div>
            <p class="text-muted small mb-0">
                مراجعة تفصيلية لعملية الاستيراد من ملف Excel لشهر <strong>{{ $importReport['month'] }} / {{ $importReport['year'] }}</strong> — نوع الاشتراك: <strong>{{ $importReport['type_name'] }} ({{ $importReport['detail_name'] }})</strong>.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary px-3 fw-bold rounded-pill shadow-xs" onclick="window.print()">
                <i class="fas fa-print me-1 text-primary"></i> طباعة التقرير
            </button>
            <a href="{{ route('subscriptions.dossier', ['year' => $importReport['year'], 'month' => $importReport['month']]) }}" class="btn btn-outline-primary px-3 fw-bold rounded-pill shadow-xs">
                <i class="fas fa-folder-open me-1"></i> عرض الحزمة الشاملة والدوسيه
            </a>
            <a href="{{ route('subscriptions.index', ['year' => $importReport['year'], 'month' => $importReport['month']]) }}" class="btn btn-primary px-4 fw-bold rounded-pill shadow-sm">
                <i class="fas fa-list me-1"></i> الانتقال لجدول الاشتراكات
            </a>
        </div>
    </div>

    <!-- كروت المؤشرات المالية والإحصائية -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-success h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">إجمالي الاشتراكات المحصلة</span>
                    <h3 class="fw-bold text-success font-monospace mb-1">{{ number_format($importReport['total_amount'], 2) }} <span class="fs-6">ج.م</span></h3>
                    <small class="text-muted font-monospace">{{ \App\Services\TafqeetService::inWords($importReport['total_amount']) }}</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-primary h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">الاشتراكات المدرجة / المحدثة</span>
                    <h3 class="fw-bold text-primary font-monospace mb-1">{{ number_format($importReport['inserted_count']) }} <span class="fs-6">اشتراك</span></h3>
                    <small class="text-muted">لـ <strong>{{ number_format($importReport['distinct_members_count']) }}</strong> عضو مطابق في النظام</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-info h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">السجلات المعالجة بالقرار</span>
                    <h3 class="fw-bold text-dark font-monospace mb-1">{{ number_format($importReport['total_file_rows']) }} <span class="fs-6">صف</span></h3>
                    <small class="text-muted">قرار المدير: <span class="badge bg-secondary-subtle text-dark border">{{ $importReport['decision_label'] }}</span></small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 {{ count($importReport['unmatched_rows']) > 0 ? 'border-danger' : 'border-secondary' }} h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">الصفوف غير المستوردة / أخطاء</span>
                    <h3 class="fw-bold {{ count($importReport['unmatched_rows']) > 0 ? 'text-danger' : 'text-secondary' }} font-monospace mb-1">
                        {{ number_format(count($importReport['unmatched_rows'])) }} <span class="fs-6">صف</span>
                    </h3>
                    <small class="text-muted">{{ count($importReport['unmatched_rows']) > 0 ? 'أرقام قومية غير مسجلة أو مستبعدة' : 'جميع صفوف الملف تمت معالجتها' }}</small>
                </div>
            </div>
        </div>
    </div>

    <!-- تفصيل بنود وحزم الاشتراكات إن وجدت -->
    @if(!empty($importReport['breakdown']) && count($importReport['breakdown']) > 0)
        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 border-top border-4 border-primary">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-primary fs-6">
                    <i class="fas fa-layer-group me-2"></i> تفصيل حزم وبنود الاشتراكات المستوردة
                </span>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-1 rounded-pill fw-bold">
                    {{ count($importReport['breakdown']) }} بنود مستوردة
                </span>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th>نوع الاشتراك</th>
                            <th>بند الاشتراك</th>
                            <th>عدد الاشتراكات المدرجة</th>
                            <th>إجمالي المبالغ المستقطعة</th>
                            <th>النسبة من الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($importReport['breakdown'] as $b)
                            <tr>
                                <td class="fw-bold">{{ $b->type_name }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $b->detail_name ?? 'عام' }}</span></td>
                                <td class="font-monospace fw-bold">{{ number_format($b->count) }} اشتراك</td>
                                <td class="font-monospace fw-bold text-success">{{ number_format($b->amount, 2) }} ج.م</td>
                                <td class="font-monospace text-muted">{{ $importReport['total_amount'] > 0 ? number_format(($b->amount / $importReport['total_amount']) * 100, 1) : 0 }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- بطاقات التوجيه المحاسبي وسندات القبض المولدة -->
    @php
        $vouchersList = !empty($importReport['vouchers']) && count($importReport['vouchers']) > 0 
            ? $importReport['vouchers'] 
            : (!empty($importReport['voucher']) ? [$importReport['voucher']] : []);
    @endphp
    @if(count($vouchersList) > 0)
        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 border-start border-4 border-success">
            <div class="card-header bg-white py-3 px-4 border-bottom">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-file-invoice-dollar text-success me-2"></i>سندات القبض والقيود اليومية المزدوجة المولدة مع الاستيراد ({{ count($vouchersList) }} سند)</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                @foreach($vouchersList as $v)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 bg-light rounded-3 border {{ !$loop->last ? 'mb-3' : '' }}">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-success bg-opacity-10 text-success p-2 rounded-circle fs-5 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div>
                                <div class="text-dark fw-bold fs-6">
                                    سند قبض: <span class="font-monospace text-success">{{ $v->voucher_number }}</span>
                                    <span class="badge bg-success ms-2 font-monospace">{{ number_format($v->amount, 2) }} ج.م</span>
                                </div>
                                <div class="text-muted small mt-1">
                                    <span><i class="fas fa-calendar-alt text-primary me-1"></i> تاريخ التوريد: {{ $v->voucher_date }}</span>
                                    @if(!empty($v->notes))
                                        <span class="ms-3">• {{ $v->notes }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('vouchers.show', $v->id) }}" target="_blank" class="btn btn-sm btn-outline-success fw-bold px-3 rounded-pill">
                                <i class="fas fa-external-link-alt me-1"></i> استعراض السند
                            </a>
                            <a href="{{ route('vouchers.print', $v->id) }}" target="_blank" class="btn btn-sm btn-outline-dark fw-bold px-3 rounded-pill">
                                <i class="fas fa-print me-1"></i> طباعة السند
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- جدول الصفوف المستبعدة أو الأخطاء في حال وجودها -->
    @if(count($importReport['unmatched_rows']) > 0)
        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 border-top border-4 border-danger">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger fs-6">
                    <i class="fas fa-exclamation-triangle me-2"></i> الصفوف التي لم يتم استيرادها من الملف ({{ count($importReport['unmatched_rows']) }} صف)
                </span>
                <span class="badge bg-danger rounded-pill px-3 py-1">تنبيه تدقيقي</span>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th style="width: 5%;">رقم الصف</th>
                            <th style="width: 20%;">الرقم القومي المدخل</th>
                            <th style="width: 15%;">كود الموظف</th>
                            <th style="width: 25%;">الاسم بالملف</th>
                            <th style="width: 15%;">قيمة الاشتراك</th>
                            <th style="width: 20%;">سبب عدم الإدراج</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($importReport['unmatched_rows'] as $errRow)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $errRow['row_num'] }}</td>
                                <td class="font-monospace text-danger fw-bold">{{ $errRow['national_id'] ?: '---' }}</td>
                                <td class="font-monospace">{{ $errRow['employee_id'] ?: '---' }}</td>
                                <td class="text-end">{{ $errRow['name'] ?: '---' }}</td>
                                <td class="money-cell font-monospace fw-bold text-dark">{{ number_format($errRow['amount'], 2) }} ج.م</td>
                                <td class="text-danger small fw-bold">
                                    <i class="fas fa-times-circle me-1"></i> {{ $errRow['reason'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="alert alert-success border border-success rounded-4 p-3 mb-4 shadow-xs d-flex align-items-center gap-3">
            <i class="fas fa-check-circle fs-3 text-success"></i>
            <div>
                <h6 class="fw-bold mb-0 text-success">سلامة مطابقة الملف 100%</h6>
                <small class="text-muted">تم إدراج كافة صفوف الملف بنجاح دون وجود أي أرقام قومية مجهولة أو صفوف مستبعدة.</small>
            </div>
        </div>
    @endif

    <!-- جدول عينة السجلات التي تم إدراجها بنجاح -->
    @if(!empty($importReport['sample_inserted']) && count($importReport['sample_inserted']) > 0)
        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark fs-6">
                    <i class="fas fa-clipboard-check text-success me-2"></i> عينة من السجلات المدرجة بنجاح (عرض أول {{ count($importReport['sample_inserted']) }} سجل)
                </span>
                <span class="badge bg-success-subtle text-success border border-success rounded-pill px-3 py-1 font-monospace">
                    إجمالي المدرج: {{ number_format($importReport['inserted_count']) }} سجل
                </span>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th style="width: 5%;">م</th>
                            <th style="width: 30%;">اسم العضو</th>
                            <th style="width: 20%;">الرقم القومي</th>
                            <th style="width: 15%;">الشهر / السنة</th>
                            <th style="width: 15%;">بند الاشتراك</th>
                            <th style="width: 15%;">قيمة الاشتراك</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($importReport['sample_inserted'] as $sIdx => $sRow)
                            <tr>
                                <td>{{ $sIdx + 1 }}</td>
                                <td class="text-end fw-bold text-dark">{{ $sRow['member_name'] }}</td>
                                <td class="font-monospace">{{ $sRow['national_id'] }}</td>
                                <td class="font-monospace text-primary fw-bold">{{ $sRow['month'] }} / {{ $sRow['year'] }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $importReport['detail_name'] }}</span></td>
                                <td class="money-cell text-success font-monospace fw-bold">{{ number_format($sRow['amount'], 2) }} ج.م</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

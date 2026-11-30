@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">

    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-secondary font-monospace fs-6">{{ $batch->batch_code }}</span>
                <h3 class="fw-bold text-dark mb-0">نتائج الفحص الاستباقي الشامل: {{ $batch->type_name_ar }}</h3>
            </div>
            <p class="text-muted mb-0 small">
                الملف الأصلي: <strong>{{ $batch->original_filename }}</strong> | تم الفحص في: {{ $batch->created_at->format('Y-m-d H:i') }} بواسطة: {{ $batch->user->name ?? '-' }}
                @if($batch->migration_type === 'subscriptions')
                    @php
                        $subTypeId = $batch->parameters['subscription_type_id'] ?? null;
                        $subDetailId = $batch->parameters['subscription_detail_id'] ?? null;
                        $subTypeModel = $subTypeId ? \App\Models\SubscriptionType::find($subTypeId) : null;
                        $subDetailModel = $subDetailId ? \App\Models\SubscriptionDetail::find($subDetailId) : null;
                    @endphp
                    | السنة: <strong class="text-primary">{{ $batch->parameters['year'] ?? '-' }}</strong>
                    | النوع: <span class="badge bg-primary">{{ $subTypeModel?->name ?? 'الاشتراكات الثابتة' }}</span>
                    | البند: <span class="badge bg-warning text-dark">{{ $subDetailModel?->name ?? 'المرتب الأساسي' }}</span>
                @endif
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('migration.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                ← العودة لسجل الدفعات
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-check-circle fs-5"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-exclamation-triangle fs-5"></i>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <!-- 4 Diagnostic Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3 bg-white">
                <span class="text-muted small fw-bold d-block mb-1">إجمالي السطور المحللة</span>
                <h2 class="fw-bold mb-0 text-dark">{{ number_format($batch->total_rows) }}</h2>
                <small class="text-muted">سطر بملف الإكسيل</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3 bg-white border-start border-success border-4">
                <span class="text-success small fw-bold d-block mb-1">الصفوف السليمة 100% ✅</span>
                <h2 class="fw-bold mb-0 text-success">{{ number_format($batch->valid_rows) }}</h2>
                <small class="text-muted">جاهزة للترحيل للإنتاج</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3 bg-white border-start border-warning border-4">
                <span class="text-warning small fw-bold d-block mb-1">صفوف بها تحذيرات ⚠️</span>
                <h2 class="fw-bold mb-0 text-warning">{{ number_format($batch->warning_rows) }}</h2>
                <small class="text-muted">غير مانعة للترحيل</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3 bg-white border-start border-danger border-4">
                <span class="text-danger small fw-bold d-block mb-1">الصفوف المرفوضة ❌</span>
                <h2 class="fw-bold mb-0 text-danger">{{ number_format($batch->invalid_rows) }}</h2>
                <small class="text-muted">تحوي أخطاء بيانات تمنع ترحيلها</small>
            </div>
        </div>
    </div>

    <!-- Guidance Alert for 100% Rejected / Non-matching Rows -->
    @if($batch->valid_rows == 0 && $batch->invalid_rows > 0 && !in_array($batch->status, ['committed', 'partially_committed']))
        <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-3 mb-4 p-3 rounded-3">
            <i class="fas fa-triangle-exclamation fs-2 text-warning flex-shrink-0"></i>
            <div>
                <h6 class="fw-bold mb-1 text-dark">
                    تنبيه تدقيق جنائي: كافة سطور هذا الملف ({{ number_format($batch->invalid_rows) }} سطر) تم استبعادها لعدم توافر الشروط النظامية
                </h6>
                <div class="small text-muted">
                    @if($batch->migration_type === 'loans')
                        <strong>السبب الأبرز:</strong> الأرقام القومية للعملاء غير مسجلة في قاعدة بيانات الأعضاء الحالية. يقتضي النظام استيراد واعتماد <strong>سجل الأعضاء</strong> أولاً ليتمكن من ربط القروض والتسويات بأصحابها قانونياً. <em>(بعد اعتماد الأعضاء، يمكنك الضغط على زر "إعادة فحص الدفعة ومطابقة الأعضاء الجدد" أدناه وسيتم ربطهم فوراً دون الحاجة لإعادة رفع الملف!)</em>.
                    @elseif($batch->migration_type === 'subscriptions')
                        <strong>السبب الأبرز:</strong> الأرقام القومية غير موجودة بسجل الأعضاء الحالي. يرجى ترحيل <strong>سجل الأعضاء</strong> أولاً لإتاحة ربط الاشتراكات الشهرية بهم، ثم الضغط على "إعادة فحص الدفعة" لمطابقتهم تلقائياً.
                    @else
                        يرجى تنزيل تقرير الأخطاء بالزر المخصص أدناه لمراجعة كافة الأسباب وتصحيحها في الملف ثم إعادة رفعه.
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Action Toolbar & Decision Panel -->
    <div class="card border-0 shadow-sm mb-4 bg-light">
        <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold small text-muted">تصفية العرض:</span>
                <div class="btn-group btn-group-sm">
                    <a href="{{ route('migration.show', [$batch->id, 'status' => 'all']) }}" class="btn {{ $filter === 'all' ? 'btn-dark' : 'btn-outline-dark' }}">
                        الكل ({{ $batch->total_rows }})
                    </a>
                    <a href="{{ route('migration.show', [$batch->id, 'status' => 'valid']) }}" class="btn {{ $filter === 'valid' ? 'btn-success' : 'btn-outline-success' }}">
                        السليمة فقط ({{ $batch->valid_rows }})
                    </a>
                    <a href="{{ route('migration.show', [$batch->id, 'status' => 'error']) }}" class="btn {{ $filter === 'error' ? 'btn-danger' : 'btn-outline-danger' }}">
                        الأخطاء المرفوضة ({{ $batch->invalid_rows }})
                    </a>
                    <a href="{{ route('migration.show', [$batch->id, 'status' => 'warning']) }}" class="btn {{ $filter === 'warning' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' }}">
                        التحذيرات ({{ $batch->warning_rows }})
                    </a>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($batch->invalid_rows > 0)
                    <a href="{{ route('migration.errors', $batch->id) }}" class="btn btn-outline-danger btn-sm fw-bold">
                        <i class="fas fa-file-excel me-1"></i> تنزيل تقرير الأخطاء لمراجعتها ورقياً
                    </a>
                @endif

                @if(!in_array($batch->status, ['committed']) && $batch->invalid_rows > 0)
                    <form action="{{ route('migration.recheck', $batch->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm fw-bold" title="إعادة فحص الصفوف المرفوضة ومطابقتها مع أحدث بيانات الأعضاء في النظام">
                            <i class="fas fa-sync-alt me-1"></i> إعادة فحص الدفعة ومطابقة الأعضاء
                        </button>
                    </form>
                @endif

                @if(!in_array($batch->status, ['committed', 'partially_committed']) && ($batch->valid_rows > 0 || $batch->warning_rows > 0))
                    <form action="{{ route('migration.commit', $batch->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من اعتماد وترحيل الصفوف السليمة إلى قاعدة البيانات الحية؟ هذا الإجراء سيحدث القيود وسجلات الإنتاج.');">
                        @csrf
                        <input type="hidden" name="skip_errors" value="1">
                        <button type="submit" class="btn btn-success btn-sm fw-bold shadow-sm px-3">
                            <i class="fas fa-check-double me-1"></i> اعتماد وترحيل السليم إلى قاعدة البيانات الحية
                        </button>
                    </form>
                @endif

                @if(!in_array($batch->status, ['committed', 'partially_committed']))
                    <form action="{{ route('migration.cancel', $batch->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من إلغاء وحذف هذه الدفعة من منطقة الانتظار؟');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-trash me-1"></i> إلغاء الدفعة
                        </button>
                    </form>
                @else
                    <span class="badge bg-success fs-6 py-2 px-3 shadow-sm">
                        <i class="fas fa-circle-check me-1"></i> تم الاعتماد والترحيل لقاعدة البيانات الحية بنجاح
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Rows Inspection Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark"><i class="fas fa-table me-2"></i>تفاصيل فحص السطور (عرض {{ $rows->count() }} من أصل {{ $rows->total() }})</span>
            <span class="small text-muted">الرقم القومي هو المعيار الأساسي للتحقق والربط</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 600px;">
                <table class="table table-bordered table-striped table-hover align-middle mb-0 text-center">
                    <thead class="table-dark sticky-top small">
                        <tr>
                            <th style="width: 50px;">السطر</th>
                            <th style="width: 140px;">الرقم القومي</th>
                            <th style="width: 110px;">حالة الفحص</th>
                            <th class="text-start">البيانات المستخرجة والمطهرة</th>
                            <th class="text-start">تقرير الملاحظات والتوجيهات</th>
                            <th style="width: 90px;">حالة الترحيل</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($rows as $r)
                            @php
                                $statusClass = match($r->validation_status) {
                                    'valid' => 'table-success-subtle',
                                    'warning' => 'table-warning-subtle',
                                    'error' => 'table-danger-subtle',
                                    default => ''
                                };
                            @endphp
                            <tr class="{{ $statusClass }}">
                                <td class="fw-bold text-muted">{{ $r->row_index }}</td>
                                <td class="font-monospace fw-bold text-dark">
                                    {{ $r->national_id ?: 'غير محدد' }}
                                </td>
                                <td>
                                    @switch($r->validation_status)
                                        @case('valid')
                                            <span class="badge bg-success">سليم ✅</span>
                                            @break
                                        @case('warning')
                                            <span class="badge bg-warning text-dark">تحذير ⚠️</span>
                                            @break
                                        @case('error')
                                            <span class="badge bg-danger">مرفوض ❌</span>
                                            @break
                                    @endswitch
                                </td>
                                <td class="text-start pe-2">
                                    @if(!empty($r->parsed_data))
                                        <div class="d-flex flex-wrap gap-2 text-dark">
                                            @if(isset($r->parsed_data['name']))
                                                <span>الاسم: <strong>{{ $r->parsed_data['name'] }}</strong></span>
                                            @endif
                                            @if(isset($r->parsed_data['birth_date']))
                                                <span class="text-muted">الميلاد: <code>{{ $r->parsed_data['birth_date'] }}</code></span>
                                            @endif
                                            @if(isset($r->parsed_data['basic_salary']))
                                                <span class="text-primary">الأجر: <strong>{{ number_format($r->parsed_data['basic_salary'], 2) }} ج.م</strong></span>
                                            @endif
                                            @if(isset($r->parsed_data['loan_amount']))
                                                <span>أصل القرض: <strong>{{ number_format($r->parsed_data['loan_amount'], 2) }}</strong> | المتبقي: <strong class="text-danger">{{ number_format($r->parsed_data['remaining_balance'], 2) }}</strong></span>
                                            @endif
                                            @if(isset($r->parsed_data['months']))
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                        <i class="fas fa-layer-group me-1"></i>{{ $r->parsed_data['type_name'] ?? 'الاشتراكات الثابتة' }} &rsaquo; {{ $r->parsed_data['detail_name'] ?? 'المرتب الأساسي' }}
                                                    </span>
                                                    <span class="badge bg-light text-secondary border">
                                                        {{ count(array_filter($r->parsed_data['months'], fn($v) => (float)$v > 0)) }} شهراً مسدداً
                                                    </span>
                                                    <span class="fw-bold text-success small">
                                                        إجمالي: {{ number_format(array_sum($r->parsed_data['months']), 2) }} ج.م
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted fst-italic">تعذر استخراج البيانات للسطر</span>
                                    @endif
                                </td>
                                <td class="text-start pe-2">
                                    @if(!empty($r->validation_messages))
                                        @foreach($r->validation_messages as $msg)
                                            <div class="{{ ($msg['type'] ?? '') === 'error' ? 'text-danger fw-bold' : 'text-warning text-dark' }} small mb-1">
                                                <i class="fas {{ ($msg['type'] ?? '') === 'error' ? 'fa-times-circle' : 'fa-exclamation-triangle' }} me-1"></i>
                                                {{ $msg['text'] }}
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-success small"><i class="fas fa-check-circle me-1"></i>مطابق للمعايير القياسية دون ملاحظات</span>
                                    @endif
                                </td>
                                <td>
                                    @if($r->is_committed)
                                        <span class="badge bg-success">تم الترحيل</span>
                                    @else
                                        <span class="badge bg-secondary">بالانتظار</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-muted py-4">
                                    لا توجد سطور مطابقة لشرط التصفية المحدد.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($rows->hasPages())
                <div class="p-3 border-top">
                    {{ $rows->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Commit Processing Loading Overlay -->
<div id="migrationCommitOverlay" class="d-none position-fixed top-0 start-0 w-100 h-100 flex-column justify-content-center align-items-center" style="background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(6px); z-index: 99999;">
    <div class="card border-0 shadow-lg text-center p-4 bg-white rounded-4" style="max-width: 480px; width: 90%;">
        <div class="mb-3">
            <div class="spinner-border text-success" style="width: 3.5rem; height: 3.5rem; border-width: 0.35em;" role="status">
                <span class="visually-hidden">جاري الترحيل والاعتماد...</span>
            </div>
        </div>
        <h5 class="fw-bold text-dark mb-1">جاري ترحيل واعتماد السجلات السليمة</h5>
        <p class="text-muted small mb-3">
            يتم الآن كتابة وتجميد السجلات في قاعدة البيانات الحية، وتحديث القيود المحاسبية وسجلات الإنتاج ذرياً (DB Transaction)...
        </p>

        <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded-3 text-muted small">
            <span><i class="fas fa-clock me-1 text-warning"></i> الوقت المنقضي:</span>
            <span id="commitTimer" class="fw-bold font-monospace text-success">00:00</span>
        </div>

        <div class="x-small text-danger mt-3">
            <i class="fas fa-triangle-exclamation me-1"></i> عملية مالية ذرية قيد التنفيذ - يرجى عدم مقاطعة المتصفح.
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const commitOverlay = document.getElementById('migrationCommitOverlay');
    const commitTimer = document.getElementById('commitTimer');
    const commitForm = document.querySelector('form[action*="commit"]');

    if (commitForm) {
        commitForm.addEventListener('submit', function () {
            const submitBtn = commitForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> جاري الترحيل...';
            }

            if (commitOverlay) {
                commitOverlay.classList.remove('d-none');
                commitOverlay.classList.add('d-flex');

                let seconds = 0;
                setInterval(function () {
                    seconds++;
                    const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
                    const secs = String(seconds % 60).padStart(2, '0');
                    if (commitTimer) commitTimer.textContent = `${mins}:${secs}`;
                }, 1000);
            }
        });
    }
});
</script>
@endpush
@endsection

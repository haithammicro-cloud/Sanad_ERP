@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">
    
    <!-- الترويسة وأزرار التحكم -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-balance-scale text-primary me-2"></i>حصر وتسوية فروق الميزة التأمينية لقرارات الرقابة المالية (أثر رجعي)
            </h3>
            <p class="text-muted mb-0">
                حصر ومتابعة الحالات التي صُرفت لها ميزة تأمينية خلال الفترة الانتقالية بين تاريخ سريان اللائحة وتاريخ صدور قرار الهيئة العامة للرقابة المالية
            </p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-dark fw-bold d-print-none">
                <i class="fas fa-print me-1"></i> طباعة كشف المسير
            </button>
            <a href="{{ route('benefits.claims.index') }}" class="btn btn-secondary fw-bold d-print-none">
                ← قائمة المطالبات
            </a>
        </div>
    </div>

    <!-- شريط اختيار القرار اللائحي أو قرار تعديل الأجور بأثر رجعي -->
    <div class="card shadow-sm border-0 mb-4 bg-white d-print-none">
        <div class="card-body">
            <form action="{{ route('benefits.claims.retroactive') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold text-dark">قرار تعديل وعاء الأجر الوظيفي بأثر رجعي:</label>
                    <select name="salary_update_id" class="form-select fw-bold" onchange="this.form.elements['bylaw_version_id'].value=''; this.form.submit();">
                        <option value="">-- اختر قرار تعديل الأجور (إن وجد) --</option>
                        @foreach($retroactiveSalaryUpdates ?? collect() as $su)
                            <option value="{{ $su->id }}" {{ isset($selectedSalaryUpdate) && $selectedSalaryUpdate->id == $su->id ? 'selected' : '' }}>
                                {{ $su->title }} ({{ $su->decision_number ?: 'قرار معتمد' }}) - سريان: {{ \Carbon\Carbon::parse($su->effective_date)->format('Y-m-d') }} | اعتماد: {{ \Carbon\Carbon::parse($su->approval_date)->format('Y-m-d') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold text-dark">أو الإصدار اللائحي الصادر بأثر رجعي:</label>
                    <select name="bylaw_version_id" class="form-select fw-bold" onchange="this.form.elements['salary_update_id'].value=''; this.form.submit();">
                        <option value="">-- اختر إصدار لائحي --</option>
                        @foreach($retroactiveVersions as $rVer)
                            <option value="{{ $rVer->id }}" {{ $selectedVersion && $selectedVersion->id == $rVer->id ? 'selected' : '' }}>
                                الإصدار رقم ({{ $rVer->version_no }}) - سريان: {{ $rVer->effective_from->format('Y-m-d') }} | اعتماد رقابي: {{ $rVer->approval_date->format('Y-m-d') }} - [{{ $rVer->legal_reference ?: $rVer->reason }}]
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    @can('settings.rules.manage')
                    <a href="{{ route('settings.fund.index', ['tab' => 'bylaws']) }}" target="_blank" class="btn btn-outline-primary w-100 fw-bold">
                        <i class="fas fa-cog me-1"></i> إدارة القرارات بالإعدادات
                    </a>
                    @endcan
                </div>
            </form>
        </div>
    </div>

    @if($selectedVersion || ($selectedSalaryUpdate ?? null))
    <!-- بطاقة تفاصيل الفترة الانتقالية للقرار المعتمد -->
    <div class="card shadow-sm border-0 mb-4 bg-white border-start border-primary border-4">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">رقم القرار والسند الرقابي</small>
                    @if($selectedVersion)
                        <h6 class="fw-bold text-dark mt-1 mb-0">
                            الإصدار {{ $selectedVersion->version_no }}
                            @if($selectedVersion->decision_number) - {{ $selectedVersion->decision_number }}@endif
                        </h6>
                        <small class="text-muted">{{ $selectedVersion->legal_reference ?: $selectedVersion->reason }}</small>
                    @else
                        <h6 class="fw-bold text-dark mt-1 mb-0">
                            {{ $selectedSalaryUpdate->title }}
                            @if($selectedSalaryUpdate->decision_number) ({{ $selectedSalaryUpdate->decision_number }})@endif
                        </h6>
                        <small class="text-muted">{{ $selectedSalaryUpdate->legal_reference ?: 'قرار تعديل أجر وظيفي بأثر رجعي' }}</small>
                    @endif
                </div>
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">الفترة الانتقالية للأثر الرجعي</small>
                    <div class="mt-1 font-monospace">
                        من: <strong class="text-primary">{{ $windowFrom ?? ($selectedVersion?->effective_from?->format('Y-m-d')) }}</strong><br>
                        إلى: <strong class="text-danger">{{ $windowTo ?? ($selectedVersion?->approval_date?->format('Y-m-d') ?? '---') }}</strong>
                    </div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">عدد الحالات المحصورة بالفترة</small>
                    <h4 class="fw-bold text-dark mt-1 font-monospace">{{ $eligibleClaims->count() }} حالة</h4>
                </div>
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">إجمالي فروق الميزة المستحقة</small>
                    <h4 class="fw-bold text-success mt-1 font-monospace">{{ number_format($totalDifference, 2) }} ج.م</h4>
                    <small class="text-muted">المنصرف سابقاً: {{ number_format($totalOriginal, 2) }} ج.م</small>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول الحالات المحصورة وتفاصيل الفروق -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
            <span><i class="fas fa-users me-2"></i>كشف حصر المستحقين لفروق الميزة التأمينية بأثر رجعي</span>
            <span class="badge bg-light text-dark font-monospace fs-6">{{ $eligibleClaims->count() }} عضو</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover text-center align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 3%;">م</th>
                            <th>كود العضو</th>
                            <th>اسم العضو</th>
                            <th>تاريخ الخروج</th>
                            <th>المنصرف فعلياً (أصلي)</th>
                            <th>المستحق اللائحي القديم</th>
                            <th>فحص الصرف التاريخي</th>
                            <th>الاستحقاق بالقرار الجديد</th>
                            <th>الفارق المستحق (فروق)</th>
                            <th>حالة صرف الفروق</th>
                            <th class="d-print-none" style="width: 12%;">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($eligibleClaims as $idx => $claim)
                        @php
                            $diff = $claim->retro_diff_data['difference_due'] ?? 0;
                            $hasPaidAdj = $claim->adjustmentClaims->where('status', 'paid')->isNotEmpty();
                            $hasPendingAdj = $claim->adjustmentClaims->where('status', 'submitted')->isNotEmpty();
                            $auditStat = $claim->retro_diff_data['audit_status'] ?? 'exact';
                            $auditVar = $claim->retro_diff_data['audit_variance'] ?? 0;
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $idx + 1 }}</td>
                            <td class="font-monospace fw-bold">{{ $claim->member->employee_id ?? $claim->member->code ?? '---' }}</td>
                            <td class="fw-bold text-start ps-3">{{ $claim->member->name }}</td>
                            <td class="font-monospace">{{ $claim->settlement_date ? $claim->settlement_date->format('Y-m-d') : '---' }}</td>
                            <td class="font-monospace fw-bold text-primary">{{ number_format($claim->retro_diff_data['original_paid_amount'] ?? $claim->calculated_amount, 2) }} ج.م</td>
                            <td class="font-monospace text-muted">{{ number_format($claim->retro_diff_data['theoretical_old_amount'] ?? ($claim->retro_diff_data['original_paid_amount'] ?? $claim->calculated_amount), 2) }} ج.م</td>
                            <td>
                                @if($auditStat === 'exact')
                                    <span class="badge bg-success bg-opacity-75"><i class="fas fa-check-circle me-1"></i>مطابق لائحياً</span>
                                @elseif($auditStat === 'overpaid')
                                    <span class="badge bg-danger" title="تم صرف زيادة في الماضي بالخطأ قدرها {{ number_format($auditVar, 2) }} ج.م، تم خصمها من الفروق">
                                        ⚠️ صرف زيادة (+{{ number_format($auditVar, 2) }})
                                    </span>
                                @elseif($auditStat === 'underpaid')
                                    <span class="badge bg-warning text-dark" title="تم صرف عجز في الماضي بالخطأ قدره {{ number_format(abs($auditVar), 2) }} ج.م، تم إضافته للفروق">
                                        ⚠️ صرف عجز (-{{ number_format(abs($auditVar), 2) }})
                                    </span>
                                @endif
                            </td>
                            <td class="font-monospace fw-bold text-dark">{{ number_format($claim->retro_diff_data['new_calculated_amount'] ?? 0, 2) }} ج.م</td>
                            <td class="font-monospace fw-bold {{ $diff > 0 ? 'text-success' : 'text-muted' }}">
                                {{ number_format($diff, 2) }} ج.م
                            </td>
                            <td>
                                @if($hasPaidAdj)
                                    <span class="badge bg-success">✅ تم صرف الفروق</span>
                                @elseif($hasPendingAdj)
                                    <span class="badge bg-warning text-dark">⏳ مطالبة فروق قيد المراجعة</span>
                                @elseif($diff > 0)
                                    <span class="badge bg-danger">مستحق لم يصرف بعد</span>
                                @else
                                    <span class="badge bg-secondary">لا توجد فروق</span>
                                @endif
                            </td>
                            <td class="d-print-none">
                                @if(!$hasPaidAdj && !$hasPendingAdj && $diff > 0)
                                    <a href="{{ route('benefits.claims.adjustments.create', $claim->id) }}" class="btn btn-sm btn-success fw-bold py-1 px-2" title="إنشاء مطالبة تسوية الفروق">
                                        + تسوية الفروق
                                    </a>
                                @else
                                    <a href="{{ route('benefits.claims.show', $claim->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2 fw-bold" title="عرض تفاصيل المطالبة">
                                        عرض الملف
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="py-4 text-muted">
                                <i class="fas fa-check-circle text-success fs-3 d-block mb-2"></i>
                                لا توجد حالات خرجت وصُرفت لها ميزة في هذه الفترة الانتقالية أو تم صرف كافة الفروق المستحقة.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($eligibleClaims->isNotEmpty())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-end px-3">الإجمالـــــــــــــي:</td>
                            <td class="font-monospace text-primary">{{ number_format($totalOriginal, 2) }} ج.م</td>
                            <td colspan="2" class="text-muted small">مراجعة تدقيق جنائي</td>
                            <td class="font-monospace text-dark">{{ number_format($totalOriginal + $totalDifference, 2) }} ج.م</td>
                            <td class="font-monospace text-success">{{ number_format($totalDifference, 2) }} ج.م</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
    @else
    <div class="alert alert-info py-4 text-center shadow-sm border-0">
        <i class="fas fa-info-circle fs-3 text-info d-block mb-2"></i>
        يرجى اختيار إصدار لائحى من القائمة أعلاه لاستعراض كشف الحالات المستحقة للفروق بالأثر الرجعي.
    </div>
    @endif

    <div class="d-none d-print-block mt-4">
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_BENEFITS])
    </div>

</div>

<style>
@media print {
    @page { size: A4 landscape; margin: 10mm; }
    * { box-sizing: border-box; }
    .container, .container-fluid, .card, .card-body {
        max-width: 100% !important;
        width: 100% !important;
        overflow: visible !important;
        box-shadow: none !important;
    }
    .table-responsive { overflow: visible !important; }
    .badge { white-space: normal !important; max-width: 100% !important; }
    tr, .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
}
</style>
@endsection

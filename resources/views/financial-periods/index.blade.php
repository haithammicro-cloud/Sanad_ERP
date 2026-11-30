@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-calendar-alt text-primary me-2"></i>الفترات والسنوات المالية
            </h4>
            <small class="text-muted">إدارة السنوات المالية وضوابط الإقفال السنوي وترحيل الأرصدة</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('monthly_closings.index') }}" class="btn btn-sm btn-outline-info fw-bold px-3">
                <i class="fas fa-calendar-check me-1"></i> دورة الإقفال الشهري
            </a>
            <a href="{{ route('financial-periods.create') }}" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-plus me-1"></i> فتح سنة مالية جديدة
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger py-2 fw-bold shadow-sm">{{ $errors->first() }}</div> @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-dark text-white fw-bold py-2 px-3 small">
            <i class="fas fa-list me-1"></i> سجل السنوات والفترات المحاسبية
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm mb-0 text-center align-middle" style="font-size: 0.9rem;">
                    <thead class="table-light align-middle text-nowrap">
                        <tr>
                            <th style="width: 12%;">السنة المالية</th>
                            <th style="width: 16%;">تاريخ البداية</th>
                            <th style="width: 16%;">تاريخ النهاية</th>
                            <th style="width: 14%;">الحالة السنوية</th>
                            <th style="width: 18%;">الإقفال الشهري (12 شهراً)</th>
                            <th style="width: 24%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($periods as $period)
                        <tr>
                            <td class="fw-bold fs-6 font-monospace text-primary">{{ $period->year }}</td>
                            <td>{{ $period->starts_at ? \Carbon\Carbon::parse($period->starts_at)->format('Y-m-d') : ($period->start_date ? \Carbon\Carbon::parse($period->start_date)->format('Y-m-d') : '---') }}</td>
                            <td>{{ $period->ends_at ? \Carbon\Carbon::parse($period->ends_at)->format('Y-m-d') : ($period->end_date ? \Carbon\Carbon::parse($period->end_date)->format('Y-m-d') : '---') }}</td>
                            <td>
                                @if($period->status === 'closed')
                                    <span class="badge bg-danger px-2 py-1"><i class="fas fa-lock me-1"></i> مقفلة ومعتمدة</span>
                                @else
                                    <span class="badge bg-success px-2 py-1"><i class="fas fa-lock-open me-1"></i> مفتوحة للعمليات</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $mTotal = $period->monthly_closings_count ?? 0;
                                    $mClosed = $period->closed_months_count ?? 0;
                                @endphp
                                @if($mTotal == 0)
                                    <span class="badge bg-secondary mb-1">غير مهيأة (0/12)</span>
                                    <div>
                                        <a href="{{ route('monthly_closings.index', ['year' => $period->year]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.78rem;" title="تهيئة وإدارة شهور هذه السنة">
                                            <i class="fas fa-calendar-plus me-1"></i> تهيئة الشهور
                                        </a>
                                    </div>
                                @else
                                    <span class="badge {{ $mClosed == 12 ? 'bg-success' : 'bg-info text-dark' }} mb-1">
                                        {{ $mClosed }} / 12 شهر مقفل
                                    </span>
                                    <div>
                                        <a href="{{ route('monthly_closings.index', ['year' => $period->year]) }}" class="btn btn-sm btn-outline-info py-0 px-2" style="font-size: 0.78rem;" title="استعراض شهور السنة">
                                            <i class="fas fa-calendar-alt me-1"></i> إدارة الشهور ({{ 12 - $mClosed }} مفتوح)
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="p-1">
                                <div class="d-flex justify-content-center align-items-center gap-1">
                                    @if($period->status !== 'closed')
                                        <!-- زر القيد الافتتاحي -->
                                        <a href="{{ route('journal_entries.create', ['type' => 'opening', 'period_id' => $period->id, 'year' => $period->year, 'date' => $period->starts_at ? \Carbon\Carbon::parse($period->starts_at)->format('Y-m-d') : $period->year . '-01-01']) }}" class="btn btn-sm btn-warning text-dark fw-bold py-1 px-2" style="font-size: 0.82rem;" title="تسجيل القيد الافتتاحي لهذه السنة المالية">
                                            <i class="fas fa-balance-scale me-1"></i> القيد الافتتاحي
                                        </a>
                                    @else
                                        <!-- زر الحزمة المالية الشاملة والقيود -->
                                        <a href="{{ route('financial-periods.dossier', $period->id) }}" class="btn btn-sm btn-primary fw-bold py-1 px-2" style="font-size: 0.82rem;" title="الحزمة المالية الشاملة للميزانية والقيود الختامية">
                                            <i class="fas fa-file-invoice-dollar me-1"></i> الحزمة والقيود
                                        </a>
                                    @endif

                                    <!-- زر معالج الإقفال المالي السنوي -->
                                    <a href="{{ route('financial-periods.closing', $period->id) }}" class="btn btn-sm {{ $period->status == 'closed' ? 'btn-outline-danger' : 'btn-success' }} fw-bold py-1 px-2" style="font-size: 0.82rem;" title="معالج إقفال السنة المالية">
                                        <i class="fas fa-lock me-1"></i> {{ $period->status == 'closed' ? 'تفاصيل الإقفال' : 'إقفال السنة' }}
                                    </a>

                                    <!-- زر التعديل -->
                                    <a class="btn btn-sm btn-outline-primary fw-bold py-1 px-2" style="font-size: 0.82rem;" href="{{ route('financial-periods.edit', $period) }}">
                                        <i class="fas fa-edit me-1"></i> تعديل
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted fw-bold">لا توجد فترات مالية مسجلة حتى الآن.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
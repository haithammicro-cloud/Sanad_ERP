@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-calendar-check text-primary me-2"></i>إغلاق الشهور المحاسبية والدورة المستندية
            </h3>
            <p class="text-muted mb-0">قفل الحركات المالية شهرياً، اعتماد ملخص الشهر وقيوده، وتوليد ملف الإغلاق المعتمد</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <form method="GET" action="{{ route('monthly_closings.index') }}" class="d-flex align-items-center gap-2">
                <label class="fw-bold text-dark small mb-0">السنة المالية:</label>
                <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('financial-periods.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-clock"></i> الفترات المالية السنوية
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-3 bg-light">
        <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-info-circle text-primary fs-5"></i>
                <div>
                    <span class="fw-bold text-dark">حالة السنة المالية ({{ $year }}):</span>
                    @if(isset($financialPeriod) && $financialPeriod)
                        @if($financialPeriod->status === 'closed')
                            <span class="badge bg-danger"><i class="fas fa-lock me-1"></i> مقفلة ومعتمدة سنوياً</span>
                        @else
                            <span class="badge bg-success"><i class="fas fa-lock-open me-1"></i> مفتوحة للعمليات السنوية</span>
                        @endif
                        <span class="text-muted small ms-2">
                            (من {{ $financialPeriod->starts_at ? \Carbon\Carbon::parse($financialPeriod->starts_at)->format('Y-m-d') : $year . '-01-01' }} إلى {{ $financialPeriod->ends_at ? \Carbon\Carbon::parse($financialPeriod->ends_at)->format('Y-m-d') : $year . '-12-31' }})
                        </span>
                    @else
                        <span class="badge bg-secondary">غير مسجلة في الفترات المالية السنوية</span>
                    @endif
                </div>
            </div>
            <div>
                <span class="badge bg-dark py-1 px-2">
                    {{ $closings->where('status', 'closed')->count() }} / {{ $closings->count() ?: 12 }} شهر مقفل
                </span>
            </div>
        </div>
    </div>

    <div class="row g-3">
        @if($closings->isEmpty())
            <div class="col-12">
                <div class="card border-0 shadow-sm p-4 text-center">
                    <div class="py-3">
                        <i class="fas fa-calendar-times text-warning fa-3x mb-3"></i>
                        <h5 class="fw-bold text-dark mb-2">لا توجد شهور محاسبية مسجلة لسنة ({{ $year }})</h5>
                        @if(isset($financialPeriod) && $financialPeriod && $financialPeriod->status === 'open')
                            <p class="text-muted mb-2">
                                السنة المالية <strong>{{ $year }}</strong> مسجلة ومفتوحة للعمليات بالنظام، ولكن لم يتم توليد بطاقات الشهور الـ 12 للإقفال الشهري بعد.
                            </p>
                            <p class="small text-muted mb-3">اضغط على الزر أدناه لتهيئة الشهور الـ 12 وبدء دورة الرقابة والإقفال الشهري.</p>
                        @else
                            <p class="text-muted mb-3">لم يتم تهيئة شهور هذه السنة المالية بعد. اضغط أدناه لتهيئة الشهور وبدء دورة العمليات والإقفال الشهري.</p>
                        @endif
                        @can('financial_period.close')
                        <form method="POST" action="{{ route('monthly_closings.initialize') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="year" value="{{ $year }}">
                            <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm">
                                <i class="fas fa-calendar-plus me-1"></i> تهيئة شهور سنة {{ $year }} (12 شهراً)
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
        @endif

        @php
            $arabicMonths = [
                1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
                5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
                9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
            ];
        @endphp

        @foreach($closings as $closing)
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 {{ $closing->status == 'closed' ? 'border-top border-4 border-success' : 'border-top border-4 border-warning' }}">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="fas fa-calendar-alt text-primary me-1"></i>
                            شهر {{ $closing->month }} - {{ $arabicMonths[$closing->month] ?? '' }} {{ $closing->year }}
                        </h5>
                        @if($closing->status == 'closed')
                            <span class="badge bg-success fs-6"><i class="fas fa-lock me-1"></i> مغلق ومعتمد</span>
                        @else
                            <span class="badge bg-warning text-dark fs-6"><i class="fas fa-lock-open me-1"></i> مفتوح للعمليات</span>
                        @endif
                    </div>

                    <p class="small text-muted mb-2">
                        الفترة: من <strong>{{ $closing->starts_at->format('Y/m/d') }}</strong> إلى <strong>{{ $closing->ends_at->format('Y/m/d') }}</strong>
                    </p>

                    @if($closing->status == 'closed')
                        <div class="p-2 bg-light rounded small mb-3 border">
                            <div class="text-success fw-bold"><i class="fas fa-check-circle"></i> تم الإقفال بتاريخ: {{ $closing->closed_at?->format('Y/m/d H:i') }}</div>
                            <div class="text-muted">المسؤول: {{ $closing->closedByUser->name ?? 'مدير النظام' }}</div>
                            @if(!empty($closing->summary_data['cash_flow']))
                                <div class="mt-1 text-primary fw-bold">
                                    صافي التدفق: {{ number_format($closing->summary_data['cash_flow']['net_flow'] ?? 0, 2) }} ج.م
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-2 bg-warning bg-opacity-10 rounded small mb-3 text-dark border border-warning-subtle">
                            <i class="fas fa-info-circle text-warning"></i> الشهر قيد التشغيل وتلقي الاشتراكات، مذكرات القروض والمزايا.
                        </div>
                    @endif

                    <div class="d-flex gap-2">
                        <a href="{{ route('monthly_closings.show', $closing) }}" class="btn btn-sm {{ $closing->status == 'closed' ? 'btn-outline-primary' : 'btn-primary' }} flex-grow-1 fw-bold">
                            {{ $closing->status == 'closed' ? 'عرض فحص الإغلاق' : '⚡ فحص وإغلاق الشهر' }}
                        </a>

                        @if($closing->status == 'closed')
                            <a href="{{ route('monthly_closings.print', $closing) }}" target="_blank" class="btn btn-sm btn-info text-white fw-bold" title="طباعة ملف الإغلاق">
                                🖨️ طباعة
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection

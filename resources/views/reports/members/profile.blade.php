@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
@include('reports.engine._chrome_top')

@php
    $data = $report->getProfileData($filters);
@endphp

@if(!$data)
    <div class="alert alert-warning text-center py-4">
        <i class="fas fa-exclamation-triangle fa-2x mb-2 d-block"></i>
        لم يتم العثور على بيانات العضو المطلوب. يرجى اختيار عضو صحيح من الفلاتر أعلاه.
    </div>
@else
@php $m = $data['member']; @endphp

<div class="mb-4">
    <!-- بطاقة رأس التقرير / ملخص الهوية -->
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #1A5276 0%, #154360 100%); color: #fff;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white text-primary mb-2 px-3 py-1 fw-bold fs-6">
                        رقم العضوية: {{ $m->code ?: "M-{$m->id}" }}
                    </span>
                    <h3 class="fw-bold mb-1">{{ $m->name }}</h3>
                    <p class="mb-0 opacity-75">
                        {{ $m->entity?->name ?: ($m->organization ?: 'جهة غير مسجلة') }}
                        — {{ $m->jobTitle?->name ?: ($m->job_title ?: 'الوظيفة غير مسجلة') }}
                    </p>
                </div>
                <div class="text-end">
                    <span class="badge {{ $m->status === 'active' ? 'bg-success' : 'bg-warning text-dark' }} px-3 py-2 fs-6 mb-2 d-inline-block">
                        {{ $m->status_name }}
                    </span>
                    <div class="small opacity-75">تاريخ الانضمام: {{ $m->join_date ? $m->join_date->format('Y-m-d') : 'غير مسجل' }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- شبكة المؤشرات المالية السريعة -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-primary">
                <small class="text-muted d-block mb-1">الأجر الوظيفي الحالي</small>
                <h4 class="fw-bold text-primary mb-0 font-monospace">{{ number_format($data['currentSalary'], 2) }} <span class="fs-6">ج.م</span></h4>
                <small class="text-muted mt-1 d-block">نسبة الاستقطاع: {{ $data['currentRate'] }}%</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-success">
                <small class="text-muted d-block mb-1">إجمالي الاشتراكات المسددة</small>
                <h4 class="fw-bold text-success mb-0 font-monospace">{{ number_format($data['totalPaidSubs'], 2) }} <span class="fs-6">ج.م</span></h4>
                <small class="text-muted mt-1 d-block">{{ $data['paidMonthsCount'] }} شهراً مسدداً</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-warning">
                <small class="text-muted d-block mb-1">السلف والقروض الممنوحة</small>
                <h4 class="fw-bold text-warning-emphasis mb-0 font-monospace">{{ number_format($data['totalLoansAmount'], 2) }} <span class="fs-6">ج.م</span></h4>
                <small class="text-muted mt-1 d-block">{{ $data['totalLoansCount'] }} قرض مسجل</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-info">
                <small class="text-muted d-block mb-1">المزايا التأمينية المنصرفة</small>
                <h4 class="fw-bold text-info mb-0 font-monospace">{{ number_format($data['totalClaimsAmount'], 2) }} <span class="fs-6">ج.م</span></h4>
                <small class="text-muted mt-1 d-block">{{ $data['claimsCount'] }} مطالبة مسجلة</small>
            </div>
        </div>
    </div>

    <!-- تفاصيل البيانات الشخصية والوظيفية -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <span class="fw-bold text-dark"><i class="fas fa-id-card text-primary me-2"></i> البيانات الشخصية والتوظيفية</span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped align-middle mb-0">
                        <tbody>
                            <tr>
                                <th style="width: 40%;" class="text-muted ps-3">الرقم القومي</th>
                                <td class="fw-bold font-monospace">{{ $m->national_id ?: 'غير مسجل' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted ps-3">تاريخ الميلاد والسن</th>
                                <td>{{ $m->birth_date ? $m->birth_date->format('Y-m-d') : 'غير مسجل' }} {{ $m->age ? "({$m->age} سنة)" : '' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted ps-3">النوع / الجنس</th>
                                <td>{{ $m->gender === 'female' ? 'أنثى' : ($m->gender === 'male' ? 'ذكر' : ($m->gender ?: 'غير مسجل')) }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted ps-3">جهة العمل الأصلية</th>
                                <td>{{ $m->entity?->name ?: ($m->organization ?: 'غير مسجل') }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted ps-3">الإدارة / القسم</th>
                                <td>{{ $m->departmentRef?->name ?: ($m->department ?: 'غير مسجل') }} / {{ $m->sectionRef?->name ?: ($m->section ?: 'غير مسجل') }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted ps-3">تاريخ التعيين بالهيئة</th>
                                <td>{{ $m->hiring_date ? $m->hiring_date->format('Y-m-d') : 'غير مسجل' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted ps-3">تاريخ بلوغ سن المعاش</th>
                                <td>{{ $m->legal_retirement_date ? $m->legal_retirement_date->format('Y-m-d') : 'غير مسجل' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ملخص الاشتراكات وتدرج الأجور -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark"><i class="fas fa-history text-success me-2"></i> تدرج الأجر الوظيفي</span>
                    <span class="badge bg-light text-muted border px-2 py-1">{{ $m->salaries->count() }} حركة مسجلة</span>
                </div>
                <div class="card-body p-0" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0 text-center">
                        <thead class="table-light small text-secondary sticky-top">
                            <tr>
                                <th>تاريخ السريان</th>
                                <th>الأجر الأساسي</th>
                                <th>سبب التعديل</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($m->salaries as $sal)
                                <tr>
                                    <td>{{ $sal->effective_from ? \Carbon\Carbon::parse($sal->effective_from)->format('Y-m-d') : ($sal->salary_date ? \Carbon\Carbon::parse($sal->salary_date)->format('Y-m-d') : '-') }}</td>
                                    <td class="font-monospace fw-bold text-primary">{{ number_format((float) $sal->basic_salary, 2) }} ج.م</td>
                                    <td class="small text-muted">{{ $sal->title ?: ($sal->reason ?: 'تعديل سنوي / ترقية') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-3 text-muted">لا توجد حركات أجر وظيفي مسجلة للعضو</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

</div>
@endsection

@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    
    <!-- الترويسة وأزرار التحكم -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-id-card text-primary me-2"></i>ملف العضو: {{ $member->name }}
            </h4>
            <small class="text-muted font-monospace">كود العضو: <strong>{{ $member->code }}</strong> | الرقم القومي: <strong>{{ $member->national_id }}</strong></small>
        </div>
        <div class="d-flex gap-2">
            @can('members.manage')
            <a href="{{ route('members.edit', ['member' => $member->id, 'redirect_to' => route('members.show', $member->id)]) }}" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-edit me-1"></i> تعديل بيانات العضو
            </a>
            @endcan
            <a href="{{ route('members.statement', $member->id) }}" class="btn btn-sm btn-outline-primary fw-bold px-3">
                <i class="fas fa-file-invoice-dollar me-1"></i> كشف الحساب
            </a>
            <a href="{{ route('members.index') }}" class="btn btn-sm btn-secondary fw-bold px-3">
                ← قائمة الأعضاء
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div> @endif

    <!-- بطاقة البيانات الأساسية للعضو (واضحة ومتناسقة) -->
    <div class="card border rounded-3 p-3 mb-4 shadow-sm bg-light">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 50px; height: 50px; font-size: 22px;">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h4 class="fw-bold text-dark mb-0">{{ $member->name }}</h4>
                        <span class="badge {{ $member->status == 'active' ? 'bg-success' : 'bg-danger' }}">
                            {{ $member->status == 'active' ? 'عضو نشط ومسدد' : 'غير نشط / منتهي' }}
                        </span>
                        @if($member->is_seconded)
                            <span class="badge bg-warning text-dark border border-warning">معار (سداد كامل 100%)</span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-3 text-muted small mt-1 flex-wrap">
                        <span>كود العضو: <strong class="text-dark font-monospace">{{ $member->employee_id ?: $member->code }}</strong></span>
                        <span>الرقم القومي: <strong class="text-dark font-monospace">{{ $member->national_id }}</strong></span>
                        <span>الوظيفة: <strong class="text-dark">{{ $member->jobTitleRef->name ?? ($member->job_title ?: 'موظف') }}</strong></span>
                    </div>
                </div>
            </div>
            <div class="text-md-end bg-white border rounded px-3 py-2 shadow-xs">
                <span class="text-muted small d-block mb-1">الأجر الوظيفي الحالي:</span>
                <strong class="fs-5 text-success font-monospace">{{ number_format($member->active_salary, 2) }} ج.م</strong>
                <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size: 0.75rem;">استقطاع {{ $member->deduction_percentage }}%</span>
            </div>
        </div>

        <div class="row g-2">
            <div class="col-md-3 col-sm-6">
                <div class="p-2 px-3 bg-white rounded border h-100">
                    <span class="text-muted d-block small mb-1"><i class="fas fa-birthday-cake text-danger me-1"></i> تاريخ الميلاد والسن:</span>
                    <strong class="text-dark font-monospace">{{ $member->birth_date ? $member->birth_date->format('Y/m/d') : '---' }}</strong>
                    <span class="badge bg-secondary-subtle text-dark border ms-1">{{ $member->age }} سنة</span>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="p-2 px-3 bg-white rounded border h-100">
                    <span class="text-muted d-block small mb-1"><i class="fas fa-briefcase text-secondary me-1"></i> تاريخ التعيين:</span>
                    <strong class="text-dark font-monospace">{{ $member->hiring_date ? $member->hiring_date->format('Y/m/d') : '---' }}</strong>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="p-2 px-3 bg-white rounded border h-100">
                    <span class="text-muted d-block small mb-1"><i class="fas fa-id-card-alt text-primary me-1"></i> تاريخ الاشتراك بالصندوق:</span>
                    <strong class="text-primary font-monospace">{{ $member->join_date ? $member->join_date->format('Y/m/d') : '---' }}</strong>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="p-2 px-3 bg-white rounded border h-100">
                    <span class="text-muted d-block small mb-1"><i class="fas fa-building text-info me-1"></i> جهة العمل / الإدارة:</span>
                    <strong class="text-dark">{{ $member->departmentRef->name ?? ($member->department ?: '---') }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- صندوق المرفقات والمستندات الإلكترونية الخاصة بالعضو -->
    @include('partials.attachments_card', ['model' => $member])

</div>
@endsection
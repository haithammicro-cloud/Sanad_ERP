@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">💼 بطاقة قيد القائم على إدارة الصندوق</h3>
            <p class="text-muted small mb-0">السجل التاريخي والتوثيقي للموظف: <strong class="text-dark">{{ $fundOperator->name }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('fund-operators.edit', $fundOperator->id) }}" class="btn btn-success fw-bold">
                <i class="fas fa-edit me-1"></i> تعديل البيانات
            </a>
            <a href="{{ route('fund-operators.index') }}" class="btn btn-outline-secondary fw-bold">
                <i class="fas fa-arrow-right me-1"></i> العودة للسجل
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Main Card -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; font-size: 1.5rem;">
                            💼
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $fundOperator->name }}</h4>
                            <span class="badge bg-success fs-6 mt-1">{{ $fundOperator->work_nature }}</span>
                        </div>
                    </div>
                    <div>
                        @if($fundOperator->is_active)
                            <span class="badge bg-success fs-6 px-3 py-2">على رأس العمل حالياً</span>
                        @else
                            <span class="badge bg-secondary fs-6 px-3 py-2">فترة عمل سابقة (منتهية)</span>
                        @endif
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">الرقم القومي (14 رقم)</div>
                                <div class="fs-5 fw-bold font-monospace text-dark">{{ $fundOperator->national_id }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">مدة العمل بالصندوق</div>
                                <div class="fs-5 fw-bold text-success">{{ $fundOperator->duration }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">تاريخ بداية العمل</div>
                                <div class="fw-bold font-monospace text-dark">{{ $fundOperator->start_date ? $fundOperator->start_date->format('Y-m-d') : '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">تاريخ نهاية العمل</div>
                                <div class="fw-bold font-monospace text-dark">{{ $fundOperator->end_date ? $fundOperator->end_date->format('Y-m-d') : 'مستمر حتى تاريخه' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">نوع التكليف / التعيين</div>
                                <div class="fw-bold text-dark">{{ $fundOperator->employment_type ?: 'غير محدد' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">بيانات الاتصال</div>
                                <div class="fw-bold text-dark font-monospace">
                                    {{ $fundOperator->phone ?: 'لا يوجد هاتف' }}
                                    @if($fundOperator->email)
                                        <div class="small text-muted">{{ $fundOperator->email }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Authorities -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-stamp text-warning me-2"></i> الصلاحيات والمسؤوليات الموكلة
                        </h6>

                        @if($fundOperator->authorities)
                            <div class="alert alert-light border p-3 text-dark" style="white-space: pre-line; line-height: 1.8;">
                                {{ $fundOperator->authorities }}
                            </div>
                        @else
                            <p class="text-muted fst-italic">لم يتم تسجيل صلاحيات تفصيلية مخصصة لهذا الموظف.</p>
                        @endif
                    </div>

                    <!-- Notes -->
                    @if($fundOperator->notes)
                        <div>
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-2">
                                <i class="fas fa-info-circle text-info me-2"></i> ملاحظات إدارية وتاريخية
                            </h6>
                            <p class="text-secondary small mb-0" style="white-space: pre-line;">{{ $fundOperator->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="col-lg-4">
            <!-- Member file linkage -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-light py-3 border-bottom">
                    <h6 class="card-title mb-0 fw-bold text-dark">
                        <i class="fas fa-link text-primary me-2"></i> الارتباط بملف عضوية الصندوق
                    </h6>
                </div>
                <div class="card-body p-3">
                    @if($fundOperator->member)
                        <div class="mb-2">
                            <span class="text-muted small d-block">الاسم بالصندوق:</span>
                            <span class="fw-bold">{{ $fundOperator->member->name }}</span>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted small d-block">كود العضوية:</span>
                            <span class="badge bg-secondary font-monospace">{{ $fundOperator->member->code }}</span>
                        </div>
                        <div class="mb-3">
                            <span class="text-muted small d-block">جهة العمل / الإدارة:</span>
                            <span class="small">{{ $fundOperator->member->department?->name ?? 'غير محدد' }}</span>
                        </div>
                        <a href="{{ route('members.show', $fundOperator->member->id) }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">
                            <i class="fas fa-user me-1"></i> فتح الملف الشخصي للعضو
                        </a>
                    @else
                        <div class="text-muted small text-center py-3">
                            <i class="fas fa-user-circle fa-2x mb-2 text-secondary"></i>
                            <p class="mb-0">هذا الموظف مقيد ككادر إداري وتنفيذي دون ارتباط بملف اشتراكات الصندوق.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Audit Trail -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-light py-3 border-bottom">
                    <h6 class="card-title mb-0 fw-bold text-dark">
                        <i class="fas fa-history text-secondary me-2"></i> بيانات القيد والتوثيق
                    </h6>
                </div>
                <div class="card-body p-3 small">
                    <div class="mb-2">
                        <span class="text-muted d-block">رقم القيد بالسجل:</span>
                        <span class="fw-bold font-monospace">#{{ $fundOperator->id }}</span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">أُنشئ بواسطة:</span>
                        <span class="fw-bold">{{ $fundOperator->creator?->name ?? 'مدير النظام' }}</span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">تاريخ القيد:</span>
                        <span class="font-monospace">{{ $fundOperator->created_at ? $fundOperator->created_at->format('Y-m-d H:i') : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-muted d-block">آخر تحديث:</span>
                        <span class="font-monospace">{{ $fundOperator->updated_at ? $fundOperator->updated_at->format('Y-m-d H:i') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

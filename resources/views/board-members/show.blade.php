@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">👔 بطاقة قيد عضو مجلس الإدارة</h3>
            <p class="text-muted small mb-0">السجل التاريخي والتوثيقي للعضو: <strong class="text-dark">{{ $boardMember->name }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('board-members.edit', $boardMember->id) }}" class="btn btn-primary fw-bold">
                <i class="fas fa-edit me-1"></i> تعديل البيانات
            </a>
            <a href="{{ route('board-members.index') }}" class="btn btn-outline-secondary fw-bold">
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
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; font-size: 1.5rem;">
                            👔
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $boardMember->name }}</h4>
                            <span class="badge bg-primary fs-6 mt-1">{{ $boardMember->position }}</span>
                        </div>
                    </div>
                    <div>
                        @if($boardMember->is_active)
                            <span class="badge bg-success fs-6 px-3 py-2">عضوية نشطة حالياً</span>
                        @else
                            <span class="badge bg-secondary fs-6 px-3 py-2">عضوية سابقة (منتهية)</span>
                        @endif
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">الرقم القومي (14 رقم)</div>
                                <div class="fs-5 fw-bold font-monospace text-dark">{{ $boardMember->national_id ?: 'غير مسجل' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">مدة العضوية الإجمالية</div>
                                <div class="fs-5 fw-bold text-success">{{ $boardMember->duration }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">تاريخ بداية المنصب</div>
                                <div class="fw-bold font-monospace text-dark">{{ $boardMember->start_date ? $boardMember->start_date->format('Y-m-d') : '-' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">تاريخ نهاية المنصب</div>
                                <div class="fw-bold font-monospace text-dark">{{ $boardMember->end_date ? $boardMember->end_date->format('Y-m-d') : 'مستمر حتى تاريخه' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">الدورة الانتخابية / مسمى الفترة</div>
                                <div class="fw-bold text-dark">{{ $boardMember->term_name ?: 'غير محدد' }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted small fw-bold mb-1">قرار التعيين / محضر الجمعية</div>
                                <div class="fw-bold text-dark">{{ $boardMember->appointment_decision ?: 'غير مدون' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Authorities -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-stamp text-warning me-2"></i> الصلاحيات والاختصاصات الممنوحة
                        </h6>

                        @if(!empty($boardMember->permissions))
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach($boardMember->permissions as $perm)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle p-2 fs-6">
                                        <i class="fas fa-check-circle me-1"></i> {{ $perm }}
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        @if($boardMember->authorities)
                            <div class="alert alert-light border p-3 text-dark" style="white-space: pre-line; line-height: 1.8;">
                                {{ $boardMember->authorities }}
                            </div>
                        @elseif(empty($boardMember->permissions))
                            <p class="text-muted fst-italic">لم يتم تسجيل صلاحيات تفصيلية مخصصة لهذا المنصب.</p>
                        @endif
                    </div>

                    <!-- Notes -->
                    @if($boardMember->notes)
                        <div>
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-2">
                                <i class="fas fa-info-circle text-info me-2"></i> ملاحظات إدارية
                            </h6>
                            <p class="text-secondary small mb-0" style="white-space: pre-line;">{{ $boardMember->notes }}</p>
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
                    @if($boardMember->member)
                        <div class="mb-2">
                            <span class="text-muted small d-block">الاسم بالصندوق:</span>
                            <span class="fw-bold">{{ $boardMember->member->name }}</span>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted small d-block">كود العضوية:</span>
                            <span class="badge bg-secondary font-monospace">{{ $boardMember->member->code }}</span>
                        </div>
                        <div class="mb-3">
                            <span class="text-muted small d-block">جهة العمل / الإدارة:</span>
                            <span class="small">{{ $boardMember->member->department?->name ?? 'غير محدد' }}</span>
                        </div>
                        <a href="{{ route('members.show', $boardMember->member->id) }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">
                            <i class="fas fa-user me-1"></i> فتح الملف الشخصي للعضو
                        </a>
                    @else
                        <div class="text-muted small text-center py-3">
                            <i class="fas fa-user-tie fa-2x mb-2 text-secondary"></i>
                            <p class="mb-0">هذا العضو مقيد كعضو مجلس إدارة / خبير خارجي دون ربط بملف اشتراكات الصندوق.</p>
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
                        <span class="fw-bold font-monospace">#{{ $boardMember->id }}</span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">هاتف التواصل:</span>
                        <span class="fw-bold font-monospace">{{ $boardMember->phone ?: 'غير مسجل' }}</span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">أُنشئ بواسطة:</span>
                        <span class="fw-bold">{{ $boardMember->creator?->name ?? 'مدير النظام' }}</span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">تاريخ القيد:</span>
                        <span class="font-monospace">{{ $boardMember->created_at ? $boardMember->created_at->format('Y-m-d H:i') : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-muted d-block">آخر تحديث:</span>
                        <span class="font-monospace">{{ $boardMember->updated_at ? $boardMember->updated_at->format('Y-m-d H:i') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

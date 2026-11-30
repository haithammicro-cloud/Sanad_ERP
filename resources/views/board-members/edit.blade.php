@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">👔 تعديل بيانات عضو مجلس الإدارة</h3>
            <p class="text-muted small mb-0">تحديث بيانات العضو: <strong class="text-dark">{{ $boardMember->name }}</strong> ({{ $boardMember->position }})</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('board-members.show', $boardMember->id) }}" class="btn btn-outline-info fw-bold">
                <i class="fas fa-eye me-1"></i> عرض التفاصيل
            </a>
            <a href="{{ route('board-members.index') }}" class="btn btn-outline-secondary fw-bold">
                <i class="fas fa-arrow-right me-1"></i> العودة للسجل
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 border-start border-4 border-danger mb-4" role="alert">
            <h6 class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> يرجى تصحيح الأخطاء التالية:</h6>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('board-members.update', $boardMember->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- البطاقة الأولى: البيانات الشخصية والارتباط بعضوية الصندوق -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-light py-3 border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="fas fa-id-card text-primary me-2"></i> البيانات الشخصية والارتباط بالصندوق
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <!-- ربط بعضو مسجل -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                الربط بعضو مسجل بالصندوق (اختياري)
                                <span class="badge bg-info-subtle text-info border border-info-subtle small fw-normal ms-1">بحث ذكي</span>
                            </label>
                            <select name="member_id" id="member_id" class="form-select select2-ajax-members" data-placeholder="ابحث بالرقم القومي، الاسم أو الكود...">
                                <option value=""></option>
                                @php
                                    $currentMemberId = old('member_id', $boardMember->member_id);
                                    $selectedMember = $currentMemberId ? \App\Models\Member::find($currentMemberId) : null;
                                @endphp
                                @if($selectedMember)
                                    <option value="{{ $selectedMember->id }}" selected>{{ $selectedMember->name }} [رقم قومي: {{ $selectedMember->national_id }}]</option>
                                @endif
                            </select>
                            <small class="text-muted d-block mt-1">اختيار العضو يقوم بتعبئة الاسم والرقم القومي تلقائياً.</small>
                        </div>

                        <!-- اسم العضو -->
                        <div class="mb-3">
                            <label class="form-label fw-bold required">اسم العضو <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $boardMember->name) }}" required>
                        </div>

                        <!-- الرقم القومي -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">الرقم القومي (14 رقم)</label>
                            <input type="text" name="national_id" id="national_id" class="form-control font-monospace" maxlength="14" value="{{ old('national_id', $boardMember->national_id) }}">
                        </div>

                        <!-- رقم الهاتف -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">رقم الهاتف للتواصل</label>
                            <input type="text" name="phone" class="form-control font-monospace" value="{{ old('phone', $boardMember->phone) }}">
                        </div>
                    </div>
                </div>
            </div>

            <!-- البطاقة الثانية: المنصب والقرارات والدورة الانتخابية -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-light py-3 border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="fas fa-briefcase text-success me-2"></i> المنصب والدورة وقرار التعيين
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <!-- المنصب بمجلس الإدارة وترتيب الظهور -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold required">المنصب بمجلس الإدارة <span class="text-danger">*</span></label>
                                <input type="text" name="position" id="position" class="form-control" list="positionsList" value="{{ old('position', $boardMember->position) }}" required>
                                <datalist id="positionsList">
                                    @foreach($defaultPositions as $pos)
                                        <option value="{{ $pos }}">
                                    @endforeach
                                </datalist>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">ترتيب الظهور</label>
                                <input type="number" name="order_index" class="form-control text-center font-monospace" min="1" value="{{ old('order_index', $boardMember->order_index ?? 1) }}" placeholder="1, 2, 3...">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">أولوية الترتيب بالتقارير</small>
                            </div>
                        </div>

                        <!-- الدورة الانتخابية -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">الدورة الانتخابية / مسمى الفترة</label>
                            <input type="text" name="term_name" class="form-control" value="{{ old('term_name', $boardMember->term_name) }}" placeholder="مثال: الدورة الانتخابية 2022 - 2026">
                        </div>

                        <!-- قرار التعيين / محضر الجمعية -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">قرار التعيين أو محضر الانتخاب</label>
                            <input type="text" name="appointment_decision" class="form-control" value="{{ old('appointment_decision', $boardMember->appointment_decision) }}">
                        </div>

                        <!-- الفترات الزمنية -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold required">تاريخ بداية المنصب <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $boardMember->start_date ? $boardMember->start_date->format('Y-m-d') : '') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">تاريخ نهاية المنصب (اختياري)</label>
                                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $boardMember->end_date ? $boardMember->end_date->format('Y-m-d') : '') }}">
                            </div>
                        </div>

                        <!-- حالة العضوية -->
                        <div class="form-check form-switch p-0 pt-2">
                            <div class="d-flex align-items-center gap-2">
                                <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', $boardMember->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="is_active">عضوية نشطة حالياً بمجلس الإدارة</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- البطاقة الثالثة: الصلاحيات والاختصاصات -->
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-light py-3 border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="fas fa-stamp text-warning me-2"></i> الصلاحيات والاختصاصات الممنوحة
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <label class="form-label fw-bold mb-2">الصلاحيات والمهام المعتمدة (تحديد سريع):</label>
                        @php
                            $currentPermissions = old('permissions', $boardMember->permissions ?? []);
                        @endphp
                        <div class="row g-2 mb-4">
                            @foreach($defaultAuthorities as $authItem)
                                <div class="col-md-6">
                                    <div class="form-check border rounded p-2 px-3 bg-light-subtle">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $authItem }}" id="perm_{{ $loop->index }}"
                                            {{ in_array($authItem, $currentPermissions) ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="perm_{{ $loop->index }}">
                                            {{ $authItem }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">بيان الصلاحيات والاختصاصات التفصيلية (نص رسمي)</label>
                            <textarea name="authorities" class="form-control" rows="3">{{ old('authorities', $boardMember->authorities) }}</textarea>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-bold">ملاحظات إدارية وتاريخية إضافية</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $boardMember->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-primary fw-bold px-4 py-2 shadow-sm">
                <i class="fas fa-save me-1"></i> حفظ التعديلات
            </button>
            <a href="{{ route('board-members.index') }}" class="btn btn-outline-secondary px-4">إلغاء</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof $ !== 'undefined' && $.fn.select2) {
            $('#member_id').on('select2:select', function(e) {
                var data = e.params.data;
                if (data.name) {
                    $('#name').val(data.name);
                }
                if (data.national_id) {
                    $('#national_id').val(data.national_id);
                }
            });
        }
    });
</script>
@endpush

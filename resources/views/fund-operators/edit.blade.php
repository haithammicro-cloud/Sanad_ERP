@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">💼 تعديل بيانات القائم على إدارة الصندوق</h3>
            <p class="text-muted small mb-0">تحديث بيانات الموظف: <strong class="text-dark">{{ $fundOperator->name }}</strong> ({{ $fundOperator->work_nature }})</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('fund-operators.show', $fundOperator->id) }}" class="btn btn-outline-info fw-bold">
                <i class="fas fa-eye me-1"></i> عرض التفاصيل
            </a>
            <a href="{{ route('fund-operators.index') }}" class="btn btn-outline-secondary fw-bold">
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

    <form action="{{ route('fund-operators.update', $fundOperator->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- البطاقة الأولى: البيانات الشخصية والارتباط بعضوية الصندوق -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-light py-3 border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="fas fa-id-card text-success me-2"></i> البيانات الشخصية والارتباط بالصندوق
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
                                    $currentMemberId = old('member_id', $fundOperator->member_id);
                                    $selectedMember = $currentMemberId ? \App\Models\Member::find($currentMemberId) : null;
                                @endphp
                                @if($selectedMember)
                                    <option value="{{ $selectedMember->id }}" selected>{{ $selectedMember->name }} [رقم قومي: {{ $selectedMember->national_id }}]</option>
                                @endif
                            </select>
                            <small class="text-muted d-block mt-1">اختيار العضو يقوم بتعبئة الاسم والرقم القومي تلقائياً.</small>
                        </div>

                        <!-- اسم الموظف -->
                        <div class="mb-3">
                            <label class="form-label fw-bold required">اسم الموظف / المسؤول <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $fundOperator->name) }}" required>
                        </div>

                        <!-- الرقم القومي -->
                        <div class="mb-3">
                            <label class="form-label fw-bold required">الرقم القومي (14 رقم) <span class="text-danger">*</span></label>
                            <input type="text" name="national_id" id="national_id" class="form-control font-monospace" maxlength="14" value="{{ old('national_id', $fundOperator->national_id) }}" required>
                        </div>

                        <!-- رقم الهاتف والبريد -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">رقم الهاتف</label>
                                <input type="text" name="phone" class="form-control font-monospace" value="{{ old('phone', $fundOperator->phone) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">البريد الإلكتروني</label>
                                <input type="email" name="email" class="form-control font-monospace" value="{{ old('email', $fundOperator->email) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- البطاقة الثانية: طبيعة العمل ونوع التكليف والمدد -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-light py-3 border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="fas fa-briefcase text-primary me-2"></i> طبيعة العمل ونوع التكليف والفترات
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <!-- طبيعة العمل وترتيب الظهور -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-8">
                                <label class="form-label fw-bold required">طبيعة العمل بالصندوق (الوظيفة) <span class="text-danger">*</span></label>
                                <input type="text" name="work_nature" id="work_nature" class="form-control" list="workNaturesList" value="{{ old('work_nature', $fundOperator->work_nature) }}" required>
                                <datalist id="workNaturesList">
                                    @foreach($defaultWorkNatures as $role)
                                        <option value="{{ $role }}">
                                    @endforeach
                                </datalist>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">ترتيب الظهور</label>
                                <input type="number" name="order_index" class="form-control text-center font-monospace" min="1" value="{{ old('order_index', $fundOperator->order_index ?? 1) }}" placeholder="1, 2, 3...">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">أولوية الترتيب بالتقارير</small>
                            </div>
                        </div>

                        <!-- نوع التكليف / التعيين -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">طبيعة التكليف / التعيين</label>
                            <input type="text" name="employment_type" class="form-control" list="employmentTypesList" value="{{ old('employment_type', $fundOperator->employment_type) }}">
                            <datalist id="employmentTypesList">
                                @foreach($defaultEmploymentTypes as $type)
                                    <option value="{{ $type }}">
                                @endforeach
                            </datalist>
                        </div>

                        <!-- التواريخ -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold required">تاريخ بداية العمل بالصندوق <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $fundOperator->start_date ? $fundOperator->start_date->format('Y-m-d') : '') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">تاريخ نهاية العمل (اختياري)</label>
                                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', $fundOperator->end_date ? $fundOperator->end_date->format('Y-m-d') : '') }}">
                            </div>
                        </div>

                        <!-- حالة العمل -->
                        <div class="form-check form-switch p-0 pt-2">
                            <div class="d-flex align-items-center gap-2">
                                <input class="form-check-input ms-0 me-2" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', $fundOperator->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="is_active">على رأس العمل حالياً بالصندوق</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- البطاقة الثالثة: الصلاحيات والمسؤوليات -->
            <div class="col-12">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-light py-3 border-bottom">
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="fas fa-stamp text-warning me-2"></i> الصلاحيات والمسؤوليات والاختصاصات
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <label class="form-label fw-bold mb-2">أمثلة الصلاحيات والمهام المعتادة (إضافة سريعة بالنقر):</label>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @foreach($defaultAuthorities as $authItem)
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 authority-tag" data-text="{{ $authItem }}">
                                    + {{ $authItem }}
                                </button>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">الصلاحيات والمسؤوليات الموكلة للموظف (نص مفصل)</label>
                            <textarea name="authorities" id="authorities" class="form-control" rows="3">{{ old('authorities', $fundOperator->authorities) }}</textarea>
                        </div>

                        <div class="mb-0">
                            <label class="form-label fw-bold">ملاحظات إدارية وتاريخية</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $fundOperator->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-success fw-bold px-4 py-2 shadow-sm">
                <i class="fas fa-save me-1"></i> حفظ التعديلات
            </button>
            <a href="{{ route('fund-operators.index') }}" class="btn btn-outline-secondary px-4">إلغاء</a>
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

        document.querySelectorAll('.authority-tag').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var authText = this.getAttribute('data-text');
                var textarea = document.getElementById('authorities');
                if (textarea.value.trim() === '') {
                    textarea.value = '• ' + authText;
                } else {
                    textarea.value += '\n• ' + authText;
                }
            });
        });
    });
</script>
@endpush

@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-primary">✏️ تعديل بيانات العضو: {{ $member->name }}</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('members.statement', $member->id) }}" class="btn btn-outline-info fw-bold">
                <i class="fas fa-file-invoice me-1"></i> كشف الحساب
            </a>
            <a href="{{ route('members.index') }}" class="btn btn-secondary fw-bold px-4">عودة للسجل</a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger shadow-sm fw-bold">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form action="{{ route('members.update', $member->id) }}" method="POST" id="editMemberForm">
                @csrf
                @method('PUT')
                @if(request('redirect_to') || old('redirect_to'))
                    <input type="hidden" name="redirect_to" value="{{ old('redirect_to', request('redirect_to')) }}">
                @endif

                <div class="row">
                    <!-- 1. البيانات الشخصية -->
                    <h5 class="fw-bold text-secondary mb-3 border-bottom pb-2">
                        <i class="fas fa-user-circle text-primary me-1"></i> البيانات الشخصية
                    </h5>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">اسم العضو الرباعي <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $member->name) }}" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">الرقم القومي (14 رقم) <span class="text-danger">*</span></label>
                        <input type="text" name="national_id" class="form-control" value="{{ old('national_id', $member->national_id) }}" required maxlength="14" minlength="14">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold">رقم الموظف بالجهة</label>
                        <input type="text" name="employee_id" class="form-control" value="{{ old('employee_id', $member->employee_id) }}">
                    </div>

                    <!-- 2. البيانات الوظيفية والهيكل التنظيمي -->
                    <div class="col-12 mt-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                            <h5 class="fw-bold text-secondary mb-0">
                                <i class="fas fa-sitemap text-primary me-1"></i> الهيكل التنظيمي والبيانات الوظيفية المعتمدة
                            </h5>
                            <a href="{{ route('organization.index') }}" target="_blank" class="small text-decoration-none fw-bold">
                                <i class="fas fa-external-link-alt me-1"></i> إدارة الهيكل التنظيمي
                            </a>
                        </div>
                    </div>

                    @php
                        $currentEntityId = (string) old('entity_id', $member->entity_id);
                        if ($currentEntityId === '' && !empty($member->organization)) {
                            $normOrg = preg_replace('/[ـًٌٍَُِّْ]/u', '', trim($member->organization));
                            $normOrg = preg_replace('/[أإآٱ]/u', 'ا', $normOrg);
                            $normOrg = preg_replace('/ة/u', 'ه', $normOrg);
                            $normOrg = preg_replace('/[ىي]/u', 'ي', $normOrg);
                            $matchedEnt = $entities->first(function($e) use ($normOrg) {
                                $normName = preg_replace('/[ـًٌٍَُِّْ]/u', '', trim($e->name));
                                $normName = preg_replace('/[أإآٱ]/u', 'ا', $normName);
                                $normName = preg_replace('/ة/u', 'ه', $normName);
                                $normName = preg_replace('/[ىي]/u', 'ي', $normName);
                                return $normName === $normOrg || mb_stripos($normOrg, $normName) !== false || mb_stripos($normName, $normOrg) !== false;
                            });
                            if ($matchedEnt) $currentEntityId = (string) $matchedEnt->id;
                        }

                        $currentDeptId = (string) old('department_id', $member->department_id);
                        if ($currentDeptId === '' && !empty($member->department)) {
                            $normDept = preg_replace('/[ـًٌٍَُِّْ]/u', '', trim($member->department));
                            $normDept = preg_replace('/[أإآٱ]/u', 'ا', $normDept);
                            $normDept = preg_replace('/ة/u', 'ه', $normDept);
                            $normDept = preg_replace('/[ىي]/u', 'ي', $normDept);
                            $matchedDept = $departments->first(function($d) use ($normDept) {
                                $normName = preg_replace('/[ـًٌٍَُِّْ]/u', '', trim($d->name));
                                $normName = preg_replace('/[أإآٱ]/u', 'ا', $normName);
                                $normName = preg_replace('/ة/u', 'ه', $normName);
                                $normName = preg_replace('/[ىي]/u', 'ي', $normName);
                                return $normName === $normDept || mb_stripos($normName, $normDept) !== false || mb_stripos($normDept, $normName) !== false;
                            });
                            if ($matchedDept) $currentDeptId = (string) $matchedDept->id;
                        }

                        $currentJobTitleId = (string) old('job_title_id', $member->job_title_id);
                        if ($currentJobTitleId === '' && !empty($member->job_title)) {
                            $normJt = preg_replace('/[ـًٌٍَُِّْ]/u', '', trim($member->job_title));
                            $normJt = preg_replace('/[أإآٱ]/u', 'ا', $normJt);
                            $normJt = preg_replace('/ة/u', 'ه', $normJt);
                            $normJt = preg_replace('/[ىي]/u', 'ي', $normJt);
                            $matchedJt = $jobTitles->first(function($j) use ($normJt) {
                                $normName = preg_replace('/[ـًٌٍَُِّْ]/u', '', trim($j->name));
                                $normName = preg_replace('/[أإآٱ]/u', 'ا', $normName);
                                $normName = preg_replace('/ة/u', 'ه', $normName);
                                $normName = preg_replace('/[ىي]/u', 'ي', $normName);
                                return $normName === $normJt;
                            });
                            if ($matchedJt) $currentJobTitleId = (string) $matchedJt->id;
                        }
                    @endphp

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small text-dark">جهة العمل المعتمدة:</label>
                        <select name="entity_id" id="entity_id" class="form-select select2" onchange="filterDepartments(this.value)">
                            <option value="">-- اختر جهة العمل المعتمدة --</option>
                            @foreach($entities as $ent)
                                <option value="{{ $ent->id }}" data-type="{{ $ent->type }}" {{ $currentEntityId === (string) $ent->id ? 'selected' : '' }}>
                                    {{ $ent->name }} ({{ $ent->type === 'external' ? 'جهة خارجية' : 'داخلية' }})
                                </option>
                            @endforeach
                        </select>
                        @if($entities->isEmpty())
                            <small class="text-danger d-block mt-1">لا توجد جهات مسجلة. <a href="{{ route('organization.index') }}" target="_blank">إضافة جهة</a></small>
                        @elseif(!empty($member->organization) && empty($currentEntityId))
                            <small class="text-muted d-block mt-1">المسجل نصياً سابقاً: {{ $member->organization }}</small>
                        @endif
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small text-dark">القطاع / الإدارة:</label>
                        <select name="department_id" id="department_id" class="form-select select2">
                            <option value="">-- يرجى اختيار جهة العمل أولاً --</option>
                        </select>
                        @if($departments->isEmpty())
                            <small class="text-danger d-block mt-1">لا توجد إدارات مسجلة. <a href="{{ route('organization.index') }}" target="_blank">إضافة إدارة</a></small>
                        @elseif(!empty($member->department) && empty($currentDeptId))
                            <small class="text-muted d-block mt-1">المسجل نصياً سابقاً: {{ $member->department }}</small>
                        @endif
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small text-dark">القسم الفرعي:</label>
                        <select name="section_id" id="section_id" class="form-select select2">
                            <option value="">-- اختر القسم الفرعي (اختياري) --</option>
                            @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" {{ (string) old('section_id', $member->section_id) === (string) $sec->id ? 'selected' : '' }}>
                                    {{ $sec->name }}
                                </option>
                            @endforeach
                        </select>
                        @if(!empty($member->section) && !$member->section_id)
                            <small class="text-muted d-block mt-1">المسجل نصياً سابقاً: {{ $member->section }}</small>
                        @endif
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-bold small text-dark">الوظيفة / المسمى الوظيفي:</label>
                        <select name="job_title_id" id="job_title_id" class="form-select select2">
                            <option value="">-- اختر المسمى الوظيفي --</option>
                            @foreach($jobTitles as $jt)
                                <option value="{{ $jt->id }}" {{ $currentJobTitleId === (string) $jt->id ? 'selected' : '' }}>
                                    {{ $jt->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($jobTitles->isEmpty())
                            <small class="text-danger d-block mt-1">لا توجد وظائف مسجلة. <a href="{{ route('organization.index') }}" target="_blank">إضافة مسمى</a></small>
                        @elseif(!empty($member->job_title) && empty($currentJobTitleId))
                            <small class="text-muted d-block mt-1">المسجل نصياً سابقاً: {{ $member->job_title }}</small>
                        @endif
                    </div>

                    <!-- 3. بيانات الصندوق والتواريخ -->
                    <div class="col-12 mt-3 mb-2">
                        <h5 class="fw-bold text-secondary mb-0 border-bottom pb-2">
                            <i class="fas fa-calendar-check text-success me-1"></i> بيانات الصندوق وتواريخ الخدمة (قواعد لائحية صارمة)
                        </h5>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold text-dark">تاريخ التعيين بالجهة <span class="text-danger">*</span></label>
                        <input type="date" name="hiring_date" id="hiring_date" class="form-control" value="{{ old('hiring_date', optional($member->hiring_date)->format('Y-m-d') ?: ($member->hiring_date ? substr($member->hiring_date, 0, 10) : '')) }}" max="{{ date('Y-m-d') }}" required onchange="validateDatesOrder()">
                        <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i> تاريخ بداية الخدمة الرسمية</small>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold text-success">تاريخ الاشتراك بالصندوق <span class="text-danger">*</span></label>
                        <input type="date" name="join_date" id="join_date" class="form-control border-success" value="{{ old('join_date', optional($member->join_date)->format('Y-m-d') ?: ($member->join_date ? substr($member->join_date, 0, 10) : '')) }}" required onchange="validateDatesOrder()">
                        <small class="text-muted"><i class="fas fa-shield-alt me-1"></i> يجب أن يكون في تاريخ التعيين أو بعده</small>
                        @if(!empty($actualPaymentDate))
                            <div class="mt-2 p-2 bg-light rounded border border-success-subtle d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <span class="small fw-bold text-success">
                                    <i class="fas fa-receipt me-1"></i> تاريخ السداد الفعلي: <span class="font-monospace">{{ $actualPaymentDate }}</span>
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-success fw-bold py-0 px-2" onclick="syncJoinDateWithActualPayment('{{ $actualPaymentDate }}')">
                                    <i class="fas fa-sync-alt me-1"></i> مطابقة تاريخ الانضمام
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="col-md-4 mb-3 d-flex align-items-center pt-4">
                        <div class="form-check form-switch fs-5">
                            <input class="form-check-input" type="checkbox" name="is_seconded" id="is_seconded" value="1" {{ old('is_seconded', $member->is_seconded) ? 'checked' : '' }} onchange="validateSecondmentAndEntity()">
                            <label class="form-check-label fw-bold ms-2 fs-6 text-secondary" for="is_seconded">العضو منتدب / إعارة</label>
                        </div>
                    </div>

                    <!-- تفاصيل حركة الندب / الإعارة التاريخية (تظهر فقط عند تفعيل الندب) -->
                    <div class="col-12" id="secondment_details_box" style="{{ old('is_seconded', $member->is_seconded) ? '' : 'display: none;' }}">
                        <div class="card border-warning bg-warning bg-opacity-10 mb-3 shadow-xs">
                            <div class="card-body py-2 px-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold text-dark mb-0 small">
                                        <i class="fas fa-handshake text-warning me-1"></i> توثيق سريان الحركة في السجل التاريخي (ندب / إعارة لجهة خارجية):
                                    </h6>
                                    <span class="badge bg-warning text-dark small"><i class="fas fa-coins me-1"></i> احتساب الحصة الكاملة لائحياً</span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">نوع الحركة الوظيفية:</label>
                                        <select name="secondment_type" class="form-select form-select-sm">
                                            <option value="secondment" {{ old('secondment_type') === 'secondment' ? 'selected' : '' }}>إعارة لجهة خارجية (يتحمل الحصة الكاملة)</option>
                                            <option value="deputation" {{ old('secondment_type') === 'deputation' ? 'selected' : '' }}>ندب لجهة خارجية</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">تاريخ سريان الندب / الإعارة:</label>
                                        <input type="date" name="secondment_start_date" id="secondment_start_date" class="form-control form-control-sm" value="{{ old('secondment_start_date', now()->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">رقم / مستند قرار الندب:</label>
                                        <input type="text" name="secondment_notes" class="form-control form-control-sm" placeholder="مثال: قرار وزاري رقم ... لسنة ..." value="{{ old('secondment_notes') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- تنبيه تضارب بيانات الندب مع جهة داخلية -->
                    <div class="col-12">
                        <div id="secondment_conflict_error" class="alert alert-danger py-2 px-3 small fw-bold d-none mb-3">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            <span id="secondment_conflict_error_text">تضارب بيانات لائحـي: لا يمكن تفعيل الندب أو الإعارة مع جهة عمل داخلية! يرجى اختيار جهة عمل خارجية معتمدة، أو إغلاق مفتاح الندب إذا كان العمل داخلياً بالهيئة.</span>
                        </div>
                    </div>

                    <!-- رسالة تحذيرية حية عند مخالفة التواريخ -->
                    <div class="col-12">
                        <div id="date_order_error" class="alert alert-danger py-2 px-3 small fw-bold d-none mb-3">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            <span id="date_order_error_text">خطأ لائحية وتأميني: تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ التعيين بالجهة!</span>
                        </div>
                    </div>

                    <!-- الملاحظات -->
                    <div class="col-md-12 mb-4 mt-2">
                        <label class="form-label fw-bold">ملاحظات إضافية</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes', $member->notes) }}</textarea>
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary fw-bold px-5 py-2 shadow-sm" id="saveMemberBtn">
                        <i class="fas fa-save me-1"></i> حفظ وتحديث البيانات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function validateDatesOrder() {
    const hireInput = document.getElementById('hiring_date');
    const joinInput = document.getElementById('join_date');
    const errBox = document.getElementById('date_order_error');
    const errText = document.getElementById('date_order_error_text');
    const submitBtn = document.getElementById('saveMemberBtn');

    if (!hireInput || !joinInput) return true;

    const hireVal = hireInput.value;
    const joinVal = joinInput.value;

    if (hireVal && joinVal) {
        const todayStr = new Date().toISOString().split('T')[0];

        if (hireVal > todayStr) {
            errText.innerText = 'خطأ لائحية وتأميني: تاريخ التعيين بالجهة (' + hireVal + ') لا يمكن أن يكون تاريخاً مستقبلياً لم يأتِ بعد!';
            errBox.classList.remove('d-none');
            hireInput.classList.add('is-invalid');
            updateSubmitButtonState();
            return false;
        } else {
            hireInput.classList.remove('is-invalid');
        }

        if (joinVal < hireVal) {
            errText.innerText = 'خطأ لائحية وتأميني: تاريخ الاشتراك بالصندوق (' + joinVal + ') لا يمكن أن يسبق تاريخ التعيين بالجهة (' + hireVal + ')!';
            errBox.classList.remove('d-none');
            joinInput.classList.add('is-invalid');
            updateSubmitButtonState();
            return false;
        } else if (joinVal < '1994-06-01') {
            errText.innerText = 'خطأ لائحية: تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ إنشاء الصندوق بقرار 548 لسنة 1994 (1994/06/01)!';
            errBox.classList.remove('d-none');
            joinInput.classList.add('is-invalid');
            updateSubmitButtonState();
            return false;
        } else {
            errBox.classList.add('d-none');
            joinInput.classList.remove('is-invalid');
            updateSubmitButtonState();
            return true;
        }
    }
    updateSubmitButtonState();
    return true;
}

function syncJoinDateWithActualPayment(payDate) {
    const joinInput = document.getElementById('join_date');
    if (joinInput && payDate) {
        joinInput.value = payDate;
        validateDatesOrder();
    }
}

function validateSecondmentAndEntity() {
    const secondedCheck = document.getElementById('is_seconded');
    const entitySelect = document.getElementById('entity_id');
    const conflictAlert = document.getElementById('secondment_conflict_error');
    const detailsBox = document.getElementById('secondment_details_box');

    if (!secondedCheck || !entitySelect) return true;

    const isSeconded = secondedCheck.checked;
    const selectedOpt = entitySelect.selectedOptions[0];
    const entityType = (selectedOpt && selectedOpt.value) ? selectedOpt.getAttribute('data-type') : null;

    if (detailsBox) {
        detailsBox.style.display = isSeconded ? 'block' : 'none';
    }

    if (isSeconded) {
        // إذا كان معار/منتدب، فيجب حتماً أن تكون جهة خارجية
        if (!entityType || entityType !== 'external') {
            if (conflictAlert) conflictAlert.classList.remove('d-none');
            entitySelect.classList.add('is-invalid');
            updateSubmitButtonState();
            return false;
        } else {
            if (conflictAlert) conflictAlert.classList.add('d-none');
            entitySelect.classList.remove('is-invalid');
            updateSubmitButtonState();
            return true;
        }
    } else {
        // إذا اختار المستخدم جهة خارجية دون تفعيل الندب، يتم تنبيهه وتفعيل الندب تلقائياً
        if (entityType === 'external') {
            secondedCheck.checked = true;
            if (detailsBox) detailsBox.style.display = 'block';
            if (conflictAlert) conflictAlert.classList.add('d-none');
            entitySelect.classList.remove('is-invalid');
            updateSubmitButtonState();
            return true;
        }

        if (conflictAlert) conflictAlert.classList.add('d-none');
        entitySelect.classList.remove('is-invalid');
        updateSubmitButtonState();
        return true;
    }
}

function updateSubmitButtonState() {
    const submitBtn = document.getElementById('saveMemberBtn') || document.querySelector('button[type="submit"]');
    if (!submitBtn) return;

    const hireInput = document.getElementById('hiring_date');
    const joinInput = document.getElementById('join_date');
    const secondedCheck = document.getElementById('is_seconded');
    const entitySelect = document.getElementById('entity_id');

    let datesValid = true;
    if (hireInput && joinInput && hireInput.value && joinInput.value) {
        const todayStr = new Date().toISOString().split('T')[0];
        if (joinInput.value < hireInput.value || joinInput.value < '1994-06-01' || hireInput.value > todayStr) {
            datesValid = false;
        }
    }

    let secondmentValid = true;
    if (secondedCheck && entitySelect && secondedCheck.checked) {
        const selectedOpt = entitySelect.selectedOptions[0];
        const entityType = (selectedOpt && selectedOpt.value) ? selectedOpt.getAttribute('data-type') : null;
        if (!entityType || entityType !== 'external') {
            secondmentValid = false;
        }
    }

    submitBtn.disabled = !(datesValid && secondmentValid);
}

const rawDepartments = {!! json_encode($departments->map(fn($d) => ['id' => (string)$d->id, 'name' => $d->name, 'entity_id' => (string)($d->entity_id ?? '')])->values(), JSON_UNESCAPED_UNICODE) !!};

function filterDepartments(entityId, preserveDeptId = null) {
    const $deptSelect = $('#department_id');
    if (!$deptSelect.length) return;

    const currentVal = preserveDeptId !== null ? String(preserveDeptId) : String($deptSelect.val() || '');

    // إفراغ القائمة
    $deptSelect.empty();

    if (!entityId) {
        $deptSelect.append(new Option('-- يرجى اختيار جهة العمل أولاً لعرض الإدارات التابعة لها --', '', false, false));
        $deptSelect.prop('disabled', true);
    } else {
        $deptSelect.prop('disabled', false);
        $deptSelect.append(new Option('-- اختر الإدارة المعتمدة التابعة للجهة --', '', false, false));

        const matchedDepts = rawDepartments.filter(d => String(d.entity_id) === String(entityId));

        if (matchedDepts.length === 0) {
            $deptSelect.append(new Option('-- لا توجد إدارات مسجلة لهذه الجهة حالياً --', '', false, false));
        } else {
            let foundSelected = false;
            matchedDepts.forEach(d => {
                const isSelected = (currentVal && String(d.id) === currentVal);
                if (isSelected) foundSelected = true;
                $deptSelect.append(new Option(d.name, d.id, false, isSelected));
            });
            if (foundSelected) {
                $deptSelect.val(currentVal);
            } else {
                $deptSelect.val('');
            }
        }
    }

    // تحديث Select2 إن وجد
    if ($deptSelect.data('select2')) {
        $deptSelect.trigger('change.select2');
    }

    validateSecondmentAndEntity();
}

document.addEventListener('DOMContentLoaded', function() {
    validateDatesOrder();

    const $entitySelect = $('#entity_id');
    const initialEntityId = $entitySelect.val();
    const initialDeptId = "{{ $currentDeptId }}";

    filterDepartments(initialEntityId, initialDeptId);

    $entitySelect.on('change', function() {
        filterDepartments(this.value);
        validateSecondmentAndEntity();
    });

    const form = document.getElementById('editMemberForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateDatesOrder()) {
                e.preventDefault();
                alert('تنبيه لائحـي: لا يمكن حفظ التعديل لأن تاريخ الاشتراك بالصندوق يسبق تاريخ التعيين بالجهة!');
                return false;
            }
            if (!validateSecondmentAndEntity()) {
                e.preventDefault();
                alert('تضارب بيانات لائحـي: لا يمكن حفظ العضو كمنتدب أو معار مع جهة عمل داخلية! يرجى اختيار جهة عمل خارجية معتمدة.');
                return false;
            }
        });
    }
});
</script>
@endsection

@extends('layouts.app')

@section('content')

<div class="mb-4 border-bottom pb-3">
    <h2>إضافة عضو جديد للصندوق</h2>
    <p class="text-muted">أدخل الرقم القومي وباقي البيانات، وسيقوم النظام آلياً بحساب المطالبة وتجهيزها للطباعة.</p>
</div>

@if ($errors->any())
    <div class="alert alert-danger shadow-sm fw-bold">
        <ul class="mb-0">
            <?php foreach($errors->all() as $error): ?>
                <li>{{ $error }}</li>
            <?php endforeach; ?>
        </ul>
    </div>
@endif

<form action="{{ route('members.store') }}" method="POST" class="bg-light p-4 rounded border shadow-sm">
    @csrf
    
    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label fw-bold">الرقم القومي (14 رقم) <span class="text-danger">*</span></label>
            <input type="text" name="national_id" id="national_id" class="form-control" maxlength="14" value="{{ old('national_id') }}" required placeholder="14 رقماً بالرقم القومي المصري">
            <div id="nid_feedback" class="small mt-1 fw-bold"></div>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label fw-bold">رقم الموظف بالجهة</label>
            <input type="text" name="employee_id" id="employee_id" class="form-control" value="{{ old('employee_id') }}">
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label fw-bold">اسم الموظف الثلاثي <span class="text-danger">*</span></label>
            <input type="text" name="name" id="member_name" class="form-control" value="{{ old('name') }}" required>
        </div>
    </div>

    <!-- 2. بيانات الهيكل التنظيمي والوظيفي المعتمد -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark small"><i class="fas fa-sitemap text-primary me-1"></i> الهيكل التنظيمي وموقع العمل المعتمد:</span>
            <a href="{{ route('organization.index') }}" target="_blank" class="small text-decoration-none fw-bold">
                <i class="fas fa-external-link-alt me-1"></i> إدارة وتحديث الهيكل التنظيمي
            </a>
        </div>
        <div class="card-body p-3 bg-white">
            <div class="row">
                <!-- جهة العمل -->
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold small text-dark">جهة العمل التابع لها:</label>
                    <select name="entity_id" id="entity_id" class="form-select select2" onchange="filterDepartments(this.value)">
                        <option value="">-- اختر جهة العمل المعتمدة --</option>
                        @foreach($entities as $ent)
                            <option value="{{ $ent->id }}" data-type="{{ $ent->type }}" {{ old('entity_id') == $ent->id ? 'selected' : '' }}>
                                {{ $ent->name }} ({{ $ent->type === 'external' ? 'جهة خارجية' : 'داخلية' }})
                            </option>
                        @endforeach
                    </select>
                    @if($entities->isEmpty())
                        <small class="text-danger d-block mt-1">لا توجد جهات مسجلة بالهيكل. <a href="{{ route('organization.index') }}" target="_blank">إضافة جهة</a></small>
                    @endif
                </div>

                <!-- القطاع / الإدارة -->
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold small text-dark">القطاع / الإدارة:</label>
                    <select name="department_id" id="department_id" class="form-select select2">
                        <option value="">-- يرجى اختيار جهة العمل أولاً --</option>
                    </select>
                    @if($departments->isEmpty())
                        <small class="text-danger d-block mt-1">لا توجد إدارات مسجلة. <a href="{{ route('organization.index') }}" target="_blank">إضافة إدارة</a></small>
                    @endif
                </div>

                <!-- القسم -->
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold small text-dark">القسم الفرعي:</label>
                    <select name="section_id" id="section_id" class="form-select select2">
                        <option value="">-- اختر القسم الفرعي (اختياري) --</option>
                        @foreach($sections as $sec)
                            <option value="{{ $sec->id }}" {{ old('section_id') == $sec->id ? 'selected' : '' }}>
                                {{ $sec->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- المسمى الوظيفي -->
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold small text-dark">المسمى الوظيفي المعتمد:</label>
                    <select name="job_title_id" id="job_title_id" class="form-select select2">
                        <option value="">-- اختر المسمى الوظيفي --</option>
                        @foreach($jobTitles as $jt)
                            <option value="{{ $jt->id }}" {{ old('job_title_id') == $jt->id ? 'selected' : '' }}>
                                {{ $jt->name }}
                            </option>
                        @endforeach
                    </select>
                    @if($jobTitles->isEmpty())
                        <small class="text-danger d-block mt-1">لا توجد وظائف مسجلة. <a href="{{ route('organization.index') }}" target="_blank">إضافة مسمى</a></small>
                    @endif
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-check bg-light p-2 rounded border shadow-sm">
                        <input type="checkbox" class="form-check-input ms-2" name="is_seconded" id="is_seconded" value="1" {{ old('is_seconded') ? 'checked' : '' }} onchange="validateSecondmentAndEntity()">
                        <label class="form-check-label fw-bold text-secondary small" for="is_seconded">
                            <i class="fas fa-handshake me-1 text-warning"></i> العضو منتدب / معار بالجهة؟
                        </label>
                    </div>
                </div>
            </div>

            <!-- تفاصيل حركة الندب / الإعارة التاريخية -->
            <div class="row mt-2" id="secondment_details_box" style="{{ old('is_seconded') ? '' : 'display: none;' }}">
                <div class="col-12">
                    <div class="card border-warning bg-warning bg-opacity-10 mb-2 shadow-xs">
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
            </div>

            <!-- تنبيه تضارب بيانات الندب مع جهة داخلية -->
            <div class="row mt-2">
                <div class="col-12">
                    <div id="secondment_conflict_error" class="alert alert-danger py-2 px-3 small fw-bold d-none mb-2">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <span id="secondment_conflict_error_text">تضارب بيانات لائحـي: لا يمكن تفعيل الندب أو الإعارة مع جهة عمل داخلية! يرجى اختيار جهة عمل خارجية معتمدة، أو إلغاء تحديد مفتاح الندب إذا كان العمل داخلياً بالهيئة.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. البيانات المالية وتواريخ الخدمة والاشتراك -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-2">
            <span class="fw-bold text-dark small"><i class="fas fa-calendar-check text-success me-1"></i> الأجر الافتتاحي وتواريخ التعيين والاشتراك (قواعد لائحية صارمة):</span>
        </div>
        <div class="card-body p-3 bg-white">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold text-primary">الأجر الوظيفي الافتتاحي (بالجنيه) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="basic_salary" id="basic_salary" class="form-control border-primary" value="{{ old('basic_salary') }}" required placeholder="مثال: 3500.00">
                    <small class="text-muted"><i class="fas fa-info-circle"></i> سيتم أرشفته كأول راتب للعضو.</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold text-dark">تاريخ التعيين بالجهة <span class="text-danger">*</span></label>
                    <input type="date" name="hiring_date" id="hiring_date" class="form-control" value="{{ old('hiring_date') }}" max="{{ date('Y-m-d') }}" required onchange="validateDatesOrder()">
                    <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i> تاريخ بداية الخدمة الرسمية بالهيئة أو الجهة</small>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold text-success">تاريخ الاشتراك بالصندوق <span class="text-danger">*</span></label>
                    <input type="date" name="join_date" id="join_date" class="form-control border-success" value="{{ old('join_date') }}" required onchange="validateDatesOrder()">
                    <small class="text-muted"><i class="fas fa-shield-alt me-1"></i> يجب أن يكون في تاريخ التعيين أو بعده (يمكن أن يكون مستقبلياً لحين السداد)</small>
                </div>
            </div>

            <!-- رسالة تحذيرية حية عند مخالفة التواريخ -->
            <div id="date_order_error" class="alert alert-danger py-2 px-3 small fw-bold d-none mb-0">
                <i class="fas fa-exclamation-triangle me-1"></i>
                <span id="date_order_error_text">خطأ لائحية وتأميني: تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ التعيين بالجهة!</span>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label fw-bold">تاريخ الملاحظة</label>
            <input type="date" name="note_date" id="note_date" class="form-control" value="{{ old('note_date') }}">
        </div>
    </div>

    <div class="mb-4">
        <label class="form-label fw-bold">ملاحظات</label>
        <textarea name="notes" id="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
    </div>

    <div class="d-flex justify-content-start gap-3">
        <button type="submit" class="btn btn-success px-5 fw-bold"><i class="fas fa-save me-1"></i> اعتماد العضو وإنشاء الأرشيف الدائم</button>
        <a href="{{ route('members.index') }}" class="btn btn-secondary px-4">إلغاء والعودة</a>
    </div>
</form>

<!-- شاشة النتيجة الاكتوارية -->
<div id="fee_result_container" class="mt-4 shadow-sm border border-info rounded" style="display: none; background-color: #f0fdf4;">
    <div class="d-flex justify-content-between align-items-center border-bottom border-info p-3 bg-white">
        <div>
            <h5 class="fw-bold text-dark mb-1"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i> البيان التحليلي لمطالبة رسوم الانضمام</h5>
            <small class="text-muted"><i class="fas fa-info-circle me-1"></i> احتساب لائحـي آلي دقيق مع تسوية أثر الشهور الكسرية وفقاً لقرار 548 لسنة 1994</small>
        </div>
        <button type="button" id="btn_print_claim" onclick="printClaimInvoice()" class="btn btn-primary fw-bold shadow-sm px-4">
            <i class="fas fa-print me-1"></i> أرشفة وطباعة المطالبة
        </button>
    </div>
    <div class="p-4">
        <!-- 1. البيانات الاكتوارية وتفصيل السن -->
        <div class="row mb-3">
            <div class="col-12">
                <h6 class="fw-bold text-secondary border-bottom pb-2"><i class="fas fa-calendar-alt me-1 text-primary"></i> 1. البيانات الاكتوارية المستخرجة وتفصيل السن</h6>
                <div class="row text-center mt-2 g-2" style="font-size: 14px;">
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted small d-block">تاريخ الميلاد المستخرج:</span>
                            <span id="res_birth" class="text-primary fw-bold fs-6"></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted small d-block">السن الفعلي الدقيق:</span>
                            <span id="res_exact_age_text" class="fw-bold text-dark fs-6"></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted small d-block">السن الاكتواري المعتمد (مادة 4):</span>
                            <span id="res_actuarial_age_text" class="fw-bold text-success fs-6"></span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-white">
                            <span class="text-muted small d-block">المدة المتبقية للتقاعد:</span>
                            <span id="res_years" class="fw-bold text-danger fs-6"></span> سنة
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- كارت الأساس الرياضي والمحاسبي للمعادلة -->
        <div id="res_calc_box" class="card border border-info bg-light p-3 mb-3 rounded shadow-xs" style="display: none;">
            <div class="d-flex align-items-center mb-2">
                <i class="fas fa-calculator text-primary me-2"></i>
                <strong class="text-dark small">التفصيل الرياضي والمحاسبي لتحديد نسبة الشريحة العمرية (قرار 548 لسنة 1994):</strong>
            </div>
            <div class="p-2 bg-white rounded border small text-dark lh-base mb-2" id="res_calc_explanation"></div>
            <div class="row text-center g-2" id="res_calc_grid">
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-white">
                        <div class="text-muted small">نسبة شريحة الأساس (<span id="res_grid_base_age"></span> سنة)</div>
                        <div class="fw-bold text-dark fs-6" id="res_grid_base_mult"></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-white">
                        <div class="text-muted small">نسبة الشريحة التالية (<span id="res_grid_next_age"></span> سنة)</div>
                        <div class="fw-bold text-dark fs-6" id="res_grid_next_mult"></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-white">
                        <div class="text-muted small">أثر الشهور الكسرية (<span id="res_grid_months"></span> شهر)</div>
                        <div class="fw-bold text-primary fs-6" id="res_grid_increment"></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-success bg-opacity-10 border-success">
                        <div class="text-success small fw-bold">النسبة النهائية المطبقة</div>
                        <div class="fw-bold text-success fs-6" id="res_grid_final_mult"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. التفصيل المالي لمعادلة الحساب -->
        <div class="row">
            <div class="col-12">
                <h6 class="fw-bold text-secondary border-bottom pb-2"><i class="fas fa-calculator me-1 text-success"></i> 2. التفصيل المالي لمعادلة الحساب</h6>
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle bg-white mb-0">
                        <thead class="bg-light text-dark">
                            <tr>
                                <th style="width: 30%;">البند</th>
                                <th style="width: 45%;">شرح معادلة الحساب المطبقة</th>
                                <th style="width: 25%;">القيمة المستحقة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold text-start px-3">الشق الثابت (رسم التأسيس)</td>
                                <td class="text-muted"><span class="res_sal fw-bold"></span> ج.م × <span id="res_fixed_m" class="fw-bold"></span> شهر</td>
                                <td class="fw-bold text-danger"><span id="res_base"></span> ج.م</td>
                            </tr>
                            <tr>
                                <td class="fw-bold text-start px-3">الرسوم الإضافية للسن الاكتواري</td>
                                <td class="text-muted"><span class="res_sal fw-bold"></span> ج.م × <span id="res_multiplier" class="fw-bold"></span> (مضاعف الجدول بعد تسوية الشهور)</td>
                                <td class="fw-bold text-danger"><span id="res_variable"></span> ج.م</td>
                            </tr>
                        </tbody>
                        <tfoot class="table-success">
                            <tr>
                                <th colspan="2" class="text-start px-4 fs-5">الإجمالي المطلوب سداده بخزينة الصندوق / البنك:</th>
                                <th class="fs-4 text-success fw-bold"><span id="res_total"></span> ج.م</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 📄 القالب الفعلي للطباعة (مخفي تماماً) -->
<!-- ========================================================================= -->
<div id="hidden_print_wrapper" style="display: none;">
    <div id="actual_print_content">
        <style>
            @page { margin: 8mm 12mm; size: A4 portrait; }
            body { font-family: "Cairo", "Segoe UI", Tahoma, sans-serif; margin: 0; padding: 0; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; direction: rtl; font-size: 13px; }
            .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
            .header-col-right { text-align: right; width: 28%; font-size: 12px; line-height: 1.4; color: #1e293b; }
            .header-col-center { text-align: center; width: 44%; }
            .header-col-left { text-align: left; width: 28%; }
            .claim-badge { display: inline-block; border: 2px dashed #0f172a; padding: 4px 10px; font-weight: bold; font-size: 13px; border-radius: 6px; background-color: #f8fafc; text-align: center; }
            .section-title { background-color: #f1f5f9; padding: 4px 10px; font-weight: 800; border: 1px solid #334155; margin-bottom: 6px; font-size: 13.5px; display: block; color: #0f172a; border-radius: 4px; }
            .info-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 12.5px; }
            .info-table td { padding: 5px 8px; border: 1px solid #94a3b8; vertical-align: middle; }
            .info-table td.label { font-weight: 700; width: 18%; background-color: #f8fafc; color: #1e293b; }
            .fin-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; text-align: center; font-size: 13px; }
            .fin-table th { background-color: #e2e8f0; padding: 6px; border: 1px solid #475569; font-weight: 800; color: #0f172a; }
            .fin-table td { padding: 6px 8px; border: 1px solid #64748b; }
            .fin-table .total-row { background-color: #d1e7dd !important; font-weight: 800; font-size: 14.5px; }
            .calc-note-box { border: 1px dashed #0284c7; background-color: #f0f9ff; border-radius: 5px; padding: 5px 8px; font-size: 11px; color: #0369a1; line-height: 1.45; margin-bottom: 8px; }
            .legal-note { border: 1px solid #64748b; padding: 5px 8px; border-radius: 5px; font-size: 10.5px; margin-bottom: 8px; text-align: justify; line-height: 1.35; background-color: #f8fafc; }
            .print-signatures-block { margin-top: 8px; padding-top: 6px; border-top: 1.5px solid #334155; page-break-inside: avoid; }
            .sig-row { display: flex; justify-content: space-between; align-items: flex-start; text-align: center; width: 100%; }
            .sig-col-row1 { width: 48%; text-align: center; }
            .sig-col-row2 { width: 38%; text-align: center; }
            .sig-stamp-col { width: 20%; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; }
            .sig-role { font-weight: 800; font-size: 12.5px; color: #0f172a; margin-bottom: 2px; }
            .sig-name { font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px; }
            .sig-line { color: #475569; font-size: 11px; letter-spacing: 1.5px; }
            .global-footer { border-top: 1px solid #cbd5e1; margin-top: 8px; padding-top: 4px; font-size: 10px; display: flex; justify-content: space-between; color: #64748b; }
        </style>

        <div class="header">
            <div class="header-col-right">
                <div style="font-weight: 800; font-size: 13px;">جمهورية مصر العربية</div>
                <div>وزارة النقل</div>
                <div>الهيئة العامة للطرق والكباري</div>
            </div>
            <div class="header-col-center">
                @if(fund_logo())
                    <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; margin-bottom: 2px;">
                @endif
                <h2 style="margin: 0; font-size: 17px; font-weight: 900; color: #0f172a;">{{ fund_name() }}</h2>
                <div style="font-size: 11.5px; font-weight: 700; color: #475569; margin-top: 1px;">{{ fund_decree() }}</div>
                <div style="font-size: 13.5px; font-weight: 800; color: #1e3a8a; margin-top: 3px; text-decoration: underline;">استمارة انضمام عضو جديد ومطالبة سداد مالية</div>
            </div>
            <div class="header-col-left">
                <div class="claim-badge">
                    <div style="font-size: 10px; color: #64748b; font-weight: bold;">رقم المطالبة المؤرشفة</div>
                    <div style="font-family: monospace; font-size: 14px; font-weight: 900; color: #0f172a;" id="pt_claim_no">---</div>
                </div>
            </div>
        </div>

        <div class="section-title">أولاً: البيانات الشخصية والإدارية للعضو</div>
        <table class="info-table">
            <tr><td class="label">اسم العضو:</td><td colspan="3"><strong id="pt_name" style="font-size:14.5px; color:#0f172a;"></strong></td></tr>
            <tr>
                <td class="label">الرقم القومي:</td><td><strong id="pt_nat" style="font-family: monospace; letter-spacing: 0.5px;"></strong></td>
                <td class="label">رقم الموظف:</td><td id="pt_empid"></td>
            </tr>
            <tr>
                <td class="label">جهة العمل الأصلي:</td><td id="pt_org"></td>
                <td class="label">الإدارة / القسم:</td><td id="pt_dept"></td>
            </tr>
            <tr>
                <td class="label">الوظيفة المُسجلة:</td><td id="pt_job"></td>
                <td class="label">حالة الانتداب:</td><td id="pt_secnd"></td>
            </tr>
            <tr>
                <td class="label">تاريخ التعيين بالجهة:</td><td id="pt_hire"></td>
                <td class="label">ملاحظات إدارية:</td><td id="pt_notes"></td>
            </tr>
        </table>

        <div class="section-title">ثانياً: البيانات الاكتوارية وتاريخ الصندوق</div>
        <table class="info-table">
            <tr>
                <td class="label">تاريخ الميلاد المستخرج:</td><td id="pt_birth_txt"></td>
                <td class="label">تاريخ الانضمام للصندوق:</td><td><strong id="pt_join" style="color: #1e3a8a;"></strong></td>
            </tr>
            <tr>
                <td class="label">السن الاكتواري المعتمد:</td><td><strong id="pt_actuarial_age_txt"></strong> <small style="color: #64748b;">(مادة 4 من اللائحة)</small></td>
                <td class="label">الأجر الوظيفي للحساب:</td><td><strong id="pt_sal" style="font-size: 14px;"></strong> ج.م</td>
            </tr>
            <tr>
                <td class="label">تاريخ التقاعد الفعلي:</td><td id="pt_retire_txt"></td>
                <td class="label">المدة المتبقية للتقاعد:</td><td id="pt_remain_txt"></td>
            </tr>
        </table>

        <div class="section-title">ثالثاً: التحليل المالي لمعادلة رسوم الانضمام المستحقة</div>
        <table class="fin-table">
            <tr><th style="width: 32%;">البند المالي</th><th style="width: 44%;">معادلة الحساب المطبقة</th><th style="width: 24%;">القيمة المستحقة</th></tr>
            <tr>
                <td style="font-weight: bold; text-align: right; padding-right: 12px;">الشق الثابت (رسم التأسيس)</td>
                <td id="pt_eq_base"></td>
                <td style="font-weight: bold;"><span id="pt_v_base"></span> ج.م</td>
            </tr>
            <tr>
                <td style="font-weight: bold; text-align: right; padding-right: 12px;">الرسوم الإضافية للسن الاكتواري</td>
                <td id="pt_eq_var"></td>
                <td style="font-weight: bold;"><span id="pt_v_var"></span> ج.م</td>
            </tr>
            <tr class="total-row">
                <td colspan="2" style="text-align: right; padding-right: 18px;">الإجمالي المطلوب سداده بخزينة الصندوق / البنك لإتمام الانضمام:</td>
                <td style="color: #065f46; font-size: 15.5px;"><span id="pt_v_tot"></span> ج.م</td>
            </tr>
        </table>

        <!-- تفاصيل الأساس الحسابي والرياضي للمعادلة -->
        <div class="calc-note-box">
            <div style="font-weight: 800; color: #0369a1; margin-bottom: 2px;">
                <i class="fas fa-calculator me-1"></i> التفصيل الرياضي والمحاسبي لتحديد نسبة الشريحة العمرية (قرار 548 لسنة 1994):
            </div>
            <div id="pt_calc_explanation"></div>
        </div>

        @php
            $defaultBank = \App\Models\Bank::where('name', 'like', '%الأهلي%')->first() ?? \App\Models\Bank::first();
        @endphp
        <div class="section-title">رابعاً: قنوات وبيانات السداد المعتمدة رسمياً لدى الصندوق</div>
        <div style="border: 1px solid #334155; border-radius: 5px; padding: 8px 10px; margin-bottom: 10px; background-color: #f8fafc; font-size: 12px; line-height: 1.5;">
            <div style="display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px;">
                <div style="flex: 1; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 10px; background: #ffffff;">
                    <strong style="color: #0f172a; display: block; margin-bottom: 2px; font-size: 12px;">
                        <i class="fas fa-university text-primary" style="margin-left: 4px;"></i> أولاً: الإيداع أو التحويل البنكي المباشر:
                    </strong>
                    <table style="width: 100%; border-collapse: collapse; font-size: 11.5px;">
                        <tr>
                            <td style="width: 85px; font-weight: bold; color: #475569; padding: 1px 0;">اسم البنك:</td>
                            <td style="font-weight: bold; color: #0f172a;">{{ $defaultBank->name ?? 'البنك الأهلي المصري' }} (فرع {{ $defaultBank->branch ?? 'العاصمة' }})</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold; color: #475569; padding: 1px 0;">رقم الحساب:</td>
                            <td style="font-family: monospace; font-size: 13px; font-weight: bold; color: #1e3a8a;">{{ $defaultBank->account_number ?? '0093070621919400019' }}</td>
                        </tr>
                        @if(!empty($defaultBank->iban))
                        <tr>
                            <td style="font-weight: bold; color: #475569; padding: 1px 0;">الآيبان (IBAN):</td>
                            <td style="font-family: monospace; font-size: 11px; color: #334155;">{{ $defaultBank->iban }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td style="font-weight: bold; color: #475569; padding: 1px 0;">اسم المستفيد:</td>
                            <td style="font-weight: bold; color: #0f172a;">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</td>
                        </tr>
                    </table>
                </div>
                <div style="width: 42%; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 10px; background: #ffffff;">
                    <strong style="color: #0f172a; display: block; margin-bottom: 2px; font-size: 12px;">
                        <i class="fas fa-cash-register text-success" style="margin-left: 4px;"></i> ثانياً: التوريد المباشر بالخزينة:
                    </strong>
                    <p style="font-size: 11.5px; color: #334155; margin: 0; line-height: 1.45;">
                        خزينة مقر الصندوق الرئيسي (مبنى الهيئة العامة للطرق والكباري - مدينة نصر) نقداً أو ببطاقات الدفع الإلكتروني بموجب إيصال توريد نقدية رسمي معتمد.
                    </p>
                </div>
            </div>
            <div style="background-color: #fffbeb; border: 1px solid #f59e0b; border-radius: 4px; padding: 4px 8px; font-size: 11px; color: #92400e;">
                <i class="fas fa-exclamation-triangle" style="margin-left: 3px;"></i> <strong>تنبيه إلزامي:</strong>
                يجب تدوين اسم العضو والرقم القومي ورقم المطالبة في إشعار التحويل البنكي، مع تسليم صورة الإشعار لإدارة الصندوق لقيده بالدفاتر وإصدار سند القبض الرسمي.
            </div>
        </div>

        <div class="legal-note">
            <strong>ملاحظة قانونية هامة لإتمام الانضمام:</strong><br>
            يُعد هذا البيان استمارة ومطالبة مالية استرشادية صالحة لفترة محدودة، وتم أرشفتها بالنظام برقمها المرجعي. يُعتد بـ <u>تاريخ إيصال إيداع البنك أو إيصال سداد الخزينة</u> كتاريخ انضمام فعلي ورسمي للصندوق، وبناءً عليه يتم استكمال إجراءات التسجيل النهائي.
        </div>

        @php
            $sigReviewer = (isset($signatures) && $signatures->isNotEmpty()) ? ($signatures->firstWhere('role', 'المراجع') ?? ($signatures[0] ?? null)) : null;
            $sigManager = (isset($signatures) && $signatures->isNotEmpty()) ? ($signatures->firstWhere('role', 'مدير الصندوق') ?? ($signatures[1] ?? null)) : null;
            $sigChairman = (isset($signatures) && $signatures->isNotEmpty()) ? ($signatures->firstWhere('role', 'رئيس مجلس إدارة الصندوق') ?? ($signatures[2] ?? null)) : null;
            
            $reviewerName = $sigReviewer ? (method_exists($sigReviewer, 'getDisplayNameAttribute') ? $sigReviewer->display_name : trim(($sigReviewer->title ?? '') . ' / ' . ($sigReviewer->name ?? ''))) : 'المحاسب / هيثم محمد حسين عبدالخير';
            $managerName = $sigManager ? (method_exists($sigManager, 'getDisplayNameAttribute') ? $sigManager->display_name : trim(($sigManager->title ?? '') . ' / ' . ($sigManager->name ?? ''))) : 'الاستاذة / نادية محمد عبدالعزيز';
            $chairmanName = $sigChairman ? (method_exists($sigChairman, 'getDisplayNameAttribute') ? $sigChairman->display_name : trim(($sigChairman->title ?? '') . ' / ' . ($sigChairman->name ?? ''))) : 'المهندس / محمد جلال محمد العدلي';
        @endphp

        <!-- التوقيعات المعتمدة الرسمية مقسمة على سطرين: الأول في المنتصف والثاني على حواف الصفحة -->
        <div class="print-signatures-block">
            <!-- السطر الأول: توقيع العضو مقدم الطلب في المنتصف تماماً -->
            <div style="display: flex; justify-content: center; margin-bottom: 12px;">
                <div style="width: 320px; text-align: center;">
                    <div class="sig-role">توقيع العضو مقدم الطلب</div>
                    <div class="sig-name" id="pt_sig_member_name">العضو</div>
                    <div class="sig-line">التوقيع: ....................................................</div>
                </div>
            </div>

            <!-- السطر الثاني: اعتمادات الصندوق على حواف الصفحة (أقصى اليمين وأقصى اليسار) -->
            <div style="display: flex; justify-content: space-between; align-items: flex-end; width: 100%;">
                <!-- جهة المراجعة وإدارة الصندوق (أقصى اليمين) -->
                <div style="display: flex; gap: 28px; text-align: center;">
                    <div style="min-width: 165px; text-align: center;">
                        <div class="sig-role">{{ $sigReviewer->role ?? 'المراجع' }}</div>
                        <div class="sig-name">{{ $reviewerName }}</div>
                        <div class="sig-line">التوقيع: ....................................</div>
                    </div>
                    <div style="min-width: 165px; text-align: center;">
                        <div class="sig-role">{{ $sigManager->role ?? 'مدير الصندوق' }}</div>
                        <div class="sig-name">{{ $managerName }}</div>
                        <div class="sig-line">التوقيع: ....................................</div>
                    </div>
                </div>

                <!-- جهة الاعتماد الرئاسي والخاتم الرسمي (أقصى اليسار) -->
                <div style="display: flex; gap: 18px; align-items: center; text-align: center;">
                    <div style="min-width: 175px; text-align: center;">
                        <div class="sig-role">{{ $sigChairman->role ?? 'رئيس مجلس إدارة الصندوق' }}</div>
                        <div class="sig-name">{{ $chairmanName }}</div>
                        <div class="sig-line">التوقيع: ....................................</div>
                    </div>
                    @if(fund_stamp())
                        <div style="min-width: 80px; text-align: center;">
                            <div style="font-size: 11px; font-weight: 800; color: #b91c1c; margin-bottom: 2px;">الختم الرسمي</div>
                            <img src="{{ fund_stamp() }}" alt="خاتم الصندوق" style="max-height: 52px; max-width: 78px; object-fit: contain;">
                        </div>
                    @else
                        <div style="min-width: 80px; text-align: center; border: 1px dashed #94a3b8; border-radius: 4px; padding: 6px 4px;">
                            <div style="font-size: 11px; color: #64748b; font-weight: bold;">(خاتم الصندوق)</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="global-footer">
            <span>تم الإصدار بواسطة: {{ auth()->user()->name ?? "مدير النظام" }}</span>
            <span>تاريخ وتوقيت الطباعة: {{ now()->format("Y/m/d - h:i A") }}</span>
            <span>صفحة 1 من 1</span>
        </div>
    </div>
</div>

<script>
let actuarialData = {};

function validateDatesOrder() {
    const hireInput = document.getElementById('hiring_date');
    const joinInput = document.getElementById('join_date');
    const errBox = document.getElementById('date_order_error');
    const errText = document.getElementById('date_order_error_text');
    const submitBtn = document.querySelector('button[type="submit"]');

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
    const submitBtn = document.querySelector('button[type="submit"]');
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

$(document).ready(function() {
    validateDatesOrder();

    const $entitySelect = $('#entity_id');
    const initialEntityId = $entitySelect.val();
    const initialDeptId = "{{ old('department_id') }}";

    filterDepartments(initialEntityId, initialDeptId);

    $entitySelect.on('change', function() {
        filterDepartments(this.value);
        validateSecondmentAndEntity();
    });

    $('form').on('submit', function(e) {
        if (!validateDatesOrder()) {
            e.preventDefault();
            alert('تنبيه لائحـي: لا يمكن حفظ العضو لأن تاريخ الاشتراك بالصندوق يسبق تاريخ التعيين بالجهة!');
            return false;
        }
        if (!validateSecondmentAndEntity()) {
            e.preventDefault();
            alert('تضارب بيانات لائحـي: لا يمكن حفظ العضو كمنتدب أو معار مع جهة عمل داخلية! يرجى اختيار جهة عمل خارجية معتمدة.');
            return false;
        }
    });

    $('#national_id').on('input', function() {
        let nid = $(this).val().trim();
        if(nid.length > 0 && nid.length < 14) {
            $('#nid_feedback').html('<span class="text-secondary"><i class="fas fa-keyboard me-1"></i> تم إدخال ' + nid.length + ' من 14 رقماً...</span>');
        } else if(nid.length > 14) {
            $('#nid_feedback').html('<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i> الرقم القومي يجب ألا يتجاوز 14 رقماً.</span>');
        }
    });

    $('#national_id, #join_date, #basic_salary').on('change input', function() {
        // إعادة تهيئة حالة المطالبة المحفوظة عند تعديل البيانات الأساسية
        lastSavedClaimId = null;
        lastSavedClaimNumber = null;
        lastSavedNationalId = null;
        let printBtnEl = document.getElementById('btn_print_claim');
        if (printBtnEl) {
            printBtnEl.innerHTML = '<i class="fas fa-print me-1"></i> أرشفة وطباعة المطالبة';
            printBtnEl.className = 'btn btn-primary fw-bold shadow-sm';
            printBtnEl.disabled = false;
        }

        let nationalId = $('#national_id').val();
        let joinDate = $('#join_date').val();
        let basicSalary = $('#basic_salary').val(); 

        if(nationalId.length === 14 && joinDate && basicSalary > 0) {
            $.ajax({
                url: "{{ route('members.calculate_fee') }}",
                type: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    national_id: nationalId,
                    join_date: joinDate,
                    basic_salary: basicSalary
                },
                success: function(response) {
                    actuarialData = response; 
                    $('#nid_feedback').html('<span class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i> رقم قومي سليم ومعتمد — (المحافظة: ' + (response.governorate || 'معتمدة') + ')</span>');
                    $('#fee_result_container').fadeIn();
                    $('#res_birth').text(response.birth_date);
                    $('#res_retire').text(response.retirement_date);
                    $('#res_age').text(response.current_exact_age);
                    $('#res_years').text(response.exact_years_remaining);
                    $('#res_exact_age_text').text(response.exact_age_text || (response.current_exact_age + ' سنة'));
                    $('#res_actuarial_age_text').text(response.actuarial_age_text || (response.current_exact_age + ' سنة'));
                    $('.res_sal').text(basicSalary);
                    $('#res_fixed_m').text(response.fixed_fee_months);
                    $('#res_multiplier').text(response.applied_multiplier);
                    $('#res_base').text(response.base_half_month_fee);
                    $('#res_variable').text(response.variable_fee);
                    $('#res_total').text(response.total_joining_fee);

                    if (response.calculation_explanation) {
                        $('#res_calc_explanation').text(response.calculation_explanation);
                        $('#res_grid_base_age').text(response.age_years);
                        $('#res_grid_next_age').text(Number(response.age_years) + 1);
                        $('#res_grid_base_mult').text(response.base_multiplier);
                        $('#res_grid_next_mult').text(response.next_multiplier);
                        $('#res_grid_months').text(response.extra_months);
                        let diffIncr = (Number(response.applied_multiplier) - Number(response.base_multiplier)).toFixed(4).replace(/\.?0+$/, '');
                        $('#res_grid_increment').text('+' + (diffIncr > 0 ? diffIncr : '0'));
                        $('#res_grid_final_mult').text(response.applied_multiplier);
                        $('#res_calc_box').slideDown();
                    } else {
                        $('#res_calc_box').hide();
                    }
                },
                error: function(xhr) {
                    $('#fee_result_container').fadeOut();
                    if(xhr.responseJSON && xhr.responseJSON.error) {
                        $('#nid_feedback').html('<span class="text-danger fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> ' + xhr.responseJSON.error + '</span>');
                    }
                }
            });
        } else {
            $('#fee_result_container').fadeOut();
        }
    });
});

let lastSavedClaimId = null;
let lastSavedClaimNumber = null;
let lastSavedNationalId = null;

// محرك الأرشفة والطباعة المعزول تماماً عن نصوص HTML
function printClaimInvoice() {
    if (!validateDatesOrder()) {
        alert('تنبيه لائحية: لا يمكن طباعة المطالبة لأن تاريخ الاشتراك بالصندوق يسبق تاريخ التعيين بالجهة!');
        return;
    }

    if (!actuarialData.total_joining_fee) {
        alert('يرجى التأكد من اكتمال إدخال الأرقام قبل الطباعة.');
        return;
    }

    let currentNid = document.getElementById('national_id').value;
    // إذا كانت هذه المطالبة قد حُفظت وأُنشئت بالفعل لنفس الرقم القومي، لا تُكرر إنشاءها بل افتح صفحة الطباعة مباشرة
    if (lastSavedClaimId && lastSavedNationalId === currentNid) {
        let printUrl = "{{ url('members/pending-claims') }}/" + lastSavedClaimId + "/print";
        window.open(printUrl, '_blank', 'width=1000,height=800');
        return;
    }

    let printBtn = document.getElementById('btn_print_claim');
    let originalText = printBtn.innerText;
    printBtn.innerText = 'جاري الحفظ والأرشفة...';
    printBtn.disabled = true;

    let entitySelect = document.getElementById('entity_id');
    let deptSelect = document.getElementById('department_id');
    let secSelect = document.getElementById('section_id');
    let jobSelect = document.getElementById('job_title_id');

    let orgName = entitySelect && entitySelect.selectedIndex > 0 ? entitySelect.options[entitySelect.selectedIndex].text : '';
    let deptName = deptSelect && deptSelect.selectedIndex > 0 ? deptSelect.options[deptSelect.selectedIndex].text : '';
    let secName = secSelect && secSelect.selectedIndex > 0 ? secSelect.options[secSelect.selectedIndex].text : '';
    let jobName = jobSelect && jobSelect.selectedIndex > 0 ? jobSelect.options[jobSelect.selectedIndex].text : '';

    let formData = {
        _token: "{{ csrf_token() }}",
        national_id: currentNid,
        name: document.getElementById('member_name').value,
        employee_id: document.getElementById('employee_id').value,
        entity_id: entitySelect ? entitySelect.value : '',
        department_id: deptSelect ? deptSelect.value : '',
        section_id: secSelect ? secSelect.value : '',
        job_title_id: jobSelect ? jobSelect.value : '',
        organization: orgName,
        department: deptName,
        section: secName,
        job_title: jobName,
        is_seconded: document.getElementById('is_seconded').checked ? 1 : 0,
        hiring_date: document.getElementById('hiring_date').value,
        join_date: document.getElementById('join_date').value,
        note_date: document.getElementById('note_date').value,
        notes: document.getElementById('notes').value,
        basic_salary: document.getElementById('basic_salary').value,
        
        birth_date: actuarialData.birth_date,
        retirement_date: actuarialData.retirement_date,
        age_years: actuarialData.current_exact_age,
        remaining_years: actuarialData.exact_years_remaining,
        is_founder: actuarialData.is_founder,
        fixed_fee_months: actuarialData.fixed_fee_months,
        multiplier: actuarialData.applied_multiplier,
        base_fee: actuarialData.base_half_month_fee,
        variable_fee: actuarialData.variable_fee,
        total_fee: actuarialData.total_joining_fee
    };

    $.ajax({
        url: "{{ route('members.store_claim') }}",
        type: "POST",
        data: formData,
        success: function(response) {
            lastSavedClaimId = response.claim_id;
            lastSavedClaimNumber = response.claim_number;
            lastSavedNationalId = currentNid;

            printBtn.innerHTML = '<i class="fas fa-print me-1"></i> إعادة طباعة المطالبة (' + response.claim_number + ')';
            printBtn.classList.remove('btn-primary');
            printBtn.classList.add('btn-success');
            printBtn.disabled = false;

            document.getElementById('pt_claim_no').innerText = response.claim_number;
            document.getElementById('pt_name').innerText = formData.name || '---';
            document.getElementById('pt_nat').innerText = formData.national_id || '---';
            document.getElementById('pt_empid').innerText = formData.employee_id || '---';
            document.getElementById('pt_org').innerText = formData.organization || '---';
            
            let dept = formData.department || '---';
            let sec = formData.section || '---';
            document.getElementById('pt_dept').innerText = dept + (sec !== '---' && sec !== '' ? ' / ' + sec : '');
            
            document.getElementById('pt_job').innerText = formData.job_title || '---';
            document.getElementById('pt_secnd').innerText = formData.is_seconded ? 'نعم (منتدب)' : 'أساسي بالجهة';
            document.getElementById('pt_hire').innerText = formData.hiring_date || '---';
            document.getElementById('pt_notes').innerText = formData.notes || 'لا توجد ملاحظات';
            document.getElementById('pt_join').innerText = formData.join_date || '---';
            document.getElementById('pt_sal').innerText = formData.basic_salary;

            let exactAgeStr = actuarialData.exact_age_text ? ' (' + actuarialData.exact_age_text + ')' : ' (' + actuarialData.current_exact_age + ' سنة)';
            document.getElementById('pt_birth_txt').innerText = actuarialData.birth_date + exactAgeStr;
            document.getElementById('pt_retire_txt').innerText = actuarialData.retirement_date;
            let remainEl = document.getElementById('pt_remain_txt');
            if (remainEl) remainEl.innerText = (actuarialData.exact_years_remaining || '---') + ' سنة';
            let actAgeEl = document.getElementById('pt_actuarial_age_txt');
            if (actAgeEl) actAgeEl.innerText = actuarialData.actuarial_age_text || (actuarialData.current_exact_age + ' سنة');
            
            document.getElementById('pt_eq_base').innerText = formData.basic_salary + ' ج.م × ' + actuarialData.fixed_fee_months + ' شهر';
            document.getElementById('pt_eq_var').innerText = formData.basic_salary + ' ج.م × ' + actuarialData.applied_multiplier + ' (مضاعف الجدول بعد تسوية الشهور)';
            
            document.getElementById('pt_v_base').innerText = actuarialData.base_half_month_fee;
            document.getElementById('pt_v_var').innerText = actuarialData.variable_fee;
            document.getElementById('pt_v_tot').innerText = actuarialData.total_joining_fee;

            let calcExpEl = document.getElementById('pt_calc_explanation');
            if (calcExpEl) calcExpEl.innerText = actuarialData.calculation_explanation || '';

            let sigMemEl = document.getElementById('pt_sig_member_name');
            if (sigMemEl) sigMemEl.innerText = formData.name || 'العضو';

            let printUrl = "{{ url('members/pending-claims') }}/" + response.claim_id + "/print";
            window.open(printUrl, '_blank', 'width=1000,height=800');
        },
        error: function(xhr) {
            printBtn.innerText = originalText;
            printBtn.disabled = false;
            let msg = 'عذراً، تأكد من إدخال جميع البيانات الأساسية قبل أرشفة المطالبة.';
            if (xhr.responseJSON && xhr.responseJSON.error) {
                msg = xhr.responseJSON.error;
            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            alert(msg);
        }
    });
}
</script>
@endsection
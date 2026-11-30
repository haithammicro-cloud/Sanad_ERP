@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom flex-wrap gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">🕵️‍♂️ سجل التدقيق والمراقبة (Audit Logs)</h3>
        <p class="text-muted mb-0">المراقبة الشاملة لتسجيل وتتبع كافة الحركات والتعديلات داخل النظام المالي (AUTH-14)</p>
    </div>
    <div class="d-flex gap-2">
        @can('forensic_audit.run')
            <form action="{{ route('audit-logs.verify_integrity') }}" method="POST" onsubmit="return confirm('هل تريد بالتأكيد تشغيل الفحص الجنائي المالي التراكمي الآن؟');">
                @csrf
                <button type="submit" class="btn btn-outline-danger fw-bold shadow-sm">
                    🛡️ تشغيل الفحص الجنائي المالي (Verify Integrity)
                </button>
            </form>
        @endcan
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">
        <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
    </div>
@endif

@if(session('integrity_output'))
    <div class="card border-primary shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
            <span>🛡️ تقرير نتائج الفحص الجنائي المالي الأخير (sanad:verify-integrity)</span>
            <button type="button" class="btn btn-sm btn-light py-0" onclick="this.closest('.card').remove();">إغلاق</button>
        </div>
        <div class="card-body bg-dark text-light p-3">
            <pre class="mb-0 text-light" style="direction: ltr; font-family: 'Consolas', monospace; white-space: pre-wrap; font-size: 0.85rem;">{{ session('integrity_output') }}</pre>
        </div>
    </div>
@endif

<!-- بطاقة فلاتر البحث والتدقيق الجنائي (AUTH-14) -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-light py-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="fas fa-filter text-primary me-1"></i> فلاتر البحث والتدقيق الجنائي
        </span>
        @if(request()->anyFilled(['user_id', 'action', 'route_name', 'auditable_type', 'auditable_id', 'date_from', 'date_to', 'search', 'national_id']))
            <a href="{{ route('audit-logs.index') }}" class="btn btn-sm btn-outline-secondary py-1 px-2">
                <i class="fas fa-times me-1"></i> إلغاء الفلاتر
            </a>
        @endif
    </div>
    <div class="card-body p-3">
        <form action="{{ route('audit-logs.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">المستخدم المسؤول</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">-- كافة المستخدمين --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">نوع الإجراء</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">-- كافة الإجراءات --</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') == $act ? 'selected' : '' }}>
                            {{ \App\Models\AuditLog::translateStaticAction($act) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">نوع السجل (الجدول)</label>
                <select name="auditable_type" class="form-select form-select-sm">
                    <option value="">-- كافة السجلات --</option>
                    @foreach($auditableTypes ?? [] as $atype)
                        <option value="{{ $atype }}" {{ request('auditable_type') == $atype ? 'selected' : '' }}>
                            {{ \App\Models\AuditLog::translateStaticModel($atype) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-1">
                <label class="form-label small fw-bold text-muted mb-1">معرف السجل</label>
                <input type="number" name="auditable_id" class="form-control form-control-sm" placeholder="ID" value="{{ request('auditable_id') }}">
            </div>

            <div class="col-md-1">
                <label class="form-label small fw-bold text-muted mb-1">من تاريخ</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
            </div>

            <div class="col-md-1">
                <label class="form-label small fw-bold text-muted mb-1">إلى تاريخ</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold text-primary mb-1">
                    <i class="fas fa-search me-1"></i> الرقم القومي / الاسم / IP
                </label>
                <input type="text" name="search" class="form-control form-control-sm border-primary" placeholder="رقم قومي، اسم، أو IP..." value="{{ request('search') }}">
            </div>

            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                    <i class="fas fa-filter me-1"></i> تصفية
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0 text-center">
                <thead class="table-dark">
                    <tr>
                        <th>تاريخ ووقت الحركة</th>
                        <th>المستخدم</th>
                        <th>نوع السجل (الجدول)</th>
                        <th>نوع الإجراء</th>
                        <th>IP Address</th>
                        <th>التفاصيل والمقارنة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td class="fw-bold text-secondary" dir="ltr">{{ $log->created_at->format('Y-m-d h:i A') }}</td>
                        <td class="fw-bold text-primary">{{ $log->user?->name ?? 'نظام آلي / غير مسجل' }}</td>
                        <td>
                            @if(!empty($log->auditable_type) || !empty($log->display_auditable_id))
                                <span class="badge bg-secondary shadow-xs">
                                    {{ $log->arabic_model_name }} @if($log->display_auditable_id) #{{ $log->display_auditable_id }} @endif
                                </span>
                            @else
                                <span class="badge bg-light text-dark border">
                                    <i class="fas fa-network-wired text-primary me-1"></i> {{ $log->arabic_model_name }}
                                </span>
                            @endif
                        </td>
                        <td>
                            {!! $log->action_badge_html !!}
                        </td>
                        <td><small class="text-muted">{{ $log->ip_address }}</small></td>
                        <td>
                            <!-- زر عرض التفاصيل -->
                            <button type="button" class="btn btn-sm btn-dark fw-bold shadow-xs" data-bs-toggle="modal" data-bs-target="#auditModal{{ $log->id }}">
                                🔍 عرض التفاصيل
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-muted py-5 fs-5">لا توجد عمليات مسجلة في سجل التدقيق حالياً.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white border-top-0 d-flex justify-content-center mt-3">
        {{ $logs->links() }}
    </div>
</div>

<!-- ========================================== -->
<!-- حلقة النوافذ المنبثقة (Modals) المنفصلة -->
<!-- ========================================== -->
@foreach($logs as $log)

@php
    // قاموس شامل لترجمة أسماء الحقول البرمجية إلى مسميات عربية صريحة
    $translateField = function($key) {
        $dictionary = [
            'id' => 'الرقم التعريفي (ID)',
            'claim_id' => 'رقم مطالبة الميزة التأمينية',
            'member_name' => 'اسم العضو المعني بالعملية',
            'member_id' => 'كود العضو بالصندوق',
            'claim' => 'معرف مطالبة الميزة',
            'member' => 'كود العضو',
            'reason' => 'سبب الصرف / نوع الاستحقاق',
            'status' => 'الحالة الإجرائية / الرمز',
            'case_type' => 'نوع حالة الخروج',
            'settlement_date' => 'تاريخ التسوية وانتهاء الخدمة',
            'calculated_amount' => 'قيمة الميزة المحتسبة (ج.م)',
            'final_amount' => 'صافي المبلغ المعتمد للصرف',
            'rule_version' => 'إصدار اللائحة المطبقة',
            'bylaw_version_id' => 'معرف الإصدار اللائحي',
            'actuarial_study_id' => 'معرف الدراسة الاكتوارية',
            'parent_claim_id' => 'رقم المطالبة الأصلية المرجعية',
            'adjustment_reason' => 'سبب تسوية الفروق',
            'adjustment_ref' => 'الرقم المرجعي لتسوية الفروق',
            'claim_type' => 'نوع المطالبة التأمينية',
            'review_notes' => 'ملاحظات الفحص والتدقيق',
            'approved_by' => 'المعتمد بواسطة',
            'approved_at' => 'تاريخ وتوقيت الاعتماد',
            'created_by' => 'أنشئ بواسطة',
            'created_at' => 'تاريخ ووقت الإنشاء',
            'updated_at' => 'تاريخ ووقت التعديل',
            'deleted_at' => 'تاريخ ووقت الحذف',
            'snapshot' => 'اللقطة الحسابية الاكتوارية المفصلة',
            'calculation_snapshot' => 'لقطة تفاصيل الحسبة الاكتوارية',
            'exit_age_table_version' => 'إصدار جدول نسب سن الخروج',
            'documents' => 'المستندات والمرفقات',

            // الأعضاء وبيانات الخدمة
            'national_id' => 'الرقم القومي',
            'name' => 'اسم العضو',
            'employee_id' => 'رقم الموظف بالجهة',
            'department' => 'الإدارة / القطاع',
            'organization' => 'الجهة التابع لها',
            'section' => 'القسم',
            'job_title' => 'الوظيفة',
            'basic_salary' => 'الأجر الوظيفي (الأساسي)',
            'effective_date' => 'تاريخ سريان الأجر',
            'hiring_date' => 'تاريخ التعيين بالهيئة',
            'join_date' => 'تاريخ الاشتراك بالصندوق',
            'birth_date' => 'تاريخ الميلاد',
            'retirement_date' => 'تاريخ بلوغ سن التقاعد القانوني',
            'gender' => 'النوع',
            'is_founder' => 'عضو مؤسس',
            'is_seconded' => 'منتدب / معار',

            // القروض والسلف
            'loan_number' => 'رقم القرض',
            'loan_amount' => 'مبلغ القرض',
            'duration_months' => 'مدة السداد (بالشهور)',
            'installment_amount' => 'قيمة القسط الشهري',
            'first_installment_date' => 'تاريخ استحقاق أول قسط',
            'total_settled_amount' => 'إجمالي المسدد',
            'loan_settlement' => 'تسوية رصيد القرض المتبقي',
            'loan_exempt_months' => 'شهور الإعفاء من فوائد القرض',
            'loan_settlement_type' => 'طريقة تسوية القرض',
            'secondment_delay_interest_rate' => 'نسبة فائدة تأخير الإعارة %',
            'unpaid_secondment_contributions' => 'اشتراكات الإعارة غير المسددة',

            // الاشتراكات
            'subscription_amount' => 'مبلغ الاشتراك المحصل',
            'month' => 'الشهر',
            'year' => 'السنة',
            'is_paid' => 'حالة السداد',

            // السندات والشيكات واليومية
            'voucher_number' => 'رقم السند المالي',
            'voucher_type' => 'نوع السند',
            'check_number' => 'رقم الشيك',
            'check_date' => 'تاريخ الشيك',
            'bank_id' => 'البنك المسحوب عليه',
            'recipient_name' => 'اسم المستفيد من الشيك',
            'requires_authority_approval' => 'يتطلب موافقة هيئة الرقابة المالية',

            // الاستثمارات
            'title' => 'اسم الاستثمار / الوعاء',
            'type' => 'نوع الوعاء / التصنيف',
            'capital' => 'رأس المال المستثمر',
            'current_value' => 'القيمة الحالية',
            'annual_return_rate' => 'العائد السنوي %',
            'start_date' => 'تاريخ البدء',
            'maturity_date' => 'تاريخ الاستحقاق',
            'manager_name' => 'الجهة / مدير الاستثمار',
            'amount' => 'المبلغ',
            'notes' => 'ملاحظات',

            // العمليات التقنية والمسارات
            'url' => 'رابط الصفحة / المسار المطلوب',
            'status' => 'حالة العملية / الرمز البرمجي',
            'http_status' => 'رمز الاستجابة (HTTP Status)',
            'method' => 'طريقة الإرسال (HTTP Method)',
            'route_name' => 'اسم المسار البرمجي',
            'record_type' => 'نوع السجل بالنظام',
            'ip_address' => 'عنوان IP',
            'user_id' => 'معرف المستخدم',
            'exit_code' => 'كود انتهاء التشغيل (Exit Code)',
            'logs' => 'بيانات السجل (Logs)',
            'command' => 'أمر التشغيل (CLI Command)',
            'source' => 'مصدر التأسيس',
            'force' => 'تنفيذ إجباري',
            'rules' => 'القواعد واللائحة المطبقة',
            'message' => 'رسالة الإشعار',
            'target_email' => 'البريد الإلكتروني المستهدف',
            'attempted_at' => 'توقيت المحاولة',
        ];
        return $dictionary[$key] ?? $key;
    };

    // قاموس لترجمة القيم الثابتة من الإنجليزية للعربية وفك تشفير الـ Unicode
    $translateValue = function($value) {
        $dictionary = [
            'bank_deposit' => 'ودائع وشهادات بنكية',
            'treasury_bills' => 'أذونات وسندات خزانة',
            'stocks' => 'أسهم بالبورصة',
            'real_estate' => 'عقارات مشهرة',
            'funds' => 'وثائق صناديق استثمار',
            'submitted' => 'مقدم للفحص والمراجعة',
            'under_review' => 'قيد المراجعة والتدقيق',
            'approved' => 'معتمد ومصدق',
            'disbursed' => 'تم الصرف وتسليم الشيك',
            'rejected' => 'مرفوض',
            'cancelled' => 'ملغي',
            'retirement' => 'بلوغ سن التقاعد القانوني',
            'death' => 'وفاة أثناء الخدمة',
            'resignation' => 'استقالة / إنهاء خدمة',
            'disability' => 'عجز كلي أو جزئي',
            'asset' => 'أصول وممتلكات (مدين)',
            'liability' => 'خصوم والتزامات (دائن)',
            'equity' => 'حقوق ملكية ورأس مال (دائن)',
            'revenue' => 'إيرادات وموارد (دائن)',
            'expense' => 'مصروفات ومزايا (مدين)',
            'without_interest' => 'تسوية بدون فوائد مستقبلية',
            'with_interest' => 'تسوية شاملة للفوائد',
            'functional' => 'الأجر الوظيفي (أساسي)',
            'all_salaries' => 'إجمالي الأجور',
            'basic' => 'الأجر الأساسي',
            'male' => 'ذكر',
            'female' => 'أنثى',
            'receipt' => 'سند قبض',
            'payment' => 'سند صرف',
            'journal' => 'قيد يومية تسوية',
            '200' => '200 (تم بنجاح - OK)',
            '302' => '302 (تمت العملية بنجاح وجرى إعادة التوجيه)',
            '403' => '403 (محظور - غير مصرح به)',
            '404' => '404 (السجل غير موجود)',
            '500' => '500 (خطأ برمجي في الخادم)',
            'true' => 'نعم',
            'false' => 'لا',
            '1' => 'نعم',
            '0' => 'لا',
        ];

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        if (is_string($value)) {
            // فك تشفير تسلسلات الـ Unicode مثل \u0648
            $unescaped = preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($match) {
                return mb_convert_encoding(pack('H*', $match[1]), 'UTF-8', 'UCS-2BE');
            }, $value);

            // إذا كان نص JSON صالح يتم تنسيقه للقراءة
            $decoded = json_decode($unescaped, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            }

            return $dictionary[$unescaped] ?? $unescaped;
        }

        return $dictionary[(string)$value] ?? $value;
    };

    $renderCell = function($value) use ($translateValue, $translateField) {
        $raw = is_string($value) ? json_decode($value, true) : $value;
        if (is_array($raw)) {
            // فحص إذا كان السجل تنبيهاً تقنياً من المتصفح
            if (isset($raw[0]['type']) && $raw[0]['type'] === 'uncaught_error') {
                $err = $raw[0]['data'][0] ?? [];
                $msg = $err['message'] ?? 'تنبيه برمجي غير محدد';
                $file = $err['filename'] ?? '---';
                $line = $err['lineno'] ?? '-';
                return '<div class="alert alert-warning border mb-0 text-start p-2" dir="rtl">
                    <div class="fw-bold text-danger mb-1"><i class="fas fa-bug me-1"></i> تنبيه برمجي في واجهة المستخدم (Client JavaScript Notice)</div>
                    <div class="small mb-1"><strong>الرسالة:</strong> <code dir="ltr">' . e($msg) . '</code></div>
                    <div class="small mb-1"><strong>الصفحة:</strong> <span class="font-monospace text-muted" dir="ltr">' . e($file) . '</span></div>
                    <div class="small"><strong>السطر:</strong> ' . e($line) . '</div>
                </div>';
            }

            // إذا كانت مصفوفة مفتاح => قيمة، عرضها في جدول مصغر واضح
            $isAssoc = !empty($raw) && array_keys($raw) !== range(0, count($raw) - 1);
            if ($isAssoc) {
                $out = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0 bg-white small text-start">';
                foreach ($raw as $k => $v) {
                    $valStr = is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string)$v;
                    $out .= '<tr><td class="bg-light fw-bold" style="width: 35%;">' . e($translateField($k)) . '</td><td class="font-monospace text-secondary">' . e($valStr) . '</td></tr>';
                }
                $out .= '</table></div>';
                return $out;
            }
        }

        $val = $translateValue($value);
        if (is_string($val) && (str_starts_with(trim($val), '{') || str_starts_with(trim($val), '['))) {
            return '<pre class="bg-light p-2 rounded border mb-0 text-start font-monospace small" style="white-space: pre-wrap; word-break: break-all; max-height: 250px; overflow-y: auto;" dir="ltr">' . e($val) . '</pre>';
        }
        return e($val);
    };
@endphp

<div class="modal fade" id="auditModal{{ $log->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">🔍 تفاصيل حركة التدقيق #{{ $log->id }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-start bg-light">
                
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-white border rounded shadow-sm h-100">
                            <h6 class="fw-bold text-muted border-bottom pb-2">👤 منفذ العملية</h6>
                            <p class="mb-1 fw-bold text-primary fs-5">{{ $log->user?->name ?? 'نظام آلي / غير مسجل' }}</p>
                            <small class="text-muted fw-bold" dir="ltr">{{ $log->created_at->format('Y-m-d h:i:s A') }}</small>
                            <div class="mt-2 pt-2 border-top small text-muted">
                                <strong>عنوان IP:</strong> <span dir="ltr" class="text-danger fw-bold">{{ $log->ip_address }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-white border rounded shadow-sm h-100">
                            <h6 class="fw-bold text-muted border-bottom pb-2">🌐 تفاصيل الحركة والمسار</h6>
                            <p class="mb-1"><strong>بيان الإجراء:</strong> <span class="fw-bold text-dark">{!! $log->action_badge_html !!}</span></p>
                            <p class="mb-1"><strong>نوع السجل:</strong> <span class="badge bg-secondary">{{ $log->arabic_model_name }} @if($log->display_auditable_id) #{{ $log->display_auditable_id }} @endif</span></p>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                <small><strong>المسار البرمجي:</strong> <code dir="ltr" class="text-dark">{{ $log->route_name ?: ($log->action ?: '---') }}</code></small>
                                <small><strong>طريقة الطلب:</strong> <span class="badge bg-info text-dark">{{ $log->method ?: 'SYSTEM' }}</span></small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-white border rounded shadow-sm">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                        @if($log->action === 'updated') 🔄 تفاصيل التعديل (مقارنة البيانات)
                        @elseif($log->action === 'created') ➕ البيانات التي تم إضافتها
                        @elseif($log->action === 'deleted') 🗑️ البيانات التي تم حذفها
                        @else 📋 تفاصيل وبيانات العملية المسجلة
                        @endif
                    </h6>

                    @php
                        $meta = is_array($log->metadata) ? $log->metadata : (is_array(json_decode($log->metadata ?? '', true)) ? json_decode($log->metadata, true) : []);
                        $old = is_array($meta['old_values'] ?? null) ? $meta['old_values'] : [];
                        $new = is_array($meta['new_values'] ?? null) ? $meta['new_values'] : [];
                        $payload = is_array($log->input) ? $log->input : (is_array(json_decode($log->input ?? '', true)) ? json_decode($log->input, true) : (empty($log->input) ? [] : ['raw' => $log->input]));

                        // تجهيز البيانات العامة المدمجة في حال عدم وجود مقارنة قديم/جديد
                        $metaClean = collect($meta)->except(['old_values', 'new_values'])->toArray();
                        $generalData = array_merge($metaClean, (array)$payload);

                        if ($log->display_auditable_id && !isset($generalData['claim_id']) && !isset($generalData['id']) && !isset($generalData['member_id'])) {
                            $generalData['id'] = $log->display_auditable_id;
                        }
                        if ($log->response_status && !isset($generalData['status'])) {
                            $generalData['status'] = $log->response_status;
                        }
                    @endphp

                    @if($log->action === 'updated' && !empty($new) && !empty($old))
                        <div class="table-responsive">
                            <table class="table table-bordered text-center align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>اسم الحقل</th>
                                        <th>القيمة السابقة <span class="text-danger">(قبل التعديل)</span></th>
                                        <th>القيمة الحالية <span class="text-success">(بعد التعديل)</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach((array)$new as $key => $newValue)
                                        @php
                                            $oldValue = $old[$key] ?? '---';
                                        @endphp
                                        <tr>
                                            <td class="fw-bold bg-light text-start ps-3">
                                                {{ $translateField($key) }} <br>
                                                <small class="text-muted" dir="ltr">({{ $key }})</small>
                                            </td>
                                            <td class="text-danger fw-bold"><del>{!! $renderCell($oldValue) !!}</del></td>
                                            <td class="text-success fw-bold">{!! $renderCell($newValue) !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif(($log->action === 'created' || $log->action === 'deleted') && (!empty($new) || !empty($old)))
                        @php $dataToShow = (array) ($log->action === 'created' ? $new : $old); @endphp
                        <div class="table-responsive">
                            <table class="table table-bordered text-start align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 35%;">اسم الحقل</th>
                                        <th>القيمة المسجلة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dataToShow as $key => $value)
                                        <tr>
                                            <td class="fw-bold bg-light">
                                                {{ $translateField($key) }} <br>
                                                <small class="text-muted" dir="ltr">({{ $key }})</small>
                                            </td>
                                            <td class="fw-bold text-primary">{!! $renderCell($value) !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <!-- الواجهة الشاملة لكافة البيانات المسجلة -->
                        <div class="table-responsive">
                            <table class="table table-bordered text-start align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 35%;">اسم الحقل</th>
                                        <th>القيمة المسجلة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($generalData as $key => $value)
                                        <tr>
                                            <td class="fw-bold bg-light text-start">
                                                {{ $translateField($key) }} <br>
                                                <small class="text-muted" dir="ltr">({{ $key }})</small>
                                            </td>
                                            <td class="text-secondary fw-bold text-wrap" style="word-break: break-word;">
                                                {!! $renderCell($value) !!}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="text-center text-muted py-3">
                                                <i class="fas fa-check-circle text-success me-1"></i>
                                                تم تنفيذ الحركة بنجاح بالمعرف المرجعي #{{ $log->display_auditable_id ?: $log->id }} دون إرسال بيانات إضافية.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

            </div>
            <div class="modal-footer justify-content-center bg-light border-top-0 pt-0">
                <button type="button" class="btn btn-secondary px-5 fw-bold" data-bs-dismiss="modal">إغلاق النافذة</button>
            </div>
        </div>
    </div>
</div>
@endforeach

@endsection
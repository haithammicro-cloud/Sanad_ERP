@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl" style="max-width: 1100px;">
    <!-- الترويسة وأزرار التحكم والطباعة -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="fw-bold text-dark mb-0">
                    <i class="fas fa-file-contract text-danger me-2"></i>ملف استرداد مديونية ميزة رقم:
                </h4>
                <span class="badge bg-dark fs-6 font-monospace">{{ $overpaymentRecovery->recovery_number }}</span>
                <span class="badge {{ $overpaymentRecovery->status_badge_class }} fs-6">
                    {{ $overpaymentRecovery->status_name }}
                </span>
            </div>
            <div class="text-muted small mt-1">
                العضو: <strong class="text-primary fs-6">{{ $overpaymentRecovery->member->name }}</strong> | 
                الرقم القومي: <strong class="font-monospace text-dark">{{ $overpaymentRecovery->member->national_id }}</strong> | 
                كود الموظف: <strong>{{ $overpaymentRecovery->member->employee_id ?? $overpaymentRecovery->member->code ?? '---' }}</strong>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <!-- قائمة منسدلة للطباعة الرسمية المكتفية ذاتياً -->
            <div class="btn-group">
                <button type="button" class="btn btn-sm btn-primary fw-bold dropdown-toggle shadow-sm" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-print me-1"></i> 🖨️ طباعة التقارير الرسمية (A4)
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><h6 class="dropdown-header">المستندات الرسمية المعتمدة</h6></li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('benefits.overpayment_recoveries.print_memo', $overpaymentRecovery->id) }}" target="_blank">
                            <i class="fas fa-file-invoice text-primary me-2"></i><strong>1. مذكرة الفحص الجنائي المالي</strong>
                            <div class="small text-muted">تحديد مسؤولية الانحراف ومطابقة الأجر والخدمة</div>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('benefits.overpayment_recoveries.print_demand_notice', $overpaymentRecovery->id) }}" target="_blank">
                            <i class="fas fa-envelope-open-text text-danger me-2"></i><strong>2. خطاب الإنذار والمطالبة الرسمية (IBAN)</strong>
                            <div class="small text-muted">موجه للعضو مع بيانات الحسابات البنكية المعتمدة</div>
                        </a>
                    </li>
                    @if($overpaymentRecovery->is_installment)
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('benefits.overpayment_recoveries.print_installments', $overpaymentRecovery->id) }}" target="_blank">
                                <i class="fas fa-calendar-alt text-success me-2"></i><strong>3. محضر اتفاق وجدولة الأقساط</strong>
                                <div class="small text-muted">جدول الأقساط الشهرية وإقرار العضو بالسداد</div>
                            </a>
                        </li>
                    @endif
                    <li>
                        <a class="dropdown-item py-2" href="{{ route('benefits.overpayment_recoveries.print_legal_referral', $overpaymentRecovery->id) }}" target="_blank">
                            <i class="fas fa-gavel text-danger me-2"></i><strong>4. مذكرة الإحالة للشؤون القانونية</strong>
                            <div class="small text-muted">لتحريك دعوى قضائية لاسترداد أموال الصندوق</div>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- زر اعتماد الملف المحاسبي (Maker-Checker) -->
            @if($overpaymentRecovery->status === 'draft')
                @can('benefits.approve')
                    <form action="{{ route('benefits.overpayment_recoveries.approve', $overpaymentRecovery->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من اعتماد ملف الاسترداد وترحيل قيد اليومية العامة لإثبات المديونية بالحساب 1105؟');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success fw-bold shadow-sm">
                            <i class="fas fa-check-circle me-1"></i> اعتماد وترحيل القيد (1105)
                        </button>
                    </form>
                @endcan
            @endif

            <!-- زر تسجيل تحصيل دفعة / قسط -->
            @if(in_array($overpaymentRecovery->status, ['approved', 'partially_recovered', 'legal_referred']) && $overpaymentRecovery->balance_due > 0)
                @can('benefits.pay')
                    <button type="button" class="btn btn-sm btn-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#paymentModal">
                        <i class="fas fa-hand-holding-usd me-1"></i> تسجيل تحصيل بنكي (إشعار إيداع)
                    </button>
                @endcan
            @endif

            <!-- زر الإحالة للشؤون القانونية -->
            @if(in_array($overpaymentRecovery->status, ['approved', 'partially_recovered']) && $overpaymentRecovery->balance_due > 0)
                <button type="button" class="btn btn-sm btn-outline-danger fw-bold" data-bs-toggle="modal" data-bs-target="#legalModal">
                    <i class="fas fa-gavel me-1"></i> إحالة للشؤون القانونية
                </button>
            @endif

            <a href="{{ route('benefits.overpayment_recoveries.index') }}" class="btn btn-sm btn-secondary fw-bold">
                ← كل الملفات
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold shadow-sm py-2 mb-3">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show fw-bold shadow-sm py-2 mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- بطاقات الأرقام المالية المجمعة -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-danger border-4 bg-white p-3">
                <span class="text-muted small fw-bold">مبلغ الزيادة المطلوب استرداده:</span>
                <div class="fs-4 fw-bold font-monospace text-danger mt-1">
                    {{ number_format($overpaymentRecovery->overpayment_amount, 2) }} <small class="fs-6">ج.م</small>
                </div>
                <small class="text-muted">أصل المديونية الثابتة</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-success border-4 bg-white p-3">
                <span class="text-muted small fw-bold">المحصل والمسترد فعلياً:</span>
                <div class="fs-4 fw-bold font-monospace text-success mt-1">
                    {{ number_format($overpaymentRecovery->recovered_amount, 2) }} <small class="fs-6">ج.م</small>
                </div>
                <small class="text-success fw-bold">
                    تم تحصيل {{ $overpaymentRecovery->recovery_percentage }}%
                </small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-warning border-4 bg-white p-3">
                <span class="text-muted small fw-bold">المتبقي الواجب تحصيله:</span>
                <div class="fs-4 fw-bold font-monospace text-warning-emphasis mt-1">
                    {{ number_format($overpaymentRecovery->balance_due, 2) }} <small class="fs-6">ج.م</small>
                </div>
                <small class="text-muted">الرصيد المدين المتبقي بحساب 1105</small>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-info border-4 bg-white p-3">
                <span class="text-muted small fw-bold">حالة القيد المحاسبي والاعتماد:</span>
                <div class="fs-6 fw-bold text-dark mt-2">
                    @if($overpaymentRecovery->journalEntry)
                        <span class="badge bg-primary">قيد يومية #{{ $overpaymentRecovery->journal_entry_id }}</span>
                        <div class="small text-muted font-monospace mt-1">مرحل بتاريخ: {{ $overpaymentRecovery->journalEntry->date ? $overpaymentRecovery->journalEntry->date->format('Y/m/d') : '---' }}</div>
                    @else
                        <span class="badge bg-secondary">بانتظار الاعتماد والترحيل</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 1. بطاقة الفحص الجنائي والمطابقة الثلاثية للمبالغ والبيانات الوظيفية -->
    <div class="card border-0 shadow-sm mb-4 bg-white">
        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-balance-scale text-warning me-2"></i>تقرير الفحص الجنائي المالي وتحديد الانحراف الحسابي</span>
            <span class="badge bg-light text-dark font-monospace">قرار وزير الاقتصاد 548 لسنة 1994</span>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive mb-3">
                <table class="table table-bordered table-sm align-middle text-center mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 25%;">المستحق اللائحي النظري الصحيح</th>
                            <th style="width: 25%;">المبلغ المنصرف فعلياً بالشيك</th>
                            <th style="width: 25%;" class="table-danger">مبلغ الزيادة الواجب رده</th>
                            <th style="width: 25%;">الأجر الوظيفي المعتمد وقت الخروج</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="font-monospace fs-5 fw-bold text-primary">
                                {{ number_format($overpaymentRecovery->theoretical_entitlement, 2) }} ج.م
                            </td>
                            <td class="font-monospace fs-5 fw-bold text-dark">
                                {{ number_format($overpaymentRecovery->actual_disbursed_amount, 2) }} ج.م
                            </td>
                            <td class="font-monospace fs-5 fw-bold text-danger table-danger">
                                +{{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م
                            </td>
                            <td class="font-monospace fs-6 fw-bold text-dark">
                                {{ $overpaymentRecovery->functional_salary ? number_format($overpaymentRecovery->functional_salary, 2) . ' ج.م' : 'غير مسجل' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="row g-3">
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <small class="text-muted d-block">تاريخ الصرف الفعلي الأصلي:</small>
                        <strong class="font-monospace text-dark">{{ $overpaymentRecovery->settlement_date ? $overpaymentRecovery->settlement_date->format('Y/m/d') : '---' }}</strong>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <small class="text-muted d-block">تاريخ الفحص والاكتشاف:</small>
                        <strong class="font-monospace text-dark">{{ $overpaymentRecovery->discovery_date ? $overpaymentRecovery->discovery_date->format('Y/m/d') : '---' }}</strong>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <small class="text-muted d-block">رقم وتاريخ الشيك الأصلي المنصرف:</small>
                        <strong class="font-monospace text-danger">
                            {{ $overpaymentRecovery->original_check_number ?: '---' }}
                            @if($overpaymentRecovery->original_check_date)
                                ({{ $overpaymentRecovery->original_check_date->format('Y/m/d') }})
                            @endif
                        </strong>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 border rounded bg-light">
                        <small class="text-muted d-block">مدة الخدمة بالشهور:</small>
                        <strong class="font-monospace text-dark">{{ $overpaymentRecovery->service_months ?: '---' }} شهر</strong>
                    </div>
                </div>

                <div class="col-12">
                    <div class="p-3 border rounded border-warning bg-warning-subtle">
                        <div class="fw-bold text-dark mb-1">
                            <i class="fas fa-info-circle text-warning me-1"></i>سبب الخطأ الحسابي والانحراف التاريخي المستوجب للاسترداد:
                        </div>
                        <div class="text-dark">{{ $overpaymentRecovery->reason }}</div>
                    </div>
                </div>

                @if($overpaymentRecovery->legal_notes)
                    <div class="col-12">
                        <div class="p-3 border rounded border-danger bg-danger-subtle">
                            <div class="fw-bold text-danger mb-1">
                                <i class="fas fa-gavel me-1"></i>سجل متابعة الشؤون القانونية والإجراءات القضائية:
                            </div>
                            <div class="text-dark font-monospace small" style="white-space: pre-wrap;">{{ $overpaymentRecovery->legal_notes }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- 2. جدول جدولة سداد الأقساط الشهرية (إن وجدت) -->
    @if($overpaymentRecovery->is_installment || $overpaymentRecovery->installments->count() > 0)
        <div class="card border-0 shadow-sm mb-4 bg-white">
            <div class="card-header bg-success text-white fw-bold d-flex justify-content-between align-items-center">
                <span><i class="fas fa-calendar-check me-2"></i>جدول الأقساط الشهرية المتفق عليها للسداد ({{ $overpaymentRecovery->installments->count() }} قسط)</span>
                <a href="{{ route('benefits.overpayment_recoveries.print_installments', $overpaymentRecovery->id) }}" target="_blank" class="btn btn-sm btn-light fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة محضر الجدولة
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle text-center mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 8%;">رقم القسط</th>
                            <th style="width: 15%;">تاريخ الاستحقاق</th>
                            <th style="width: 15%;">قيمة القسط (ج.م)</th>
                            <th style="width: 15%;">الحالة</th>
                            <th style="width: 15%;">تاريخ السداد الفعلي</th>
                            <th style="width: 17%;">البنك / إشعار الإيداع</th>
                            <th style="width: 15%;">سند القبض</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overpaymentRecovery->installments as $inst)
                            <tr class="{{ $inst->status === 'paid' ? 'table-success' : '' }}">
                                <td class="fw-bold font-monospace">{{ $inst->installment_number }}</td>
                                <td class="font-monospace">{{ $inst->due_date ? $inst->due_date->format('Y/m/d') : '---' }}</td>
                                <td class="font-monospace fw-bold {{ $inst->status === 'paid' ? 'text-success' : 'text-danger' }}">
                                    {{ number_format($inst->amount, 2) }}
                                </td>
                                <td>
                                    <span class="badge {{ $inst->status_badge_class }}">
                                        {{ $inst->status_name }}
                                    </span>
                                </td>
                                <td class="font-monospace">
                                    {{ $inst->paid_at ? $inst->paid_at->format('Y/m/d') : '---' }}
                                </td>
                                <td>
                                    @if($inst->bank_receipt_number)
                                        <div class="font-monospace fw-bold">{{ $inst->bank_receipt_number }}</div>
                                        <small class="text-muted">{{ $inst->bank->name ?? '' }}</small>
                                    @else
                                        <span class="text-muted">---</span>
                                    @endif
                                </td>
                                <td>
                                    @if($inst->voucher)
                                        <a href="{{ route('vouchers.show', $inst->voucher_id) }}" class="badge bg-primary text-decoration-none font-monospace">
                                            {{ $inst->voucher->voucher_number }}
                                        </a>
                                    @else
                                        <span class="text-muted">---</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- 3. مسار التدقيق والحوكمة والاعتماد (Maker-Checker Audit Trail) -->
    <div class="card border-0 shadow-sm bg-white mb-4">
        <div class="card-header bg-light py-2 fw-bold text-dark border-bottom">
            <i class="fas fa-user-shield text-primary me-2"></i>مسار التدقيق الإداري والاعتماد المحاسبي (Audit Trail)
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-3 p-2 border rounded">
                        <div class="bg-primary text-white p-2 rounded-circle">
                            <i class="fas fa-user-edit"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">المحاسب منشئ الملف (Maker):</small>
                            <strong class="text-dark">{{ $overpaymentRecovery->creator->name ?? 'مستخدم النظام' }}</strong>
                            <div class="small text-muted font-monospace">{{ $overpaymentRecovery->created_at->format('Y/m/d - H:i:s') }}</div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-3 p-2 border rounded">
                        <div class="{{ $overpaymentRecovery->approved_by ? 'bg-success' : 'bg-secondary' }} text-white p-2 rounded-circle">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">المراجع المعتمد (Checker):</small>
                            <strong class="{{ $overpaymentRecovery->approved_by ? 'text-success' : 'text-muted' }}">
                                {{ $overpaymentRecovery->approver->name ?? 'في انتظار الاعتماد' }}
                            </strong>
                            @if($overpaymentRecovery->approved_at)
                                <div class="small text-muted font-monospace">{{ $overpaymentRecovery->approved_at->format('Y/m/d - H:i:s') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: تسجيل تحصيل بنكي وإصدار سند قبض -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('benefits.overpayment_recoveries.payment', $overpaymentRecovery->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold" id="paymentModalLabel">
                        <i class="fas fa-receipt me-2"></i>تسجيل تحصيل بنكي وإصدار سند قبض
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 small mb-3">
                        سيتم ترحيل قيد اليومية العامة تلقائياً (مدين حساب البنك 1101 / دائن مديونيات مزايا 1105) وإصدار سند قبض مالي رسمي برقم متسلسل مقفول.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">المبلغ المحصل (ج.م) *:</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0.01" max="{{ $overpaymentRecovery->balance_due }}" name="amount" class="form-control font-monospace fw-bold text-success fs-5" value="{{ $overpaymentRecovery->balance_due }}" required>
                            <span class="input-group-text bg-success text-white fw-bold">ج.م</span>
                        </div>
                        <small class="text-muted">الرصيد المتبقي الإجمالي: {{ number_format($overpaymentRecovery->balance_due, 2) }} ج.م</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">البنك المودع به الحساب *:</label>
                        <select name="bank_id" class="form-select" required>
                            @foreach($banks as $bank)
                                <option value="{{ $bank->id }}">
                                    {{ $bank->name }} - حساب: {{ $bank->account_number }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">تاريخ الإيداع / السداد *:</label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">رقم إشعار الإيداع البنكي *:</label>
                            <input type="text" name="bank_receipt_number" class="form-control font-monospace" placeholder="رقم الإشعار..." required>
                        </div>
                    </div>

                    @if($overpaymentRecovery->is_installment)
                        <div class="mb-3">
                            <label class="form-label small fw-bold">ربط بقسط محدد (اختياري):</label>
                            <select name="installment_id" class="form-select form-select-sm">
                                <option value="">-- تسديد بدون ربط بقسط محدد --</option>
                                @foreach($overpaymentRecovery->installments->where('status', '!=', 'paid') as $pInst)
                                    <option value="{{ $pInst->id }}">
                                        قسط #{{ $pInst->installment_number }} (استحقاق: {{ $pInst->due_date ? $pInst->due_date->format('Y/m/d') : '' }} - مبلغ: {{ number_format($pInst->amount, 2) }} ج.م)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="mb-0">
                        <label class="form-label small fw-bold">ملاحظات التحصيل:</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="ملاحظات إضافية على عملية الإيداع...">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">
                        <i class="fas fa-check me-1"></i> تأكيد السداد وإصدار السند
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: إحالة للشؤون القانونية -->
<div class="modal fade" id="legalModal" tabindex="-1" aria-labelledby="legalModalLabel" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('benefits.overpayment_recoveries.refer_to_legal', $overpaymentRecovery->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="legalModalLabel">
                        <i class="fas fa-gavel me-2"></i>إحالة الملف للشؤون القانونية
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-warning py-2 small mb-3">
                        سيتم تحويل حالة الملف إلى «محال للشؤون القانونية» وإعداد مذكرة الإحالة القضائية الرسمية لتحريك دعوى استرداد أموال الصندوق.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">ملاحظات وأسباب الإحالة القانونية *:</label>
                        <textarea name="legal_notes" rows="4" class="form-control" placeholder="وضح أسباب الإحالة (مثل: امتناع العضو عن الرد على الإنذار الرسمي المرسل بتاريخ...، أو تعثر التسوية الودية)..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-danger fw-bold px-4">
                        <i class="fas fa-gavel me-1"></i> تأكيد التحويل القانوني
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

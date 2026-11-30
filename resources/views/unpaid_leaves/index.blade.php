@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <!-- الترويسة الرئيسية -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-calendar-minus text-primary me-2"></i> سجل الإجازات بدون مرتب وسداد الاشتراكات
            </h4>
            <small class="text-muted">حساب الاشتراكات التأمينية المستحقة ومتابعة تحصيلها (كلياً أو على أجزاء) طبقاً للائحة النظام الأساسي</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('unpaid_leaves.report', request()->query()) }}" target="_blank" class="btn btn-sm btn-dark fw-bold px-3 shadow-sm" title="طباعة كشف مجمع لكافة الأعضاء وفق التصفية الحالية">
                <i class="fas fa-print me-1"></i> طباعة كشف التقرير المجمع
            </a>
            <button type="button" class="btn btn-sm btn-primary fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createLeaveModal">
                <i class="fas fa-plus-circle me-1"></i> تسجيل طلب إجازة جديد
            </button>
            <a href="{{ route('subscriptions.index') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                <i class="fas fa-hand-holding-usd me-1"></i> الاشتراكات الشهرية
            </a>
        </div>
    </div>

    <!-- رسائل التنبيه -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold py-2 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show fw-bold py-2 shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            @foreach($errors->all() as $err)
                <span>{{ $err }}</span>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- بطاقات المؤشرات المالية -->
    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-primary border-4 bg-white">
                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold">إجمالي المطالبات المطلوبة</div>
                        <div class="h5 fw-bold text-primary mb-0 font-monospace">{{ number_format($metrics['total_required'] ?? 0, 2) }} ج.م</div>
                        <small class="text-muted">{{ $metrics['total_count'] ?? 0 }} طلب إجازة</small>
                    </div>
                    <div class="fs-2 text-primary opacity-50"><i class="fas fa-file-invoice-dollar"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-success border-4 bg-white">
                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold">إجمالي المحصل الفعلي</div>
                        <div class="h5 fw-bold text-success mb-0 font-monospace">{{ number_format($metrics['total_paid'] ?? 0, 2) }} ج.م</div>
                        <small class="text-success fw-bold">{{ $metrics['paid_count'] ?? 0 }} مسدد بالكامل</small>
                    </div>
                    <div class="fs-2 text-success opacity-50"><i class="fas fa-check-double"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-danger border-4 bg-white">
                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold">المتبقي قيد التحصيل</div>
                        <div class="h5 fw-bold text-danger mb-0 font-monospace">{{ number_format($metrics['total_remaining'] ?? 0, 2) }} ج.م</div>
                        <small class="text-danger fw-bold">{{ $metrics['unpaid_count'] ?? 0 }} غير مسدد</small>
                    </div>
                    <div class="fs-2 text-danger opacity-50"><i class="fas fa-hourglass-half"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-warning border-4 bg-white">
                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold">السداد الجزئي (أقساط)</div>
                        <div class="h5 fw-bold text-warning mb-0 font-monospace">{{ $metrics['partial_count'] ?? 0 }} طلب</div>
                        <small class="text-muted">مسدد على أجزاء</small>
                    </div>
                    <div class="fs-2 text-warning opacity-50"><i class="fas fa-coins"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- محرك البحث والتصفية -->
    <div class="card shadow-sm mb-3 border-0 bg-light">
        <div class="card-body p-2">
            <form action="{{ route('unpaid_leaves.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold small text-dark mb-1">بحث برقم الطلب / العضو / الرقم القومي / رقم القرار</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="اكتب للبحث...">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-dark mb-1">حالة السداد</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- جميع الحالات --</option>
                        <option value="unpaid" {{ request('status') == 'unpaid' ? 'selected' : '' }}>غير مسدد (مطالبة مفتوحة)</option>
                        <option value="partially_paid" {{ request('status') == 'partially_paid' ? 'selected' : '' }}>مسدد جزئياً (على أجزاء)</option>
                        <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>مسدد بالكامل</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-dark mb-1">السنة</label>
                    <select name="year" class="form-select form-select-sm font-monospace">
                        <option value="">-- كل السنوات --</option>
                        @foreach(range(date('Y'), 1994) as $y)
                            <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-dark w-50 fw-bold"><i class="fas fa-filter me-1"></i> تصفية</button>
                    <a href="{{ route('unpaid_leaves.index') }}" class="btn btn-sm btn-outline-danger w-50 fw-bold">إلغاء</a>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول الإجازات بدون مرتب -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-dark text-white fw-bold py-2 px-3 small d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list me-1"></i> قائمة طلبات الإجازة بدون مرتب والمبالغ المستحقة</span>
            <span class="badge bg-secondary">{{ $leaves->total() }} سجل</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover text-center align-middle mb-0 font-monospace-cells">
                <thead class="table-light small">
                    <tr>
                        <th>رقم الطلب</th>
                        <th>بيانات العضو</th>
                        <th>مدة الإجازة</th>
                        <th>الأساسي والنسبة</th>
                        <th>الشهري</th>
                        <th>الإجمالي المطلوب</th>
                        <th>المسدد</th>
                        <th>المتبقي</th>
                        <th>حالة السداد</th>
                        <th class="d-print-none" style="min-width: 170px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($leaves as $leave)
                    <tr>
                        <td class="fw-bold font-monospace text-primary">
                            {{ $leave->request_number }}
                            @if($leave->decision_number)
                                <div class="text-muted x-small">قرار: {{ $leave->decision_number }}</div>
                            @endif
                        </td>
                        <td class="text-start">
                            @if($leave->member)
                                <a href="{{ route('members.statement', $leave->member_id) }}" class="fw-bold text-dark text-decoration-none d-block">
                                    {{ $leave->member->name }}
                                </a>
                                <div class="text-muted x-small font-monospace">
                                    كود: {{ $leave->member->code }} | قومي: {{ $leave->member->national_id }}
                                </div>
                                <div class="text-muted x-small">
                                    {{ $leave->member->department->name ?? 'الإدارة غير محددة' }}
                                </div>
                            @else
                                <span class="fw-bold text-danger d-block">عضو غير مسجل (معرف: {{ $leave->member_id }})</span>
                                <div class="text-muted x-small font-monospace">
                                    كود: --- | قومي: ---
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold font-monospace">
                                {{ \Carbon\Carbon::parse($leave->start_date)->format('Y/m/d') }}
                            </div>
                            <div class="text-muted x-small font-monospace">
                                إلى {{ \Carbon\Carbon::parse($leave->end_date)->format('Y/m/d') }}
                            </div>
                            <span class="badge bg-light text-dark border mt-1">
                                {{ $leave->total_months }} {{ $leave->total_months == 1 ? 'شهر' : 'شهور' }}
                            </span>
                        </td>
                        <td>
                            @if($leave->is_multi_period)
                                <span class="badge bg-secondary font-monospace"><i class="fas fa-layer-group me-1"></i> {{ count($leave->periods_breakdown) }} فترات أجور</span>
                                <div class="x-small text-muted font-monospace mt-1">تدرج سنوي</div>
                            @else
                                <div class="fw-bold font-monospace">{{ number_format($leave->basic_salary, 2) }} ج.م</div>
                                <span class="badge bg-info text-dark font-monospace">{{ number_format($leave->contribution_percentage, 2) }}%</span>
                            @endif
                        </td>
                        <td class="fw-bold text-dark font-monospace">
                            @if($leave->is_multi_period)
                                <span class="text-muted small">بحسب الفترة</span>
                            @else
                                {{ number_format($leave->monthly_subscription_amount, 2) }} ج.م
                            @endif
                        </td>
                        <td class="fw-bold text-primary font-monospace bg-light">
                            {{ number_format($leave->total_required_amount, 2) }} ج.م
                            @if($leave->has_delay_penalty || $leave->has_investment_return)
                                <div class="x-small text-muted font-sans" style="font-size: 11px;">
                                    أصل: {{ number_format($leave->base_amount ?: $leave->total_required_amount, 2) }}
                                    @if($leave->has_delay_penalty && $leave->delay_penalty_amount > 0)
                                        <span class="text-danger d-block">+ غرامة: {{ number_format($leave->delay_penalty_amount, 2) }}</span>
                                    @endif
                                    @if($leave->has_investment_return && $leave->investment_return_amount > 0)
                                        <span class="text-primary d-block">+ استثمار: {{ number_format($leave->investment_return_amount, 2) }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="fw-bold text-success font-monospace">
                            {{ number_format($leave->paid_amount, 2) }} ج.م
                            @if($leave->payments->count() > 0)
                                <div class="x-small text-muted">({{ $leave->payments->count() }} دفعة)</div>
                            @endif
                        </td>
                        <td class="fw-bold text-danger font-monospace">
                            {{ number_format($leave->remaining_amount, 2) }} ج.م
                        </td>
                        <td>
                            @if($leave->payment_status === 'paid')
                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> مسدد بالكامل</span>
                            @elseif($leave->payment_status === 'partially_paid')
                                <span class="badge bg-warning text-dark"><i class="fas fa-hourglass-half me-1"></i> مسدد جزئياً ({{ $leave->payment_percentage }}%)</span>
                            @else
                                <span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i> غير مسدد</span>
                            @endif
                        </td>
                        <td class="d-print-none text-nowrap">
                            <!-- زر السداد -->
                            @if($leave->remaining_amount > 0)
                                <button type="button" class="btn btn-sm btn-success fw-bold py-1 px-2 me-1" 
                                        onclick="openPaymentModal({{ $leave->id }}, '{{ $leave->request_number }}', '{{ addslashes($leave->member->name ?? '') }}', {{ $leave->remaining_amount }})" 
                                        title="تسجيل دفعة سداد">
                                    <i class="fas fa-hand-holding-usd"></i> سداد
                                </button>
                            @endif

                            <!-- طباعة إذن سداد / تقرير رسمي -->
                            <a href="{{ route('unpaid_leaves.print', $leave->id) }}" target="_blank" class="btn btn-sm btn-dark py-1 px-2 me-1" title="طباعة إذن / كشف سداد رسمي">
                                <i class="fas fa-print"></i>
                            </a>

                            <!-- زر عرض الدفعات السابقة إن وجدت -->
                            @if($leave->payments->count() > 0)
                                <button type="button" class="btn btn-sm btn-outline-info py-1 px-2 me-1" 
                                        data-bs-toggle="modal" data-bs-target="#viewPaymentsModal_{{ $leave->id }}" 
                                        title="عرض سجل الدفعات">
                                    <i class="fas fa-receipt"></i>
                                </button>
                            @endif

                            <!-- زر إعادة الاحتساب وتحديث الفترات وفق الأجور الحالية إذا لم يُسدد أي مبلغ -->
                            @if($leave->paid_amount == 0 && $leave->payments->count() == 0)
                                <form action="{{ route('unpaid_leaves.recalculate', $leave->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل تريد إعادة احتساب فترات وقيمة الإجازة برقم ({{ $leave->request_number }}) وفق أحدث تدرج للأجور وتواريخ السريان؟');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning py-1 px-2 me-1" title="إعادة احتساب وتحديث الفترات وفق الأجور الحالية">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </form>
                            @endif

                            <!-- زر الحذف إذا لم يُسدد أي مبلغ -->
                            @if($leave->paid_amount == 0 && $leave->payments->count() == 0)
                                <form action="{{ route('unpaid_leaves.destroy', $leave->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف طلب الإجازة هذا؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="حذف الطلب">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>

                    <!-- Modal عرض دفعات السداد لهذه الإجازة -->
                    @if($leave->payments->count() > 0)
                    <div class="modal fade" id="viewPaymentsModal_{{ $leave->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content text-start" dir="rtl">
                                <div class="modal-header bg-info text-white">
                                    <h6 class="modal-title fw-bold">
                                        <i class="fas fa-receipt me-1"></i> سجل دفعات السداد - طلب {{ $leave->request_number }} ({{ $leave->member?->name ?? 'عضو غير مسجل' }})
                                    </h6>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-3">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered text-center align-middle mb-0">
                                            <thead class="table-light small">
                                                <tr>
                                                    <th>رقم الإيصال</th>
                                                    <th>تاريخ السداد</th>
                                                    <th>طريقة السداد</th>
                                                    <th>المبلغ</th>
                                                    <th>سند القبض / القيد</th>
                                                    <th>ملاحظات</th>
                                                </tr>
                                            </thead>
                                            <tbody class="small font-monospace">
                                                @foreach($leave->payments as $pmt)
                                                <tr>
                                                    <td class="fw-bold text-primary">{{ $pmt->payment_number }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($pmt->payment_date)->format('Y-m-d') }}</td>
                                                    <td>
                                                        @if($pmt->payment_method == 'bank_transfer')
                                                            <span class="badge bg-primary">{{ payment_method_label($pmt->payment_method) }} ({{ $pmt->bank->name ?? 'البنك' }})</span>
                                                        @elseif($pmt->payment_method == 'cheque')
                                                            <span class="badge bg-warning text-dark">{{ payment_method_label($pmt->payment_method) }}{{ $pmt->check_number ? ' رقم ' . $pmt->check_number : '' }}</span>
                                                        @else
                                                            <span class="badge bg-secondary">{{ payment_method_label($pmt->payment_method) }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="fw-bold text-success">{{ number_format($pmt->amount, 2) }} ج.م</td>
                                                    <td>
                                                        @if($pmt->voucher)
                                                            <span class="badge bg-dark">{{ $pmt->voucher->voucher_number }}</span>
                                                        @endif
                                                        @if($pmt->journalEntry)
                                                            <span class="badge bg-light text-dark border">قيد #{{ $pmt->journalEntry->entry_number }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-start">{{ $pmt->notes ?? '-' }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="modal-footer p-2">
                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            <i class="fas fa-folder-open fs-2 d-block mb-2 text-secondary"></i>
                            لا توجد طلبات إجازة بدون مرتب مسجلة مطابقة للبحث.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($leaves->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $leaves->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Modal: تسجيل طلب إجازة جديد وحساب الاشتراكات -->
<div class="modal fade" id="createLeaveModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg">
        <div class="modal-content text-start" dir="rtl">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-calendar-plus me-1"></i> تسجيل طلب إجازة بدون مرتب وحساب الاشتراكات
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('unpaid_leaves.store') }}" method="POST" id="createLeaveForm">
                @csrf
                <div class="modal-body p-3">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>تنويه لائحى:</strong> وفقاً للمادة (7) و (8) من قرار 548 لسنة 1994، يلتزم العضو خلال فترة الإجازة بدون مرتب أو الإعارة بسداد كامل اشتراكات الصندوق (حصة العضو + حصة الهيئة) للحفاظ على تسلسل مدته التأمينية.
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-12">
                            <label class="form-label fw-bold">اختر العضو <span class="text-danger">*</span></label>
                            <select name="member_id" id="member_select" class="form-select select2-ajax-members fw-bold" style="width: 100%;" required>
                                <option value="">-- ابحث بالاسم، الرقم القومي، أو الكود --</option>
                            </select>
                            <small class="text-muted x-small d-block mt-1">
                                <i class="fas fa-search me-1"></i> محرك بحث موحد وسريع متصل مباشرة بقاعدة البيانات.
                            </small>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ بدء الإجازة <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" id="leave_start_date" class="form-control" required onchange="recalculateLeave()">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ نهاية الإجازة <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" id="leave_end_date" class="form-control" required onchange="recalculateLeave()">
                        </div>
                    </div>

                    <input type="hidden" name="periods_breakdown" id="periods_breakdown_input">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الأجر الأساسي الخاضع للاشتراك (ج.م) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="basic_salary" id="leave_basic_salary" class="form-control font-monospace" required oninput="recalculateLeaveLocally()">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">نسبة الاستقطاع الشهري (%) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="contribution_percentage" id="leave_percentage" class="form-control font-monospace" required oninput="recalculateLeaveLocally()">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="applyFullRate()" title="تطبيق النسبة الكاملة">حصة كاملة</button>
                            </div>
                            <small class="text-primary x-small d-block mt-1" id="rate_hint">يتم جلب الأجر التاريخي والنسبة القانونية آلياً وفق تاريخ بدء الإجازة وعمر العضو</small>
                        </div>
                    </div>

                    <!-- تفصيل فترات الإجازة وتدرج الأجور القانونية في حال تعدد الفترات أو السنوات -->
                    <div id="multi_periods_section" class="mb-3" style="display: none;">
                        <div class="card border-primary shadow-sm">
                            <div class="card-header bg-primary text-white py-1 px-2 d-flex justify-content-between align-items-center">
                                <span class="small fw-bold"><i class="fas fa-layer-group me-1"></i> تفصيل فترات الإجازة وتدرج الأجور القانونية</span>
                                <span class="badge bg-light text-primary font-monospace" id="multi_periods_badge">0 فترات</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered text-center align-middle mb-0 font-monospace" style="font-size: 11px;">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>من تاريخ</th>
                                                <th>إلى تاريخ</th>
                                                <th>الشهور</th>
                                                <th>الأجر الوظيفي</th>
                                                <th>النسبة</th>
                                                <th>الاشتراك الشهري</th>
                                                <th>إجمالي الفترة</th>
                                            </tr>
                                        </thead>
                                        <tbody id="multi_periods_tbody">
                                        </tbody>
                                        <tfoot class="table-light fw-bold">
                                            <tr>
                                                <td colspan="3" class="text-start pe-2">المجموع الكلي لأصل الاشتراكات</td>
                                                <td id="multi_periods_total_months" class="text-dark">0 شهر</td>
                                                <td colspan="3">-</td>
                                                <td id="multi_periods_total_base" class="text-primary">0.00 ج.م</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- خيارات غرامة التأخير ومعدل عائد الاستثمار اللائحي -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="card h-100 border p-2 bg-white shadow-sm {{ empty($enableDelayPenalty) ? 'opacity-75 bg-light' : '' }}">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="has_delay_penalty" id="has_delay_penalty_check" value="1" onchange="toggleDelayPenalty()" {{ !empty($enableDelayPenalty) ? 'checked' : 'disabled' }}>
                                    <label class="form-check-label fw-bold {{ !empty($enableDelayPenalty) ? 'text-danger' : 'text-muted' }}" for="has_delay_penalty_check">
                                        <i class="fas fa-exclamation-triangle me-1"></i> تطبيق غرامة تأخير
                                    </label>
                                    @if(empty($enableDelayPenalty))
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1 small" style="font-size: 10px;">معطلة بالإعدادات العامة</span>
                                    @endif
                                </div>
                                <div id="delay_penalty_fields" style="{{ !empty($enableDelayPenalty) ? '' : 'display: none;' }}">
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">نسبة الغرامة (%)</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" name="delay_penalty_rate" id="delay_penalty_rate_input" class="form-control font-monospace text-center bg-light" value="{{ number_format($delayPenaltyRate ?? 0.0, 2, '.', '') }}" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;" {{ empty($enableDelayPenalty) ? 'disabled' : '' }}>
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">مبلغ الغرامة (ج.م)</label>
                                            <input type="number" step="0.01" name="delay_penalty_amount" id="delay_penalty_amount_input" class="form-control form-control-sm font-monospace text-center bg-light" value="0.00" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;" {{ empty($enableDelayPenalty) ? 'disabled' : '' }}>
                                        </div>
                                    </div>
                                    <small class="x-small text-muted d-block mt-1">تُحدد النسبة والمبلغ تلقائياً وفق إعدادات ولائحة الصندوق وغير قابلة للتعديل الشخصي.</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card h-100 border p-2 bg-white shadow-sm {{ empty($enableInvestmentReturn) ? 'opacity-75 bg-light' : '' }}">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="has_investment_return" id="has_investment_return_check" value="1" onchange="toggleInvestmentReturn()" {{ !empty($enableInvestmentReturn) ? 'checked' : 'disabled' }}>
                                    <label class="form-check-label fw-bold {{ !empty($enableInvestmentReturn) ? 'text-primary' : 'text-muted' }}" for="has_investment_return_check">
                                        <i class="fas fa-chart-line me-1"></i> إضافة عائد استثمار (مادة 7)
                                    </label>
                                    @if(empty($enableInvestmentReturn))
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary ms-1 small" style="font-size: 10px;">معطل بالإعدادات العامة</span>
                                    @endif
                                </div>
                                <div id="investment_return_fields" style="{{ !empty($enableInvestmentReturn) ? '' : 'display: none;' }}">
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">معدل الاستثمار السنوي</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" name="investment_return_rate" id="investment_return_rate_input" class="form-control font-monospace text-center bg-light" value="{{ number_format($investmentReturnRate ?? 0.0, 2, '.', '') }}" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;" {{ empty($enableInvestmentReturn) ? 'disabled' : '' }}>
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">قيمة العائد (ج.م)</label>
                                            <input type="number" step="0.01" name="investment_return_amount" id="investment_return_amount_input" class="form-control form-control-sm font-monospace text-center bg-light" value="0.00" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;" {{ empty($enableInvestmentReturn) ? 'disabled' : '' }}>
                                        </div>
                                    </div>
                                    <small class="x-small text-muted d-block mt-1">تُحدد النسبة والمبلغ تلقائياً وفق المادة (7) وإعدادات الصندوق وغير قابلة للتعديل الشخصي.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- صندوق النتائج الحسابية الفورية والتفصيلية -->
                    <div class="card bg-light border p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-calculator me-1"></i> البيان الحسابي التقديري</h6>
                            <span class="badge bg-primary px-2" id="calc_status_badge">حساب لائحى فوري</span>
                        </div>
                        
                        <div class="row text-center g-2 font-monospace mb-2">
                            <div class="col-3">
                                <div class="p-2 border rounded bg-white">
                                    <small class="text-muted d-block" style="font-size: 11px;">عدد الشهور</small>
                                    <span class="fw-bold text-dark" id="calc_months">0 شهر</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-white">
                                    <small class="text-muted d-block" style="font-size: 11px;">الاشتراك الشهري</small>
                                    <span class="fw-bold text-primary" id="calc_monthly">0.00 ج.م</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-white">
                                    <small class="text-muted d-block" style="font-size: 11px;">أصل الاشتراكات</small>
                                    <span class="fw-bold text-secondary" id="calc_base">0.00 ج.م</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-white border-success">
                                    <small class="text-muted d-block" style="font-size: 11px;">الإجمالي النهائي</small>
                                    <span class="h6 fw-bold text-success mb-0" id="calc_total">0.00 ج.م</span>
                                </div>
                            </div>
                        </div>

                        <!-- تفصيل عناصر ومراحل الحساب -->
                        <div class="p-2 bg-white border rounded small">
                            <div class="fw-bold text-dark mb-1"><i class="fas fa-list-ol me-1 text-primary"></i> خطوات الحساب وتوزيع المطالبة:</div>
                            <ul class="list-unstyled mb-0 font-monospace" style="font-size: 12px;" id="calculation_steps_list">
                                <li class="text-muted">• اختر العضو والتواريخ لعرض خطوات الاحتساب التفصيلية...</li>
                            </ul>
                        </div>
                    </div>

                    <div class="row g-3 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم وتاريخ قرار الإجازة (إن وجد)</label>
                            <input type="text" name="decision_number" class="form-control" placeholder="مثال: قرار إداري رقم 125 لسنة 2026">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">ملاحظات إضافية</label>
                            <input type="text" name="notes" class="form-control" placeholder="جهة السفر أو جهة الإعارة أو سبب الإجازة...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer p-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                        <i class="fas fa-save me-1"></i> حفظ الطلب واعتماد المطالبة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: تسجيل دفعة سداد مالية (أقساط أو سداد كلي) -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content text-start" dir="rtl">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-hand-holding-usd me-1"></i> تحصيل دفعة سداد لاشتراكات إجازة
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST" id="recordPaymentForm">
                @csrf
                <div class="modal-body p-3">
                    <div class="card bg-light border p-2 mb-3">
                        <div class="small fw-bold text-dark" id="modal_member_name">العضو: ---</div>
                        <div class="small text-muted font-monospace" id="modal_request_num">طلب رقم: ---</div>
                        <div class="d-flex justify-content-between align-items-center mt-1 border-top pt-1">
                            <span class="small fw-bold text-danger">المتبقي المطلوب:</span>
                            <span class="h6 fw-bold text-danger mb-0 font-monospace" id="modal_remaining_val">0.00 ج.م</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">المبلغ المسدد الآن (ج.م) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="amount" id="payment_amount_input" class="form-control font-monospace fw-bold" required min="1">
                            <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="payFullRemaining()">كامل المتبقي</button>
                        </div>
                        <small class="text-muted x-small">يمكن سداد المبلغ على أجزاء أو دفعة واحدة</small>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ السداد <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control font-monospace" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">طريقة السداد <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method_select" class="form-select fw-bold" required onchange="togglePaymentMethodFields(this.value)">
                                @include('partials.payment_method_options', ['selectedCode' => 'cash', 'showAccount' => true])
                            </select>
                        </div>
                    </div>

                    <div id="bank_details_fields" style="display: none;">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">الحساب البنكي / البنك</label>
                                <select name="bank_id" id="payment_bank_id" class="form-select">
                                    <option value="">-- اختر البنك --</option>
                                    @foreach($banks as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->account_number }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">رقم الشيك / الحوالة</label>
                                <input type="text" name="check_number" class="form-control font-monospace" placeholder="رقم الشيك أو الحوالة...">
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold">ملاحظات السداد</label>
                        <input type="text" name="notes" class="form-control" placeholder="ملاحظات تظهر في إيصال السداد وسند القبض...">
                    </div>
                </div>
                <div class="modal-footer p-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-3">
                        <i class="fas fa-check-circle me-1"></i> اعتماد التحصيل وتوليد القيد المحاسبي
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const isDelayPenaltyConfigEnabled = {{ !empty($enableDelayPenalty) ? 'true' : 'false' }};
const isInvestmentReturnConfigEnabled = {{ !empty($enableInvestmentReturn) ? 'true' : 'false' }};
let currentRemaining = 0;

function calculateMonthsCount(startDateStr, endDateStr) {
    if (!startDateStr || !endDateStr) return 0;
    const start = new Date(startDateStr);
    const end = new Date(endDateStr);
    if (end < start) return 0;

    // نهاية مشمولة (Inclusive): إضافة يوم لحساب الفترة اللائحية بدقة
    const effectiveEnd = new Date(end.getTime());
    effectiveEnd.setDate(effectiveEnd.getDate() + 1);

    let months = (effectiveEnd.getFullYear() - start.getFullYear()) * 12 + (effectiveEnd.getMonth() - start.getMonth());
    const anchor = new Date(start.getTime());
    anchor.setMonth(anchor.getMonth() + months);
    if (anchor > effectiveEnd) {
        months--;
        anchor.setTime(start.getTime());
        anchor.setMonth(anchor.getMonth() + months);
    }

    const diffMs = effectiveEnd - anchor;
    const leftoverDays = Math.round(diffMs / (1000 * 60 * 60 * 24));
    if (leftoverDays > 15) {
        months++;
    }

    return Math.max(1, months);
}

function toggleDelayPenalty() {
    if (!isDelayPenaltyConfigEnabled) {
        document.getElementById('has_delay_penalty_check').checked = false;
        document.getElementById('delay_penalty_fields').style.display = 'none';
        recalculateLeaveLocally();
        return;
    }
    const isChecked = document.getElementById('has_delay_penalty_check').checked;
    const fields = document.getElementById('delay_penalty_fields');
    fields.style.display = isChecked ? 'block' : 'none';
    recalculateLeaveLocally();
}

function toggleInvestmentReturn() {
    if (!isInvestmentReturnConfigEnabled) {
        document.getElementById('has_investment_return_check').checked = false;
        document.getElementById('investment_return_fields').style.display = 'none';
        recalculateLeaveLocally();
        return;
    }
    const isChecked = document.getElementById('has_investment_return_check').checked;
    const fields = document.getElementById('investment_return_fields');
    fields.style.display = isChecked ? 'block' : 'none';
    recalculateLeaveLocally();
}

function recalculateCustomTotals() {
    const base = parseFloat(document.getElementById('calc_base').dataset.raw || 0);
    const hasPenalty = isDelayPenaltyConfigEnabled && document.getElementById('has_delay_penalty_check').checked;
    const penaltyAmt = hasPenalty ? (parseFloat(document.getElementById('delay_penalty_amount_input').value) || 0) : 0;
    const hasInvest = isInvestmentReturnConfigEnabled && document.getElementById('has_investment_return_check').checked;
    const investAmt = hasInvest ? (parseFloat(document.getElementById('investment_return_amount_input').value) || 0) : 0;

    const grandTotal = Math.round((base + penaltyAmt + investAmt) * 100) / 100;
    document.getElementById('calc_total').innerText = `${grandTotal.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;
    renderStepsList(base, penaltyAmt, investAmt, grandTotal);
}

let currentPeriods = [];

function fetchLeavePreview(isManualInput = false) {
    const memberId = $('#member_select').val();
    const startVal = document.getElementById('leave_start_date').value;
    const endVal = document.getElementById('leave_end_date').value;
    const hasPenalty = (isDelayPenaltyConfigEnabled && document.getElementById('has_delay_penalty_check').checked) ? 1 : 0;
    const pRate = document.getElementById('delay_penalty_rate_input').value || {{ (float) ($delayPenaltyRate ?? 0.0) }};
    const hasInvest = (isInvestmentReturnConfigEnabled && document.getElementById('has_investment_return_check').checked) ? 1 : 0;
    const iRate = document.getElementById('investment_return_rate_input').value || {{ (float) ($investmentReturnRate ?? 0.0) }};

    if (!memberId) return;

    if (!isManualInput) {
        const effectiveStart = startVal || new Date().toISOString().slice(0, 10);
        const effectiveEnd = endVal || effectiveStart;
        fetch(`/unpaid-leaves/preview-calculation?member_id=${memberId}&start_date=${effectiveStart}&end_date=${effectiveEnd}&has_delay_penalty=${hasPenalty}&delay_penalty_rate=${pRate}&has_investment_return=${hasInvest}&investment_return_rate=${iRate}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    currentPeriods = data.periods || [];
                    document.getElementById('periods_breakdown_input').value = currentPeriods.length > 0 ? JSON.stringify(currentPeriods) : '';

                    document.getElementById('leave_basic_salary').value = data.basic_salary;
                    document.getElementById('leave_percentage').value = data.contribution_percentage;

                    if (data.is_multi_period) {
                        // عرض قسم الفترات المتعددة
                        document.getElementById('multi_periods_section').style.display = 'block';
                        document.getElementById('multi_periods_badge').innerText = `${currentPeriods.length} فترات متدرجة`;
                        
                        let tbodyHtml = '';
                        currentPeriods.forEach((p, idx) => {
                            tbodyHtml += `<tr>
                                <td class="fw-bold">${idx + 1}</td>
                                <td>${p.start_date}</td>
                                <td>${p.end_date}</td>
                                <td class="fw-bold">${p.months_count} شهر</td>
                                <td class="fw-bold text-dark">${Number(p.basic_salary).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م</td>
                                <td>${p.contribution_percentage}%</td>
                                <td class="text-secondary">${Number(p.monthly_amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م</td>
                                <td class="fw-bold text-primary">${Number(p.subtotal).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م</td>
                            </tr>`;
                        });
                        document.getElementById('multi_periods_tbody').innerHTML = tbodyHtml;
                        document.getElementById('multi_periods_total_months').innerText = `${data.months_count} شهر`;
                        document.getElementById('multi_periods_total_base').innerText = `${Number(data.base_amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;

                        document.getElementById('rate_hint').innerHTML = `<span class="text-success fw-bold"><i class="fas fa-check-double me-1"></i> تم تقسيم الإجازة تلقائياً إلى ${currentPeriods.length} فترات أجور بحسب تدرج الأجر الوظيفي الساري في كل فترة.</span>`;
                    } else {
                        // إخفاء قسم الفترات المتعددة
                        document.getElementById('multi_periods_section').style.display = 'none';
                        document.getElementById('rate_hint').innerText = `السن وقت الإجازة: ${data.age_at_leave} سنة (${data.age_category}) | الأجر التاريخي: ${data.basic_salary} ج.م | النسبة: ${data.contribution_percentage}%`;
                    }

                    document.getElementById('calc_base').dataset.raw = data.base_amount;
                    recalculateLeaveLocally();
                }
            })
            .catch(() => recalculateLeaveLocally());
    } else {
        recalculateLeaveLocally();
    }
}

function applyFullRate() {
    fetchLeavePreview(false);
}

function recalculateLeave() {
    fetchLeavePreview(false);
}

function recalculateLeaveLocally() {
    const startVal = document.getElementById('leave_start_date').value;
    const endVal = document.getElementById('leave_end_date').value;
    const salary = parseFloat(document.getElementById('leave_basic_salary').value) || 0;
    const percentage = parseFloat(document.getElementById('leave_percentage').value) || 0;

    if (!startVal || !endVal) {
        document.getElementById('calc_months').innerText = '0 شهر';
        document.getElementById('calc_monthly').innerText = '0.00 ج.م';
        document.getElementById('calc_base').innerText = '0.00 ج.م';
        document.getElementById('calc_total').innerText = '0.00 ج.م';
        document.getElementById('calculation_steps_list').innerHTML = '<li class="text-muted">• بانتظار تحديد التواريخ واستكمال البيانات...</li>';
        return;
    }

    const start = new Date(startVal);
    const end = new Date(endVal);

    if (end < start) {
        document.getElementById('calc_months').innerText = 'خطأ بالتواريخ';
        return;
    }

    const months = calculateMonthsCount(startVal, endVal);
    const isMultiPeriod = currentPeriods && currentPeriods.length > 1;

    let baseAmount = 0;
    let monthlySub = 0;

    if (isMultiPeriod) {
        baseAmount = currentPeriods.reduce((acc, p) => acc + (parseFloat(p.subtotal) || 0), 0);
        baseAmount = Math.round(baseAmount * 100) / 100;
        monthlySub = currentPeriods[0] ? currentPeriods[0].monthly_amount : 0;
        document.getElementById('calc_monthly').innerText = 'متدرج بالأجور';
    } else {
        monthlySub = Math.round((salary * (percentage / 100)) * 100) / 100;
        baseAmount = Math.round((monthlySub * months) * 100) / 100;
        document.getElementById('calc_monthly').innerText = `${monthlySub.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;
    }

    document.getElementById('calc_months').innerText = `${months} شهر`;
    document.getElementById('calc_base').innerText = `${baseAmount.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;
    document.getElementById('calc_base').dataset.raw = baseAmount;

    // غرامة التأخير
    const hasPenalty = isDelayPenaltyConfigEnabled && document.getElementById('has_delay_penalty_check').checked;
    let penaltyAmt = 0;
    if (hasPenalty) {
        const pRate = parseFloat(document.getElementById('delay_penalty_rate_input').value) || 0;
        penaltyAmt = Math.round((baseAmount * (pRate / 100)) * 100) / 100;
        document.getElementById('delay_penalty_amount_input').value = penaltyAmt.toFixed(2);
    } else {
        document.getElementById('delay_penalty_amount_input').value = '0.00';
    }

    // عائد الاستثمار (المادة 7 - تكلفة الفرصة البديلة)
    const hasInvest = isInvestmentReturnConfigEnabled && document.getElementById('has_investment_return_check').checked;
    let investAmt = 0;
    if (hasInvest) {
        const iRate = parseFloat(document.getElementById('investment_return_rate_input').value) || 0;
        // سنوي متناسب مع مدة الشهور: (الأصل × النسبة × الشهور / 12)
        investAmt = Math.round((baseAmount * (iRate / 100) * (months / 12)) * 100) / 100;
        document.getElementById('investment_return_amount_input').value = investAmt.toFixed(2);
    } else {
        document.getElementById('investment_return_amount_input').value = '0.00';
    }

    const grandTotal = Math.round((baseAmount + penaltyAmt + investAmt) * 100) / 100;
    document.getElementById('calc_total').innerText = `${grandTotal.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;

    renderStepsList(baseAmount, penaltyAmt, investAmt, grandTotal, salary, percentage, monthlySub, months);
}

function renderStepsList(baseAmount, penaltyAmt, investAmt, grandTotal, salary, percentage, monthlySub, months) {
    if (!salary) salary = parseFloat(document.getElementById('leave_basic_salary').value) || 0;
    if (!percentage) percentage = parseFloat(document.getElementById('leave_percentage').value) || 0;
    if (!months) {
        const startVal = document.getElementById('leave_start_date').value;
        const endVal = document.getElementById('leave_end_date').value;
        months = calculateMonthsCount(startVal, endVal);
    }

    let html = '';
    const isMultiPeriod = currentPeriods && currentPeriods.length > 1;

    if (isMultiPeriod) {
        html += `<li class="text-primary"><strong>1. تقسيم مدة الإجازة (${months} شهر) إلى ${currentPeriods.length} فترات بحسب تدرج الأجور:</strong></li>`;
        currentPeriods.forEach((p, idx) => {
            html += `<li class="ms-3">• فترة ${idx + 1} [${p.start_date} إلى ${p.end_date}]: ${p.months_count} شهر × ${Number(p.basic_salary).toFixed(2)} ج.م (نسبة ${p.contribution_percentage}%) = <strong>${Number(p.subtotal).toFixed(2)} ج.م</strong></li>`;
        });
        html += `<li><strong>2. إجمالي أصل الاشتراكات عن كافة الفترات:</strong> <strong>${Number(baseAmount).toFixed(2)} ج.م</strong></li>`;
    } else {
        if (!monthlySub) monthlySub = Math.round((salary * (percentage / 100)) * 100) / 100;
        html += `<li><strong>1. تحديد أجر الاشتراك والنسبة:</strong> ${Number(salary).toFixed(2)} ج.م × ${percentage}% = <strong>${Number(monthlySub).toFixed(2)} ج.م/شهر</strong></li>`;
        html += `<li><strong>2. أصل الاشتراكات عن المدة (${months} شهر):</strong> ${Number(monthlySub).toFixed(2)} ج.م × ${months} شهر = <strong>${Number(baseAmount).toFixed(2)} ج.م</strong></li>`;
    }
    
    if (penaltyAmt > 0) {
        const pRate = document.getElementById('delay_penalty_rate_input').value;
        html += `<li class="text-danger"><strong>3. غرامة التأخير المطبقة (${pRate}%):</strong> + ${Number(penaltyAmt).toFixed(2)} ج.م</li>`;
    } else {
        html += `<li class="text-muted"><strong>3. غرامة التأخير:</strong> غير مطبقة (0.00 ج.م)</li>`;
    }

    if (investAmt > 0) {
        const iRate = parseFloat(document.getElementById('investment_return_rate_input').value) || 0;
        const effRate = months > 0 ? ((iRate * months) / 12).toFixed(3) : iRate;
        html += `<li class="text-primary"><strong>4. عائد الاستثمار (المادة 7) (${iRate}% سنوياً تناسبياً عن ${months} أشهر = ${effRate}% فعلي):</strong> + ${Number(investAmt).toFixed(2)} ج.م [${Number(baseAmount).toFixed(2)} × ${iRate}% × (${months}/12)]</li>`;
    } else {
        html += `<li class="text-muted"><strong>4. عائد الاستثمار (المادة 7):</strong> غير مضاف (0.00 ج.م)</li>`;
    }

    html += `<li class="text-success border-top pt-1 mt-1 fs-6"><strong>5. الإجمالي المطلوب النهائي:</strong> <strong>${Number(grandTotal).toFixed(2)} ج.م</strong></li>`;
    
    document.getElementById('calculation_steps_list').innerHTML = html;
}

$(document).ready(function() {
    $('#member_select').on('change select2:select', function () {
        fetchLeavePreview(false);
    });

    $('#createLeaveModal').on('shown.bs.modal', function () {
        if (!$('#member_select').hasClass("select2-hidden-accessible")) {
            $('#member_select').select2({
                theme: "bootstrap-5",
                dir: "rtl",
                dropdownParent: $('#createLeaveModal'),
                placeholder: 'ابحث بالرقم القومي، الاسم، أو الكود...',
                allowClear: true,
                minimumInputLength: 2,
                language: {
                    inputTooShort: function() { return 'الرجاء إدخال حرفين أو رقمين على الأقل...'; },
                    noResults: function() { return 'لم يتم العثور على عضو مطابق.'; },
                    searching: function() { return 'جاري البحث في القاعدة...'; }
                },
                ajax: {
                    url: "{{ route('members.search.ajax') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) { return { q: params.term }; },
                    processResults: function (data) { return { results: data }; },
                    cache: true
                }
            });
        }
    });
});

function openPaymentModal(leaveId, reqNumber, memberName, remaining) {
    currentRemaining = remaining;
    const form = document.getElementById('recordPaymentForm');
    form.action = `/unpaid-leaves/${leaveId}/payments`;

    document.getElementById('modal_member_name').innerText = `العضو: ${memberName}`;
    document.getElementById('modal_request_num').innerText = `طلب رقم: ${reqNumber}`;
    document.getElementById('modal_remaining_val').innerText = `${remaining.toFixed(2)} ج.م`;
    
    document.getElementById('payment_amount_input').value = remaining.toFixed(2);
    document.getElementById('payment_amount_input').max = remaining;

    const modal = new bootstrap.Modal(document.getElementById('recordPaymentModal'));
    modal.show();
}

function payFullRemaining() {
    document.getElementById('payment_amount_input').value = currentRemaining.toFixed(2);
}

function togglePaymentMethodFields(method) {
    const bankFields = document.getElementById('bank_details_fields');
    const bankSelect = document.getElementById('payment_bank_id');
    if (method === 'cash') {
        bankFields.style.display = 'none';
        bankSelect.removeAttribute('required');
    } else {
        bankFields.style.display = 'block';
        bankSelect.setAttribute('required', 'required');
    }
}
</script>
@endpush

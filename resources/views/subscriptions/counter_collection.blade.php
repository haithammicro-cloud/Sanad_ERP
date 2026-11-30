@extends('layouts.app')

@section('title', 'شباك توريد الخزينة المباشر')

@section('content')
<div class="container-fluid py-4" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
    <!-- ترويسة الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fas fa-cash-register text-success me-2"></i>
                شباك توريد الخزينة المباشر (إيصالات السداد الفردية)
            </h2>
            <p class="text-muted mb-0">
                تحصيل الاشتراكات الدورية ومتأخرات الإجازات بدون مرتب نقداً أو بإيداع بنكي مع إصدار سند قبض رسمي فوري
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('subscriptions.department_batch') }}" class="btn btn-outline-primary fw-bold shadow-sm">
                <i class="fas fa-building-user me-1"></i> كشوف الإدارات والجهات
            </a>
            <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-list me-1"></i> السجل العام للاشتراكات
            </a>
            <a href="{{ route('vouchers.index') }}" class="btn btn-outline-dark fw-bold shadow-sm">
                <i class="fas fa-file-invoice-dollar me-1"></i> دفتر سندات القبض والصرف
            </a>
        </div>
    </div>

    <!-- رسائل التنبيه والنجاح مع زر طباعة الإيصال الفوري -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold shadow-sm mb-4" role="alert">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <i class="fas fa-check-circle me-2 fs-5"></i>
                    {{ session('success') }}
                </div>
                @if(session('print_voucher_id'))
                    <div>
                        <a href="{{ route('vouchers.print', session('print_voucher_id')) }}" target="_blank" class="btn btn-dark btn-sm fw-bold shadow-sm">
                            <i class="fas fa-print me-1"></i> طباعة إيصال التوريد وسند القبض الآن (A4)
                        </a>
                    </div>
                @endif
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show fw-bold shadow-sm mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger shadow-sm mb-4">
            <div class="fw-bold mb-1"><i class="fas fa-times-circle me-1"></i> يرجى معالجة الملاحظات التالية:</div>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- بطاقة البحث واختيار العضو -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">
                <i class="fas fa-user-search text-warning me-2"></i> اختيار العضو المسدد بشباك الخزينة
            </span>
            <span class="badge bg-success font-monospace">سند - نقطة التحصيل النقدي</span>
        </div>
        <div class="card-body p-3 bg-light">
            <form action="{{ route('subscriptions.counter_collection') }}" method="GET" id="memberSearchForm">
                <div class="row g-3 align-items-center">
                    <div class="col-md-9">
                        <label class="form-label fw-bold small text-muted">
                            <i class="fas fa-search me-1 text-primary"></i> ابحث عن العضو بالاسم، الرقم القومي، أو كود العضوية:
                        </label>
                        <select name="member_id" id="counter_member_select" class="form-select select2-ajax-members" style="width: 100%;" onchange="this.form.submit()">
                            @if($selectedMember)
                                <option value="{{ $selectedMember->id }}" selected>
                                    {{ $selectedMember->name }} (كود: {{ $selectedMember->code ?: $selectedMember->id }} | قومي: {{ $selectedMember->national_id }})
                                </option>
                            @else
                                <option value="">-- اكتب الاسم أو الرقم القومي أو الكود هنا للبحث الفوري --</option>
                            @endif
                        </select>
                    </div>
                    <div class="col-md-3 d-grid align-self-end">
                        <button type="submit" class="btn btn-primary fw-bold shadow-sm">
                            <i class="fas fa-file-invoice me-1"></i> استدعاء كشف المستحقات
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($selectedMember)
        <!-- بطاقة تعريف العضو وكروت المستحقات المالية -->
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap border-bottom pb-3 mb-3 gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle fs-3">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1 text-dark">{{ $selectedMember->name }}</h4>
                            <div class="text-muted small">
                                <span class="me-3"><i class="fas fa-id-badge text-primary me-1"></i> كود العضو: <strong>{{ $selectedMember->code ?: $selectedMember->id }}</strong></span>
                                <span class="me-3"><i class="fas fa-id-card text-secondary me-1"></i> الرقم القومي: <strong class="font-monospace">{{ $selectedMember->national_id }}</strong></span>
                                <span class="me-3"><i class="fas fa-building text-info me-1"></i> الإدارة: <strong>{{ $selectedMember->department?->name ?? 'غير محدد' }}</strong> ({{ $selectedMember->department?->entity?->name ?? 'الجهة العامة' }})</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('members.statement', $selectedMember->id) }}#tab_subscriptions" target="_blank" class="btn btn-outline-primary btn-sm fw-bold">
                            <i class="fas fa-external-link-alt me-1"></i> كشف الحساب السنوي الكامل
                        </a>
                    </div>
                </div>

                <!-- كروت المستحقات الإجمالية -->
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card border-0 bg-light p-3 border-start border-warning border-4 shadow-sm">
                            <div class="small text-muted fw-bold">إجمالي الاشتراكات الدورية غير المسددة</div>
                            <div class="fs-4 fw-bold text-warning font-monospace mt-1">
                                {{ number_format($totalSubscriptionsDue, 2) }} <span class="fs-6 text-muted">ج.م</span>
                            </div>
                            <div class="small text-muted mt-1">
                                عدد البنود: <strong>{{ $unpaidSubscriptions->count() }}</strong> بنداً
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 bg-light p-3 border-start border-danger border-4 shadow-sm">
                            <div class="small text-muted fw-bold">إجمالي متأخرات الإجازات بدون مرتب</div>
                            <div class="fs-4 fw-bold text-danger font-monospace mt-1">
                                {{ number_format($totalLeavesDue, 2) }} <span class="fs-6 text-muted">ج.م</span>
                            </div>
                            <div class="small text-muted mt-1">
                                عدد الإجازات المستحقة: <strong>{{ $unpaidLeaves->count() }}</strong> إجازة
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 bg-dark text-white p-3 border-start border-success border-4 shadow-sm">
                            <div class="small text-light fw-bold">إجمالي المديونية والمستحقات الكلية</div>
                            <div class="fs-4 fw-bold text-success font-monospace mt-1">
                                {{ number_format($totalSubscriptionsDue + $totalLeavesDue, 2) }} <span class="fs-6 text-light">ج.م</span>
                            </div>
                            <div class="small text-muted text-light mt-1">
                                مستحق السداد الفوري بالخزينة
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($unpaidSubscriptions->isEmpty() && $unpaidLeaves->isEmpty())
            <div class="card border-0 shadow-sm text-center p-5 bg-white mb-4">
                <div class="mb-3 text-success">
                    <i class="fas fa-check-circle fa-4x"></i>
                </div>
                <h4 class="fw-bold text-dark">لا توجد أي مديونيات أو اشتراكات متأخرة على هذا العضو!</h4>
                <p class="text-muted">كافة الاشتراكات الدورية وفترات الإجازات بدون مرتب مسددة بالكامل ومقيدة دفترياً بسندات قبض معتمدة.</p>
            </div>
        @else
            <!-- نموذج سداد الخزينة -->
            <form action="{{ route('subscriptions.counter_collection.pay') }}" method="POST" id="counterPaymentForm">
                @csrf
                <input type="hidden" name="member_id" value="{{ $selectedMember->id }}">

                <div class="row g-4">
                    <!-- الجزء الأيمن: قائمة البنود القابلة للاختيار والسداد -->
                    <div class="col-lg-8">
                        <!-- 1. الاشتراكات الدورية غير المسددة -->
                        @if($unpaidSubscriptions->isNotEmpty())
                            <div class="card shadow-sm border-0 mb-4 bg-white">
                                <div class="card-header bg-primary text-white py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold small">
                                        <i class="fas fa-calendar-check me-2"></i> 1. الاشتراكات الدورية المستحقة (حدد الأشهر والبنود المراد سدادها)
                                    </span>
                                    <button type="button" class="btn btn-xs btn-light fw-bold text-primary" onclick="toggleAllSubscriptions(this)">
                                        <i class="fas fa-check-square me-1"></i> تحديد / إلغاء الكل
                                    </button>
                                </div>
                                <div class="table-responsive" style="max-height: 380px;">
                                    <table class="table table-bordered table-hover align-middle mb-0 text-center small">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th style="width: 50px;">اختيار</th>
                                                <th>السنة</th>
                                                <th>الشهر</th>
                                                <th class="text-start">نوع وبند الاشتراك</th>
                                                <th>الأجر المعتمد</th>
                                                <th>المبلغ المستحق</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($unpaidSubscriptions as $sub)
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" name="subscription_ids[]" value="{{ $sub->id }}" 
                                                               class="form-check-input sub-checkbox" 
                                                               data-amount="{{ $sub->subscription_amount }}" 
                                                               onchange="recalculateCounterTotal()" checked>
                                                    </td>
                                                    <td class="font-monospace fw-bold">{{ $sub->year }}</td>
                                                    <td class="font-monospace fw-bold">شهر {{ sprintf('%02d', $sub->month) }}</td>
                                                    <td class="text-start">
                                                        <span class="fw-bold">{{ $sub->subscriptionDetail?->name ?? 'اشتراك شهري' }}</span>
                                                        <span class="badge bg-light text-muted border ms-1">{{ $sub->subscriptionType?->name }}</span>
                                                    </td>
                                                    <td class="font-monospace text-muted">{{ number_format((float)$sub->basic_salary, 2) }}</td>
                                                    <td class="font-monospace fw-bold text-dark fs-6">{{ number_format((float)$sub->subscription_amount, 2) }} ج.م</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <!-- 2. متأخرات الإجازات بدون مرتب -->
                        @if($unpaidLeaves->isNotEmpty())
                            <div class="card shadow-sm border-0 mb-4 bg-white">
                                <div class="card-header bg-danger text-white py-2 px-3">
                                    <span class="fw-bold small">
                                        <i class="fas fa-plane-departure me-2"></i> 2. متأخرات إجازات خاصة بدون مرتب (سداد كلي أو دفعة جزئية)
                                    </span>
                                </div>
                                <div class="card-body p-3">
                                    @foreach($unpaidLeaves as $leave)
                                        <div class="border rounded p-3 mb-2 bg-light">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                                                <div>
                                                    <strong class="text-dark"><i class="fas fa-file-alt text-danger me-1"></i> طلب إجازة رقم: {{ $leave->request_number }}</strong>
                                                    <span class="badge bg-secondary ms-2">{{ $leave->leave_type_name ?? 'إجازة خاصة بدون مرتب' }}</span>
                                                </div>
                                                <div class="font-monospace small">
                                                    الفترة: <strong>{{ $leave->start_date?->format('Y-m-d') }}</strong> حتى <strong>{{ $leave->end_date?->format('Y-m-d') }}</strong> ({{ $leave->months_count }} شهراً)
                                                </div>
                                            </div>

                                            <div class="row g-2 align-items-center">
                                                <div class="col-md-3">
                                                    <div class="small text-muted">إجمالي المطلوب: <strong>{{ number_format((float)$leave->total_required_amount, 2) }}</strong></div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="small text-muted">المسدد سابقاً: <strong class="text-success">{{ number_format((float)$leave->paid_amount, 2) }}</strong></div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="small text-muted">المتبقي: <strong class="text-danger">{{ number_format((float)$leave->remaining_amount, 2) }} ج.م</strong></div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white small fw-bold">سداد الآن:</span>
                                                        <input type="hidden" name="unpaid_leave_id" value="{{ $leave->id }}">
                                                        <input type="number" step="0.01" min="0" max="{{ $leave->remaining_amount }}" 
                                                               name="leave_payment_amount" id="leave_payment_input" 
                                                               class="form-control text-center font-monospace fw-bold" 
                                                               placeholder="0.00" oninput="recalculateCounterTotal()">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- الجزء الأيسر: صندوق المحاسب وبيانات الدفع والإيصال -->
                    <div class="col-lg-4">
                        <div class="card shadow-sm border-0 sticky-top" style="top: 20px;">
                            <div class="card-header bg-dark text-white py-3 px-3">
                                <h5 class="fw-bold mb-0 text-warning">
                                    <i class="fas fa-receipt me-2"></i> بيانات إيصال التوريد وسند القبض
                                </h5>
                            </div>
                            <div class="card-body p-4 bg-white">
                                <!-- شريط الإجمالي المطلوب سداده -->
                                <div class="bg-light p-3 rounded text-center border mb-3">
                                    <div class="small text-muted fw-bold">المبلغ الإجمالي المحصل الآن</div>
                                    <div class="fs-2 fw-bold text-success font-monospace my-1" id="counter_total_display">0.00</div>
                                    <div class="small text-muted">جنيه مصري لا غير</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-muted">طريقة التحصيل / التوريد <span class="text-danger">*</span>:</label>
                                    <select name="payment_method" class="form-select shadow-none" required>
                                        <option value="cash" selected>💵 نقداً بخزينة مقر الصندوق (حـ/ 1102)</option>
                                        <option value="bank_transfer">🏦 إيداع بنكي / تحويل حساب الصندوق (حـ/ 1101)</option>
                                        <option value="cheque">📑 شيك مصرفي مقبول الدفع</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-muted">تاريخ التوريد والسند <span class="text-danger">*</span>:</label>
                                    <input type="date" name="pay_date" class="form-control shadow-none" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-muted">رقم إيصال الإيداع / المرجع الورقي:</label>
                                    <input type="text" name="receipt_reference" class="form-control shadow-none" placeholder="مثال: إيصال بنك 88472 / إيصال يدوي 102">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold small text-muted">ملاحظات تظهر في السند والإيصال:</label>
                                    <textarea name="notes" rows="2" class="form-control shadow-none" placeholder="ملاحظات المحاسب أو أسباب التوريد..."></textarea>
                                </div>

                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm" id="btnSubmitPayment" disabled>
                                        <i class="fas fa-check-double me-1"></i> إصدار سند القبض وترحيل القيد
                                    </button>
                                </div>
                                <div class="text-center mt-2">
                                    <small class="text-muted"><i class="fas fa-lock text-success me-1"></i> ترحيل آلي متوازن لقيد اليومية العامة</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    @endif
</div>

@push('scripts')
<script>
    function recalculateCounterTotal() {
        let total = 0;

        // جمع الاشتراكات المحددة
        const checkboxes = document.querySelectorAll('.sub-checkbox:checked');
        checkboxes.forEach(cb => {
            total += parseFloat(cb.dataset.amount) || 0;
        });

        // إضافة دفعة الإجازة إن وجدت
        const leaveInput = document.getElementById('leave_payment_input');
        if (leaveInput && leaveInput.value) {
            total += parseFloat(leaveInput.value) || 0;
        }

        const display = document.getElementById('counter_total_display');
        if (display) {
            display.textContent = total.toFixed(2);
        }

        const btn = document.getElementById('btnSubmitPayment');
        if (btn) {
            btn.disabled = (total <= 0);
        }
    }

    function toggleAllSubscriptions(btn) {
        const checkboxes = document.querySelectorAll('.sub-checkbox');
        let anyUnchecked = false;
        checkboxes.forEach(cb => {
            if (!cb.checked) anyUnchecked = true;
        });

        checkboxes.forEach(cb => {
            cb.checked = anyUnchecked;
        });

        recalculateCounterTotal();
    }

    document.addEventListener('DOMContentLoaded', function() {
        recalculateCounterTotal();
    });
</script>
@endpush
@endsection

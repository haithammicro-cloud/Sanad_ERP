@extends('layouts.app')

@section('content')
@php
    $unpaidInstallments = $loan->installments->where('status', '!=', 'paid')->sortBy('installment_number')->values();
    $paidInstallments = $loan->installments->where('status', 'paid');
    $totalMonths = $unpaidInstallments->count();
    $remainingPrincipal = (float) $unpaidInstallments->sum('principal_amount');
    $remainingInterest = (float) $unpaidInstallments->sum('interest_amount');
    $totalPenalties = (float) $unpaidInstallments->sum('delay_penalty');
    $partialPaidOnUnpaid = (float) $unpaidInstallments->sum('paid_amount');
    $paidInstallmentsCount = $paidInstallments->count();
    $paidInstallmentsSum = (float) $paidInstallments->sum('paid_amount');

    $installmentsData = $unpaidInstallments->map(fn($inst) => [
        'number' => $inst->installment_number,
        'due_date' => $inst->due_date ? \Carbon\Carbon::parse($inst->due_date)->format('Y-m-d') : '---',
        'principal' => (float) $inst->principal_amount,
        'interest' => (float) $inst->interest_amount,
        'penalty' => (float) $inst->delay_penalty,
        'paid_amount' => (float) ($inst->paid_amount ?? 0),
    ])->values()->all();
@endphp

<div class="container-fluid px-4 d-print-none">
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">تنفيذ السداد المعجل (مخالصة قرض)</h2>
            <p class="text-muted mb-0">
                العضو: <span class="text-primary fw-bold">{{ $loan->member->name }}</span> |
                كود العضو: <span class="fw-bold">{{ $loan->member->employee_id ?? $loan->member->code ?? '---' }}</span> |
                قيمة القرض الأصلي: <span class="font-monospace fw-bold">{{ number_format($loan->requested_loan_amount, 2) }} ج.م</span>
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('loans.installments_report', $loan->id) }}" class="btn btn-outline-info fw-bold">
                <i class="fas fa-list-ol me-1"></i> جدول الأقساط والمتبقي
            </a>
            <button type="button" class="btn btn-outline-primary fw-bold shadow-sm" onclick="openSettlementDraftPreview()">
                <i class="fas fa-eye me-1"></i> معاينة المسودة قبل التنفيذ
            </button>
            <button type="button" class="btn btn-dark fw-bold shadow-sm" onclick="printSettlementDraftDirect()">
                <i class="fas fa-print me-1"></i> طباعة المسودة مباشرة (A4)
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- تنبيه إرشادي لخيار إعادة التمويل والمقاصة اللحظية -->
    <div class="alert alert-info shadow-sm border-0 d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <i class="fas fa-lightbulb text-warning me-2"></i>
            <strong>ميزة إعادة التمويل والمقاصة اللحظية:</strong>
            إذا كان العضو يمر بضائقة مالية ويرغب في الحصول على قرض جديد دون توفير مبلغ التسوية نقداً، يمكنك
            <a href="{{ route('loans.create', $loan->member_id) }}" class="fw-bold text-decoration-underline text-dark">
                تقديم طلب قرض جديد مع تفعيل خيار إعادة التمويل
            </a>
            ليتم خصم تسوية هذا القرض تلقائياً وإصدار شيك بصافي التمويل للعضو.
        </div>
        <a href="{{ route('loans.create', $loan->member_id) }}" class="btn btn-sm btn-info text-dark fw-bold text-nowrap ms-auto">
            🔄 إعادة تمويل فوري
        </a>
    </div>

    <div class="row g-4">
        <!-- ملخص المديونية التعاقدية الكاملة للقرض -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-danger text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-file-invoice-dollar me-1"></i> المديونية التعاقدية المتبقية</span>
                    <span class="badge bg-white text-danger">{{ $totalMonths }} قسط متبقي</span>
                </div>
                <div class="card-body fs-5 p-4">
                    <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                        <span class="text-muted fs-6">عدد الأقساط المسددة سابقاً:</span>
                        <span class="fw-bold text-success fs-6 font-monospace">{{ $paidInstallmentsCount }} قسط ({{ number_format($paidInstallmentsSum, 2) }} ج.م)</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                        <span class="text-muted fs-6">عدد الأقساط غير المسددة:</span>
                        <span class="fw-bold text-dark">{{ $totalMonths }} شهر / قسط</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 pb-2 border-bottom">
                        <span class="text-muted fs-6">أصل القرض المتبقي (غير المسدد):</span>
                        <span class="fw-bold font-monospace">{{ number_format($remainingPrincipal, 2) }} ج.م</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 pb-2 border-bottom text-warning">
                        <span class="fs-6">إجمالي الفوائد المستقبلية:</span>
                        <span class="fw-bold font-monospace">{{ number_format($remainingInterest, 2) }} ج.م</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 pb-2 border-bottom text-danger">
                        <span class="fs-6">غرامات التأخير المستحقة:</span>
                        <span class="fw-bold font-monospace">{{ number_format($totalPenalties, 2) }} ج.م</span>
                    </div>
                    @if($partialPaidOnUnpaid > 0)
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        تنويه: يوجد سداد جزئي مقيد بقيمة <strong class="font-monospace">{{ number_format($partialPaidOnUnpaid, 2) }} ج.م</strong> على أحد الأقساط المعلقة.
                    </div>
                    @endif
                    <div class="d-flex justify-content-between text-dark fw-bold fs-4 pt-2">
                        <span>إجمالي الرصيد التعاقدي:</span>
                        <span class="text-danger font-monospace">{{ number_format($remainingPrincipal + $remainingInterest + $totalPenalties, 2) }} ج.م</span>
                    </div>
                </div>
            </div>

            <!-- بطاقة القيم المستنتجة الحية للسداد المعجل -->
            <div class="card shadow-sm border-success mb-4">
                <div class="card-header bg-success text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-calculator me-1"></i> القيم المستنتجة للمخالصة الحالية</span>
                    <button type="button" class="btn btn-sm btn-light fw-bold py-0 px-2" onclick="printSettlementDraftDirect()">
                        <i class="fas fa-print me-1"></i> طباعة مسودة
                    </button>
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>البيان</th>
                                    <th>القيمة المستنتجة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-start">إجمالي الأقساط المتبقية</td>
                                    <td><strong class="font-monospace text-dark">{{ $totalMonths }} شهر</strong></td>
                                </tr>
                                <tr class="table-info bg-opacity-10">
                                    <td class="text-start text-success fw-bold">عدد أشهر الإعفاء من الفوائد</td>
                                    <td><strong id="lblExemptMonths" class="font-monospace text-success fs-6">{{ $totalMonths }} شهر</strong></td>
                                </tr>
                                <tr class="table-primary bg-opacity-10">
                                    <td class="text-start text-primary fw-bold">الأشهر المسددة عنها الفائدة (مستنتجة)</td>
                                    <td><strong id="lblChargedMonths" class="font-monospace text-primary fs-6">0 شهر</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-start">أصل القرض الواجب سداده</td>
                                    <td><strong id="lblPrincipal" class="font-monospace">{{ number_format($remainingPrincipal, 2) }} ج.م</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-start text-success">قيمة الفوائد المعفاة (المسقطة)</td>
                                    <td><strong id="lblWaivedInterest" class="font-monospace text-success">- {{ number_format($remainingInterest, 2) }} ج.م</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-start text-warning">قيمة الفوائد المحصلة (المسددة)</td>
                                    <td><strong id="lblChargedInterest" class="font-monospace text-dark">0.00 ج.م</strong></td>
                                </tr>
                                <tr>
                                    <td class="text-start text-danger">غرامات التأخير المحصلة</td>
                                    <td><strong id="lblPenalties" class="font-monospace">0.00 ج.م</strong></td>
                                </tr>
                                <tr class="table-success border-top border-2">
                                    <td class="text-start fw-bold fs-5">إجمالي المبلغ المطلوب سداده بالمخالصة</td>
                                    <td><strong id="lblTotalAmount" class="font-monospace text-success fs-5">{{ number_format($remainingPrincipal, 2) }} ج.م</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="alert alert-light border mt-2 mb-0 py-2 px-3 small text-muted" id="settlementExplanationNote">
                        <i class="fas fa-info-circle me-1 text-primary"></i> إعفاء العضو من كامل الفوائد المستقبلية وسداد أصل القرض فقط.
                    </div>
                </div>
            </div>
        </div>

        <!-- نموذج إعداد المخالصة والسداد المعجل -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-sliders-h me-1"></i> إعدادات تسوية القرض وتحديد أشهر الإعفاء</span>
                    <span class="badge bg-primary">قرض رقم #{{ $loan->id }}</span>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('loans.settle', $loan->id) }}" method="POST" id="loanSettlementForm">
                        @csrf
                        <input type="hidden" name="include_future_interest" id="include_future_interest" value="0">

                        <div class="row mb-3 g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">تاريخ السداد (المخالصة):</label>
                                <input type="date" name="settlement_date" id="settlement_date_input" class="form-control" value="{{ old('settlement_date', date('Y-m-d')) }}" required onchange="updateLoanSettlementUI()">
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold mb-0">طريقة الدفع:</label>
                                    @can('settings.view')
                                        <a href="{{ route('payment-methods.index') }}" class="small text-primary text-decoration-none fw-bold no-print" title="إضافة أو تعديل طرق الدفع وربطها بدليل الحسابات">
                                            <i class="fas fa-cog me-1"></i> إدارة طرق الدفع
                                        </a>
                                    @endcan
                                </div>
                                <select name="payment_method" id="payment_method_input" class="form-select" required onchange="updateLoanSettlementUI()">
                                    @include('partials.payment_method_options', ['selectedCode' => old('payment_method', 'bank_transfer'), 'showAccount' => true])
                                </select>
                            </div>
                        </div>

                        <!-- خيارات تسوية الفوائد المستقبلية -->
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark">
                                <i class="fas fa-percent me-1 text-primary"></i> خيار تسوية الفوائد المستقبلية والإعفاء:
                            </label>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <div class="form-check p-3 bg-light border rounded h-100 cursor-pointer" onclick="document.getElementById('mode_exempt_all').checked = true; updateLoanSettlementUI();">
                                        <input class="form-check-input ms-1" type="radio" name="interest_mode" id="mode_exempt_all" value="exempt_all" checked onchange="updateLoanSettlementUI()">
                                        <label class="form-check-label fw-bold small text-success d-block" for="mode_exempt_all">
                                            إعفاء كامل من الفوائد
                                            <span class="d-block text-muted fw-normal mt-1" style="font-size: 0.75rem;">(إعفاء كامل الـ {{ $totalMonths }} شهراً وسداد الأصل فقط)</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check p-3 bg-light border rounded h-100 cursor-pointer" onclick="document.getElementById('mode_charge_all').checked = true; updateLoanSettlementUI();">
                                        <input class="form-check-input ms-1" type="radio" name="interest_mode" id="mode_charge_all" value="charge_all" onchange="updateLoanSettlementUI()">
                                        <label class="form-check-label fw-bold small text-danger d-block" for="mode_charge_all">
                                            سداد بفائدة كاملة
                                            <span class="d-block text-muted fw-normal mt-1" style="font-size: 0.75rem;">(تحصيل الفائدة كاملة عن كافة الأشهر المتبقية)</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check p-3 bg-light border rounded h-100 cursor-pointer" onclick="document.getElementById('mode_custom').checked = true; updateLoanSettlementUI();">
                                        <input class="form-check-input ms-1" type="radio" name="interest_mode" id="mode_custom" value="custom" onchange="updateLoanSettlementUI()">
                                        <label class="form-check-label fw-bold small text-primary d-block" for="mode_custom">
                                            تحديد عدد أشهر الإعفاء
                                            <span class="d-block text-muted fw-normal mt-1" style="font-size: 0.75rem;">(إعفاء جزئي لعدد محدد من الأشهر بقرار رسمي)</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- صندوق تحديد عدد أشهر الإعفاء -->
                        <div class="card border-primary-subtle bg-light mb-4 p-3" id="exemptMonthsBox">
                            <div class="row align-items-center g-3">
                                <div class="col-md-6">
                                    <label for="exempt_months" class="form-label fw-bold text-primary mb-1">
                                        <i class="fas fa-gift me-1"></i> عدد أشهر الإعفاء من الفوائد:
                                    </label>
                                    <div class="input-group">
                                        <button class="btn btn-outline-secondary" type="button" onclick="adjustExemptMonths(-1)">-1</button>
                                        <input type="number" name="exempt_months" id="exempt_months" class="form-control text-center fw-bold fs-5" min="0" max="{{ $totalMonths }}" value="{{ $totalMonths }}" oninput="updateLoanSettlementUI()">
                                        <button class="btn btn-outline-secondary" type="button" onclick="adjustExemptMonths(1)">+1</button>
                                        <span class="input-group-text bg-white">من أصل {{ $totalMonths }} شهراً</span>
                                    </div>
                                    <div class="form-text small">أدخل عدد الأشهر التي قرر مجلس الإدارة إسقاط الفائدة عنها.</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-2 bg-white rounded border text-center shadow-xs">
                                        <span class="d-block text-muted small">الأشهر المسددة عنها الفائدة (مستنتجة آلياً):</span>
                                        <strong class="fs-4 text-primary font-monospace" id="calcDisplayPaidMonths">0 شهر</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- تحمل غرامات التأخير السابقة -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">تحمل غرامات التأخير السابقة ({{ number_format($totalPenalties, 2) }} ج.م):</label>
                            <select name="delay_penalty_responsibility" id="delay_penalty_responsibility" class="form-select" onchange="updateLoanSettlementUI()" required>
                                <option value="none" selected>إعفاء / لا يوجد غرامات محصلة</option>
                                <option value="member">يتحملها العضو (تُضاف للمبلغ المطلوب)</option>
                                <option value="fund">يتحملها الصندوق (إعفاء رسمي للعضو)</option>
                            </select>
                        </div>

                        <div class="d-grid gap-2">
                            <div class="row g-2">
                                <div class="col-md-6 d-grid">
                                    <button type="button" class="btn btn-outline-primary py-2 fw-bold" onclick="openSettlementDraftPreview()">
                                        <i class="fas fa-eye me-1"></i> معاينة مسودة المخالصة
                                    </button>
                                </div>
                                <div class="col-md-6 d-grid">
                                    <button type="button" class="btn btn-dark py-2 fw-bold" onclick="printSettlementDraftDirect()">
                                        <i class="fas fa-print me-1"></i> طباعة المسودة للمراجعة (A4)
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success py-3 fs-5 fw-bold shadow-sm mt-1" onclick="return confirm('هل أنت متأكد من تنفيذ السداد المعجل وإنهاء القرض وإصدار المخالصة وسند القبض؟');">
                                <i class="fas fa-check-circle me-1"></i> تأكيد السداد المعجل وإصدار سند القبض والمخالصة
                            </button>
                            <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary">إلغاء والعودة لقائمة القروض</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نافذة المعاينة الشاشية للمسودة قبل التنفيذ -->
<div class="modal fade d-print-none" id="settlementDraftPreviewModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title fw-bold mb-0">
                    <i class="fas fa-file-alt text-warning me-2"></i> مسودة مراجعة السداد المعجل — قرض رقم #{{ $loan->id }} (للمراجعة قبل التنفيذ)
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-success fw-bold px-3" onclick="window.print()">
                        <i class="fas fa-print me-1"></i> طباعة المسودة (A4)
                    </button>
                    <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
            </div>
            <div class="modal-body bg-white p-4" id="settlementDraftModalBody"></div>
        </div>
    </div>
</div>

<!-- قالب الطباعة الورقي A4 للمسودة (يظهر حصراً عند الطباعة @media print) -->
<div id="settlementDraftPrintArea" class="d-none d-print-block" dir="rtl"></div>
<div id="settlementDraftSignaturesSource" class="d-none">
    @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_LOANS])
</div>

<style>
    @media print {
        *, *::before, *::after { box-sizing: border-box !important; }
        @page { size: A4 portrait; margin: 10mm; }
        body { background: #fff !important; color: #000 !important; font-size: 11px !important; width: 100% !important; overflow: visible !important; }
        header, nav, aside, .navbar, .sidebar, .d-print-none, .no-print, .modal, .modal-backdrop {
            display: none !important;
        }
        body > .d-flex, .wrapper > .d-flex { display: block !important; }
        .flex-grow-1, main.content-wrapper, .container-fluid {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible !important;
        }
        #settlementDraftPrintArea {
            display: block !important;
            width: 100% !important;
            overflow: visible !important;
        }
        #settlementDraftPrintArea table { width: 100%; border-collapse: collapse; }
        #settlementDraftPrintArea th, #settlementDraftPrintArea td { border: 1px solid #333 !important; padding: 4px 5px !important; word-wrap: break-word !important; }
        #settlementDraftPrintArea tr, #settlementDraftPrintArea .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
    }
</style>

<script>
    const installments = @json($installmentsData);
    const totalRemainingMonths = {{ $totalMonths }};
    const totalPrincipal = {{ $remainingPrincipal }};
    const totalContractualInterest = {{ $remainingInterest }};
    const totalPenalties = {{ $totalPenalties }};
    const partialPaidOnUnpaid = {{ $partialPaidOnUnpaid }};
    const paidInstallmentsCount = {{ $paidInstallmentsCount }};
    const paidInstallmentsSum = {{ $paidInstallmentsSum }};
    const loanMeta = {
        id: {{ $loan->id }},
        fundName: @json(fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري'),
        memberName: @json($loan->member->name ?? '---'),
        memberCode: @json($loan->member->employee_id ?? $loan->member->code ?? '---'),
        nationalId: @json($loan->member->national_id ?? '---'),
        requestedAmount: @json(number_format((float) $loan->requested_loan_amount, 2)),
        totalWithInterest: @json(number_format((float) $loan->total_amount_with_interest, 2)),
        loanDate: @json($loan->loan_date ? \Carbon\Carbon::parse($loan->loan_date)->format('Y-m-d') : '---')
    };

    let latestDraftState = null;

    function fmtNum(val) {
        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function adjustExemptMonths(delta) {
        const input = document.getElementById('exempt_months');
        let current = parseInt(input.value) || 0;
        let next = Math.max(0, Math.min(totalRemainingMonths, current + delta));
        input.value = next;
        document.getElementById('mode_custom').checked = true;
        updateLoanSettlementUI();
    }

    function buildSettlementDraftHtml(state) {
        const partialRowHtml = partialPaidOnUnpaid > 0
            ? `<tr>
                   <td class="text-start text-warning-emphasis">سداد جزئي مقيد على الأقساط الجارية</td>
                   <td class="fw-bold font-monospace">${fmtNum(partialPaidOnUnpaid)} ج.م</td>
               </tr>`
            : '';

        const scheduleRowsHtml = installments.map(inst => `
            <tr>
                <td class="fw-bold">${inst.number}</td>
                <td class="font-monospace">${inst.due_date}</td>
                <td class="font-monospace">${fmtNum(inst.principal)}</td>
                <td class="font-monospace">${fmtNum(inst.interest)}</td>
                <td class="font-monospace">${fmtNum(inst.penalty)}</td>
                <td class="font-monospace">${fmtNum(inst.paid_amount)}</td>
                <td class="font-monospace fw-bold">${fmtNum(Math.max(0, inst.principal + inst.interest + inst.penalty - inst.paid_amount))}</td>
            </tr>
        `).join('');

        return `
            <div class="p-2" dir="rtl">
                <div class="text-center border-bottom border-2 border-dark pb-2 mb-3">
                    <div class="fw-bold fs-6">${loanMeta.fundName}</div>
                    <h4 class="fw-bold my-1">مسودة حساب السداد المعجل والمخالصة لقرض رقم #${loanMeta.id}</h4>
                    <span class="badge bg-warning text-dark border border-dark px-3 py-1">
                        ⚠️ مسودة مبدئية للمراجعة والتدقيق قبل التنفيذ — لم يصدر سند قبض أو قيد محاسبي بعد
                    </span>
                </div>

                <table class="table table-bordered table-sm mb-3 align-middle" style="font-size: 12px;">
                    <tbody>
                        <tr>
                            <th class="bg-light" style="width: 18%;">اسم العضو</th>
                            <td class="fw-bold" style="width: 32%;">${loanMeta.memberName}</td>
                            <th class="bg-light" style="width: 20%;">تاريخ السداد المقترح</th>
                            <td class="font-monospace fw-bold" style="width: 30%;">${state.settlementDate}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">كود / الرقم القومي</th>
                            <td class="font-monospace">${loanMeta.memberCode} / ${loanMeta.nationalId}</td>
                            <th class="bg-light">طريقة السداد المختارة</th>
                            <td class="fw-bold">${state.paymentMethodLabel}</td>
                        </tr>
                        <tr>
                            <th class="bg-light">أصل القرض / الإجمالي</th>
                            <td class="font-monospace">${loanMeta.requestedAmount} / ${loanMeta.totalWithInterest} ج.م</td>
                            <th class="bg-light">أقساط مسددة سابقاً</th>
                            <td class="font-monospace">${paidInstallmentsCount} قسط (${fmtNum(paidInstallmentsSum)} ج.م)</td>
                        </tr>
                    </tbody>
                </table>

                <h6 class="fw-bold mb-2">ملخص التسوية المقترحة وفق الإعدادات المحددة:</h6>
                <table class="table table-bordered table-sm text-center align-middle mb-3" style="font-size: 12.5px;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 65%;">البند</th>
                            <th style="width: 35%;">القيمة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-start">سياسة تسوية الفوائد المطبقة</td>
                            <td class="fw-bold">${state.modeLabel}</td>
                        </tr>
                        <tr>
                            <td class="text-start">إجمالي الأقساط غير المسددة المتبقية</td>
                            <td class="fw-bold font-monospace">${totalRemainingMonths} شهراً</td>
                        </tr>
                        <tr>
                            <td class="text-start">عدد أشهر الإعفاء من الفوائد</td>
                            <td class="fw-bold font-monospace text-success">${state.exemptCount} شهراً</td>
                        </tr>
                        <tr>
                            <td class="text-start">الأشهر المسددة عنها الفائدة (مستنتجة)</td>
                            <td class="fw-bold font-monospace text-primary">${state.paidMonths} شهراً</td>
                        </tr>
                        <tr>
                            <td class="text-start">أصل القرض المتبقي الواجب سداده</td>
                            <td class="fw-bold font-monospace">${fmtNum(totalPrincipal)} ج.م</td>
                        </tr>
                        <tr>
                            <td class="text-start">قيمة الفوائد المستقبلية المعفاة (المسقطة)</td>
                            <td class="fw-bold font-monospace text-success">- ${fmtNum(state.waivedInterest)} ج.م</td>
                        </tr>
                        <tr>
                            <td class="text-start">قيمة الفوائد المستقبلية المحصلة</td>
                            <td class="fw-bold font-monospace">${fmtNum(state.chargedInterest)} ج.م</td>
                        </tr>
                        <tr>
                            <td class="text-start">غرامات التأخير (${state.penaltyLabel})</td>
                            <td class="fw-bold font-monospace">${fmtNum(state.penaltyAmount)} ج.م</td>
                        </tr>
                        ${partialRowHtml}
                        <tr class="table-success">
                            <td class="text-start fw-bold fs-6">الإجمالي المطلوب سداده بالمخالصة وفق هذه المسودة</td>
                            <td class="fw-bold font-monospace fs-5 text-success">${fmtNum(state.grandTotal)} ج.م</td>
                        </tr>
                    </tbody>
                </table>

                <h6 class="fw-bold mb-2">تفصيل الأقساط المتبقية المشمولة بالتسوية (${installments.length} قسطاً):</h6>
                <table class="table table-bordered table-sm text-center align-middle mb-4" style="font-size: 11px;">
                    <thead class="table-light">
                        <tr>
                            <th>قسط</th>
                            <th>الاستحقاق</th>
                            <th>أصل القسط</th>
                            <th>الفائدة</th>
                            <th>غرامات</th>
                            <th>مسدد جزئياً</th>
                            <th>متبقي تعاقدي</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${scheduleRowsHtml || '<tr><td colspan="7">لا توجد أقساط متبقية</td></tr>'}
                    </tbody>
                </table>

                ${document.getElementById('settlementDraftSignaturesSource')?.innerHTML || ''}
            </div>
        `;
    }

    function syncDraftAreas(state) {
        const html = buildSettlementDraftHtml(state);
        const printArea = document.getElementById('settlementDraftPrintArea');
        if (printArea) printArea.innerHTML = html;
        const modalBody = document.getElementById('settlementDraftModalBody');
        if (modalBody) modalBody.innerHTML = html;
    }

    function openSettlementDraftPreview() {
        updateLoanSettlementUI();
        const modalEl = document.getElementById('settlementDraftPreviewModal');
        if (modalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function printSettlementDraftDirect() {
        updateLoanSettlementUI();
        window.focus();
        window.print();
    }

    function updateLoanSettlementUI() {
        const mode = document.querySelector('input[name="interest_mode"]:checked').value;
        const exemptInput = document.getElementById('exempt_months');
        const includeFutureInterestHidden = document.getElementById('include_future_interest');
        const penaltySelect = document.getElementById('delay_penalty_responsibility');
        const settlementDateInput = document.getElementById('settlement_date_input');
        const paymentMethodSelect = document.getElementById('payment_method_input');

        let exemptCount = parseInt(exemptInput.value) || 0;

        if (mode === 'exempt_all') {
            exemptCount = totalRemainingMonths;
            exemptInput.value = exemptCount;
        } else if (mode === 'charge_all') {
            exemptCount = 0;
            exemptInput.value = 0;
        } else {
            exemptCount = Math.max(0, Math.min(totalRemainingMonths, parseInt(exemptInput.value) || 0));
            exemptInput.value = exemptCount;
        }

        const paidMonths = Math.max(0, totalRemainingMonths - exemptCount);
        includeFutureInterestHidden.value = paidMonths > 0 ? '1' : '0';

        // حساب الفوائد المسددة والمعفاة بدقة من مصفوفة الأقساط
        let chargedInterest = 0.0;
        let waivedInterest = 0.0;

        for (let i = 0; i < installments.length; i++) {
            if (i < paidMonths) {
                chargedInterest += (installments[i].interest || 0);
            } else {
                waivedInterest += (installments[i].interest || 0);
            }
        }

        let penaltyAmount = 0.0;
        if (penaltySelect.value === 'member') {
            penaltyAmount = totalPenalties;
        }

        const grandTotal = totalPrincipal + chargedInterest + penaltyAmount;

        // تحديث عناصر العرض
        document.getElementById('lblExemptMonths').textContent = exemptCount + ' شهر';
        document.getElementById('lblChargedMonths').textContent = paidMonths + ' شهر';
        document.getElementById('calcDisplayPaidMonths').textContent = paidMonths + ' شهر';
        document.getElementById('lblChargedInterest').textContent = fmtNum(chargedInterest) + ' ج.م';
        document.getElementById('lblWaivedInterest').textContent = '- ' + fmtNum(waivedInterest) + ' ج.م';
        document.getElementById('lblPenalties').textContent = fmtNum(penaltyAmount) + ' ج.م';
        document.getElementById('lblTotalAmount').textContent = fmtNum(grandTotal) + ' ج.م';

        // نص الشرح
        let note = '';
        let modeLabel = '';
        if (paidMonths === 0) {
            modeLabel = 'إعفاء كامل من الفوائد المستقبلية';
            note = '✅ إعفاء كامل: إسقاط كافة الفوائد المستقبلية المستحقة (' + totalContractualInterest.toFixed(2) + ' ج.م) وسداد أصل القرض والغرامات فقط.';
        } else if (exemptCount === 0) {
            modeLabel = 'سداد بفائدة تعاقدية كاملة';
            note = '⚠️ سداد تعاقدي كامل: تحصيل كامل الفوائد عن كافة الشهور المتبقية (' + totalRemainingMonths + ' شهراً) دون إعفاء.';
        } else {
            modeLabel = `إعفاء جزئي (${exemptCount} شهر معفى / ${paidMonths} شهر بفائدة)`;
            note = '💡 إعفاء جزئي: تم إعفاء العضو من فوائد ' + exemptCount + ' شهراً (' + waivedInterest.toFixed(2) + ' ج.م)، وتحصيل الفائدة عن ' + paidMonths + ' شهراً (' + chargedInterest.toFixed(2) + ' ج.م) وسداد أصل القرض.';
        }
        document.getElementById('settlementExplanationNote').innerHTML = '<i class="fas fa-info-circle me-1 text-primary"></i> ' + note;

        latestDraftState = {
            settlementDate: settlementDateInput?.value || '',
            paymentMethodLabel: paymentMethodSelect?.options[paymentMethodSelect.selectedIndex]?.text || '',
            penaltyLabel: penaltySelect?.options[penaltySelect.selectedIndex]?.text || '',
            modeLabel,
            exemptCount,
            paidMonths,
            chargedInterest,
            waivedInterest,
            penaltyAmount,
            grandTotal
        };
        syncDraftAreas(latestDraftState);
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateLoanSettlementUI();
    });
</script>
@endsection

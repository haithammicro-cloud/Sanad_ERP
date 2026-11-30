@extends('layouts.app')

@section('title', 'إدارة ومتابعة أقساط القروض الشهرية - شهر ' . $month . ' لسنة ' . $year)

@section('content')
<meta name="print-title" content="كشف أقساط القروض الشهرية - شهر {{ $month }} لسنة {{ $year }}">

<div class="container-fluid py-4 px-3 px-md-4" dir="rtl">
    <!-- رأس الصفحة وأزرار الإجراءات السريعة -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 p-md-4 rounded-4 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fs-3 text-primary">💳</span>
                <h3 class="fw-bold mb-0 text-dark">إدارة ومتابعة أقساط القروض الشهرية</h3>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-1 rounded-pill fw-bold">
                    شهر {{ $month }} / {{ $year }}
                </span>
            </div>
            <p class="text-muted small mb-0">
                تسجيل ومتابعة استقطاعات وسداد أقساط القروض الشهرية للعضو الواحد أو لمجموعة (على مستوى الجهات والإدارات)، مماثل لمنظومة الاشتراكات.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary px-3 fw-bold rounded-pill shadow-xs" onclick="window.print()">
                <i class="fas fa-print me-1 text-primary"></i> طباعة الكشف
            </button>
            <a href="{{ route('loans.department_batch.export_excel', request()->all()) }}" class="btn btn-outline-success px-3 fw-bold rounded-pill shadow-xs">
                <i class="fas fa-file-excel me-1"></i> تصدير إكسيل
            </a>
            <a href="{{ route('loans.installments.import_report', ['year' => $year, 'month' => $month]) }}" class="btn btn-outline-info px-3 fw-bold rounded-pill shadow-xs">
                <i class="fas fa-clipboard-check me-1"></i> تقرير التحصيل والاستيراد
            </a>
            <a href="{{ route('loans.installments.upload_view') }}" class="btn btn-outline-primary px-3 fw-bold rounded-pill shadow-xs">
                <i class="fas fa-cloud-upload-alt me-1"></i> رفع ملف إكسيل
            </a>
            <a href="{{ route('loans.index') }}" class="btn btn-secondary px-3 fw-bold rounded-pill shadow-sm">
                ← القروض
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success fw-bold shadow-sm rounded-4 mb-4">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger fw-bold shadow-sm rounded-4 mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
        </div>
    @endif

    <!-- فلتر التصفية واختيار الجهات والإدارات والفترة -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('loans.department_batch') }}" method="GET" id="filterForm">
                <div class="row g-3 align-items-end">
                    <!-- الجهات (اختيار متعدد) -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">الجهة / الجهات:</label>
                        <select name="entity_ids[]" id="entitySelect" class="form-select select2-multiple" multiple style="min-height: 38px;">
                            @foreach($entities as $entity)
                                <option value="{{ $entity->id }}" {{ in_array($entity->id, $entityIds ?? []) ? 'selected' : '' }}>
                                    {{ $entity->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- الإدارات (اختيار متعدد) -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">الإدارة / الإدارات:</label>
                        <select name="department_ids[]" id="departmentSelect" class="form-select select2-multiple" multiple style="min-height: 38px;">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" data-entity="{{ $dept->entity_id }}" {{ in_array($dept->id, $departmentIds ?? []) ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- السنة والشهر -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted">فترة الاستحقاق:</label>
                        <div class="input-group">
                            <select name="month" class="form-select fw-bold">
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>شهر {{ $m }}</option>
                                @endfor
                            </select>
                            <select name="year" class="form-select fw-bold">
                                @for($y = date('Y') + 1; $y >= 2020; $y--)
                                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <!-- حالة السداد -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted">حالة السداد:</label>
                        <select name="status" class="form-select fw-bold">
                            <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>كافة الأقساط</option>
                            <option value="unpaid" {{ ($status ?? '') === 'unpaid' ? 'selected' : '' }}>غير مسدد فقط</option>
                            <option value="paid" {{ ($status ?? '') === 'paid' ? 'selected' : '' }}>المسدد فقط</option>
                            <option value="delayed" {{ ($status ?? '') === 'delayed' ? 'selected' : '' }}>المتأخر فقط</option>
                        </select>
                    </div>

                    <!-- البحث والزر -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted">بحث بالاسم أو الكود:</label>
                        <div class="input-group">
                            <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control" placeholder="اسم، قومي، كود...">
                            <button type="submit" class="btn btn-primary fw-bold px-3">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- كروت المؤشرات المالية والإحصائية -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-primary h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">إجمالي الأقساط المستحقة</span>
                    <h3 class="fw-bold text-primary font-monospace mb-1">{{ number_format($stats['total_due_amount'] ?? 0, 2) }} <span class="fs-6">ج.م</span></h3>
                    <small class="text-muted">العدد الإجمالي: <strong>{{ number_format($stats['total_due_count'] ?? 0) }}</strong> قسط</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-success h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">المسدد فعلياً</span>
                    <h3 class="fw-bold text-success font-monospace mb-1">{{ number_format($stats['total_paid_amount'] ?? 0, 2) }} <span class="fs-6">ج.م</span></h3>
                    <small class="text-muted">تم تحصيل: <strong>{{ number_format($stats['total_paid_count'] ?? 0) }}</strong> قسط</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-danger h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">المتبقي غير المسدد</span>
                    <h3 class="fw-bold text-danger font-monospace mb-1">{{ number_format($stats['total_unpaid_amount'] ?? 0, 2) }} <span class="fs-6">ج.م</span></h3>
                    <small class="text-muted">المتبقي: <strong>{{ number_format($stats['total_unpaid_count'] ?? 0) }}</strong> قسط</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 bg-white border-top border-4 border-info h-100">
                <div class="card-body p-3 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">توزيع المحصل (أصل / فوائد)</span>
                    <div class="d-flex justify-content-around mt-2">
                        <div>
                            <span class="d-block small text-muted">أصل القروض</span>
                            <span class="fw-bold text-dark font-monospace">{{ number_format($stats['total_principal_collected'] ?? 0, 2) }}</span>
                        </div>
                        <div class="border-start ps-3">
                            <span class="d-block small text-muted">فوائد إدارية</span>
                            <span class="fw-bold text-info font-monospace">{{ number_format($stats['total_interest_collected'] ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول إدارة ومتابعة الأقساط -->
    <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 border-top border-4 border-dark">
        <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-dark fs-6">
                    <i class="fas fa-list-check me-2"></i> كشف متابعة وتحصيل أقساط الأعضاء ({{ $installments->count() }})
                </span>
                <span class="badge bg-secondary bg-opacity-10 text-dark border px-2 py-1">
                    شهر {{ $month }} / {{ $year }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="fillExactAmounts()">
                    <i class="fas fa-magic me-1"></i> ملء المبالغ المستحقة آلياً
                </button>
            </div>
        </div>

        <form action="{{ route('loans.department_batch.save') }}" method="POST" id="batchSaveForm">
            @csrf
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0" id="installmentsTable">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th style="width: 40px;">
                                <input type="checkbox" id="selectAllCheckbox" class="form-check-input" onclick="toggleSelectAll(this)">
                            </th>
                            <th style="width: 50px;">م</th>
                            <th>كود العضو</th>
                            <th>الرقم القومي</th>
                            <th>اسم العضو</th>
                            <th>الجهة / الإدارة</th>
                            <th>القرض / القسط</th>
                            <th>تاريخ الاستحقاق</th>
                            <th>أصل القسط</th>
                            <th>الفائدة</th>
                            <th>المطلوب</th>
                            <th style="min-width: 130px;">المبلغ المسدد</th>
                            <th style="min-width: 130px;">تاريخ السداد</th>
                            <th>الحالة</th>
                            <th style="min-width: 150px;">ملاحظات</th>
                            <th style="width: 110px;" class="d-print-none">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($installments as $inst)
                            @php
                                $member = $inst->loan?->member;
                                $isPaid = (bool)$inst->is_paid || (float)($inst->paid_amount ?? 0) >= (float)$inst->total_installment;
                                $isPartiallyPaid = !$isPaid && (float)($inst->paid_amount ?? 0) > 0;
                                $isDelayed = !$isPaid && \Carbon\Carbon::parse($inst->due_date)->isPast();
                            @endphp
                            <tr class="{{ $isPaid ? 'table-success bg-opacity-25' : ($isDelayed ? 'table-warning bg-opacity-10' : '') }}">
                                <td>
                                    <input type="checkbox" name="selected_ids[]" value="{{ $inst->id }}" class="form-check-input row-checkbox" {{ $isPaid ? 'disabled' : '' }}>
                                </td>
                                <td class="text-muted small">{{ $loop->iteration }}</td>
                                <td class="font-monospace fw-bold">{{ $member?->employee_id ?: ($member?->code ?: '—') }}</td>
                                <td class="font-monospace">{{ $member?->national_id }}</td>
                                <td class="fw-bold text-start ps-3">{{ $member?->name }}</td>
                                <td class="small">{{ $member?->entity?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary fw-bold font-monospace">
                                        #{{ $inst->loan_id }} - قسط {{ $inst->installment_number }}
                                    </span>
                                </td>
                                <td class="font-monospace small">{{ \Carbon\Carbon::parse($inst->due_date)->format('Y-m-d') }}</td>
                                <td class="font-monospace small">{{ number_format($inst->principal_amount ?? 0, 2) }}</td>
                                <td class="font-monospace small">{{ number_format($inst->interest_amount ?? 0, 2) }}</td>
                                <td class="font-monospace fw-bold text-dark due-amount" data-amount="{{ $inst->total_installment }}">
                                    {{ number_format($inst->total_installment, 2) }}
                                </td>
                                <td>
                                    @if($isPaid)
                                        <span class="font-monospace fw-bold text-success">{{ number_format($inst->paid_amount ?: $inst->total_installment, 2) }}</span>
                                    @else
                                        <input type="number" step="0.01" min="0" 
                                               name="installments[{{ $inst->id }}][paid_amount]" 
                                               value="{{ $inst->paid_amount > 0 ? $inst->paid_amount : '' }}" 
                                               class="form-control form-control-sm text-center font-monospace fw-bold paid-input" 
                                               placeholder="0.00">
                                    @endif
                                </td>
                                <td>
                                    @if($isPaid)
                                        <span class="small font-monospace">{{ $inst->paid_at ? \Carbon\Carbon::parse($inst->paid_at)->format('Y-m-d') : ($inst->paid_date ? \Carbon\Carbon::parse($inst->paid_date)->format('Y-m-d') : '—') }}</span>
                                    @else
                                        <input type="date" 
                                               name="installments[{{ $inst->id }}][paid_at]" 
                                               value="{{ $inst->paid_at ? \Carbon\Carbon::parse($inst->paid_at)->format('Y-m-d') : date('Y-m-d') }}" 
                                               class="form-control form-control-sm text-center font-monospace">
                                    @endif
                                </td>
                                <td>
                                    @if($isPaid)
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">
                                            <i class="fas fa-check-circle me-1"></i> مسدد
                                        </span>
                                    @elseif($isPartiallyPaid)
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning px-2 py-1">
                                            سداد جزئي
                                        </span>
                                    @elseif($isDelayed)
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-2 py-1">
                                            متأخر
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1">
                                            مستحق
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($isPaid)
                                        <span class="small text-muted">{{ $inst->notes ?: 'مسدد' }}</span>
                                    @else
                                        <input type="text" 
                                               name="installments[{{ $inst->id }}][notes]" 
                                               value="{{ $inst->notes }}" 
                                               class="form-control form-control-sm" 
                                               placeholder="ملاحظات...">
                                    @endif
                                </td>
                                <td class="d-print-none">
                                    <div class="btn-group btn-group-sm">
                                        <!-- زر سداد ومتابعة العضو الفردي -->
                                        <button type="button" class="btn btn-outline-primary" 
                                                title="سداد ومتابعة العضو الفردي"
                                                onclick="openMemberModal({{ json_encode([
                                                    'id' => $inst->id,
                                                    'member_name' => $member?->name,
                                                    'employee_id' => $member?->employee_id ?: $member?->code,
                                                    'national_id' => $member?->national_id,
                                                    'loan_id' => $inst->loan_id,
                                                    'installment_number' => $inst->installment_number,
                                                    'principal_amount' => $inst->principal_amount,
                                                    'interest_amount' => $inst->interest_amount,
                                                    'total_installment' => $inst->total_installment,
                                                    'paid_amount' => $inst->paid_amount,
                                                    'is_paid' => $isPaid,
                                                    'notes' => $inst->notes,
                                                ]) }})">
                                            <i class="fas fa-user-edit"></i>
                                        </button>
                                        <!-- زر كشف أقساط القرض -->
                                        <a href="{{ route('loans.installments_report', $inst->loan_id) }}" target="_blank" class="btn btn-outline-info" title="كشف أقساط القرض">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="16" class="text-muted py-5">
                                    <i class="fas fa-inbox fs-2 mb-2 d-block text-secondary"></i>
                                    لا توجد أقساط مستحقة للشهر والجهات المحددة. جرب تغيير فلاتر البحث أو الشهر.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- شريط الإجراءات بالأسفل -->
            <div class="card-footer bg-light p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm">
                        <i class="fas fa-save me-1"></i> حفظ كافة المبالغ المدخلة
                    </button>
                    <button type="button" class="btn btn-primary fw-bold px-4 shadow-sm" onclick="submitBatchSettle()">
                        <i class="fas fa-check-double me-1"></i> اعتماد وسداد الأقساط المحددة بالكامل
                    </button>
                </div>
                <div class="text-muted small">
                    * عند الضغط على "اعتماد وسداد الأقساط المحددة"، سيتم إثبات القيود المحاسبية وسندات القبض آلياً في اليومية العامة وفق أصول المحاسبة المؤسسية.
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal سداد ومتابعة العضو الفردي -->
<div class="modal fade" id="singleMemberModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-user-check me-2"></i> تسجيل ومتابعة قسط العضو الواحد
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="singleMemberForm" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <!-- معلومات العضو والقرض -->
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">اسم العضو:</span>
                            <span class="fw-bold text-dark" id="modalMemberName">—</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">الرقم القومي / الكود:</span>
                            <span class="font-monospace fw-bold" id="modalMemberId">—</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small">رقم القرض والقسط:</span>
                            <span class="badge bg-primary text-white font-monospace" id="modalLoanInfo">—</span>
                        </div>
                    </div>

                    <!-- تفاصيل الاستحقاق -->
                    <div class="row g-2 text-center mb-3">
                        <div class="col-4">
                            <div class="p-2 border rounded bg-white">
                                <span class="d-block small text-muted">الأصل</span>
                                <span class="fw-bold font-monospace" id="modalPrincipal">0.00</span>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-white">
                                <span class="d-block small text-muted">الفائدة</span>
                                <span class="fw-bold font-monospace" id="modalInterest">0.00</span>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-white border-primary">
                                <span class="d-block small text-muted">الإجمالي المطلوب</span>
                                <span class="fw-bold text-primary font-monospace" id="modalTotalDue">0.00</span>
                            </div>
                        </div>
                    </div>

                    <!-- إدخال بيانات التحصيل الفردي -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">المبلغ المسدد فعلياً (ج.م):</label>
                        <input type="number" step="0.01" name="paid_amount" id="modalPaidAmount" class="form-control form-control-lg fw-bold font-monospace text-center" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">تاريخ السداد:</label>
                            <input type="date" name="paid_at" id="modalPaidAt" value="{{ date('Y-m-d') }}" class="form-control font-monospace" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">غرامة التأخير (إن وجدت):</label>
                            <input type="number" step="0.01" min="0" name="penalty_amount" value="0.00" class="form-control font-monospace text-center">
                        </div>
                    </div>

                    <div class="mb-3 p-2 bg-light rounded border">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="carry_variance_to_next" value="1" id="modalCarryVariance" checked>
                            <label class="form-check-label fw-bold small text-primary" for="modalCarryVariance">
                                إغلاق القسط وترحيل الفارق (العجز أو الزيادة) آلياً للأقساط التالية
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">ملاحظات التحصيل:</label>
                        <input type="text" name="notes" id="modalNotes" class="form-control" placeholder="سداد قسط عبر إدارة الأقساط...">
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">
                        <i class="fas fa-check-circle me-1"></i> اعتماد وحفظ السداد
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- نموذج اعتماد وسداد الأقساط المحددة -->
<form id="batchSettleForm" action="{{ route('loans.department_batch.settle_selected') }}" method="POST" style="display: none;">
    @csrf
    <div id="batchSettleInputs"></div>
</form>

<script>
function toggleSelectAll(master) {
    const checkboxes = document.querySelectorAll('.row-checkbox:not(:disabled)');
    checkboxes.forEach(cb => cb.checked = master.checked);
}

function fillExactAmounts() {
    const rows = document.querySelectorAll('#installmentsTable tbody tr');
    rows.forEach(tr => {
        const dueSpan = tr.querySelector('.due-amount');
        const paidInput = tr.querySelector('.paid-input');
        if (dueSpan && paidInput && !paidInput.value) {
            paidInput.value = dueSpan.dataset.amount;
        }
    });
}

function submitBatchSettle() {
    const selected = document.querySelectorAll('.row-checkbox:checked');
    if (selected.length === 0) {
        alert('الرجاء تحديد قسط واحد على الأقل للاعتماد والسداد.');
        return;
    }

    if (!confirm('هل أنت متأكد من اعتماد وسداد ' + selected.length + ' قسطاً المحددة بالكامل وإثبات القيود المحاسبية وسندات القبض في اليومية العامة؟')) {
        return;
    }

    const container = document.getElementById('batchSettleInputs');
    container.innerHTML = '';
    selected.forEach(cb => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected_ids[]';
        input.value = cb.value;
        container.appendChild(input);
    });

    document.getElementById('batchSettleForm').submit();
}

function openMemberModal(data) {
    document.getElementById('modalMemberName').textContent = data.member_name || 'غير محدد';
    document.getElementById('modalMemberId').textContent = (data.national_id || '—') + ' / كود: ' + (data.employee_id || '—');
    document.getElementById('modalLoanInfo').textContent = 'قرض #' + data.loan_id + ' - قسط رقم ' + data.installment_number;

    document.getElementById('modalPrincipal').textContent = parseFloat(data.principal_amount || 0).toFixed(2);
    document.getElementById('modalInterest').textContent = parseFloat(data.interest_amount || 0).toFixed(2);
    document.getElementById('modalTotalDue').textContent = parseFloat(data.total_installment || 0).toFixed(2);

    document.getElementById('modalPaidAmount').value = data.paid_amount > 0 ? parseFloat(data.paid_amount).toFixed(2) : parseFloat(data.total_installment).toFixed(2);
    document.getElementById('modalNotes').value = data.notes || 'سداد قسط عبر نافذة المتابعة الشهرية';

    const form = document.getElementById('singleMemberForm');
    form.action = '/loans/installments/' + data.id + '/update';

    const modal = new bootstrap.Modal(document.getElementById('singleMemberModal'));
    modal.show();
}
</script>
@endsection

@extends('layouts.app')

@section('content')
<div class="container-fluid py-3" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">⚖️ إنشاء مطالبة تسوية فروق ميزة تأمينية (BEN-ADJ-01)</h3>
            <p class="text-muted mb-0">
                تسوية فروق استحقاق لائحية أو أجور بأثر رجعي مع الحفاظ على لقطة الصرف الأصلية مجمدة تماماً (Settlement Freezing)
            </p>
        </div>
        <div>
            <a href="{{ route('benefits.claims.show', $claim->id) }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-right me-1"></i> العودة للمطالبة الأصلية رقم #{{ $claim->id }}
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger shadow-sm mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <!-- ملخص المقارنة الحسابية والتدقيق الجنائي -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-calculator me-2"></i> المقارنة الحسابية والتدقيق الجنائي</span>
                    <span class="badge bg-primary">BEN-ADJ-01</span>
                </div>
                <div class="card-body p-3">
                    <div class="mb-3 p-2 bg-light rounded border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small">العضو المستحق:</span>
                            <span class="fw-bold text-dark">{{ $claim->member->name }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">الرقم القومي:</span>
                            <span class="font-monospace fw-bold">{{ $claim->member->national_id }}</span>
                        </div>
                    </div>

                    @php
                        $parentBreakdown = $differenceData['parent_settlement_breakdown'] ?? [];
                        $totalSettledOld = (float) ($differenceData['original_paid_amount'] ?? 0);
                        $newGrossCalc = (float) ($differenceData['new_calculated_amount'] ?? 0);
                        $grossDiff = (float) ($differenceData['difference_due'] ?? 0);
                    @endphp

                    <ul class="list-group list-group-flush mb-3">
                        <!-- الخطوة 1 -->
                        <li class="list-group-item px-2 py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-primary rounded-pill me-1">1</span>
                                    <strong class="text-dark small">إعادة حساب الميزة بالأجر المستحدث:</strong>
                                </div>
                                <span class="font-monospace fw-bold text-dark fs-6">{{ number_format($newGrossCalc, 2) }} ج.م</span>
                            </div>
                            <small class="text-muted d-block ps-4">إجمالي استحقاق الميزة بالكامل وفق قرار الرقابة المالية (دون خصم أي استقطاعات قديمة).</small>
                        </li>

                        <!-- الخطوة 2 -->
                        <li class="list-group-item px-2 py-2">
                            <div class="d-flex justify-content-between align-items-center text-danger">
                                <div>
                                    <span class="badge bg-danger rounded-pill me-1">2</span>
                                    <strong class="small">يُطرح: إجمالي ما تم تسويته بالمطالبة #{{ $claim->id }} ككتلة واحدة:</strong>
                                </div>
                                <span class="font-monospace fw-bold fs-6">- {{ number_format($totalSettledOld, 2) }} ج.م</span>
                            </div>
                            <!-- تفصيل مكونات الكتلة المنصرفة سابقاً للتوثيق الجنائي والشفافية -->
                            <div class="mt-2 p-2 bg-light border border-secondary-subtle rounded small">
                                <div class="fw-bold text-secondary mb-1">
                                    <i class="fas fa-info-circle me-1"></i> تفاصيل الكتلة المسواة سابقاً (للتوثيق والمطابقة الجنائية):
                                </div>
                                <div class="d-flex justify-content-between py-1 border-bottom border-light">
                                    <span class="text-muted">• صافي المنصرف بشيك للعضو:</span>
                                    <span class="font-monospace fw-bold">{{ number_format($parentBreakdown['net_disbursed'] ?? ($differenceData['original_net_disbursed'] ?? 0), 2) }} ج.م</span>
                                </div>
                                @if(!empty($parentBreakdown['loan_deductions']) && $parentBreakdown['loan_deductions'] > 0)
                                <div class="d-flex justify-content-between py-1 border-bottom border-light">
                                    <span class="text-muted">• سداد مديونية قرض نشط (حـ/ 1103):</span>
                                    <span class="font-monospace text-danger">{{ number_format($parentBreakdown['loan_deductions'], 2) }} ج.م</span>
                                </div>
                                @endif
                                @if(!empty($parentBreakdown['secondment_deductions']) && $parentBreakdown['secondment_deductions'] > 0)
                                <div class="d-flex justify-content-between py-1 border-bottom border-light">
                                    <span class="text-muted">• سداد متأخرات إجازة خاصة بدون مرتب / إعارة:</span>
                                    <span class="font-monospace text-danger">{{ number_format($parentBreakdown['secondment_deductions'], 2) }} ج.م</span>
                                </div>
                                @endif
                                @if(!empty($parentBreakdown['manual_deductions_total']) && $parentBreakdown['manual_deductions_total'] > 0)
                                <div class="d-flex justify-content-between py-1 border-bottom border-light">
                                    <span class="text-muted">• سداد استقطاعات واشتراكات سابقة (حـ/ 4101):</span>
                                    <span class="font-monospace text-danger">{{ number_format($parentBreakdown['manual_deductions_total'], 2) }} ج.م</span>
                                </div>
                                @endif
                                @if(!empty($parentBreakdown['total_deductions']) && $parentBreakdown['total_deductions'] > 0)
                                <div class="d-flex justify-content-between py-1 border-bottom border-light fw-bold text-danger">
                                    <span>• إجمالي الاستقطاعات المسواة سابقاً:</span>
                                    <span class="font-monospace">{{ number_format($parentBreakdown['total_deductions'], 2) }} ج.م</span>
                                </div>
                                @endif
                                <div class="d-flex justify-content-between pt-1 fw-bold text-dark">
                                    <span>إجمالي الكتلة المسواة سابقاً:</span>
                                    <span class="font-monospace">{{ number_format($totalSettledOld, 2) }} ج.م</span>
                                </div>
                            </div>
                        </li>

                        @if($differenceData['previous_adjustments_total'] > 0)
                        <li class="list-group-item px-2 py-2 text-danger">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-secondary rounded-pill me-1">!</span>
                                    <strong class="small">يُطرح: تسويات فروق سابقة معتمدة:</strong>
                                </div>
                                <span class="font-monospace fw-bold fs-6">- {{ number_format($differenceData['previous_adjustments_total'], 2) }} ج.م</span>
                            </div>
                        </li>
                        @endif

                        <!-- الخطوة 3 -->
                        <li class="list-group-item px-2 py-2 bg-success bg-opacity-10 rounded mt-2 border border-success-subtle">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-success rounded-pill me-1">3</span>
                                    <strong class="text-success fs-6">إجمالي فرق الميزة المستحق:</strong>
                                </div>
                                <span class="font-monospace fw-bold text-success fs-5" id="display_gross_difference">{{ number_format($grossDiff, 2) }} ج.م</span>
                            </div>
                        </li>

                        <!-- الخطوة 4: الاستقطاعات الجديدة (تتحدث ديناميكياً) -->
                        <li class="list-group-item px-2 py-2 text-danger" id="summary_new_deductions_row" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-danger rounded-pill me-1">4</span>
                                    <strong class="small">يُطرح: استقطاعات مستجدة على الفروق:</strong>
                                </div>
                                <span class="font-monospace fw-bold fs-6" id="display_new_deductions_total">- 0.00 ج.م</span>
                            </div>
                        </li>

                        <!-- الخطوة 5: صافي الشيك النهائي -->
                        <li class="list-group-item px-2 py-2 bg-primary bg-opacity-10 rounded mt-2 border border-primary-subtle">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-primary rounded-pill me-1">5</span>
                                    <strong class="text-primary fs-6">صافي الفروق المطلوب صرفها بالشيك:</strong>
                                </div>
                                <span class="font-monospace fw-bold text-primary fs-4" id="display_net_difference">{{ number_format($grossDiff, 2) }} ج.م</span>
                            </div>
                        </li>
                    </ul>

                    @if($differenceData['difference_due'] > 0)
                        <div class="alert alert-success border-0 mb-0 py-2 small">
                            <i class="fas fa-check-circle me-1"></i> توجد فروق استحقاق إيجابية مؤهلة لإنشاء مطالبة تسوية جديدة.
                        </div>
                    @else
                        <div class="alert alert-warning border-0 mb-0 py-2 small">
                            <i class="fas fa-exclamation-triangle me-1"></i> لا توجد فروق استحقاق إيجابية مستحقة للصرف (المصروف مساوٍ أو أكبر من المحسوب).
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- نموذج تسجيل مطالبة التسوية -->
        <div class="col-lg-7">
            <form action="{{ route('benefits.claims.adjustments.store', $claim->id) }}" method="POST" class="card shadow-sm border-0" id="adjustment_form">
                @csrf
                <div class="card-header bg-primary text-white fw-bold">
                    <i class="fas fa-file-signature me-2"></i> بيانات ومسوغات مطالبة التسوية
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ سريان التسوية <span class="text-danger">*</span></label>
                            <input type="date" name="settlement_date" class="form-control" value="{{ old('settlement_date', date('Y-m-d')) }}" required>
                            <small class="text-muted">يجب أن يقع التاريخ في سنة مالية مفتوحة للصرف.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">إجمالي الفرق المستحق قبل الاستقطاعات</label>
                            <input type="text" class="form-control bg-light font-monospace fw-bold text-success" value="{{ number_format($differenceData['difference_due'], 2) }} ج.م" readonly id="input_gross_diff">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">سبب ومسوغ تسوية الفروق <span class="text-danger">*</span></label>
                            <input type="text" name="reason" class="form-control" value="{{ old('reason', 'صرف فروق تعديل لائحي / زيادة أجر وظيفي بأثر رجعي') }}" required placeholder="بيان قرار الصندوق أو تعديل اللائحة الحاكم للفروق">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">ملاحظات وقرار لجنة البت / مجلس الإدارة</label>
                            <textarea name="review_notes" rows="2" class="form-control" placeholder="تدوين رقم محضر الجلسة أو السند الإداري المعتمد لصرف الفروق...">{{ old('review_notes') }}</textarea>
                        </div>
                    </div>

                    <!-- قسم الاستقطاعات المستجدة على الفروق -->
                    <div class="card border border-danger-subtle bg-light mt-4 shadow-xs">
                        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center border-bottom border-danger-subtle">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-hand-holding-usd text-danger me-1"></i> استقطاعات مستجدة مخصومة من الفروق (إن وجدت)
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="addCustomDeductionRow()">
                                <i class="fas fa-plus me-1"></i> إضافة بند استقطاع
                            </button>
                        </div>
                        <div class="card-body p-2">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle text-center mb-0 bg-white" id="custom_deductions_table">
                                    <thead class="table-light small">
                                        <tr>
                                            <th style="width: 35%;">اسم بند الخصم <span class="text-danger">*</span></th>
                                            <th style="width: 25%;">المبلغ (ج.م) <span class="text-danger">*</span></th>
                                            <th style="width: 30%;">ملاحظات / السند</th>
                                            <th style="width: 10%;">إجراء</th>
                                        </tr>
                                    </thead>
                                    <tbody id="custom_deductions_tbody">
                                        @if(old('custom_deductions'))
                                            @foreach(old('custom_deductions') as $idx => $dedItem)
                                                <tr>
                                                    <td><input type="text" name="custom_deductions[{{ $idx }}][name]" class="form-control form-control-sm fw-bold" value="{{ $dedItem['name'] ?? '' }}" placeholder="اسم بند الخصم" required></td>
                                                    <td><input type="number" step="0.01" min="0.01" name="custom_deductions[{{ $idx }}][amount]" class="form-control form-control-sm font-monospace text-danger fw-bold deduction-amount-input" value="{{ $dedItem['amount'] ?? '' }}" placeholder="0.00" oninput="calculateAdjustmentTotals()" required></td>
                                                    <td><input type="text" name="custom_deductions[{{ $idx }}][notes]" class="form-control form-control-sm" value="{{ $dedItem['notes'] ?? '' }}" placeholder="ملاحظات"></td>
                                                    <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCustomDeductionRow(this)"><i class="fas fa-trash-alt"></i></button></td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                            <div id="no_deductions_hint" class="text-center py-2 text-muted small" style="{{ old('custom_deductions') && count(old('custom_deductions')) > 0 ? 'display: none;' : '' }}">
                                لا توجد استقطاعات جديدة مضافة على الفروق. يمكنك الضغط على "إضافة بند استقطاع" إذا وُجد التزام مستجد على العضو.
                            </div>
                        </div>
                        <div class="card-footer bg-white py-2 d-flex justify-content-between align-items-center small">
                            <span class="fw-bold text-muted">إجمالي الاستقطاعات المستجدة:</span>
                            <span class="font-monospace fw-bold text-danger fs-6" id="table_new_deductions_total">0.00 ج.م</span>
                        </div>
                    </div>

                    <div class="alert alert-info border-0 mt-4 mb-0 small">
                        <i class="fas fa-shield-alt me-1"></i> <strong>ضمانة الرقابة الجنائية:</strong>
                        المطالبة الأصلية رقم #{{ $claim->id }} ومبلغها المنصرف سيبقيان دون أي تعديل أو فتح. ستنشأ هذه المطالبة برقم مستقل، ويتم اعتمادها وصرفها بشيك وسند محاسبي مستقل.
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('benefits.claims.show', $claim->id) }}" class="btn btn-light">إلغاء</a>
                        <button type="submit" class="btn btn-primary fw-bold px-4" {{ $differenceData['difference_due'] <= 0 ? 'disabled' : '' }}>
                            <i class="fas fa-save me-1"></i> إنشاء مطالبة التسوية وإحالتها للمراجعة
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const baseGrossDiff = {{ (float) ($differenceData['difference_due'] ?? 0) }};
    let deductionIndex = {{ count(old('custom_deductions', [])) }};

    function addCustomDeductionRow() {
        const tbody = document.getElementById('custom_deductions_tbody');
        const hint = document.getElementById('no_deductions_hint');
        if (hint) hint.style.display = 'none';

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="custom_deductions[${deductionIndex}][name]" class="form-control form-control-sm fw-bold" placeholder="اسم بند الخصم (مثل: مصاريف إدارية / سلف)" required></td>
            <td><input type="number" step="0.01" min="0.01" name="custom_deductions[${deductionIndex}][amount]" class="form-control form-control-sm font-monospace text-danger fw-bold deduction-amount-input" placeholder="0.00" oninput="calculateAdjustmentTotals()" required></td>
            <td><input type="text" name="custom_deductions[${deductionIndex}][notes]" class="form-control form-control-sm" placeholder="ملاحظات"></td>
            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCustomDeductionRow(this)"><i class="fas fa-trash-alt"></i></button></td>
        `;
        tbody.appendChild(tr);
        deductionIndex++;
        calculateAdjustmentTotals();
    }

    function removeCustomDeductionRow(btn) {
        const tr = btn.closest('tr');
        tr.remove();
        const tbody = document.getElementById('custom_deductions_tbody');
        const hint = document.getElementById('no_deductions_hint');
        if (tbody.children.length === 0 && hint) {
            hint.style.display = 'block';
        }
        calculateAdjustmentTotals();
    }

    function calculateAdjustmentTotals() {
        const inputs = document.querySelectorAll('.deduction-amount-input');
        let totalDeductions = 0.0;
        inputs.forEach(input => {
            const val = parseFloat(input.value);
            if (!isNaN(val) && val > 0) {
                totalDeductions += val;
            }
        });

        const netDiff = Math.max(0.0, baseGrossDiff - totalDeductions);

        const tableTotalEl = document.getElementById('table_new_deductions_total');
        const summaryRowEl = document.getElementById('summary_new_deductions_row');
        const summaryDedTotalEl = document.getElementById('display_new_deductions_total');
        const summaryNetEl = document.getElementById('display_net_difference');

        if (tableTotalEl) tableTotalEl.textContent = totalDeductions.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

        if (totalDeductions > 0) {
            if (summaryRowEl) summaryRowEl.style.display = 'block';
            if (summaryDedTotalEl) summaryDedTotalEl.textContent = '- ' + totalDeductions.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';
        } else {
            if (summaryRowEl) summaryRowEl.style.display = 'none';
        }

        if (summaryNetEl) summaryNetEl.textContent = netDiff.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';
    }

    document.addEventListener('DOMContentLoaded', () => {
        calculateAdjustmentTotals();
    });
</script>
@endsection

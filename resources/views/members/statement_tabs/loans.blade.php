                <!-- 6. تبويب القروض والسلفيات -->
                <div class="tab-pane fade" id="tab-loans" role="tabpanel" aria-labelledby="tab-loans-btn">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">
                                <i class="fas fa-hand-holding-usd text-warning me-2"></i> سجل قروض وأقساط العضو والسداد المعجل
                            </h5>
                            <small class="text-muted">متابعة أرصدة القروض، المبالغ المستحقة والمسددة، وحركة الأقساط الشهرية</small>
                        </div>
                        <a href="{{ route('loans.create_for_member', $member->id) }}" class="btn btn-sm btn-outline-primary fw-bold d-print-none shadow-sm">
                            <i class="fas fa-plus-circle me-1"></i> + تقديم طلب قرض جديد
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم القرض</th>
                                    <th>تاريخ القرض</th>
                                    <th>أصل القرض</th>
                                    <th>الإجمالي بالفوائد</th>
                                    <th>الأقساط المسددة</th>
                                    <th>المتبقي</th>
                                    <th>الحالة</th>
                                    <th class="d-print-none">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($memberLoans ?? [] as $loan)
                                    @php
                                        $loanPrincipal = (float) ($loan->loan_amount ?: ($loan->requested_loan_amount ?: ($loan->amount ?? 0)));
                                        $loanTotal = (float) ($loan->total_amount_with_interest ?: ($loan->total_amount ?? $loanPrincipal));
                                        $paidInstallments = (float) $loan->installments->where('is_paid', true)->sum(function($inst) {
                                            return (float) ($inst->total_installment ?: ($inst->principal_amount + $inst->interest_amount + ($inst->delay_penalty ?? 0)));
                                        });
                                        $isCompletedOrPaid = in_array($loan->status, ['completed', 'paid']) || ($loan->status === 'active' && $paidInstallments >= $loanTotal && $loanTotal > 0);
                                        $isPending = in_array($loan->status, ['pending', 'draft']);
                                        $remainingLoan = $isCompletedOrPaid || $loan->status === 'settled'
                                            ? 0
                                            : ($isPending ? $loanTotal : max(0, $loanTotal - $paidInstallments));
                                    @endphp
                                    <tr>
                                        <td class="fw-bold font-monospace text-primary">#{{ $loan->loan_number ?? $loan->id }}</td>
                                        <td class="font-monospace">{{ $loan->loan_date ? \Carbon\Carbon::parse($loan->loan_date)->format('Y-m-d') : '---' }}</td>
                                        <td class="font-monospace">{{ number_format($loanPrincipal, 2) }} ج.م</td>
                                        <td class="font-monospace fw-bold">{{ number_format($loanTotal, 2) }} ج.م</td>
                                        <td class="font-monospace text-success fw-bold">{{ number_format($paidInstallments, 2) }} ج.م</td>
                                        <td class="font-monospace text-danger fw-bold">
                                            {{ number_format($remainingLoan, 2) }} ج.م
                                            @if($isPending)
                                                <div class="x-small text-muted fw-normal">(قيد الاعتماد)</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($isPending)
                                                <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i> بانتظار الاعتماد</span>
                                            @elseif($loan->status === 'rejected')
                                                <span class="badge bg-danger">مرفوض</span>
                                            @elseif($loan->status === 'settled')
                                                <span class="badge bg-info text-dark">تمت التسوية مع الميزة</span>
                                            @elseif($isCompletedOrPaid)
                                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> مسدد بالكامل</span>
                                            @elseif($loan->status === 'approved' || $loan->status === 'active')
                                                <span class="badge bg-primary">سارٍ بالأقساط</span>
                                            @else
                                                <span class="badge bg-secondary">{{ $loan->status }}</span>
                                            @endif
                                        </td>
                                        <td class="d-print-none text-nowrap">
                                            <a href="{{ route('loans.installments_report', $loan->id) }}" class="btn btn-sm btn-outline-info py-0 px-2 fw-bold me-1" title="عرض جدول الأقساط والسداد">
                                                <i class="fas fa-list-ol me-1"></i> الأقساط
                                            </a>
                                            <a href="{{ route('loans.show', $loan->id) }}" class="btn btn-sm btn-outline-secondary py-0 px-2 fw-bold" title="عرض ملف القرض والمرفقات">
                                                <i class="fas fa-eye me-1"></i> الملف
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-muted py-3">لا توجد قروض أو سلفيات مسجلة لهذا العضو.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

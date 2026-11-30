<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مذكرة تسوية البنك - {{ $bank->name }} - {{ $statement->statement_number }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        body { font-family: 'Tahoma', 'Segoe UI', sans-serif; background-color: #f4f6f9; color: #212529; }
        .report-card { background: #fff; max-width: 1000px; margin: 25px auto; padding: 35px; border-radius: 8px; box-shadow: 0 0 20px rgba(0,0,0,0.06); }
        .table th { background-color: #f1f3f5 !important; font-weight: 700; font-size: 0.88rem; }
        .table td { font-size: 0.88rem; vertical-align: middle; }
        .section-title { background-color: #212529; color: #fff; padding: 6px 12px; font-size: 0.95rem; font-weight: bold; border-radius: 4px; }
        .total-box { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 12px; }
        
        @media print {
            body { background: #fff !important; }
            .report-card { box-shadow: none !important; margin: 0 !important; width: 100% !important; max-width: 100% !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .section-title { background-color: #333 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .table th { background-color: #eee !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="container py-3">
    <div class="report-card">
        
        <!-- أزرار التحكم -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print border-bottom pb-3">
            <a href="{{ route('bank_reconciliations.workspace', $statement->id) }}" class="btn btn-secondary px-4 fw-bold">
                ← العودة لمساحة العمل
            </a>
            <button onclick="window.print()" class="btn btn-primary px-4 fw-bold shadow-sm">
                <i class="fas fa-print me-1"></i> طباعة مذكرة التسوية
            </button>
        </div>

        <!-- ترويسة التقرير الرسمية -->
        <div class="text-center mb-4 border-bottom pb-3">
            <h3 class="fw-bold mb-1">مذكرة تسوية الحساب البنكي (Bank Reconciliation Statement)</h3>
            <h5 class="text-muted mb-2">نظام إدارة الصندوق المالي - سند 4</h5>
            <div class="d-flex justify-content-center gap-3 font-monospace small">
                <span><strong>البنك:</strong> {{ $bank->name }} (حساب: {{ $bank->account_number ?? '---' }})</span>
                <span>|</span>
                <span><strong>رقم الكشف:</strong> {{ $statement->statement_number }}</span>
                <span>|</span>
                <span><strong>تاريخ التسوية:</strong> {{ \Carbon\Carbon::parse($statement->end_date)->format('Y-m-d') }}</span>
            </div>
        </div>

        <!-- 1. الشق الأول: تسوية رصيد البنك بموجب الكشف -->
        <div class="mb-4">
            <div class="section-title mb-2">
                <i class="fas fa-university me-1"></i> أولاً: تسوية رصيد البنك بموجب كشف الحساب الفعلي
            </div>
            
            <table class="table table-bordered mb-2">
                <tbody>
                    <tr class="table-light">
                        <td class="fw-bold" style="width: 75%;">رصيد البنك بموجب كشف الحساب في ({{ \Carbon\Carbon::parse($statement->end_date)->format('Y-m-d') }}):</td>
                        <td class="fw-bold text-end fs-6 text-dark" style="width: 25%;">{{ number_format($statement->closing_balance, 2) }} ج.م</td>
                    </tr>

                    <!-- يضاف: إيداعات بالطريق -->
                    <tr>
                        <td colspan="2" class="bg-light fw-bold text-success py-1">
                            (+) يضاف: إيداعات بالدفاتر لم تظهر بكشف الحساب (إيداعات بالطريق / Deposits in Transit)
                        </td>
                    </tr>
                    @forelse($depositsInTransit as $dit)
                    <tr>
                        <td class="ps-4">
                            قيد #{{ $dit->journal_entry_id }} بتاريخ {{ $dit->journalEntry->date }} - {{ $dit->description ?? ($dit->memo ?? $dit->journalEntry->description) }}
                        </td>
                        <td class="text-end text-success font-monospace">+ {{ number_format($dit->debit, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td class="ps-4 text-muted fst-italic">لا توجد إيداعات بالطريق معلقة</td>
                        <td class="text-end text-muted">0.00</td>
                    </tr>
                    @endforelse

                    <!-- يخصم: شيكات لم تصرف -->
                    <tr>
                        <td colspan="2" class="bg-light fw-bold text-danger py-1">
                            (-) يخصم: شيكات صادرة ومسجلة بالدفاتر لم تصرف بعد (Outstanding Checks)
                        </td>
                    </tr>
                    @forelse($outstandingChecks as $oc)
                    <tr>
                        <td class="ps-4">
                            قيد #{{ $oc->journal_entry_id }} بتاريخ {{ $oc->journalEntry->date }} - {{ $oc->description ?? ($oc->memo ?? $oc->journalEntry->description) }}
                        </td>
                        <td class="text-end text-danger font-monospace">- {{ number_format($oc->credit, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td class="ps-4 text-muted fst-italic">لا توجد شيكات معلقة لم تُصرف</td>
                        <td class="text-end text-muted">0.00</td>
                    </tr>
                    @endforelse

                    <!-- الرصيد البنكي المعدل -->
                    <tr class="table-primary fw-bold">
                        <td class="fs-6">(=) الرصيد البنكي المعدل (Adjusted Bank Balance):</td>
                        <td class="text-end fs-6 text-primary">{{ number_format($adjustedBankBalance, 2) }} ج.م</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 2. الشق الثاني: تسوية رصيد البنك بموجب الدفاتر المحاسبية -->
        <div class="mb-4">
            <div class="section-title mb-2">
                <i class="fas fa-book me-1"></i> ثانياً: تسوية رصيد البنك بموجب الدفاتر المحاسبية (الأستاذ العام)
            </div>

            <table class="table table-bordered mb-2">
                <tbody>
                    <tr class="table-light">
                        <td class="fw-bold" style="width: 75%;">رصيد حساب البنك الدفتري في ({{ \Carbon\Carbon::parse($statement->end_date)->format('Y-m-d') }}):</td>
                        <td class="fw-bold text-end fs-6 text-dark" style="width: 25%;">{{ number_format($bookBalanceAtEnd, 2) }} ج.م</td>
                    </tr>

                    <!-- يضاف: إيرادات بالكشف لم تقيد -->
                    <tr>
                        <td colspan="2" class="bg-light fw-bold text-success py-1">
                            (+) يضاف: عوائد وفوائد دائنة بكشف البنك لم تُسجل بالدفاتر بعد
                        </td>
                    </tr>
                    @forelse($unreconciledBankDeposits as $ubd)
                    <tr>
                        <td class="ps-4">
                            حركة كشف بتاريخ {{ $ubd->transaction_date }} - {{ $ubd->description }} (مرجع: {{ $ubd->reference_number ?? '---' }})
                        </td>
                        <td class="text-end text-success font-monospace">+ {{ number_format($ubd->deposit, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td class="ps-4 text-muted fst-italic">لا توجد إيرادات بنكية معلقة</td>
                        <td class="text-end text-muted">0.00</td>
                    </tr>
                    @endforelse

                    <!-- يخصم: مصاريف وعمولات بالكشف لم تقيد -->
                    <tr>
                        <td colspan="2" class="bg-light fw-bold text-danger py-1">
                            (-) يخصم: مصاريف وعمولات بنكية مخصومة بالكشف لم تُسجل بالدفاتر بعد
                        </td>
                    </tr>
                    @forelse($unreconciledBankWithdrawals as $ubw)
                    <tr>
                        <td class="ps-4">
                            حركة كشف بتاريخ {{ $ubw->transaction_date }} - {{ $ubw->description }} (مرجع: {{ $ubw->reference_number ?? '---' }})
                        </td>
                        <td class="text-end text-danger font-monospace">- {{ number_format($ubw->withdrawal, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td class="ps-4 text-muted fst-italic">لا توجد مصاريف أو عمولات بنكية معلقة</td>
                        <td class="text-end text-muted">0.00</td>
                    </tr>
                    @endforelse

                    <!-- الرصيد الدفتري المعدل -->
                    <tr class="table-success fw-bold">
                        <td class="fs-6">(=) الرصيد الدفتري المعدل (Adjusted Book Balance):</td>
                        <td class="text-end fs-6 text-success">{{ number_format($adjustedBookBalance, 2) }} ج.م</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 3. نتيجة المطابقة والفارق النهائي -->
        <div class="total-box text-center mb-5 {{ $reconciliationDifference == 0 ? 'bg-light border-success' : 'bg-light border-danger' }}">
            <div class="row align-items-center">
                <div class="col-md-4">
                    <small class="text-muted fw-bold d-block">الرصيد البنكي المعدل</small>
                    <span class="fs-5 fw-bold text-primary">{{ number_format($adjustedBankBalance, 2) }} ج.م</span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted fw-bold d-block">الرصيد الدفتري المعدل</small>
                    <span class="fs-5 fw-bold text-success">{{ number_format($adjustedBookBalance, 2) }} ج.م</span>
                </div>
                <div class="col-md-4">
                    <small class="text-muted fw-bold d-block">فارق التسوية (التباين)</small>
                    @if($reconciliationDifference == 0)
                        <span class="fs-5 fw-bold text-success"><i class="fas fa-check-circle me-1"></i> 0.00 (متطابق تماماً)</span>
                    @else
                        <span class="fs-5 fw-bold text-danger"><i class="fas fa-exclamation-triangle me-1"></i> {{ number_format($reconciliationDifference, 2) }} ج.م</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- التوقيعات والاعتمادات الرسمية -->
        @include('partials.print_signatures')

    </div>
</div>

<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
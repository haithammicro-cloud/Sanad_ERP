@extends('layouts.app')

@section('content')
<div class="container my-5">
    <div class="card shadow" id="printableArea">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-0 text-center">
            <h1 class="fw-bold text-success">مخالصة قرض مالي</h1>
            <p class="text-muted mb-0">سند سداد معجل (خلو طرف)</p>
        </div>
        
        <div class="card-body p-5">
            <div class="row mb-4">
                <div class="col-sm-6">
                    <h5 class="fw-bold text-dark">بيانات العضو:</h5>
                    <p class="mb-1"><strong>الاسم:</strong> {{ $settlement->member->name }}</p>
                    <p class="mb-1"><strong>رقم الموظف:</strong> {{ $settlement->member->employee_id }}</p>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <h5 class="fw-bold text-dark">بيانات المخالصة:</h5>
                    <p class="mb-1"><strong>رقم المخالصة:</strong> <span class="text-danger fw-bold">{{ $settlement->clearance_number ?? $settlement->id }}</span></p>
                    <p class="mb-1"><strong>تاريخ السداد:</strong> {{ \Carbon\Carbon::parse($settlement->settlement_date)->format('Y-m-d') }}</p>
                    <p class="mb-1"><strong>طريقة الدفع:</strong> {{ payment_method_label($settlement->payment_method) }}</p>
                </div>
            </div>

            <div class="table-responsive-sm mb-4">
                <table class="table table-bordered text-center align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60%;">بيان عناصر التسوية والمخالصة</th>
                            <th style="width: 40%;">القيمة والبيان المستنتج</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalMonths = $settlement->total_remaining_months ?? ($settlement->snapshot['amounts']['total_remaining_months'] ?? null);
                            $exemptMonths = $settlement->exempt_months ?? ($settlement->snapshot['amounts']['exempt_months'] ?? null);
                            $paidMonths = $settlement->interest_paid_months ?? ($settlement->snapshot['amounts']['interest_paid_months'] ?? null);
                            $waivedInterest = $settlement->waived_interest ?? ($settlement->snapshot['amounts']['waived_interest'] ?? 0);
                        @endphp
                        @if($totalMonths !== null)
                        <tr class="table-light">
                            <td class="text-start">إجمالي الأقساط المتبقية عند التسوية</td>
                            <td class="fw-bold font-monospace">{{ $totalMonths }} شهراً</td>
                        </tr>
                        <tr>
                            <td class="text-start text-success">عدد أشهر الإعفاء المعتمدة من الفوائد</td>
                            <td class="fw-bold font-monospace text-success">{{ $exemptMonths ?? 0 }} شهراً (معفاة)</td>
                        </tr>
                        <tr>
                            <td class="text-start text-primary">عدد الأشهر المسددة عنها الفائدة (المستنتجة)</td>
                            <td class="fw-bold font-monospace text-primary">{{ $paidMonths ?? 0 }} شهراً (محصلة)</td>
                        </tr>
                        @if($waivedInterest > 0)
                        <tr>
                            <td class="text-start text-success">قيمة الفوائد المستقبلية المعفاة (المسقطة)</td>
                            <td class="fw-bold font-monospace text-success">- {{ number_format($waivedInterest, 2) }} ج.م</td>
                        </tr>
                        @endif
                        @endif
                        <tr>
                            <td class="text-start">أصل القرض المتبقي المسدد</td>
                            <td class="fw-bold fs-5 font-monospace">{{ number_format($settlement->paid_principal, 2) }} ج.م</td>
                        </tr>
                        <tr>
                            <td class="text-start">الفوائد المحصلة المستحقة</td>
                            <td class="fw-bold fs-5 font-monospace">{{ number_format($settlement->paid_interest, 2) }} ج.م</td>
                        </tr>
                        <tr>
                            <td class="text-start">غرامات التأخير المحصلة</td>
                            <td class="fw-bold fs-5 font-monospace">{{ number_format($settlement->paid_penalties, 2) }} ج.م</td>
                        </tr>
                        <tr class="table-success text-dark">
                            <td class="text-start fw-bold fs-4">الإجمالي المدفوع بسند القبض</td>
                            <td class="fw-bold fs-4 font-monospace text-success">{{ number_format($settlement->total_paid_amount, 2) }} ج.م</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="alert alert-light border text-center fw-bold py-2 shadow-xs mb-3">
                <i class="fas fa-file-invoice text-success me-1"></i> المبلغ بالحروف العربية:
                <span class="text-primary fs-5">{{ \App\Services\TafqeetService::inWords($settlement->total_paid_amount) }}</span>
            </div>
            
            <div class="mt-4 text-center">
                <p class="text-muted fw-bold">تشهد إدارة الصندوق بأن العضو المذكور أعلاه قد قام بسداد كافة المستحقات الخاصة بهذا القرض، ويعتبر هذا إخلاء طرف تام يخص هذه المديونية.</p>
            </div>

            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_LOANS])
        </div>
        
        <div class="card-footer bg-white text-center py-3">
            <button onclick="window.print()" class="btn btn-primary px-5">🖨️ طباعة المخالصة</button>
            <a href="{{ route('loans.index') }}" class="btn btn-secondary">العودة لسجل القروض</a>
        </div>
    </div>
</div>

<style>
    @media print {
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body * { visibility: hidden; }
        #printableArea, #printableArea * { visibility: visible; }
        #printableArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            overflow: visible !important;
            box-shadow: none !important;
        }
        #printableArea .table-responsive { overflow: visible !important; }
        #printableArea .badge { white-space: normal !important; }
        #printableArea tr, #printableArea .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
        .btn, .card-footer, .d-print-none { display: none !important; }
    }
</style>
@endsection
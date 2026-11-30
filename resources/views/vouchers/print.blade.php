<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $voucher->type == 'receipt' ? 'سند قبض' : 'سند صرف' }} - {{ $voucher->voucher_number }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body {
            font-family: 'Amiri', 'Tajawal', serif;
            background-color: #f8fafc;
            color: #111827;
            padding: 30px;
            font-size: 14pt;
        }
        .voucher-container {
            max-width: 850px;
            margin: 0 auto;
            background: #fff;
            padding: 35px 45px;
            border: 2px solid #000;
        }
        .official-header {
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .bismillah {
            font-size: 15pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 10px;
        }
        .signature-table td {
            padding: 20px 10px 5px;
            text-align: center;
            vertical-align: top;
            font-size: 12pt;
        }
        @media print {
            *, *::before, *::after { box-sizing: border-box !important; }
            html, body { background: #fff !important; padding: 0 !important; margin: 0 !important; font-size: 12pt !important; width: 100% !important; overflow: visible !important; }
            .voucher-container { border: 2px solid #000 !important; padding: 14px 18px !important; width: 100% !important; max-width: 100% !important; margin: 0 !important; }
            .table-responsive { overflow: visible !important; }
            tr, .official-header, .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
            .no-print, .d-print-none { display: none !important; }
            @page { size: A4 portrait; margin: 10mm; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
            🖨️ طباعة السند الرسمي (A4)
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4 ms-2">
            إغلاق
        </button>
    </div>

    <div class="voucher-container">
        <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

        <div class="official-header">
            <div class="row align-items-center">
                <div class="col-7">
                    <div class="fw-bold fs-6">جمهورية مصر العربية</div>
                    <div class="fw-bold fs-5">صندوق التأمين الخاص للعاملين</div>
                    <div class="small text-muted">إدارة الشؤون المالية والخزينة</div>
                </div>
                <div class="col-5 text-start">
                    <div class="border p-2 text-center bg-light">
                        <div class="fw-bold fs-6 {{ $voucher->type == 'receipt' ? 'text-success' : 'text-danger' }}">
                            {{ $voucher->type == 'receipt' ? 'سند قبض / إيصال توريد نقدية' : 'سند صرف / أمر دفع مالي' }}
                        </div>
                        <div class="small font-monospace">رقم السند: <strong>{{ $voucher->voucher_number }}</strong></div>
                        <div class="small text-muted">التاريخ: {{ ($voucher->voucher_date ?? $voucher->date)?->format('Y/m/d') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 my-2">
            <div class="col-8">
                <span class="text-muted fw-bold">{{ $voucher->type == 'receipt' ? 'وصلنا من السيد / الجهة:' : 'يصرف للسيد / الجهة المستفيدة:' }}</span>
                <span class="fs-6 fw-bold border-bottom pb-1 d-inline-block w-75">{{ $voucher->beneficiary_name ?? $voucher->member?->name ?? 'غير محدد' }}</span>
            </div>
            <div class="col-4 text-start">
                <span class="text-muted fw-bold">طريقة الدفع:</span>
                <span class="fw-bold">
                    {{ $voucher->payment_method ? payment_method_label($voucher->payment_method) : 'نقداً' }}
                </span>
            </div>

            <div class="col-12 mt-3">
                <div class="p-3 border bg-light text-center">
                    <span class="text-muted fw-bold">مبلغ وقدره:</span>
                    <span class="fs-4 fw-bold mx-2 {{ $voucher->type == 'receipt' ? 'text-success' : 'text-danger' }} font-monospace">
                        {{ number_format($voucher->amount, 2) }} ج.م
                    </span>
                    <span class="text-muted">(فقط {{ number_format($voucher->amount, 2) }} جنيهاً مصرياً لا غير)</span>
                </div>
            </div>

            <div class="col-12 mt-2">
                <span class="text-muted fw-bold">وذلك قيمة وعن:</span>
                <p class="border-bottom pb-2 fw-semibold">{{ $voucher->notes ?? 'تسوية حسابات دورية.' }}</p>
            </div>
        </div>

        <!-- بنود السند التفصيلية إن وجدت -->
        @if($voucher->items && $voucher->items->count() > 0)
        <div class="mt-3">
            <div class="small fw-bold text-muted mb-1">تفصيل وتوزيع بنود السند:</div>
            <table class="table table-bordered table-sm text-center align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 35px;">#</th>
                        <th>التصنيف</th>
                        <th class="text-start">البيان التفصيلي للبند</th>
                        <th>الحساب المحاسبي</th>
                        <th class="text-end" style="width: 130px;">المبلغ (ج.م)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($voucher->items as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                @switch($item->category)
                                    @case('subscription') اشتراك شهري @break
                                    @case('loan_installment') قسط قرض @break
                                    @case('loan_interest') عائد قرض @break
                                    @case('membership_fee') رسم عضوية @break
                                    @case('admin_expense') مصروف إداري @break
                                    @default بند عام
                                @endswitch
                            </td>
                            <td class="text-start">{{ $item->description }}</td>
                            <td class="small">{{ $item->account ? ($item->account->code . ' - ' . $item->account->name) : 'تلقائي' }}</td>
                            <td class="text-end font-monospace fw-bold">{{ number_format($item->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th colspan="4" class="text-end">الإجمالي:</th>
                        <th class="text-end font-monospace fw-bold">{{ number_format($voucher->amount, 2) }} ج.م</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        @endif

        <!-- توقيعات الاعتماد الرسمية المعتمدة (مرتبطة بقسم السندات والشيكات + توقيع الطرف الآخر) -->
        <div class="mt-3 pt-2" style="page-break-inside: avoid; break-inside: avoid;">
            @include('partials.print_signatures', [
                'department' => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS,
                'extraSigners' => [
                    [
                        'role' => $voucher->type == 'receipt' ? 'المودع / العضو' : 'المستلم / المستفيد',
                        'name' => $voucher->beneficiary_name ?? $voucher->member?->name ?? '',
                        'line' => 'التوقيع',
                    ],
                ],
            ])

            <div class="text-center mt-3 pt-2 border-top small text-muted">
                {{ fund_name() ?: 'صندوق التأمين الخاص للعاملين' }} — إيصال مالي معتمد مستخرج من المنظومة الإلكترونية بتاريخ {{ date('Y/m/d H:i') }}
            </div>
        </div>
    </div>

</body>
</html>

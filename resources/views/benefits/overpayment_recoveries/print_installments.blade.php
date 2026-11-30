<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>محضر اتفاق وجدولة سداد مديونية - {{ $overpaymentRecovery->recovery_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 12mm 15mm;
        }
        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            background: #fff;
            color: #000;
            font-size: 11.5px;
            line-height: 1.5;
        }
        .table-bordered th, .table-bordered td {
            border: 1px solid #333 !important;
            padding: 4px 6px;
        }
        .signatures-row {
            margin-top: 25px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sig-box {
            text-align: center;
        }
        .sig-line {
            height: 38px;
        }
        @media print {
            * { box-sizing: border-box; }
            .no-print {
                display: none !important;
            }
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .container-fluid {
                max-width: 100% !important;
                width: 100% !important;
                overflow: visible !important;
            }
            .table-responsive { overflow: visible !important; }
            .badge { white-space: normal !important; }
            tr, .signatures-row, .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    <!-- شريط الأزرار للتحكم (مخفي أثناء الطباعة) -->
    <div class="no-print d-flex justify-content-between align-items-center bg-light p-2 mb-3 border rounded">
        <div>
            <span class="fw-bold text-dark">محضر اتفاق وإقرار جدولة سداد مديونية ميزة تأمينية</span>
            <span class="badge bg-success ms-2 font-monospace">{{ $overpaymentRecovery->recovery_number }}</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print();" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة المحضر (Ctrl+P)
            </button>
            <a href="{{ route('benefits.overpayment_recoveries.show', $overpaymentRecovery->id) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                إغلاق وعودة للملف
            </a>
        </div>
    </div>

    <!-- الترويسة الرسمية للصندوق -->
    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
        <div>
            <h6 class="fw-bold mb-0">الهيئة العامة للطرق والكباري</h6>
            <h5 class="fw-bold text-primary mb-0">صندوق التأمين الخاص للعاملين</h5>
            <small class="text-muted">المشهر بقرار وزير الاقتصاد رقم 548 لسنة 1994</small>
        </div>
        <div class="text-center">
            <h5 class="fw-bold mb-0 border-bottom border-dark pb-1">محضر اتفاق وإقرار جدولة سداد مديونية</h5>
            <small class="text-muted">ميزة تأمينية منصرفة بالزيادة دون وجه حق</small>
        </div>
        <div class="text-start font-monospace small">
            <div><strong>رقم الاتفاق:</strong> {{ $overpaymentRecovery->recovery_number }}</div>
            <div><strong>التاريخ:</strong> {{ date('Y/m/d') }}</div>
        </div>
    </div>

    <!-- تمهيد الاتفاق وأطرافه -->
    <div class="mb-2 p-2 border bg-light" style="font-size: 11px;">
        <p class="mb-1">
            <strong>إنه في يوم:</strong> {{ now()->locale('ar')->dayName }} الموافق <strong>{{ date('Y/m/d') }}</strong>، تم الاتفاق بالتراضي بين كل من:
        </p>
        <p class="mb-1">
            <strong>أولاً:</strong> صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري، ومقره الرئيسي بمبنى الهيئة بمدينة نصر - القاهرة. <span class="fw-bold text-primary">(طرف أول دائن)</span>
        </p>
        <p class="mb-0">
            <strong>ثانياً:</strong> السيد الزميل / <strong>{{ $overpaymentRecovery->member->name }}</strong>، بطاقة رقم قومي: <span class="font-monospace fw-bold">{{ $overpaymentRecovery->member->national_id }}</span>، كود الموظف: <span class="font-monospace">{{ $overpaymentRecovery->member->employee_id ?? $overpaymentRecovery->member->code ?? '---' }}</span>، والمقيم في: {{ $overpaymentRecovery->member->address ?: 'المبين بسجل الهيئة' }}. <span class="fw-bold text-danger">(طرف ثانٍ مدين ومقر)</span>
        </p>
    </div>

    <!-- البنود والشروط -->
    <div class="mb-2 text-justify" style="font-size: 11px;">
        <p class="mb-1 fw-bold text-decoration-underline">التمهيد والبنود الحاكمة:</p>
        <p class="mb-1">
            <strong>البند الأول (الإقرار بالمديونية):</strong> يقر الطرف الثاني بكامل أهليته المعتبرة قانوناً وبما لا يحتمل الشك أو الرجوع، بانشغال ذمته المالية لصالح الطرف الأول بمبلغ وقدره 
            <strong class="text-danger font-monospace">({{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م)</strong> 
            ناتج عن صرف ميزة تأمينية بالزيادة عن المستحق اللائحي وقت انتهاء خدمته، والتزم بسداده بالكامل.
        </p>
        <p class="mb-1">
            <strong>البند الثاني (الجدولة الزمنية):</strong> اتفق الطرفان على جدولة سداد المبلغ المذكور على عدد 
            <strong class="font-monospace">{{ $overpaymentRecovery->installments->count() }}</strong> قسطاً شهرياً متتالياً، وفقاً للجدول الزمني المحدد تالياً:
        </p>
    </div>

    <!-- جدول الأقساط الزمنية -->
    <div class="mb-2">
        <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 11px;">
            <thead class="table-light">
                <tr>
                    <th style="width: 10%;">رقم القسط</th>
                    <th style="width: 20%;">تاريخ الاستحقاق</th>
                    <th style="width: 20%;">قيمة القسط (ج.م)</th>
                    <th style="width: 25%;">حالة السداد</th>
                    <th style="width: 25%;">توقيع / إيصال الاستلام</th>
                </tr>
            </thead>
            <tbody>
                @forelse($overpaymentRecovery->installments as $inst)
                    <tr class="{{ $inst->status === 'paid' ? 'table-success' : '' }}">
                        <td class="font-monospace fw-bold">{{ $inst->installment_number }}</td>
                        <td class="font-monospace">{{ $inst->due_date ? $inst->due_date->format('Y/m/d') : '---' }}</td>
                        <td class="font-monospace fw-bold {{ $inst->status === 'paid' ? 'text-success' : 'text-danger' }}">
                            {{ number_format($inst->amount, 2) }}
                        </td>
                        <td>
                            @if($inst->status === 'paid')
                                <span class="badge bg-success">تم السداد (إشعار: {{ $inst->bank_receipt_number }})</span>
                            @else
                                <span class="badge bg-warning text-dark">مستحق السداد</span>
                            @endif
                        </td>
                        <td>
                            @if($inst->voucher)
                                <span class="font-monospace small">سند #{{ $inst->voucher->voucher_number }}</span>
                            @else
                                <span>............................</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-2 text-muted">
                            لا توجد أقساط تفصيلية مسجلة؛ يتم السداد دفعة واحدة أو وفق إيصالات التحصيل المعتمدة.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="2" class="text-end">الإجمالي الكلي للأقساط:</td>
                    <td class="font-monospace text-danger">{{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م</td>
                    <td colspan="2" class="text-muted small">مطابق للمديونية بالكامل</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- بنود السقوط والحلول والاختصاص القضائي -->
    <div class="mb-2 text-justify" style="font-size: 11px;">
        <p class="mb-1">
            <strong>البند الثالث (شرط سقوط الأجل والحلول الفوري):</strong> اتفق الطرفان على أنه في حالة تخلف الطرف الثاني عن سداد أي قسط في ميعاد استحقاقه المحدد بالجدول أعلاه، يسقط أجل باقي الأقساط وتعتبر جميع الأقساط المتبقية حالة الأداء فوراً دون حاجة إلى إنذار أو إعذار أو حكم قضائي، ويحق للطرف الأول اتخاذ كافة الإجراءات القضائية والتنفيذية والحجز على أموال ومستحقات الطرف الثاني لاستيفاء كامل المتبقي من المديونية.
        </p>
        <p class="mb-1">
            <strong>البند الرابع (طرق السداد):</strong> يتم السداد بحسابات الصندوق الرسمية بالبنوك المعتمدة (البنك الأهلي المصري - العربي الأفريقي - QNB) أو بخزينة الصندوق بموجب سند قبض رسمي، وتعتبر الإيصالات الصادرة هي وحدها المبرئة لذمة الطرف الثاني.
        </p>
        <p class="mb-0">
            <strong>البند الخامس:</strong> حُرر هذا المحضر من نسختين أصليتين، تسلم الطرف الأول نسخة، وتسلم الطرف الثاني نسخة للعمل بموجبها والتزام أحكامها.
        </p>
    </div>

    <!-- التوقيعات الرسمية -->
    <div class="signatures-row pt-2 border-top">
        <div class="row align-items-end">
            <!-- الطرف الثاني (العضو) -->
            <div class="col-4 border-end text-center">
                <div class="p-2 border rounded bg-light">
                    <strong class="d-block small mb-1 text-danger">الطرف الثاني (العضو المدين والمقر بما فيه)</strong>
                    <div class="text-end small">
                        <div>الاسم: <strong>{{ $overpaymentRecovery->member->name }}</strong></div>
                        <div>الرقم القومي: <span class="font-monospace">{{ $overpaymentRecovery->member->national_id }}</span></div>
                        <div class="my-2">التوقيع: .......................................</div>
                        <div>البصمة: [ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ]</div>
                    </div>
                </div>
            </div>

            <!-- الطرف الأول (الصندوق) -->
            <div class="col-8">
                <strong class="d-block small text-center text-primary mb-2">عن الطرف الأول (صندوق التأمين الخاص للعاملين بالطرق والكباري)</strong>
                <div class="row text-center">
                    @forelse($signatures as $sig)
                        <div class="col">
                            <strong class="d-block small">{{ $sig->role }}</strong>
                            <div class="sig-line"></div>
                            <div class="border-top pt-1 small">
                                <strong>{{ $sig->title }}/ {{ $sig->name }}</strong>
                            </div>
                        </div>
                    @empty
                        <div class="col">
                            <strong class="d-block small">المراجع المالي</strong>
                            <div class="sig-line"></div>
                            <div class="border-top pt-1 small">محاسب / ولاء مصطفى</div>
                        </div>
                        <div class="col">
                            <strong class="d-block small">مدير الصندوق</strong>
                            <div class="sig-line"></div>
                            <div class="border-top pt-1 small">الأستاذة / نادية محمد</div>
                        </div>
                        <div class="col">
                            <strong class="d-block small">رئيس مجلس الإدارة</strong>
                            <div class="sig-line"></div>
                            <div class="border-top pt-1 small">مهندس / محمد جلال العدلي</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>

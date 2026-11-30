<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنذار ومطالبة رسمية بالسداد - {{ $overpaymentRecovery->recovery_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm 15mm 18mm;
        }
        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            background: #fff;
            color: #000;
            font-size: 12px;
            line-height: 1.6;
        }
        .table-bordered th, .table-bordered td {
            border: 1px solid #333 !important;
            padding: 5px 8px;
        }
        .bank-card {
            border: 1px dashed #333;
            background-color: #f8f9fa;
            padding: 8px 12px;
            margin-bottom: 8px;
        }
        .signatures-row {
            margin-top: 30px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sig-line {
            height: 45px;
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
            <span class="fw-bold text-dark">خطاب إنذار ومطالبة رسمية برد مبالغ منصرفة دون وجه حق</span>
            <span class="badge bg-danger ms-2 font-monospace">{{ $overpaymentRecovery->recovery_number }}</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print();" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة الخطاب (Ctrl+P)
            </button>
            <a href="{{ route('benefits.overpayment_recoveries.show', $overpaymentRecovery->id) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                إغلاق وعودة للملف
            </a>
        </div>
    </div>

    <!-- الترويسة الرسمية للصندوق -->
    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0">الهيئة العامة للطرق والكباري</h6>
            <h5 class="fw-bold text-primary mb-0">صندوق التأمين الخاص للعاملين</h5>
            <small class="text-muted">المشهر بقرار وزير الاقتصاد رقم 548 لسنة 1994</small>
        </div>
        <div class="text-start font-monospace small">
            <div><strong>رقم الإخطار:</strong> {{ $overpaymentRecovery->recovery_number }}</div>
            <div><strong>تاريخ الإرسال:</strong> {{ $overpaymentRecovery->formal_notice_date ? $overpaymentRecovery->formal_notice_date->format('Y/m/d') : date('Y/m/d') }}</div>
            <div><strong>مهلة السداد حتى:</strong> <span class="text-danger fw-bold">{{ $overpaymentRecovery->due_date ? $overpaymentRecovery->due_date->format('Y/m/d') : \Carbon\Carbon::now()->addDays(15)->format('Y/m/d') }}</span></div>
        </div>
    </div>

    <!-- المخاطب -->
    <div class="mb-3 p-2 border bg-light">
        <div class="row g-1">
            <div class="col-8">
                <strong>السيد الزميل / </strong> <span class="fs-6 fw-bold text-primary">{{ $overpaymentRecovery->member->name }}</span>
            </div>
            <div class="col-4 text-start font-monospace">
                <strong>الرقم القومي: </strong> {{ $overpaymentRecovery->member->national_id }}
            </div>
            <div class="col-12 mt-1">
                <strong>العنوان المسجل: </strong> {{ $overpaymentRecovery->member->address ?: 'المسجل بملف الخدمة بالهيئة العامة للطرق والكباري' }}
                @if($overpaymentRecovery->member->phone || $overpaymentRecovery->member->mobile)
                    | <strong>الهاتف: </strong> <span class="font-monospace">{{ $overpaymentRecovery->member->phone ?? $overpaymentRecovery->member->mobile }}</span>
                @endif
            </div>
        </div>
    </div>

    <!-- الموضوع -->
    <div class="text-center mb-3">
        <h5 class="fw-bold text-danger text-decoration-underline mb-1">
            الموضوع: إنذار ومطالبة رسمية برد مبالغ منصرفة دون وجه حق (مديونية ميزة تأمينية)
        </h5>
        <span class="small text-muted">استناداً لأحكام القانون المدني ولائحة النظام الأساسي للصندوق الصادرة بالقرار 548 لسنة 1994</span>
    </div>

    <!-- متن الخطاب القانوني -->
    <div class="mb-3 text-justify">
        <p class="mb-2">
            تحية طيبة وبعد،،،
        </p>
        <p class="mb-2">
            يرجى الإحاطة بأنه في إطار المراجعة الدورية وأعمال التدقيق المالي ومطابقة مستحقات المزايا التأمينية المنصرفة للأعضاء الخارجين من الخدمة، تبين وجود خطأ حسابي في صرف الميزة التأمينية الخاصة بسيادتكم بتاريخ <strong>{{ $overpaymentRecovery->settlement_date ? $overpaymentRecovery->settlement_date->format('Y/m/d') : '---' }}</strong> بموجب الشيك البنكي رقم <strong>({{ $overpaymentRecovery->original_check_number ?: '---' }})</strong>، حيث ترتب على ذلك صرف مبالغ مالية بالزيادة عن المستحق اللائحي القانوني، وبيانها كالتالي:
        </p>
    </div>

    <!-- جدول بيان المديونية -->
    <div class="mb-3">
        <table class="table table-bordered table-sm text-center align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 25%;">المستحق اللائحي الفعلي</th>
                    <th style="width: 25%;">المبلغ المنصرف لسيادتكم</th>
                    <th style="width: 25%;" class="table-danger">مبلغ الزيادة الواجب رده</th>
                    <th style="width: 25%;">سبب الزيادة</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-monospace fs-6 fw-bold text-primary">{{ number_format($overpaymentRecovery->theoretical_entitlement, 2) }} ج.م</td>
                    <td class="font-monospace fs-6 fw-bold text-dark">{{ number_format($overpaymentRecovery->actual_disbursed_amount, 2) }} ج.م</td>
                    <td class="font-monospace fs-6 fw-bold text-danger table-danger">{{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م</td>
                    <td class="small">{{ $overpaymentRecovery->reason }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- التنبيه القانوني وتعليمات السداد -->
    <div class="mb-3">
        <p class="mb-2">
            وحيث إن هذه المبالغ تُعد أموالاً عامة تأمينية تم صرفها دون وجه حق، وعملاً بأحكام المادة (181) وما بعدها من القانون المدني المصري التي تنص على أن: 
            <em>«كل من تسلم على سبيل الوفاء ما ليس مستحقاً له وجب عليه رده»</em>، 
            فإن الصندوق ينبه على سيادتكم بضرورة <strong>سداد المبلغ المذكور وقدره ({{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م)</strong> 
            خلال مهلة أقصاها <strong>(15 يوماً)</strong> من تاريخ استلام هذا الخطاب، وذلك بإحدى الطرق المعتمدة التالية:
        </p>
    </div>

    <!-- بيانات الحسابات البنكية الرسمية والـ IBAN لعدم الرجوع لأي مستند خارجي -->
    <div class="mb-3">
        <div class="fw-bold mb-1 text-dark">
            <i class="fas fa-university text-primary me-1"></i>الحسابات البنكية الرسمية المعتمدة للإيداع باسم (صندوق التأمين الخاص للعاملين بالطرق والكباري):
        </div>
        <div class="row g-2">
            @foreach($banks as $b)
                <div class="col-md-4">
                    <div class="bank-card">
                        <strong class="text-primary d-block">{{ $b->name }}</strong>
                        <div class="small">فرع: {{ $b->branch }}</div>
                        <div class="font-monospace small">رقم الحساب: <strong>{{ $b->account_number }}</strong></div>
                        <div class="font-monospace small text-danger">IBAN: <strong>{{ $b->iban }}</strong></div>
                    </div>
                </div>
            @endforeach
        </div>
        <small class="text-muted d-block mt-1">
            * كما يمكنكم السداد نقداً أو بشيك مصرفي مقبول الدفع بخزينة الصندوق بمقر الهيئة العامة للطرق والكباري (مدينة نصر - القاهرة)، واستلام إيصال وسند قبض رسمي.
        </small>
    </div>

    <!-- التحذير من الإجراءات القانونية -->
    <div class="p-2 border border-danger bg-danger-subtle rounded small mb-3">
        <strong class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>تنبيه قانوني هام:</strong>
        في حال انقضاء المهلة المحددة دون سداد المبلغ أو الحضور لمقر الصندوق للاتفاق على جدولة معتمدة، سيضطر الصندوق آسفاً إلى إحالة الملف للإدارة العامة للشؤون القانونية بالهيئة لاتخاذ كافة الإجراءات القضائية الكفيلة باسترداد أموال الصندوق، مع تحميل سيادتكم المصروفات القضائية وأتعاب المحاماة والفوائد القانونية المقررة.
    </div>

    <!-- التوقيعات الرسمية -->
    <div class="signatures-row pt-2 border-top">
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

</body>
</html>

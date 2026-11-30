<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مذكرة فحص وتدقيق مالي - {{ $overpaymentRecovery->recovery_number }}</title>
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
            line-height: 1.45;
        }
        .header-logo {
            width: 75px;
            height: auto;
        }
        .table-bordered th, .table-bordered td {
            border: 1px solid #333 !important;
            padding: 4px 7px;
        }
        .table-header {
            background-color: #f2f4f8 !important;
            font-weight: bold;
        }
        .highlight-box {
            border: 1.5px solid #000;
            background-color: #fcfcfc;
            padding: 8px 12px;
            margin-bottom: 12px;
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
            height: 40px;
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
            <span class="fw-bold text-dark">مذكرة فحص وتدقيق جنائي وتحديد مسؤولية الانحراف المالي</span>
            <span class="badge bg-secondary ms-2 font-monospace">{{ $overpaymentRecovery->recovery_number }}</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print();" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة فورية (Ctrl+P)
            </button>
            <a href="{{ route('benefits.overpayment_recoveries.show', $overpaymentRecovery->id) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                إغلاق وعودة للملف
            </a>
        </div>
    </div>

    <!-- الترويسة الرسمية المعتمدة للصندوق -->
    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
        <div class="text-end">
            <h6 class="fw-bold mb-0">الهيئة العامة للطرق والكباري</h6>
            <h5 class="fw-bold text-primary mb-0">صندوق التأمين الخاص للعاملين</h5>
            <small class="text-muted">المشأ بقرار وزير الاقتصاد رقم 548 لسنة 1994 والمعدل بلائحة 2026</small>
        </div>
        <div class="text-center">
            <h5 class="fw-bold mb-1 border-bottom border-dark pb-1">مذكرة فحص وتدقيق مالي جنائي</h5>
            <div class="small fw-bold">تحديد انحراف مالي واسترداد مبالغ منصرفة دون وجه حق</div>
        </div>
        <div class="text-start font-monospace small">
            <div><strong>رقم الملف:</strong> {{ $overpaymentRecovery->recovery_number }}</div>
            <div><strong>تاريخ الفحص:</strong> {{ $overpaymentRecovery->discovery_date ? $overpaymentRecovery->discovery_date->format('Y/m/d') : date('Y/m/d') }}</div>
            <div><strong>حالة الملف:</strong> {{ $overpaymentRecovery->status_name }}</div>
        </div>
    </div>

    <!-- 1. بيانات العضو الوظيفية والخدمية الكاملة -->
    <div class="mb-2">
        <div class="bg-dark text-white px-2 py-1 fw-bold small mb-1">
            أولاً: البيانات الوظيفية والاشتراكية للعضو (سجل تاريخي مكتمل)
        </div>
        <table class="table table-bordered table-sm mb-0">
            <tbody>
                <tr>
                    <td class="table-header" style="width: 18%;">اسم العضو الرباعي:</td>
                    <td style="width: 32%;" class="fw-bold fs-6 text-primary">{{ $overpaymentRecovery->member->name }}</td>
                    <td class="table-header" style="width: 18%;">الرقم القومي (14 رقم):</td>
                    <td style="width: 32%;" class="font-monospace fw-bold">{{ $overpaymentRecovery->member->national_id }}</td>
                </tr>
                <tr>
                    <td class="table-header">كود الموظف / الملف:</td>
                    <td class="font-monospace fw-bold">{{ $overpaymentRecovery->member->employee_id ?? $overpaymentRecovery->member->code ?? '---' }}</td>
                    <td class="table-header">تاريخ الخروج / إنهاء الخدمة:</td>
                    <td class="font-monospace fw-bold">{{ $overpaymentRecovery->settlement_date ? $overpaymentRecovery->settlement_date->format('Y/m/d') : '---' }}</td>
                </tr>
                <tr>
                    <td class="table-header">تاريخ التعيين بالجهة:</td>
                    <td class="font-monospace">{{ $overpaymentRecovery->member->hiring_date ? $overpaymentRecovery->member->hiring_date->format('Y/m/d') : '---' }}</td>
                    <td class="table-header">تاريخ الاشتراك بالصندوق:</td>
                    <td class="font-monospace text-primary fw-bold">{{ $overpaymentRecovery->member->join_date ? $overpaymentRecovery->member->join_date->format('Y/m/d') : '---' }}</td>
                </tr>
                <tr>
                    <td class="table-header">الأجر الوظيفي المعتمد وقت الخروج:</td>
                    <td class="font-monospace fw-bold text-success">{{ $overpaymentRecovery->functional_salary ? number_format($overpaymentRecovery->functional_salary, 2) . ' ج.م' : '---' }}</td>
                    <td class="table-header">مدة الخدمة المحسوبة:</td>
                    <td class="font-monospace fw-bold">{{ $overpaymentRecovery->service_months ? $overpaymentRecovery->service_months . ' شهر' : '---' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 2. جدول المطابقة المالية الثلاثية للمبالغ -->
    <div class="mb-2">
        <div class="bg-dark text-white px-2 py-1 fw-bold small mb-1">
            ثانياً: التحقق المحاسبي والمطابقة الثلاثية للانحراف المالي
        </div>
        <table class="table table-bordered table-sm text-center align-middle mb-0">
            <thead class="table-header">
                <tr>
                    <th style="width: 25%;">1. المستحق اللائحي النظري الصحيح</th>
                    <th style="width: 25%;">2. المبلغ المنصرف فعلياً بالشيك</th>
                    <th style="width: 25%;" class="bg-danger text-white">3. مبلغ الزيادة الواجب استرداده</th>
                    <th style="width: 25%;">بيانات الشيك المنصرف</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-monospace fs-6 fw-bold text-primary">
                        {{ number_format($overpaymentRecovery->theoretical_entitlement, 2) }} ج.م
                    </td>
                    <td class="font-monospace fs-6 fw-bold text-dark">
                        {{ number_format($overpaymentRecovery->actual_disbursed_amount, 2) }} ج.م
                    </td>
                    <td class="font-monospace fs-6 fw-bold text-danger table-danger">
                        +{{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م
                    </td>
                    <td class="font-monospace small">
                        <div>شيك رقم: <strong>{{ $overpaymentRecovery->original_check_number ?: '---' }}</strong></div>
                        <div>بتاريخ: {{ $overpaymentRecovery->original_check_date ? $overpaymentRecovery->original_check_date->format('Y/m/d') : '---' }}</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- تفقيط المبلغ والتوجيه المحاسبي -->
    <div class="highlight-box">
        <div class="row align-items-center">
            <div class="col-8">
                <strong>مبلغ المديونية الواجب استردادها رقماً وكتابةً:</strong>
                <div class="fs-6 fw-bold text-danger font-monospace mt-1">
                    {{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م
                </div>
            </div>
            <div class="col-4 text-start">
                <span class="badge bg-secondary p-2">التوجيه المحاسبي: مدين حـ/ 1105</span>
                @if($overpaymentRecovery->journal_entry_id)
                    <div class="font-monospace small mt-1">قيد اليومية العام: #{{ $overpaymentRecovery->journal_entry_id }}</div>
                @endif
            </div>
        </div>
    </div>

    <!-- 3. الأسباب الفنية وتحديد المسؤولية -->
    <div class="mb-2">
        <div class="bg-dark text-white px-2 py-1 fw-bold small mb-1">
            ثالثاً: الفحص الفني والمسببات وأوجه الانحراف المالي
        </div>
        <div class="p-2 border" style="background-color: #fafafa; font-size: 11px;">
            <p class="mb-1 fw-bold text-dark">من واقع فحص ملف العضو ومطابقة السجلات الإلكترونية وقرارات التدرج الوظيفي:</p>
            <p class="mb-2 text-justify">{{ $overpaymentRecovery->reason }}</p>
            
            <p class="mb-0 text-muted">
                <strong>النتيجة والتوصية:</strong> يثبت في ذمة العضو المذكور مديونية مستحقة الأداء لصالح صندوق التأمين الخاص بمبلغ إجمالي 
                <strong class="text-danger font-monospace">({{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م)</strong> 
                منصرفة دون وجه حق، وتُقيد بالحساب المدين <code>1105</code> (مديونيات مزايا منصرفة بالزيادة لأعضاء سابقين) تمهيداً لتحصيلها ودياً أو إحالتها للإدارة القانونية.
            </p>
        </div>
    </div>

    <!-- التوقيعات الرسمية المعتمدة -->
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
                    <strong class="d-block small">مدير الحسابات</strong>
                    <div class="sig-line"></div>
                    <div class="border-top pt-1 small">محاسب / أحمد بدوي</div>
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

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مذكرة إحالة للشؤون القانونية - {{ $overpaymentRecovery->recovery_number }}</title>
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
        .highlight-box {
            border: 1.5px solid #dc3545;
            background-color: #fff8f8;
            padding: 10px 14px;
            margin-bottom: 12px;
        }
        .signatures-row {
            margin-top: 35px;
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
            <span class="fw-bold text-dark">مذكرة إحالة للإدارة المركزية للشؤون القانونية</span>
            <span class="badge bg-danger ms-2 font-monospace">{{ $overpaymentRecovery->recovery_number }}</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print();" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة المذكرة (Ctrl+P)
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
        <div class="text-center">
            <span class="badge bg-danger p-2 fs-6">سري وعاجل جداً</span>
            <div class="small fw-bold mt-1">طلب اتخاذ إجراءات قضائية</div>
        </div>
        <div class="text-start font-monospace small">
            <div><strong>رقم القيد:</strong> {{ $overpaymentRecovery->recovery_number }}</div>
            <div><strong>التاريخ:</strong> {{ date('Y/m/d') }}</div>
        </div>
    </div>

    <!-- المرسل إليه -->
    <div class="mb-3">
        <h5 class="fw-bold text-dark mb-1">
            السيد الأستاذ / رئيس الإدارة المركزية للشؤون القانونية بالهيئة العامة للطرق والكباري
        </h5>
        <div class="text-muted small">تحية طيبة وبعد،،،</div>
    </div>

    <!-- الموضوع -->
    <div class="highlight-box">
        <div class="row align-items-center">
            <div class="col-8">
                <strong class="text-danger fs-6 d-block mb-1">الموضوع: تحريك دعوى قضائية لاسترداد مبالغ مالية عامة منصرفة دون وجه حق</strong>
                <div class="small">
                    بشأن العضو السابق / <strong>{{ $overpaymentRecovery->member->name }}</strong> (الرقم القومي: <span class="font-monospace fw-bold">{{ $overpaymentRecovery->member->national_id }}</span> | كود: <span class="font-monospace">{{ $overpaymentRecovery->member->employee_id ?? $overpaymentRecovery->member->code ?? '---' }}</span>)
                </div>
            </div>
            <div class="col-4 text-start font-monospace">
                <span class="text-muted small d-block">المبلغ المطلوب استرداده:</span>
                <span class="fs-5 fw-bold text-danger">{{ number_format($overpaymentRecovery->balance_due, 2) }} ج.م</span>
            </div>
        </div>
    </div>

    <!-- الوقائع والمبررات القانونية -->
    <div class="mb-3 text-justify">
        <p class="mb-2">
            نحيط سيادتكم علماً بأنه بمناسبة فحص مستحقات المزايا التأمينية المنصرفة للأعضاء الخارجين من الخدمة، تبين أنه قد صُرف للسيد المذكور أعلاه بتاريخ <strong>{{ $overpaymentRecovery->settlement_date ? $overpaymentRecovery->settlement_date->format('Y/m/d') : '---' }}</strong> شيك بنكي رقم <strong>({{ $overpaymentRecovery->original_check_number ?: '---' }})</strong> بمبلغ وقدره <strong>({{ number_format($overpaymentRecovery->actual_disbursed_amount, 2) }} ج.م)</strong>، في حين أن مستحقه اللائحي الفعلي الصحيح طبقاً لقرار وزير الاقتصاد رقم 548 لسنة 1994 هو مبلغ <strong>({{ number_format($overpaymentRecovery->theoretical_entitlement, 2) }} ج.م)</strong> فقط، وذلك للأسباب الفنية والحسابية التالية:
        </p>
        <div class="p-2 border rounded bg-light mb-2 small">
            <strong>سبب الانحراف المالي:</strong> {{ $overpaymentRecovery->reason }}
        </div>
        <p class="mb-2">
            وقد ترتب على ذلك صرف مبلغ <strong>({{ number_format($overpaymentRecovery->overpayment_amount, 2) }} ج.م)</strong> دون وجه حق قانوني أو لائحي.
        </p>
        <p class="mb-2">
            وحيث إن إدارة الصندوق قامت باتخاذ الإجراءات الودية المقررة، وتم توجيه إنذار ومطالبة رسمية للمذكور بالسداد خلال مهلة 15 يوماً، إلا أنه امتنع عن السداد أو الاستجابة دون أي مبرر قانوني.
        </p>
        <p class="mb-2">
            ولما كانت أموال صندوق التأمين الخاص تُعد في حكم <strong>الأموال العامة</strong> وتخضع لرقابة الهيئة العامة للرقابة المالية والجهاز المركزي للمحاسبات، وحرصاً على الحفاظ على مقدرات الصندوق واسترداد أمواله إعمالاً للمواد (181، 182، 185) من القانون المدني،
        </p>
        <p class="mb-0 fw-bold text-dark">
            لذا؛ نتشرف بإحالة الأوراق لسيادتكم للتكرم بالتوجيه نحو:
        </p>
        <ol class="mb-2">
            <li>اتخاذ الإجراءات القانونية العاجلة وتحريك دعوى قضائية أمام المحكمة المختصة ضد المذكور لمطالبته برد المبلغ المتبقي وقدره <strong>({{ number_format($overpaymentRecovery->balance_due, 2) }} ج.م)</strong>.</li>
            <li>المطالبة بالفوائد القانونية المقررة بواقع 4% سنوياً من تاريخ الإنذار وحتى تمام السداد، فضلاً عن المصروفات القضائية ومقابل أتعاب المحاماة.</li>
            <li>توقيع الحجوزات التحفظية والتنفيذية اللازمة على أي أموال أو حسابات أو مستحقات للمذكور استيفاءً لحق الصندوق.</li>
        </ol>
    </div>

    <!-- قائمة المرفقات المكتملة -->
    <div class="mb-3 p-2 border bg-light small">
        <strong class="d-block mb-1 text-primary"><i class="fas fa-paperclip me-1"></i>المرفقات المرفقة طيه (ملف مكتمل وموثق):</strong>
        <div class="row g-1">
            <div class="col-6">1. صورة طبق الأصل من مذكرة الفحص الجنائي المالي رقم ({{ $overpaymentRecovery->recovery_number }}).</div>
            <div class="col-6">2. صورة الشيك البنكي المنصرف رقم ({{ $overpaymentRecovery->original_check_number ?: '---' }}).</div>
            <div class="col-6">3. صورة خطاب الإنذار والمطالبة الرسمية وإشعار التسليم.</div>
            <div class="col-6">4. كشف حساب المديونية المعتمد من واقع حساب 1105 بدفاتر الصندوق.</div>
        </div>
    </div>

    <div class="text-center fw-bold mb-2">وتفضلوا بقبول فائق الاحترام والتقدير،،،</div>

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

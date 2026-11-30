<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خطاب إنذار ومطالبة سداد اشتراكات - {{ $member->name }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        body {
            font-family: 'Amiri', 'Tajawal', 'Traditional Arabic', serif;
            background-color: #f8fafc;
            color: #111827;
            font-size: 15pt;
            line-height: 1.9;
        }

        .letter-container {
            max-width: 850px;
            margin: 25px auto;
            background: #ffffff;
            padding: 35px 50px;
            border: 2px solid #000000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            position: relative;
        }

        .bismillah {
            font-size: 16pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 12px;
            letter-spacing: 1px;
        }

        .official-header {
            border-bottom: 2px solid #000000;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .table-notice {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 12.5pt;
        }

        .table-notice th, 
        .table-notice td {
            border: 1px solid #000000 !important;
            padding: 5px 8px;
            vertical-align: middle;
        }

        .table-notice th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
        }

        .legal-quote {
            border-right: 4px solid #dc3545;
            background-color: #fff8f8;
            padding: 12px 18px;
            margin: 15px 0;
            font-style: italic;
            font-size: 14pt;
        }

        .signatures-area {
            margin-top: 35px;
            page-break-inside: avoid;
        }

        @media print {
            * { box-sizing: border-box; }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                font-size: 13pt;
                line-height: 1.75;
            }
            .letter-container {
                border: 2px solid #000000 !important;
                box-shadow: none !important;
                padding: 20px 28px !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                overflow: visible !important;
            }
            .table-responsive { overflow: visible !important; }
            tr, .signatures-area, .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .d-print-none {
                display: none !important;
            }
            @page {
                size: A4 portrait;
                margin: 12mm 10mm;
            }
        }
    </style>
</head>
<body>

<!-- شريط أزرار التحكم والطباعة -->
<div class="container py-3 d-print-none text-center">
    <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded shadow-sm border flex-wrap gap-2 mx-auto" style="max-width: 850px;">
        <div class="d-flex gap-2">
            <a href="{{ route('members.statement', $member->id) }}" onclick="if (window.self !== window.top && window.parent?.closeMemberReportModal) { window.parent.closeMemberReportModal(); return false; }" class="btn btn-secondary btn-sm fw-bold">
                <i class="fas fa-arrow-right me-1"></i> العودة لكشف الحساب
            </a>
            <button onclick="if (window.self !== window.top && window.parent?.closeMemberReportModal) { window.parent.closeMemberReportModal(); } else { window.close(); }" class="btn btn-outline-danger btn-sm fw-bold">
                <i class="fas fa-times me-1"></i> إغلاق النافذة
            </button>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-danger btn-sm fw-bold px-4">
                <i class="fas fa-print me-1"></i> طباعة خطاب الإنذار الرسمي (A4)
            </button>
        </div>
    </div>
</div>

<div class="letter-container">
    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

    <!-- الترويسة الرسمية المستخرجة ديناميكياً من إعدادات الصندوق -->
    <div class="official-header">
        <div class="row align-items-center">
            <div class="col-8">
                <div class="fw-bold fs-5">جمهورية مصر العربية</div>
                <div class="fw-bold fs-5">{{ $fundProfile->entity_name ?? 'الهيئة العامة للطرق والكباري' }}</div>
                <div class="fw-bold fs-5 text-dark">{{ $fundProfile->name ?? fund_name() }}</div>
                <div class="small text-muted">{{ $fundProfile->decree_text ?? 'قرار وزير الاقتصاد رقم 548 لسنة 1994' }}</div>
            </div>
            <div class="col-4 text-start">
                <div class="border border-dark p-2 text-center bg-light rounded">
                    <div class="small fw-bold text-danger">موصى عليه بعلم الوصول</div>
                    <div class="small font-monospace">رقم الصادر: {{ $noticeData['letter_number'] }}</div>
                    <div class="small text-muted">التاريخ: {{ $noticeData['letter_date'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- بيانات العضو المستهدف -->
    <div class="my-3">
        <h5 class="fw-bold text-dark">
            السيد الزميل / <strong>{{ $member->name }}</strong> المحترم
        </h5>
        <div class="small text-muted">
            <strong>الرقم القومي:</strong> <span class="font-monospace text-dark fw-bold">{{ $member->national_id }}</span> | 
            <strong>كود العضو:</strong> <span class="font-monospace text-dark fw-bold">#{{ $member->code ?? $member->id }}</span> | 
            <strong>جهة العمل:</strong> <span class="text-dark fw-bold">{{ $member->entity?->name ?? ($member->organization ?: 'الهيئة العامة للطرق والكباري') }}</span>
            @if($member->departmentRef || $member->department)
                - {{ $member->departmentRef?->name ?? $member->department }}
            @endif
        </div>
    </div>

    <!-- عنوان الخطاب والموضوع -->
    <div class="text-center my-3 py-2 bg-light border border-dark rounded">
        <h5 class="fw-bold mb-0 text-danger">
            الموضوع: إنذار رسمي ومطالبة لسداد اشتراكات متأخرة (إعمالاً لأحكام المادتين 8 و 10 من اللائحة)
        </h5>
    </div>

    <!-- متن الخطاب القانوني اللائحي -->
    <div class="content-body text-justify my-3">
        <p class="mb-2"><strong>تحية طيبة وبعد ،،،</strong></p>
        <p class="mb-2">
            نحيط سيادتكم علماً بأنه بمراجعة ومطابقة سجلات اشتراكات الصندوق الدورية، تبيّن عدم توريد أو سداد اشتراكاتكم المستحقة للصندوق عن مدة تجاوزت <strong>(شهرين متتاليين)</strong>، وهو ما يشكل إخلالاً بالالتزامات التأمينية المقررة بلائحة النظام الأساسي للصندوق.
        </p>

        <!-- جدول حصر الأشهر والمبالغ المستحقة -->
        <div class="my-3">
            <div class="fw-bold small mb-1 text-dark">
                <i class="fas fa-list-ol me-1 text-danger"></i> بيان الشهور والمدد المتأخرة المستحقة على سيادتكم:
            </div>
            <table class="table-notice text-center align-middle">
                <thead>
                    <tr>
                        <th style="width: 10%;">م</th>
                        <th style="width: 25%;">الفترة / الشهر</th>
                        <th style="width: 30%;">بيان الاشتراك</th>
                        <th style="width: 35%;">المبلغ المستحق</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($noticeData['unpaid_periods'] as $index => $period)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="font-monospace fw-bold">{{ $period['period'] }}</td>
                        <td>{{ $period['type'] }}</td>
                        <td class="font-monospace fw-bold text-end pe-3">{{ number_format($period['amount'], 2) }} ج.م</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-success fw-bold py-3">
                            <i class="fas fa-check-circle me-1"></i> العضو منتظم بالسداد ولا توجد فترات متأخرة مسجلة حالياً.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="fw-bold bg-light">
                        <td colspan="3" class="text-end pe-3">إجمالي المبالغ المتأخرة المستحقة:</td>
                        <td class="text-end pe-3 font-monospace text-danger fs-6">{{ number_format($noticeData['total_due'], 2) }} ج.م</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="legal-quote">
            <strong>السند اللائحي والتنظيمي (المادتان 8 و 10 من اللائحة التنفيذية رقم 548 لسنة 1994):</strong>
            <br>
            "يلتزم العضو بسداد الاشتراكات الشهرية المقررة بانتظام. فإذا انقطع العضو أو تأخر عن سداد اشتراكه لمدة شهرين متتاليين، يوجه إليه خطاب موصى عليه مصحوب بعلم الوصول يحدد له فيه مهلة قدرها <strong>خمسة عشر (15) يوماً</strong> للسداد، فإذا انقضت هذه المهلة دون سداد جاز لمجلس الإدارة إسقاط عضويته أو تعليق استحقاقه للمزايا التأمينية مع إلزامه بسداد عائد الاستثمار التعويضي المقرر لائحياً."
        </div>

        <p class="mb-2">
            بناءً عليه، نوجه لسيادتكم هذا الإخطار الرسمي لتسوية وسداد كامل المبلغ المستحق وقدره 
            <strong class="text-danger font-monospace">({{ number_format($noticeData['total_due'], 2) }} جنيه مصري)</strong>، 
            وذلك خلال <strong>مهلة أقصاها 15 يوماً</strong> من تاريخ هذا الإخطار (تنتهي في <strong>{{ $noticeData['deadline_date'] }}</strong>)، تجنباً لاتخاذ الإجراءات اللائحية بإسقاط العضوية وفقدان المزايا التأمينية.
        </p>

        <!-- استدعاء مكون طرق السداد المعتمدة رسمياً (بدون سداد نقدي يدوي) -->
        <x-payment-instructions 
            :member="$member" 
            :amount="$noticeData['total_due']" 
            purpose="اشتراكات تأمينية متأخرة" 
            :deadlineDays="15" 
        />

        <p class="mt-3 mb-0"><strong>وتفضلوا بقبول فائق الاحترام والتقدير ،،،</strong></p>
    </div>

    <!-- التوقيعات الرسمية المعتمدة (فارغة للطباعة اليدوية أو مستخرجة حصراً مما يضيفه المستخدم) -->
    <div class="signatures-area pt-2">
        <div class="row text-center g-3 justify-content-around">
            @php
            $signatures = (isset($signatures) && $signatures->isNotEmpty())
                ? $signatures
                : \App\Models\ReportSignature::getSignaturesFor(\App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS);
        @endphp
        @if(!empty($signatures) && $signatures->count() > 0)
                @foreach($signatures->take(4) as $sig)
                    <div class="col-3">
                        <div class="fw-bold small mb-1">{{ $sig->role }}</div>
                        <div class="small text-dark fw-bold mb-3">{{ $sig->display_name ?? ($sig->title . ' ' . $sig->name) }}</div>
                        <div class="mt-4 pt-2 border-top border-dark mx-2">التوقيع: .....................</div>
                    </div>
                @endforeach
            @else
                <div class="col-4">
                    <div class="fw-bold small mb-1">إعداد (شؤون الاشتراكات)</div>
                    <div class="small text-muted fw-bold mb-3">.......................</div>
                    <div class="mt-4 pt-2 border-top border-dark mx-4">التوقيع: .....................</div>
                </div>
                <div class="col-4">
                    <div class="fw-bold small mb-1">المراجع المالي الداخلي</div>
                    <div class="small text-muted fw-bold mb-3">.......................</div>
                    <div class="mt-4 pt-2 border-top border-dark mx-4">التوقيع: .....................</div>
                </div>
                <div class="col-4">
                    <div class="fw-bold small mb-1">يعتمد، مدير عام الصندوق</div>
                    <div class="small text-muted fw-bold mb-3">.......................</div>
                    <div class="mt-4 pt-2 border-top border-dark mx-4">الخاتم والتوقيع: .....................</div>
                </div>
            @endif
        </div>

        <div class="text-center mt-4 pt-2 border-top small text-muted" style="font-size: 11pt;">
            {{ $fundProfile->name ?? fund_name() }} — سجل الإنذارات والمطالبات القانونية الرسمية — مستخرج آلياً في {{ date('Y/m/d H:i') }}
        </div>
    </div>
</div>

</body>
</html>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اشتراكات - {{ $member->name }} - كود {{ $member->code ?: $member->id }}</title>
    <meta name="print-title" content="اشتراكات - {{ $member->name }} - كود {{ $member->code ?: $member->id }}">
    @if(fund_logo())
        <link rel="icon" type="image/png" href="{{ fund_logo() }}">
        <link rel="apple-touch-icon" href="{{ fund_logo() }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        /* ========================================================
           تنسيق طباعي رسمي عالي التباين والدقة والمقروئية
           مصمم خصيصاً ليناسب مساحة ورق A4 بوضوح تام للنصوص والأرقام
           ======================================================== */
        @page {
            size: A4 {{ $orientation ?? 'portrait' }};
            margin: 5mm 6mm 5mm 6mm;
        }

        body { 
            font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif; 
            background-color: #f1f5f9; 
            font-size: 13px; 
            color: #000000; 
            line-height: 1.35;
        }
        
        .print-container { 
            max-width: {{ ($orientation ?? 'portrait') === 'landscape' ? '297mm' : '210mm' }}; 
            margin: 15px auto; 
            background: #ffffff; 
            padding: 16px 20px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.06); 
            border: 1px solid #d1d5db;
            border-radius: 4px; 
        }

        /* الجداول الرسمية ذات العرض الثابت 100% والتباين العالي */
        .table {
            color: #000000 !important;
            border-color: #000000 !important;
            margin-bottom: 0;
        }

        .table-fixed {
            table-layout: fixed !important;
            width: 100% !important;
        }

        .table-bordered th, 
        .table-bordered td {
            border: 1px solid #000000 !important;
        }

        .table-compact th, 
        .table-compact td { 
            padding: 4px 6px !important; 
            font-size: 9.5pt !important;
            vertical-align: middle !important;
            word-break: break-word !important;
            line-height: 1.3 !important;
        }

        .table-compact thead th,
        .table-compact th { 
            background-color: #f1f5f9 !important; 
            color: #000000 !important; 
            font-weight: 800 !important; 
            font-size: 9.5pt !important;
            padding: 5px 4px !important;
            border-bottom: 1.5px solid #000000 !important;
        }

        .table-compact tfoot th,
        .table-compact tfoot td {
            background-color: #f8fafc !important;
            font-weight: 800 !important;
            font-size: 9.5pt !important;
            padding: 5px 5px !important;
            border-top: 1.5px solid #000000 !important;
        }

        /* رأس جدول السنة التفصيلي */
        .year-header { 
            background-color: #e2e8f0 !important; 
            color: #000000 !important; 
            font-weight: 800 !important; 
            border: 1px solid #000000 !important;
            font-size: 10pt !important;
            padding: 4px 6px !important;
        }

        /* إطار الإجمالي العام والإقرارات */
        .grand-totals { 
            border: 1.5px solid #000000; 
            background-color: #ffffff; 
            border-radius: 4px; 
            padding: 8px 12px;
        }

        /* بطاقات المؤشرات المالية */
        .eco-metric-card {
            border: 1.5px solid #000000;
            background-color: #ffffff;
            border-radius: 4px;
            padding: 6px 8px;
        }

        /* شارات الحالة مفرغة ومحددة بحدود دون ملء لوني */
        .mono-badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8.5pt;
            font-weight: 700;
            border: 1px solid #000000;
            background-color: #ffffff !important;
            color: #000000 !important;
            border-radius: 3px;
            white-space: nowrap;
        }
        .mono-badge-dashed {
            border-style: dashed !important;
            font-weight: 800 !important;
        }
        .mono-badge-dotted {
            border-style: dotted !important;
            color: #4b5563 !important;
            border-color: #4b5563 !important;
        }

        .avoid-break { 
            page-break-inside: avoid !important; 
            break-inside: avoid !important;
        }
        .page-break { 
            page-break-after: always !important; 
            break-after: page !important;
        }
        
        /* ضبط إعدادات الطابعة الورقية بدقة فائقة لمنع انفصال التوقيعات أو هدر الصفحات */
        @media print {
            body { 
                background-color: #ffffff !important; 
                margin: 0 !important; 
                padding: 0 !important; 
                font-size: 8.5pt !important; 
                color: #000000 !important; 
                -webkit-print-color-adjust: exact !important; 
                print-color-adjust: exact !important; 
            }
            .print-container { 
                box-shadow: none !important; 
                max-width: 100% !important; 
                width: 100% !important;
                margin: 0 !important; 
                padding: 0 !important; 
                border: none !important;
                border-radius: 0 !important; 
            }
            .d-print-none { 
                display: none !important; 
            }
            .table-compact th, 
            .table-compact td { 
                padding: 2px 3.5px !important; 
                font-size: 8pt !important;
                line-height: 1.25 !important;
                border: 1px solid #000000 !important;
            }
            .table-compact thead th { 
                font-size: 8.5pt !important;
                padding: 3px 3px !important;
                background-color: #f1f5f9 !important; 
                -webkit-print-color-adjust: exact !important; 
                print-color-adjust: exact !important; 
            }
            .year-header { 
                background-color: #e2e8f0 !important; 
                font-size: 8.5pt !important;
                padding: 2px 4px !important;
                -webkit-print-color-adjust: exact !important; 
                print-color-adjust: exact !important; 
            }
            .eco-metric-card,
            .grand-totals {
                border: 1.5px solid #000000 !important;
                background-color: #ffffff !important;
                padding: 4px 6px !important;
                margin-bottom: 3px !important;
            }
            .eco-metric-card span:first-child {
                font-size: 7.5pt !important;
            }
            .eco-metric-card span:last-child {
                font-size: 9.5pt !important;
            }
            .statement-closing-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                margin-top: 4px !important;
            }
            tr {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .mb-2, .mb-3 {
                margin-bottom: 3px !important;
            }
            .mt-2, .mt-3 {
                margin-top: 3px !important;
            }
            .p-2, .p-3 {
                padding: 3px !important;
            }
        }
    </style>
</head>
<body>

<!-- شريط أدوات الطباعة والتحكم الذكي (لا يظهر في الطباعة) -->
<div class="container-fluid d-print-none my-3">
    <div class="card shadow-sm border bg-white p-2 mx-auto" style="max-width: {{ ($orientation ?? 'portrait') === 'landscape' ? '297mm' : '210mm' }};">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button onclick="window.print()" class="btn btn-dark btn-sm fw-bold px-3">
                    <i class="fas fa-print me-1"></i> طباعة التقرير (A4)
                </button>
                <a href="{{ route('members.statement', $member->id) }}" onclick="if (window.self !== window.top && window.parent?.closeMemberReportModal) { window.parent.closeMemberReportModal(); return false; }" class="btn btn-outline-secondary btn-sm fw-bold">
                    <i class="fas fa-arrow-right me-1"></i> العودة لملف العضو
                </a>
                <button onclick="if (window.self !== window.top && window.parent?.closeMemberReportModal) { window.parent.closeMemberReportModal(); } else { window.close(); }" class="btn btn-outline-danger btn-sm fw-bold">
                    <i class="fas fa-times me-1"></i> إغلاق النافذة
                </button>
                @if($showFullArchive ?? false)
                    <a href="{{ route('members.print_statement', ['id' => $member->id, 'mode' => $viewMode ?? 'all', 'year' => $selectedYear, 'orientation' => $orientation ?? 'portrait']) }}" class="btn btn-sm btn-primary fw-bold">
                        سنوات الاشتراك الفعلي فقط ({{ $joinYear }} - {{ date('Y') }})
                    </a>
                @elseif(($joinYear ?? 1994) > 1994)
                    <a href="{{ route('members.print_statement', ['id' => $member->id, 'mode' => $viewMode ?? 'all', 'year' => $selectedYear, 'orientation' => $orientation ?? 'portrait', 'full_archive' => 1]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                        القالب الأرشيفي الشامل (1994 - {{ date('Y') }})
                    </a>
                @endif
            </div>

            <!-- خيارات الاتجاه والعرض والسنوات -->
            <form method="GET" action="{{ route('members.print_statement', $member->id) }}" class="d-flex align-items-center gap-2 m-0 flex-wrap">
                <input type="hidden" name="full_archive" value="{{ ($showFullArchive ?? false) ? 1 : 0 }}">
                
                <!-- محدد اتجاه الصفحة -->
                <div class="input-group input-group-sm" style="width: 145px;">
                    <span class="input-group-text bg-light"><i class="fas fa-arrows-alt-h text-primary"></i></span>
                    <select name="orientation" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                        <option value="portrait" {{ ($orientation ?? 'portrait') === 'portrait' ? 'selected' : '' }}>عمودي (Portrait)</option>
                        <option value="landscape" {{ ($orientation ?? 'portrait') === 'landscape' ? 'selected' : '' }}>أفقي (Landscape)</option>
                    </select>
                </div>

                <!-- محدد نمط العرض -->
                <div class="input-group input-group-sm" style="width: 160px;">
                    <span class="input-group-text bg-light"><i class="fas fa-layer-group text-primary"></i></span>
                    <select name="mode" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                        <option value="all" {{ ($viewMode ?? 'all') === 'all' ? 'selected' : '' }}>العرض الشامل (الكل)</option>
                        <option value="summary" {{ ($viewMode ?? 'all') === 'summary' ? 'selected' : '' }}>ملخص السنوات فقط</option>
                        <option value="matrix" {{ ($viewMode ?? 'all') === 'matrix' ? 'selected' : '' }}>مصفوفة الـ 32 عاماً</option>
                        <option value="details" {{ ($viewMode ?? 'all') === 'details' ? 'selected' : '' }}>تفصيلي بالشهور والبنود</option>
                    </select>
                </div>

                <!-- محدد سنة معينة للطباعة -->
                <div class="input-group input-group-sm" style="width: 145px;">
                    <span class="input-group-text bg-light"><i class="fas fa-calendar-alt text-primary"></i></span>
                    <select name="year" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                        <option value="">كافة السنوات</option>
                        @foreach(array_keys($yearlySummaries ?? []) as $yr)
                            <option value="{{ $yr }}" {{ (string)$selectedYear === (string)$yr ? 'selected' : '' }}>سنة {{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                @if(!empty($selectedYear))
                    <a href="{{ route('members.print_statement', ['id' => $member->id, 'mode' => $viewMode ?? 'all', 'orientation' => $orientation ?? 'portrait']) }}" class="btn btn-sm btn-outline-danger">إلغاء التصفية</a>
                @endif
            </form>
        </div>
    </div>
</div>

<div class="print-container">
    <!-- الترويسة الرسمية المؤسسية -->
    <div class="row pb-2 mb-2 text-center align-items-center" style="border-bottom: 2px solid #000000;">
        <div class="col-4 text-start d-flex align-items-center gap-2">
            @if(fund_logo())
                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 110px; object-fit: contain;">
            @endif
            <div>
                <div class="fw-bold" style="font-size: 10pt;">جمهورية مصر العربية</div>
                <div class="fw-bold text-dark" style="font-size: 10.5pt;">{{ fund_entity() ?: 'الهيئة العامة للطرق والكباري' }}</div>
                <div class="text-secondary fw-semibold" style="font-size: 8.5pt;">{{ fund_name() }} ({{ fund_decree() }})</div>
            </div>
        </div>
        <div class="col-4">
            <h5 class="fw-bold mb-1 text-dark text-decoration-underline" style="font-size: 12.5pt;">كشف فحص واعتماد الاشتراكات التقاعدية (الشهرية والسنوية)</h5>
            <div class="mono-badge px-2 py-0" style="font-size: 9pt;">مسيرة الاشتراك التاريخية ({{ date('Y', strtotime(fund_rule('fund_start_date', '1994-06-01'))) }} - {{ date('Y') }})</div>
            <div class="text-muted mt-1" style="font-size: 8.5pt;">تاريخ الطباعة: {{ date('Y/m/d') }}</div>
        </div>
        <div class="col-4 text-end">
            <div class="fw-bold" style="font-size: 9.5pt;">كود العضو: <span class="mono-badge font-monospace fs-6">{{ $member->code ?? $member->id }}</span></div>
            <div class="text-dark mt-1" style="font-size: 9pt;">الرقم القومي: <span class="font-monospace fw-bold text-dark">{{ $member->national_id }}</span></div>
            <div class="text-muted" style="font-size: 9pt;">رقم الموظف: <span class="fw-bold text-dark">{{ $member->employee_id ?? 'غير مدخل' }}</span></div>
        </div>
    </div>

    <!-- بطاقة البيانات الرسمية للعضو -->
    <div class="row g-2 mb-2">
        <div class="col-6">
            <table class="table table-bordered table-compact mb-0 table-fixed">
                <tr>
                    <th style="width: 32%;">اسم العضو بالكامل</th>
                    <td style="width: 68%;" class="fw-bold fs-6">{{ $member->name }}</td>
                </tr>
                <tr>
                    <th>الجهة والقطاع</th>
                    <td class="fw-bold">{{ $member->department }} - {{ $member->organization }}</td>
                </tr>
                <tr>
                    <th>المسمى الوظيفي</th>
                    <td>{{ $member->job_title ?? 'موظف بالهيئة' }}</td>
                </tr>
            </table>
        </div>
        <div class="col-6">
            <table class="table table-bordered table-compact mb-0 table-fixed">
                <tr>
                    <th style="width: 35%;">تاريخ التعيين بالهيئة</th>
                    <td style="width: 65%;" class="fw-bold font-monospace">{{ $member->hiring_date ?? 'غير محدد' }}</td>
                </tr>
                <tr>
                    <th>تاريخ الاشتراك بالصندوق</th>
                    <td class="fw-bold font-monospace">
                        {{ $member->join_date ?? 'غير محدد' }}
                        @if($member->is_founder) <span class="mono-badge ms-1">مؤسس 1994</span> @endif
                    </td>
                </tr>
                <tr>
                    <th>تاريخ التقاعد المقدر</th>
                    <td class="fw-bold font-monospace">{{ $member->retirement_date ?? 'غير محدد' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- المؤشرات المالية التراكمية -->
    <div class="row g-2 mb-2 text-center">
        <div class="col-3">
            <div class="eco-metric-card">
                <span class="d-block text-muted fw-bold" style="font-size: 8.5pt;">إجمالي المطالبات المستحقة</span>
                <span class="fw-bold font-monospace text-dark" style="font-size: 11pt;">{{ number_format($totalContributionsAll ?? ($grandTotals['total_amount'] ?? 0), 2) }} ج.م</span>
            </div>
        </div>
        <div class="col-3">
            <div class="eco-metric-card">
                <span class="d-block text-muted fw-bold" style="font-size: 8.5pt;">المسدد فعلياً بالخزينة / البنك</span>
                <span class="fw-bold font-monospace text-dark" style="font-size: 11pt;">{{ number_format($totalPaidAmountAll ?? ($grandTotals['paid_amount'] ?? 0), 2) }} ج.م</span>
            </div>
        </div>
        <div class="col-3">
            <div class="eco-metric-card">
                <span class="d-block text-muted fw-bold" style="font-size: 8.5pt;">المتأخرات غير المسددة</span>
                <span class="fw-bold font-monospace text-danger" style="font-size: 11pt;">{{ number_format(($totalContributionsAll ?? ($grandTotals['total_amount'] ?? 0)) - ($totalPaidAmountAll ?? ($grandTotals['paid_amount'] ?? 0)), 2) }} ج.م</span>
            </div>
        </div>
        <div class="col-3">
            <div class="eco-metric-card">
                <span class="d-block text-muted fw-bold" style="font-size: 8.5pt;">شهور الاشتراك المسددة</span>
                <span class="fw-bold font-monospace text-primary" style="font-size: 11pt;">{{ $totalPaidMonths ?? 0 }} شهراً مسدداً</span>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         1. جدول الفحص والمطابقة السنوي التراكمي للاشتراكات (الاشتراكات السنوية)
         معاير بنسب مئوية دقيقة ومريحة للقراءة
         ========================================================================= --}}
    @if(($viewMode ?? 'all') !== 'details' && ($viewMode ?? 'all') !== 'matrix' && !empty($yearlySummaries))
    <div class="mb-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <div class="fw-bold text-dark" style="font-size: 10.5pt;">
                📊 أولاً: جدول الفحص والمطابقة السنوي التراكمي للاشتراكات ({{ ($showFullArchive ?? false) ? 'القالب الشامل 1994 - ' . date('Y') : "سنوات الاشتراك الفعلي: " . ($joinYear ?? 1994) . " - " . date('Y') }})
            </div>
            <div class="text-muted d-print-none" style="font-size: 8.5pt;">جدول معتمد للفحص الاكتواري والرقابي الشامل</div>
        </div>

        <table class="table table-bordered table-compact table-fixed text-center align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 8%;">السنة</th>
                    <th style="width: 12%;">الأجر الأساسي</th>
                    <th style="width: 10%;">شهور السداد</th>
                    <th style="width: 10%;">شهور التأخير</th>
                    <th style="width: 13%;">إجمالي المستحق</th>
                    <th style="width: 13%;">المسدد فعلياً</th>
                    <th style="width: 13%;">المتأخرات</th>
                    <th style="width: 8%;">نسبة السداد</th>
                    <th style="width: 13%;">الموقف الرقابي</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sumDue = 0;
                    $sumPaid = 0;
                    $sumUnpaid = 0;
                    $sumPaidMonths = 0;
                    $sumMissingMonths = 0;
                @endphp
                @foreach($yearlySummaries as $y => $r)
                    @php
                        $sumDue += $r['total_amount'];
                        $sumPaid += $r['paid_amount'];
                        $sumUnpaid += $r['unpaid_amount'];
                        $sumPaidMonths += $r['paid_months'];
                        $sumMissingMonths += $r['missing_months'];
                        $yearRate = $r['completion_rate'] ?? 0;
                    @endphp
                    <tr>
                        <td class="fw-bold font-monospace fs-6">{{ $y }}</td>
                        <td class="font-monospace fw-bold">{{ $r['active_basic_salary'] > 0 ? number_format($r['active_basic_salary'], 2) : '-' }}</td>
                        <td class="fw-bold font-monospace">{{ $r['paid_months'] }} ش</td>
                        <td class="font-monospace">{{ $r['unpaid_months'] + $r['missing_months'] }} ش</td>
                        <td class="font-monospace text-end pe-2 fw-bold">{{ number_format($r['total_amount'], 2) }}</td>
                        <td class="font-monospace fw-bold text-end pe-2 text-dark">{{ number_format($r['paid_amount'], 2) }}</td>
                        <td class="font-monospace text-end pe-2 fw-bold {{ $r['unpaid_amount'] > 0 ? 'text-danger' : '' }}">{{ number_format($r['unpaid_amount'], 2) }}</td>
                        <td class="font-monospace fw-bold">{{ $yearRate }}%</td>
                        <td>
                            @if($y > date('Y'))
                                <span class="mono-badge mono-badge-dotted">سنة قادمة</span>
                            @elseif(($r['active_months'] ?? 0) == 0 && ($r['total_amount'] ?? 0) == 0)
                                <span class="mono-badge">فترة سابقة</span>
                            @elseif($r['unpaid_amount'] == 0 && $r['missing_months'] == 0)
                                <span class="mono-badge">مسدد 100%</span>
                            @elseif($r['missing_months'] > 0)
                                <span class="mono-badge mono-badge-dashed">[فجوة بيانات]</span>
                            @else
                                <span class="mono-badge">متأخرات جزئية</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td colspan="2" class="text-center fs-6">الإجمالي العام:</td>
                    <td class="font-monospace fs-6">{{ $sumPaidMonths }} ش</td>
                    <td class="font-monospace fs-6">{{ $sumMissingMonths }} ش</td>
                    <td class="font-monospace text-end pe-2 fs-6">{{ number_format($sumDue, 2) }}</td>
                    <td class="font-monospace text-end pe-2 fs-6 text-dark">{{ number_format($sumPaid, 2) }}</td>
                    <td class="font-monospace text-end pe-2 fs-6 text-danger">{{ number_format($sumUnpaid, 2) }}</td>
                    <td colspan="2" class="text-center font-monospace fs-6">
                        {{ ($sumPaidMonths + $sumMissingMonths) > 0 ? round(($sumPaidMonths / ($sumPaidMonths + $sumMissingMonths)) * 100, 1) : 0 }}% انتظام
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    {{-- =========================================================================
         2. بيان الأشهر غير المسجلة (فجوات الاستقطاع إن وجدت)
         ========================================================================= --}}
    @if(!empty($missingMonths) && empty($selectedYear) && count($missingMonths) > 0 && ($viewMode ?? 'all') === 'summary')
    <div class="mb-3 avoid-break">
        <div class="fw-bold py-1 px-2 bg-light border border-dark text-dark" style="font-size: 9.5pt;">
            ⚠️ بيان الأشهر المنقطعة / غير المسجلة بقاعدة البيانات (عدد {{ count($missingMonths) }} شهراً)
        </div>
        <table class="table table-bordered table-compact table-fixed text-center mb-0">
            <thead>
                <tr>
                    <th style="width: 15%;">السنة</th>
                    <th style="width: 15%;">الشهر</th>
                    <th style="width: 70%;">التوصيف المحاسبي الرقابي</th>
                </tr>
            </thead>
            <tbody>
                @foreach(array_slice($missingMonths, 0, 8) as $missing)
                <tr>
                    <td class="fw-bold font-monospace fs-6">{{ $missing['year'] }}</td>
                    <td class="font-monospace fw-bold">{{ $missing['month'] }}</td>
                    <td class="text-dark fw-semibold">شهر غير مسجل — لا يوجد استقطاع مدرج بكشوف المرتبات</td>
                </tr>
                @endforeach
                @if(count($missingMonths) > 8)
                <tr>
                    <td colspan="3" class="text-dark fw-bold" style="font-size: 9pt;">
                        ... ويوجد عدد {{ count($missingMonths) - 8 }} شهراً غير مسجل إضافياً واردة بسجل فحص الانقطاعات.
                    </td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>
    @endif

    {{-- =========================================================================
         3. مصفوفة الاشتراكات الشهرية المدمجة الشاملة (12 شهراً × كافة السنوات)
         تعرض مصفوفة الـ 32 عاماً كاملة في صفحة واحدة أو صفحتين بأقصى وضوح وأناقة
         ========================================================================= --}}
    @if((($viewMode ?? 'all') === 'all' || ($viewMode ?? 'all') === 'matrix') && !empty($heatmapMatrix))
    <div class="mb-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <div class="fw-bold text-dark" style="font-size: 10.5pt;">
                🗓️ ثانياً: مصفوفة الاشتراكات الشهرية الشاملة (12 شهراً لكل سنة — مسار الـ 32 عاماً)
            </div>
            <div class="small text-muted d-print-none" style="font-size: 8.5pt;">
                (✓: مسدد | ✗: غير مسدد | -: فترة سابقة)
            </div>
        </div>

        <table class="table table-bordered table-compact table-fixed text-center align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 6.5%;">السنة</th>
                    @for($m = 1; $m <= 12; $m++)
                        <th style="width: 4.8%;">{{ $m }}</th>
                    @endfor
                    <th style="width: 13%;">المستحق (ج.م)</th>
                    <th style="width: 13%;">المسدد (ج.م)</th>
                    <th style="width: 9.9%;">الحالة / النسبة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($yearlySummaries as $y => $r)
                    @php
                        $mRow = $heatmapMatrix[$y] ?? [];
                    @endphp
                    <tr>
                        <td class="fw-bold font-monospace bg-light fs-6">{{ $y }}</td>
                        @for($m = 1; $m <= 12; $m++)
                            @php
                                $mCell = $mRow[$m] ?? ['is_paid' => false, 'status' => 'missing', 'amount' => 0];
                                $isPaid = !empty($mCell['is_paid']);
                                $isPreJoin = ($mCell['status'] ?? '') === 'pre_join';
                                $isFuture = ($mCell['status'] ?? '') === 'future';
                                $isLeave = in_array($mCell['status'] ?? '', ['leave_unpaid', 'leave_paid'], true);
                            @endphp
                            <td class="p-0 font-monospace" style="font-size: 9.5pt; font-weight: 800;">
                                @if($isPaid)
                                    <span class="fw-bold text-success" title="مسدد">✓</span>
                                @elseif($isLeave)
                                    <span class="fw-bold text-warning" title="إجازة">إ</span>
                                @elseif($isPreJoin)
                                    <span class="text-muted">-</span>
                                @elseif($isFuture)
                                    <span class="text-muted opacity-50">.</span>
                                @else
                                    <span class="fw-bold text-danger" title="غير مسدد">✗</span>
                                @endif
                            </td>
                        @endfor
                        <td class="font-monospace text-end pe-2 fw-bold">{{ number_format($r['total_amount'], 2) }}</td>
                        <td class="font-monospace fw-bold text-end pe-2 text-dark">{{ number_format($r['paid_amount'], 2) }}</td>
                        <td class="font-monospace fw-bold" style="font-size: 8.5pt;">
                            @if($r['completion_rate'] >= 100)
                                <span class="fw-bold text-success">100%</span>
                            @elseif($r['completion_rate'] > 0)
                                <span class="fw-bold text-dark">{{ $r['completion_rate'] }}%</span>
                            @else
                                <span class="text-muted">0%</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td colspan="13" class="text-center fs-6">إجمالي مصفوفة الاشتراكات الشهرية:</td>
                    <td class="font-monospace text-end pe-2 fs-6">{{ number_format($totalContributionsAll ?? ($grandTotals['total_amount'] ?? 0), 2) }}</td>
                    <td class="font-monospace text-end pe-2 fs-6 text-dark">{{ number_format($totalPaidAmountAll ?? ($grandTotals['paid_amount'] ?? 0), 2) }}</td>
                    <td class="font-monospace text-center fs-6 text-primary">{{ $totalPaidMonths ?? 0 }} ش مسدد</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    {{-- =========================================================================
         4. بيان كشوف الاشتراكات الشهرية التفصيلية بالبنود
         (يظهر عند اختيار سنة محددة أو في وضع التفاصيل، ومريح ومقروء تماماً)
         ========================================================================= --}}
    @if(($viewMode ?? 'all') === 'details' || !empty($selectedYear))
    <div class="mt-2 mb-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <div class="fw-bold text-dark" style="font-size: 10.5pt;">
                📑 كشف الاشتراكات الشهرية التفصيلي بالبنود {{ !empty($selectedYear) ? "لعام ($selectedYear)" : 'المسجلة فعلياً' }}
            </div>
            @if(!empty($selectedYear))
                <span class="mono-badge">مصفى لعام {{ $selectedYear }} فقط</span>
            @endif
        </div>

        @php
            $detailsCount = count($uniqueDetails);
            $detailColWidth = $detailsCount > 0 ? round(68 / $detailsCount, 2) : 68;
        @endphp

        @forelse($groupedByYear as $year => $months)
            <div class="mb-2 avoid-break">
                <table class="table table-bordered table-compact table-fixed text-center mb-0">
                    <thead>
                        <tr>
                            <td colspan="{{ 3 + $detailsCount }}" class="year-header text-center fs-6">
                                كشف اشتراكات سنة ( {{ $year }} ) التفصيلي بالبنود
                            </td>
                        </tr>
                        <tr>
                            <th style="width: 8%;">الشهر</th>
                            @foreach($uniqueDetails as $detail)
                                <th style="width: {{ $detailColWidth }}%;">{{ $detail }}</th>
                            @endforeach
                            <th style="width: 12%;">إجمالي الشهر</th>
                            <th style="width: 12%;">حالة السداد</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php 
                            $yearTotal = 0; 
                            $yearPaid = 0;
                        @endphp
                        @foreach($months as $month => $data)
                            @php 
                                $yearTotal += $data['month_total']; 
                                if($data['is_paid']) $yearPaid += $data['month_total'];
                            @endphp
                            <tr>
                                <td class="fw-bold font-monospace fs-6">{{ $month }}</td>
                                @foreach($uniqueDetails as $detail)
                                    <td class="font-monospace text-end pe-2 fw-bold">
                                        {{ isset($data['items'][$detail]) ? number_format($data['items'][$detail], 2) : '-' }}
                                    </td>
                                @endforeach
                                <td class="fw-bold font-monospace text-end pe-2 text-dark fs-6">{{ number_format($data['month_total'], 2) }}</td>
                                <td>
                                    @if($data['is_paid'])
                                        <span class="mono-badge text-success border-success">مسدد</span>
                                    @else
                                        <span class="mono-badge mono-badge-dashed text-danger border-danger">غير مسدد</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="{{ 1 + $detailsCount }}" class="text-end pe-2 fs-6">إجمالي سنة {{ $year }}:</td>
                            <td class="font-monospace text-end pe-2 fs-6 text-dark">{{ number_format($yearTotal, 2) }}</td>
                            <td class="font-monospace text-center fs-6 text-primary">
                                مسدد: {{ number_format($yearPaid, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @empty
            <div class="alert alert-secondary text-center py-2 border border-dark" style="font-size: 9.5pt;">لا توجد سجلات اشتراك شهرية مسجلة لهذا النطاق.</div>
        @endforelse
    </div>
    @endif

    <!-- المقطع الختامي الموحد: ملخص الإجماليات والتوقيعات الرسمية (مترابط ولا ينفصل أبداً في الطباعة) -->
    <div class="statement-closing-block" style="page-break-inside: avoid !important; break-inside: avoid !important;">
        <!-- ملخص إجمالي الثابت والمتغير طبقاً للائحة الصندوق -->
        <div class="row g-2 mb-2">
            <div class="col-4">
                <div class="p-2 border border-dark rounded bg-light text-center">
                    <span class="text-muted d-block fw-bold" style="font-size: 8.5pt;">إجمالي الاشتراكات الثابتة (نوع 2)</span>
                    <span class="fw-bold font-monospace text-dark" style="font-size: 10pt;">{{ number_format($fixedTotal ?? 0, 2) }} ج.م</span>
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 border border-dark rounded bg-light text-center">
                    <span class="text-muted d-block fw-bold" style="font-size: 8.5pt;">إجمالي الاشتراكات المتغيرة (نوع 1)</span>
                    <span class="fw-bold font-monospace text-dark" style="font-size: 10pt;">{{ number_format($variableTotal ?? 0, 2) }} ج.م</span>
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 border border-dark rounded bg-light text-center">
                    <span class="text-muted d-block fw-bold" style="font-size: 8.5pt;">إجمالي الاشتراكات المسددة الكلي</span>
                    <span class="fw-bold font-monospace text-dark" style="font-size: 10pt;">{{ number_format($grandTotals['paid_amount'] ?? 0, 2) }} ج.م</span>
                </div>
            </div>
        </div>

        <!-- 5. إقرار المطابقة الحسابية والاعتماد المالي النهائي -->
        <div class="grand-totals mb-2">
            <div class="fw-bold text-center border-bottom border-dark pb-1 mb-2 text-dark" style="font-size: 10pt;">
                إقرار المطابقة الحسابية والاعتماد المالي النهائي للاشتراكات
            </div>
            <div class="row align-items-center g-2" style="font-size: 9pt;">
                <div class="col-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="fw-bold py-1">إجمالي المطالبات المحتسبة:</td><td class="fw-bold text-end font-monospace py-1" style="font-size: 10pt;">{{ number_format($grandTotals['total_amount'], 2) }} ج.م</td></tr>
                        <tr><td class="fw-bold py-1">إجمالي المبالغ المسددة:</td><td class="fw-bold text-end font-monospace py-1 text-success" style="font-size: 10pt;">{{ number_format($grandTotals['paid_amount'], 2) }} ج.م</td></tr>
                        <tr><td class="fw-bold py-1">صافي المتأخرات والمديونية:</td><td class="fw-bold text-end font-monospace py-1 text-danger" style="font-size: 10pt;">{{ number_format($grandTotals['unpaid_amount'], 2) }} ج.م</td></tr>
                    </table>
                </div>
                <div class="col-6 border-start border-dark">
                    <div class="fw-bold text-muted mb-1" style="font-size: 8.5pt;">تفقيط وتوزيع البنود:</div>
                    <div style="font-size: 8.5pt;">
                        @foreach($itemTotals as $itemName => $itemTotal)
                            <span class="mono-badge me-1 mb-1">
                                {{ $itemName }}: {{ number_format($itemTotal, 2) }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. التوقيعات الرسمية المعتمدة -->
        <div class="mt-1">
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS])
        </div>
    </div>
</div>

</body>
</html>
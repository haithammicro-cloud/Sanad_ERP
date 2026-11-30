<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اشتراكات - {{ $member->name }} - بيان الاشتراكات السنوي</title>
    <meta name="print-title" content="اشتراكات - {{ $member->name }} - بيان الاشتراكات السنوي">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @page {
            size: A4 portrait;
            margin: 5mm 8mm 5mm 8mm;
        }

        body {
            font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            background-color: #f8fafc;
            color: #000000;
            font-size: 12px;
            line-height: 1.3;
        }

        .report-page {
            max-width: 210mm;
            margin: 12px auto;
            background: #ffffff;
            padding: 12px 16px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        /* الجداول الرسمية واضحة المعالم ومضغوطة لتتسع صفحة A4 واحدة بالتوقيعات */
        .table-report {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            color: #000000;
            margin-bottom: 6px;
        }

        .table-report th,
        .table-report td {
            border: 1px solid #000000 !important;
            padding: 3px 6px !important;
            vertical-align: middle;
            font-size: 9pt !important;
            line-height: 1.25 !important;
        }

        .table-report thead th {
            background-color: #e2e8f0 !important;
            font-weight: 800;
            font-size: 9.5pt !important;
            padding: 5px 5px !important;
            text-align: center;
            border-bottom: 2px solid #000000 !important;
        }

        .table-report tfoot th,
        .table-report tfoot td {
            background-color: #f1f5f9 !important;
            font-weight: 800;
            font-size: 9.5pt !important;
            padding: 4px 6px !important;
            border-top: 2px solid #000000 !important;
        }

        .header-meta-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 8px;
            border: 1.5px solid #000000;
        }

        .header-meta-table td,
        .header-meta-table th {
            border: 1px solid #000000 !important;
            padding: 3px 8px !important;
            vertical-align: middle;
        }

        .header-meta-table th {
            background-color: #f1f5f9 !important;
            width: 16%;
            font-weight: 800;
            font-size: 9pt !important;
            text-align: center;
            color: #000000;
        }

        .header-meta-table td {
            width: 34%;
            font-weight: 700;
            font-size: 9.5pt !important;
            color: #000000;
        }

        .signatures-section {
            margin-top: 8px !important;
            padding-top: 4px !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            width: 100%;
            overflow: visible !important;
        }

        @media print {
            * { box-sizing: border-box; }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 8.5pt !important;
                line-height: 1.18 !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .report-page {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                overflow: visible !important;
            }
            .report-header-bar {
                margin-bottom: 4px !important;
                padding-bottom: 4px !important;
            }
            .report-title-box {
                margin-top: 2px !important;
                margin-bottom: 4px !important;
            }
            .table-responsive { overflow: visible !important; }
            tr, .signatures-section, .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .d-print-none {
                display: none !important;
            }
            .table-report {
                margin-bottom: 4px !important;
            }
            .table-report th,
            .table-report td {
                border: 1px solid #000000 !important;
                padding: 1.5px 5px !important;
                font-size: 8pt !important;
                line-height: 1.15 !important;
            }
            .table-report thead th {
                padding: 3px 4px !important;
                font-size: 8.5pt !important;
                background-color: #e2e8f0 !important;
            }
            .table-report tfoot th,
            .table-report tfoot td {
                padding: 2.5px 5px !important;
                font-size: 8.2pt !important;
                line-height: 1.18 !important;
                background-color: #f1f5f9 !important;
            }
            .header-meta-table {
                margin-bottom: 5px !important;
            }
            .header-meta-table td, .header-meta-table th {
                border: 1px solid #000000 !important;
                padding: 2px 6px !important;
                font-size: 8.5pt !important;
                line-height: 1.2 !important;
            }
            .header-meta-table th {
                background-color: #f1f5f9 !important;
            }
            .signatures-section {
                margin-top: 5px !important;
                padding-top: 3px !important;
            }
        }
    </style>
</head>
<body>

<!-- شريط أزرار التحكم والطباعة -->
<div class="container py-2 d-print-none text-center">
    <div class="d-flex justify-content-between align-items-center bg-white p-2 rounded shadow-sm border flex-wrap gap-2">
        <div class="d-flex gap-2">
            <a href="{{ route('members.statement', $member->id) }}" onclick="if (window.self !== window.top && window.parent?.closeMemberReportModal) { window.parent.closeMemberReportModal(); return false; }" class="btn btn-secondary btn-sm fw-bold">
                <i class="fas fa-arrow-right me-1"></i> العودة لكشف الحساب
            </a>
            <button onclick="if (window.self !== window.top && window.parent?.closeMemberReportModal) { window.parent.closeMemberReportModal(); } else { window.close(); }" class="btn btn-outline-danger btn-sm fw-bold">
                <i class="fas fa-times me-1"></i> إغلاق النافذة
            </button>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($showFullArchive)
                <a href="{{ route('members.reports.annual_subscriptions', $member->id) }}" class="btn btn-primary btn-sm fw-bold shadow-sm">
                    <i class="fas fa-filter me-1"></i> عرض سنوات الاشتراك الفعلي فقط ({{ $joinYear }} - {{ date('Y') }})
                </a>
            @elseif($joinYear > 1994)
                <a href="{{ route('members.reports.annual_subscriptions', ['id' => $member->id, 'full_archive' => 1]) }}" class="btn btn-outline-secondary btn-sm fw-bold shadow-sm">
                    <i class="fas fa-history me-1"></i> عرض القالب الأرشيفي الشامل (1994 - {{ date('Y') }})
                </a>
            @endif
        </div>

        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-success btn-sm fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة فورية (A4)
            </button>
        </div>
    </div>
</div>

<div class="report-page">
    <!-- ترويسة الصندوق الرسمية المستخرجة من إعدادات الصندوق -->
    <div class="row align-items-center mb-2 pb-2 border-bottom border-dark border-2 report-header-bar">
        <div class="col-8">
            <h5 class="fw-bold mb-0 text-dark" style="font-size: 11.5pt;">{{ $fundProfile->name ?? fund_name() }}</h5>
            <div class="fw-bold text-secondary" style="font-size: 9pt;">{{ $fundProfile->decree_text ?? 'قرار وزير الاقتصاد رقم 548 لسنة 1994' }}</div>
            <div class="text-muted" style="font-size: 8pt;">إدارة الحسابات والشئون الاكتوارية والتأمينية</div>
        </div>
        <div class="col-4 text-end">
            <div class="border border-dark py-1 px-2 text-center rounded bg-light">
                <div class="fw-bold" style="font-size: 9pt;">كود العضو: <span class="font-monospace fw-bold text-dark" style="font-size: 10.5pt;">{{ $member->code ?? $member->id }}</span></div>
                <div class="text-muted" style="font-size: 8pt;">تاريخ الطباعة: {{ date('Y/m/d') }}</div>
            </div>
        </div>
    </div>

    <!-- عنوان النموذج الرسمي -->
    <div class="text-center my-2 report-title-box">
        <h5 class="fw-bold text-decoration-underline mb-0" style="font-size: 12pt;">بيان الاشتراكات السنوي للمشترك</h5>
        <div class="text-dark fw-semibold" style="font-size: 8.5pt;">
            حصر الاشتراكات الثابتة والمتغيرة المسددة للصندوق
            @if($showFullArchive)
                (القالب الشامل 1994 - {{ date('Y') }})
            @else
                (السنوات المقيدة والاشتراك الفعلي: {{ $displayStartYear ?? $joinYear }} - {{ date('Y') }})
            @endif
        </div>
    </div>

    <!-- جدول بيانات العضو الأساسية -->
    <table class="header-meta-table">
        <tr>
            <th>الاسم</th>
            <td class="fw-bold">{{ $member->name }}</td>
            <th>الرقم القومي</th>
            <td class="font-monospace fw-bold">{{ $member->national_id }}</td>
        </tr>
        <tr>
            <th>تاريخ الميلاد</th>
            <td class="font-monospace fw-bold">{{ $member->birth_date ? \Carbon\Carbon::parse($member->birth_date)->format('Y/m/d') : '---' }}</td>
            <th>تاريخ التعيين</th>
            <td class="font-monospace fw-bold">{{ $member->hiring_date ? \Carbon\Carbon::parse($member->hiring_date)->format('Y/m/d') : '---' }}</td>
        </tr>
        <tr>
            <th>الجهة / الإدارة</th>
            <td>
                {{ $member->entity?->name ?? ($member->organization ?: '---') }}
                @if($member->departmentRef || $member->department)
                    / {{ $member->departmentRef?->name ?? $member->department }}
                @endif
            </td>
            <th>تاريخ الاشتراك</th>
            <td class="font-monospace fw-bold">
                {{ $member->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y/m/d') : '---' }}
                @if($member->is_founder)
                    <span class="badge bg-dark ms-1" style="font-size: 7.5pt;">مؤسس 1994</span>
                @endif
            </td>
        </tr>
    </table>

    <!-- جدول الاشتراكات السنوية (ثابت / متغير / إجمالي / ملاحظات) -->
    <table class="table-report text-center align-middle">
        <thead>
            <tr>
                <th style="width: 11%;">السنة</th>
                <th style="width: 22%;">اشتراك ثابت (نوع 2)</th>
                <th style="width: 22%;">اشتراك متغير (نوع 1)</th>
                <th style="width: 23%;">إجمالي الاشتراكات</th>
                <th style="width: 22%;">ملاحظات وتدقيق</th>
            </tr>
        </thead>
        <tbody>
            @foreach($yearsData as $row)
            <tr>
                <td class="fw-bold font-monospace text-dark">{{ $row['year'] }}</td>
                <td class="text-end pe-2 font-monospace fw-bold">
                    {{ $row['fixed_amount'] > 0 ? number_format($row['fixed_amount'], 2) : '-' }}
                </td>
                <td class="text-end pe-2 font-monospace fw-bold">
                    {{ $row['variable_amount'] > 0 ? number_format($row['variable_amount'], 2) : '-' }}
                </td>
                <td class="text-end pe-2 font-monospace fw-bold text-dark">
                    {{ $row['total_amount'] > 0 ? number_format($row['total_amount'], 2) : '-' }}
                </td>
                <td class="text-start ps-2 text-dark">
                    {{ $row['notes'] ?: '-' }}
                </td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>عدد السنوات</th>
                <th>إجمالي الثابت</th>
                <th>إجمالي المتغير</th>
                <th>إجمالي الاشتراكات</th>
                <th>اعتماد المطابقة</th>
            </tr>
            <tr>
                <td class="fw-bold font-monospace text-primary">{{ $summary['total_years'] }} سنة</td>
                <td class="text-end pe-2 fw-bold font-monospace">{{ number_format($summary['total_fixed'], 2) }} ج.م</td>
                <td class="text-end pe-2 fw-bold font-monospace">{{ number_format($summary['total_variable'], 2) }} ج.م</td>
                <td class="text-end pe-2 fw-bold font-monospace text-dark">{{ number_format($summary['total_grand'], 2) }} ج.م</td>
                <td class="fw-bold text-success"><i class="fas fa-check-circle me-1"></i> مطابق للدفاتر</td>
            </tr>
            @if(($summary['total_unpaid'] ?? 0) > 0)
            <tr>
                <td colspan="5" class="text-center bg-warning-subtle text-dark fw-bold">
                    <i class="fas fa-clock text-danger me-1"></i>
                    ملاحظة: يوجد مبالغ مقيدة وغير مسددة بقيمة ({{ number_format($summary['total_unpaid'], 2) }} ج.م) — تضاف فور ترحيل السداد.
                </td>
            </tr>
            @endif
        </tfoot>
    </table>

    <!-- التوقيعات الرسمية المعتمدة (تتسع داخل نفس الصفحة عبر جدول متجاوب العرض الثابت) -->
    <div class="signatures-section">
        @php
            $signatures = (isset($signatures) && $signatures->isNotEmpty())
                ? $signatures
                : \App\Models\ReportSignature::getSignaturesFor(\App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS);
        @endphp
        @if($signatures->isNotEmpty())
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS])
        @else
            <table class="print-signatures-table w-100 text-center" style="width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 6px 0; border: none; margin: 0 auto;">
                <tbody>
                    <tr>
                        <td style="vertical-align: top; text-align: center; padding: 2px 4px; border: none;">
                            <div class="fw-bold text-dark" style="font-size: 8.5pt; line-height: 1.3; word-break: break-word;">إعداد ومراجعة الاشتراكات</div>
                            <div style="height: 1.3em;"></div>
                            <div style="border-bottom: 1.5px dotted #333333; width: 82%; margin: 6px auto 0; height: 1px;"></div>
                        </td>
                        <td style="vertical-align: top; text-align: center; padding: 2px 4px; border: none;">
                            <div class="fw-bold text-dark" style="font-size: 8.5pt; line-height: 1.3; word-break: break-word;">المراجع المالي الداخلي</div>
                            <div style="height: 1.3em;"></div>
                            <div style="border-bottom: 1.5px dotted #333333; width: 82%; margin: 6px auto 0; height: 1px;"></div>
                        </td>
                        <td style="vertical-align: top; text-align: center; padding: 2px 4px; border: none;">
                            <div class="fw-bold text-dark" style="font-size: 8.5pt; line-height: 1.3; word-break: break-word;">مدير الصندوق / رئيس مجلس الإدارة</div>
                            <div style="height: 1.3em;"></div>
                            <div style="border-bottom: 1.5px dotted #333333; width: 82%; margin: 6px auto 0; height: 1px;"></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        @endif
    </div>
</div>

</body>
</html>
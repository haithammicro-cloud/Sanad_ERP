@php
    $brand = $brand ?? \App\Services\Reports\ReportBrand::current();
    $paper = config('reports.paper', [
        'format' => 'A4',
        'margin_top' => 38,
        'margin_bottom' => 25,
        'margin_side' => 12,
    ]);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'تقرير رسمي' }}</title>
    <style>
        @page {
            header: html_reportHeader;
            footer: html_reportFooter;
            margin-top: {{ $paper['margin_top'] ?? 38 }}mm;
            margin-bottom: {{ $paper['margin_bottom'] ?? 25 }}mm;
            margin-left: {{ $paper['margin_side'] ?? 12 }}mm;
            margin-right: {{ $paper['margin_side'] ?? 12 }}mm;
        }

        body {
            font-family: '{{ $brand->fontFamily }}', 'cairo', sans-serif;
            direction: rtl;
            text-align: right;
            color: {{ $brand->text }};
            font-size: 9.5pt;
            line-height: 1.45;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }

        /* تنسيق الجداول */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 12px;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tfoot {
            display: table-footer-group;
        }

        .data-table th {
            background-color: {{ $brand->headerBg }};
            color: {{ $brand->headerText }};
            font-weight: bold;
            font-size: 8.5pt;
            padding: 6px 8px;
            border: 1px solid {{ $brand->primary }};
            text-align: center;
            vertical-align: middle;
            page-break-inside: avoid;
        }

        .data-table td {
            font-size: 8.5pt;
            padding: 5px 7px;
            border: 1px solid {{ $brand->border }};
            vertical-align: middle;
            page-break-inside: avoid;
        }

        .data-table tbody tr:nth-child(even) td {
            background-color: {{ $brand->zebra }};
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        /* صفوف الإجماليات */
        .totals-row td,
        .totals-row th {
            background-color: #E2E8F0 !important;
            color: {{ $brand->text }} !important;
            font-weight: bold !important;
            font-size: 9pt !important;
            border-top: 2px solid {{ $brand->primary }} !important;
            border-bottom: 2px solid {{ $brand->primary }} !important;
        }

        /* كتلة العنوان والبيانات الوصفية */
        .title-block {
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 1px solid {{ $brand->border }};
        }

        .report-title {
            font-size: 14pt;
            font-weight: bold;
            color: {{ $brand->primary }};
            margin: 0 0 4px 0;
            text-align: center;
        }

        .report-subtitle {
            font-size: 9.5pt;
            color: {{ $brand->secondary }};
            text-align: center;
            margin-bottom: 8px;
        }

        .meta-table td {
            font-size: 8pt;
            color: {{ $brand->muted }};
            padding: 2px 4px;
            border: none;
        }

        /* العناوين الفرعية والأقسام */
        .section-header {
            font-size: 10.5pt;
            font-weight: bold;
            color: {{ $brand->primary }};
            border-bottom: 1.5px solid {{ $brand->primary }};
            padding-bottom: 4px;
            margin-top: 14px;
            margin-bottom: 8px;
        }

        /* كروت الملخص */
        .summary-card {
            border: 1px solid {{ $brand->border }};
            background-color: #FAFAFA;
            padding: 8px;
            text-align: center;
        }

        .summary-card-title {
            font-size: 8pt;
            color: {{ $brand->muted }};
            margin-bottom: 4px;
        }

        .summary-card-value {
            font-size: 11pt;
            font-weight: bold;
            color: {{ $brand->primary }};
        }

        /* كتلة التوقيعات */
        .signatures-table {
            width: 100%;
            margin-top: 20px;
            border: none;
            page-break-inside: avoid;
        }

        .signatures-table td {
            border: none;
            text-align: center;
            vertical-align: top;
            padding: 4px 6px;
        }

        /* فئات المحاذاة والتنسيق */
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .font-money { text-align: right; font-weight: bold; }
        .font-num { text-align: center; }
        .text-success { color: {{ $brand->ok }}; }
        .text-danger { color: {{ $brand->danger }}; }
        .text-warning { color: {{ $brand->warn }}; }
        .text-muted { color: {{ $brand->muted }}; }
        .fw-bold { font-weight: bold; }
        .no-break { page-break-inside: avoid; }
    </style>
</head>
<body>

    <!-- ترويسة الصفحة المتكررة آلياً -->
    <htmlpageheader name="reportHeader">
        <table class="report-header-table" width="100%" style="border-collapse: collapse; margin-bottom: 6px;">
            <tr>
                <td style="width: 55%; text-align: right; vertical-align: middle;">
                    <div style="font-size: 11.5pt; font-weight: bold; color: {{ $brand->primary }};">{{ $brand->name }}</div>
                    <div style="font-size: 9pt; color: {{ $brand->secondary }}; margin-top: 2px;">{{ $brand->authority }}</div>
                    @if($brand->decree)
                        <div style="font-size: 7.5pt; color: {{ $brand->muted }}; margin-top: 1px;">{{ $brand->decree }}</div>
                    @endif
                </td>
                <td style="width: 15%; text-align: center; vertical-align: middle;">
                    @if(!empty($brand->logoPath) && file_exists($brand->logoPath))
                        <img src="{{ $brand->logoPath }}" style="height: 50px; max-width: 110px;" />
                    @endif
                </td>
                <td style="width: 30%; text-align: left; vertical-align: middle; font-size: 7.5pt; color: {{ $brand->muted }};">
                    <div>{{ $brand->supervisory }}</div>
                    <div>نظام سند المالي والمحاسبي</div>
                    @if(!empty($reportCode))
                        <div style="font-weight: bold; color: {{ $brand->primary }}; margin-top: 2px;">كود: {{ $reportCode }}</div>
                    @endif
                </td>
            </tr>
        </table>
        <div style="border-bottom: 2px solid {{ $brand->primary }}; margin-bottom: 6px;"></div>
    </htmlpageheader>

    <!-- تذييل الصفحة المتكرر آلياً مع دعم الرقم المسلسل ورمز QR ورمز التحقق -->
    <htmlpagefooter name="reportFooter">
        <div style="border-top: 1px solid {{ $brand->border }}; margin-bottom: 3px;"></div>
        <table width="100%" style="border-collapse: collapse; font-size: 7.5pt; color: {{ $brand->muted }};">
            <tr>
                <td style="width: 45%; text-align: right; vertical-align: middle;">
                    @if(!empty($serialNo))
                        <div>رقم الوثيقة الرسمي: <strong style="color: {{ $brand->text }}; font-family: monospace;">{{ $serialNo }}</strong></div>
                        @if(!empty($verificationCode))
                            <div style="font-size: 6.8pt; color: {{ $brand->muted }};">كود التحقق الرقمي: <span style="font-family: monospace; color: {{ $brand->primary }}; font-weight: bold;">{{ $verificationCode }}</span></div>
                        @endif
                    @elseif(!empty($referenceNumber))
                        <span>رقم مرجعي: <strong style="color: {{ $brand->text }};">{{ $referenceNumber }}</strong></span>
                    @else
                        <span>وثيقة مالية رسمية صادرة آلياً — {{ $brand->name }}</span>
                    @endif
                </td>
                <td style="width: 25%; text-align: center; font-weight: bold; color: {{ $brand->text }}; vertical-align: middle;">
                    صفحة {PAGENO} من {nbpg}
                </td>
                <td style="width: 30%; text-align: left; vertical-align: middle;">
                    <table style="border: none; margin: 0; padding: 0; width: 100%;">
                        <tr>
                            <td style="border: none; padding: 0; text-align: left; vertical-align: middle; font-size: 7.5pt; color: {{ $brand->muted }};">
                                <div>طُبع في: {{ \App\Support\Reports\Format::date(\Carbon\Carbon::now(), 'Y-m-d H:i') }}</div>
                                @if(!empty($issuedBy))
                                    <div>بواسطة: {{ $issuedBy }}</div>
                                @endif
                            </td>
                            @if(!empty($verifyUrl) && config('reports.verification.enabled', true))
                                <td style="border: none; padding: 0 0 0 5px; width: 32px; text-align: left; vertical-align: middle;">
                                    <barcode code="{{ $verifyUrl }}" type="QR" size="0.75" error="M" disableborder="1" />
                                </td>
                            @endif
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </htmlpagefooter>

    <sethtmlpageheader name="reportHeader" page="ALL" value="on" show-this-page="1" />
    <sethtmlpagefooter name="reportFooter" page="ALL" value="on" show-this-page="1" />

    <!-- كتلة عنوان التقرير وفترة الاستخراج -->
    <div class="title-block">
        <div class="report-title">{{ $title ?? 'تقرير رسمي' }}</div>
        @if(!empty($subtitle))
            <div class="report-subtitle">{{ $subtitle }}</div>
        @endif

        <table class="meta-table" width="100%">
            <tr>
                <td style="width: 33%; text-align: right;">
                    <strong>تاريخ الإصدار:</strong> {{ $issueDate ?? \App\Support\Reports\Format::date(\Carbon\Carbon::now()) }}
                </td>
                <td style="width: 34%; text-align: center;">
                    @if(!empty($periodText))
                        <strong>الفترة:</strong> {{ $periodText }}
                    @endif
                </td>
                <td style="width: 33%; text-align: left;">
                    <strong>أصدره:</strong> {{ $issuedBy ?? (auth()->user()?->name ?? 'مدير النظام') }}
                </td>
            </tr>
        </table>
    </div>

    <!-- المحتوى الرئيسي للتقرير -->
    <div class="report-content">
        @yield('content')
        {{ $slot ?? '' }}
    </div>

    <!-- كتلة التوقيعات المعتمدة -->
    @hasSection('signatures')
        @yield('signatures')
    @else
        @if(!isset($hideSignatures) || ! $hideSignatures)
            <x-report.signatures :department="$department ?? 'general'" />
        @endif
    @endif

</body>
</html>

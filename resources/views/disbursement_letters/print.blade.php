<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $rendered['title'] }} - {{ $beneficiary }}</title>
    <meta name="print-title" content="{{ $rendered['title'] }} - {{ $beneficiary }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @page { size: A4 portrait; margin: 10mm 12mm; }
        body {
            font-family: 'Cairo', 'Tajawal', Tahoma, sans-serif;
            background: #f1f5f9;
            color: #000000;
            font-size: 11.5pt;
            line-height: 1.65;
        }
        .sheet {
            max-width: 210mm;
            margin: 15px auto;
            background: #ffffff;
            padding: 20px 26px;
            border: 1.5px solid #000000;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }
        .letter-header {
            border-bottom: 2px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .letter-subject {
            background: #f8fafc;
            border: 1px solid #000000;
            padding: 8px 14px;
            font-weight: 800;
            margin-bottom: 16px;
        }
        .letter-body-box {
            border: 1px solid #cbd5e1;
            padding: 16px 20px;
            border-radius: 4px;
            background: #ffffff;
            text-align: justify;
            margin-bottom: 16px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .summary-table th, .summary-table td {
            border: 1px solid #000000;
            padding: 7px 10px;
            font-size: 10.5pt;
        }
        .summary-table th {
            background: #f1f5f9;
            width: 22%;
            font-weight: 800;
        }
        @media print {
            body { background: #ffffff !important; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .sheet { margin: 0; padding: 0; border: none; box-shadow: none; max-width: 100%; width: 100%; }
            .letter-subject, .summary-table th { background: #f1f5f9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="container py-2 text-center no-print">
    <div class="d-inline-flex gap-2 bg-white p-2 rounded shadow-sm border">
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4">
            <i class="fas fa-print me-1"></i> طباعة الخطاب الرسمي (A4)
        </button>
        <a href="{{ route('disbursement_letters.index', ['template_id' => $template->id]) }}" class="btn btn-outline-secondary fw-bold">
            العودة لخطابات الصرف
        </a>
    </div>
</div>

<div class="sheet">
    <div class="text-center fw-bold mb-2" style="font-size: 13pt;">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

    <div class="row align-items-center letter-header">
        <div class="col-8">
            <div class="fw-bold" style="font-size: 12.5pt;">{{ fund_name() }}</div>
            <div class="small fw-bold">{{ fund_entity() ?: 'الهيئة العامة للطرق والكباري' }} — {{ fund_decree() }}</div>
            <div class="small text-muted">الإدارة المالية والحسابات</div>
        </div>
        <div class="col-4 text-end small">
            <div>المرجع: <strong class="font-monospace">{{ $reference }}</strong></div>
            <div>التاريخ: <strong class="font-monospace">{{ $letterDate }}</strong></div>
        </div>
    </div>

    <div class="text-center mb-3">
        <h4 class="fw-bold text-decoration-underline mb-1">{{ $rendered['title'] }}</h4>
    </div>

    @if(!empty($rendered['addressee']))
        <div class="fw-bold mb-2" style="font-size: 12pt;">{{ $rendered['addressee'] }}</div>
    @endif

    @if(!empty($rendered['subject_line']))
        <div class="letter-subject">{{ $rendered['subject_line'] }}</div>
    @endif

    <div class="letter-body-box">
        <p class="mb-3" style="white-space: pre-line;">{{ $rendered['preamble_text'] }}</p>

        @if(!empty($extraDetails))
            <div class="p-2 border rounded bg-light small mt-2" style="white-space: pre-line;">{{ $extraDetails }}</div>
        @endif

        @if(!empty($rendered['closing_text']))
            <p class="fw-bold mt-3 mb-0" style="white-space: pre-line;">{{ $rendered['closing_text'] }}</p>
        @endif
    </div>

    <table class="summary-table">
        <tr>
            <th>المستفيد / المخاطب</th>
            <td class="fw-bold">{{ $beneficiary }}</td>
            <th>البند / النوع</th>
            <td>{{ $itemName }}</td>
        </tr>
        <tr>
            <th>المبلغ الإجمالي</th>
            <td class="fw-bold font-monospace">{{ number_format($amount, 2) }} ج.م</td>
            <th>الفترة</th>
            <td>{{ $period }}</td>
        </tr>
        <tr>
            <th>المبلغ كتابةً</th>
            <td colspan="3" class="fw-bold">{{ $amount > 0 ? \App\Services\TafqeetService::inWords($amount) : '---' }}</td>
        </tr>
    </table>

    @include('partials.print_signatures', ['department' => $department])
</div>

</body>
</html>

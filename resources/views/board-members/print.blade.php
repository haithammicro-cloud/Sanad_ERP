<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>السجل التاريخي لأعضاء مجلس الإدارة - صندوق التأمين الخاص</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body {
            font-family: 'Amiri', 'Tajawal', serif;
            background-color: #f8fafc;
            color: #111827;
            padding: 20px;
            font-size: 13pt;
            line-height: 1.6;
        }
        .print-container {
            max-width: 1100px;
            margin: 0 auto;
            background: #fff;
            padding: 30px 40px;
            border: 2px solid #000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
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
        .register-title {
            text-align: center;
            font-size: 17pt;
            font-weight: bold;
            background: #f1f5f9;
            border: 1px solid #000;
            padding: 6px 15px;
            margin: 15px 0 20px;
        }
        .table-custom {
            width: 100%;
            border-collapse: collapse;
            font-size: 11pt;
        }
        .table-custom th, .table-custom td {
            border: 1px solid #000 !important;
            padding: 6px 8px;
            text-align: center;
            vertical-align: middle;
        }
        .table-custom th {
            background-color: #f3f4f6 !important;
            font-weight: bold;
        }
        .signature-table td {
            padding: 30px 10px 5px;
            text-align: center;
            vertical-align: top;
            font-weight: bold;
            font-size: 12pt;
        }
        @media print {
            * { box-sizing: border-box; }
            body {
                background: #fff;
                padding: 0;
                font-size: 10.5pt;
            }
            .print-container {
                border: 2px solid #000;
                padding: 12px 16px;
                max-width: 100%;
                width: 100%;
                box-shadow: none;
                overflow: visible !important;
            }
            .table-responsive { overflow: visible !important; }
            tr, .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .no-print {
                display: none !important;
            }
            @page {
                size: A4 landscape;
                margin: 10mm 12mm;
            }
        }
    </style>
</head>
<body>

    <!-- Controls -->
    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary px-4 fw-bold shadow-sm me-2">
            🖨️ طباعة السجل الرسمي
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary px-3">
            إغلاق النافذة
        </button>
    </div>

    <div class="print-container">
        <!-- Header -->
        <div class="official-header">
            <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <div class="row align-items-center">
                <div class="col-8">
                    <h5 class="fw-bold mb-1">جمهورية مصر العربية</h5>
                    <h6 class="fw-bold mb-1">الهيئة العامة للطرق والكباري</h6>
                    <h6 class="fw-bold mb-0 text-primary">صندوق التأمين الخاص للعاملين بالهيئة (قرار وزاري 548 لسنة 1994)</h6>
                </div>
                <div class="col-4 text-start">
                    <div class="small fw-bold">سجل مجلس الإدارة الرسمي</div>
                    <div class="small text-muted">تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
                    <div class="small text-muted">إجمالي المقيدين: {{ $members->count() }} عضو</div>
                </div>
            </div>
        </div>

        <!-- Title -->
        <div class="register-title">
            السجل التاريخي لأعضاء مجلس إدارة الصندوق منذ التأسيس
        </div>

        <!-- Table -->
        <table class="table-custom mb-4">
            <thead>
                <tr>
                    <th style="width: 35px;">م</th>
                    <th style="width: 170px;">اسم العضو</th>
                    <th style="width: 125px;">الرقم القومي</th>
                    <th style="width: 130px;">المنصب بالمجلس</th>
                    <th>الصلاحيات والاختصاصات الممنوحة</th>
                    <th style="width: 130px;">الدورة / القرار</th>
                    <th style="width: 90px;">تاريخ البداية</th>
                    <th style="width: 90px;">تاريخ النهاية</th>
                    <th style="width: 65px;">الحالة</th>
                </tr>
            </thead>
            <tbody>
                @forelse($members as $index => $item)
                <tr>
                    <td>{{ $item->order_index ?: ($index + 1) }}</td>
                    <td class="text-start fw-bold">
                        {{ $item->name }}
                        @if($item->member_id)
                            <small class="d-block text-muted" style="font-size: 8.5pt;">عضو كود: {{ $item->member?->code ?? $item->member_id }}</small>
                        @endif
                    </td>
                    <td class="font-monospace fw-bold">{{ $item->national_id ?: '-' }}</td>
                    <td class="fw-bold">{{ $item->position }}</td>
                    <td class="text-start" style="font-size: 10pt;">
                        @if($item->authorities)
                            <div>{{ $item->authorities }}</div>
                        @endif
                        @if(!empty($item->permissions))
                            <div class="text-secondary small">{{ implode(' • ', $item->permissions) }}</div>
                        @endif
                        @if(!$item->authorities && empty($item->permissions))
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td style="font-size: 9.5pt;">
                        {{ $item->term_name ?: '' }}
                        @if($item->appointment_decision)
                            <div class="text-muted small">{{ $item->appointment_decision }}</div>
                        @endif
                    </td>
                    <td class="font-monospace" style="font-size: 10pt;">{{ $item->start_date ? $item->start_date->format('Y-m-d') : '-' }}</td>
                    <td class="font-monospace" style="font-size: 10pt;">
                        {{ $item->end_date ? $item->end_date->format('Y-m-d') : 'مستمر' }}
                    </td>
                    <td>
                        {{ $item->is_active ? 'نشط' : 'سابق' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="py-4 text-center text-muted">لا توجد بيانات مقيدة في السجل التاريخي.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Signatures Section -->
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
    </div>

</body>
</html>

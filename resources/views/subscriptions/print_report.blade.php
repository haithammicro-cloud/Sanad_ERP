<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>اشتراكات - شهر {{ $month }} لسنة {{ $year }}</title>
    <meta name="print-title" content="اشتراكات - شهر {{ $month }} لسنة {{ $year }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <style>
        body { font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif; background-color: #fff; }
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; }
            .summary-card { border: 2px solid #000 !important; }
        }
        .summary-card { border: 2px solid #dee2e6; padding: 20px; border-radius: 8px; margin-bottom: 25px; background-color: #f8f9fa; }
        .table-bordered th, .table-bordered td { border: 1px solid #333 !important; vertical-align: middle; }
    </style>
</head>
<body onload="window.print()">
    <div class="container-fluid py-4 px-4">
        
        <!-- ترويسة التقرير -->
        <div class="text-center mb-4">
            <h2 class="fw-bold mb-1">نظام سند المالي</h2>
            <h4 class="fw-bold text-decoration-underline mb-2">التقرير الإحصائي المُجمّع للاشتراكات الشهرية</h4>
            <h5 class="fw-bold text-primary">عن شهر: {{ $month }} لسنة {{ $year }}</h5>
        </div>

        <!-- إحصائيات عامة -->
        <div class="row summary-card text-center mb-4 mx-0 shadow-sm justify-content-center">
            <div class="col-4 border-end border-dark">
                <span class="d-block fw-bold fs-5 text-muted">إجمالي عدد الأعضاء المشتركين</span>
                <span class="fs-3 fw-bold text-dark mt-2 d-block">{{ $overall['total_members'] }} عضو</span>
            </div>
            <div class="col-4">
                <span class="d-block fw-bold fs-5 text-muted">إجمالي مبالغ الاشتراكات</span>
                <span class="fs-3 fw-bold text-dark mt-2 d-block">{{ number_format($overall['total_amount'], 2) }} ج.م</span>
            </div>
        </div>

        <!-- الجدول التجميعي (البنود وأعداد الأعضاء) -->
        <table class="table table-bordered table-striped text-center align-middle mt-4">
            <thead class="table-dark">
                <tr>
                    <th>م</th>
                    <th>نوع الاشتراك</th>
                    <th>بند الاشتراك</th>
                    <th>عدد الأعضاء المسجلين</th>
                    <th>إجمالي المبلغ (ج.م)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($summaryItems as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="fw-bold">{{ $item->type_name ?? 'غير محدد' }}</td>
                    <td class="fw-bold">{{ $item->detail_name ?? 'غير محدد' }}</td>
                    <td>
                        <span class="badge bg-primary fs-6">{{ $item->members_count }} عضو</span>
                    </td>
                    <td class="fw-bold text-success fs-5">{{ number_format($item->total_amount, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-4 text-muted fw-bold fs-5">لا توجد بيانات اشتراكات مسجلة لهذا الشهر.</td>
                </tr>
                @endforelse
            </tbody>
            @if($summaryItems->count() > 0)
            <tfoot class="table-light">
                <tr>
                    <th colspan="3" class="text-start px-4 fs-5">الإجمالي الكلي:</th>
                    <th class="fs-5">{{ $overall['total_members'] }} عضو</th>
                    <th class="fs-5 text-danger">{{ number_format($overall['total_amount'], 2) }}</th>
                </tr>
            </tfoot>
            @endif
        </table>
        
        <!-- مساحة التوقيعات الرسمية المعتمدة لقسم الاشتراكات -->
        @include('partials.print_signatures', ['department' => 'subscriptions'])

        <!-- أزرار التحكم -->
        <div class="text-center mt-5 no-print">
            <button class="btn btn-primary px-4 fw-bold" onclick="window.print()">🖨️ طباعة التقرير</button>
            <button class="btn btn-secondary px-4 fw-bold" onclick="window.close()">❌ إغلاق الصفحة</button>
        </div>
        
    </div>
</body>
</html>
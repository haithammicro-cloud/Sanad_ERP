<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مذكرة مطابقة وفروق استقطاعات الرواتب - شهر {{ $month }}/{{ $year }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body {
            font-family: 'Amiri', 'Tajawal', serif;
            background-color: #f8fafc;
            color: #111827;
            padding: 20px;
            font-size: 13pt;
        }
        .report-container {
            max-width: 1100px;
            margin: 0 auto;
            background: #fff;
            padding: 30px 40px;
            border: 2px solid #000;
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
        .table th, .table td {
            padding: 6px 8px;
            vertical-align: middle;
            font-size: 11pt;
        }
        .signature-table td {
            padding: 15px 10px 5px;
            text-align: center;
            vertical-align: top;
            font-size: 12pt;
        }
        @media print {
            body { background: #fff; padding: 0; font-size: 11pt; }
            .report-container { border: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
            🖨️ طباعة المذكرة الرسمية (A4 بالعرض)
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4 ms-2">
            إغلاق
        </button>
    </div>

    <div class="report-container">
        <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

        <div class="official-header">
            <div class="row align-items-center">
                <div class="col-8">
                    <div class="fw-bold fs-6">جمهورية مصر العربية - الهيئة العامة للرقابة المالية</div>
                    <div class="fw-bold fs-5">صندوق التأمين الخاص للعاملين</div>
                    <div class="small text-muted">إدارة الحسابات العامة وشؤون الاشتراكات والقروض</div>
                </div>
                <div class="col-4 text-start">
                    <div class="border p-2 text-center bg-light">
                        <div class="small fw-bold">تقرير المطابقة الشهرية</div>
                        <div class="small text-muted">التاريخ: {{ date('Y/m/d') }}</div>
                        <div class="small text-muted">شهر الاستحقاق: <strong>{{ $month }} / {{ $year }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center my-3 py-2 bg-light border border-dark">
            <h4 class="fw-bold mb-0 text-dark">
                @if(($stream ?? 'all') == 'subscriptions')
                    مذكرة استقطاعات الاشتراكات الشهرية
                    {{ !empty($selectedType) ? ' - ' . $selectedType->name : '' }}
                    {{ !empty($selectedDetail) ? " ({$selectedDetail->name})" : '' }}
                @elseif(($stream ?? 'all') == 'loans')
                    مذكرة استقطاعات أقساط قروض وسلف الأعضاء
                @else
                    مذكرة مطابقة وفروق استقطاعات الرواتب الشهرية (الاشتراكات وأقساط القروض)
                @endif
            </h4>
            <div class="small text-muted mt-1">
                عن شهر: {{ $month }} لسنة {{ $year }}
                @if(!empty($departmentFilter))
                    — الإدارة: {{ $departmentFilter }}
                @endif
                @if(!empty($statusFilter))
                    — تصفية الحالة: {{ $statusFilter }}
                @endif
            </div>
        </div>

        <!-- ملخص مالي تنفيذي -->
        <div class="row g-2 mb-3 text-center">
            <div class="col-3">
                <div class="border p-2 bg-light">
                    <div class="small text-muted">إجمالي المطالبات المستحقة</div>
                    <strong class="fs-6">{{ number_format($summary['total_expected'], 2) }} ج.م</strong>
                </div>
            </div>
            <div class="col-3">
                <div class="border p-2 bg-light">
                    <div class="small text-muted">إجمالي المحصل الفعلي</div>
                    <strong class="fs-6 text-success">{{ number_format($summary['total_paid'], 2) }} ج.م</strong>
                </div>
            </div>
            <div class="col-3">
                <div class="border p-2 bg-light">
                    <div class="small text-muted">إجمالي العجز (حـ/ 1205)</div>
                    <strong class="fs-6 text-danger">{{ number_format($summary['total_deficit'], 2) }} ج.م</strong>
                </div>
            </div>
            <div class="col-3">
                <div class="border p-2 bg-light">
                    <div class="small text-muted">إجمالي الزيادة (حـ/ 2205)</div>
                    <strong class="fs-6 text-warning">{{ number_format($summary['total_surplus'], 2) }} ج.م</strong>
                </div>
            </div>
        </div>

        <!-- جدول تفاصيل المطابقة -->
        <table class="table table-bordered table-striped text-center align-middle mb-4">
            <thead class="table-dark">
                <tr>
                    <th style="width: 35px;">#</th>
                    <th class="text-start">اسم العضو</th>
                    <th>الرقم القومي</th>
                    <th>جهة العمل</th>
                    <th>حالة الإجازة</th>
                    
                    @if(($stream ?? 'all') !== 'loans')
                        <th>مطلوب اشتراك</th>
                        <th>محصل اشتراك</th>
                    @endif

                    @if(($stream ?? 'all') !== 'subscriptions')
                        <th>مطلوب قسط</th>
                        <th>محصل قسط</th>
                    @endif

                    <th>إجمالي المستحق</th>
                    <th>إجمالي المحصل</th>
                    <th>الفرق</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="text-start fw-bold">{{ $row['member']->name }}</td>
                        <td class="font-monospace">{{ $row['member']->national_id ?: '---' }}</td>
                        <td>{{ $row['member']->department ?: 'عام' }}</td>
                        <td>
                            @if($row['is_seconded'])
                                <span class="badge bg-warning text-dark">إجازة / إعارة</span>
                            @else
                                <span class="small text-muted">-</span>
                            @endif
                        </td>

                        @if(($stream ?? 'all') !== 'loans')
                            <td>{{ number_format($row['expected_sub'], 2) }}</td>
                            <td>{{ number_format($row['paid_sub'], 2) }}</td>
                        @endif

                        @if(($stream ?? 'all') !== 'subscriptions')
                            <td>{{ number_format($row['expected_loan'], 2) }}</td>
                            <td>{{ number_format($row['paid_loan'], 2) }}</td>
                        @endif

                        <td class="fw-bold">{{ number_format($row['total_expected'], 2) }}</td>
                        <td class="fw-bold text-success">{{ number_format($row['total_paid'], 2) }}</td>
                        <td class="fw-bold font-monospace" dir="ltr">
                            {{ $row['diff'] > 0 ? '+' : '' }}{{ number_format($row['diff'], 2) }}
                        </td>
                        <td>
                            @if($row['status'] == 'match')
                                <span class="text-success fw-bold">مطابق</span>
                            @elseif($row['status'] == 'deficit')
                                <span class="text-danger fw-bold">عجز</span>
                            @elseif($row['status'] == 'surplus')
                                <span class="text-warning fw-bold">زيادة</span>
                            @elseif($row['status'] == 'unpaid')
                                <span class="text-danger fw-bold">غير مسدد</span>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- إقرارات وتوقيعات الاعتماد -->
        <div class="mt-4 pt-2">
            <div class="small text-muted mb-2 text-justify">
                <strong>إقرار:</strong> تم إجراء المطابقة المحاسبية لأجور واستقطاعات الشهر المذكور بعاليه وفقاً لكشوف المرتبات المعتمدة ودفاتر الصندوق، وتتم تسوية فروق العجز والزيادة دفترياً ومحاسبياً طبقاً لأحكام اللائحة التنفيذية.
            </div>

            @include('partials.print_signatures', ['department' => 'subscriptions'])

            <div class="text-center mt-3 pt-2 border-top small text-muted">
                صندوق التأمين الخاص للعاملين — وثيقة مطابقة وتسوية رسمية — مستخرجة إلكترونياً بتاريخ {{ date('Y/m/d H:i') }}
            </div>
        </div>
    </div>

</body>
</html>

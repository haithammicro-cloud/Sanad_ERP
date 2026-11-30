<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير حصر الإجازات بدون مرتب وموقف سداد الاشتراكات - صندوق التأمين الخاص</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @page { 
            size: A4 landscape; 
            margin: 8mm 6mm 8mm 6mm; 
        }

        body { 
            font-family: 'Tajawal', sans-serif; 
            background-color: #f8fafc; 
            font-size: 11px; 
            color: #000000; 
            line-height: 1.3;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .report-container { 
            max-width: 297mm; 
            margin: 0 auto; 
            background: #ffffff; 
            padding: 14px 18px; 
            border: 1px solid #000000;
        }

        .table {
            color: #000000 !important;
            border-color: #000000 !important;
            margin-bottom: 6px !important;
        }

        .table-bordered th, 
        .table-bordered td {
            border: 1px solid #000000 !important;
            vertical-align: middle;
            padding: 4px 6px !important;
            font-size: 11px;
        }

        .table thead th { 
            background-color: #f1f3f5 !important; 
            color: #000000 !important; 
            font-weight: 800 !important; 
            text-align: center;
        }

        .summary-card {
            border: 1.5px solid #000000;
            padding: 6px 10px;
            background-color: #fafafa;
            border-radius: 4px;
        }

        .signatures-section {
            margin-top: 15px;
            page-break-inside: avoid;
        }

        @media print {
            body { 
                background-color: #ffffff !important; 
                padding: 0 !important; 
            }
            .report-container { 
                border: none !important; 
                box-shadow: none !important; 
                padding: 0 !important; 
                max-width: 100% !important; 
            }
            .d-print-none { 
                display: none !important; 
            }
        }
    </style>
</head>
<body>

    <!-- شريط الإجراءات والتحكم الطباعي -->
    <div class="d-print-none py-2 px-3 bg-dark text-white mb-3 shadow-sm">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <div class="fw-bold">
                <i class="fas fa-file-invoice-dollar text-warning me-2"></i> تقرير حصر الأعضاء القائمين بإجازات بدون مرتب وموقف سداد الاشتراكات
            </div>
            <div class="d-flex gap-2">
                <button type="button" onclick="window.print()" class="btn btn-sm btn-warning fw-bold px-3">
                    <i class="fas fa-print me-1"></i> طباعة التقرير (Ctrl + P)
                </button>
                <a href="{{ route('unpaid_leaves.index') }}" class="btn btn-sm btn-outline-light px-3">
                    <i class="fas fa-arrow-right me-1"></i> العودة للسجل
                </a>
            </div>
        </div>
    </div>

    <div class="report-container">
        <!-- ترويسة التقرير الرسمية -->
        <table class="w-100 mb-3 border-0">
            <tr>
                <td style="width: 32%; text-align: right; vertical-align: top; line-height: 1.4;">
                    <div class="fw-bold fs-6">جمهورية مصر العربية</div>
                    <div class="fw-bold">وزارة النقل والمواصلات</div>
                    <div class="fw-bold">الهيئة العامة للطرق والكباري</div>
                    <div class="small text-muted">صندوق التأمين الخاص للعاملين بالهيئة (قرار 548 لسنة 1994)</div>
                </td>
                <td style="width: 36%; text-align: center; vertical-align: middle;">
                    <h5 class="fw-bold text-dark border-bottom border-2 border-dark pb-1 mb-1 d-inline-block">
                        تقرير حصر الإجازات بدون مرتب وموقف سداد الاشتراكات
                    </h5>
                    <div class="small fw-bold text-muted">وفقاً للمادتين (7) و (8) من لائحة النظام الأساسي للصندوق</div>
                </td>
                <td style="width: 32%; text-align: left; vertical-align: top; line-height: 1.4;">
                    <div><strong>تاريخ استخراج التقرير:</strong> {{ now()->format('Y/m/d - H:i') }}</div>
                    <div><strong>المستخدم المسئول:</strong> {{ auth()->user()->name ?? 'مسئول النظام' }}</div>
                    <div><strong>إجمالي السجلات المطابقة:</strong> {{ count($leaves) }} سجل</div>
                    @if(request('status') || request('year'))
                        <div class="badge bg-light text-dark border mt-1">
                            تصفية: 
                            {{ request('status') == 'paid' ? 'المسدد فقط' : (request('status') == 'partially_paid' ? 'المسدد جزئياً' : (request('status') == 'unpaid' ? 'غير المسدد' : '')) }}
                            {{ request('year') ? ' - لسنة ' . request('year') : '' }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        <!-- ملخص المؤشرات الإجمالية -->
        <div class="row g-2 mb-3 font-monospace">
            <div class="col-3">
                <div class="summary-card text-center">
                    <small class="text-muted d-block font-sans">إجمالي المطالبات المطلوبة</small>
                    <span class="fs-6 fw-bold text-primary">{{ number_format($metrics['total_required'], 2) }} ج.م</span>
                    <small class="text-muted d-block font-sans" style="font-size: 10px;">({{ $metrics['total_count'] }} طلب إجازة)</small>
                </div>
            </div>
            <div class="col-3">
                <div class="summary-card text-center">
                    <small class="text-muted d-block font-sans">إجمالي المحصل الفعلي</small>
                    <span class="fs-6 fw-bold text-success">{{ number_format($metrics['total_paid'], 2) }} ج.م</span>
                    <small class="text-success d-block font-sans" style="font-size: 10px;">({{ $metrics['paid_count'] }} مسدد بالكامل)</small>
                </div>
            </div>
            <div class="col-3">
                <div class="summary-card text-center">
                    <small class="text-muted d-block font-sans">إجمالي المتبقي قيد التحصيل</small>
                    <span class="fs-6 fw-bold text-danger">{{ number_format($metrics['total_remaining'], 2) }} ج.م</span>
                    <small class="text-danger d-block font-sans" style="font-size: 10px;">({{ $metrics['unpaid_count'] }} غير مسدد)</small>
                </div>
            </div>
            <div class="col-3">
                <div class="summary-card text-center">
                    <small class="text-muted d-block font-sans">السداد الجزئي (أقساط)</small>
                    <span class="fs-6 fw-bold text-dark">{{ $metrics['partial_count'] }} طلب</span>
                    <small class="text-muted d-block font-sans" style="font-size: 10px;">مسدد على دفعات</small>
                </div>
            </div>
        </div>

        <!-- جدول الحصر التفصيلي -->
        <div class="table-responsive">
            <table class="table table-bordered text-center align-middle mb-0 font-monospace">
                <thead>
                    <tr>
                        <th style="width: 3%;">م</th>
                        <th style="width: 10%;">رقم الطلب / القرار</th>
                        <th style="width: 17%; text-align: start;">بيانات العضو</th>
                        <th style="width: 12%;">الرقم القومي / الإدارة</th>
                        <th style="width: 12%;">فترة الإجازة</th>
                        <th style="width: 10%;">أجر الاشتراك / الفترات</th>
                        <th style="width: 10%;">إجمالي المطلوب</th>
                        <th style="width: 9%;">المسدد</th>
                        <th style="width: 9%;">المتبقي</th>
                        <th style="width: 8%;">حالة السداد</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaves as $index => $leave)
                    <tr>
                        <td class="fw-bold">{{ $index + 1 }}</td>
                        <td>
                            <span class="fw-bold text-primary">{{ $leave->request_number }}</span>
                            @if($leave->decision_number)
                                <div class="text-muted" style="font-size: 9.5px;">قرار: {{ $leave->decision_number }}</div>
                            @endif
                        </td>
                        <td class="text-start font-sans">
                            <div class="fw-bold text-dark">{{ $leave->member?->name ?? '---' }}</div>
                            <div class="text-muted font-monospace" style="font-size: 10px;">كود: {{ $leave->member?->code ?? '---' }}</div>
                        </td>
                        <td class="font-sans" style="font-size: 10px;">
                            <div>{{ $leave->member?->national_id ?? '---' }}</div>
                            <div class="text-muted">{{ $leave->member?->department?->name ?? 'غير محدد' }}</div>
                        </td>
                        <td>
                            <div>{{ \Carbon\Carbon::parse($leave->start_date)->format('Y/m/d') }}</div>
                            <div class="text-muted">إلى {{ \Carbon\Carbon::parse($leave->end_date)->format('Y/m/d') }}</div>
                            <span class="badge bg-light text-dark border mt-1" style="font-size: 9.5px;">
                                {{ $leave->total_months }} {{ $leave->total_months == 1 ? 'شهر' : 'شهور' }}
                            </span>
                        </td>
                        <td>
                            @if($leave->is_multi_period)
                                <span class="badge bg-secondary" style="font-size: 9.5px;">{{ count($leave->periods_breakdown) }} فترات أجور</span>
                                <div class="text-muted" style="font-size: 9px;">تدرج سنوي</div>
                            @else
                                <div>{{ number_format($leave->basic_salary, 2) }} ج.م</div>
                                <div class="text-muted" style="font-size: 9.5px;">({{ number_format($leave->contribution_percentage, 2) }}%)</div>
                            @endif
                        </td>
                        <td class="fw-bold text-dark">
                            {{ number_format($leave->total_required_amount, 2) }}
                            @if($leave->has_delay_penalty || $leave->has_investment_return)
                                <div class="text-muted" style="font-size: 9px;">
                                    @if($leave->has_delay_penalty) +غرامة @endif
                                    @if($leave->has_investment_return) +استثمار @endif
                                </div>
                            @endif
                        </td>
                        <td class="fw-bold text-success">
                            {{ number_format($leave->paid_amount, 2) }}
                            @if($leave->payments->count() > 0)
                                <div class="text-muted" style="font-size: 9px;">({{ $leave->payments->count() }} دفعة)</div>
                            @endif
                        </td>
                        <td class="fw-bold text-danger">
                            {{ number_format($leave->remaining_amount, 2) }}
                        </td>
                        <td>
                            @if($leave->payment_status === 'paid')
                                <span class="badge bg-success font-sans">مسدد بالكامل</span>
                            @elseif($leave->payment_status === 'partially_paid')
                                <span class="badge bg-warning text-dark font-sans">مسدد ({{ $leave->payment_percentage }}%)</span>
                            @else
                                <span class="badge bg-danger font-sans">غير مسدد</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4 font-sans">
                            لا توجد سجلات إجازة بدون مرتب مسجلة مطابقة للبحث أو التصفية الحالية.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="6" class="text-start pe-3 font-sans">المجموع الكلي لكافة الحالات المدرجة بالتقرير:</td>
                        <td class="text-dark">{{ number_format($metrics['total_required'], 2) }} ج.م</td>
                        <td class="text-success">{{ number_format($metrics['total_paid'], 2) }} ج.م</td>
                        <td class="text-danger">{{ number_format($metrics['total_remaining'], 2) }} ج.م</td>
                        <td>-</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- تذييل التوقيعات الرسمية -->
        <div class="signatures-section mt-4 pt-2">
            @include('partials.print_signatures', ['department' => 'subscriptions'])
        </div>
    </div>

</body>
</html>

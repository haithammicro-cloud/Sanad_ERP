<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إذن ومطالبة سداد اشتراكات إجازة بدون مرتب - {{ $leave->request_number }} - {{ $leave->member?->name ?? '' }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        /* ========================================================
           تنسيق طباعي اقتصادي رسمي عالي التباين محكم لصفحة واحدة (Single Page A4)
           Eco-Ink Black & White / High Density Layout
           ======================================================== */
        @page { 
            size: A4 portrait; 
            margin: 6mm 8mm 4mm 8mm; 
        }

        body { 
            font-family: 'Tajawal', sans-serif; 
            background-color: #f8fafc; 
            font-size: 10.5px; 
            color: #000000; 
            line-height: 1.3;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        
        .print-container { 
            max-width: 210mm; 
            margin: 0 auto; 
            background: #ffffff; 
            padding: 12px 16px; 
            border: 1px solid #000000;
        }

        /* الجداول الرسمية الاقتصادية المضغوطة لضمان عدم تجاوز الصفحة الواحدة */
        .table {
            color: #000000 !important;
            border-color: #000000 !important;
            margin-bottom: 4px !important;
        }
        .table-bordered th, 
        .table-bordered td {
            border: 1px solid #000000 !important;
            vertical-align: middle;
            padding: 2px 5px !important;
            font-size: 10.5px;
        }

        .table thead th,
        .table th { 
            background-color: #f1f3f5 !important; 
            color: #000000 !important; 
            font-weight: 800 !important; 
            text-align: center;
        }

        .section-header {
            background-color: #f1f3f5 !important;
            color: #000000 !important;
            font-weight: 800;
            padding: 2.5px 6px;
            border: 1px solid #000000;
            margin-top: 4px;
            margin-bottom: 3px;
            font-size: 11px;
        }

        .summary-box {
            border: 2px solid #000000;
            padding: 5px 8px;
            background-color: #ffffff;
            margin-top: 4px;
            margin-bottom: 4px;
        }

        .stamp-box {
            border: 1px dashed #000000;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 9.5px;
            color: #444444;
            background: #fafafa;
        }

        @media print {
            body { 
                background-color: #ffffff !important; 
                padding: 0 !important; 
                font-size: 11px !important;
            }
            .print-container { 
                border: none !important; 
                box-shadow: none !important; 
                padding: 0 !important; 
                max-width: 100% !important; 
                margin: 0 !important; 
                page-break-inside: avoid !important;
                page-break-after: avoid !important;
            }
            .d-print-none { 
                display: none !important; 
            }
            .page-break-avoid {
                page-break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

<div class="print-container">
    <!-- شريط الأزرار للطباعة والإغلاق -->
    <div class="d-print-none d-flex justify-content-between align-items-center mb-2 p-2 bg-light border rounded">
        <div>
            <span class="fw-bold text-dark"><i class="fas fa-file-invoice text-primary me-1"></i> إذن ومطالبة سداد اشتراكات إجازة بدون مرتب</span>
            <span class="text-muted small ms-2">| معتمد للطباعة الرسمية في صفحة واحدة A4</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-dark fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة الإذن فوراً
            </button>
            <button onclick="window.close()" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                إغلاق
            </button>
        </div>
    </div>

    <!-- الترويسة المؤسسية الرسمية -->
    <div class="d-flex justify-content-between align-items-center border-bottom border-2 border-dark pb-2 mb-2">
        <div class="text-start" style="line-height: 1.35;">
            <div class="fw-bold fs-6">{{ fund_entity() ?: 'الهيئة العامة للطرق والكباري' }}</div>
            <div class="fw-bold fs-6 text-dark">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين' }}</div>
            <div class="small fw-bold text-dark">المشأ بالقرار الوزاري رقم 548 لسنة 1994</div>
            <div class="text-muted" style="font-size: 10px;">إدارة الاشتراكات والتسويات التأمينية</div>
        </div>
        <div class="text-center">
            @if(fund_logo())
                <img src="{{ asset(fund_logo()) }}" alt="شعار الصندوق" style="max-height: 52px; max-width: 120px; filter: grayscale(100%);">
            @else
                <div class="border border-dark p-1 text-center" style="width: 65px; height: 50px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 10px;">
                    شعار الصندوق
                </div>
            @endif
        </div>
        <div class="text-end" style="line-height: 1.4;">
            <div class="fw-bold">رقم الطلب: <span class="font-monospace fs-6">{{ $leave->request_number }}</span></div>
            <div>تاريخ الإصدار: <span class="font-monospace fw-bold">{{ now()->format('Y/m/d') }}</span></div>
            <div>حالة السداد: 
                @if($leave->payment_status === 'paid')
                    <span class="fw-bold text-success">مسدد بالكامل</span>
                @elseif($leave->payment_status === 'partially_paid')
                    <span class="fw-bold">مسدد جزئياً ({{ $leave->payment_percentage }}%)</span>
                @else
                    <span class="fw-bold text-danger">مطالبة مفتوحة (غير مسدد)</span>
                @endif
            </div>
            @if($leave->decision_number)
                <div>قرار إداري: <span class="font-monospace fw-bold">{{ $leave->decision_number }}</span></div>
            @endif
        </div>
    </div>

    <!-- عنوان المستند -->
    <div class="text-center mb-2">
        <h5 class="fw-bold text-dark text-decoration-underline mb-0">
            إذن ومطالبة سداد اشتراكات تأمينية خلال فترة إجازة خاصة بدون مرتب
        </h5>
        <div class="text-muted" style="font-size: 10px;">
            إعمالاً للمادتين (7) و (8) من لائحة النظام الأساسي للصندوق (قرار وزير الاقتصاد 548 لسنة 1994)
        </div>
    </div>

    <!-- 1. بيانات العضو وفترة الإجازة (مدمجة في جدول واحد محكم) -->
    <div class="section-header">
        <i class="fas fa-user-check me-1"></i> أولاً: بيانات العضو وفترة الإجازة المصرح بها
    </div>
    <table class="table table-bordered table-sm mb-1">
        <tbody>
            <tr>
                <th style="width: 14%;">اسم العضو الرباعي</th>
                <td style="width: 36%;" class="fw-bold">{{ $leave->member?->name ?? '---' }}</td>
                <th style="width: 14%;">رقم العضوية (الكود)</th>
                <td style="width: 36%;" class="font-monospace fw-bold">{{ $leave->member?->code ?? '---' }}</td>
            </tr>
            <tr>
                <th>الرقم القومي (14 رقم)</th>
                <td class="font-monospace fw-bold">{{ $leave->member?->national_id ?? '---' }}</td>
                <th>جهة العمل / الإدارة</th>
                <td class="fw-bold">{{ $leave->member?->department?->name ?? 'الهيئة العامة للطرق والكباري' }}</td>
            </tr>
            <tr>
                <th>فترة الإجازة المصرح بها</th>
                <td class="font-monospace">
                    من <span class="fw-bold">{{ \Carbon\Carbon::parse($leave->start_date)->format('Y/m/d') }}</span> 
                    إلى <span class="fw-bold">{{ \Carbon\Carbon::parse($leave->end_date)->format('Y/m/d') }}</span>
                </td>
                <th>مدة الإجازة المحسوبة</th>
                <td class="fw-bold font-monospace">
                    {{ $leave->total_months }} {{ $leave->total_months == 1 ? 'شهر' : 'شهور' }}
                    <span class="text-muted font-sans fw-normal" style="font-size: 10px;">(جبر كسر الشهر الذي يتجاوز 15 يوماً وفق اللائحة)</span>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- 2. خطوات الاحتساب المالي واللائحي التفصيلي -->
    <div class="section-header">
        <i class="fas fa-calculator me-1"></i> ثانياً: تفصيل خطوات احتساب قيمة الاشتراكات والمطالبة المالية
    </div>
    @if($leave->is_multi_period)
    <!-- جدول الفترات المتعددة لتدرج الأجور السارية -->
    <table class="table table-bordered table-sm text-center mb-1">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 15%;">من تاريخ</th>
                <th style="width: 15%;">إلى تاريخ</th>
                <th style="width: 10%;">الشهور</th>
                <th style="width: 15%;">الأجر الخاضع</th>
                <th style="width: 10%;">النسبة</th>
                <th style="width: 15%;">الاشتراك الشهري</th>
                <th style="width: 15%;">إجمالي الفترة</th>
            </tr>
        </thead>
        <tbody class="font-monospace">
            @foreach($leave->periods_breakdown as $pIndex => $p)
            <tr>
                <td>{{ $pIndex + 1 }}</td>
                <td>{{ !empty($p['start_date']) ? \Carbon\Carbon::parse($p['start_date'])->format('Y/m/d') : '-' }}</td>
                <td>{{ !empty($p['end_date']) ? \Carbon\Carbon::parse($p['end_date'])->format('Y/m/d') : '-' }}</td>
                <td class="fw-bold">{{ $p['months_count'] ?? 1 }} شهر</td>
                <td class="fw-bold">{{ number_format($p['basic_salary'] ?? 0, 2) }} ج.م</td>
                <td>{{ number_format($p['contribution_percentage'] ?? 0, 2) }}%</td>
                <td>{{ number_format($p['monthly_amount'] ?? 0, 2) }} ج.م</td>
                <td class="fw-bold">{{ number_format($p['subtotal'] ?? 0, 2) }} ج.م</td>
            </tr>
            @endforeach
            <tr class="table-light fw-bold">
                <td colspan="3" class="text-start pe-2">المجموع الكلي لأصل الاشتراكات</td>
                <td>{{ $leave->total_months }} شهر</td>
                <td colspan="3">-</td>
                <td class="text-dark fs-6">{{ number_format($leave->base_amount, 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>

    <!-- ملخص تطبيق الغرامة وعائد الاستثمار على الإجمالي -->
    <table class="table table-bordered table-sm text-center mb-1">
        <thead>
            <tr>
                <th style="width: 25%;">أصل الاشتراكات (كافة الفترات)</th>
                <th style="width: 25%;">غرامة التأخير</th>
                <th style="width: 25%;">عائد الاستثمار (المادة 7)</th>
                <th style="width: 25%;">إجمالي المطلوب النهائي</th>
            </tr>
        </thead>
        <tbody class="font-monospace">
            <tr>
                <td class="fw-bold">{{ number_format($leave->base_amount, 2) }} ج.م</td>
                <td>
                    @if($leave->has_delay_penalty && $leave->delay_penalty_amount > 0)
                        <span class="text-danger fw-bold">+ {{ number_format($leave->delay_penalty_amount, 2) }} ج.م</span>
                        <div class="text-muted" style="font-size: 8.5px;">({{ number_format($leave->delay_penalty_rate, 2) }}%)</div>
                    @else
                        <span class="text-muted">0.00 (بدون)</span>
                    @endif
                </td>
                <td>
                    @if($leave->has_investment_return && $leave->investment_return_amount > 0)
                        @php
                            $effRate = ($leave->total_months > 0) ? round(($leave->investment_return_rate * $leave->total_months) / 12, 3) : $leave->investment_return_rate;
                        @endphp
                        <span class="text-primary fw-bold">+ {{ number_format($leave->investment_return_amount, 2) }} ج.م</span>
                        <div class="text-muted" style="font-size: 8px;">({{ number_format($leave->investment_return_rate, 2) }}% سنوياً × {{ $leave->total_months }}/12 شهر = {{ number_format($effRate, 3) }}% فعلي)</div>
                    @else
                        <span class="text-muted">0.00 (بدون)</span>
                    @endif
                </td>
                <td class="fw-bold bg-light fs-6">{{ number_format($leave->total_required_amount, 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>
    @else
    <!-- الجدول الاعتيادي للفترة الواحدة -->
    <table class="table table-bordered table-sm text-center mb-1">
        <thead>
            <tr>
                <th style="width: 12%;">الوعاء الأساسي</th>
                <th style="width: 12%;">نسبة الاستقطاع</th>
                <th style="width: 13%;">الاشتراك الشهري</th>
                <th style="width: 9%;">المدة</th>
                <th style="width: 14%;">أصل الاشتراكات</th>
                <th style="width: 13%;">غرامة التأخير</th>
                <th style="width: 13%;">عائد الاستثمار (م 7)</th>
                <th style="width: 14%;">إجمالي المطلوب</th>
            </tr>
        </thead>
        <tbody class="font-monospace">
            <tr>
                <td>{{ number_format($leave->basic_salary, 2) }} ج.م</td>
                <td class="fw-bold">{{ number_format($leave->contribution_percentage, 2) }}%</td>
                <td class="fw-bold">{{ number_format($leave->monthly_subscription_amount, 2) }} ج.م</td>
                <td class="fw-bold">{{ $leave->total_months }} شهر</td>
                <td class="fw-bold">{{ number_format($leave->base_amount ?: ($leave->monthly_subscription_amount * $leave->total_months), 2) }} ج.م</td>
                <td>
                    @if($leave->has_delay_penalty && $leave->delay_penalty_amount > 0)
                        <span class="text-danger fw-bold">+ {{ number_format($leave->delay_penalty_amount, 2) }}</span>
                        <div class="text-muted" style="font-size: 9px;">({{ number_format($leave->delay_penalty_rate, 2) }}%)</div>
                    @else
                        <span class="text-muted">0.00 (بدون)</span>
                    @endif
                </td>
                <td>
                    @if($leave->has_investment_return && $leave->investment_return_amount > 0)
                        @php
                            $effRate = ($leave->total_months > 0) ? round(($leave->investment_return_rate * $leave->total_months) / 12, 3) : $leave->investment_return_rate;
                        @endphp
                        <span class="text-primary fw-bold">+ {{ number_format($leave->investment_return_amount, 2) }}</span>
                        <div class="text-muted" style="font-size: 8px;">({{ number_format($leave->investment_return_rate, 2) }}% سنوياً × {{ $leave->total_months }}/12 شهر = {{ number_format($effRate, 3) }}% فعلي)</div>
                    @else
                        <span class="text-muted">0.00 (بدون)</span>
                    @endif
                </td>
                <td class="fw-bold bg-light fs-6">{{ number_format($leave->total_required_amount, 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>
    @endif

    <!-- شرح تفصيلي مكتوب لخطوات الحساب -->
    <div class="border border-dark p-2 mb-2 bg-white" style="font-size: 10px; line-height: 1.35;">
        <div class="fw-bold text-dark border-bottom pb-1 mb-1"><i class="fas fa-info-circle me-1 text-primary"></i> الشرح التفصيلي لخطوات الاحتساب المالي وفقاً للائحة النظام الأساسي:</div>
        <div class="row g-1">
            <div class="col-6">
                @if($leave->is_multi_period)
                    <strong>1. تجزئة الفترات وتدرج الأجور:</strong> تم تقسيم مدة الإجازة ({{ $leave->total_months }} شهر) إلى {{ count($leave->periods_breakdown) }} فترات زمنية متتابعة بحيث يُحسب اشتراك كل فترة بالأجر الوظيفي الساري فيها.
                @else
                    <strong>1. الأجر الخاضع والنسبة:</strong> أجر أساسي {{ number_format($leave->basic_salary, 2) }} ج.م × نسبة كاملة {{ number_format($leave->contribution_percentage, 2) }}% (عضو + هيئة وفق السن وقت الإجازة) = <strong>{{ number_format($leave->monthly_subscription_amount, 2) }} ج.م/شهر</strong>.
                @endif
            </div>
            <div class="col-6">
                <strong>2. أصل الاشتراكات:</strong> 
                @if($leave->is_multi_period)
                    مجموع أقساط الفترات المقررة = <strong>{{ number_format($leave->base_amount, 2) }} ج.م</strong>.
                @else
                    {{ number_format($leave->monthly_subscription_amount, 2) }} ج.م × {{ $leave->total_months }} شهر = <strong>{{ number_format($leave->base_amount ?: ($leave->monthly_subscription_amount * $leave->total_months), 2) }} ج.م</strong>.
                @endif
            </div>
            <div class="col-6">
                <strong>3. غرامة التأخير:</strong> 
                @if($leave->has_delay_penalty && $leave->delay_penalty_amount > 0)
                    مطبقة بنسبة {{ number_format($leave->delay_penalty_rate, 2) }}% على أصل الاشتراكات وقيمتها <strong>{{ number_format($leave->delay_penalty_amount, 2) }} ج.م</strong> نظراً للتأخر في التوريد.
                @else
                    غير مطبقة بقرار الصندوق (0.00 ج.م).
                @endif
            </div>
            <div class="col-6">
                <strong>4. عائد الاستثمار (المادة 7):</strong> 
                @if($leave->has_investment_return && $leave->investment_return_amount > 0)
                    @php
                        $effRate = ($leave->total_months > 0) ? round(($leave->investment_return_rate * $leave->total_months) / 12, 3) : $leave->investment_return_rate;
                    @endphp
                    مطبق بمعدل سنوي {{ number_format($leave->investment_return_rate, 2) }}% موزعاً تناسبياً على مدة الإجازة ({{ $leave->total_months }} أشهر من أصل 12 شهراً = بنسبة فعلية {{ number_format($effRate, 3) }}%) وقيمته <strong>{{ number_format($leave->investment_return_amount, 2) }} ج.م</strong> [{{ number_format($leave->base_amount ?: ($leave->monthly_subscription_amount * $leave->total_months), 2) }} × {{ number_format($leave->investment_return_rate, 2) }}% × ({{ $leave->total_months }}/12)] تعويضاً لتكلفة الفرصة البديلة لأموال الصندوق.
                @else
                    غير مضاف (0.00 ج.م).
                @endif
            </div>
        </div>
    </div>

    <!-- 3. سجل السداد الفعلي وموقف التحصيل -->
    <div class="section-header">
        <i class="fas fa-receipt me-1"></i> ثالثاً: بيان التحصيل والمدفوعات المسجلة
    </div>
    @if($leave->payments && $leave->payments->count() > 0)
    <table class="table table-bordered table-sm text-center mb-1">
        <thead>
            <tr>
                <th style="width: 5%;">م</th>
                <th>رقم إيصال السداد</th>
                <th>تاريخ السداد</th>
                <th>طريقة الدفع</th>
                <th>المبلغ المسدد</th>
                <th>رقم سند القبض / القيد</th>
                <th>البيان والملاحظات</th>
            </tr>
        </thead>
        <tbody class="font-monospace">
            @foreach($leave->payments as $index => $pmt)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td class="fw-bold">{{ $pmt->payment_number }}</td>
                <td>{{ \Carbon\Carbon::parse($pmt->payment_date)->format('Y/m/d') }}</td>
                <td>
                    @if($pmt->payment_method === 'bank_transfer')
                        {{ payment_method_label($pmt->payment_method) }} ({{ $pmt->bank->name ?? 'البنك' }})
                    @elseif($pmt->payment_method === 'cheque')
                        {{ payment_method_label($pmt->payment_method) }}{{ $pmt->check_number ? ' رقم (' . $pmt->check_number . ')' : '' }}
                    @else
                        {{ payment_method_label($pmt->payment_method) }}
                    @endif
                </td>
                <td class="fw-bold">{{ number_format($pmt->amount, 2) }} ج.م</td>
                <td>
                    @if($pmt->voucher)
                        سند #{{ $pmt->voucher->voucher_number }}
                    @endif
                    @if($pmt->journalEntry)
                        (قيد #{{ $pmt->journalEntry->entry_number }})
                    @endif
                </td>
                <td class="text-start">{{ $pmt->notes ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <div class="border border-dark p-1 text-center text-muted mb-1" style="font-size: 10.5px;">
        <strong>لا توجد دفعات سداد مسجلة حتى تاريخه.</strong> هذه المطالبة موجهة للعضو لسداد المستحق بخزينة الصندوق أو بحسابه البنكي.
    </div>
    @endif

    <!-- 4. الموقف المالي النهائي وميزان التسوية -->
    <div class="summary-box">
        <div class="row align-items-center text-center">
            <div class="col-4 border-end border-dark">
                <div class="fw-bold text-dark" style="font-size: 11px;">إجمالي القيمة المطلوبة للسداد</div>
                <div class="fs-6 fw-bold font-monospace mt-1">{{ number_format($leave->total_required_amount, 2) }} ج.م</div>
                <div class="text-muted font-monospace" style="font-size: 9.5px;">
                    (أصل {{ number_format($leave->base_amount ?: ($leave->monthly_subscription_amount * $leave->total_months), 2) }} 
                    @if($leave->delay_penalty_amount > 0) + غرامة {{ number_format($leave->delay_penalty_amount, 2) }} @endif
                    @if($leave->investment_return_amount > 0) + استثمار {{ number_format($leave->investment_return_amount, 2) }} @endif)
                </div>
            </div>
            <div class="col-4 border-end border-dark">
                <div class="fw-bold text-dark" style="font-size: 11px;">إجمالي المسدد فعلياً حتى تاريخه</div>
                <div class="fs-6 fw-bold font-monospace mt-1 text-success">{{ number_format($leave->paid_amount, 2) }} ج.م</div>
                <div class="text-muted" style="font-size: 9.5px;">نسبة التحصيل: <span class="font-monospace fw-bold">{{ $leave->payment_percentage }}%</span></div>
            </div>
            <div class="col-4">
                <div class="fw-bold text-dark" style="font-size: 11px;">الرصيد المتبقي المطلوب سداده</div>
                <div class="fs-6 fw-bold font-monospace mt-1 text-danger">
                    {{ number_format($leave->remaining_amount, 2) }} ج.م
                </div>
                <div class="fw-bold" style="font-size: 9.5px;">
                    @if($leave->remaining_amount <= 0)
                        <span class="text-success">[ تم إبراء الذمة المالية بالكامل ]</span>
                    @else
                        <span class="text-danger">[ مطلوب التوريد لحساب الصندوق ]</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($leave->notes)
    <div class="p-1 px-2 border border-dark bg-light mb-2" style="font-size: 10px;">
        <strong>ملاحظات إدارية:</strong> {{ $leave->notes }}
    </div>
    @endif

    <!-- 5. بيانات وقنوات السداد الرسمية المعتمدة لدى الصندوق -->
    @if($leave->remaining_amount > 0)
    @php
        $defaultBank = \App\Models\Bank::where('name', 'like', '%الأهلي%')->first() ?? \App\Models\Bank::first();
    @endphp
    <div class="border border-dark p-2 mb-2 bg-light page-break-avoid" style="font-size: 10px; line-height: 1.4;">
        <div class="d-flex justify-content-between align-items-center border-bottom border-dark pb-1 mb-1">
            <span class="fw-bold text-dark"><i class="fas fa-university me-1"></i> بيانات وقنوات السداد الرسمية المعتمدة لتوريد المتبقي المستحق ({{ number_format($leave->remaining_amount, 2) }} ج.م):</span>
            <span class="badge bg-dark text-white px-2 py-0" style="font-size: 9px;">حساب بنكي معتمد</span>
        </div>
        <div class="row g-1">
            <div class="col-7 border-end border-dark pe-2">
                <div><strong>1. الإيداع / التحويل البنكي المباشر:</strong></div>
                <div>البنك المعتمد: <strong>{{ $defaultBank->name ?? 'البنك الأهلي المصري' }}</strong> (فرع {{ $defaultBank->branch ?? 'العاصمة' }})</div>
                <div>رقم الحساب: <strong class="font-monospace fs-6 text-dark">{{ $defaultBank->account_number ?? '0093070621919400019' }}</strong></div>
                @if(!empty($defaultBank->iban))
                <div>الآيبان (IBAN): <span class="font-monospace">{{ $defaultBank->iban }}</span></div>
                @endif
                <div>اسم المستفيد: <strong>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</strong></div>
            </div>
            <div class="col-5 ps-2">
                <div><strong>2. السداد المباشر بالخزينة:</strong></div>
                <div>خزينة مقر الصندوق بالهيئة (مدينة نصر) بموجب إيصال نقدية معتمد.</div>
                <div class="mt-1 p-1 border border-secondary bg-white text-danger fw-bold" style="font-size: 9px;">
                    <i class="fas fa-exclamation-triangle me-1"></i> تنبيه: يُرجى إثبات اسم العضو رباعياً ({{ $leave->member?->name }}) ورقم الطلب ({{ $leave->request_number }}) في خانة المودع، وموافاة الصندوق بصورة الإشعار لقيده بالدفاتر وإصدار سند القبض.
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- 6. التوقيعات والاعتماد الرسمي (مرتبطة بقسم الاشتراكات في التوقيعات المعتمدة) -->
    @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS])

    <!-- التذييل الرسمي -->
    <div class="border-top border-dark mt-2 pt-1 d-flex justify-content-between align-items-center text-muted" style="font-size: 9.5px;">
        <div>نظام سند المالي وإدارة الصناديق الخاصة | قرار 548 لسنة 1994</div>
        <div>طبع بواسطة: {{ auth()->user()->name ?? 'إدارة الصندوق' }} في {{ now()->format('Y/m/d H:i') }} | صفحة 1 من 1</div>
    </div>
</div>

</body>
</html>

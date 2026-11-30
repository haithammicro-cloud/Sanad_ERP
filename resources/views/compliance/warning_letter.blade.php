<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خطاب إنذار رسمي مسجل بعلم الوصول - {{ $member->name }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body {
            font-family: 'Amiri', 'Tajawal', serif;
            background-color: #f1f5f9;
            color: #111827;
            padding: 20px;
            font-size: 12.5pt;
            line-height: 1.75;
        }
        .letter-container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 35px 45px;
            border: 2px solid #000;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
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
        .subject-box {
            background-color: #f8fafc;
            border: 2px solid #dc2626;
            padding: 10px 15px;
            margin: 15px 0;
            text-align: center;
        }
        .table-custom {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
            margin-bottom: 15px;
        }
        .table-custom th, .table-custom td {
            border: 1px solid #334155 !important;
            padding: 5px 8px;
            text-align: center;
            vertical-align: middle;
        }
        .table-custom th {
            background-color: #f1f5f9 !important;
            font-weight: bold;
            color: #0f172a;
        }
        .table-custom tfoot td {
            background-color: #f8fafc;
            font-weight: bold;
        }
        .summary-card {
            background: #fff;
            border: 1.5px solid #0284c7;
            border-radius: 4px;
            padding: 12px 18px;
            margin-bottom: 18px;
        }
        .bank-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 10px;
            border-radius: 4px;
            font-size: 10pt;
            margin-bottom: 10px;
        }
        .signature-table td {
            padding: 20px 10px 5px;
            text-align: center;
            vertical-align: top;
            font-size: 11pt;
            font-weight: bold;
        }
        .stamp-box {
            width: 120px;
            height: 120px;
            border: 1.5px dashed #64748b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 10pt;
            text-align: center;
            border-radius: 50%;
        }
        @media print {
            * { box-sizing: border-box; }
            body { background: #fff; padding: 0; font-size: 11pt; line-height: 1.5; }
            .letter-container { border: 2px solid #000; padding: 18px 22px; max-width: 100%; width: 100%; box-shadow: none; overflow: visible !important; }
            .table-responsive { overflow: visible !important; }
            tr, .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
            .no-print { display: none !important; }
            .page-break { page-break-before: always; }
            @page { size: A4 portrait; margin: 10mm 12mm; }
        }
    </style>
</head>
<body>

    <!-- أزرار التحكم والطباعة -->
    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-danger btn-lg px-4 fw-bold shadow-sm me-2">
            🖨️ طباعة خطاب الإنذار الرسمي الشامل (A4)
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4">
            إغلاق النافذة
        </button>
    </div>

    <div class="letter-container">
        <!-- البسملة -->
        <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

        <!-- الترويسة الرسمية -->
        <div class="official-header">
            <div class="row align-items-center">
                <div class="col-2 text-center">
                    @if(function_exists('fund_logo') && fund_logo())
                        <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 75px; max-width: 100%;">
                    @else
                        <div class="fw-bold fs-3 text-secondary">🏛️</div>
                    @endif
                </div>
                <div class="col-6 text-center">
                    <div class="fw-bold fs-5" style="color: #0f172a;">{{ function_exists('fund_name') ? fund_name() : 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                    <div class="small text-muted">{{ function_exists('fund_decree') ? fund_decree() : 'المشهر بقرار وزير الاقتصاد رقم 548 لسنة 1994' }}</div>
                    <div class="small fw-bold text-dark mt-1">إدارة شؤون العضوية والاشتراكات والتحصيل</div>
                </div>
                <div class="col-4 text-start">
                    <div class="border border-dark p-2 text-center bg-light shadow-sm" style="font-size: 9.5pt;">
                        <div class="fw-bold text-danger fs-6 border-bottom pb-1 mb-1">📩 موصى عليه بعلم الوصول</div>
                        <div><strong>رقم الصادر:</strong> {{ date('Y') }}/إنذار/{{ $member->code ?? $member->id }}</div>
                        <div><strong>تاريخ التحرير:</strong> {{ date('Y/m/d') }}</div>
                        <div class="text-danger fw-bold"><strong>مهلة السداد:</strong> 30 يوماً</div>
                        <div><strong>تاريخ انتهاء المهلة:</strong> {{ date('Y/m/d', strtotime('+30 days')) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- بيانات العضو الموجه إليه الإنذار -->
        <div class="card border-dark mb-3">
            <div class="card-body p-3 bg-light">
                <div class="row g-2" style="font-size: 11pt;">
                    <div class="col-md-7">
                        السيد الزميل / <strong class="fs-6 text-dark">{{ $member->name }}</strong> المحترم
                    </div>
                    <div class="col-md-5 text-start">
                        <strong>كود العضوية بالصندوق:</strong> <span class="font-monospace fw-bold text-primary">{{ $member->code ?? $member->id }}</span>
                    </div>
                    <div class="col-md-4">
                        <strong>الرقم القومي:</strong> <span class="font-monospace fw-bold">{{ $member->national_id ?: 'غير مسجل' }}</span>
                    </div>
                    <div class="col-md-4">
                        <strong>رقم الموظف بالهيئة:</strong> <span class="font-monospace fw-bold">{{ $member->employee_id ?: '---' }}</span>
                    </div>
                    <div class="col-md-4">
                        <strong>تاريخ الانضمام:</strong> <span>{{ $member->join_date ? $member->join_date->format('Y/m/d') : '---' }}</span>
                    </div>
                    <div class="col-md-7">
                        <strong>جهة العمل / الإدارة:</strong> <span>{{ $member->department ?: 'الهيئة العامة للطرق والكباري' }}</span>
                    </div>
                    <div class="col-md-5 text-start">
                        <strong>الأجر الأساسي الساري:</strong> <span class="font-monospace fw-bold text-success">{{ number_format($activeSalary ?? $member->basic_salary, 2) }} ج.م</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.8rem;">استقطاع {{ number_format($currentDeductionRate ?? 6.0, 1) }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- موضوع الإنذار والسند القانوني -->
        <div class="subject-box">
            <h5 class="fw-bold mb-1 text-danger">
                الموضوع: إنذار رسمي لتأخر سداد الاشتراكات الشهرية
            </h5>
            <div class="small fw-bold text-dark">
                إعمالاً لنص المادة 7 من اللائحة التنفيذية (الصادرة بالقرار الوزاري رقم 548 لسنة 1994) - مهلة ثلاثين (30) يوماً قبل إسقاط العضوية
            </div>
        </div>

        <!-- متن الإنذار القانوني -->
        <div class="mb-3">
            <p class="mb-2"><strong>تحية طيبة وبعد ،،،</strong></p>
            <p class="text-justify mb-2">
                نحيط سيادتكم علماً بأنه بمراجعة الحسابات الفردية وسجلات توريد الاشتراكات الشهرية الخاصة بسيادتكم بصندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري، تبيّن:
                <br><strong>1- فترة الانقطاع الحالية (الموجبة لإنذار المادة 7):</strong> عدم سداد أو توريد اشتراكاتكم الشهرية المستحقة للصندوق عن مدة بلغت <strong>({{ $monthsCount }} شهر/أشهر)</strong> تبدأ من شهر <strong>({{ $firstOverdueMonth }})</strong> وحتى شهر <strong>({{ $lastOverdueMonth }})</strong> بإجمالي قدره <strong>({{ number_format($grandTotal, 2) }} ج.م)</strong>، وهو ما يشكل إخلالاً صريحاً بالتزامات العضوية المقررة بالمواد (4) و (5) من اللائحة.
                @if(!empty($historicalArrearsByYear))
                <br><strong>2- المتأخرات التاريخية العالقة لكامل مدة الاشتراك:</strong> تبين وجود متأخرات سابقة لم يتم توريدها للصندوق منذ تاريخ التحاقكم بلغت <strong>({{ $historicalMonthsCount }} شهراً)</strong> موزعة على السنوات السابقة بإجمالي قدره <strong>({{ number_format($historicalGrandTotal, 2) }} ج.م)</strong>، ليصبح إجمالي أشهر التأخر العالقة في ذمتكم للصندوق <strong>({{ $totalAllUnpaidMonthsCount }} شهراً)</strong> بإجمالي كلي قدره <strong>({{ number_format($overallGrandTotal, 2) }} ج.م)</strong>.
                @endif
            </p>
            <div class="border-start border-4 border-danger bg-light p-2 my-2 small text-dark fst-italic">
                <strong>نص المادة (7) من لائحة النظام الأساسي للصندوق:</strong><br>
                "إذا تأخر العضو عن سداد اشتراكه لمدة شهرين متتاليين يوجه إليه خطاب موصى عليه مصحوب بعلم الوصول يحدد له فيه مهلة قدرها ثلاثون يوماً للسداد، فإذا انقضت هذه المهلة دون سداد سقطت عضويته من الصندوق ولا يحق له استرداد أي مبالغ سددها أو المطالبة بأي ميزة تأمينية."
            </div>
        </div>

        <!-- البند 2: بطاقة ملخص الموقف المالي الشامل للمتأخرات -->
        <div class="summary-card">
            <div class="fw-bold text-primary border-bottom pb-1 mb-2 fs-6 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-calculator me-1"></i> ملخص الموقف المالي للمبالغ المستحقة حتى تاريخه:</span>
                <span class="badge bg-danger fs-6">إجمالي الشهور غير المسددة: {{ $totalAllUnpaidMonthsCount ?? $monthsCount }} شهراً</span>
            </div>
            <div class="row g-2 text-center" style="font-size: 10.5pt;">
                <div class="col-md-3 border-end">
                    <div class="text-muted small">شهور الانقطاع الحالية (المادة 7)</div>
                    <div class="fs-5 fw-bold text-dark">{{ $monthsCount }} شهر</div>
                    <div class="small text-danger font-monospace fw-bold">{{ number_format($grandTotal, 2) }} ج.م</div>
                </div>
                @if(!empty($historicalArrearsByYear))
                <div class="col-md-3 border-end">
                    <div class="text-muted small">المتأخرات السابقة العالقة</div>
                    <div class="fs-5 fw-bold text-dark">{{ $historicalMonthsCount }} شهر</div>
                    <div class="small text-primary font-monospace fw-bold">{{ number_format($historicalGrandTotal, 2) }} ج.م</div>
                </div>
                <div class="col-md-3 border-end">
                    <div class="text-muted small">غرامات وتكاليف الفرصة</div>
                    <div class="fs-5 fw-bold {{ ($overallTotalPenalties + $overallTotalOpportunityCost) > 0 ? 'text-danger' : 'text-success' }} font-monospace">
                        {{ number_format($overallTotalPenalties + $overallTotalOpportunityCost, 2) }} ج.م
                    </div>
                    <div class="small text-muted">{{ ($overallTotalPenalties + $overallTotalOpportunityCost) > 0 ? 'محتسبة لائحياً' : 'معفاة تشجيعياً' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">إجمالي المديونية الشاملة</div>
                    <div class="fs-4 fw-bold text-danger font-monospace">{{ number_format($overallGrandTotal, 2) }} ج.م</div>
                    <div class="small fw-bold text-dark">{{ $totalAllUnpaidMonthsCount }} شهراً</div>
                </div>
                <div class="col-12 mt-2 pt-2 border-top bg-light p-2">
                    <div class="fs-5 fw-bold text-danger">
                        الإجمالي الكلي الواجب سداده لتسوية الموقف وإسقاط الإنذار: <span class="font-monospace fs-4">{{ number_format($overallGrandTotal, 2) }} ج.م</span>
                    </div>
                    <div class="text-dark fw-bold small mt-1">
                        (فقط وقدره: {{ $overallGrandTotalInWords }} لا غير)
                    </div>
                </div>
                @else
                <div class="col-md-3 border-end">
                    <div class="text-muted small">أصل الاشتراكات المتأخرة</div>
                    <div class="fs-5 fw-bold text-dark font-monospace">{{ number_format($totalSubscriptions, 2) }} ج.م</div>
                </div>
                <div class="col-md-3 border-end">
                    <div class="text-muted small">غرامات وتكاليف الفرصة</div>
                    <div class="fs-5 fw-bold {{ ($totalPenalties + $totalOpportunityCost) > 0 ? 'text-danger' : 'text-success' }} font-monospace">
                        {{ number_format($totalPenalties + $totalOpportunityCost, 2) }} ج.م
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">إجمالي الواجب سداده</div>
                    <div class="fs-4 fw-bold text-danger font-monospace">{{ number_format($grandTotal, 2) }} ج.م</div>
                </div>
                <div class="col-12 mt-2 pt-2 border-top bg-light p-2">
                    <div class="fs-5 fw-bold text-danger">
                        إجمالي المبلغ الواجب سداده: <span class="font-monospace fs-4">{{ number_format($grandTotal, 2) }} ج.م</span>
                    </div>
                    <div class="text-dark fw-bold small mt-1">
                        (فقط وقدره: {{ $grandTotalInWords }} لا غير)
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- البند 1: جدول بيانات وتفاصيل أشهر فترة الانقطاع الحالية (المادة 7) -->
        <div class="mb-3">
            <div class="fw-bold text-dark mb-1 small d-flex justify-content-between align-items-center">
                <span><i class="fas fa-list-ol me-1"></i> أولاً: تفصيل أشهر فترة الانقطاع الأخيرة المتصلة (الموجبة لإنذار المادة 7):</span>
                <span class="text-muted small">الأجر والنسبة محسوبة بدقة طبقاً للأجر الساري وسن العضو في كل شهر</span>
            </div>
            <table class="table-custom">
                <thead>
                    <tr>
                        <th style="width: 35px;">م</th>
                        <th>شهر الاستحقاق</th>
                        <th>الأجر الخاضع في حينه</th>
                        <th>نسبة الخصم اللائحية</th>
                        <th>قيمة الاشتراك المستحق</th>
                        <th>أشهر التأخير</th>
                        <th>غرامة التأخير</th>
                        <th>تكلفة الفرصة البديلة</th>
                        <th>الإجمالي المستحق</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($overdueMonths as $idx => $mRow)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="fw-bold">{{ $mRow['month_name'] }}</td>
                        <td class="font-monospace">{{ number_format($mRow['wage'], 2) }} ج.م</td>
                        <td class="font-monospace">{{ number_format($mRow['percentage'], 1) }}%</td>
                        <td class="font-monospace fw-bold">{{ number_format($mRow['amount'], 2) }} ج.م</td>
                        <td class="font-monospace">{{ $mRow['delay_months'] }} شهر</td>
                        <td class="font-monospace">{{ number_format($mRow['penalty'], 2) }} ج.م</td>
                        <td class="font-monospace">{{ number_format($mRow['opportunity_cost'], 2) }} ج.م</td>
                        <td class="font-monospace fw-bold text-danger">{{ number_format($mRow['total'], 2) }} ج.م</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-3 text-muted">لا توجد بيانات تفصيلية مسجلة.</td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-bold">إجمالي فترة الإنذار الحالية:</td>
                        <td class="font-monospace text-primary fw-bold">{{ number_format($totalSubscriptions, 2) }} ج.م</td>
                        <td>-</td>
                        <td class="font-monospace {{ $totalPenalties > 0 ? 'text-danger' : 'text-muted' }} fw-bold">{{ number_format($totalPenalties, 2) }} ج.م</td>
                        <td class="font-monospace {{ $totalOpportunityCost > 0 ? 'text-danger' : 'text-muted' }} fw-bold">{{ number_format($totalOpportunityCost, 2) }} ج.م</td>
                        <td class="font-monospace text-danger fw-bold fs-6">{{ number_format($grandTotal, 2) }} ج.م</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if(!empty($historicalArrearsByYear))
        <!-- كشف حصر المتأخرات التاريخية العالقة لكامل مدة الاشتراك -->
        <div class="mb-3 page-break-inside-avoid">
            <div class="fw-bold text-dark mb-1 small d-flex justify-content-between align-items-center">
                <span><i class="fas fa-history me-1"></i> ثانياً: حصر المتأخرات التاريخية العالقة لكامل مدة العضوية (من تاريخ الالتحاق):</span>
                <span class="badge bg-warning text-dark">مصفوفة السنوات السابقة غير المسددة</span>
            </div>
            <table class="table-custom">
                <thead>
                    <tr>
                        <th style="width: 35px;">م</th>
                        <th>السنة المالية</th>
                        <th>الأجر الساري في حينه</th>
                        <th>شريحة ونسبة السن</th>
                        <th>الشهور غير المسددة</th>
                        <th>إجمالي الاشتراكات</th>
                        <th>غرامات وتكاليف الفرصة</th>
                        <th>الإجمالي المستحق للسنة</th>
                    </tr>
                </thead>
                <tbody>
                    @php $hIdx = 1; @endphp
                    @foreach($historicalArrearsByYear as $yRow)
                    <tr>
                        <td>{{ $hIdx++ }}</td>
                        <td class="fw-bold font-monospace text-primary">سنة {{ $yRow['year'] }}</td>
                        <td class="font-monospace">{{ number_format($yRow['wage'], 2) }} ج.م</td>
                        <td class="font-monospace">{{ number_format($yRow['percentage'], 1) }}%</td>
                        <td class="font-monospace fw-bold text-danger">{{ $yRow['unpaid_months'] }} شهر/أشهر</td>
                        <td class="font-monospace fw-bold">{{ number_format($yRow['total_amount'], 2) }} ج.م</td>
                        <td class="font-monospace text-muted">{{ number_format($yRow['penalty'] + $yRow['opportunity_cost'], 2) }} ج.م</td>
                        <td class="font-monospace fw-bold text-danger">{{ number_format($yRow['grand_total'], 2) }} ج.م</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-bold">إجمالي المتأخرات التاريخية العالقة:</td>
                        <td class="font-monospace text-danger fw-bold">{{ $historicalMonthsCount }} شهراً</td>
                        <td class="font-monospace text-primary fw-bold">{{ number_format($historicalTotalSubscriptions, 2) }} ج.م</td>
                        <td class="font-monospace text-muted fw-bold">{{ number_format($historicalTotalPenalties + $historicalTotalOpportunityCost, 2) }} ج.م</td>
                        <td class="font-monospace text-danger fw-bold fs-6">{{ number_format($historicalGrandTotal, 2) }} ج.م</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @endif

        <!-- البند 3 و 4: الإيضاح القانوني لغرامات التأخير وتكلفة الفرصة البديلة -->
        <div class="alert alert-secondary p-2 mb-3" style="font-size: 10pt;">
            <div class="fw-bold text-dark mb-1">⚖️ ثانياً: الموقف القانوني لغرامات التأخير وتكلفة الفرصة البديلة وعائد الاستثمار الفائت:</div>
            <ul class="mb-0 ps-3">
                @if($totalPenalties > 0)
                    <li><strong>غرامات التأخير:</strong> تم احتساب غرامة تأخير بنسبة {{ number_format($delayPenaltyRate, 2) }}% شهرياً بمبلغ إجمالي قدره {{ number_format($totalPenalties, 2) }} ج.م طبقاً لقرارات مجلس الإدارة المعتمدة.</li>
                @else
                    <li><strong>غرامات التأخير:</strong> <span class="badge bg-success-subtle text-success">معفاة</span> تقرر إعفاء سيادتكم من أي غرامات تأخير إضافية تشجيعاً للمبادرة بالسداد الفوري خلال مهلة الـ 30 يوماً القانونية.</li>
                @endif

                @if($totalOpportunityCost > 0)
                    <li><strong>تكلفة الفرصة البديلة (عائد الاستثمار الفائت):</strong> تم احتساب تكلفة الفرصة البديلة للأموال المتأخرة بمبلغ {{ number_format($totalOpportunityCost, 2) }} ج.م وفق سعر العائد الاستثماري الاسترشادي المعلن.</li>
                @else
                    <li><strong>تكلفة الفرصة البديلة:</strong> <span class="badge bg-success-subtle text-success">معفاة</span> لا يُحمّل العضو أي عوائد استثمارية تعويضية في حال الالتزام بالسداد قبل انقضاء المهلة الرسمية.</li>
                @endif
            </ul>
        </div>

        <!-- البند 5: طرق وقنوات السداد المعتمدة للصندوق -->
        <div class="mb-4">
            <div class="fw-bold text-dark mb-2 fs-6">
                💳 ثالثاً: طرق وقنوات السداد الرسمية المعتمدة للصندوق:
            </div>
            <p class="small text-muted mb-2">يرجى من سيادتكم المبادرة بسداد إجمالي المبلغ المطلوب وقدره <strong>({{ number_format($overallGrandTotal ?? $grandTotal, 2) }} ج.م)</strong> عبر إحدى القنوات الرسمية التالية:</p>

            <div class="row g-2">
                <!-- القناة 1: السداد بالخزينة -->
                <div class="col-md-4">
                    <div class="bank-card h-100 border-primary">
                        <div class="fw-bold text-primary mb-1">🏢 1. السداد النقدي بالخزينة</div>
                        <div>الخزينة المركزية بمقر الصندوق:</div>
                        <div class="small text-muted">مبنى الهيئة العامة للطرق والكباري — شارع القصر العيني — القاهرة.</div>
                        <div class="mt-1 small fw-bold text-success">يُسلّم فورياً إيصال استلام نقدية معتمد.</div>
                    </div>
                </div>

                <!-- القناة 2: التحويل البنكي -->
                <div class="col-md-8">
                    <div class="bank-card h-100">
                        <div class="fw-bold text-dark mb-1">🏦 2. الإيداع والتحويل البنكي على حسابات الصندوق:</div>
                        <table class="table table-sm table-bordered mb-1 text-center" style="font-size: 8.5pt;">
                            <thead class="table-light">
                                <tr>
                                    <th>اسم البنك</th>
                                    <th>الفرع</th>
                                    <th>رقم الحساب</th>
                                    <th>رقم الآيبان (IBAN)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($banks as $bank)
                                <tr>
                                    <td class="fw-bold">{{ $bank->name }}</td>
                                    <td>{{ $bank->branch ?: 'الرئيسي' }}</td>
                                    <td class="font-monospace fw-bold">{{ $bank->account_number }}</td>
                                    <td class="font-monospace small" style="font-size: 7.5pt;">{{ $bank->iban ?: '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td class="fw-bold">البنك الأهلي المصري</td>
                                    <td>فرع العاصمة</td>
                                    <td class="font-monospace fw-bold">0093070621919400019</td>
                                    <td class="font-monospace small">EG390003000930706219194000190</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="small text-danger fw-bold" style="font-size: 8.5pt;">
                            * تنبيه هام: يجب تدوين (اسم العضو رباعي والرقم القومي) في خانة المودع/الغرض، وتسليم أصل إشعار الإيداع للصندوق.
                        </div>
                    </div>
                </div>

                <!-- القناة 3: الاستقطاع من المرتب -->
                <div class="col-12">
                    <div class="bank-card py-2 bg-light border-secondary">
                        <div class="fw-bold text-dark small mb-0">
                            💼 <strong>3. الخصم المباشر من المرتب:</strong> يحق للعضو التوجه لإدارة شؤون العاملين والمرتبات بجهة عمله لطلب استقطاع وجدولة المبلغ من راتب الشهر القادم وتوريده للصندوق بكتاب رسمي قبل انقضاء المهلة.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- التنبيه النهائي والمهلة القانونية -->
        <div class="alert alert-danger border-2 border-danger p-3 mb-4 text-center">
            <h6 class="fw-bold text-danger mb-1">⚠️ تنبيه وتحذير قانوني ختامي</h6>
            <div style="font-size: 11pt;">
                تمنحكم إدارة الصندوق <strong>مهلة ثلاثين (30) يوماً تبدأ من تاريخ استلام سيادتكم هذا الخطاب</strong> تنتهي في <strong>({{ date('Y/m/d', strtotime('+30 days')) }})</strong> لسداد كامل المبالغ المتأخرة، وفي حالة فوات هذه المهلة دون سداد أو تسوية رسمية معتمدة، سيقوم مجلس الإدارة بتطبيق المادة (7) وإصدار قرار فوري بـ <strong>إسقاط عضويتكم نهائياً من الصندوق</strong> مع حرمانكم التام من استرداد أي اشتراكات سابقة أو المطالبة بأي ميزة أو مكافأة.
            </div>
        </div>

        <p class="text-center fw-bold mb-4">وتفضلوا بقبول فائق الاحترام والتقدير ،،،</p>

        <!-- التوقيعات والاعتماد الرسمي والختم -->
        <div class="mt-4 pt-2">
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top small text-muted">
                <div>
                    <strong>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</strong> — خطاب إنذار قانوني موثق
                </div>
                <div>
                    مستخرج آلياً في: {{ date('Y/m/d H:i') }}
                </div>
            </div>
        </div>
    </div>

</body>
</html>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>السجل المرجعي الشامل لقواعد ونسب صندوق التأمين الخاص</title>
    <style>
        body {
            font-family: 'Traditional Arabic', 'Arial', sans-serif;
            direction: rtl;
            text-align: right;
            margin: 20px;
            color: #333;
        }
        h1, h2, h3, h4 {
            color: #0b2e4f;
            margin-bottom: 8px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0b2e4f;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .meta-box {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 10px 15px;
            margin-bottom: 20px;
            font-size: 0.9em;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 0.95em;
        }
        th, td {
            border: 1px solid #999;
            padding: 8px 10px;
            text-align: right;
        }
        th {
            background-color: #0b2e4f;
            color: #ffffff;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .section-title {
            background-color: #e9ecef;
            padding: 8px 12px;
            border-right: 5px solid #0b2e4f;
            margin-top: 25px;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .badge {
            display: inline-block;
            padding: 3px 7px;
            font-size: 0.85em;
            font-weight: bold;
            border-radius: 4px;
        }
        .badge-success { background-color: #d4edda; color: #155724; }
        .badge-primary { background-color: #cce5ff; color: #004085; }
    </style>
</head>
<body>

    <div class="header">
        <h2>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</h2>
        <h3>المشهر بقرار وزير الاقتصاد رقم 548 لسنة 1994</h3>
        <h1>السجل المرجعي الشامل للقواعد والمعاملات والنسب اللائحية والاكتوارية</h1>
    </div>

    <div class="meta-box">
        <strong>تاريخ الاستخراج والتوليد اللحظي:</strong> {{ now()->format('Y-m-d H:i:s') }}<br>
        <strong>المستخدم المنفذ:</strong> {{ auth()->user()?->name ?? 'مدير النظام' }}<br>
        <strong>المرجع القانوني الأساسي:</strong> القرار الوزاري رقم 548 لسنة 1994 واللوائح والدراسات المعدلة اللاحقة.<br>
        <strong>حالة الوثيقة:</strong> مستخرج رسمي لحظي موثق جنائياً من قاعدة البيانات الحية.
    </div>

    <div class="section-title">1. الهوية المؤسسية للصندوق</div>
    <table>
        <tr>
            <th style="width: 30%;">البيان</th>
            <th>القيمة المسجلة بالنظام</th>
        </tr>
        <tr>
            <td>اسم الصندوق</td>
            <td>{{ $profile->name ?? 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</td>
        </tr>
        <tr>
            <td>التشريع وسند التأسيس</td>
            <td>قرار وزير الاقتصاد رقم 548 لسنة 1994</td>
        </tr>
        <tr>
            <td>تاريخ بدء العمل بالصندوق</td>
            <td>{{ optional($profile->start_date)->format('Y-m-d') ?? '1994-06-01' }}</td>
        </tr>
        <tr>
            <td>السن القانوني للتقاعد</td>
            <td>60 سنة ميلادية</td>
        </tr>
    </table>

    <div class="section-title">2. اللائحة السارية حالياً (الإصدار اللائحي)</div>
    @if($bylawVersion)
    <table>
        <tr>
            <th style="width: 30%;">رقم الإصدار اللائحي</th>
            <td>الإصدار رقم ({{ $bylawVersion->version_no }})</td>
        </tr>
        <tr>
            <td>تاريخ بدء السريان</td>
            <td>{{ optional($bylawVersion->effective_from)->format('Y-m-d') }}</td>
        </tr>
        <tr>
            <td>السند القانوني للتعديل</td>
            <td>{{ $bylawVersion->legal_reference ?? 'قرار الجمعية العمومية / مجلس الإدارة' }}</td>
        </tr>
        <tr>
            <td>سبب التعديل اللائحي</td>
            <td>{{ $bylawVersion->reason ?? 'اعتماد وتحديث النسب والقواعد اللائحية' }}</td>
        </tr>
    </table>
    @else
    <p>يطبق الصندوق القواعد اللائحية الأصلية وفق القرار 548 لسنة 1994.</p>
    @endif

    <div class="section-title">3. الدراسة الاكتوارية السارية حالياً</div>
    @if($actuarialStudy)
    <table>
        <tr>
            <th style="width: 30%;">رقم الدراسة الاكتوارية</th>
            <td>الدراسة رقم ({{ $actuarialStudy->study_number }}) - {{ $actuarialStudy->study_name }}</td>
        </tr>
        <tr>
            <td>تاريخ بدء السريان</td>
            <td>{{ optional($actuarialStudy->effective_from)->format('Y-m-d') }} ({{ $actuarialStudy->effective_to ? 'إلى ' . optional($actuarialStudy->effective_to)->format('Y-m-d') : 'سارية ومفتوحة' }})</td>
        </tr>
        <tr>
            <td>الأجر المحسوب عليه الميزة</td>
            <td>{{ $actuarialStudy->salary_type === 'basic' ? 'المرتب الأساسي' : 'الأجر الوظيفي' }} {{ $actuarialStudy->reference_salary_date ? 'في ' . optional($actuarialStudy->reference_salary_date)->format('Y-m-d') : '' }}</td>
        </tr>
        <tr>
            <td>معامل سنة الاشتراك الفعلي</td>
            <td>{{ $actuarialStudy->actual_service_factor }} شهر / سنة خدمة</td>
        </tr>
        <tr>
            <td>معامل سنة المدة الاعتبارية (للمؤسسين)</td>
            <td>{{ $actuarialStudy->credited_service_factor }} شهر / سنة خدمة</td>
        </tr>
        <tr>
            <td>نسبة رد الاشتراكات عند الاستقالة</td>
            <td>{{ $actuarialStudy->resignation_refund_percentage }}% ({{ $actuarialStudy->resignation_refund_type === 'salary_percentage' ? 'من أساسي المرتب' : 'من إجمالي الاشتراكات' }})</td>
        </tr>
        <tr>
            <td>الحد الأقصى للقرض من الاشتراكات</td>
            <td>{{ $actuarialStudy->max_loan_percentage_of_contributions }}% من رصيد الاشتراكات المسددة</td>
        </tr>
        <tr>
            <td>الحد الأقصى لمدة سداد القرض</td>
            <td>{{ $actuarialStudy->max_loan_duration_months }} شهراً</td>
        </tr>
        <tr>
            <td>عائد / فائدة القرض الاستثمارية</td>
            <td>{{ $actuarialStudy->loan_interest_rate }}%</td>
        </tr>
        <tr>
            <td>غرامة التأخير على أقساط القروض</td>
            <td>{{ $actuarialStudy->loan_delay_penalty_rate }}%</td>
        </tr>
    </table>
    @endif

    <div class="section-title">4. جدول نسب اشتراكات الأعضاء المعتمدة (الحالية)</div>
    <table>
        <thead>
            <tr>
                <th>الفئة العمرية</th>
                <th>نسبة الاشتراك الأساسية (%)</th>
                <th>تاريخ السريان</th>
                <th>ملاحظات</th>
            </tr>
        </thead>
        <tbody>
            @forelse($contributionRates as $rate)
            <tr>
                <td>{{ $rate->age_category_name ?? $rate->age_category }}</td>
                <td style="font-weight: bold; text-align: center;">{{ number_format($rate->rate, 2) }}%</td>
                <td>{{ optional($rate->effective_from)->format('Y-m-d') ?? '1994-06-01' }}</td>
                <td>مادة (5 بند أ) من لائحة الصندوق</td>
            </tr>
            @empty
            <tr><td colspan="4" style="text-align: center;">لا توجد سجلات مسجلة</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">5. جدول نسب اشتراكات الإعارات والإجازات والندب والنقل (مادة 10 و12)</div>
    <table>
        <thead>
            <tr>
                <th>الفئة العمرية</th>
                <th>نسبة الاشتراك المعتمدة (%)</th>
                <th>تاريخ السريان</th>
                <th>البيان والملاحظات</th>
            </tr>
        </thead>
        <tbody>
            @forelse($secondmentRates as $sRate)
            <tr>
                <td>{{ $sRate->age_category_name ?? $sRate->age_category }}</td>
                <td style="font-weight: bold; text-align: center;">{{ number_format($sRate->rate, 2) }}%</td>
                <td>{{ optional($sRate->effective_from)->format('Y-m-d') ?? '1994-06-01' }}</td>
                <td>حصة العضو مضافاً إليها حصة الهيئة المعفاة</td>
            </tr>
            @empty
            <tr><td colspan="4" style="text-align: center;">لا توجد سجلات مسجلة</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">6. جدول نسب الميزة عند التقاعد المبكر والوفاة والعجز (سن الخروج)</div>
    <table>
        <thead>
            <tr>
                <th>سن الخروج</th>
                <th>نسبة الاستحقاق من مكافأة نهاية الخدمة (%)</th>
                <th>السند القانوني</th>
            </tr>
        </thead>
        <tbody>
            @forelse($exitAgePercentages as $exit)
            <tr>
                <td style="text-align: center;">{{ $exit->age }} سنة</td>
                <td style="font-weight: bold; text-align: center;">{{ number_format($exit->percentage, 2) }}%</td>
                <td>جدول نسب الخروج اللائحي المعتمد</td>
            </tr>
            @empty
            <tr><td colspan="3" style="text-align: center;">لا توجد سجلات مسجلة</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">7. جدول رسوم العضوية والانضمام حسب سن العضو (مادة 5 بند ج ومادة 4/د)</div>
    <table>
        <thead>
            <tr>
                <th>سن العضو عند الانضمام</th>
                <th>مضاعف أجر الاشتراك الشهري</th>
                <th>البيان</th>
            </tr>
        </thead>
        <tbody>
            @forelse($membershipFees as $fee)
            <tr>
                <td style="text-align: center;">{{ $fee->age_from }} إلى {{ $fee->age_to }} سنة</td>
                <td style="font-weight: bold; text-align: center;">{{ number_format($fee->multiplier, 2) }} شهر</td>
                <td>رسم انضمام قطعي يسدد لمرة واحدة</td>
            </tr>
            @empty
            <tr><td colspan="3" style="text-align: center;">لا توجد سجلات مسجلة</td></tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>

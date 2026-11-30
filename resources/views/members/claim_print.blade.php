<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
@php
    $isDiffClaim = $claim->parent_claim_id || $claim->claim_type === 'adjustment' || !empty($claim->is_difference) || str_contains($claim->notes ?? '', 'فروق');
    $claimPrintTitle = ($isDiffClaim ? 'مطالبة صرف فروق' : 'مطالبة صرف ميزة') . ' - ' . ($claim->member->name ?? '') . ' - رقم ' . ($claim->claim_number ?: $claim->id);
@endphp
    <title>{{ $claimPrintTitle }}</title>
    <meta name="print-title" content="{{ $claimPrintTitle }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 12mm;
        }
        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
            color: #000;
            direction: rtl;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            font-size: 13px;
        }
        .print-container {
            max-width: 210mm;
            margin: 15px auto;
            background: #ffffff;
            padding: 22px 28px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
            position: relative;
        }
        .no-print-toolbar {
            max-width: 210mm;
            margin: 12px auto 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 10px 18px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .header-col-right {
            text-align: right;
            width: 28%;
            font-size: 12px;
            line-height: 1.4;
            color: #1e293b;
        }
        .header-col-center {
            text-align: center;
            width: 44%;
        }
        .header-col-left {
            text-align: left;
            width: 28%;
        }
        .claim-badge {
            display: inline-block;
            border: 2px dashed #0f172a;
            padding: 4px 10px;
            font-weight: bold;
            font-size: 13px;
            border-radius: 6px;
            background-color: #f8fafc;
            text-align: center;
        }
        .section-title {
            background-color: #f1f5f9;
            padding: 4px 10px;
            font-weight: 800;
            border: 1px solid #334155;
            margin-bottom: 6px;
            font-size: 13.5px;
            display: block;
            color: #0f172a;
            border-radius: 4px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 12.5px;
        }
        .info-table td {
            padding: 5px 8px;
            border: 1px solid #94a3b8;
            vertical-align: middle;
        }
        .info-table td.label {
            font-weight: 700;
            width: 18%;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .fin-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            text-align: center;
            font-size: 13px;
        }
        .fin-table th {
            background-color: #e2e8f0;
            padding: 6px;
            border: 1px solid #475569;
            font-weight: 800;
            color: #0f172a;
        }
        .fin-table td {
            padding: 6px 8px;
            border: 1px solid #64748b;
        }
        .fin-table .total-row {
            background-color: #d1e7dd !important;
            font-weight: 800;
            font-size: 14.5px;
        }
        .calc-note-box {
            border: 1px dashed #0284c7;
            background-color: #f0f9ff;
            border-radius: 5px;
            padding: 5px 8px;
            font-size: 11px;
            color: #0369a1;
            line-height: 1.45;
            margin-bottom: 8px;
        }
        .payment-channels-box {
            border: 1px solid #334155;
            border-radius: 5px;
            padding: 6px 8px;
            margin-bottom: 8px;
            background-color: #f8fafc;
            font-size: 11.5px;
            line-height: 1.45;
        }
        .legal-note {
            border: 1px solid #64748b;
            padding: 5px 8px;
            border-radius: 5px;
            font-size: 10.5px;
            margin-bottom: 8px;
            text-align: justify;
            line-height: 1.35;
            background-color: #f8fafc;
        }
        .print-signatures-block {
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1.5px solid #334155;
            page-break-inside: avoid;
        }
        .sig-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            text-align: center;
            width: 100%;
        }
        .sig-col-row1 {
            width: 48%;
            text-align: center;
        }
        .sig-col-row2 {
            width: 38%;
            text-align: center;
        }
        .sig-stamp-col {
            width: 20%;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .sig-role {
            font-weight: 800;
            font-size: 12.5px;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .sig-name {
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
        }
        .sig-line {
            color: #475569;
            font-size: 11px;
            letter-spacing: 1.5px;
        }
        .global-footer {
            border-top: 1px solid #cbd5e1;
            margin-top: 8px;
            padding-top: 4px;
            font-size: 10px;
            display: flex;
            justify-content: space-between;
            color: #64748b;
        }
        @media print {
            * { box-sizing: border-box; }
            body {
                background: #ffffff;
            }
            .no-print, .no-print-toolbar {
                display: none !important;
            }
            .print-container {
                box-shadow: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
                width: 100%;
                border: none;
                overflow: visible !important;
            }
            .table-responsive { overflow: visible !important; }
            .badge { white-space: normal !important; }
            tr, .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

    <!-- شريط أدوات التحكم (يختفي عند الطباعة) -->
    <div class="no-print-toolbar no-print">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('members.pending_claims') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                <i class="fas fa-arrow-right me-1"></i> رجوع للمطالبات المعلقة
            </a>
            <span class="badge {{ $claim->status === 'completed' ? 'bg-success' : ($claim->paid_amount > 0 ? 'bg-warning text-dark' : 'bg-primary') }} px-3 py-2 fs-6">
                {{ $claim->status === 'completed' ? 'معتمدة ومكتملة' : ($claim->paid_amount > 0 ? 'سداد جزئي (' . number_format($claim->paid_amount, 2) . ' ج.م)' : 'بانتظار السداد بالخزينة') }}
            </span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary fw-bold shadow-sm px-4">
                <i class="fas fa-print me-1"></i> طباعة الاستمارة الآن
            </button>
        </div>
    </div>

    <!-- حاوية الاستمارة الرسمية A4 -->
    <div class="print-container">
        <!-- الترويسة الحكومية الرسمية -->
        <div class="header">
            <div class="header-col-right">
                <div style="font-weight: 800; font-size: 13px;">جمهورية مصر العربية</div>
                <div>وزارة النقل</div>
                <div>الهيئة العامة للطرق والكباري</div>
            </div>
            <div class="header-col-center">
                @if(fund_logo())
                    <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; margin-bottom: 2px;">
                @endif
                <h2 style="margin: 0; font-size: 17px; font-weight: 900; color: #0f172a;">{{ fund_name() }}</h2>
                <div style="font-size: 11.5px; font-weight: 700; color: #475569; margin-top: 1px;">{{ fund_decree() }}</div>
                <div style="font-size: 13.5px; font-weight: 800; color: #1e3a8a; margin-top: 3px; text-decoration: underline;">استمارة انضمام عضو جديد ومطالبة سداد مالية</div>
            </div>
            <div class="header-col-left">
                <div class="claim-badge">
                    <div style="font-size: 10px; color: #64748b; font-weight: bold;">رقم المطالبة المؤرشفة</div>
                    <div style="font-family: monospace; font-size: 14px; font-weight: 900; color: #0f172a;">{{ $claim->claim_number }}</div>
                </div>
            </div>
        </div>

        <!-- أولاً: البيانات الشخصية والإدارية للعضو -->
        <div class="section-title">أولاً: البيانات الشخصية والإدارية للعضو</div>
        <table class="info-table">
            <tr>
                <td class="label">اسم العضو:</td>
                <td colspan="3"><strong style="font-size: 14.5px; color: #0f172a;">{{ $claim->name }}</strong></td>
            </tr>
            <tr>
                <td class="label">الرقم القومي:</td>
                <td><strong style="letter-spacing: 0.5px; font-family: monospace; font-size: 13px;">{{ $claim->national_id }}</strong></td>
                <td class="label">رقم الموظف:</td>
                <td>{{ $claim->employee_id ?: '---' }}</td>
            </tr>
            <tr>
                <td class="label">جهة العمل الأصلي:</td>
                <td>{{ $claim->organization ?: '---' }}</td>
                <td class="label">الإدارة / القسم:</td>
                <td>
                    {{ $claim->department ?: '---' }}
                    @if($claim->section && $claim->section !== '---')
                        / {{ $claim->section }}
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">الوظيفة المُسجلة:</td>
                <td>{{ $claim->job_title ?: '---' }}</td>
                <td class="label">حالة الانتداب:</td>
                <td>{{ $claim->is_seconded ? 'نعم (منتدب / معار)' : 'أساسي بالجهة' }}</td>
            </tr>
            <tr>
                <td class="label">تاريخ التعيين بالجهة:</td>
                <td>{{ $claim->hiring_date ? \Carbon\Carbon::parse($claim->hiring_date)->format('Y-m-d') : '---' }}</td>
                <td class="label">ملاحظات إدارية:</td>
                <td>{{ $claim->notes ?: 'لا توجد ملاحظات' }}</td>
            </tr>
        </table>

        <!-- ثانياً: البيانات الاكتوارية وتاريخ الصندوق -->
        @php
            $feeDetails = $feeDetails ?? null;
            if (!$feeDetails && $claim->birth_date && $claim->join_date && $claim->basic_salary) {
                $feeDetails = (new \App\Services\MembershipFeeService)->calculateJoiningFee($claim->birth_date, $claim->join_date, (float) $claim->basic_salary);
            }

            $exactYears = $feeDetails['age_years'] ?? $claim->age_years;
            $extraMonths = $feeDetails['extra_months'] ?? 0;
            $daysRemainder = $feeDetails['days_remainder'] ?? 0;
            $baseMultiplier = $feeDetails['base_multiplier'] ?? $claim->multiplier;
            $nextMultiplier = $feeDetails['next_multiplier'] ?? $baseMultiplier;
            $multiplierDiff = $feeDetails['multiplier_diff'] ?? 0;
            $monthlyIncrement = $feeDetails['monthly_increment'] ?? 0;
            $appliedMultiplier = $feeDetails['applied_multiplier'] ?? $claim->multiplier;

            $exactAgeText = $exactYears . ' سنة و ' . $extraMonths . ' شهر' . ($daysRemainder > 0 ? " ({$daysRemainder} يوم)" : '');
            $actuarialAgeText = $exactYears . ' سنة' . ($extraMonths > 0 ? " و {$extraMonths} شهر" : ' تماماً');

            if ($claim->is_founder) {
                $calculationExplanation = "عضو مؤسس معفي من الرسوم الإضافية للسن (الانضمام خلال فترة التأسيس بقرار 548 لسنة 1994).";
            } elseif ($multiplierDiff > 0 && $extraMonths > 0) {
                $calculationExplanation = "السن الاكتواري المعتمد: {$exactYears} سنة و {$extraMonths} أشهر (المادة 4 من اللائحة). تقع الشريحة العمرية بين سن ({$exactYears}) عام بنسبة (" . rtrim(rtrim(number_format($baseMultiplier, 4, '.', ''), '0'), '.') . ") وسن (" . ($exactYears + 1) . ") عام بنسبة (" . rtrim(rtrim(number_format($nextMultiplier, 4, '.', ''), '0'), '.') . ")؛ الفارق بين الشريحتين (" . rtrim(rtrim(number_format($multiplierDiff, 4, '.', ''), '0'), '.') . ") ÷ 12 شهراً = (" . rtrim(rtrim(number_format($multiplierDiff / 12, 5, '.', ''), '0'), '.') . ") شهرياً × {$extraMonths} أشهر = أثر شهور (+{$monthlyIncrement}) لتصبح النسبة المطبقة (" . rtrim(rtrim(number_format($appliedMultiplier, 4, '.', ''), '0'), '.') . ") مضروبة في الأجر الوظيفي (" . number_format($claim->basic_salary, 2) . " ج.م).";
            } else {
                $calculationExplanation = "السن الاكتواري المعتمد: {$exactYears} سنة. نسبة الشريحة المطبقة لسن ({$exactYears}) عام وفقاً للجدول الاكتواري هي (" . rtrim(rtrim(number_format($appliedMultiplier, 4, '.', ''), '0'), '.') . ") مضروبة في الأجر الوظيفي (" . number_format($claim->basic_salary, 2) . " ج.م).";
            }
        @endphp

        <div class="section-title">ثانياً: البيانات الاكتوارية وتاريخ الصندوق</div>
        <table class="info-table">
            <tr>
                <td class="label">تاريخ الميلاد المستخرج:</td>
                <td>
                    {{ $claim->birth_date ? \Carbon\Carbon::parse($claim->birth_date)->format('Y-m-d') : '---' }}
                    <span class="text-muted ms-1">({{ $exactAgeText }})</span>
                </td>
                <td class="label">تاريخ الانضمام للصندوق:</td>
                <td><strong class="text-primary">{{ $claim->join_date ? \Carbon\Carbon::parse($claim->join_date)->format('Y-m-d') : '---' }}</strong></td>
            </tr>
            <tr>
                <td class="label">السن الاكتواري المعتمد:</td>
                <td><strong class="text-dark">{{ $actuarialAgeText }}</strong> <small class="text-muted">(مادة 4 من اللائحة)</small></td>
                <td class="label">الأجر الوظيفي للحساب:</td>
                <td><strong style="font-size: 14px;">{{ number_format($claim->basic_salary, 2) }} ج.م</strong></td>
            </tr>
            <tr>
                <td class="label">تاريخ التقاعد الفعلي:</td>
                <td>{{ $claim->retirement_date ? \Carbon\Carbon::parse($claim->retirement_date)->format('Y-m-d') : '---' }}</td>
                <td class="label">المدة المتبقية للتقاعد:</td>
                <td>{{ $claim->remaining_years !== null ? $claim->remaining_years . ' سنة' : '---' }}</td>
            </tr>
        </table>

        <!-- ثالثاً: التحليل المالي لمعادلة رسوم الانضمام المستحقة -->
        <div class="section-title">ثالثاً: التحليل المالي لمعادلة رسوم الانضمام المستحقة</div>
        <table class="fin-table">
            <thead>
                <tr>
                    <th style="width: 32%;">البند المالي</th>
                    <th style="width: 44%;">معادلة الحساب المطبقة</th>
                    <th style="width: 24%;">القيمة المستحقة</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight: bold; text-align: right; padding-right: 12px;">الشق الثابت (رسم التأسيس)</td>
                    <td>{{ number_format($claim->basic_salary, 2) }} ج.م × {{ $claim->fixed_fee_months }} شهر</td>
                    <td style="font-weight: bold;">{{ number_format($claim->base_fee, 2) }} ج.م</td>
                </tr>
                <tr>
                    <td style="font-weight: bold; text-align: right; padding-right: 12px;">الرسوم الإضافية للسن الاكتواري</td>
                    <td>{{ number_format($claim->basic_salary, 2) }} ج.م × {{ rtrim(rtrim(number_format($claim->multiplier, 4, '.', ''), '0'), '.') }} (مضاعف الجدول بعد تسوية الشهور)</td>
                    <td style="font-weight: bold;">{{ number_format($claim->variable_fee, 2) }} ج.م</td>
                </tr>
                <tr class="total-row">
                    <td colspan="2" style="text-align: right; padding-right: 18px;">الإجمالي المطلوب سداده بخزينة الصندوق / البنك لإتمام الانضمام:</td>
                    <td style="color: #065f46; font-size: 15.5px;">{{ number_format($claim->total_fee, 2) }} ج.م</td>
                </tr>
                @if((float) $claim->paid_amount > 0)
                <tr style="background-color: #ecfdf5;">
                    <td colspan="2" style="text-align: right; padding-right: 18px; font-weight: bold; color: #047857;">المسدد فعلياً بالخزينة:</td>
                    <td style="font-weight: bold; color: #047857;">{{ number_format($claim->paid_amount, 2) }} ج.م</td>
                </tr>
                <tr style="background-color: #fef2f2;">
                    <td colspan="2" style="text-align: right; padding-right: 18px; font-weight: bold; color: #b91c1c;">المتبقي للاعتماد النهائي:</td>
                    <td style="font-weight: bold; color: #b91c1c;">{{ number_format(max(0, $claim->total_fee - $claim->paid_amount), 2) }} ج.م</td>
                </tr>
                @endif
            </tbody>
        </table>

        <!-- تفاصيل الأساس الحسابي والرياضي للمعادلة -->
        <div class="calc-note-box">
            <div style="font-weight: 800; color: #0369a1; margin-bottom: 2px;">
                <i class="fas fa-calculator me-1"></i> التفصيل الرياضي والمحاسبي لتحديد نسبة الشريحة العمرية (قرار 548 لسنة 1994):
            </div>
            <div>{{ $calculationExplanation }}</div>
        </div>

        <!-- رابعاً: قنوات وبيانات السداد المعتمدة رسمياً -->
        @php
            $defaultBank = \App\Models\Bank::where('name', 'like', '%الأهلي%')->first() ?? \App\Models\Bank::first();
        @endphp
        <div class="section-title">رابعاً: قنوات وبيانات السداد المعتمدة رسمياً لدى الصندوق</div>
        <div class="payment-channels-box">
            <div style="display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px;">
                <div style="flex: 1; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 10px; background: #ffffff;">
                    <strong style="color: #0f172a; display: block; margin-bottom: 2px; font-size: 12px;">
                        <i class="fas fa-university text-primary" style="margin-left: 4px;"></i> أولاً: الإيداع أو التحويل البنكي المباشر:
                    </strong>
                    <table style="width: 100%; border-collapse: collapse; font-size: 11.5px;">
                        <tr>
                            <td style="width: 85px; font-weight: bold; color: #475569; padding: 1px 0;">اسم البنك:</td>
                            <td style="font-weight: bold; color: #0f172a;">{{ $defaultBank->name ?? 'البنك الأهلي المصري' }} (فرع {{ $defaultBank->branch ?? 'العاصمة' }})</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold; color: #475569; padding: 1px 0;">رقم الحساب:</td>
                            <td style="font-family: monospace; font-size: 13px; font-weight: bold; color: #1e3a8a;">{{ $defaultBank->account_number ?? '0093070621919400019' }}</td>
                        </tr>
                        @if(!empty($defaultBank->iban))
                        <tr>
                            <td style="font-weight: bold; color: #475569; padding: 1px 0;">الآيبان (IBAN):</td>
                            <td style="font-family: monospace; font-size: 11px; color: #334155;">{{ $defaultBank->iban }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td style="font-weight: bold; color: #475569; padding: 1px 0;">اسم المستفيد:</td>
                            <td style="font-weight: bold; color: #0f172a;">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</td>
                        </tr>
                    </table>
                </div>
                <div style="width: 42%; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 10px; background: #ffffff;">
                    <strong style="color: #0f172a; display: block; margin-bottom: 2px; font-size: 12px;">
                        <i class="fas fa-cash-register text-success" style="margin-left: 4px;"></i> ثانياً: التوريد المباشر بالخزينة:
                    </strong>
                    <p style="font-size: 11.5px; color: #334155; margin: 0; line-height: 1.45;">
                        خزينة مقر الصندوق الرئيسي (مبنى الهيئة العامة للطرق والكباري - مدينة نصر) نقداً أو ببطاقات الدفع الإلكتروني بموجب إيصال توريد نقدية رسمي معتمد.
                    </p>
                </div>
            </div>
            <div style="background-color: #fffbeb; border: 1px solid #f59e0b; border-radius: 4px; padding: 4px 8px; font-size: 11px; color: #92400e;">
                <i class="fas fa-exclamation-triangle" style="margin-left: 3px;"></i> <strong>تنبيه إلزامي:</strong>
                يجب تدوين اسم العضو (<strong>{{ $claim->name }}</strong>) والرقم القومي (<strong>{{ $claim->national_id }}</strong>) ورقم المطالبة (<strong>{{ $claim->claim_number }}</strong>) في إشعار التحويل البنكي، مع تسليم صورة الإشعار لإدارة الصندوق لقيده بالدفاتر وإصدار سند القبض الرسمي.
            </div>
        </div>

        <!-- ملاحظة قانونية هامة لإتمام الانضمام -->
        <div class="legal-note">
            <strong>ملاحظة قانونية هامة لإتمام الانضمام:</strong><br>
            يُعد هذا البيان استمارة ومطالبة مالية استرشادية صالحة لفترة محدودة، وتم أرشفتها بالنظام برقمها المرجعي. يُعتد بـ <u>تاريخ إيصال إيداع البنك أو إيصال سداد الخزينة</u> كتاريخ انضمام فعلي ورسمي للصندوق، وبناءً عليه يتم استكمال إجراءات التسجيل النهائي.
        </div>

        <!-- التوقيعات المعتمدة الرسمية مقسمة على سطرين: الأول لمقدم الطلب والثاني لتوقيعات قسم الاشتراكات المعتمدة -->
        <div class="print-signatures-block">
            <div style="display: flex; justify-content: center; margin-bottom: 12px;">
                <div style="width: 320px; text-align: center;">
                    <div class="sig-role">توقيع العضو مقدم الطلب</div>
                    <div class="sig-name">{{ $claim->name }}</div>
                    <div class="sig-line">التوقيع: ....................................................</div>
                </div>
            </div>

            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS])
        </div>

        <!-- التذييل الرسمي -->
        <div class="global-footer">
            <span>تم الإصدار بواسطة: {{ $claim->creator->name ?? auth()->user()->name ?? 'مدير النظام' }}</span>
            <span>تاريخ وتوقيت الطباعة: {{ now()->format('Y/m/d - h:i A') }}</span>
            <span>صفحة 1 من 1</span>
        </div>
    </div>

</body>
</html>

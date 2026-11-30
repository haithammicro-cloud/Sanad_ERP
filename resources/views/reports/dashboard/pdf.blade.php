@extends('reports.layouts.base', [
    'title'            => 'لوحة المؤشرات التنفيذية والرقابية',
    'subtitle'         => 'ملخص المؤشرات والرسوم البيانية المعتمدة لصندوق التأمين الخاص',
    'periodText'       => 'الموقف كما في ' . date('Y-m-d H:i'),
    'reportCode'       => 'EXEC-DASHBOARD',
    'serialNo'         => $serialNo ?? null,
    'verificationCode' => $verificationCode ?? null,
    'verifyUrl'        => $verifyUrl ?? null,
    'issuedBy'         => $issuedBy ?? (auth()->user()?->name ?? 'مدير النظام'),
])

@section('content')

    <!-- جدول ملخص بطاقات المؤشرات الرئيسية -->
    <h3 style="color: #1e3a8a; border-bottom: 2px solid #1e3a8a; padding-bottom: 4px; margin-bottom: 12px; font-size: 11pt;">
        أولاً: ملخص المؤشرات التنفيذية (KPIs)
    </h3>

    <table class="data-table" style="margin-bottom: 20px;">
        <thead>
            <tr>
                <th style="width: 50%; text-align: right;">المؤشر الرقابي</th>
                <th style="width: 30%; text-align: left;">القيمة الرقمية</th>
                <th style="width: 20%; text-align: center;">الوحدة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($kpis as $kpi)
                @if(!empty($kpi['available']))
                    <tr>
                        <td style="text-align: right; font-weight: bold;">{{ $kpi['title'] }}</td>
                        <td style="text-align: left; font-family: monospace; font-weight: bold; color: #1e3a8a;">
                            {{ $kpi['value'] }}
                        </td>
                        <td style="text-align: center; color: #64748b;">{{ $kpi['unit'] }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <!-- الرسوم البيانية المعتمدة (صور Base64 الملتقطة من المتصفح) -->
    <h3 style="color: #1e3a8a; border-bottom: 2px solid #1e3a8a; padding-bottom: 4px; margin-bottom: 12px; margin-top: 15px; font-size: 11pt;">
        ثانياً: التحليل البياني والتوزيع الهيكلي
    </h3>

    <table style="width: 100%; border: none;">
        <tr>
            @if(!empty($images['monthly']))
                <td style="width: 60%; vertical-align: top; padding-left: 10px; border: none;">
                    <div style="border: 1px solid #cbd5e1; padding: 8px; text-align: center;">
                        <div style="font-weight: bold; margin-bottom: 6px; font-size: 9pt; color: #334155;">اتجاه التحصيل الشهري للسنة الحالية</div>
                        <img src="{{ $images['monthly'] }}" style="width: 100%; max-height: 220px;">
                    </div>
                </td>
            @endif
            @if(!empty($images['members']))
                <td style="width: 40%; vertical-align: top; padding-right: 10px; border: none;">
                    <div style="border: 1px solid #cbd5e1; padding: 8px; text-align: center;">
                        <div style="font-weight: bold; margin-bottom: 6px; font-size: 9pt; color: #334155;">توزيع الأعضاء حسب الحالة</div>
                        <img src="{{ $images['members'] }}" style="width: 100%; max-height: 220px;">
                    </div>
                </td>
            @endif
        </tr>
        <tr>
            @if(!empty($images['assets']))
                <td style="width: 50%; vertical-align: top; padding-left: 10px; padding-top: 15px; border: none;">
                    <div style="border: 1px solid #cbd5e1; padding: 8px; text-align: center;">
                        <div style="font-weight: bold; margin-bottom: 6px; font-size: 9pt; color: #334155;">توزيع الأصول الاستثمارية</div>
                        <img src="{{ $images['assets'] }}" style="width: 100%; max-height: 200px;">
                    </div>
                </td>
            @endif
            @if(!empty($images['loans']))
                <td style="width: 50%; vertical-align: top; padding-right: 10px; padding-top: 15px; border: none;">
                    <div style="border: 1px solid #cbd5e1; padding: 8px; text-align: center;">
                        <div style="font-weight: bold; margin-bottom: 6px; font-size: 9pt; color: #334155;">أرصدة القروض حسب الحالة</div>
                        <img src="{{ $images['loans'] }}" style="width: 100%; max-height: 200px;">
                    </div>
                </td>
            @endif
        </tr>
    </table>

@endsection

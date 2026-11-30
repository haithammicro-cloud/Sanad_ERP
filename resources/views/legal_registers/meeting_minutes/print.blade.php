<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>محضر اجتماع رسمي - {{ $meetingMinute->session_number }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body {
            font-family: 'Amiri', 'Tajawal', serif;
            background-color: #f8fafc;
            color: #111827;
            padding: 20px;
            font-size: 15pt;
            line-height: 1.8;
        }
        .print-container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 40px 50px;
            border: 2px solid #000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .official-header {
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .bismillah {
            font-size: 16pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 15px;
        }
        .section-box {
            border: 1px solid #1f2937;
            padding: 15px 20px;
            margin-bottom: 20px;
            background-color: #fff;
        }
        .section-title {
            font-size: 14pt;
            font-weight: bold;
            background: #f3f4f6;
            padding: 4px 12px;
            border: 1px solid #000;
            display: inline-block;
            margin-top: -30px;
            margin-bottom: 12px;
        }
        .content-text {
            white-space: pre-line;
            text-align: justify;
        }
        .signature-table td {
            padding: 20px 10px 5px;
            text-align: center;
            vertical-align: top;
        }
        @media print {
            * { box-sizing: border-box; }
            body {
                background: #fff;
                padding: 0;
                font-size: 12pt;
            }
            .print-container {
                border: 2px solid #000;
                padding: 18px 24px;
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
                size: A4 portrait;
                margin: 12mm 15mm;
            }
        }
    </style>
</head>
<body>

    <!-- Controls -->
    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
            🖨️ طباعة المحضر الرسمي (A4)
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4 ms-2">
            إغلاق
        </button>
    </div>

    <div class="print-container">
        <!-- البسملة -->
        <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

        <!-- الترويسة الرسمية -->
        <div class="official-header">
            <div class="row align-items-center">
                <div class="col-8">
                    <div class="fw-bold fs-6">جمهورية مصر العربية</div>
                    <div class="fw-bold fs-6">الهيئة العامة للرقابة المالية - إدارة صناديق التأمين الخاصة</div>
                    <div class="fw-bold fs-5 text-dark">صندوق التأمين الخاص للعاملين</div>
                    <div class="small text-muted">سجل المحاضر المعتمد رسمياً (المادة 23 من اللائحة التنفيذية)</div>
                </div>
                <div class="col-4 text-start">
                    <div class="border p-2 text-center bg-light">
                        <div class="small fw-bold">رقم القيد والتسجيل</div>
                        <div class="fw-bold fs-6">صندوق تأمين خاص</div>
                        <div class="small text-muted">تاريخ المحضر: {{ $meetingMinute->meeting_date?->format('Y/m/d') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- عنوان المحضر -->
        <div class="text-center my-3 pb-2 border-bottom border-dark">
            <h4 class="fw-bold mb-1">
                @if($meetingMinute->meeting_type == 'board')
                    محضر اجتماع مجلس إدارة الصندوق
                @else
                    محضر اجتماع الجمعية العمومية ({{ $meetingMinute->assembly_nature == 'extraordinary' ? 'غير العادية' : 'العادية' }})
                @endif
            </h4>
            <div class="fs-5 fw-bold text-dark">{{ $meetingMinute->session_number }}</div>
        </div>

        <!-- 1. ديباجة الانعقاد والنصاب القانوني -->
        <div class="section-box mt-4">
            <div class="section-title">أولاً: إثبات الحضور وصحة الانعقاد والنصاب القانوني</div>
            <p class="content-text mb-2">
                إنه في يوم <strong>{{ $meetingMinute->meeting_date?->locale('ar')->isoFormat('dddd') ?? '' }}</strong> 
                الموافق <strong>{{ $meetingMinute->meeting_date?->format('Y/m/d') }}</strong>، 
                انعقدت الجلسة بمقر <strong>{{ $meetingMinute->location ?? 'المقر الرئيسي للصندوق' }}</strong>.
            </p>
            <p class="content-text mb-2">
                <strong>بيان النصاب القانوني:</strong> 
                بلغ إجمالي عدد السادة الأعضاء المدعوين (<strong>{{ number_format($meetingMinute->total_members_count ?? 0) }}</strong>) عضواً، 
                وحضر الجلسة فعلياً ووقع بكشف الحضور عدد (<strong>{{ number_format($meetingMinute->attendees_count ?? 0) }}</strong>) عضواً، 
                بنسبة حضور بلغت (<strong>{{ $meetingMinute->attendance_rate }} %</strong>).
            </p>
            <div class="p-2 border bg-light my-2">
                @if($meetingMinute->quorum_met)
                    <strong>الشهادة القانونية:</strong> 
                    @if($meetingMinute->meeting_type == 'board')
                        تحقق النصاب القانوني الكامل لصحة انعقاد مجلس الإدارة بحضور الأغلبية المطلقة لأعضائه إعمالاً لنص المادة (40 مكرر 1) من اللائحة التنفيذية، وتعتبر الجلسة قانونية وقراراتها نافذة وملزمة.
                    @else
                        تحقق النصاب القانوني المقرر لصحة انعقاد الجمعية العمومية إعمالاً لنص المادة (27) من اللائحة التنفيذية، وتعتبر الجلسة صحيحة قانوناً وقراراتها نافذة.
                    @endif
                @else
                    <strong>تنبيه النصاب:</strong> لم يكتمل النصاب القانوني المطلوب للجلسة، وتؤجل المناقشة وفقاً للقواعد والضوابط المنصوص عليها باللائحة.
                @endif
            </div>

            @if($meetingMinute->attendees)
            <div class="mt-2">
                <strong>السادة الحاضرون:</strong>
                <div class="small p-2 bg-light border content-text">{{ $meetingMinute->attendees }}</div>
            </div>
            @endif

            @if($meetingMinute->absentees)
            <div class="mt-2">
                <strong>المعتذرون والغائبون:</strong>
                <div class="small p-2 bg-light border text-muted content-text">{{ $meetingMinute->absentees }}</div>
            </div>
            @endif
        </div>

        <!-- 2. جدول الأعمال -->
        @if($meetingMinute->agenda)
        <div class="section-box mt-4">
            <div class="section-title">ثانياً: جدول الأعمال المعروض للمناقشة</div>
            <div class="content-text">{{ $meetingMinute->agenda }}</div>
        </div>
        @endif

        <!-- 3. القرارات الصادرة -->
        <div class="section-box mt-4 border-2 border-dark">
            <div class="section-title bg-dark text-white">ثالثاً: القرارات الصادرة المعتمدة عن الجلسة</div>
            <p class="small text-muted mb-2">بعد المداولة والمناقشة، أصدرت الجلسة القرارات التالية:</p>
            <div class="content-text fw-bold" style="font-size: 14pt; line-height: 2;">
                {{ $meetingMinute->decisions }}
            </div>
        </div>

        <!-- 4. التوصيات والملاحظات الإدارية -->
        @if($meetingMinute->recommendations)
        <div class="section-box mt-4">
            <div class="section-title">رابعاً: التوصيات والملاحظات الإدارية</div>
            <div class="content-text">{{ $meetingMinute->recommendations }}</div>
        </div>
        @endif

        <!-- 5. نتائج التصويت -->
        @if($meetingMinute->voting_results)
        <div class="section-box mt-4">
            <div class="section-title">خامساً: نتائج التصويت وإقرار الجلسة</div>
            <div class="content-text fw-bold">{{ $meetingMinute->voting_results }}</div>
        </div>
        @endif

        <!-- اختتام المحضر والتوقيعات -->
        <div class="mt-4 pt-2">
            <p class="mb-3">وانتهت أعمال الجلسة في موعدها، وأقفل هذا المحضر عقب إثبات ما تقدم وتوقيعه من المختصين طبقاً للائحة.</p>
            
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])

            <div class="text-center mt-3 pt-2 border-top small text-muted">
                نظام سند المالي لإدارة صناديق التأمين الخاصة — تم استخراج هذا المحضر في {{ date('Y/m/d H:i') }}
            </div>
        </div>
    </div>

</body>
</html>

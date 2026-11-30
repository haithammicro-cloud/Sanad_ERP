<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>كشف استحقاق وصرف - {{ $batch->batch_number }}</title>
    
    @if(fund_logo())
        <link rel="icon" href="{{ fund_logo() }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">

    <style>
        body {
            font-family: 'Cairo', 'Tajawal', Tahoma, sans-serif;
            background-color: #f8fafc;
            color: #111827;
            padding: 20px;
            font-size: 13pt;
        }
        .sheet-container {
            max-width: 950px;
            margin: 0 auto;
            background: #fff;
            padding: 30px 40px;
            border: 2px solid #0f172a;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .official-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .bismillah {
            font-size: 15pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 12px;
            font-family: 'Amiri', 'Tajawal', serif;
        }
        .table-recipients {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 20px;
        }
        .table-recipients th, .table-recipients td {
            border: 1px solid #334155;
            padding: 8px 12px;
            text-align: center;
            vertical-align: middle;
        }
        .table-recipients th {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 11pt;
        }
        .signature-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }
        .signature-table td {
            padding: 10px;
            text-align: center;
            vertical-align: top;
            font-size: 11pt;
            width: 25%;
        }
        .stamp-box {
            border: 2px dashed #94a3b8;
            border-radius: 8px;
            padding: 10px;
            display: inline-block;
            min-width: 130px;
            min-height: 100px;
        }
        @media print {
            * { box-sizing: border-box; }
            body { background: #fff; padding: 0; font-size: 10.5pt; }
            .sheet-container { border: 2px solid #000; padding: 14px 18px; max-width: 100%; width: 100%; box-shadow: none; overflow: visible !important; }
            .table-responsive { overflow: visible !important; }
            tr, .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
            .no-print { display: none !important; }
            @page { size: A4 portrait; margin: 10mm; }
        }
    </style>
</head>
<body>

    @php
        $sortBy = $sortBy ?? request('sort_by', 'custom');
        $rawItems = $sortedItems ?? app(\App\Services\ManagementAllowanceService::class)->sortBatchItems($batch, $sortBy);
        $filterAllowanceId = request('allowance_id');

        // استخراج قائمة البنود الفريدة الموجودة في الدفعة
        $uniqueAllowances = [];
        foreach ($rawItems as $it) {
            $aId = $it['allowance_id'] ?? null;
            if ($aId && !isset($uniqueAllowances[$aId])) {
                $uniqueAllowances[$aId] = [
                    'id' => $aId,
                    'code' => $it['allowance_code'] ?? '',
                    'name' => $it['allowance_name'] ?? '',
                ];
            }
        }

        // تصفية البنود إن تم اختيار بند محدد
        if ($filterAllowanceId) {
            $items = array_values(array_filter($rawItems, fn($it) => ($it['allowance_id'] ?? null) == $filterAllowanceId));
            $activeAllowanceName = $uniqueAllowances[$filterAllowanceId]['name'] ?? 'بدل محدد';
            $activeAllowanceCode = $uniqueAllowances[$filterAllowanceId]['code'] ?? '';
        } elseif ($batch->managementAllowance) {
            $items = $rawItems;
            $activeAllowanceName = $batch->managementAllowance->name;
            $activeAllowanceCode = $batch->managementAllowance->code;
        } else {
            $items = $rawItems;
            $activeAllowanceName = 'بدلات ومكافآت إدارة الصندوق';
            $activeAllowanceCode = '';
        }

        $calcTotal = 0;
        foreach ($items as $it) {
            $calcTotal += (float) ($it['amount'] ?? 0);
        }
    @endphp

    <!-- شريط التحكم والطباعة والتصفية والترتيب للبنود -->
    <div class="container text-center mb-3 no-print">
        <div class="d-flex justify-content-center align-items-center gap-2 mb-2 flex-wrap">
            <button onclick="window.print()" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
                <i class="fas fa-print me-1"></i> طباعة الكشف الرسمي (A4)
            </button>
            <div class="d-inline-flex align-items-center gap-2 bg-white px-3 py-2 rounded border shadow-sm">
                <label for="printSortBySelect" class="small fw-bold text-muted mb-0">
                    <i class="fas fa-sort-amount-down me-1"></i> ترتيب الأسماء:
                </label>
                <select id="printSortBySelect" class="form-select form-select-sm fw-bold" style="width: auto;" onchange="const u = new URL(window.location.href); u.searchParams.set('sort_by', this.value); window.location.href = u.toString();">
                    <option value="custom" {{ $sortBy === 'custom' ? 'selected' : '' }}>الترتيب المعتمد للكشف</option>
                    <option value="name_asc" {{ $sortBy === 'name_asc' ? 'selected' : '' }}>ترتيب أبجدي (أ - ي)</option>
                    <option value="amount_desc" {{ $sortBy === 'amount_desc' ? 'selected' : '' }}>حسب المبلغ (تنازلي)</option>
                    <option value="amount_asc" {{ $sortBy === 'amount_asc' ? 'selected' : '' }}>حسب المبلغ (تصاعدي)</option>
                </select>
            </div>
            <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4">
                <i class="fas fa-times me-1"></i> إغلاق
            </button>
        </div>

        @if(count($uniqueAllowances) > 1)
        <div class="bg-white p-2 rounded border shadow-sm d-inline-flex flex-wrap justify-content-center align-items-center gap-2">
            <span class="fw-bold small text-muted"><i class="fas fa-filter me-1"></i> تفرقة البنود للطباعة المستقلة:</span>
            <a href="{{ route('management-allowances.batches.print', ['batch' => $batch->id, 'sort_by' => $sortBy]) }}" class="btn btn-sm {{ !$filterAllowanceId ? 'btn-dark fw-bold' : 'btn-outline-dark' }}">
                كافة البنود المجمعة ({{ count($rawItems) }})
            </a>
            @foreach($uniqueAllowances as $ua)
                <a href="{{ route('management-allowances.batches.print', ['batch' => $batch->id, 'allowance_id' => $ua['id'], 'sort_by' => $sortBy]) }}" class="btn btn-sm {{ $filterAllowanceId == $ua['id'] ? 'btn-primary fw-bold' : 'btn-outline-primary' }}">
                    <i class="fas fa-file-invoice me-1"></i> كشف [{{ $ua['name'] }}] فقط
                </a>
            @endforeach
        </div>
        @endif
    </div>

    <div class="sheet-container">
        <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

        <!-- الترويسة الرسمية -->
        <div class="official-header">
            <div class="row align-items-center">
                <div class="col-8">
                    <div class="fw-bold fs-6">جمهورية مصر العربية - وزارة النقل</div>
                    <div class="fw-bold fs-5 text-dark">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</div>
                    <div class="small text-muted">المسجل برقم 548 لسنة 1994 | الإدارة المالية وشؤون العاملين</div>
                </div>
                <div class="col-4 text-start">
                    @if(fund_logo())
                        <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 75px; object-fit: contain;">
                    @else
                        <div class="fw-bold text-muted small border p-2 text-center rounded">شعار الصندوق الرسمي</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- عنوان المستند والمعلومات الأساسية -->
        <div class="text-center mb-3">
            <h4 class="fw-bold mb-1 text-decoration-underline">كشف استحقاق وصرف [ {{ $activeAllowanceName }} ]</h4>
            <div class="fw-bold text-secondary">
                عن شهر ({{ $batch->month }} / {{ $batch->year }}) — تاريخ الاستحقاق: {{ $batch->payment_date ? $batch->payment_date->format('Y/m/d') : '---' }}
            </div>
        </div>

        <div class="row g-2 mb-3 small bg-light p-2 rounded border">
            <div class="col-6 col-md-3">
                <strong>رقم الدفعة:</strong> <span class="font-monospace fw-bold">{{ $batch->batch_number }}</span>
            </div>
            <div class="col-6 col-md-3">
                <strong>إجمالي الكشف:</strong> <span class="fw-bold text-success font-monospace">{{ number_format($calcTotal, 2) }} ج.م</span>
            </div>
            <div class="col-6 col-md-3">
                <strong>عدد المستحقين:</strong> <span class="fw-bold">{{ count($items) }} مستحق</span>
            </div>
            <div class="col-6 col-md-3">
                <strong>حالة الدفعة:</strong> 
                <span class="badge {{ $batch->status == 'paid' ? 'bg-primary' : ($batch->status == 'approved' ? 'bg-success' : 'bg-warning text-dark') }}">
                    {{ $batch->status == 'paid' ? 'تم الصرف (سند #' . ($batch->voucher?->voucher_number ?? '---') . ')' : ($batch->status == 'approved' ? 'معتمدة للصرف' : 'قيد المراجعة والاعتماد') }}
                </span>
            </div>
        </div>

        @php
            $letterTemplate = \App\Models\DisbursementLetterTemplate::resolveForAllowanceBatch($activeAllowanceName);
            $renderedLetter = $letterTemplate?->renderWithContext([
                'item_name' => $activeAllowanceName,
                'period' => "{$batch->month} / {$batch->year}",
                'amount' => $calcTotal,
                'count' => count($items),
                'reference' => $batch->batch_number,
                'date' => $batch->payment_date ? $batch->payment_date->format('Y/m/d') : date('Y/m/d'),
                'beneficiary' => count($items) === 1 ? ($items[0]['recipient_name'] ?? $activeAllowanceName) : 'السادة المستحقون بالكشف',
            ]);
        @endphp
        @if($renderedLetter)
        <div class="p-3 mb-3 bg-white border border-dark rounded small" style="line-height: 1.7; text-align: justify;">
            @if(!empty($renderedLetter['addressee']))
                <div class="fw-bold text-dark mb-1">{{ $renderedLetter['addressee'] }}</div>
            @endif
            @if(!empty($renderedLetter['subject_line']))
                <div class="fw-bold text-primary mb-1">{{ $renderedLetter['subject_line'] }}</div>
            @endif
            <div class="text-dark">{{ $renderedLetter['preamble_text'] }}</div>
            @if(!empty($renderedLetter['closing_text']))
                <div class="fw-bold text-dark mt-2">{{ $renderedLetter['closing_text'] }}</div>
            @endif
        </div>
        @endif

        <!-- جدول المستحقين المفصل للبند -->
        <table class="table-recipients">
            <thead>
                <tr>
                    <th style="width: 5%;">م</th>
                    <th style="width: 35%;">اسم المستحق المكلف</th>
                    <th style="width: 20%;">الصفة / جهة التكليف</th>
                    <th style="width: 20%;">بند الصرف</th>
                    <th style="width: 20%;">المبلغ المستحق (ج.م)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $idx => $it)
                    @php $amt = (float) ($it['amount'] ?? 0); @endphp
                    <tr>
                        <td class="fw-bold">{{ $idx + 1 }}</td>
                        <td class="text-end fw-bold ps-3">{{ $it['recipient_name'] ?? 'مستحق غير محدد' }}</td>
                        <td class="small text-muted">
                            @php
                                $t = class_basename($it['assignable_type'] ?? '');
                                $tLabel = match($t) {
                                    'FundOperator' => 'العاملون بالصندوق',
                                    'BoardMember' => 'مجلس الإدارة',
                                    'Member' => 'عضو بالهيئة',
                                    default => 'مكلف معتمد',
                                };
                            @endphp
                            {{ $tLabel }}
                        </td>
                        <td class="fw-bold">{{ $it['allowance_name'] ?? $activeAllowanceName }}</td>
                        <td class="fw-bold font-monospace text-end pe-3">{{ number_format($amt, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-3 text-muted">لا توجد بيانات مستحقين مسجلة لهذا البند.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background-color: #f8fafc; font-weight: bold; border-top: 2px solid #0f172a;">
                    <td colspan="4" class="text-start ps-3 fs-6">إجمالـــي مبلـــغ كشـــف [ {{ $activeAllowanceName }} ]:</td>
                    <td class="font-monospace fs-6 text-end pe-3 text-success">{{ number_format($calcTotal, 2) }} ج.م</td>
                </tr>
            </tfoot>
        </table>

        <!-- إقرار التوجيه المالي والتفقيط المستقل -->
        <div class="border rounded p-2 mb-4 bg-light small">
            <div>
                <strong>التوجيه المحاسبي المعتمد:</strong> 
                يُخصم الإجمالي من حساب مصروفات <strong>{{ $activeAllowanceName }}</strong> (دليل الحسابات كود 5105 / 5201) ويُصرف بشيك بنكي مستقل من حساب البنك (كود 1101).
            </div>
            @if($batch->voucher)
                <div class="mt-1">
                    <strong>بيانات الصرف البنكي:</strong> تم إصدار سند الصرف رقم <span class="font-monospace fw-bold">{{ $batch->voucher->voucher_number }}</span> بتأشيرة صرف من <span class="fw-bold">{{ $batch->voucher->payment_method_label ?? 'البنك' }}</span>.
                </div>
            @endif
        </div>

        <!-- جدول التوقيعات والاعتمادات الرسمية والختم -->
        @include('partials.print_signatures', [
            'department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS,
            'extraSigners' => [
                ['role' => 'إعداد شؤون العاملين', 'name' => $batch->creator->name ?? 'مدير النظام', 'line' => 'التوقيع'],
            ],
        ])

        <div class="text-center text-muted small mt-4 pt-2 border-top">
            طُبع بواسطة نظام سند لإدارة الصناديق الخاصة في {{ date('Y-m-d H:i') }} | كشف محاسبي وإداري مستقل لكل بند وفق معايير الحوكمة المالية
        </div>
    </div>

</body>
</html>

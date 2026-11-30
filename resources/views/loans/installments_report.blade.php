<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قرض - {{ $loan->member->name }} - بيان الأقساط والسداد #{{ $loan->id }}</title>
    <meta name="print-title" content="قرض - {{ $loan->member->name }} - بيان الأقساط والسداد #{{ $loan->id }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        body { font-family: 'Tahoma', 'Segoe UI', sans-serif; background-color: #f8f9fa; color: #212529; }
        .report-card { background: #fff; max-width: 1120px; margin: 24px auto; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.08); }
        .table-data th { background-color: #f1f3f5 !important; font-weight: 700; font-size: 0.85rem; }
        .table-data td { font-size: 0.85rem; }
        .info-label { width: 42%; color: #495057; font-weight: 600; font-size: 0.88rem; }
        .info-value { font-weight: 700; font-size: 0.9rem; }

        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background: #fff !important; font-size: 11px !important; }
            .container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
            .report-card { box-shadow: none !important; margin: 0 !important; width: 100% !important; max-width: 100% !important; padding: 0 !important; border: none !important; }
            .no-print, .modal, .modal-backdrop { display: none !important; }
            .table-responsive { overflow: visible !important; }
            table.table-data { width: 100% !important; border-collapse: collapse !important; }
            table.table-data thead { display: table-header-group; }
            table.table-data tfoot { display: table-footer-group; }
            table.table-data tr { page-break-inside: avoid; break-inside: avoid; }
            .table-data th, .table-data td { padding: 4px 3px !important; font-size: 10px !important; border: 1px solid #333 !important; }
            .table-data th { background-color: #eee !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .signatures-row { page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body>

<div class="container py-3">
    <div class="report-card">
        <!-- أزرار التحكم -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print border-bottom pb-3 flex-wrap gap-2">
            <a href="{{ route('loans.index') }}" class="btn btn-secondary px-4 fw-bold text-white text-decoration-none">
                ← الرجوع للقروض
            </a>
            <div class="d-flex gap-2 flex-wrap">
                @if(!$isProjected && $loan->status == 'active')
                    <a href="{{ route('loans.settlement.form', $loan->id) }}" class="btn btn-success px-3 fw-bold">
                        <i class="fas fa-bolt me-1"></i> ⚡ سداد معجل ومخالصة للقرض
                    </a>
                @endif
                <button type="button" onclick="printInstallmentsReport()" class="btn btn-primary px-4 fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة الجدول (A4)
                </button>
            </div>
        </div>

        <!-- الترويسة الرئيسية -->
        <div class="text-center mb-4 border-bottom pb-3">
            <h2 class="fw-bold mb-1">جدول سداد أقساط قرض شخصي (القرض رقم #{{ $loan->id }})</h2>
            <h5 class="text-muted">{{ fund_name() ?: 'نظام إدارة الصندوق المالي' }}</h5>
            @if($isProjected)
                <span class="badge bg-warning text-dark border px-3 py-2 mt-2">📋 جدول أقساط استرشادي (قيد المراجعة والاعتماد)</span>
            @elseif($loan->status == 'active')
                <span class="badge bg-success px-3 py-2 mt-2">✅ جدول أقساط نشط وسارٍ للتحصيل</span>
            @elseif($loan->status == 'approved')
                <span class="badge bg-info text-dark border px-3 py-2 mt-2">🔒 معتمد - بانتظار صرف الشيك لبدء التحصيل</span>
            @elseif($loan->status == 'completed')
                <span class="badge bg-secondary px-3 py-2 mt-2">🏁 قرض مسدد بالكامل</span>
            @else
                <span class="badge bg-secondary px-3 py-2 mt-2">جدول أقساط معتمد رسمياً</span>
            @endif
        </div>

        <!-- تنبيه رقابي يظهر فقط في حال كان القرض غير نشط -->
        @if(!$isProjected && !in_array($loan->status, ['active', 'completed'], true))
            <div class="alert alert-warning no-print fw-bold mb-4 shadow-sm border-0 d-flex align-items-center">
                <i class="fas fa-shield-alt text-danger fs-4 me-2"></i>
                <div>
                    تنبيه رقابي: حالة القرض الحالية (<strong>{{ $loan->status == 'approved' ? 'معتمد' : $loan->status }}</strong>). تم حظر سداد أو تحصيل أي أقساط حتى يتم تأكيد تسليم وصرف الشيك من شاشة سجل القروض.
                </div>
            </div>
        @endif

        @php
            $calcPaidAll = $totalPaidAll ?? 0.0;
            $calcPenaltyAll = $totalPenaltyAll ?? 0.0;
            $calcRemainingAll = $totalRemainingAll ?? 0.0;
            $calcPaidCount = $paidInstallmentsCount ?? 0;
            $calcPartialCount = $partialInstallmentsCount ?? 0;
            $calcUnpaidCount = $unpaidInstallmentsCount ?? 0;
        @endphp

        <!-- البطاقات العلوية -->
        <div class="row g-3 mb-4">
            <!-- 1. بيانات العضو والملف الوظيفي -->
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header bg-light fw-bold text-primary">👤 بيانات العضو والملف الوظيفي</div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">اسم العضو:</td>
                                    <td class="info-value text-primary">{{ $loan->member->name }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">رقم الموظف:</td>
                                    <td class="info-value">{{ $loan->member->employee_id ?? '---' }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">الرقم القومي:</td>
                                    <td class="info-value font-monospace">{{ $loan->member->national_id ?? '---' }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">جهة العمل / الشركة:</td>
                                    <td class="info-value">{{ $loan->member->organization ?? '---' }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">الإدارة / القسم:</td>
                                    <td class="info-value">{{ is_object($loan->member->department) ? ($loan->member->department->name ?? '---') : ($loan->member->department ?? '---') }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">المسمى الوظيفي:</td>
                                    <td class="info-value">{{ $loan->member->job_title ?? '---' }}</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">تاريخ التعيين:</td>
                                    <td class="info-value">{{ $loan->member->hiring_date ? \Carbon\Carbon::parse($loan->member->hiring_date)->format('Y-m-d') : '---' }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-3 py-2 info-label">تاريخ الاشتراك بالصندوق:</td>
                                    <td class="info-value">{{ $loan->member->join_date ? \Carbon\Carbon::parse($loan->member->join_date)->format('Y-m-d') : '---' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 2. التفاصيل المالية للقرض -->
            <div class="col-md-6">
                <div class="card h-100 border">
                    <div class="card-header bg-light fw-bold text-success">💰 التفاصيل المالية وحالة السداد</div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">قيمة القرض (أصل المبلغ):</td>
                                    <td class="info-value text-dark font-monospace">{{ number_format($principal, 2) }} ج.م</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">قيمة الفوائد المقررة:</td>
                                    <td class="info-value text-secondary font-monospace">{{ number_format($interest, 2) }} ج.م</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">إجمالي القرض (بالفوائد):</td>
                                    <td class="info-value text-dark fs-6 font-monospace">{{ number_format($total, 2) }} ج.م</td>
                                </tr>
                                <tr class="border-bottom bg-success bg-opacity-10">
                                    <td class="ps-3 py-2 info-label text-success">إجمالي المسدد حتى الآن:</td>
                                    <td class="info-value text-success fs-6 font-monospace">
                                        {{ number_format($calcPaidAll, 2) }} ج.م
                                        <small class="text-muted fw-normal">({{ $calcPaidCount }} مسدد{{ $calcPartialCount > 0 ? " + {$calcPartialCount} جزئي" : '' }})</small>
                                    </td>
                                </tr>
                                <tr class="border-bottom bg-danger bg-opacity-10">
                                    <td class="ps-3 py-2 info-label text-danger">باقي قيمة القرض (المتبقي):</td>
                                    <td class="info-value text-danger fs-6 font-monospace">
                                        {{ number_format($calcRemainingAll, 2) }} ج.م
                                        <small class="text-muted fw-normal">({{ $calcPartialCount + $calcUnpaidCount }} قسط متبقي من {{ $duration }})</small>
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">القسط الأول / باقي الأقساط:</td>
                                    <td class="info-value text-primary font-monospace">
                                        {{ number_format($firstTotal, 2) }} / {{ number_format($regularTotal, 2) }} ج.م
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ps-3 py-2 info-label">تاريخ تحرير القرض:</td>
                                    <td class="info-value">{{ $loan->loan_date ? \Carbon\Carbon::parse($loan->loan_date)->format('Y-m-d') : '---' }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-3 py-2 info-label">حالة القرض الحالية:</td>
                                    <td class="info-value">
                                        @if($loan->status == 'active')
                                            <span class="badge bg-success">نشط وسارٍ</span>
                                        @elseif($loan->status == 'approved')
                                            <span class="badge bg-info text-dark">معتمد (بانتظار الصرف)</span>
                                        @elseif($loan->status == 'completed')
                                            <span class="badge bg-secondary">مسدد بالكامل</span>
                                        @else
                                            <span class="badge bg-warning text-dark">قيد الدراسة والاعتماد</span>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @if(session('success')) <div class="alert alert-success no-print fw-bold">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger no-print fw-bold">{{ session('error') }}</div> @endif

        <!-- 3. جدول تفاصيل الأقساط الشهرية -->
        <h5 class="fw-bold mb-3">تفاصيل الأقساط الشهرية والمتبقي من كل قسط:</h5>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-striped text-center align-middle table-data mb-0">
                <thead>
                    <tr>
                        <th style="width: 5%;">م</th>
                        <th style="width: 10%;">تاريخ الاستحقاق</th>
                        <th style="width: 9%;">أصل المبلغ</th>
                        <th style="width: 8%;">الفائدة</th>
                        <th style="width: 7%;">غرامات</th>
                        <th style="width: 10%;">إجمالي المطلوب</th>
                        <th style="width: 10%;" class="text-success">المسدد فعلياً</th>
                        <th style="width: 10%;" class="text-danger">باقي قيمة القسط</th>
                        <th style="width: 10%;">حالة السداد</th>
                        <th style="width: 9%;">تاريخ التحصيل</th>
                        <th style="width: 12%;" class="no-print">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $sumPrincipal = 0.0;
                        $sumInterest = 0.0;
                        $sumPenalty = 0.0;
                        $sumTotal = 0.0;
                        $sumPaid = 0.0;
                        $sumRemaining = 0.0;
                    @endphp
                    @forelse($installments as $inst)
                        @php
                            $rowSummary = $installmentSummaries[$loop->index] ?? [];
                            $instPrin = (float) ($rowSummary['principal'] ?? ($inst->principal_amount ?? 0));
                            $instInt = (float) ($rowSummary['interest'] ?? ($inst->interest_amount ?? 0));
                            $instPenalty = (float) ($rowSummary['penalty'] ?? (($inst->penalty_amount ?? 0) > 0 ? $inst->penalty_amount : ($inst->delay_penalty ?? 0)));
                            $curInstTotal = (float) ($rowSummary['required'] ?? round((($instPrin > 0 || $instInt > 0) ? ($instPrin + $instInt) : ($inst->amount ?? ($inst->installment_amount ?? 0))) + $instPenalty, 2));
                            $isPaidRow = (bool) ($rowSummary['is_paid'] ?? ((bool) ($inst->is_paid ?? false) || (($inst->status ?? '') === 'paid')));
                            $instPaid = (float) ($rowSummary['paid'] ?? ($isPaidRow ? (($inst->paid_amount ?? 0) > 0 ? $inst->paid_amount : $curInstTotal) : ($inst->paid_amount ?? 0)));
                            $instRemaining = (float) ($rowSummary['remaining'] ?? ($isPaidRow ? 0.0 : max(0.0, round($curInstTotal - $instPaid, 2))));
                            $isPartial = (bool) ($rowSummary['is_partial'] ?? (! $isPaidRow && $instPaid > 0));

                            $sumPrincipal += $instPrin;
                            $sumInterest += $instInt;
                            $sumPenalty += $instPenalty;
                            $sumTotal += $curInstTotal;
                            $sumPaid += $instPaid;
                            $sumRemaining += $instRemaining;
                        @endphp
                        <tr class="{{ $isPartial ? 'table-warning' : '' }}">
                            <td class="fw-bold">{{ $inst->installment_number }}</td>
                            <td class="font-monospace">{{ \Carbon\Carbon::parse($inst->due_date)->format('Y-m-d') }}</td>
                            <td class="font-monospace">{{ number_format($instPrin, 2) }}</td>
                            <td class="font-monospace">{{ number_format($instInt, 2) }}</td>
                            <td class="font-monospace">{{ number_format($instPenalty, 2) }}</td>
                            <td class="fw-bold text-primary font-monospace">{{ number_format($curInstTotal, 2) }}</td>
                            <td class="fw-bold font-monospace {{ $instPaid > 0 ? 'text-success' : 'text-muted' }}">{{ number_format($instPaid, 2) }}</td>
                            <td class="fw-bold font-monospace {{ $instRemaining > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($instRemaining, 2) }}</td>
                            <td>
                                @if($isPaidRow)
                                    <span class="badge bg-success mb-1">مسدد</span>
                                @elseif($isPartial)
                                    <span class="badge bg-warning text-dark mb-1">سداد جزئي</span>
                                @else
                                    <span class="badge bg-danger mb-1">غير مسدد</span>
                                @endif

                                @if(!empty($inst->notes))
                                    <div class="small text-muted fst-italic mt-1" title="{{ $inst->notes }}">
                                        <i class="fas fa-comment-alt text-secondary"></i> {{ \Illuminate\Support\Str::limit($inst->notes, 18) }}
                                    </div>
                                @endif
                            </td>
                            <td class="font-monospace">{{ $inst->paid_at ? \Carbon\Carbon::parse($inst->paid_at)->format('Y-m-d') : '---' }}</td>
                            <td class="no-print">
                                @if(!$isProjected)
                                    @if($loan->status === 'active')
                                        <!-- إتاحة السداد والتعديل حصراً للقروض النشطة التي صُرف شيكها -->
                                        <div class="d-flex justify-content-center align-items-center gap-1">
                                            <button type="button" class="btn btn-sm {{ $isPaidRow ? 'btn-outline-primary' : 'btn-success' }} fw-bold px-2 py-1" data-bs-toggle="modal" data-bs-target="#editModal{{ $inst->installment_number }}" title="{{ $isPaidRow ? 'تعديل بيانات القسط' : 'سداد / استكمال القسط' }}">
                                                <i class="fas fa-edit me-1"></i> {{ $isPaidRow ? 'تعديل' : ($isPartial ? 'استكمال' : 'سداد') }}
                                            </button>

                                            @if(!empty($inst->journal_entry_id))
                                                <a href="{{ route('accounting.voucher.print', $inst->journal_entry_id) }}" target="_blank" class="btn btn-sm btn-info text-white fw-bold px-2 py-1" title="عرض وطباعة سند قيد اليومية">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <!-- حظر السداد للقروض غير النشطة مع إبراز القفل الرقابي -->
                                        <div class="d-flex justify-content-center align-items-center gap-1">
                                            <span class="badge bg-light text-danger border py-1 px-2" title="لا يمكن تحصيل أقساط قبل تسليم وصرف الشيك بنكياً">
                                                <i class="fas fa-lock me-1"></i> غير نشط
                                            </span>
                                            @if(!empty($inst->journal_entry_id))
                                                <a href="{{ route('accounting.voucher.print', $inst->journal_entry_id) }}" target="_blank" class="btn btn-sm btn-info text-white fw-bold py-0 px-2" title="عرض وطباعة سند قيد اليومية">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    <span class="badge bg-light text-muted border">استرشادي</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-4 text-muted">لا توجد أقساط مسجلة لهذا القرض.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2" class="text-end">الإجمالـــــــــي:</td>
                        <td class="font-monospace">{{ number_format($sumPrincipal, 2) }}</td>
                        <td class="font-monospace">{{ number_format($sumInterest, 2) }}</td>
                        <td class="font-monospace">{{ number_format($sumPenalty, 2) }}</td>
                        <td class="text-primary font-monospace fs-6">{{ number_format($sumTotal, 2) }}</td>
                        <td class="text-success font-monospace fs-6">{{ number_format($sumPaid, 2) }}</td>
                        <td class="text-danger font-monospace fs-6">{{ number_format($sumRemaining, 2) }}</td>
                        <td colspan="2" class="text-muted small">مسدد {{ $calcPaidCount }} / متبقي {{ $calcPartialCount + $calcUnpaidCount }}</td>
                        <td class="no-print"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- التوقيعات الرسمية المعتمدة (مرتبطة بقسم القروض والسلف + توقيع المستلم) -->
        <div class="mt-4 pt-2 signatures-row">
            @include('partials.print_signatures', [
                'department' => \App\Models\ReportSignature::DEPARTMENT_LOANS,
                'extraSigners' => [
                    [
                        'role' => 'توقيع المستلم (العضو)',
                        'name' => $loan->member->name ?? '',
                        'line' => 'التوقيع',
                    ],
                ],
            ])
        </div>
    </div>
</div>

<!-- نوافذ تعديل وسداد الأقساط خارج بنية الجدول لضمان سلامة الطباعة المتعددة الصفحات وBootstrap Modal -->
@if(!$isProjected && $loan->status === 'active')
    @foreach($installments as $inst)
        @php
            $rowSummary = $installmentSummaries[$loop->index] ?? [];
            $instPrinModal = (float) ($rowSummary['principal'] ?? ($inst->principal_amount ?? 0));
            $instIntModal = (float) ($rowSummary['interest'] ?? ($inst->interest_amount ?? 0));
            $instPenalty = (float) ($rowSummary['penalty'] ?? (($inst->penalty_amount ?? 0) > 0 ? $inst->penalty_amount : ($inst->delay_penalty ?? 0)));
            $curInstTotal = (float) ($rowSummary['required'] ?? round((($instPrinModal > 0 || $instIntModal > 0) ? ($instPrinModal + $instIntModal) : ($inst->amount ?? ($inst->installment_amount ?? 0))) + $instPenalty, 2));
            $isPaidRow = (bool) ($rowSummary['is_paid'] ?? ((bool) ($inst->is_paid ?? false) || (($inst->status ?? '') === 'paid')));
            $instPaidVal = (float) ($rowSummary['paid'] ?? ($isPaidRow ? (($inst->paid_amount ?? 0) > 0 ? $inst->paid_amount : $curInstTotal) : ($inst->paid_amount ?? 0)));
            $instRemainingVal = (float) ($rowSummary['remaining'] ?? ($isPaidRow ? 0.0 : max(0.0, round($curInstTotal - $instPaidVal, 2))));
        @endphp
        <div class="modal fade text-start no-print" id="editModal{{ $inst->installment_number }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header {{ $isPaidRow ? 'bg-primary' : 'bg-success' }} text-white">
                        <h5 class="modal-title fw-bold"><i class="fas fa-tasks me-2"></i>إدارة القسط رقم ({{ $inst->installment_number }})</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('loans.installments.update', $inst->id ?? 0) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="row g-2 mb-3 text-center">
                                <div class="col-4">
                                    <div class="p-2 bg-light border rounded">
                                        <small class="text-muted d-block">المطلوب</small>
                                        <strong class="font-monospace text-primary">{{ number_format($curInstTotal, 2) }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 bg-success bg-opacity-10 border rounded">
                                        <small class="text-success d-block">المسدد حالياً</small>
                                        <strong class="font-monospace text-success">{{ number_format($instPaidVal, 2) }}</strong>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 bg-danger bg-opacity-10 border rounded">
                                        <small class="text-danger d-block">باقي القسط</small>
                                        <strong class="font-monospace text-danger">{{ number_format($instRemainingVal, 2) }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">حالة القسط</label>
                                    <select name="is_paid" class="form-select fw-bold">
                                        <option value="0" {{ !$isPaidRow ? 'selected' : '' }}>غير مسدد</option>
                                        <option value="1" {{ $isPaidRow ? 'selected' : '' }}>مسدد</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">تاريخ التحصيل الفعلي</label>
                                    <input type="date" name="paid_at" class="form-control" value="{{ $inst->paid_at ? \Carbon\Carbon::parse($inst->paid_at)->format('Y-m-d') : date('Y-m-d') }}">
                                </div>
                            </div>

                            <div class="mb-3 p-3 bg-light border rounded">
                                <label class="form-label fw-bold text-primary">المبلغ المسدد فعلياً (ج.م)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="paid_amount" class="form-control fw-bold text-primary inst-paid-input" data-required="{{ number_format($instPrinModal + $instIntModal, 2, '.', '') }}" value="{{ ((float) ($inst->paid_amount ?? 0)) > 0 ? $inst->paid_amount : $curInstTotal }}" required>
                                    <span class="input-group-text bg-white">المطلوب: {{ number_format($curInstTotal, 2) }}</span>
                                </div>
                                <small class="text-muted">يمكن تعديل المبلغ إذا تم السداد بالزيادة أو النقصان عن قيمة القسط.</small>
                            </div>

                            @if(!$isPaidRow)
                                @php $hasLegacyPartial = empty($inst->journal_entry_id) && $instPaidVal > 0.005; @endphp
                                <div class="mb-3 p-2 px-3 bg-primary bg-opacity-10 border border-primary rounded">
                                    <div class="form-check">
                                        <input type="hidden" name="carry_variance_to_next" value="0">
                                        <input class="form-check-input carry-variance-toggle" type="checkbox" name="carry_variance_to_next" value="1" id="carryVariance{{ $inst->installment_number }}" {{ !$hasLegacyPartial ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-primary" for="carryVariance{{ $inst->installment_number }}">
                                            إغلاق القسط الحالي وترحيل الفارق (الباقي أو الفائض) تلقائياً للشهر التالي
                                        </label>
                                    </div>
                                    <small class="text-muted d-block mt-1">عند اختيار الحالة <strong>«مسدد»</strong>: يغلق القسط فوراً بقيد ومبلغ التحصيل الفعلي ويرحّل الباقي أو الفائض للأقساط القادمة حتى لا يظل الشهر معلقاً عند الإقفال.</small>
                                    <div class="alert alert-warning py-1 px-2 mt-2 mb-0 small fw-bold d-none variance-preview-box"></div>
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label fw-bold text-danger">غرامات تأخير (إن وجدت)</label>
                                <input type="number" step="0.01" name="penalty_amount" class="form-control" value="{{ $instPenalty }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold text-muted">ملاحظات / أسباب فروق السداد</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="اكتب أي ملاحظات أو أسباب فروق الخصم هنا...">{{ $inst->notes }}</textarea>
                            </div>

                            @if(!empty($inst->journal_entry_id))
                                <div class="alert alert-success py-2 mb-0 border-0 small">
                                    <i class="fas fa-check-double me-1"></i> هذا القسط مرتبط بالقيد المحاسبي رقم <strong>#{{ $inst->journal_entry_id }}</strong>
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">إغلاق</button>
                            <button type="submit" class="btn {{ $isPaidRow ? 'btn-primary' : 'btn-success' }} fw-bold">
                                <i class="fas fa-save me-1"></i> حفظ التعديلات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endif

<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script>
function printInstallmentsReport() {
    window.focus();
    window.print();
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.modal').forEach(function (modalEl) {
        const paidInput = modalEl.querySelector('.inst-paid-input');
        const carryToggle = modalEl.querySelector('.carry-variance-toggle');
        const previewBox = modalEl.querySelector('.variance-preview-box');
        const statusSelect = modalEl.querySelector('select[name="is_paid"]');
        if (!paidInput || !carryToggle || !previewBox) return;

        function refreshPreview() {
            const req = parseFloat(paidInput.getAttribute('data-required') || '0') || 0;
            const val = parseFloat(paidInput.value || '0') || 0;
            const diff = Math.round((val - req) * 100) / 100;
            const isPaidSelected = statusSelect ? statusSelect.value === '1' : true;

            if (!carryToggle.checked || Math.abs(diff) <= 0.005 || val <= 0) {
                previewBox.classList.add('d-none');
                previewBox.textContent = '';
                return;
            }

            const statusWarn = !isPaidSelected ? ' (تنبيه: تأكد من اختيار حالة القسط "مسدد" لتنفيذ الإغلاق والترحيل)' : '';
            if (diff < 0) {
                previewBox.className = 'alert alert-warning py-1 px-2 mt-2 mb-0 small fw-bold variance-preview-box';
                previewBox.textContent = 'سيتم إغلاق القسط الحالي بمبلغ ' + val.toFixed(2) + ' ج.م وترحيل الباقي (' + Math.abs(diff).toFixed(2) + ' ج.م) آلياً للقسط التالي.' + statusWarn;
            } else {
                previewBox.className = 'alert alert-info py-1 px-2 mt-2 mb-0 small fw-bold variance-preview-box';
                previewBox.textContent = 'سيتم إغلاق القسط الحالي (' + req.toFixed(2) + ' ج.م) وترحيل الفائض (' + diff.toFixed(2) + ' ج.م) آلياً لسداد الأقساط التالية.' + statusWarn;
            }
        }

        paidInput.addEventListener('input', refreshPreview);
        carryToggle.addEventListener('change', refreshPreview);
        if (statusSelect) statusSelect.addEventListener('change', refreshPreview);
        modalEl.addEventListener('shown.bs.modal', refreshPreview);
    });
});
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سند قيد رقم {{ $entry->id }}</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}" rel="stylesheet">
    <link href="{{ asset('fonts/fonts.css') }}" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8f9fa; }
        .voucher-container { background-color: #fff; max-width: 800px; margin: 40px auto; padding: 40px; border: 1px solid #ddd; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .voucher-header { border-bottom: 3px double #333; padding-bottom: 20px; margin-bottom: 20px; }
        .table th { background-color: #f1f1f1 !important; }
        .indent-account { padding-right: 40px !important; } /* إزاحة لليسار قليلاً للطرف الدائن */
        
        @media print {
            body { background-color: #fff; }
            .voucher-container { box-shadow: none; border: none; margin: 0; padding: 0; width: 100%; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg px-5">🖨️ طباعة السند</button>
        @php
            $pBatch = \App\Models\PayrollReconciliationBatch::where('journal_entry_id', $entry->id)->first();
        @endphp
        @if($pBatch)
            <a href="{{ route('payroll_reconciliation.dossier', $pBatch->id) }}" class="btn btn-dark btn-lg px-4 me-2 text-white text-decoration-none">
                📑 عرض الحزمة المالية الشاملة والقيود
            </a>
        @endif
        <a href="{{ url()->previous() != url()->current() ? url()->previous() : route('journal_entries.index') }}" class="btn btn-secondary btn-lg px-4 me-2 text-white text-decoration-none">رجوع للخلف</a>
    </div>

    <div class="voucher-container">
        <div class="voucher-header text-center">
            <h2 class="fw-bold">صندوق الزمالة والمزايا</h2>
            <h4 class="text-muted">سند قيد / صرف محاسبي</h4>
        </div>

        <div class="row mb-4">
            <div class="col-sm-6">
                <p><strong>رقم القيد:</strong> {{ $entry->id }}</p>
                <p><strong>تاريخ الحركة:</strong> {{ $entry->date }}</p>
            </div>
            <div class="col-sm-6 text-end">
                <p><strong>رقم المرجع (إن وجد):</strong> {{ $entry->reference_id ?? '---' }}</p>
                <p><strong>نوع الحركة:</strong> 
                    @if($entry->reference_type == 'App\Models\Loan') صرف قرض عضو
                    @elseif($entry->reference_type == 'App\Models\BenefitClaim') صرف ميزة تأمينية
                    @elseif($entry->reference_type == 'App\Models\Subscription') تحصيل اشتراكات
                    @else قيد يومية عام @endif
                </p>
            </div>
        </div>

        <div class="mb-4">
            <p><strong>بيان القيد:</strong> {{ $entry->description }}</p>
        </div>

        <table class="table table-bordered text-center align-middle">
            <thead>
                <tr>
                    <th rowspan="2" class="align-middle">كود الحساب</th>
                    <th rowspan="2" class="align-middle">اسم الحساب (البيان المحاسبي)</th>
                    <th rowspan="2" class="align-middle">ملاحظات</th>
                    <th colspan="2">المبلغ (جنيه)</th>
                </tr>
                <tr>
                    <th>مدين</th>
                    <th>دائن</th>
                </tr>
            </thead>
            <tbody>
                @php 
                    $debits = $entry->lines->where('debit', '>', 0);
                    $credits = $entry->lines->where('credit', '>', 0);
                    $totalDebit = $debits->sum('debit');
                    $totalCredit = $credits->sum('credit');
                @endphp
                
                {{-- 1. طباعة الجانب المدين --}}
                @if($debits->count() > 1)
                    <tr>
                        <td></td>
                        <td class="text-start fw-bold text-primary pe-2">من مذكورين :</td>
                        <td></td><td></td><td></td>
                    </tr>
                    @foreach($debits as $line)
                    <tr>
                        <td>{{ $line->account->code ?? '---' }}</td>
                        <td class="text-start pe-4">حـ / {{ $line->account->name ?? '---' }}</td>
                        <td>{{ $line->memo ?? '---' }}</td>
                        <td class="text-success fw-bold">{{ number_format($line->debit, 2) }}</td>
                        <td></td>
                    </tr>
                    @endforeach
                @else
                    @foreach($debits as $line)
                    <tr>
                        <td>{{ $line->account->code ?? '---' }}</td>
                        <td class="text-start fw-bold pe-2">من حـ / {{ $line->account->name ?? '---' }}</td>
                        <td>{{ $line->memo ?? '---' }}</td>
                        <td class="text-success fw-bold">{{ number_format($line->debit, 2) }}</td>
                        <td></td>
                    </tr>
                    @endforeach
                @endif

                {{-- 2. طباعة الجانب الدائن --}}
                @if($credits->count() > 1)
                    <tr>
                        <td></td>
                        <td class="text-start fw-bold text-danger indent-account">إلى مذكورين :</td>
                        <td></td><td></td><td></td>
                    </tr>
                    @foreach($credits as $line)
                    <tr>
                        <td>{{ $line->account->code ?? '---' }}</td>
                        <td class="text-start" style="padding-right: 60px;">حـ / {{ $line->account->name ?? '---' }}</td>
                        <td>{{ $line->memo ?? '---' }}</td>
                        <td></td>
                        <td class="text-danger fw-bold">{{ number_format($line->credit, 2) }}</td>
                    </tr>
                    @endforeach
                @else
                    @foreach($credits as $line)
                    <tr>
                        <td>{{ $line->account->code ?? '---' }}</td>
                        <td class="text-start fw-bold indent-account">إلى حـ / {{ $line->account->name ?? '---' }}</td>
                        <td>{{ $line->memo ?? '---' }}</td>
                        <td></td>
                        <td class="text-danger fw-bold">{{ number_format($line->credit, 2) }}</td>
                    </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold fs-5">
                    <td colspan="3" class="text-end">الإجمالـــــــــــــــي:</td>
                    <td class="text-success">{{ number_format($totalDebit, 2) }}</td>
                    <td class="text-danger">{{ number_format($totalCredit, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        @if(request()->has('law_text'))
        <div class="mt-4 p-3 border rounded bg-light" style="font-size: 0.9em;">
            <strong>نص اللائحة المستند إليها الصرف:</strong><br>
            {{ request('law_text') }}
        </div>
        @endif

        {{-- 3. التوقيعات والاعتمادات الديناميكية من قاعدة البيانات --}}
        @include('partials.print_signatures', ['department' => 'vouchers'])
    </div>
</div>

</body>
</html>
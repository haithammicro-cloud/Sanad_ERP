@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">تقرير وتفريغ كافة بيانات البنوك والشيكات</h2>
        <button onclick="window.print()" class="btn btn-success fw-bold">🖨️ طباعة وتصدير PDF</button>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-dark text-white fw-bold">الحسابات البنكية ودفاترها المسجلة</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered text-center align-middle">
                <thead class="table-light">
                    <tr>
                        <th>اسم البنك والفرع</th>
                        <th>رقم الحساب</th>
                        <th>IBAN</th>
                        <th>الرصيد الحالي</th>
                        <th>عدد دفاتر الشيكات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($banks as $bank)
                    <tr>
                        <td>{{ $bank->name }} (فرع {{ $bank->branch }})</td>
                        <td>{{ $bank->account_number }}</td>
                        <td>{{ $bank->iban }}</td>
                        <td class="fw-bold text-success">{{ number_format($bank->current_balance, 2) }} ج.م</td>
                        <td><span class="badge bg-primary">{{ $bank->checkbooks->count() }} دفتر</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">سجل تفريغ كافة الشيكات الفردية وتفاصيلها</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered text-center align-middle">
                <thead class="table-light">
                    <tr>
                        <th>رقم الشيك</th>
                        <th>البنك التابع له</th>
                        <th>رقم الدفتر</th>
                        <th>المستفيد</th>
                        <th>المبلغ</th>
                        <th>حالة الشيك</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($checks as $check)
                    <tr>
                        <td class="fw-bold">{{ $check->check_number }}</td>
                        <td>{{ $check->bank->name ?? '-' }}</td>
                        <td>{{ $check->checkbook->book_number ?? '-' }}</td>
                        <td>{{ $check->beneficiary_name ?? '-' }}</td>
                        <td>{{ $check->amount ? number_format($check->amount, 2) . ' ج.م' : '-' }}</td>
                        <td>
                            <span class="badge bg-{{ $check->status == 'available' ? 'success' : 'secondary' }}">
                                {{ $check->status }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
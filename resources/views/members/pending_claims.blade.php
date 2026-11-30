@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <div>
        <h2><i class="fas fa-money-check-alt text-success me-2"></i> الخزينة: مطالبات الانضمام المعلقة</h2>
        <p class="text-muted">هنا يتم تسجيل إيصالات السداد. العضو لن يتم تسجيله رسمياً إلا بعد استكمال سداد رسوم الانضمام.</p>
    </div>
    <a href="{{ route('members.create') }}" class="btn btn-primary fw-bold"><i class="fas fa-plus me-1"></i> إصدار مطالبة جديدة</a>
</div>

@if(session('success'))
    <div class="alert alert-success fw-bold"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}</div>
@endif

<!-- محرك البحث المتعدد -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body bg-light rounded">
        <form action="{{ route('members.pending_claims') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-9">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control form-control-lg" placeholder="ابحث برقم المطالبة، الاسم، أو الرقم القومي..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark btn-lg w-100 fw-bold">بحث</button>
                @if(request('search'))
                    <a href="{{ route('members.pending_claims') }}" class="btn btn-outline-secondary btn-lg" title="إلغاء البحث"><i class="fas fa-times"></i></a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- جدول المطالبات والخزينة -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-center">
                <thead class="table-dark">
                    <tr>
                        <th>المطالبة / العضو</th>
                        <th>المبلغ الإجمالي</th>
                        <th>تم سداده</th>
                        <th>المتبقي</th>
                        <th>حالة السداد</th>
                        <th>تاريخ الإصدار</th>
                        <th>الإجراءات (الخزينة)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($claims as $claim)
                        @php 
                            $remaining = $claim->total_fee - $claim->paid_amount; 
                        @endphp
                        <tr>
                            <td class="text-start px-3">
                                <span class="fw-bold text-primary">{{ $claim->claim_number }}</span><br>
                                <span class="fw-bold">{{ $claim->name }}</span><br>
                                <small class="text-muted">{{ $claim->national_id }}</small>
                            </td>
                            <td class="fw-bold">{{ number_format($claim->total_fee, 2) }}</td>
                            <td class="fw-bold text-success">{{ number_format($claim->paid_amount, 2) }}</td>
                            <td class="fw-bold text-danger">{{ number_format($remaining, 2) }}</td>
                            <td>
                                @if($claim->paid_amount > 0)
                                    <span class="badge bg-warning text-dark">سداد جزئي ({{ $claim->payments->count() }} دفعة)</span>
                                @else
                                    <span class="badge bg-secondary">بانتظار السداد</span>
                                @endif
                            </td>
                            <td>{{ $claim->created_at->format('Y-m-d') }}</td>
                            <td>
                                <div class="d-flex justify-content-center gap-1 flex-wrap">
                                    <!-- زر عرض ومراجعة المطالبة -->
                                    <button type="button" class="btn btn-outline-info btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#viewClaimModal{{ $claim->id }}" title="عرض ومراجعة كافة تفاصيل المطالبة">
                                        <i class="fas fa-eye me-1"></i> عرض ومراجعة
                                    </button>

                                    <!-- زر طباعة الاستمارة الرسمية -->
                                    <a href="{{ route('members.pending_claims.print', $claim->id) }}" target="_blank" class="btn btn-outline-primary btn-sm fw-bold" title="طباعة الاستمارة الرسمية للمطالبة">
                                        <i class="fas fa-print me-1"></i> طباعة
                                    </a>

                                    <!-- زر فتح نافذة السداد -->
                                    <button type="button" class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#paymentModal{{ $claim->id }}" title="تسجيل إيصال سداد بالخزينة">
                                        <i class="fas fa-cash-register me-1"></i> إضافة سداد
                                    </button>

                                    <!-- زر إلغاء المطالبة (إذا لم يتم سداد أي مبالغ بعد) -->
                                    @if((float) $claim->paid_amount == 0 && $claim->payments->count() == 0)
                                        <form action="{{ route('members.pending_claims.cancel', $claim->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من رغبتك في إلغاء المطالبة ({{ $claim->claim_number }})؟ لن تظهر في قائمة المطالبات المعلقة.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="إلغاء المطالبة (غير مسددة)">
                                                <i class="fas fa-times me-1"></i> إلغاء
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <!-- نافذة مراجعة وتفاصيل المطالبة (Modal) -->
                                <div class="modal fade text-start" id="viewClaimModal{{ $claim->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-xl modal-dialog-scrollable">
                                        <div class="modal-content">
                                            <div class="modal-header bg-light">
                                                <div class="d-flex align-items-center gap-2">
                                                    <h5 class="modal-title fw-bold text-dark mb-0">
                                                        <i class="fas fa-file-invoice text-primary me-2"></i> مراجعة مطالبة الانضمام: <span class="text-primary">{{ $claim->claim_number }}</span>
                                                    </h5>
                                                    @if($claim->paid_amount > 0)
                                                        <span class="badge bg-warning text-dark">سداد جزئي ({{ number_format($claim->paid_amount, 2) }} ج.م)</span>
                                                    @else
                                                        <span class="badge bg-secondary">بانتظار السداد</span>
                                                    @endif
                                                </div>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <!-- ملخص مالي علوي -->
                                                <div class="row text-center mb-4 g-2">
                                                    <div class="col-md-3">
                                                        <div class="border rounded p-3 bg-light shadow-sm">
                                                            <div class="text-muted small fw-bold mb-1">الأجر الوظيفي الأساسي</div>
                                                            <div class="fs-5 fw-bold text-dark">{{ number_format($claim->basic_salary, 2) }} ج.م</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="border rounded p-3 bg-light shadow-sm">
                                                            <div class="text-muted small fw-bold mb-1">إجمالي رسم الانضمام المستحق</div>
                                                            <div class="fs-5 fw-bold text-primary">{{ number_format($claim->total_fee, 2) }} ج.م</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="border rounded p-3 bg-light shadow-sm">
                                                            <div class="text-muted small fw-bold mb-1">المسدد بالخزينة حتى الآن</div>
                                                            <div class="fs-5 fw-bold text-success">{{ number_format($claim->paid_amount, 2) }} ج.م</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="border rounded p-3 bg-light shadow-sm">
                                                            <div class="text-muted small fw-bold mb-1">المتبقي للاعتماد النهائي</div>
                                                            <div class="fs-5 fw-bold text-danger">{{ number_format($remaining, 2) }} ج.م</div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- تفاصيل العضو والإدارة -->
                                                <div class="card mb-4 border-0 shadow-sm bg-light">
                                                    <div class="card-header bg-white fw-bold text-dark border-bottom">
                                                        <i class="fas fa-id-card text-primary me-2"></i> أولاً: البيانات الشخصية والإدارية للعضو
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="row g-3">
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">اسم العضو:</span>
                                                                <strong class="fs-6">{{ $claim->name }}</strong>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">الرقم القومي:</span>
                                                                <strong>{{ $claim->national_id }}</strong>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">رقم الموظف:</span>
                                                                <span>{{ $claim->employee_id ?: '---' }}</span>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">جهة العمل الأصلي:</span>
                                                                <span>{{ $claim->organization ?: '---' }}</span>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">الإدارة / القسم:</span>
                                                                <span>{{ $claim->department ?: '---' }}{{ $claim->section ? ' / ' . $claim->section : '' }}</span>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">الوظيفة المُسجلة:</span>
                                                                <span>{{ $claim->job_title ?: '---' }}</span>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">حالة الانتداب:</span>
                                                                <span>{{ $claim->is_seconded ? 'نعم (منتدب)' : 'أساسي بالجهة' }}</span>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">تاريخ التعيين بالجهة:</span>
                                                                <span>{{ $claim->hiring_date ? \Carbon\Carbon::parse($claim->hiring_date)->format('Y-m-d') : '---' }}</span>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <span class="text-muted small d-block">ملاحظات إدارية:</span>
                                                                <span>{{ $claim->notes ?: 'لا توجد ملاحظات' }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- تفاصيل اكتوارية -->
                                                <div class="card mb-4 border-0 shadow-sm bg-light">
                                                    <div class="card-header bg-white fw-bold text-dark border-bottom">
                                                        <i class="fas fa-calendar-alt text-primary me-2"></i> ثانياً: البيانات الاكتوارية وتاريخ الصندوق
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="row g-3 text-center">
                                                            <div class="col-md-3">
                                                                <span class="text-muted small d-block">تاريخ الميلاد المستخرج:</span>
                                                                <strong>{{ $claim->birth_date ? \Carbon\Carbon::parse($claim->birth_date)->format('Y-m-d') : '---' }}</strong>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <span class="text-muted small d-block">السن عند الانضمام:</span>
                                                                <strong class="text-primary">{{ $claim->age_years ?? '---' }} سنة</strong>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <span class="text-muted small d-block">تاريخ التقاعد الفعلي (سن 60):</span>
                                                                <strong>{{ $claim->retirement_date ? \Carbon\Carbon::parse($claim->retirement_date)->format('Y-m-d') : '---' }}</strong>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <span class="text-muted small d-block">المدة المتبقية للتقاعد:</span>
                                                                <strong class="text-danger">{{ $claim->remaining_years ?? '---' }} سنة</strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- جدول التحليل المالي للمعادلة -->
                                                <div class="card mb-4 border-0 shadow-sm">
                                                    <div class="card-header bg-white fw-bold text-dark border-bottom">
                                                        <i class="fas fa-calculator text-primary me-2"></i> ثالثاً: التحليل المالي لمعادلة رسوم الانضمام اللائحية
                                                    </div>
                                                    <div class="card-body p-0">
                                                        <table class="table table-bordered text-center align-middle mb-0">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>البند المالي</th>
                                                                    <th>معادلة الحساب المطبقة</th>
                                                                    <th>القيمة المستحقة</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td class="fw-bold text-start px-3">الشق الثابت (رسم التأسيس)</td>
                                                                    <td>{{ number_format($claim->basic_salary, 2) }} ج.م × {{ $claim->fixed_fee_months }} شهر</td>
                                                                    <td class="fw-bold text-danger">{{ number_format($claim->base_fee, 2) }} ج.م</td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="fw-bold text-start px-3">الرسوم الإضافية للسن الاكتواري</td>
                                                                    <td>{{ number_format($claim->basic_salary, 2) }} ج.م × {{ rtrim(rtrim(number_format($claim->multiplier, 4, '.', ''), '0'), '.') }} (مضاعف الجدول بعد تسوية الشهور)</td>
                                                                    <td class="fw-bold text-danger">{{ number_format($claim->variable_fee, 2) }} ج.م</td>
                                                                </tr>
                                                            </tbody>
                                                            <tfoot class="table-success">
                                                                <tr>
                                                                    <th colspan="2" class="text-start px-3 fs-6">الإجمالي المطلوب سداده بخزينة الصندوق / البنك:</th>
                                                                    <th class="fs-5 text-success fw-bold">{{ number_format($claim->total_fee, 2) }} ج.م</th>
                                                                </tr>
                                                            </tfoot>
                                                        </table>

                                                        @php
                                                            $modalFeeDetails = null;
                                                            if ($claim->birth_date && $claim->join_date && $claim->basic_salary) {
                                                                $modalFeeDetails = (new \App\Services\MembershipFeeService)->calculateJoiningFee($claim->birth_date, $claim->join_date, (float)$claim->basic_salary);
                                                            }
                                                            $modalExactYears = $modalFeeDetails['age_years'] ?? $claim->age_years;
                                                            $modalExtraMonths = $modalFeeDetails['extra_months'] ?? 0;
                                                            $modalBaseMult = $modalFeeDetails['base_multiplier'] ?? $claim->multiplier;
                                                            $modalNextMult = $modalFeeDetails['next_multiplier'] ?? $modalBaseMult;
                                                            $modalDiff = $modalFeeDetails['multiplier_diff'] ?? 0;
                                                            $modalIncrement = $modalFeeDetails['monthly_increment'] ?? 0;
                                                            $modalApplied = $modalFeeDetails['applied_multiplier'] ?? $claim->multiplier;

                                                            if ($claim->is_founder) {
                                                                $modalExplanation = "عضو مؤسس معفي من الرسوم الإضافية للسن (الانضمام خلال فترة التأسيس بقرار 548 لسنة 1994).";
                                                            } elseif ($modalDiff > 0 && $modalExtraMonths > 0) {
                                                                $modalExplanation = "السن الاكتواري المعتمد: {$modalExactYears} سنة و {$modalExtraMonths} أشهر (المادة 4 من اللائحة). تقع الشريحة العمرية بين سن ({$modalExactYears}) عام بنسبة (" . rtrim(rtrim(number_format($modalBaseMult, 4, '.', ''), '0'), '.') . ") وسن (" . ($modalExactYears + 1) . ") عام بنسبة (" . rtrim(rtrim(number_format($modalNextMult, 4, '.', ''), '0'), '.') . ")؛ الفارق بين الشريحتين (" . rtrim(rtrim(number_format($modalDiff, 4, '.', ''), '0'), '.') . ") ÷ 12 شهراً = (" . rtrim(rtrim(number_format($modalDiff / 12, 5, '.', ''), '0'), '.') . ") شهرياً × {$modalExtraMonths} أشهر = أثر شهور (+{$modalIncrement}) لتصبح النسبة المطبقة (" . rtrim(rtrim(number_format($modalApplied, 4, '.', ''), '0'), '.') . ") مضروبة في الأجر الوظيفي (" . number_format($claim->basic_salary, 2) . " ج.م).";
                                                            } else {
                                                                $modalExplanation = "السن الاكتواري المعتمد: {$modalExactYears} سنة. نسبة الشريحة المطبقة لسن ({$modalExactYears}) عام هي (" . rtrim(rtrim(number_format($modalApplied, 4, '.', ''), '0'), '.') . ") مضروبة في الأجر الوظيفي (" . number_format($claim->basic_salary, 2) . " ج.م).";
                                                            }
                                                        @endphp
                                                        <div class="p-3 bg-light border-top">
                                                            <div class="alert alert-info py-2 px-3 mb-0 small lh-base">
                                                                <strong><i class="fas fa-calculator me-1"></i> التفصيل الرياضي والمحاسبي لاحتساب الشريحة:</strong>
                                                                <span class="d-block mt-1">{{ $modalExplanation }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- قنوات وبيانات السداد المعتمدة رسمياً -->
                                                @php
                                                    $defaultBank = \App\Models\Bank::where('name', 'like', '%الأهلي%')->first() ?? \App\Models\Bank::first();
                                                @endphp
                                                <div class="card mb-4 border border-secondary shadow-sm">
                                                    <div class="card-header bg-light fw-bold text-dark border-bottom">
                                                        <i class="fas fa-university text-primary me-2"></i> بيانات وقنوات السداد الرسمية المعتمدة
                                                    </div>
                                                    <div class="card-body p-3 bg-white" style="font-size: 13px;">
                                                        <div class="row g-3">
                                                            <div class="col-md-7 border-end">
                                                                <strong class="text-primary d-block mb-2"><i class="fas fa-money-check-alt me-1"></i> الإيداع أو التحويل البنكي المباشر:</strong>
                                                                <table class="table table-sm table-borderless mb-2">
                                                                    <tr>
                                                                        <td class="text-muted fw-bold" style="width: 100px;">البنك:</td>
                                                                        <td class="fw-bold">{{ $defaultBank->name ?? 'البنك الأهلي المصري' }} (فرع {{ $defaultBank->branch ?? 'العاصمة' }})</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="text-muted fw-bold">رقم الحساب:</td>
                                                                        <td class="font-monospace fw-bold text-primary fs-6">{{ $defaultBank->account_number ?? '0093070621919400019' }}</td>
                                                                    </tr>
                                                                    @if(!empty($defaultBank->iban))
                                                                    <tr>
                                                                        <td class="text-muted fw-bold">الآيبان (IBAN):</td>
                                                                        <td class="font-monospace small text-dark">{{ $defaultBank->iban }}</td>
                                                                    </tr>
                                                                    @endif
                                                                    <tr>
                                                                        <td class="text-muted fw-bold">المستفيد:</td>
                                                                        <td class="fw-bold">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</td>
                                                                    </tr>
                                                                </table>
                                                            </div>
                                                            <div class="col-md-5">
                                                                <strong class="text-dark d-block mb-2"><i class="fas fa-cash-register text-success me-1"></i> التوريد بالخزينة:</strong>
                                                                <p class="text-muted mb-2 small">
                                                                    التوريد نقداً بخزينة مقر الصندوق بالهيئة العامة للطرق والكباري بمدينة نصر بموجب إيصال نقدية معتمد.
                                                                </p>
                                                                <div class="alert alert-warning py-1 px-2 mb-0 small" style="font-size: 11px;">
                                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                                    <strong>تنبيه:</strong> يُرجى تدوين اسم العضو ورقم المطالبة في إشعار التحويل البنكي، مع تسليم صورة الإشعار للإدارة.
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- سجل الدفعات المسددة إن وجدت -->
                                                @if($claim->payments->count() > 0)
                                                <div class="card border-0 shadow-sm">
                                                    <div class="card-header bg-white fw-bold text-dark border-bottom">
                                                        <i class="fas fa-receipt text-success me-2"></i> رابعاً: سجل الدفعات والإيصالات المسددة بالخزينة
                                                    </div>
                                                    <div class="card-body p-0">
                                                        <table class="table table-sm table-striped text-center align-middle mb-0">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>#</th>
                                                                    <th>تاريخ السداد</th>
                                                                    <th>رقم الإيصال</th>
                                                                    <th>جهة السداد / البنك</th>
                                                                    <th>المبلغ</th>
                                                                    <th>ملاحظات</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($claim->payments as $idx => $p)
                                                                    <tr>
                                                                        <td>{{ $idx + 1 }}</td>
                                                                        <td>{{ $p->payment_date }}</td>
                                                                        <td>{{ $p->receipt_number ?: '---' }}</td>
                                                                        <td>{{ $p->bank_name ?: 'الخزينة' }}</td>
                                                                        <td class="fw-bold text-success">{{ number_format($p->amount, 2) }} ج.م</td>
                                                                        <td class="text-muted small">{{ $p->notes ?: '---' }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                @endif
                                            </div>
                                            <div class="modal-footer bg-light d-flex justify-content-between">
                                                <a href="{{ route('members.pending_claims.print', $claim->id) }}" target="_blank" class="btn btn-primary fw-bold shadow-sm px-4">
                                                    <i class="fas fa-print me-1"></i> طباعة الاستمارة الرسمية
                                                </a>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-success fw-bold" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#paymentModal{{ $claim->id }}">
                                                        <i class="fas fa-cash-register me-1"></i> تسجيل سداد بالخزينة
                                                    </button>
                                                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">إغلاق</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- النافذة المنبثقة (Modal) لكل مطالبة -->
                                <div class="modal fade text-start" id="paymentModal{{ $claim->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <form action="{{ route('members.pending_claims.payment', $claim->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title fw-bold text-dark"><i class="fas fa-file-invoice-dollar text-primary me-2"></i> تسجيل سداد للمطالبة: {{ $claim->claim_number }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <!-- ملخص الحالة -->
                                                    <div class="row text-center mb-4 bg-white border rounded p-3 shadow-sm">
                                                        <div class="col-4 border-end">
                                                            <div class="text-muted mb-1">المطلوب سداده</div>
                                                            <div class="fs-5 fw-bold">{{ number_format($claim->total_fee, 2) }} ج.م</div>
                                                        </div>
                                                        <div class="col-4 border-end">
                                                            <div class="text-muted mb-1">تم سداده سابقاً</div>
                                                            <div class="fs-5 fw-bold text-success">{{ number_format($claim->paid_amount, 2) }} ج.م</div>
                                                        </div>
                                                        <div class="col-4">
                                                            <div class="text-muted mb-1">المتبقي للاعتماد</div>
                                                            <div class="fs-5 fw-bold text-danger">{{ number_format($remaining, 2) }} ج.م</div>
                                                        </div>
                                                    </div>

                                                    @if($claim->payments->count() > 0)
                                                    <div class="mb-4">
                                                        <h6 class="fw-bold border-bottom pb-2">الدفعات السابقة:</h6>
                                                        <ul class="list-group list-group-flush mb-3">
                                                            @foreach($claim->payments as $payment)
                                                                <li class="list-group-item d-flex justify-content-between align-items-center bg-light">
                                                                    <span><i class="fas fa-calendar-alt text-muted me-2"></i> {{ $payment->payment_date }} | إيصال: {{ $payment->receipt_number ?: 'بدون' }}</span>
                                                                    <span class="badge bg-success rounded-pill fs-6">{{ number_format($payment->amount, 2) }} ج.م</span>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                    @endif

                                                    <h6 class="fw-bold border-bottom pb-2">إضافة دفعة جديدة:</h6>
                                                    <div class="row mt-3">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">تاريخ إيصال السداد <span class="text-danger">*</span></label>
                                                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                                            <small class="text-muted">سيصبح هذا هو تاريخ الاشتراك الرسمي للعضو عند اكتمال المبلغ.</small>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">المبلغ المسدد (بالجنيه) <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.01" name="amount" class="form-control text-success fw-bold" value="{{ $remaining }}" max="{{ $remaining }}" required>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">رقم إيصال الإيداع / البنك</label>
                                                            <input type="text" name="receipt_number" class="form-control" placeholder="اختياري للتوثيق">
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label fw-bold">جهة السداد</label>
                                                            <input type="text" name="bank_name" class="form-control" placeholder="مثل: خزينة الصندوق، البنك الأهلي...">
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">ملاحظات على الدفعة</label>
                                                        <textarea name="notes" class="form-control" rows="2"></textarea>
                                                    </div>
                                                    <div class="mb-3">
                                                        <div class="form-check form-switch bg-light p-2 rounded border border-success-subtle">
                                                            <input class="form-check-input ms-2" type="checkbox" name="sync_join_date" id="sync_join_date_{{ $claim->id }}" value="1" checked>
                                                            <label class="form-check-label fw-bold text-success small" for="sync_join_date_{{ $claim->id }}">
                                                                <i class="fas fa-calendar-check me-1"></i> اعتماد وتحديث تاريخ الانضمام الرسمي بالصندوق ليطابق تاريخ السداد الفعلي
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">إلغاء</button>
                                                    <button type="submit" class="btn btn-success fw-bold px-5"><i class="fas fa-save me-1"></i> حفظ السداد في الخزينة</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-5 text-muted fw-bold">
                                <i class="fas fa-inbox fa-3x mb-3 text-light"></i><br>
                                لا توجد مطالبات معلقة حالياً، أو لم يتم العثور على نتائج مطابقة للبحث.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($claims->hasPages())
        <div class="card-footer bg-white pb-0">
            {{ $claims->appends(['search' => request('search')])->links() }}
        </div>
    @endif
</div>
@endsection
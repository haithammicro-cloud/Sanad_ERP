@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <!-- الترويسة الرئيسية -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-hand-holding-usd text-primary me-2"></i>سجل القروض</h4>
            <small class="text-muted">متابعة قروض الأعضاء وتتبع الشيكات والتحصيل</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('loans.department_batch') }}" class="btn btn-sm btn-info text-white fw-bold px-3">
                <i class="fas fa-th-list me-1"></i> متابعة أقساط الجهات
            </a>
            <a href="{{ route('loans.installments.import_report', ['year' => 2026, 'month' => 10]) }}" class="btn btn-sm btn-outline-primary fw-bold px-3">
                <i class="fas fa-clipboard-check me-1"></i> تقرير التحصيل
            </a>
            <a href="{{ route('loans.installments.upload_view') }}" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-file-excel me-1"></i> التحصيل المجمع
            </a>
            <a href="{{ url('loans/create') }}" class="btn btn-sm btn-success fw-bold px-3">
                <i class="fas fa-plus me-1"></i> قرض جديد
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

    <!-- محرك البحث والتصفية -->
    <div class="card shadow-sm mb-3 border-0 bg-light">
        <div class="card-body p-2">
            <form action="{{ route('loans.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-dark mb-1">بحث عام (اسم، كود، رقم قومي)</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="ابحث هنا...">
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-dark mb-1">رقم الشيك</label>
                    <input type="text" name="check_number" class="form-control form-control-sm text-center" value="{{ request('check_number') }}" placeholder="---">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-dark mb-1">حالة القرض</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- جميع الحالات --</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>قيد الانتظار</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>معتمد (بانتظار الصرف)</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>نشط</option>
                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>مسدد</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-dark w-50 fw-bold"><i class="fas fa-filter me-1"></i> فرز</button>
                    <a href="{{ route('loans.index') }}" class="btn btn-sm btn-outline-danger w-50 fw-bold">إلغاء</a>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول القروض المتناسق -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white fw-bold py-2 px-3 small">
            <i class="fas fa-list me-1"></i> قائمة قروض الأعضاء
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered table-striped table-hover table-sm mb-0 text-center align-middle w-100" style="font-size: 0.86rem;">
                <thead class="table-light align-middle text-nowrap">
                    <tr>
                        <th style="width: 7%;">كود</th>
                        <th style="width: 22%; text-align: right; padding-right: 12px;">اسم العضو</th>
                        <th style="width: 10%;">أصل القرض</th>
                        <th style="width: 10%;">الإجمالي</th>
                        <th style="width: 7%;">المدة</th>
                        <th style="width: 9%;">تاريخ القرض</th>
                        <th style="width: 11%;">الحالة</th>
                        <th style="width: 8%;">الأقساط</th>
                        <th style="width: 8%;">الشيك</th>
                        <th style="width: 8%;">الإجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loans as $loan)
                    <tr>
                        <td class="fw-bold">{{ $loan->member->employee_id ?? '---' }}</td>
                        <td class="fw-bold text-primary text-end pe-2 text-truncate" style="max-width: 170px;" title="{{ $loan->member->name }}">
                            <a href="{{ route('loans.show', $loan->id) }}" class="text-primary text-decoration-none fw-bold">
                                {{ $loan->member->name }}
                            </a>
                        </td>
                        <td class="text-dark fw-bold">{{ number_format($loan->requested_loan_amount, 2) }}</td>
                        <td class="text-danger fw-bold">{{ number_format($loan->total_amount_with_interest, 2) }}</td>
                        <td>{{ $loan->duration_months }} شهر</td>
                        <td>{{ $loan->loan_date ? \Carbon\Carbon::parse($loan->loan_date)->format('Y-m-d') : '---' }}</td>
                        <td>
                            <span class="badge rounded-pill {{ $loan->disbursement_status_badge_class }} px-2 py-1">
                                {{ $loan->disbursement_status_name }}
                            </span>
                        </td>

                        <!-- عمود الأقساط -->
                        <td class="p-1">
                            <a href="{{ route('loans.installments_report', $loan->id) }}" class="btn btn-sm btn-info text-white fw-bold py-0 px-2 w-100" style="font-size: 0.8rem;" title="عرض الأقساط">
                                <i class="fas fa-list"></i> الأقساط
                            </a>
                        </td>

                        <!-- عمود بيانات الشيك -->
                        <td class="p-1">
                            @if($loan->check_number)
                                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold py-0 px-2 w-100" style="font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#checkModal{{ $loan->id }}" title="متابعة الشيك">
                                    <i class="fas fa-money-check"></i> الشيك
                                </button>
                            @else
                                <span class="text-muted small">---</span>
                            @endif
                        </td>

                        <!-- عمود الإجراء -->
                        @php
                            $firstChk = $loan->checks->first();
                            $isCheckCashed = ($firstChk && $firstChk->status === 'cashed') || !empty($loan->check_cashing_date);
                            $isCheckHandedOver = ($firstChk && ($firstChk->status === 'handed_over' || !empty($firstChk->delivery_date))) || !empty($loan->check_delivery_date);
                            $canCancelBeforeDelivery = in_array($loan->status, ['pending', 'active', 'approved'], true)
                                && !$isCheckCashed
                                && !$isCheckHandedOver
                                && !$loan->settlement
                                && (auth()->user()->can('loans.manage') || auth()->user()->hasRole('super_admin'));
                        @endphp
                        <td class="p-1">
                            @if($loan->status == 'active')
                                <!-- تم ربط الزر بمسار السداد المعجل والتسوية -->
                                <a href="{{ route('loans.settlement.form', $loan->id) }}" class="btn btn-sm btn-outline-success fw-bold py-0 px-1 w-100" style="font-size: 0.8rem;" title="تنفيذ سداد معجل ومخالصة">
                                    <i class="fas fa-bolt"></i> سداد
                                </a>
                                <a href="{{ route('loans.dossier', $loan->id) }}" target="_blank" class="btn btn-sm btn-outline-primary fw-bold py-0 px-1 w-100 mt-1" style="font-size: 0.75rem;" title="طباعة الحزمة الشاملة">
                                    <i class="fas fa-file-pdf"></i> الحزمة
                                </a>
                                @if($canCancelBeforeDelivery)
                                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold py-0 px-1 w-100 mt-1" style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#cancelLoanModal{{ $loan->id }}" title="إلغاء صرف القرض قبل تسليم الشيك بالقيد العكسي">
                                        <i class="fas fa-undo-alt"></i> إلغاء
                                    </button>
                                @endif
                            @elseif($loan->status == 'approved')
                                <a href="{{ route('loans.show', $loan->id) }}" class="btn btn-sm btn-outline-primary fw-bold py-0 px-1 w-100 mb-1" style="font-size: 0.75rem;">
                                    <i class="fas fa-eye"></i> عرض
                                </a>
                                @if($canCancelBeforeDelivery)
                                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold py-0 px-1 w-100" style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#cancelLoanModal{{ $loan->id }}" title="إلغاء صرف القرض قبل تسليم الشيك بالقيد العكسي">
                                        <i class="fas fa-undo-alt"></i> إلغاء
                                    </button>
                                @endif
                            @elseif($loan->status == 'pending')
                                <a href="{{ route('loans.show', $loan->id) }}" class="btn btn-sm btn-primary fw-bold py-0 px-1 w-100 mb-1" style="font-size: 0.75rem;" title="متابعة دورة الاعتماد وإصدار الشيك">
                                    <i class="fas fa-arrow-left"></i> الدورة
                                </a>
                                <form action="{{ route('loans.destroy', $loan->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد حذف طلب القرض؟');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold py-0 px-1 w-100" style="font-size: 0.8rem;" title="حذف القرض">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small">---</span>
                            @endif

                            <!-- نافذة متابعة الشيك المنبثقة -->
                            @if($loan->check_number)
                            <div class="modal fade text-start" id="checkModal{{ $loan->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content border-0 shadow">
                                        <div class="modal-header bg-warning text-dark py-2">
                                            <h6 class="modal-title fw-bold"><i class="fas fa-money-check me-2"></i>بيانات شيك رقم ({{ $loan->check_number }})</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="{{ route('loans.check_tracking', $loan->id) }}" method="POST">
                                            @csrf
                                            <div class="modal-body py-3">
                                                <div class="mb-2">
                                                    <label class="form-label fw-bold text-muted small mb-1">المستفيد:</label>
                                                    <input type="text" class="form-control form-control-sm bg-light fw-bold text-primary" value="{{ $loan->member->name }}" readonly>
                                                </div>
                                                <div class="row g-2 mb-2">
                                                    <div class="col-6">
                                                        <label class="form-label fw-bold text-primary small mb-1">تاريخ تسليم الشيك</label>
                                                        <input type="date" name="check_delivery_date" class="form-control form-control-sm" value="{{ $loan->check_delivery_date ? \Carbon\Carbon::parse($loan->check_delivery_date)->format('Y-m-d') : '' }}">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label fw-bold text-success small mb-1">تاريخ الصرف (التفعيل)</label>
                                                        <input type="date" name="check_cashing_date" class="form-control form-control-sm" value="{{ $loan->check_cashing_date ? \Carbon\Carbon::parse($loan->check_cashing_date)->format('Y-m-d') : '' }}">
                                                    </div>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label fw-bold text-muted small mb-1">ملاحظات</label>
                                                    <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="ملاحظات إضافية...">{{ $loan->notes }}</textarea>
                                                </div>
                                                <div class="alert alert-info py-1 mb-0 border-0">
                                                    <small><i class="fas fa-info-circle me-1"></i> إدخال تاريخ الصرف يحول القرض تلقائياً إلى نشط.</small>
                                                </div>
                                            </div>
                                            <div class="modal-footer bg-light py-2">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                <button type="submit" class="btn btn-sm btn-warning fw-bold text-dark">حفظ</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endif

                        </td>
                    </tr>
                    @empty
                        <x-empty-state colspan="10" title="لا توجد قروض مطابقة لمعايير البحث" message="يمكنك تعديل معايير الفرز أو إصدار قرض جديد لأحد الأعضاء." actionUrl="{{ route('loans.create') }}" actionText="إصدار قرض جديد" />
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-center py-2 border-0">
            {{ $loans->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@foreach($loans as $loan)
    @php
        $firstChkModal = $loan->checks->first();
        $isCashedModal = ($firstChkModal && $firstChkModal->status === 'cashed') || !empty($loan->check_cashing_date);
        $isHandedModal = ($firstChkModal && ($firstChkModal->status === 'handed_over' || !empty($firstChkModal->delivery_date))) || !empty($loan->check_delivery_date);
        $canCancelModal = in_array($loan->status, ['active', 'approved'], true)
            && !$isCashedModal
            && !$isHandedModal
            && !$loan->settlement
            && (auth()->user()->can('loans.manage') || auth()->user()->hasRole('super_admin'));
        $isCreatorBlockedModal = $loan->created_by
            && (int) $loan->created_by === (int) auth()->id()
            && app(\App\Services\FundConfigService::class)->isMakerCheckerEnforced();
    @endphp
    @if($canCancelModal)
        @include('loans.partials.cancel_loan_modal', [
            'loan' => $loan,
            'modalId' => 'cancelLoanModal' . $loan->id,
            'checkNumberDisplay' => $loan->check_number ?? $firstChkModal?->check_number,
            'isCreatorBlocked' => $isCreatorBlockedModal,
        ])
    @endif
@endforeach
@endsection
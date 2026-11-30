@extends('layouts.app')

@section('content')
<div class="container px-3 mt-3" dir="rtl" style="max-width: 960px;">
    
    <!-- الترويسة العليا -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-hand-holding-usd text-primary me-2"></i>ملف القرض رقم: #{{ $loan->loan_number ?? $loan->id }}
            </h4>
            <small class="text-muted">المقترض: <strong>{{ $loan->member->name ?? '---' }}</strong> (كود: <span class="font-monospace fw-bold">{{ $loan->member->code ?? '---' }}</span> | الرقم القومي: <span class="font-monospace">{{ $loan->member->national_id ?? '---' }}</span>)</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(!empty($canCancelBeforeDelivery) && ($isPending || !$hasCheck))
                <button type="button" class="btn btn-sm btn-outline-danger fw-bold px-3" data-bs-toggle="modal" data-bs-target="#cancelLoanShowModal">
                    <i class="fas fa-undo-alt me-1"></i> إلغاء / حذف القرض
                </button>
            @endif
            <a href="{{ route('loans.installments_report', $loan->id) }}" class="btn btn-sm btn-outline-info fw-bold px-3">
                <i class="fas fa-list-ol me-1"></i> جدول الأقساط والسداد
            </a>
            @if($loan->member_id)
            <a href="{{ route('members.statement', $loan->member_id) }}" class="btn btn-sm btn-outline-primary fw-bold px-3">
                <i class="fas fa-file-invoice me-1"></i> كشف حساب العضو
            </a>
            @endif
            <a href="{{ route('loans.index') }}" class="btn btn-sm btn-secondary fw-bold px-3">
                ← قائمة القروض
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm mb-3"><i class="fas fa-check-circle me-1"></i> {{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3"><i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger py-2 shadow-sm mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <!-- ========================================================================= -->
    <!-- مسار العمل المتسلسل (المراحل الخمس: الطلب -> الاعتماد -> الإصدار -> التسليم -> الصرف) -->
    <!-- ========================================================================= -->
    @php
        $isPending = ($loan->status === 'pending');
        $isActive = in_array($loan->status, ['active', 'approved', 'completed', 'overdue']);
        $loanLifecycle = \App\Support\DisbursementLifecycle::resolveLoanProgress($loan, $voucher ?? null, $check ?? null);
        $hasCheck = ($loanLifecycle['mode'] ?? '') === 'cheque';
        $checkNumberDisplay = $loanLifecycle['check_number'] ?? $loan->check_number ?? $check?->check_number;
        $canTrackLoanCheck = (auth()->user()->can('loans.manage') || auth()->user()->hasRole('super_admin'))
            && ! in_array($loan->status, ['completed', 'rejected', 'cancelled'], true);
        $hasEntry = ($journalEntry !== null);
        $canCancelBeforeDelivery = in_array($loan->status, ['pending', 'active', 'approved'], true)
            && ! ($loanLifecycle['is_cashed'] ?? false)
            && ! ($loanLifecycle['is_handed_over'] ?? false)
            && ! $loan->settlement
            && (auth()->user()->can('loans.manage') || auth()->user()->hasRole('super_admin'));
        $isCreatorBlockedForCancel = $loan->created_by
            && (int) $loan->created_by === (int) auth()->id()
            && app(\App\Services\FundConfigService::class)->isMakerCheckerEnforced();
    @endphp

    <div class="card border-0 shadow-sm mb-4 bg-white">
        <div class="card-header bg-dark text-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold"><i class="fas fa-stream me-2 text-warning"></i>مسار العمل المتتابع للقرض (المراحل الخمس المتتالية)</span>
            <span class="badge {{ $loanLifecycle['badge_class'] ?? 'bg-warning text-dark' }} px-3 py-1">
                {{ $loanLifecycle['label'] ?? $loan->status_name }}
            </span>
        </div>
        <div class="card-body p-3">
            <div class="row row-cols-1 row-cols-md-5 g-2 text-center align-items-stretch">
                <!-- 1. إنشاء طلب القرض -->
                <div class="col">
                    <div class="p-2 rounded border border-success bg-white h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <span class="badge bg-success rounded-pill me-1">1</span>
                                <strong class="text-dark small">إنشاء الطلب</strong>
                                <i class="fas fa-check-circle text-success ms-1"></i>
                            </div>
                            <small class="text-muted d-block mt-1">فحص الأهلية وعرض الأسعار</small>
                        </div>
                        <div class="mt-2">
                            <a href="{{ route('loans.quotation.print', $loan->member_id) }}" target="_blank" class="btn btn-xs btn-outline-primary w-100 fw-bold py-1">
                                <i class="fas fa-print me-1"></i> طباعة تقرير المراجعة
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 2. الاعتماد -->
                <div class="col">
                    <div class="p-2 rounded border {{ $isActive ? 'border-success bg-white' : ($isPending ? 'border-warning bg-warning bg-opacity-10' : 'border-danger bg-white') }} h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <span class="badge {{ $isActive ? 'bg-success' : ($isPending ? 'bg-warning text-dark' : 'bg-danger') }} rounded-pill me-1">2</span>
                                <strong class="text-dark small">الاعتماد</strong>
                                @if($isActive)
                                    <i class="fas fa-check-circle text-success ms-1"></i>
                                @endif
                            </div>
                            <small class="text-muted d-block mt-1">تصديق اللجنة والمجلس</small>
                        </div>
                        <div class="mt-2">
                            @if($isActive)
                                <span class="badge bg-success w-100 py-2"><i class="fas fa-check-circle me-1"></i> معتمد رسمياً</span>
                            @elseif($isPending)
                                <span class="badge bg-warning text-dark w-100 py-2"><i class="fas fa-hourglass-half me-1"></i> بانتظار الاعتماد والإصدار</span>
                            @else
                                <span class="badge bg-danger w-100 py-2">{{ $loan->status_name }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 3. إصدار الشيك -->
                <div class="col">
                    <div class="p-2 rounded border {{ $isActive ? 'border-success bg-white' : ($isPending ? 'border-primary bg-primary bg-opacity-10' : 'bg-light') }} h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <span class="badge {{ $isActive ? 'bg-success' : 'bg-primary' }} rounded-pill me-1">3</span>
                                <strong class="text-dark small">إصدار الشيك</strong>
                                @if($isActive)
                                    <i class="fas fa-check-circle text-success ms-1"></i>
                                @endif
                            </div>
                            @if($isActive && $hasCheck)
                                <div class="font-monospace small fw-bold text-primary mt-1">شيك #{{ $checkNumberDisplay }}</div>
                                <small class="text-success d-block fw-bold">تم تحرير وإصدار الشيك</small>
                            @elseif($isActive)
                                <small class="text-success d-block fw-bold mt-1">{{ $loanLifecycle['label'] }}</small>
                            @else
                                <small class="text-muted d-block mt-1">تخصيص الشيك وسند الصرف</small>
                            @endif
                        </div>
                        <div class="mt-2">
                            @if($isActive)
                                <a href="{{ route('loans.dossier', $loan->id) }}" target="_blank" class="btn btn-xs btn-outline-primary w-100 fw-bold py-1">
                                    <i class="fas fa-file-invoice-dollar me-1"></i> الحزمة الشاملة والقيود
                                </a>
                            @elseif($isPending)
                                <button type="button" class="btn btn-xs btn-primary w-100 fw-bold py-1" onclick="scrollToDisbursement()">
                                    <i class="fas fa-money-check-alt me-1"></i> إصدار الشيك الآن
                                </button>
                            @else
                                <button class="btn btn-xs btn-secondary w-100 py-1" disabled>غير متاح</button>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 4. تسليم الشيك -->
                <div class="col">
                    <div class="p-2 rounded border {{ $isActive && $hasCheck && !($loanLifecycle['is_handed_over'] ?? false) ? 'border-warning bg-warning bg-opacity-10' : ($isActive && ($loanLifecycle['is_handed_over'] ?? false) ? 'border-success bg-white' : 'bg-light opacity-50') }} h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <span class="badge {{ $isActive && ($loanLifecycle['is_handed_over'] ?? false) ? 'bg-success' : ($isActive && $hasCheck ? 'bg-warning text-dark' : 'bg-secondary') }} rounded-pill me-1">4</span>
                                <strong class="text-dark small">تسليم الشيك</strong>
                                @if($isActive && ($loanLifecycle['is_handed_over'] ?? false))
                                    <i class="fas fa-check-circle text-success ms-1"></i>
                                @endif
                            </div>
                            @if(! $isActive)
                                <small class="text-muted d-block mt-1">يُتاح بعد إصدار الشيك</small>
                            @elseif(! $hasCheck)
                                <small class="text-success d-block fw-bold mt-1">صرف مباشر بدون شيك</small>
                            @elseif($loanLifecycle['is_handed_over'] ?? false)
                                <small class="text-success d-block fw-bold mt-1">تم تسليم الشيك للمستفيد</small>
                                @if(!empty($loanLifecycle['delivery_date']))
                                    <span class="badge bg-info bg-opacity-25 text-dark border border-info mt-1">{{ $loanLifecycle['delivery_date'] }}</span>
                                @endif
                            @else
                                <small class="text-warning-emphasis d-block fw-bold mt-1">بالخزينة — لم يُسلّم بعد</small>
                            @endif
                        </div>
                        <div class="mt-2">
                            @if(! $isActive)
                                <button class="btn btn-xs btn-secondary w-100 py-1" disabled>بانتظار الإصدار</button>
                            @elseif($hasCheck && !($loanLifecycle['is_handed_over'] ?? false))
                                @if($canTrackLoanCheck)
                                    <button type="button" class="btn btn-xs btn-warning text-dark w-100 fw-bold py-1" onclick="openLoanCheckTrackingModal('check_delivery_date')">
                                        <i class="fas fa-handshake me-1"></i> تسجيل تسليم الشيك
                                    </button>
                                @else
                                    <button class="btn btn-xs btn-light border text-muted w-100 py-1" disabled>بانتظار التسليم</button>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 5. صرف الشيك -->
                <div class="col">
                    <div class="p-2 rounded border {{ $isActive && ($loanLifecycle['is_cashed'] ?? false) ? 'border-success bg-white' : ($isActive && ($loanLifecycle['is_handed_over'] ?? false) && $hasCheck ? 'border-primary bg-primary bg-opacity-10' : 'bg-light opacity-50') }} h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-center mb-1">
                                <span class="badge {{ $isActive && ($loanLifecycle['is_cashed'] ?? false) ? 'bg-success' : ($isActive && ($loanLifecycle['is_handed_over'] ?? false) ? 'bg-primary' : 'bg-secondary') }} rounded-pill me-1">5</span>
                                <strong class="text-dark small">صرف الشيك</strong>
                                @if($isActive && ($loanLifecycle['is_cashed'] ?? false))
                                    <i class="fas fa-check-double text-success ms-1"></i>
                                @endif
                            </div>
                            @if(! $isActive)
                                <small class="text-muted d-block mt-1">تحصيل الشيك من البنك</small>
                            @elseif(! $hasCheck)
                                <small class="text-success d-block fw-bold mt-1">{{ $loanLifecycle['label'] }}</small>
                            @elseif($loanLifecycle['is_cashed'] ?? false)
                                <small class="text-success d-block fw-bold mt-1">تم صرف الشيك من البنك</small>
                                @if(!empty($loanLifecycle['cashing_date']))
                                    <span class="badge bg-success bg-opacity-25 text-success border border-success mt-1">{{ $loanLifecycle['cashing_date'] }}</span>
                                @endif
                            @elseif($loanLifecycle['is_handed_over'] ?? false)
                                <small class="text-primary d-block fw-bold mt-1">سُلّم — بانتظار الصرف البنكي</small>
                            @else
                                <small class="text-muted d-block mt-1">بعد تسليم الشيك للمستفيد</small>
                            @endif
                        </div>
                        <div class="mt-2">
                            @if(! $isActive)
                                <button class="btn btn-xs btn-secondary w-100 py-1" disabled>بانتظار التسليم</button>
                            @elseif($hasCheck && !($loanLifecycle['is_cashed'] ?? false))
                                @if(($loanLifecycle['is_handed_over'] ?? false) && $canTrackLoanCheck)
                                    <button type="button" class="btn btn-xs btn-primary w-100 fw-bold py-1" onclick="openLoanCheckTrackingModal('check_cashing_date')">
                                        <i class="fas fa-university me-1"></i> تأكيد صرف الشيك
                                    </button>
                                @elseif($canTrackLoanCheck)
                                    <button type="button" class="btn btn-xs btn-outline-secondary w-100 py-1" onclick="openLoanCheckTrackingModal('check_cashing_date')">
                                        بانتظار التسليم
                                    </button>
                                @else
                                    <button class="btn btn-xs btn-light border text-muted w-100 py-1" disabled>بانتظار الصرف</button>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($isActive && $hasCheck)
    <!-- بطاقة متابعة دورة الشيك البنكي للقرض (الإصدار / التسليم / الصرف) -->
    <div class="card border-0 shadow-sm mb-4 bg-white border-start border-info border-4">
        <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div>
                    <small class="text-muted d-block fw-bold">رقم الشيك البنكي</small>
                    <strong class="font-monospace text-primary fs-6">#{{ $checkNumberDisplay }}</strong>
                </div>
                <div class="vr d-none d-md-block"></div>
                <div>
                    <small class="text-muted d-block fw-bold">تاريخ التحرير والإصدار</small>
                    <span class="font-monospace fw-bold text-dark">{{ $loanLifecycle['writing_date'] ?? '---' }}</span>
                </div>
                <div class="vr d-none d-md-block"></div>
                <div>
                    <small class="text-muted d-block fw-bold">تاريخ التسليم للمستفيد</small>
                    <span class="font-monospace fw-bold {{ !empty($loanLifecycle['delivery_date']) ? 'text-info-emphasis' : 'text-muted' }}">
                        {{ $loanLifecycle['delivery_date'] ?? 'بالخزينة (لم يُسلّم بعد)' }}
                    </span>
                </div>
                <div class="vr d-none d-md-block"></div>
                <div>
                    <small class="text-muted d-block fw-bold">تاريخ الصرف من البنك</small>
                    <span class="font-monospace fw-bold {{ !empty($loanLifecycle['cashing_date']) ? 'text-success' : 'text-muted' }}">
                        {{ $loanLifecycle['cashing_date'] ?? 'لم يُصرف من البنك بعد' }}
                    </span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge {{ $loanLifecycle['badge_class'] }} py-2 px-3">{{ $loanLifecycle['label'] }}</span>
                @if($canTrackLoanCheck && !($loanLifecycle['is_cashed'] ?? false))
                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="openLoanCheckTrackingModal('{{ ($loanLifecycle['is_handed_over'] ?? false) ? 'check_cashing_date' : 'check_delivery_date' }}')">
                        <i class="fas fa-tasks me-1"></i> تحديث التسليم / الصرف
                    </button>
                @endif
                @if($canCancelBeforeDelivery)
                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold" data-bs-toggle="modal" data-bs-target="#cancelLoanShowModal">
                        <i class="fas fa-undo-alt me-1"></i> إلغاء الصرف / حذف القرض
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if($canTrackLoanCheck && !($loanLifecycle['is_cashed'] ?? false))
    <!-- نافذة تسجيل تسليم وصرف شيك القرض -->
    <div class="modal fade text-start" id="loanCheckTrackingModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold"><i class="fas fa-money-check me-2"></i>متابعة تسليم وصرف شيك القرض (#{{ $checkNumberDisplay }})</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('loans.check_tracking', $loan->id) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-primary small">تاريخ التسليم للمستفيد:</label>
                            <input type="date" name="check_delivery_date" class="form-control" value="{{ $loanLifecycle['delivery_date'] ?? '' }}">
                            <small class="text-muted">إثبات استلام المستفيد لأصل الشيك من الخزينة.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-success small">تاريخ التحصيل والصرف البنكي:</label>
                            <input type="date" name="check_cashing_date" class="form-control" value="{{ $loanLifecycle['cashing_date'] ?? '' }}">
                            <small class="text-muted">إثبات خصم قيمة الشيك وتحصيله فعلياً من البنك.</small>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold small text-muted">ملاحظات:</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2">{{ $loan->notes }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-bold">حفظ التحديث</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
    @endif

    @if($isPending)
    <!-- ========================================================================= -->
    <!-- بطاقة صرف الشيك المباشرة للقرض المعلق (المرحلة 3: زر صرف الشيك الآن) -->
    <!-- ========================================================================= -->
    <div class="card border-0 shadow-sm mb-4 border-start border-primary border-4 bg-white" id="disbursement_card">
        <div class="card-header bg-primary bg-opacity-10 py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-primary mb-0">
                <i class="fas fa-money-check-alt me-2"></i>اعتماد القرض وإصدار الشيك البنكي مباشرة (المرحلة 3)
            </h6>
            <span class="badge bg-primary px-3 py-2">💳 إصدار الشيك وإثبات القيد</span>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('loans.approve', $loan->id) }}" method="POST" id="loanDisbursementForm">
                @csrf
                <input type="hidden" name="return_to_loan" value="1">
                <input type="hidden" name="redirect_to" value="loans.show">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-dark">طريقة الصرف المعتمدة <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-select fw-bold" onchange="toggleDisbursementFields(this.value)">
                            <option value="cheque" selected>شيك بنكي مسحوب على البنك (الافتراضي)</option>
                            <option value="bank_transfer">تحويل بنكي مباشر (IBAN / ACH)</option>
                        </select>
                    </div>

                    <div class="col-md-4" id="checkbook_wrapper">
                        <label class="form-label fw-bold small text-dark">دفتر الشيكات النشط <span class="text-danger">*</span></label>
                        <select name="checkbook_id" id="checkbook_id" class="form-select fw-bold" onchange="updateLoanCheckNumberDisplay()">
                            @forelse($activeCheckbooks as $cb)
                                @php
                                    $nextChk = $cb->next_check_number ?? 'غير متاح';
                                    $availCount = $cb->available_checks_count;
                                @endphp
                                <option value="{{ $cb->id }}"
                                    data-next-check="{{ $nextChk }}"
                                    data-bank="{{ $cb->bank->name ?? '---' }}"
                                    data-book="{{ $cb->book_number }}"
                                    data-avail="{{ $availCount }}">
                                    {{ $cb->series_prefix ? $cb->series_prefix . ' - ' : '' }}دفتر {{ $cb->bank->name ?? 'البنك' }} (الشيك التالي: {{ $nextChk }} | متبقي: {{ $availCount }})
                                </option>
                            @empty
                                <option value="">لا توجد دفاتر شيكات مفعلة (سيتم الاختيار آلياً)</option>
                            @endforelse
                        </select>
                        <small class="text-muted d-block mt-1">يتم سحب الرقم المتسلسل التالي للشيك تشاؤمياً لمنع التكرار.</small>
                    </div>

                    <!-- كارت تنبيهي بارز لإظهار رقم شيك القرض الفعلي الصادر للمراقبة والمتابعة -->
                    <div class="col-12" id="loanNextCheckCardWrapper">
                        <div class="card border-primary border-2 bg-primary bg-opacity-10 p-3 shadow-sm rounded-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-primary text-white p-3 rounded-circle shadow-sm">
                                        <i class="fas fa-money-check-alt fs-3"></i>
                                    </div>
                                    <div>
                                        <span class="badge bg-primary fs-6 px-3 py-1 mb-1 shadow-sm">
                                            <i class="fas fa-barcode me-1"></i> رقم الشيك التالي المسلسل الصادر للقرض
                                        </span>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <h2 class="fw-bold font-monospace text-primary mb-0" id="loanNextCheckNumber">---</h2>
                                            <span class="badge bg-white text-dark border font-monospace" id="loanNextCheckBank">---</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end small">
                                    <div class="text-muted">الدفتر: <strong class="text-dark font-monospace" id="loanNextCheckBook">---</strong></div>
                                    <div class="text-success fw-bold">الرصيد المتاح: <span id="loanNextCheckAvail">---</span> شيك</div>
                                </div>
                            </div>

                            <!-- اختيار رقم الشيك يدوياً أو من القائمة -->
                            @if(fund_rule('enable_manual_check_selection', true))
                            <div class="row g-2 mt-3 pt-2 border-top border-primary border-opacity-25 align-items-center" id="loanManualCheckSelectionRow">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">
                                        <i class="fas fa-list-ol me-1 text-primary"></i> اختيار رقم الشيك يدوياً من أوراق الدفتر المتاحة:
                                    </label>
                                    <select name="check_number" id="loanCheckNumberSelect" class="form-select form-select-sm fw-bold font-monospace text-primary border-primary" onchange="syncManualLoanCheckInput(this.value)">
                                        <option value="">-- جاري تحميل أرقام الشيكات المتاحة... --</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">
                                        <i class="fas fa-keyboard me-1 text-success"></i> أو كتابة رقم الشيك الفعلي يدوياً:
                                    </label>
                                    <input type="text" name="manual_check_number" id="loanManualCheckNumber" class="form-control form-control-sm font-monospace fw-bold" placeholder="مثال: 12345" oninput="syncLoanSelectFromManualInput(this.value)">
                                </div>
                            </div>
                            @else
                            <div class="mt-2 pt-2 border-top border-primary border-opacity-25 text-muted small">
                                <i class="fas fa-lock me-1 text-secondary"></i>
                                <span class="badge bg-secondary">تسلسل آلي إلزامي وفق سياسة الصندوق</span>
                                <span class="ms-1">(تم إلزام التسلسل الآلي ومنع الاختيار اليدوي لرقم الشيك من إعدادات الصندوق)</span>
                            </div>
                            @endif

                            <div class="alert alert-warning py-2 px-3 mb-0 mt-2 small fw-bold border-warning d-flex align-items-center gap-2">
                                <i class="fas fa-exclamation-triangle text-danger fs-5"></i>
                                <div>
                                    <strong>تنبيه رقابي صارم للمتابعة والمراقبة:</strong>
                                    يرجى كتابة رقم الشيك الفعلي الموضح أعلاه (<span class="badge bg-dark font-monospace text-white" id="loanNextCheckNumberInline">---</span>) على أصل الشيك الورقي للقرض قبل التوقيع والتسليم للمستفيد لضمان مطابقة السجلات التامة.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4" id="bank_wrapper" style="display: none;">
                        <label class="form-label fw-bold small text-dark">الحساب البنكي للصندوق <span class="text-danger">*</span></label>
                        <select name="bank_id" id="bank_id" class="form-select">
                            @foreach($banks as $b)
                                <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->account_number }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold small text-dark">صافي المبلغ المنصرف بالشيك</label>
                        <div class="input-group">
                            @php
                                $netDisburse = $loan->is_refinance ? ($loan->net_disbursed_amount ?: ($loan->requested_loan_amount - $loan->settlement_amount)) : ($loan->requested_loan_amount ?: $loan->loan_amount);
                            @endphp
                            <input type="text" class="form-control font-monospace fw-bold text-primary fs-6" value="{{ number_format($netDisburse, 2) }}" readonly>
                            <span class="input-group-text bg-light font-monospace">ج.م</span>
                        </div>
                        <small class="text-muted d-block mt-1">المبلغ الصافي بعد خصم المقاصة (إن وجدت).</small>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                    <div class="text-muted small">
                        <i class="fas fa-lock text-success me-1"></i>
                        العملية تضمن توليد سند الصرف، حجز رقم الشيك، إنشاء القيد المزدوج، وجدول الأقساط ذرياً.
                    </div>
                    <button type="submit" class="btn btn-success fw-bold px-4 py-2 fs-6 shadow-sm" id="btn_disburse_now" onclick="return confirm('تأكيد: هل أنت متأكد من اعتماد القرض وإصدار الشيك البنكي وإثبات القيد؟');">
                        <i class="fas fa-money-check-alt me-2"></i> إصدار الشيك الآن
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if($loan->is_refinance)
    <!-- بطاقة تفاصيل إعادة التمويل والمقاصة اللحظية -->
    <div class="card border-0 shadow-sm mb-4 border-start border-warning border-4 bg-white">
        <div class="card-header bg-warning bg-opacity-10 py-3 border-0 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">
                <i class="fas fa-sync-alt text-warning me-2"></i> بيانات إعادة التمويل والمقاصة اللحظية
            </h6>
            <span class="badge bg-warning text-dark px-3 py-2 fw-bold">🔄 قرض إعادة تمويل</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">إجمالي مبلغ القرض الجديد</small>
                    <span class="fw-bold text-dark font-monospace fs-6">{{ number_format($loan->requested_loan_amount, 2) }} ج.م</span>
                </div>
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">خصم تسوية القرض السابق</small>
                    <span class="fw-bold text-danger font-monospace fs-6">
                        - {{ number_format($loan->settlement_amount, 2) }} ج.م
                    </span>
                    @if($loan->settled_loan_id)
                    <div class="small mt-1">
                        <a href="{{ route('loans.show', $loan->settled_loan_id) }}" class="text-primary text-decoration-underline fw-bold">
                            عرض ملف القرض السابق #{{ $loan->settled_loan_id }} ←
                        </a>
                    </div>
                    @endif
                </div>
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">الفوائد المعفاة (المسقطة) للقديم</small>
                    <span class="fw-bold text-success font-monospace fs-6">{{ number_format($loan->settlement_waived_interest, 2) }} ج.م</span>
                </div>
                <div class="col-md-3">
                    <small class="text-muted fw-bold d-block">صافي الشيك المحرر للعضو</small>
                    <h5 class="fw-bold text-primary mb-0 font-monospace">{{ number_format($loan->net_disbursed_amount ?: ($loan->requested_loan_amount - $loan->settlement_amount), 2) }} ج.م</h5>
                </div>
            </div>
            @if($loan->check_number)
            <div class="alert alert-light border mt-3 mb-0 py-2 d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-money-check-alt text-primary me-2"></i>
                    بيانات الشيك الصادر بالصافي: <strong>شيك رقم {{ $loan->check_number }}</strong>
                </div>
                <div class="text-muted small">
                    تاريخ الإصدار: <span class="font-monospace fw-bold">{{ $loan->check_issue_date ?? ($loan->approved_at ? \Carbon\Carbon::parse($loan->approved_at)->format('Y-m-d') : '---') }}</span>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif

    @if($loan->refinancingLoan)
    <!-- إشعار تسوية هذا القرض عبر إعادة تمويل لاحق -->
    <div class="card border-0 shadow-sm mb-4 border-start border-info border-4 bg-white">
        <div class="card-header bg-info bg-opacity-10 py-3 border-0 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">
                <i class="fas fa-check-circle text-info me-2"></i> إقفال وتسوية القرض بمقاصة
            </h6>
            <span class="badge bg-info text-dark px-3 py-2 fw-bold">تمت التسوية بمقاصة</span>
        </div>
        <div class="card-body">
            <p class="mb-0 text-dark">
                تم إقفال وتسوية هذا القرض بالكامل وإسقاط الفوائد المستقبلية غير المستحقة بموجب عملية إعادة التمويل والمقاصة مع
                <a href="{{ route('loans.show', $loan->refinancingLoan->id) }}" class="fw-bold text-primary text-decoration-underline">
                    القرض الجديد رقم #{{ $loan->refinancingLoan->id }}
                </a>.
            </p>
        </div>
    </div>
    @endif

    <!-- بطاقة تفاصيل القرض -->
    @php
        $principal = (float) ($loan->loan_amount ?: ($loan->requested_loan_amount ?: ($loan->amount ?? 0)));
        $monthly = (float) ($loan->installment_amount ?: ($loan->monthly_installment ?? 0));
        $installmentsCount = $loan->duration_months ?: ($loan->installments_count ?? ($loan->installments ? $loan->installments->count() : 0));
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-primary border-4">
                <small class="text-muted fw-bold d-block">أصل مبلغ القرض</small>
                <h5 class="fw-bold text-primary mb-0 mt-1 font-monospace">{{ number_format($principal, 2) }} ج.م</h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-info border-4">
                <small class="text-muted fw-bold d-block">القسط الشهري</small>
                <h5 class="fw-bold text-dark mb-0 mt-1 font-monospace">{{ number_format($monthly, 2) }} ج.م</h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-success border-4">
                <small class="text-muted fw-bold d-block">عدد الأقساط الكلي</small>
                <h5 class="fw-bold text-success mb-0 mt-1 font-monospace">{{ $installmentsCount }} شهر</h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-warning border-4">
                <small class="text-muted fw-bold d-block">العضو الضامن</small>
                <h6 class="fw-bold text-dark mb-0 mt-1">{{ $loan->guarantor->name ?? 'بدون ضامن' }}</h6>
            </div>
        </div>
    </div>

    <!-- صندوق المرفقات والمستندات (لإرفاق إقرار الضامن، مفردات المرتب، وشيك الصرف) -->
    @include('partials.attachments_card', ['model' => $loan])

</div>

@if($canCancelBeforeDelivery)
    @include('loans.partials.cancel_loan_modal', [
        'loan' => $loan,
        'modalId' => 'cancelLoanShowModal',
        'checkNumberDisplay' => $checkNumberDisplay,
        'isCreatorBlocked' => $isCreatorBlockedForCancel,
    ])
@endif

<script>
function openLoanCheckTrackingModal(focusField) {
    const modalEl = document.getElementById('loanCheckTrackingModal');
    if (!modalEl) {
        return;
    }
    if (focusField) {
        const targetInput = modalEl.querySelector(`input[name="${focusField}"]`);
        if (targetInput) {
            if (!targetInput.value) {
                targetInput.value = '{{ now()->format("Y-m-d") }}';
            }
            setTimeout(() => targetInput.focus(), 300);
        }
    }
    if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function scrollToDisbursement() {
    const el = document.getElementById('disbursement_card');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth' });
        el.classList.add('border-danger');
        setTimeout(() => el.classList.remove('border-danger'), 2000);
    }
}

function updateLoanCheckNumberDisplay() {
    const select = document.getElementById('checkbook_id');
    const cardWrapper = document.getElementById('loanNextCheckCardWrapper');
    if (!select || select.options.length === 0) return;
    const opt = select.options[select.selectedIndex];
    if (!opt) return;

    const nextCheck = opt.getAttribute('data-next-check') || '---';
    const bank = opt.getAttribute('data-bank') || '---';
    const book = opt.getAttribute('data-book') || '---';
    const avail = opt.getAttribute('data-avail') || '0';

    const numEl = document.getElementById('loanNextCheckNumber');
    const bankEl = document.getElementById('loanNextCheckBank');
    const bookEl = document.getElementById('loanNextCheckBook');
    const availEl = document.getElementById('loanNextCheckAvail');
    const inlineEl = document.getElementById('loanNextCheckNumberInline');
    const manualInput = document.getElementById('loanManualCheckNumber');

    if (numEl) numEl.textContent = '--- (يرجى اختيار أو كتابة رقم الشيك)';
    if (bankEl) bankEl.textContent = 'البنك: ' + bank;
    if (bookEl) bookEl.textContent = book;
    if (availEl) availEl.textContent = avail;
    if (inlineEl) inlineEl.textContent = '---';
    if (manualInput) manualInput.value = '';

    const bookId = select.value;
    if (bookId) {
        fetch(`/checkbooks/${bookId}/next-check-number?limit=100`)
            .then(r => r.json())
            .then(data => {
                const checkSelect = document.getElementById('loanCheckNumberSelect');
                const manualRow = document.getElementById('loanManualCheckSelectionRow');
                if (data.is_manual_enabled === false) {
                    if (manualRow) manualRow.style.display = 'none';
                } else {
                    if (manualRow) manualRow.style.display = '';
                }
                if (checkSelect && data.available_checks) {
                    checkSelect.innerHTML = '<option value="">-- اختر رقم الشيك من القائمة المتاحة --</option>';
                    data.available_checks.forEach((chk) => {
                        const option = document.createElement('option');
                        option.value = chk.check_number;
                        option.textContent = `شيك رقم (${chk.check_number})`;
                        checkSelect.appendChild(option);
                    });
                    checkSelect.selectedIndex = 0;
                }
            })
            .catch(() => {});
    }
}

function syncManualLoanCheckInput(val) {
    const manualInput = document.getElementById('loanManualCheckNumber');
    const numEl = document.getElementById('loanNextCheckNumber');
    const inlineEl = document.getElementById('loanNextCheckNumberInline');
    if (manualInput) manualInput.value = val;
    if (numEl) numEl.textContent = val ? val : '--- (يرجى اختيار أو كتابة رقم الشيك)';
    if (inlineEl) inlineEl.textContent = val ? val : '---';
}

function syncLoanSelectFromManualInput(val) {
    const checkSelect = document.getElementById('loanCheckNumberSelect');
    const numEl = document.getElementById('loanNextCheckNumber');
    const inlineEl = document.getElementById('loanNextCheckNumberInline');
    if (checkSelect) {
        let matched = false;
        for (let i = 0; i < checkSelect.options.length; i++) {
            if (checkSelect.options[i].value === val.trim()) {
                checkSelect.selectedIndex = i;
                matched = true;
                break;
            }
        }
        if (!matched) checkSelect.selectedIndex = 0;
    }
    if (numEl) numEl.textContent = val ? val : '--- (يرجى اختيار أو كتابة رقم الشيك)';
    if (inlineEl) inlineEl.textContent = val ? val : '---';
}

function toggleDisbursementFields(method) {
    const cb = document.getElementById('checkbook_wrapper');
    const bank = document.getElementById('bank_wrapper');
    const checkCard = document.getElementById('loanNextCheckCardWrapper');
    if (method === 'cheque') {
        if (cb) cb.style.display = '';
        if (bank) bank.style.display = 'none';
        if (checkCard) checkCard.style.display = '';
        updateLoanCheckNumberDisplay();
    } else {
        if (cb) cb.style.display = 'none';
        if (bank) bank.style.display = '';
        if (checkCard) checkCard.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    updateLoanCheckNumberDisplay();
});
</script>
@endsection

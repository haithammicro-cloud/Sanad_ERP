@extends('layouts.app')

@section('content')
@php
    $requiresCommittee = $requiresCommitteeApproval ?? (\App\Models\BenefitType::where('code', $claim->case_type)->value('requires_committee_approval') ?? false);
@endphp
<div class="container-fluid px-4 mt-3" dir="rtl" style="max-width: 1100px;">
    
    <!-- الترويسة وأزرار التحكم والتنبيهات (مخفية تماماً عند الطباعة) -->
    <div class="d-print-none">
        <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
            <div>
                <h4 class="fw-bold text-dark mb-1">
                    <i class="fas fa-hand-holding-heart text-primary me-2"></i>تفاصيل واعتماد مطالبة ميزة تأمينية
                </h4>
                <span class="text-muted">
                    العضو: <strong class="text-primary">{{ $claim->member->name }}</strong> | 
                    الرقم القومي: <strong class="font-monospace">{{ $claim->member->national_id }}</strong> | 
                    كود الموظف: <strong>{{ $claim->member->employee_id ?? $claim->member->code ?? '---' }}</strong>
                </span>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @if($claim->status === 'paid')
                    <a href="{{ route('benefits.claims.dossier', $claim->id) }}" target="_blank" class="btn btn-sm btn-success fw-bold px-3 shadow-sm">
                        <i class="fas fa-file-invoice-dollar me-1"></i> 📑 الحزمة المالية الشاملة
                    </a>
                @endif
                @if($claim->status !== 'paid')
                    <form action="{{ route('benefits.claims.toggle_fraction_deduction', $claim->id) }}" method="POST" class="d-inline">
                        @csrf
                        @if(($fractionBreakdown['enabled'] ?? false) && ($fractionBreakdown['fraction_deducted'] ?? 0) > 0)
                            <input type="hidden" name="enable_fraction" value="0">
                            <button type="submit" class="btn btn-sm btn-success fw-bold text-white shadow-sm" title="خصم الكسور مفعّل — اضغط للإلغاء والصرف بالقروش">
                                <i class="fas fa-coins me-1"></i> خصم الكسور: مفعّل (الشيك: {{ number_format($fractionBreakdown['actual_disbursed_amount'], 2) }} ج.م)
                            </button>
                        @else
                            <input type="hidden" name="enable_fraction" value="1">
                            <button type="submit" class="btn btn-sm btn-outline-warning fw-bold text-dark shadow-sm" title="اضغط لتفعيل خصم الكسور وإصدار الشيك بقيمة صحيحة">
                                <i class="fas fa-coins me-1"></i> تفعيل خصم الكسور (شيك بدون قروش)
                            </button>
                        @endif
                    </form>
                @endif
                <button onclick="window.print();" class="btn btn-sm btn-primary fw-bold px-3 shadow-sm">
                    <i class="fas fa-print me-1"></i> 🖨️ طباعة المذكرة (A4)
                </button>
                @if(!in_array($claim->status, ['paid', 'rejected'], true) && ! $claim->isAdjustment())
                    @can('benefits.create')
                        <form action="{{ route('benefits.claims.sync_snapshot', $claim->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل تريد إعادة مزامنة وتحديث استحقاق المطالبة ورصيد القروض الحية والاشتراكات من واقع أحدث السجلات المسجلة للعضو؟');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-info fw-bold shadow-sm" title="إعادة جلب رصيد القروض والاشتراكات الحية للعضو وتحديث المطالبة دون الحاجة لحذفها">
                                <i class="fas fa-sync-alt me-1"></i> 🔄 إعادة مزامنة رصيد القروض والاشتراكات
                            </button>
                        </form>
                    @endcan
                @endif
                @if(in_array($claim->status, ['approved', 'paid'], true) && ! $claim->isAdjustment())
                    @can('benefits.create')
                        <a href="{{ route('benefits.claims.adjustments.create', $claim->id) }}" class="btn btn-sm btn-outline-warning fw-bold text-dark">
                            ⚖️ احتساب تسوية فروق (BEN-ADJ-01)
                        </a>
                    @endcan
                @endif
                <a href="{{ route('benefits.claims.index') }}" class="btn btn-sm btn-secondary fw-bold px-3">
                    ← كل المطالبات
                </a>
                <a href="{{ route('benefits.calculate') }}" class="btn btn-sm btn-outline-primary fw-bold">
                    🧮 حاسبة المزايا
                </a>
            </div>
        </div>

        <!-- مؤشر مسار العمل المتتابع الذكي (المراحل الخمس الواقعية: إنشاء المطالبة -> الاعتماد -> إصدار الشيك -> تسليم الشيك -> صرف الشيك) -->
        @php
            $claimLifecycle = $claim->disbursement_progress;
            $isDraftStage = in_array($claim->status, ['submitted', 'under_review']);
            $isApprovedOrPaid = in_array($claim->status, ['approved', 'paid']);
            $isPaid = ($claim->status === 'paid');
            $canManageCheckTracking = auth()->user()->can('checks.issue') || auth()->user()->hasRole('super_admin');
            $nextDeliveryCheck = $claimLifecycle['next_delivery_check'] ?? null;
            $nextCashingCheck = $claimLifecycle['next_cashing_check'] ?? null;
        @endphp
        <div class="card border-0 shadow-sm mb-4 bg-white overflow-hidden" style="border-radius: 12px; border: 1px solid #e2e8f0;">
            <div class="card-header bg-dark text-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small fw-bold">
                    <i class="fas fa-project-diagram text-warning me-2"></i> مسار العمل المالي المتكامل للمطالبة (المراحل الخمس المتتالية)
                </span>
                <span class="badge {{ $claimLifecycle['badge_class'] ?? 'bg-primary' }} font-monospace">
                    المرحلة الحالية: {{ $claimLifecycle['step_label'] ?? $claim->status_name }}
                </span>
            </div>
            <div class="card-body p-3 bg-light">
                <div class="row row-cols-1 row-cols-md-5 g-2 align-items-stretch text-center">

                    <!-- المرحلة 1: إنشاء المطالبة -->
                    <div class="col">
                        <div class="p-2 rounded border h-100 d-flex flex-column justify-content-between {{ $isDraftStage ? 'bg-white border-primary shadow-sm' : 'bg-white border-success' }}">
                            <div>
                                <div class="d-flex align-items-center justify-content-center mb-1">
                                    <span class="badge bg-success rounded-pill me-1">1</span>
                                    <strong class="text-dark small">إنشاء المطالبة</strong>
                                    <i class="fas fa-check-circle text-success ms-1"></i>
                                </div>
                                <p class="text-muted small mb-1" style="font-size: 0.72rem;">فحص الاستحقاق، وعاء الأجر، ومدد الخدمة</p>
                                @if($claim->created_at)
                                    <span class="badge bg-light text-secondary border mb-2" style="font-size: 0.7rem;">{{ $claim->created_at->format('Y/m/d') }}</span>
                                @endif
                            </div>
                            <a href="{{ route('benefits.claims.pdf', $claim->id) }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 fw-bold">
                                <i class="fas fa-print me-1"></i> طباعة تقرير المراجعة
                            </a>
                        </div>
                    </div>

                    <!-- المرحلة 2: الاعتماد -->
                    <div class="col">
                        <div class="p-2 rounded border h-100 d-flex flex-column justify-content-between {{ $isDraftStage ? 'bg-warning bg-opacity-10 border-warning shadow-sm' : ($isApprovedOrPaid ? 'bg-white border-success' : 'bg-white border-danger') }}">
                            <div>
                                <div class="d-flex align-items-center justify-content-center mb-1">
                                    <span class="badge {{ $isApprovedOrPaid ? 'bg-success' : ($isDraftStage ? 'bg-warning text-dark' : 'bg-danger') }} rounded-pill me-1">2</span>
                                    <strong class="text-dark small">الاعتماد</strong>
                                    @if($isApprovedOrPaid)
                                        <i class="fas fa-check-circle text-success ms-1"></i>
                                    @endif
                                </div>
                                @if($isDraftStage)
                                    <p class="text-muted small mb-2" style="font-size: 0.72rem;">تصديق لجنة الصندوق وإغلاق القروض</p>
                                @elseif($isApprovedOrPaid)
                                    <p class="text-success small mb-1" style="font-size: 0.72rem;"><i class="fas fa-user-check me-1"></i> معتمدة رسمياً</p>
                                    <span class="badge bg-success bg-opacity-25 text-success border border-success py-1 small">
                                        {{ $claim->approved_at ? \Carbon\Carbon::parse($claim->approved_at)->format('Y/m/d') : 'معتمدة' }}
                                    </span>
                                @else
                                    <span class="badge bg-danger">مرفوضة</span>
                                @endif
                            </div>
                            @if($isDraftStage)
                                @if(auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'))
                                    @if($requiresCommittee)
                                        <button type="button" class="btn btn-sm btn-success w-100 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#committeeApproveModal">
                                            <i class="fas fa-gavel me-1"></i> اعتماد اللجنة والمطالبة
                                        </button>
                                    @else
                                        <form action="{{ route('benefits.claims.approve', $claim->id) }}" method="POST" onsubmit="return confirm('تأكيد اعتماد صرف الميزة وإغلاق القروض النشطة للعضو؟');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success w-100 fw-bold shadow-sm">
                                                <i class="fas fa-check-circle me-1"></i> اعتماد المطالبة الآن
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <button class="btn btn-sm btn-secondary w-100" disabled>بانتظار اعتماد المدير</button>
                                @endif
                            @endif
                        </div>
                    </div>

                    <!-- المرحلة 3: إصدار الشيك -->
                    <div class="col">
                        <div class="p-2 rounded border h-100 d-flex flex-column justify-content-between {{ $claim->status === 'approved' ? 'bg-success bg-opacity-10 border-success shadow-sm' : ($isPaid ? 'bg-white border-success' : 'bg-white opacity-75') }}">
                            <div>
                                <div class="d-flex align-items-center justify-content-center mb-1">
                                    <span class="badge {{ $isPaid || $claim->status === 'approved' ? 'bg-success' : 'bg-secondary' }} rounded-pill me-1">3</span>
                                    <strong class="text-dark small">إصدار الشيك</strong>
                                    @if($isPaid)
                                        <i class="fas fa-check-circle text-success ms-1"></i>
                                    @endif
                                </div>
                                @if($claim->status === 'approved')
                                    <p class="text-muted small mb-2" style="font-size: 0.72rem;">المطالبة جاهزة لتحرير الشيك وإثبات القيد</p>
                                @elseif($isPaid)
                                    @if(($claimLifecycle['mode'] ?? '') === 'cheque')
                                        <p class="text-success small mb-1" style="font-size: 0.72rem;"><i class="fas fa-file-invoice me-1"></i> تم تحرير وإصدار الشيك</p>
                                        <span class="badge bg-primary py-1 small mb-2">
                                            شيك رقم {{ $claimLifecycle['check_number'] }}@if(($claimLifecycle['total_checks'] ?? 1) > 1) (+{{ $claimLifecycle['total_checks'] - 1 }})@endif
                                        </span>
                                    @else
                                        <p class="text-success small mb-2" style="font-size: 0.72rem;"><i class="fas fa-check-circle me-1"></i> {{ $claimLifecycle['label'] }}</p>
                                    @endif
                                @else
                                    <p class="text-muted small mb-2" style="font-size: 0.72rem;">يُتاح فور اعتماد المطالبة</p>
                                @endif
                            </div>
                            @if($claim->status === 'approved')
                                <button type="button" class="btn btn-sm btn-success w-100 fw-bold shadow-sm" onclick="scrollToDisbursement()">
                                    <i class="fas fa-money-check-alt me-1"></i> إصدار الشيك الآن
                                </button>
                            @elseif($isPaid)
                                <a href="{{ route('benefits.claims.dossier', $claim->id) }}" target="_blank" class="btn btn-sm btn-outline-primary w-100 fw-bold">
                                    <i class="fas fa-file-invoice-dollar me-1"></i> الحزمة الشاملة والقيود
                                </a>
                            @else
                                <button class="btn btn-sm btn-light border text-muted w-100" disabled>بانتظار الاعتماد</button>
                            @endif
                        </div>
                    </div>

                    <!-- المرحلة 4: تسليم الشيك -->
                    <div class="col">
                        <div class="p-2 rounded border h-100 d-flex flex-column justify-content-between {{ $isPaid && ($claimLifecycle['mode'] ?? '') === 'cheque' && !($claimLifecycle['is_handed_over'] ?? false) ? 'bg-warning bg-opacity-10 border-warning shadow-sm' : ($isPaid && ($claimLifecycle['is_handed_over'] ?? false) ? 'bg-white border-success' : 'bg-white opacity-75') }}">
                            <div>
                                <div class="d-flex align-items-center justify-content-center mb-1">
                                    <span class="badge {{ $isPaid && ($claimLifecycle['is_handed_over'] ?? false) ? 'bg-success' : ($isPaid && ($claimLifecycle['mode'] ?? '') === 'cheque' ? 'bg-warning text-dark' : 'bg-secondary') }} rounded-pill me-1">4</span>
                                    <strong class="text-dark small">تسليم الشيك</strong>
                                    @if($isPaid && ($claimLifecycle['is_handed_over'] ?? false))
                                        <i class="fas fa-check-circle text-success ms-1"></i>
                                    @endif
                                </div>
                                @if(! $isPaid)
                                    <p class="text-muted small mb-2" style="font-size: 0.72rem;">يُتاح فور إصدار الشيك بالخزينة</p>
                                @elseif(($claimLifecycle['mode'] ?? '') === 'direct')
                                    <p class="text-success small mb-1" style="font-size: 0.72rem;"><i class="fas fa-check-circle me-1"></i> صرف مباشر بدون شيك</p>
                                @elseif($claimLifecycle['is_handed_over'] ?? false)
                                    <p class="text-success small mb-1" style="font-size: 0.72rem;"><i class="fas fa-handshake me-1"></i> تم تسليم الشيك للمستفيد</p>
                                    @if(!empty($claimLifecycle['delivery_date']))
                                        <span class="badge bg-info bg-opacity-25 text-dark border border-info py-1 small">{{ $claimLifecycle['delivery_date'] }}</span>
                                    @endif
                                @else
                                    <p class="text-warning-emphasis fw-bold small mb-2" style="font-size: 0.72rem;">
                                        <i class="fas fa-archive me-1"></i>
                                        @if(($claimLifecycle['total_checks'] ?? 1) > 1)
                                            بالخزينة (سُلّم {{ $claimLifecycle['delivered_checks'] }} من {{ $claimLifecycle['total_checks'] }})
                                        @else
                                            بالخزينة — لم يُسلّم لمستحقه بعد
                                        @endif
                                    </p>
                                @endif
                            </div>
                            @if(! $isPaid)
                                <button class="btn btn-sm btn-light border text-muted w-100" disabled>بانتظار الإصدار</button>
                            @elseif(($claimLifecycle['mode'] ?? '') === 'cheque' && !($claimLifecycle['is_handed_over'] ?? false))
                                @if($canManageCheckTracking && $nextDeliveryCheck)
                                    <button type="button" class="btn btn-sm btn-warning text-dark w-100 fw-bold shadow-sm" onclick="openClaimCheckTrackingModal('claimCheckTrackingModal{{ $nextDeliveryCheck->id }}', 'delivery_date')">
                                        <i class="fas fa-handshake me-1"></i> تسجيل تسليم الشيك
                                    </button>
                                @else
                                    <button class="btn btn-sm btn-light border text-muted w-100" disabled>بانتظار التسليم</button>
                                @endif
                            @endif
                        </div>
                    </div>

                    <!-- المرحلة 5: صرف الشيك -->
                    <div class="col">
                        <div class="p-2 rounded border h-100 d-flex flex-column justify-content-between {{ $isPaid && ($claimLifecycle['is_cashed'] ?? false) ? 'bg-white border-success' : ($isPaid && ($claimLifecycle['is_handed_over'] ?? false) && ($claimLifecycle['mode'] ?? '') === 'cheque' ? 'bg-primary bg-opacity-10 border-primary shadow-sm' : 'bg-white opacity-75') }}">
                            <div>
                                <div class="d-flex align-items-center justify-content-center mb-1">
                                    <span class="badge {{ $isPaid && ($claimLifecycle['is_cashed'] ?? false) ? 'bg-success' : ($isPaid && ($claimLifecycle['is_handed_over'] ?? false) ? 'bg-primary' : 'bg-secondary') }} rounded-pill me-1">5</span>
                                    <strong class="text-dark small">صرف الشيك</strong>
                                    @if($isPaid && ($claimLifecycle['is_cashed'] ?? false))
                                        <i class="fas fa-check-double text-success ms-1"></i>
                                    @endif
                                </div>
                                @if(! $isPaid)
                                    <p class="text-muted small mb-2" style="font-size: 0.72rem;">تحصيل الشيك وخصمه من حساب البنك</p>
                                @elseif(($claimLifecycle['mode'] ?? '') === 'direct')
                                    <p class="text-success small mb-1" style="font-size: 0.72rem;"><i class="fas fa-check-double me-1"></i> {{ $claimLifecycle['label'] }}</p>
                                @elseif($claimLifecycle['is_cashed'] ?? false)
                                    <p class="text-success small mb-1" style="font-size: 0.72rem;"><i class="fas fa-check-double me-1"></i> تم صرف الشيك من البنك</p>
                                    @if(!empty($claimLifecycle['cashing_date']))
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success py-1 small">{{ $claimLifecycle['cashing_date'] }}</span>
                                    @endif
                                @elseif($claimLifecycle['is_handed_over'] ?? false)
                                    <p class="text-primary fw-bold small mb-2" style="font-size: 0.72rem;"><i class="fas fa-university me-1"></i> سُلّم — بانتظار الصرف البنكي</p>
                                @else
                                    <p class="text-muted small mb-2" style="font-size: 0.72rem;">يُستكمل بعد تسليم الشيك للمستفيد</p>
                                @endif
                            </div>
                            @if(! $isPaid)
                                <button class="btn btn-sm btn-light border text-muted w-100" disabled>بانتظار التسليم</button>
                            @elseif(($claimLifecycle['mode'] ?? '') === 'cheque' && !($claimLifecycle['is_cashed'] ?? false))
                                @if(($claimLifecycle['is_handed_over'] ?? false) && $canManageCheckTracking && $nextCashingCheck)
                                    <button type="button" class="btn btn-sm btn-primary w-100 fw-bold shadow-sm" onclick="openClaimCheckTrackingModal('claimCheckTrackingModal{{ $nextCashingCheck->id }}', 'cashing_date')">
                                        <i class="fas fa-university me-1"></i> تأكيد صرف الشيك
                                    </button>
                                @elseif($canManageCheckTracking && $nextCashingCheck)
                                    <button type="button" class="btn btn-sm btn-outline-secondary w-100" onclick="openClaimCheckTrackingModal('claimCheckTrackingModal{{ $nextCashingCheck->id }}', 'cashing_date')" title="يُفضّل تسجيل التسليم أولاً أو إدخال تاريخ الصرف عند وروده بكشف البنك">
                                        بانتظار التسليم
                                    </button>
                                @else
                                    <button class="btn btn-sm btn-light border text-muted w-100" disabled>بانتظار الصرف</button>
                                @endif
                            @endif
                        </div>
                    </div>

                </div>
            </div>
        </div>

        @if($claim->isAdjustment())
            <div class="alert alert-info border-info shadow-sm d-flex justify-content-between align-items-center mb-3">
                <div>
                    <i class="fas fa-balance-scale me-2"></i>
                    <strong>مطالبة تسوية فروق لائحية (BEN-ADJ-01):</strong> هذه المطالبة تمثل فرق استحقاق ناتج عن تعديل أجر أو لائحة، مرتبطة بالمطالبة الأصلية رقم 
                    <a href="{{ route('benefits.claims.show', $claim->parent_claim_id) }}" class="fw-bold text-decoration-underline">#{{ $claim->parent_claim_id }}</a>
                    @if($claim->adjustment_ref)
                        - كود التسوية: <code>{{ $claim->adjustment_ref }}</code>
                    @endif
                </div>
                <span class="badge bg-primary">مطالبة تسوية فروق</span>
            </div>
        @endif

        @if($claim->historical_entry_mode && ! $claim->isAdjustment())
            @php
                $origDisbursed = (float)($claim->original_disbursed_amount ?: $claim->calculated_amount);
                $diffAmt = (float)($claim->retroactive_difference_amount ?? 0);
                
                // الاستحقاق اللائحي الأصلي وقت الخروج (قبل التعديل)
                $baselineNet = (float)($claim->snapshot['reconciliation']['baseline_net']
                    ?? ($claim->snapshot['reconciliation']['initial_baseline_net']
                    ?? ($claim->snapshot['original_baseline_net']
                    ?? ($claim->snapshot['result']['net_benefit']
                    ?? ($claim->snapshot['result']['final_benefit'] ?? $origDisbursed)))));
                $initialVariance = round($baselineNet - $origDisbursed, 2);

                // الاستحقاق بعد القرار الرقابي الجديد (الدفعة اللاحقة)
                $newEntitlement = (float)($liveRetroDiff['new_calculated_amount'] 
                    ?? ($claim->snapshot['new_entitlement'] 
                    ?? ($claim->snapshot['retroactive_entitlement']['post_amendment_net'] ?? $baselineNet)));

                // صافي فرق الأثر الرجعي المستحق للصرف
                $isOverpaid = (($claim->snapshot['reconciliation']['status'] ?? '') === 'overpaid') || ($origDisbursed > $newEntitlement + 0.01);
                $isMatched = ! $isOverpaid && ((($claim->snapshot['reconciliation']['status'] ?? '') === 'matched') || abs($origDisbursed - $newEntitlement) < 0.01);
                $diffDue = $isOverpaid 
                    ? -round($origDisbursed - $newEntitlement, 2)
                    : (float)($liveRetroDiff['total_adjustment_difference']
                        ?? ($liveRetroDiff['difference_due']
                        ?? ($claim->snapshot['difference_amount']
                        ?? max(0, $newEntitlement - $origDisbursed))));
            @endphp
            <div class="card border-warning shadow-sm mb-3">
                <div class="card-header bg-warning bg-opacity-25 py-2 fw-bold text-dark d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-history text-warning me-2"></i> بيانات الإدخال التاريخي المركب والمطابقة المالية للصرف</span>
                    <span class="badge bg-warning text-dark">تسجيل تاريخي مركب</span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2 mb-2 text-center">
                        <div class="col-md-3">
                            <div class="p-2 bg-light rounded border">
                                <small class="text-muted d-block">المنصرف فعلياً وقت الخروج:</small>
                                <strong class="font-monospace text-primary fs-6">{{ number_format($origDisbursed, 2) }} ج.م</strong>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 bg-light rounded border">
                                <small class="text-muted d-block">الاستحقاق اللائحي الأصلي:</small>
                                <strong class="font-monospace text-dark fs-6">{{ number_format($baselineNet, 2) }} ج.م</strong>
                                @if(abs($initialVariance) > 0.01)
                                    <small class="d-block {{ $initialVariance > 0 ? 'text-warning' : 'text-danger' }}">
                                        ({{ $initialVariance > 0 ? 'عجز أولي لصالح العضو: +' : 'زيادة أولية: ' }}{{ number_format($initialVariance, 2) }})
                                    </small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 bg-light rounded border">
                                <small class="text-muted d-block">الاستحقاق بعد قرار الرقابة المالية:</small>
                                <strong class="font-monospace text-success fs-6">{{ number_format($newEntitlement, 2) }} ج.م</strong>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 rounded border {{ $diffDue > 0 ? 'bg-success bg-opacity-10 border-success' : ($isOverpaid ? 'bg-danger bg-opacity-10 border-danger' : 'bg-light') }}">
                                <small class="text-muted d-block fw-bold">حالة المطابقة والفرق:</small>
                                <strong class="font-monospace fs-6 {{ $diffDue > 0 ? 'text-success' : ($isOverpaid ? 'text-danger' : 'text-muted') }}">
                                    @if($diffDue > 0)
                                        يستحق صرف فرق: {{ number_format($diffDue, 2) }} ج.م
                                    @elseif($isOverpaid)
                                        زيادة مستردة: {{ number_format(abs($diffDue), 2) }} ج.م
                                    @else
                                        مطابق تماماً (100%)
                                    @endif
                                </strong>
                            </div>
                        </div>
                    </div>
                    @if($diffDue > 0)
                        <div class="alert alert-success py-1 px-2 mb-0 small">
                            <i class="fas fa-check-circle me-1"></i> <strong>استحقاق فروق أثر رجعي:</strong> صُرف للعضو سابقاً بمبلغ {{ number_format($origDisbursed, 2) }} ج.م، ويستحق صرف فرق بمقدار <strong>{{ number_format($diffDue, 2) }} ج.م</strong> تنفيذاً لقرار الهيئة العامة للرقابة المالية المعتمد (شاملاً تسوية فوارق الصرف المالي).
                        </div>
                    @elseif($isOverpaid)
                        <div class="alert alert-danger py-1 px-2 mb-0 small">
                            <i class="fas fa-times-circle me-1"></i> <strong>صرف بالزيادة:</strong> صُرف للعضو بالزيادة عن استحقاقه اللائحي بمقدار <strong>{{ number_format(abs($diffDue), 2) }} ج.م</strong>؛ يمثل مديونية واجبة الاسترداد لصالح الصندوق.
                        </div>
                    @else
                        <div class="alert alert-success py-1 px-2 mb-0 small">
                            <i class="fas fa-check-circle me-1"></i> <strong>مطابقة تامة:</strong> إجمالي المبالغ المنصرفة سابقاً مطابقة تماماً للاستحقاق اللائحي القانوني؛ الذمة المالية مسواة بالكامل.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success py-3 px-4 fw-bold shadow-sm mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <i class="fas fa-check-circle fa-lg me-2 text-success"></i>
                    <span>{{ session('success') }}</span>
                </div>
                @if($claim->status === 'paid')
                    <a href="{{ route('benefits.claims.dossier', $claim->id) }}" target="_blank" class="btn btn-sm btn-primary fw-bold shadow-sm">
                        <i class="fas fa-file-invoice-dollar me-1"></i> 📑 طباعة الحزمة المالية الشاملة الآن
                    </a>
                @endif
            </div>
        @endif
        @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div> @endif
        @if($errors->any()) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ $errors->first() }}</div> @endif

        @php
            $enforceMinResources = (bool) fund_rule('enforce_min_annual_resources', true);
            $waiverUntil = fund_rule('min_resources_enforcement_until');
            $isWaiverActive = (! $enforceMinResources) && $waiverUntil && \Carbon\Carbon::parse($waiverUntil)->endOfDay()->isFuture();
        @endphp

        @if($isWaiverActive && $claim->status === 'submitted')
            <div class="alert alert-warning border-warning shadow-sm mb-3">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>تنبيه إداري:</strong> فحص المادة 5 معطَّل مؤقتاً حتى تاريخ {{ $waiverUntil }}.
            </div>
        @endif

        @if(!empty($claim->snapshot['resources_check']['skipped']))
            <div class="alert alert-info border-info shadow-sm mb-3">
                <i class="fas fa-info-circle me-2"></i>
                تم اعتماد هذه المطالبة دون فحص شرط الحد الأدنى للموارد السنوية (المادة 5) بموجب استثناء معتمد.
            </div>
        @endif

        @if(!empty($claim->snapshot['settlement_date_warning']))
            <div class="alert alert-warning border-warning shadow-sm mb-3">
                <i class="fas fa-exclamation-triangle me-2"></i>
                {{ $claim->snapshot['settlement_date_warning'] }}
            </div>
        @endif

        @if(!empty($claim->snapshot['committee']))
            <div class="alert alert-secondary border shadow-sm mb-3">
                <div class="fw-bold mb-1">
                    <i class="fas fa-users-cog me-1"></i> قرار اللجنة / مجلس الإدارة:
                    <span class="badge {{ ($claim->snapshot['committee']['decision'] ?? '') === 'approved' ? 'bg-success' : 'bg-danger' }}">
                        {{ ($claim->snapshot['committee']['decision'] ?? '') === 'approved' ? 'موافقة' : 'رفض' }}
                    </span>
                </div>
                <div>
                    <strong>رقم القرار / المحضر:</strong> <code>{{ $claim->snapshot['committee']['reference'] ?? '---' }}</code> |
                    <strong>تاريخ القرار:</strong> <code>{{ $claim->snapshot['committee']['date'] ?? '---' }}</code>
                    @if(!empty($claim->snapshot['committee']['notes']))
                        <div class="mt-1 small"><strong>الملاحظات:</strong> {{ $claim->snapshot['committee']['notes'] }}</div>
                    @endif
                </div>
            </div>
        @elseif($requiresCommittee && in_array($claim->status, ['submitted', 'under_review']))
            <div class="alert alert-warning border border-warning shadow-sm mb-3">
                <div class="fw-bold mb-1">
                    <i class="fas fa-gavel me-1"></i> اشتراط لائحي: يتطلب اعتماد هذه المطالبة قراراً وتصديقاً رسمياً من اللجنة المختصة / مجلس الإدارة
                </div>
                <div class="small text-muted">
                    نوع الميزة الحالي ({{ $claim->case_type_name ?? $claim->case_type }}) مشروط بلائحة الصندوق بتسجيل رقم وتاريخ محضر اللجنة وتوصيتها بالصرف لإتمام الاعتماد.
                </div>
            </div>
        @endif
    </div>

    <!-- 1. بطاقة بيانات المطالبة والاعتماد الإداري -->
    <div class="card shadow-sm border-0 mb-4 bg-white d-print-none">
        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-file-invoice-dollar me-2"></i>بيانات المطالبة المالية رقم #{{ $claim->id }}</span>
            <span class="badge {{ $claim->status === 'paid' ? $claim->status_badge_class : ($claim->status == 'approved' ? 'bg-success' : ($claim->status == 'rejected' ? 'bg-danger' : 'bg-warning text-dark')) }} fs-6">
                {{ $claim->status_name }}
            </span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">سبب الاستحقاق وحالة الخروج:</small>
                    <span class="fs-6 fw-bold text-dark">{{ $claim->reason ?? $claim->case_type_name }}</span>
                </div>
                <div class="col-md-6 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">تاريخ انتهاء الخدمة / التسوية:</small>
                    <span class="font-monospace fw-bold text-dark">{{ $claim->settlement_date ? $claim->settlement_date->format('Y-m-d') : '---' }}</span>
                </div>
                <div class="col-md-4 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">إجمالي الميزة المحسوبة:</small>
                    <span class="fs-6 fw-bold text-primary">{{ number_format($claim->calculated_amount, 2) }} ج.م</span>
                </div>
                <div class="col-md-4 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">تاريخ التقديم:</small>
                    <span class="font-monospace fw-bold text-dark">{{ $claim->created_at ? $claim->created_at->format('Y-m-d') : '---' }}</span>
                </div>
                <div class="col-md-4 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">الاعتماد:</small>
                    <span class="fw-bold {{ $claim->approved_at ? 'text-success' : 'text-muted' }}">
                        {{ $claim->approved_at ? 'معتمد بواسطة ' . ($claim->approver->name ?? 'المسؤول') . ' في ' . $claim->approved_at->format('Y-m-d') : 'بانتظار الاعتماد' }}
                    </span>
                </div>

                <!-- تفقيط المبلغ المستحق كتابةً بالعربية -->
                @php
                    $isTopFracActive = ($fractionBreakdown['enabled'] ?? false) && ($fractionBreakdown['fraction_deducted'] ?? 0) > 0;
                    $topDisbursedAmount = $isTopFracActive ? $fractionBreakdown['actual_disbursed_amount'] : $claim->calculated_amount;
                @endphp
                <div class="col-12">
                    <div class="p-2 px-3 rounded border border-success bg-success bg-opacity-10 d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-coins text-success me-2"></i>
                            <span class="fw-bold text-dark">
                                @if($isTopFracActive)
                                    صافي قيمة الشيك المنصرف كتابةً وتفقيطاً (بدون كسور):
                                @else
                                    المبلغ المستحق كتابةً وتفقيطاً:
                                @endif
                            </span>
                            <span class="fw-bold text-success fs-6 me-1">{{ \App\Services\TafqeetService::inWords($topDisbursedAmount) }}</span>
                            @if($isTopFracActive)
                                <small class="text-muted d-block mt-1">
                                    (تم جبر الشيك لأقرب جنيه صحيح وترحيل الكسور <strong>{{ number_format($fractionBreakdown['fraction_deducted'], 2) }} ج.م</strong> لحساب إيرادات أخرى 4201)
                                </small>
                            @endif
                        </div>
                        <div class="text-end">
                            <span class="badge bg-success font-monospace fs-6">{{ number_format($topDisbursedAmount, 2) }} ج.م</span>
                            @if($isTopFracActive)
                                <span class="d-block small text-muted font-monospace mt-1">أصل المستحق: {{ number_format($claim->calculated_amount, 2) }} ج.م</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if($claim->review_notes)
                <div class="col-12 pt-2">
                    <small class="text-muted d-block fw-bold">ملاحظات وقرار المراجعة:</small>
                    <div class="p-2 bg-light border rounded text-dark fw-semibold">{{ $claim->review_notes }}</div>
                </div>
                @endif
            </div>

            <!-- أزرار الإجراء والتحكم بالمطالبة -->
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top flex-wrap">
                @if(in_array($claim->status, ['submitted', 'under_review']))
                    @if(auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'))
                        @if($requiresCommittee)
                            <button type="button" class="btn btn-success fw-bold px-4" data-bs-toggle="modal" data-bs-target="#committeeApproveModal">
                                <i class="fas fa-gavel me-1"></i> اعتماد قرار اللجنة والمطالبة
                            </button>
                        @else
                            <form action="{{ route('benefits.claims.approve', $claim->id) }}" method="POST" onsubmit="return confirm('تأكيد اعتماد صرف الميزة وإغلاق القروض النشطة للعضو؟');">
                                @csrf
                                <button type="submit" class="btn btn-success fw-bold px-4">
                                    <i class="fas fa-check-circle"></i> اعتماد المطالبة رسمياً
                                </button>
                            </form>
                        @endif
                    @else
                        <button type="button" class="btn btn-secondary fw-bold px-4" disabled title="لا تملك صلاحية اعتماد المزايا">
                            <i class="fas fa-lock me-1"></i> الاعتماد غير متاح (صلاحية مفقودة)
                        </button>
                    @endif

                    <button type="button" class="btn btn-outline-danger fw-bold px-3" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="fas fa-times-circle"></i> رفض المطالبة
                    </button>
                @endif

                @if((in_array($claim->status, ['submitted', 'under_review', 'rejected']) && auth()->user()->can('benefits.create')) || auth()->user()->hasRole('super_admin'))
                <form action="{{ route('benefits.claims.destroy', $claim->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه المطالبة نهائياً؟ {{ $claim->status === 'paid' ? 'تحذير تدقيق: المطالبة منصرفة بالفعل. حذفها سيقوم بإلغاء الشيكات وسندات الصرف والقيود المحاسبية المرتبطة بها لإعادة الاختبار والتسوية.' : '' }}');">
                    @csrf
                    @method('DELETE')
                    @if(auth()->user()->hasRole('super_admin') && !in_array($claim->status, ['submitted', 'under_review', 'rejected']))
                        <input type="hidden" name="force" value="1">
                    @endif
                    <button type="submit" class="btn btn-danger fw-bold px-3 shadow-sm" title="حذف المطالبة">
                        <i class="fas fa-trash-alt me-1"></i> حذف المطالبة {{ auth()->user()->hasRole('super_admin') && !in_array($claim->status, ['submitted', 'under_review', 'rejected']) ? '(صلاحية مدير النظام)' : '' }}
                    </button>
                </form>
                @endif

                @if($requiresCommittee)
                <!-- نافذة تصديق قرار اللجنة / مجلس الإدارة -->
                <div class="modal fade text-start" id="committeeApproveModal" tabindex="-1" aria-labelledby="committeeApproveModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content shadow">
                            <div class="modal-header bg-success text-white">
                                <h5 class="modal-title" id="committeeApproveModalLabel">
                                    <i class="fas fa-gavel me-2"></i>تصديق قرار اللجنة / مجلس الإدارة واعتماد المطالبة
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                            </div>
                            <form action="{{ route('benefits.claims.approve', $claim->id) }}" method="POST">
                                @csrf
                                <div class="modal-body p-4">
                                    <div class="alert alert-warning border border-warning d-flex align-items-center mb-4">
                                        <i class="fas fa-shield-alt fa-2x text-warning me-3"></i>
                                        <div>
                                            <strong>اشتراط لائحي لحالة «{{ $claim->case_type_name ?? $claim->case_type }}»:</strong>
                                            <p class="mb-0 small text-muted">تتطلب اللائحة موافقة وتصديق اللجنة المختصة أو مجلس إدارة الصندوق وإثبات رقم وتاريخ المحضر في ملف المطالبة وسجل التدقيق الرقابي.</p>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label fw-bold">قرار اللجنة: <span class="text-danger">*</span></label>
                                            <div class="d-flex gap-4 p-2 border rounded bg-light">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="committee_decision" id="commDecisionApproved" value="approved" {{ old('committee_decision', 'approved') === 'approved' ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-bold text-success" for="commDecisionApproved">
                                                        <i class="fas fa-check-circle me-1"></i> موافقة اللجنة على صرف الميزة
                                                    </label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="committee_decision" id="commDecisionRejected" value="rejected" {{ old('committee_decision') === 'rejected' ? 'checked' : '' }}>
                                                    <label class="form-check-label fw-bold text-danger" for="commDecisionRejected">
                                                        <i class="fas fa-times-circle me-1"></i> رفض اللجنة (لن يتم الاعتماد)
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">رقم محضر / قرار اللجنة: <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white"><i class="fas fa-hashtag text-muted"></i></span>
                                                <input type="text" name="committee_reference" class="form-control" placeholder="مثال: محضر رقم 12 لسنة 2026 أو ق-15/2026" value="{{ old('committee_reference', $claim->snapshot['committee']['reference'] ?? '') }}" required maxlength="100">
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">تاريخ صدور القرار / انعقاد اللجنة: <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white"><i class="fas fa-calendar-alt text-muted"></i></span>
                                                <input type="date" name="committee_date" class="form-control" value="{{ old('committee_date', $claim->snapshot['committee']['date'] ?? date('Y-m-d')) }}" required>
                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <label class="form-label fw-bold">ملاحظات وتوصيات اللجنة (اختياري):</label>
                                            <textarea name="committee_notes" class="form-control" rows="3" placeholder="أدخل أي ملاحظات أو حيثيات صادرة عن اللجنة بخصوص هذه المطالبة...">{{ old('committee_notes', $claim->snapshot['committee']['notes'] ?? '') }}</textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                    <button type="submit" class="btn btn-success fw-bold px-4">
                                        <i class="fas fa-check-double me-1"></i> حفظ قرار اللجنة واعتماد المطالبة
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endif

                <!-- نافذة الرفض -->
                <div class="modal fade text-start" id="rejectModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">رفض مطالبة الميزة التأمينية</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form action="{{ route('benefits.claims.reject', $claim->id) }}" method="POST">
                                @csrf
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">سبب رفض المطالبة: *</label>
                                        <textarea name="review_notes" class="form-control" rows="3" placeholder="اكتب سبب الرفض بالتفصيل..." required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                    <button type="submit" class="btn btn-danger fw-bold">تأكيد الرفض</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. مذكرة اعتماد صرف الميزة التأمينية (العرض الشامل والتفكيك اللائحي الكامل - مطابق لحاسبة المزايا) -->
    @php
        $member = $claim->member;
        $isAdjustmentClaim = $claim->isAdjustment();
        $parentClaim = $isAdjustmentClaim ? $claim->parentClaim : null;

        // تاريخ الخروج الفعلي للعضو (مجمد دائماً لتاريخ خروج العضو الأصلي لمنع احتساب شهور إضافية)
        $exitDateCarbon = $isAdjustmentClaim && $parentClaim
            ? ($parentClaim->exit_date ?? $parentClaim->settlement_date)
            : ($claim->exit_date ?? $claim->settlement_date ?? ($member->retirement_date ?? now()));
        $exitDateCarbon = \Carbon\Carbon::parse($exitDateCarbon);
        $exitDate = $exitDateCarbon->format('Y-m-d');

        // تاريخ تسوية / صرف المطالبة (أو صرف الفروق)
        $settlementDateCarbon = $claim->settlement_date ? \Carbon\Carbon::parse($claim->settlement_date) : $exitDateCarbon;
        $settlementDate = $settlementDateCarbon->format('Y-m-d');

        $res = $result ?? ($claim->snapshot['result'] ?? ($claim->calculation_snapshot['result'] ?? []));
        $data = $data ?? ($claim->snapshot['data'] ?? ($claim->calculation_snapshot['data'] ?? []));
        $breakdown = $res['detailed_breakdown'] ?? [];
        $reason = ($isAdjustmentClaim && $parentClaim) 
            ? ($parentClaim->reason ?? ($res['case_title'] ?? $parentClaim->case_type_name))
            : ($claim->reason ?? ($res['case_title'] ?? $claim->case_type_name));

        $joinDate = $member->join_date;
        $hiringDate = $member->hiring_date;

        // حساب مدة الاشتراك الفعلي حتى تاريخ الخروج الفعلي فقط
        $actualDiff = $joinDate ? $joinDate->diff($exitDateCarbon) : null;
        $actualYears = $actualDiff ? $actualDiff->y : 0;
        $actualMonths = $actualDiff ? $actualDiff->m : 0;
        $actualDays = $actualDiff ? $actualDiff->d : 0;
        $totalActualMonths = $breakdown['actual_months'] ?? ($data['actual_months'] ?? (($actualYears * 12) + $actualMonths + ($actualDays > 0 ? 1 : 0)));

        $isFounder = (bool) ($member->is_founder ?? false);
        $prevYears = 0; $prevMonths = 0; $prevDays = 0; $totalPrevMonths = 0;
        if ($isFounder && $hiringDate) {
            $fundStartRaw = fund_rule('fund_start_date', '1994-06-01');
            $fundStart = $fundStartRaw ? \Carbon\Carbon::parse($fundStartRaw) : \Carbon\Carbon::parse('1994-06-01');
            $maxYears = (float) (fund_rule('past_service_max_years') ?: 20);
            $capStartRaw = fund_rule('past_service_cutoff_date');
            $capStart = $capStartRaw ? \Carbon\Carbon::parse($capStartRaw) : $fundStart->copy()->subYears((int) $maxYears);

            $prevStart = $hiringDate->lessThan($capStart) ? $capStart : $hiringDate;
            if ($prevStart->lessThan($fundStart)) {
                // مدة الخدمة السابقة تنتهي في اليوم السابق لبدء الصندوق (31 مايو 1994)
                $prevEnd = $fundStart->copy()->subDay();
                $prevDiff = $prevStart->diff($prevEnd);
                $prevYears = $prevDiff->y;
                $prevMonths = $prevDiff->m;
                $prevDays = $prevDiff->d;
                $calculatedPrevMonths = ($prevYears * 12) + $prevMonths + ($prevDays > 0 ? 1 : 0);
                $totalPrevMonths = $breakdown['previous_months'] ?? ($data['previous_months'] ?? $calculatedPrevMonths);
            }
        }
    @endphp

    <div class="card border-0 shadow-sm print-area mb-4 bg-white">
        <div class="card-body p-4 p-md-5">
            <!-- ترويسة المذكرة الرسمية -->
            <div class="text-center mb-3 memo-header">
                <h4 class="fw-bold mb-1">مذكرة اعتماد صرف الميزة التأمينية</h4>
                <p class="text-muted small mb-2">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)</p>
                <div class="d-inline-flex align-items-center gap-2 bg-light border px-3 py-1 rounded-pill shadow-xs">
                    <i class="fas fa-balance-scale text-primary"></i>
                    <span class="fw-bold text-dark small">السند اللائحي المنطبق:</span>
                    <span class="badge bg-primary fs-6">{{ $res['study_name'] ?? 'لائحة 2026' }}</span>
                    @php
                        $studyBasis = $claim->snapshot['study_basis'] ?? ($claim->snapshot['salary_resolution']['study_basis'] ?? null);
                        $studyNumber = $claim->snapshot['salary_resolution']['study_number'] ?? ($claim->actuarialStudy?->study_number ?? ($res['study_number'] ?? null));
                    @endphp
                    @if($studyBasis === 'last_effective')
                        <span class="badge bg-warning text-dark">آخر دراسة معتمدة</span>
                    @elseif($studyBasis === 'exact')
                        <span class="badge bg-success">تغطية مطابقة</span>
                    @endif
                    @if($studyNumber)
                        <span class="badge bg-info text-dark">دراسة رقم ({{ $studyNumber }})</span>
                    @endif
                    @if(!empty($res['study_period']))
                        <span class="text-muted small">({{ $res['study_period'] }})</span>
                    @endif
                </div>
            </div>

            <!-- جدول بيانات العضو والتواريخ الخدمية والاستحقاق (يشمل تاريخ التعيين وتاريخ الاشتراك) -->
            <div class="table-responsive mb-3">
                <table class="table table-bordered table-sm mb-0 align-middle member-info-table">
                    <tbody>
                        <tr>
                            <td class="bg-light fw-bold text-dark" style="width: 17%;">اسم العضو:</td>
                            <td style="width: 33%;">
                                <span class="text-primary fw-bold fs-6">{{ $member->name }}</span>
                                <span class="text-muted small">(كود: {{ $member->employee_id ?? $member->code ?? '---' }} | القومي: {{ $member->national_id }})</span>
                            </td>
                            <td class="bg-light fw-bold text-dark" style="width: 17%;">
                                @if($isAdjustmentClaim)
                                    تاريخ خروج العضو:
                                @else
                                    تاريخ الخروج / التسوية:
                                @endif
                            </td>
                            <td style="width: 33%;" class="font-monospace fw-bold text-dark">
                                {{ $exitDateCarbon->format('Y/m/d') }}
                                @if($isAdjustmentClaim)
                                    <div class="small text-muted fw-normal mt-1">
                                        <i class="fas fa-calendar-check text-success me-1"></i> تاريخ تسوية وصرف الفروق: <strong class="text-dark">{{ $settlementDateCarbon->format('Y/m/d') }}</strong>
                                    </div>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="bg-light fw-bold text-dark">تاريخ الميلاد:</td>
                            <td class="font-monospace fw-bold text-dark">
                                <i class="fas fa-birthday-cake text-danger me-1"></i>
                                {{ $member->birth_date ? $member->birth_date->format('Y/m/d') : 'غير مسجل' }}
                            </td>
                            <td class="bg-light fw-bold text-dark">تاريخ التقاعد (السن القانوني):</td>
                            <td class="font-monospace fw-bold text-danger">
                                <i class="fas fa-calendar-alt text-danger me-1"></i>
                                {{ ($member->legal_retirement_date ?? $member->retirement_date) ? ($member->legal_retirement_date ?? $member->retirement_date)->format('Y/m/d') : 'غير محدد' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="bg-light fw-bold text-dark">تاريخ التعيين بالجهة:</td>
                            <td class="font-monospace fw-bold text-dark">
                                <i class="fas fa-briefcase text-secondary me-1"></i>
                                {{ $member->hiring_date ? $member->hiring_date->format('Y/m/d') : 'غير مسجل' }}
                            </td>
                            <td class="bg-light fw-bold text-dark">تاريخ الاشتراك بالصندوق:</td>
                            <td class="font-monospace fw-bold text-primary">
                                <i class="fas fa-id-card-alt text-primary me-1"></i>
                                {{ $member->join_date ? $member->join_date->format('Y/m/d') : 'غير مسجل' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="bg-light fw-bold text-dark">سن الخروج / الاحتساب:</td>
                            <td class="font-monospace fw-bold text-dark">{{ $data['exit_age'] ?? ($member->birth_date ? (int)$member->birth_date->diffInYears($exitDateCarbon) : 0) }} سنة</td>
                            <td class="bg-light fw-bold text-dark">سبب الاستحقاق:</td>
                            <td>
                                <span class="badge bg-secondary fw-bold fs-6">{{ $reason }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="bg-light fw-bold text-dark">مدة الخدمة السابقة (قبل 1994):</td>
                            <td>
                                @if(!empty($res['detailed_breakdown']['previous_duration_text']))
                                    <strong class="font-monospace text-dark">{{ $res['detailed_breakdown']['previous_duration_text'] }}</strong>
                                @elseif(!empty($res['previous_years']) && $res['previous_years'] > 0)
                                    <strong class="font-monospace text-dark">{{ number_format($res['previous_years'], 2) }} سنة</strong>
                                @elseif($member->is_founder)
                                    <span class="text-muted small">لا توجد مدة سابقة قبل 1994 (تاريخ التعيين لا يسبق التأسيس)</span>
                                @else
                                    <span class="text-muted small">لا تنطبق (غير مؤسس - المادة 10)</span>
                                @endif
                            </td>
                            <td class="bg-light fw-bold text-dark">سنوات الاشتراك الفعلي:</td>
                            <td>
                                <strong class="text-primary font-monospace">{{ number_format($data['actual_years'] ?? ($actualYears + round($actualMonths/12, 2)), 2) }} سنة</strong>
                                <span class="text-muted small">({{ $totalActualMonths }} شهر)</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="bg-light fw-bold text-dark">أجر الاحتساب المعتمد:</td>
                            <td>
                                <strong class="text-dark font-monospace fs-6">{{ number_format($data['basic_salary'] ?? ($claim->salary_used ?? ($parentClaim->salary_used ?? ($member->basic_salary ?? 0))), 2) }} ج.م</strong>
                                @php
                                    $salaryTitle = $data['salary_details']['title'] ?? ($res['salary_details']['title'] ?? ($claim->snapshot['pensionable_wage']['breakdown']['salary_details']['title'] ?? null));
                                    $decisionNum = $data['salary_details']['decision_number'] ?? ($res['salary_details']['decision_number'] ?? ($claim->snapshot['pensionable_wage']['breakdown']['salary_details']['decision_number'] ?? null));
                                    $apprDate = $data['salary_details']['approval_date'] ?? ($res['salary_details']['approval_date'] ?? ($claim->snapshot['pensionable_wage']['breakdown']['salary_details']['approval_date'] ?? null));
                                @endphp
                                @if(!empty($salaryTitle))
                                    <small class="text-primary fw-bold d-block">
                                        <i class="fas fa-tag me-1"></i> {{ $salaryTitle }}
                                        @if(!empty($decisionNum)) - قرار {{ $decisionNum }} @endif
                                        @if(!empty($apprDate)) (اعتماد: {{ $apprDate }}) @endif
                                    </small>
                                @elseif(!empty($res['salary_source']))
                                    <small class="text-muted d-block"><i class="fas fa-info-circle text-info"></i> {{ $res['salary_source'] }}</small>
                                @elseif($isAdjustmentClaim && $parentClaim && abs((float) ($data['basic_salary'] ?? 0) - (float) ($parentClaim->salary_used ?? 0)) < 0.01)
                                    <small class="text-muted d-block"><i class="fas fa-lock text-warning"></i> نفس أجر الاحتساب المعتمد لأصل الميزة التأمينية</small>
                                @endif
                            </td>
                            <td class="bg-light fw-bold text-dark">السند اللائحي المنطبق:</td>
                            <td>
                                <span class="badge bg-primary fs-6">{{ $res['study_name'] ?? 'لائحة 2026' }}</span>
                                @if(!empty($res['study_period']))
                                    <span class="text-muted small">({{ $res['study_period'] }})</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="bg-light fw-bold text-dark">الميزة الأساسية المحسوبة:</td>
                            <td colspan="3" class="font-monospace fw-bold text-danger fs-6">{{ number_format($res['base_benefit'] ?? $claim->calculated_amount, 2) }} ج.م</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- تنبيه الخروج الجماعي وعتبة الـ 20% إن وجد -->
            @if(!empty($res['mass_exit_evaluation']['requires_authority_approval']))
                <div class="alert alert-danger shadow-xs border-2 fw-bold py-2 px-3 mb-2 small">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fs-4 me-2 text-danger"></i>
                        <div>
                            <strong>توقف الصرف لحين موافقة الهيئة العامة للرقابة المالية:</strong>
                            <span>{{ $res['mass_exit_evaluation']['warning_message'] }}</span>
                        </div>
                    </div>
                </div>
            @endif

            <!-- جدول تفصيل وتفكيك معادلة الميزة التأمينية (المادة 10 من اللائحة) -->
            <div class="card border-primary-subtle shadow-xs mb-3">
                <div class="card-header bg-primary text-white fw-bold py-2 px-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-calculator me-1"></i> تفصيل وتفكيك معادلة الميزة التأمينية (المادة 10 من اللائحة)</span>
                    <span class="badge bg-light text-primary">{{ $res['study_name'] ?? 'لائحة 2026' }}</span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-sm text-center align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 30%;">بند الخدمة والاشتراك</th>
                                <th style="width: 25%;">المدة المحتسبة</th>
                                <th style="width: 15%;">معامل اللائحة</th>
                                <th style="width: 15%;">أجر الحساب</th>
                                <th style="width: 15%;">القيمة الناتجة (ج.م)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- 1. مدة الخدمة السابقة للمؤسسين قبل 1994/6/1 -->
                            <tr class="{{ !empty($res['past_service_benefit']) && $res['past_service_benefit'] > 0 ? '' : 'table-light text-muted' }}">
                                <td class="text-start ps-3 fw-bold">
                                    مدة الخدمة السابقة (قبل 1994/06/01)
                                    <small class="text-muted d-block fw-normal">خاصة بالأعضاء المؤسسين (المادة 10)</small>
                                </td>
                                <td>
                                    @if(!empty($res['detailed_breakdown']['previous_duration_text']))
                                        <strong class="font-monospace">{{ $res['detailed_breakdown']['previous_duration_text'] }}</strong>
                                    @elseif(!empty($res['previous_years']) && $res['previous_years'] > 0)
                                        <strong class="font-monospace">{{ number_format($res['previous_years'], 2) }} سنة</strong>
                                    @else
                                        <span class="text-muted small">لا تنطبق</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-secondary">{{ $res['previous_service_factor'] ?? 0.20 }} شهر/سنة</span></td>
                                <td class="font-monospace">{{ number_format($data['basic_salary'] ?? ($member->basic_salary ?? 0), 2) }}</td>
                                <td class="fw-bold font-monospace text-dark">
                                    {{ number_format($res['past_service_benefit'] ?? 0, 2) }} ج.م
                                </td>
                            </tr>

                            <!-- 2. مدة الاشتراك الفعلي بالصندوق -->
                            <tr class="table-primary bg-opacity-10">
                                <td class="text-start ps-3 fw-bold text-primary">
                                    مدة الاشتراك الفعلي بالصندوق
                                    <small class="text-muted d-block fw-normal">من تاريخ الاشتراك حتى تاريخ التسوية مع جبر كسر الشهر</small>
                                </td>
                                <td>
                                    @if(!empty($res['detailed_breakdown']['actual_duration_text']))
                                        <strong class="text-primary font-monospace">{{ $res['detailed_breakdown']['actual_duration_text'] }}</strong>
                                    @else
                                        <strong class="text-primary font-monospace">{{ number_format($data['actual_years'] ?? 0, 2) }} سنة ({{ $totalActualMonths }} شهر)</strong>
                                    @endif
                                </td>
                                <td><span class="badge bg-primary">{{ $res['actual_service_factor'] ?? 1.50 }} شهر/سنة</span></td>
                                <td class="font-monospace">{{ number_format($data['basic_salary'] ?? ($member->basic_salary ?? 0), 2) }}</td>
                                <td class="fw-bold font-monospace text-primary">
                                    {{ number_format($res['actual_service_benefit'] ?? ($res['base_benefit'] ?? $claim->calculated_amount), 2) }} ج.م
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="table-light fw-bold border-top border-2">
                            <tr>
                                <td colspan="4" class="text-end pe-3 small">
                                    إجمالي الميزة الأساسية = الخدمة السابقة ({{ number_format($res['past_service_benefit'] ?? 0, 2) }}) + الاشتراك الفعلي ({{ number_format($res['actual_service_benefit'] ?? ($res['base_benefit'] ?? $claim->calculated_amount), 2) }}):
                                </td>
                                <td class="text-danger font-monospace fs-6">
                                    {{ number_format($res['base_benefit'] ?? $claim->calculated_amount, 2) }} ج.م
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- بيان شفافية المدد التأمينية وتدرج الخدمة -->
            <div class="card border border-primary border-opacity-25 shadow-none bg-light mb-3">
                <div class="card-header bg-primary bg-opacity-10 py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-primary">
                        <i class="fas fa-history me-1"></i> بيان شفافية المدد التأمينية وتدرج الخدمة
                    </span>
                    <span class="badge {{ $isFounder ? 'bg-primary' : 'bg-secondary' }}">
                        {{ $isFounder ? 'عضو مؤسس (مستحق للمدة السابقة قبل 1994)' : 'عضو منضم بعد التأسيس' }}
                    </span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="p-2 bg-white rounded border">
                                <small class="text-muted d-block fw-bold">تاريخ التعيين بالهيئة:</small>
                                <span class="font-monospace fw-bold text-dark">{{ $hiringDate ? $hiringDate->format('Y-m-d') : 'غير مسجل' }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 bg-white rounded border">
                                <small class="text-muted d-block fw-bold">تاريخ الاشتراك بالصندوق:</small>
                                <span class="font-monospace fw-bold text-dark">{{ $joinDate ? $joinDate->format('Y-m-d') : 'غير مسجل' }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 bg-white rounded border">
                                <small class="text-muted d-block fw-bold">تاريخ التقاعد (السن القانوني):</small>
                                <span class="font-monospace fw-bold text-danger">{{ ($member->legal_retirement_date ?? $member->retirement_date) ? ($member->legal_retirement_date ?? $member->retirement_date)->format('Y-m-d') : 'غير محدد' }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 bg-white rounded border">
                                <small class="text-muted d-block fw-bold">{{ $isAdjustmentClaim ? 'تاريخ الخروج الفعلي:' : 'تاريخ إنهاء الخدمة / التسوية:' }}</small>
                                <span class="font-monospace fw-bold text-dark">{{ $exitDateCarbon->format('Y-m-d') }}</span>
                                @if($isAdjustmentClaim)
                                    <small class="text-muted d-block" style="font-size: 7.5pt;">(صرف الفروق: {{ $settlementDateCarbon->format('Y-m-d') }})</small>
                                @endif
                            </div>
                        </div>

                        <!-- المدة السابقة للمؤسسين قبل 1/6/1994 (مع ضبط الشارة الصفراء الدقيقة وحساب جبر كسر الشهر) -->
                        <div class="col-md-6">
                            <div class="p-2 bg-white rounded border h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small"><i class="fas fa-hourglass-start text-warning me-1"></i> المدة السابقة قبل 1994/6/1:</span>
                                    @if($isFounder && $totalPrevMonths > 0)
                                        <span class="badge bg-warning text-dark">{{ $totalPrevMonths }} شهر</span>
                                    @else
                                        <span class="badge bg-light text-muted border">لا تنطبق</span>
                                    @endif
                                </div>
                                @if($isFounder && $totalPrevMonths > 0)
                                    <div class="text-dark small fw-bold">
                                        {{ $breakdown['previous_duration_text'] ?? "{$prevYears} سنة و {$prevMonths} شهر و {$prevDays} يوم" }}
                                    </div>
                                    <div class="text-muted small mt-1">
                                        القيمة المحسوبة: <strong class="text-primary">{{ number_format($breakdown['previous_amount'] ?? ($res['past_service_benefit'] ?? 0), 2) }} ج.م</strong>
                                        (بحد أقصى 20 سنة من 1974/6/1)
                                    </div>
                                @else
                                    <div class="text-muted small">غير مستحقة (تقتصر على الأعضاء المؤسسين المعينين قبل 1994/6/1).</div>
                                @endif
                            </div>
                        </div>

                        <!-- المدة الفعلية بالصندوق -->
                        <div class="col-md-6">
                            <div class="p-2 bg-white rounded border h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small"><i class="fas fa-calendar-check text-success me-1"></i> مدة الاشتراك الفعلية بالصندوق:</span>
                                    <span class="badge bg-success">{{ $totalActualMonths }} شهر</span>
                                </div>
                                <div class="text-dark small fw-bold">
                                    {{ $breakdown['actual_duration_text'] ?? "{$actualYears} سنة و {$actualMonths} شهر و {$actualDays} يوم" }}
                                </div>
                                <div class="text-muted small mt-1">
                                    القيمة المحسوبة: <strong class="text-success">{{ number_format($breakdown['actual_amount'] ?? ($res['actual_service_benefit'] ?? 0), 2) }} ج.م</strong>
                                </div>
                                @if(!empty($data['excluded_service_months']) && $data['excluded_service_months'] > 0)
                                    <div class="small text-danger mt-1">
                                        <i class="fas fa-minus-circle me-1"></i> مسقط {{ $data['excluded_service_months'] }} شهر من إجمالي المدة ({{ $data['total_subscription_months'] ?? (($data['actual_months'] ?? 0) + $data['excluded_service_months']) }} شهر)
                                        @if(!empty($data['service_exclusion_reason']))
                                            <span class="d-block text-muted">[{{ $data['service_exclusion_reason'] }}]</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- تفصيل واشتقاق الحساب والمقارنة اللائحية الصريحة -->
            @include('benefits.partials.calculation_comparison', [
                'calculationDetails' => $res['calculation_details'] ?? null,
                'res' => $res,
                'data' => $data
            ])

            <!-- القاعدة المطبقة والمستحقات والاستقطاعات -->
            <div class="card border-info-subtle bg-light mb-3">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1 pb-1 border-bottom border-secondary-subtle">
                        <span class="fw-bold text-dark">
                            <i class="fas fa-balance-scale text-primary me-1"></i> {{ $res['case_title'] ?? 'القاعدة المطبقة والنتيجة:' }}
                        </span>
                        <span class="text-muted small"><strong>سند الاحتساب:</strong> {{ $res['rule_applied'] ?? 'قرار 548 لسنة 1994' }}</span>
                    </div>
                    @if(!empty($res['breakdown_text']))
                        <div class="p-2 bg-white rounded border small text-dark mb-2">
                            <strong>تفصيل الحساب:</strong> {{ $res['breakdown_text'] }}
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark">
                            @if($isAdjustmentClaim)
                                إجمالي فرق الميزة التأمينية المستحق (قبل الاستقطاعات المستجدة):
                            @else
                                إجمالي الميزة التأمينية المستحقة (قبل الاستقطاعات):
                            @endif
                        </span>
                        <span class="fw-bold fs-6 text-primary font-monospace">{{ number_format($res['final_benefit'] ?? ($res['base_benefit'] ?? $claim->calculated_amount), 2) }} جنيه</span>
                    </div>

                    <!-- تفاصيل تسوية القرض إن وجدت (للمطالبات غير التسوية فقط) -->
                    @if(! $isAdjustmentClaim && !empty($res['loan_settlement']) && $res['loan_settlement']['has_active_loan'])
                        <div class="p-2 my-2 bg-white border border-danger-subtle rounded text-danger shadow-xs">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold">
                                    <i class="fas fa-hand-holding-usd me-1"></i> يخصم: مديونية قرض نشط 
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">
                                        {{ ($res['loan_settlement']['settlement_type'] ?? '') == 'without_interest' ? 'سداد بدون فائدة (إعفاء كامل)' : (($res['loan_settlement']['settlement_type'] ?? '') == 'with_interest' ? 'سداد بفائدة كاملة' : (($res['loan_settlement']['settlement_type'] ?? '') == 'custom_exemption' ? 'إعفاء جزئي بعدد أشهر محددة' : (($res['loan_settlement']['settlement_type'] ?? '') == 'manual' ? 'تحديد يدوي لمبلغ الخصم' : 'عدم الخصم'))) }}
                                    </span>
                                </span>
                                <span class="fw-bold font-monospace fs-6">- {{ number_format($res['loan_deductions'] ?? 0, 2) }} جنيه</span>
                            </div>
                            <div class="small text-muted d-flex flex-wrap gap-2">
                                @if(($res['loan_settlement']['settlement_type'] ?? '') == 'manual')
                                    <span>بيان الخصم: <strong class="text-dark">{{ $res['loan_settlement']['notes'] ?? 'خصم مديونية سلف/قروض يدوية' }}</strong></span>
                                @else
                                    <span>أصل القرض المتبقي: <strong class="text-dark">{{ number_format($res['loan_settlement']['unpaid_principal'] ?? 0, 2) }} ج.م</strong></span>
                                    @if(!empty($res['loan_settlement']['total_remaining_months']))
                                        <span>الأقساط المتبقية: <strong class="text-dark">{{ $res['loan_settlement']['total_remaining_months'] }} شهراً</strong></span>
                                    @endif
                                    <span class="text-success"><i class="fas fa-gift me-1"></i> أشهر الإعفاء: <strong>{{ $res['loan_settlement']['exempt_months'] ?? 0 }} شهراً</strong> (فوائد معفاة: {{ number_format($res['loan_settlement']['waived_interest'] ?? 0, 2) }} ج.م)</span>
                                    <span class="text-primary"><i class="fas fa-coins me-1"></i> الأشهر المسدد عنها الفائدة: <strong>{{ $res['loan_settlement']['interest_paid_months'] ?? 0 }} شهراً</strong> (فوائد محتسبة: {{ number_format($res['loan_settlement']['future_interest'] ?? 0, 2) }} ج.م)</span>
                                    @if(!empty($res['loan_settlement']['delay_penalties']) && $res['loan_settlement']['delay_penalties'] > 0)
                                        <span class="text-danger">غرامات تأخير: <strong>{{ number_format($res['loan_settlement']['delay_penalties'], 2) }} ج.م</strong></span>
                                    @endif
                                @endif
                            </div>
                            @if(!in_array($claim->status, ['paid', 'rejected'], true) && ! $isAdjustmentClaim)
                                <div class="mt-2 pt-1 border-top border-danger border-opacity-25 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <small class="text-muted"><i class="fas fa-info-circle text-primary me-1"></i> إذا تم سداد أي أقساط مؤخراً خارج المطالبة، يمكنك تحديث الرصيد فوراً:</small>
                                    <form action="{{ route('benefits.claims.sync_snapshot', $claim->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل تريد إعادة مزامنة وتحديث استحقاق المطالبة ورصيد القروض الحية والاشتراكات من واقع أحدث السجلات المسجلة للعضو؟');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold py-0 px-2" style="font-size: 0.75rem;">
                                            <i class="fas fa-sync-alt me-1"></i> تحديث رصيد القرض بالمطالبة
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- خصم صافي متأخرات الإجازة / الإعارة / الاشتراكات إن وجدت (للمطالبات غير التسوية فقط) -->
                    @if(! $isAdjustmentClaim && !empty($res['secondment_settlement']['total_secondment_deduction']) && $res['secondment_settlement']['total_secondment_deduction'] > 0)
                        <div class="d-flex justify-content-between my-2 text-danger">
                            <span>يخصم: {{ $res['secondment_deduction_label'] ?? ($res['secondment_settlement']['deduction_label'] ?? 'صافي متأخرات الإجازة بدون مرتب / الإعارة / الاشتراكات') }}:</span>
                            <span class="fw-bold font-monospace">- {{ number_format($res['secondment_settlement']['total_secondment_deduction'], 2) }} جنيه</span>
                        </div>
                    @endif

                    <!-- استقطاعات إضافية / مصاريف إدارية (أو استقطاعات مستجدة على الفروق) -->
                    @if(!empty($res['manual_deductions']) && count($res['manual_deductions']) > 0)
                        <div class="p-2 my-2 bg-white border border-danger-subtle rounded text-danger shadow-xs">
                            <div class="fw-bold mb-2 pb-1 border-bottom border-danger-subtle d-flex justify-content-between align-items-center">
                                <span>
                                    <i class="fas fa-file-invoice-dollar me-1"></i> 
                                    @if($isAdjustmentClaim)
                                        استقطاعات مستجدة مخصومة من الفروق:
                                    @else
                                        استقطاعات ومصاريف إدارية إضافية:
                                    @endif
                                </span>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                    {{ count($res['manual_deductions']) }} {{ count($res['manual_deductions']) == 1 ? 'بند' : 'بنود' }}
                                </span>
                            </div>
                            @foreach($res['manual_deductions'] as $manualDed)
                                <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-light">
                                    <span>
                                        <i class="fas fa-minus-circle text-danger me-1"></i>
                                        <strong class="text-dark">{{ $manualDed['name'] }}</strong>
                                        @if(!empty($manualDed['notes']))
                                            <span class="text-muted small">({{ $manualDed['notes'] }})</span>
                                        @endif
                                    </span>
                                    <span class="fw-bold font-monospace text-danger">- {{ number_format($manualDed['amount'], 2) }} ج.م</span>
                                </div>
                            @endforeach
                            @if(count($res['manual_deductions']) > 1)
                                <div class="d-flex justify-content-between align-items-center pt-2 fw-bold text-dark">
                                    <span>إجمالي الاستقطاعات المستجدة:</span>
                                    <span class="font-monospace text-danger">- {{ number_format($res['manual_deductions_total'] ?? 0, 2) }} ج.م</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- إجمالي كافة الاستقطاعات إن وجدت -->
                    @if(!empty($res['total_deductions']) && $res['total_deductions'] > 0)
                        <div class="d-flex justify-content-between align-items-center my-2 p-2 bg-danger bg-opacity-10 rounded text-danger fw-bold border border-danger-subtle">
                            <span>
                                <i class="fas fa-calculator me-1"></i> 
                                @if($isAdjustmentClaim)
                                    إجمالي الاستقطاعات المستجدة المخصومة من الفروق:
                                @else
                                    إجمالي كافة الاستقطاعات المخصومة من الميزة:
                                @endif
                            </span>
                            <span class="font-monospace fs-6">- {{ number_format($res['total_deductions'], 2) }} جنيه</span>
                        </div>
                    @endif

                    @if($isAdjustmentClaim)
                        @php
                            $diffSummary = $claim->snapshot['difference_summary'] ?? ($claim->calculation_snapshot['difference_summary'] ?? []);
                            $parentBreakdown = $claim->snapshot['parent_settlement_breakdown'] ?? ($claim->calculation_snapshot['parent_settlement_breakdown'] ?? []);
                            $origSettledTotal = (float) ($diffSummary['original_paid'] ?? ($claim->calculation_snapshot['original_paid'] ?? ($parentClaim ? ($parentClaim->snapshot['result']['final_benefit'] ?? $parentClaim->calculated_amount) : 0)));
                            $prevAdj = (float) ($diffSummary['previous_adjustments_total'] ?? ($claim->calculation_snapshot['previous_adjustments_total'] ?? 0));
                            $newCalculated = (float) ($diffSummary['new_calculated'] ?? ($claim->calculation_snapshot['new_calculated'] ?? ($claim->snapshot['retroactive_entitlement']['post_amendment_gross'] ?? ($res['final_benefit'] ?? 0))));
                            $grossDiff = (float) ($diffSummary['gross_difference'] ?? ($diffSummary['difference_due'] ?? $claim->calculated_amount));
                            $adjDeductionsTotal = (float) ($diffSummary['adjustment_deductions_total'] ?? ($res['manual_deductions_total'] ?? 0));
                            $diffDue = (float) ($diffSummary['difference_due'] ?? $claim->calculated_amount);
                            $hasFractionDeduction = ($fractionBreakdown['enabled'] ?? false) && ($fractionBreakdown['fraction_deducted'] ?? 0) > 0;
                            $disbursedDiff = $hasFractionDeduction ? (float) $fractionBreakdown['actual_disbursed_amount'] : $diffDue;
                            $fractionDeducted = $hasFractionDeduction ? (float) $fractionBreakdown['fraction_deducted'] : 0.00;
                        @endphp
                        <div class="card border-primary border-opacity-50 mb-3 bg-light shadow-xs">
                            <div class="card-header bg-primary bg-opacity-10 fw-bold text-primary py-2 d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-balance-scale me-1"></i> ملخص احتساب وتدقيق فروق الاستحقاق (BEN-ADJ-01)</span>
                                <span class="badge bg-primary">تسوية فروق</span>
                            </div>
                            <div class="card-body p-3">
                                <!-- الخطوة 1 -->
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                    <div>
                                        <span class="badge bg-primary rounded-pill me-1">1</span>
                                        <span class="text-dark fw-bold">إعادة حساب الميزة بالأجر المستحدث بالكامل:</span>
                                    </div>
                                    <span class="font-monospace fw-bold text-dark fs-6">{{ number_format($newCalculated, 2) }} ج.م</span>
                                </div>

                                <!-- الخطوة 2 -->
                                <div class="py-2 border-bottom">
                                    <div class="d-flex justify-content-between align-items-center text-danger mb-1">
                                        <div>
                                            <span class="badge bg-danger rounded-pill me-1">2</span>
                                            <span class="fw-bold">يُطرح: إجمالي ما تم تسويته بالمطالبة الأصلية #{{ $claim->parent_claim_id }} ككتلة واحدة:</span>
                                        </div>
                                        <span class="font-monospace fw-bold fs-6">- {{ number_format($origSettledTotal, 2) }} ج.م</span>
                                    </div>
                                    <!-- تفاصيل الكتلة المسواة سابقاً للتوثيق والمطابقة الجنائية -->
                                    <div class="p-2 bg-white rounded border border-light-subtle small ms-3">
                                        <div class="text-muted fw-bold mb-1"><i class="fas fa-receipt me-1"></i> تفاصيل الكتلة المسواة سابقاً (للتوثيق والمطابقة):</div>
                                        <div class="d-flex justify-content-between text-secondary py-1 border-bottom border-light">
                                            <span>• صافي المنصرف بشيك للعضو:</span>
                                            <span class="font-monospace fw-bold">{{ number_format($parentBreakdown['net_disbursed'] ?? ($parentClaim ? ($parentClaim->original_disbursed_amount ?: $parentClaim->calculated_amount) : 0), 2) }} ج.م</span>
                                        </div>
                                        @if(!empty($parentBreakdown['loan_deductions']) && $parentBreakdown['loan_deductions'] > 0)
                                        <div class="d-flex justify-content-between text-secondary py-1 border-bottom border-light">
                                            <span>• سداد مديونية قرض نشط (حـ/ 1103):</span>
                                            <span class="font-monospace text-danger">{{ number_format($parentBreakdown['loan_deductions'], 2) }} ج.م</span>
                                        </div>
                                        @endif
                                        @if(!empty($parentBreakdown['secondment_deductions']) && $parentBreakdown['secondment_deductions'] > 0)
                                        <div class="d-flex justify-content-between text-secondary py-1 border-bottom border-light">
                                            <span>• سداد متأخرات إجازة خاصة بدون مرتب / إعارة:</span>
                                            <span class="font-monospace text-danger">{{ number_format($parentBreakdown['secondment_deductions'], 2) }} ج.م</span>
                                        </div>
                                        @endif
                                        @if(!empty($parentBreakdown['manual_deductions_total']) && $parentBreakdown['manual_deductions_total'] > 0)
                                        <div class="d-flex justify-content-between text-secondary py-1 border-bottom border-light">
                                            <span>• سداد استقطاعات واشتراكات سابقة (حـ/ 4101):</span>
                                            <span class="font-monospace text-danger">{{ number_format($parentBreakdown['manual_deductions_total'], 2) }} ج.م</span>
                                        </div>
                                        @endif
                                        @if(!empty($parentBreakdown['total_deductions']) && $parentBreakdown['total_deductions'] > 0)
                                        <div class="d-flex justify-content-between text-secondary pt-1 fw-bold">
                                            <span>• إجمالي الاستقطاعات المسواة سابقاً:</span>
                                            <span class="font-monospace text-danger">{{ number_format($parentBreakdown['total_deductions'], 2) }} ج.م</span>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                @if($prevAdj > 0)
                                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom text-danger">
                                        <div>
                                            <span class="badge bg-secondary rounded-pill me-1">!</span>
                                            <span>يُطرح: تسويات فروق سابقة معتمدة:</span>
                                        </div>
                                        <span class="font-monospace fw-bold fs-6">- {{ number_format($prevAdj, 2) }} ج.م</span>
                                    </div>
                                @endif

                                <!-- الخطوة 3 -->
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom bg-success bg-opacity-10 px-2 rounded mt-2">
                                    <div>
                                        <span class="badge bg-success rounded-pill me-1">3</span>
                                        <span class="fw-bold text-success fs-6">إجمالي فرق الميزة المستحق:</span>
                                    </div>
                                    <span class="font-monospace fw-bold text-success fs-5">{{ number_format($grossDiff, 2) }} ج.م</span>
                                </div>

                                <!-- الخطوة 4 إن وُجدت -->
                                @if($adjDeductionsTotal > 0)
                                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom text-danger px-2">
                                        <div>
                                            <span class="badge bg-danger rounded-pill me-1">4</span>
                                            <span class="fw-bold">يُطرح: استقطاعات مستجدة مخصومة من الفروق:</span>
                                        </div>
                                        <span class="font-monospace fw-bold fs-6 text-danger">- {{ number_format($adjDeductionsTotal, 2) }} ج.م</span>
                                    </div>
                                @endif

                                <!-- الخطوة 5 -->
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom text-primary px-2">
                                    <div>
                                        <span class="badge bg-primary rounded-pill me-1">5</span>
                                        <span class="fw-bold fs-6">صافي فروق الاستحقاق المستحقة للصرف:</span>
                                    </div>
                                    <span class="font-monospace fw-bold fs-5">{{ number_format($diffDue, 2) }} ج.م</span>
                                </div>

                                @if($hasFractionDeduction)
                                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom text-primary bg-primary bg-opacity-10 px-2 rounded mt-1">
                                        <span class="fw-bold"><i class="fas fa-coins me-1"></i> يخصم: كسور القروش لحساب إيرادات أخرى (4201):</span>
                                        <span class="font-monospace fw-bold fs-6 text-danger">- {{ number_format($fractionDeducted, 2) }} ج.م</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 text-success px-2">
                                        <span class="fw-bold fs-5"><i class="fas fa-check-circle me-1"></i> صافي الفروق المستحقة للصرف بالشيك (قيمة صحيحة):</span>
                                        <span class="font-monospace fw-bold fs-4">{{ number_format($disbursedDiff, 2) }} ج.م</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- كارت التحكم والتفعيل لنظام خصم الكسور العشرية -->
                        @if($claim->status !== 'paid')
                            <div class="card mb-3 border-{{ $hasFractionDeduction ? 'success' : 'secondary' }} border-opacity-50 bg-{{ $hasFractionDeduction ? 'success' : 'light' }} bg-opacity-10 d-print-none shadow-sm">
                                <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <h6 class="mb-1 fw-bold text-{{ $hasFractionDeduction ? 'success' : 'dark' }}">
                                            <i class="fas fa-coins me-1 text-warning"></i> نظام خصم الكسور العشرية من صافي المستحقات (قيمة صحيحة للشيك)
                                        </h6>
                                        <p class="mb-0 small text-muted">
                                            @if($hasFractionDeduction)
                                                الحالة: <strong class="text-success"><i class="fas fa-check-circle"></i> مفعّل ومعتمد</strong> — يصدر الشيك برقم صحيح <strong>{{ number_format($disbursedDiff, 2) }} ج.م</strong>، وتُخصم كسور القروش <strong>{{ number_format($fractionDeducted, 2) }} ج.م</strong> لصالح الصندوق لحساب إيرادات أخرى (4201).
                                            @else
                                                الحالة: <strong class="text-secondary">غير مفعّل</strong> — سيصدر الشيك شاملاً القروش ({{ number_format($diffDue, 2) }} ج.م). يمكنك الضغط لتفعيل النظام وصرف الشيك برقم صحيح.
                                            @endif
                                        </p>
                                    </div>
                                    <div>
                                        <span class="badge {{ $hasFractionDeduction ? 'bg-success' : 'bg-secondary' }} px-3 py-2 fs-6">
                                            <i class="fas {{ $hasFractionDeduction ? 'fa-check-circle' : 'fa-info-circle' }} me-1"></i>
                                            {{ $hasFractionDeduction ? 'مفعّل وفق إعدادات الصندوق' : 'معطّل وفق إعدادات الصندوق' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- الصافي النهائي والتفقيط للفروق -->
                        <div class="net-benefit-box text-center mt-3 p-3 bg-white rounded border border-success">
                            <div class="d-flex justify-content-between align-items-center px-2">
                                <span class="fs-5 fw-bold text-dark">
                                    @if($hasFractionDeduction)
                                        صافي فروق الميزة المستحقة للصرف بالشيك (قيمة صحيحة):
                                    @else
                                        صافي فروق الميزة التأمينية المستحقة للصرف:
                                    @endif
                                </span>
                                <span class="fs-3 fw-bold text-success font-monospace">{{ number_format($disbursedDiff, 2) }} جنيه مصري</span>
                            </div>
                            <div class="text-primary fw-bold mt-2 pt-2 border-top border-success-subtle">
                                <i class="fas fa-file-invoice text-success me-1"></i> فقط وقدره:
                                <span class="fs-6">{{ \App\Services\TafqeetService::inWords($disbursedDiff) }}</span>
                            </div>
                            @if($hasFractionDeduction)
                                <div class="mt-2 text-muted small">
                                    <span class="badge bg-success bg-opacity-25 text-success border border-success-subtle px-2 py-1">
                                        <i class="fas fa-check-circle me-1"></i> تم خصم كسور القروش ({{ number_format($fractionDeducted, 2) }} ج.م) لحساب إيرادات أخرى (4201) ليصدر الشيك بقيمة صحيحة دون فكة
                                    </span>
                                </div>
                            @endif
                        </div>
                    @else
                        @php
                            $claimNetBenefit = (float) ($res['net_benefit'] ?? $claim->calculated_amount);
                            $hasFractionDeduction = ($fractionBreakdown['enabled'] ?? false) && ($fractionBreakdown['fraction_deducted'] ?? 0) > 0;
                            $disbursedBenefit = $hasFractionDeduction ? (float) $fractionBreakdown['actual_disbursed_amount'] : $claimNetBenefit;
                            $fractionDeducted = $hasFractionDeduction ? (float) $fractionBreakdown['fraction_deducted'] : 0.00;
                        @endphp

                        @if($hasFractionDeduction)
                            <div class="d-flex justify-content-between align-items-center py-1 border-bottom text-primary bg-primary bg-opacity-10 px-2 rounded mb-2">
                                <span class="fw-bold"><i class="fas fa-coins me-1"></i> يخصم: كسور القروش لحساب إيرادات أخرى (4201):</span>
                                <span class="font-monospace fw-bold fs-6 text-danger">- {{ number_format($fractionDeducted, 2) }} ج.م</span>
                            </div>
                        @endif

                        <!-- كارت التحكم والتفعيل لنظام خصم الكسور العشرية للمطالبة العادية -->
                        @if($claim->status !== 'paid')
                            <div class="card mb-3 border-{{ $hasFractionDeduction ? 'success' : 'secondary' }} border-opacity-50 bg-{{ $hasFractionDeduction ? 'success' : 'light' }} bg-opacity-10 d-print-none shadow-sm">
                                <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <h6 class="mb-1 fw-bold text-{{ $hasFractionDeduction ? 'success' : 'dark' }}">
                                            <i class="fas fa-coins me-1 text-warning"></i> نظام خصم الكسور العشرية من صافي المستحقات (قيمة صحيحة للشيك)
                                        </h6>
                                        <p class="mb-0 small text-muted">
                                            @if($hasFractionDeduction)
                                                الحالة: <strong class="text-success"><i class="fas fa-check-circle"></i> مفعّل ومعتمد</strong> — يصدر الشيك برقم صحيح <strong>{{ number_format($disbursedBenefit, 2) }} ج.م</strong>، وتُخصم كسور القروش <strong>{{ number_format($fractionDeducted, 2) }} ج.م</strong> لصالح الصندوق لحساب إيرادات أخرى (4201).
                                            @else
                                                الحالة: <strong class="text-secondary">غير مفعّل</strong> — سيصدر الشيك شاملاً القروش ({{ number_format($claimNetBenefit, 2) }} ج.م). يمكنك الضغط لتفعيل النظام وصرف الشيك برقم صحيح.
                                            @endif
                                        </p>
                                    </div>
                                    <div>
                                        <span class="badge {{ $hasFractionDeduction ? 'bg-success' : 'bg-secondary' }} px-3 py-2 fs-6">
                                            <i class="fas {{ $hasFractionDeduction ? 'fa-check-circle' : 'fa-info-circle' }} me-1"></i>
                                            {{ $hasFractionDeduction ? 'مفعّل وفق إعدادات الصندوق' : 'معطّل وفق إعدادات الصندوق' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- الصافي النهائي والتفقيط + توقيعات الاعتماد (كتلة واحدة غير منقسمة) -->
                        <div class="print-break-inside-avoid">
                            <div class="net-benefit-box text-center mt-3 p-3 bg-white rounded border border-success">
                                <div class="d-flex justify-content-between align-items-center px-2">
                                    <span class="fs-5 fw-bold text-dark">
                                        @if($hasFractionDeduction)
                                            صافي الميزة المستحقة للصرف بالشيك (قيمة صحيحة):
                                        @else
                                            صافي الميزة التأمينية المستحقة للصرف:
                                        @endif
                                    </span>
                                    <span class="fs-3 fw-bold text-success font-monospace">{{ number_format($disbursedBenefit, 2) }} جنيه مصري</span>
                                </div>
                                <div class="text-primary fw-bold mt-2 pt-2 border-top border-success-subtle">
                                    <i class="fas fa-file-invoice text-success me-1"></i> فقط وقدره:
                                    <span class="fs-6">{{ \App\Services\TafqeetService::inWords($disbursedBenefit) }}</span>
                                </div>
                                @if($hasFractionDeduction)
                                    <div class="mt-2 text-muted small">
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success-subtle px-2 py-1">
                                            <i class="fas fa-check-circle me-1"></i> تم خصم كسور القروش ({{ number_format($fractionDeducted, 2) }} ج.م) لحساب إيرادات أخرى (4201) ليصدر الشيك بقيمة صحيحة دون فكة
                                        </span>
                                    </div>
                                @endif
                            </div>
                    @endif
                </div>
            </div>

            <!-- توقيعات الاعتماد الرسمية المعتمدة لقسم المزايا التأمينية -->
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_BENEFITS])
            @if(! $isAdjustmentClaim)
                        </div>
            @endif
        </div>
    </div>

    <!-- 3. لوحة صرف الميزة والشيكات (في حال كانت معتمدة) -->
    @if($claim->status == 'approved')
    @php
        $canPay = auth()->user()->can('benefits.pay') || auth()->user()->hasRole('super_admin');
    @endphp
    <div class="card shadow-sm border-success border-2 mb-4 bg-white d-print-none">
        <div class="card-header bg-success text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-money-check-alt me-2"></i>إصدار الشيكات وإثبات قيد الميزة التأمينية</span>
            <div class="d-flex align-items-center gap-2">
                @php
                    $displayPayAmt = ($isFractionDeductionEnabled ?? false)
                        ? ($fractionBreakdown['actual_disbursed_amount'] ?? $claim->calculated_amount)
                        : $claim->calculated_amount;
                @endphp
                <span class="badge bg-light text-dark fs-6">صافي الصرف الفعلي: {{ number_format($displayPayAmt, 2) }} ج.م</span>
                @if(auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'))
                <form action="{{ route('benefits.claims.unapprove', $claim->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد إلغاء الاعتماد وإعادة المطالبة إلى حالة «قيد المراجعة» لإمكانية التعديل أو الحذف؟');">
                    @csrf
                    <button type="submit" class="btn btn-warning btn-sm fw-bold text-dark" title="إلغاء الاعتماد وإعادة للمراجعة">
                        <i class="fas fa-undo me-1"></i> إلغاء الاعتماد
                    </button>
                </form>
                @endif
            </div>
        </div>
        <div class="card-body p-4">
            @if(($isFractionDeductionEnabled ?? false) && ($fractionBreakdown['fraction_deducted'] ?? 0) > 0)
            <div class="alert alert-info border-info shadow-xs mb-3 py-2 px-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                    <div>
                        <i class="fas fa-coins text-primary me-1"></i>
                        <strong>سياسة خصم الكسور العشرية (مفعّلة):</strong>
                        أصل الصافي المستحق: <strong class="font-monospace">{{ number_format($fractionBreakdown['original_net_amount'], 2) }} ج.م</strong>
                        <span class="mx-1">|</span>
                        يُخصم كسور القروش لحساب إيرادات أخرى (4201): <strong class="text-danger font-monospace">- {{ number_format($fractionBreakdown['fraction_deducted'], 2) }} ج.م</strong>
                    </div>
                    <div class="badge bg-success fs-6 font-monospace">
                        صافي الشيك المنصرف: {{ number_format($fractionBreakdown['actual_disbursed_amount'], 2) }} ج.م
                    </div>
                </div>
            </div>
            @endif
            <form action="{{ route('benefits.claims.pay', $claim->id) }}" method="POST" id="disbursementForm" @if(!$canPay) onsubmit="return false;" @endif>
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">طريقة الصرف: *</label>
                        <select name="payment_method" id="paymentMethodSelect" class="form-select fw-bold" required onchange="togglePaymentMethod(this.value)">
                            @include('partials.payment_method_options', ['selectedCode' => old('payment_method', 'cheque'), 'showAccount' => true])
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">تاريخ الصرف والتحرير: *</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>

                    <div class="col-md-4" id="checkbookSelectCol">
                        <label class="form-label fw-bold">دفتر الشيكات الرئيسي: *</label>
                        <select name="checkbook_id" id="mainCheckbookId" class="form-select fw-bold" required onchange="updateBenefitCheckNumberDisplay()">
                            @foreach($checkbooks as $book)
                                @php
                                    $nextChk = $book->next_check_number ?? 'غير متاح';
                                    $availCount = $book->checks->where('status', 'available')->count();
                                @endphp
                                <option value="{{ $book->id }}"
                                    data-next-check="{{ $nextChk }}"
                                    data-bank="{{ $book->bank->name ?? '---' }}"
                                    data-book="{{ $book->book_number }}"
                                    data-avail="{{ $availCount }}">
                                    دفتر {{ $book->book_number }} - {{ $book->bank->name ?? '---' }} (الشيك التالي: {{ $nextChk }} | المتاح: {{ $availCount }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- كارت تنبيهي بارز لإظهار رقم الشيك الفعلي الصادر للمراقبة والمتابعة واختياره يدوياً -->
                    <div class="col-12" id="nextCheckCardWrapper">
                        <div class="card border-success border-2 bg-success bg-opacity-10 p-3 shadow-sm rounded-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-success text-white p-3 rounded-circle shadow-sm">
                                        <i class="fas fa-money-check-alt fs-3"></i>
                                    </div>
                                    <div>
                                        <span class="badge bg-success fs-6 px-3 py-1 mb-1 shadow-sm">
                                            <i class="fas fa-barcode me-1"></i> رقم الشيك التالي المسلسل الصادر من النظام
                                        </span>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <h2 class="fw-bold font-monospace text-success mb-0" id="benefitNextCheckNumber">---</h2>
                                            <span class="badge bg-white text-dark border font-monospace" id="benefitNextCheckBank">---</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end small">
                                    <div class="text-muted">الدفتر: <strong class="text-dark font-monospace" id="benefitNextCheckBook">---</strong></div>
                                    <div class="text-primary fw-bold">الرصيد المتاح: <span id="benefitNextCheckAvail">---</span> شيك</div>
                                </div>
                            </div>

                            <!-- اختيار رقم الشيك يدوياً أو من القائمة -->
                            @if(fund_rule('enable_manual_check_selection', true))
                            <div class="row g-2 mt-3 pt-2 border-top border-success border-opacity-25 align-items-center" id="benefitManualCheckSelectionRow">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">
                                        <i class="fas fa-list-ol me-1 text-success"></i> اختيار رقم الشيك يدوياً من أوراق الدفتر المتاحة:
                                    </label>
                                    <select name="check_number" id="benefitCheckNumberSelect" class="form-select form-select-sm fw-bold font-monospace text-success border-success" onchange="syncManualBenefitCheckInput(this.value)">
                                        <option value="">-- جاري تحميل أرقام الشيكات المتاحة... --</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">
                                        <i class="fas fa-keyboard me-1 text-primary"></i> أو كتابة رقم الشيك الفعلي يدوياً:
                                    </label>
                                    <input type="text" name="manual_check_number" id="benefitManualCheckNumber" class="form-control form-control-sm font-monospace fw-bold" placeholder="مثال: 12345" oninput="syncBenefitSelectFromManualInput(this.value)">
                                </div>
                            </div>
                            @else
                            <div class="mt-2 pt-2 border-top border-success border-opacity-25 text-muted small">
                                <i class="fas fa-lock me-1 text-secondary"></i>
                                <span class="badge bg-secondary">تسلسل آلي إلزامي وفق سياسة الصندوق</span>
                                <span class="ms-1">(تم إلزام التسلسل الآلي ومنع الاختيار اليدوي لرقم الشيك من إعدادات الصندوق)</span>
                            </div>
                            @endif

                            <div class="alert alert-warning py-2 px-3 mb-0 mt-2 small fw-bold border-warning d-flex align-items-center gap-2">
                                <i class="fas fa-exclamation-triangle text-danger fs-5"></i>
                                <div>
                                    <strong>تنبيه رقابي صارم للمتابعة والمراقبة:</strong>
                                    يرجى التأكد من كتابة رقم الشيك الفعلي الموضح أعلاه (<span class="badge bg-dark font-monospace text-white" id="benefitNextCheckNumberInline">---</span>) على أصل الشيك الورقي قبل التوقيع والتسليم لمنع أي اختلاف بين السجلات المحاسبية والشيك الفعلي.
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="expected_check_number" id="expectedCheckNumberInput" value="">

                    <!-- قسم خيارات الشيك: فردي أم تعدد شيكات للورثة الشرعيين -->
                    <div class="col-12" id="chequeOptionsSection">
                        <div class="card border bg-light p-3">
                            <label class="form-label fw-bold text-dark fs-6 mb-2">
                                <i class="fas fa-users text-primary me-1"></i> نظام إصدار وتوزيع الشيكات:
                            </label>
                            
                            <div class="d-flex gap-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="check_mode" id="modeSingle" value="single" checked onchange="switchCheckMode('single')">
                                    <label class="form-check-label fw-bold" for="modeSingle">
                                        شيك فردي واحد (باسم العضو أو المستحق الرئيسي)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="check_mode" id="modeMultiple" value="multiple" onchange="switchCheckMode('multiple')">
                                    <label class="form-check-label fw-bold text-primary" for="modeMultiple">
                                        تعدد الشيكات (توزيع على الورثة الشرعيين / المستحقين بالإقرار)
                                    </label>
                                </div>
                            </div>

                            <!-- حقول الشيك الفردي -->
                            <div id="singleCheckFields">
                                <div class="row g-2">
                                    <div class="col-md-7">
                                        <label class="form-label small fw-bold">اسم المستفيد للشيك:</label>
                                        <input type="text" name="single_beneficiary_name" class="form-control form-control-sm fw-bold" value="{{ $claim->member->name }}">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label small fw-bold">الرقم القومي:</label>
                                        <input type="text" name="single_national_id" class="form-control form-control-sm font-monospace" maxlength="14" value="{{ $claim->member->national_id }}">
                                    </div>
                                </div>
                            </div>

                            <!-- جدول تعدد الشيكات للورثة -->
                            <div id="multipleChecksFields" style="display: none;">
                                <div class="alert alert-info py-2 mb-2 small">
                                    <strong>تعليمات الصرف للورثة:</strong> قم بإضافة أسماء الورثة الشرعيين وفق إعلام الوراثة أو إقرار المستحقين وحدد نصيب كل منهم. يجب أن يتطابق إجمالي مبالغ الشيكات مع صافي الميزة ({{ number_format($claim->calculated_amount, 2) }} ج.م).
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm text-center align-middle bg-white mb-2" id="heirsTable">
                                        <thead class="table-secondary">
                                            <tr>
                                                <th style="width: 20%;">اسم الوريث / المستحق *</th>
                                                <th style="width: 14%;">الرقم القومي (14 رقم)</th>
                                                <th style="width: 11%;">صلة القرابة / الصفة</th>
                                                <th style="width: 14%;">مبلغ الشيك (ج.م) *</th>
                                                <th style="width: 15%;">دفتر الشيكات</th>
                                                <th style="width: 22%;">رقم الشيك (قائمة أو يدوي)</th>
                                                <th style="width: 4%;">حذف</th>
                                            </tr>
                                        </thead>
                                        <tbody id="heirsTbody">
                                            <!-- صف افتراضي أول (معطل افتراضياً في الوضع الفردي لمنع حظر الإرسال) -->
                                            <tr class="heir-row">
                                                <td><input type="text" name="beneficiaries[0][name]" class="form-control form-control-sm fw-bold heir-input" placeholder="اسم المستحق..." required disabled></td>
                                                <td><input type="text" name="beneficiaries[0][national_id]" class="form-control form-control-sm font-monospace heir-input" maxlength="14" placeholder="14 رقم" disabled></td>
                                                <td>
                                                    <select name="beneficiaries[0][relationship]" class="form-select form-select-sm heir-input" disabled>
                                                        <option value="زوجة">زوجة</option>
                                                        <option value="ابن">ابن</option>
                                                        <option value="ابنة">ابنة</option>
                                                        <option value="والد">والد</option>
                                                        <option value="والدة">والدة</option>
                                                        <option value="مستحق بإقرار">مستحق بإقرار</option>
                                                        <option value="وريث شرعي">وريث شرعي</option>
                                                    </select>
                                                </td>
                                                <td><input type="number" step="0.01" min="0.01" name="beneficiaries[0][amount]" class="form-control form-control-sm fw-bold text-danger heir-amount heir-input" placeholder="0.00" oninput="calculateHeirsTotal()" required disabled></td>
                                                <td>
                                                    <select name="beneficiaries[0][checkbook_id]" class="form-select form-select-sm heir-book-select heir-input" onchange="loadHeirChecks(this)" disabled>
                                                        <option value="">(الدفتر الرئيسي)</option>
                                                        @foreach($checkbooks as $book)
                                                            <option value="{{ $book->id }}">{{ $book->book_number }} - {{ $book->bank->name ?? '' }} (متاح: {{ $book->checks->where('status', 'available')->count() }})</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1">
                                                        <select class="form-select form-select-sm font-monospace text-success border-success heir-check-select heir-input" onchange="syncHeirCheckFromSelect(this)" disabled>
                                                            <option value="">-- اختر من الشيكات المتاحة --</option>
                                                        </select>
                                                        <input type="text" name="beneficiaries[0][check_number]" class="form-control form-control-sm font-monospace fw-bold heir-check-input heir-input" placeholder="أو رقم الشيك يدوياً" oninput="syncHeirSelectFromInput(this)" disabled value="">
                                                    </div>
                                                </td>
                                                <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeHeirRow(this)"><i class="fas fa-trash"></i></button></td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-light fw-bold">
                                                <td colspan="3" class="text-end">الإجمالي الموزع على الشيكات:</td>
                                                <td class="text-danger fs-6" id="allocatedHeirsTotal">0.00 ج.م</td>
                                                <td colspan="3" class="text-start">
                                                    <span id="differenceNotice" class="badge bg-warning text-dark">المتبقي: {{ number_format($claim->calculated_amount, 2) }} ج.م</span>
                                                    <div id="heirsFractionSummary" class="small text-muted mt-1" style="display: none;"></div>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="addHeirRow()">
                                    <i class="fas fa-user-plus me-1"></i> + إضافة وريث / مستحق آخر
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold">ملاحظات الصند والسند:</label>
                        <input type="text" name="notes" class="form-control" value="صرف ميزة تأمينية للعضو: {{ $claim->member->name }}">
                    </div>

                    <div class="col-12 text-end mt-4">
                        @if($canPay)
                            <button type="submit" class="btn btn-success btn-lg px-5 fw-bold" id="submitDisburseBtn">
                                <i class="fas fa-check-circle me-1"></i> اعتماد وإصدار الشيكات وإثبات القيد
                            </button>
                        @else
                            <button type="button" class="btn btn-secondary btn-lg px-5 fw-bold" disabled>
                                <i class="fas fa-lock me-1"></i> الصرف غير متاح (صلاحية مفقودة)
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- 4. سجل الشيكات الصادرة وإجراءات التسليم والصرف البنكي والإلغاء/الاستبدال -->
    @if($claim->status == 'paid')
    <div class="card shadow-sm border-0 mb-4 bg-white d-print-none" id="claimChecksSection">
        <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-money-check me-2"></i>الشيكات الصادرة لمستحقي الميزة التأمينية (متابعة التسليم والصرف)</span>
            <div class="d-flex align-items-center gap-2">
                @if(($fractionBreakdown['fraction_deducted'] ?? 0) > 0)
                    <span class="badge bg-warning text-dark">خصم كسور (إيرادات أخرى 4201): {{ number_format($fractionBreakdown['fraction_deducted'], 2) }} ج.م</span>
                @endif
                <span class="badge bg-light text-primary">{{ $claim->checks->count() }} شيك</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover text-center align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>رقم الشيك</th>
                            <th>المستفيد / الوريث</th>
                            <th>الرقم القومي</th>
                            <th>صفة الاستحقاق</th>
                            <th>المبلغ</th>
                            <th>تاريخ التحرير</th>
                            <th>حالة التسليم والصرف</th>
                            <th>الحالة</th>
                            <th>بيان الإلغاء / البديل</th>
                            <th>إجراءات الشيك</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($claim->checks as $chk)
                        <tr class="{{ $chk->status == 'cancelled' ? 'table-danger' : '' }}">
                            <td class="fw-bold font-monospace text-primary fs-6">{{ $chk->check_number }}</td>
                            <td class="fw-bold text-start ps-3">{{ $chk->beneficiary_name }}</td>
                            <td class="font-monospace">{{ $chk->national_id ?? '---' }}</td>
                            <td>{{ $chk->relationship ?? '---' }}</td>
                            <td class="fw-bold text-danger">{{ number_format($chk->amount, 2) }} ج.م</td>
                            <td>{{ $chk->writing_date ? $chk->writing_date->format('Y-m-d') : '---' }}</td>
                            <td class="small">
                                @if($chk->cashing_date)
                                    <div class="text-success fw-bold"><i class="fas fa-check-double me-1"></i> صُرف: {{ $chk->cashing_date->format('Y-m-d') }}</div>
                                @elseif($chk->delivery_date)
                                    <div class="text-info fw-bold"><i class="fas fa-handshake me-1"></i> سُلّم: {{ $chk->delivery_date->format('Y-m-d') }}</div>
                                @else
                                    <span class="text-muted"><i class="fas fa-archive me-1"></i> بالخزينة / لم يُسلّم</span>
                                @endif
                            </td>
                            <td>
                                @if($chk->status == 'cashed')
                                    <span class="badge bg-success"><i class="fas fa-check-double me-1"></i> مصروف بنكياً</span>
                                @elseif($chk->status == 'handed_over')
                                    <span class="badge bg-info text-dark"><i class="fas fa-handshake me-1"></i> تم التسليم</span>
                                @elseif($chk->status == 'used' || $chk->status == 'issued')
                                    <span class="badge bg-primary"><i class="fas fa-file-invoice me-1"></i> تم الإصدار (بالخزينة)</span>
                                @elseif($chk->status == 'cancelled')
                                    <span class="badge bg-danger"><i class="fas fa-ban me-1"></i> ملغي</span>
                                @else
                                    <span class="badge bg-secondary">{{ $chk->status }}</span>
                                @endif
                            </td>
                            <td class="small text-start ps-2">
                                @if($chk->status == 'cancelled')
                                    <div class="text-danger fw-bold"><i class="fas fa-ban"></i> {{ $chk->cancellation_reason }}</div>
                                    @if($chk->replaced_by_check_id)
                                        <div class="text-success mt-1"><i class="fas fa-check-circle"></i> البديل: <strong>{{ $chk->replacedByCheck->check_number ?? $chk->replaced_by_check_id }}</strong></div>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $canManageClaimCheck = in_array($chk->status, ['used', 'issued', 'approved', 'handed_over', 'bank_reviewed']);
                                    $canReplaceCancelledClaimCheck = ($chk->status === 'cancelled' && empty($chk->replaced_by_check_id));
                                @endphp
                                @if($canManageClaimCheck || $canReplaceCancelledClaimCheck)
                                    <div class="d-flex justify-content-center gap-1">
                                        @if($canManageClaimCheck)
                                            <!-- زر تتبع وتسليم الشيك -->
                                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold py-0 px-2" data-bs-toggle="modal" data-bs-target="#claimCheckTrackingModal{{ $chk->id }}" title="تتبع التسليم والصرف البنكي">
                                                <i class="fas fa-tasks"></i> تسليم / تتبع
                                            </button>

                                            <!-- زر الإلغاء والاستبدال -->
                                            <button type="button" class="btn btn-sm btn-outline-danger fw-bold py-0 px-2" data-bs-toggle="modal" data-bs-target="#claimCheckReplaceModal{{ $chk->id }}" title="إلغاء أو استبدال الشيك">
                                                <i class="fas fa-undo-alt"></i> إلغاء / استبدال
                                            </button>
                                        @elseif($canReplaceCancelledClaimCheck)
                                            <button type="button" class="btn btn-sm btn-outline-success fw-bold py-0 px-2" data-bs-toggle="modal" data-bs-target="#claimCheckReplaceModal{{ $chk->id }}" title="إصدار شيك بديل عن الشيك الملغي">
                                                <i class="fas fa-sync-alt"></i> إصدار بديل
                                            </button>
                                        @endif
                                    </div>

                                    @if($canManageClaimCheck)
                                    <!-- نافذة تتبع وتسليم الشيك -->
                                    <div class="modal fade text-start" id="claimCheckTrackingModal{{ $chk->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title"><i class="fas fa-truck-loading me-1"></i> دورة تسليم وصرف الشيك ({{ $chk->check_number }})</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="{{ route('checks.tracking', $chk->id) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-body">
                                                        <div class="alert alert-light border small mb-3">
                                                            <strong>المستفيد:</strong> {{ $chk->beneficiary_name }} <br>
                                                            <strong>المبلغ:</strong> {{ number_format($chk->amount, 2) }} ج.م | <strong>الدفتر:</strong> {{ $chk->checkbook->book_number ?? '---' }} | <strong>الحالة:</strong>
                                                            @php
                                                                $curStageBadge = match($chk->status) {
                                                                    'issued'        => ['bg' => 'warning text-dark', 'label' => 'المرحلة 1: محرر'],
                                                                    'approved'      => ['bg' => 'primary', 'label' => 'المرحلة 2: معتمد'],
                                                                    'handed_over'   => ['bg' => 'info text-dark', 'label' => 'المرحلة 3: مسلّم للمستفيد'],
                                                                    'bank_reviewed' => ['bg' => 'secondary text-white', 'label' => 'المرحلة 4: مطابق بالبنك'],
                                                                    'cashed'        => ['bg' => 'dark', 'label' => 'المرحلة 5: منصرف نهائياً'],
                                                                    'returned'      => ['bg' => 'danger bg-opacity-75', 'label' => 'مردود'],
                                                                    'cancelled'     => ['bg' => 'danger', 'label' => 'ملغي'],
                                                                    default         => ['bg' => 'secondary', 'label' => $chk->status]
                                                                };
                                                            @endphp
                                                            <span class="badge bg-{{ $curStageBadge['bg'] }}">{{ $curStageBadge['label'] }}</span>
                                                        </div>

                                                        <!-- مسار مراحل الشيك الـ 5 -->
                                                        <div class="bg-light p-2 rounded border mb-3 small">
                                                            <div class="fw-bold mb-1 text-muted"><i class="fas fa-layer-group me-1"></i> المراحل النظامية للشيك (حظر الصرف التلقائي):</div>
                                                            <div class="d-flex justify-content-between text-center font-monospace" style="font-size: 0.75rem;">
                                                                <span class="{{ in_array($chk->status, ['issued', 'approved', 'handed_over', 'bank_reviewed', 'cashed']) ? 'text-success fw-bold' : 'text-muted' }}">1. تحرير</span> &rarr;
                                                                <span class="{{ in_array($chk->status, ['approved', 'handed_over', 'bank_reviewed', 'cashed']) ? 'text-success fw-bold' : 'text-muted' }}">2. اعتماد</span> &rarr;
                                                                <span class="{{ in_array($chk->status, ['handed_over', 'bank_reviewed', 'cashed']) ? 'text-success fw-bold' : 'text-muted' }}">3. تسليم</span> &rarr;
                                                                <span class="{{ in_array($chk->status, ['bank_reviewed', 'cashed']) ? 'text-success fw-bold' : 'text-muted' }}">4. مطابقة بنكية</span> &rarr;
                                                                <span class="{{ $chk->status === 'cashed' ? 'text-success fw-bold' : 'text-muted' }}">5. صرف</span>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">تاريخ تسليم الشيك للمستفيد / الوريث:</label>
                                                            <input type="date" name="delivery_date" class="form-control" value="{{ $chk->delivery_date ? $chk->delivery_date->format('Y-m-d') : '' }}">
                                                            <small class="text-muted">المرحلة 3: عند إدخال تاريخ التسليم، تتغير حالة الشيك إلى "تم التسليم للمستفيد".</small>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">تاريخ الصرف والخصم من البنك:</label>
                                                            <input type="date" name="cashing_date" class="form-control" value="{{ $chk->cashing_date ? $chk->cashing_date->format('Y-m-d') : '' }}" {{ $chk->status !== 'bank_reviewed' ? 'readonly' : '' }}>
                                                            @if($chk->status !== 'bank_reviewed')
                                                                <small class="text-danger d-block mt-1">
                                                                    <i class="fas fa-shield-alt me-1"></i> لا يمكن الصرف البنكي إلا بعد مطابقة الشيك بكشف الحساب البنكي (المرحلة 4) لمنع الصرف التلقائي غير المراجع.
                                                                </small>
                                                                @if($chk->status === 'handed_over')
                                                                    <div class="mt-2 p-2 bg-light rounded border border-success">
                                                                        <span class="small text-muted d-block mb-1"><i class="fas fa-info-circle text-primary me-1"></i> لإتاحة إدخال تاريخ الصرف؛ أكّد المطابقة مع كشف البنك:</span>
                                                                        <button type="submit" name="status" value="bank_reviewed" class="btn btn-sm btn-outline-success w-100 fw-bold shadow-sm">
                                                                            <i class="fas fa-check-circle me-1"></i> تأكيد المطابقة البنكية للشيك (الانتقال للمرحلة 4)
                                                                        </button>
                                                                    </div>
                                                                @endif
                                                            @else
                                                                <small class="text-success d-block mt-1">
                                                                    <i class="fas fa-check-circle me-1"></i> الشيك مطابق بنكياً؛ إدخال تاريخ الصرف يؤكد الخصم البنكي النهائي (المرحلة 5).
                                                                </small>
                                                            @endif
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">تحديث الحالة يدوياً:</label>
                                                            <select name="status" class="form-select form-select-sm">
                                                                <option value="issued" {{ in_array($chk->status, ['issued', 'used']) ? 'selected' : '' }}>المرحلة 1: محرر وجاهز للتسليم</option>
                                                                <option value="approved" {{ $chk->status == 'approved' ? 'selected' : '' }}>المرحلة 2: معتمد للصرف</option>
                                                                <option value="handed_over" {{ $chk->status == 'handed_over' ? 'selected' : '' }}>المرحلة 3: تم تسليمه للمستفيد</option>
                                                                <option value="bank_reviewed" {{ $chk->status == 'bank_reviewed' ? 'selected' : '' }}>المرحلة 4: مطابق بكشف البنك</option>
                                                                @if($chk->status === 'bank_reviewed' || $chk->status === 'cashed')
                                                                    <option value="cashed" {{ $chk->status == 'cashed' ? 'selected' : '' }}>المرحلة 5: تم صرفه من البنك</option>
                                                                @endif
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                        <button type="submit" class="btn btn-primary fw-bold">حفظ تحديث الشيك</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <!-- نافذة استبدال / إلغاء الشيك -->
                                    <div class="modal fade text-start" id="claimCheckReplaceModal{{ $chk->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title">{{ $canReplaceCancelledClaimCheck ? 'إصدار شيك بديل عن الشيك الملغي' : 'إلغاء أو استبدال شيك رقم' }} ({{ $chk->check_number }})</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="alert alert-warning">
                                                        <strong>المستفيد الحالي:</strong> {{ $chk->beneficiary_name }} |
                                                        <strong>المبلغ:</strong> {{ number_format($chk->amount, 2) }} ج.م
                                                    </div>

                                                    <ul class="nav nav-tabs mb-3" role="tablist">
                                                        <li class="nav-item">
                                                            <button class="nav-link active fw-bold text-success" data-bs-toggle="tab" data-bs-target="#claimReplacePane{{ $chk->id }}" type="button" role="tab">
                                                                🔄 {{ $canReplaceCancelledClaimCheck ? 'إصدار شيك بديل للشيك الملغي' : 'إلغاء وإصدار شيك بديل فوراً' }}
                                                            </button>
                                                        </li>
                                                        @if($canManageClaimCheck)
                                                        <li class="nav-item">
                                                            <button class="nav-link fw-bold text-secondary" data-bs-toggle="tab" data-bs-target="#claimReturnPane{{ $chk->id }}" type="button" role="tab">
                                                                ↩️ رد الشيك وعكس القيد
                                                            </button>
                                                        </li>
                                                        <li class="nav-item">
                                                            <button class="nav-link fw-bold text-danger" data-bs-toggle="tab" data-bs-target="#claimCancelPane{{ $chk->id }}" type="button" role="tab">
                                                                🛑 إلغاء الشيك فقط (بدون بديل)
                                                            </button>
                                                        </li>
                                                        @endif
                                                    </ul>

                                                    <div class="tab-content">
                                                        <div class="tab-pane fade show active" id="claimReplacePane{{ $chk->id }}" role="tabpanel">
                                                            <form action="{{ route('checks.replace', $chk->id) }}" method="POST">
                                                                @csrf
                                                                <div class="row g-3">
                                                                    <div class="col-12">
                                                                        <label class="form-label fw-bold text-danger">سبب الإلغاء والاستبدال: *</label>
                                                                        <select class="form-select form-select-sm mb-2" onchange="if(this.value) { document.getElementById('claimReason{{ $chk->id }}').value = this.value; }">
                                                                            <option value="">-- سبب شائع --</option>
                                                                            <option value="انتهاء تاريخ صلاحية الشيك">انتهاء تاريخ صلاحية الشيك</option>
                                                                            <option value="خطأ إملائي في اسم الوريث / المستفيد">خطأ إملائي في اسم الوريث / المستفيد</option>
                                                                            <option value="تلف الشيك الورقي قبل الصرف">تلف الشيك الورقي قبل الصرف</option>
                                                                            <option value="فقدان أو ضياع الشيك">فقدان أو ضياع الشيك</option>
                                                                        </select>
                                                                        <textarea id="claimReason{{ $chk->id }}" name="cancellation_reason" class="form-control" rows="2" placeholder="اكتب سبب الإلغاء بالتفصيل..." required>{{ $chk->cancellation_reason }}</textarea>
                                                                    </div>
                                                                    <div class="col-12">
                                                                        @include('partials.check_replace_picker', ['check' => $chk, 'activeCheckbooks' => $activeCheckbooks, 'prefix' => 'claim'])
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label fw-bold">تاريخ الشيك الجديد: *</label>
                                                                        <input type="date" name="writing_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <label class="form-label fw-bold">الرقم القومي:</label>
                                                                        <input type="text" name="national_id" class="form-control font-monospace" maxlength="14" value="{{ $chk->national_id }}">
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <label class="form-label fw-bold">اسم المستفيد بالشيك الجديد (لتصحيح أي خطأ): *</label>
                                                                        <input type="text" name="beneficiary_name" class="form-control fw-bold" value="{{ $chk->beneficiary_name }}" required>
                                                                    </div>
                                                                </div>
                                                                <div class="mt-3 text-end">
                                                                    <button type="submit" class="btn btn-success fw-bold px-4">تأكيد إصدار الشيك البديل</button>
                                                                </div>
                                                            </form>
                                                        </div>

                                                        @if($canManageClaimCheck)
                                                        <div class="tab-pane fade" id="claimReturnPane{{ $chk->id }}" role="tabpanel">
                                                            <form action="{{ route('checks.return', $chk->id) }}" method="POST" onsubmit="return confirm('تأكيد رد الشيك وعكس القيد المحاسبي المرتبط به؟');">
                                                                @csrf
                                                                <div class="alert alert-warning small fw-bold">
                                                                    <i class="fas fa-undo-alt me-1"></i> سيتم وضع الشيك في حالة "مردود" وعكس القيد المحاسبي المرتبط به، وإعادة المطالبة لحالة معتمدة لإعادة استخراج شيك جديد لاحقاً.
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold text-dark">سبب رد الشيك الإلزامي: *</label>
                                                                    <textarea name="return_reason" class="form-control" rows="3" placeholder="اكتب سبب رد الشيك (عدم حضور العضو، خطأ في الحساب، رفض الاستلام...)" required></textarea>
                                                                </div>
                                                                <div class="text-end">
                                                                    <button type="submit" class="btn btn-secondary fw-bold px-4">↩️ تأكيد رد الشيك وعكس القيد</button>
                                                                </div>
                                                            </form>
                                                        </div>

                                                        <div class="tab-pane fade" id="claimCancelPane{{ $chk->id }}" role="tabpanel">
                                                            <form action="{{ route('checks.cancel', $chk->id) }}" method="POST" onsubmit="return confirm('تأكيد إلغاء الشيك نهائياً؟');">
                                                                @csrf
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold text-danger">سبب الإلغاء النهائي: *</label>
                                                                    <textarea name="cancellation_reason" class="form-control" rows="3" placeholder="اكتب سبب إلغاء الشيك بدون بديل..." required></textarea>
                                                                </div>
                                                                <div class="text-end">
                                                                    <button type="submit" class="btn btn-danger fw-bold px-4">🛑 تأكيد إلغاء الشيك</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif($chk->status == 'cashed')
                                    <span class="badge bg-success">مصروف من البنك</span>
                                @else
                                    <span class="text-muted small">تم الإلغاء / الاستبدال</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="py-4 text-muted">تم الصرف عبر التحويل البنكي أو نقداً.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- 5. استحقاق ومراحل صرف فروق الأثر الرجعي (BEN-ADJ-01) -->
    @php
        $snapRetro = $claim->snapshot['retroactive_entitlement'] ?? [];
        $liveDiffDue = (float) ($liveRetroDiff['remaining_unclaimed_difference'] ?? ($liveRetroDiff['difference_due'] ?? 0));
        $hasEligibleLiveDiff = ! $claim->isAdjustment() && ($liveDiffDue > 0 || ! empty($snapRetro['is_eligible']));
        $displayDiffDue = $liveDiffDue > 0 ? $liveDiffDue : (float) ($snapRetro['difference_due'] ?? 0);
        $postSalDet = $liveRetroDiff['post_salary_details'] ?? [];
    @endphp
    @if(! $claim->isAdjustment() && ($hasEligibleLiveDiff || $claim->adjustmentClaims->isNotEmpty()))
    <div class="card shadow-sm border-warning mb-4 bg-white d-print-none">
        <div class="card-header bg-warning bg-opacity-25 text-dark fw-bold d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="fas fa-balance-scale me-2"></i>⚖️ استحقاق ومراحل صرف فروق الأثر الرجعي (قرار الرقابة المالية)</span>
            <div class="d-flex gap-2 align-items-center">
                @if($liveDiffDue > 0)
                    <span class="badge bg-danger">يستحق صرف فرق: {{ number_format($liveDiffDue, 2) }} ج.م</span>
                @elseif($claim->adjustmentClaims->isNotEmpty())
                    <span class="badge bg-success">مطالبة الفرق مُنشأة ({{ $claim->adjustmentClaims->count() }})</span>
                @endif
                @if($liveDiffDue > 0 && in_array($claim->status, ['approved', 'paid'], true))
                    @can('benefits.create')
                        <a href="{{ route('benefits.claims.adjustments.create', $claim->id) }}" class="btn btn-sm btn-success fw-bold">
                            <i class="fas fa-plus-circle me-1"></i> إنشاء مطالبة صرف الفرق المستحق واستكمال مراحل الصرف
                        </a>
                    @endcan
                @endif
            </div>
        </div>
        <div class="card-body p-3">
            @if($liveDiffDue > 0 || ! empty($snapRetro['is_eligible']))
                <div class="row g-2 mb-3 text-center">
                    <div class="col-md-4">
                        <div class="p-2 bg-light rounded border">
                            <small class="text-muted d-block">قيمة المطالبة الأصلية (قبل التعديل):</small>
                            <strong class="font-monospace text-primary fs-6">{{ number_format((float) $claim->calculated_amount, 2) }} ج.م</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 bg-light rounded border">
                            <small class="text-muted d-block">الاستحقاق بعد القرار الرقابي الجديد:</small>
                            <strong class="font-monospace text-dark fs-6">{{ number_format((float) ($liveRetroDiff['new_calculated_amount'] ?? ($snapRetro['post_amendment_net'] ?? $claim->calculated_amount)), 2) }} ج.م</strong>
                            @if(!empty($postSalDet['decision_number']) || !empty($snapRetro['post_amendment_decision']))
                                <small class="d-block text-muted">
                                    قرار: {{ $postSalDet['decision_number'] ?? ($snapRetro['post_amendment_decision'] ?? '---') }}
                                    (اعتماد: {{ $postSalDet['approval_date'] ?? ($snapRetro['post_amendment_approval_date'] ?? '---') }})
                                </small>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 bg-warning bg-opacity-10 rounded border border-warning">
                            <small class="text-muted d-block">صافي الفرق المتبقي المستحق للصرف:</small>
                            <strong class="font-monospace text-danger fs-5">{{ number_format($liveDiffDue, 2) }} ج.م</strong>
                        </div>
                    </div>
                </div>
                @if($liveDiffDue > 0 && $claim->status === 'submitted')
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        تم احتساب المطالبة الأصلية على القيمة قبل التعديل بناءً على تاريخ الخروج. يرجى اعتماد هذه المطالبة أولاً لتفعيل زر إنشاء مطالبة صرف الفرق المستحق واستكمال باقي مراحل الصرف.
                    </div>
                @endif
            @endif

            @if($claim->adjustmentClaims->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-bordered table-hover text-center align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>رقم مطالبة الفرق</th>
                                <th>كود التسوية</th>
                                <th>تاريخ التسوية</th>
                                <th>مبلغ الفرق</th>
                                <th>السبب والقرار</th>
                                <th>المرحلة الحالية للصرف</th>
                                <th>استكمال المراحل</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($claim->adjustmentClaims as $adj)
                            @php $adjProgress = $adj->disbursement_progress; @endphp
                            <tr>
                                <td class="fw-bold font-monospace">#{{ $adj->id }}</td>
                                <td><code>{{ $adj->adjustment_ref ?: '---' }}</code></td>
                                <td>{{ $adj->settlement_date ? $adj->settlement_date->format('Y-m-d') : '---' }}</td>
                                <td class="fw-bold text-success font-monospace">{{ number_format($adj->calculated_amount, 2) }} ج.م</td>
                                <td class="small text-start ps-3">{{ $adj->reason }}</td>
                                <td>
                                    <span class="badge {{ $adjProgress['badge_class'] ?? ($adj->status == 'approved' ? 'bg-success' : ($adj->status == 'paid' ? 'bg-primary' : 'bg-warning text-dark')) }}">
                                        {{ $adjProgress['step_label'] ?? ($adj->status == 'paid' ? 'تم الصرف' : ($adj->status == 'approved' ? 'معتمدة' : 'قيد المراجعة')) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('benefits.claims.show', $adj->id) }}" class="btn btn-sm btn-primary py-1 px-2 fw-bold">
                                        <i class="fas fa-external-link-alt me-1"></i> فتح واستكمال المراحل
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    @endif

    <!-- 6. صندوق المرفقات والمستندات -->
    <div class="d-print-none">
        @include('partials.attachments_card', ['model' => $claim])
    </div>

</div>

<script>
    const claimCalculatedAmount = {{ (float) $claim->calculated_amount }};
    const isBenefitFractionDeductionEnabled = {{ ($isFractionDeductionEnabled ?? false) ? 'true' : 'false' }};
    let heirIndex = 1;

    function updateBenefitCheckNumberDisplay() {
        const select = document.getElementById('mainCheckbookId');
        if (!select || select.options.length === 0) return;
        const opt = select.options[select.selectedIndex];
        if (!opt) return;

        const nextCheck = opt.getAttribute('data-next-check') || '---';
        const bank = opt.getAttribute('data-bank') || '---';
        const book = opt.getAttribute('data-book') || '---';
        const avail = opt.getAttribute('data-avail') || '0';

        const numEl = document.getElementById('benefitNextCheckNumber');
        const bankEl = document.getElementById('benefitNextCheckBank');
        const bookEl = document.getElementById('benefitNextCheckBook');
        const availEl = document.getElementById('benefitNextCheckAvail');
        const inlineEl = document.getElementById('benefitNextCheckNumberInline');
        const hiddenExpected = document.getElementById('expectedCheckNumberInput');
        const manualInput = document.getElementById('benefitManualCheckNumber');

        if (numEl) numEl.textContent = '--- (يرجى اختيار أو كتابة رقم الشيك)';
        if (bankEl) bankEl.textContent = 'البنك: ' + bank;
        if (bookEl) bookEl.textContent = book;
        if (availEl) availEl.textContent = avail;
        if (inlineEl) inlineEl.textContent = '---';
        if (hiddenExpected) hiddenExpected.value = '';
        if (manualInput) manualInput.value = '';

        // تحميل قائمة الشيكات المتاحة لهذا الدفتر ديناميكياً لتسهيل الاختيار اليدوي
        const bookId = select.value;
        if (bookId) {
            fetchCheckbookAvailableChecks(bookId, function(checks) {
                const checkSelect = document.getElementById('benefitCheckNumberSelect');
                const manualRow = document.getElementById('benefitManualCheckSelectionRow');
                if (manualRow) manualRow.style.display = '';
                if (checkSelect) {
                    checkSelect.innerHTML = '<option value="">-- اختر رقم الشيك من القائمة المتاحة --</option>';
                    if (Array.isArray(checks)) {
                        checks.forEach((chk) => {
                            const option = document.createElement('option');
                            option.value = chk.check_number;
                            option.textContent = `شيك رقم (${chk.check_number})`;
                            checkSelect.appendChild(option);
                        });
                    }
                    checkSelect.selectedIndex = 0;
                }
            });
        }
    }

    const checkbookChecksCache = {};

    function fetchCheckbookAvailableChecks(bookId, callback) {
        if (!bookId) {
            const mainBookSelect = document.getElementById('mainCheckbookId');
            bookId = mainBookSelect ? mainBookSelect.value : null;
        }
        if (!bookId) {
            callback([]);
            return;
        }
        if (checkbookChecksCache[bookId]) {
            callback(checkbookChecksCache[bookId]);
            return;
        }
        fetch(`/checkbooks/${bookId}/next-check-number?limit=200`)
            .then(r => r.json())
            .then(data => {
                checkbookChecksCache[bookId] = data.available_checks || [];
                callback(checkbookChecksCache[bookId]);
            })
            .catch(() => {
                callback([]);
            });
    }

    function populateHeirCheckSelect(selectEl, checks, selectedValue = '') {
        selectEl.innerHTML = '<option value="">-- اختر من الشيكات المتاحة --</option>';
        if (Array.isArray(checks)) {
            checks.forEach(chk => {
                const opt = document.createElement('option');
                opt.value = chk.check_number;
                opt.textContent = `شيك رقم (${chk.check_number})`;
                if (String(chk.check_number) === String(selectedValue)) {
                    opt.selected = true;
                }
                selectEl.appendChild(opt);
            });
        }
    }

    function loadHeirChecks(bookSelectEl) {
        const row = bookSelectEl.closest('tr');
        if (!row) return;
        const checkSelect = row.querySelector('.heir-check-select');
        const checkInput = row.querySelector('.heir-check-input');
        if (!checkSelect) return;

        const bookId = bookSelectEl.value;
        fetchCheckbookAvailableChecks(bookId, function(checks) {
            populateHeirCheckSelect(checkSelect, checks, checkInput ? checkInput.value : '');
        });
    }

    function syncHeirCheckFromSelect(selectEl) {
        const row = selectEl.closest('tr');
        if (!row) return;
        const inputEl = row.querySelector('.heir-check-input');
        if (inputEl) {
            inputEl.value = selectEl.value;
        }
    }

    function syncHeirSelectFromInput(inputEl) {
        const row = inputEl.closest('tr');
        if (!row) return;
        const selectEl = row.querySelector('.heir-check-select');
        if (selectEl) {
            const val = inputEl.value.trim();
            let matched = false;
            for (let i = 0; i < selectEl.options.length; i++) {
                if (selectEl.options[i].value === val) {
                    selectEl.selectedIndex = i;
                    matched = true;
                    break;
                }
            }
            if (!matched) selectEl.selectedIndex = 0;
        }
    }

    function syncManualBenefitCheckInput(val) {
        const manualInput = document.getElementById('benefitManualCheckNumber');
        const numEl = document.getElementById('benefitNextCheckNumber');
        const inlineEl = document.getElementById('benefitNextCheckNumberInline');
        const hiddenExpected = document.getElementById('expectedCheckNumberInput');
        if (manualInput) manualInput.value = val;
        if (numEl) numEl.textContent = val ? val : '--- (يرجى اختيار أو كتابة رقم الشيك)';
        if (inlineEl) inlineEl.textContent = val ? val : '---';
        if (hiddenExpected) hiddenExpected.value = val;
    }

    function syncBenefitSelectFromManualInput(val) {
        const checkSelect = document.getElementById('benefitCheckNumberSelect');
        const numEl = document.getElementById('benefitNextCheckNumber');
        const inlineEl = document.getElementById('benefitNextCheckNumberInline');
        const hiddenExpected = document.getElementById('expectedCheckNumberInput');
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
        if (hiddenExpected) hiddenExpected.value = val;
    }

    function togglePaymentMethod(method) {
        const checkbookCol = document.getElementById('checkbookSelectCol');
        const nextCheckCard = document.getElementById('nextCheckCardWrapper');
        const chequeOptions = document.getElementById('chequeOptionsSection');
        if (method === 'cheque') {
            if (checkbookCol) checkbookCol.style.display = 'block';
            if (nextCheckCard) nextCheckCard.style.display = 'block';
            if (chequeOptions) chequeOptions.style.display = 'block';
            const cbInput = document.getElementById('mainCheckbookId');
            if (cbInput) cbInput.required = true;
            updateBenefitCheckNumberDisplay();
        } else {
            if (checkbookCol) checkbookCol.style.display = 'none';
            if (nextCheckCard) nextCheckCard.style.display = 'none';
            if (chequeOptions) chequeOptions.style.display = 'none';
            const cbInput = document.getElementById('mainCheckbookId');
            if (cbInput) cbInput.required = false;
        }
    }

    function switchCheckMode(mode) {
        const singleDiv = document.getElementById('singleCheckFields');
        const multiDiv = document.getElementById('multipleChecksFields');
        const singleInputs = singleDiv ? singleDiv.querySelectorAll('input, select') : [];
        const multiInputs = multiDiv ? multiDiv.querySelectorAll('.heir-input') : [];
        const submitBtn = document.getElementById('submitDisburseBtn');

        if (mode === 'multiple') {
            if (singleDiv) singleDiv.style.display = 'none';
            singleInputs.forEach(el => el.disabled = true);
            if (multiDiv) multiDiv.style.display = 'block';
            multiInputs.forEach(el => el.disabled = false);
            // تحميل قائمة الشيكات المتاحة لكافة صفوف الورثة
            document.querySelectorAll('.heir-row').forEach(row => {
                const bookSel = row.querySelector('.heir-book-select');
                if (bookSel) loadHeirChecks(bookSel);
            });
            calculateHeirsTotal();
        } else {
            if (singleDiv) singleDiv.style.display = 'block';
            singleInputs.forEach(el => el.disabled = false);
            if (multiDiv) multiDiv.style.display = 'none';
            multiInputs.forEach(el => el.disabled = true);
            if (submitBtn) {
                submitBtn.disabled = false;
            }
        }
    }

    function addHeirRow() {
        const tbody = document.getElementById('heirsTbody');
        const tr = document.createElement('tr');
        tr.className = 'heir-row';
        tr.innerHTML = `
            <td><input type="text" name="beneficiaries[${heirIndex}][name]" class="form-control form-control-sm fw-bold heir-input" placeholder="اسم المستحق..." required></td>
            <td><input type="text" name="beneficiaries[${heirIndex}][national_id]" class="form-control form-control-sm font-monospace heir-input" maxlength="14" placeholder="14 رقم"></td>
            <td>
                <select name="beneficiaries[${heirIndex}][relationship]" class="form-select form-select-sm heir-input">
                    <option value="زوجة">زوجة</option>
                    <option value="ابن">ابن</option>
                    <option value="ابنة">ابنة</option>
                    <option value="والد">والد</option>
                    <option value="والدة">والدة</option>
                    <option value="مستحق بإقرار">مستحق بإقرار</option>
                    <option value="وريث شرعي">وريث شرعي</option>
                </select>
            </td>
            <td><input type="number" step="0.01" min="0.01" name="beneficiaries[${heirIndex}][amount]" class="form-control form-control-sm fw-bold text-danger heir-amount heir-input" placeholder="0.00" oninput="calculateHeirsTotal()" required></td>
            <td>
                <select name="beneficiaries[${heirIndex}][checkbook_id]" class="form-select form-select-sm heir-book-select heir-input" onchange="loadHeirChecks(this)">
                    <option value="">(الدفتر الرئيسي)</option>
                    @foreach($checkbooks as $book)
                        <option value="{{ $book->id }}">{{ $book->book_number }} - {{ $book->bank->name ?? '' }} (متاح: {{ $book->checks->where('status', 'available')->count() }})</option>
                    @endforeach
                </select>
            </td>
            <td>
                <div class="d-flex flex-column gap-1">
                    <select class="form-select form-select-sm font-monospace text-success border-success heir-check-select heir-input" onchange="syncHeirCheckFromSelect(this)">
                        <option value="">-- اختر من الشيكات المتاحة --</option>
                    </select>
                    <input type="text" name="beneficiaries[${heirIndex}][check_number]" class="form-control form-control-sm font-monospace fw-bold heir-check-input heir-input" placeholder="أو رقم الشيك يدوياً" oninput="syncHeirSelectFromInput(this)" value="">
                </div>
            </td>
            <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeHeirRow(this)"><i class="fas fa-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
        const newBookSel = tr.querySelector('.heir-book-select');
        if (newBookSel) loadHeirChecks(newBookSel);
        heirIndex++;
        calculateHeirsTotal();
    }

    function removeHeirRow(btn) {
        const rows = document.querySelectorAll('.heir-row');
        if (rows.length > 1) {
            btn.closest('tr').remove();
            calculateHeirsTotal();
        } else {
            alert('يجب أن يحتوي التوزيع على وريث / مستحق واحد على الأقل.');
        }
    }

    function calculateHeirsTotal() {
        const amounts = document.querySelectorAll('.heir-amount');
        let total = 0;
        let actualDisbursed = 0;
        let totalFraction = 0;
        amounts.forEach(inp => {
            const val = parseFloat(inp.value) || 0;
            total += val;
            if (isBenefitFractionDeductionEnabled && val > 0) {
                const whole = Math.floor(Math.round(val * 100) / 100);
                actualDisbursed += whole;
                totalFraction += Math.round((val - whole) * 100) / 100;
            } else {
                actualDisbursed += val;
            }
        });

        const totalFormatted = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('allocatedHeirsTotal').textContent = totalFormatted + ' ج.م';

        const fractionSummary = document.getElementById('heirsFractionSummary');
        if (fractionSummary) {
            if (isBenefitFractionDeductionEnabled && totalFraction > 0) {
                fractionSummary.style.display = 'block';
                fractionSummary.innerHTML = `<i class="fas fa-coins text-primary me-1"></i> صافي الشيكات المحررة للورثة: <strong>${actualDisbursed.toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م</strong> | كسور مخصومة (إيرادات أخرى 4201): <strong class="text-danger">${totalFraction.toFixed(2)} ج.م</strong>`;
            } else {
                fractionSummary.style.display = 'none';
            }
        }

        const diff = Math.round((claimCalculatedAmount - total) * 100) / 100;
        const notice = document.getElementById('differenceNotice');
        const submitBtn = document.getElementById('submitDisburseBtn');

        if (Math.abs(diff) < 0.05) {
            notice.className = 'badge bg-success';
            notice.textContent = '✅ المجموع متطابق تماماً مع صافي الميزة المستحقة';
            if (submitBtn) submitBtn.disabled = false;
        } else if (diff > 0) {
            notice.className = 'badge bg-warning text-dark';
            notice.textContent = '⚠️ متبقي للتوزيع: ' + diff.toFixed(2) + ' ج.م';
            if (submitBtn) submitBtn.disabled = true;
        } else {
            notice.className = 'badge bg-danger';
            notice.textContent = '❌ زيادة عن المستحق بمقدار: ' + Math.abs(diff).toFixed(2) + ' ج.م';
            if (submitBtn) submitBtn.disabled = true;
        }
    }

    function scrollToDisbursement() {
        const form = document.getElementById('disbursementForm');
        if (form) {
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const card = form.closest('.card');
            if (card) {
                card.classList.add('border-warning', 'shadow-lg');
                setTimeout(() => card.classList.remove('border-warning', 'shadow-lg'), 3000);
            }
            const methodSelect = document.getElementById('paymentMethodSelect');
            if (methodSelect) methodSelect.focus();
        }
    }

    function openClaimCheckTrackingModal(modalId, focusField) {
        const modalEl = document.getElementById(modalId);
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

    document.addEventListener('DOMContentLoaded', function() {
        const modeInput = document.querySelector('input[name="check_mode"]:checked');
        switchCheckMode(modeInput ? modeInput.value : 'single');
        updateBenefitCheckNumberDisplay();

        const disburseForm = document.getElementById('disbursementForm');
        if (disburseForm) {
            disburseForm.addEventListener('submit', function(e) {
                if (!disburseForm.checkValidity()) {
                    return;
                }
                const btn = document.getElementById('submitDisburseBtn');
                if (btn) {
                    setTimeout(() => {
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> جاري إصدار الشيكات وترحيل القيد...';
                    }, 10);
                }
            });
        }
        @if($errors->hasAny(['committee_decision', 'committee_reference', 'committee_date', 'committee_notes']))
            const commModalEl = document.getElementById('committeeApproveModal');
            if (commModalEl && window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(commModalEl).show();
            }
        @endif
    });
</script>

<style>
    @page { size: A4 portrait; margin: 8mm 10mm 8mm 10mm; }
</style>
@include('benefits.partials.print_memo_styles')
@endsection
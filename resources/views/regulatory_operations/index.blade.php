@extends('layouts.app')

@section('content')
<div class="container-fluid py-4 px-3 px-md-4" dir="rtl">
    {{-- الترويسة وشريط الفلاتر --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-clipboard-check text-danger me-2"></i> مركز التقارير الرقابية المالية والمتابعة الشهرية
            </h3>
            <p class="text-muted small mb-0">
                متابعة الإجراءات الشهرية الملزمة، التنبيهات قبل موعد التسليم للجهات، وتقارير تحصيل المتأخرات ورد التحصيل بالخطأ (اشتراكات – قروض – إجازات).
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('settings.view')
                <a href="{{ route('settings.index', ['tab' => 'disbursement-letters']) }}" class="btn btn-outline-secondary fw-bold btn-sm">
                    <i class="fas fa-cog me-1"></i> تعديل يوم الموعد النهائي ({{ $deadlineDay }} من الشهر التالي)
                </a>
            @endcan
            <a href="{{ route('compliance.index') }}" class="btn btn-outline-primary fw-bold btn-sm">
                <i class="fas fa-shield-alt me-1"></i> درع السلامة الرقابية
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold shadow-sm mb-3">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- شريط التنبيه الذكي للموعد النهائي للتسليم للجهات --}}
    @php
        $pendingMonthTasks = $tasks->filter(fn($t) => !$t->isDone())->count();
        $overdueMonthTasks = $tasks->filter(fn($t) => $t->isOverdue())->count();
        $daysLeft = (int) \Carbon\Carbon::today()->startOfDay()->diffInDays($dueDate, false);
        $bannerClass = $overdueMonthTasks > 0
            ? 'alert-danger border-danger'
            : ($pendingMonthTasks > 0 && $daysLeft <= 3 ? 'alert-warning border-warning' : ($pendingMonthTasks === 0 ? 'alert-success border-success' : 'alert-info border-info'));
    @endphp
    <div class="alert {{ $bannerClass }} border-2 shadow-sm mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="fw-bold mb-1">
                <i class="fas fa-bell me-1"></i>
                موقف تسليم شهر ({{ str_pad($month, 2, '0', STR_PAD_LEFT) }} / {{ $year }}) —
                الموعد النهائي المعتمد للتسليم للجهات: <span class="font-monospace">{{ $dueDate->format('Y-m-d') }}</span>
            </h6>
            <div class="small">
                @if($pendingMonthTasks === 0)
                    تم إنجاز واعتماد كافة الإجراءات الرقابية الستة لهذا الشهر ({{ $tasks->where('status', 'delivered')->count() }} مسلمة للجهات المختصة).
                @elseif($overdueMonthTasks > 0)
                    <strong>تنبيه عاجل:</strong> يوجد <strong>{{ $overdueMonthTasks }}</strong> إجراء متأخر عن الموعد المحدد لتسليمه للجهات المختصة! يرجى سرعة الانتهاء والاعتماد والطباعة.
                @else
                    متبقي <strong>{{ $pendingMonthTasks }}</strong> إجراءات قيد المتابعة —
                    {{ $daysLeft >= 0 ? "متبقي ({$daysLeft}) يوماً على الموعد النهائي للتسليم." : 'انتهى موعد التسليم المحدد.' }}
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'monthly_checklist']) }}" target="_blank" class="btn btn-dark btn-sm fw-bold">
                <i class="fas fa-print me-1"></i> طباعة جدول المتابعة الشهري
            </a>
            <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'arrears_all']) }}" target="_blank" class="btn btn-danger btn-sm fw-bold">
                <i class="fas fa-print me-1"></i> طباعة تقرير تحصيل المتأخرات الشامل
            </a>
            <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'refunds_all']) }}" target="_blank" class="btn btn-warning text-dark btn-sm fw-bold">
                <i class="fas fa-print me-1"></i> طباعة تقرير رد التحصيل بالخطأ
            </a>
        </div>
    </div>

    {{-- فلاتر الفترة والجهة والمحور --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 bg-light">
            <form method="GET" action="{{ route('regulatory.operations.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="col-md-2">
                    <label class="form-label small fw-bold">الشهر</label>
                    <select name="month" class="form-select form-select-sm fw-bold font-monospace">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">السنة</label>
                    <select name="year" class="form-select form-select-sm fw-bold font-monospace">
                        @for($y = date('Y') + 1; $y >= 1994; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">تصفية حسب الجهة المختصة / جهة العمل</label>
                    <select name="entity_id" class="form-select form-select-sm">
                        <option value="">-- كافة الجهات --</option>
                        @foreach($entities as $ent)
                            <option value="{{ $ent->id }}" {{ $entityId == $ent->id ? 'selected' : '' }}>{{ $ent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">المحور</label>
                    <select name="pillar" class="form-select form-select-sm">
                        <option value="all" {{ $pillar === 'all' ? 'selected' : '' }}>الكل (اشتراكات + قروض + إجازات)</option>
                        <option value="subscriptions" {{ $pillar === 'subscriptions' ? 'selected' : '' }}>الاشتراكات فقط</option>
                        <option value="loans" {{ $pillar === 'loans' ? 'selected' : '' }}>القروض فقط</option>
                        <option value="leaves" {{ $pillar === 'leaves' ? 'selected' : '' }}>الإجازات بدون مرتب فقط</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">
                        <i class="fas fa-filter me-1"></i> عرض وتحديث
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- بطاقات الملخص السريع للأرقام الرقابية --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100 border-start border-4 border-danger">
                <div class="small text-muted fw-bold">إجمالي متأخرات الاشتراكات</div>
                <div class="fs-4 fw-bold text-danger font-monospace">{{ number_format($arrearsData['totals']['subscriptions_amount'], 2) }} ج.م</div>
                <div class="small text-muted">{{ $arrearsData['totals']['subscriptions_count'] }} سجل غير مسدد</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100 border-start border-4 border-warning">
                <div class="small text-muted fw-bold">إجمالي متأخرات أقساط القروض</div>
                <div class="fs-4 fw-bold text-dark font-monospace">{{ number_format($arrearsData['totals']['loans_amount'], 2) }} ج.م</div>
                <div class="small text-muted">{{ $arrearsData['totals']['loans_count'] }} قسط مستحق لم يسدد</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100 border-start border-4 border-info">
                <div class="small text-muted fw-bold">متبقي الإجازات بدون مرتب</div>
                <div class="fs-4 fw-bold text-info font-monospace">{{ number_format($arrearsData['totals']['leaves_amount'], 2) }} ج.م</div>
                <div class="small text-muted">{{ $arrearsData['totals']['leaves_count'] }} إجازة قيد التحصيل</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100 border-start border-4 border-primary">
                <div class="small text-muted fw-bold">ردود التحصيل بالخطأ ({{ str_pad($month, 2, '0', STR_PAD_LEFT) }}/{{ $year }})</div>
                <div class="fs-4 fw-bold text-primary font-monospace">{{ number_format($refundsData['totals']['grand_total'], 2) }} ج.م</div>
                <div class="small text-muted">
                    اشتراكات ({{ $refundsData['totals']['subscriptions_count'] }}) | قروض ({{ $refundsData['totals']['loans_count'] }}) | إجازات ({{ $refundsData['totals']['leaves_count'] }})
                </div>
            </div>
        </div>
    </div>

    {{-- التبويبات الرئيسية --}}
    <ul class="nav nav-tabs mb-3 fw-bold" role="tablist">
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'checklist' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabChecklist" type="button">
                <i class="fas fa-tasks text-danger me-1"></i> 1. الإجراءات الشهرية الواجب تنفيذها والتنبيهات ({{ $tasks->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'arrears' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabArrears" type="button">
                <i class="fas fa-hand-holding-usd text-success me-1"></i> 2. تقارير تحصيل المتأخرات (اشتراكات / قروض / إجازات)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'refunds' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabRefunds" type="button">
                <i class="fas fa-undo-alt text-primary me-1"></i> 3. تقارير رد التحصيل بالخطأ والقيود العكسية
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- 1. الإجراءات الرقابية الشهرية --}}
        <div class="tab-pane fade {{ $activeTab === 'checklist' ? 'show active' : '' }}" id="tabChecklist">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">جدول المتابعة والتنفيذ الشهري عن شهر {{ $month }} / {{ $year }}</h6>
                    <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'report_type' => 'monthly_checklist']) }}" target="_blank" class="btn btn-sm btn-dark fw-bold">
                        <i class="fas fa-print me-1"></i> طباعة الجدول للجهة
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle text-center mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 4%;">م</th>
                                <th class="text-start" style="width: 28%;">الإجراء الرقابي المطلوب شهرياً</th>
                                <th style="width: 16%;">الجهة المختصة بالتسليم</th>
                                <th style="width: 11%;">الموعد النهائي</th>
                                <th style="width: 13%;">الحالة والتنبيه</th>
                                <th style="width: 12%;">رقم الصادر / المرجع</th>
                                <th style="width: 16%;">تحديث المتابعة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tasks as $idx => $task)
                            <tr class="{{ $task->isOverdue() ? 'table-danger' : ($task->isDone() ? 'table-success bg-opacity-10' : '') }}">
                                <td class="fw-bold">{{ $idx + 1 }}</td>
                                <td class="text-start">
                                    <div class="fw-bold text-dark">{{ $task->title }}</div>
                                    @if($task->notes)
                                        <small class="text-muted">{{ $task->notes }}</small>
                                    @endif
                                </td>
                                <td class="small">{{ $task->target_entity ?: '---' }}</td>
                                <td class="font-monospace small fw-bold">
                                    {{ $task->due_date?->format('Y-m-d') }}
                                    @if($task->isOverdue())
                                        <div class="text-danger small fw-bold">متأخر!</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $task->status_badge_class }}">{{ $task->status_label }}</span>
                                </td>
                                <td class="font-monospace small">{{ $task->delivery_reference ?: '---' }}</td>
                                <td>
                                    @can('reports.export')
                                    <form action="{{ route('regulatory.operations.tasks.update', $task->id) }}" method="POST" class="d-flex flex-column gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="pending" {{ $task->status === 'pending' ? 'selected' : '' }}>معلق</option>
                                            <option value="in_progress" {{ $task->status === 'in_progress' ? 'selected' : '' }}>قيد التنفيذ</option>
                                            <option value="completed" {{ $task->status === 'completed' ? 'selected' : '' }}>مكتمل</option>
                                            <option value="delivered" {{ $task->status === 'delivered' ? 'selected' : '' }}>تم التسليم للجهة</option>
                                        </select>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="delivery_reference" class="form-control" value="{{ $task->delivery_reference }}" placeholder="رقم الصادر">
                                            <button type="submit" class="btn btn-primary fw-bold">حفظ</button>
                                        </div>
                                    </form>
                                    @else
                                        <span class="text-muted small">للعرض فقط</span>
                                    @endcan
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- 2. تقارير تحصيل المتأخرات --}}
        <div class="tab-pane fade {{ $activeTab === 'arrears' ? 'show active' : '' }}" id="tabArrears">
            <div class="d-flex gap-2 flex-wrap mb-3">
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'arrears_all']) }}" target="_blank" class="btn btn-dark btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة الشامل (اشتراكات + قروض + إجازات)
                </a>
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'arrears_subscriptions']) }}" target="_blank" class="btn btn-outline-danger btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة متأخرات الاشتراكات
                </a>
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'arrears_loans']) }}" target="_blank" class="btn btn-outline-warning text-dark btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة متأخرات القروض
                </a>
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'arrears_leaves']) }}" target="_blank" class="btn btn-outline-info text-dark btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة متأخرات الإجازات
                </a>
            </div>

            {{-- التجميع حسب الجهات لتسليمه للجهة المختصة --}}
            @if(!empty($arrearsData['entity_breakdown']))
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white py-2 fw-bold text-primary">
                    <i class="fas fa-building me-1"></i> ملخص المتأخرات المستحقة حسب الجهة (جاهز للتسليم والتحصيل)
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered text-center align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">الجهة</th>
                                <th>متأخرات الاشتراكات</th>
                                <th>متأخرات القروض</th>
                                <th>متأخرات الإجازات</th>
                                <th>الإجمالي المطلوب تحصيله</th>
                                <th>طباعة كشف للجهة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($arrearsData['entity_breakdown'] as $eb)
                            <tr>
                                <td class="text-start fw-bold">{{ $eb['entity_name'] }}</td>
                                <td class="font-monospace text-danger">{{ number_format($eb['subscriptions'], 2) }}</td>
                                <td class="font-monospace text-dark">{{ number_format($eb['loans'], 2) }}</td>
                                <td class="font-monospace text-info">{{ number_format($eb['leaves'], 2) }}</td>
                                <td class="font-monospace fw-bold text-primary">{{ number_format($eb['total'], 2) }} ج.م</td>
                                <td>
                                    @if($eb['entity_id'])
                                    <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $eb['entity_id'], 'report_type' => 'arrears_all']) }}" target="_blank" class="btn btn-xs btn-outline-dark py-0 px-2 fw-bold">
                                        <i class="fas fa-print me-1"></i> طباعة للجهة
                                    </a>
                                    @else
                                        <span class="text-muted small">---</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- الجداول التفصيلية الثلاثة --}}
            @if(in_array($pillar, ['all', 'subscriptions'], true))
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-header bg-danger bg-opacity-10 py-2 fw-bold text-danger">
                    أ. متأخرات الاشتراكات غير المسددة ({{ $arrearsData['totals']['subscriptions_count'] }})
                </div>
                <div class="table-responsive" style="max-height: 320px;">
                    <table class="table table-sm table-bordered text-center align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr><th>العضو</th><th>الجهة</th><th>الشهر/السنة</th><th>البند</th><th>المبلغ المستحق</th></tr>
                        </thead>
                        <tbody>
                            @forelse($arrearsData['subscriptions'] as $s)
                            <tr>
                                <td class="text-start fw-bold">{{ $s->member?->name ?? '-' }}</td>
                                <td>{{ $s->member?->entity?->name ?? ($s->member?->organization ?? '-') }}</td>
                                <td class="font-monospace">{{ $s->month }}/{{ $s->year }}</td>
                                <td>{{ $s->subscriptionDetail?->name ?? ($s->subscriptionType?->name ?? '-') }}</td>
                                <td class="font-monospace fw-bold text-danger">{{ number_format($s->subscription_amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-muted py-3">لا توجد متأخرات اشتراكات مطابقة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            @if(in_array($pillar, ['all', 'loans'], true))
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-header bg-warning bg-opacity-10 py-2 fw-bold text-dark">
                    ب. متأخرات أقساط القروض المستحقة ({{ $arrearsData['totals']['loans_count'] }})
                </div>
                <div class="table-responsive" style="max-height: 320px;">
                    <table class="table table-sm table-bordered text-center align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr><th>العضو</th><th>الجهة</th><th>رقم القرض / القسط</th><th>تاريخ الاستحقاق</th><th>إجمالي المستحق</th></tr>
                        </thead>
                        <tbody>
                            @forelse($arrearsData['loans'] as $inst)
                            @php $dueTotal = (float)$inst->principal_amount + (float)$inst->interest_amount + (float)$inst->delay_penalty; @endphp
                            <tr>
                                <td class="text-start fw-bold">{{ $inst->member?->name ?? '-' }}</td>
                                <td>{{ $inst->member?->entity?->name ?? ($inst->member?->organization ?? '-') }}</td>
                                <td class="font-monospace">قرض #{{ $inst->loan_id }} — قسط {{ $inst->installment_number }}</td>
                                <td class="font-monospace">{{ $inst->due_date?->format('Y-m-d') }}</td>
                                <td class="font-monospace fw-bold text-danger">{{ number_format($dueTotal, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-muted py-3">لا توجد أقساط قروض متأخرة مطابقة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            @if(in_array($pillar, ['all', 'leaves'], true))
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-header bg-info bg-opacity-10 py-2 fw-bold text-dark">
                    ج. مستحقات الإجازات بدون مرتب المتبقية ({{ $arrearsData['totals']['leaves_count'] }})
                </div>
                <div class="table-responsive" style="max-height: 320px;">
                    <table class="table table-sm table-bordered text-center align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr><th>العضو</th><th>الجهة</th><th>فترة الإجازة</th><th>إجمالي المطلوب</th><th>المتبقي للتحصيل</th></tr>
                        </thead>
                        <tbody>
                            @forelse($arrearsData['leaves'] as $lv)
                            <tr>
                                <td class="text-start fw-bold">{{ $lv->member?->name ?? '-' }}</td>
                                <td>{{ $lv->member?->entity?->name ?? ($lv->member?->organization ?? '-') }}</td>
                                <td class="font-monospace">{{ $lv->start_date?->format('Y-m-d') }} ← {{ $lv->end_date?->format('Y-m-d') }}</td>
                                <td class="font-monospace">{{ number_format($lv->total_required_amount, 2) }}</td>
                                <td class="font-monospace fw-bold text-danger">{{ number_format($lv->remaining_amount, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-muted py-3">لا توجد مستحقات إجازات متأخرة مطابقة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        {{-- 3. تقارير رد التحصيل بالخطأ --}}
        <div class="tab-pane fade {{ $activeTab === 'refunds' ? 'show active' : '' }}" id="tabRefunds">
            <div class="d-flex gap-2 flex-wrap mb-3">
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'refunds_all']) }}" target="_blank" class="btn btn-dark btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة تقرير رد التحصيل الشامل
                </a>
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'refunds_subscriptions']) }}" target="_blank" class="btn btn-outline-primary btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة ردود الاشتراكات
                </a>
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'refunds_loans']) }}" target="_blank" class="btn btn-outline-warning text-dark btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة ردود القروض
                </a>
                <a href="{{ route('regulatory.operations.print', ['year' => $year, 'month' => $month, 'entity_id' => $entityId, 'report_type' => 'refunds_leaves']) }}" target="_blank" class="btn btn-outline-info text-dark btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> طباعة ردود الإجازات
                </a>
            </div>

            @foreach(['subscriptions' => 'رد تحصيل اشتراكات بالخطأ / قيود عكسية', 'loans' => 'رد تحصيل أقساط قروض بالخطأ / قيود عكسية', 'leaves' => 'رد تحصيل إجازات بدون مرتب بالخطأ'] as $key => $heading)
                @if(in_array($pillar, ['all', $key], true))
                <div class="card border-0 shadow-sm rounded-4 mb-3">
                    <div class="card-header bg-light py-2 fw-bold text-dark">
                        {{ $heading }} ({{ $refundsData[$key]->count() }}) — الإجمالي: <span class="font-monospace text-primary">{{ number_format($refundsData[$key]->sum('amount'), 2) }} ج.م</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered text-center align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>رقم السند</th><th>التاريخ</th><th>العضو / المستفيد</th><th>الجهة</th><th>المبلغ المردود</th><th class="text-start">البيان والسبب</th></tr>
                            </thead>
                            <tbody>
                                @forelse($refundsData[$key] as $r)
                                <tr>
                                    <td class="font-monospace fw-bold">{{ $r['voucher_number'] }}</td>
                                    <td class="font-monospace">{{ $r['date'] }}</td>
                                    <td class="fw-bold">{{ $r['member_name'] }}</td>
                                    <td>{{ $r['entity_name'] }}</td>
                                    <td class="font-monospace fw-bold text-danger">{{ number_format($r['amount'], 2) }}</td>
                                    <td class="text-start small">{{ $r['notes'] }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-muted py-3">لا توجد عمليات رد تحصيل بالخطأ مسجلة في هذه الفترة.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </div>
</div>
@endsection

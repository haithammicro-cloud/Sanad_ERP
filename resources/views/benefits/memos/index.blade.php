@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-file-signature text-primary me-1"></i> إدارة مذكرات صرف المزايا التأمينية والاعتمادات
            </h3>
            <p class="text-muted mb-0">تجميع أكثر من حالة صرف ميزة تأمينية في مذكرة رسمية واحدة لطباعتها واعتمادها دفعة واحدة أسوةً بقسم القروض</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('benefits.claims.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-list me-1"></i> سجل المطالبات الفردية
            </a>
            <a href="{{ route('benefits.claims.create') }}" class="btn btn-primary fw-bold shadow-sm">
                <i class="fas fa-plus me-1"></i> مطالبة ميزة جديدة
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- القسم الأول: المطالبات قيد المراجعة والانتظار لإدراجها في مذكرة -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-warning text-dark fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-hourglass-half me-1"></i> مطالبات بانتظار الإدراج في مذكرة</span>
                    <span class="badge bg-dark">{{ $pendingClaims->count() }}</span>
                </div>
                <div class="card-body p-0">
                    <form action="{{ route('benefits.memos.store') }}" method="POST">
                        @csrf
                        <div class="table-responsive" style="max-height: 410px; overflow-y: auto;">
                            <table class="table table-bordered table-striped mb-0 text-center align-middle">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 10%;"><input type="checkbox" id="selectAllClaims" class="form-check-input"></th>
                                        <th>العضو ونوع الميزة</th>
                                        <th style="width: 28%;">صافي المستحق</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($pendingClaims as $claim)
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="claim_ids[]" value="{{ $claim->id }}" class="form-check-input benefit-claim-checkbox">
                                        </td>
                                        <td class="text-start ps-2">
                                            <div class="fw-bold text-dark">
                                                {{ $claim->member?->name ?? '---' }}
                                                @if($claim->isAdjustment())
                                                    <span class="badge bg-info text-dark ms-1">فروق لائحية</span>
                                                @endif
                                            </div>
                                            <div class="small text-muted">
                                                <span>#{{ $claim->id }} — {{ $claim->reason ?: $claim->case_type_name }}</span>
                                                @if($claim->settlement_date)
                                                    <span class="ms-1 font-monospace">({{ $claim->settlement_date->format('Y-m-d') }})</span>
                                                @endif
                                            </div>
                                            <a href="{{ route('benefits.claims.show', $claim->id) }}" class="btn btn-xs btn-outline-primary py-0 px-2 mt-1 fw-bold">
                                                <i class="fas fa-folder-open me-1"></i> ملف المطالبة
                                            </a>
                                        </td>
                                        <td class="text-danger fw-bold font-monospace">
                                            {{ number_format((float) $claim->calculated_amount, 2) }}
                                            <div class="small text-muted">ج.م</div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="py-4 text-muted">لا توجد مطالبات بانتظار الإدراج في مذكرة</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($pendingClaims->count() > 0)
                        <div class="p-3 bg-light border-top">
                            <label class="form-label fw-bold small text-muted mb-1">اختر إجراء الإدراج للمطالبات المحددة:</label>
                            <div class="row g-2 mb-2">
                                <div class="col-7">
                                    <select name="target_memo_id" id="targetBenefitMemoSelect" class="form-select form-select-sm" required onchange="toggleNewMemoMeta(this.value)">
                                        <option value="new">➕ إنشاء مذكرة جديدة بسيريال جديد</option>
                                        @foreach($memos->where('status', 'draft') as $draftMemo)
                                            <option value="{{ $draftMemo->id }}">ضم إلى المذكرة المسودة ({{ $draftMemo->serial_number }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5">
                                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">
                                        <i class="fas fa-plus-circle me-1"></i> تنفيذ الإدراج
                                    </button>
                                </div>
                            </div>
                            <div id="newBenefitMemoMeta" class="row g-2">
                                <div class="col-5">
                                    <input type="date" name="memo_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" title="تاريخ المذكرة">
                                </div>
                                <div class="col-7">
                                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="ملاحظات المذكرة (اختياري)">
                                </div>
                            </div>
                        </div>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <!-- القسم الثاني: سجل مذكرات صرف المزايا -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-folder-open me-1"></i> سجل مذكرات صرف المزايا التأمينية</span>
                    <span class="badge bg-secondary">{{ $memos->count() }} مذكرة</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم المذكرة</th>
                                    <th>التاريخ</th>
                                    <th>عدد الحالات</th>
                                    <th>إجمالي الصافي</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($memos as $memo)
                                @php
                                    $isMakerCheckerBlocked = $memo->created_by
                                        && (int) $memo->created_by === (int) auth()->id()
                                        && app(\App\Services\FundConfigService::class)->isMakerCheckerEnforced()
                                        && (config('sanad.enforce_maker_checker') === true || ! auth()->user()->hasRole('super_admin'));
                                    $memoTotal = (float) $memo->claims->sum('calculated_amount');
                                @endphp
                                <tr>
                                    <td class="fw-bold text-primary font-monospace">{{ $memo->serial_number }}</td>
                                    <td class="font-monospace">{{ $memo->memo_date ? $memo->memo_date->format('Y-m-d') : '---' }}</td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0 fw-bold" data-bs-toggle="modal" data-bs-target="#viewClaimsModal{{ $memo->id }}" title="عرض واستبعاد الحالات">
                                            {{ $memo->claims->count() }} حالة 👥
                                        </button>
                                    </td>
                                    <td class="text-danger fw-bold font-monospace">{{ number_format($memoTotal, 2) }}</td>
                                    <td>
                                        @if($memo->status === 'draft')
                                            @if($isMakerCheckerBlocked)
                                                <span class="badge bg-info text-dark mb-1 d-block"><i class="fas fa-user-clock me-1"></i> بانتظار مراجع آخر</span>
                                            @else
                                                <span class="badge bg-warning text-dark mb-1 d-block">مسودة (للاعتماد)</span>
                                            @endif
                                        @else
                                            <span class="badge bg-success"><i class="fas fa-check me-1"></i> تم الاعتماد</span>
                                            @if($memo->approver)
                                                <div class="small text-muted mt-1">{{ $memo->approver->name }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('benefits.memos.print', $memo->id) }}" target="_blank" class="btn btn-sm btn-info text-white mb-1" title="طباعة المذكرة">
                                            🖨️ طباعة
                                        </a>

                                        @if($memo->status === 'draft')
                                            @if(auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'))
                                                <button type="button" class="btn btn-sm {{ $isMakerCheckerBlocked ? 'btn-outline-warning' : 'btn-success' }} fw-bold mb-1" data-bs-toggle="modal" data-bs-target="#approveBenefitMemoModal{{ $memo->id }}">
                                                    @if($isMakerCheckerBlocked)
                                                        ⚠️ مراجعة
                                                    @else
                                                        ✅ اعتماد
                                                    @endif
                                                </button>
                                            @endif

                                            @if(auth()->user()->can('benefits.create') || auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'))
                                                <form action="{{ route('benefits.memos.destroy', $memo->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد إلغاء المذكرة ({{ $memo->serial_number }})؟ ستعود كافة المطالبات لقائمة الانتظار.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger mb-1" title="حذف المسودة">🗑️</button>
                                                </form>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-muted">لا توجد مذكرات صرف مزايا مسجلة حتى الآن</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نوافذ المذكرات المنبثقة بالمستوى الرئيسي -->
@foreach($memos as $memo)
    @php
        $isMakerCheckerBlocked = $memo->created_by
            && (int) $memo->created_by === (int) auth()->id()
            && app(\App\Services\FundConfigService::class)->isMakerCheckerEnforced()
            && (config('sanad.enforce_maker_checker') === true || ! auth()->user()->hasRole('super_admin'));
        $memoTotal = (float) $memo->claims->sum('calculated_amount');
    @endphp

    @if($memo->status === 'draft')
    <!-- نافذة اعتماد المذكرة الجماعية -->
    <div class="modal fade text-start" id="approveBenefitMemoModal{{ $memo->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">اعتماد مذكرة صرف المزايا {{ $memo->serial_number }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('benefits.memos.approve', $memo->id) }}" method="POST">
                    @csrf
                    <div class="modal-body text-end" dir="rtl">
                        <div class="alert alert-warning py-2 mb-3 small">
                            <strong>ملخص المذكرة:</strong> تضم <strong>{{ $memo->claims->count() }}</strong> مطالبة ميزة تأمينية بإجمالي صافي مستحق <strong>{{ number_format($memoTotal, 2) }} ج.م</strong>.
                            سيتم اعتماد جميع المطالبات المدرجة لتصبح جاهزة لإصدار أوامر الصرف والشيكات.
                        </div>

                        @if($isMakerCheckerBlocked)
                        <div class="alert alert-danger py-2 mb-3 small">
                            <i class="fas fa-user-shield me-1"></i>
                            <strong>مبدأ الفصل بين المهام (Maker-Checker):</strong>
                            لقد قمت بإنشاء هذه المذكرة بنفسك، ولا يجوز لمنشئ المذكرة اعتمادها بنفسه؛ يرجى مراجعتها واعتمادها عبر مراجع آخر.
                        </div>
                        @endif

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="confirm_resources_verified" value="1" id="confirmResources{{ $memo->id }}">
                            <label class="form-check-label small fw-bold" for="confirmResources{{ $memo->id }}">
                                تأكيد التحقق من تغطية الموارد السنوية (المادة 5) في حال عدم وجود بيانات اشتراكات مسجلة للسنة السابقة.
                            </label>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-bold">مذكرة / ملاحظة تحقق الموارد (اختياري)</label>
                            <input type="text" name="resources_verification_note" class="form-control form-control-sm" placeholder="مثال: تم التحقق من الميزانية المعتمدة...">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-success fw-bold" {{ $isMakerCheckerBlocked ? 'disabled' : '' }}>
                            <i class="fas fa-check-double me-1"></i> تأكيد اعتماد المذكرة والمطالبات
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- نافذة عرض واستبعاد الحالات داخل المذكرة -->
    <div class="modal fade text-start" id="viewClaimsModal{{ $memo->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">تفاصيل الحالات المدرجة بالمذكرة: {{ $memo->serial_number }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <table class="table table-bordered table-striped mb-0 text-center align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>العضو</th>
                                <th>نوع الميزة / السبب</th>
                                <th>تاريخ التسوية</th>
                                <th>الصافي المستحق</th>
                                <th>الحالة</th>
                                @if($memo->status === 'draft') <th>استبعاد</th> @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($memo->claims as $mClaim)
                            <tr>
                                <td class="font-monospace">
                                    <a href="{{ route('benefits.claims.show', $mClaim->id) }}" class="fw-bold">#{{ $mClaim->id }}</a>
                                </td>
                                <td class="fw-bold text-start ps-2">
                                    {{ $mClaim->member?->name ?? '---' }}
                                    @if($mClaim->isAdjustment())
                                        <span class="badge bg-info text-dark ms-1">فروق</span>
                                    @endif
                                </td>
                                <td>{{ $mClaim->reason ?: $mClaim->case_type_name }}</td>
                                <td class="font-monospace">{{ $mClaim->settlement_date ? $mClaim->settlement_date->format('Y-m-d') : '---' }}</td>
                                <td class="text-danger fw-bold font-monospace">{{ number_format((float) $mClaim->calculated_amount, 2) }}</td>
                                <td><span class="badge {{ $mClaim->status_badge_class }}">{{ $mClaim->status_name }}</span></td>
                                @if($memo->status === 'draft')
                                <td>
                                    @if(in_array($mClaim->status, ['submitted', 'under_review'], true))
                                    <form action="{{ route('benefits.memos.claims.remove', $mClaim->id) }}" method="POST" onsubmit="return confirm('استبعاد هذه المطالبة وإعادتها لقائمة الانتظار؟');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0">استبعاد ✕</button>
                                    </form>
                                    @else
                                        <span class="text-muted small">---</span>
                                    @endif
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-3 text-muted">لا توجد مطالبات مدرجة بهذه المذكرة</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endforeach

<script>
    document.getElementById('selectAllClaims')?.addEventListener('change', function() {
        document.querySelectorAll('.benefit-claim-checkbox').forEach(cb => cb.checked = this.checked);
    });

    function toggleNewMemoMeta(value) {
        const meta = document.getElementById('newBenefitMemoMeta');
        if (meta) {
            meta.style.display = value === 'new' ? 'flex' : 'none';
        }
    }
</script>
@endsection

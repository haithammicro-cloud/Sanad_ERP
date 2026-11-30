@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h3 class="fw-bold text-dark"><i class="fas fa-file-signature text-primary"></i> إدارة مذكرات القروض والاعتمادات</h3>
            <p class="text-muted">تجميع القروض في مذكرات شهرية واعتمادها دفعة واحدة</p>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

    @if($checkbooks->isEmpty())
    <!-- تنبيه رقابي بارز في حال عدم وجود دفاتر شيكات مسجلة -->
    <div class="alert alert-danger shadow-sm border-0 mb-4 p-3 rounded-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1"><i class="fas fa-ban text-danger me-2"></i> لا توجد دفاتر شيكات بنكية مسجلة أو مفعلة بالخزينة</h5>
                <p class="mb-0 text-dark small">
                    وفقاً للمادة (18) من القرار 548 لسنة 1994 واللائحة المالية، يتم صرف القروض حصراً بأوراق شيكات بنكية مسلسلة من دفاتر الشيكات المعتمدة.
                    <strong>لا يمكن توجيه القروض للاعتماد أو صرفها</strong> لحين تسجيل وتفعيل دفتر شيكات بنكي يحتوي على رصيد كافٍ من أوراق الشيكات.
                </p>
            </div>
            <a href="{{ route('checkbooks.create') }}" class="btn btn-danger fw-bold text-nowrap shadow-sm">
                <i class="fas fa-plus me-1"></i> تسجيل دفتر شيكات الآن
            </a>
        </div>
    </div>
    @endif

    <div class="row">
        <!-- القسم الأول: القروض المعلقة وخيارات الإدراج -->
        <div class="col-md-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-warning text-dark fw-bold">
                    <i class="fas fa-hourglass-half"></i> القروض بانتظار الإدراج في مذكرة
                </div>
                <div class="card-body p-0">
                    <form action="{{ route('loans.memos.store') }}" method="POST">
                        @csrf
                        <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                            <table class="table table-bordered table-striped mb-0 text-center align-middle">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 15%;"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                                        <th>العضو</th>
                                        <th>المبلغ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($pendingLoans as $loan)
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="loan_ids[]" value="{{ $loan->id }}" class="form-check-input loan-checkbox">
                                        </td>
                                        <td class="fw-bold text-start ps-3">
                                            {{ $loan->member->name }}
                                            @if($loan->is_refinance)
                                                <span class="badge bg-warning text-dark ms-1" title="إعادة تمويل ومقاصة"><i class="fas fa-sync-alt me-1"></i> إعادة تمويل</span>
                                            @endif
                                            <a href="{{ route('loans.show', $loan->id) }}" class="btn btn-xs btn-outline-primary py-0 px-2 ms-2 fw-bold" title="فتح ملف القرض ودورة العمل المتتابعة">
                                                <i class="fas fa-folder-open me-1"></i> دورة الصرف
                                            </a>
                                        </td>
                                        <td class="text-danger fw-bold">
                                            {{ number_format($loan->requested_loan_amount, 2) }}
                                            @if($loan->is_refinance)
                                                <div class="small text-muted font-monospace mt-1">
                                                    صافي الشيك: {{ number_format($loan->net_disbursed_amount ?: ($loan->requested_loan_amount - $loan->settlement_amount), 2) }}
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="3" class="py-4 text-muted">لا توجد قروض معلقة</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($pendingLoans->count() > 0)
                        <div class="p-3 bg-light border-top">
                            @if($checkbooks->isEmpty())
                            <div class="alert alert-warning py-2 px-3 mb-2 small fw-bold">
                                <i class="fas fa-exclamation-triangle text-danger me-1"></i> تنبيه: لا توجد دفاتر شيكات مسجلة بالخزينة. لن يمكن اعتماد المذكرة أو صرف القروض إلا بعد إضافة دفتر شيكات.
                            </div>
                            @endif
                            <label class="form-label fw-bold small text-muted">اختر إجراء الإدراج للقروض المحددة:</label>
                            <div class="row g-2">
                                <div class="col-7">
                                    <select name="target_memo_id" class="form-select form-select-sm" required>
                                        <option value="new">➕ إنشاء مذكرة جديدة بسيريال جديد</option>
                                        @foreach($memos->where('status', 'draft') as $draftMemo)
                                            <option value="{{ $draftMemo->id }}">ضم إلى المذكرة المسودة ({{ $draftMemo->serial_number }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5">
                                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">تنفيذ الإدراج</button>
                                </div>
                            </div>
                        </div>
                        @endif
                    </form>
                </div>
            </div>
        </div>

        <!-- القسم الثاني: سجل المذكرات -->
        <div class="col-md-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold">
                    <i class="fas fa-folder-open"></i> سجل المذكرات
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم المذكرة</th>
                                    <th>التاريخ</th>
                                    <th>عدد القروض</th>
                                    <th>الإجمالي</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($memos as $memo)
                                @php
                                    $pendingCountRow = $memo->loans->where('status', 'pending')->count();
                                    $totalAvailableChecks = $checkbooks->sum(fn($b) => $b->checks ? $b->checks->where('status', 'available')->count() : 0);
                                    $hasEnoughChecks = $pendingCountRow > 0 && $totalAvailableChecks >= $pendingCountRow;
                                    $isCreatorAndEnforced = ($memo->created_by && (int)$memo->created_by === (int)auth()->id() && app(\App\Services\FundConfigService::class)->isMakerCheckerEnforced() && !auth()->user()->hasRole('super_admin'));
                                @endphp
                                <tr>
                                    <td class="fw-bold text-primary">{{ $memo->serial_number }}</td>
                                    <td>{{ $memo->memo_date }}</td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0 fw-bold" data-bs-toggle="modal" data-bs-target="#viewLoansModal{{ $memo->id }}" title="عرض وتعديل الأعضاء">
                                            {{ $memo->loans->count() }} عضو 👥
                                        </button>
                                    </td>
                                    <td class="text-danger fw-bold">{{ number_format($memo->loans->sum('requested_loan_amount'), 2) }}</td>
                                    <td>
                                        @if($memo->status == 'draft')
                                            @if($pendingCountRow === 0 && $memo->loans->isEmpty())
                                                <span class="badge bg-secondary mb-1 d-block">مسودة فارغة</span>
                                            @elseif($checkbooks->isEmpty())
                                                <span class="badge bg-danger mb-1 d-block"><i class="fas fa-ban me-1"></i> بانتظار دفتر شيكات</span>
                                            @elseif(!$hasEnoughChecks)
                                                <span class="badge bg-warning text-dark mb-1 d-block"><i class="fas fa-exclamation-triangle me-1"></i> شيكات غير كافية</span>
                                            @elseif($isCreatorAndEnforced)
                                                <span class="badge bg-info text-dark mb-1 d-block"><i class="fas fa-user-clock me-1"></i> بانتظار مراجع آخر</span>
                                            @else
                                                <span class="badge bg-warning text-dark mb-1 d-block">مسودة (للاعتماد)</span>
                                            @endif
                                        @else
                                            <span class="badge bg-success">تم الاعتماد والصرف</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('loans.memos.print', $memo->id) }}" target="_blank" class="btn btn-sm btn-info text-white mb-1" title="طباعة">🖨️ طباعة</a>
                                        
                                        @if($memo->status == 'draft')
                                            @if($pendingCountRow === 0)
                                                <button type="button" class="btn btn-sm btn-secondary mb-1" disabled title="أضف قروضاً معلقة إلى هذه المذكرة أولاً">
                                                    ⛔ فارغة
                                                </button>
                                            @elseif($checkbooks->isEmpty())
                                                <!-- لا توجد دفاتر شيكات مسجلة بالخزينة -->
                                                <button type="button" class="btn btn-sm btn-secondary mb-1" disabled title="لا يمكن الاعتماد لعدم وجود دفاتر شيكات مسجلة بالخزينة">
                                                    ⛔ بانتظار دفتر
                                                </button>
                                                <a href="{{ route('checkbooks.create') }}" target="_blank" class="btn btn-sm btn-outline-danger mb-1 fw-bold" title="إضافة وتفعيل دفتر شيكات جديد">
                                                    + دفتر شيكات
                                                </a>
                                            @elseif(!$hasEnoughChecks)
                                                <button type="button" class="btn btn-sm btn-secondary mb-1" disabled title="عدد الشيكات المتاحة بالدفاتر أقل من عدد القروض المعلقة بالمذكرة (مطلوب: {{ $pendingCountRow }} شيك)">
                                                    ⛔ شيكات غير كافية
                                                </button>
                                            @else
                                                <!-- زر الاعتماد -->
                                                <button type="button" class="btn btn-sm {{ $isCreatorAndEnforced ? 'btn-outline-warning' : 'btn-success' }} fw-bold mb-1" data-bs-toggle="modal" data-bs-target="#approveMemoModal{{ $memo->id }}">
                                                    @if($isCreatorAndEnforced)
                                                        ⚠️ مراجعة المذكرة
                                                    @else
                                                        ✅ اعتماد
                                                    @endif
                                                </button>
                                            @endif
                                            
                                            <!-- زر الحذف -->
                                            <form action="{{ route('loans.memos.destroy', $memo->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد إلغاء المذكرة؟ ستعود القروض لقائمة الانتظار.');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger mb-1" title="حذف">🗑️</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="py-4 text-muted">لا توجد مذكرات مسجلة</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نوافذ المذكرات المنبثقة (تم وضعها بالمستوى الرئيسي لمنع أي تداخل أو اهتزاز) -->
@foreach($memos as $memo)
    @if($memo->status == 'draft')
    @php
        $totalAvailableChecks = $checkbooks->sum(fn($b) => $b->checks ? $b->checks->where('status', 'available')->count() : 0);
        $hasEnoughChecks = $totalAvailableChecks >= $memo->loans->count();
        $isCreatorAndEnforced = ($memo->created_by && (int)$memo->created_by === (int)auth()->id() && app(\App\Services\FundConfigService::class)->isMakerCheckerEnforced() && !auth()->user()->hasRole('super_admin'));
    @endphp
    <!-- نافذة الاعتماد وصرف الشيكات -->
    <div class="modal fade text-start" id="approveMemoModal{{ $memo->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">اعتماد المذكرة {{ $memo->serial_number }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('loans.memos.approve', $memo->id) }}" method="POST" onsubmit="this.querySelector('button[type=submit]').disabled=true; this.querySelector('button[type=submit]').innerHTML='⏳ جاري الاعتماد والصرف...';">
                    @csrf
                    <div class="modal-body text-end" dir="rtl">
                        <div class="alert alert-warning py-2 mb-3 small">
                            <strong>تنبيه:</strong> المذكرة تحتوي على <strong>{{ $memo->loans->count() }}</strong> قرض بإجمالي <strong>{{ number_format($memo->loans->sum('requested_loan_amount'), 2) }} ج.م</strong>.
                        </div>

                        @if($checkbooks->isEmpty())
                        <div class="alert alert-danger py-2 mb-3 small fw-bold">
                            <i class="fas fa-ban me-1"></i> لا توجد دفاتر شيكات مسجلة بالخزينة.
                            <br>وفقاً للائحة، لا يمكن صرف القروض إلا بأوراق شيكات بنكية مسلسلة من دفتر شيكات معتمد.
                            <br><a href="{{ route('checkbooks.create') }}" target="_blank" class="btn btn-sm btn-danger mt-2 text-white fw-bold">+ تسجيل دفتر شيكات جديد الآن</a>
                        </div>
                        @endif

                        @if($isCreatorAndEnforced)
                        <div class="alert alert-warning py-2 mb-3 small border border-warning">
                            <i class="fas fa-user-shield me-1 text-danger"></i>
                            <strong>تنبيه رقابي (مبدأ الفصل بين المهام Maker-Checker):</strong>
                            لقد قمت بإنشاء هذه المذكرة بنفسك. تنص قواعد الحوكمة واللائحة المالية على عدم جواز قيام منشئ المذكرة باعتمادها أو صرفها بنفسه، لضمان التدقيق المالي المزدوج.
                            <br>• يلزم اعتمادها بواسطة مستخدم أو مراجع آخر (Checker).
                            <br>• أو يمكنك إلغاء تفعيل هذا المبدأ من <a href="{{ route('settings.fund.index', ['tab' => 'loans']) }}" target="_blank" class="text-primary text-decoration-underline fw-bold">إعدادات الصندوق (تبويب القروض)</a> إذا كنت تدير النظام بمفردك.
                        </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label fw-bold">طريقة الصرف والاعتماد: <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select payment-method-selector" data-memo-id="{{ $memo->id }}" required onchange="toggleLoanPayMethod({{ $memo->id }}, this.value)">
                                @include('partials.payment_method_options', ['onlyCodes' => ['cheque', 'bank_transfer'], 'selectedCode' => $checkbooks->count() > 0 ? 'cheque' : 'bank_transfer', 'showAccount' => true])
                            </select>
                        </div>

                        <div class="mb-3" id="checkbookSection{{ $memo->id }}" style="{{ $checkbooks->isEmpty() ? 'display: none;' : '' }}">
                            <label class="form-label fw-bold">اختر دفتر الشيكات للصرف: <span class="text-danger">*</span></label>
                            @php
                                $pendingCountInMemo = $memo->loans->where('status', 'pending')->count() ?: $memo->loans->count();
                            @endphp
                            <select name="checkbook_id" id="memoCheckbookSelect{{ $memo->id }}" class="form-select fw-bold memo-checkbook-select" data-memo-id="{{ $memo->id }}" data-loan-count="{{ $pendingCountInMemo }}" onchange="updateMemoCheckRange({{ $memo->id }}, this, {{ $pendingCountInMemo }})">
                                <option value="">-- اختر الدفتر --</option>
                                @foreach($checkbooks as $book)
                                    @php
                                        $availChecksCollection = $book->checks
                                            ? $book->checks->where('status', 'available')->sortBy(fn ($c) => (int) preg_replace('/\D/', '', (string) $c->check_number))->values()
                                            : collect();
                                        $availNumbers = $availChecksCollection->pluck('check_number')->map(fn ($n) => (string) $n)->values()->all();
                                        $availCount = count($availNumbers);
                                        $firstCheck = $availNumbers[0] ?? ($book->next_check_number ?? '---');
                                        $lastCheck = $availNumbers[max(0, min($pendingCountInMemo, $availCount) - 1)] ?? '---';
                                    @endphp
                                    <option value="{{ $book->id }}"
                                        data-first-check="{{ $firstCheck }}"
                                        data-last-check="{{ $lastCheck }}"
                                        data-avail="{{ $availCount }}"
                                        data-bank="{{ $book->bank->name ?? 'البنك الأهلي' }}"
                                        data-book="{{ $book->book_number ?? $book->id }}"
                                        data-checks='@json($availNumbers)'
                                        {{ $availCount < $pendingCountInMemo ? 'disabled' : '' }}>
                                        دفتر {{ $book->book_number ?? $book->id }} - {{ $book->bank->name ?? 'البنك الأهلي' }} (المتاح: {{ $availCount }} شيك | الشيك التالي: {{ $firstCheck }})
                                        @if($availCount < $pendingCountInMemo) - [غير كافٍ] @endif
                                    </option>
                                @endforeach
                            </select>

                            <!-- كارت تنبيهي بارز يوضح نطاق أرقام الشيكات للمراقبة والمتابعة -->
                            <div class="alert alert-success border-2 shadow-sm py-2 px-3 mt-2" id="memoCheckRangeAlert{{ $memo->id }}" style="display: none;">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div>
                                        <i class="fas fa-money-check-alt text-success fs-5 me-1"></i>
                                        <strong>أرقام الشيكات التي ستصدر للمذكرة (عدد {{ $memo->loans->count() }} شيك):</strong>
                                        <div class="mt-2 d-flex align-items-center gap-2 flex-wrap">
                                            <span>من شيك رقم:</span>
                                            <span class="badge bg-success font-monospace fs-6 px-2 py-1" id="memoFirstCheck{{ $memo->id }}">---</span>
                                            <span>إلى شيك رقم:</span>
                                            <span class="badge bg-primary font-monospace fs-6 px-2 py-1" id="memoLastCheck{{ $memo->id }}">---</span>
                                        </div>
                                    </div>
                                    <div class="text-end small text-muted">
                                        البنك: <strong id="memoBank{{ $memo->id }}">---</strong> | المتبقي بعد الصرف: <strong class="text-success" id="memoRemaining{{ $memo->id }}">---</strong>
                                    </div>
                                </div>
                                <div class="text-danger fw-bold small mt-2 pt-1 border-top border-success border-opacity-25">
                                    <i class="fas fa-exclamation-triangle me-1"></i> تنبيه رقابي للمتابعة والمراقبة: يرجى تحرير الشيكات الورقية بالقروض وفق هذا التسلسل الفعلي المتتالي لضمان دقة الرقابة المحاسبية والمطابقة.
                                </div>

                                <!-- حقل تحديد أرقام الشيكات من القائمة أو يدوياً -->
                                @if(fund_rule('enable_manual_check_selection', true))
                                <div class="mt-2 pt-2 border-top border-success border-opacity-25" id="memoManualCheckSection{{ $memo->id }}">
                                    <div class="row g-2 align-items-center mb-2">
                                        <div class="col-md-5">
                                            <label class="form-label small fw-bold text-dark mb-0">
                                                <i class="fas fa-list-ol me-1 text-primary"></i> اختيار أول شيك تبدأ منه المذكرة:
                                            </label>
                                        </div>
                                        <div class="col-md-4">
                                            <select id="memoStartCheckSelect{{ $memo->id }}" class="form-select form-select-sm font-monospace fw-bold text-primary" onchange="applyMemoStartCheck({{ $memo->id }}, this.value)">
                                                <option value="">-- التسلسل الآلي (أول شيك متاح) --</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="start_check_number" id="memoStartCheckNumber{{ $memo->id }}" class="form-control form-control-sm font-monospace fw-bold" placeholder="أو اكتب رقم الشيك" oninput="recalcMemoCheckRange({{ $memo->id }}, this.value, {{ $memo->loans->count() }})">
                                        </div>
                                    </div>

                                    <!-- جدول تخصيص شيك محدد لكل قرض داخل المذكرة -->
                                    <div class="mt-2 bg-white border rounded p-2">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small fw-bold text-dark"><i class="fas fa-tasks me-1 text-success"></i> تحديد رقم الشيك لكل قرض داخل المذكرة:</span>
                                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 fw-bold" onclick="fillMemoChecksSequentially({{ $memo->id }})">
                                                <i class="fas fa-sort-numeric-down me-1"></i> تعبئة متسلسلة من البداية
                                            </button>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered mb-0 align-middle text-center">
                                                <thead class="table-light small">
                                                    <tr>
                                                        <th style="width: 6%;">م</th>
                                                        <th class="text-start">اسم العضو</th>
                                                        <th style="width: 20%;">صافي الشيك</th>
                                                        <th style="width: 42%;">رقم الشيك المخصص</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($memo->loans->where('status', 'pending')->values() as $idx => $pLoan)
                                                    @php
                                                        $netAmtLoan = $pLoan->is_refinance ? ($pLoan->net_disbursed_amount ?: ($pLoan->requested_loan_amount - $pLoan->settlement_amount)) : $pLoan->requested_loan_amount;
                                                    @endphp
                                                    <tr>
                                                        <td class="small fw-bold">{{ $idx + 1 }}</td>
                                                        <td class="text-start small fw-bold">{{ $pLoan->member?->name ?? '---' }}</td>
                                                        <td class="small font-monospace fw-bold text-primary">{{ number_format((float) $netAmtLoan, 2) }}</td>
                                                        <td>
                                                            <select name="loan_checks[{{ $pLoan->id }}]"
                                                                    id="memoLoanCheckSelect_{{ $memo->id }}_{{ $pLoan->id }}"
                                                                    class="form-select form-select-sm font-monospace fw-bold memo-loan-check-select-{{ $memo->id }}"
                                                                    data-loan-index="{{ $idx }}"
                                                                    onchange="validateMemoCheckDuplicates({{ $memo->id }})">
                                                                <option value="">-- تلقائي بالتسلسل --</option>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="alert alert-danger py-1 px-2 mt-2 mb-0 small fw-bold d-none" id="memoDuplicateCheckWarn{{ $memo->id }}"></div>
                                    </div>
                                </div>
                                @else
                                <div class="mt-2 pt-2 border-top border-success border-opacity-25 text-muted small">
                                    <i class="fas fa-lock me-1 text-secondary"></i>
                                    <span class="badge bg-secondary">تسلسل آلي إلزامي وفق سياسة الصندوق</span>
                                </div>
                                @endif
                            </div>

                            <small class="text-muted d-block mt-1">يلزم توافر {{ $memo->loans->count() }} شيك متاح على الأقل.</small>
                        </div>

                        <div class="mb-3" id="bankSection{{ $memo->id }}" style="{{ $checkbooks->isNotEmpty() ? 'display: none;' : '' }}">
                            <label class="form-label fw-bold">اختر الحساب البنكي المنصرف منه:</label>
                            <select name="bank_id" class="form-select">
                                <option value="">-- البنك الرئيسي الافتراضي --</option>
                                @foreach($banks as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }} - حساب: {{ $b->account_number ?? '---' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        @if($checkbooks->isEmpty())
                            <button type="button" class="btn btn-danger fw-bold" disabled>⛔ يلزم تسجيل دفتر شيكات للاعتماد</button>
                        @elseif(!$hasEnoughChecks)
                            <button type="button" class="btn btn-warning fw-bold text-dark" disabled>⛔ أوراق الشيكات المتاحة غير كافية</button>
                        @elseif($isCreatorAndEnforced)
                            <button type="button" class="btn btn-danger fw-bold" disabled title="لا يجوز الاعتماد لنفسك وفق مبدأ الفصل بين المهام">⛔ لا يجوز الاعتماد لنفسك (مطلوب مراجع آخر)</button>
                        @else
                            <button type="submit" id="approveMemoSubmitBtn{{ $memo->id }}" class="btn btn-success fw-bold">✅ اعتماد وصرف القروض رسمياً</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- نافذة تفاصيل واستبعاد الأعضاء من المذكرة -->
    <div class="modal fade text-start" id="viewLoansModal{{ $memo->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">قروض المذكرة: {{ $memo->serial_number }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <table class="table table-bordered table-striped mb-0 text-center align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>اسم العضو</th>
                                <th>المبلغ</th>
                                <th>المدة</th>
                                <th>القسط</th>
                                @if($memo->status == 'draft') <th>إجراء</th> @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($memo->loans as $mLoan)
                            <tr>
                                <td class="fw-bold text-start ps-3">
                                    {{ $mLoan->member->name }}
                                    @if($mLoan->is_refinance)
                                        <span class="badge bg-warning text-dark ms-1" title="إعادة تمويل ومقاصة"><i class="fas fa-sync-alt me-1"></i> إعادة تمويل</span>
                                        <div class="small text-muted font-monospace">خصم تسوية قرض سابق (#{{ $mLoan->settled_loan_id }}): {{ number_format($mLoan->settlement_amount, 2) }} ج.م</div>
                                    @endif
                                </td>
                                <td class="text-danger fw-bold">
                                    {{ number_format($mLoan->requested_loan_amount, 2) }}
                                    @if($mLoan->is_refinance)
                                        <div class="small text-success fw-bold font-monospace">صافي الشيك: {{ number_format($mLoan->net_disbursed_amount ?: ($mLoan->requested_loan_amount - $mLoan->settlement_amount), 2) }} ج.م</div>
                                    @endif
                                </td>
                                <td>{{ $mLoan->duration_months }} شهر</td>
                                <td>{{ number_format($mLoan->monthly_installment, 2) }}</td>
                                @if($memo->status == 'draft')
                                <td>
                                    <form action="{{ route('loans.memos.loans.remove', $mLoan->id) }}" method="POST" onsubmit="return confirm('استبعاد هذا العضو وإعادته لقائمة الانتظار؟');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0">استبعاد ✕</button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr><td colspan="5" class="py-3 text-muted">لا توجد قروض في هذه المذكرة</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endforeach

<script>
    const memoAvailableChecksCache = {};

    document.getElementById('selectAll')?.addEventListener('change', function() {
        let checkboxes = document.querySelectorAll('.loan-checkbox');
        checkboxes.forEach(cb => cb.checked = this.checked);
    });

    document.addEventListener('shown.bs.modal', function(event) {
        const modal = event.target;
        const cbSelect = modal?.querySelector('.memo-checkbook-select');
        if (cbSelect && cbSelect.value) {
            const memoId = parseInt(cbSelect.getAttribute('data-memo-id') || '0', 10);
            const count = parseInt(cbSelect.getAttribute('data-loan-count') || '0', 10);
            if (memoId) {
                updateMemoCheckRange(memoId, cbSelect, count);
            }
        }
    });

    function toggleLoanPayMethod(memoId, method) {
        const checkbookSec = document.getElementById('checkbookSection' + memoId);
        const bankSec = document.getElementById('bankSection' + memoId);
        if (method === 'cheque') {
            if (checkbookSec) checkbookSec.style.display = 'block';
            if (bankSec) bankSec.style.display = 'none';
        } else {
            if (checkbookSec) checkbookSec.style.display = 'none';
            if (bankSec) bankSec.style.display = 'block';
        }
    }

    function updateMemoCheckRange(memoId, select, count) {
        const alertBox = document.getElementById('memoCheckRangeAlert' + memoId);
        if (!alertBox) return;
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) {
            alertBox.style.display = 'none';
            memoAvailableChecksCache[memoId] = [];
            populateMemoCheckSelects(memoId, []);
            return;
        }

        const first = opt.getAttribute('data-first-check') || '---';
        const last = opt.getAttribute('data-last-check') || '---';
        const bank = opt.getAttribute('data-bank') || '---';
        const avail = parseInt(opt.getAttribute('data-avail') || '0', 10);
        const rem = Math.max(0, avail - count);

        let checks = [];
        try {
            checks = JSON.parse(opt.getAttribute('data-checks') || '[]') || [];
        } catch (e) {
            checks = [];
        }
        memoAvailableChecksCache[memoId] = checks;
        populateMemoCheckSelects(memoId, checks);

        const firstEl = document.getElementById('memoFirstCheck' + memoId);
        const lastEl = document.getElementById('memoLastCheck' + memoId);
        const bankEl = document.getElementById('memoBank' + memoId);
        const remEl = document.getElementById('memoRemaining' + memoId);

        if (firstEl) firstEl.textContent = first;
        if (lastEl) lastEl.textContent = last;
        if (bankEl) bankEl.textContent = bank;
        if (remEl) remEl.textContent = rem + ' شيك';

        alertBox.style.display = 'block';
    }

    function populateMemoCheckSelects(memoId, checks) {
        const startSelect = document.getElementById('memoStartCheckSelect' + memoId);
        if (startSelect) {
            startSelect.innerHTML = '<option value="">-- التسلسل الآلي (أول شيك متاح) --</option>';
            checks.forEach((chk) => {
                const o = document.createElement('option');
                o.value = chk;
                o.textContent = `شيك رقم (${chk})`;
                startSelect.appendChild(o);
            });
        }

        const loanSelects = document.querySelectorAll('.memo-loan-check-select-' + memoId);
        loanSelects.forEach((sel, idx) => {
            sel.innerHTML = '<option value="">-- تلقائي بالتسلسل --</option>';
            checks.forEach((chk) => {
                const o = document.createElement('option');
                o.value = chk;
                o.textContent = `شيك رقم (${chk})`;
                sel.appendChild(o);
            });
            if (checks[idx]) {
                sel.value = checks[idx];
            }
        });

        validateMemoCheckDuplicates(memoId);
    }

    function findCheckStartIndex(checks, inputVal) {
        const cleaned = (inputVal || '').trim();
        if (!cleaned) return 0;
        const digits = cleaned.replace(/\D/g, '');

        let idx = checks.findIndex((c) => c === cleaned || (digits && c.replace(/\D/g, '') === digits));
        if (idx === -1 && digits) {
            idx = checks.findIndex((c) => {
                const cd = c.replace(/\D/g, '');
                return digits.length < cd.length && cd.endsWith(digits);
            });
        }
        return idx;
    }

    function applyMemoStartCheck(memoId, selectedValue) {
        const input = document.getElementById('memoStartCheckNumber' + memoId);
        if (input) input.value = selectedValue || '';
        const cbSelect = document.getElementById('memoCheckbookSelect' + memoId);
        const count = parseInt(cbSelect?.getAttribute('data-loan-count') || '1', 10);
        recalcMemoCheckRange(memoId, selectedValue, count);
        fillMemoChecksSequentially(memoId);
    }

    function fillMemoChecksSequentially(memoId) {
        const checks = memoAvailableChecksCache[memoId] || [];
        if (!checks.length) return;

        const startInput = document.getElementById('memoStartCheckNumber' + memoId);
        const startVal = startInput ? startInput.value : '';
        let startIdx = findCheckStartIndex(checks, startVal);
        if (startIdx < 0) startIdx = 0;

        const loanSelects = document.querySelectorAll('.memo-loan-check-select-' + memoId);
        loanSelects.forEach((sel, i) => {
            const targetCheck = checks[startIdx + i] || '';
            sel.value = targetCheck;
        });

        validateMemoCheckDuplicates(memoId);
    }

    function recalcMemoCheckRange(memoId, startNum, loanCount) {
        const firstEl = document.getElementById('memoFirstCheck' + memoId);
        const lastEl = document.getElementById('memoLastCheck' + memoId);
        const startSelect = document.getElementById('memoStartCheckSelect' + memoId);
        if (!firstEl || !lastEl) return;

        const checks = memoAvailableChecksCache[memoId] || [];
        const cleaned = (startNum || '').trim();
        if (!cleaned && checks.length) {
            firstEl.textContent = checks[0] || '---';
            lastEl.textContent = checks[Math.max(0, Math.min(loanCount, checks.length) - 1)] || '---';
            if (startSelect) startSelect.value = '';
            return;
        }

        if (checks.length) {
            const idx = findCheckStartIndex(checks, cleaned);
            if (idx >= 0) {
                firstEl.textContent = checks[idx];
                const endIdx = Math.min(idx + parseInt(loanCount, 10) - 1, checks.length - 1);
                lastEl.textContent = checks[endIdx] || '---';
                if (startSelect) startSelect.value = checks[idx];
                fillMemoChecksSequentially(memoId);
                return;
            }
        }

        const digits = cleaned.replace(/\D/g, '');
        if (digits) {
            const start = parseInt(digits, 10);
            const end = start + parseInt(loanCount, 10) - 1;
            firstEl.textContent = start;
            lastEl.textContent = end;
        }
    }

    function validateMemoCheckDuplicates(memoId) {
        const loanSelects = document.querySelectorAll('.memo-loan-check-select-' + memoId);
        const warn = document.getElementById('memoDuplicateCheckWarn' + memoId);
        const submitBtn = document.getElementById('approveMemoSubmitBtn' + memoId);

        const seen = {};
        let duplicateVal = null;
        const picked = [];

        loanSelects.forEach((sel) => {
            const val = (sel.value || '').trim();
            if (val) {
                picked.push(val);
                if (seen[val]) {
                    duplicateVal = val;
                }
                seen[val] = true;
            }
        });

        if (duplicateVal) {
            if (warn) {
                warn.textContent = `تنبيه: تم تكرار رقم الشيك (${duplicateVal}) لأكثر من قرض داخل نفس المذكرة. يرجى اختيار رقم شيك مستقل لكل قرض.`;
                warn.classList.remove('d-none');
            }
            if (submitBtn) submitBtn.disabled = true;
        } else {
            if (warn) {
                warn.textContent = '';
                warn.classList.add('d-none');
            }
            if (submitBtn) submitBtn.disabled = false;
        }

        const firstEl = document.getElementById('memoFirstCheck' + memoId);
        const lastEl = document.getElementById('memoLastCheck' + memoId);
        if (picked.length && firstEl && lastEl) {
            firstEl.textContent = picked[0];
            lastEl.textContent = picked[picked.length - 1];
        }
    }
</script>
@endsection
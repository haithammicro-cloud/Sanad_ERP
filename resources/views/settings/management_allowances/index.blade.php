@extends('layouts.app')

@section('content')
<div class="container-fluid py-3" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">👔 {{ system_term('accounting.management_allowances', 'بدلات ومكافآت إدارة الصندوق') }} (MGT-ALL-01)</h3>
            <p class="text-muted mb-0">إدارة البنود الثابتة والتكليفات ودفعات البدلات الشهرية للقائمين على إدارة الصندوق وفق الحوكمة المحاسبية</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#createAllowanceModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة بند بدل جديد
            </button>
            <a href="{{ route('vouchers.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-receipt me-1"></i> أوامر الدفع والسندات
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div> @endif
    @if(isset($errors) && $errors->any()) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ $errors->first() }}</div> @endif

    <div class="row g-4 mb-4">
        <!-- توليد دفعة شهرية -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-dark text-white fw-bold">
                    <i class="fas fa-calendar-plus me-2"></i> توليد دفعة بدلات شهرية جديدة
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('management-allowances.batches.generate') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">بند البدل / المكافأة <span class="text-danger">*</span></label>
                            <select name="management_allowance_id" class="form-select" required>
                                <option value="all_separate" selected>⚡ كشوفات منفصلة لكل بند (كشف وقيد وشيك مستقل لكل بند)</option>
                                <optgroup label="أو اختر بنداً محدداً لتوليد كشفه المستقل:">
                                    @foreach($allowances as $alw)
                                        <option value="{{ $alw->id }}">[{{ $alw->code }}] {{ $alw->name }} ({{ number_format($alw->amount, 2) }} ج.م)</option>
                                    @endforeach
                                </optgroup>
                            </select>
                            <div class="form-text small">فصل كامل لكل بند؛ لإصدار شيك مستقل، سند صرف مستقل، وقيد محاسبي مستقل.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">السنة المالية <span class="text-danger">*</span></label>
                            <input type="number" name="year" class="form-control" value="{{ date('Y') }}" min="1994" max="2100" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">شهر الاستحقاق <span class="text-danger">*</span></label>
                            <select name="month" class="form-select" required>
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" {{ $m == date('n') ? 'selected' : '' }}>شهر {{ $m }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">تاريخ استحقاق الصرف <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            <small class="text-muted">يجب أن يقع في فترة محاسبية سنوية مفتوحة.</small>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold mt-2">
                            <i class="fas fa-cogs me-1"></i> احتساب وتوليد دفعة البدلات
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ملخص بنود البدلات المعتمدة -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-list-alt me-2"></i>بنود البدلات والمكافآت الإدارية المعتمدة</span>
                    <span class="badge bg-light text-primary">{{ $allowances->count() }} بند</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>الكود</th>
                                    <th>اسم البند</th>
                                    <th>القيمة الافتراضية</th>
                                    <th>الدورية</th>
                                    <th>المستحقون المكلفون</th>
                                    <th>الحالة</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($allowances as $allw)
                                <tr>
                                    <td class="font-monospace fw-bold">{{ $allw->code }}</td>
                                    <td class="fw-bold text-start ps-3">{{ $allw->name }}</td>
                                    <td class="font-monospace text-primary fw-bold">{{ number_format($allw->amount, 2) }} ج.م</td>
                                    <td><span class="badge bg-secondary">{{ $allw->frequency == 'monthly' ? 'شهري' : ($allw->frequency == 'quarterly' ? 'ربع سنوي' : 'سنوي') }}</span></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-info py-0 px-2 fw-bold" data-bs-toggle="modal" data-bs-target="#assignModal{{ $allw->id }}">
                                            <i class="fas fa-users me-1"></i> ({{ $allw->assignments->count() }}) تكليفات
                                        </button>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $allw->is_active ? 'success' : 'danger' }}">{{ $allw->is_active ? 'نشط' : 'معطل' }}</span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-bs-toggle="modal" data-bs-target="#editAllowanceModal{{ $allw->id }}" title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="py-4 text-muted">لا توجد بنود بدلات إدارية مسجلة حتى الآن. انقر على "إضافة بند بدل جديد" للتأسيس.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- سجل الدفعات الشهرية الصادرة -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-history me-2"></i>سجل دفعات البدلات الإدارية الشهرية ودورة الاعتماد والصرف</span>
            <span class="badge bg-light text-dark">{{ $batches->total() }} دفعة</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 text-center">
                    <thead class="table-light">
                        <tr>
                            <th>رقم الدفعة</th>
                            <th>بند البدل / المكافأة</th>
                            <th>الشهر / السنة</th>
                            <th>تاريخ الاستحقاق</th>
                            <th>إجمالي المبلغ</th>
                            <th>عدد المستحقين</th>
                            <th>الحالة</th>
                            <th>المنشئ / المعتمد</th>
                            <th>إجراءات الحوكمة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $b)
                        <tr>
                            <td class="font-monospace fw-bold"><code>{{ $b->batch_number }}</code></td>
                            <td>
                                @if($b->managementAllowance)
                                    <span class="badge bg-primary fs-6">{{ $b->managementAllowance->name }}</span>
                                    <div class="small text-muted font-monospace">كود: {{ $b->managementAllowance->code }}</div>
                                @else
                                    <span class="badge bg-secondary fs-6">{{ $b->notes ?: 'كشف مجمع' }}</span>
                                @endif
                            </td>
                            <td class="fw-bold">{{ $b->month }} / {{ $b->year }}</td>
                            <td>{{ $b->payment_date ? $b->payment_date->format('Y-m-d') : '---' }}</td>
                            <td class="font-monospace fw-bold text-success">{{ number_format($b->total_amount, 2) }} ج.م</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-dark py-0 px-2 fw-bold" data-bs-toggle="modal" data-bs-target="#viewBatchItemsModal{{ $b->id }}" title="عرض تفاصيل المستحقين">
                                    <i class="fas fa-users me-1"></i> {{ $b->recipients_count }}
                                </button>
                            </td>
                            <td>
                                <span class="badge {{ $b->status == 'approved' ? 'bg-success' : ($b->status == 'paid' ? 'bg-primary' : 'bg-warning text-dark') }} fs-6">
                                    {{ $b->status == 'paid' ? 'تم الصرف والقيد' : ($b->status == 'approved' ? 'معتمدة للصرف' : 'قيد الاعتماد') }}
                                </span>
                            </td>
                            <td class="small">
                                المنشئ: {{ $b->creator->name ?? '---' }} <br>
                                المعتمد: {{ $b->approver->name ?? 'في الانتظار' }}
                            </td>
                            <td>
                                <div class="d-flex justify-content-center gap-1">
                                    <!-- زر طباعة كشف المستحقين دائماً متاح -->
                                    <a href="{{ route('management-allowances.batches.print', $b->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2 fw-bold" title="طباعة كشف المستحقين الرسمي والتوقيعات">
                                        <i class="fas fa-print me-1"></i> كشف المستحقين
                                    </a>

                                    @if($b->status == 'submitted')
                                        @can('settings.rules.manage')
                                        @php
                                            $isMakerChecker = app(\App\Services\FundConfigService::class)->isMakerCheckerEnforced();
                                            $isCreatorBlocked = $isMakerChecker && (auth()->id() == $b->created_by);
                                        @endphp
                                        <form action="{{ route('management-allowances.batches.approve', $b->id) }}" method="POST" onsubmit="return confirm('تأكيد اعتماد هذه الدفعة الشهرية للصرف؟');" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success fw-bold py-0 px-2" {{ $isCreatorBlocked ? 'disabled title="لا يجوز للمنشئ اعتماد الدفعة عند تفعيل الفصل بين المهام"' : 'title="اعتماد الدفعة وإحالتها للصرف"' }}>
                                                <i class="fas fa-check"></i> اعتماد
                                            </button>
                                        </form>

                                        <form action="{{ route('management-allowances.batches.destroy', $b->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من إلغاء وحذف هذه الدفعة المسودة؟');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger fw-bold py-0 px-2" title="إلغاء وحذف الدفعة المسودة">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    @elseif($b->status == 'approved')
                                        @can('financial.post')
                                        <button type="button" class="btn btn-sm btn-primary fw-bold py-0 px-2" data-bs-toggle="modal" data-bs-target="#payBatchModal{{ $b->id }}" title="صرف الدفعة وإصدار سند الصرف والقيد">
                                            <i class="fas fa-hand-holding-usd me-1"></i> صرف
                                        </button>
                                        @endcan
                                    @elseif($b->status == 'paid')
                                        @if($b->voucher)
                                            <a href="{{ route('vouchers.print', $b->voucher_id) }}" target="_blank" class="btn btn-sm btn-success py-0 px-2 fw-bold" title="طباعة سند الصرف المحاسبي">
                                                <i class="fas fa-file-invoice-dollar me-1"></i> سند #{{ $b->voucher->voucher_number }}
                                            </a>
                                        @endif
                                    @endif
                                </div>

                                <!-- نافذة عرض تفاصيل مستحقي الدفعة والتحكم في ترتيب الأسماء -->
                                <div class="modal fade text-start" id="viewBatchItemsModal{{ $b->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-dark text-white">
                                                <h5 class="modal-title fs-6"><i class="fas fa-list-ol me-2"></i>تفاصيل كشف المستحقين - دفعة [{{ $b->batch_number }}]</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('management-allowances.batches.reorder', $b->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-body p-3">
                                                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded border small flex-wrap gap-2">
                                                        <div><strong>شهر الاستحقاق:</strong> {{ $b->month }} / {{ $b->year }}</div>
                                                        <div><strong>عدد المستحقين:</strong> {{ $b->recipients_count }}</div>
                                                        <div><strong>الإجمالي:</strong> <span class="text-success fw-bold">{{ number_format($b->total_amount, 2) }} ج.م</span></div>
                                                    </div>

                                                    @php $items = $b->items_snapshot ?? []; @endphp
                                                    @can('settings.rules.manage')
                                                    @if(count($items) > 1)
                                                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2 bg-white p-2 rounded border">
                                                        <span class="small fw-bold text-muted"><i class="fas fa-sort-amount-down me-1"></i> فرز سريع أو حرك الصفوف بالأسهم ثم اضغط حفظ الترتيب:</span>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <button type="button" class="btn btn-outline-secondary" onclick="quickSortBatchTable({{ $b->id }}, 'name_asc')">
                                                                <i class="fas fa-sort-alpha-down me-1"></i> أبجدياً (أ - ي)
                                                            </button>
                                                            <button type="button" class="btn btn-outline-secondary" onclick="quickSortBatchTable({{ $b->id }}, 'amount_desc')">
                                                                <i class="fas fa-sort-numeric-down-alt me-1"></i> الأعلى مبلغاً
                                                            </button>
                                                            <button type="button" class="btn btn-outline-secondary" onclick="quickSortBatchTable({{ $b->id }}, 'amount_asc')">
                                                                <i class="fas fa-sort-numeric-down me-1"></i> الأقل مبلغاً
                                                            </button>
                                                        </div>
                                                    </div>
                                                    @endif
                                                    @endcan

                                                    <table class="table table-sm table-bordered table-striped text-center align-middle mb-0" id="batchItemsTable{{ $b->id }}">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th style="width: 45px;">م</th>
                                                                @can('settings.rules.manage')
                                                                <th style="width: 130px;">الترتيب والتحريك</th>
                                                                @endcan
                                                                <th>اسم المستحق</th>
                                                                <th>الفئة</th>
                                                                <th>بند البدل</th>
                                                                <th>المبلغ المستحق</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @forelse($items as $i => $item)
                                                            <tr class="sortable-order-row" data-name="{{ $item['recipient_name'] ?? '' }}" data-amount="{{ (float)($item['amount'] ?? 0) }}">
                                                                <td class="row-seq-num fw-bold">{{ $i + 1 }}</td>
                                                                @can('settings.rules.manage')
                                                                <td>
                                                                    <div class="d-flex align-items-center justify-content-center gap-1">
                                                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" onclick="moveSortableRow(this, -1, 'saveBatchOrderBtn{{ $b->id }}')" title="تحريك لأعلى">
                                                                            <i class="fas fa-arrow-up"></i>
                                                                        </button>
                                                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" onclick="moveSortableRow(this, 1, 'saveBatchOrderBtn{{ $b->id }}')" title="تحريك لأسفل">
                                                                            <i class="fas fa-arrow-down"></i>
                                                                        </button>
                                                                        <input type="number" name="sort_orders[{{ $i }}]" value="{{ $i + 1 }}" min="1" max="9999" class="form-control form-control-sm text-center font-monospace sort-order-input px-1" style="width: 52px;" oninput="markSortDirty('saveBatchOrderBtn{{ $b->id }}')">
                                                                    </div>
                                                                </td>
                                                                @endcan
                                                                <td class="text-end fw-bold ps-2">{{ $item['recipient_name'] ?? 'مستحق غير محدد' }}</td>
                                                                <td>
                                                                    @php
                                                                        $t = class_basename($item['assignable_type'] ?? '');
                                                                        $tLabel = match($t) {
                                                                            'FundOperator' => 'العاملون بالصندوق',
                                                                            'BoardMember' => 'مجلس الإدارة',
                                                                            'Member' => 'عضو بالهيئة',
                                                                            default => 'مكلف معتمد',
                                                                        };
                                                                    @endphp
                                                                    <span class="badge bg-secondary">{{ $tLabel }}</span>
                                                                </td>
                                                                <td>{{ $item['allowance_name'] ?? '---' }}</td>
                                                                <td class="font-monospace fw-bold text-success">{{ number_format((float)($item['amount'] ?? 0), 2) }} ج.م</td>
                                                            </tr>
                                                            @empty
                                                            <tr><td colspan="6" class="text-muted">لا توجد بيانات مسجلة.</td></tr>
                                                            @endforelse
                                                        </tbody>
                                                    </table>

                                                    @can('settings.rules.manage')
                                                    @if(count($items) > 1)
                                                    <div class="form-check form-switch mt-2 small">
                                                        <input type="hidden" name="sync_assignments" value="0">
                                                        <input class="form-check-input" type="checkbox" name="sync_assignments" value="1" id="syncAssignmentsCheck{{ $b->id }}" checked>
                                                        <label class="form-check-label fw-bold text-dark" for="syncAssignmentsCheck{{ $b->id }}">
                                                            تعميم هذا الترتيب على التكليفات الدائمة للبند والدفعات القادمة
                                                        </label>
                                                    </div>
                                                    @endif
                                                    @endcan
                                                </div>
                                                <div class="modal-footer py-2 d-flex justify-content-between flex-wrap gap-2">
                                                    <div>
                                                        @can('settings.rules.manage')
                                                        @if(count($items) > 1)
                                                        <button type="submit" id="saveBatchOrderBtn{{ $b->id }}" class="btn btn-sm btn-success fw-bold">
                                                            <i class="fas fa-save me-1"></i> حفظ ترتيب الأسماء
                                                        </button>
                                                        @endif
                                                        @endcan
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <a href="{{ route('management-allowances.batches.print', $b->id) }}" target="_blank" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-print me-1"></i> طباعة الكشف الرسمي
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- نافذة صرف الدفعة -->
                                @if($b->status == 'approved')
                                <div class="modal fade text-start" id="payBatchModal{{ $b->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">صرف دفعة البدلات رقم [{{ $b->batch_number }}]</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('management-allowances.batches.pay', $b->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-body">
                                                    <div class="alert alert-light border small mb-3">
                                                        إجمالي المبلغ المنصرف: <strong class="text-success fs-6">{{ number_format($b->total_amount, 2) }} ج.م</strong>
                                                        <br>الحساب المدين: <strong>5105 (مصروفات إدارية وعمومية - بدلات ومكافآت)</strong> | الحساب الدائن: <strong>1101 (البنك / الشيكات)</strong>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">طريقة الصرف <span class="text-danger">*</span></label>
                                                        <select name="payment_method" id="mgtPayMethod{{ $b->id }}" class="form-select fw-bold" required onchange="toggleMgtCheckbook({{ $b->id }}, this.value)">
                                                            @include('partials.payment_method_options', ['selectedCode' => 'cheque', 'showAccount' => true])
                                                        </select>
                                                    </div>

                                                    <div class="mb-3" id="mgtCheckbookGroup{{ $b->id }}">
                                                        <label class="form-label fw-bold">دفتر الشيكات النشط <span class="text-danger">*</span></label>
                                                        <select name="checkbook_id" id="mgtCheckbookId{{ $b->id }}" class="form-select fw-bold" onchange="updateMgtCheckDisplay({{ $b->id }}, this)">
                                                            @foreach($checkbooks as $cb)
                                                                @php
                                                                    $nextChk = $cb->next_check_number ?? 'غير متاح';
                                                                    $availCount = $cb->available_checks_count;
                                                                @endphp
                                                                <option value="{{ $cb->id }}"
                                                                    data-next-check="{{ $nextChk }}"
                                                                    data-bank="{{ $cb->bank->name ?? '---' }}"
                                                                    data-book="{{ $cb->book_number }}"
                                                                    data-avail="{{ $availCount }}">
                                                                    دفتر {{ $cb->book_number }} - {{ $cb->bank->name ?? '---' }} (الشيك التالي: {{ $nextChk }} | المتاح: {{ $availCount }})
                                                                </option>
                                                            @endforeach
                                                        </select>

                                                        <!-- كارت تنبيهي بارز لإظهار رقم الشيك الصادر لبدل الإدارة للمراقبة والمتابعة -->
                                                        <div class="card border-primary border-2 bg-primary bg-opacity-10 p-3 mt-2 shadow-sm rounded-3" id="mgtCheckCard{{ $b->id }}">
                                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                                <div>
                                                                    <span class="badge bg-primary fs-6 px-2 py-1 mb-1 shadow-sm">
                                                                        <i class="fas fa-barcode me-1"></i> رقم الشيك التالي المسلسل
                                                                    </span>
                                                                    <h3 class="fw-bold font-monospace text-primary mb-0" id="mgtCheckNumber{{ $b->id }}">---</h3>
                                                                </div>
                                                                <div class="text-end small">
                                                                    <div class="text-dark fw-bold" id="mgtCheckBank{{ $b->id }}">البنك: ---</div>
                                                                    <div class="text-muted" id="mgtCheckBook{{ $b->id }}">الدفتر: ---</div>
                                                                    <div class="text-success fw-bold" id="mgtCheckAvail{{ $b->id }}">المتاح: ---</div>
                                                                </div>
                                                            </div>

                                                            <!-- اختيار رقم الشيك يدوياً أو من القائمة -->
                                                            @if(fund_rule('enable_manual_check_selection', true))
                                                            <div class="row g-2 mt-2 pt-2 border-top border-primary border-opacity-25 align-items-center" id="mgtManualCheckRow{{ $b->id }}">
                                                                <div class="col-md-6">
                                                                    <label class="form-label small fw-bold text-dark mb-1">
                                                                        <i class="fas fa-list-ol me-1 text-primary"></i> اختيار الشيك من الدفتر:
                                                                    </label>
                                                                    <select name="check_number" id="mgtCheckSelect{{ $b->id }}" class="form-select form-select-sm fw-bold font-monospace text-primary" onchange="syncManualMgtCheck({{ $b->id }}, this.value)">
                                                                        <option value="">-- جاري التحميل... --</option>
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label small fw-bold text-dark mb-1">
                                                                        <i class="fas fa-keyboard me-1 text-success"></i> أو كتابة الرقم يدوياً:
                                                                    </label>
                                                                    <input type="text" name="manual_check_number" id="mgtManualCheck{{ $b->id }}" class="form-control form-control-sm font-monospace fw-bold" placeholder="مثال: 12345" oninput="syncMgtSelectFromManual({{ $b->id }}, this.value)">
                                                                </div>
                                                            </div>
                                                            @else
                                                            <div class="mt-2 pt-2 border-top border-primary border-opacity-25 text-muted small">
                                                                <i class="fas fa-lock me-1"></i> <span class="badge bg-secondary">تسلسل آلي إلزامي وفق سياسة الصندوق</span>
                                                            </div>
                                                            @endif

                                                            <div class="text-danger fw-bold small mt-2 pt-1 border-top border-primary border-opacity-25">
                                                                <i class="fas fa-exclamation-triangle me-1"></i> تنبيه رقابي للمتابعة والمراقبة: يرجى كتابة هذا الرقم الفعلي على أصل الشيك الورقي قبل الصرف لضمان التطابق التام.
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">تاريخ الصرف الفعلي <span class="text-danger">*</span></label>
                                                        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                                                    <button type="submit" class="btn btn-primary fw-bold">تأكيد الصرف وتوليد السند والقيد</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="py-4 text-muted">لا توجد دفعات بدلات شهرية منشأة حتى الآن.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($batches->hasPages())
                <div class="p-3 border-top d-flex justify-content-center">
                    {{ $batches->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- نافذة إضافة بند بدل جديد -->
<div class="modal fade text-start" id="createAllowanceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">إضافة بند بدل أو مكافأة إدارية جديدة</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('management-allowances.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">كود البدل <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace" placeholder="e.g. MGT-EXEC-01" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">مسمى البدل / المكافأة <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. بدل حضور وإدارة تنفيذي" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">القيمة الافتراضية <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control font-monospace" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">نوع البدل <span class="text-danger">*</span></label>
                            <select name="allowance_type" class="form-select" required>
                                <option value="fixed" selected>مبلغ مالي ثابت</option>
                                <option value="percentage">نسبة مئوية</option>
                                <option value="formula">معادلة حسابية</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">دورية الاستحقاق <span class="text-danger">*</span></label>
                            <select name="frequency" class="form-select" required>
                                <option value="monthly" selected>شهري</option>
                                <option value="quarterly">ربع سنوي</option>
                                <option value="annual">سنوي</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ بدء السريان <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" class="form-control" value="{{ date('Y-01-01') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ انتهاء السريان (اختياري)</label>
                            <input type="date" name="effective_to" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">الوصف والتفاصيل</label>
                            <textarea name="description" rows="2" class="form-control" placeholder="بيان قرار مجلس الإدارة الحاكم للبند..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary fw-bold">حفظ بند البدل</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- نوافذ التكليفات للبدلات -->
@foreach($allowances as $allw)
<div class="modal fade text-start" id="assignModal{{ $allw->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-dark">
                <h5 class="modal-title">تكليفات بند [{{ $allw->name }}]</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h6 class="fw-bold mb-0">المكلفون الحاليون بالبدل:</h6>
                    @can('settings.rules.manage')
                    @if($allw->assignments->count() > 1)
                    <form id="reorderAssignmentsForm{{ $allw->id }}" action="{{ route('management-allowances.assignments.reorder', $allw->id) }}" method="POST" class="d-flex align-items-center gap-2 flex-wrap">
                        @csrf
                        @method('PUT')
                        <div class="form-check form-switch mb-0 small">
                            <input type="hidden" name="sync_batches" value="0">
                            <input class="form-check-input" type="checkbox" name="sync_batches" value="1" id="syncBatchesCheck{{ $allw->id }}" checked>
                            <label class="form-check-label text-muted fw-bold" for="syncBatchesCheck{{ $allw->id }}">تحديث الكشوفات غير المصروفة</label>
                        </div>
                        <button type="submit" id="saveAssignOrderBtn{{ $allw->id }}" class="btn btn-sm btn-success fw-bold">
                            <i class="fas fa-save me-1"></i> حفظ ترتيب المستحقين وتحديث الكشوفات
                        </button>
                    </form>
                    @endif
                    @endcan
                </div>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered text-center align-middle" id="assignmentsTable{{ $allw->id }}">
                        <thead class="table-light">
                            <tr>
                                @can('settings.rules.manage')
                                <th style="width: 135px;">الترتيب</th>
                                @endcan
                                <th>المستحق / الوظيفة</th>
                                <th>نوع التكليف</th>
                                <th>القيمة المخصصة</th>
                                <th>تاريخ البدء</th>
                                <th>إجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allw->assignments as $idx => $asgn)
                            <tr class="sortable-order-row">
                                @can('settings.rules.manage')
                                <td>
                                    <div class="d-flex align-items-center justify-content-center gap-1">
                                        <span class="row-seq-num badge bg-light text-dark border font-monospace">{{ $idx + 1 }}</span>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" onclick="moveSortableRow(this, -1, 'saveAssignOrderBtn{{ $allw->id }}')" title="تحريك لأعلى">
                                            <i class="fas fa-arrow-up"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" onclick="moveSortableRow(this, 1, 'saveAssignOrderBtn{{ $allw->id }}')" title="تحريك لأسفل">
                                            <i class="fas fa-arrow-down"></i>
                                        </button>
                                        <input type="number" name="sort_orders[{{ $asgn->id }}]" form="reorderAssignmentsForm{{ $allw->id }}" value="{{ $asgn->sort_order > 0 ? $asgn->sort_order : ($idx + 1) }}" min="1" max="9999" class="form-control form-control-sm text-center font-monospace sort-order-input px-1" style="width: 50px;" oninput="markSortDirty('saveAssignOrderBtn{{ $allw->id }}')">
                                    </div>
                                </td>
                                @endcan
                                <td class="fw-bold text-start">
                                    {{ $asgn->assignable->name ?? $asgn->assignable->title ?? 'مستحق' }}
                                    @if(!empty($asgn->assignable->work_nature))
                                        <small class="text-muted d-block font-monospace">({{ $asgn->assignable->work_nature }})</small>
                                    @elseif(!empty($asgn->assignable->role))
                                        <small class="text-muted d-block font-monospace">({{ $asgn->assignable->role }})</small>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $baseType = class_basename($asgn->assignable_type);
                                        $typeBadge = match($baseType) {
                                            'FundOperator' => 'bg-primary',
                                            'BoardMember' => 'bg-dark',
                                            'Member' => 'bg-success',
                                            default => 'bg-secondary',
                                        };
                                        $typeLabel = match($baseType) {
                                            'FundOperator' => '👔 العاملون بالصندوق',
                                            'BoardMember' => '🏛️ مجلس الإدارة',
                                            'Member' => '👤 عضو بالصندوق',
                                            default => $baseType,
                                        };
                                    @endphp
                                    <span class="badge {{ $typeBadge }}">{{ $typeLabel }}</span>
                                </td>
                                <td class="font-monospace text-primary fw-bold">{{ number_format($asgn->amount_override ?? $allw->amount, 2) }} ج.م</td>
                                <td>{{ $asgn->effective_from ? $asgn->effective_from->format('Y-m-d') : '---' }}</td>
                                <td>
                                    <form action="{{ route('management-allowances.assignments.destroy', $asgn->id) }}" method="POST" onsubmit="return confirm('إلغاء هذا التكليف؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger py-0 px-2" title="إلغاء وحذف التكليف"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-muted py-3">لا يوجد مكلفون مسجلون لهذا البدل حالياً. يمكنك إضافة مكلفين من النموذج أدناه.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <hr>

                <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-user-plus me-1"></i> إضافة مكلف جديد بالبدل:</h6>
                <form action="{{ route('management-allowances.assignments.store', $allw->id) }}" method="POST">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">نوع المكلف <span class="text-danger">*</span></label>
                            <select name="assignable_type" class="form-select form-select-sm assignable-type-picker" data-id="{{ $allw->id }}" required>
                                <option value="App\Models\FundOperator" selected>👔 العاملون بالصندوق (الجهاز التنفيذي)</option>
                                <option value="App\Models\BoardMember">🏛️ عضو مجلس إدارة</option>
                                <option value="App\Models\Member">👤 عضو / موظف بالهيئة (بحث بالأعضاء)</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">اسم المستحق المكلف <span class="text-danger">*</span></label>

                            <!-- 1. قائمة العاملين بالصندوق (FundOperator) -->
                            <div class="assignable-box-{{ $allw->id }}" id="box_fund_operator_{{ $allw->id }}">
                                <select name="assignable_id" class="form-select form-select-sm select-target-{{ $allw->id }}" required>
                                    <option value="" disabled selected>-- اختر من العاملين بالصندوق --</option>
                                    @foreach($fundOperators as $fo)
                                        <option value="{{ $fo->id }}">{{ $fo->name }} ({{ $fo->work_nature ?: $fo->employment_type }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 2. قائمة أعضاء مجلس الإدارة (BoardMember) -->
                            <div class="assignable-box-{{ $allw->id }}" id="box_board_member_{{ $allw->id }}" style="display: none;">
                                <select class="form-select form-select-sm select-target-{{ $allw->id }}" disabled>
                                    <option value="" disabled selected>-- اختر من أعضاء مجلس الإدارة --</option>
                                    @foreach($boardMembers as $bm)
                                        <option value="{{ $bm->id }}">{{ $bm->name }} ({{ $bm->role ?? 'عضو مجلس إدارة' }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 3. بحث واختيار عضو بالصندوق (Member) -->
                            <div class="assignable-box-{{ $allw->id }}" id="box_member_{{ $allw->id }}" style="display: none;">
                                <div class="input-group input-group-sm mb-1">
                                    <input type="text" class="form-control member-search-kw-{{ $allw->id }}" placeholder="اكتب اسم العضو أو الرقم القومي أو الكود...">
                                    <button type="button" class="btn btn-outline-primary btn-do-member-search" data-id="{{ $allw->id }}">
                                        <i class="fas fa-search"></i> بحث
                                    </button>
                                </div>
                                <select class="form-select form-select-sm select-member-results-{{ $allw->id }}" disabled>
                                    <option value="" disabled selected>-- نتائج البحث عن الأعضاء ستظهر هنا --</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">قيمة خاصة (اختياري)</label>
                            <input type="number" step="0.01" name="amount_override" class="form-control form-control-sm" placeholder="افتراضي: {{ number_format($allw->amount, 2) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">ترتيب الظهور بالكشف</label>
                            <input type="number" name="sort_order" min="1" max="9999" class="form-control form-control-sm" value="{{ ($allw->assignments->count() ?? 0) + 1 }}" placeholder="تلقائي">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">تاريخ بدء التكليف</label>
                            <input type="date" name="effective_from" class="form-control form-control-sm" value="{{ date('Y-01-01') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">تاريخ الانتهاء (اختياري)</label>
                            <input type="date" name="effective_to" class="form-control form-control-sm">
                        </div>
                        <div class="col-12 text-end mt-3">
                            <button type="submit" class="btn btn-sm btn-success fw-bold px-4">
                                <i class="fas fa-plus-circle me-1"></i> حفظ وتثبيت التكليف
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- نافذة تعديل / حذف بند البدل -->
<div class="modal fade text-start" id="editAllowanceModal{{ $allw->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>تعديل بيانات بند [{{ $allw->name }}]</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editAllowanceForm{{ $allw->id }}" action="{{ route('management-allowances.update', $allw->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">كود البدل <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace" value="{{ $allw->code }}" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">مسمى البدل / المكافأة <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ $allw->name }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">القيمة الافتراضية <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control font-monospace" value="{{ $allw->amount }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">نوع البدل <span class="text-danger">*</span></label>
                            <select name="allowance_type" class="form-select" required>
                                <option value="fixed" {{ $allw->allowance_type === 'fixed' ? 'selected' : '' }}>مبلغ مالي ثابت</option>
                                <option value="percentage" {{ $allw->allowance_type === 'percentage' ? 'selected' : '' }}>نسبة مئوية</option>
                                <option value="formula" {{ $allw->allowance_type === 'formula' ? 'selected' : '' }}>معادلة حسابية</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">دورية الاستحقاق <span class="text-danger">*</span></label>
                            <select name="frequency" class="form-select" required>
                                <option value="monthly" {{ $allw->frequency === 'monthly' ? 'selected' : '' }}>شهري</option>
                                <option value="quarterly" {{ $allw->frequency === 'quarterly' ? 'selected' : '' }}>ربع سنوي</option>
                                <option value="annual" {{ $allw->frequency === 'annual' ? 'selected' : '' }}>سنوي</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">الحالة <span class="text-danger">*</span></label>
                            <select name="is_active" class="form-select" required>
                                <option value="1" {{ $allw->is_active ? 'selected' : '' }}>نشط</option>
                                <option value="0" {{ ! $allw->is_active ? 'selected' : '' }}>معطل</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">ترتيب البند</label>
                            <input type="number" name="sort_order" min="0" max="9999" class="form-control font-monospace" value="{{ $allw->sort_order ?? 0 }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">تاريخ بدء السريان <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" class="form-control" value="{{ $allw->effective_from ? $allw->effective_from->format('Y-m-d') : date('Y-01-01') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">تاريخ انتهاء السريان</label>
                            <input type="date" name="effective_to" class="form-control" value="{{ $allw->effective_to ? $allw->effective_to->format('Y-m-d') : '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">الوصف والتفاصيل</label>
                            <textarea name="description" rows="2" class="form-control" placeholder="بيان قرار مجلس الإدارة الحاكم للبند...">{{ $allw->description }}</textarea>
                        </div>
                    </div>
                </div>
            </form>
            <div class="modal-footer d-flex justify-content-between flex-wrap gap-2">
                <div>
                    @can('settings.rules.manage')
                    <form action="{{ route('management-allowances.destroy', $allw->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف بند [{{ $allw->name }}] نهائياً؟');" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">
                            <i class="fas fa-trash-alt me-1"></i> حذف البند
                        </button>
                    </form>
                    @endcan
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                    @can('settings.rules.manage')
                    <button type="submit" form="editAllowanceForm{{ $allw->id }}" class="btn btn-primary fw-bold">
                        <i class="fas fa-save me-1"></i> حفظ التعديلات
                    </button>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach

@push('scripts')
<script>
    // التبديل الديناميكي بين فئات المستحقين في نافذة التكليف
    document.querySelectorAll('.assignable-type-picker').forEach(select => {
        select.addEventListener('change', function() {
            const id = this.dataset.id;
            const val = this.value;

            // إخفاء كافة صناديق الاختيار وتعطيلها
            document.querySelectorAll('.assignable-box-' + id).forEach(box => {
                box.style.display = 'none';
                const sel = box.querySelector('select');
                if (sel) {
                    sel.disabled = true;
                    sel.removeAttribute('name');
                    sel.required = false;
                }
            });

            let targetBoxId, targetSelectSelector;
            if (val.includes('FundOperator')) {
                targetBoxId = 'box_fund_operator_' + id;
                targetSelectSelector = '#box_fund_operator_' + id + ' select';
            } else if (val.includes('BoardMember')) {
                targetBoxId = 'box_board_member_' + id;
                targetSelectSelector = '#box_board_member_' + id + ' select';
            } else if (val.includes('Member')) {
                targetBoxId = 'box_member_' + id;
                targetSelectSelector = '.select-member-results-' + id;
            }

            const targetBox = document.getElementById(targetBoxId);
            if (targetBox) {
                targetBox.style.display = 'block';
                const targetSel = targetBox.querySelector(targetSelectSelector);
                if (targetSel) {
                    targetSel.disabled = false;
                    targetSel.name = 'assignable_id';
                    targetSel.required = true;
                }
            }
        });
    });

    // البحث بالـ AJAX عن الأعضاء عند اختيار نوع المكلف "عضو بالصندوق"
    document.querySelectorAll('.btn-do-member-search').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const kwInput = document.querySelector('.member-search-kw-' + id);
            const resultsSelect = document.querySelector('.select-member-results-' + id);
            const kw = kwInput ? kwInput.value.trim() : '';

            if (!kw) {
                alert('يرجى كتابة اسم أو كود أو رقم قومي للبحث.');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch('{{ route("members.search.ajax") }}?q=' + encodeURIComponent(kw))
                .then(res => res.json())
                .then(data => {
                    resultsSelect.innerHTML = '';
                    if (data && data.length > 0) {
                        resultsSelect.innerHTML = '<option value="" disabled selected>-- اختر العضو المستحق (' + data.length + ' نتيجة) --</option>';
                        data.forEach(mem => {
                            const opt = document.createElement('option');
                            opt.value = mem.id;
                            opt.textContent = mem.text;
                            resultsSelect.appendChild(opt);
                        });
                        resultsSelect.name = 'assignable_id';
                        resultsSelect.disabled = false;
                        resultsSelect.required = true;
                    } else {
                        resultsSelect.innerHTML = '<option value="" disabled selected>لم يتم العثور على أي نتائج مطابقة</option>';
                    }
                })
                .catch(err => {
                    alert('تعذر البحث عن العضو.');
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-search"></i> بحث';
                });
        });
    });

    function toggleMgtCheckbook(batchId, method) {
        const group = document.getElementById('mgtCheckbookGroup' + batchId);
        if (!group) return;
        if (method === 'cheque') {
            group.style.display = 'block';
            const select = document.getElementById('mgtCheckbookId' + batchId);
            if (select) {
                select.required = true;
                updateMgtCheckDisplay(batchId, select);
            }
        } else {
            group.style.display = 'none';
            const select = document.getElementById('mgtCheckbookId' + batchId);
            if (select) select.required = false;
        }
    }

    function updateMgtCheckDisplay(batchId, select) {
        const card = document.getElementById('mgtCheckCard' + batchId);
        if (!card) return;
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) return;

        const nextCheck = opt.getAttribute('data-next-check') || '---';
        const bank = opt.getAttribute('data-bank') || '---';
        const book = opt.getAttribute('data-book') || '---';
        const avail = opt.getAttribute('data-avail') || '0';

        const numEl = document.getElementById('mgtCheckNumber' + batchId);
        const bankEl = document.getElementById('mgtCheckBank' + batchId);
        const bookEl = document.getElementById('mgtCheckBook' + batchId);
        const availEl = document.getElementById('mgtCheckAvail' + batchId);

        if (numEl) numEl.textContent = nextCheck;
        if (bankEl) bankEl.textContent = 'البنك: ' + bank;
        if (bookEl) bookEl.textContent = 'الدفتر: ' + book;
        if (availEl) availEl.textContent = 'المتاح: ' + avail + ' شيك';

        const bookId = select.value;
        if (bookId) {
            fetch(`/checkbooks/${bookId}/next-check-number?limit=100`)
                .then(r => r.json())
                .then(data => {
                    const checkSelect = document.getElementById('mgtCheckSelect' + batchId);
                    const manualRow = document.getElementById('mgtManualCheckRow' + batchId);
                    if (data.is_manual_enabled === false) {
                        if (manualRow) manualRow.style.display = 'none';
                    } else {
                        if (manualRow) manualRow.style.display = '';
                    }
                    if (checkSelect && data.available_checks) {
                        checkSelect.innerHTML = '';
                        data.available_checks.forEach((chk, idx) => {
                            const option = document.createElement('option');
                            option.value = chk.check_number;
                            option.textContent = `شيك رقم (${chk.check_number})${idx === 0 ? ' [التالي تلقائياً]' : ''}`;
                            checkSelect.appendChild(option);
                        });
                        if (checkSelect.options.length > 0) {
                            checkSelect.selectedIndex = 0;
                            syncManualMgtCheck(batchId, checkSelect.value);
                        }
                    }
                })
                .catch(() => {});
        }
    }

    function syncManualMgtCheck(batchId, val) {
        const manualInput = document.getElementById('mgtManualCheck' + batchId);
        const numEl = document.getElementById('mgtCheckNumber' + batchId);
        if (manualInput) manualInput.value = val;
        if (numEl && val) numEl.textContent = val;
    }

    function syncMgtSelectFromManual(batchId, val) {
        const checkSelect = document.getElementById('mgtCheckSelect' + batchId);
        const numEl = document.getElementById('mgtCheckNumber' + batchId);
        if (checkSelect && val) {
            for (let i = 0; i < checkSelect.options.length; i++) {
                if (checkSelect.options[i].value === val.trim()) {
                    checkSelect.selectedIndex = i;
                    break;
                }
            }
        }
        if (numEl && val) numEl.textContent = val;
    }

    function markSortDirty(saveBtnId) {
        if (!saveBtnId) return;
        const btn = document.getElementById(saveBtnId);
        if (btn) {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-warning', 'text-dark');
        }
    }

    function renumberSortableTable(tbody, saveBtnId) {
        if (!tbody) return;
        const rows = tbody.querySelectorAll('tr.sortable-order-row');
        rows.forEach((tr, idx) => {
            const seqCell = tr.querySelector('.row-seq-num');
            if (seqCell) seqCell.textContent = (idx + 1);
            const input = tr.querySelector('.sort-order-input');
            if (input) input.value = (idx + 1);
        });
        markSortDirty(saveBtnId);
    }

    function moveSortableRow(btn, dir, saveBtnId) {
        const row = btn.closest('tr');
        if (!row) return;
        const tbody = row.parentElement;
        if (!tbody) return;

        if (dir < 0 && row.previousElementSibling) {
            tbody.insertBefore(row, row.previousElementSibling);
            renumberSortableTable(tbody, saveBtnId);
        } else if (dir > 0 && row.nextElementSibling) {
            tbody.insertBefore(row.nextElementSibling, row);
            renumberSortableTable(tbody, saveBtnId);
        }
    }

    function quickSortBatchTable(batchId, mode) {
        const table = document.getElementById('batchItemsTable' + batchId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        const rows = Array.from(tbody.querySelectorAll('tr.sortable-order-row'));
        if (rows.length < 2) return;

        rows.sort((a, b) => {
            if (mode === 'name_asc') {
                const nameA = (a.dataset.name || '').trim();
                const nameB = (b.dataset.name || '').trim();
                return nameA.localeCompare(nameB, 'ar');
            }
            const amtA = parseFloat(a.dataset.amount || '0');
            const amtB = parseFloat(b.dataset.amount || '0');
            if (mode === 'amount_desc') {
                return amtB - amtA;
            }
            return amtA - amtB;
        });

        rows.forEach(tr => tbody.appendChild(tr));
        renumberSortableTable(tbody, 'saveBatchOrderBtn' + batchId);
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[id^="mgtCheckbookId"]').forEach(select => {
            const batchId = select.id.replace('mgtCheckbookId', '');
            updateMgtCheckDisplay(batchId, select);
        });
    });
</script>
@endpush
@endsection

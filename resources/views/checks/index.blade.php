@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
    <!-- الترويسة وأزرار التنقل -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fas fa-money-check text-primary me-2"></i> سجل وحركة الشيكات المصرفية
            </h2>
            <p class="text-muted mb-0">متابعة كافة الشيكات المصرفية، حالتها، استلامها وصرفها بنكياً، وإجراءات الإلغاء والاستبدال</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('checkbooks.index') }}" class="btn btn-outline-primary fw-bold">
                <i class="fas fa-book me-1"></i> إدارة دفاتر الشيكات
            </a>
            <a href="{{ route('banks.index') }}" class="btn btn-outline-secondary fw-bold">
                <i class="fas fa-university me-1"></i> الحسابات البنكية
            </a>
            <a href="{{ route('reports.checks') }}" class="btn btn-outline-info fw-bold">
                <i class="fas fa-chart-bar me-1"></i> التقرير المالي للشيكات
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold mb-4 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show fw-bold mb-4 shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- بطاقات الإحصاءات السريعة -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-primary">
                <div class="small fw-bold text-muted">إجمالي الشيكات</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($stats['total']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-success">
                <div class="small fw-bold text-muted">متاحة بالدفاتر</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ number_format($stats['available']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-warning">
                <div class="small fw-bold text-muted">محررة / مسلمة</div>
                <div class="fs-4 fw-bold text-warning mt-1">{{ number_format($stats['used']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-info">
                <div class="small fw-bold text-muted">مصروفة بنكياً</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ number_format($stats['cashed']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-danger">
                <div class="small fw-bold text-muted">ملغاة / مستبدلة</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ number_format($stats['cancelled']) }}</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6">
            <div class="card border-0 shadow-sm p-3 text-center bg-white border-top border-4 border-dark">
                <div class="small fw-bold text-muted">إجمالي المبالغ المنصرفة</div>
                <div class="fs-5 fw-bold text-dark mt-1">{{ number_format($stats['total_amount'], 2) }} <small class="fs-6">ج.م</small></div>
            </div>
        </div>
    </div>

    <!-- بطاقة البحث والتصفية -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3">
            <form action="{{ route('checks.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">بحث (رقم الشيك / اسم المستفيد / الرقم القومي)</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="ابحث برقم الشيك أو المستفيد...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">حالة الشيك</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- كل الحالات --</option>
                        <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>متاح بالدفتر</option>
                        <option value="issued" {{ request('status') == 'issued' ? 'selected' : '' }}>1. محرر (صادر)</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>2. معتمد للصرف</option>
                        <option value="handed_over" {{ request('status') == 'handed_over' ? 'selected' : '' }}>3. مسلّم للمستفيد</option>
                        <option value="bank_reviewed" {{ request('status') == 'bank_reviewed' ? 'selected' : '' }}>4. مطابق بكشف البنك</option>
                        <option value="cashed" {{ request('status') == 'cashed' ? 'selected' : '' }}>5. منصرف بنكياً</option>
                        <option value="returned" {{ request('status') == 'returned' ? 'selected' : '' }}>مردود</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>ملغي</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">البنك</label>
                    <select name="bank_id" class="form-select form-select-sm">
                        <option value="">-- كل البنوك --</option>
                        @foreach($banks as $b)
                            <option value="{{ $b->id }}" {{ request('bank_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">من تاريخ التحرير</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold">إلى تاريخ التحرير</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">
                        <i class="fas fa-search"></i> تصفية
                    </button>
                    @if(request()->hasAny(['search', 'status', 'bank_id', 'date_from', 'date_to']))
                        <a href="{{ route('checks.index') }}" class="btn btn-sm btn-outline-danger" title="إعادة تعيين"><i class="fas fa-times"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- جدول عرض الشيكات -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list me-2"></i>قائمة أوراق الشيكات المصرفية ({{ $checks->total() }} شيك)</span>
            <small class="text-white-50">عرض صفحة {{ $checks->currentPage() }} من {{ $checks->lastPage() }}</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped table-bordered mb-0 align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th style="width: 100px;">رقم الشيك</th>
                        <th>البنك ودفتر الشيكات</th>
                        <th>المستفيد والرقم القومي</th>
                        <th>المبلغ</th>
                        <th>تاريخ التحرير</th>
                        <th>حالة الشيك والتتبع</th>
                        <th>البيان / الغرض</th>
                        <th style="width: 160px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($checks as $check)
                    <tr>
                        <td class="font-monospace fw-bold fs-6 text-primary">
                            {{ $check->check_number }}
                            @if($check->original_check_id)
                                <div><span class="badge bg-info text-dark" style="font-size: 0.65rem;">بدل {{ $check->originalCheck?->check_number }}</span></div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold">{{ $check->bank->name ?? $check->checkbook?->bank_name ?? '---' }}</div>
                            <small class="text-muted">دفتر رقم: {{ $check->checkbook?->book_number ?? '---' }}</small>
                        </td>
                        <td>
                            @if($check->beneficiary_name)
                                <div class="fw-bold text-dark">{{ $check->beneficiary_name }}</div>
                                @if($check->national_id)
                                    <small class="text-muted font-monospace">{{ $check->national_id }}</small>
                                @endif
                            @else
                                <span class="text-muted fst-italic">غير مخصص (متاح)</span>
                            @endif
                        </td>
                        <td class="fw-bold {{ $check->amount > 0 ? 'text-success' : 'text-muted' }} fs-6">
                            {{ $check->amount > 0 ? number_format($check->amount, 2) . ' ج.م' : '---' }}
                        </td>
                        <td>
                            {{ $check->writing_date ? $check->writing_date->format('Y-m-d') : '---' }}
                        </td>
                        <td>
                            @php
                                $statusBadge = match($check->status) {
                                    'available'     => ['bg' => 'success', 'label' => 'متاح بالدفتر'],
                                    'issued'        => ['bg' => 'warning text-dark', 'label' => '1. محرر ومصدر'],
                                    'approved'      => ['bg' => 'primary', 'label' => '2. معتمد للصرف'],
                                    'handed_over'   => ['bg' => 'info text-dark', 'label' => '3. مسلّم للمستفيد'],
                                    'bank_reviewed' => ['bg' => 'secondary text-white', 'label' => '4. مطابق بالبنك'],
                                    'cashed'        => ['bg' => 'dark', 'label' => '5. منصرف من البنك'],
                                    'returned'      => ['bg' => 'danger bg-opacity-75', 'label' => 'مردود'],
                                    'cancelled'     => ['bg' => 'danger', 'label' => 'ملغي'],
                                    default         => ['bg' => 'secondary', 'label' => $check->status]
                                };
                            @endphp
                            <span class="badge bg-{{ $statusBadge['bg'] }} px-2 py-1">{{ $statusBadge['label'] }}</span>

                            @if($check->delivery_date)
                                <div class="small text-muted mt-1" style="font-size: 0.72rem;">تسليم: {{ $check->delivery_date->format('Y-m-d') }}</div>
                            @endif
                            @if($check->cashing_date)
                                <div class="small text-muted" style="font-size: 0.72rem;">صرف: {{ $check->cashing_date->format('Y-m-d') }}</div>
                            @endif
                        </td>
                        <td class="small">
                            @if($check->payable_type)
                                @if(str_contains($check->payable_type, 'Loan'))
                                    <span class="badge bg-light text-primary border">قرض رقم #{{ $check->payable_id }}</span>
                                @elseif(str_contains($check->payable_type, 'BenefitClaim'))
                                    <span class="badge bg-light text-success border">مطالبة ميزة #{{ $check->payable_id }}</span>
                                @else
                                    <span class="badge bg-light text-secondary border">{{ class_basename($check->payable_type) }}</span>
                                @endif
                            @else
                                <span class="text-muted">---</span>
                            @endif
                            @if($check->cancellation_reason)
                                <div class="text-danger small mt-1" style="font-size: 0.72rem;" title="{{ $check->cancellation_reason }}">
                                    سبب الإلغاء: {{ Str::limit($check->cancellation_reason, 25) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <!-- زر تتبع استلام وصرف الشيك -->
                                <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#trackModal{{ $check->id }}" title="تتبع دورة حياة الشيك">
                                    <i class="fas fa-truck-loading"></i>
                                </button>

                                @if(in_array($check->status, ['issued', 'approved', 'handed_over', 'bank_reviewed']))
                                    <!-- زر رد الشيك قبل الصرف النهائي -->
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#returnModal{{ $check->id }}" title="رد الشيك وعكس القيد">
                                        <i class="fas fa-undo-alt"></i>
                                    </button>
                                @endif

                                @if($check->status !== 'cancelled' && $check->status !== 'cashed')
                                    <!-- زر استبدال الشيك -->
                                    <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#replaceModal{{ $check->id }}" title="استبدال بشيك بديل">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <!-- زر إلغاء الشيك -->
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal{{ $check->id }}" title="إلغاء الشيك">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                @elseif($check->status === 'cancelled' && empty($check->replaced_by_check_id))
                                    <!-- زر إصدار بديل لشيك ملغي -->
                                    <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#replaceModal{{ $check->id }}" title="إصدار شيك بديل للشيك الملغي">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                @endif

                                @if($check->checkbook)
                                    <a href="{{ route('checkbooks.show', $check->checkbook) }}" class="btn btn-outline-secondary" title="عرض دفتر الشيكات">
                                        <i class="fas fa-book"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>

                    <!-- Modal: تتبع الشيك -->
                    <div class="modal fade" id="trackModal{{ $check->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form action="{{ route('checks.tracking', $check) }}" method="POST">
                                    @csrf
                                    <div class="modal-header bg-info text-white">
                                        <h5 class="modal-title fw-bold">تتبع استلام وصرف الشيك رقم ({{ $check->check_number }})</h5>
                                        <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-start">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">المستفيد:</label>
                                            <input type="text" class="form-control" value="{{ $check->beneficiary_name ?? '---' }}" disabled>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">المبلغ:</label>
                                            <input type="text" class="form-control" value="{{ number_format($check->amount, 2) }} ج.م" disabled>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">تاريخ تسليم الشيك للمستفيد:</label>
                                            <input type="date" name="delivery_date" class="form-control" value="{{ $check->delivery_date?->format('Y-m-d') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">تاريخ صرف الشيك فعلياً من البنك:</label>
                                            <input type="date" name="cashing_date" class="form-control" value="{{ $check->cashing_date?->format('Y-m-d') }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">الحالة:</label>
                                            <select name="status" class="form-select">
                                                <option value="available" {{ $check->status == 'available' ? 'selected' : '' }}>متاح</option>
                                                <option value="issued" {{ $check->status == 'issued' ? 'selected' : '' }}>محرر (صادر)</option>
                                                <option value="handed_over" {{ $check->status == 'handed_over' ? 'selected' : '' }}>تم تسليمه للمستفيد</option>
                                                <option value="bank_reviewed" {{ $check->status == 'bank_reviewed' ? 'selected' : '' }}>مطابق بكشف البنك</option>
                                                <option value="cashed" {{ $check->status == 'cashed' ? 'selected' : '' }}>تم صرفه من البنك</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                        <button type="submit" class="btn btn-info text-white fw-bold">حفظ التتبع</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal: رد الشيك قبل الصرف النهائي -->
                    @if(in_array($check->status, ['issued', 'approved', 'handed_over', 'bank_reviewed']))
                    <div class="modal fade" id="returnModal{{ $check->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form action="{{ route('checks.return', $check) }}" method="POST">
                                    @csrf
                                    <div class="modal-header bg-danger bg-opacity-75 text-white">
                                        <h5 class="modal-title fw-bold">رد الشيك رقم ({{ $check->check_number }})</h5>
                                        <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-start">
                                        <div class="alert alert-warning small fw-bold">
                                            <i class="fas fa-undo-alt me-1"></i> تنبيه: سيتم وضع الشيك في حالة "مردود" وعكس القيد المحاسبي المرتبط به وإعادة المطالبة/القرض لحالة معتمدة لإعادة استخراج شيك جديد.
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">سبب رد الشيك الإلزامي *</label>
                                            <textarea name="return_reason" class="form-control" rows="3" placeholder="اكتب سبب رد الشيك (عدم حضور العضو، خطأ في الحساب، رفض الاستلام...)" required></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                                        <button type="submit" class="btn btn-danger fw-bold">تأكيد رد الشيك وعكس القيد</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Modal: إلغاء الشيك -->
                    @if($check->status !== 'cancelled')
                    <div class="modal fade" id="cancelModal{{ $check->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form action="{{ route('checks.cancel', $check) }}" method="POST">
                                    @csrf
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title fw-bold">إلغاء الشيك رقم ({{ $check->check_number }})</h5>
                                        <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-start">
                                        <div class="alert alert-warning small fw-bold">
                                            <i class="fas fa-exclamation-triangle me-1"></i> تنبيه: سيتم وضع الشيك في حالة ملغي وتوثيق سبب الإلغاء بالسجل المالي.
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">سبب الإلغاء الإلزامي *</label>
                                            <textarea name="cancellation_reason" class="form-control" rows="3" placeholder="اكتب سبب إلغاء الشيك بالتفصيل (خطأ في الاسم، تلف الشيك، فقدانه...)" required></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                                        <button type="submit" class="btn btn-danger fw-bold">تأكيد الإلغاء</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Modal: استبدال الشيك بشيك بديل -->
                    <div class="modal fade" id="replaceModal{{ $check->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form action="{{ route('checks.replace', $check) }}" method="POST">
                                    @csrf
                                    <div class="modal-header bg-warning text-dark">
                                        <h5 class="modal-title fw-bold">استبدال الشيك رقم ({{ $check->check_number }})</h5>
                                        <button type="button" class="btn-close m-0" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-start">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">سبب الاستبدال الإلزامي *</label>
                                            <textarea name="cancellation_reason" class="form-control" rows="2" placeholder="اكتب سبب استبدال الشيك..." required></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">اختر دفتر الشيكات لصرف الشيك البديل *</label>
                                            <select name="checkbook_id" class="form-select" required>
                                                <option value="">-- اختر دفتر شيكات نشط --</option>
                                                @foreach($checkbooks as $cb)
                                                    <option value="{{ $cb->id }}" {{ $check->checkbook_id == $cb->id ? 'selected' : '' }}>
                                                        دفتر رقم {{ $cb->book_number }} - {{ $cb->bank->name ?? $cb->bank_name }} (متاح: {{ $cb->checks()->where('status', 'available')->count() }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">اسم المستفيد بالشيك البديل</label>
                                            <input type="text" name="beneficiary_name" class="form-control" value="{{ $check->beneficiary_name }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">الرقم القومي</label>
                                            <input type="text" name="national_id" class="form-control" value="{{ $check->national_id }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">تاريخ تحرير الشيك البديل</label>
                                            <input type="date" name="writing_date" class="form-control" value="{{ now()->format('Y-m-d') }}">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                        <button type="submit" class="btn btn-warning fw-bold">إصدار الشيك البديل</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fas fa-search fa-2x mb-3 d-block opacity-25"></i>
                            لا توجد شيكات تطابق معايير البحث الحالية.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($checks->hasPages())
            <div class="card-footer bg-light py-2">
                {{ $checks->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

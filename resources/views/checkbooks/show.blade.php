@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl">
    <!-- الترويسة -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-book text-primary me-2"></i>دفتر شيكات رقم ({{ $checkbook->book_number }})
            </h4>
            <span class="text-muted">
                البنك: <strong>{{ $checkbook->bank->name ?? $checkbook->bank_name }}</strong> |
                الحساب: <strong>{{ $checkbook->bank->account_number ?? $checkbook->account_number ?? '---' }}</strong>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('checkbooks.index') }}" class="btn btn-sm btn-secondary fw-bold">
                <i class="fas fa-arrow-right"></i> كل الدفاتر
            </a>
            <a href="{{ route('checkbooks.edit', $checkbook) }}" class="btn btn-sm btn-outline-primary fw-bold">
                <i class="fas fa-edit"></i> تعديل الدفتر
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ $errors->first() }}</div>
    @endif

    <!-- بطاقات الإحصاءات السريعة للدفتر -->
    @php
        $usedStatuses = ['used', 'issued', 'approved', 'handed_over', 'bank_reviewed', 'cashed'];
        $totalChecks = $checkbook->checks->count();
        $availableCount = $checkbook->checks->where('status', 'available')->count();
        $usedCount = $checkbook->checks->whereIn('status', $usedStatuses)->count();
        $cancelledCount = $checkbook->checks->where('status', 'cancelled')->count();
        $totalUsedAmount = $checkbook->checks->whereIn('status', $usedStatuses)->sum('amount');
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white p-3">
                <div class="small fw-bold opacity-75">نطاق الشيكات</div>
                <div class="fs-5 fw-bold mt-1">من {{ $checkbook->start_check_number }} إلى {{ $checkbook->end_check_number }}</div>
                <div class="small opacity-75 mt-1">إجمالي: {{ $totalChecks }} ورقة شيك</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white p-3">
                <div class="small fw-bold opacity-75">الشيكات المتاحة للصرف</div>
                <div class="fs-4 fw-bold mt-1">{{ $availableCount }} شيك</div>
                <div class="small opacity-75 mt-1">جاهزة للاعتماد في القروض والمزايا</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info text-white p-3">
                <div class="small fw-bold opacity-75">الشيكات المنصرفة</div>
                <div class="fs-4 fw-bold mt-1">{{ $usedCount }} شيك</div>
                <div class="small opacity-75 mt-1">بإجمالي: {{ number_format($totalUsedAmount, 2) }} ج.م</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white p-3">
                <div class="small fw-bold opacity-75">الشيكات الملغاة / التالفة</div>
                <div class="fs-4 fw-bold mt-1">{{ $cancelledCount }} شيك</div>
                <div class="small opacity-75 mt-1">ملغي / استبدل ببديل</div>
            </div>
        </div>
    </div>

    <!-- جدول شيكات الدفتر -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list-ol me-2"></i>أوراق شيكات الدفتر (تفصيلي)</span>
            <span class="badge bg-light text-dark">{{ $totalChecks }} شيك</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover text-center align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">م</th>
                            <th>رقم الشيك</th>
                            <th>الحالة</th>
                            <th>المستفيد</th>
                            <th>الرقم القومي / الصفة</th>
                            <th>المبلغ (ج.م)</th>
                            <th>تاريخ التحرير</th>
                            <th>تتبع الصرف والتسليم</th>
                            <th>بيان الإلغاء / البديل</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($checkbook->checks as $index => $chk)
                        @php
                            $isActiveIssuedCheck = in_array($chk->status, ['used', 'issued', 'approved', 'handed_over', 'bank_reviewed']);
                            $isDisbursedOrCashed = in_array($chk->status, ['used', 'issued', 'approved', 'handed_over', 'bank_reviewed', 'cashed']);
                            $canReplaceCancelled = ($chk->status === 'cancelled' && empty($chk->replaced_by_check_id));
                        @endphp
                        <tr class="{{ $chk->status == 'cancelled' ? 'table-danger bg-opacity-25' : ($isDisbursedOrCashed ? 'table-light' : '') }}">
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-bold fs-6 font-monospace text-primary">{{ $chk->check_number }}</td>
                            <td>
                                @if($chk->status == 'available')
                                    <span class="badge bg-success">متاح</span>
                                @elseif($chk->status == 'issued')
                                    <span class="badge bg-warning text-dark">1. محرر ومصدر (بالخزينة)</span>
                                @elseif($chk->status == 'approved')
                                    <span class="badge bg-primary">2. معتمد للصرف</span>
                                @elseif($chk->status == 'handed_over')
                                    <span class="badge bg-info text-dark">3. تم تسليمه للمستفيد</span>
                                @elseif($chk->status == 'bank_reviewed')
                                    <span class="badge bg-secondary text-white">4. مطابق بالبنك</span>
                                @elseif($chk->status == 'cashed' || $chk->status == 'used')
                                    <span class="badge bg-dark">5. تم صرفه من البنك</span>
                                @elseif($chk->status == 'returned')
                                    <span class="badge bg-danger bg-opacity-75">مردود</span>
                                @elseif($chk->status == 'cancelled')
                                    <span class="badge bg-danger">ملغي</span>
                                @else
                                    <span class="badge bg-secondary">{{ $chk->status }}</span>
                                @endif
                            </td>
                            <td class="fw-bold text-start ps-3">
                                {{ $chk->beneficiary_name ?? '---' }}
                                @if($chk->original_check_id)
                                    <br><small class="text-success fw-normal"><i class="fas fa-exchange-alt"></i> بديل عن الشيك ({{ $chk->originalCheck->check_number ?? $chk->original_check_id }})</small>
                                @endif
                            </td>
                            <td>
                                @if($chk->national_id || $chk->relationship)
                                    <small class="d-block fw-bold font-monospace">{{ $chk->national_id }}</small>
                                    <small class="text-muted">{{ $chk->relationship }}</small>
                                @else
                                    <span class="text-muted">---</span>
                                @endif
                            </td>
                            <td class="fw-bold {{ $chk->amount ? 'text-danger' : 'text-muted' }}">
                                {{ $chk->amount ? number_format($chk->amount, 2) : '---' }}
                            </td>
                            <td>{{ $chk->writing_date ? $chk->writing_date->format('Y-m-d') : '---' }}</td>
                            <td>
                                @if($isDisbursedOrCashed)
                                    <div class="small text-start ps-2">
                                        تسليم: <strong class="{{ $chk->delivery_date ? 'text-success' : 'text-muted' }}">{{ $chk->delivery_date ? $chk->delivery_date->format('Y-m-d') : 'لم يسلم' }}</strong><br>
                                        صرف: <strong class="{{ $chk->cashing_date ? 'text-primary' : 'text-muted' }}">{{ $chk->cashing_date ? $chk->cashing_date->format('Y-m-d') : 'لم يصرف' }}</strong>
                                    </div>
                                @else
                                    <span class="text-muted">---</span>
                                @endif
                            </td>
                            <td class="small text-start ps-2" style="max-width: 200px;">
                                @if($chk->status == 'cancelled')
                                    <div class="text-danger fw-bold"><i class="fas fa-ban"></i> {{ $chk->cancellation_reason ?? 'تم الإلغاء' }}</div>
                                    @if($chk->replaced_by_check_id)
                                        <div class="text-success mt-1">
                                            <i class="fas fa-check-circle"></i> الشيك البديل: 
                                            <strong>{{ $chk->replacedByCheck->check_number ?? $chk->replaced_by_check_id }}</strong>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    @if($isActiveIssuedCheck)
                                        <!-- زر تتبع الصرف والتسليم -->
                                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#trackingModal{{ $chk->id }}" title="تتبع التسليم والصرف البنكي">
                                            <i class="fas fa-calendar-check"></i>
                                        </button>
                                        <!-- زر إلغاء أو استبدال الشيك -->
                                        <button type="button" class="btn btn-outline-danger fw-bold" data-bs-toggle="modal" data-bs-target="#replaceModal{{ $chk->id }}" title="إلغاء / استبدال الشيك">
                                            <i class="fas fa-undo-alt"></i> إلغاء / استبدال
                                        </button>
                                    @elseif($canReplaceCancelled)
                                        <button type="button" class="btn btn-outline-success fw-bold" data-bs-toggle="modal" data-bs-target="#replaceModal{{ $chk->id }}" title="إصدار شيك بديل عن الشيك الملغي">
                                            <i class="fas fa-sync-alt"></i> إصدار بديل
                                        </button>
                                    @elseif($chk->status == 'available')
                                        <!-- إلغاء شيك متاح تالف -->
                                        <button type="button" class="btn btn-outline-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#voidAvailableModal{{ $chk->id }}" title="إلغاء ورقة شيك تالفة قبل التحرير">
                                            <i class="fas fa-times"></i> تلف / إلغاء
                                        </button>
                                    @elseif($chk->status == 'cashed')
                                        <span class="badge bg-secondary">مصروف نهائياً</span>
                                    @else
                                        <span class="text-muted small">تم الاستبدال</span>
                                    @endif
                                </div>

                                <!-- نافذة تتبع الصرف والتسليم -->
                                @if($isActiveIssuedCheck)
                                <div class="modal fade text-start" id="trackingModal{{ $chk->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-dark text-white">
                                                <h6 class="modal-title">تتبع شيك رقم ({{ $chk->check_number }})</h6>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('checks.tracking', $chk->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">تاريخ تسليم الشيك للمستفيد:</label>
                                                        <input type="date" name="delivery_date" class="form-control" value="{{ $chk->delivery_date ? $chk->delivery_date->format('Y-m-d') : '' }}">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">تاريخ صرف الشيك بنكياً (الخصم من الحساب):</label>
                                                        <input type="date" name="cashing_date" class="form-control" value="{{ $chk->cashing_date ? $chk->cashing_date->format('Y-m-d') : '' }}">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                    <button type="submit" class="btn btn-primary fw-bold">حفظ بيانات التتبع</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @endif

                                @if($isActiveIssuedCheck || $canReplaceCancelled)
                                <!-- نافذة إلغاء أو استبدال الشيك المنصرف -->
                                <div class="modal fade text-start" id="replaceModal{{ $chk->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                                    إلغاء أو استبدال شيك رقم ({{ $chk->check_number }})
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="alert alert-warning">
                                                    <strong>بيانات الشيك الحالي:</strong><br>
                                                    المستفيد: <strong>{{ $chk->beneficiary_name }}</strong> | المبلغ: <strong>{{ number_format($chk->amount, 2) }} ج.م</strong> | المحرر بتاريخ: <strong>{{ $chk->writing_date ? $chk->writing_date->format('Y-m-d') : '---' }}</strong>
                                                </div>

                                                <!-- التبويبات: خيار إلغاء فقط أو إلغاء وإصدار بديل -->
                                                <ul class="nav nav-tabs mb-3" id="tabCheck{{ $chk->id }}" role="tablist">
                                                    <li class="nav-item">
                                                        <button class="nav-link active fw-bold text-success" id="replace-tab-{{ $chk->id }}" data-bs-toggle="tab" data-bs-target="#replacePane{{ $chk->id }}" type="button" role="tab">
                                                            🔄 {{ $canReplaceCancelled ? 'إصدار شيك بديل للشيك الملغي' : 'إلغاء وإصدار شيك بديل فوراً (موصى به)' }}
                                                        </button>
                                                    </li>
                                                    @if($isActiveIssuedCheck)
                                                    <li class="nav-item">
                                                        <button class="nav-link fw-bold text-danger" id="cancel-tab-{{ $chk->id }}" data-bs-toggle="tab" data-bs-target="#cancelPane{{ $chk->id }}" type="button" role="tab">
                                                            🛑 إلغاء الشيك فقط (بدون بديل)
                                                        </button>
                                                    </li>
                                                    @endif
                                                </ul>

                                                <div class="tab-content" id="tabContent{{ $chk->id }}">
                                                    <!-- قسم الاستبدال -->
                                                    <div class="tab-pane fade show active" id="replacePane{{ $chk->id }}" role="tabpanel">
                                                        <form action="{{ route('checks.replace', $chk->id) }}" method="POST">
                                                            @csrf
                                                            <div class="row g-3">
                                                                <div class="col-md-12">
                                                                    <label class="form-label fw-bold text-danger">سبب الإلغاء والاستبدال: *</label>
                                                                    <select name="cancellation_reason_preset" class="form-select form-select-sm mb-2" onchange="if(this.value) { document.getElementById('reasonReplace{{ $chk->id }}').value = this.value; }">
                                                                        <option value="">-- اختر سبباً شائعاً أو اكتب تفصيلاً أدناه --</option>
                                                                        <option value="انتهاء تاريخ صلاحية الشيك">انتهاء تاريخ صلاحية الشيك</option>
                                                                        <option value="خطأ إملائي في اسم المستفيد">خطأ إملائي في اسم المستفيد</option>
                                                                        <option value="تلف الشيك الورقي قبل الصرف">تلف الشيك الورقي قبل الصرف</option>
                                                                        <option value="فقدان أو ضياع الشيك">فقدان أو ضياع الشيك</option>
                                                                        <option value="خطأ في كتابة تفقيط أو قيمة المبلغ">خطأ في كتابة تفقيط أو قيمة المبلغ</option>
                                                                    </select>
                                                                    <textarea id="reasonReplace{{ $chk->id }}" name="cancellation_reason" class="form-control" rows="2" placeholder="اكتب سبب إلغاء الشيك هنا بالتفصيل..." required>{{ $chk->cancellation_reason }}</textarea>
                                                                </div>
                                                                <div class="col-md-12">
                                                                    @include('partials.check_replace_picker', ['check' => $chk, 'activeCheckbooks' => $activeCheckbooks, 'prefix' => 'cb'])
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-bold">تاريخ تحرير الشيك الجديد: *</label>
                                                                    <input type="date" name="writing_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-bold">الرقم القومي:</label>
                                                                    <input type="text" name="national_id" class="form-control font-monospace" maxlength="14" value="{{ $chk->national_id }}">
                                                                </div>
                                                                <div class="col-md-12">
                                                                    <label class="form-label fw-bold">اسم المستفيد بالشيك الجديد (يمكن تعديله): *</label>
                                                                    <input type="text" name="beneficiary_name" class="form-control fw-bold" value="{{ $chk->beneficiary_name }}" required>
                                                                </div>
                                                                <div class="col-md-12 text-end mt-4">
                                                                    <button type="submit" class="btn btn-success fw-bold px-4">
                                                                        <i class="fas fa-check"></i> تأكيد إلغاء القديم وإصدار الشيك البديل
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </form>
                                                    </div>

                                                    @if($isActiveIssuedCheck)
                                                    <!-- قسم الإلغاء فقط -->
                                                    <div class="tab-pane fade" id="cancelPane{{ $chk->id }}" role="tabpanel">
                                                        <form action="{{ route('checks.cancel', $chk->id) }}" method="POST" onsubmit="return confirm('تأكيد إلغاء الشيك نهائياً؟');">
                                                            @csrf
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold text-danger">سبب الإلغاء النهائي: *</label>
                                                                <textarea name="cancellation_reason" class="form-control" rows="3" placeholder="اكتب سبب إلغاء الشيك بدون بديل..." required></textarea>
                                                            </div>
                                                            <div class="text-end">
                                                                <button type="submit" class="btn btn-danger fw-bold px-4">
                                                                    🛑 تأكيد إلغاء الشيك
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif

                                <!-- نافذة إلغاء شيك متاح تالف -->
                                @if($chk->status == 'available')
                                <div class="modal fade text-start" id="voidAvailableModal{{ $chk->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-warning text-dark">
                                                <h6 class="modal-title fw-bold">إلغاء ورقة شيك رقم ({{ $chk->check_number }})</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('checks.cancel', $chk->id) }}" method="POST">
                                                @csrf
                                                <div class="modal-body">
                                                    <p class="text-muted">هذا الشيك ما زال متاحاً في الدفتر ولم يُصرف. هل ترغب في اعتباره تالفاً أو ملغياً لكي لا يتم سحبه آلياً؟</p>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">سبب التلف / الإلغاء: *</label>
                                                        <input type="text" name="cancellation_reason" class="form-control" value="تلف الورقة أثناء التجهيز أو خطأ طباعة" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">تراجع</button>
                                                    <button type="submit" class="btn btn-warning fw-bold">تأكيد الإلغاء</button>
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
                            <td colspan="10" class="py-4 text-muted">لا توجد أوراق شيكات مسجلة في هذا الدفتر.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
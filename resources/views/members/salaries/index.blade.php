@extends('layouts.app')

@section('content')
<div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center" dir="rtl">
    <div>
        <h2>سجل الأجور الوظيفية: {{ $member->name }}</h2>
        <p class="text-muted mb-0">الرقم القومي: {{ $member->national_id }} | رقم الموظف: {{ $member->employee_id }}</p>
    </div>
    <a href="{{ route('members.statement', $member->id) }}" class="btn btn-secondary fw-bold px-4 shadow-sm">العودة لكشف الحساب</a>
</div>

@if(session('success'))
    <div class="alert alert-success fw-bold" dir="rtl">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger fw-bold" dir="rtl">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row" dir="rtl">
    <!-- نموذج إضافة أجر جديد -->
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white fw-bold py-3">➕ إضافة / تعديل أجر وظيفي</div>
            <div class="card-body bg-light">
                <form action="{{ route('members.salaries.store', $member->id) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold">الأجر الوظيفي الأساسي <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="basic_salary" class="form-control fw-bold text-primary" required value="{{ old('basic_salary') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">تاريخ السريان <span class="text-danger">*</span></label>
                        <!-- توحيد صيغة التاريخ لتعمل بدقة -->
                        <input type="date" name="effective_from" class="form-control" required value="{{ old('effective_from', date('Y-m-d')) }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">إلى تاريخ (انتهاء السريان)</label>
                        <input type="date" name="effective_to" class="form-control" value="{{ old('effective_to') }}" placeholder="اتركه فارغاً إذا كان سارياً">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">يُحسب تلقائياً عند إدخال أجر لاحق</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">مسمى الأجر</label>
                        <input type="text" name="reason" class="form-control" placeholder="مثل: علاوة يوليو دورية" value="{{ old('reason') }}">
                    </div>
                    <button type="submit" class="btn btn-success fw-bold w-100 py-2">💾 حفظ الأجر الجديد</button>
                </form>
            </div>
        </div>
    </div>

    <!-- جدول عرض الأجور التاريخية -->
    <div class="col-md-9">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span>أرشيف الفترات والأجور الوظيفية للعضو</span>
                <form action="{{ route('members.salaries.recalibrate', $member->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light" title="إعادة ضبط ومعايرة فترات سريان وانتهاء الأجور للعضو تلقائياً">
                        <i class="fas fa-sync-alt me-1"></i> إعادة معايرة الفترات
                    </button>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0 text-center align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>مسمى الأجر</th>
                                <th>تاريخ الاعتماد</th>
                                <th>تاريخ السريان</th>
                                <th>إلى تاريخ</th>
                                <th>الأجر الوظيفي</th>
                                <th class="d-print-none">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($salaries as $sal)
                            @php
                                // الكود الذكي: محاولة استخراج المسمى الحقيقي وتاريخ الاعتماد سواء كان فردياً أو مرتبطاً بتحديث جماعي
                                $salaryName = $sal->reason ?? $sal->notes;
                                $approvalDate = $sal->salary_date ?? $sal->created_at;
                                
                                // البحث في جدول التحديثات الجماعية لسحب المسمى الحقيقي وتاريخ الاعتماد
                                if (empty($salaryName) && !empty($sal->salary_update_id)) {
                                    $batchUpdate = \DB::table('salary_updates')->where('id', $sal->salary_update_id)->first();
                                    if ($batchUpdate) {
                                        $salaryName = $batchUpdate->name ?? $batchUpdate->title ?? $batchUpdate->reason ?? $batchUpdate->description ?? null;
                                        $approvalDate = $batchUpdate->approval_date ?? $batchUpdate->decision_date ?? $batchUpdate->date ?? $approvalDate;
                                    }
                                }
                                $salaryName = $salaryName ?: 'الاجر الوظيفي';
                                
                                // جلب تاريخ السريان الصحيح وضبط صيغته
                                $effectiveDate = $sal->effective_date ?? $sal->effective_from;
                                $effectiveDateStr = $effectiveDate ? \Carbon\Carbon::parse($effectiveDate)->format('Y-m-d') : '';
                                $effectiveToStr = $sal->effective_to ? \Carbon\Carbon::parse($sal->effective_to)->format('Y-m-d') : null;
                                $today = date('Y-m-d');
                                $isFuture = ($effectiveDateStr > $today);
                                $isCurrent = (! $isFuture) && ($effectiveToStr === null || $effectiveToStr >= $today);
                            @endphp
                            <tr class="{{ $isCurrent ? 'table-success bg-opacity-25' : ($isFuture ? 'table-warning bg-opacity-10' : '') }}">
                                <td class="fw-bold text-primary">
                                    {{ $salaryName }}
                                    @if($isCurrent)
                                        <span class="badge bg-success ms-1 px-2 py-1"><i class="fas fa-check-circle me-1"></i>الساري حالياً</span>
                                    @elseif($isFuture)
                                        <span class="badge bg-warning text-dark ms-1 px-2 py-1"><i class="fas fa-clock me-1"></i>مجدول مستقبلاً</span>
                                    @endif
                                    @if(!empty($sal->is_locked_by_settlement))
                                        <span class="badge bg-danger ms-1 px-2 py-1" title="{{ $sal->lock_reason ?? 'مجمد لصرف مطالبة ميزة تأمينية' }}">
                                            <i class="fas fa-lock me-1"></i>مجمد بصرف ميزة
                                        </span>
                                    @endif
                                    @if(method_exists($sal, 'isDerived') && $sal->isDerived())
                                        <div class="mt-1">
                                            <span class="badge bg-info-subtle text-info border border-info px-2 py-1 small">
                                                <i class="fas fa-link me-1"></i>{{ $sal->derivation_label }}
                                            </span>
                                        </div>
                                    @endif
                                    @if(method_exists($sal, 'derivedSalaries') && $sal->derivedSalaries->isNotEmpty())
                                        <div class="mt-1">
                                            <span class="badge bg-light text-secondary border px-2 py-1 small" title="تعديل هذا الأجر يعيد حساب الأجور المشتقة منه تلقائياً">
                                                <i class="fas fa-sitemap me-1"></i>يرتبط به {{ $sal->derivedSalaries->count() }} أجور تابعة
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $approvalDate ? \Carbon\Carbon::parse($approvalDate)->format('Y-m-d') : '-' }}</td>
                                <td class="fw-bold">{{ $effectiveDateStr ?: '-' }}</td>
                                <td class="fw-bold">
                                    @if($isFuture)
                                        @if($effectiveToStr)
                                            <span class="text-secondary">{{ $effectiveToStr }}</span>
                                            <span class="badge bg-warning text-dark ms-1 px-2 py-1">مجدول</span>
                                        @else
                                            <span class="badge bg-warning text-dark px-3 py-2">
                                                <i class="fas fa-calendar-plus me-1"></i> ساري مستقبلاً من {{ $effectiveDateStr }}
                                            </span>
                                        @endif
                                    @elseif($isCurrent)
                                        @if($effectiveToStr)
                                            <span class="text-dark">{{ $effectiveToStr }}</span>
                                            <span class="badge bg-success ms-1 px-2 py-1">ساري حتى نهاية الفترة</span>
                                        @else
                                            <span class="badge bg-success px-3 py-2">
                                                <i class="fas fa-check-circle me-1"></i> ساري حتى الآن
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-muted">{{ $effectiveToStr }}</span>
                                    @endif
                                </td>
                                <td class="fw-bold text-success fs-6">{{ number_format($sal->basic_salary, 2) }} ج.م</td>
                                <td class="d-print-none">
                                    <div class="d-flex justify-content-center gap-1">
                                        @if(!empty($sal->is_locked_by_settlement))
                                            <button type="button" class="btn btn-sm btn-outline-secondary disabled" title="{{ $sal->lock_reason ?? 'مجمد جنائياً لصرف مطالبة' }}">
                                                <i class="fas fa-lock"></i> مجمد
                                            </button>
                                        @else
                                            <!-- زر تعديل الأجر -->
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSalaryModal{{ $sal->id }}" title="تعديل هذا الأجر وتاريخ سريانه">
                                                <i class="fas fa-edit"></i> تعديل
                                            </button>
                                            <!-- زر حذف الأجر -->
                                            <form action="{{ route('members.salaries.destroy', $sal->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا السجل للأجر الوظيفي؟');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف السجل">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    @if(empty($sal->is_locked_by_settlement))
                                    <!-- نافذة تعديل الأجر المنبثقة -->
                                    <div class="modal fade" id="editSalaryModal{{ $sal->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                                        <div class="modal-dialog">
                                            <div class="modal-content text-start" dir="rtl">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title fw-bold">✏️ تعديل الأجر الوظيفي وتاريخ السريان</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                                </div>
                                                <form action="{{ route('members.salaries.update', $sal->id) }}" method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-body text-end">
                                                        <div class="alert alert-info py-2 small mb-3">
                                                            <i class="fas fa-info-circle me-1"></i>
                                                            عند تعديل تاريخ السريان، سيتم تلقائياً تصحيح تاريخ انتهاء سريان الأجر السابق وإعادة ضبط التتابع الزمني بدقة.
                                                        </div>
                                                        @if(method_exists($sal, 'derivedSalaries') && $sal->derivedSalaries->isNotEmpty())
                                                            <div class="alert alert-warning py-2 small mb-3">
                                                                <i class="fas fa-exclamation-triangle me-1"></i>
                                                                <strong>تنبيه المعايرة الآلية:</strong> يرتبط بهذا الأجر ({{ $sal->derivedSalaries->count() }}) أجور لاحقة مشتقة منه، أي تعديل على القيمة سيعيد احتساب الأجور التابعة تلقائياً وتحديث مصفوفة العضو.
                                                            </div>
                                                        @endif
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">الأجر الوظيفي الأساسي <span class="text-danger">*</span></label>
                                                            <input type="number" step="0.01" min="0" name="basic_salary" class="form-control fw-bold" required value="{{ $sal->basic_salary }}">
                                                        </div>
                                                        <div class="row g-2 mb-3">
                                                            <div class="col-6">
                                                                <label class="form-label fw-bold">تاريخ السريان <span class="text-danger">*</span></label>
                                                                <input type="date" name="effective_from" class="form-control fw-bold border-primary" required value="{{ $effectiveDate ? \Carbon\Carbon::parse($effectiveDate)->format('Y-m-d') : date('Y-m-d') }}">
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="form-label fw-bold">إلى تاريخ (انتهاء السريان)</label>
                                                                <input type="date" name="effective_to" class="form-control" value="{{ $sal->effective_to ? \Carbon\Carbon::parse($sal->effective_to)->format('Y-m-d') : '' }}" placeholder="تلقائي">
                                                                <small class="text-muted d-block" style="font-size: 0.7rem;">يُحسب تلقائياً إذا تُرك فارغاً</small>
                                                            </div>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">مسمى الأجر أو سبب التعديل</label>
                                                            <input type="text" name="reason" class="form-control" value="{{ $sal->reason ?? $sal->notes }}">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                        <button type="submit" class="btn btn-primary fw-bold">💾 حفظ وتصحيح الفترات</button>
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
                                <td colspan="6" class="text-center py-4 text-muted">لا توجد سجلات أجور سابقة مسجلة لهذا العضو</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
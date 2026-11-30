@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl">
    
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-tags text-primary me-2"></i>أنواع وفئات السندات المالية (قبض / صرف)
            </h3>
            <p class="text-muted mb-0">التحكم الكامل في مسميات أنواع السندات وتصنيف كل نوع (قبض أو صرف) لضبط الحركات المالية والدفترية.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createTypeModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة نوع سند جديد
            </button>
            <a href="{{ route('vouchers.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                ← العودة لسجل السندات
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold shadow-sm" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger shadow-sm py-2 fw-bold">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- فلترة سريعة -->
    <div class="d-flex gap-2 mb-3">
        <a href="{{ route('voucher-types.index') }}" class="btn btn-sm {{ !request('type') ? 'btn-dark' : 'btn-outline-dark' }} fw-bold">
            الكل ({{ $types->count() }})
        </a>
        <a href="{{ route('voucher-types.index', ['type' => 'receipt']) }}" class="btn btn-sm {{ request('type') == 'receipt' ? 'btn-success' : 'btn-outline-success' }} fw-bold">
            سندات القبض ({{ $types->where('type', 'receipt')->count() }})
        </a>
        <a href="{{ route('voucher-types.index', ['type' => 'payment']) }}" class="btn btn-sm {{ request('type') == 'payment' ? 'btn-danger' : 'btn-outline-danger' }} fw-bold">
            سندات الصرف ({{ $types->where('type', 'payment')->count() }})
        </a>
    </div>

    <div class="card border-0 shadow-sm bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th class="text-start" style="width: 25%;">اسم نوع السند</th>
                            <th style="width: 15%;">طبيعة السند (قبض / صرف)</th>
                            <th style="width: 12%;">الكود / البادئة</th>
                            <th class="text-start" style="width: 20%;">الحساب المالي الافتراضي</th>
                            <th style="width: 10%;">الحالة</th>
                            <th style="width: 13%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($types as $vt)
                            <tr>
                                <td class="text-muted font-monospace">{{ $loop->iteration }}</td>
                                <td class="text-start">
                                    <div class="fw-bold text-dark fs-6">{{ $vt->name }}</div>
                                    @if($vt->description)
                                        <small class="text-muted d-block">{{ $vt->description }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($vt->type === 'receipt')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-6">
                                            <i class="fas fa-arrow-down me-1"></i> سند قبض
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 fs-6">
                                            <i class="fas fa-arrow-up me-1"></i> سند صرف
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark font-monospace border px-2 py-1">
                                        {{ $vt->code ?: '—' }}
                                    </span>
                                </td>
                                <td class="text-start">
                                    @if($vt->defaultAccount)
                                        <div class="small fw-bold text-primary font-monospace">{{ $vt->defaultAccount->code }}</div>
                                        <div class="small text-muted">{{ $vt->defaultAccount->name }}</div>
                                    @else
                                        <span class="text-muted small">— تلقائي حسب التوجيه —</span>
                                    @endif
                                </td>
                                <td>
                                    @if($vt->is_active)
                                        <span class="badge bg-success">نشط</span>
                                    @else
                                        <span class="badge bg-secondary">معطل</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-type"
                                                data-id="{{ $vt->id }}"
                                                data-name="{{ $vt->name }}"
                                                data-type="{{ $vt->type }}"
                                                data-code="{{ $vt->code }}"
                                                data-description="{{ $vt->description }}"
                                                data-account="{{ $vt->default_account_id }}"
                                                data-active="{{ $vt->is_active ? '1' : '0' }}"
                                                title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="{{ route('voucher-types.destroy', $vt) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذا النوع؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-4 text-muted">لا توجد أنواع سندات مسجلة حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal إضافة نوع سند جديد -->
<div class="modal fade" id="createTypeModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('voucher-types.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-1"></i> إضافة نوع سند مالي جديد</h5>
                    <button type="button" class="btn-close btn-close-white ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="create_name" class="form-label fw-bold">اسم نوع السند <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="create_name" class="form-control" required placeholder="مثال: إيصال توريد اشتراكات، سند تحصيل أقساط...">
                    </div>
                    <div class="mb-3">
                        <label for="create_type" class="form-label fw-bold">طبيعة السند <span class="text-danger">*</span></label>
                        <select name="type" id="create_type" class="form-select" required>
                            <option value="receipt">سند قبض (توريد / تحصيل / إيراد)</option>
                            <option value="payment">سند صرف (أمر دفع / مصروف / ميزة)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="create_code" class="form-label fw-bold">كود أو رمز تعريفي</label>
                            <input type="text" name="code" id="create_code" class="form-control font-monospace" placeholder="REC-01">
                        </div>
                        <div class="col-md-6">
                            <label for="create_account" class="form-label fw-bold">الحساب الافتراضي المقابل</label>
                            <select name="default_account_id" id="create_account" class="form-select">
                                <option value="">-- اختياري --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="create_desc" class="form-label fw-bold">الوصف أو الملاحظات</label>
                        <textarea name="description" id="create_desc" rows="2" class="form-control" placeholder="وصف استخدام هذا النوع..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="create_active" value="1" checked>
                        <label class="form-check-label fw-bold" for="create_active">مفعل ومتاح للاستخدام</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">حفظ النوع الجديد</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal تعديل نوع سند -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="editTypeForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-1"></i> تعديل نوع السند</h5>
                    <button type="button" class="btn-close btn-close-white ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label fw-bold">اسم نوع السند <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_type" class="form-label fw-bold">طبيعة السند <span class="text-danger">*</span></label>
                        <select name="type" id="edit_type" class="form-select" required>
                            <option value="receipt">سند قبض (توريد / تحصيل / إيراد)</option>
                            <option value="payment">سند صرف (أمر دفع / مصروف / ميزة)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="edit_code" class="form-label fw-bold">كود أو رمز تعريفي</label>
                            <input type="text" name="code" id="edit_code" class="form-control font-monospace">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_account" class="form-label fw-bold">الحساب الافتراضي المقابل</label>
                            <select name="default_account_id" id="edit_account" class="form-select">
                                <option value="">-- اختياري --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_desc" class="form-label fw-bold">الوصف أو الملاحظات</label>
                        <textarea name="description" id="edit_desc" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_active" value="1">
                        <label class="form-check-label fw-bold" for="edit_active">مفعل ومتاح للاستخدام</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = new bootstrap.Modal(document.getElementById('editTypeModal'));
    const editForm = document.getElementById('editTypeForm');
    const editName = document.getElementById('edit_name');
    const editType = document.getElementById('edit_type');
    const editCode = document.getElementById('edit_code');
    const editAccount = document.getElementById('edit_account');
    const editDesc = document.getElementById('edit_desc');
    const editActive = document.getElementById('edit_active');

    document.querySelectorAll('.btn-edit-type').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            editForm.action = `/voucher-types/${id}`;
            editName.value = this.dataset.name || '';
            editType.value = this.dataset.type || 'receipt';
            editCode.value = this.dataset.code || '';
            editAccount.value = this.dataset.account || '';
            editDesc.value = this.dataset.description || '';
            editActive.checked = this.dataset.active === '1';
            editModal.show();
        });
    });
});
</script>
@endsection

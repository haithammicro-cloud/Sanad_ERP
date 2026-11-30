@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl">

    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-credit-card text-primary me-2"></i>إدارة طرق الدفع والتحصيل وربطها بشجرة الحسابات
            </h3>
            <p class="text-muted mb-0">
                تحكم ديناميكي كامل في وسائل السداد والتحصيل الظاهرة بجميع شاشات الصندوق (السداد المعجل، السندات، الإجازات، والمطالبات) مع ربط كل وسيلة بحسابها المالي مباشرة.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('settings.mappings.manage')
                <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createPaymentMethodModal">
                    <i class="fas fa-plus-circle me-1"></i> إضافة طريقة دفع جديدة
                </button>
            @endcan
            <a href="{{ route('settings.index', ['tab' => 'mappings']) }}" class="btn btn-outline-dark fw-bold shadow-sm">
                <i class="fas fa-network-wired me-1"></i> الخريطة المحاسبية
            </a>
            <a href="{{ route('vouchers.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                ← سجل السندات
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

    <div class="alert alert-info border-info shadow-sm small mb-3">
        <i class="fas fa-shield-alt me-1"></i>
        <strong>ضابط التدقيق المحاسبي:</strong> الطرق الأساسية (<code>bank_transfer</code>، <code>cash</code>، <code>cheque</code>) وأي طريقة بها حركات مسجلة محمية من الحذف المادي؛ يمكنك إعادة تسميتها، تغيير الحساب الدفتري المرتبط بها، أو تعطيلها لإخفائها من الإدخال الجديد مع بقاء السجلات التاريخية سليمة 100%.
    </div>

    <div class="card border-0 shadow-sm bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 6%;">الترتيب</th>
                            <th class="text-start" style="width: 24%;">اسم طريقة الدفع (كما يظهر للمستخدم)</th>
                            <th style="width: 14%;">الكود البرمجي</th>
                            <th class="text-start" style="width: 26%;">الحساب المرتبط بشجرة الحسابات</th>
                            <th style="width: 10%;">السندات المرتبطة</th>
                            <th style="width: 8%;">الحالة</th>
                            <th style="width: 12%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($methods as $pm)
                            <tr>
                                <td class="font-monospace text-muted">{{ $pm->sort_order }}</td>
                                <td class="text-start">
                                    <div class="fw-bold text-dark fs-6">
                                        {{ $pm->name }}
                                        @if($pm->is_system)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1 small">أساسية</span>
                                        @endif
                                    </div>
                                    @if($pm->description)
                                        <small class="text-muted d-block">{{ $pm->description }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark font-monospace border px-2 py-1">{{ $pm->code }}</span>
                                </td>
                                <td class="text-start">
                                    @if($pm->account)
                                        <span class="badge bg-dark font-monospace me-1">{{ $pm->account->code }}</span>
                                        <span class="fw-bold text-dark">{{ $pm->account->name }}</span>
                                    @else
                                        <span class="badge bg-warning text-dark">تلقائي ({{ $pm->operation_key === 'default_cash' ? '1102 - الخزينة' : '1101 - البنك' }})</span>
                                    @endif
                                </td>
                                <td class="font-monospace fw-bold text-primary">{{ number_format($pm->vouchers_count) }}</td>
                                <td>
                                    @if($pm->is_active)
                                        <span class="badge bg-success">مفعلة</span>
                                    @else
                                        <span class="badge bg-secondary">معطلة</span>
                                    @endif
                                </td>
                                <td>
                                    @can('settings.mappings.manage')
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-pm"
                                                    data-id="{{ $pm->id }}"
                                                    data-name="{{ $pm->name }}"
                                                    data-code="{{ $pm->code }}"
                                                    data-account="{{ $pm->account_id }}"
                                                    data-sort="{{ $pm->sort_order }}"
                                                    data-description="{{ $pm->description }}"
                                                    data-active="{{ $pm->is_active ? '1' : '0' }}"
                                                    data-system="{{ $pm->is_system ? '1' : '0' }}"
                                                    title="تعديل">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            @if(!$pm->is_system && $pm->vouchers_count === 0)
                                                <form action="{{ route('payment-methods.destroy', $pm) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف طريقة الدفع المخصصة؟');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="محمية لكونها أساسية أو مستخدمة في سندات؛ يمكن تعطيلها من التعديل">
                                                    <i class="fas fa-lock"></i>
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted small">عرض فقط</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-4 text-muted">لا توجد طرق دفع مسجلة حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@can('settings.mappings.manage')
<!-- Modal إضافة طريقة دفع جديدة -->
<div class="modal fade" id="createPaymentMethodModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('payment-methods.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-1"></i> إضافة طريقة دفع جديدة</h5>
                    <button type="button" class="btn-close btn-close-white ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="create_pm_name" class="form-label fw-bold">اسم طريقة الدفع <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="create_pm_name" class="form-control" required placeholder="مثال: تحويل إنستاباي (InstaPay)، خصم بريد مصري...">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-7">
                            <label for="create_pm_code" class="form-label fw-bold">الكود الإنجليزي الفريد <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="create_pm_code" class="form-control font-monospace" required placeholder="instapay">
                            <small class="text-muted">حروف إنجليزية وأرقام وشرطة سفلية فقط.</small>
                        </div>
                        <div class="col-md-5">
                            <label for="create_pm_sort" class="form-label fw-bold">ترتيب العرض</label>
                            <input type="number" name="sort_order" id="create_pm_sort" class="form-control font-monospace" value="{{ ($methods->max('sort_order') ?? 3) + 1 }}" min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="create_pm_account" class="form-label fw-bold">الحساب المالي المقابل في شجرة الحسابات <span class="text-danger">*</span></label>
                        <select name="account_id" id="create_pm_account" class="form-select" required>
                            <option value="">-- اختر الحساب الدفتري --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="create_pm_desc" class="form-label fw-bold">الوصف / الملاحظات</label>
                        <textarea name="description" id="create_pm_desc" rows="2" class="form-control" placeholder="وصف مختصر للاستخدام والضوابط..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" id="create_pm_active" value="1" checked>
                        <label class="form-check-label fw-bold" for="create_pm_active">مفعلة ومتاحة في شاشات الدفع والتحصيل</label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">حفظ وربط بالحساب</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal تعديل طريقة دفع -->
<div class="modal fade" id="editPaymentMethodModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form id="editPaymentMethodForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-1"></i> تعديل طريقة الدفع والربط الحسابي</h5>
                    <button type="button" class="btn-close btn-close-white ms-0 me-auto" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_pm_name" class="form-label fw-bold">اسم طريقة الدفع <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_pm_name" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-7">
                            <label for="edit_pm_code" class="form-label fw-bold">الكود البرمجي</label>
                            <input type="text" name="code" id="edit_pm_code" class="form-control font-monospace">
                            <small class="text-muted d-none" id="edit_pm_system_hint">🔒 الكود محمي لطرق النظام الأساسية.</small>
                        </div>
                        <div class="col-md-5">
                            <label for="edit_pm_sort" class="form-label fw-bold">ترتيب العرض</label>
                            <input type="number" name="sort_order" id="edit_pm_sort" class="form-control font-monospace" min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_pm_account" class="form-label fw-bold">الحساب المالي المقابل في شجرة الحسابات <span class="text-danger">*</span></label>
                        <select name="account_id" id="edit_pm_account" class="form-select" required>
                            <option value="">-- اختر الحساب الدفتري --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_pm_desc" class="form-label fw-bold">الوصف / الملاحظات</label>
                        <textarea name="description" id="edit_pm_desc" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_pm_active" value="1">
                        <label class="form-check-label fw-bold" for="edit_pm_active">مفعلة ومتاحة للاستخدام</label>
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
    const editModal = new bootstrap.Modal(document.getElementById('editPaymentMethodModal'));
    const editForm = document.getElementById('editPaymentMethodForm');
    const editName = document.getElementById('edit_pm_name');
    const editCode = document.getElementById('edit_pm_code');
    const editSystemHint = document.getElementById('edit_pm_system_hint');
    const editSort = document.getElementById('edit_pm_sort');
    const editAccount = document.getElementById('edit_pm_account');
    const editDesc = document.getElementById('edit_pm_desc');
    const editActive = document.getElementById('edit_pm_active');

    document.querySelectorAll('.btn-edit-pm').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const isSystem = this.dataset.system === '1';
            editForm.action = `/payment-methods/${id}`;
            editName.value = this.dataset.name || '';
            editCode.value = this.dataset.code || '';
            editCode.readOnly = isSystem;
            editCode.classList.toggle('bg-light', isSystem);
            editSystemHint.classList.toggle('d-none', !isSystem);
            editSort.value = this.dataset.sort || 0;
            editAccount.value = this.dataset.account || '';
            editDesc.value = this.dataset.description || '';
            editActive.checked = this.dataset.active === '1';
            editModal.show();
        });
    });
});
</script>
@endcan
@endsection

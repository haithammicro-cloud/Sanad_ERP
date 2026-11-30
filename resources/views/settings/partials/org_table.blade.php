<div class="row g-4">
    <!-- نموذج الإضافة السريعة -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white fw-bold">إضافة {{ $title }} جديد</div>
            <div class="card-body">
                <form action="{{ route('organization.store') }}" method="POST" id="addOrgForm_{{ $type }}">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type }}">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">مسمى {{ $title }}: <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="اكتب المسمى هنا..." required maxlength="150">
                    </div>

                    @if($type === 'entity')
                    <div class="mb-3">
                        <label class="form-label fw-bold">تصنيف الجهة: <span class="text-danger">*</span></label>
                        <select name="entity_type" class="form-select" required>
                            <option value="internal">جهة داخلية (تابعة للهيئة العامة للطرق والكباري)</option>
                            <option value="external">جهة خارجية (وزارة / هيئة / مديرية أخرى - للانتداب والإعارة)</option>
                        </select>
                        <small class="text-muted x-small d-block mt-1">يحدد ما إذا كان مسموحاً بالانتداب والإعارة أو النقل الداخلي إليها.</small>
                    </div>
                    @endif

                    @if($type === 'department')
                    <div class="mb-3">
                        <label class="form-label fw-bold">الجهة التابعة لها: <span class="text-danger">*</span></label>
                        <select name="entity_id" id="addDeptEntitySelect" class="form-select" required>
                            <option value="">-- اختر الجهة التابعة لها --</option>
                            @foreach($entities as $e)
                                <option value="{{ $e->id }}">{{ $e->name }} ({{ $e->type === 'external' ? 'خارجية' : 'داخلية' }})</option>
                            @endforeach
                        </select>
                        <small class="text-muted x-small d-block mt-1">لضمان عدم ظهور هذه الإدارة إلا تحت هذه الجهة وتخصيصها لها حصراً.</small>
                    </div>
                    @endif

                    <button type="submit" class="btn btn-primary w-100 fw-bold">💾 حفظ وإضافة للقائمة</button>
                </form>
            </div>
        </div>
    </div>

    @php
        $unusedCount = $items->filter(function($i) use ($type) {
            return ($i->members_count ?? 0) == 0 && ($type !== 'entity' || ($i->departments_count ?? 0) == 0);
        })->count();
    @endphp

    <!-- جدول عرض وحذف وتعديل البنود -->
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                <div>
                    <span class="fw-bold text-secondary">قائمة {{ $title }} المعتمدة</span>
                    <span class="badge bg-secondary ms-1">{{ count($items) }}</span>
                </div>
                @if($unusedCount > 0)
                    <form action="{{ route('organization.bulk_destroy', $type) }}" method="POST" onsubmit="return confirm('تنبيه هام:\nهل أنت متأكد من رغبتك في حذف جميع بنود ({{ $title }}) غير المرتبطة بأعضاء دفعة واحدة (عدد {{ $unusedCount }} بند)؟\nلا يمكن التراجع عن هذا الإجراء.');" class="m-0">
                        @csrf
                        <input type="hidden" name="all_unused" value="1">
                        <button type="submit" class="btn btn-danger btn-sm fw-bold shadow-sm">
                            <i class="fas fa-trash-can me-1"></i> حذف غير المرتبطين دفعة واحدة ({{ $unusedCount }})
                        </button>
                    </form>
                @endif
            </div>

            @if($type === 'department')
            <!-- شريط تصفية الإدارات حسب الجهة -->
            <div class="card-header bg-white border-bottom py-2 px-3">
                <div class="row align-items-center g-2">
                    <div class="col-md-7 d-flex align-items-center gap-2">
                        <label class="form-label mb-0 fw-bold small text-secondary text-nowrap">
                            <i class="fas fa-filter text-primary me-1"></i> تصفية حسب الجهة:
                        </label>
                        <select id="filterEntityForDepts" class="form-select form-select-sm" onchange="filterOrgDepartmentsByEntity(this.value)">
                            <option value="">🌐 عرض إدارات جميع الجهات ({{ count($items) }} إدارة)</option>
                            @foreach($entities as $e)
                                <option value="{{ $e->id }}">🏢 {{ $e->name }} ({{ $e->departments_count ?? $e->departments->count() }} إدارة)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <span id="filteredDeptBadge" class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small">
                            المعروض: {{ count($items) }} إدارة
                        </span>
                    </div>
                </div>
            </div>
            @endif

            <form action="{{ route('organization.bulk_destroy', $type) }}" method="POST" id="bulkForm_{{ $type }}" onsubmit="return confirm('هل أنت متأكد من حذف البنود المحددة؟');">
                @csrf
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle text-center mb-0" id="orgTable_{{ $type }}">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" class="form-check-input" onchange="toggleSelectAllOrg('{{ $type }}', this)" title="تحديد / إلغاء تحديد الكل">
                                    </th>
                                    <th style="width: 50px;">#</th>
                                    <th class="text-start ps-3">المسمى المعتمد</th>
                                    @if($type === 'entity')
                                        <th style="width: 140px;">نوع الجهة</th>
                                    @endif
                                    @if($type === 'department')
                                        <th style="width: 220px;">الجهة التابعة لها</th>
                                    @endif
                                    <th style="width: 120px;">الأعضاء المرتبطين</th>
                                    <th style="width: 130px;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($items as $item)
                                @php
                                    $isDeletable = ($item->members_count ?? 0) == 0 && ($type !== 'entity' || ($item->departments_count ?? 0) == 0);
                                @endphp
                                <tr id="row_{{ $type }}_{{ $item->id }}" @if($type === 'department') class="org-dept-row" data-entity-id="{{ $item->entity_id ?? '' }}" @endif>
                                    <td>
                                        @if($isDeletable)
                                            <input type="checkbox" name="ids[]" value="{{ $item->id }}" class="form-check-input org-item-check-{{ $type }}" onchange="updateOrgBulkBtn('{{ $type }}')">
                                        @else
                                            <input type="checkbox" class="form-check-input" disabled title="لا يمكن حذف بند مرتبط">
                                        @endif
                                    </td>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="text-start ps-3 fw-bold">{{ $item->name }}</td>
                                    @if($type === 'entity')
                                    <td>
                                        @if($item->type === 'external')
                                            <span class="badge bg-warning text-dark"><i class="fas fa-external-link-alt me-1"></i> خارجية</span>
                                        @else
                                            <span class="badge bg-success"><i class="fas fa-building me-1"></i> داخلية</span>
                                        @endif
                                    </td>
                                    @endif
                                    @if($type === 'department')
                                    <td>
                                        @if($item->entity)
                                            <span class="badge bg-light text-dark border">
                                                <i class="fas fa-building text-primary me-1"></i>{{ $item->entity->name }}
                                                <small class="text-muted">({{ $item->entity->type === 'external' ? 'خارجية' : 'داخلية' }})</small>
                                            </span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="fas fa-exclamation-triangle me-1"></i> غير محددة</span>
                                        @endif
                                    </td>
                                    @endif
                                    <td><span class="badge {{ $item->members_count > 0 ? 'bg-primary' : 'bg-secondary' }}">{{ $item->members_count }} عضو</span></td>
                                    <td class="text-nowrap">
                                        @can('settings.organization.manage')
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 me-1" data-bs-toggle="modal" data-bs-target="#editOrgModal_{{ $type }}_{{ $item->id }}" title="تعديل هذا البند">
                                            ✏️ تعديل
                                        </button>
                                        @endcan
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" {{ !$isDeletable ? 'disabled title="لا يمكن حذف بند مرتبط بأعضاء أو إدارات"' : '' }} onclick="deleteSingleOrgItem('{{ $type }}', {{ $item->id }})">
                                            🗑️ حذف
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ $type === 'entity' || $type === 'department' ? 7 : 6 }}" class="py-4 text-muted">لا توجد بنود مسجلة بعد. أضف أول بند من النموذج الجانبي.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if(count($items) > 0)
                <div class="card-footer bg-light d-flex justify-content-between align-items-center py-2">
                    <span class="small text-muted">يمكنك تحديد عدة بنود ثم الضغط على حذف المحدد.</span>
                    <button type="submit" class="btn btn-outline-danger btn-sm fw-bold" id="bulkSelectedBtn_{{ $type }}" disabled>
                        <i class="fas fa-trash me-1"></i> حذف المحدد (0)
                    </button>
                </div>
                @endif
            </form>
        </div>
    </div>
</div>

<!-- نوافذ التعديل المنبثقة لكل بند -->
@foreach($items as $item)
<div class="modal fade text-start" id="editOrgModal_{{ $type }}_{{ $item->id }}" tabindex="-1" aria-labelledby="editOrgModalLabel_{{ $type }}_{{ $item->id }}" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title fw-bold" id="editOrgModalLabel_{{ $type }}_{{ $item->id }}">
                    <i class="fas fa-edit me-1"></i> تعديل بيانات: {{ $item->name }}
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('organization.update', ['type' => $type, 'id' => $item->id]) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">مسمى {{ $title }}: <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ $item->name }}" required maxlength="150">
                    </div>

                    @if($type === 'entity')
                    <div class="mb-3">
                        <label class="form-label fw-bold small">تصنيف الجهة: <span class="text-danger">*</span></label>
                        <select name="entity_type" class="form-select" required>
                            <option value="internal" {{ $item->type === 'internal' ? 'selected' : '' }}>جهة داخلية (تابعة للهيئة العامة للطرق والكباري)</option>
                            <option value="external" {{ $item->type === 'external' ? 'selected' : '' }}>جهة خارجية (وزارة / هيئة / مديرية أخرى - للانتداب والإعارة)</option>
                        </select>
                    </div>
                    @endif

                    @if($type === 'department')
                    <div class="mb-3">
                        <label class="form-label fw-bold small">الجهة التابعة لها: <span class="text-danger">*</span></label>
                        <select name="entity_id" class="form-select" required>
                            @foreach($entities as $e)
                                <option value="{{ $e->id }}" {{ $item->entity_id == $e->id ? 'selected' : '' }}>
                                    {{ $e->name }} ({{ $e->type === 'external' ? 'خارجية' : 'داخلية' }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted x-small d-block mt-1">تحديد الجهة التي تتبعها هذه الإدارة يضمن عدم ظهورها تحت جهات أخرى وتحديث تبعية الأعضاء المرتبطين.</small>
                    </div>
                    @endif

                    @if(($item->members_count ?? 0) > 0)
                    <div class="alert alert-info py-2 px-3 small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        مرتبط بهذا البند حالياً <strong>{{ $item->members_count }}</strong> عضواً. سيتم تحديث مسميات انتسابهم تلقائياً عند الحفظ.
                    </div>
                    @endif
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                        <i class="fas fa-save me-1"></i> حفظ التعديلات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

<!-- فرم مخفي لحذف البند الفردي -->
<form id="singleDeleteOrgForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<script>
if (typeof toggleSelectAllOrg === 'undefined') {
    function toggleSelectAllOrg(type, master) {
        document.querySelectorAll('.org-item-check-' + type).forEach(cb => {
            cb.checked = master.checked;
        });
        updateOrgBulkBtn(type);
    }

    function updateOrgBulkBtn(type) {
        const checked = document.querySelectorAll('.org-item-check-' + type + ':checked').length;
        const btn = document.getElementById('bulkSelectedBtn_' + type);
        if (btn) {
            btn.disabled = checked === 0;
            btn.innerHTML = '<i class="fas fa-trash me-1"></i> حذف المحدد (' + checked + ')';
        }
    }

    function deleteSingleOrgItem(type, id) {
        if (confirm('هل أنت متأكد من رغبتك في حذف هذا البند نهائياً؟')) {
            const form = document.getElementById('singleDeleteOrgForm');
            form.action = '{{ url("settings/organization") }}/' + type + '/' + id;
            form.submit();
        }
    }

    function filterOrgDepartmentsByEntity(entityId) {
        const rows = document.querySelectorAll('.org-dept-row');
        let count = 0;
        rows.forEach(r => {
            const rowEnt = r.getAttribute('data-entity-id');
            if (!entityId || rowEnt === entityId) {
                r.style.display = '';
                count++;
            } else {
                r.style.display = 'none';
            }
        });
        const badge = document.getElementById('filteredDeptBadge');
        if (badge) {
            badge.textContent = 'المعروض: ' + count + ' إدارة';
        }
        const sideEntitySelect = document.getElementById('addDeptEntitySelect');
        if (sideEntitySelect && entityId) {
            sideEntitySelect.value = entityId;
        }
    }
}
</script>

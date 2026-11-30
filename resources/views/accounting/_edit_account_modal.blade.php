<div class="modal fade" id="editModal{{ $account->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('accounts.update', $account->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-edit me-1"></i> تعديل بيانات الحساب: [{{ $account->code }}] {{ $account->name }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    <div class="mb-3">
                        <label class="fw-bold mb-1 text-dark">كود الحساب</label>
                        <input type="text" name="code" class="form-control font-monospace" value="{{ $account->code }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold mb-1 text-dark">اسم الحساب</label>
                        <input type="text" name="name" class="form-control" value="{{ $account->name }}" required>
                    </div>
                    <div class="p-2 mb-3 rounded bg-light border">
                        <div class="small fw-bold text-secondary mb-1">طبيعة الحساب والتصنيف:</div>
                        @php
                            $natureLabels = [
                                'asset' => ['label' => 'أصول وممتلكات — [طبيعته: مدين Debit]', 'badge' => 'bg-primary'],
                                'liability' => ['label' => 'خصوم والتزامات — [طبيعته: دائن Credit]', 'badge' => 'bg-danger'],
                                'equity' => ['label' => 'حقوق ملكية — [طبيعته: دائن Credit]', 'badge' => 'bg-warning text-dark'],
                                'revenue' => ['label' => 'إيرادات وموارد — [طبيعته: دائن Credit]', 'badge' => 'bg-success'],
                                'expense' => ['label' => 'مصروفات ومزايا — [طبيعته: مدين Debit]', 'badge' => 'bg-secondary'],
                            ];
                            $currNature = $natureLabels[$account->type] ?? ['label' => $account->type, 'badge' => 'bg-dark'];
                        @endphp
                        <span class="badge {{ $currNature['badge'] }} px-2 py-1">
                            {{ $currNature['label'] }}
                        </span>
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" id="activeSwitch{{ $account->id }}" value="1" {{ $account->is_active ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold" for="activeSwitch{{ $account->id }}">حساب مفعل (يظهر في القوائم وسندات الصرف والقبض والقيود)</label>
                    </div>
                </div>
                <div class="modal-footer bg-light d-flex justify-content-between">
                    <div>
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('هل أنت متأكد من رغبتك في حذف هذا الحساب نهائياً من الدليل المحاسبي؟\nملاحظة: النظام سيمنع الحذف إذا كانت هناك قيود مسجلة عليه حفاظاً على توازن الدفاتر.')) { document.getElementById('delete-account-form-{{ $account->id }}').submit(); }">
                            <i class="fas fa-trash-alt me-1"></i> حذف الحساب
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">إغلاق</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">تحديث الحساب</button>
                    </div>
                </div>
            </form>
            <form id="delete-account-form-{{ $account->id }}" action="{{ route('accounts.destroy', $account->id) }}" method="POST" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>
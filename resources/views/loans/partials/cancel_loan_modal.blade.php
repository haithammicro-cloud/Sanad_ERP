<div class="modal fade text-start" id="{{ $modalId }}" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title fw-bold">
                    <i class="fas fa-undo-alt me-2"></i> إلغاء صرف القرض قبل تسليم الشيك (#{{ $loan->id }})
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('loans.destroy', $loan->id) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body text-end" dir="rtl">
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <div><strong>المقترض:</strong> {{ $loan->member->name ?? '---' }}</div>
                        <div><strong>أصل القرض:</strong> <span class="font-monospace fw-bold">{{ number_format((float) ($loan->requested_loan_amount ?? $loan->amount ?? 0), 2) }} ج.م</span></div>
                        @if(!empty($checkNumberDisplay))
                            <div><strong>رقم الشيك / المرجع:</strong> <span class="font-monospace fw-bold text-primary">{{ $checkNumberDisplay }}</span> (لم يُسلّم للمستفيد بعد)</div>
                        @endif
                    </div>

                    @if(!empty($isCreatorBlocked))
                        <div class="alert alert-danger py-2 px-3 small mb-3">
                            <i class="fas fa-user-shield me-1"></i>
                            <strong>تنبيه حوكمة الفصل بين المهام (Maker-Checker):</strong>
                            أنت منشئ هذا القرض، ومبدأ الفصل بين المهام مفعّل حالياً؛ لذا لن يُسمح بتنفيذ الإلغاء من نفس الحساب إلا بواسطة مراجع آخر أو بعد إيقاف القيد مؤقتاً من
                            <a href="{{ route('settings.fund.index', ['tab' => 'loans']) }}" target="_blank" class="fw-bold text-decoration-underline">إعدادات الصندوق (تبويب القروض)</a>.
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">الإجراء المطلوب على القرض: <span class="text-danger">*</span></label>
                        <select name="cancel_mode" class="form-select form-select-sm fw-bold" required>
                            <option value="delete" selected>حذف طلب القرض وعكس القيود (لإعادة الإنشاء من البداية)</option>
                            <option value="revert_pending">عكس الصرف وإرجاع القرض لحالة الانتظار (pending) لإعادة اختيار الشيك</option>
                        </select>
                        <small class="text-muted">في الحالتين يتم عكس القيود المحاسبية بالقيد العكسي الرسمي وحذف جدول الأقساط وفك ربط المذكرة.</small>
                    </div>

                    @if(!empty($checkNumberDisplay) && !str_starts_with((string) $checkNumberDisplay, 'TRF-'))
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">مصير ورقة الشيك رقم ({{ $checkNumberDisplay }}): <span class="text-danger">*</span></label>
                        <select name="check_action" class="form-select form-select-sm fw-bold" required>
                            <option value="release" selected>إعادة الورقة كمتاحة في الدفتر (available) لإعادة استخدامها</option>
                            <option value="cancel">إعدام/إلغاء ورقة الشيك نهائياً (cancelled) إذا كُتبت ورقياً</option>
                        </select>
                    </div>
                    @else
                        <input type="hidden" name="check_action" value="cancel">
                    @endif

                    <div class="mb-2">
                        <label class="form-label fw-bold small text-dark">سبب الإلغاء / الملاحظة الرقابية:</label>
                        <input type="text" name="cancellation_reason" class="form-control form-control-sm" maxlength="500" placeholder="مثال: تراجع العميل قبل استلام الشيك أو إعادة اختبار اختيار الشيك" required>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">تراجع</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold" onclick="return confirm('تأكيد تنفيذ القيد العكسي وإلغاء معاملة صرف القرض؟');">
                        <i class="fas fa-undo-alt me-1"></i> تنفيذ الإلغاء بالقيد العكسي
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

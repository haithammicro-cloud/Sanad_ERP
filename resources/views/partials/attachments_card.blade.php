<div class="card shadow-sm border-0 bg-white mb-4" dir="rtl">
    <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
        <span>
            <i class="fas fa-paperclip text-warning me-2"></i> المرفقات والمستندات المؤيدة ({{ $model->attachments->count() }})
        </span>
        <button class="btn btn-sm btn-primary fw-bold py-1 px-3" data-bs-toggle="modal" data-bs-target="#uploadAttachmentModal">
            <i class="fas fa-upload me-1"></i> إرفاق مستند جديد
        </button>
    </div>
    <div class="card-body p-0">
        @if($model->attachments->isEmpty())
            <div class="p-3 text-center text-muted small">
                <i class="fas fa-folder-open text-secondary fs-4 d-block mb-1"></i>
                لا توجد مرفقات أو إيصالات مرتبطة بهذه العملية حتى الآن.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm mb-0 align-middle text-center" style="font-size: 0.88rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 30%; text-align: right; padding-right: 12px;">بيان المستند</th>
                            <th style="width: 15%;">نوع وحجم الملف</th>
                            <th style="width: 20%;">القائم بالرفع / التاريخ</th>
                            <th style="width: 30%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($model->attachments as $idx => $att)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="text-end pe-3 fw-bold text-dark">
                                @if($att->isPdf())
                                    <i class="fas fa-file-pdf text-danger me-1"></i>
                                @elseif($att->isImage())
                                    <i class="fas fa-file-image text-success me-1"></i>
                                @else
                                    <i class="fas fa-file-alt text-primary me-1"></i>
                                @endif
                                {{ $att->title }}
                                <br><small class="text-muted font-monospace fw-normal">{{ $att->file_name }}</small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $att->formattedSize() }}</span>
                            </td>
                            <td class="small">
                                <span class="fw-bold">{{ $att->uploader->name ?? 'مستخدم' }}</span>
                                <br><span class="text-muted font-monospace" style="font-size: 0.75rem;">{{ $att->created_at->format('Y-m-d H:i') }}</span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-center gap-1">
                                    <!-- معاينة سريعة -->
                                    <a href="{{ route('attachments.preview', $att->id) }}" target="_blank" class="btn btn-sm btn-outline-info fw-bold py-0 px-2" title="معاينة في المتصفح">
                                        <i class="fas fa-eye me-1"></i> معاينة
                                    </a>

                                    <!-- تنزيل -->
                                    <a href="{{ route('attachments.download', $att->id) }}" class="btn btn-sm btn-outline-success fw-bold py-0 px-2" title="تنزيل إلى جهازك">
                                        <i class="fas fa-download me-1"></i> تنزيل
                                    </a>

                                    <!-- حذف -->
                                    <form action="{{ route('attachments.destroy', $att->id) }}" method="POST" onsubmit="return confirm('تأكيد حذف هذا المستند المرفق نهائياً؟');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="حذف المستند">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Modal نافذة الرفع التفاعلية -->
<div class="modal fade" id="uploadAttachmentModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-end">
            <form action="{{ route('attachments.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="attachable_type" value="{{ get_class($model) }}">
                <input type="hidden" name="attachable_id" value="{{ $model->id }}">

                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title fw-bold"><i class="fas fa-paperclip me-1"></i> إضافة مستند أو إيصال مؤيد</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">بيان / اسم المستند <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" required placeholder="مثال: صورة إيصال السداد البنكي / أمر الدفع / قرار الصرف">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">اختر الملف <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control form-control-sm" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx">
                        <small class="text-muted d-block mt-1">الامتدادات المدعومة: PDF, JPG, PNG, Word, Excel (الحد الأقصى: 10 ميجابايت)</small>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                        <i class="fas fa-upload me-1"></i> رفع وحفظ المستند
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
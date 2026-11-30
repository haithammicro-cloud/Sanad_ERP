@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-archive text-primary me-2"></i>مركز الأرشيف والمستندات الإلكترونية</h4>
            <small class="text-muted">إدارة وأرشفة إيصالات السداد، أوامر الدفع، عقود القروض، والمستندات المؤيدة لكافة المعاملات</small>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-primary fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#directUploadModal">
                <i class="fas fa-cloud-upload-alt me-1"></i> أرشفة مستند جديد
            </button>
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">← لوحة القيادة</a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div> @endif

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-primary border-4">
                <small class="text-muted fw-bold d-block">إجمالي الملفات المؤرشفة</small>
                <h4 class="fw-bold text-primary mb-0 mt-1 font-monospace">{{ number_format($totalFiles) }} مستند</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-info border-4">
                <small class="text-muted fw-bold d-block">إجمالي المساحة المستخدمة</small>
                <h4 class="fw-bold text-dark mb-0 mt-1 font-monospace">{{ $totalSizeFormatted }}</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-danger border-4">
                <small class="text-muted fw-bold d-block">ملفات بصيغة PDF</small>
                <h4 class="fw-bold text-danger mb-0 mt-1 font-monospace">{{ number_format($pdfCount) }} ملف</h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-success border-4">
                <small class="text-muted fw-bold d-block">الصور والمستندات الممسوحة</small>
                <h4 class="fw-bold text-success mb-0 mt-1 font-monospace">{{ number_format($imageCount) }} صورة</h4>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3 bg-light">
        <div class="card-body p-2">
            <form method="GET" action="{{ route('attachments.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="بحث باسم المستند أو اسم الملف..." value="{{ request('search') }}">
                </div>
                <div class="col-md-4">
                    <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- تصفية بحسب القسم / المعاملة (الكل) --</option>
                        @foreach(\App\Http\Controllers\AttachmentController::ATTACHABLE_TYPES as $key => $meta)
                            <option value="{{ $key }}" {{ request('type') == $key ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-dark fw-bold px-3 w-100"><i class="fas fa-search me-1"></i> بحث وتصفية</button>
                    @if(request()->hasAny(['search', 'type']))
                        <a href="{{ route('attachments.index') }}" class="btn btn-sm btn-outline-danger fw-bold px-2" title="إلغاء التصفية"><i class="fas fa-times"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 bg-white">
        <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
            <span><i class="fas fa-folder-open me-2"></i> سجل الأرشيف الإلكتروني</span>
            <span class="badge bg-primary">{{ $attachments->total() }} مستند متاح</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm mb-0 align-middle text-center" style="font-size: 0.88rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 4%;">#</th>
                            <th style="width: 25%; text-align: right; padding-right: 12px;">بيان المستند</th>
                            <th style="width: 22%;">القسم / المعاملة المرتبطة</th>
                            <th style="width: 14%;">نوع وحجم الملف</th>
                            <th style="width: 15%;">تاريخ الرفع / المستخدم</th>
                            <th style="width: 20%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attachments as $idx => $att)
                        <tr>
                            <td>{{ $attachments->firstItem() + $idx }}</td>
                            <td class="text-end pe-3">
                                @if($att->isPdf())
                                    <i class="fas fa-file-pdf text-danger fs-5 me-1"></i>
                                @elseif($att->isImage())
                                    <i class="fas fa-file-image text-success fs-5 me-1"></i>
                                @else
                                    <i class="fas fa-file-alt text-primary fs-5 me-1"></i>
                                @endif
                                <strong class="text-dark">{{ $att->title }}</strong>
                                <br><small class="text-muted font-monospace">{{ $att->file_name }}</small>
                            </td>
                            <td>
                                @if($att->attachable_type == 'App\Models\Member')
                                    <span class="badge bg-primary mb-1">ملف عضو</span><br><small class="fw-bold">{{ $att->attachable->name ?? '---' }}</small>
                                @elseif($att->attachable_type == 'App\Models\Voucher')
                                    <span class="badge bg-success mb-1">سند / أمر دفع</span><br><small class="font-monospace fw-bold">{{ $att->attachable->voucher_number ?? '---' }}</small>
                                @elseif($att->attachable_type == 'App\Models\BenefitClaim')
                                    <span class="badge bg-info text-dark mb-1">مطالبة ميزة</span><br><small class="fw-bold">{{ $att->attachable->member->name ?? '---' }}</small>
                                @elseif($att->attachable_type == 'App\Models\Loan')
                                    <span class="badge bg-warning text-dark mb-1">ملف قرض</span><br><small class="fw-bold">{{ $att->attachable->member->name ?? '---' }}</small>
                                @else
                                    <span class="badge bg-secondary">مستند عام</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $att->formattedSize() }}</span><br><small class="text-muted font-monospace" style="font-size: 0.75rem;">{{ $att->mime_type }}</small>
                            </td>
                            <td class="small">
                                <span class="fw-bold text-dark">{{ $att->uploader->name ?? 'مدير النظام' }}</span><br><span class="text-muted font-monospace" style="font-size: 0.75rem;">{{ $att->created_at->format('Y-m-d H:i') }}</span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('attachments.preview', $att->id) }}" target="_blank" class="btn btn-sm btn-outline-info fw-bold py-0 px-2" title="معاينة في المتصفح"><i class="fas fa-eye me-1"></i> معاينة</a>
                                    <a href="{{ route('attachments.download', $att->id) }}" class="btn btn-sm btn-outline-success fw-bold py-0 px-2" title="تنزيل الملف"><i class="fas fa-download me-1"></i> تنزيل</a>
                                    <form action="{{ route('attachments.destroy', $att->id) }}" method="POST" onsubmit="return confirm('تأكيد حذف هذا المستند نهائياً من الأرشيف؟');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="حذف الملف"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-muted fw-bold">لا توجد مستندات مؤرشفة حتى الآن. يمكنك النقر على "أرشفة مستند جديد" بالأعلى لرفع أول ملف.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-2">{{ $attachments->links() }}</div>
        </div>
    </div>
</div>

<!-- Modal نافذة الأرشفة المباشرة -->
<div class="modal fade" id="directUploadModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-end">
            <form action="{{ route('attachments.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold"><i class="fas fa-cloud-upload-alt me-1"></i> أرشفة مستند مؤيد جديد</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">جهة / تصنيف المعاملة <span class="text-danger">*</span></label>
                        <select id="attachableTypeSelect" name="attachable_type" class="form-select form-select-sm" required onchange="toggleTargetSelect(this.value)">
                            @foreach(\App\Http\Controllers\AttachmentController::ATTACHABLE_TYPES as $key => $meta)
                                <option value="{{ $meta['class'] }}">{{ $meta['short_label'] }} ({{ $meta['label'] }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- اختيار العضو عبر البحث الذكي -->
                    <div class="mb-3" id="memberTargetDiv">
                        <label class="form-label fw-bold small text-dark">ابحث عن العضو <span class="text-danger">*</span></label>
                        <select name="member_target" id="memberTargetSelect" class="form-select form-select-sm select2-ajax-members" style="width: 100%;">
                            <option value="">-- ابحث بالرقم القومي، الاسم، الكود --</option>
                        </select>
                    </div>

                    <div class="mb-3 d-none" id="voucherTargetDiv">
                        <label class="form-label fw-bold small text-dark">اختر السند / أمر الدفع المرتبط <span class="text-danger">*</span></label>
                        <select name="voucher_target" id="voucherTargetSelect" class="form-select form-select-sm" style="width: 100%;">
                            <option value="">-- اختر السند --</option>
                            @foreach($vouchers as $v)
                                <option value="{{ $v->id }}">سند رقم: {{ $v->voucher_number }} ({{ number_format($v->amount, 2) }} ج.م)</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3 d-none" id="claimTargetDiv">
                        <label class="form-label fw-bold small text-dark">اختر مطالبة الميزة التأمينية <span class="text-danger">*</span></label>
                        <select name="claim_target" id="claimTargetSelect" class="form-select form-select-sm" style="width: 100%;">
                            <option value="">-- اختر المطالبة --</option>
                            @foreach($claims as $c)
                                <option value="{{ $c->id }}">مطالبة: {{ $c->member->name ?? '---' }} ({{ number_format($c->calculated_amount ?? 0, 2) }} ج.م)</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3 d-none" id="loanTargetDiv">
                        <label class="form-label fw-bold small text-dark">اختر ملف القرض / السلفة <span class="text-danger">*</span></label>
                        <select name="loan_target" id="loanTargetSelect" class="form-select form-select-sm" style="width: 100%;">
                            <option value="">-- اختر ملف القرض --</option>
                            @foreach($loans as $l)
                                <option value="{{ $l->id }}">قرض: {{ $l->member->name ?? '---' }} ({{ number_format($l->loan_amount ?? 0, 2) }} ج.م)</option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="attachable_id" id="finalAttachableId" value="">

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">بيان / اسم المستند <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" required placeholder="مثال: صورة إيصال سداد بنكي / بطاقة الرقم القومي">
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small text-dark">الملف المرفق <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control form-control-sm" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx">
                        <small class="text-muted d-block mt-1">الامتدادات: PDF, صور, Word, Excel (الحد الأقصى: 10 ميجابايت)</small>
                    </div>

                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3"><i class="fas fa-save me-1"></i> حفظ وتخزين بالأرشيف</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleTargetSelect(val) {
    const memberDiv = document.getElementById('memberTargetDiv');
    const voucherDiv = document.getElementById('voucherTargetDiv');
    const claimDiv = document.getElementById('claimTargetDiv');
    const loanDiv = document.getElementById('loanTargetDiv');
    const finalId = document.getElementById('finalAttachableId');

    memberDiv.classList.add('d-none');
    voucherDiv.classList.add('d-none');
    claimDiv.classList.add('d-none');
    loanDiv.classList.add('d-none');

    if (val === 'App\\Models\\Member' || val === 'Member' || val === 'members') {
        memberDiv.classList.remove('d-none');
        finalId.value = $('#memberTargetSelect').val() || '';
    } else if (val === 'App\\Models\\Voucher' || val === 'Voucher' || val === 'vouchers') {
        voucherDiv.classList.remove('d-none');
        finalId.value = document.getElementById('voucherTargetSelect').value || '';
    } else if (val === 'App\\Models\\BenefitClaim' || val === 'BenefitClaim' || val === 'claims') {
        claimDiv.classList.remove('d-none');
        finalId.value = document.getElementById('claimTargetSelect').value || '';
    } else if (val === 'App\\Models\\Loan' || val === 'Loan' || val === 'loans') {
        loanDiv.classList.remove('d-none');
        finalId.value = document.getElementById('loanTargetSelect').value || '';
    }
}

document.addEventListener("DOMContentLoaded", function() {
    $('#memberTargetSelect').on('change', function() {
        if(document.getElementById('attachableTypeSelect').value.includes('Member')) {
            document.getElementById('finalAttachableId').value = this.value;
        }
    });

    const voucherSelect = document.getElementById('voucherTargetSelect');
    if (voucherSelect) {
        voucherSelect.addEventListener('change', () => {
            if(document.getElementById('attachableTypeSelect').value.includes('Voucher')) {
                document.getElementById('finalAttachableId').value = voucherSelect.value;
            }
        });
    }

    const claimSelect = document.getElementById('claimTargetSelect');
    if (claimSelect) {
        claimSelect.addEventListener('change', () => {
            if(document.getElementById('attachableTypeSelect').value.includes('BenefitClaim')) {
                document.getElementById('finalAttachableId').value = claimSelect.value;
            }
        });
    }

    const loanSelect = document.getElementById('loanTargetSelect');
    if (loanSelect) {
        loanSelect.addEventListener('change', () => {
            if(document.getElementById('attachableTypeSelect').value.includes('Loan')) {
                document.getElementById('finalAttachableId').value = loanSelect.value;
            }
        });
    }
});
</script>
@endsection
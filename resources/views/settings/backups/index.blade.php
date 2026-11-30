@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    
    <!-- الترويسة الرئيسية -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-database text-primary me-2"></i>محرك النسخ الاحتياطي وأمان البيانات
            </h4>
            <small class="text-muted">حماية وتأمين سجلات وحسابات الصندوق مع إمكانية التنزيل والاسترجاع الآمن</small>
        </div>
        <div class="d-flex gap-2">
            <!-- زر إنشاء نسخة احتياطية فورية -->
            <form action="{{ route('settings.backups.create') }}" method="POST" onsubmit="return confirm('تأكيد توليد نسخة احتياطية كاملة لقاعدة البيانات الآن؟');">
                @csrf
                <button type="submit" class="btn btn-sm btn-success fw-bold px-3 shadow-sm">
                    <i class="fas fa-plus-circle me-1"></i> أخذ نسخة احتياطية الآن
                </button>
            </form>

            <!-- زر فتح نافذة رفع ملف خارجي -->
            <button class="btn btn-sm btn-outline-primary fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadBackupModal">
                <i class="fas fa-upload me-1"></i> استعادة من ملف خارجي
            </button>
        </div>
    </div>

    @if(session('success')) 
        <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div> 
    @endif

    @if(session('error')) 
        <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div> 
    @endif

    @if($isBackupStale ?? false)
        <div class="alert alert-danger border-0 shadow-sm py-2 px-3 mb-3 d-flex align-items-center">
            <i class="fas fa-exclamation-triangle text-danger fs-4 me-2"></i>
            <div>
                <strong>تنبيه النسخ الاحتياطي:</strong> لم يتم أخذ نسخة احتياطية جديدة خلال الـ 48 ساعة الماضية! يرجى أخذ نسخة احتياطية فوراً أو التحقق من تشغيل عامل الجدولة.
            </div>
        </div>
    @endif

    <!-- تنبيه رقابي أمني -->
    <div class="alert alert-warning border-0 shadow-sm py-2 px-3 mb-3 d-flex align-items-center">
        <i class="fas fa-shield-alt text-danger fs-4 me-2"></i>
        <small class="text-dark fw-bold">
            تنبيه أمان: استعادة أي نسخة احتياطية ستقوم بإرجاع جداول وحسابات الصندوق إلى النقطة الزمنية الخاصة بتلك النسخة. يوصى دائماً بأخذ نسخة جديدة قبل الاستعادة.
        </small>
    </div>

    <!-- جدول النسخ الاحتياطية -->
    <div class="card shadow-sm border-0 bg-white">
        <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
            <span><i class="fas fa-archive me-1"></i> سجل النسخ الاحتياطية المحفوظة محلياً</span>
            <span class="badge bg-primary">{{ count($backups) }} نسخة متاحة</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm mb-0 align-middle text-center" style="font-size: 0.9rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 35%; text-align: right; padding-right: 15px;">اسم ملف النسخة</th>
                            <th style="width: 15%;">حجم الملف</th>
                            <th style="width: 20%;">تاريخ ووقت الإنشاء</th>
                            <th style="width: 25%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($backups as $index => $b)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="text-end pe-3 font-monospace fw-bold text-dark">
                                <i class="fas fa-file-code text-secondary me-2"></i>{{ $b['name'] }}
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $b['size'] }}</span></td>
                            <td class="font-monospace small">{{ $b['created_at'] }}</td>
                            <td>
                                <div class="d-flex justify-content-center gap-1">
                                    <!-- تنزيل الملف -->
                                    <a href="{{ route('settings.backups.download', $b['name']) }}" class="btn btn-sm btn-outline-success fw-bold py-0 px-2" title="تنزيل النسخة إلى جهازك">
                                        <i class="fas fa-download me-1"></i> تنزيل
                                    </a>

                                    <!-- استعادة النسخة -->
                                    <form action="{{ route('settings.backups.restore', $b['name']) }}" method="POST" onsubmit="return confirm('تحذير شديد: هل أنت متأكد من استعادة هذه النسخة؟ سيتم استبدال البيانات الحالية بالبيانات المحفوظة في هذا الملف!');" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark fw-bold py-0 px-2" title="استعادة هذه النسخة">
                                            <i class="fas fa-history me-1"></i> استعادة
                                        </button>
                                    </form>

                                    <!-- حذف النسخة -->
                                    <form action="{{ route('settings.backups.destroy', $b['name']) }}" method="POST" onsubmit="return confirm('تأكيد حذف ملف النسخة الاحتياطية نهائياً من السيرفر؟');" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="حذف الملف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-4 text-center text-muted fw-bold">
                                لا توجد نسخ احتياطية محفوظة حتى الآن. انقر على "أخذ نسخة احتياطية الآن" لإنشاء أول نسخة.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal نافذة رفع ملف واستعادته -->
<div class="modal fade" id="uploadBackupModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-end">
            <form action="{{ route('settings.backups.upload_restore') }}" method="POST" enctype="multipart/form-data" onsubmit="return confirm('تحذير: سيتم تفريغ واستبدال قاعدة البيانات الحالية بالملف الذي ترفعه الآن. هل تريد المتابعة؟');">
                @csrf
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title fw-bold"><i class="fas fa-upload me-1"></i> رفع نسخة احتياطية واستعادتها</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <p class="small text-muted mb-3">اختر ملف قاعدة بيانات بصيغة <strong>(.sql)</strong> من جهازك لاسترجاعه إلى النظام مباشرة:</p>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">ملف النسخة (.sql)</label>
                        <input type="file" name="backup_file" class="form-control form-control-sm" accept=".sql" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">تأكيد كلمة مرور مدير النظام <span class="text-danger">*</span></label>
                        <input type="password" name="admin_password" class="form-control form-control-sm" placeholder="أدخل كلمة مرورك لتأكيد العملية" required>
                        <div class="form-text small">مطلوب للتحقق الأمني قبل استعادة قاعدة البيانات.</div>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-bold px-3">رفع واستعادة البيانات</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
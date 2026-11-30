@extends('layouts.app')

@section('content')
<div class="container mt-5" dir="rtl">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-warning shadow-lg">
                <div class="card-header bg-warning text-dark fw-bold fs-5 text-center">
                    <i class="fas fa-exclamation-triangle"></i> تنبيه رقابي: تم اكتشاف بيانات مكررة!
                </div>
                
                <div class="card-body fs-5">
                    <p>عزيزي المدير، أثناء فحص ملف الإكسيل المرفوع، تبين الآتي:</p>
                    <ul class="list-group list-group-flush mb-4 fw-bold">
                        <li class="list-group-item d-flex justify-content-between align-items-center text-danger">
                            بيانات مسجلة مسبقاً (مكررة)
                            <span class="badge bg-danger rounded-pill fs-6">{{ $duplicateCount }} سجل</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center text-success">
                            بيانات جديدة (غير مسجلة)
                            <span class="badge bg-success rounded-pill fs-6">{{ $newCount }} سجل</span>
                        </li>
                    </ul>
                    
                    <p class="text-muted text-center fs-6">يرجى اتخاذ القرار المناسب للتعامل مع هذا الملف:</p>
                    
                    <form action="{{ route('subscriptions.import') }}" method="POST" class="mt-4">
                        @csrf
                        <input type="hidden" name="import_path" value="{{ $path }}">
                        <!-- أزرار اتخاذ القرار -->
                        <div class="d-grid gap-3">
                            
                            <!-- الخيار الأول: التحديث -->
                            <button type="submit" name="import_decision" value="overwrite" class="btn btn-outline-primary btn-lg text-start">
                                <i class="fas fa-sync"></i> <strong>الخيار الأول: استكمال وتحديث البيانات</strong>
                                <div class="fs-6 text-muted mt-1">سيتم إضافة السجلات الجديدة، وتحديث المبالغ للسجلات المكررة بالقيم الموجودة في الملف.</div>
                            </button>

                            <!-- الخيار الثاني: التخطي (الإضافة فقط) -->
                            <button type="submit" name="import_decision" value="skip" class="btn btn-outline-success btn-lg text-start">
                                <i class="fas fa-filter"></i> <strong>الخيار الثاني: إضافة الجديد فقط (تجاهل التكرار)</strong>
                                <div class="fs-6 text-muted mt-1">سيتم إضافة الأعضاء الجدد فقط، ولن يتم المساس بالبيانات المسجلة فعلياً في النظام.</div>
                            </button>

                            <!-- الخيار الثالث: الإلغاء التام -->
                            <button type="submit" name="import_decision" value="cancel" class="btn btn-outline-danger btn-lg text-start">
                                <i class="fas fa-times-circle"></i> <strong>الخيار الثالث: إلغاء العملية والتراجع</strong>
                                <div class="fs-6 text-muted mt-1">تم رفع الملف بالخطأ، قم بإلغاء العملية بالكامل وتجاهل الملف.</div>
                            </button>
                            
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
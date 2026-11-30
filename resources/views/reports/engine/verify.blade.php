@extends('layouts.app')

@section('content')
<div class="container py-5" dir="rtl">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">

            <!-- بطاقة الهوية والتحقق -->
            <div class="card border-0 shadow-sm overflow-hidden mb-4">
                <div class="card-header text-white text-center py-4" style="background: linear-gradient(135deg, #1A5276 0%, #0d2a3d 100%);">
                    <i class="fas fa-shield-alt fa-3x mb-2 text-warning"></i>
                    <h4 class="fw-bold mb-1">المنظومة الإلكترونية للتحقق من الوثائق الرسمية</h4>
                    <p class="mb-0 text-white-50 small">
                        صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)
                    </p>
                </div>

                <div class="card-body p-4">

                    <!-- نموذج الإدخال اليدوي أو عبر QR -->
                    <form action="{{ route('reports.verify') }}" method="GET" class="mb-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">الرقم المسلسل المعتمد للوثيقة</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted font-monospace"><i class="fas fa-barcode"></i></span>
                                <input type="text" name="serial" value="{{ $serial ?? '' }}" class="form-control font-monospace" placeholder="مثال: RPT-2026-000001" required>
                            </div>
                            <div class="form-text small text-muted">الرقم المسلسل المطبوع في تذييل التقرير الرسمي.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">كود التحقق الأمني الرقمي</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted font-monospace"><i class="fas fa-key"></i></span>
                                <input type="text" name="c" value="{{ $code ?? '' }}" class="form-control font-monospace" placeholder="كود أمني مكون من 16 حرفاً أو رقماً" required>
                            </div>
                            <div class="form-text small text-muted">الكود المطبوع بجوار الرقم المسلسل أو المضمن داخل رمز الاستجابة السريعة (QR).</div>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold shadow-sm">
                                <i class="fas fa-check-circle me-1"></i> فحص ومطابقة الوثيقة الرسمية
                            </button>
                        </div>
                    </form>

                    <!-- نتيجة التحقق -->
                    @if(isset($result))
                        <hr class="my-4">

                        @if($result['valid'])
                            <div class="alert alert-success border-success-subtle shadow-sm p-4 text-center">
                                <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                                <h5 class="fw-bold text-success mb-2">وثيقة رسمية معتمدة ومسجلة بالنظام</h5>
                                <p class="text-muted small mb-3">{{ $result['message'] }}</p>

                                <div class="bg-white p-3 rounded border text-start">
                                    <table class="table table-sm table-borderless mb-0">
                                        <tr>
                                            <td class="text-muted" style="width: 35%;">الرقم المسلسل:</td>
                                            <td class="fw-bold font-monospace text-dark">{{ $result['serial'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">عنوان التقرير:</td>
                                            <td class="fw-bold text-dark">{{ $result['title'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">تاريخ وساعة الإصدار:</td>
                                            <td class="font-monospace text-dark">{{ $result['issued_at'] }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">الجهة المصدرة:</td>
                                            <td class="text-dark small">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</td>
                                        </tr>
                                    </table>
                                </div>

                                <div class="alert alert-light border small text-muted mt-3 mb-0 text-start">
                                    <i class="fas fa-info-circle text-primary me-1"></i>
                                    <strong>إشعار رقابي:</strong> يثبت هذا التحقق صدور الوثيقة الرسمية المسجلة بالأرقام أعلاه من قاعدة البيانات المؤسسية للصندوق، ولا يُغني عن المراجعة الدفترية للأختام والتوقيعات الورقية الحية.
                                </div>
                            </div>
                        @else
                            <div class="alert alert-danger border-danger-subtle shadow-sm p-4 text-center">
                                <i class="fas fa-times-circle text-danger fa-3x mb-3"></i>
                                <h5 class="fw-bold text-danger mb-2">تعذر التحقق من مصداقية الوثيقة</h5>
                                <p class="text-dark mb-2">{{ $result['message'] }}</p>
                                <p class="text-muted small mb-0">يرجى التأكد من صحة الرقم المسلسل وكود التحقق، أو مراجعة إدارة صندوق التأمين الخاص للتحقق المالي المباشر.</p>
                            </div>
                        @endif
                    @endif

                </div>

                <div class="card-footer bg-light text-center py-3 text-muted small">
                    نظام سند المالي والمحاسبي — الهيئة العامة للرقابة المالية (FRA) • قرار 548 لسنة 1994
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

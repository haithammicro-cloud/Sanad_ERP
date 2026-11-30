@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h3 class="fw-bold text-dark"><i class="fas fa-cloud-upload-alt text-primary me-2"></i>التحصيل المجمع للأقساط</h3>
            <p class="text-muted mb-0">رفع ومطابقة ملف استقطاعات أقساط القروض الشهرية الموحد</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('loans.department_batch') }}" class="btn btn-outline-primary fw-bold px-3">
                <i class="fas fa-th-list me-1"></i> متابعة أقساط الجهات
            </a>
            <a href="{{ route('loans.installments.import_report', ['year' => 2026, 'month' => 10]) }}" class="btn btn-outline-info fw-bold px-3">
                <i class="fas fa-clipboard-check me-1"></i> تقرير فحص وتحصيل الأقساط
            </a>
            <!-- زر تحميل نموذج الإكسيل الموحد -->
            <a href="{{ route('loans.installments.download_template') }}" class="btn btn-outline-success fw-bold px-3">
                <i class="fas fa-file-download me-1"></i> تحميل نموذج الإكسيل (Template)
            </a>
            <a href="{{ route('loans.index') }}" class="btn btn-secondary fw-bold px-4">
                ← الرجوع للقروض
            </a>
        </div>
    </div>

    @if(session('success')) 
        <div class="alert alert-success fw-bold shadow-sm"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div> 
    @endif
    @if(session('error')) 
        <div class="alert alert-danger fw-bold shadow-sm"><i class="fas fa-times-circle me-2"></i>{{ session('error') }}</div> 
    @endif

    <div class="row justify-content-center mt-4">
        <div class="col-md-9">
            <!-- إرشادات الملف والنموذج الموحد -->
            <div class="alert alert-info border-0 shadow-sm mb-4">
                <h5 class="fw-bold mb-3"><i class="fas fa-info-circle me-2"></i>مواصفات وهيكلة نموذج الإكسيل الموحد:</h5>
                <p class="mb-2">لتنجح عملية المطابقة الآلية، يجب أن يحتوي ملف الإكسيل المرفوع على الأعمدة الأربعة بترتيبها الصحيح:</p>
                
                <div class="row g-2 text-center my-3">
                    <div class="col-md-3">
                        <div class="p-2 bg-white rounded border fw-bold text-primary small">1. الرقم القومي</div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 bg-white rounded border fw-bold text-primary small">2. اسم العضو</div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 bg-white rounded border fw-bold text-primary small">3. كود الموظف</div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 bg-white rounded border fw-bold text-success small">4. قيمة القسط</div>
                    </div>
                </div>

                <small class="text-dark fw-bold d-block mt-2">
                    * يقوم النظام بالتعرف على القرض النشط للعضو بدلالة (الرقم القومي أو كود الموظف) ومطابقة القسط المستحق بناءً على (السنة والشهر) المحددين بالأسفل ومقارنة قيمة السداد المسجلة بالملف.
                </small>
            </div>

            <!-- بطاقة رفع الملف واختيار الفترة -->
            <div class="card shadow border-0">
                <div class="card-header bg-dark text-white fw-bold py-3">
                    <i class="fas fa-calendar-check me-2"></i> تحديد فترة الاستحقاق ورفع الملف
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('loans.installments.process_upload') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="row g-3 mb-4 p-3 bg-light rounded border">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">سنة الاستحقاق:</label>
                                <select name="target_year" class="form-select fw-bold" required>
                                    @for($y = date('Y') - 1; $y <= date('Y') + 3; $y++)
                                        <option value="{{ $y }}" {{ date('Y') == $y ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">شهر الاستحقاق:</label>
                                <select name="target_month" class="form-select fw-bold" required>
                                    @for($m = 1; $m <= 12; $m++)
                                        <option value="{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}" {{ date('m') == $m ? 'selected' : '' }}>
                                            شهر {{ str_pad($m, 2, '0', STR_PAD_LEFT) }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <div class="mb-4 text-center">
                            <i class="fas fa-file-excel text-success mb-2" style="font-size: 3.5rem;"></i>
                            <h6 class="fw-bold mb-3">اختر ملف الإكسيل المكتمل (.xlsx, .xls, .csv)</h6>
                            <input class="form-control form-control-lg" type="file" name="excel_file" accept=".xlsx, .xls, .csv" required>
                        </div>

                        <div class="mb-4 p-3 bg-light border border-primary rounded">
                            <div class="form-check">
                                <input type="hidden" name="carry_variance_to_next" value="0">
                                <input class="form-check-input" type="checkbox" name="carry_variance_to_next" id="carryVarianceExcel" value="1" checked>
                                <label class="form-check-label fw-bold text-primary" for="carryVarianceExcel">
                                    إغلاق القسط الحالي وترحيل الفارق (العجز أو الفائض) آلياً للأقساط التالية
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1">في حال السداد الجزئي يُغلق قسط الشهر بمبلغه الفعلي ويُرحّل الباقي للشهر التالي حتى يتاح إقفال الشهر المالي بلا قيود معلقة، وفي حال السداد بالزيادة يغطى القسط الحالي وتُسد الأقساط التالية من الفائض.</small>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm">
                            <i class="fas fa-cogs me-2"></i> بدء مطابقة وتحصيل أقساط الشهر المحدد
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
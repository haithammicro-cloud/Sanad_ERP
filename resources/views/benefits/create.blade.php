@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold">
                    حساب الميزة التأمينية وإصدار سند الصرف
                </div>
                <div class="card-body">
                    
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <!-- نموذج إدخال بيانات الحساب -->
                    <form action="{{ route('benefits.calculate') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">الراتب الأساسي / وعاء الحساب:</label>
                                <input type="number" step="0.01" name="basic_salary" class="form-control" required value="{{ old('basic_salary') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">نوع الحالة التأمينية:</label>
                                <select name="case_type" id="case_type" class="form-select" required onchange="toggleFounderFields()">
                                    <option value="retirement">تقاعد قانوني</option>
                                    <option value="death_disability">وفاة أو عجز كلي</option>
                                    <option value="partial_disability">عجز جزئي</option>
                                    <option value="exit_under_5">خروج بمدة أقل من 5 سنوات</option>
                                    <option value="exit_above_5">خروج بمدة 5 سنوات فأكثر</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">سن التقاعد / الخروج:</label>
                                <input type="number" name="exit_age" class="form-control" required value="{{ old('exit_age', 60) }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">سنوات الخدمة الفعلية (بعد التأسيس):</label>
                                <input type="number" step="0.5" name="actual_years" class="form-control" required value="{{ old('actual_years', 0) }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">إجمالي الاشتراكات المسددة:</label>
                                <input type="number" step="0.01" name="total_contributions" class="form-control" required value="{{ old('total_contributions', 0) }}">
                            </div>

                            <!-- حقول خاصة بالأعضاء المؤسسين (تظهر عند التقاعد) -->
                            <div id="founder_fields" class="row g-3 mt-2 border-top pt-3">
                                <div class="col-md-4">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" name="is_founder" value="1" id="is_founder">
                                        <label class="form-check-label fw-bold text-primary" for="is_founder">
                                            عضو مؤسس (له مدة سابقة للتأسيس)
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">سنوات ما قبل التأسيس:</label>
                                    <input type="number" step="0.5" name="previous_years" class="form-control" value="{{ old('previous_years', 0) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">معامل فترة ما قبل التأسيس:</label>
                                    <input type="number" step="0.001" name="pre_founder_rate" class="form-control" value="0.03">
                                </div>
                            </div>

                            <div class="col-12 text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 fw-bold">حساب الميزة التأمينية</button>
                            </div>
                        </div>
                    </form>

                    <!-- عرض النتيجة والتقرير التفصيلي إن وجد -->
                    @if(isset($result))
                        <hr class="my-4">
                        <div class="alert alert-light border p-4">
                            <h4 class="fw-bold text-success mb-3">نتيجة الحساب التفصيلية:</h4>
                            
                            <p><strong>الميزة الأساسية:</strong> {{ number_format($result['base_benefit'], 2) }} جنيه</p>
                            <p><strong>القواعد المطبقة:</strong> {{ $result['rule_applied'] }}</p>

                            @if(!empty($result['breakdown_text']))
                                <div class="bg-white p-3 border rounded mb-3">
                                    <h6 class="fw-bold text-dark">تفصيل الفترات (تأسيس / ما بعد التأسيس):</h6>
                                    <p style="white-space: pre-line;" class="mb-0 text-muted">{{ $result['breakdown_text'] }}</p>
                                </div>
                            @endif

                            <h3 class="fw-bold text-dark bg-warning p-2 rounded text-center my-3">
                                إجمالي القيمة الفعلية المصروفة: {{ number_format($result['final_benefit'], 2) }} جنيه
                            </h3>

                            @if(!empty($result['legal_text']))
                                <div class="alert alert-secondary mt-3">
                                    <h6 class="fw-bold">النص اللائحي المستند إليه:</h6>
                                    <p class="mb-0 small text-justify">{{ $result['legal_text'] }}</p>
                                </div>
                            @endif

                            <!-- زر إصدار سند الصرف -->
                            <form action="{{ route('benefits.voucher.store') }}" method="POST" class="mt-3 text-end">
                                @csrf
                                <input type="hidden" name="final_benefit" value="{{ $result['final_benefit'] }}">
                                <button type="submit" class="btn btn-success fw-bold px-4">إصدار سند الصرف للمبلغ النهائي</button>
                            </form>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleFounderFields() {
        let caseType = document.getElementById('case_type').value;
        let founderFields = document.getElementById('founder_fields');
        if (caseType === 'retirement') {
            founderFields.style.display = 'flex';
        } else {
            founderFields.style.display = 'none';
        }
    }
</script>
@endsection
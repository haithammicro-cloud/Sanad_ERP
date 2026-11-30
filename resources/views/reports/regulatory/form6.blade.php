@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-users-line text-success me-2"></i>نموذج رقم (6) صناديق: حصر المتغيرات في عدد الأعضاء
            </h3>
            <p class="text-muted small mb-0">
                حصر حركة وتغيرات العضوية السنوية من تاريخ 1 يناير وحتى 31 ديسمبر وفقاً لتعليمات الهيئة العامة للرقابة المالية
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.regulatory.index') }}" class="btn btn-outline-secondary btn-sm fw-bold shadow-sm">
                <i class="fas fa-arrow-right me-1"></i> العودة لقائمة النماذج
            </a>
            <a href="{{ route('reports.regulatory.form6.print', ['report_id' => $reportData['report_id'], 'year' => $year]) }}" target="_blank" class="btn btn-outline-success btn-sm fw-bold shadow-sm">
                <i class="fas fa-print me-1"></i> معاينة وطباعة رسمية
            </a>
            <a href="{{ route('reports.regulatory.form6.export', ['report_id' => $reportData['report_id'], 'year' => $year]) }}" class="btn btn-outline-success btn-sm fw-bold shadow-sm">
                <i class="fas fa-file-excel me-1"></i> تصدير إكسيل
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-check-circle fs-5"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <form action="{{ route('reports.regulatory.form6.save') }}" method="POST" id="form6Form">
        @csrf
        @if(!empty($reportData['report_id']))
            <input type="hidden" name="report_id" value="{{ $reportData['report_id'] }}">
        @endif

        <!-- Card: Year & Meta -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 bg-light rounded">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-dark">السنة المالية المستهدفة:</label>
                        <select name="year" class="form-select form-select-sm font-monospace fw-bold" onchange="changeYear(this.value)">
                            @foreach($availableYears as $y)
                                <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-dark">عنوان المذكرة / التقرير الرقابي:</label>
                        <input type="text" name="title" class="form-control form-control-sm fw-bold" value="{{ $reportData['title'] }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-dark">حالة المستند الرقابي:</label>
                        <select name="status" class="form-select form-select-sm fw-bold">
                            <option value="draft" {{ ($reportData['status'] ?? '') === 'draft' ? 'selected' : '' }}>مسودة قيد المراجعة 📝</option>
                            <option value="submitted" {{ ($reportData['status'] ?? '') === 'submitted' ? 'selected' : '' }}>تم الإرسال للرقابة 📤</option>
                            <option value="approved" {{ ($reportData['status'] ?? '') === 'approved' ? 'selected' : '' }}>معتمد رسمياً بنسخته النهائية ✅</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        @php
            $m = $reportData['metrics'] ?? [];
            $priorYear = $year - 1;
        @endphp

        <!-- Metrics Table -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark fs-5">
                    <i class="fas fa-table-list text-success me-2"></i>بيان المتغيرات في عدد الأعضاء للسنة المالية {{ $year }}
                </span>
                <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fw-bold">
                    <i class="fas fa-shield-alt me-1"></i>أرقام محمية ومقفولة آلياً وفقاً لقاعدة البيانات وسجلات الصرف الرسمية
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-light small text-center">
                            <tr>
                                <th style="width: 50px;">م</th>
                                <th class="text-start pe-3">بيان حركة المتغيرات في عدد الأعضاء</th>
                                <th style="width: 200px;">العدد الفعلي (عضو)</th>
                                <th style="width: 320px;">الملاحظات والاستدلال المحاسبي / الاكتواري</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <!-- 1. نهاية العام السابق -->
                            <tr class="table-light">
                                <td class="text-center fw-bold fs-6">1</td>
                                <td class="fw-bold text-dark">
                                    عدد الأعضاء بالصندوق في 31 ديسمبر {{ $priorYear }} (نهاية العام المالي السابق)
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[prior_year_members]" id="prior_year_members" class="form-control text-center fw-bold font-monospace fs-6 bg-light" value="{{ $m['prior_year_members'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">رصيد أول المدة المطابق للحساب الختامي للعام السابق</td>
                            </tr>

                            <!-- 2. المنضمون خلال العام -->
                            <tr>
                                <td class="text-center fw-bold fs-6">2</td>
                                <td class="fw-bold text-primary">
                                    عدد الأعضاء المنضمين للصندوق خلال العام المالي الحالي {{ $year }}
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[joined_current_year]" id="joined_current_year" class="form-control text-center fw-bold text-primary font-monospace fs-6 bg-light" value="{{ $m['joined_current_year'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">استمارات الاشتراك الجديدة وقرارات التعيين خلال {{ $year }}</td>
                            </tr>

                            <!-- 3. حالات الخروج مفصلة -->
                            <tr class="table-secondary">
                                <td class="text-center fw-bold fs-6">3</td>
                                <td colspan="3" class="fw-bold text-dark">
                                    حالات الخروج والإلغاء من الصندوق خلال العام المالي الحالي {{ $year }} (مفصلة بالأسباب):
                                </td>
                            </tr>

                            <tr>
                                <td></td>
                                <td class="ps-4">
                                    <i class="fas fa-angle-left text-muted me-2"></i><strong>الوفاة:</strong>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[death_exits]" id="death_exits" class="form-control text-center font-monospace exit-input bg-light" value="{{ $m['death_exits'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">صرف الميزة لورثة المتوفين بالخدمة</td>
                            </tr>

                            <tr>
                                <td></td>
                                <td class="ps-4">
                                    <i class="fas fa-angle-left text-muted me-2"></i><strong>للوفاء (صرف الميزة التأمينية - بلوغ سن التقاعد والمعاش):</strong>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[retirement_exits]" id="retirement_exits" class="form-control text-center font-monospace exit-input bg-light" value="{{ $m['retirement_exits'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">مطالبات صرف الميزة المعتمدة لبلوغ سن المعاش</td>
                            </tr>

                            <tr>
                                <td></td>
                                <td class="ps-4">
                                    <i class="fas fa-angle-left text-muted me-2"></i><strong>العجز الكلي المستديم المنهي للخدمة:</strong>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[total_disability_exits]" id="total_disability_exits" class="form-control text-center font-monospace exit-input bg-light" value="{{ $m['total_disability_exits'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">بموجب قرارات اللجنة الطبية العامة (التأمين الصحي)</td>
                            </tr>

                            <tr>
                                <td></td>
                                <td class="ps-4">
                                    <i class="fas fa-angle-left text-muted me-2"></i><strong>العجز الجزئي المنهي للخدمة:</strong>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[partial_disability_exits]" id="partial_disability_exits" class="form-control text-center font-monospace exit-input bg-light" value="{{ $m['partial_disability_exits'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">قرارات عدم اللياقة الصحية المنهية للخدمة</td>
                            </tr>

                            <tr>
                                <td></td>
                                <td class="ps-4">
                                    <i class="fas fa-angle-left text-muted me-2"></i><strong>الاستقالة والانقطاع عن العمل:</strong>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[resignation_exits]" id="resignation_exits" class="form-control text-center font-monospace exit-input bg-light" value="{{ $m['resignation_exits'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">رد الاشتراكات وفق القواعد اللائحية المقررة</td>
                            </tr>

                            <tr>
                                <td></td>
                                <td class="ps-4">
                                    <i class="fas fa-angle-left text-muted me-2"></i><strong>أسباب أخرى (فصل / تسوية خاصة):</strong>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[other_exits]" id="other_exits" class="form-control text-center font-monospace exit-input bg-light" value="{{ $m['other_exits'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="text-muted small">أية إنهاءات عضوية أخرى صادرة بقرارات مجلس إدارة</td>
                            </tr>

                            <!-- 4. إجمالي الإلغاءات -->
                            <tr class="table-warning">
                                <td class="text-center fw-bold fs-6">4</td>
                                <td class="fw-bold text-danger">
                                    إجمالي الإلغاءات وحالات الخروج خلال العام المالي الحالي {{ $year }}
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[total_exits]" id="total_exits" class="form-control text-center fw-bold text-danger font-monospace fs-6 bg-light" value="{{ $m['total_exits'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-muted" title="حقل محمي آلياً"><i class="fas fa-lock fa-xs"></i></span>
                                    </div>
                                </td>
                                <td class="fw-bold text-danger small">مجموع حالات الخروج (الوفاة + المعاش + العجز + الاستقالة + أخرى)</td>
                            </tr>

                            <!-- 5. نهاية العام الحالي -->
                            <tr class="table-success" style="border-top: 3px solid #198754 !important;">
                                <td class="text-center fw-bold fs-5">5</td>
                                <td class="fw-bold text-dark fs-6">
                                    إجمالي عدد السادة أعضاء الصندوق في 31 ديسمبر {{ $year }} (نهاية العام الحالي)
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="metrics[ending_members]" id="ending_members" class="form-control text-center fw-bold text-success font-monospace fs-5 bg-light" value="{{ $m['ending_members'] ?? 0 }}" readonly>
                                        <span class="input-group-text bg-light border-start-0 text-success fw-bold" title="الرصيد الحاكم المطابق للسجلات"><i class="fas fa-check-circle"></i></span>
                                    </div>
                                </td>
                                <td class="fw-bold text-success small">الرصيد الختامي الحاكم = (بند 1 + بند 2 - بند 4)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-light p-3">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">ملاحظات واعتمادات الهيئة:</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="ملاحظات وتوجيهات الحساب الختامي">{{ $reportData['notes'] ?? '' }}</textarea>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small text-muted font-monospace">
                        المعادلة: رصيد أول المدة (<span id="calcPriorVal">0</span>) + المنضمون (<span id="calcJoinVal">0</span>) - الإلغاءات (<span id="calcExitVal">0</span>) = <strong class="text-success" id="calcEndVal">0</strong>
                    </span>
                    <button type="submit" class="btn btn-success btn-sm px-4 fw-bold shadow-sm">
                        <i class="fas fa-save me-1"></i> حفظ وتحديث النموذج
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function changeYear(val) {
    window.location.href = `{{ route('reports.regulatory.form6') }}?year=${val}`;
}

function calculateBalance() {
    const prior = parseInt(document.getElementById('prior_year_members').value) || 0;
    const joined = parseInt(document.getElementById('joined_current_year').value) || 0;

    const death = parseInt(document.getElementById('death_exits').value) || 0;
    const retirement = parseInt(document.getElementById('retirement_exits').value) || 0;
    const totalDis = parseInt(document.getElementById('total_disability_exits').value) || 0;
    const partDis = parseInt(document.getElementById('partial_disability_exits').value) || 0;
    const resign = parseInt(document.getElementById('resignation_exits').value) || 0;
    const other = parseInt(document.getElementById('other_exits').value) || 0;

    const totalExits = death + retirement + totalDis + partDis + resign + other;
    const ending = prior + joined - totalExits;

    document.getElementById('total_exits').value = totalExits;
    document.getElementById('ending_members').value = ending >= 0 ? ending : 0;

    document.getElementById('calcPriorVal').innerText = prior.toLocaleString();
    document.getElementById('calcJoinVal').innerText = joined.toLocaleString();
    document.getElementById('calcExitVal').innerText = totalExits.toLocaleString();
    document.getElementById('calcEndVal').innerText = (ending >= 0 ? ending : 0).toLocaleString();
}

document.addEventListener('DOMContentLoaded', function () {
    calculateBalance();
});
</script>
@endsection

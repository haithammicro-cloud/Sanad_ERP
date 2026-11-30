@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">

    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fas fa-chart-line text-info me-2"></i>محاكي وإسقاط المزايا التأمينية المستقبلية (Benefit Projection Engine)
            </h2>
            <p class="text-muted mb-0">
                تقدير مستحقات نهاية الخدمة والمزايا التأمينية لعضو محدد تحت سيناريوهات مختلفة (التقاعد عند 60، الاستقالة، الوفاة) باستخدام دالة الحساب اللائحية المعتمدة.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                ← العودة لمركز التقارير
            </a>
        </div>
    </div>

    <!-- Mandatory Warning Alert -->
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
        <div class="fs-2 me-3 text-info"><i class="fas fa-calculator"></i></div>
        <div>
            <strong class="d-block text-dark">تنبيه لائحـي وإخلاء مسؤولية قانونية:</strong>
            <span class="text-dark">
                جميع النتائج المستخرجة من هذه الحاسبة هي <strong>"قيمة تقديرية غير ملزمة، محسوبة بقواعد اليوم، وتتغير بتغير الأجر والقواعد والخدمة الفعلية حتى تاريخ الاستحقاق"</strong>، ولا يترتب عليها أي التزام مالي أو قانوني على الصندوق.
            </span>
        </div>
    </div>

    <div class="row g-4">
        <!-- Projection Controls -->
        <div class="col-lg-5 col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white fw-bold py-3">
                    <i class="fas fa-user-cog me-2"></i>معايير سيناريو الإسقاط
                </div>
                <div class="card-body p-4">
                    <form id="projectionForm">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">رقم العضوية الداخلي (Member ID):</label>
                            <input type="number" class="form-control" id="memberId" name="member_id" value="{{ $selectedMember->id ?? '' }}" placeholder="أدخل رقم العضوية..." required>
                            <div class="form-text small text-muted">يقتصر الإسقاط نظامياً على عضو واحد فقط لكل طلب منعاً للتسريب الجماعي.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">سيناريو الاستحقاق الافتراضي:</label>
                            <select class="form-select" id="scenario" name="scenario">
                                <option value="retirement_at_60" selected>1. بلوغ سن الستين (التقاعد القانوني الكامل)</option>
                                <option value="resignation_today">2. الاستقالة / الخروج المبكر اليوم</option>
                                <option value="death_hypothetical">3. افتراض وفاة أثناء الخدمة (ميزة كاملة بحد أدنى)</option>
                                <option value="group_exit_hypothetical">4. خروج جماعي أو خصخصة</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">تاريخ الاستحقاق المستهدف (اختياري):</label>
                            <input type="date" class="form-control" id="asOfDate" name="as_of_date">
                            <div class="form-text small text-muted">في حال تركه فارغاً، سيتم احتساب تاريخ بلوغ سن الستين آلياً من تاريخ ميلاد العضو.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small">نسبة الزيادة السنوية المتوقعة في الأجر الأساسي (%):</label>
                            <input type="number" step="0.5" min="0" max="50" class="form-control" id="salaryGrowth" name="assumed_salary_growth_pct" value="0">
                            <div class="form-text small text-muted">افتراض زيادة سنوية تراكمية للأجر حتى تاريخ التقاعد.</div>
                        </div>

                        <button type="submit" class="btn btn-info text-white fw-bold w-100 shadow-sm" id="runProjectBtn">
                            <i class="fas fa-play me-1"></i> احتساب الإسقاط التقديري
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Projection Output Card -->
        <div class="col-lg-7 col-md-6">
            <div class="card border-0 shadow-sm" id="projectionResultCard" style="display: none;">
                <div class="card-header bg-info text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-poll-h me-2"></i>نتائج الإسقاط التقديري للميزة</span>
                    <span class="badge bg-light text-dark">محاكاة غير معتمدة</span>
                </div>

                <!-- Watermark Banner -->
                <div class="bg-warning-subtle text-dark border-bottom p-2 text-center fw-bold small">
                    <i class="fas fa-exclamation-triangle text-warning me-1"></i>
                    قيمة تقديرية غير ملزمة، محسوبة بقواعد اليوم، وتتغير بتغير الأجر والقواعد والخدمة الفعلية حتى تاريخ الاستحقاق.
                </div>

                <div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded border">
                                <span class="text-muted small d-block">اسم العضو:</span>
                                <strong class="fs-6" id="resMemberName">-</strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded border">
                                <span class="text-muted small d-block">السيناريو:</span>
                                <strong class="fs-6 text-primary" id="resScenarioName">-</strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded border">
                                <span class="text-muted small d-block">تاريخ الاستحقاق الافتراضي:</span>
                                <strong class="fs-6" id="resAsOfDate">-</strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded border">
                                <span class="text-muted small d-block">الأجر الأساسي المحاكى:</span>
                                <strong class="fs-6 text-success" id="resSimulatedSalary">-</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Highlight Net Amount -->
                    <div class="card bg-light border-info border-2 text-center p-4 mb-3">
                        <span class="text-muted fw-bold">صافي المستحق التقديري المتوقع</span>
                        <h1 class="display-5 fw-bold text-success my-2" id="resNetAmount">0.00 ج.م</h1>
                        <span class="text-muted small" id="resYearsSummary">-</span>
                    </div>

                    <div class="d-flex justify-content-between text-muted small px-2">
                        <span>إجمالي الميزة الأساسية: <strong id="resBasicBenefit">0.00</strong></span>
                        <span>ميزة المدة السابقة: <strong id="resPrevBenefit">0.00</strong></span>
                        <span>استقطاع السلف: <strong id="resLoanDeduction" class="text-danger">0.00</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('projectionForm');
    const btn = document.getElementById('runProjectBtn');

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> جاري المحاكاة...';

        const payload = {
            member_id: document.getElementById('memberId').value,
            scenario: document.getElementById('scenario').value,
            as_of_date: document.getElementById('asOfDate').value || null,
            assumed_salary_growth_pct: document.getElementById('salaryGrowth').value || 0,
            _token: '{{ csrf_token() }}'
        };

        fetch('{{ route('reports.projection.run') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-play me-1"></i> احتساب الإسقاط التقديري';

            if (!data.success) {
                alert('فشل في احتساب الإسقاط: ' + (data.message || 'خطأ غير معروف'));
                return;
            }

            const res = data.result;
            document.getElementById('resMemberName').textContent = res.member.name;
            document.getElementById('resScenarioName').textContent = res.scenario.name_ar;
            document.getElementById('resAsOfDate').textContent = res.scenario.as_of_date;
            document.getElementById('resSimulatedSalary').textContent = Number(res.member.simulated_basic_salary).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
            document.getElementById('resNetAmount').textContent = Number(res.projection.net_projected_amount).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
            document.getElementById('resYearsSummary').textContent = `سن الخروج التقديري: ${res.projection.exit_age} سنة | مدة الاشتراك المحتسبة: ${res.projection.total_subscription_years} سنة`;
            document.getElementById('resBasicBenefit').textContent = Number(res.projection.basic_benefit).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
            document.getElementById('resPrevBenefit').textContent = Number(res.projection.previous_service_benefit).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
            document.getElementById('resLoanDeduction').textContent = Number(res.projection.loan_settlement_deduction).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';

            document.getElementById('projectionResultCard').style.display = 'block';
            document.getElementById('projectionResultCard').scrollIntoView({ behavior: 'smooth' });
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-play me-1"></i> احتساب الإسقاط التقديري';
            alert('حدث خطأ في الاتصال: ' + err.message);
        });
    });
});
</script>
@endsection

@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">
    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">📊 مصفوفة استحقاقات وفروق المرتبات الشهرية</h2>
            <p class="text-muted mb-0">
                عرض تحليلي لحظي لالتزامات الأعضاء (الاشتراكات + أقساط القروض) وما تم تحصيله وفروق العجز والزيادة لشهر {{ $month }} / {{ $year }}.
            </p>
        </div>
        <div class="d-flex gap-2">
            @if($hasRequested)
                <a href="{{ route('payroll_reconciliation.print', request()->all()) }}" target="_blank" class="btn btn-danger fw-bold shadow-sm">
                    🖨️ طباعة المذكرة الرسمية (A4)
                </a>
            @endif
            <a href="{{ route('payroll_reconciliation.template', ['month' => $month, 'year' => $year, 'stream' => $stream ?? 'all', 'subscription_type_id' => $subscriptionTypeId, 'subscription_detail_id' => $subscriptionDetailId]) }}" class="btn btn-outline-success fw-bold shadow-sm">
                📥 تنزيل القالب المعياري (4 أعمدة)
            </a>
            <a href="{{ route('payroll_reconciliation.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                📤 رفع كشف الخصومات
            </a>
        </div>
    </div>

    <!-- Filters Bar (شريط التصفية والتحكم في البنود) -->
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body">
            <form action="{{ route('payroll_reconciliation.matrix') }}" method="GET" class="row g-3 align-items-end" id="matrixFilterForm">
                <input type="hidden" name="load_matrix" value="1">
                
                <div class="col-md-2">
                    <label class="form-label fw-bold small">الشهر</label>
                    <select name="month" class="form-select">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>شهر {{ $m }}</option>
                        @endfor
                    </select>
                </div>
                
                <div class="col-md-1">
                    <label class="form-label fw-bold small">السنة</label>
                    <input type="number" name="year" class="form-control" value="{{ $year }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold small text-primary">بند الاستقطاع المراد عرضه</label>
                    <select name="stream" id="matrixStreamSelect" class="form-select fw-bold" onchange="toggleMatrixStreamDetails()">
                        <option value="all" {{ ($stream ?? 'all') == 'all' ? 'selected' : '' }}>🌟 كافة الاستحقاقات (اشتراكات + قروض)</option>
                        <option value="subscriptions" {{ ($stream ?? '') == 'subscriptions' ? 'selected' : '' }}>📑 اشتراكات شهرية فقط</option>
                        <option value="loans" {{ ($stream ?? '') == 'loans' ? 'selected' : '' }}>💰 أقساط قروض فقط</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold small">الإدارة / جهة العمل</label>
                    <select name="department" class="form-select">
                        <option value="">-- جميع الإدارات --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" {{ ($departmentFilter ?? '') == $dept ? 'selected' : '' }}>{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold small">حالة المطابقة</label>
                    <select name="status" class="form-select">
                        <option value="">-- كافة الحالات --</option>
                        <option value="deficit" {{ ($statusFilter ?? '') == 'deficit' ? 'selected' : '' }}>🚨 عجز (نقص في الخصم)</option>
                        <option value="surplus" {{ ($statusFilter ?? '') == 'surplus' ? 'selected' : '' }}>⚠️ زيادة مخصومة</option>
                        <option value="match" {{ ($statusFilter ?? '') == 'match' ? 'selected' : '' }}>✅ مطابق تماماً</option>
                        <option value="unpaid" {{ ($statusFilter ?? '') == 'unpaid' ? 'selected' : '' }}>❌ غير مسدد بالكامل</option>
                        <option value="leave" {{ ($statusFilter ?? '') == 'leave' ? 'selected' : '' }}>🏖️ إجازة بدون مرتب / إعارة</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label fw-bold small">بالصفحة</label>
                    <select name="per_page" class="form-select">
                        <option value="25" {{ ($perPage ?? 50) == 25 ? 'selected' : '' }}>25 عضو</option>
                        <option value="50" {{ ($perPage ?? 50) == 50 ? 'selected' : '' }}>50 عضو</option>
                        <option value="100" {{ ($perPage ?? 50) == 100 ? 'selected' : '' }}>100 عضو</option>
                        <option value="200" {{ ($perPage ?? 50) == 200 ? 'selected' : '' }}>200 عضو</option>
                    </select>
                </div>

                <!-- سطر التصفية الإضافي عند اختيار الاشتراكات فقط -->
                <div class="col-12" id="matrixSubDetailsRow" style="display: {{ ($stream ?? '') == 'subscriptions' ? 'flex' : 'none' }};">
                    <div class="row g-2 w-100 p-2 bg-white rounded border">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-secondary">نوع الاشتراك</label>
                            <select name="subscription_type_id" id="matrixSubscriptionType" class="form-select" onchange="updateMatrixDetailsDropdown()">
                                <option value="">-- كافة أنواع الاشتراكات --</option>
                                @foreach($subscriptionTypes as $type)
                                    <option value="{{ $type->id }}" {{ ($subscriptionTypeId ?? '') == $type->id ? 'selected' : '' }} data-details='@json($type->details)'>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-secondary">بند الاشتراك الفرعي</label>
                            <select name="subscription_detail_id" id="matrixSubscriptionDetail" class="form-select">
                                <option value="">-- كافة البنود الفرعية --</option>
                                @if(!empty($subscriptionTypeId))
                                    @php
                                        $chosenType = $subscriptionTypes->firstWhere('id', $subscriptionTypeId);
                                    @endphp
                                    @if($chosenType)
                                        @foreach($chosenType->details as $d)
                                            <option value="{{ $d->id }}" {{ ($subscriptionDetailId ?? '') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                                        @endforeach
                                    @endif
                                @endif
                            </select>
                        </div>
                    </div>
                </div>

                <div class="col-md-9">
                    <label class="form-label fw-bold small">بحث بالاسم / الرقم القومي / كود الموظف</label>
                    <input type="text" name="search" class="form-control" value="{{ $search ?? '' }}" placeholder="ابحث في سجلات الأعضاء...">
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">
                        <i class="fas fa-search me-1"></i> عرض وتصفية مصفوفة الاستحقاقات
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if(!$hasRequested)
        <!-- كارت العرض عند الطلب (Empty State / On-Demand Loading Prompt) -->
        <div class="card shadow-sm border-0 my-5 bg-white text-center py-5">
            <div class="card-body py-4">
                <div class="display-1 text-primary mb-3">
                    <i class="fas fa-layer-group"></i>
                </div>
                <h3 class="fw-bold text-dark mb-2">مصفوفة الاستحقاقات الشهرية (التحميل عند الطلب)</h3>
                <p class="text-muted fs-6 mx-auto mb-4" style="max-width: 650px;">
                    نظراً لكثرة الاستقطاعات والأعضاء وتفادياً للحمل الزائد على الخادم وقاعدة البيانات، تم ضبط النظام بحيث <strong>لا يتم استخراج وعرض البيانات إلا عند طلبها</strong>.<br>
                    يمكنك اختيار الشهر وبند الاستقطاع المستهدف (اشتراكات، قروض، أو كلاهما) ثم الضغط على الزر أدناه لبدء المعالجة الفورية.
                </p>
                <div class="d-inline-flex gap-2">
                    <a href="{{ route('payroll_reconciliation.matrix', array_merge(request()->all(), ['load_matrix' => 1])) }}" class="btn btn-primary btn-lg fw-bold px-5 shadow">
                        <i class="fas fa-play-circle me-2"></i> عرض مصفوفة الاستحقاقات لشهر {{ $month }} / {{ $year }}
                    </a>
                </div>
            </div>
        </div>
    @else
        <!-- KPI Summary Cards -->
        <div class="row g-3 mb-4 text-center">
            <div class="col-md-2 col-sm-4">
                <div class="card shadow-sm border-0 bg-dark text-white p-3">
                    <div class="small opacity-75">إجمالي المطلوب المستحق</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ number_format($summary['total_expected'], 2) }}</h4>
                    <div class="small opacity-50">
                        @if($stream == 'subscriptions')
                            اشتراكات فقط
                        @elseif($stream == 'loans')
                            أقساط قروض فقط
                        @else
                            اشتراكات + قروض
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-sm-4">
                <div class="card shadow-sm border-0 bg-success text-white p-3">
                    <div class="small opacity-75">إجمالي المحصل الفعلي</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ number_format($summary['total_paid'], 2) }}</h4>
                    <div class="small opacity-75">{{ $summary['match_count'] }} عضو مسدد ومطابق</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-0 bg-danger text-white p-3">
                    <div class="small opacity-75">إجمالي العجز (حساب 1205)</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ number_format($summary['total_deficit'], 2) }}</h4>
                    <div class="small opacity-75">{{ $summary['deficit_count'] + $summary['unpaid_count'] }} حالة عجز / غير مسدد</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-5">
                <div class="card shadow-sm border-0 bg-warning text-dark p-3">
                    <div class="small opacity-75">إجمالي الزيادة (حساب 2205)</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ number_format($summary['total_surplus'], 2) }}</h4>
                    <div class="small opacity-75">{{ $summary['surplus_count'] }} حالة زيادة</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-5">
                <div class="card shadow-sm border-0 bg-info text-dark p-3">
                    <div class="small opacity-75">إجازات بدون مرتب وإعارات</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ $summary['leave_count'] }} عضو</h4>
                    <div class="small opacity-75">تطبق أحكام المادتين (10) و (12)</div>
                </div>
            </div>
        </div>

        <!-- Live Search Table Input & Info -->
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="col-md-4">
                <input type="text" id="matrixSearch" class="form-control" placeholder="بحث فوري في الصفحة المعروضة (بالاسم، الرقم القومي، الإدارة)...">
            </div>
            <div class="small text-muted">
                عرض الأعضاء من <strong>{{ $rows->firstItem() ?? 0 }}</strong> إلى <strong>{{ $rows->lastItem() ?? 0 }}</strong> من إجمالي <strong>{{ $rows->total() }}</strong> عضو مسجلين (إجمالي الصندوق: <strong>{{ $summary['total_members'] }}</strong>)
            </div>
        </div>

        <!-- Detailed Matrix Table -->
        <div class="card shadow-sm border-0">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0" id="matrixTable">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th class="text-start">العضو / الرقم القومي</th>
                            <th>جهة العمل</th>
                            <th>الحالة الوظيفية</th>
                            
                            @if(($stream ?? 'all') !== 'loans')
                                <th class="bg-secondary text-white">اشتراك مطلوب</th>
                                <th class="bg-secondary text-white">اشتراك محصل</th>
                            @endif

                            @if(($stream ?? 'all') !== 'subscriptions')
                                <th class="bg-secondary text-white">قرض مطلوب</th>
                                <th class="bg-secondary text-white">قرض محصل</th>
                            @endif

                            <th class="bg-primary text-white">إجمالي المستحق</th>
                            <th class="bg-success text-white">إجمالي المحصل</th>
                            <th>الفرق (التسوية)</th>
                            <th>الموقف الرقابي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $index => $row)
                            <tr>
                                <td>{{ $rows->firstItem() ? ($rows->firstItem() + $index) : ($index + 1) }}</td>
                                <td class="text-start">
                                    <a href="{{ route('members.statement', $row['member']->id) }}" class="fw-bold text-decoration-none text-dark" target="_blank">
                                        {{ $row['member']->name }}
                                    </a>
                                    <div class="small text-muted font-monospace">
                                        {{ $row['member']->national_id ?: ($row['member']->employee_id ?: '---') }}
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $row['member']->department ?: 'عام' }}</span></td>
                                <td>
                                    @if($row['is_seconded'])
                                        <span class="badge bg-warning text-dark border border-dark">🏖️ إجازة بدون مرتب / إعارة</span>
                                    @else
                                        <span class="badge bg-light text-muted">على رأس العمل</span>
                                    @endif
                                </td>

                                @if(($stream ?? 'all') !== 'loans')
                                    <td>{{ number_format($row['expected_sub'], 2) }}</td>
                                    <td class="{{ $row['paid_sub'] > 0 ? 'text-success fw-bold' : 'text-muted' }}">
                                        {{ number_format($row['paid_sub'], 2) }}
                                    </td>
                                @endif

                                @if(($stream ?? 'all') !== 'subscriptions')
                                    <td>{{ number_format($row['expected_loan'], 2) }}</td>
                                    <td class="{{ $row['paid_loan'] > 0 ? 'text-success fw-bold' : 'text-muted' }}">
                                        {{ number_format($row['paid_loan'], 2) }}
                                    </td>
                                @endif

                                <td class="fw-bold text-primary bg-light">{{ number_format($row['total_expected'], 2) }}</td>
                                <td class="fw-bold text-success bg-light">{{ number_format($row['total_paid'], 2) }}</td>
                                <td class="fw-bold" dir="ltr">
                                    @if($row['diff'] < -0.01)
                                        <span class="text-danger">{{ number_format($row['diff'], 2) }}</span>
                                    @elseif($row['diff'] > 0.01)
                                        <span class="text-warning">+{{ number_format($row['diff'], 2) }}</span>
                                    @else
                                        <span class="text-muted">0.00</span>
                                    @endif
                                </td>
                                <td>
                                    @if($row['status'] == 'match')
                                        <span class="badge bg-success">✅ مسدد ومطابق</span>
                                    @elseif($row['status'] == 'deficit')
                                        <span class="badge bg-danger">🚨 عجز توريد</span>
                                    @elseif($row['status'] == 'surplus')
                                        <span class="badge bg-warning text-dark">⚠️ زيادة مخصومة</span>
                                    @elseif($row['status'] == 'unpaid')
                                        <span class="badge bg-danger">❌ غير مسدد</span>
                                    @else
                                        <span class="badge bg-secondary">لا يوجد التزام</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($stream ?? 'all') == 'all' ? 12 : 10 }}" class="py-5 text-muted">
                                    <h5>لا توجد بيانات تطابق شروط التصفية المحددة.</h5>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rows->hasPages())
            <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    الصفحة <strong>{{ $rows->currentPage() }}</strong> من <strong>{{ $rows->lastPage() }}</strong> (إجمالي {{ $rows->total() }} سجل)
                </div>
                <div>
                    {{ $rows->links('pagination::bootstrap-5') }}
                </div>
            </div>
            @endif
        </div>
    @endif
</div>

<script>
    function toggleMatrixStreamDetails() {
        const stream = document.getElementById('matrixStreamSelect').value;
        const detailsRow = document.getElementById('matrixSubDetailsRow');
        if (stream === 'subscriptions') {
            detailsRow.style.display = 'flex';
        } else {
            detailsRow.style.display = 'none';
            document.getElementById('matrixSubscriptionType').value = '';
            document.getElementById('matrixSubscriptionDetail').innerHTML = '<option value="">-- كافة البنود الفرعية --</option>';
        }
    }

    function updateMatrixDetailsDropdown() {
        const typeSelect = document.getElementById('matrixSubscriptionType');
        const detailSelect = document.getElementById('matrixSubscriptionDetail');
        detailSelect.innerHTML = '<option value="">-- كافة البنود الفرعية --</option>';

        const selectedOption = typeSelect.options[typeSelect.selectedIndex];
        if (selectedOption && selectedOption.dataset.details) {
            try {
                const details = JSON.parse(selectedOption.dataset.details);
                details.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    detailSelect.appendChild(opt);
                });
            } catch (e) {
                console.error(e);
            }
        }
    }

    document.getElementById('matrixSearch')?.addEventListener('keyup', function() {
        const val = this.value.toLowerCase();
        const rows = document.querySelectorAll('#matrixTable tbody tr');
        rows.forEach(r => {
            r.style.display = r.innerText.toLowerCase().includes(val) ? '' : 'none';
        });
    });
</script>
@endsection

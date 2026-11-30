@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 py-3" dir="rtl">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">
                <span class="badge bg-primary p-2 fs-5 me-1">🛡️</span> درع السلامة الرقابية والامتثال اللائحي اللحظي
            </h3>
            <p class="text-muted small mb-0">المراقبة اللحظية للحدود القانونية وسقوف المحافظ والتنبيهات الاستباقية طبقاً للائحة التنفيذية المعتمدة</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('compliance.index') }}" class="d-flex align-items-center gap-2">
                <label for="as_of" class="small fw-bold text-muted mb-0">الموقف بتاريخ:</label>
                <input type="date" id="as_of" name="as_of" value="{{ optional($asOfDate)->format('Y-m-d') ?: date('Y-m-d') }}" class="form-control form-control-sm" style="width: 150px;">
                <button type="submit" class="btn btn-sm btn-primary fw-bold">تحديث</button>
            </form>
            <a href="{{ route('compliance.print', array_filter(['as_of' => optional($asOfDate)->format('Y-m-d')])) }}" target="_blank" class="btn btn-sm btn-dark fw-bold shadow-sm d-flex align-items-center gap-1">
                <i class="fas fa-print"></i> 🖨️ طباعة التقرير (A4)
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-right me-1"></i> العودة
            </a>
        </div>
    </div>

    <!-- بطاقات أصول وأموال الصندوق الإجمالية -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 rounded-3 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%) !important;">
                <div class="small fw-bold text-uppercase" style="color: #93c5fd !important; letter-spacing: 0.5px;">إجمالي أموال الصندوق الرقابية (Total Fund Assets)</div>
                <div class="fs-2 fw-bold mt-2 font-monospace" style="color: #ffffff !important;">{{ number_format($metrics['total_fund_assets'], 2) }} <span class="fs-5 fw-normal" style="color: #cbd5e1 !important;">ج.م</span></div>
                <div class="small mt-2" style="color: #e2e8f0 !important;">الأساس الحاكم لاحتساب سقف القروض وعتبة السيولة</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 rounded-3 text-white" style="background: linear-gradient(135deg, #064e3b 0%, #047857 100%) !important;">
                <div class="small fw-bold text-uppercase" style="color: #a7f3d0 !important; letter-spacing: 0.5px;">السيولة النقدية والبنوك (Liquid Cash & Banks)</div>
                <div class="fs-2 fw-bold mt-2 font-monospace" style="color: #ffffff !important;">{{ number_format($metrics['liquid_balance'], 2) }} <span class="fs-5 fw-normal" style="color: #cbd5e1 !important;">ج.م</span></div>
                <div class="small mt-2" style="color: #e2e8f0 !important;">أرصدة الحسابات الجارية وأذون الخزينة السائلة</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-4 rounded-3 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;">
                <div class="small fw-bold text-uppercase" style="color: #bfdbfe !important; letter-spacing: 0.5px;">المحفظة الاستثمارية والودائع (Investments Portfolio)</div>
                <div class="fs-2 fw-bold mt-2 font-monospace" style="color: #ffffff !important;">{{ number_format($metrics['investments_balance'], 2) }} <span class="fs-5 fw-normal" style="color: #cbd5e1 !important;">ج.م</span></div>
                <div class="small mt-2" style="color: #e2e8f0 !important;">الودائع البنكية وشهادات الاستثمار المعتمدة</div>
            </div>
        </div>
    </div>

    <!-- شبكة الحدود اللائحية الأربعة (4 Statutory Ceilings) -->
    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-balance-scale text-primary me-2"></i> حدود الأمان والامتثال للائحة التنفيذية</h5>
    
    <div class="row g-3 mb-4">
        <!-- 1. سقف القروض (مادة 17 بند 12) -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white border-top border-4 {{ $metrics['loans_ceiling']['status'] == 'safe' ? 'border-success' : ($metrics['loans_ceiling']['status'] == 'warning' ? 'border-warning' : 'border-danger') }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge {{ $metrics['loans_ceiling']['status'] == 'safe' ? 'bg-success' : ($metrics['loans_ceiling']['status'] == 'warning' ? 'bg-warning text-dark' : 'bg-danger') }}">
                        {{ $metrics['loans_ceiling']['article'] }}
                    </span>
                    <span class="fw-bold small {{ $metrics['loans_ceiling']['status'] == 'safe' ? 'text-success' : 'text-danger' }}">
                        {{ $metrics['loans_ceiling']['status'] == 'safe' ? '✓ آمن وملتزم' : ($metrics['loans_ceiling']['status'] == 'warning' ? '⚠ تحذير اقتراب' : '✗ تجاوز السقف') }}
                    </span>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ $metrics['loans_ceiling']['title'] }}</h6>
                <p class="small text-muted mb-2" style="font-size: 0.8rem;">{{ $metrics['loans_ceiling']['description'] }}</p>
                
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="fs-4 fw-bold font-monospace">{{ $metrics['loans_ceiling']['ratio'] }}%</span>
                    <small class="text-muted">الحد الأقصى: <strong>25%</strong></small>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <div class="progress-bar {{ $metrics['loans_ceiling']['status'] == 'safe' ? 'bg-success' : ($metrics['loans_ceiling']['status'] == 'warning' ? 'bg-warning' : 'bg-danger') }}" 
                         style="width: {{ min(100, ($metrics['loans_ceiling']['ratio'] / 25) * 100) }}%;"></div>
                </div>
                <div class="small text-muted border-top pt-2 mt-auto">
                    <div>القروض القائمة: <strong>{{ number_format($metrics['loans_ceiling']['current_value'], 2) }} ج.م</strong></div>
                    <div>الهامش المتاح: <strong class="text-success">{{ number_format($metrics['loans_ceiling']['available_margin'], 2) }} ج.م</strong></div>
                </div>
            </div>
        </div>

        <!-- 2. سقف المصروفات الإدارية (مادة 21) -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white border-top border-4 {{ $metrics['admin_expenses']['status'] == 'safe' ? 'border-success' : ($metrics['admin_expenses']['status'] == 'warning' ? 'border-warning' : 'border-danger') }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge {{ $metrics['admin_expenses']['status'] == 'safe' ? 'bg-success' : ($metrics['admin_expenses']['status'] == 'warning' ? 'bg-warning text-dark' : 'bg-danger') }}">
                        {{ $metrics['admin_expenses']['article'] }}
                    </span>
                    <span class="fw-bold small {{ $metrics['admin_expenses']['status'] == 'safe' ? 'text-success' : 'text-danger' }}">
                        {{ $metrics['admin_expenses']['status'] == 'safe' ? '✓ آمن وملتزم' : '⚠ تحذير تجاوز' }}
                    </span>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ $metrics['admin_expenses']['title'] }}</h6>
                <p class="small text-muted mb-2" style="font-size: 0.8rem;">{{ $metrics['admin_expenses']['description'] }}</p>
                
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="fs-4 fw-bold font-monospace">{{ $metrics['admin_expenses']['ratio'] }}%</span>
                    <small class="text-muted">الحد الأقصى: <strong>3%</strong></small>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <div class="progress-bar {{ $metrics['admin_expenses']['status'] == 'safe' ? 'bg-success' : ($metrics['admin_expenses']['status'] == 'warning' ? 'bg-warning' : 'bg-danger') }}" 
                         style="width: {{ min(100, ($metrics['admin_expenses']['ratio'] / 3) * 100) }}%;"></div>
                </div>
                <div class="small text-muted border-top pt-2 mt-auto">
                    <div>المصروفات الفعلية: <strong>{{ number_format($metrics['admin_expenses']['current_value'], 2) }} ج.م</strong></div>
                    <div>اشتراكات السنة: <strong>{{ number_format($metrics['admin_expenses']['year_subscriptions'], 2) }} ج.م</strong></div>
                </div>
            </div>
        </div>

        <!-- 3. سقف العهدة النقدية في الخزينة (مادة 18) -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white border-top border-4 {{ $metrics['petty_cash']['status'] == 'safe' ? 'border-success' : 'border-danger' }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge {{ $metrics['petty_cash']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}">
                        {{ $metrics['petty_cash']['article'] }}
                    </span>
                    <span class="fw-bold small {{ $metrics['petty_cash']['status'] == 'safe' ? 'text-success' : 'text-danger' }}">
                        {{ $metrics['petty_cash']['status'] == 'safe' ? '✓ عهدة نظامية' : '✗ تجاوز الحد الأقصى' }}
                    </span>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ $metrics['petty_cash']['title'] }}</h6>
                <p class="small text-muted mb-2" style="font-size: 0.8rem;">{{ $metrics['petty_cash']['description'] }}</p>
                
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="fs-4 fw-bold font-monospace">{{ number_format($metrics['petty_cash']['current_value'], 2) }} ج.م</span>
                    <small class="text-muted">السقف: <strong>500 ج.م</strong></small>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <div class="progress-bar {{ $metrics['petty_cash']['status'] == 'safe' ? 'bg-success' : 'bg-danger' }}" 
                         style="width: {{ min(100, ($metrics['petty_cash']['current_value'] / 500) * 100) }}%;"></div>
                </div>
                <div class="small text-muted border-top pt-2 mt-auto">
                    <div>الحد الأقصى للصرف النقدي: <strong>100 ج.م</strong></div>
                    <div>ما زاد على 100 ج: <strong class="text-primary">يُصرف بشيك بنكي إلزامياً</strong></div>
                </div>
            </div>
        </div>

        <!-- 4. مؤشر استقرار السيولة والخروج التراكمي (مادة 12 مكرر 3) -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3 bg-white border-top border-4 {{ $metrics['liquidity_exit']['status'] == 'safe' ? 'border-success' : 'border-warning' }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge {{ $metrics['liquidity_exit']['status'] == 'safe' ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ $metrics['liquidity_exit']['article'] }}
                    </span>
                    <span class="fw-bold small {{ $metrics['liquidity_exit']['status'] == 'safe' ? 'text-success' : 'text-warning' }}">
                        {{ $metrics['liquidity_exit']['status'] == 'safe' ? '✓ سيولة مستقرة' : '⚠ اقتراب عتبة الخروج' }}
                    </span>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ $metrics['liquidity_exit']['title'] }}</h6>
                <p class="small text-muted mb-2" style="font-size: 0.8rem;">{{ $metrics['liquidity_exit']['description'] }}</p>
                
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="fs-4 fw-bold font-monospace">{{ $metrics['liquidity_exit']['ratio'] }}%</span>
                    <small class="text-muted">عتبة التدخل: <strong>20%</strong></small>
                </div>
                <div class="progress mb-2" style="height: 8px;">
                    <div class="progress-bar {{ $metrics['liquidity_exit']['status'] == 'safe' ? 'bg-success' : 'bg-warning' }}" 
                         style="width: {{ min(100, ($metrics['liquidity_exit']['ratio'] / 20) * 100) }}%;"></div>
                </div>
                <div class="small text-muted border-top pt-2 mt-auto">
                    <div>المزايا المنصرفة للسنة: <strong>{{ number_format($metrics['liquidity_exit']['current_value'], 2) }} ج.م</strong></div>
                    <div>التوازن الاكتواري: <strong class="text-success">مستقر ومطابق</strong></div>
                </div>
            </div>
        </div>
    </div>

    <!-- مركز التنبيهات والاستشعار الذكي الاستباقي -->
    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-bell text-warning me-2"></i> مركز التنبيهات والاستشعار الذكي الاستباقي (Early-Warning Engine)</h5>

    <div class="row g-4 mb-4">
        <!-- 1. المقتربون من سن التقاعد (سن 60) -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-user-clock text-info me-2"></i> المقتربون من سن المعاش خلال 6 أشهر
                    </h6>
                    <span class="badge bg-info-subtle text-info border px-2">{{ $alerts['approaching_retirement_total'] ?? count($alerts['approaching_retirement']) }} أعضاء</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>اسم العضو</th>
                                    <th>تاريخ بلوغ الستين</th>
                                    <th>المتبقي</th>
                                    <th>موقف السلف / القروض</th>
                                    <th class="text-center">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($alerts['approaching_retirement'] as $item)
                                <tr>
                                    <td class="fw-bold">
                                        <a href="{{ route('members.statement', $item['member']->id) }}" class="text-decoration-none text-dark">
                                            {{ $item['member']->name }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $item['member']->job_title ?? 'موظف' }}</div>
                                    </td>
                                    <td>{{ $item['retirement_date'] }}</td>
                                    <td>
                                        @if($item['is_already_reached'])
                                            <span class="badge bg-danger">بلغ المعاش</span>
                                        @else
                                            <span class="badge bg-warning text-dark">{{ $item['days_remaining'] }} يوم</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item['has_loan'])
                                            <span class="badge bg-danger-subtle text-danger border border-danger">
                                                قرض قائم: {{ number_format($item['loan_balance'], 2) }} ج
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success">خالٍ من المديونية</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('benefits.calculate', ['member_id' => $item['member']->id]) }}" class="btn btn-xs btn-outline-primary py-0 px-2 fw-bold" title="احتساب الميزة التأمينية">
                                            تصفية
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">لا يوجد أعضاء يقتربون من سن الستين خلال الفترة القريبة.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. المتأخرون عن سداد الاشتراكات لشهرين (المادة 7) -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-exclamation-triangle text-danger me-2"></i> المتأخرون عن سداد الاشتراكات لشهرين (المادة 7)
                    </h6>
                    <span class="badge bg-danger text-white border px-2">{{ number_format($alerts['delinquent_members_total'] ?? count($alerts['delinquent_members'])) }} إنذاراً مستحقاً</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>اسم العضو</th>
                                    <th>الرقم القومي</th>
                                    <th>الجهة / الإدارة</th>
                                    <th class="text-center">خطاب الإنذار الرسمي</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($alerts['delinquent_members'] as $dMember)
                                <tr>
                                    <td class="fw-bold">
                                        <a href="{{ route('members.statement', $dMember->id) }}" class="text-decoration-none text-dark">
                                            {{ $dMember->name }}
                                        </a>
                                    </td>
                                    <td class="font-monospace">{{ $dMember->national_id }}</td>
                                    <td>{{ $dMember->department ?? 'الإدارة العامة' }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('compliance.warning_letter', $dMember->id) }}" target="_blank" class="btn btn-xs btn-outline-danger py-0 px-2 fw-bold">
                                            <i class="fas fa-envelope-open-text me-1"></i> طباعة الإنذار (مادة 7)
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">سجل الاشتراكات منتظم بالكامل ولا توجد تأخيرات تستوجب إنذارات.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted">
                        عرض عينة سريعة (أول {{ count($alerts['delinquent_members']) }} أعضاء) من إجمالي <strong>{{ number_format($alerts['delinquent_members_total'] ?? count($alerts['delinquent_members'])) }}</strong> عضواً عاملاً متأخراً عن السداد.
                    </div>
                    <a href="{{ route('compliance.print') }}" target="_blank" class="btn btn-sm btn-outline-danger fw-bold py-1 px-3">
                        <i class="fas fa-print me-1"></i> التقرير الرقابي الشامل
                    </a>
                </div>
            </div>
        </div>

        <!-- 3. دفاتر الشيكات المشرفة على النفاد -->
        @if(count($alerts['critical_checkbooks']) > 0)
        <div class="col-12">
            <div class="alert alert-warning border-0 shadow-sm p-3 rounded-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="fs-2 text-warning"><i class="fas fa-money-check"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">تنبيه نفاذ دفاتر الشيكات البنكية:</h6>
                        <div class="small">
                            يوجد دفاتر شيكات أوشكت على النفاد (5 شيكات متاحة فأقل). يرجى طلب دفاتر شيكات جديدة من البنك فوراً لضمان عدم تعطل صرف المزايا والقروض.
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @foreach($alerts['critical_checkbooks'] as $crit)
                        @php
                            $checkbook = is_array($crit) ? ($crit['checkbook'] ?? null) : $crit;
                            $availableCount = is_array($crit)
                                ? ($crit['available_count'] ?? ($checkbook?->available_count ?? 0))
                                : ($checkbook->available_count ?? 0);
                        @endphp
                        @if($checkbook)
                            <span class="badge bg-danger p-2 fs-6">
                                {{ $checkbook->bank?->name ?? 'بنك غير محدد' }} — دفتر #{{ $checkbook->book_number }}
                                @if($checkbook->start_check_number && $checkbook->end_check_number)
                                    (الفئة: {{ $checkbook->start_check_number }} - {{ $checkbook->end_check_number }})
                                @endif
                                : متبقي {{ $availableCount }} شيك فقط
                            </span>
                        @endif
                    @endforeach
                    <a href="{{ route('banks.index') }}" class="btn btn-sm btn-dark fw-bold">إدارة البنوك</a>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

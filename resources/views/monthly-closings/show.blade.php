@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl" style="max-width: 1100px;">
    <!-- الترويسة -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-calendar-check text-primary me-2"></i>
                ملف إغلاق الشهر المحاسبي: شهر {{ $monthlyClosing->month }} / {{ $monthlyClosing->year }}
            </h4>
            <span class="text-muted">
                الفترة من: <strong>{{ $monthlyClosing->starts_at->format('Y/m/d') }}</strong> إلى: <strong>{{ $monthlyClosing->ends_at->format('Y/m/d') }}</strong>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('monthly_closings.index', ['year' => $monthlyClosing->year]) }}" class="btn btn-sm btn-secondary fw-bold">
                ← قائمة الشهور
            </a>
            @if($monthlyClosing->status == 'closed')
                <a href="{{ route('monthly_closings.print', $monthlyClosing) }}" target="_blank" class="btn btn-sm btn-primary fw-bold">
                    🖨️ طباعة ملف الإغلاق المعتمد
                </a>
            @endif
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div> @endif

    <!-- بطاقة حالة الشهر -->
    <div class="card border-0 shadow-sm mb-4 {{ $monthlyClosing->status == 'closed' ? 'bg-success text-white' : 'bg-warning text-dark' }}">
        <div class="card-body p-4 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1">
                    @if($monthlyClosing->status == 'closed')
                        <i class="fas fa-lock me-2"></i>الشهر مغلق ومقفل الحركات المالية نهائياً
                    @else
                        <i class="fas fa-lock-open me-2"></i>الشهر مفتوح وقيد إدخال العمليات والمراجعة
                    @endif
                </h4>
                <p class="mb-0 opacity-90">
                    @if($monthlyClosing->status == 'closed')
                        تم الإغلاق بتاريخ {{ $monthlyClosing->closed_at?->format('Y/m/d H:i') }} بواسطة {{ $monthlyClosing->closedByUser->name ?? 'مدير الحسابات' }}. لا يسمح بالنظام بإجراء أي تعديل أو حذف رجعي في هذا الشهر.
                    @else
                        يمكنك مراجعة كافة المؤشرات والأرقام المحققة أدناه ثم اعتماد إغلاق الشهر وقفل الحركات تمهيداً لفتح الشهر الجديد.
                    @endif
                </p>
            </div>
            @if($monthlyClosing->status == 'closed')
                <!-- زر إعادة الفتح للطوارئ -->
                <button type="button" class="btn btn-outline-light btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#reopenModal">
                    <i class="fas fa-unlock"></i> إعادة فتح الشهر (للطوارئ)
                </button>
            @endif
        </div>
    </div>

    <!-- بطاقات المؤشرات المالية للشهر -->
    <div class="row g-3 mb-4">
        <!-- المتحصلات -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 h-100 border-start border-4 border-success">
                <small class="text-muted fw-bold">الاشتراكات المحصلة</small>
                <div class="fs-4 fw-bold text-success mt-1 font-monospace">{{ number_format($data['subscriptions']['total_amount'], 2) }} ج.م</div>
                <small class="text-muted">عدد: {{ $data['subscriptions']['count'] }} حركة اشتراك</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 h-100 border-start border-4 border-info">
                <small class="text-muted fw-bold">أقساط القروض المحصلة</small>
                <div class="fs-4 fw-bold text-info mt-1 font-monospace">{{ number_format($data['installments_collected']['total_amount'], 2) }} ج.م</div>
                <small class="text-muted">عدد: {{ $data['installments_collected']['count'] }} قسط مسدد</small>
            </div>
        </div>
        <!-- المنصرفات -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 h-100 border-start border-4 border-warning">
                <small class="text-muted fw-bold">القروض المنصرفة</small>
                <div class="fs-4 fw-bold text-dark mt-1 font-monospace">{{ number_format($data['loans_disbursed']['total_amount'], 2) }} ج.م</div>
                <small class="text-muted">عدد: {{ $data['loans_disbursed']['count'] }} قرض معتمد</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-white p-3 h-100 border-start border-4 border-danger">
                <small class="text-muted fw-bold">المزايا التأمينية المنصرفة</small>
                <div class="fs-4 fw-bold text-danger mt-1 font-monospace">{{ number_format($data['benefits_paid']['total_amount'], 2) }} ج.م</div>
                <small class="text-muted">عدد: {{ $data['benefits_paid']['count'] }} مطالبة ميزة</small>
            </div>
        </div>
    </div>

    <!-- بطاقة صافي التدفق الشهري والقيود المحاسبية -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white p-4 h-100">
                <h5 class="fw-bold text-dark mb-3"><i class="fas fa-balance-scale text-primary me-2"></i>ملخص حركة السيولة الشهرية</h5>
                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                    <span>إجمالي المتحصلات (اشتراكات + أقساط):</span>
                    <strong class="text-success fs-6 font-monospace">+ {{ number_format($data['cash_flow']['total_inflows'], 2) }} ج.م</strong>
                </div>
                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                    <span>إجمالي المنصرفات (قروض + مزايا):</span>
                    <strong class="text-danger fs-6 font-monospace">- {{ number_format($data['cash_flow']['total_outflows'], 2) }} ج.م</strong>
                </div>
                <div class="d-flex justify-content-between pt-2">
                    <span class="fw-bold fs-6">صافي التدفق النقدي للشهر:</span>
                    <strong class="fs-5 font-monospace {{ $data['cash_flow']['net_flow'] >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($data['cash_flow']['net_flow'], 2) }} ج.م
                    </strong>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm bg-white p-4 h-100">
                <h5 class="fw-bold text-dark mb-3"><i class="fas fa-book text-primary me-2"></i>القيود ومطابقة اليومية العامة</h5>
                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                    <span>عدد القيود المسجلة خلال الشهر:</span>
                    <strong class="fs-6">{{ $data['journal_entries']['count'] }} قيد محاسبي</strong>
                </div>
                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                    <span>إجمالي الجانب المدين:</span>
                    <strong class="font-monospace">{{ number_format($data['journal_entries']['total_debit'], 2) }} ج.م</strong>
                </div>
                <div class="d-flex justify-content-between pt-2">
                    <span>إجمالي الجانب الدائن:</span>
                    <strong class="font-monospace">{{ number_format($data['journal_entries']['total_credit'], 2) }} ج.م</strong>
                </div>
                @php
                    $isBalanced = abs($data['journal_entries']['total_debit'] - $data['journal_entries']['total_credit']) < 0.01;
                @endphp
                <div class="mt-3 text-center">
                    @if($isBalanced)
                        <span class="badge bg-success px-3 py-2"><i class="fas fa-check-circle me-1"></i> القيود متوازنة محاسبياً بدقة</span>
                    @else
                        <span class="badge bg-danger px-3 py-2"><i class="fas fa-exclamation-triangle me-1"></i> تنبيه: يوجد فارق في توازن القيود</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- تنفيذ الإغلاق إن كان مفتوحاً -->
    @if($monthlyClosing->status == 'open')
    <div class="card border-primary shadow-sm bg-light mb-4">
        <div class="card-body p-4 text-center">
            <h5 class="fw-bold text-primary mb-2">إجراء إغلاق وقفل الشهر المحاسبي</h5>
            <p class="text-muted mb-3" style="max-width: 700px; margin: 0 auto;">
                عند تنفيذ الإغلاق، سيتم حفظ لقطة معتمدة لكافة الأرقام المحاسبية، وقفل الشهر ضد أي تعديل، وفتح دورة الشهر التالي تلقائياً.
            </p>
            <form action="{{ route('monthly_closings.execute', $monthlyClosing) }}" method="POST" onsubmit="return confirm('تأكيد إغلاق وقفل الشهر المحاسبي رسمياً؟');">
                @csrf
                <div class="mb-3" style="max-width: 600px; margin: 0 auto;">
                    <textarea name="closing_notes" class="form-control" rows="2" placeholder="ملاحظات أو توصيات إغلاق الشهر (اختياري)..."></textarea>
                </div>
                <button type="submit" class="btn btn-success btn-lg px-5 fw-bold shadow">
                    <i class="fas fa-lock me-2"></i> اعتماد وإغلاق شهر ({{ $monthlyClosing->month }}/{{ $monthlyClosing->year }})
                </button>
            </form>
        </div>
    </div>
    @endif

    <!-- نافذة إعادة الفتح للطوارئ -->
    @if($monthlyClosing->status == 'closed')
    <div class="modal fade text-start" id="reopenModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">إعادة فتح الشهر المحاسبي</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('monthly_closings.reopen', $monthlyClosing) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-warning small">
                            <strong>تنبيه إداري رقابي:</strong> إعادة فتح الشهر يلغي قفل العمليات ويتطلب تسبيباً رسمياً يوثق في سجل التدقيق.
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">سبب إعادة الفتح: *</label>
                            <textarea name="reopen_reason" class="form-control" rows="3" placeholder="اكتب سبب إعادة الفتح..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-danger fw-bold">تأكيد إعادة الفتح</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@props([
    'amount' => null,
    'purpose' => 'سداد المستحقات المالية',
    'deadlineDays' => 15,
    'member' => null,
    'showWorkplaceOption' => true,
])

@php
    $bank = \App\Models\Bank::where('name', 'like', '%الأهلي%')->first() ?? \App\Models\Bank::first();
@endphp

<div class="payment-instructions-card p-3 my-3 border border-dark rounded bg-light" style="font-size: 13px; line-height: 1.7;">
    <div class="d-flex align-items-center mb-2 pb-1 border-bottom border-secondary">
        <i class="fas fa-university text-primary fs-5 me-2"></i>
        <strong class="fs-6 text-dark">طرق وقنوات السداد المعتمدة رسمياً لدى الصندوق:</strong>
    </div>

    <div class="row g-3">
        <!-- الخيار الأول: الإيداع أو التحويل البنكي المباشر (المعتمد رقابياً) -->
        <div class="{{ $showWorkplaceOption ? 'col-md-7' : 'col-12' }}">
            <div class="p-2 bg-white rounded border border-secondary h-100">
                <div class="fw-bold text-primary mb-1">
                    <i class="fas fa-money-check-alt me-1"></i> أولاً: الإيداع أو التحويل البنكي المباشر (حساب الصندوق الرسمي):
                </div>
                <table class="table table-sm table-borderless mb-1 small">
                    <tr>
                        <td class="fw-bold text-muted" style="width: 110px;">البنك المعتمد:</td>
                        <td class="fw-bold text-dark">{{ $bank->name ?? 'البنك الأهلي المصري' }} (فرع {{ $bank->branch ?? 'العاصمة' }})</td>
                    </tr>
                    <tr>
                        <td class="fw-bold text-muted">رقم الحساب:</td>
                        <td class="font-monospace fw-bold text-dark fs-6">{{ $bank->account_number ?? '0093070621919400019' }}</td>
                    </tr>
                    @if(!empty($bank->iban))
                    <tr>
                        <td class="fw-bold text-muted">رقم الآيبان (IBAN):</td>
                        <td class="font-monospace small text-dark">{{ $bank->iban }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="fw-bold text-muted">اسم المستفيد:</td>
                        <td class="fw-bold text-dark">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</td>
                    </tr>
                </table>
                <div class="alert alert-warning py-1 px-2 mb-0 small border border-warning" style="font-size: 11.5px;">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    <strong>تنبيه إلزامي:</strong> يجب تدوين اسم العضو رباعياً (<strong>{{ $member->name ?? 'العضو' }}</strong>) وكود العضو (<strong>{{ $member->code ?? ($member->id ?? '---') }}</strong>) في خانة المودع بإيصال التحويل، مع إرسال صورة الإشعار البنكي لإدارة الصندوق لقيد السداد بالدفاتر وإصدار سند القبض.
                </div>
            </div>
        </div>

        @if($showWorkplaceOption)
        <!-- الخيار الثاني: الاستقطاع من جهة العمل -->
        <div class="col-md-5">
            <div class="p-2 bg-white rounded border border-secondary h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="fw-bold text-dark mb-1">
                        <i class="fas fa-building me-1 text-secondary"></i> ثانياً: الاستقطاع المالي عبر جهة العمل:
                    </div>
                    <p class="small text-muted mb-2">
                        يمكن للعضو تقديم طلب كتابي رسمي للإدارة المالية بجهة عمله (<strong>{{ $member->entity?->name ?? 'الهيئة العامة للطرق والكباري' }}</strong>) لإدراج المبالغ المستحقة ضمن استقطاعات المرتب الشهرية وتوريدها لحساب الصندوق بموجب شيكات التوريد الدورية.
                    </p>
                </div>
                <div class="text-muted small border-top pt-1 mt-1">
                    <i class="fas fa-shield-alt text-success me-1"></i>
                    <span>لا يُعتد بأي سداد نقدي خارج القنوات المصرفية والحسابات البنكية المعتمدة للصندوق.</span>
                </div>
            </div>
        </div>
        @endif
    </div>

    @if($amount)
    <div class="mt-2 pt-2 border-top border-secondary d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <span class="fw-bold text-dark">المبلغ الإجمالي المستحق:</span>
            <span class="fs-6 fw-bold text-danger font-monospace mx-1">{{ number_format($amount, 2) }} ج.م</span>
            <span class="small text-muted">({{ $purpose }})</span>
        </div>
        @if($deadlineDays)
        <div class="small fw-bold text-dark">
            <i class="fas fa-clock text-danger me-1"></i>
            <span>المهلة المحددة للسداد: <strong>{{ $deadlineDays }} يوماً</strong> من تاريخ الإخطار.</span>
        </div>
        @endif
    </div>
    @endif
</div>

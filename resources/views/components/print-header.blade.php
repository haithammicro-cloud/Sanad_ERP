@props([
    'title' => 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري',
    'subtitle' => 'المنشأ بقرار وزير الاقتصاد رقم 548 لسنة 1994',
    'docTitle' => '',
    'serial' => null,
    'date' => null,
])

<div {{ $attributes->merge(['class' => 'print-header mb-4 pb-3 border-bottom text-center']) }}>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="text-start small text-muted d-flex align-items-center gap-2">
            @if(fund_logo())
                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 52px; max-width: 120px; object-fit: contain;">
            @endif
            <div>
                <div>جمهورية مصر العربية</div>
                <div>وزارة النقل</div>
                <div>{{ fund_entity() ?: 'الهيئة العامة للطرق والكباري' }}</div>
            </div>
        </div>
        <div class="text-center">
            <h5 class="fw-bold mb-1">{{ $title }}</h5>
            <small class="text-muted d-block">{{ $subtitle }}</small>
            @if($docTitle)
                <h4 class="fw-bold text-primary mt-2 mb-0">{{ $docTitle }}</h4>
            @endif
        </div>
        <div class="text-end small text-muted">
            @if($date)
                <div>التاريخ: <span class="font-monospace">{{ $date }}</span></div>
            @endif
            @if($serial)
                <div>رقم المستند: <span class="font-monospace fw-bold">{{ $serial }}</span></div>
            @endif
        </div>
    </div>
    {{ $slot }}
</div>

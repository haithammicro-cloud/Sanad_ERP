@props([
    'title' => '',
    'count' => null,
    'actions' => null,
])

<div {{ $attributes->merge(['class' => 'd-flex flex-wrap justify-content-between align-items-center mb-3 gap-2']) }}>
    <div class="d-flex align-items-center gap-2">
        @if($title)
            <h5 class="mb-0 fw-bold">{{ $title }}</h5>
        @endif
        @if($count !== null)
            <span class="badge bg-primary rounded-pill">{{ $count }}</span>
        @endif
    </div>
    <div class="d-flex align-items-center gap-2">
        {{ $actions ?? $slot }}
    </div>
</div>

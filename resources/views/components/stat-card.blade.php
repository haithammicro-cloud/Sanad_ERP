@props([
    'title' => '',
    'value' => '',
    'icon' => 'fa-chart-bar',
    'color' => 'primary',
    'subtitle' => null,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'card border-0 shadow-sm rounded-3']) }}>
    <div class="card-body p-3">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <p class="text-muted mb-1 small fw-bold">{{ $title }}</p>
                <h4 class="mb-0 fw-bold font-monospace text-{{ $color }}">{{ $value }}</h4>
                @if($subtitle)
                    <small class="text-muted d-block mt-1">{{ $subtitle }}</small>
                @endif
            </div>
            <div class="bg-{{ $color }} bg-opacity-10 text-{{ $color }} rounded-3 p-3">
                <i class="fas {{ $icon }} fa-lg"></i>
            </div>
        </div>
        @if($badge)
            <div class="mt-2">
                <span class="badge bg-{{ $color }}-subtle text-{{ $color }}">{{ $badge }}</span>
            </div>
        @endif
        {{ $slot }}
    </div>
</div>

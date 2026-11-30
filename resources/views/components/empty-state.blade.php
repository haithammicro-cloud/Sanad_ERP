@props([
    'icon' => 'fas fa-folder-open',
    'title' => 'لا توجد بيانات مسجلة حالياً',
    'message' => null,
    'actionUrl' => null,
    'actionText' => null,
    'actionIcon' => 'fas fa-plus',
    'colspan' => null,
])

@if($colspan)
    <tr>
        <td colspan="{{ $colspan }}" class="py-5 text-center text-muted bg-white">
            <div class="empty-state-inner py-3">
                <div class="empty-state-icon mb-3">
                    <i class="{{ $icon }} fa-3x text-muted opacity-50"></i>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ $title }}</h6>
                @if($message)
                    <p class="small text-muted mb-3">{{ $message }}</p>
                @endif
                @if($actionUrl && $actionText)
                    <a href="{{ $actionUrl }}" class="btn btn-sm btn-primary fw-bold px-3 shadow-sm">
                        <i class="{{ $actionIcon }} me-1"></i> {{ $actionText }}
                    </a>
                @endif
                {{ $slot }}
            </div>
        </td>
    </tr>
@else
    <div {{ $attributes->merge(['class' => 'empty-state text-center py-5 bg-white rounded border border-dashed my-3 p-4']) }}>
        <div class="empty-state-icon mb-3">
            <i class="{{ $icon }} fa-3x text-muted opacity-50"></i>
        </div>
        <h5 class="fw-bold text-dark mb-2">{{ $title }}</h5>
        @if($message)
            <p class="text-muted small mb-3 mx-auto" style="max-width: 450px;">{{ $message }}</p>
        @endif
        @if($actionUrl && $actionText)
            <a href="{{ $actionUrl }}" class="btn btn-primary fw-bold px-4 shadow-sm">
                <i class="{{ $actionIcon }} me-1"></i> {{ $actionText }}
            </a>
        @endif
        {{ $slot }}
    </div>
@endif

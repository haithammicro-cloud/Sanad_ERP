@props([
    'title' => null,
    'icon' => null,
    'badge' => null,
    'badgeClass' => 'bg-primary',
    'actions' => null,
    'pagination' => null,
    'striped' => true,
    'hover' => true,
    'bordered' => false,
    'cardClass' => 'border-0 shadow-sm mb-4',
    'tableClass' => 'align-middle mb-0 text-center',
])

<div {{ $attributes->merge(['class' => 'card ' . $cardClass]) }}>
    @if($title || $actions || isset($headerActions))
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                @if($icon)
                    <i class="{{ $icon }} text-primary fs-5"></i>
                @endif
                <h6 class="fw-bold mb-0 text-dark">{{ $title }}</h6>
                @if($badge !== null)
                    <span class="badge {{ $badgeClass }} rounded-pill small">{{ $badge }}</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2">
                {{ $headerActions ?? $actions }}
            </div>
        </div>
    @endif

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table {{ $striped ? 'table-striped ' : '' }}{{ $hover ? 'table-hover ' : '' }}{{ $bordered ? 'table-bordered ' : '' }}{{ $tableClass }}">
                @if(isset($headers))
                    <thead class="table-dark">
                        {{ $headers }}
                    </thead>
                @endif
                <tbody>
                    {{ $slot }}
                </tbody>
                @if(isset($tfoot))
                    <tfoot class="table-light fw-bold">
                        {{ $tfoot }}
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    @if($pagination && method_exists($pagination, 'hasPages') && $pagination->hasPages())
        <div class="card-footer bg-white d-flex justify-content-center py-3 border-top d-print-none" dir="ltr">
            {{ $pagination->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

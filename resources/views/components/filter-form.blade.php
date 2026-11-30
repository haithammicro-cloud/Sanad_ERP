@props([
    'action',
    'method' => 'GET',
    'resetUrl' => null,
    'searchName' => 'search',
    'searchValue' => request('search'),
    'searchPlaceholder' => 'ابحث بالاسم أو الرقم القومي أو الكود...',
    'showSearch' => true,
    'cardClass' => 'border-0 shadow-sm mb-4 bg-light d-print-none',
])

<div {{ $attributes->merge(['class' => 'card ' . $cardClass]) }}>
    <div class="card-body p-3">
        <form action="{{ $action }}" method="{{ $method }}" class="row g-2 align-items-end">
            @if($showSearch)
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-muted mb-1">بحث سريع</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="{{ $searchName }}" value="{{ $searchValue }}" class="form-control form-control-sm border-start-0" placeholder="{{ $searchPlaceholder }}">
                    </div>
                </div>
            @endif

            {{ $slot }}

            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                    <i class="fas fa-filter me-1"></i> تصفية
                </button>
                @if($resetUrl)
                    <a href="{{ $resetUrl }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-undo me-1"></i> إلغاء
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

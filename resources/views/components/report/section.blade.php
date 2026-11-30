@props(['title', 'badge' => null])

<div class="section-header">
    <span>{{ $title }}</span>
    @if($badge)
        <span style="font-size: 8pt; font-weight: normal; margin-right: 6px; padding: 1px 6px; background-color: #E2E8F0; color: #334155; border-radius: 3px;">
            {{ $badge }}
        </span>
    @endif
</div>

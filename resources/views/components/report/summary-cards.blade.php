@props(['cards' => []])

@if(!empty($cards) && is_array($cards))
    <table width="100%" style="border-collapse: separate; border-spacing: 6px; margin-bottom: 12px; border: none;">
        <tr>
            @foreach($cards as $card)
                <td class="summary-card" style="border: 1px solid {{ $card['border'] ?? '#CBD5E1' }}; background: {{ $card['bg'] ?? '#F8FAFC' }}; vertical-align: middle; text-align: center; padding: 6px 8px;">
                    <div class="summary-card-title" style="font-size: 8pt; color: #64748B; margin-bottom: 3px;">
                        {{ $card['title'] ?? $card['label'] ?? '' }}
                    </div>
                    <div class="summary-card-value" style="font-size: 11pt; font-weight: bold; color: {{ $card['color'] ?? '#1A5276' }};">
                        {{ $card['value'] ?? '-' }}
                    </div>
                    @if(!empty($card['hint']))
                        <div style="font-size: 7pt; color: #94A3B8; margin-top: 2px;">
                            {{ $card['hint'] }}
                        </div>
                    @endif
                </td>
            @endforeach
        </tr>
    </table>
@endif

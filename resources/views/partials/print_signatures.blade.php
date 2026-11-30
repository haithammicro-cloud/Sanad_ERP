@php
    $department = $department ?? \App\Models\ReportSignature::DEPARTMENT_GENERAL;
    $officialSignatures = \App\Models\ReportSignature::getSignaturesFor($department);
    $extraSigners = $extraSigners ?? [];
@endphp

@if($officialSignatures->isNotEmpty() || !empty($extraSigners))
<div class="print-signatures-block mt-2 pt-2 border-top" style="page-break-inside: avoid !important; break-inside: avoid !important; width: 100%; box-sizing: border-box; overflow: visible !important;">
    <table class="print-signatures-table w-100 text-center" style="width: 100%; table-layout: fixed; border-collapse: separate; border-spacing: 4px 0; border: none; margin: 0 auto; overflow: visible;">
        <tbody>
            <tr style="page-break-inside: avoid !important; break-inside: avoid !important;">
                @foreach($extraSigners as $extra)
                    <td class="signature-cell" style="vertical-align: top; text-align: center; padding: 2px 3px; border: none; overflow: visible;">
                        <div class="signature-role fw-bold" style="color: #0f172a; font-size: 8.5pt; line-height: 1.3; white-space: normal; word-break: break-word; overflow-wrap: break-word; overflow: visible;">
                            {{ $extra['role'] ?? '' }}
                        </div>
                        @if(!empty($extra['name']))
                            <div class="signature-name fw-bold text-dark my-1" style="font-size: 8pt; line-height: 1.3; white-space: normal; word-break: break-word; overflow-wrap: break-word; overflow: visible;">
                                {{ $extra['name'] }}
                            </div>
                        @else
                            <div style="height: 1.3em;"></div>
                        @endif
                        <div class="signature-line-rule" style="border-bottom: 1.5px dotted #333333; width: 82%; margin: 6px auto 0; height: 1px;"></div>
                        @if(!empty($extra['note']))
                            <div class="text-muted mt-1" style="font-size: 7.5pt;">{{ $extra['note'] }}</div>
                        @endif
                    </td>
                @endforeach

                @foreach($officialSignatures as $sig)
                    @php
                        $displayName = method_exists($sig, 'getDisplayNameAttribute') ? $sig->display_name : ($sig->name ?? '');
                        if (empty($displayName)) {
                            $displayName = trim(($sig->title ?? '') . ' ' . ($sig->name ?? ''));
                        }
                    @endphp
                    <td class="signature-cell" style="vertical-align: top; text-align: center; padding: 2px 3px; border: none; overflow: visible;">
                        <div class="signature-role fw-bold" style="color: #0f172a; font-size: 8.5pt; line-height: 1.3; white-space: normal; word-break: break-word; overflow-wrap: break-word; overflow: visible;">
                            {{ $sig->role }}
                        </div>
                        <div class="signature-name fw-bold text-dark my-1" style="font-size: 8pt; line-height: 1.3; white-space: normal; word-break: break-word; overflow-wrap: break-word; overflow: visible;">
                            {{ $displayName }}
                        </div>
                        <div class="signature-line-rule" style="border-bottom: 1.5px dotted #333333; width: 82%; margin: 6px auto 0; height: 1px;"></div>
                    </td>
                @endforeach

                @if(fund_stamp())
                    <td class="signature-cell stamp-cell" style="vertical-align: top; text-align: center; width: 85px; padding: 2px 2px; border: none; overflow: visible;">
                        <div class="text-danger fw-bold mb-1" style="font-size: 8pt;">الختم الرسمي</div>
                        <img src="{{ fund_stamp() }}" alt="الختم الرسمي للصندوق" style="max-height: 60px; max-width: 60px; object-fit: contain; opacity: 0.92; display: inline-block;">
                    </td>
                @endif
            </tr>
        </tbody>
    </table>
</div>

<style>
@media print {
    .print-signatures-block {
        display: block !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        margin-top: 6px !important;
        padding-top: 4px !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
        overflow: visible !important;
        border-top: 1.5px solid #000000 !important;
    }
    .print-signatures-table {
        display: table !important;
        width: 100% !important;
        table-layout: fixed !important;
        border-collapse: separate !important;
        border-spacing: 4px 0 !important;
        border: none !important;
        margin: 0 auto !important;
        overflow: visible !important;
    }
    .print-signatures-table tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .signature-cell {
        display: table-cell !important;
        vertical-align: top !important;
        text-align: center !important;
        padding: 1px 2px !important;
        border: none !important;
        overflow: visible !important;
    }
    .signature-cell.stamp-cell {
        width: 72px !important;
    }
    .signature-role {
        font-size: 8pt !important;
        font-weight: 800 !important;
        line-height: 1.25 !important;
        color: #000000 !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        overflow: visible !important;
        margin-bottom: 2px !important;
    }
    .signature-name {
        font-size: 7.8pt !important;
        font-weight: 800 !important;
        line-height: 1.25 !important;
        color: #000000 !important;
        white-space: normal !important;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        overflow: visible !important;
        margin-top: 1px !important;
        margin-bottom: 2px !important;
    }
    .signature-line-rule {
        border-bottom: 1.5px dotted #000000 !important;
        width: 80% !important;
        margin: 6px auto 0 !important;
        height: 1px !important;
        display: block !important;
    }
}
</style>
@endif

@props(['department' => 'general', 'signatures' => null])

@php
    $items = [];

    if (!empty($signatures) && is_array($signatures)) {
        $items = $signatures;
    } else {
        // محاولة القراءة من جدول ReportSignature المعتمد بالنظام
        try {
            $sigModels = \App\Models\ReportSignature::getSignaturesFor($department);
            if ($sigModels && $sigModels->isNotEmpty()) {
                foreach ($sigModels as $sig) {
                    $items[] = [
                        'role' => $sig->role,
                        'name' => method_exists($sig, 'getDisplayNameAttribute') ? $sig->display_name : ($sig->name ?? ''),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // استيعاب أي خطأ في بيئات الاختبار
        }

        // إذا لم توجد توقيعات في الجدول، نقرأ من FundProfile المعتمد
        if (empty($items)) {
            $fp = \App\Models\FundProfile::current();
            $fpSigners = $fp->signers ?? [];

            $defaultRoles = [
                'accountant' => 'المحاسب المسؤول',
                'auditor'    => 'المراجع المالي',
                'treasurer'  => 'أمين الصندوق',
                'manager'    => 'مدير عام الصندوق',
                'chairman'   => 'رئيس مجلس الإدارة',
            ];

            foreach ($defaultRoles as $key => $roleTitle) {
                if (!empty($fpSigners[$key])) {
                    $items[] = [
                        'role' => $roleTitle,
                        'name' => $fpSigners[$key],
                    ];
                }
            }
        }

        // بديل أخير موحد إذا كان كل شيء فارغاً
        if (empty($items)) {
            $items = [
                ['role' => 'المحاسب المسؤول', 'name' => ''],
                ['role' => 'المراجع المالي', 'name' => ''],
                ['role' => 'مدير الصندوق', 'name' => ''],
                ['role' => 'رئيس مجلس الإدارة', 'name' => ''],
            ];
        }
    }

    $brand = $brand ?? (\App\Services\Reports\ReportBrand::current());
    $stampFile = (!empty($brand?->stampPath) && file_exists($brand->stampPath)) ? $brand->stampPath : null;
    $hasStamp = !empty($stampFile);
    $stampColWidth = $hasStamp ? 14 : 0;
    $colCount = max(1, count($items));
    $colWidth = floor((100 - $stampColWidth) / $colCount);
    $midIndex = (int) ceil(count($items) / 2);
@endphp

<div style="page-break-inside: avoid; break-inside: avoid; margin-top: 18px; padding-top: 6px; border-top: 1px solid #E2E8F0; position: relative; width: 100%;">
    <table width="100%" class="signatures-table" style="border-collapse: collapse; border: none; table-layout: fixed;">
        <tr>
            @foreach($items as $idx => $item)
                @if($hasStamp && $idx === $midIndex)
                    <td style="width: {{ $stampColWidth }}%; text-align: center; vertical-align: middle; padding: 2px 4px; border: none;">
                        <div style="border: 1px dashed #94a3b8; border-radius: 8px; padding: 4px; background: #fafafa; display: inline-block;">
                            <div style="font-size: 7pt; color: #64748b; font-weight: bold; margin-bottom: 2px;">خاتم الصندوق الرسمي</div>
                            <img src="{{ $stampFile }}" alt="خاتم الصندوق" style="max-height: 55px; max-width: 55px; object-fit: contain;">
                        </div>
                    </td>
                @endif
                <td style="width: {{ $colWidth }}%; text-align: center; vertical-align: top; padding: 4px 4px; border: none; word-wrap: break-word; overflow-wrap: break-word; white-space: normal;">
                    <div style="font-size: 8.5pt; font-weight: bold; color: #1A5276; margin-bottom: 3px; white-space: normal; word-wrap: break-word;">
                        {{ $item['role'] ?? '' }}
                    </div>
                    <div style="font-size: 8pt; font-weight: bold; color: #1F2937; margin-bottom: 6px; min-height: 14px; white-space: normal; word-wrap: break-word;">
                        {{ $item['name'] ?? '' }}
                    </div>
                    <div style="font-size: 7.5pt; color: #94A3B8; letter-spacing: 2px;">
                        ............................
                    </div>
                </td>
            @endforeach
            @if($hasStamp && count($items) === 0)
                <td style="text-align: center; vertical-align: middle; padding: 2px 4px; border: none;">
                    <img src="{{ $stampFile }}" alt="خاتم الصندوق" style="max-height: 60px; max-width: 60px; object-fit: contain;">
                </td>
            @endif
        </tr>
    </table>
</div>

@props([
    'status',
    'entity' => null,
    'label' => null,
    'size' => null, // e.g. 'sm'
])

@php
    $computedLabel = $label;
    $badgeClass = 'bg-secondary text-white';

    // 1. إذا كانت الحالة Enum مباشرة
    if ($status instanceof \BackedEnum) {
        $computedLabel = $computedLabel ?? (method_exists($status, 'label') ? $status->label() : $status->value);
        $badgeClass = method_exists($status, 'badgeClass') ? $status->badgeClass() : 'bg-primary text-white';
    } else {
        $rawStatus = (string) $status;
        
        // 2. محاولة مطابقة الـ Enum المناسب بحسب الـ entity الممرر
        $resolvedEnum = null;
        if ($entity === 'loan') {
            $resolvedEnum = \App\Enums\LoanStatus::tryFrom($rawStatus);
        } elseif ($entity === 'claim' || $entity === 'benefit') {
            $resolvedEnum = \App\Enums\ClaimStatus::tryFrom($rawStatus);
        } elseif ($entity === 'check') {
            $resolvedEnum = \App\Enums\CheckStatus::tryFrom($rawStatus);
        } elseif ($entity === 'installment') {
            $resolvedEnum = \App\Enums\InstallmentStatus::tryFrom($rawStatus);
        } elseif ($entity === 'journal') {
            $resolvedEnum = \App\Enums\JournalStatus::tryFrom($rawStatus);
        } elseif ($entity === 'closing') {
            $resolvedEnum = \App\Enums\ClosingStatus::tryFrom($rawStatus);
        }

        if ($resolvedEnum) {
            $computedLabel = $computedLabel ?? $resolvedEnum->label();
            $badgeClass = $resolvedEnum->badgeClass();
        } else {
            // 3. قاموس الحالات المشتركة عبر المنظومة
            $commonMap = [
                // النشاط والفعالية
                'active' => ['label' => 'نشط', 'class' => 'bg-success text-white'],
                'inactive' => ['label' => 'غير نشط', 'class' => 'bg-secondary text-white'],
                '1' => ['label' => 'نشط', 'class' => 'bg-success text-white'],
                '0' => ['label' => 'معطل', 'class' => 'bg-secondary text-white'],

                // السداد والمستحقات
                'paid' => ['label' => 'مسدد', 'class' => 'bg-success text-white'],
                'unpaid' => ['label' => 'غير مسدد', 'class' => 'bg-danger text-white'],
                'delayed' => ['label' => 'متأخر', 'class' => 'bg-warning text-dark'],
                'partially_paid' => ['label' => 'مسدد جزئياً', 'class' => 'bg-info text-white'],

                // الاعتماد والموافقات
                'pending' => ['label' => 'قيد الانتظار', 'class' => 'bg-warning text-dark'],
                'approved' => ['label' => 'معتمد', 'class' => 'bg-info text-white'],
                'completed' => ['label' => 'مكتمل', 'class' => 'bg-success text-white'],
                'rejected' => ['label' => 'مرفوض', 'class' => 'bg-danger text-white'],
                'cancelled' => ['label' => 'ملغي', 'class' => 'bg-danger text-white'],

                // القيود والمحاسبة
                'posted' => ['label' => 'مرحل', 'class' => 'bg-success text-white'],
                'reversed' => ['label' => 'معكوس', 'class' => 'bg-danger text-white'],
                'open' => ['label' => 'مفتوح', 'class' => 'bg-success text-white'],
                'closed' => ['label' => 'مغلق ومقفل', 'class' => 'bg-dark text-white'],

                // السلامة والامتثال
                'safe' => ['label' => 'مطابق ولائحي', 'class' => 'bg-success text-white'],
                'warning' => ['label' => 'تنبيه حدود', 'class' => 'bg-warning text-dark'],
                'danger' => ['label' => 'تجاوز السقف', 'class' => 'bg-danger text-white'],
            ];

            if (isset($commonMap[$rawStatus])) {
                $computedLabel = $computedLabel ?? $commonMap[$rawStatus]['label'];
                $badgeClass = $commonMap[$rawStatus]['class'];
            } else {
                $computedLabel = $computedLabel ?? $rawStatus;
            }
        }
    }
@endphp

<span {{ $attributes->merge(['class' => 'badge rounded-pill ' . $badgeClass . ($size === 'sm' ? ' px-2 py-1 small' : ' px-2 py-1')]) }}>
    {{ $computedLabel }}
</span>

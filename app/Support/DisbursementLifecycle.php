<?php

namespace App\Support;

use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Loan;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * محرك موحد لتحديد دورة حياة الشيكات والحالة الواقعية للمطالبات والقروض
 * (إنشاء -> اعتماد -> إصدار الشيك -> تسليم الشيك -> صرف الشيك من البنك)
 */
class DisbursementLifecycle
{
    /**
     * تحليل التقدم الواقعي لدورة الشيكات (محرر بالخزينة -> مسلّم للمستفيد -> مصروف من البنك)
     */
    public static function resolveCheckProgress(
        Collection $checks,
        ?string $paymentMethod = null,
        ?string $legacyCheckNumber = null,
        mixed $legacyDeliveryDate = null,
        mixed $legacyCashingDate = null,
        mixed $legacyWritingDate = null
    ): array {
        $activeChecks = $checks->filter(fn ($c) => ($c->status ?? null) !== 'cancelled')->values();

        // 1. مسار القرض التاريخي الذي يحمل رقم شيك نصي دون سجل Check مفصل
        if ($activeChecks->isEmpty() && ! empty($legacyCheckNumber)) {
            $deliveryStr = self::formatDateValue($legacyDeliveryDate);
            $cashingStr = self::formatDateValue($legacyCashingDate);
            $writingStr = self::formatDateValue($legacyWritingDate);

            if ($cashingStr !== null) {
                return [
                    'mode' => 'cheque',
                    'stage' => 'cashed',
                    'label' => system_term('benefits.status.paid_cashed', 'تم صرف الشيك من البنك'),
                    'badge_class' => 'bg-success text-white',
                    'total_checks' => 1,
                    'delivered_checks' => 1,
                    'cashed_checks' => 1,
                    'is_issued' => true,
                    'is_handed_over' => true,
                    'is_cashed' => true,
                    'next_delivery_check' => null,
                    'next_cashing_check' => null,
                    'primary_check' => null,
                    'check_number' => (string) $legacyCheckNumber,
                    'writing_date' => $writingStr,
                    'delivery_date' => $deliveryStr,
                    'cashing_date' => $cashingStr,
                ];
            }

            if ($deliveryStr !== null) {
                return [
                    'mode' => 'cheque',
                    'stage' => 'handed_over',
                    'label' => system_term('benefits.status.paid_handed_over', 'تم تسليم الشيك للمستفيد'),
                    'badge_class' => 'bg-info text-dark',
                    'total_checks' => 1,
                    'delivered_checks' => 1,
                    'cashed_checks' => 0,
                    'is_issued' => true,
                    'is_handed_over' => true,
                    'is_cashed' => false,
                    'next_delivery_check' => null,
                    'next_cashing_check' => null,
                    'primary_check' => null,
                    'check_number' => (string) $legacyCheckNumber,
                    'writing_date' => $writingStr,
                    'delivery_date' => $deliveryStr,
                    'cashing_date' => null,
                ];
            }

            return [
                'mode' => 'cheque',
                'stage' => 'issued',
                'label' => system_term('benefits.status.paid_issued', 'تم إصدار الشيك (بالخزينة)'),
                'badge_class' => 'bg-primary text-white',
                'total_checks' => 1,
                'delivered_checks' => 0,
                'cashed_checks' => 0,
                'is_issued' => true,
                'is_handed_over' => false,
                'is_cashed' => false,
                'next_delivery_check' => null,
                'next_cashing_check' => null,
                'primary_check' => null,
                'check_number' => (string) $legacyCheckNumber,
                'writing_date' => $writingStr,
                'delivery_date' => null,
                'cashing_date' => null,
            ];
        }

        // 2. مسار الشيكات الملغاة بالكامل بانتظار إصدار بديل، أو الصرف المباشر بدون شيكات ورقية
        if ($activeChecks->isEmpty()) {
            $hasCancelledCheck = $checks->contains(fn ($c) => ($c->status ?? null) === 'cancelled');
            if ($hasCancelledCheck && ($paymentMethod === 'cheque' || $paymentMethod === null)) {
                return [
                    'mode' => 'cheque',
                    'stage' => 'cancelled',
                    'label' => 'تم إلغاء الشيك — بانتظار إصدار بديل',
                    'badge_class' => 'bg-danger text-white',
                    'total_checks' => 0,
                    'delivered_checks' => 0,
                    'cashed_checks' => 0,
                    'is_issued' => false,
                    'is_handed_over' => false,
                    'is_cashed' => false,
                    'next_delivery_check' => null,
                    'next_cashing_check' => null,
                    'primary_check' => null,
                    'check_number' => null,
                    'writing_date' => self::formatDateValue($legacyWritingDate),
                    'delivery_date' => null,
                    'cashing_date' => null,
                ];
            }

            $directLabel = match ($paymentMethod) {
                'bank_transfer' => system_term('benefits.status.paid_direct', 'مصروفة بتحويل بنكي'),
                'cash' => 'مصروفة نقدياً',
                default => $paymentMethod ? payment_method_label($paymentMethod) : system_term('benefits.status.paid_direct', 'مصروفة بتحويل بنكي'),
            };

            return [
                'mode' => 'direct',
                'stage' => 'direct_settled',
                'label' => $directLabel,
                'badge_class' => 'bg-success text-white',
                'total_checks' => 0,
                'delivered_checks' => 0,
                'cashed_checks' => 0,
                'is_issued' => true,
                'is_handed_over' => true,
                'is_cashed' => true,
                'next_delivery_check' => null,
                'next_cashing_check' => null,
                'primary_check' => null,
                'check_number' => null,
                'writing_date' => self::formatDateValue($legacyWritingDate),
                'delivery_date' => null,
                'cashing_date' => null,
            ];
        }

        // 3. مسار الشيكات المصرفية الفعلي (شيك واحد أو شيكات ورثة متعددين)
        $total = $activeChecks->count();
        $singleLegacyDelivery = $total === 1 ? self::formatDateValue($legacyDeliveryDate) : null;
        $singleLegacyCashing = $total === 1 ? self::formatDateValue($legacyCashingDate) : null;

        $cashedCount = 0;
        $deliveredCount = 0;
        $nextDeliveryCheck = null;
        $nextCashingCheck = null;

        foreach ($activeChecks as $chk) {
            $chkCashed = ($chk->status === 'cashed') || ! empty($chk->cashing_date) || ($singleLegacyCashing !== null);
            $chkDelivered = $chkCashed || ($chk->status === 'handed_over') || ! empty($chk->delivery_date) || ($singleLegacyDelivery !== null);

            if ($chkCashed) {
                $cashedCount++;
            } elseif ($nextCashingCheck === null) {
                $nextCashingCheck = $chk;
            }

            if ($chkDelivered) {
                $deliveredCount++;
            } elseif ($nextDeliveryCheck === null) {
                $nextDeliveryCheck = $chk;
            }
        }

        /** @var Check $primaryCheck */
        $primaryCheck = $activeChecks->first();
        $latestDeliveryDate = $activeChecks
            ->map(fn ($c) => self::formatDateValue($c->delivery_date))
            ->filter()
            ->sortDesc()
            ->first() ?? $singleLegacyDelivery;

        $latestCashingDate = $activeChecks
            ->map(fn ($c) => self::formatDateValue($c->cashing_date))
            ->filter()
            ->sortDesc()
            ->first() ?? $singleLegacyCashing;

        $writingDate = self::formatDateValue($primaryCheck->writing_date) ?? self::formatDateValue($legacyWritingDate);

        if ($cashedCount === $total) {
            $stage = 'cashed';
            $label = $total > 1 ? 'تم صرف جميع الشيكات من البنك' : system_term('benefits.status.paid_cashed', 'تم صرف الشيك من البنك');
            $badgeClass = 'bg-success text-white';
        } elseif ($deliveredCount === $total) {
            $stage = 'handed_over';
            $label = $total > 1 ? 'تم تسليم الشيكات للمستحقين' : system_term('benefits.status.paid_handed_over', 'تم تسليم الشيك للمستفيد');
            $badgeClass = 'bg-info text-dark';
        } else {
            $stage = 'issued';
            if ($deliveredCount > 0) {
                $label = "تم إصدار الشيكات (سُلّم {$deliveredCount} من {$total})";
            } else {
                $label = $total > 1 ? 'تم إصدار الشيكات (بالخزينة)' : system_term('benefits.status.paid_issued', 'تم إصدار الشيك (بالخزينة)');
            }
            $badgeClass = 'bg-primary text-white';
        }

        return [
            'mode' => 'cheque',
            'stage' => $stage,
            'label' => $label,
            'badge_class' => $badgeClass,
            'total_checks' => $total,
            'delivered_checks' => $deliveredCount,
            'cashed_checks' => $cashedCount,
            'is_issued' => true,
            'is_handed_over' => $deliveredCount === $total,
            'is_cashed' => $cashedCount === $total,
            'next_delivery_check' => $nextDeliveryCheck,
            'next_cashing_check' => $nextCashingCheck,
            'primary_check' => $primaryCheck,
            'check_number' => (string) $primaryCheck->check_number,
            'writing_date' => $writingDate,
            'delivery_date' => $latestDeliveryDate,
            'cashing_date' => $latestCashingDate,
        ];
    }

    /**
     * استخلاص الحالة الواقعية وخطوة المسار لمطالبة الميزة التأمينية
     */
    public static function resolveClaimProgress(BenefitClaim $claim): array
    {
        if ($claim->status !== 'paid') {
            $badgeClass = match ($claim->status) {
                'approved' => 'bg-success text-white',
                'rejected' => 'bg-danger text-white',
                default => 'bg-warning text-dark',
            };

            return [
                'mode' => 'pending',
                'stage' => (string) $claim->status,
                'label' => match ($claim->status) {
                    'approved' => system_term('benefits.status.approved', 'معتمدة وموافَق عليها'),
                    'rejected' => system_term('benefits.status.rejected', 'مرفوضة'),
                    'under_review' => system_term('benefits.status.under_review', 'تحت الفحص والتدقيق'),
                    default => system_term('benefits.status.submitted', 'قيد المراجعة والتدقيق'),
                },
                'badge_class' => $badgeClass,
                'step_number' => $claim->status === 'approved' ? 3 : ($claim->status === 'rejected' ? 2 : 2),
                'step_label' => match ($claim->status) {
                    'approved' => '3. إصدار الشيك وإثبات الاستحقاق',
                    'rejected' => 'مرفوضة في مرحلة الاعتماد',
                    default => '2. بانتظار الاعتماد المالي',
                },
                'total_checks' => 0,
                'delivered_checks' => 0,
                'cashed_checks' => 0,
                'is_issued' => false,
                'is_handed_over' => false,
                'is_cashed' => false,
                'next_delivery_check' => null,
                'next_cashing_check' => null,
                'primary_check' => null,
                'check_number' => null,
                'writing_date' => null,
                'delivery_date' => null,
                'cashing_date' => null,
            ];
        }

        $checks = $claim->relationLoaded('checks') ? $claim->checks : $claim->checks()->get();
        $voucher = $claim->relationLoaded('voucher') ? $claim->voucher : $claim->voucher()->first();
        $paymentMethod = $voucher?->payment_method;

        $progress = self::resolveCheckProgress(
            checks: $checks,
            paymentMethod: $paymentMethod,
            legacyWritingDate: $claim->approved_date ?? $claim->approved_at
        );

        $stepNumber = match ($progress['stage']) {
            'cashed', 'direct_settled' => 5,
            'handed_over' => 5,
            'cancelled' => 3,
            default => 4,
        };

        $stepLabel = match ($progress['stage']) {
            'direct_settled' => 'مكتملة — ' . $progress['label'],
            'cashed' => '5. مكتملة — ' . $progress['label'],
            'handed_over' => '5. بانتظار صرف الشيك من البنك',
            'cancelled' => '3. تم إلغاء الشيك — بانتظار إصدار بديل',
            default => '4. بانتظار تسليم الشيك للمستفيد',
        };

        return array_merge($progress, [
            'step_number' => $stepNumber,
            'step_label' => $stepLabel,
        ]);
    }

    /**
     * استخلاص الحالة الواقعية وخطوة المسار لملف القرض
     */
    public static function resolveLoanProgress(Loan $loan, ?Voucher $voucher = null, ?Check $check = null): array
    {
        if (in_array($loan->status, ['pending', 'rejected', 'cancelled'], true)) {
            $badgeClass = match ($loan->status) {
                'rejected', 'cancelled' => 'bg-danger text-white',
                default => 'bg-warning text-dark',
            };

            return [
                'mode' => 'pending',
                'stage' => (string) $loan->status,
                'label' => $loan->status_name,
                'badge_class' => $badgeClass,
                'step_number' => 2,
                'step_label' => $loan->status === 'pending'
                    ? '2 و 3. بانتظار الاعتماد وإصدار الشيك'
                    : $loan->status_name,
                'total_checks' => 0,
                'delivered_checks' => 0,
                'cashed_checks' => 0,
                'is_issued' => false,
                'is_handed_over' => false,
                'is_cashed' => false,
                'next_delivery_check' => null,
                'next_cashing_check' => null,
                'primary_check' => null,
                'check_number' => null,
                'writing_date' => null,
                'delivery_date' => null,
                'cashing_date' => null,
            ];
        }

        $checks = $loan->relationLoaded('checks') ? $loan->checks : $loan->checks()->get();
        if ($checks->isEmpty() && $check !== null) {
            $checks = collect([$check]);
        }

        $paymentMethod = $voucher?->payment_method;
        if (! $paymentMethod && $checks->where('status', '!=', 'cancelled')->isEmpty() && empty($loan->check_number)) {
            $paymentMethod = 'bank_transfer';
        }

        $progress = self::resolveCheckProgress(
            checks: $checks,
            paymentMethod: $paymentMethod,
            legacyCheckNumber: $loan->check_number,
            legacyDeliveryDate: $loan->check_delivery_date,
            legacyCashingDate: $loan->check_cashing_date,
            legacyWritingDate: $loan->check_issue_date ?? $loan->approved_at
        );

        // إذا كان القرض مسدداً بالكامل أو متعثراً، نحافظ على حالته النظامية مع إتمام خطوات الشيك
        if (in_array($loan->status, ['completed', 'overdue'], true)) {
            $progress['label'] = $loan->status_name;
            $progress['badge_class'] = $loan->status === 'overdue'
                ? 'bg-danger text-white'
                : 'bg-success text-white';
            $progress['step_number'] = 5;
            $progress['step_label'] = '5. ' . $loan->status_name;

            return $progress;
        }

        $stepNumber = match ($progress['stage']) {
            'cashed', 'direct_settled' => 5,
            'handed_over' => 5,
            'cancelled' => 3,
            default => 4,
        };

        $stepLabel = match ($progress['stage']) {
            'direct_settled' => 'مكتملة — ' . $progress['label'],
            'cashed' => '5. مكتملة — ' . $progress['label'],
            'handed_over' => '5. بانتظار صرف الشيك من البنك',
            'cancelled' => '3. تم إلغاء الشيك — بانتظار إصدار بديل',
            default => '4. بانتظار تسليم الشيك للمستفيد',
        };

        return array_merge($progress, [
            'step_number' => $stepNumber,
            'step_label' => $stepLabel,
        ]);
    }

    private static function formatDateValue(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return is_string($value) ? $value : null;
        }
    }
}

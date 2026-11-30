<?php

namespace App;

use App\Models\FinancialPeriod;
use App\Models\MonthlyClosing;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class FinancialPeriodService
{
    public function assertOpen(CarbonInterface|string $date): void
    {
        $dateValue = $date instanceof CarbonInterface ? $date->toDateString() : $date;
        $d = Carbon::parse($dateValue);

        // 1. التحقق من إقفال الشهر المحاسبي
        if (MonthlyClosing::isMonthClosed($d->year, $d->month)) {
            throw ValidationException::withMessages([
                'date' => "الشهر المحاسبي ({$d->month}/{$d->year}) مغلق ومعتمد نهائياً، ولا يمكن إضافة أو تعديل أي حركات مالية خلاله.",
            ]);
        }

        // 2. التحقق من إقفال السنة المالية السنوية
        $period = FinancialPeriod::query()
            ->whereDate('starts_at', '<=', $dateValue)
            ->whereDate('ends_at', '>=', $dateValue)
            ->first();

        if ($period?->status === 'closed') {
            throw ValidationException::withMessages([
                'date' => 'الفترة المالية السنوية مغلقة ولا يمكن تسجيل حركة بتاريخ '.$dateValue.'.',
            ]);
        }
    }
}

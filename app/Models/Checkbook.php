<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Checkbook extends Model
{
    use HasFactory;

    protected $fillable = [
        'bank_id',
        'bank_name',
        'book_number',
        'start_check_number',
        'end_check_number',
        'total_checks',
        'status',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function checks()
    {
        return $this->hasMany(Check::class);
    }

    /**
     * أول شيك متاح للصرف في الدفتر
     */
    public function nextAvailableCheck(): ?Check
    {
        if ($this->relationLoaded('checks')) {
            return $this->checks
                ->where('status', 'available')
                ->sortBy(fn ($c) => (int) preg_replace('/\D/', '', (string) $c->check_number))
                ->first();
        }

        return $this->checks()
            ->where('status', 'available')
            ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
            ->first();
    }

    /**
     * رقم الشيك التالي المتاح للصرف
     */
    public function getNextCheckNumberAttribute(): ?string
    {
        return $this->nextAvailableCheck()?->check_number;
    }

    /**
     * عدد الشيكات المتاحة المتبقية بالدفتر
     */
    public function getAvailableChecksCountAttribute(): int
    {
        if ($this->relationLoaded('checks')) {
            return $this->checks->where('status', 'available')->count();
        }

        return $this->checks()->where('status', 'available')->count();
    }

    /**
     * جلب مصفوفة أرقام الشيكات التالية المتاحة بتسلسل
     */
    public function getNextCheckNumbers(int $count = 1): array
    {
        return $this->checks()
            ->where('status', 'available')
            ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
            ->limit(max(1, $count))
            ->pluck('check_number')
            ->map(fn ($n) => (string) $n)
            ->all();
    }
}

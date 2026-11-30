<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BylawVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'version_no',
        'effective_from',
        'effective_to',
        'approval_date',
        'decision_number',
        'gazette_number',
        'gazette_date',
        'values',
        'legal_reference',
        'reason',
        'created_by',
        'approved_by',
    ];

    protected $casts = [
        'version_no' => 'integer',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'approval_date' => 'date',
        'gazette_date' => 'date',
        'values' => 'array',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * اسم بديل متوافق لقاموس القواعد اللائحية
     */
    public function getRulesAttribute(): array
    {
        return $this->values ?? [];
    }

    /**
     * هل النسخة سارية في تاريخ معين؟
     */
    public function isEffectiveAsOf(Carbon|\DateTimeInterface|string $date): bool
    {
        $d = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();
        $from = $this->effective_from->copy()->startOfDay();

        if ($from->greaterThan($d)) {
            return false;
        }

        if ($this->effective_to) {
            $to = $this->effective_to->copy()->startOfDay();
            if ($to->lessThan($d)) {
                return false;
            }
        }

        return true;
    }

    /**
     * هل النسخة صدرت بأثر رجعي (تاريخ الاعتماد الرقابي لاحق لتاريخ سريان الاستحقاق)؟
     */
    public function isRetroactive(): bool
    {
        if (! $this->approval_date || ! $this->effective_from) {
            return false;
        }

        return $this->approval_date->copy()->startOfDay()->greaterThan($this->effective_from->copy()->startOfDay());
    }

    /**
     * استرجاع الفترة الانتقالية لتسوية الفروق التراجعية
     */
    public function getRetroactiveTransitionWindow(): ?array
    {
        if (! $this->isRetroactive()) {
            return null;
        }

        return [
            'from' => $this->effective_from->format('Y-m-d'),
            'to' => $this->approval_date->format('Y-m-d'),
        ];
    }

    /**
     * هل النسخة كانت معتمدة ومنشورة رسمياً في تاريخ الصرف الفعلي المحدد؟
     */
    public function wasApprovedAsOf(Carbon|\DateTimeInterface|string|null $date): bool
    {
        if (! $this->approval_date) {
            return $this->isEffectiveAsOf($date ?? now());
        }

        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();

        return $this->approval_date->copy()->startOfDay()->lessThanOrEqualTo($d);
    }
}

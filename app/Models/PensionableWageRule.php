<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PensionableWageRule extends Model
{
    use HasFactory;

    protected $table = 'pensionable_wage_rules';

    protected $fillable = [
        'name',
        'code',
        'calculation_method',
        'months_count',
        'years_count',
        'cap_amount',
        'min_amount',
        'max_annual_growth_cap_pct',
        'bylaw_version_id',
        'approval_date',
        'decision_number',
        'legal_reference',
        'effective_from',
        'effective_to',
        'is_active',
        'description',
        'extra_parameters',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'approval_date' => 'date',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'cap_amount' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'max_annual_growth_cap_pct' => 'decimal:4',
        'is_active' => 'boolean',
        'extra_parameters' => 'array',
    ];

    /**
     * العلاقة مع إصدار اللائحة الحاكمة
     */
    public function bylawVersion(): BelongsTo
    {
        return $this->belongsTo(BylawVersion::class, 'bylaw_version_id');
    }

    /**
     * المستخدم منشئ القاعدة
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * المستخدم معدل القاعدة
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * نطاق القواعد النشطة فقط
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * نطاق القواعد السارية في تاريخ محدد
     */
    public function scopeEffectiveAsOf(Builder $query, Carbon|\DateTimeInterface|string|null $date = null): Builder
    {
        $d = $date ? Carbon::parse($date)->format('Y-m-d') : date('Y-m-d');

        return $query->where('is_active', true)
            ->whereDate('effective_from', '<=', $d)
            ->where(function (Builder $sub) use ($d) {
                $sub->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $d);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    /**
     * مسمى طريقة الاحتساب باللغة العربية
     */
    public function getMethodLabelAttribute(): string
    {
        return match ($this->calculation_method) {
            'latest_effective' => 'آخر أجر سارٍ عند تاريخ الخروج / التسوية',
            'average_months' => 'متوسط أجر آخر (' . ($this->months_count ?: 24) . ') شهراً سابقة للخروج',
            'average_years' => 'متوسط أجر آخر (' . ($this->years_count ?: 2) . ') سنوات سابقة للخروج',
            'actuarial_study_escalated' => 'أجر مرجع الدراسة الاكتوارية بالتصعيد السنوي المركب',
            'highest_historical' => 'أعلى أجر وظيفي تاريخي مسجل للعضو',
            'custom_formula' => 'معادلة وتركيبة أجر مخصصة',
            default => 'طريقة غير محددة (' . $this->calculation_method . ')',
        };
    }

    /**
     * ملخص وصفي للمعادلة والمحددات
     */
    public function getFormulaSummaryAttribute(): string
    {
        $parts = [$this->method_label];

        if ($this->cap_amount > 0) {
            $parts[] = 'سقف أقصى: ' . number_format($this->cap_amount, 2) . ' ج.م';
        }

        if ($this->min_amount > 0) {
            $parts[] = 'حد أدنى: ' . number_format($this->min_amount, 2) . ' ج.م';
        }

        if ($this->max_annual_growth_cap_pct > 0) {
            $parts[] = 'سقف نمو سنوي: ' . $this->max_annual_growth_cap_pct . '%';
        }

        return implode(' | ', $parts);
    }

    /**
     * حالة سريان القاعدة بالنسبة لتاريخ اليوم
     */
    public function getStatusLabelAttribute(): string
    {
        $today = date('Y-m-d');
        $from = $this->effective_from ? $this->effective_from->format('Y-m-d') : '';
        $to = $this->effective_to ? $this->effective_to->format('Y-m-d') : null;

        if (! $this->is_active) {
            return 'معطلة';
        }

        if ($from > $today) {
            return 'مجدولة مستقبلاً';
        }

        if ($to !== null && $to < $today) {
            return 'تاريخية منتهية السريان';
        }

        return 'سارية حالياً';
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemberSalary extends Model
{
    use Auditable, HasFactory;

    protected $table = 'member_salaries';

    protected $fillable = [
        'member_id',
        'salary_update_id',
        'parent_salary_id',
        'title',
        'basic_salary',
        'derivation_type',
        'derivation_rate',
        'derivation_amount',
        'salary_date',
        'effective_date',
        'effective_from',
        'effective_to',
        'reason',
        'notes',
        'is_locked_by_settlement',
        'lock_reason',
    ];

    protected $casts = [
        'salary_date' => 'date',
        'effective_date' => 'date',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'basic_salary' => 'float',
        'derivation_rate' => 'float',
        'derivation_amount' => 'float',
        'is_locked_by_settlement' => 'boolean',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function salaryUpdate(): BelongsTo
    {
        return $this->belongsTo(SalaryUpdate::class, 'salary_update_id');
    }

    public function parentSalary(): BelongsTo
    {
        return $this->belongsTo(MemberSalary::class, 'parent_salary_id');
    }

    public function derivedSalaries(): HasMany
    {
        return $this->hasMany(MemberSalary::class, 'parent_salary_id')->orderBy('salary_date');
    }

    /**
     * هل هذا الأجر مشتق بنسبة أو زيادة من أجر سابق؟
     */
    public function isDerived(): bool
    {
        return $this->derivation_type !== 'absolute' && $this->parent_salary_id !== null;
    }

    /**
     * التسمية اللائحية لمصدر واشتقاق الأجر
     */
    public function getDerivationLabelAttribute(): string
    {
        if ($this->derivation_type === 'percentage') {
            $parentDate = $this->parentSalary?->salary_date ? $this->parentSalary->salary_date->format('Y/m/d') : 'سابق';
            return "زيادة {$this->derivation_rate}% من أجر {$parentDate}";
        }

        if ($this->derivation_type === 'flat_increase') {
            return "زيادة مقطوعة بقيمة " . number_format($this->derivation_amount, 2) . " ج.م";
        }

        if ($this->derivation_type === 'compound') {
            return "زيادة مركبة {$this->derivation_rate}% + " . number_format($this->derivation_amount, 2) . " ج.م";
        }

        return 'أجر أصيل / قطعي (غير مشتق)';
    }

    /**
     * احتساب القيمة المشتقة استناداً لقيمة الأجر الأب باستخدام bcmath
     */
    public function calculateDerivedAmount(float|string $parentBasicSalary): float
    {
        $rate = strval($this->derivation_rate ?? 0);
        $amount = strval($this->derivation_amount ?? 0);
        $parent = strval($parentBasicSalary);

        // formula: parent * (1 + rate / 100) + amount
        $pctFactor = bcdiv($rate, '100', 8);
        $growthFactor = bcadd('1', $pctFactor, 8);
        $increased = bcmul($parent, $growthFactor, 6);
        $total = bcadd($increased, $amount, 6);

        return round((float) $total, 2);
    }

    /**
     * إعادة ضبط ومعايرة فترات سريان الأجور للعضو تسلسلياً
     * بحيث ينتهي تاريخ انتهاء سريان الأجر السابق باليوم السابق لبدء تاريخ سريان الأجر اللاحق تلقائياً
     */
    public static function recalibrateTimelineForMember($memberId): void
    {
        $salaries = self::where('member_id', $memberId)
            ->orderByRaw('COALESCE(effective_from, effective_date, salary_date) asc')
            ->orderBy('id', 'asc')
            ->get();

        $count = $salaries->count();
        if ($count === 0) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $current = $salaries[$i];
            $effFrom = $current->effective_from?->format('Y-m-d')
                ?: ($current->effective_date?->format('Y-m-d')
                ?: ($current->salary_date?->format('Y-m-d') ?: date('Y-m-d')));

            if ($i < $count - 1) {
                $next = $salaries[$i + 1];
                $nextEffFrom = $next->effective_from?->format('Y-m-d')
                    ?: ($next->effective_date?->format('Y-m-d')
                    ?: ($next->salary_date?->format('Y-m-d') ?: date('Y-m-d')));

                $calculatedTo = date('Y-m-d', strtotime($nextEffFrom.' -1 day'));

                // إذا كان تاريخ الانتهاء الناتج أقدم من تاريخ البداية نتيجة خطأ إدخال، نجعل تاريخ الانتهاء يماثل البداية
                if (strtotime($calculatedTo) < strtotime($effFrom)) {
                    $calculatedTo = $effFrom;
                }

                $current->updateQuietly([
                    'effective_from' => $effFrom,
                    'effective_date' => $effFrom,
                    'effective_to' => $calculatedTo,
                ]);
            } else {
                // الأجر الأحدث / الساري حالياً
                $current->updateQuietly([
                    'effective_from' => $effFrom,
                    'effective_date' => $effFrom,
                    'effective_to' => null,
                ]);
            }
        }

        // تحديث الأجر الأساسي الحالي للعضو ليتطابق حصراً مع الأجر الساري حتى تاريخ اليوم (وليس الأجور المستقبلية المجدولة)
        $today = date('Y-m-d');
        $activeSalary = $salaries->filter(function ($s) use ($today) {
            $eff = $s->effective_from?->format('Y-m-d')
                ?: ($s->effective_date?->format('Y-m-d')
                ?: ($s->salary_date?->format('Y-m-d') ?: '1900-01-01'));

            return $eff <= $today;
        })->last();

        // في حال عدم وجود أي أجر يسبق أو يوافق تاريخ اليوم، نأخذ أول أجر كقيمة احتياطية
        $targetSalary = $activeSalary ?: $salaries->first();

        if ($targetSalary) {
            Member::where('id', $memberId)->update([
                'basic_salary' => $targetSalary->basic_salary,
            ]);
        }
    }
}

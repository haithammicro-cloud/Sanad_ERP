<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberUnpaidLeave extends Model
{
    use Auditable, HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (MemberUnpaidLeave $leave) {
            if ($leave->payments()->exists() || (float) $leave->paid_amount > 0) {
                throw new \DomainException('لا يمكن حذف سجل إجازة بدون مرتب مسجل عليها دفعات سداد مالية.');
            }
        });
    }

    protected $fillable = [
        'member_id',
        'request_number',
        'leave_type',
        'start_date',
        'end_date',
        'months_count',
        'total_months',
        'periods_breakdown',
        'basic_salary',
        'contribution_percentage',
        'monthly_subscription_amount',
        'base_amount',
        'has_delay_penalty',
        'delay_penalty_rate',
        'delay_penalty_amount',
        'has_investment_return',
        'investment_return_rate',
        'investment_return_amount',
        'total_required_amount',
        'paid_amount',
        'remaining_amount',
        'payment_status',
        'decision_number',
        'notes',
        'career_movement_id',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'months_count' => 'integer',
        'periods_breakdown' => 'array',
        'basic_salary' => 'float',
        'contribution_percentage' => 'float',
        'monthly_subscription_amount' => 'float',
        'base_amount' => 'float',
        'has_delay_penalty' => 'boolean',
        'delay_penalty_rate' => 'float',
        'delay_penalty_amount' => 'float',
        'has_investment_return' => 'boolean',
        'investment_return_rate' => 'float',
        'investment_return_amount' => 'float',
        'total_required_amount' => 'float',
        'paid_amount' => 'float',
        'remaining_amount' => 'float',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function payments()
    {
        return $this->hasMany(MemberUnpaidLeavePayment::class)->orderBy('payment_date', 'asc');
    }

    public function careerMovement()
    {
        return $this->belongsTo(MemberCareerMovement::class, 'career_movement_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * التحقق مما إذا كان العضو في إجازة بدون مرتب خلال شهر وسنة محددين (G2A-01)
     */
    public static function isMonthCovered(int $memberId, int $year, int $month): bool
    {
        $startOfMonth = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
        $endOfMonth = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();

        return static::where('member_id', $memberId)
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
                    ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth])
                    ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                        $sub->where('start_date', '<=', $startOfMonth)
                            ->where('end_date', '>=', $endOfMonth);
                    });
            })
            ->exists();
    }

    /**
     * التحقق مما إذا كانت هذه الإجازة تغطي شهراً وسنة محددين (مثيل النموذج)
     */
    public function coversMonth(int $year, int $month): bool
    {
        $startOfMonth = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
        $endOfMonth = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();

        $start = $this->start_date ? \Carbon\Carbon::parse($this->start_date)->startOfDay() : null;
        $end = $this->end_date ? \Carbon\Carbon::parse($this->end_date)->endOfDay() : null;

        if (!$start || !$end) {
            return false;
        }

        return ($start <= $endOfMonth && $end >= $startOfMonth);
    }

    public function getPaymentStatusNameAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'مسدد بالكامل',
            'partially_paid' => 'مسدد جزئياً',
            default => 'غير مسدد',
        };
    }

    public function getPaymentStatusBadgeAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'bg-success',
            'partially_paid' => 'bg-warning text-dark',
            default => 'bg-danger',
        };
    }

    public function getPaymentPercentageAttribute(): float
    {
        if ($this->total_required_amount <= 0) {
            return 100.0;
        }

        return round(($this->paid_amount / $this->total_required_amount) * 100, 1);
    }

    public function getTotalMonthsAttribute(): int
    {
        return (int) ($this->attributes['months_count'] ?? 1);
    }

    public function setTotalMonthsAttribute($value): void
    {
        $this->attributes['months_count'] = (int) $value;
    }

    public function getIsMultiPeriodAttribute(): bool
    {
        return is_array($this->periods_breakdown) && count($this->periods_breakdown) > 1;
    }

    /**
     * مُوصّل البيانات (Accessor) الذكي لتفاصيل الفترات لضمان عدم حدوث استثناءات عند غياب تواريخ البداية والنهاية
     */
    public function getPeriodsBreakdownAttribute($value): ?array
    {
        if (empty($value)) {
            return null;
        }

        $periods = is_string($value) ? json_decode($value, true) : $value;
        if (!is_array($periods)) {
            return null;
        }

        $startDate = $this->start_date ? \Carbon\Carbon::parse($this->start_date)->startOfDay() : null;
        $runningStart = $startDate ? $startDate->copy() : null;

        foreach ($periods as $idx => &$p) {
            $months = (int) ($p['months_count'] ?? 1);
            if (empty($p['start_date']) && $runningStart) {
                $p['start_date'] = $runningStart->format('Y-m-d');
                $segEnd = $runningStart->copy()->addMonths($months)->subDay();
                $p['end_date'] = $segEnd->format('Y-m-d');
                $runningStart->addMonths($months);
            }
            if (!isset($p['period_index'])) {
                $p['period_index'] = $idx + 1;
            }
        }
        unset($p);

        return $periods;
    }
}

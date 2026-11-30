<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyRegulatoryTask extends Model
{
    use Auditable;

    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DELIVERED = 'delivered';

    protected $fillable = [
        'year',
        'month',
        'task_code',
        'title',
        'category',
        'target_entity',
        'due_date',
        'status',
        'completed_at',
        'delivered_at',
        'delivery_reference',
        'notes',
        'assigned_to',
        'updated_by',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isDone(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_DELIVERED], true);
    }

    public function isOverdue(?Carbon $today = null): bool
    {
        if ($this->isDone() || ! $this->due_date) {
            return false;
        }

        $ref = ($today ?? Carbon::today())->startOfDay();

        return $this->due_date->copy()->startOfDay()->lt($ref);
    }

    public function daysRemaining(?Carbon $today = null): int
    {
        if (! $this->due_date) {
            return 0;
        }

        $ref = ($today ?? Carbon::today())->startOfDay();

        return (int) $ref->diffInDays($this->due_date->copy()->startOfDay(), false);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DELIVERED => 'تم التسليم للجهة المختصة',
            self::STATUS_COMPLETED => 'مكتمل وجاهز للتسليم',
            self::STATUS_IN_PROGRESS => 'قيد التنفيذ والمراجعة',
            default => 'معلق (لم يبدأ)',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        if ($this->isOverdue()) {
            return 'bg-danger';
        }

        return match ($this->status) {
            self::STATUS_DELIVERED => 'bg-success',
            self::STATUS_COMPLETED => 'bg-primary',
            self::STATUS_IN_PROGRESS => 'bg-warning text-dark',
            default => 'bg-secondary',
        };
    }
}

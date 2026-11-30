<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ManagementAllowanceAssignment extends Model
{
    use Auditable, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'sort_order' => 'integer',
        'amount_override' => 'decimal:2',
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    /**
     * الحصول على رقم الترتيب الفعلي للمستحق في كشوف البدلات والمرتبات
     */
    public function effectiveSortOrder(): int
    {
        if ((int) $this->sort_order > 0) {
            return (int) $this->sort_order;
        }

        $assignableOrder = (int) ($this->assignable?->order_index ?? 0);

        return $assignableOrder > 0 ? $assignableOrder : 9999;
    }

    public function allowance(): BelongsTo
    {
        return $this->belongsTo(ManagementAllowance::class, 'management_allowance_id');
    }

    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }
}

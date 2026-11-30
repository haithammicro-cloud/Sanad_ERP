<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BenefitMemo extends Model
{
    use Auditable;
    use HasApproval;

    protected $fillable = [
        'serial_number',
        'memo_date',
        'status',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'memo_date' => 'date',
        'approved_at' => 'datetime',
    ];

    public function claims(): HasMany
    {
        return $this->hasMany(BenefitClaim::class, 'benefit_memo_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

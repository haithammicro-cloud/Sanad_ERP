<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_key',
        'period_key',
        'filters_hash',
        'payload',
        'generated_by',
        'generated_at',
        'locked',
        'locked_by',
        'locked_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'locked' => 'boolean',
        'generated_at' => 'datetime',
        'locked_at' => 'datetime',
    ];

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }
}

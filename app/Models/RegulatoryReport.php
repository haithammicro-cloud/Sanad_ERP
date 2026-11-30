<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulatoryReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'form_code',
        'year',
        'title',
        'payload',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'payload' => 'array',
        'approved_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getFormNameArAttribute(): string
    {
        return match ($this->form_code) {
            'form_2' => 'نموذج (2) صناديق - حصر التعديلات اللائحية المعتمدة',
            'form_6' => 'نموذج (6) صناديق - حصر حركة وتغيرات العضوية السنوية',
            default => $this->form_code,
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountReportMapping extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'statement',
        'section',
        'display_order',
        'sign',
        'notes',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'sign' => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}

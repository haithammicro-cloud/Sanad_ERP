<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ThemeAssignment extends Model
{
    protected $fillable = [
        'theme_id',
        'assignable_type',
        'assignable_id',
    ];

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThemeVersion extends Model
{
    protected $fillable = [
        'theme_id',
        'user_id',
        'snapshot',
        'note',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function restore(): void
    {
        // ★ استخدام theme() كـ Query Builder وليس theme كـ Model
        // هذا يتجاوز أي cache للعلاقة ويُرسل UPDATE مباشر للـ DB
        $this->theme()->update([
            'tokens' => $this->snapshot,
        ]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

class Theme extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'family',
        'description',
        'is_system',
        'is_active',
        'is_default',
        'tokens',
        'meta',
        'preview_image',
        'sort_order',
    ];

    protected $casts = [
        'tokens' => 'array',
        'meta' => 'array',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(ThemeVersion::class)->latest();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ThemeAssignment::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    public function scopeCustom($query)
    {
        return $query->where('is_system', false);
    }

    public function token(string $path, mixed $default = null): mixed
    {
        return Arr::get($this->tokens ?? [], $path, $default);
    }

    public function isSystem(): bool
    {
        return (bool) $this->is_system;
    }

    protected static function booted(): void
    {
        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('sanad_default_theme');
            \Illuminate\Support\Facades\Cache::forget('sanad_default_theme_slug');
        });
        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('sanad_default_theme');
            \Illuminate\Support\Facades\Cache::forget('sanad_default_theme_slug');
        });
    }

    public static function findDefault(): ?self
    {
        $slug = \Illuminate\Support\Facades\Cache::remember('sanad_default_theme_slug', 3600, function () {
            return static::where('is_default', true)->value('slug')
                ?? static::active()->ordered()->value('slug');
        });

        if ($slug) {
            $theme = static::where('slug', $slug)->first();
            if ($theme) {
                return $theme;
            }
        }

        return static::where('is_default', true)->first()
            ?? static::active()->ordered()->first();
    }

    public static function forAssignable(object $assignable): ?self
    {
        $assigned = static::query()
            ->whereHas('assignments', function ($q) use ($assignable) {
                $q->where('assignable_type', $assignable::class)
                    ->where('assignable_id', $assignable->getKey());
            })
            ->first();

        return $assigned ?? static::findDefault();
    }
}

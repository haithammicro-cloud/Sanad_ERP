<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataMigrationBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_code',
        'migration_type',
        'original_filename',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'warning_rows',
        'status',
        'parameters',
        'user_id',
        'committed_at',
    ];

    protected $casts = [
        'parameters' => 'array',
        'total_rows' => 'integer',
        'valid_rows' => 'integer',
        'invalid_rows' => 'integer',
        'warning_rows' => 'integer',
        'committed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(DataMigrationRow::class, 'batch_id');
    }

    public function validRows(): HasMany
    {
        return $this->hasMany(DataMigrationRow::class, 'batch_id')->where('validation_status', 'valid');
    }

    public function errorRows(): HasMany
    {
        return $this->hasMany(DataMigrationRow::class, 'batch_id')->where('validation_status', 'error');
    }

    public function warningRows(): HasMany
    {
        return $this->hasMany(DataMigrationRow::class, 'batch_id')->where('validation_status', 'warning');
    }

    /**
     * اسم النوع بالعربية
     */
    public function getTypeNameArAttribute(): string
    {
        return match ($this->migration_type) {
            'members' => '1. سجل الأعضاء الأساسي (الشخصي والوظيفي)',
            'salaries' => '2. تدرج الأجور الوظيفية (تاريخ السريان)',
            'subscriptions' => '3. مصفوفة الاشتراكات الشهرية التاريخية',
            'loans' => '4. السلف والقروض السارية والأقساط المتبقية',
            default => $this->migration_type,
        };
    }
}

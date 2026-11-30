<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportField extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'label_ar',
        'domain',
        'source_type',
        'source_ref',
        'data_type',
        'sensitivity',
        'allowed_aggregates',
        'allowed_filter_ops',
        'relation_path',
        'is_active',
    ];

    protected $casts = [
        'allowed_aggregates' => 'array',
        'allowed_filter_ops' => 'array',
        'relation_path' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * هل الحقل حساس ويقتضي صلاحية خاصة لعرضه؟
     */
    public function isRestricted(): bool
    {
        return $this->sensitivity === 'restricted';
    }

    /**
     * هل يدعم الحقل عملية تجميع محددة (sum, avg, count, min, max)؟
     */
    public function allowsAggregate(string $fn): bool
    {
        $aggregates = $this->allowed_aggregates ?? [];

        return in_array(strtolower($fn), array_map('strtolower', $aggregates), true);
    }

    /**
     * هل يدعم الحقل عملية فلترة محددة (eq, ne, range, in, contains)؟
     */
    public function allowsFilterOp(string $op): bool
    {
        $ops = $this->allowed_filter_ops ?? [];

        return in_array(strtolower($op), array_map('strtolower', $ops), true);
    }

    /**
     * نطاق الحقول المفعلة
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * نطاق الحقول الخاصة بمجال عمل محدد
     */
    public function scopeDomain(Builder $query, string $domain): Builder
    {
        return $query->where('domain', $domain);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedReportView extends Model
{
    use HasFactory;

    protected $table = 'saved_report_views';

    protected $fillable = [
        'user_id',
        'name',
        'query_spec',
        'domain',
        'is_shared',
    ];

    protected $casts = [
        'query_spec' => 'array',
        'is_shared' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * نطاق القوالب المتاحة للمستخدم (قوالبه الخاصة أو القوالب المشاركة إن كان يملك صلاحية عرض التقارير)
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->id);

            if ($user->can('reports.view')) {
                $q->orWhere('is_shared', true);
            }
        });
    }
}

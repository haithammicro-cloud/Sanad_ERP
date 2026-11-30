<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryUpdate extends Model
{
    use Auditable, HasFactory;

    protected $table = 'salary_updates';

    protected $guarded = ['id'];

    protected $casts = [
        'salary_date' => 'date',
        'effective_date' => 'date',
        'approval_date' => 'date',
        'approved_at' => 'datetime',
        'percentage' => 'float',
        'derivation_rate' => 'float',
        'total_members' => 'integer',
        'avg_salary' => 'float',
    ];

    public function baseUpdate(): BelongsTo
    {
        return $this->belongsTo(SalaryUpdate::class, 'base_salary_update_id');
    }

    public function derivedUpdates(): HasMany
    {
        return $this->hasMany(SalaryUpdate::class, 'base_salary_update_id')->orderBy('effective_date');
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(MemberSalary::class, 'salary_update_id');
    }

    public function isDerived(): bool
    {
        return $this->derivation_type !== 'absolute' && $this->base_salary_update_id !== null;
    }
}

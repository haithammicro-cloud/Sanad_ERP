<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContributionRate extends Model
{
    use HasFactory;

    protected $table = 'contribution_rates';

    protected $fillable = [
        'age_category',
        'age_from',
        'age_to',
        'member_rate',
        'full_rate',
        'effective_from',
    ];

    protected $casts = [
        'age_from' => 'integer',
        'age_to' => 'integer',
        'member_rate' => 'float',
        'full_rate' => 'float',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BenefitType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'calculation_method',
        'effective_from',
        'effective_to',
        'actual_service_factor',
        'previous_service_factor',
        'min_months_limit',
        'percentage_of_other_benefit',
        'refund_percentage',
        'min_years_threshold',
        'requires_committee_approval',
        'is_active',
        'description',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'requires_committee_approval' => 'boolean',
        'is_active' => 'boolean',
        'actual_service_factor' => 'float',
        'previous_service_factor' => 'float',
        'percentage_of_other_benefit' => 'float',
        'refund_percentage' => 'float',
    ];
}

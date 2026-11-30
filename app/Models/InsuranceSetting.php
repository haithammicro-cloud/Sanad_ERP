<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsuranceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_name',
        'age_from',
        'age_to',
        'discount_rate',
        'is_active',
    ];
}

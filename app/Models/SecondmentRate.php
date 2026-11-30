<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SecondmentRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'age_category',
        'member_share',
        'total_rate',
        'effective_from',
    ];
}

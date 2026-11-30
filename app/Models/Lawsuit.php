<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lawsuit extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'case_number',
        'court_name',
        'plaintiff',
        'defendant',
        'subject',
        'filing_date',
        'next_session_date',
        'status',
        'ruling_details',
    ];
}

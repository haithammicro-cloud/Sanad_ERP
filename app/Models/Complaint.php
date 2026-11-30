<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'member_id',
        'complainant_name',
        'subject',
        'details',
        'submission_date',
        'status',
        'resolution_notes',
    ];

    // العلاقة مع الأعضاء (إذا كان مقدم الشكوى عضواً)
    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}

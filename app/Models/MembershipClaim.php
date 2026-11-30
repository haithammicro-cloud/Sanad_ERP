<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MembershipClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_number',
        'national_id',
        'name',
        'employee_id',
        'organization',
        'department',
        'section',
        'job_title',
        'is_seconded',
        'hiring_date',
        'join_date',
        'note_date',
        'notes',
        'basic_salary',
        'birth_date',
        'retirement_date',
        'age_years',
        'remaining_years',
        'is_founder',
        'fixed_fee_months',
        'multiplier',
        'base_fee',
        'variable_fee',
        'total_fee',
        'paid_amount',
        'status',
        'created_by',
    ];

    // علاقة لجلب اسم الموظف الذي قام بطباعة المطالبة
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments()
    {
        return $this->hasMany(ClaimPayment::class, 'claim_id');
    }
}

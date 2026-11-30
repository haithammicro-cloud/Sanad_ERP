<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClaimPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'amount',
        'payment_date',
        'receipt_number',
        'bank_name',
        'notes',
        'created_by',
    ];

    public function claim()
    {
        return $this->belongsTo(MembershipClaim::class, 'claim_id');
    }
}

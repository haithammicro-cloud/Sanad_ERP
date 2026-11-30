<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BenefitVoucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'benefit_claim_id',
        'voucher_id',
        'amount',
        'payment_method',
        'cheque_number',
        'payment_date',
        'status',
        'notes',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function claim()
    {
        return $this->belongsTo(BenefitClaim::class, 'benefit_claim_id');
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function check()
    {
        return $this->hasOne(Check::class);
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoucherType extends Model
{
    use Auditable, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function defaultAccount()
    {
        return $this->belongsTo(Account::class, 'default_account_id');
    }

    public function getTypeTextAttribute(): string
    {
        return $this->type === 'receipt' ? 'قبض' : 'صرف';
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return $this->type === 'receipt' ? 'bg-success' : 'bg-danger';
    }
}

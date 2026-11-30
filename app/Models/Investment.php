<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model; // 1. استدعاء جهاز المراقبة

class Investment extends Model
{
    use Auditable; // 2. تفعيل المراقبة على هذا الجدول
    use HasFactory;

    protected $fillable = [
        'bank_id',
        'title',
        'type',
        'capital',
        'current_value',
        'annual_return_rate',
        'start_date',
        'maturity_date',
        'manager_name',
        'status',
    ];

    // تحويل صيغ التواريخ تلقائياً
    protected $casts = [
        'start_date' => 'date',
        'maturity_date' => 'date',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }
}

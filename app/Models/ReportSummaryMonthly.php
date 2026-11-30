<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSummaryMonthly extends Model
{
    use HasFactory;

    protected $table = 'report_summary_monthly';

    protected $fillable = [
        'member_id',
        'period',
        'subscriptions_due',
        'subscriptions_paid',
        'loan_balance',
        'account_balances',
        'generated_at',
    ];

    protected $casts = [
        'subscriptions_due' => 'decimal:2',
        'subscriptions_paid' => 'decimal:2',
        'loan_balance' => 'decimal:2',
        'account_balances' => 'array',
        'generated_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}

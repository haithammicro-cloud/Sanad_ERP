<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollReconciliationBatch extends Model
{
    use Auditable, HasApproval, HasFactory;

    protected $fillable = [
        'batch_uuid',
        'year',
        'month',
        'stream',
        'subscription_type_id',
        'subscription_detail_id',
        'payment_reference',
        'summary',
        'reconciliation_data',
        'unidentified_rows',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'voucher_id',
        'journal_entry_id',
    ];

    protected $casts = [
        'summary' => 'array',
        'reconciliation_data' => 'array',
        'unidentified_rows' => 'array',
        'approved_at' => 'datetime',
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function subscriptionType(): BelongsTo
    {
        return $this->belongsTo(SubscriptionType::class);
    }

    public function subscriptionDetail(): BelongsTo
    {
        return $this->belongsTo(SubscriptionDetail::class);
    }
}

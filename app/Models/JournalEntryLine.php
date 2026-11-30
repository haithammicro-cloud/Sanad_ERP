<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntryLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'journal_entry_id',
        'account_id',
        'debit',
        'credit',
        'memo',
    ];

    protected $casts = [
        'debit' => 'decimal:4',
        'credit' => 'decimal:4',
    ];

    /**
     * حظر الحذف المادي لأسطر القيود المحاسبية نهائياً (AGENTS.md Section 2.A.1)
     */
    protected static function booted(): void
    {
        static::deleting(function (JournalEntryLine $line) {
            throw new \RuntimeException('يحظر الحذف المادي لأسطر القيود المحاسبية نهائياً (قرار 548). التصحيح يتم حصرياً بالقيد العكسي.');
        });
    }

    /**
     * العلاقة مع الحساب الدليل
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /**
     * العلاقة مع القيد الرئيسي
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    /**
     * نطاق السطور المحاسبية الفعالة دفترياً
     */
    public function scopeEffective($query)
    {
        return $query->whereHas('journalEntry', function ($q) {
            $q->effective();
        });
    }

    /**
     * نطاق استبعاد أزواج العكس من السطور المحاسبية
     */
    public function scopeWithoutReversals($query)
    {
        return $query->whereHas('journalEntry', function ($q) {
            $q->withoutReversals();
        });
    }
}

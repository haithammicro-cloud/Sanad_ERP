<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankStatementLine extends Model
{
    protected $fillable = [
        'bank_statement_id',
        'bank_id',
        'check_id',
        'transaction_date',
        'description',
        'reference_number',
        'withdrawal',
        'deposit',
        'balance',
        'is_reconciled',
        'reconciled_at',
        'matched_journal_entry_line_id',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'withdrawal' => 'float',
        'deposit' => 'float',
        'balance' => 'float',
        'is_reconciled' => 'boolean',
        'reconciled_at' => 'date',
    ];

    public function statement()
    {
        return $this->belongsTo(BankStatement::class, 'bank_statement_id');
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function check()
    {
        return $this->belongsTo(Check::class, 'check_id');
    }

    public function matchedJournalLine()
    {
        return $this->belongsTo(JournalEntryLine::class, 'matched_journal_entry_line_id');
    }
}

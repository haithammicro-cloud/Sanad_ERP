<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankStatement extends Model
{
    protected $fillable = [
        'bank_id',
        'statement_number',
        'start_date',
        'end_date',
        'opening_balance',
        'closing_balance',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'opening_balance' => 'float',
        'closing_balance' => 'float',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function lines()
    {
        return $this->hasMany(BankStatementLine::class);
    }
}

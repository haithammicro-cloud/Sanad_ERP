<?php

namespace App\Models;

use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Model;

class LoanMemo extends Model
{
    use HasApproval;

    protected $fillable = ['serial_number', 'memo_date', 'status', 'notes', 'created_by', 'approved_by', 'approved_at'];

    // العلاقة: المذكرة تحتوي على عدة قروض
    public function loans()
    {
        return $this->hasMany(Loan::class, 'loan_memo_id');
    }
}

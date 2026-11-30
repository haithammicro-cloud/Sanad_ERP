<?php

namespace App\Models;

use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Check extends Model
{
    use HasApproval, HasFactory;

    protected $fillable = [
        'bank_id', 'checkbook_id', 'check_number', 'amount',
        'writing_date', 'beneficiary_name', 'national_id', 'relationship',
        'delivery_date', 'cashing_date', 'status',
        'approved_by', 'approved_at', 'approval_notes',
        'delivered_by', 'delivery_reference', 'delivery_notes',
        'bank_statement_line_id', 'bank_reviewed_by', 'bank_reviewed_at', 'bank_review_notes',
        'cleared_by', 'cleared_at',
        'returned_by', 'returned_at', 'return_reason', 'return_stage',
        'reversal_journal_entry_id',
        'cancellation_reason', 'cancelled_at', 'cancelled_by',
        'original_check_id', 'replaced_by_check_id',
        'payable_type', 'payable_id',
        'created_by',
    ];

    protected $casts = [
        'writing_date' => 'date',
        'delivery_date' => 'date',
        'cashing_date' => 'date',
        'approved_at' => 'datetime',
        'bank_reviewed_at' => 'datetime',
        'cleared_at' => 'datetime',
        'returned_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    // الشيك يتبع بنكاً واحداً
    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    // الشيك يتبع دفتر شيكات واحداً
    public function checkbook()
    {
        return $this->belongsTo(Checkbook::class);
    }

    // العلاقة المرنة (MorphTo) لربط الشيك بالقرض أو صرف الميزة
    public function payable()
    {
        return $this->morphTo();
    }

    // المستخدم الذي اعتمد الشيك
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // المستخدم الذي سلّم الشيك للمستفيد
    public function deliverer()
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    // سطر كشف الحساب البنكي المرتبط
    public function bankStatementLine()
    {
        return $this->belongsTo(BankStatementLine::class, 'bank_statement_line_id');
    }

    // المستخدم الذي راجع الشيك مع كشف الحساب
    public function bankReviewer()
    {
        return $this->belongsTo(User::class, 'bank_reviewed_by');
    }

    // المستخدم الذي أثبت الصرف البنكي
    public function clearedByUser()
    {
        return $this->belongsTo(User::class, 'cleared_by');
    }

    // المستخدم الذي رد الشيك
    public function returnedByUser()
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    // المستخدم الذي ألغى الشيك
    public function cancelledByUser()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    // القيد العكسي المرتبط بإلغاء أو رد الشيك
    public function reversalJournalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'reversal_journal_entry_id');
    }

    // الشيك الأصلي في حالة كان هذا الشيك بديلاً
    public function originalCheck()
    {
        return $this->belongsTo(Check::class, 'original_check_id');
    }

    // الشيك البديل الصادر بدلاً من هذا الشيك الملغي
    public function replacedByCheck()
    {
        return $this->belongsTo(Check::class, 'replaced_by_check_id');
    }

    /**
     * مسمى حالة الشيك المعتمد في قاموس النظام
     */
    public function getStatusNameAttribute(): string
    {
        $lookupStatus = $this->status === 'used' ? 'issued' : $this->status;

        return system_term('checks.status.'.$lookupStatus, match ($lookupStatus) {
            'available' => 'شيك أبيض متاح بالدفتر',
            'issued' => 'محرر وجاهز للتسليم',
            'approved' => 'معتمد للصرف',
            'handed_over' => 'تم تسليمه للمستفيد',
            'bank_reviewed' => 'مطابق بكشف الحساب البنكي',
            'cashed' => 'تم صرفه من البنك',
            'returned' => 'مرتد / مردود',
            'cancelled' => 'ملغى رسمياً',
            default => $this->status ?: 'غير محدد',
        });
    }
}

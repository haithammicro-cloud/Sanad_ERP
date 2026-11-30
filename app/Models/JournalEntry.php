<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApproval;
use App\Traits\HasAttachments;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalEntry extends Model
{
    use Auditable;
    use HasApproval;
    use HasAttachments;
    use HasFactory;

    protected $fillable = [
        'date',
        'description',
        'status',
        'reference_number',
        'reference_type',
        'reference_id',
        'reversal_of_id',
        'reversed_by_id',
        'reversal_reason',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'date' => 'date',
        'approved_at' => 'datetime',
    ];

    /**
     * حظر الحذف المادي للقيود المحاسبية نهائياً (AGENTS.md Section 2.A.1)
     */
    protected static function booted(): void
    {
        static::deleting(function (JournalEntry $entry) {
            throw new \RuntimeException('يحظر الحذف المادي للقيود المحاسبية نهائياً (قرار 548). التصحيح يتم حصرياً بالقيد العكسي.');
        });
    }

    /**
     * أطراف وبنود القيد المحاسبي
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    /**
     * القيد الأصلي الذي تم عكسه بواسطة هذا القيد (إن وجد)
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'reversal_of_id');
    }

    /**
     * القيد العكسي الذي ألغى هذا القيد (إن وجد)
     */
    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'reversed_by_id');
    }

    /**
     * منشئ القيد
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * هل القيد ملغى/معكوس؟
     */
    public function isReversed(): bool
    {
        return $this->status === 'reversed' || $this->reversed_by_id !== null;
    }

    /**
     * نطاق القيود المحاسبية الفعّالة للتقارير والدفاتر
     * يشمل القيود المرحلة والمعكوسة معاً لأن أثر القيد وقيده العكسي يتصفّران محاسبياً (XC-01 / XC-02)
     */
    public function scopeEffective($query)
    {
        return $query->whereIn('status', ['posted', 'reversed']);
    }

    /**
     * نطاق استبعاد أزواج العكس (لإخفاء الحركات الملغاة عرضاً مع الحفاظ على التوازن الدفتري)
     * يستبعد القيد الأصلي المعكوس والقيد العكسي المقابل له معاً (XC-01 / XC-02)
     */
    public function scopeWithoutReversals($query)
    {
        return $query->where('status', 'posted')
            ->whereNull('reversed_by_id')
            ->whereNull('reversal_of_id')
            ->where(function ($q) {
                $q->whereNull('reference_type')
                    ->orWhere('reference_type', '!=', self::class);
            })
            ->where(function ($q) {
                $q->whereNull('reference_number')
                    ->orWhere('reference_number', 'not like', 'REV-%');
            });
    }

    /**
     * نطاق القيود المرحلة والنشطة
     */
    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    /**
     * نطاق القيود المعكوسة
     */
    public function scopeReversed($query)
    {
        return $query->where('status', 'reversed');
    }

    /**
     * إجمالي المدين في القيد
     */
    public function getTotalDebitAttribute(): float
    {
        return (float) $this->lines->sum('debit');
    }

    /**
     * إجمالي الدائن في القيد
     */
    public function getTotalCreditAttribute(): float
    {
        return (float) $this->lines->sum('credit');
    }

    /**
     * مسمى حالة القيد لغوياً ومحاسبياً
     */
    public function getStatusNameAttribute(): string
    {
        return system_term('accounting.status.'.$this->status, match ($this->status) {
            'posted' => 'مرحل ومقفل محاسبياً',
            'reversed' => 'ملغى بقيد عكسي رسمي',
            'draft' => 'مسودة قيد',
            default => $this->status ?: 'غير محدد',
        });
    }
}

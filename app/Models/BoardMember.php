<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BoardMember extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_index',
        'member_id',
        'name',
        'national_id',
        'position',
        'authorities',
        'permissions',
        'term_name',
        'appointment_decision',
        'start_date',
        'end_date',
        'is_active',
        'phone',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'permissions' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeHistoric($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * مدة التكليف / العضوية
     */
    public function getDurationAttribute(): string
    {
        if (! $this->start_date) {
            return 'غير محدد';
        }
        $end = $this->end_date ?? now();
        $years = $this->start_date->diffInYears($end);
        $months = $this->start_date->diffInMonths($end) % 12;

        $parts = [];
        if ($years > 0) {
            $parts[] = $years.' '.($years == 1 ? 'سنة' : ($years == 2 ? 'سنتان' : ($years <= 10 ? 'سنوات' : 'سنة')));
        }
        if ($months > 0) {
            $parts[] = $months.' '.($months == 1 ? 'شهر' : ($months == 2 ? 'شهران' : ($months <= 10 ? 'أشهر' : 'شهر')));
        }

        return ! empty($parts) ? implode(' و ', $parts) : 'أقل من شهر';
    }
}

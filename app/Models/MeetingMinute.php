<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MeetingMinute extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'meeting_date' => 'date',
        'quorum_met' => 'boolean',
        'total_members_count' => 'integer',
        'attendees_count' => 'integer',
    ];

    /**
     * نسبة الحضور المئوية
     */
    public function getAttendanceRateAttribute(): float
    {
        if (! $this->total_members_count || $this->total_members_count <= 0) {
            return 0.0;
        }

        return round(($this->attendees_count / $this->total_members_count) * 100, 1);
    }

    /**
     * نص مسمى نوع الاجتماع بالعربية
     */
    public function getMeetingTypeArabicAttribute(): string
    {
        if ($this->meeting_type === 'general_assembly') {
            $nature = ($this->assembly_nature === 'extraordinary') ? 'غير عادية' : 'عادية';

            return "جمعية عمومية ({$nature})";
        }

        return 'مجلس إدارة';
    }

    /**
     * وسم الحالة باللون المناسب
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'approved' => ['label' => 'معتمد رسمياً', 'class' => 'bg-success text-white'],
            'published' => ['label' => 'منشور للأعضاء', 'class' => 'bg-primary text-white'],
            default => ['label' => 'مسودة قيد المراجعة', 'class' => 'bg-warning text-dark'],
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberCareerMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'movement_type',
        'start_date',
        'end_date',
        'destination_entity',
        'from_entity_id',
        'to_entity_id',
        'from_department_id',
        'to_department_id',
        'contribution_percentage',
        'financial_impact_type',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'contribution_percentage' => 'float',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function fromEntity()
    {
        return $this->belongsTo(Entity::class, 'from_entity_id');
    }

    public function toEntity()
    {
        return $this->belongsTo(Entity::class, 'to_entity_id');
    }

    public function fromDepartment()
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    public function toDepartment()
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getMovementTypeNameAttribute(): string
    {
        return match ($this->movement_type) {
            'secondment' => 'إعارة خارجية',
            'secondment_end' => 'إنهاء إعارة والعودة للعمل',
            'deputation' => 'ندب لجهة خارجية',
            'deputation_end' => 'إنهاء ندب',
            'unpaid_leave' => 'إجازة خاصة بدون مرتب',
            'unpaid_leave_end' => 'إنهاء إجازة والعودة للعمل',
            'transfer' => 'نقل بين الإدارات / القطاعات',
            'promotion' => 'ترقية وظيفية',
            default => $this->movement_type,
        };
    }

    public function getFinancialImpactLabelAttribute(): string
    {
        if ($this->contribution_percentage !== null && $this->contribution_percentage > 0) {
            $typeLabel = match ($this->financial_impact_type) {
                'full_share' => 'الحصة الكاملة (العضو + الهيئة)',
                'normal_member_share' => 'حصة العضو فقط',
                'custom_rate' => 'نسبة استقطاع مخصصة',
                'exempt' => 'إعفاء من الاشتراكات',
                default => 'استقطاع مرحلي',
            };

            return "{$this->contribution_percentage}% ({$typeLabel})";
        }

        return match ($this->movement_type) {
            'secondment', 'unpaid_leave' => 'استقطاع النسبة الكاملة (العضو + جهة العمل)',
            'secondment_end', 'unpaid_leave_end' => 'عودة لاستقطاع حصة العضو فقط',
            default => 'استقطاع اعتيادي بحسب اللائحة',
        };
    }
}

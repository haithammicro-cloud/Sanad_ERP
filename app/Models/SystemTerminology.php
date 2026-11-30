<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemTerminology extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'term_key',
        'default_label',
        'custom_label',
        'context',
    ];

    /**
     * استرجاع المسمى المعتمد حالياً (المخصص إن وجد، أو الافتراضي)
     */
    public function getActiveLabelAttribute(): string
    {
        return ! empty($this->custom_label) ? $this->custom_label : $this->default_label;
    }

    /**
     * استرجاع اسم القسم باللغة العربية
     */
    public function getCategoryNameAttribute(): string
    {
        return match ($this->category) {
            'benefits' => 'المزايا التأمينية ومكافأة نهاية الخدمة',
            'loans' => 'السلف والقروض',
            'accounting' => 'اليومية والقيود المحاسبية',
            'members' => 'الأعضاء والاشتراكات',
            'checks' => 'محفظة الشيكات والبنوك',
            'navigation' => 'عناوين القوائم والأقسام الرئيسية',
            'common' => 'مصطلحات وأزرار عامة',
            default => $this->category,
        };
    }
}

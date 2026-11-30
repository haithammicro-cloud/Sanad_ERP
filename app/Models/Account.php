<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'parent_id',
        'is_active',
    ];

    // الحسابات الفرعية
    public function children()
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    // الحساب الأب
    public function parent()
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    /**
     * اسم نوع الحساب وطبيعته بالعربية
     */
    public function getTypeNameAttribute()
    {
        return match ($this->type) {
            'asset' => 'أصول (مدين)',
            'liability' => 'خصوم / التزامات (دائن)',
            'equity' => 'حقوق ملكية واحتياطيات (دائن)',
            'revenue' => 'إيرادات (دائن)',
            'expense' => 'مصروفات (مدين)',
            default => $this->type ?? 'عام',
        };
    }

    /**
     * طبيعة الحساب المحاسبية (مدين أم دائن)
     */
    public function getNatureAttribute()
    {
        return match ($this->type) {
            'asset', 'expense' => 'مدين (Debit)',
            'liability', 'equity', 'revenue' => 'دائن (Credit)',
            default => 'غير محدد',
        };
    }
}

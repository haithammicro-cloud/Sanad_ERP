<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * نموذج استقطاعات الفئات العمرية (SG-09)
 *
 * @deprecated محفوظ كأرشيف تاريخي وخط أساس مرجعي (Historical Baseline).
 * الحسابات الفعلية للمزايا وسن الخروج تعتمد حصرياً على جداول ExitAgePercentage
 * والدراسة الاكتوارية السارية عبر ActuarialStudy.
 */
class AgeCategoryDeduction extends Model
{
    protected $table = 'age_category_deductions';

    protected $fillable = [
        'min_age',
        'max_age',
        'deduction_percentage',
        'effective_from',
        'effective_to',
    ];

    protected $casts = [
        'min_age' => 'integer',
        'max_age' => 'integer',
        'deduction_percentage' => 'decimal:2',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];
}

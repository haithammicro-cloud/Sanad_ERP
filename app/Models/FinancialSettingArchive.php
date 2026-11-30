<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * نموذج أرشيف الثوابت العامة (SG-09)
 *
 * مخصص للأرشفة والتوثيق التاريخي للثوابت المعتمدة سابقاً.
 * القواعد الحاكمة لمحرك الحسابات (القروض والاشتراكات والمزايا) تُسترجع حصرياً
 * من FundConfigService::ruleAsOf() والدراسة الاكتوارية السارية ActuarialStudy.
 */
class FinancialSettingArchive extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_title',
        'effective_date',
        'mass_exit_threshold_percentage',
        'loan_max_months',
        'loan_delay_penalty_percentage',
    ];

    protected $casts = [
        'effective_date' => 'date',
    ];
}

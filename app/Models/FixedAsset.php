<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FixedAsset extends Model
{
    use Auditable, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'purchase_date' => 'date',
        'purchase_cost' => 'decimal:2',
        'depreciation_rate' => 'decimal:2',
        'salvage_value' => 'decimal:2',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function depreciationExpenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'depreciation_expense_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(FixedAssetDepreciation::class)->orderBy('financial_year');
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'computers' => 'أجهزة حاسب آلي وخوادم',
            'printers' => 'طابعات وملحقات',
            'furniture' => 'أثاث ومفروشات مكتبية',
            'vehicles' => 'سيارات ومركبات',
            'devices' => 'أجهزة ومعدات تقنية',
            default => 'أصول ومعدات أخرى',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'in_service' => 'في الخدمة (يعمل)',
            'fully_depreciated' => 'مهلك دفترياً (قيمة تذكارية)',
            'disposed' => 'مستبعد / تم البيع',
            'scrapped' => 'مكهن',
            default => $this->status,
        };
    }

    public function getCurrentBookValueAttribute(): float
    {
        $lastDep = $this->depreciations->last();
        if ($lastDep) {
            return (float) $lastDep->ending_book_value;
        }

        return (float) $this->purchase_cost;
    }

    public function getTotalAccumulatedDepreciationAttribute(): float
    {
        $lastDep = $this->depreciations->last();
        if ($lastDep) {
            return (float) $lastDep->accumulated_depreciation;
        }

        return 0.0;
    }
}

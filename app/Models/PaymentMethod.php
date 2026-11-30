<?php

namespace App\Models;

use App\Traits\Auditable;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PaymentMethod extends Model
{
    use Auditable, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public const DEFAULT_LABELS = [
        'bank_transfer' => 'تحويل بنكي',
        'cash' => 'نقدي (خزينة الصندوق)',
        'cheque' => 'شيك مصرفي',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class, 'payment_method', 'code');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * قائمة احتياطية آمنة للبيئات قبل تشغيل الهجرة أو الاختبارات غير المبذورة.
     */
    public static function defaultsFallback(?array $onlyCodes = null): Collection
    {
        $items = collect([
            new self(['code' => 'bank_transfer', 'name' => self::DEFAULT_LABELS['bank_transfer'], 'operation_key' => 'default_bank', 'sort_order' => 1, 'is_system' => true, 'is_active' => true]),
            new self(['code' => 'cash', 'name' => self::DEFAULT_LABELS['cash'], 'operation_key' => 'default_cash', 'sort_order' => 2, 'is_system' => true, 'is_active' => true]),
            new self(['code' => 'cheque', 'name' => self::DEFAULT_LABELS['cheque'], 'operation_key' => 'default_bank', 'sort_order' => 3, 'is_system' => true, 'is_active' => true]),
        ]);

        if ($onlyCodes !== null) {
            return $items->whereIn('code', $onlyCodes)->values();
        }

        return $items;
    }

    /**
     * استرجاع طرق الدفع الفعالة مرتبة لعرضها في القوائم المنسدلة (مع إبقاء القيمة التاريخية عند التعديل).
     */
    public static function activeOptions(?array $onlyCodes = null, ?string $includeCode = null): Collection
    {
        if (! Schema::hasTable('payment_methods')) {
            return self::defaultsFallback($onlyCodes);
        }

        $query = self::with('account')
            ->where(function ($q) use ($includeCode) {
                $q->where('is_active', true);
                if ($includeCode) {
                    $q->orWhere('code', $includeCode);
                }
            })
            ->ordered();

        if ($onlyCodes !== null) {
            $codes = $onlyCodes;
            if ($includeCode && ! in_array($includeCode, $codes, true)) {
                $codes[] = $includeCode;
            }
            $query->whereIn('code', $codes);
        }

        $results = $query->get();

        return $results->isNotEmpty() ? $results : self::defaultsFallback($onlyCodes);
    }

    /**
     * الأكواد المعتمدة المسموح بها في قواعد التحقق (Validation).
     */
    public static function allowedCodes(?array $onlyCodes = null, ?string $includeCode = null): array
    {
        return self::activeOptions($onlyCodes, $includeCode)
            ->pluck('code')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * قاعدة تحقق قياسية جاهزة للاستخدام في كافة المتحكمات.
     */
    public static function validationRule(bool $required = true, ?array $onlyCodes = null, ?string $includeCode = null): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            Rule::in(self::allowedCodes($onlyCodes, $includeCode)),
        ];
    }

    /**
     * الاسم المقروء بالعربية لطريقة الدفع سواء كانت نشطة أو معطلة تاريخياً.
     */
    public static function labelFor(?string $code): string
    {
        if (! $code) {
            return '—';
        }

        if (Schema::hasTable('payment_methods')) {
            $name = self::where('code', $code)->value('name');
            if ($name) {
                return $name;
            }
        }

        return self::DEFAULT_LABELS[$code] ?? $code;
    }

    /**
     * تحديد الحساب المالي المقترن بطريقة الدفع من دليل الحسابات ديناميكياً مع احترام التوافق المرن للخزينة/البنك.
     */
    public static function resolveAccount(?string $code, string $fallbackOpKey = 'default_bank', string $fallbackCode = '1101'): Account
    {
        $method = Schema::hasTable('payment_methods') && $code
            ? self::with('account')->where('code', $code)->first()
            : null;

        if ($method && $method->account) {
            return $method->account;
        }

        $opKey = $method?->operation_key ?: ($code === 'cash' ? 'default_cash' : $fallbackOpKey);
        $preferredCode = $code === 'cash' ? '1102' : $fallbackCode;

        $preferredId = fund_account_id($opKey, $preferredCode);
        if ($preferredId && ($acc = Account::find($preferredId))) {
            return $acc;
        }

        $fallbackId = fund_account_id($fallbackOpKey, $fallbackCode);
        if ($fallbackId && ($acc = Account::find($fallbackId))) {
            return $acc;
        }

        throw new Exception("خطأ في التهيئة المالية: تعذر تحديد الحساب المالي المرتبط بطريقة الدفع '{$code}'. يرجى ربطها بحساب في شجرة الحسابات.");
    }

    /**
     * التحقق من وجود حركات وسندات مالية مسجلة على طريقة الدفع لمنع الحذف المادي لتاريخ العمليات.
     */
    public function isInUse(): bool
    {
        if (Schema::hasTable('vouchers') && DB::table('vouchers')->where('payment_method', $this->code)->exists()) {
            return true;
        }
        if (Schema::hasTable('benefit_vouchers') && DB::table('benefit_vouchers')->where('payment_method', $this->code)->exists()) {
            return true;
        }
        if (Schema::hasTable('member_unpaid_leave_payments') && DB::table('member_unpaid_leave_payments')->where('payment_method', $this->code)->exists()) {
            return true;
        }
        if (Schema::hasTable('voucher_items') && DB::table('voucher_items')->where('payment_method', $this->code)->exists()) {
            return true;
        }

        return false;
    }
}

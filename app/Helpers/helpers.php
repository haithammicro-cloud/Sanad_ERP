<?php

use App\Models\Account;
use App\Models\FundProfile;
use App\Models\PaymentMethod;
use App\Services\FundConfigService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

if (! function_exists('format_date')) {
    /**
     * دالة موحدة لتنسيق أي تاريخ في المشروع بصيغة yyyy/mm/dd
     */
    function format_date($date): string
    {
        if (! $date) {
            return '-';
        }

        return Carbon::parse($date)->format('Y/m/d');
    }
}

if (! function_exists('fund_profile')) {
    /**
     * جلب سجل الصندوق النشط
     */
    function fund_profile(): FundProfile
    {
        return app(FundConfigService::class)->profile();
    }
}

if (! function_exists('fund_name')) {
    /**
     * اسم الصندوق الديناميكي المعتمد
     */
    function fund_name(): string
    {
        return app(FundConfigService::class)->name();
    }
}

if (! function_exists('fund_short_name')) {
    /**
     * الاسم المختصر للصندوق
     */
    function fund_short_name(): string
    {
        return app(FundConfigService::class)->shortName();
    }
}

if (! function_exists('fund_entity')) {
    /**
     * اسم الجهة التابع لها الصندوق
     */
    function fund_entity(): string
    {
        return app(FundConfigService::class)->entityName();
    }
}

if (! function_exists('fund_decree')) {
    /**
     * نص قرار إنشاء/إشهار الصندوق
     */
    function fund_decree(): string
    {
        return app(FundConfigService::class)->decree();
    }
}

if (! function_exists('fund_logo')) {
    /**
     * رابط الشعار الرسمي للصندوق
     */
    function fund_logo(): ?string
    {
        return app(FundConfigService::class)->logo();
    }
}

if (! function_exists('fund_stamp')) {
    /**
     * رابط الختم الرسمي للصندوق
     */
    function fund_stamp(): ?string
    {
        return app(FundConfigService::class)->stamp();
    }
}

if (! function_exists('fund_currency')) {
    /**
     * رمز العملة المعتمدة بالصندوق (مثال: ج.م)
     */
    function fund_currency(): string
    {
        return app(FundConfigService::class)->currency();
    }
}

if (! function_exists('fund_rule')) {
    /**
     * استرجاع قاعدة أو نسبة لائحية محددة
     */
    function fund_rule(string $key, mixed $default = null): mixed
    {
        return app(FundConfigService::class)->rule($key, $default);
    }
}

if (! function_exists('fund_account_id')) {
    /**
     * استرجاع معرف الحساب المقترن بعملية معينة في شجرة الحسابات
     */
    function fund_account_id(string $operationKey, ?string $fallbackCode = null): ?int
    {
        return app(FundConfigService::class)->getAccountId($operationKey, $fallbackCode);
    }
}

if (! function_exists('fund_account')) {
    /**
     * استرجاع نموذج الحساب المقترن بعملية معينة في شجرة الحسابات مع فحص الصلاحية ورمي استثناء عربي واضح
     */
    function fund_account(string $operationKey, ?string $fallbackCode = null): Account
    {
        $id = fund_account_id($operationKey, $fallbackCode);
        if (! $id) {
            throw new Exception("خطأ في التهيئة المالية: لم يتم العثور على الحساب المالي المرتبط بالعملية '{$operationKey}' (الكود الاحتياطي: '{$fallbackCode}'). يرجى مراجعة شجرة الحسابات وإعدادات الصندوق.");
        }
        $account = Account::find($id);
        if (! $account) {
            throw new Exception("خطأ في التهيئة المالية: الحساب المالي رقم ({$id}) غير موجود في شجرة الحسابات.");
        }

        return $account;
    }
}

if (! function_exists('fund_signer')) {
    /**
     * استرجاع اسم أو صفة المفوض بالتوقيع في التقارير
     */
    function fund_signer(string $role, string $default = ''): string
    {
        return app(FundConfigService::class)->signer($role, $default);
    }
}

if (! function_exists('format_amount')) {
    /**
     * تنسيق المبالغ المالية مع العملة أو بدونها
     */
    function format_amount(float|int|string|null $amount, bool $withCurrency = true, int $decimals = 2): string
    {
        $numeric = (float) ($amount ?? 0);
        $formatted = number_format($numeric, $decimals);

        return $withCurrency ? "{$formatted} ".fund_currency() : $formatted;
    }
}

if (! function_exists('system_term')) {
    /**
     * استرجاع مصطلح أو مسمى من قاموس مصطلحات النظام المعتمدة مع إمكانية التخصيص
     */
    function system_term(string $key, ?string $fallback = null): string
    {
        return app(\App\Services\SystemTerminologyService::class)->get($key, $fallback);
    }
}

if (! function_exists('fund_payment_methods')) {
    /**
     * استرجاع طرق الدفع المفعلة من قاعدة البيانات (مع دعم إبقاء كود محدد عند التعديل)
     */
    function fund_payment_methods(?array $onlyCodes = null, ?string $includeCode = null): Collection
    {
        return PaymentMethod::activeOptions($onlyCodes, $includeCode);
    }
}

if (! function_exists('payment_method_label')) {
    /**
     * ترجمة وعرض الاسم العربي لطريقة الدفع من السجل المركزي
     */
    function payment_method_label(?string $code): string
    {
        return PaymentMethod::labelFor($code);
    }
}

if (! function_exists('payment_method_account')) {
    /**
     * استرجاع الحساب الدفتري المقترن بطريقة الدفع في شجرة الحسابات
     */
    function payment_method_account(?string $code, string $fallbackOpKey = 'default_bank', string $fallbackCode = '1101'): Account
    {
        return PaymentMethod::resolveAccount($code, $fallbackOpKey, $fallbackCode);
    }
}

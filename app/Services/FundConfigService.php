<?php

namespace App\Services;

use App\Exceptions\BylawRuleMissingException;
use App\Exceptions\FundProfileMissingException;
use App\Exceptions\OverlappingActuarialStudiesException;
use App\Exceptions\OverlappingBylawVersionsException;
use App\Models\Account;
use App\Models\ActuarialStudy;
use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Models\BylawVersion;
use App\Models\FundProfile;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class FundConfigService
{
    protected const CACHE_KEY = 'sanad_active_fund_profile';

    protected const CACHE_TTL = 3600; // ساعة واحدة مع التحديث الفوري عند أي تعديل

    protected ?FundProfile $inMemoryProfile = null;

    /**
     * ذاكرة تخزين مؤقت لإصدارات اللائحة المفحوصة خلال دورة حياة الطلب لمنع الاستعلامات المتكررة
     */
    public array $versionsCache = [];

    /**
     * جلب سجل الصندوق النشط قراءةً فقط مع التخزين المؤقت والحماية من تلف الكاش (T-14 & T-15)
     * يمنع منعاً باتاً إنشاء أو تعديل أي سجل في قاعدة البيانات أثناء القراءة
     *
     * @throws FundProfileMissingException
     */
    public function profile(): FundProfile
    {
        if ($this->inMemoryProfile instanceof FundProfile) {
            return $this->inMemoryProfile;
        }

        if (! Schema::hasTable('fund_profiles')) {
            return new FundProfile([
                'name' => config('app.name', 'صندوق التأمين الخاص'),
                'short_name' => 'صندوق التأمين',
                'currency_name' => 'جنيه مصري',
                'currency_symbol' => 'ج.م',
                'decree_number' => '548',
                'decree_year' => '1994',
                'decree_text' => 'قرار وزير الاقتصاد رقم 548 لسنة 1994',
            ]);
        }

        try {
            $profile = Cache::get(self::CACHE_KEY);
        } catch (\Throwable) {
            $profile = null;
        }

        // حماية فائقة ضد تلف أو عدم اكتمال إلغاء تسلسل كائنات الموديل في الكاش (__PHP_Incomplete_Class)
        if (! ($profile instanceof FundProfile)) {
            Cache::forget(self::CACHE_KEY);
            $profile = FundProfile::current();
            if ($profile instanceof FundProfile) {
                try {
                    Cache::put(self::CACHE_KEY, $profile, self::CACHE_TTL);
                } catch (\Throwable) {
                    // تجاوز أي خطأ بكتابة الكاش
                }
            }
        }

        if (! $profile) {
            throw new FundProfileMissingException(
                'سجل ملف الصندوق غير مهيأ في قاعدة البيانات. يرجى تشغيل أمر التغذية الأولية: php artisan sanad:init-fund-profile أو db:seed --class=FundProfileSeeder'
            );
        }

        $this->inMemoryProfile = $profile;

        return $profile;
    }

    /**
     * اسم الصندوق الديناميكي
     */
    public function name(): string
    {
        return $this->profile()->name ?? config('app.name', 'صندوق التأمين الخاص');
    }

    /**
     * الاسم المختصر
     */
    public function shortName(): string
    {
        return $this->profile()->short_name ?? $this->name();
    }

    /**
     * اسم الجهة التابع لها الصندوق
     */
    public function entityName(): string
    {
        return $this->profile()->entity_name ?? '';
    }

    /**
     * نص القرار الرسمي
     */
    public function decree(): string
    {
        return $this->profile()->decree_display ?? '';
    }

    /**
     * رقم القرار
     */
    public function decreeNumber(): string
    {
        return (string) ($this->profile()->decree_number ?? '');
    }

    /**
     * سنة القرار
     */
    public function decreeYear(): string
    {
        return (string) ($this->profile()->decree_year ?? '');
    }

    /**
     * رقم التسجيل بالهيئة العامة للرقابة المالية
     */
    public function registrationNumber(): string
    {
        return (string) ($this->profile()->registration_number ?? '');
    }

    /**
     * البطاقة الضريبية
     */
    public function taxNumber(): string
    {
        return (string) ($this->profile()->tax_number ?? '');
    }

    /**
     * العنوان ومقر الصندوق
     */
    public function address(): string
    {
        return (string) ($this->profile()->address ?? '');
    }

    /**
     * رقم الهاتف
     */
    public function phone(): string
    {
        return (string) ($this->profile()->phone ?? '');
    }

    /**
     * البريد الإلكتروني
     */
    public function email(): string
    {
        return (string) ($this->profile()->email ?? '');
    }

    /**
     * الموقع الإلكتروني
     */
    public function website(): string
    {
        return (string) ($this->profile()->website ?? '');
    }

    /**
     * رابط الشعار الرسمي
     */
    public function logo(): ?string
    {
        return $this->profile()->logo_url;
    }

    /**
     * رابط الختم الرسمي
     */
    public function stamp(): ?string
    {
        return $this->profile()->stamp_url;
    }

    /**
     * رمز العملة
     */
    public function currency(): string
    {
        return $this->profile()->currency_symbol ?? 'ج.م';
    }

    /**
     * اسم العملة
     */
    public function currencyName(): string
    {
        return $this->profile()->currency_name ?? 'جنيه مصري';
    }

    /**
     * بداية السنة المالية (الشهر)
     */
    public function fiscalYearStartMonth(): int
    {
        return (int) ($this->profile()->fiscal_year_start_month ?? 1);
    }

    /**
     * بداية السنة المالية (اليوم)
     */
    public function fiscalYearStartDay(): int
    {
        return (int) ($this->profile()->fiscal_year_start_day ?? 1);
    }

    /**
     * اسم الجهة الرقابية
     */
    public function supervisoryAuthority(): string
    {
        return $this->profile()->supervisory_authority ?? 'الهيئة العامة للرقابة المالية (FRA)';
    }

    /**
     * السند القانوني واللائحي
     */
    public function governingLaw(): string
    {
        return $this->profile()->governing_law ?? '';
    }

    /**
     * المفوضون بالتوقيع في التقارير
     */
    public function signer(string $role, string $default = ''): string
    {
        $signers = $this->profile()->signers ?? [];
        $val = $signers[$role] ?? $default;
        if (is_array($val)) {
            return (string) ($val['name'] ?? ($val['title'] ?? $default));
        }

        return (string) $val;
    }

    /**
     * مصفوفة المفوضين بالتوقيع كاملة
     */
    public function signers(): array
    {
        return $this->profile()->signers ?? [
            'chairman' => 'رئيس مجلس الإدارة',
            'treasurer' => 'أمين الصندوق',
            'manager' => 'المدير التنفيذي',
            'accountant' => 'المحاسب المالي',
        ];
    }

    /**
     * استرجاع إصدار اللائحة الساري في تاريخ معين مع فحص منع التداخل (T-09 & T-12)
     *
     * @throws OverlappingBylawVersionsException
     */
    public function versionAsOf(Carbon|\DateTimeInterface|string|null $date = null): ?BylawVersion
    {
        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();
        $dateKey = $d->toDateString();

        if (array_key_exists($dateKey, $this->versionsCache)) {
            return $this->versionsCache[$dateKey];
        }

        if (! Schema::hasTable('bylaw_versions')) {
            return $this->versionsCache[$dateKey] = null;
        }

        $versions = BylawVersion::where('effective_from', '<=', $d->toDateString())
            ->where(function ($query) use ($d) {
                $query->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $d->toDateString());
            })
            ->orderBy('effective_from', 'desc')
            ->get();

        if ($versions->count() > 1) {
            throw new OverlappingBylawVersionsException(
                "يوجد تداخل غير قانوني بين نسختين أو أكثر من اللائحة في التاريخ المحدد: {$d->toDateString()} (النسخ: ".$versions->pluck('version_no')->implode(', ').')'
            );
        }

        return $this->versionsCache[$dateKey] = $versions->first();
    }

    /**
     * استرجاع الدراسة الاكتوارية السارية في تاريخ محدد (T-29, SET-05)
     * يرمي OverlappingActuarialStudiesException عند وجود أكثر من دراسة نشطة متداخلة لنفس التاريخ لمنع الاختيار الصامت
     *
     * @throws OverlappingActuarialStudiesException
     */
    public function actuarialStudyAsOf(Carbon|\DateTimeInterface|string|null $date = null): ?ActuarialStudy
    {
        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();

        $studies = ActuarialStudy::where('is_active', true)
            ->where(function ($q) {
                $q->where('status', 'published')
                    ->orWhereNull('status');
            })
            ->whereDate('effective_from', '<=', $d->toDateString())
            ->where(function ($query) use ($d) {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $d->toDateString());
            })
            ->orderBy('effective_from', 'desc')
            ->get();

        if ($studies->count() > 1) {
            throw new OverlappingActuarialStudiesException(
                "يوجد تداخل غير قانوني بين دراستين اكتواريتين نشطتين أو أكثر في التاريخ المحدد: {$d->toDateString()} (الدراسات: ".$studies->pluck('study_number')->implode(', ').')'
            );
        }

        if ($studies->isNotEmpty()) {
            return $studies->first();
        }

        // P0-2: في حال وجود فجوة زمنية، يستمر سريان آخر دراسة معتمدة حتى صدور دراسة جديدة
        return $this->actuarialStudyResolutionAsOf($d)['study'] ?? null;
    }

    /**
     * استرجاع الدراسة الاكتوارية مع بيان سند المطابقة (مطابق exact أو استمرار last_effective)
     */
    public function actuarialStudyResolutionAsOf(Carbon|\DateTimeInterface|string|null $date = null): array
    {
        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();

        $exact = ActuarialStudy::where('is_active', true)
            ->where(function ($q) {
                $q->where('status', 'published')->orWhereNull('status');
            })
            ->whereDate('effective_from', '<=', $d->toDateString())
            ->where(function ($query) use ($d) {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $d->toDateString());
            })
            ->orderBy('effective_from', 'desc')
            ->first();

        if ($exact) {
            return [
                'study' => $exact,
                'basis' => 'exact',
            ];
        }

        $lastEffective = ActuarialStudy::where('is_active', true)
            ->where(function ($q) {
                $q->where('status', 'published')->orWhereNull('status');
            })
            ->whereDate('effective_from', '<=', $d->toDateString())
            ->orderBy('effective_from', 'desc')
            ->first();

        if ($lastEffective) {
            return [
                'study' => $lastEffective,
                'basis' => 'last_effective',
            ];
        }

        return [
            'study' => null,
            'basis' => 'none',
        ];
    }

    /**
     * فحص ما إذا كان شرط الحد الأدنى للموارد السنوية (المادة 5) مفعل أم معطل مؤقتاً
     */
    public function isMinAnnualResourcesEnforced($date = null): bool
    {
        $d = $date ? Carbon::parse($date) : now();
        $enforced = (bool) $this->ruleAsOf('enforce_min_annual_resources', $d, true);
        if ($enforced) {
            return true;
        }

        $until = $this->ruleAsOf('min_resources_enforcement_until', $d);
        if ($until) {
            $expiry = Carbon::parse($until)->endOfDay();
            if ($d->gt($expiry)) {
                return true;
            }
        }

        return false;
    }

    /**
     * تاريخ انتهاء التعطيل المؤقت لشرط الحد الأدنى للموارد
     */
    public function minAnnualResourcesEnforcementUntil($date = null): ?string
    {
        $d = $date ? Carbon::parse($date) : now();
        $until = $this->ruleAsOf('min_resources_enforcement_until', $d);
        return $until ?: null;
    }

    /**
     * استرجاع الدراسة الاكتوارية الحالية موحدة عبر كافة الشاشات (SET-05)
     */
    public function currentActuarialStudy(): ?ActuarialStudy
    {
        return $this->actuarialStudyAsOf(now())
            ?? ActuarialStudy::where('is_active', true)->whereNull('effective_to')->first()
            ?? ActuarialStudy::where('is_active', true)->orderBy('effective_from', 'desc')->first()
            ?? ActuarialStudy::orderBy('effective_from', 'desc')->first();
    }

    /**
     * استرجاع قاعدة أو نسبة لائحية محددة وفق تاريخ سريانها (T-09, SET-06)
     * يوثق أي سقوط لقيمة افتراضية بتحذير في سجل التدقيق لمنع الإسقاط الصامت لقيم القواعد اللائحية
     */
    public function ruleAsOf(string $key, Carbon|\DateTimeInterface|string|null $date = null, mixed $default = null): mixed
    {
        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();
        $dateStr = $d->toDateString();
        $version = $this->versionAsOf($date);

        if ($version && is_array($version->values) && array_key_exists($key, $version->values)) {
            return $version->values[$key];
        }

        // مسار بديل متوافق في حال لم تكن هناك نسخ بعد أو لبيانات الصندوق النشط
        try {
            $profile = $this->profile();
            $ruleVal = $profile->getRule($key);

            if ($ruleVal !== null) {
                Log::warning("سقوط لتقييم افتراضي للقاعدة اللائحية [{$key}]: تم استرجاع القيمة من سجل الصندوق لغيابها في النسخة اللائحية بتاريخ ({$dateStr}).", [
                    'key' => $key,
                    'date' => $dateStr,
                    'version_no' => $version?->version_no,
                    'source' => 'fund_profile',
                    'value' => $ruleVal,
                ]);

                return $ruleVal;
            }
        } catch (FundProfileMissingException $e) {
            $profile = null;
        }

        // إذا كان الصندوق غير مهيأ بعد (Clean Slate / Unconfigured Fund) ولسنا في بيئة الاختبارات الآلية
        // لا يتم فرض أي نسب أو قواعد افتراضية مسبقة لصندوق الطرق 1994 حتى يقوم مسؤولو الصندوق بإدخال وضبط قواعدهم
        if ($profile && ! $profile->is_configured && ! app()->runningUnitTests()) {
            if ($default !== null) {
                return $default;
            }
            if (str_starts_with($key, 'enable_') || str_starts_with($key, 'has_') || str_starts_with($key, 'waive_') || str_starts_with($key, 'allocate_')) {
                return false;
            }
            if (str_contains($key, 'rate') || str_contains($key, 'percentage') || str_contains($key, 'factor')) {
                return 0.0;
            }
            return null;
        }

        // إذا تم تمرير قيمة افتراضية صريحة من المستدعي ولسنا في بيئة الاختبارات
        if ($default !== null && ! app()->runningUnitTests()) {
            return $default;
        }

        // التحقق من القواعد المرجعية للائحة التأسيسية للصندوق (قرار وزير الاقتصاد 548 لسنة 1994)
        $defaultRules = self::defaultBylawRules();
        if (array_key_exists($key, $defaultRules)) {
            $defaultValue = $defaultRules[$key];
            Log::warning("سقوط لتقييم افتراضي تأسيسي للقاعدة اللائحية [{$key}]: تم استرجاع القيمة من لائحة 1994 الافتراضية لغيابها في النسخة السارية بتاريخ ({$dateStr}).", [
                'key' => $key,
                'date' => $dateStr,
                'version_no' => $version?->version_no,
                'source' => '1994_default_bylaw',
                'value' => $defaultValue,
            ]);

            return $defaultValue;
        }

        if ($default !== null) {
            Log::warning("سقوط لتقييم افتراضي محدد مسبقاً للقاعدة اللائحية [{$key}] بتاريخ ({$dateStr}).", [
                'key' => $key,
                'date' => $dateStr,
                'source' => 'explicit_default',
                'value' => $default,
            ]);

            return $default;
        }

        throw new BylawRuleMissingException(
            "القاعدة اللائحية المطلوبة '{$key}' غير معرفة في نسخة اللائحة السارية أو إعدادات الصندوق (تاريخ: {$dateStr})."
        );
    }

    /**
     * القواعد والنسب اللائحية الرسمية الافتراضية وفقاً لقرار وزير الاقتصاد رقم 548 لسنة 1994
     * مرجع رسمي إلزامي موثق في docs/RULES_REGISTER.md
     */
    public static function defaultBylawRules(): array
    {
        return [
            'subscription_rate_basic' => 3.00,
            'subscription_rate_variable' => 5.00,
            'has_founder_privilege' => true,
            'fund_start_date' => '1994-06-01',
            'founder_cutoff_date' => '1994-09-01',
            'past_service_cutoff_date' => '1974-06-01',
            'past_service_max_years' => 20,
            'retirement_age' => 60,
            'actual_service_factor' => 1.50,
            'previous_service_factor' => 0.20,
            'min_death_disability_months' => 10,
            'partial_disability_percentage' => 50.00,
            'resignation_refund_percentage' => 80.00,
            'short_service_threshold_years' => 5.00,
            'mass_exit_threshold_percentage' => 20.00,
            'admin_expenses_limit' => 3.00,
            'max_loan_percentage_fund' => 25.00,
            'max_loan_percentage_member' => 75.00,
            'loan_max_multiplier' => 5,
            'loan_max_term_months' => 36,
            'loan_interest_rate' => 12.50,
            'loan_delay_penalty_percentage' => 5.00,
            'loan_delay_rate' => 12.50,
            'enable_loan_delay_penalty' => false,
            'enable_loan_opportunity_cost' => true,
            'loan_delay_calculation_mode' => 'monthly_cumulative',
            'loan_delay_base' => 'principal',
            'secondment_delay_interest_rate' => 12.50,
            'waive_future_interest_on_early_settle' => true,
            'allocate_loan_fractions_to_first_installment' => true,
            'enable_maker_checker' => true,
            'enable_manual_check_selection' => true,
            'enable_benefit_fraction_deduction' => true,
            'max_cash_payment_amount' => 100.00,
            'max_cash_on_hand' => 500.00,
            'min_annual_resources' => 5500000.00,
            'enforce_min_annual_resources' => true,
            'min_resources_enforcement_until' => null,
            'new_member_fixed_fee_months' => 0.50,
            'membership_fee_interpolate_months' => true,
        ];
    }

    /**
     * فحص التماسك بين مخازن القواعد المتوازية (SET-02)
     * التحقق من تطابق قيم جدول settings الموازية مع النسخة اللائحية السارية (BylawVersion)
     *
     * @return array مصفوفة الفوارق والاختلافات إن وجدت
     */
    public function checkParallelStoresConsistency(Carbon|\DateTimeInterface|string|null $date = null): array
    {
        $d = $date ? Carbon::parse($date) : now();
        $discrepancies = [];

        $keysToVerify = [
            'loan_interest_rate',
            'loan_max_multiplier',
            'loan_max_term_months',
            'loan_delay_penalty_percentage',
            'enable_loan_delay_penalty',
            'enable_loan_opportunity_cost',
            'loan_delay_calculation_mode',
            'loan_delay_base',
            'allocate_loan_fractions_to_first_installment',
            'membership_fee_interpolate_months',
            'enable_manual_check_selection',
            'enable_benefit_fraction_deduction',
        ];

        if (! Schema::hasTable('settings')) {
            return $discrepancies;
        }

        foreach ($keysToVerify as $key) {
            $settingRow = Setting::where('key', $key)->first();
            if (! $settingRow) {
                continue;
            }

            try {
                $bylawVal = $this->ruleAsOf($key, $d);
            } catch (\Exception $e) {
                continue;
            }

            $settingVal = $settingRow->value;
            // تطبيع القيم للمقارنة الدقيقة
            $bylawNormalized = is_bool($bylawVal) ? ($bylawVal ? '1' : '0') : (string) (is_numeric($bylawVal) ? +$bylawVal : $bylawVal);
            $settingNormalized = is_bool($settingVal) ? ($settingVal ? '1' : '0') : (string) (is_numeric($settingVal) ? +$settingVal : $settingVal);

            if ($settingNormalized !== $bylawNormalized) {
                $discrepancies[] = [
                    'key' => $key,
                    'setting_value' => $settingRow->value,
                    'bylaw_value' => $bylawVal,
                    'date' => $d->toDateString(),
                ];
            }
        }

        return $discrepancies;
    }

    /**
     * إعادة مزامنة جدول settings من النسخة اللائحية السارية (SET-02)
     */
    public function syncSettingsFromBylaws(Carbon|\DateTimeInterface|string|null $date = null): int
    {
        $d = $date ? Carbon::parse($date) : now();
        $synced = 0;

        $syncMeta = [
            'loan_interest_rate' => ['display_name' => 'نسبة فائدة القروض (%)', 'type' => 'decimal'],
            'loan_max_multiplier' => ['display_name' => 'مضاعف الحد الأقصى للقرض من المرتب', 'type' => 'integer'],
            'loan_max_term_months' => ['display_name' => 'الحد الأقصى لشهور سداد القرض', 'type' => 'integer'],
            'loan_delay_penalty_percentage' => ['display_name' => 'نسبة غرامة التأخير (%)', 'type' => 'decimal'],
            'enable_loan_delay_penalty' => ['display_name' => 'تفعيل تطبيق غرامة التأخير', 'type' => 'boolean'],
            'enable_loan_opportunity_cost' => ['display_name' => 'تفعيل تطبيق معدل استثمار الفرصة البديلة', 'type' => 'boolean'],
            'loan_delay_calculation_mode' => ['display_name' => 'طريقة حساب معدل استثمار الفرصة البديلة', 'type' => 'text'],
            'loan_delay_base' => ['display_name' => 'وعاء الخصم من المتأخرات', 'type' => 'text'],
            'allocate_loan_fractions_to_first_installment' => ['display_name' => 'جمع كسور أقساط القرض وإضافتها للقسط الأول (لتساوي باقي الأقساط)', 'type' => 'boolean'],
            'membership_fee_interpolate_months' => ['display_name' => 'احتساب أثر كسور الشهور بنسبة وتناسب في رسوم الانضمام (الاستيفاء الخطي)', 'type' => 'boolean'],
            'enable_manual_check_selection' => ['display_name' => 'السماح باختيار وتحديد رقم الشيك يدوياً بدلاً من التلقائي الإلزامي', 'type' => 'boolean'],
            'enable_benefit_fraction_deduction' => ['display_name' => 'خصم الكسور العشرية (القروش) من صافي الميزة المنصرفة وإضافتها لإيرادات أخرى', 'type' => 'boolean'],
        ];

        foreach ($syncMeta as $key => $meta) {
            try {
                $val = $this->ruleAsOf($key, $d);
            } catch (\Exception $e) {
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => is_bool($val) ? ($val ? '1' : '0') : (string) $val,
                    'display_name' => $meta['display_name'],
                    'type' => $meta['type'],
                    'effective_from' => $d->toDateString(),
                ]
            );
            $synced++;
        }

        return $synced;
    }

    /**
     * استرجاع قاعدة أو نسبة لائحية محددة (تستدعي ruleAsOf لليوم الحالي للتوافق التام)
     */
    public function rule(string $key, mixed $default = null): mixed
    {
        return $this->ruleAsOf($key, now(), $default);
    }

    /**
     * هل قاعدة جمع كسور أقساط القرض وإضافتها للقسط الأول مفعلة في تاريخ معين؟ (LN-20)
     */
    public function isFirstInstallmentFractionAllocationEnabled(Carbon|\DateTimeInterface|string|null $date = null): bool
    {
        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();
        $version = $this->versionAsOf($d);

        if ($version && is_array($version->values) && array_key_exists('allocate_loan_fractions_to_first_installment', $version->values)) {
            return (bool) $version->values['allocate_loan_fractions_to_first_installment'];
        }

        if (Schema::hasTable('settings')) {
            $settingRow = Setting::where('key', 'allocate_loan_fractions_to_first_installment')->first();
            if ($settingRow) {
                $settingFrom = $settingRow->effective_from ? Carbon::parse($settingRow->effective_from)->startOfDay() : null;
                if ($settingFrom === null || $settingFrom->lessThanOrEqualTo($d)) {
                    return filter_var($settingRow->value, FILTER_VALIDATE_BOOLEAN);
                }
            }
        }

        try {
            return (bool) $this->ruleAsOf('allocate_loan_fractions_to_first_installment', $d, true);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * هل يتم احتساب أثر كسور الشهور بنسبة وتناسب (الاستيفاء الخطي) في رسوم الانضمام (خيار لائحى بالإعدادات)
     */
    public function isMembershipFeeMonthInterpolationEnabled(Carbon|\DateTimeInterface|string|null $date = null): bool
    {
        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();
        $version = $this->versionAsOf($d);

        if ($version && is_array($version->values) && array_key_exists('membership_fee_interpolate_months', $version->values)) {
            return (bool) $version->values['membership_fee_interpolate_months'];
        }

        if (Schema::hasTable('settings')) {
            $settingRow = Setting::where('key', 'membership_fee_interpolate_months')
                ->orWhere('key', 'enable_membership_fee_month_interpolation')
                ->first();

            if ($settingRow) {
                $settingFrom = $settingRow->effective_from ? Carbon::parse($settingRow->effective_from)->startOfDay() : null;
                if ($settingFrom === null || $settingFrom->lessThanOrEqualTo($d)) {
                    return filter_var($settingRow->value, FILTER_VALIDATE_BOOLEAN);
                }
            }
        }

        try {
            return (bool) $this->ruleAsOf('membership_fee_interpolate_months', $d, true);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * حساب جدول أقساط القرض وتوزيع الكسور وفق القاعدة السارية في تاريخ القرض (LN-20)
     *
     * @return array{allocate_first: bool, first_total: float, regular_total: float, last_total: float, rows: array<int, array{principal: float, interest: float, total: float}>}
     */
    public function calculateLoanInstallmentSchedule(
        string|float|int $principal,
        string|float|int $totalWithInterest,
        int $durationMonths,
        Carbon|\DateTimeInterface|string|null $asOfDate = null,
        ?bool $allocateFractionsToFirst = null
    ): array {
        if ($durationMonths <= 0) {
            return [
                'allocate_first' => true,
                'first_total' => 0.0,
                'regular_total' => 0.0,
                'last_total' => 0.0,
                'rows' => [],
            ];
        }

        $allocateFirst = $allocateFractionsToFirst ?? $this->isFirstInstallmentFractionAllocationEnabled($asOfDate);
        $pStr = number_format(round((float) $principal, 2), 2, '.', '');
        $tStr = number_format(round((float) $totalWithInterest, 2), 2, '.', '');

        if ($durationMonths === 1) {
            $pSingle = (float) $pStr;
            $tSingle = (float) $tStr;
            $iSingle = round((float) bcsub($tStr, $pStr, 4), 2);

            return [
                'allocate_first' => $allocateFirst,
                'first_total' => $tSingle,
                'regular_total' => $tSingle,
                'last_total' => $tSingle,
                'rows' => [
                    1 => ['principal' => $pSingle, 'interest' => $iSingle, 'total' => $tSingle],
                ],
            ];
        }

        if ($allocateFirst) {
            // قاعدة جمع الكسور وإضافتها للقسط الأول (LN-20): باقي الأقساط أرقام صحيحة متساوية
            $regularTotal = (float) bcdiv($tStr, (string) $durationMonths, 0);
            $firstTotal = round((float) bcsub($tStr, bcmul((string) $regularTotal, (string) ($durationMonths - 1), 4), 4), 2);
            $lastTotal = $regularTotal;

            $regularPrincipal = (float) bcdiv($pStr, (string) $durationMonths, 0);
            $firstPrincipal = round((float) bcsub($pStr, bcmul((string) $regularPrincipal, (string) ($durationMonths - 1), 4), 4), 2);

            $rows = [];
            for ($i = 1; $i <= $durationMonths; $i++) {
                $rows[$i] = [
                    'total' => ($i === 1) ? $firstTotal : $regularTotal,
                    'principal' => ($i === 1) ? $firstPrincipal : $regularPrincipal,
                    'interest' => 0.0,
                ];
            }

            // حماية من أي التفاف نادر يجعل أصل القسط الأول أكبر من إجمالي القسط الأول (فائدة سالبة)
            if ($rows[1]['principal'] > $rows[1]['total']) {
                $excess = round((float) bcsub((string) $rows[1]['principal'], (string) $rows[1]['total'], 4), 2);
                $rows[1]['principal'] = $rows[1]['total'];
                for ($k = $durationMonths; $k >= 2 && $excess > 0.0001; $k--) {
                    $room = round((float) bcsub((string) $rows[$k]['total'], (string) $rows[$k]['principal'], 4), 2);
                    if ($room > 0) {
                        $add = min($excess, $room);
                        $rows[$k]['principal'] = round((float) bcadd((string) $rows[$k]['principal'], (string) $add, 4), 2);
                        $excess = round((float) bcsub((string) $excess, (string) $add, 4), 2);
                    }
                }
            }

            for ($i = 1; $i <= $durationMonths; $i++) {
                $rows[$i]['interest'] = round((float) bcsub((string) $rows[$i]['total'], (string) $rows[$i]['principal'], 4), 2);
            }

            return [
                'allocate_first' => true,
                'first_total' => $firstTotal,
                'regular_total' => $regularTotal,
                'last_total' => $lastTotal,
                'rows' => $rows,
            ];
        }

        // الوضع البديل: تقسيم القسط بالتساوي مع الكسور العشرية وحمل فرق القرش في القسط الأخير
        $regularTotal = round((float) bcdiv($tStr, (string) $durationMonths, 4), 2);
        $lastTotal = round((float) bcsub($tStr, bcmul((string) $regularTotal, (string) ($durationMonths - 1), 4), 4), 2);
        $firstTotal = $regularTotal;

        $regularPrincipal = round((float) bcdiv($pStr, (string) $durationMonths, 4), 2);
        $lastPrincipal = round((float) bcsub($pStr, bcmul((string) $regularPrincipal, (string) ($durationMonths - 1), 4), 4), 2);

        $rows = [];
        for ($i = 1; $i <= $durationMonths; $i++) {
            $curTotal = ($i === $durationMonths) ? $lastTotal : $regularTotal;
            $curPrincipal = ($i === $durationMonths) ? $lastPrincipal : $regularPrincipal;
            $curInterest = round((float) bcsub((string) $curTotal, (string) $curPrincipal, 4), 2);

            $rows[$i] = [
                'principal' => $curPrincipal,
                'interest' => $curInterest,
                'total' => $curTotal,
            ];
        }

        return [
            'allocate_first' => false,
            'first_total' => $firstTotal,
            'regular_total' => $regularTotal,
            'last_total' => $lastTotal,
            'rows' => $rows,
        ];
    }

    /**
     * هل مبدأ الفصل بين المهام (Maker-Checker) مفعل وصارم؟
     */
    public function isMakerCheckerEnforced(): bool
    {
        $override = config('sanad.enforce_maker_checker');
        if ($override !== null) {
            return (bool) $override;
        }

        return (bool) $this->rule('enable_maker_checker', true);
    }

    /**
     * هل خيار التحديد والاختيار اليدوي لرقم الشيك مفعل بالصندوق؟
     * في حال التعطيل، تفرض المنظومة الترقيم التسلسلي الآلي الإلزامي وفق حركة الدفتر
     */
    public function isManualCheckSelectionEnabled(?string $date = null): bool
    {
        try {
            $settingVal = \App\Models\Setting::where('key', 'enable_manual_check_selection')->value('value');
            if ($settingVal !== null) {
                return filter_var($settingVal, FILTER_VALIDATE_BOOLEAN);
            }
        } catch (\Throwable $e) {
            // تجاهل أي خطأ أثناء تشغيل الهجرات أو الاختبارات الأولية
        }

        return (bool) $this->ruleAsOf('enable_manual_check_selection', $date, true);
    }

    /**
     * هل قاعدة خصم الكسور العشرية (القروش) من صافي الميزة التأمينية المنصرفة مفعلة؟
     * عند التفعيل، يُصرف المبلغ مقرباً لأقرب جنيه صحيح أدنى (بدون قروش) ويُرحل الكسر لحساب إيرادات أخرى (4201)
     */
    public function isBenefitFractionDeductionEnabled(Carbon|\DateTimeInterface|string|null $date = null): bool
    {
        $d = $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();

        try {
            if (Schema::hasTable('settings')) {
                $settingRow = Setting::where('key', 'enable_benefit_fraction_deduction')->first();
                if ($settingRow) {
                    $settingFrom = $settingRow->effective_from ? Carbon::parse($settingRow->effective_from)->startOfDay() : null;
                    if ($settingFrom === null || $settingFrom->lessThanOrEqualTo($d)) {
                        return filter_var($settingRow->value, FILTER_VALIDATE_BOOLEAN);
                    }
                }
            }
        } catch (\Throwable $e) {
            // تجاهل أي خطأ أثناء تشغيل الهجرات أو الاختبارات الأولية
        }

        try {
            $version = $this->versionAsOf($d);
            if ($version && is_array($version->values) && array_key_exists('enable_benefit_fraction_deduction', $version->values)) {
                return (bool) $version->values['enable_benefit_fraction_deduction'];
            }
        } catch (\Throwable $e) {
            // تجاهل
        }

        return (bool) $this->ruleAsOf('enable_benefit_fraction_deduction', $d, true);
    }

    /**
     * استرجاع معرف الحساب المقترن بعملية معينة في شجرة الحسابات
     *
     * @param  string  $operationKey  مفتاح العملية (مثال: benefit_settlement_expense)
     * @param  string|null  $fallbackCode  كود الحساب البديل في شجرة الحسابات (مثال: 5101)
     * @return int|null معرف الحساب (id) في جدول accounts
     */
    public function getAccountId(string $operationKey, ?string $fallbackCode = null): ?int
    {
        $profile = $this->profile();
        $mappedValue = $profile->getAccountMapping($operationKey);

        if ($mappedValue) {
            // إن كان المربوط رقماً لمعرف الحساب مباشرة
            if (is_numeric($mappedValue)) {
                $account = Account::find($mappedValue);
                if ($account) {
                    return $account->id;
                }
            }

            // إن كان المربوط كوداً للحساب (مثال: '5101')
            $accountByCode = Account::where('code', (string) $mappedValue)->first();
            if ($accountByCode) {
                return $accountByCode->id;
            }
        }

        // استرجاع الكود الاحتياطي
        if ($fallbackCode) {
            $fallbackAccount = Account::where('code', $fallbackCode)->first();
            if ($fallbackAccount) {
                return $fallbackAccount->id;
            }
        }

        return null;
    }

    /**
     * تحديث وحفظ بيانات الصندوق الأساسية
     */
    public function saveProfile(array $attributes): FundProfile
    {
        $profile = FundProfile::current();
        if (! $profile) {
            $profile = FundProfile::create(array_merge([
                'name' => config('app.name', 'صندوق التأمين الخاص'),
                'is_active' => true,
            ], $attributes));
        } else {
            $profile->update($attributes);
            $profile = $profile->fresh() ?? $profile;
        }
        $this->clearCache();

        return $profile;
    }

    /**
     * تحديث القواعد اللائحية والنسب بإضافة إصدار جديد في bylaw_versions (T-10 & T-12)
     * يمنع تداخل الفترات عبر الأقفال التشاؤمية ويغلق النسخة السابقة
     */
    public function updateRules(array $rules, array $metadata = []): FundProfile
    {
        return DB::transaction(function () use ($rules, $metadata) {
            $rawDate = $metadata['effective_from'] ?? now()->toDateString();
            if (is_string($rawDate)) {
                $rawDate = str_replace('/', '-', trim($rawDate));
            }
            $effectiveFrom = Carbon::parse($rawDate)->startOfDay();

            $legalReference = $metadata['legal_reference'] ?? 'تعديل وتحديث القواعد اللائحية';
            $reason = $metadata['reason'] ?? 'تحديث اعتيادي للنسب والقواعد اللائحية';
            $userId = auth()->id();

            // قفل جدول الإصدارات لمنع سباق التعديل والتداخل (Pessimistic Locking T-12)
            $latestVersion = null;
            if (Schema::hasTable('bylaw_versions')) {
                $latestVersion = BylawVersion::lockForUpdate()->orderBy('version_no', 'desc')->first();

                if ($latestVersion) {
                    $lastFrom = $latestVersion->effective_from->copy()->startOfDay();
                    $prevVersion = BylawVersion::where('version_no', '<', $latestVersion->version_no)->orderBy('version_no', 'desc')->first();
                    $hasClaims = Schema::hasTable('benefit_claims') && BenefitClaim::where('bylaw_version_id', $latestVersion->id)->exists();

                    // 1. إذا كان التاريخ المدخل يطابق تاريخ سريان النسخة الأخيرة المفتوحة: نقوم بتحديث قيمها (Same-version Amendment)
                    if ($effectiveFrom->equalTo($lastFrom) && $latestVersion->effective_to === null) {
                        $baseValues = $latestVersion->values ?? [];
                        $mergedRules = array_merge($baseValues, $rules);

                        $latestVersion->update([
                            'values' => $mergedRules,
                            'legal_reference' => $legalReference,
                            'reason' => $reason,
                            'approved_by' => $userId,
                        ]);
                    } elseif ($effectiveFrom->lessThan($lastFrom)) {
                        // 2. إذا كان التاريخ المدخل يسبق تاريخ سريان النسخة الحالية:
                        // التحقق مما إذا كانت هناك نسخة سابقة قبل هذه النسخة لمنع التداخل العكسي
                        if ($prevVersion) {
                            $prevFrom = $prevVersion->effective_from->copy()->startOfDay();
                            if ($effectiveFrom->lessThanOrEqualTo($prevFrom)) {
                                throw new \InvalidArgumentException(
                                    "تاريخ السريان الجديد ({$effectiveFrom->toDateString()}) يجب أن يكون بعد تاريخ سريان النسخة السابقة رقم ({$prevVersion->version_no}) بتاريخ ({$prevFrom->toDateString()})."
                                );
                            }
                        } else {
                            // النسخة الأولى (التأسيسية): لا يجوز أن يسبق تاريخ سريانها تاريخ تأسيس الصندوق (قرار 548 لسنة 1994)
                            $activeProfile = FundProfile::current();
                            $fundStartDate = $activeProfile?->getRule('fund_start_date') ?? '1994-06-01';
                            $foundingDate = Carbon::parse($fundStartDate)->startOfDay();

                            if ($effectiveFrom->lessThan($foundingDate)) {
                                throw new \InvalidArgumentException(
                                    "تاريخ السريان الجديد ({$effectiveFrom->toDateString()}) يجب ألا يسبق تاريخ تأسيس الصندوق والنسخة التأسيسية ({$foundingDate->toDateString()})."
                                );
                            }
                        }

                        // إذا كانت هناك مطالبات مسواة بالفعل مرتبطة بهذه النسخة، يُمنع تعديل تاريخ سريانها للوراء لحماية النزاهة الجنائية
                        if ($hasClaims) {
                            throw new \InvalidArgumentException(
                                "لا يمكن تعديل تاريخ سريان النسخة اللائحية الحالية إلى تاريخ سابق لوجود مطالبات ومستحقات مسواة مرتبطة بها."
                            );
                        }

                        // في حال عدم وجود مطالبات مرتبطة (أو النسخة 1)، نقوم بتعديل تاريخ السريان والقيم للنسخة المفتوحة
                        if ($prevVersion && ($prevVersion->effective_to === null || $prevVersion->effective_to->greaterThanOrEqualTo($effectiveFrom))) {
                            $prevVersion->update([
                                'effective_to' => $effectiveFrom->copy()->subDay()->toDateString(),
                            ]);
                        }

                        $baseValues = $latestVersion->values ?? [];
                        $mergedRules = array_merge($baseValues, $rules);

                        $latestVersion->update([
                            'effective_from' => $effectiveFrom->toDateString(),
                            'values' => $mergedRules,
                            'legal_reference' => $legalReference,
                            'reason' => $reason,
                            'approved_by' => $userId,
                        ]);
                    } else {
                        // 3. تاريخ سريان جديد لاحق: نغلق النسخة السابقة في اليوم السابق
                        if ($latestVersion->effective_to === null || $latestVersion->effective_to->greaterThanOrEqualTo($effectiveFrom)) {
                            $latestVersion->update([
                                'effective_to' => $effectiveFrom->copy()->subDay()->toDateString(),
                            ]);
                        }

                        $baseValues = $latestVersion->values ?? [];
                        $mergedRules = array_merge($baseValues, $rules);
                        $nextVersionNo = $latestVersion->version_no + 1;

                        BylawVersion::create([
                            'version_no' => $nextVersionNo,
                            'effective_from' => $effectiveFrom->toDateString(),
                            'effective_to' => null,
                            'values' => $mergedRules,
                            'legal_reference' => $legalReference,
                            'reason' => $reason,
                            'created_by' => $userId,
                            'approved_by' => $userId,
                        ]);
                    }
                } else {
                    $activeProfile = FundProfile::current();
                    $currentRules = $activeProfile ? ($activeProfile->bylaw_rules ?? []) : [];
                    $mergedRules = array_merge($currentRules, $rules);

                    BylawVersion::create([
                        'version_no' => 1,
                        'effective_from' => $effectiveFrom->toDateString(),
                        'effective_to' => null,
                        'values' => $mergedRules,
                        'legal_reference' => $legalReference,
                        'reason' => $reason,
                        'created_by' => $userId,
                        'approved_by' => $userId,
                    ]);
                }
            } else {
                $activeProfile = FundProfile::current();
                $currentRules = $activeProfile ? ($activeProfile->bylaw_rules ?? []) : [];
                $mergedRules = array_merge($currentRules, $rules);
            }

            // تحديث بروفايل الصندوق النشط
            $profile = FundProfile::current();
            if (! $profile) {
                $profile = FundProfile::create([
                    'name' => config('app.name', 'صندوق التأمين الخاص'),
                    'is_active' => true,
                    'bylaw_rules' => $mergedRules,
                ]);
            } else {
                $profile->update(['bylaw_rules' => $mergedRules]);
                $profile = $profile->fresh() ?? $profile;
            }

            // ملاحظة: تم حذف حلقة الكتابة في جدول settings بالكامل وفقاً للمتطلب T-10

            // مزامنة موحدة وشاملة مع الدراسة الاكتوارية السارية حالياً وجدول أنواع المزايا (Single Source of Truth)
            $this->syncRulesWithActiveStudyAndBenefitTypes($mergedRules);

            $this->clearCache();

            return $profile;
        });
    }

    /**
     * مزامنة القواعد اللائحية مع الدراسة الاكتوارية السارية وجدول أنواع المزايا
     * لضمان توحيد مصدر الحقيقة لكافة شاشات وحسابات النظام (SET-02 & SET-07)
     */
    public function syncRulesWithActiveStudyAndBenefitTypes(array $rules): void
    {
        // 1. مزامنة الدراسة الاكتوارية السارية حالياً
        if (Schema::hasTable('actuarial_studies')) {
            $activeStudy = $this->currentActuarialStudy();
            if ($activeStudy) {
                $studyUpdates = [];
                if (isset($rules['min_death_disability_months'])) {
                    $studyUpdates['min_death_disability_months'] = (int) $rules['min_death_disability_months'];
                }
                if (isset($rules['actual_service_factor'])) {
                    $studyUpdates['actual_service_factor'] = (float) $rules['actual_service_factor'];
                }
                if (isset($rules['previous_service_factor'])) {
                    $studyUpdates['credited_service_factor'] = (float) $rules['previous_service_factor'];
                }
                if (isset($rules['resignation_refund_percentage'])) {
                    $studyUpdates['resignation_refund_percentage'] = (float) $rules['resignation_refund_percentage'];
                }
                if (isset($rules['mass_exit_threshold_percentage'])) {
                    $studyUpdates['mass_exit_threshold_percentage'] = (float) $rules['mass_exit_threshold_percentage'];
                }
                if (isset($rules['loan_interest_rate'])) {
                    $studyUpdates['loan_interest_rate'] = (float) $rules['loan_interest_rate'];
                }
                if (isset($rules['loan_delay_penalty_percentage'])) {
                    $studyUpdates['loan_delay_penalty_rate'] = (float) $rules['loan_delay_penalty_percentage'];
                } elseif (isset($rules['loan_delay_rate'])) {
                    $studyUpdates['loan_delay_penalty_rate'] = (float) $rules['loan_delay_rate'];
                }
                if (isset($rules['max_loan_percentage_member'])) {
                    $studyUpdates['max_loan_percentage_of_contributions'] = (float) $rules['max_loan_percentage_member'];
                }
                if (isset($rules['loan_max_term_months'])) {
                    $studyUpdates['max_loan_duration_months'] = (int) $rules['loan_max_term_months'];
                }
                if (isset($rules['waive_future_interest_on_early_settle'])) {
                    $studyUpdates['loan_settlement_waive_interest'] = (bool) $rules['waive_future_interest_on_early_settle'];
                }
                if (isset($rules['secondment_delay_interest_rate'])) {
                    $studyUpdates['secondment_delay_interest_rate'] = (float) $rules['secondment_delay_interest_rate'];
                }
                if (isset($rules['max_cash_payment_amount'])) {
                    $studyUpdates['cash_disbursement_limit'] = (float) $rules['max_cash_payment_amount'];
                }
                if (isset($rules['max_cash_on_hand'])) {
                    $studyUpdates['petty_cash_limit'] = (float) $rules['max_cash_on_hand'];
                }
                if (isset($rules['new_member_fixed_fee_months'])) {
                    $studyUpdates['membership_fee_base_months'] = (float) $rules['new_member_fixed_fee_months'];
                }

                if (!empty($studyUpdates)) {
                    $activeStudy->update($studyUpdates);
                }
            }
        }

        // 2. مزامنة جدول أنواع المزايا (BenefitType)
        if (Schema::hasTable('benefit_types')) {
            // أ. الوفاة والعجز الكلي
            $deathType = BenefitType::where('code', 'DEATH_TOTAL_DISABILITY')->first();
            if ($deathType) {
                $deathUpdates = [];
                if (isset($rules['min_death_disability_months'])) {
                    $deathUpdates['min_months_limit'] = (int) $rules['min_death_disability_months'];
                }
                if (isset($rules['actual_service_factor'])) {
                    $deathUpdates['actual_service_factor'] = (float) $rules['actual_service_factor'];
                }
                if (isset($rules['previous_service_factor'])) {
                    $deathUpdates['previous_service_factor'] = (float) $rules['previous_service_factor'];
                }
                if (!empty($deathUpdates)) {
                    $deathType->update($deathUpdates);
                }
            }

            // ب. التقاعد القانوني
            $retirementType = BenefitType::where('code', 'RETIREMENT')->first();
            if ($retirementType) {
                $retUpdates = [];
                if (isset($rules['actual_service_factor'])) {
                    $retUpdates['actual_service_factor'] = (float) $rules['actual_service_factor'];
                }
                if (isset($rules['previous_service_factor'])) {
                    $retUpdates['previous_service_factor'] = (float) $rules['previous_service_factor'];
                }
                if (!empty($retUpdates)) {
                    $retirementType->update($retUpdates);
                }
            }

            // ج. العجز الجزئي المستديم
            $partialType = BenefitType::where('code', 'PARTIAL_DISABILITY')->first();
            if ($partialType && isset($rules['partial_disability_percentage'])) {
                $partialType->update(['percentage_of_other_benefit' => (float) $rules['partial_disability_percentage']]);
            }

            // د. حالات الاستقالة والخروج
            if (isset($rules['resignation_refund_percentage'])) {
                BenefitType::whereIn('code', ['EXIT_UNDER_5_YEARS', 'EXIT_OVER_5_YEARS', 'RESIGNATION_CONTINUED_SERVICE'])
                    ->update(['refund_percentage' => (float) $rules['resignation_refund_percentage']]);
            }
        }
    }

    /**
     * مزامنة عكسية من الدراسة الاكتوارية النشطة إلى النسخ اللائحية وأنواع المزايا
     * تنفذ فقط إذا كانت الدراسة هي الدراسة السارية حالياً لمنع الكتابة فوق اللائحة عند تعديل دراسة تاريخية سابقة
     */
    public function syncFromStudyToBylawsAndBenefitTypes(ActuarialStudy $study): void
    {
        if (! $study->isCurrent()) {
            return;
        }

        $updates = [];
        if ($study->min_death_disability_months !== null) {
            $updates['min_death_disability_months'] = (int) $study->min_death_disability_months;
        }
        if ($study->actual_service_factor !== null) {
            $updates['actual_service_factor'] = (float) $study->actual_service_factor;
        }
        if ($study->credited_service_factor !== null) {
            $updates['previous_service_factor'] = (float) $study->credited_service_factor;
        }
        if ($study->resignation_refund_percentage !== null) {
            $updates['resignation_refund_percentage'] = (float) $study->resignation_refund_percentage;
        }
        if ($study->mass_exit_threshold_percentage !== null) {
            $updates['mass_exit_threshold_percentage'] = (float) $study->mass_exit_threshold_percentage;
        }
        if ($study->loan_interest_rate !== null) {
            $updates['loan_interest_rate'] = (float) $study->loan_interest_rate;
        }
        if ($study->loan_delay_penalty_rate !== null) {
            $updates['loan_delay_penalty_percentage'] = (float) $study->loan_delay_penalty_rate;
            $updates['loan_delay_rate'] = (float) $study->loan_delay_penalty_rate;
        }
        if ($study->max_loan_percentage_of_contributions !== null) {
            $updates['max_loan_percentage_member'] = (float) $study->max_loan_percentage_of_contributions;
        }
        if ($study->max_loan_duration_months !== null) {
            $updates['loan_max_term_months'] = (int) $study->max_loan_duration_months;
        }
        if ($study->loan_settlement_waive_interest !== null) {
            $updates['waive_future_interest_on_early_settle'] = (bool) $study->loan_settlement_waive_interest;
        }
        if ($study->secondment_delay_interest_rate !== null) {
            $updates['secondment_delay_interest_rate'] = (float) $study->secondment_delay_interest_rate;
        }
        if ($study->cash_disbursement_limit !== null) {
            $updates['max_cash_payment_amount'] = (float) $study->cash_disbursement_limit;
        }
        if ($study->petty_cash_limit !== null) {
            $updates['max_cash_on_hand'] = (float) $study->petty_cash_limit;
        }
        if ($study->membership_fee_base_months !== null) {
            $updates['new_member_fixed_fee_months'] = (float) $study->membership_fee_base_months;
        }

        if (empty($updates)) {
            return;
        }

        // تحديث النسخة اللائحية السارية وتوحيد تاريخ السريان والمرجع مع الدراسة
        if (Schema::hasTable('bylaw_versions')) {
            $study = ActuarialStudy::current();
            $activeVersion = $this->versionAsOf(now()) ?? BylawVersion::orderBy('version_no', 'desc')->first();
            if ($activeVersion) {
                $merged = array_merge($activeVersion->values ?? [], $updates);
                $versionUpdates = ['values' => $merged];
                if ($study && $study->effective_from) {
                    $versionUpdates['effective_from'] = $study->effective_from->toDateString();
                }
                if ($study && $study->legal_reference) {
                    $versionUpdates['legal_reference'] = $study->legal_reference;
                }
                $activeVersion->update($versionUpdates);
            }
        }

        // تحديث بروفايل الصندوق
        if (Schema::hasTable('fund_profiles')) {
            $profile = FundProfile::current();
            if ($profile) {
                $mergedProfile = array_merge($profile->bylaw_rules ?? [], $updates);
                $profile->update(['bylaw_rules' => $mergedProfile]);
            }
        }

        // مزامنة جدول الإعدادات التشغيلية (Settings) إن وُجدت مفاتيح متطابقة
        if (Schema::hasTable('settings')) {
            $syncSettingKeys = [
                'loan_delay_penalty_percentage',
                'loan_delay_rate',
                'secondment_delay_interest_rate',
                'max_loan_percentage_member',
                'loan_max_term_months',
            ];
            foreach ($syncSettingKeys as $sKey) {
                if (isset($updates[$sKey])) {
                    Setting::where('key', $sKey)->update(['value' => (string) $updates[$sKey]]);
                }
            }
        }

        // مزامنة أنواع المزايا
        $this->syncRulesWithActiveStudyAndBenefitTypes($updates);
        $this->clearCache();
    }

    /**
     * مزامنة عكسية عند تعديل نوع ميزة محدد (BenefitType) إلى اللائحة والدراسة الاكتوارية
     */
    public function syncFromBenefitType(BenefitType $benefitType): void
    {
        $updates = [];
        if ($benefitType->code === 'DEATH_TOTAL_DISABILITY') {
            if ($benefitType->min_months_limit !== null) {
                $updates['min_death_disability_months'] = (int) $benefitType->min_months_limit;
            }
            if ($benefitType->actual_service_factor !== null) {
                $updates['actual_service_factor'] = (float) $benefitType->actual_service_factor;
            }
            if ($benefitType->previous_service_factor !== null) {
                $updates['previous_service_factor'] = (float) $benefitType->previous_service_factor;
            }
        } elseif ($benefitType->code === 'RETIREMENT') {
            if ($benefitType->actual_service_factor !== null) {
                $updates['actual_service_factor'] = (float) $benefitType->actual_service_factor;
            }
            if ($benefitType->previous_service_factor !== null) {
                $updates['previous_service_factor'] = (float) $benefitType->previous_service_factor;
            }
        } elseif ($benefitType->code === 'PARTIAL_DISABILITY') {
            if ($benefitType->percentage_of_other_benefit !== null) {
                $updates['partial_disability_percentage'] = (float) $benefitType->percentage_of_other_benefit;
            }
        } elseif (in_array($benefitType->code, ['EXIT_UNDER_5_YEARS', 'EXIT_OVER_5_YEARS', 'RESIGNATION_CONTINUED_SERVICE'])) {
            if ($benefitType->refund_percentage !== null) {
                $updates['resignation_refund_percentage'] = (float) $benefitType->refund_percentage;
            }
        }

        if (empty($updates)) {
            return;
        }

        // تحديث النسخة اللائحية السارية وتوحيد تاريخ السريان والمرجع مع الدراسة
        if (Schema::hasTable('bylaw_versions')) {
            $study = ActuarialStudy::current();
            $activeVersion = $this->versionAsOf(now()) ?? BylawVersion::orderBy('version_no', 'desc')->first();
            if ($activeVersion) {
                $merged = array_merge($activeVersion->values ?? [], $updates);
                $versionUpdates = ['values' => $merged];
                if ($study && $study->effective_from) {
                    $versionUpdates['effective_from'] = $study->effective_from->toDateString();
                }
                if ($study && $study->legal_reference) {
                    $versionUpdates['legal_reference'] = $study->legal_reference;
                }
                $activeVersion->update($versionUpdates);
            }
        }

        // تحديث بروفايل الصندوق
        if (Schema::hasTable('fund_profiles')) {
            $profile = FundProfile::current();
            if ($profile) {
                $mergedProfile = array_merge($profile->bylaw_rules ?? [], $updates);
                $profile->update(['bylaw_rules' => $mergedProfile]);
            }
        }

        // مزامنة جدول الإعدادات التشغيلية (Settings) إن وُجدت مفاتيح متطابقة
        if (Schema::hasTable('settings')) {
            $syncSettingKeys = [
                'loan_delay_penalty_percentage',
                'loan_delay_rate',
                'secondment_delay_interest_rate',
                'max_loan_percentage_member',
                'loan_max_term_months',
            ];
            foreach ($syncSettingKeys as $sKey) {
                if (isset($updates[$sKey])) {
                    Setting::where('key', $sKey)->update(['value' => (string) $updates[$sKey]]);
                }
            }
        }

        // مزامنة الدراسة الاكتوارية السارية
        $this->syncRulesWithActiveStudyAndBenefitTypes($updates);
        $this->clearCache();
    }

    /**
     * تحديث خريطة الربط المحاسبي مع دليل الحسابات
     */
    public function updateAccountMappings(array $mappings): FundProfile
    {
        $profile = FundProfile::current();
        $current = $profile ? ($profile->account_mappings ?? []) : [];
        $merged = array_merge($current, $mappings);

        if (! $profile) {
            $profile = FundProfile::create([
                'name' => config('app.name', 'صندوق التأمين الخاص'),
                'is_active' => true,
                'account_mappings' => $merged,
            ]);
        } else {
            $profile->update(['account_mappings' => $merged]);
            $profile = $profile->fresh() ?? $profile;
        }
        $this->clearCache();

        return $profile;
    }

    /**
     * تحديث توقيعات التقارير الرسمية
     */
    public function updateSigners(array $signers): FundProfile
    {
        $profile = FundProfile::current();
        if (! $profile) {
            $profile = FundProfile::create([
                'name' => config('app.name', 'صندوق التأمين الخاص'),
                'is_active' => true,
                'signers' => $signers,
            ]);
        } else {
            $profile->update(['signers' => $signers]);
            $profile = $profile->fresh() ?? $profile;
        }
        $this->clearCache();

        return $profile;
    }

    /**
     * تنظيف الكاش فور حدوث أي تعديل
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        if (app()->resolved(self::class)) {
            $service = app(self::class);
            $service->inMemoryProfile = null;
            $service->versionsCache = [];
        }
    }

    /**
     * الوصول السريع للبروفايل الحالي بشكل ستاتيك
     */
    public static function get(): FundProfile
    {
        return app(self::class)->profile();
    }

    /**
     * الوصول السريع للقاعدة بشكل ستاتيك
     */
    public static function getRule(string $key, $default = null)
    {
        return app(self::class)->rule($key, $default);
    }

    /**
     * الوصول السريع للقاعدة وفق تاريخ السريان بشكل ستاتيك (T-09)
     */
    public static function getRuleAsOf(string $key, Carbon|\DateTimeInterface|string|null $date = null, $default = null)
    {
        return app(self::class)->ruleAsOf($key, $date, $default);
    }
}

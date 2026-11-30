<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ReportSignature extends Model
{
    public const DEPARTMENT_GENERAL = 'general';

    public const DEPARTMENT_BENEFITS = 'benefits';

    public const DEPARTMENT_LOANS = 'loans';

    public const DEPARTMENT_SUBSCRIPTIONS = 'subscriptions';

    public const DEPARTMENT_FINANCIAL_REPORTS = 'financial_reports';

    public const DEPARTMENT_VOUCHERS = 'vouchers';

    protected $fillable = [
        'department',
        'role',
        'title',
        'name',
        'sort_order',
    ];

    /**
     * قائمة الأقسام المعتمدة في النظام مع أسمائها وألوانها
     */
    public static function getDepartments(): array
    {
        return [
            self::DEPARTMENT_GENERAL => [
                'label' => 'عام (كافة التقارير والسندات الافتراضية)',
                'badge' => 'bg-secondary',
                'icon' => 'fas fa-globe',
            ],
            self::DEPARTMENT_BENEFITS => [
                'label' => 'المزايا التأمينية ومذكرات الصرف والتقاعد',
                'badge' => 'bg-danger',
                'icon' => 'fas fa-hand-holding-usd',
            ],
            self::DEPARTMENT_LOANS => [
                'label' => 'القروض والسلف ومذكرات الاعتماد والتحصيل',
                'badge' => 'bg-info text-dark',
                'icon' => 'fas fa-coins',
            ],
            self::DEPARTMENT_SUBSCRIPTIONS => [
                'label' => 'الاشتراكات الشهرية وتوريد المرتبات',
                'badge' => 'bg-success',
                'icon' => 'fas fa-users-cog',
            ],
            self::DEPARTMENT_FINANCIAL_REPORTS => [
                'label' => 'القوائم المالية والختامية والميزانية العمومية',
                'badge' => 'bg-primary',
                'icon' => 'fas fa-balance-scale',
            ],
            self::DEPARTMENT_VOUCHERS => [
                'label' => 'سندات القبض والصرف وحركات الخزينة والبنك',
                'badge' => 'bg-warning text-dark',
                'icon' => 'fas fa-receipt',
            ],
        ];
    }

    /**
     * جدول ربط عائلات التقارير بالأقسام المعتمدة للتوقيعات الرسمية (Report Department Mapping)
     */
    public static function getReportDepartmentMapping(): array
    {
        return [
            // القوائم والتقارير المالية والختامية
            'journal' => self::DEPARTMENT_FINANCIAL_REPORTS,
            'trial_balance' => self::DEPARTMENT_FINANCIAL_REPORTS,
            'general_ledger' => self::DEPARTMENT_FINANCIAL_REPORTS,
            'income_statement' => self::DEPARTMENT_FINANCIAL_REPORTS,
            'balance_sheet' => self::DEPARTMENT_FINANCIAL_REPORTS,
            'annual' => self::DEPARTMENT_FINANCIAL_REPORTS,
            'compliance' => self::DEPARTMENT_FINANCIAL_REPORTS,

            // الخزينة والبنك وحركات النقدية والشيكات
            'treasury' => self::DEPARTMENT_VOUCHERS,
            'vouchers' => self::DEPARTMENT_VOUCHERS,
            'checks' => self::DEPARTMENT_VOUCHERS,
            'checkbooks' => self::DEPARTMENT_VOUCHERS,
            'bank_reconciliation' => self::DEPARTMENT_VOUCHERS,

            // الاشتراكات وتوريدات الرواتب
            'subscriptions' => self::DEPARTMENT_SUBSCRIPTIONS,
            'subscription_arrears' => self::DEPARTMENT_SUBSCRIPTIONS,
            'subscription_audit' => self::DEPARTMENT_SUBSCRIPTIONS,

            // المزايا والقروض
            'benefits' => self::DEPARTMENT_BENEFITS,
            'loans' => self::DEPARTMENT_LOANS,

            // تقارير الفجوات والتقارير المخصصة والعامة
            'data_gaps' => self::DEPARTMENT_GENERAL,
            'custom_print' => self::DEPARTMENT_GENERAL,
        ];
    }

    /**
     * اسم القسم بالعربية
     */
    public function getDepartmentNameAttribute(): string
    {
        $depts = self::getDepartments();

        return $depts[$this->department]['label'] ?? $this->department;
    }

    /**
     * بادج القسم
     */
    public function getDepartmentBadgeAttribute(): string
    {
        $depts = self::getDepartments();

        return $depts[$this->department]['badge'] ?? 'bg-secondary';
    }

    /**
     * أيقونة القسم
     */
    public function getDepartmentIconAttribute(): string
    {
        $depts = self::getDepartments();

        return $depts[$this->department]['icon'] ?? 'fas fa-signature';
    }

    /**
     * الاسم واللقب منسقاً بأناقة وبدون أي تكرار لصفة الموقع
     */
    public function getDisplayNameAttribute(): string
    {
        $name = trim($this->name ?? '');
        $title = trim($this->title ?? '');

        if (empty($name)) {
            return '';
        }

        // تنظيف أي لقب بادئ مكرر في حقل الاسم
        $cleanName = trim(preg_replace('/^(المهندس|مهندس|المحاسب|محاسب|أستاذة|استاذة|أستاذ|استاذ|دكتور|دكتورة|مستشار)\s*[\/\\-]?\s*/u', '', $name));

        if (! empty($title)) {
            $formattedTitle = rtrim($title, " /\\-ـ\t\n\r\0\x0B").' /';

            return $formattedTitle.' '.($cleanName ?: $name);
        }

        return $name;
    }

    /**
     * تنظيف حقل الاسم تلقائياً عند الحفظ لمنع تكرار اللقب
     */
    public function setNameAttribute($value): void
    {
        $raw = trim($value ?? '');
        $cleaned = trim(preg_replace('/^(المهندس|مهندس|المحاسب|محاسب|أستاذة|استاذة|أستاذ|استاذ|دكتور|دكتورة|مستشار)\s*[\/\\-]?\s*/u', '', $raw));
        $this->attributes['name'] = $cleaned ?: $raw;
    }

    /**
     * Scope لاسترجاع توقيعات قسم محدد
     */
    public function scopeForDepartment(Builder $query, string $department): Builder
    {
        return $query->where('department', $department)->orderBy('sort_order', 'asc');
    }

    /**
     * استرجاع التوقيعات المعتمدة لقسم معين مع الدعم الاحتياطي التلقائي (Smart Fallback)
     * 1. يبحث عن توقيعات القسم المخصص أولاً.
     * 2. إن لم يجد، يجلب التوقيعات العامة (general).
     * 3. إن لم تكن هناك أي توقيعات مسجلة في قاعدة البيانات، يرجع مجموعة فارغة دون توليد أي توقيعات افتراضية.
     */
    public static function getSignaturesFor(string $department = self::DEPARTMENT_GENERAL): Collection
    {
        $signatures = static::where('department', $department)->orderBy('sort_order', 'asc')->get();

        if ($signatures->isNotEmpty()) {
            return $signatures;
        }

        // إذا كان قسماً مخصصاً ولم يجد توقيعات له، يعود للعام
        if ($department !== self::DEPARTMENT_GENERAL) {
            $generalSignatures = static::where('department', self::DEPARTMENT_GENERAL)->orderBy('sort_order', 'asc')->get();
            if ($generalSignatures->isNotEmpty()) {
                return $generalSignatures;
            }
        }

        // إذا لم تكن هناك أي توقيعات مسجلة بجدول التوقيعات، نرجع مجموعة فارغة احتراماً لقرار الإدارة
        return collect([]);
    }
}

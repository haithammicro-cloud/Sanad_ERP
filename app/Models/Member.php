<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasAttachments;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Member extends Model
{
    use Auditable, HasAttachments, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'hiring_date' => 'date',
        'join_date' => 'date',
        'birth_date' => 'date',
        'retirement_date' => 'date',
        'is_seconded' => 'boolean',
    ];

    /**
     * حارس قيود النسخة التجريبية على مستوى نموذج العضو (LIC-01)
     */
    protected static function booted(): void
    {
        static::creating(function (Member $member) {
            if (config('licensing.enabled', false)) {
                $licenseState = \App\Services\Licensing\LicenseSecurityService::validateLicense();
                if (($licenseState['type'] ?? '') === 'trial' && ! empty($licenseState['max_members'])) {
                    $current = static::count();
                    if ($current >= (int) $licenseState['max_members']) {
                        throw new \RuntimeException("عفواً، لقد وصلت إلى الحد الأقصى المسموح به في النسخة التجريبية وهو ({$licenseState['max_members']} عضواً). للتمكن من إضافة بيانات كافة أعضاء الصندوق دون قيود، يرجى تفعيل النسخة الكاملة.");
                    }
                }
            }
        });
    }

    /**
     * مسمى ورقم العضوية المعتمد في الواجهات
     */
    public function getMembershipNumberAttribute(): ?string
    {
        return $this->code ?: (string) $this->id;
    }

    // علاقات الجداول المرجعية
    public function departmentRef()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function departmentModel()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function entityRef()
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function jobTitleRef()
    {
        return $this->belongsTo(JobTitle::class, 'job_title_id');
    }

    public function jobTitle()
    {
        return $this->belongsTo(JobTitle::class, 'job_title_id');
    }

    public function sectionRef()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function getDepartmentModelAttribute()
    {
        return $this->departmentRef;
    }

    public function getMemberCodeAttribute(): string
    {
        return (string) ($this->code ?: ($this->employee_id ?: $this->id));
    }

    // علاقات العمليات المالية
    public function salaries()
    {
        return $this->hasMany(MemberSalary::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(MonthlySubscription::class);
    }

    public function monthlySummaries()
    {
        return $this->hasMany(ReportSummaryMonthly::class);
    }

    public function subscriptionEnrollment()
    {
        return $this->hasOne(MemberSubscriptionEnrollment::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function benefitClaims()
    {
        return $this->hasMany(BenefitClaim::class);
    }

    public function careerMovements()
    {
        return $this->hasMany(MemberCareerMovement::class)->orderBy('start_date', 'desc');
    }

    // حساب السن تلقائياً
    public function getAgeAttribute()
    {
        return $this->birth_date ? (int) $this->birth_date->age : 0;
    }

    /**
     * تاريخ التقاعد لبلوغ السن القانوني (المعاش) للاسترشاد وحساب الاستحقاق
     */
    public function getLegalRetirementDateAttribute(): ?Carbon
    {
        if ($this->retirement_date) {
            return $this->retirement_date instanceof Carbon
                ? $this->retirement_date
                : Carbon::parse($this->retirement_date);
        }

        if ($this->birth_date) {
            $birthDate = $this->birth_date instanceof Carbon
                ? $this->birth_date
                : Carbon::parse($this->birth_date);

            return $birthDate->copy()->addYears(60);
        }

        return null;
    }

    /**
     * المدة المتبقية على بلوغ سن التقاعد اللائحي (بالسنوات)
     */
    public function getRemainingYearsToRetirementAttribute(): int
    {
        $retirementDate = $this->legal_retirement_date ?? ($this->retirement_date ? Carbon::parse($this->retirement_date) : null);

        if (! $retirementDate && ! $this->birth_date) {
            return 0;
        }

        $retirementAge = (int) (app(\App\Services\FundConfigService::class)->ruleAsOf('retirement_age', now()) ?: 60);
        $currentAge = (int) $this->age;

        if ($this->birth_date) {
            return max(0, $retirementAge - $currentAge);
        }

        if ($retirementDate) {
            $now = Carbon::now();
            return $now->greaterThanOrEqualTo($retirementDate) ? 0 : (int) $now->diffInYears($retirementDate);
        }

        return 0;
    }

    // الأجر الوظيفي المعتمد الأخير
    public function getActiveSalaryAttribute()
    {
        return $this->activeSalaryAsOf();
    }

    public function activeSalaryAsOf($asOfDate = null, $approvalDate = null): float
    {
        return (float) ($this->activeSalaryDetailsAsOf($asOfDate, $approvalDate)['salary'] ?? 0);
    }

    /**
     * استرجاع كامل تفاصيل الأجر الوظيفي الساري في تاريخ محدد مع حوكمة تاريخ الاعتماد الرقابي (FRA Approval Date)
     *
     * @return array{
     *     salary: float,
     *     salary_record_id: int|null,
     *     salary_update_id: int|null,
     *     title: string|null,
     *     salary_date: string|null,
     *     effective_from: string|null,
     *     approval_date: string|null,
     *     decision_number: string|null,
     *     legal_reference: string|null
     * }
     */
    public function activeSalaryDetailsAsOf($asOfDate = null, $approvalDate = null): array
    {
        $asOfCarbon = $asOfDate ? Carbon::parse($asOfDate)->startOfDay() : now()->startOfDay();
        $approvalLimit = $approvalDate
            ? Carbon::parse($approvalDate)->startOfDay()
            : ($asOfCarbon->greaterThan(now()->startOfDay()) ? $asOfCarbon->copy() : now()->startOfDay());

        $formatDate = static function (mixed $val): ?string {
            if (! $val) {
                return null;
            }
            if ($val instanceof \DateTimeInterface) {
                return Carbon::instance($val)->toDateString();
            }

            return Carbon::parse((string) $val)->toDateString();
        };

        $approvedBaseQuery = function () use ($approvalLimit) {
            return $this->salaries()
                ->leftJoin('salary_updates', function ($join) {
                    $join->on('member_salaries.salary_update_id', '=', 'salary_updates.id')
                        ->orWhere(function ($q) {
                            $q->whereNull('member_salaries.salary_update_id')
                                ->whereColumn('member_salaries.salary_date', '=', 'salary_updates.salary_date');
                        });
                })
                ->leftJoin('salary_updates as base_su', 'salary_updates.base_salary_update_id', '=', 'base_su.id')
                ->where(function ($query) use ($approvalLimit) {
                    // استبعاد أي دفعة أجور لها تاريخ اعتماد رقابي مستقبلي لم يحن بعد وقت الاحتساب (شاملاً الوراثة من الدفعة الأب)
                    $query->whereRaw('COALESCE(salary_updates.approval_date, base_su.approval_date) IS NULL')
                        ->orWhereRaw('DATE(COALESCE(salary_updates.approval_date, base_su.approval_date)) <= ?', [$approvalLimit->toDateString()]);
                })
                ->select([
                    'member_salaries.*',
                    'salary_updates.title as su_title',
                    'salary_updates.approval_date as su_approval_date',
                    'salary_updates.decision_number as su_decision_number',
                    'salary_updates.legal_reference as su_legal_reference',
                    'base_su.approval_date as base_su_approval_date',
                    'base_su.decision_number as base_su_decision_number',
                    'base_su.legal_reference as base_su_legal_reference',
                ]);
        };

        $toDetails = static function (MemberSalary $sal) use ($formatDate): array {
            return [
                'salary' => (float) $sal->basic_salary,
                'salary_record_id' => (int) $sal->id,
                'salary_update_id' => $sal->salary_update_id ? (int) $sal->salary_update_id : null,
                'title' => $sal->title ?: ($sal->su_title ?: ($sal->notes ?: null)),
                'salary_date' => $formatDate($sal->salary_date),
                'effective_from' => $formatDate($sal->effective_from ?? $sal->effective_date ?? $sal->salary_date),
                'approval_date' => $formatDate($sal->su_approval_date ?: $sal->base_su_approval_date),
                'decision_number' => $sal->su_decision_number ?: $sal->base_su_decision_number,
                'legal_reference' => $sal->su_legal_reference ?: $sal->base_su_legal_reference,
            ];
        };

        // 1. البحث عن الأجر الساري في أو قبل التاريخ المحدد بناءً على تاريخ السريان القانوني
        $lastSalary = $approvedBaseQuery()
            ->where(function ($query) use ($asOfCarbon) {
                $query->where(function ($sub) use ($asOfCarbon) {
                    $sub->whereNotNull('member_salaries.effective_from')
                        ->whereDate('member_salaries.effective_from', '<=', $asOfCarbon);
                })->orWhere(function ($sub) use ($asOfCarbon) {
                    $sub->whereNull('member_salaries.effective_from')
                        ->whereNotNull('member_salaries.effective_date')
                        ->whereDate('member_salaries.effective_date', '<=', $asOfCarbon);
                })->orWhere(function ($sub) use ($asOfCarbon) {
                    $sub->whereNull('member_salaries.effective_from')
                        ->whereNull('member_salaries.effective_date')
                        ->whereNotNull('member_salaries.salary_date')
                        ->whereDate('member_salaries.salary_date', '<=', $asOfCarbon);
                });
            })
            ->orderByRaw('COALESCE(member_salaries.effective_from, member_salaries.effective_date, member_salaries.salary_date) DESC')
            ->orderBy('member_salaries.id', 'desc')
            ->first();

        if ($lastSalary && (float) $lastSalary->basic_salary > 0) {
            return $toDetails($lastSalary);
        }

        // 2. إذا كان التاريخ يسبق أول حركة أجر مسجلة، نعتمد أقدم أجر مسجل معتمد كأجر تاريخي
        $earliestSalary = $approvedBaseQuery()
            ->where('member_salaries.basic_salary', '>', 0)
            ->orderByRaw('COALESCE(member_salaries.effective_from, member_salaries.effective_date, member_salaries.salary_date) ASC')
            ->orderBy('member_salaries.id', 'asc')
            ->first();

        if ($earliestSalary && (float) $earliestSalary->basic_salary > 0) {
            return $toDetails($earliestSalary);
        }

        // 3. أحدث أجر معتمد مسجل للعضو كبديل
        $latestSalary = $approvedBaseQuery()
            ->where('member_salaries.basic_salary', '>', 0)
            ->orderByRaw('COALESCE(member_salaries.effective_from, member_salaries.effective_date, member_salaries.salary_date) DESC')
            ->orderBy('member_salaries.id', 'desc')
            ->first();

        if ($latestSalary && (float) $latestSalary->basic_salary > 0) {
            return $toDetails($latestSalary);
        }

        return [
            'salary' => (float) ($this->basic_salary ?? 0),
            'salary_record_id' => null,
            'salary_update_id' => null,
            'title' => 'الأجر الأساسي المسجل ببطاقة العضو',
            'salary_date' => null,
            'effective_from' => null,
            'approval_date' => null,
            'decision_number' => null,
            'legal_reference' => null,
        ];
    }

    // حساب السن في تاريخ محدد
    public function getAgeAsOf($date = null): int
    {
        $date = $date ? Carbon::parse($date) : now();

        return $this->birth_date ? (int) $this->birth_date->diffInYears($date) : 0;
    }

    // جلب نسبة الاستقطاع بحسب الشريحة العمرية في تاريخ محدد
    public function getDeductionRateAsOf($date = null, bool $isFullShare = false): array
    {
        $date = $date ? Carbon::parse($date) : now();
        $age = $this->getAgeAsOf($date);

        if (! $age) {
            return [
                'age' => 0,
                'category_id' => 2,
                'age_category' => 'فئة عامة (سن غير محدد)',
                'percentage' => $isFullShare ? 13.0 : 5.0,
            ];
        }

        // استعلام جدول contribution_rates بحسب الشريحة العمرية
        $rateRecord = DB::table('contribution_rates')
            ->where('age_from', '<=', $age)
            ->where(function ($q) use ($age) {
                $q->whereNull('age_to')
                    ->orWhere('age_to', '>=', $age);
            })
            ->first();

        if (! $rateRecord) {
            $rateRecord = DB::table('contribution_rates')
                ->orderByRaw('CASE WHEN age_to IS NULL THEN 999 ELSE age_to END DESC')
                ->first();
        }

        if ($rateRecord) {
            return [
                'age' => $age,
                'category_id' => (int) $rateRecord->id,
                'age_category' => $rateRecord->age_category,
                'percentage' => $isFullShare ? (float) $rateRecord->full_rate : (float) $rateRecord->member_rate,
            ];
        }

        // إذا لم يكن جدول الشرائح معرّفاً في قاعدة البيانات
        if (app()->runningUnitTests() || (optional(FundProfile::current())->isConfigured())) {
            // قواعد لائحية قياسية للاختبارات الآلية
            if ($age < 20) {
                return [
                    'age' => $age,
                    'category_id' => 1,
                    'age_category' => 'أقل من 20 سنة',
                    'percentage' => $isFullShare ? 10.5 : 4.0,
                ];
            } elseif ($age < 40) {
                return [
                    'age' => $age,
                    'category_id' => 2,
                    'age_category' => 'من 20 إلى أقل من 40 سنة',
                    'percentage' => $isFullShare ? 13.0 : 5.0,
                ];
            } elseif ($age < 50) {
                return [
                    'age' => $age,
                    'category_id' => 3,
                    'age_category' => 'من 40 إلى أقل من 50 سنة',
                    'percentage' => $isFullShare ? 15.5 : 6.0,
                ];
            }

            return [
                'age' => $age,
                'category_id' => 4,
                'age_category' => '50 سنة فأكثر',
                'percentage' => $isFullShare ? 18.0 : 7.0,
            ];
        }

        // لصندوق جديد غير مهيأ بعد
        return [
            'age' => $age,
            'category_id' => 0,
            'age_category' => 'غير محدد (يتطلب ضبط جدول الشرائح في الإعدادات)',
            'percentage' => 0.0,
        ];
    }

    // جلب نسبة الاستقطاع من الإعدادات المرنة وسجل الحركات الوظيفية النشطة
    public function getDeductionPercentageAttribute()
    {
        // 1. فحص إذا كان للعضو حركة وظيفية أو إعارة/إجازة نشطة محدد لها نسبة استقطاع خاصة
        $activeMovement = $this->careerMovements()
            ->where('start_date', '<=', now()->toDateString())
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now()->toDateString());
            })
            ->latest('start_date')
            ->first();

        if ($activeMovement) {
            if ($activeMovement->financial_impact_type === 'exempt') {
                return 0.0;
            }
            if ($activeMovement->financial_impact_type === 'custom_rate' && $activeMovement->contribution_percentage !== null) {
                return (float) $activeMovement->contribution_percentage;
            }
            if ($this->is_seconded && $activeMovement->contribution_percentage !== null && $activeMovement->contribution_percentage > 0) {
                return (float) $activeMovement->contribution_percentage;
            }
        }

        $rateInfo = $this->getDeductionRateAsOf(now(), (bool) $this->is_seconded);

        return $rateInfo['percentage'];
    }

    public function unpaidLeaves()
    {
        return $this->hasMany(MemberUnpaidLeave::class)->orderBy('start_date', 'desc');
    }

    /**
     * حالة العضو الوظيفية والاشتراكية
     */
    public function getStatusAttribute($value): string
    {
        if (! empty($value)) {
            return $value;
        }

        if ($this->is_seconded) {
            return 'seconded';
        }

        if ($this->retirement_date && $this->retirement_date->isPast()) {
            return 'retired';
        }

        return $this->subscriptionEnrollment?->status ?? 'active';
    }

    /**
     * مسمى حالة العضو المعتمد في قاموس النظام
     */
    public function getStatusNameAttribute(): string
    {
        return system_term('members.status.'.$this->status, match ($this->status) {
            'active' => 'عضو عامل نشط',
            'retired' => 'عضو متقاعد (خرج للمعاش)',
            'deceased' => 'متوفى أثناء الخدمة',
            'resigned' => 'مستقيل أو منتهية خدمته',
            'seconded' => 'معار أو بإجازة بدون مرتب',
            default => $this->status ?: 'عضو عامل نشط',
        });
    }
}

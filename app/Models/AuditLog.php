<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'route_name',
        'method',
        'response_status',
        'ip_address',
        'auditable_type',
        'auditable_id',
        'input',
        'metadata',
    ];

    protected $casts = [
        'input' => \App\Casts\SafeJsonCast::class,
        'metadata' => \App\Casts\SafeJsonCast::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (AuditLog $log) {
            if (empty($log->method)) {
                $log->method = request()?->method() ?: 'CLI';
            }
            if (empty($log->ip_address) && request()) {
                $log->ip_address = request()->ip();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * قاموس ترجمة المسارات وأسماء الإجراءات إلى العربية
     */
    public static function routeDictionary(): array
    {
        return [
            // المزايا والمطالبات
            'benefits.claims.destroy' => 'إلغاء وحذف مطالبة ميزة تأمينية',
            'benefits.claims.store' => 'تسجيل مطالبة ميزة تأمينية جديدة',
            'benefits.claims.update' => 'تحديث ملاحظات مطالبة ميزة تأمينية',
            'benefits.claims.approve' => 'اعتماد مطالبة ميزة تأمينية',
            'benefits.claims.reject' => 'رفض مطالبة ميزة تأمينية',
            'benefits.claims.pay' => 'صرف شيك الميزة التأمينية وتسجيل القيود',
            'benefits.claims.adjustments.store' => 'إنشاء مطالبة تسوية فروق ميزة تأمينية',
            'benefits.process' => 'احتساب واختبار الميزة التأمينية بالحاسبة',
            'benefits.calculate' => 'حساب الميزة التأمينية',
            'benefitTypes.update' => 'تعديل شروط ونوع ميزة تأمينية',
            'benefitTypes.store' => 'إضافة نوع ميزة تأمينية',
            'benefitTypes.destroy' => 'حذف نوع ميزة تأمينية',

            // الأعضاء والرواتب
            'members.store' => 'إضافة وتسجيل عضو جديد بالصندوق',
            'members.update' => 'تعديل وتحديث بيانات عضو بالصندوق',
            'members.destroy' => 'حذف سجل عضو بالصندوق',
            'members.import' => 'استيراد بيانات الأعضاء من ملف Excel',
            'members.calculate_fee' => 'حساب رسوم عضوية واشتراك العضو',
            'members.clear_errors' => 'مسح وتصفير أخطاء استيراد الأعضاء',
            'members.salaries.update' => 'تحديث الأجر الوظيفي والتاريخ الساري للعضو',
            'salaries.import' => 'استيراد كشوف الرواتب الشهرية من Excel',
            'salaries.batch.update' => 'تعديل تاريخ سريان دفعة أجور وتصحيح الفترات',
            'salaries.batch.recalibrate' => 'إعادة معايرة واحتساب دفعة أجور سنوية',
            'salaries.global.increase' => 'تطبيق زيادة جماعية على الأجور الأساسية',
            'salaries.reconciliation.store' => 'اعتماد وترحيل مطابقة استقطاعات الرواتب',
            'subscriptions.store' => 'تسجيل وتحصيل الاشتراكات الشهرية',
            'subscriptions.save_member_year' => 'حفظ وتحديث مصفوفة اشتراكات العضو السنوية',
            'subscriptions.enrollments.store' => 'تسجيل سداد دفعة انضمام عضو جديد',

            // القروض والسلف
            'loans.store' => 'إنشاء طلب سلفة / قرض حسن جديد',
            'loans.update' => 'تعديل بيانات طلب سلفة / قرض',
            'loans.destroy' => 'إلغاء وحذف طلب سلفة / قرض',
            'loans.approve' => 'اعتماد صرف سلفة / قرض حسن',
            'loans.reject' => 'رفض طلب سلفة / قرض',
            'loans.disburse' => 'صرف شيك السلفة / القرض بالبنك',
            'loans.settlement.store' => 'تسوية معجلة لرصيد القرض المتبقي',
            'loans.memos.store' => 'إنشاء مذكرة صرف سلفة / قرض',
            'loans:apply-penalties' => 'تنفيذ احتساب غرامات التأخير على أقساط القروض',

            // الإجازات والإعارات
            'unpaid_leaves.store' => 'تسجيل إجازة خاصة / إعارة بدون مرتب',
            'unpaid_leaves.destroy' => 'حذف سجل إجازة بدون مرتب',
            'unpaid_leaves.payments.store' => 'تحصيل وسداد اشتراكات إجازة بدون مرتب',
            'unpaid_leaves.recalculate' => 'إعادة احتساب اشتراكات وعوائد الإجازة',

            // السندات والحسابات
            'vouchers.store' => 'إنشاء سند مالي (صرف / قبض)',
            'vouchers.update' => 'تعديل سند مالي',
            'vouchers.destroy' => 'إلغاء وحذف سند مالي',
            'vouchers.approve' => 'اعتماد وترحيل سند مالي',
            'journal_entries.store' => 'إنشاء قيد يومية عامة مزدوج',
            'journal_entries.update' => 'تعديل قيد يومية عامة',
            'journal_entries.reverse' => 'إنشاء قيد عكسي لتصحيح قيد محاسبي',
            'bank_reconciliations.store' => 'تسجيل مذكرة تسوية بنكية جديدة',
            'bank_reconciliations.destroy' => 'إلغاء وحذف مذكرة تسوية بنكية',
            'banks.store' => 'إضافة حساب بنكي جديد',
            'banks.update' => 'تعديل بيانات الحساب البنكي',
            'banks.checkbooks.store' => 'إضافة وتخصيص دفتر شيكات جديد',
            'checkbooks.store' => 'إضافة وتخصيص دفتر شيكات وتوليد التسلسل',

            // الإعدادات والدراسات الاكتوارية واللائحة
            'settings.fund.rules.update' => 'تحديث وتسجيل إصدار لائحياً لقواعد الصندوق',
            'settings.fund.profile.update' => 'تحديث بيانات وهوية الصندوق الأساسية واللوجو',
            'settings.fund.signers.update' => 'تحديث قائمة المفوضين بالتوقيع بالصندوق',
            'settings.signatures.destroy' => 'حذف نموذج توقيع معتمد',
            'settings.signatures.sync_defaults' => 'مزامنة وتفعيل التوقيعات الافتراضية',
            'signatures.store' => 'حفظ واعتماد توقيع جديد',
            'settings.update' => 'تحديث إعدادات وثوابت النظام العامة',
            'actuarial_studies.store' => 'تسجيل دراسة اكتوارية ولائحة جديدة',
            'actuarial_studies.update' => 'تعديل دراسة ولائحة اكتوارية',
            'actuarial_studies.destroy' => 'حذف دراسة اكتوارية',
            'actuarial_studies.approve' => 'اعتماد وتفعيل دراسة اكتوارية',

            // المستخدمين والأدوار والهوية
            'users.store' => 'إنشاء وإضافة حساب مستخدم جديد',
            'users.update' => 'تعديل بيانات حساب المستخدم',
            'users.update_roles' => 'تعديل أدوار وصلاحيات المستخدم',
            'users.destroy' => 'حذف أو تعطيل حساب مستخدم',
            'branding.activate' => 'تفعيل الهوية المؤسسية المعتمدة',
            'branding.theme.activate' => 'تفعيل نسق التصميم المختار',
            'branding.destroy' => 'حذف ملف هوية بصرية قديم',
            'organization.store' => 'إضافة هيكل إداري (جهة / قطاع / قسم)',
            'about.developer.update' => 'تحديث بيانات المطور ومعلومات التواصل',
            'reports.custom_builder.generate' => 'إنشاء وتوليد تقرير مالي / إداري مخصص',
        ];
    }

    /**
     * قاموس ترجمة أسماء نماذج البيانات (Models) إلى العربية
     */
    public static function modelDictionary(): array
    {
        return [
            'BenefitClaim' => 'مطالبة ميزة تأمينية',
            'BenefitType' => 'نوع ميزة تأمينية',
            'Member' => 'سجل العضو',
            'MemberSalary' => 'أجر العضو الوظيفي',
            'MemberUnpaidLeave' => 'إجازة خاصة / إعارة',
            'MemberUnpaidLeavePayment' => 'سداد اشتراك إجازة',
            'MonthlySubscription' => 'اشتراك شهري',
            'Loan' => 'سلفة / قرض حسن',
            'LoanInstallment' => 'قسط قرض',
            'LoanSettlement' => 'تسوية رصيد قرض',
            'Voucher' => 'سند مالي',
            'VoucherItem' => 'بند سند مالي',
            'VoucherType' => 'نوع سند مالي',
            'PaymentMethod' => 'طريقة دفع / تحصيل',
            'JournalEntry' => 'قيد يومية عامة',
            'JournalEntryLine' => 'سطر قيد محاسبي',
            'Account' => 'حساب دليل محاسبي',
            'Bank' => 'حساب بنكي',
            'Check' => 'شيك بنكي',
            'Checkbook' => 'دفتر شيكات',
            'BankReconciliation' => 'تسوية بنكية',
            'Investment' => 'وعاء استثماري',
            'ActuarialStudy' => 'دراسة اكتوارية',
            'BylawVersion' => 'إصدار لائحي',
            'Setting' => 'إعدادات النظام',
            'FinancialPeriod' => 'فترة مالية محاسبية',
            'AuditLog' => 'سجل رقابي',
            'User' => 'مستخدم النظام',
            'Role' => 'دور وصلاحية',
            'BoardMember' => 'عضو مجلس إدارة',
            'FundOperator' => 'قائم بإدارة الصندوق',
            'MeetingMinute' => 'محضر اجتماع',
            'Complaint' => 'شكوى',
            'Lawsuit' => 'دعوى قضائية',
            'Attachment' => 'مرفق ومستند مؤيد',
            'System' => 'النظام الآلي',
        ];
    }

    /**
     * ترجمة ثابتة لنوع السجل/الجدول
     */
    public static function translateStaticModel(?string $type): string
    {
        if (empty($type)) {
            return 'طلب نظام / مسار HTTP';
        }
        $base = class_basename($type);
        $dict = static::modelDictionary();
        return $dict[$base] ?? $base;
    }

    /**
     * ترجمة ثابتة لنوع الإجراء للقوائم والترشيحات
     */
    public static function translateStaticAction(?string $action): string
    {
        $action = trim((string) $action);
        if ($action === '') return 'كافة العمليات';

        if ($action === 'created') return '➕ إضافة سجل جديد';
        if ($action === 'updated') return '✏️ تعديل بيانات السجل';
        if ($action === 'deleted') return '🗑️ حذف السجل نهائياً';
        if ($action === 'batch_import_members') return '📥 استيراد جماعي لبيانات الأعضاء';
        if ($action === 'purge_operational_data') return '🧹 تفريغ وتصفير البيانات التشغيلية';
        if ($action === 'user_roles_updated') return '🔐 تعديل أدوار وصلاحيات المستخدم';
        if ($action === 'schedule.apply_delay_penalties') return '⚙️ احتساب غرامات تأخير القروض آلياً';
        if ($action === 'run_forensic_integrity_audit') return '🛡️ تشغيل فحص التدقيق الجنائي المالي';
        if ($action === 'create_benefit_adjustment_claim') return '⚖️ إنشاء مطالبة تسوية فروق ميزة تأمينية';

        if (preg_match('/[\x{0600}-\x{06FF}]/u', $action)) {
            return $action;
        }

        if (preg_match('/^(unauthorized_attempt:\s*)?(post|get|put|patch|delete)\s+(.*)$/i', $action, $m)) {
            $isUnauthorized = !empty($m[1]);
            $method = strtoupper($m[2]);
            $route = trim($m[3]);
            $translated = static::translateRouteAction($method, $route);
            $icon = match($method) {
                'DELETE' => '🗑️ ',
                'PUT', 'PATCH' => '✏️ ',
                'POST' => '➕ ',
                default => '📋 ',
            };
            return ($isUnauthorized ? '⛔ محاولة غير مصرح بها: ' : $icon) . $translated;
        }

        $dictionary = static::routeDictionary();
        return $dictionary[$action] ?? $action;
    }

    /**
     * ترجمة المسار والطريقة إلى نص عربي واضح
     */
    public static function translateRouteAction(?string $method, ?string $routeOrPath): string
    {
        $dictionary = static::routeDictionary();
        $route = trim((string) $routeOrPath);

        if (isset($dictionary[$route])) {
            return $dictionary[$route];
        }

        $cleanRoute = preg_replace('/^(post|get|put|patch|delete)\s+/i', '', $route);
        if (isset($dictionary[$cleanRoute])) {
            return $dictionary[$cleanRoute];
        }

        $methodU = strtoupper((string) $method);
        $prefix = match($methodU) {
            'DELETE' => 'حذف: ',
            'PUT', 'PATCH' => 'تعديل: ',
            'POST' => 'إضافة / تنفيذ: ',
            default => 'عملية: ',
        };

        return $prefix . ($cleanRoute ?: 'طلب نظام');
    }

    /**
     * الوصول للإجراء المترجم بالعربية للعرض
     */
    public function getArabicActionAttribute(): string
    {
        return static::translateStaticAction($this->action);
    }

    /**
     * اسم النموذج المترجم بالعربية للعرض
     */
    public function getArabicModelNameAttribute(): string
    {
        if (!empty($this->auditable_type)) {
            return static::translateStaticModel($this->auditable_type);
        }

        $rn = strtolower((string) ($this->route_name ?: $this->action));
        if (str_contains($rn, 'claim')) return 'مطالبة ميزة تأمينية';
        if (str_contains($rn, 'benefit')) return 'المزايا التأمينية';
        if (str_contains($rn, 'salaries') || str_contains($rn, 'salary')) return 'الأجور والرواتب';
        if (str_contains($rn, 'member')) return 'شؤون الأعضاء';
        if (str_contains($rn, 'loan')) return 'السلف والقروض';
        if (str_contains($rn, 'voucher')) return 'السندات المالية';
        if (str_contains($rn, 'journal')) return 'قيد يومية عامة';
        if (str_contains($rn, 'subscription')) return 'الاشتراكات';
        if (str_contains($rn, 'checkbook') || str_contains($rn, 'check')) return 'الشيكات والحسابات البنكية';
        if (str_contains($rn, 'bank')) return 'الحسابات البنكية';
        if (str_contains($rn, 'actuarial')) return 'الدراسات الاكتوارية';
        if (str_contains($rn, 'leave')) return 'إجازة خاصة / إعارة';
        if (str_contains($rn, 'setting')) return 'إعدادات النظام';
        if (str_contains($rn, 'user') || str_contains($rn, 'role')) return 'المستخدمين والصلاحيات';

        return 'طلب نظام / مسار HTTP';
    }

    /**
     * معرف السجل المستنتج للعرض حتى لو لم يسجل في auditable_id
     */
    public function getDisplayAuditableIdAttribute(): ?int
    {
        if (!empty($this->auditable_id)) {
            return (int) $this->auditable_id;
        }

        $meta = is_array($this->metadata) ? $this->metadata : (is_array(json_decode($this->metadata ?? '', true)) ? json_decode($this->metadata, true) : []);
        if (!empty($meta['claim_id'])) {
            return (int) $meta['claim_id'];
        }
        if (!empty($meta['member_id'])) {
            return (int) $meta['member_id'];
        }
        if (!empty($meta['id'])) {
            return (int) $meta['id'];
        }
        if (!empty($meta['url']) && preg_match('/\/(\d+)(?:\/|$|\?)/', $meta['url'], $m)) {
            return (int) $m[1];
        }

        $payload = is_array($this->input) ? $this->input : (is_array(json_decode($this->input ?? '', true)) ? json_decode($this->input, true) : []);
        if (!empty($payload['claim_id'])) {
            return (int) $payload['claim_id'];
        }
        if (!empty($payload['member_id'])) {
            return (int) $payload['member_id'];
        }
        if (!empty($payload['id'])) {
            return (int) $payload['id'];
        }

        return null;
    }

    /**
     * اسم المسار المترجم بالعربية
     */
    public function getArabicRouteNameAttribute(): string
    {
        if (empty($this->route_name)) {
            return $this->arabic_action;
        }

        $dictionary = static::routeDictionary();
        return $dictionary[$this->route_name] ?? $this->arabic_action;
    }

    /**
     * توليد شارة HTML جميلة للإجراء
     */
    public function getActionBadgeHtmlAttribute(): string
    {
        $action = trim((string) $this->action);
        $arabic = $this->arabic_action;

        if (str_contains($action, 'unauthorized')) {
            return '<span class="badge bg-dark text-white px-3 py-2 fs-6 shadow-xs"><i class="fas fa-ban text-danger me-1"></i> ' . e($arabic) . '</span>';
        }

        if ($action === 'created' || str_starts_with($action, 'post ') || str_contains($arabic, 'إضافة') || str_contains($arabic, 'تسجيل')) {
            return '<span class="badge bg-success px-3 py-2 fs-6 shadow-xs"><i class="fas fa-plus-circle me-1"></i> ' . e($arabic) . '</span>';
        }

        if ($action === 'updated' || str_starts_with($action, 'put ') || str_starts_with($action, 'patch ') || str_contains($arabic, 'تعديل') || str_contains($arabic, 'تحديث')) {
            return '<span class="badge bg-warning text-dark px-3 py-2 fs-6 shadow-xs"><i class="fas fa-edit me-1"></i> ' . e($arabic) . '</span>';
        }

        if ($action === 'deleted' || str_starts_with($action, 'delete ') || str_contains($arabic, 'حذف') || str_contains($arabic, 'إلغاء')) {
            return '<span class="badge bg-danger px-3 py-2 fs-6 shadow-xs"><i class="fas fa-trash-alt me-1"></i> ' . e($arabic) . '</span>';
        }

        return '<span class="badge bg-info text-dark px-3 py-2 fs-6 shadow-xs"><i class="fas fa-check-circle me-1"></i> ' . e($arabic) . '</span>';
    }
}

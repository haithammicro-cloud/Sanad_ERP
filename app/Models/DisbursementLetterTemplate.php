<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class DisbursementLetterTemplate extends Model
{
    use Auditable;

    protected $fillable = [
        'key',
        'category',
        'name',
        'title',
        'addressee',
        'subject_line',
        'preamble_text',
        'closing_text',
        'default_title',
        'default_addressee',
        'default_subject_line',
        'default_preamble_text',
        'default_closing_text',
        'is_active',
        'sort_order',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getCategories(): array
    {
        return [
            'management_allowances' => 'القائمون على إدارة الصندوق (مكافآت / حوافز / مرتبات / عمولات)',
            'external_experts' => 'المستشارون والجهات المتعاقدة (استثمار / محاسب قانوني / اكتواري)',
            'benefits' => 'المزايا التأمينية وصرف المستحقات',
            'loans' => 'قروض وسلف الأعضاء',
        ];
    }

    public static function getDefaultDefinitions(): array
    {
        return [
            [
                'key' => 'management_allowances_rewards',
                'category' => 'management_allowances',
                'name' => 'خطاب / كشف صرف مكافآت القائمين على إدارة الصندوق',
                'title' => 'مذكرة اعتماد وصرف مكافآت القائمين على إدارة الصندوق',
                'addressee' => 'السيد الأستاذ / رئيس وأعضاء مجلس إدارة الصندوق الموقرين،،',
                'subject_line' => 'بشأن اعتماد صرف مكافآت {البند} عن شهر {الفترة}',
                'preamble_text' => 'تحية طيبة وبعد،،، نتشرف بأن نعرض على سيادتكم كشف استحقاق وصرف مكافآت ({البند}) للسادة القائمين على إدارة {اسم_الصندوق} عن شهر ({الفترة}) بإجمالي مبلغ وقدره ({المبلغ} ج.م) فقط لا غير ({التفقيط})، وذلك طبقاً لأحكام لائحة النظام الأساسي ({القرار}) وقرارات مجلس الإدارة المعتمدة في هذا الشأن.',
                'closing_text' => 'برجاء التفضل بالاطلاع والموافقة على اعتماد الصرف والتوجيه للإدارة المالية باتخاذ اللازم وفقاً للضوابط المحاسبية واللائحية.',
                'sort_order' => 1,
            ],
            [
                'key' => 'management_allowances_incentives',
                'category' => 'management_allowances',
                'name' => 'خطاب / كشف صرف حوافز القائمين على إدارة الصندوق',
                'title' => 'مذكرة اعتماد وصرف حوافز القائمين على إدارة الصندوق',
                'addressee' => 'السيد الأستاذ / رئيس وأعضاء مجلس إدارة الصندوق الموقرين،،',
                'subject_line' => 'بشأن اعتماد صرف حوافز {البند} عن شهر {الفترة}',
                'preamble_text' => 'تحية طيبة وبعد،،، نعرض على سيادتكم كشف استحقاق وصرف حوافز ({البند}) للسادة العاملين والقائمين على إدارة {اسم_الصندوق} عن شهر ({الفترة})، بإجمالي قدره ({المبلغ} ج.م) ({التفقيط}) لعدد ({العدد}) مستحق، وذلك نظير الجهود المبذولة وفي حدود السقف اللائحي للمصروفات الإدارية.',
                'closing_text' => 'برجاء التكرم بالموافقة على اعتماد الصرف وإصدار الشيكات / التحويلات البنكية اللازمة.',
                'sort_order' => 2,
            ],
            [
                'key' => 'management_allowances_salaries',
                'category' => 'management_allowances',
                'name' => 'خطاب / كشف صرف مرتبات وأجور القائمين على إدارة الصندوق',
                'title' => 'مذكرة اعتماد وصرف مرتبات العاملين بإدارة الصندوق',
                'addressee' => 'السيد الأستاذ / رئيس مجلس إدارة الصندوق الموقر،،',
                'subject_line' => 'بشأن اعتماد صرف مرتبات وأجور {البند} عن شهر {الفترة}',
                'preamble_text' => 'تحية طيبة وبعد،،، يرجى التكرم بالموافقة على اعتماد وصرف كشف مرتبات وأجور ({البند}) للسادة العاملين والقائمين على شؤون {اسم_الصندوق} عن شهر ({الفترة})، بإجمالي مبلغ ({المبلغ} ج.م) ({التفقيط})، طبقاً للتدرج الوظيفي وقرارات التكليف المعتمدة.',
                'closing_text' => 'وتفضلوا سيادتكم بقبول فائق الاحترام والتقدير،،،',
                'sort_order' => 3,
            ],
            [
                'key' => 'management_allowances_commissions',
                'category' => 'management_allowances',
                'name' => 'خطاب / كشف صرف عمولات وتحصيل القائمين على إدارة الصندوق',
                'title' => 'مذكرة اعتماد وصرف عمولات {البند}',
                'addressee' => 'السيد الأستاذ / رئيس وأعضاء مجلس إدارة الصندوق الموقرين،،',
                'subject_line' => 'بشأن صرف عمولات {البند} عن الفترة {الفترة}',
                'preamble_text' => 'تحية طيبة وبعد،،، بالإشارة إلى أعمال التحصيل والمتابعة الدورية لصالح {اسم_الصندوق}، نرفع لسيادتكم كشف استحقاق عمولات ({البند}) عن شهر ({الفترة}) بإجمالي مبلغ وقدره ({المبلغ} ج.م) ({التفقيط})، وذلك وفقاً للنسب والضوابط المقررة بلائحة الصندوق ({القرار}).',
                'closing_text' => 'برجاء التفضل بالاعتماد والتوجيه بالصرف على البند المختص بدليل الحسابات.',
                'sort_order' => 4,
            ],
            [
                'key' => 'investment_manager',
                'category' => 'external_experts',
                'name' => 'خطاب صرف مستحقات / أتعاب / عمولات مدير الاستثمار',
                'title' => 'خطاب اعتماد وصرف مستحقات مدير الاستثمار',
                'addressee' => 'السيد الأستاذ / مدير الاستثمار الموقر — {المستفيد}،،',
                'subject_line' => 'بشأن صرف أتعاب / مكافأة / عمولة إدارة المحفظة الاستثمارية عن الفترة ({الفترة})',
                'preamble_text' => 'تحية طيبة وبعد،،، بالإشارة إلى عقد إدارة المحفظة الاستثمارية لأموال {اسم_الصندوق}، وإلى تقارير تقييم الأداء والعوائد المحققة عن الفترة ({الفترة})، يرجى التفضل بالعلم بأنه تقرر اعتماد صرف مستحقات سيادتكم (أتعاب / عمولة / مكافأة إدارة الاستثمار) بإجمالي مبلغ وقدره ({المبلغ} ج.م) فقط لا غير ({التفقيط}) بموجب المرجع رقم ({المرجع}).',
                'closing_text' => 'برجاء التكرم بمراجعة البيان وموافقتنا بما يفيد الاستلام والتسوية في الدفاتر المالية للصندوق.',
                'sort_order' => 5,
            ],
            [
                'key' => 'chartered_accountant',
                'category' => 'external_experts',
                'name' => 'خطاب صرف أتعاب / مكافآت المحاسب القانوني ومراقب الحسابات',
                'title' => 'خطاب اعتماد وصرف أتعاب المحاسب القانوني',
                'addressee' => 'السيد الأستاذ المحاسب القانوني / {المستفيد} — مراقب حسابات الصندوق،،',
                'subject_line' => 'بشأن صرف أتعاب المراجعة والاعتماد المالي عن الفترة ({الفترة})',
                'preamble_text' => 'تحية طيبة وبعد،،، يتشرف {اسم_الصندوق} ({القرار}) بإخطار سيادتكم باعتماد صرف أتعاب المراجعة الدورية وإعداد القوائم والتقارير المالية عن الفترة ({الفترة}) بمبلغ إجمالي وقدره ({المبلغ} ج.م) ({التفقيط})، وذلك بموجب المستند المرجعي رقم ({المرجع}) وتنفيذاً لقرار الجمعية العمومية / مجلس الإدارة.',
                'closing_text' => 'مع خالص الشكر والتقدير لجهود سيادتكم في إحكام الرقابة المالية وحماية أموال الصندوق.',
                'sort_order' => 6,
            ],
            [
                'key' => 'actuary_expert',
                'category' => 'external_experts',
                'name' => 'خطاب صرف أتعاب الخبير الاكتواري',
                'title' => 'خطاب اعتماد وصرف أتعاب الخبير الاكتواري',
                'addressee' => 'السيد الأستاذ / {المستفيد} — الخبير الاكتواري للصندوق،،',
                'subject_line' => 'بشأن صرف أتعاب الدراسة الاكتوارية والفحص المالي عن الفترة ({الفترة})',
                'preamble_text' => 'تحية طيبة وبعد،،، بالإشارة إلى أعمال الفحص الاكتواري الدوري وتقييم المركز المالي والتزامات {اسم_الصندوق} تجاه الأعضاء والمقدمة للهيئة العامة للرقابة المالية عن الفترة ({الفترة})، نتشرف بإفادتكم باعتماد صرف الأتعاب والمكافأة المقررة بمبلغ وقدره ({المبلغ} ج.م) فقط لا غير ({التفقيط}) بموجب المرجع ({المرجع}).',
                'closing_text' => 'وتفضلوا بقبول وافر التقدير والاحترام،،،',
                'sort_order' => 7,
            ],
            [
                'key' => 'benefits',
                'category' => 'benefits',
                'name' => 'ديباجة مذكرة وخطاب صرف المزايا التأمينية للأعضاء',
                'title' => 'مذكرة اعتماد وصرف ميزة تأمينية',
                'addressee' => 'السيد الأستاذ / رئيس مجلس إدارة الصندوق الموقر،،',
                'subject_line' => 'بشأن اعتماد وصرف الميزة التأمينية المستحقة للعضو: {المستفيد}',
                'preamble_text' => 'تحية طيبة وبعد،،، بعد مراجعة ملف العضوية وسجل الاشتراكات التاريخي والأجر الوظيفي للعضو ({المستفيد}) وتطبيق القواعد اللائحية المعتمدة لـ{اسم_الصندوق} ({القرار})، نعرض على سيادتكم استحقاق صرف الميزة التأمينية بمبلغ صافي قدره ({المبلغ} ج.م) ({التفقيط})، بعد استيفاء كافة المستندات والمطابقات المالية.',
                'closing_text' => 'برجاء التفضل باعتماد الصرف والتوجيه لإدارة الحسابات والخزينة بإصدار الشيك / التحويل المستحق.',
                'sort_order' => 8,
            ],
            [
                'key' => 'loans',
                'category' => 'loans',
                'name' => 'ديباجة مذكرة وخطاب اعتماد وصرف قروض الأعضاء',
                'title' => 'مذكرة اعتماد وصرف قروض السادة الأعضاء',
                'addressee' => 'السيد الأستاذ / رئيس وأعضاء مجلس الإدارة الموقرين،،',
                'subject_line' => 'بشأن اعتماد وصرف قروض الأعضاء المدرجة بالمذكرة رقم ({المرجع})',
                'preamble_text' => 'تحية طيبة وبعد،،، برجاء التكرم بالنظر والموافقة على اعتماد وصرف القروض الشخصية للسادة الأعضاء المدرجة أسماؤهم وبياناتهم بالجدول أدناه لعدد ({العدد}) قرض بإجمالي مبلغ ({المبلغ} ج.م) ({التفقيط})، وذلك طبقاً لأحكام لائحة النظام الأساسي لـ{اسم_الصندوق} ({القرار}) وفي حدود السقف اللائحي لمحفظة القروض.',
                'closing_text' => 'برجاء التفضل بالاعتماد والتوجيه بإتمام الصرف وتفعيل جدول استقطاع الأقساط الشهرية.',
                'sort_order' => 9,
            ],
        ];
    }

    public static function ensureDefaults(): void
    {
        foreach (self::getDefaultDefinitions() as $def) {
            self::firstOrCreate(
                ['key' => $def['key']],
                [
                    'category' => $def['category'],
                    'name' => $def['name'],
                    'title' => $def['title'],
                    'addressee' => $def['addressee'],
                    'subject_line' => $def['subject_line'],
                    'preamble_text' => $def['preamble_text'],
                    'closing_text' => $def['closing_text'],
                    'default_title' => $def['title'],
                    'default_addressee' => $def['addressee'],
                    'default_subject_line' => $def['subject_line'],
                    'default_preamble_text' => $def['preamble_text'],
                    'default_closing_text' => $def['closing_text'],
                    'is_active' => true,
                    'sort_order' => $def['sort_order'],
                ]
            );
        }
    }

    public static function getActiveOrdered(): Collection
    {
        self::ensureDefaults();

        return self::orderBy('sort_order')->orderBy('id')->get();
    }

    public static function findByKeyOrEnsure(string $key): ?self
    {
        self::ensureDefaults();

        return self::where('key', $key)->where('is_active', true)->first();
    }

    public static function resolveForAllowanceBatch(?string $allowanceName): ?self
    {
        self::ensureDefaults();
        $name = (string) ($allowanceName ?? '');

        $key = match (true) {
            str_contains($name, 'حافز') || str_contains($name, 'حوافز') => 'management_allowances_incentives',
            str_contains($name, 'مرتب') || str_contains($name, 'أجر') || str_contains($name, 'راتب') => 'management_allowances_salaries',
            str_contains($name, 'عمول') => 'management_allowances_commissions',
            default => 'management_allowances_rewards',
        };

        return self::where('key', $key)->where('is_active', true)->first()
            ?? self::where('category', 'management_allowances')->where('is_active', true)->orderBy('sort_order')->first();
    }

    public function renderWithContext(array $context = []): array
    {
        $amountFloat = (float) ($context['amount'] ?? 0);
        $tafqeet = $context['amount_words'] ?? (
            $amountFloat > 0 ? \App\Services\TafqeetService::inWords($amountFloat) : '---'
        );

        $replacements = [
            '{اسم_الصندوق}' => $context['fund_name'] ?? (function_exists('fund_name') ? fund_name() : 'صندوق التأمين الخاص'),
            '{القرار}' => $context['decree'] ?? (function_exists('fund_decree') ? fund_decree() : 'قرار 548 لسنة 1994'),
            '{الفترة}' => (string) ($context['period'] ?? date('m / Y')),
            '{المبلغ}' => number_format($amountFloat, 2),
            '{التفقيط}' => $tafqeet,
            '{المستفيد}' => (string) ($context['beneficiary'] ?? 'المعني بالصرف'),
            '{العدد}' => (string) ($context['count'] ?? '1'),
            '{المرجع}' => (string) ($context['reference'] ?? '---'),
            '{التاريخ}' => (string) ($context['date'] ?? date('Y/m/d')),
            '{البند}' => (string) ($context['item_name'] ?? $this->name),
        ];

        $replaceFn = fn (?string $text) => strtr((string) $text, $replacements);

        return [
            'title' => $replaceFn($this->title),
            'addressee' => $replaceFn($this->addressee),
            'subject_line' => $replaceFn($this->subject_line),
            'preamble_text' => $replaceFn($this->preamble_text),
            'closing_text' => $replaceFn($this->closing_text),
        ];
    }
}

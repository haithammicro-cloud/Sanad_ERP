<?php

namespace Database\Seeders;

use App\Models\SystemTerminology;
use Illuminate\Database\Seeder;

class SystemTerminologySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $terms = [
            // 1. المزايا التأمينية ومكافأة نهاية الخدمة
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.submitted',
                'default_label' => 'قيد المراجعة والتدقيق',
                'context' => 'حالة مطالبة الميزة عند إدخالها من المحاسب وقبل اعتمادها من اللجنة',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.under_review',
                'default_label' => 'تحت الفحص والتدقيق',
                'context' => 'حالة المطالبة أثناء مراجعة المستندات والأجر المعتمد',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.approved',
                'default_label' => 'معتمدة وموافَق عليها',
                'context' => 'حالة المطالبة بعد موافقة واعتماد لجنة الصندوق وقبل صرف الشيك',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid',
                'default_label' => 'تم إصدار الشيك / الصرف',
                'context' => 'الحالة الأساسية للمطالبة بعد تحرير وإصدار الشيك وسند الصرف (وتعرض ديناميكياً حسب حالة الشيك)',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_issued',
                'default_label' => 'تم إصدار الشيك (بالخزينة)',
                'context' => 'شيك المطالبة أو القرض مُحرَّر ومُصدر بالخزينة ولم يُسلَّم للمستفيد بعد',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_handed_over',
                'default_label' => 'تم تسليم الشيك للمستفيد',
                'context' => 'تم تسليم الشيك للمستفيد أو الورثة ولم يُصرَف من البنك بعد',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_cashed',
                'default_label' => 'تم صرف الشيك من البنك',
                'context' => 'تم تحصيل وصرف الشيك فعلياً من البنك وإتمام الدورة بالكامل',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_direct',
                'default_label' => 'مصروفة بتحويل بنكي',
                'context' => 'مطالبة أو قرض منصرف بالتحويل البنكي المباشر أو بدون شيكات ورقية',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.rejected',
                'default_label' => 'مرفوضة',
                'context' => 'حالة المطالبة عند رفضها من لجنة الصندوق مع توثيق الأسباب',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.claim_type.normal',
                'default_label' => 'مطالبة صرف ميزة أساسية',
                'context' => 'نوع المطالبة عند خروج العضو وصرف مستحقاته الاعتيادية',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.claim_type.adjustment',
                'default_label' => 'مطالبة تسوية فروق دراسة اكتوارية',
                'context' => 'نوع المطالبة عند إقرار زيادة أو دراسة جديدة وصرف فروق لمن سبق صرف ميزتهم',
            ],

            // 2. السلف والقروض
            [
                'category' => 'loans',
                'term_key' => 'loans.status.pending',
                'default_label' => 'طلب سلفة قيد المراجعة',
                'context' => 'حالة طلب السلفة المقدم من العضو قبل الفحص والاعتماد',
            ],
            [
                'category' => 'loans',
                'term_key' => 'loans.status.approved',
                'default_label' => 'معتمدة وجاهزة للصرف',
                'context' => 'حالة السلفة بعد موافقة الإدارة وقبل تحرير الشيك',
            ],
            [
                'category' => 'loans',
                'term_key' => 'loans.status.active',
                'default_label' => 'سلفة سارية ومنتظمة',
                'context' => 'حالة السلفة الجارية أثناء فترة الاستقطاع الشهري للأقساط',
            ],
            [
                'category' => 'loans',
                'term_key' => 'loans.status.paid',
                'default_label' => 'مسددة بالكامل',
                'context' => 'حالة السلفة بعد سداد كامل أصلها ومصاريفها الإدارية',
            ],
            [
                'category' => 'loans',
                'term_key' => 'loans.status.overdue',
                'default_label' => 'متعثرة ومتأخرة في السداد',
                'context' => 'حالة السلفة المتأخر في سداد أقساطها الشهرية',
            ],
            [
                'category' => 'loans',
                'term_key' => 'loans.status.cancelled',
                'default_label' => 'ملغاة',
                'context' => 'حالة طلب السلفة الملغى بناء على رغبة العضو أو عدم استيفاء الشروط',
            ],
            [
                'category' => 'loans',
                'term_key' => 'loans.terms.interest',
                'default_label' => 'المصاريف الإدارية / عائد السلفة',
                'context' => 'النسبة المقررة لائحياً كمصاريف إدارية أو عائد استثمار على السلفة',
            ],
            [
                'category' => 'loans',
                'term_key' => 'loans.terms.early_settlement',
                'default_label' => 'السداد المعجل وإعفاء الفائدة',
                'context' => 'تسوية رصيد السلفة المتبقي مع إسقاط عوائد الأشهر المتبقية',
            ],

            // 3. اليومية والقيود المحاسبية
            [
                'category' => 'accounting',
                'term_key' => 'accounting.status.draft',
                'default_label' => 'مسودة قيد',
                'context' => 'قيد اليومية غير المرحل القابل للتعديل والمراجعة',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.status.posted',
                'default_label' => 'مرحل ومقفل محاسبياً',
                'context' => 'قيد اليومية المعتمد المؤثر على ميزان المراجعة ودفتر الأستاذ',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.status.reversed',
                'default_label' => 'ملغى بقيد عكسي رسمي',
                'context' => 'قيد اليومية المصحح بواسطة قيد عكسي رسمي طبقاً لمعايير التدقيق الجنائي',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.entry_types.manual',
                'default_label' => 'قيد يومية يدوي',
                'context' => 'القيد المحاسبي المنشأ يدوياً بواسطة المحاسب',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.entry_types.benefit',
                'default_label' => 'قيد تسوية وصرف ميزة تأمينية',
                'context' => 'القيد الآلي المتولد عند صرف ميزة نهاية الخدمة وتسوية سلف العضو',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.entry_types.loan',
                'default_label' => 'قيد منح وصرف سلفة',
                'context' => 'القيد الآلي المتولد عند صرف سلفة لأحد أعضاء الصندوق',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.entry_types.subscription',
                'default_label' => 'قيد تحصيل اشتراكات شهرية',
                'context' => 'القيد الآلي المتولد عند ترحيل حزمة الاشتراكات الشهرية المحصلة',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.entry_types.opening',
                'default_label' => 'قيد أرصدة افتتاحية',
                'context' => 'قيد إثبات أرصدة الحسابات في بداية السنة المالية',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.entry_types.closing',
                'default_label' => 'قيد إقفال دوري / سنوي',
                'context' => 'قيد إقفال الإيرادات والمصروفات في نهاية الفترة المالية',
            ],
            [
                'category' => 'accounting',
                'term_key' => 'accounting.management_allowances',
                'default_label' => 'بدلات ومكافآت إدارة الصندوق',
                'context' => 'مسمى وحدة وشاشة وقوائم بدلات ومكافآت القائمين على إدارة الصندوق',
            ],

            // 4. الأعضاء والاشتراكات
            [
                'category' => 'members',
                'term_key' => 'members.status.active',
                'default_label' => 'عضو عامل نشط',
                'context' => 'العضو المسدد للاشتراكات بانتظام والمسجل على قوة الصندوق',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.status.retired',
                'default_label' => 'عضو متقاعد (خرج للمعاش)',
                'context' => 'العضو المنتهية خدمته لبلوغ سن التقاعد القانوني',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.status.deceased',
                'default_label' => 'متوفى أثناء الخدمة',
                'context' => 'العضو المتوفى والذي يُصرف استحقاقه لورثته الشرعيين',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.status.resigned',
                'default_label' => 'مستقيل أو منتهية خدمته',
                'context' => 'العضو المنتهية عضويته بالاستقالة أو الفصل مع استحقاق الرد اللائحي',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.status.seconded',
                'default_label' => 'معار أو بإجازة بدون مرتب',
                'context' => 'العضو في فترة إعارة خارجية أو إجازة خاصة بدون مرتب',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.terms.membership_number',
                'default_label' => 'رقم عضوية الصندوق',
                'context' => 'الرقم التسلسلي لملف العضو بسجلات الصندوق',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.terms.basic_salary',
                'default_label' => 'الأجر الأساسي / المعتمد',
                'context' => 'الأجر الوظيفي المعتمد الذي تحسب عليه نسب الاشتراكات ومكافأة نهاية الخدمة',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.terms.actual_service',
                'default_label' => 'مدة الاشتراك الفعلي بالصندوق',
                'context' => 'السنوات والشهور المحسوبة من تاريخ الانضمام الفعلي للصندوق وحتى تاريخ الخروج',
            ],
            [
                'category' => 'members',
                'term_key' => 'members.terms.previous_service',
                'default_label' => 'مدة الخدمة السابقة للمؤسسين (قبل 1994)',
                'context' => 'السنوات والشهور الاعتبارية للمؤسسين قبل تاريخ إنشاء الصندوق (1994/06/01)',
            ],

            // 5. محفظة الشيكات والبنوك
            [
                'category' => 'checks',
                'term_key' => 'checks.status.available',
                'default_label' => 'شيك أبيض متاح بالدفتر',
                'context' => 'ورقة شيك مسجلة بالدفتر ومتاحة للتحرير والصرف',
            ],
            [
                'category' => 'checks',
                'term_key' => 'checks.status.issued',
                'default_label' => 'محرر وجاهز للتسليم',
                'context' => 'شيك تم تحرير بياناته وتوقيعه ولم يسلم للمستفيد بعد',
            ],
            [
                'category' => 'checks',
                'term_key' => 'checks.status.handed_over',
                'default_label' => 'تم تسليمه للمستفيد',
                'context' => 'شيك استلمه العضو أو المستفيد بإيصال رسمي',
            ],
            [
                'category' => 'checks',
                'term_key' => 'checks.status.cashed',
                'default_label' => 'تم صرفه من البنك',
                'context' => 'شيك تم خصمه من الحساب البنكي وظهر في كشف الحساب',
            ],
            [
                'category' => 'checks',
                'term_key' => 'checks.status.cancelled',
                'default_label' => 'ملغى رسمياً',
                'context' => 'شيك تم إلغاؤه لأي سبب وتوثيق سبب الإلغاء',
            ],

            // 6. مصطلحات وأزرار عامة
            [
                'category' => 'common',
                'term_key' => 'common.save',
                'default_label' => 'حفظ التعديلات',
                'context' => 'الزر الأساسي لحفظ التعديلات في شاشات ونماذج النظام',
            ],
            [
                'category' => 'common',
                'term_key' => 'common.confirm',
                'default_label' => 'تأكيد العملية',
                'context' => 'زر تأكيد القرارات والاعتمادات الرسمية',
            ],
            [
                'category' => 'common',
                'term_key' => 'common.cancel',
                'default_label' => 'إلغاء الأمر',
                'context' => 'زر التراجع أو إلغاء الإجراء الحالي',
            ],
            [
                'category' => 'common',
                'term_key' => 'common.audit_trail',
                'default_label' => 'مسار التدقيق الجنائي المالي',
                'context' => 'سجل التدقيق والتتبع الرقمي لكافة العمليات المالية والإدارية',
            ],
        ];

        foreach ($terms as $term) {
            SystemTerminology::updateOrCreate(
                ['term_key' => $term['term_key']],
                $term
            );
        }

        $this->seedNavigationTerms();
    }

    /**
     * بذر وتثبيت كافة عناوين القوائم والأقسام من config/navigation.php
     */
    protected function seedNavigationTerms(): void
    {
        $menu = config('navigation.menu', []);

        foreach ($menu as $section) {
            if (! empty($section['term_key'])) {
                SystemTerminology::updateOrCreate(
                    ['term_key' => $section['term_key']],
                    [
                        'category' => 'navigation',
                        'default_label' => $section['title'],
                        'context' => 'عنوان القسم الرئيسي بالقوائم: ' . $section['title'],
                    ]
                );
            }

            if (! empty($section['children'])) {
                foreach ($section['children'] as $child) {
                    if (! empty($child['term_key'])) {
                        SystemTerminology::updateOrCreate(
                            ['term_key' => $child['term_key']],
                            [
                                'category' => 'navigation',
                                'default_label' => $child['title'],
                                'context' => 'عنصر قائمة: ' . $child['title'] . ' (ضمن قسم ' . $section['title'] . ')',
                            ]
                        );
                    }
                }
            }
        }
    }
}

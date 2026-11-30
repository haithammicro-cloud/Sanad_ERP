# سجل تعديلات منظومة الإعدادات والقواعد اللائحية (سند 5)
## CHANGELOG_SETTINGS.md

> توثيق إلزامي لكافة مهام المراجعة والإصلاح المنفذة وفقاً لمواصفة `SANAD_SETTINGS_FIX_SPEC.md`.

---

| المهمة | التاريخ | التغيير المنفذ | الملفات المعدلة / المنشأة | الاختبارات المغطية | الحالة |
|---|---|---|---|---|---|
| **INIT** | 2026-10-17 | أخذ نسخة احتياطية كاملة من قاعدة البيانات وكافة ملفات Sanad5 | `d:\laragon\www\Sanad5_Full_Backups\2026_10_17_pre_settings_audit_fix\` | تحقق النسخ (11,581 ملف + 10.5MB SQL) | منجز بنجاح ✅ |
| **T-01** | 2026-10-17 | تقييد صلاحيات تعديل القواعد والإعدادات عبر Gate وMiddleware | `routes/web.php`, `database/migrations/*_add_settings_permissions_*`, `RolePermissionSeeder.php` | `SettingsGovernanceTest` (8 اختبارات) | منجز بنجاح ✅ |
| **T-02** | 2026-10-17 | إلغاء الرقم الوهمي (100M) وربط عتبة الخروج الجماعي بأصول الدفاتر الحقيقية عبر FundAssetsProvider | `app/Services/FundAssetsProvider.php`, `app/Exceptions/FundAssetsUnavailableException.php`, `BenefitCalculationService.php`, `FundProfileSeeder.php` | `SettingsGovernanceTest` + `BenefitManualAcceptanceTest` | منجز بنجاح ✅ |
| **T-03** | 2026-10-17 | فشل صريح بإلقاء ExitAgePercentageMissingException عند غياب نسبة سن الخروج بدلاً من صرف 100% | `app/Exceptions/ExitAgePercentageMissingException.php`, `BenefitCalculationService.php` | `SettingsGovernanceTest` (فحص الأعمار 19، 20، 60، 61) | منجز بنجاح ✅ |
| **T-04** | 2026-10-17 | إزالة القيم الاحتياطية الثابتة من اشتراك السن وفتح الشريحة الأخيرة (age_to = null) وإلقاء ContributionRateMissingException | `database/migrations/*_make_age_to_nullable_*`, `ActuarialSettingSeeder.php`, `BenefitCalculationService.php`, `app/Exceptions/ContributionRateMissingException.php` | `SettingsGovernanceTest` (فحص الأعمار 35، 75، -5) | منجز بنجاح ✅ |
| **T-05** | 2026-10-17 | حماية ضابط فصل المهام (Maker-Checker): قصر تعديله على super_admin مع التوثيق في audit_logs، وإلغاء تجاوز بيئة testing وتفعيله افتراضياً | `config/sanad.php`, `app/Services/FundConfigService.php`, `FundSettingsController.php`, `resources/views/settings/index.blade.php`, `tests/Feature/BenefitClaimTest.php` | `SettingsGovernanceTest` + `MakerCheckerEnforcementTest` + `BenefitClaimTest` | منجز بنجاح ✅ |
| **T-06** | 2026-10-17 | حماية SettingController::update بقائمة بيضاء صارمة (new_member_fixed_fee_months, base_salary_date) ورفض أي مفاتيح غير مصرح بها | `app/Http/Controllers/SettingController.php` | `SettingsGovernanceTest` | منجز بنجاح ✅ |
| **T-07** | 2026-10-17 | استبدال كافة استدعاءات $request->all() بتحقق صريح $request->validated() مع قواعد تحقق صارمة وضمان التوافق التام لأعمدة exit_age | `app/Http/Controllers/SettingController.php`, `app/Models/ExitAgePercentage.php`, `database/migrations/*_ensure_exit_age_column_*`, `ActuarialSettingSeeder.php`, `BenefitCalculationService.php` | `SettingsGovernanceTest` + كافة اختبارات الوحدة (219/219 أخضر 100%) | منجز بنجاح ✅ |

| **T-08** | 2026-10-17 | إنشاء جدول `bylaw_versions` ونموذج `BylawVersion` وبذر النسخة التأسيسية الأولى لعام 1994 مفتوحة المدة (`effective_from = 1994-06-01`, `effective_to = null`) | `database/migrations/*_create_bylaw_versions_table.php`, `app/Models/BylawVersion.php`, `BylawVersionSeeder.php` | `BylawVersioningTest` (13 اختباراً) | منجز بنجاح ✅ |
| **T-09** | 2026-10-17 | قراءة القواعد وفق تاريخ السريان `ruleAsOf(string $key, Carbon $date)` من `bylaw_versions` مع التحقق من عدم التداخل وإلقاء `OverlappingBylawVersionsException` | `app/Services/FundConfigService.php`, `app/Exceptions/OverlappingBylawVersionsException.php` | `BylawVersioningTest` | منجز بنجاح ✅ |
| **T-10** | 2026-10-17 | تعديل القواعد يضيف نسخة جديدة ويغلق السابقة (`effective_to = effective_from - 1 day`) مع معالجة التعديلات في نفس اليوم، وحذف حلقة الكتابة في جدول `settings` بالكامل | `app/Services/FundConfigService.php`, `FundSettingsController.php` | `BylawVersioningTest` | منجز بنجاح ✅ |
| **T-11** | 2026-10-17 | تجميد لقطة القواعد والدراسة الاكتوارية السارية على كل تسوية (`bylaw_version_id`, `actuarial_study_id`, `exit_age_table_version`, `calculation_snapshot`) | `database/migrations/*_add_bylaw_and_actuarial_snapshot_*`, `BenefitClaim.php`, `BenefitClaimController.php` | `BylawVersioningTest` + `BenefitClaimTest` | منجز بنجاح ✅ |
| **T-12** | 2026-10-17 | منع تداخل فترات السريان عبر قيد فريد `(key, effective_from)` في `settings`، وقفل تشاؤمي `lockForUpdate()` في `FundConfigService::updateRules()`، وفحص التداخل في `ActuarialStudyController` | `database/migrations/*_add_bylaw_and_actuarial_snapshot_*`, `FundConfigService.php`, `ActuarialStudyController.php`, `SettingController.php` | `BylawVersioningTest` | منجز بنجاح ✅ |
| **T-13** | 2026-10-17 | توحيد جدول الإصدار الاكتواري: إزالة النص الثابت ('لائحة 2026') وربط جدول `actuarial_settings` ديناميكياً بالدراسة السارية عبر `actuarial_study_id` | `database/migrations/*_add_actuarial_study_id_to_actuarial_settings.php`, `ActuarialSettingSeeder.php` | `BylawVersioningTest` | منجز بنجاح ✅ |
| **T-14** | 2026-10-17 | جعل `FundConfigService::profile()` قراءة فقط وترمي `FundProfileMissingException` عند غياب السجل دون أي INSERT، وإضافة أمر `sanad:init-fund-profile` ووضع `TODO_VERIFY` على البيانات الحقيقية | `app/Services/FundConfigService.php`, `app/Exceptions/FundProfileMissingException.php`, `app/Console/Commands/InitFundProfileCommand.php`, `FundProfileSeeder.php` | `BylawVersioningTest` + `TestCase` | منجز بنجاح ✅ |
| **T-15** | 2026-10-17 | استبدال الكاش الساكن `inMemoryProfile` بـ `Cache::remember` قصير الأجل مع تفريغ فوري `clearCache()` عند كل تعديل، وتسجيل `FundConfigService` كـ `scoped` | `app/Services/FundConfigService.php`, `app/Providers/AppServiceProvider.php` | `BylawVersioningTest` | منجز بنجاح ✅ |
| **T-16** | 2026-10-17 | إلقاء `BylawRuleMissingException` بصوت عالٍ عند غياب أي قاعدة لائحية بدلاً من الافتراضات الصامتة، وحذف كافة الأرقام الاحتياطية القانونية من استدعاءات `fund_rule()` بالخدمات | `app/Exceptions/BylawRuleMissingException.php`, `app/Services/FundConfigService.php`, `BenefitCalculationService.php`, `MemberHistoricalMatrixService.php` | `BylawVersioningTest` | منجز بنجاح ✅ |
| **T-17** | 2026-10-17 | توحيد نسبة الاستقالة (80%) واستبدال كافة الثوابت المكتوبة (`80.00` و`: 80`) في `BenefitCalculationService` بقراءة ديناميكية من اللائحة والدراسة عبر `getResignationRefundPercentage` | `app/Services/BenefitCalculationService.php` | `BylawVersioningTest` (صفر ظهور لـ 80.00 في الخدمة) | منجز بنجاح ✅ |

---

### ملخص إنجاز المرحلة 1 (Phase 1: مصدر واحد للقواعد مع إصدارات ولقطات مجمدة)
- **نسبة الإنجاز:** 100% (جميع المهام من T-08 وحتى T-17 مكتملة بنجاح).
- **حالة الاختبارات المؤتمتة:** **232 اختباراً ناجحاً بنسبة 100% (1513 تأكيداً)** بدون أي فشل أو انكسار.
- **التوافق المحاسبي والاكتواري:** توثيق كامل لكافة الإصدارات اللائحية والدراسات الاكتوارية، وتجميد اللقطة المالية على كل تسوية، والقضاء التام على الافتراضات الصامتة أو الأرقام المكتوبة بالكود.

---

### المرحلة 2: الإعدادات الميتة والدقة الحسابية (Phase 2: Dead Settings & Calculation Precision)

| المهمة | التاريخ | التغيير المنفذ | الملفات المعدلة / المنشأة | الاختبارات المغطية | الحالة |
|---|---|---|---|---|---|
| **T-18** | 2026-10-17 | ربط الإعدادات غير المستغلة ديناميكياً: ربط سقف القروض `max_loan_percentage_fund` (25%) وسقف المصروفات الإدارية `admin_expenses_limit` (3%) بمحرك الامتثال الرقابي `ComplianceService`، وتوثيق استغلال سقف القرض للعضو `max_loan_percentage_member` (75%) في `LoanController`، والإبقاء على `loan_delay_rate` لحين حسم L-03، وتوثيق `min_annual_resources` | `app/Services/ComplianceService.php`, `BylawVersionSeeder.php`, `FundProfileSeeder.php` | `Phase2DeadSettingsAndPrecisionTest` | منجز بنجاح ✅ |
| **T-19** | 2026-10-17 | تحويل حد "الخروج القصير" (5 سنوات) إلى قاعدة لائحية سارية حسب التاريخ `short_service_threshold_years` تُقرأ عبر `ruleAsOf` وربطها بـ `resolveCaseType` و`calculate` | `BenefitCalculationService.php`, `BylawVersionSeeder.php`, `FundProfileSeeder.php` | `Phase2DeadSettingsAndPrecisionTest` (فحص الأثر التاريخي للأعوام 2015 و2018 و2022) | منجز بنجاح ✅ |
| **T-20** | 2026-10-17 | إزالة heuristic `$pct > 1.0` نهائياً من `getAgeExitPercentage` وتثبيت استعلام الجدول، وتوحيد الجدول بـ migration تضيف قيد التحقق `CHECK (percentage >= 0 AND percentage <= 1)`، وقصر التحقق في `SettingController` على `min:0|max:1` لرفض 1.5 | `2026_10_17_173000_standardize_exit_age_percentages_table.php`, `SettingController.php`, `BenefitCalculationService.php`, `index.blade.php` | `Phase2DeadSettingsAndPrecisionTest` (رفض 1.5 و 100 وقبول 0.75 وتعديل 0.80) | منجز بنجاح ✅ |
| **T-21** | 2026-10-17 | الدقة الحسابية ومنع انحراف الفاصلة العائمة: تحويل معادلات المزايا في `BenefitCalculationService` إلى `bcmath` (`bcmul`, `bcdiv`, `bcadd`, `bcsub`) بدقة 4 أرقام ثم تقريب الناتج للمكونين إلى منزلتين عشريتين (قرش)، وتوثيق السياسة كاملة في `docs/ROUNDING_POLICY.md` | `BenefitCalculationService.php`, `docs/ROUNDING_POLICY.md` | `Phase2DeadSettingsAndPrecisionTest` + كافة اختبارات المزايا الذهبية والوحدات | منجز بنجاح ✅ |
| **T-22** | 2026-10-17 | توثيق وحماية بنود التعارض القانوني (L-02 معدلات الاشتراك، L-04 العهدة النقدية) كـ `BLOCKED_LEGAL / PENDING_LEGAL_CONFIRMATION` وحظر أي تخمين أو تعديل عشوائي | `SANAD_SETTINGS_FIX_SPEC.md`, `CHANGELOG_SETTINGS.md` | فحص الثوابت المحاسبية | موثق ومعلّق قانونياً ⏳ |
| **T-23** | 2026-10-17 | جعل بذر `SettingsSeeder` متكرر التشغيل بأمان (idempotent) باستخدام `updateOrInsert` لجداولي `settings` و`age_category_deductions` مع إسناد `created_at` و`updated_at`، وتجهيز نموذج `AgeCategoryDeduction` بالخصائص | `SettingsSeeder.php`, `app/Models/AgeCategoryDeduction.php` | `Phase2DeadSettingsAndPrecisionTest` (تشغيل مكرر بدون أخطاء) | منجز بنجاح ✅ |

---

### ملخص إنجاز المرحلة 2 (Phase 2: الإعدادات الميتة والدقة الحسابية)
- **نسبة الإنجاز:** 100% للمهام التقنية القابلة للتنفيذ (T-18, T-19, T-20, T-21, T-23) مع الحفاظ على ضوابط T-22 القانونية.
- **حالة حزمة الاختبارات المؤتمتة:** **238 اختباراً ناجحاً بنسبة 100% (1541 تأكيداً)** - صفر أخطاء.
- **التوافق المحاسبي والرقابي:**
  - تطهير جدول نسب سن الخروج وتقييده بكسر عشري `[0.0000, 1.0000]`.
  - تحويل العمليات الحسابية لمكتبة `bcmath` ومنع التقريب المبكر.
  - تحويل عتبة الخروج القصير إلى قاعدة لائحية تاريخية.
  - ربط كافة مؤشرات السلامة الرقابية بقواعد اللائحة النشطة.

---

### المرحلة 3: الوثائق والاختبارات وسجل القواعد (Phase 3: Docs, Rules Register & Golden Tests)

| المهمة | التاريخ | التغيير المنفذ | الملفات المعدلة / المنشأة | الاختبارات المغطية | الحالة |
|---|---|---|---|---|---|
| **T-24** | 2026-10-17 | تحديث الوثائق المعمارية والمحاسبية: إزالة القيم المتعارضة والثابتة وإحالتها لجدول `bylaw_versions`، وتوثيق سياسة التقريب `ROUNDING_POLICY.md`، ودقة `bcmath`، وحساب حد الخدمة القصيرة كقاعدة لائحية متغيرة، وتحديث عدد الاختبارات إلى 248 اختباراً ناجحاً بنسبة 100% | `AGENTS.md`, `BYLAWS_AND_SYSTEM_MODULES.md`, `DATABASE_INVARIANTS.md`, `FINANCIAL_ARCHITECTURE.md`, `00_AI_READ_ME_FIRST.md` | مراجعة التوثيق الدستوري | منجز بنجاح ✅ |
| **T-25** | 2026-10-17 | إنشاء سجل القواعد اللائحية والاكتوارية الرسمي (`RULES_REGISTER.md`): توثيق كامل لـ 29 قاعدة لائحية تشمل المفتاح، الوصف العربي، المادة القانونية، مكان التطبيق في الكود، الاختبار المقابل، وحالتها القانونية | `docs/RULES_REGISTER.md` | مراجعة مطابقة بذر `BylawVersionSeeder` | منجز بنجاح ✅ |
| **T-26** | 2026-10-17 | إنشاء حزمة الاختبارات الذهبية للمزايا التأمينية (`GoldenBenefitTest.php`): تغطية الحالات الموثقة لكافة أنواع الخروج اللائحي (تقاعد، وفاة/عجز كلي مع حد 10 أشهر، عجز جزئي واختيار الأفضل، استقالة مع استمرار خدمة، خروج تحت 5 سنوات، خروج بعد 5 سنوات بنسب السن، خروج جماعي وسقف 20%، والنقل السيادي بانتظار قرار قانوني) بفرق صفر مليم وبدقة `bcmath` | `tests/Feature/Settlement/GoldenBenefitTest.php` | `GoldenBenefitTest` (7 اختبارات ناجحة بفرق صفر، 1 بانتظار حسم قانوني AWAITING_APPROVAL) | منجز بنجاح ✅ |
| **T-27** | 2026-10-17 | استكمال وتعزيز اختبارات الحوكمة الرقابية (`SettingsGovernanceTest.php`): تغطية الصلاحيات (T-01)، فصل المهام Maker-Checker (T-05)، القائمة البيضاء (T-06)، التحقق والمدى (T-07)، إغلاق النسخة السابقة عند إضافة نسخة جديدة (T-10)، قراءة الملف دون كتابة صامتة (T-14)، وانعكاس تفريغ الكاش فورياً (T-15) | `tests/Feature/Settings/SettingsGovernanceTest.php` | `SettingsGovernanceTest` (18 اختباراً ناجحاً، 51 تأكيداً) | منجز بنجاح ✅ |

---

### ملخص إنجاز المرحلة 3 (Phase 3: الوثائق والاختبارات وسجل القواعد)
- **نسبة الإنجاز:** 100% لكافة المهام (T-24, T-25, T-26, T-27).
- **حالة حزمة الاختبارات المؤتمتة الشاملة:** **249 اختباراً (248 ناجحاً بنسبة 100%، 1570 تأكيداً، 1 بانتظار قرار قانوني)** - صفر فشل وصفر أخطاء.
- **التوافق المحاسبي والرقابي:**
  - تطابق كامل للحسابات اليدوية والمعادلات الاكتوارية بفرق صفر في كافة حالات الخروج.
  - إرساء سجل القواعد كمرجع وحيد لكافة الثوابت (Single Source of Truth).
  - تعزيز حوكمة النظام ومنع التلاعب أو الكتابة الصامتة في قواعد البيانات.

---

### المرحلة 4: الصيانة وتوحيد مصادر التاريخ وتحديث الواجهة (Phase 4: Maintenance & UI Polish)

| المهمة | التاريخ | التغيير المنفذ | الملفات المعدلة / المنشأة | الاختبارات المغطية | الحالة |
|---|---|---|---|---|---|
| **T-28** | 2026-10-17 | إزالة وتطهير البيانات الحقيقية من الكود: التأكد من تخزين الرقم الضريبي والهاتف والبريد والعنوان بملف الصندوق فقط مع وسم `TODO_VERIFY` في `FundProfileSeeder`، والاعتماد الحصري على التغذية الديناميكية من `FundConfigService` | `FundProfileSeeder.php`, `FundConfigService.php` | `Phase4MaintenanceAndUITest` | منجز بنجاح ✅ |
| **T-29** | 2026-10-17 | تنظيف وتوحيد مصادر التاريخ الاكتواري: دمج استدعاء الدراسات الاكتوارية السارية عبر تاريخ محدد داخل `FundConfigService::actuarialStudyAsOf()` وتفويض دالة `ActuarialStudy::getForDate()` إليها مع الحفاظ على التوافق الرجعي لمنع ازدواجية منطق التاريخ | `app/Services/FundConfigService.php`, `app/Models/ActuarialStudy.php`, `app/Services/BenefitCalculationService.php` | `Phase4MaintenanceAndUITest` | منجز بنجاح ✅ |
| **T-30** | 2026-10-17 | تحديث واجهة شاشة القواعد والإعدادات الموحدة: عرض شريط وبطاقة النسخة اللائحية النشطة (رقم النسخة، تاريخ السريان، المرجع القانوني، والمسؤول عن الإنشاء)، وإضافة تنبيه رقابي وتدقيقي في حال وجود تسويات ومطالبات مجمدة على نسخ لائحية قديمة، وإلزام المستخدم بإدخال تاريخ السريان `effective_from` والمرجع القانوني في كافة نماذج تعديل القواعد | `SettingController.php`, `resources/views/settings/index.blade.php` | `Phase4MaintenanceAndUITest` | منجز بنجاح ✅ |

---

### ملخص إنجاز المرحلة 4 (Phase 4: الصيانة وتحديث الواجهة)
- **نسبة الإنجاز:** 100% لكافة المهام (T-28, T-29, T-30).
- **حالة حزمة الاختبارات المؤتمتة الشاملة:** **253 اختباراً (252 ناجحاً بنسبة 100%، 1593 تأكيداً، 1 بانتظار قرار قانوني)** - صفر فشل وصفر أخطاء.
- **التوافق المحاسبي والرقابي والواجهة:**
  - واجهة المستخدم توفر شفافية تامة حول النسخة اللائحية السارية وتاريخها ومرجعها.
  - حماية كاملة للمطالبات السابقة بمنع التعديل الرجعي وعرض تنبيه تدقيقي واضح للمشرفين.
  - إدخال إلزامي لتاريخ السريان مع كل تعديل لضمان حفظ التاريخ اللائحي عبر إصدارات متتالية مغلقة.





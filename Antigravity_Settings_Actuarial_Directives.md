---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
scope: "settings section + actuarial study configuration (sources of truth, editors, workflow, tab organization) + general settings section (sandbox, restore, dead tables, routes, defaults)"
standalone: true
related: "Antigravity_Implementation_Directives.md  (AUTH-08 cross-reference only — do NOT merge backlogs)"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 24
severity: "6 P0 · 11 P1 · 7 P2   (SET-01..12 + SG-01..12)"
canonical_test_baseline: "312 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Settings & Actuarial Configuration Directives for Antigravity
# توجيهات قسم الإعدادات وإعداد الدراسة الاكتوارية — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة قسم الإعدادات وإعداد الدراسة الاكتوارية: مصادر الحقيقة، المحرّرات المتعددة، آلية العمل (Workflow)، تنظيم التبويبات، وتقليل الأخطاء الصامتة بلا المساس بالنتيجة النهائية للحسابات.
> **مستقل تماماً:** لا يحتاج قراءة ملفات الموجات. المرجع الوحيد لـ AUTH-08 هو إشارة تقاطعية (§6) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي صرف قائم. الهدف تصحيح المصادر والواجهة والتحقق، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

هذه الملاحظات مستخلَصة بمراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه):

| المسار | ما يكشفه |
|---|---|
| `app/Services/FundConfigService.php:271-393` | `versionAsOf` (يرمي تداخل) · `actuarialStudyAsOf` (is_active + تاريخ) · `ruleAsOf` (bylaw_versions → FundProfile → `defaultBylawRules`) |
| `app/Services/BenefitCalculationService.php:27-33,308-309,507,527` | يقرأ: دراسة-أو-قاعدة للاستقالة · عوامل الخدمة · `exit_age_percentages` · `contribution_rates` |
| `app/Services/LoanInstallmentService.php:186-188` | يأخذ **آخر دراسة `is_active` بترتيب study_number بلا فلترة تاريخ** |
| `app/Models/Member.php:177` · `app/Http/Controllers/SubscriptionEnrollmentController.php:54` | نسب الاشتراك الفعلية من جدول `contribution_rates` لا من دراسة |
| `app/Models/ActuarialStudy.php:91,108` | `getMemberContributionRateForAge` / `getSecondmentContributionRateForAge` — **غير مستخدمتين** |
| `app/Http/Controllers/ActuarialStudyController.php:57-228` | المحرّر الكامل (صفحة `show` بـ6 تبويبات) |
| `app/Http/Controllers/SettingController.php:268-368` | المحرّر المختصر (مودال تبويب الإعدادات) |
| `app/Http/Controllers/FundSettingsController.php:75-203` | `updateRules` + نسخ 8 مفاتيح قروض إلى جدول `settings` |
| `resources/views/settings/index.blade.php:361-397` | 7 تبويبات إعدادات مرقّمة |
| `resources/views/settings/tabs/actuarial-studies.blade.php` | جدول مضمّن + مودال إضافة + مودال "تعديل سريع" |
| `resources/views/actuarial_studies/show.blade.php:66-97,363-430` | 6 تبويبات ملف شامل + حقول نسب الاشتراكات/الإعارات |

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase A (P0) ← Phase B (P1) ← Phase C (P2). لا قفز.
2. **معرّف واحد = commit واحد** برسالة `fix(set-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف، ثم `php artisan test` كاملاً. أي كسر = رجوع فوري.
4. **ثبات النتيجة:** أي إصلاح يمسّ مصدر قيمة مالية يجب أن يُثبت أن ناتج `BenefitCalculationService` و`LoanInstallmentService` **لم يتغيّر** للسيناريوهات المرجعية (استخدم الاختبارات القائمة: `BenefitManualAcceptanceTest`، `SettingsGovernanceTest`، `DynamicFundConfigurationTest`، `BylawVersioningTest`).
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة أدناه إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا `Opencode_Review_Wave2/3.md`، ولا `Antigravity_Implementation_Directives.md`. هذا الملف مستقل.
7. **لا تُغيّر migrations قديمة** — أي عمود/قيد جديد عبر migration جديد فقط.
8. **محميات §7 مُلزمة حرفياً.**

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — 3 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| SET-01 | P0 | حقول ميتة: `member_rate_*`/`secondment_rate_*` تُحرَّر ولا تُقرأ |
| SET-02 | P0 | ازدواج مصادر الحقيقة للقيمة اللائحية الواحدة (3 مخازن) |
| SET-04 | P0 | تناقض `is_active`/التاريخ: القسط يقرأ "آخر دراسة نشطة" بلا تاريخ |

### Phase B — هذا الأسبوع (P1) — 5 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| SET-03 | P1 | محرّران لنفس السجل + تحقق متباين (`after_or_equal` مفقود، `is_active` عند الإنشاء) |
| SET-05 | P1 | تعدّد الدراسات `is_active=true` بلا قيد + اختيار صامت |
| SET-06 | P1 | `ruleAsOf` قد يرجع صامتاً افتراضات 1994 عند غياب المفتاح |
| SET-07 | P1 | تنظيم التبويبات: مخطّطان مرقّمان متداخلان (7 إعدادات مقابل 6 ملف) |
| SET-08 | P1 | لا تسلسل مراحل (مسودة→مراجعة→اعتماد→نشر) للدراسة |

### Phase C — هذا الشهر (P2) — 4 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| SET-09 | P2 | شارة "اللائحة الحالية" تعتمد `effective_to` وحده |
| SET-10 | P2 | `study_number` يدوي بلا `SequenceService` |
| SET-11 | P2 | زرّا حفظ مكرّران + مودعان متوازيان للدراسة |
| SET-12 | P2 | منطق منع التداخل مكرّر في 4 مواضع |

### ملحق §2 — ملاحظات الإعدادات العامة (SG) — 12 ملاحظة

> تفصيلها الكامل في **§9 الملحق**. الترتيب الإلزامي: تُعالج بحسب الـPhase (A←B←C) بالتزامن مع نظيراتها من SET.

| ID | Sev | Phase | النطاق المختصر |
|---|---|---|---|
| SG-01 | P0 | A | زر "تفريغ الإعدادات" يمحو بيانات الإنتاج عبر `--force` بلا نسخة/اعتماد |
| SG-02 | P0 | A | "استعادة" تُعيد قيم البذر (Seeder) لا بيانات المستخدم + نجاح كاذب |
| SG-03 | P0 | A | `contribution_rates` الحيّ بلا واجهة تحرير، و`secondment_rates` يُحرَّر ولا يُقرأ |
| SG-04 | P1 | B | السجل المرجعي ملف ثابت في `public/` (مكشوف + قديم + غير مُولَّد) |
| SG-05 | P1 | B | تعديل "رسوم العضوية" مكسور: مسار PUT غير معرّف و`updateMembershipFee` غير مربوط |
| SG-06 | P1 | B | لا تاريخ سريان/تدقيق للجداول المستقلة (نسب، رسوم، سن خروج، إعارات) |
| SG-07 | P1 | B | قيم افتراضية متضاربة بين الواجهة والسجل القانوني (10 ≠ 3، 500 ≠ 100، 10000 ≠ 500) |
| SG-08 | P1 | B | مسارات النسخ بلا `can:` + استعادة SQL حرّ بلا نسخة أمان قبله |
| SG-09 | P1 | B | مصادر الكتابة-فقط الأخرى (`age_category_deductions` + الأرشيف العام) |
| SG-10 | P2 | C | مسار `membership-fees` بلا `->name()` → روابط مكتوبة يدوياً |
| SG-11 | P2 | C | "قفل الإعدادات" عميل فقط (وهم أمان) |
| SG-12 | P2 | C | مسارات الهيكل التنظيمي بلا صلاحيات + `destroy` يحذف عقوداً (تقاطع AUTH) |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### SET-01 — P0 — حقول النسب "الميتة" في الملف الشامل تُضلّل المستخدم
- **status:** done
- **Problem (ar):** الملف الشامل (`actuarial_studies/show.blade.php:363-430`) يعرض ويُرسل حقول `member_rate_*` (نسب اشتراك الأعضاء) و`secondment_rate_*` (نسب الإعارات)، والمتحكّم يتحقق منها ويخزّنها (`ActuarialStudyController.php:79-88,158-167`). لكن الدالتين الوحيدتين اللتين تقرآنها — `getMemberContributionRateForAge` / `getSecondmentContributionRateForAge` (`ActuarialStudy.php:91,108`) — **لا تُستدعيان من أي مكان في المشروع**. الحساب الفعلي يقرأ `contribution_rates` (`Member.php:177`, `BenefitCalculationService.php:527`) و`secondment_rates`. النتيجة: المستخدم يعدّل نسبة جوهرية ولا أثر لها.
- **Evidence:** `grep` على `getMemberContributionRateForAge|getSecondmentContributionRateForAge` لا يُرجع أي نداء خارج تعريفهما في النموذج.
- **Fix (choose one, document which):**
  - (A) **إزالة الحقول** من الملف الشامل والمتحكّم (تُدار النسب في تبويب الاشتراكات/الإعارات من جداولها)، مع إبقاء الأعمدة في DB للتوافق ووضع تعليق `@deprecated`. **الموصى به** لعدم كسر أي شيء.
- **Verify:** بعد (A): الصفحة لا تُظهر الحقول؛ `php artisan test` أخضر؛ بحث عن `member_rate_` في `resources/views/actuarial_studies` = صفر.
- **Acceptance:** لا حقل نسبة في الواجهة بلا مستهلك فعلي؛ الفرق موثّق في تقرير التسليم.

---

### SET-02 — P0 — ازدواج مصادر الحقيقة للقيمة اللائحية الواحدة
- **status:** done
- **Problem (ar):** نفس القيمة تُخزَّن في **ثلاثة** أماكن بلا أسبقية معلنة:
  1. أعمدة `actuarial_studies` (عوامل، استقالة، قروض، حكام).
  2. جداول مستقلة: `contribution_rates`, `secondment_rates`, `exit_age_percentages`, `membership_fees`.
  3. `bylaw_versions.values` + `fund_profiles.bylaw_rules` + `defaultBylawRules()`، **و** نسخة ثالثة لـ8 مفاتيح قروض في جدول `settings` (`FundSettingsController.php:182-194`).
  المستهلكون يقرؤون من مصادر مختلفة لنفس المفهوم: الاستقالة والعوامل من الدراسة أولاً ثم القاعدة (`BenefitCalculationService.php:27-33,308-309`)، بينما نسب الاشتراك وسن الخروج من الجداول حصراً (`:507,:527`). أي تباعد بين المخازن = نتيجة صامتة خاطئة.
- **Evidence:** قائمة المستهلكين أعلاه (`file:line`).
- **Fix (ar):** إعلان **خريطة أسبقية واحدة** موثّقة في `docs/` (لكل مفتاح: مصدره الوحيد)، وإما:
  - جعل الدراسة **مصدراً واحداً** لمعاملات المزايا الحسّاسة وتقليل الجداول، أو
  - جعل الجداول/BylawVersion هي المصدر، والدراسة **عرضاً مرآتياً** (read-only) مشتقاً.
  أضف اختبار تماسك يقارن القيم المتوازية ويفشل عند التباعد.
- **Verify:** `php artisan test` أخضر (خصوصاً `DynamicFundConfigurationTest`, `BylawVersioningTest`)؛ اختبار التماسك جديد يفشل عند إدخال تباعد مصطنع.
- **Acceptance:** مفتاح واحد = مصدر واحد موثّق؛ صفر قيمة مالية قابلة للتحرير من مكانين بمصدرين مختلفين.

---

### SET-03 — P1 — محرّران لنفس سجل الدراسة بقواعد تحقق متباينة
- **status:** done
- **Problem (ar):**
  - المحرّر الكامل `ActuarialStudyController::update` يفسح `'effective_to' => 'nullable|date'` **بلا `after_or_equal:effective_from`** (`:142`) — بينما `store` يضيفه (`:63`)، و`SettingController` يضيفه في الاثنين (`:274,:324`). فيمكن إغلاق دراسة بتاريخ انتهاء يسبق البداية.
  - `SettingController::storeActuarialStudy` **لا يضبط `is_active`** إطلاقاً، بينما `ActuarialStudyController::store` يضبطه `true` (`:99`) — سلوك إنشاء مختلف حسب المدخل.
  - منطق منع التداخل في `SettingController` (فرع `$to = null`) يفتقد قيد `effective_from <=` فيُنتج إيجابيات كاذبة للدراسات المستقبلية المفتوحة.
- **Evidence:** الأسطر أعلاه.
- **Fix (ar):** **مصدر تحقق واحد**: استخراج Validation إلى `FormRequest` مشترك (`ActuarialStudyRequest`) يستخدمه المتحكّمان، ويضمّ `after_or_equal` على التعديل، وضبطاً موحّداً لـ`is_active` عند الإنشاء.
- **Verify:** اختباران: (1) `effective_to < effective_from` على مسار التعديل يُفشل التحقق 422؛ (2) الإنشاء عبر المدخلين يعطي `is_active` متماثلاً.
- **Acceptance:** صفر تباين في قواعد التحقق بين المدخلين.

---

### SET-04 — P0 — تناقض اعتماد النسخة بالتاريخ بين المزايا والقسط
- **status:** done
- **Problem (ar):** `BenefitCalculationService` يستخدم `actuarialStudyAsOf($settlementDate)` (تاريخي)، لكن `LoanInstallmentService::settingValue()` (`:186-188`) يأخذ **آخر دراسة `is_active=true` بترتيب `study_number` بلا فلترة تاريخ**. فمع وجود دراسة مستقبلية نشطة، قد تُطبَّق نسبتها على أقساط/تمويلات تاريخية → رقم مالي خاطئ.
- **Evidence:** `LoanInstallmentService.php:186-188` مقابل `FundConfigService.php:299-311`.
- **Fix (ar):** استبدال نداء `LoanInstallmentService` بـ`actuarialStudyAsOf($effectiveDate)` بنفس تاريخ العملية؛ وإن تعذّر تحديد تاريخ، استخدم تاريخ الاستحقاق/السداد الصريح.
- **Verify:** اختبار: دراسة نشطة بتاريخ مستقبلي + قسط بتاريخ ماضٍ ⇒ تُستخدم الدراسة السارية تاريخياً لا المستقبلية. `php artisan test` أخضر.
- **Acceptance:** كل قراءة للدراسة تمرّ عبر دالة واحدة تاريخية (`actuarialStudyAsOf`).

---

### SET-05 — P1 — تعدّد الدراسات النشطة بلا قيد + اختيار صامت
- **status:** done
- **Problem (ar):** لا قيد يمنع أكثر من دراسة `is_active=true`؛ و`actuarialStudyAsOf` يختار `orderBy effective_from desc → first()` **بصمت** عند التعدّد، بخلاف `versionAsOf` الذي يرمي `OverlappingBylawVersionsException` (`FundConfigService.php:287-291`). تضارب المصادر في الشاشات: `index` يأخذ "المفتوحة" (`ActuarialStudyController.php:37`, `SettingController.php:68`).
- **Evidence:** أعلاه + غياب أي `unique`/فحص على `is_active`.
- **Fix (ar):** إمّا فحص عند التعدّد يرمي استثناءً واضحاً (اتساقاً مع BylawVersion)، أو فرض "دراسة نشطة واحدة" عبر قيد تطبيقي + migration جديد. وحّد دالة تحديد "الدراسة الحالية" بين الشاشات.
- **Verify:** اختبار: إنشاء دراستين متداخلتين `is_active=true` ⇒ سلوك معلن صريح (رمي أو رفض)، بلا اختيار صامت.
- **Acceptance:** صفر مسار يختار دراسة بصمت عند التعدّد.

---

### SET-06 — P1 — `ruleAsOf` قد يرجع صامتاً افتراضات 1994 التأسيسية
- **status:** done
- **Problem (ar):** سلسلة `ruleAsOf` (`FundConfigService.php:316-349`): `bylaw_versions.values` → `FundProfile.getRule` → `defaultBylawRules()`. إذا كانت النسخة السارية تفتقد مفتاحاً، يعود صامتاً لقيمة 1994 (`:355-393`) بلا إشارة — احتمال خطأ تاريخي عند اختلاف المفتاح عن قصد.
- **Evidence:** `:336-340` (الإسقاط إلى `defaultBylawRules`) بلا تسجيل/تنبيه.
- **Fix (ar):** عند الإسقاط للافتراضي، **سجّل تحذيراً** (`Log::warning`) يتضمّن المفتاح والتاريخ، أو اشترط وجود المفتاح في النسخة السارية وإلا `BylawRuleMissingException` (اتساقاً مع T-16).
- **Verify:** اختبار: نسخة ناقصة المفتاح ⇒ إمّا استثناء أو log واضح (حسب القرار المدوّن).
- **Acceptance:** صفر إسقاط صامت لقيمة قانونية.

---

### SET-07 — P1 — تنظيم التبويبات: مخطّطان مرقّمان متداخلان
- **status:** done
- **Problem (ar):** تبويبات الإعدادات 7 مرقّمة (`settings/index.blade.php:361-397`) والملف الشامل 6 مرقّمة (`actuarial_studies/show.blade.php:66-97`) **تصف نفس البيانات بتجميعين مختلفين** (اشتراكات/مزايا/قروض مقابل أجر/مزايا/قروض/إعارة). يختلط على المستخدم "أين أعدّل الأجر المرجعي؟".
- **Evidence:** المخطّطان أعلاه.
- **Fix (ar) — بلا تغيير أي نتيجة رقمية:**
  - توحيد المخطّط المفاهيمي: إمّا الملف الشامل = المصدر الوحيد للدراسة، وتبويبات الإعدادات **مرآة قراءة فقط** للقيم المشتقة مع وسم "المصدر: الدراسة رقم X" ورابط قفز.
  - إمّا توحيد الترقيم بحيث تتطابق المجموعة الدلالية بين الشاشتين.
- **Verify:** مراجعة يدوية: كل قيمة لها مكان تحرير واحد معلن؛ `php artisan test` أخضر.
- **Acceptance:** صفر قيمة تُحرَّر من تبويبين بمخطّطين مختلفين.

---

### SET-08 — P1 — لا تسلسل مراحل للدراسة (Draft/Review/Approve/Publish)
- **status:** done
- **Problem (ar):** تعديل الدراسة ينفّذ فوراً عبر حفظ ذرّي (`show.blade.php:100,508`)، بلا مسودة/مراجعة/اعتماد، رغم وجود `approved_by`, `legal_reference`, `reason` في `bylaw_versions` و`enable_maker_checker`. الدرجة الحوكمية للدراسة أقل من النسخة اللائحية.
- **Evidence:** مقارنة `BylawVersion` (`FundConfigService.php:479+`) بحقول `actuarial_studies` (بلا `approved_by`).
- **Fix (ar) — إضافي لا يغيّر المعادلات:**
  1. Draft: تعديل بلا تأثير على `actuarialStudyAsOf`.
  2. Review: عرض فرق قبل/بعد + الرقم الرقابي.
  3. Approve: دور مخوّل (Maker-Checker) — لا يعتمد المُنشئ.
  4. Publish: `effective_from` مستقبلي؛ يبقى النظام على الدراسة السارية حتى يحين تاريخها (سلوك `versionAsOf` الحالي).
  5. Freeze: إغلاق دراسة سابقة `effective_to` بلا تعديل (يحميها تنبيه T-30).
- **Verify:** اختبار: دراسة بحالة draft لا تؤثر على الحسابات؛ بعد publish بتاريخ مستقبلي يبقى الناتج الحالي كما هو.
- **Acceptance:** كل تغيير دراسة له أثر تدقيقي (من/متى/اعتمد)؛ النتيجة الرقمية القائمة ثابتة.

---

### SET-09 — P2 — شارة "اللائحة الحالية" تعتمد `effective_to` وحده
- **status:** done
- **Problem (ar):** `actuarial_studies/show.blade.php:16-20` تُظهر "● اللائحة الحالية المعتمدة" عند `!effective_to` فقط دون فحص `is_active` — فقد تظهر على دراسة معطّلة.
- **Fix (ar):** الشارة تشترط `is_active && !effective_to` (أو تستدعي نفس دالة "الدراسة الحالية" الموحّدة من SET-05).
- **Verify:** مراجعة بصرية: دراسة `is_active=false` لا تُوسم "حالية".
- **Acceptance:** تسمية الحالة مطابقة للحالة الفعلية في كل الشاشات.

---

### SET-10 — P2 — `study_number` يدوي بلا `SequenceService`
- **status:** done
- **Problem (ar):** `study_number` حقل يدوي `unique` (`ActuarialStudyController.php:60`, `SettingController.php:271`) بلا توليد تسلسلي → فجوات/ترتيب غير مضمون.
- **Fix (ar):** توليده عبر `SequenceService` أو اقتراحه تلقائياً (max+1) مع السماح بالتجاوز، وإبقاء `unique`.
- **Verify:** إضافة دراستين متتاليتين ⇒ ترقيم متصل.
- **Acceptance:** لا ترقيم يدوي حرّ.

---

### SET-11 — P2 — زرّا حفظ مكرّران + مودعان متوازيان في الملف الشامل
- **status:** done
- **Problem (ar):** زران لنفس النموذج (`show.blade.php:48` و`:512`)، و"تعديل سريع" (`settings/tabs/actuarial-studies.blade.php:83-85`) مقابل "الملف الشامل" — مودعان لنفس السجل بلا بيان أيّهما المرجع.
- **Fix (ar):** إبقاء زر حفظ واحد (شريط عائم)، وتحويل "تعديل سريع" إلى قفز للتبويب المختص أو وسمه "تعديل محدود".
- **Verify:** مراجعة بصرية.
- **Acceptance:** مدخل حفظ واحد واضح لكل نموذج.

---

### SET-12 — P2 — منطق منع التداخل مكرّر في 4 مواضع
- **status:** done
- **Problem (ar):** نفس استعلام التداخل مكرّر حرفياً في `ActuarialStudyController:101-124,180-204` و`SettingController:288-311,338-362` — عرضة للتباعد (وقد تباعدت فعلاً في SET-03).
- **Fix (ar):** استخراج `AssertNoOverlap` كخدمة/Scope واحد مشترك على النموذج.
- **Verify:** اختبار واحد مشترك يغطي الذراعين.
- **Acceptance:** تعريف واحد للتداخل.

---

## 4. Tab Organization — التنظيم المقترح للتبويبات (عرض فقط)

المقترح (لا يغيّر أي حساب):

- **الملف الشامل (`actuarial_studies/show`)** يبقى المرجع الكامل للدراسة الواحدة: الهوية والسريان → الأجر/التصعيد → المزايا والخروج → القروض → الإعارات → الحوكمة.
- **تبويبات الإعدادات** تُعاد صياغتها إلى:
  - `1. الهوية المؤسسية واللوجو` (تحرير فعلي).
  - `2. اللائحة والدراسات الاكتوارية` — **سجل + رابط للملف الشامل** (لا تحرير مزدوج).
  - `3. الاشتراكات والانضمام` / `4. المزايا وسن الخروج` / `5. القروض` — **مرآة قراءة فقط** تشتق من الدراسة السارية، مع وسم المصدر ورابط.
  - `6. الخريطة المحاسبية` / `7. التوقيعات والحوكمة` (تحرير فعلي).
- نتيجة ذلك: قيمة مالية واحدة = مكان تحرير واحد معلن (يحل SET-07 وSET-01 معاً).

---

## 5. Cross-Cutting Directives — توجيهات عابرة

1. **AUTH-08 (إشارة فقط، ليست ضمن عدّ هذا الملف):** `Route::resource('actuarial-studies')` (`routes/web.php:350`) بلا بوابة صلاحيات، بينما `actuarialStudies.store/update` (`:345-346`) محروسان بـ`can:settings.studies.manage`. نفّذها ضمن AUTH-08 من `Antigravity_Implementation_Directives.md` — لا تُدمج هنا.
2. **لا مساس بالمعادلات:** أي إصلاح يغيّر مصدر قراءة قيمة يجب أن يُرفَق باختبار ثبات (نفس المدخلات ⇒ نفس المخرجات) قبل/بعد.
3. **الاختبارات القائمة هي الحارس:** `BenefitManualAcceptanceTest` (10.5/13/15.5/18)، `SettingsGovernanceTest`، `DynamicFundConfigurationTest`، `BylawVersioningTest` — لا تُخفض قيمها ولا تُحذف.
4. **التوثيق:** كل قرار أسبقية مصدر (SET-02) يُوثّق في `docs/` بجانب `RULES_REGISTER.md`.

---

## 6. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 312 طريقة · صفر فشل · لا تدهور | بعد كل fix |
| `php artisan test --filter=ActuarialStudy` | أخضر (يغطي SET-03/05/09/10) | بعد إصلاحات الدراسة |
| `php artisan test --filter=BenefitManualAcceptanceTest` | نفس القيم المرجعية (10.5/13/15.5/18) | بعد SET-01/02/04 |
| `php artisan test --filter=SettingsGovernanceTest` | أخضر | بعد SET-01/02 |
| `php artisan test --filter=DynamicFundConfigurationTest` | أخضر | بعد SET-02/06 |
| `php artisan test --filter=BylawVersioningTest` | أخضر | بعد SET-06 |
| `Select-String -Path resources/views/actuarial_studies/*.blade.php -Pattern 'member_rate_|secondment_rate_'` | صفر | بعد SET-01 (خيار A) |
| `php artisan route:list --json` | مراجعة `actuarial_studies.*` | مرجع لـ AUTH-08 |
| `php artisan route:list --path=membership-fees` | يظهر PUT (بالإضافة إلى POST/DELETE) | بعد SG-05 |
| `php artisan test --filter=SettingsGovernanceTest` | أخضر + تغطية تعديل الرسوم | بعد SG-05 |
| `grep -r "url('/settings/membership-fees" resources/views` | صفر | بعد SG-10 |

---

## 7. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي صرف قائم.
- حسابات `bcmath` ودقّة التقريب (`docs/ROUNDING_POLICY.md`) بلا مساس.
- أعمدة مالية `DECIMAL` — ممنوع float/double.
- منطق `AccountingService` التوازني و`FinancialPeriodService::assertOpen` بلا مساس.
- مبدأ Maker-Checker (لا يعتمد المُنشئ معاملته).
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا حذف ملفات من القرص؛ لا `git filter-repo`.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات.

---

## 8. Definition of Done — معيار الإنجاز

1. SET-01..12 و SG-01..12 بحالة `done` (24 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 312 (لا نقص).
3. إثبات ثبات النتيجة: اختبارات Mزايا/قروض المرجعية بنفس القيم قبل/بعد.
4. خريطة أسبقية المصادر (SET-02) موثّقة.
5. صفر قيمة مالية تُحرَّر من مكانين بمصدرين مختلفين.
6. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — مثل قرار SET-02/SET-08 التصميمي).

---

## 9. Appendix — General Settings Findings — الملحق: ملاحظات الإعدادات العامة (SG-01..SG-12)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز. **نفس** قواعد §1 و§7 و§8 تُطبَّق هنا (بلا استثناء).

---

### SG-01 — P0 — زر "تفريغ الإعدادات تجريبياً" يمحو بيانات الإنتاج
- **status:** done
- **Problem (ar):** زر في `settings/index.blade.php:192` يرسل `POST settings/sandbox/empty` (`routes/web.php:326`) → `setting.emptySettingsSandbox` → يُشغّل `fund:empty-settings --force` الذي **يحذف** صفوفاً من `fund_profiles`, `actuarial_studies`, `bylaw_versions`, `settings`, `benefit_types`, `membership_fees`, `secondment_rates`, `exit_age_percentages`, `age_category_deductions`, `actuarial_settings` مع **تعطيل قيود المفاتيح الأجنبية** (`FundEmptySettingsCommand.php:43-63`). لا نسخة أمان تلقائية قبل التفريغ، لا Maker-Checker، وهو **على نفس قاعدة الإنتاج** (ليس بيئة معزولة فعلاً).
- **Evidence:** `FundEmptySettingsCommand.php:43-63` (`disableForeignKeyConstraints` + `DB::table(...)->delete()`) · `routes/web.php:326` · `SettingController.php` (ميثود sandbox).
- **Fix (ar) — بلا تغيير أي رقم:**
  1. إنشاء **نسخة أمان تلقائية** قبل التنفيذ (Snapshot عبر `BackupController::create` أو dump الجداول العشرة) وحفظ مسارها.
  2. حصر التفريغ في قاعدة/بيئة معزولة (guard منع التنفيذ إذا `app()->environment('production')` إلا بعلم صريح + تأكيد كتابي).
  3. اشتراط Maker-Checker (لا ينفّذ المُطلِب نفسه) أو إعادة إدخال كلمة تأكيد.
  4. **فحص رمز الخروج** لـ`Artisan::call` وعرض النتيجة الفعلية (يخدم SG-02 كذلك).
- **Verify:** اختبار: تنفيذ sandbox في بيئة production **مرفوض** ما لم يُفعّل العلم؛ نسخة أمان موجودة قبل التفريغ. `php artisan test` أخضر.
- **Acceptance:** صفر مسار يمحو إعدادات بلا نسخة أمان + تأكيد + بوابة.

---

### SG-02 — P0 — "الاستعادة" تُعيد قيم المصنع لا بيانات المستخدم + نجاح كاذب
- **status:** done
- **Problem (ar):** `setting.restoreSettingsSnapshot` → `fund:restore-settings` يشغّل `SettingsAndRulesSeeder` (`FundRestoreSettingsCommand.php:37`)، أي **يُلغي كل التخصيصات الحقيقية** ويعيد قيم البذر الافتراضية، ويصف ذلك بأنه "استعادة كافة الإعدادات الأصلية بنسبة 100%". وفوق ذلك يُعيد الواجهة نجاحاً **دون فحص رمز خروج الأمر**، فيُعرَض "تمت الاستعادة" حتى لو فشل الأمر فعلاً.
- **Evidence:** `FundRestoreSettingsCommand.php:37,59` · `SettingsAndRulesSeeder.php` (مصدر القيم) · مقارنة مع SG-01 (نفس نمط عدم فحص الخروج).
- **Fix (ar):**
  1. تمييز صريح في الواجهة: "استعادة الافتراضي (يُلغي تخصيصاتك)" مقابل "استرجاع آخر نسخة" (يعيد ملف نسخة).
  2. تنفيذ **استرجاع حقيقي** من النسخة المأخوذة (SG-01) عند طلب المستخدم.
  3. فحص رمز الخروج من `Artisan::call`؛ عرض الخطأ الفعلي عند الفشل.
- **Verify:** اختبار: تخصيص قيمة → استعادة → القيمة عادت للافتراضي مع رسالة واضحة؛ استعادة بمسار نسخة معطوب ⇒ فشل معلن لا نجاح كاذب.
- **Acceptance:** لا رسالة "نجاح" بلا تنفيذ فعلي؛ لا فقدان بيانات بلا تأكيد صريح.

---

### SG-03 — P0 — الجدول الحيّ للنسب بلا واجهة، والمُحرَّر بلا أثر حسابي
- **status:** done
- **Problem (ar):** `contribution_rates` هو **المصدر الفعلي** لنسب الاشتراك (`Member.php:177`, `BenefitCalculationService.php:527`, `SubscriptionEnrollmentController.php:49`, `MemberController.php:681`) لكنه **لا يُعرض ولا يُحرَّر في أي تبويب إعدادات** (يُحمَّل فقط في `SettingController.php:33` كمتغيّر view غير مستخدم). في المقابل تبويب الاشتراكات يحرّر **`secondment_rates`** (`subscriptions.blade.php:207-239`) الذي **لا يقرؤه أي كود في `app/`**. أي: المسؤول يعدّل جدولاً بلا أثر، ولا يملك أي وسيلة لتعديل النسب الفعلية من الواجهة.
- **Evidence:** `grep "contribution_rates"` → لا ظهور في `resources/views/settings/*`؛ `grep "secondment_rates"` في `app/` → صفر قراءة.
- **Fix (ar):** توحيد مصدر واحد (يُنسّق مع SET-02): إظهار واجهة تحرير لـ`contribution_rates` (المستهلك الفعلي)، وإمّا حذف تبويب `secondment_rates` أو توصيله بمستهلك فعلي أو وسمه "غير مطبَّق بعد". **لا تُغيّر قيماً** — فقط واجهة/مصدر.
- **Verify:** اختبار: تعديل نسبة عبر الواجهة يغيّر ناتج حساب عضو مرجعي (يُثبِت الاتصال الحقيقي). `php artisan test` أخضر.
- **Acceptance:** كل قيمة مالية معروضة قابلة للتحرير لها مستهلك مؤكّد؛ صفر حقل يحرّر جدولاً ميتاً.

---

### SG-04 — P1 — السجل المرجعي ملف ثابت في `public/` (مكشوف + قديم)
- **status:** done
- **Problem (ar):** `downloadReferenceDoc` (`SettingController.php:373-381`) يرسل بالتنزيل ملفاً **ثابتاً** في `public/SANAD_SETTINGS_AND_RULES_REFERENCE.doc`، وهو قابل للوصول بمسار HTTP مباشر (لا يمرّ بالبوابات)، ويحتوي القيم واللوائح، و**لا يُعاد توليده** من الإعدادات الفعلية → يتباعد عن الحقيقة.
- **Evidence:** `SettingController.php:375` (`public_path(...)`) · وجود الملف في `public/`.
- **Fix (ar):** نقل الملف خارج `public/` (خلف مسار محكوم بالبوابة)، أو **توليده ديناميكياً** من الإعدادات/`RULES_REGISTER` عند الطلب، مع وسم تاريخ التوليد.
- **Verify:** الوصول للملف بمسار مباشر لا ينجح؛ محتواه يطابق الإعدادات الحالية.
- **Acceptance:** صفر مستند قوانين مكشوف أو قديم.

---

### SG-05 — P1 — تعديل "رسوم العضوية" مكسور (مسار PUT غير معرّف)
- **status:** done
- **Problem (ar):** الواجهة ترسل `PUT /settings/membership-fees/{id}` (`subscriptions.blade.php:176,184`) لكن `routes/web.php` يعرّف **POST فقط** (`:342`) و**DELETE** (`:343`) — لا مسار PUT؛ ودالة `updateMembershipFee` (`SettingController.php:224`) **غير مربوطة بأي مسار**. فزر حفظ التعديل في جدول الرسوم لا يصل لأي منطق.
- **Evidence:** `routes/web.php:342-343` مقابل `subscriptions.blade.php:176`.
- **Fix (ar):** إضافة `Route::put('/membership-fees/{id}', [...'updateMembershipFee'])->name('membershipFees.update')->middleware('can:settings.membership_fees.manage')` (أو `Route::resource` مختصر)، وربط النموذج بها.
- **Verify:** اختبار: تعديل رسوم عضوية عبر الواجهة يُحدِّث الصف فعلاً. `php artisan test` أخضر (أضف تغطية، فـ`SettingsGovernanceTest:353` يغطي store فقط).
- **Acceptance:** كل زر حفظ في الواجهة يقابل مساراً معرّفاً مُغطّى باختبار.

---

### SG-06 — P1 — لا تاريخ سريان ولا تدقيق للجداول المستقلة
- **status:** done
- **Problem (ar):** `contribution_rates`, `secondment_rates`, `exit_age_percentages`, `membership_fees` تُعدّل فوراً بلا `effective_from` وبلا أثر تدقيقي (`AuditLog`) — بخلاف `bylaw_versions`. فتغيير نسبة يسري بأثر رجعي على كل الحسابات السابقة بلا إمكانية تتبّع.
- **Evidence:** مخططات الجداول (migrations بلا عمود سريان) · غياب تسجيل تعديل في المتحكّمات.
- **Fix (ar):** إضافة عمود سريان اختياري (migration **جديد**) + تسجيل تعديلات في `AuditLog` عند أي تغيير قيمة مالية، مع إبقاء الناتج الحالي ثابتاً عند غياب تاريخ.
- **Verify:** تتبّع تعديل نسبة عبر `AuditLog`؛ لا تغيّر ناتج الحسابات القائمة.
- **Acceptance:** كل تعديل قيمة مالية له أثر (من/متى/ماذا) أو سريان صريح.

---

### SG-07 — P1 — قيم افتراضية متضاربة بين الواجهة والسجل القانوني
- **status:** done
- **Problem (ar):** عند غياب المفتاح، تُملأ الواجهة بقيمة افتراضية **مخالفة** للقاعدة القانونية:
  - `subscriptions.blade.php:20` → `subscription_rate_basic ?? 10.00` مقابل `defaultBylawRules()` = `3.00`.
  - `loans.blade.php:167` → `max_cash_payment_amount ?? 500` مقابل القاعدة `100`/`VoucherController:57`.
  - `loans.blade.php:175` → `max_cash_on_hand ?? 10000` مقابل القاعدة `500`/`ComplianceService:81`.
  فيمكن حفظ قيمة مخالفة كإصدار جديد بضغطة واحدة.
- **Evidence:** الأسطر أعلاه + `FundConfigService.php:355-393`.
- **Fix (ar):** توحيد مصدر الافتراضيات: تعبئة الواجهة من `ruleAsOf()`/`defaultBylawRules()` حصراً بدلاً من ثوابت مكتوبة في Blade.
- **Verify:** اختبار: مع غياب المفتاح، القيمة المعروضة = الافتراضي القانوني. `php artisan test` أخضر.
- **Acceptance:** صفر افتراضي مكتوب في الواجهة يخالف السجل القانوني.

---

### SG-08 — P1 — مسارات النسخ بلا `can:` + استعادة SQL حرّ بلا نسخة أمان
- **status:** done
- **Problem (ar):** `routes/web.php:371-378` بلا `can:` (تعتمد `hasRole('super_admin')` داخل الكود)، و`BackupController::restore`/`uploadAndRestore` ينفّذ `DB::unprepared(File::get($path))` لملف SQL مرفوع **بلا تحقق من الأصل وبلا نسخة أمان قبل الاستعادة**. كذلك ترتيب `strcmp` على اسم الملف يجعل `uploaded_*` يسبق `backup_sandoq_*`.
- **Evidence:** `routes/web.php:371-378` · `BackupController.php` (restore/uploadAndRestore/create).
- **Fix (ar):** إضافة `can:` صريحة على كل مسارات النسخ، وأخذ نسخة أمان تلقائية قبل أي استعادة، والتحقق من بنية الملف قبل التنفيذ.
- **Verify:** مستخدم بلا صلاحية يُرفض على مستوى المسار (403)؛ نسخة أمان موجودة قبل كل استعادة.
- **Acceptance:** كل عملية نسخ/استعادة محكومة ببوابة + محمية بنسخة.

---

### SG-09 — P1 — مصادر الكتابة-فقط الأخرى
- **status:** done
- **Problem (ar):**
  - `age_category_deductions` (نموذج موجود، يُبذر في `SettingsSeeder.php:21-30`, `SettingsAndRulesSeeder.php:1044`) لكن **لا قراءة له** في منطق الحساب.
  - "أرشيف الثوابت العامة" يكتب `FinancialSettingArchive` (`SettingController.php:142`) ويُعرض فقط دون أن يقرؤه أي حساب.
  كلاهما يُوهم بأنه فعّال.
- **Evidence:** `grep "age_category_deductions"` → seed/table فقط · `FinancialSettingArchive::create` بلا مستهلك.
- **Fix (ar):** إمّا توصيلها بمستهلك فعلي، أو وسمها "أرشيفي/غير مطبَّق"، أو إزالتها من الواجهة (بلا حذف جداول — الحذف ممنوع).
- **Verify:** مراجعة: لا جدول يُعرَض كإعداد فعّال بلا مستهلك.
- **Acceptance:** صفر مصدر كتابة-فقط يُعرض كتحكم فعّال.

---

### SG-10 — P2 — مسار `membership-fees` بلا `->name()` → روابط مكتوبة يدوياً
- **status:** done
- **Problem (ar):** `Route::post('/membership-fees', ...)` (`web.php:342`) بلا `->name()`، فتستخدم الواجهات `url('/settings/membership-fees')` مباشرة (`subscriptions.blade.php:158,176,184`) — عرضة للكسر عند تغيير المسار.
- **Fix (ar):** اكتساب اسم (`->name('membershipFees.store')`) واستخدام `route(...)` في الواجهات.
- **Verify:** `grep "url('/settings/membership-fees"` في views = صفر.
- **Acceptance:** كل رابط داخلي عبر `route()`.

---

### SG-11 — P2 — "قفل الإعدادات" عميل فقط (وهم أمان)
- **status:** done
- **Problem (ar):** `settings/tabs/scripts.blade.php` يضبط `toggleSettingsEditMode()` وقفل `isSettingsEditMode` **جانب-العميل فقط**؛ الخوادم تعتمد `can:` لكل مسار. النتيجة: مستخدم بلا صلاحية يرى الحقول مفعّلة ثم يفشل بـ403 عند الحفظ — إحساس مضلّل بالأمان.
- **Fix (ar):** جعل القفل يعكس فعلاً صلاحية الخادم (مثلاً `@can` لإخفاء/تعطيل الحقول)، مع إبقاء بوابات الخادم كحاجز الحقيقي.
- **Verify:** مستخدم بلا صلاحية يرى الحقول معطّلة فعلاً بدل أن يراها مفعّلة ثم يفشل بـ403.
- **Acceptance:** حالة الواجهة تطابق صلاحيات الخادم.

---

### SG-12 — P2 — مسارات الهيكل التنظيمي بلا صلاحيات + `destroy` يحذف عقوداً
- **status:** done
- **Problem (ar):** `routes/web.php:127-131` (الهيكل التنظيمي) بلا `can:`، و`OrganizationController::destroy` يحذف عقداً تنظيمية. (تقاطع مع نطاق AUTH — لا يُدمج سجله هنا.)
- **Fix (ar):** ربط المسارات ببوابة صريحة (مثل `settings.organization.manage`) واعتماد maker-checker أو تأكيد للحذف.
- **Verify:** مستخدم بلا صلاحية يُرفض؛ الحذف محمي.
- **Acceptance:** كل عملية على الهيكل التنظيمي محكومة ببوابة.

---

## 10. Version Log

- **2026-10-19:** إنشاء الملف المستقل. 12 ملاحظة (3 P0 · 5 P1 · 4 P2) في نطاق الإعدادات + الدراسة الاكتوارية. لا تعديل كود من المدقّق.
- **2026-10-19 (إضافة):** ضُمّ ملحق الإعدادات العامة §10 بـ12 ملاحظة إضافية (3 P0 · 6 P1 · 3 P2) بعد مراجعة الواجهات/المسارات/الأوامر. الإجمالي الآن **24 ملاحظة (6 P0 · 11 P1 · 7 P2)**. لا تعديل كود من المدقّق.

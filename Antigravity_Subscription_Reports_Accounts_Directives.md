---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
scope: "subscription types & details · insurance settings (dead UI) · report signatures · chart of accounts · annual report · membership-fee (dead) · fund-assets provider · compliance service — authorization, route/resource wiring, validation & mass-assignment, reversal-consistency, data-integrity, tests"
standalone: true
related: "Antigravity_Settings_Actuarial_Directives.md (SET account-map & SG-* cross-reference only) · Antigravity_Loans_Core_Directives.md (LN-* cross-reference only — do NOT merge backlogs)"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 19
severity: "0 P0 · 10 P1 · 9 P2   (ST-01..05 · INS-01..02 · SIG-01..03 · ACC-01..04 · AR-01 · MF-01 · FA-01 · CP-01 · XC-01)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Subscription Types, Insurance, Report Signatures, Chart of Accounts & Annual Report Directives for Antigravity
# توجيهات أنواع الاشتراكات والتأمين وتوقيعات التقارير وشجرة الحسابات والتقرير السنوي — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة نطاق الإعدادات المرجعية والبيانات الأساسية والتقارير: أنواع الاشتراكات وبنودها، إعدادات الميزة التأمينية (شاشة ميتة)، توقيعات التقارير، شجرة الحسابات، التقرير السنوي، وخدمات مساندة (رسم الانضمام الميت، مزوّد أصول الصندوق، خدمة الالتزام).
> **مستقل تماماً:** مرجع SET (خريطة الحسابات) و LN إشارات تقاطعية فقط (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي قيد قائم. الهدف المسارات والصلاحيات والتحقق والوصولية، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `routes/web.php:148` | `Route::resource('subscription-types', SubscriptionTypeController::class)->names('subscription.types')` — **بلا بوابة** |
| `routes/web.php:150-152` | `subscription.details.store/update/destroy` محروسة بـ`can:settings.rules.manage` |
| `routes/web.php:242` | `accounts.index` **بلا بوابة** |
| `routes/web.php:243-245` | `accounts.store/update/destroy` محروسة بـ`can:accounts.manage` |
| `routes/web.php:291` | `reports.annual` بلا بوابة |
| `routes/web.php:329-333` | `settings.signatures.*` محروسة (`settings.view` للعرض · `settings.signatures.manage` للكتابة) |
| `app/Http/Controllers/SubscriptionTypeController.php` (76) | `index:12` · `store:19` · `update:27` · `destroy:35` · `storeDetail:46` · `updateDetail:59` · `destroyDetail:70` — لا `create/show/edit` |
| `app/Http/Controllers/AccountController.php` (72) | `index:12` · `store:23` (`Account::create($request->all())`) · `update:37` · `destroy:56` |
| `app/Http/Controllers/InsuranceSettingController.php` (37) | `index/store/destroy` — **غير مربوط بأي مسار** (كود ميت) |
| `app/Http/Controllers/ReportSignatureController.php` (241) | `index:15` · `store:40` · `update:68` · `destroy:97` · `syncAllDepartments:113` · `syncToFundProfile:208` |
| `app/Http/Controllers/AnnualReportController.php` (64) | `index:15` — مطابقة إيراد الاشتراكات مع حساب الدفتر `4101` |
| `app/Services/MembershipFeeService.php` (76) | `calculateJoiningFee:11` — **صفر مستدعين فعليين** |
| `app/Services/FundAssetsProvider.php` (53) | `getTotalAssetsAsOf:21` — أصول الصندوق (تغذّي حدّ 20% في `BenefitCalculationService:179-182`) |
| `app/Services/ComplianceService.php` (215) | `getComplianceMetrics:20` · `getSmartAlerts:152` |
| `app/Services/SettlementService.php:61` | `InsuranceSetting` يُقرأ فعلياً لتحديد خصم الشريحة العمرية |
| `app/Services/AccountingService.php:159-238` | `reverseJournalEntry` — ينشئ قيداً عكسياً **بأسطر معكوسة** ويوسم الأصل `reversed` |
| `database/migrations/2026_09_02_101614_create_subscription_details_table.php` | FK `subscription_type_id → subscription_types` **`onDelete('cascade')`** |
| `database/migrations/2026_09_02_104327_*` / `2026_09_14_080402_*` | FK `monthly_subscriptions.subscription_type_id/_detail_id → ...` **`nullOnDelete()`** |
| `resources/views/insurance_settings/index.blade.php:24,70` | يستدعي `route('insurance.settings.store'|'destroy')` — **غير معرّفة** |
| `tests/Feature/Settings/ReportsIntegrityAndReconciliationTest.php:84` | اختبار مطابقة التقرير السنوي 4101 (لكن بقيود `posted` فقط، بلا عكس) |

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase A (P0) ← Phase B (P1) ← Phase C (P2). لا قفز.
2. **معرّف واحد = commit واحد** برسالة `fix(st-NN|ins-NN|sig-NN|acc-NN|ar-NN|mf-NN|fa-NN|cp-NN|xc-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف، ثم `php artisan test` كاملاً. أي كسر = رجوع فوري.
4. **ثبات النتيجة:** أي إصلاح يمسّ تقريراً/رصيداً يجب أن يُثبت أن `ReportsIntegrityAndReconciliationTest` و`GovernanceTest` **لم تتغيّر قيمهما المرجعية**.
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى. هذا الملف مستقل.
7. **لا تُغيّر migrations قديمة** — أي عمود/قيد جديد عبر migration جديد فقط.
8. **محميات §6 مُلزمة حرفياً.**
9. **XC-01 قرار بشري:** لا تنفّذ توحيد سياسة العكس قبل اعتماد القرار الموثّق في §3.

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — لا ملاحظات

> لا يوجد مسار حركة نقد/قيد مباشر في هذا النطاق. أخطر بند (XC-01) مصنّف P1 لاتخاذ قرار موثّق.

### Phase B — هذا الأسبوع (P1) — 10 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| ST-01 | P1 | [x] `Route::resource('subscription-types')` يسجّل `create/show/edit` بلا دوال → 500 |
| ST-02 | P1 | [x] `subscription-types` (store/update/destroy) بلا بوابة بينما البنود محروسة |
| ST-04 | P1 | [x] حذف نوع الاشتراك يحذف بنوده (`cascade`) ويُفرغ تاريخ اشتراكات الأعضاء (`nullOnDelete`) بلا حارس |
| INS-01 | P1 | [x] `InsuranceSettingController` غير مربوط بمسار، و`insurance_settings` يُقرأ فعلياً في التسوية → شاشة إدارة ميتة لجدول مالي حيّ |
| INS-02 | P1 | [x] اختيار شريحة الخصم العمرية غير حتمي (تقاطع شرائح/بلا ترتيب) + افتراضي صامت `1.00` |
| SIG-01 | P1 | [x] `syncAllDepartments` يُضمّن أسماء أشخاص حقيقيين (PII) و`updateOrCreate` يستبدل بيانات يدوية صامتاً |
| ACC-02 | P1 | [x] `store` بتعيين شامل `Account::create($request->all())` وحقل `type` بلا قائمة بيضاء و`parent_id` بلا تحقق |
| AR-01 | P1 | [x] مطابقة التقرير السنوي 4101 تستخدم فلتر `!= reversed` فيُحتسب القيد العكسي وحده (إشارة معكوسة) |
| FA-01 | P1 | [x] `FundAssetsProvider` بلا فلتر عكس/فترة موحّد → قاعد أصول الصندوق (حدّ 20%) تتباعد عن القوائم |
| XC-01 | P1 | [x] تعارض معالجة القيود المعكوسة عبر طبقة التقارير والخدمات — يحتاج قرار سياسة موحّد + اختبار صافي |

### Phase C — هذا الشهر (P2) — 9 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| ST-03 | P2 | `store/update` يتجاهلان `name_en` و`discount_percentage` (عمودان موجودان) |
| ST-05 | P2 | دوال البنود عبر `DB::table` صامتة: بلا `name_en` وبلا فحص وجود/ملكية |
| SIG-02 | P2 | `syncToFundProfile` يكتب `FundProfile.signers` عند كل CRUD بأخذ `LIKE` عابر للأقسام |
| SIG-03 | P2 | لا قيد تفرد على `(department, sort_order)` → ترتيب توقيعات غامض |
| ACC-01 | P2 | `update` يعتبر مجرد وجود `is_active` مصدراً للحالة → عميل لا يرسله يُعطّل الحساب |
| ACC-03 | P2 | `accounts.index` بلا بوابة (بينما store/update/destroy محروسة) |
| ACC-04 | P2 | `destroy` لا يحرس الحسابات المُسنَدة في خريطة العمليات → `fund_account` يرمي لاحقاً |
| CP-01 | P2 | `ComplianceService` بلا فلتر تاريخ/حالة متسق + أكواد حسابات مثبّتة (1102/1103/5101) |
| MF-01 | P2 | `MembershipFeeService::calculateJoiningFee` كود ميت (صفر مستدعين) بينما الجدول مزروع ومُختبَر |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### ST-01 — P1 — أنواع الاشتراكات: مسارات `create/show/edit` بلا دوال → 500
- **status:** done (fix(st-01))
- **Problem (ar):** `Route::resource('subscription-types', SubscriptionTypeController::class)` (`routes/web.php:148`) يسجّل المسارات السبعة، لكن `SubscriptionTypeController` يعرّف `index/store/update/destroy` فقط (`:12-40`). أي نداء لـ`subscription.types.create/show/edit` ⇒ `BadMethodCallException` (500)، ولا توجد views لها (الواجهة تستخدم modals ونماذج مباشرة فقط — `resources/views/subscription-types/index.blade.php:31,65,82`).
- **Evidence:** `routes/web.php:148` · `SubscriptionTypeController.php` (76 سطراً، لا `create/show/edit`) · `subscription-types/index.blade.php`.
- **Fix (ar):** إمّا تنفيذ الدوال الثلاث (مع views إن لزم)، أو تقييد المسار بـ`->only(['index','store','update','destroy'])`. **لا تحذف ملفات.**
- **Verify:** `php artisan route:list --path=subscription-types` لا يحتوي مساراً يشير لدالة غائبة؛ صفر 500.
- **Acceptance:** صفر مسار مُعرّف يشير لدالة غائبة.

---

### ST-02 — P1 — أنواع الاشتراكات: كتابة بلا بوابة بينما بنودها محروسة
- **status:** done (fix(st-02))
- **Problem (ar):** `Route::resource('subscription-types')` (`routes/web.php:148`) **بلا أي `can:`**، فيستطيع أي مستخدم مسجّل إضافة/تعديل/حذف الأنواع. في المقابل، مسارات البنود `subscription.details.store/update/destroy` (`:150-152`) محروسة بـ`can:settings.rules.manage` — تعارض صلاحيات صارخ لنفس المفهوم.
- **Evidence:** `routes/web.php:148` مقابل `routes/web.php:150-152`.
- **Fix (ar):** خضوع مسارات الكتابة لبوابة موحّدة (`can:settings.rules.manage`) ومسارات العرض لبوابة عرض مناسبة.
- **Verify:** رسالة: `php artisan route:list --path=subscription-types` تُظهر `can:` على store/update/destroy؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل كتابة على أنواع الاشتراكات محكومة ببوابة موحّدة مع بنودها.

---

### ST-03 — P2 — `store/update` يتجاهلان `name_en` و`discount_percentage`
- **status:** done (fix(st-03))
- **Problem (ar):** `SubscriptionType` يعرّف `$fillable = ['name','name_en','discount_percentage']` والجدول يحمل العمودين، لكن `store` (`:19-25`) و`update` (`:27-33`) يمرّران `name` فقط. فالاسم الإنجليزي يبقى فارغاً (فيُظهر `getNameAttribute` الاسم العربي)، و`discount_percentage` يبقى `NULL` (قابل للفراغ بعد `2026_09_03_000000_make_discount_percentage_nullable_on_subscription_types_table`). أي نسبة خصم متوقّعة من النوع غير محفوظة.
- **Evidence:** `SubscriptionTypeController.php:19-33` · `app/Models/SubscriptionType.php:11-15` · `resources/views/subscription-types/index.blade.php` (حقل `name` فقط).
- **Fix (ar):** إضافة `name_en` و`discount_percentage` للتحقق والتعبئة (أو توثيق قرار الاستغناء عنهما وحذفهما من `$fillable`/الواجهة).
- **Verify:** اختبار: إنشاء نوع مع `name_en`/`discount_percentage` ⇒ يُحفظان كما أُدخلا.
- **Acceptance:** كل حقل مُعلن في `$fillable` قابل للضبط من الواجهة أو موثّق كغير مستخدم.

---

### ST-04 — P1 — حذف نوع الاشتراك يُفقد بيانات مرتبطة بلا حارس
- **status:** done (fix(st-04))
- **Problem (ar):** `destroy` (`SubscriptionTypeController.php:35-40`) يحذف النوع مباشرة، وبما أنّ:
  1. `subscription_details.subscription_type_id` مضبوط بـ`onDelete('cascade')` (`2026_09_02_101614_*`) ⇒ **تُحذف كل بنود النوع** ضمناً.
  2. `monthly_subscriptions.subscription_type_id`/`subscription_detail_id` مضبوطان بـ`nullOnDelete()` (`2026_09_02_104327_*` / `2026_09_14_080402_*`) ⇒ **يُفرَّغ تصنيف اشتراكات الأعضاء التاريخي بصمت**.
  فلا يوجد أي حارس (بخلاف `AccountController::destroy:56-66` الذي يحرس). حذف عرضي = فقدان بيانات صامت.
- **Evidence:** `SubscriptionTypeController.php:35-40` · `subscription_details` migration (cascade) · `monthly_subscriptions` migrations (nullOnDelete).
- **Fix (ar):** امنع الحذف عند **وجود** اشتراكات شهرية/سجلات مرتبطة، أو اشترط تأكيداً صريحاً/نقل البنود أولاً؛ وفضّل التعطيل بدل الحذف الصلب.
- **Verify:** اختبار: نوع له اشتراكات مرتبطة ⇒ الحذف مرفوض برسالة واضحة؛ نوع بلا مراجع ⇒ يُحذف.
- **Acceptance:** لا حذف نوع يُفقد اشتراكات أعضاء أو بنوداً بلا تأكيد.

---

### ST-05 — P2 — دوال البنود عبر `DB::table` صامتة
- **status:** done (fix(st-05))
- **Problem (ar):** `storeDetail`/`updateDetail`/`destroyDetail` (`:46-75`) تستخدم `DB::table('subscription_details')->insert/update/delete` مباشرة، فتتجاوز النموذج: لا تُضبط `name_en`، و`storeDetail` لا يتحقق من وجود `$typeId` (سيرمي خطأ FK 500 بدل رسالة تحقق)، و`destroyDetail` بلا فحص ملكية/نطاق. (ملاحظة: أسماء وسائط المسار `{type}`/`{detail}` تُحقن موضعياً في `$typeId`/`$detailId` — تعمل لكنها موهِمة.)
- **Evidence:** `SubscriptionTypeController.php:46-75`.
- **Fix (ar):** استخدام علاقة النموذج (`SubscriptionType::findOrFail($typeId)->details()->create(...)`)، والتحقق من الوجود، وضبط الحقول كاملة.
- **Verify:** اختبار: `typeId` غير موجود ⇒ 404/رسالة تحقق لا 500؛ `name_en` يُحفظ.
- **Acceptance:** كل عمليات البنود عبر النموذج مع تحقق وجود.

---

### INS-01 — P1 — شاشة إعدادات التأمين ميتة بينما جدولها حيّ ومؤثّر ماليّاً
- **status:** done (fix(ins-01))
- **Problem (ar):** `InsuranceSettingController` (`index/store/destroy`) **غير مرتبط بأي مسار** في `routes/web.php` (صفر إشارة)، وواجهته `insurance_settings/index.blade.php` تستدعي `route('insurance.settings.store'|'destroy')` (`:24,70`) غير المعرّفة أصلاً، فلا يمكن الوصول للشاشة ولا إدارتها من الواجهة. ومع ذلك يُقرأ الجدول فعلياً في `SettlementService::getAgeCategoryRate` (`:61-64`) لتحديد **معامل خصم الشريحة العمرية** عند التسوية. أي أنّ تحديث الشرائح يتوقّف على الـseeders فقط.
- **Evidence:** `InsuranceSettingController.php:8-36` · غياب أي route `insurance.*` في `routes/web.php` · `insurance_settings/index.blade.php:24,70` · `SettlementService.php:61-67`.
- **Fix (ar):** إمّا ربط مسارات محروسة بالشاشة (عرض/إضافة/حذف) لتكون الشرائح قابلة للإدارة، أو تصنيفها كنطاق مُدار بالبذور وتوثيق ذلك. تحقّق من مطابقة `route()` في الواجهة للمسارات الفعلية.
- **Verify:** `php artisan route:list --path=insurance` يعرض المسارات أو يُوثّق قرار عدمها؛ الواجهة لا تستدعي route غير معرّفة.
- **Acceptance:** كل route مستدعى في view معرّف فعلاً؛ أو الشاشة مُزالة/موثّقة كمُدارة بالبذور.

---

### INS-02 — P1 — اختيار شريحة الخصم العمرية غير حتمي
- **status:** done (fix(ins-02))
- **Problem (ar):** `getAgeCategoryRate` تختار `InsuranceSetting::where(age_from <= $age)->where(age_to >= $age)->where('is_active', true)->first()` (`SettlementService.php:61-64`) **بلا `orderBy`**، و`store` (`InsuranceSettingController.php:19-24`) لا يمنع **تقاطع الشرائح** العمرية. فعند تقاطع شريحتين يقرّر ترتيب الصفوف الفعلي (مستند لتاريخ الإدراج) أيّ خصم يُطبّق — نتيجة غير حتمية قد تُخطئ في مبلغ التسوية. كذلك غياب أي شريحة مطابقة يعيد `1.00` **بصمت** (`:67`).
- **Evidence:** `SettlementService.php:61-67` · `InsuranceSettingController.php:19-24` (بلا تحقق تقاطع) · `insurance_settings` migration (بلا قيد تعارض).
- **Fix (ar):** منع تقاطع الشرائح عند الإنشاء (تحقق `overlap`)، وإضافة `orderBy` حاسم (مثل `age_from`)، وتسجيل/تعطيل الافتراضي الصامت `1.00`.
- **Verify:** اختبار: شرائح متقاطعة ⇒ رفض عند الإدخال؛ شريحة واحدة تطابق عمراً ⇒ الخصم الصحيح حتماً.
- **Acceptance:** لكل عمر نشط شريحة واحدة فعّالة على الأكثر، والاختيار حتمي.

---

### SIG-01 — P1 — `syncAllDepartments` يضمّن أسماء أشخاص حقيقيين ويستبدل البيانات اليدوية
- **status:** done (fix(sig-01))
- **Problem (ar):** `syncAllDepartments` (`ReportSignatureController.php:113-203`) يعتمد قِيم افتراضية هي **أسماء أشخاص حقيقيين مكتوبة في الكود** (`:127-139`: محمد جلال محمد العدلي · نادية محمد عبدالعزيز · احمد بدوي عباس طاحون · احمد عبدالجواد · محمود). ثم يستخدم `updateOrCreate(['department','sort_order'], [...])` (`:184-194`) بقيم `sort_order` من 1..4، فيستبدل **أي** توقيعات يدوية تشارك نفس (القسم، الترتيب) **بصمت** عند ضغط زر المزامنة. مشكلتان: تسرّب بيانات شخصية في المصدر، وإتلاف بيانات مُدارة.
- **Evidence:** `ReportSignatureController.php:127-139,143-196` · `resources/views/settings/signatures.blade.php:23,215` (زرّا المزامنة).
- **Fix (ar):** إزالة الأسماء الحقيقية من الكود (استخدام فراغ/null أو مصادر بيانات)، وجعل المزامنة **لا تستبدل** الصفوف الموجودة (تعبئة الناقص فقط) أو تتطلّب تأكيداً صريحاً يعرض ما سيُستبدل.
- **Verify:** اختبار: بعد مزامنة على بيانات موجودة، لا يتغيّر أي صف يدوي بلا تأكيد؛ صفر أسماء حقيقية في المصدر.
- **Acceptance:** المزامنة لا تتلف بيانات يدوية ولا تُضمّن PII في الكود.

---

### SIG-02 — P2 — `syncToFundProfile` يكتب ملف الصندوق عند كل CRUD بأخذ `LIKE` عابر
- **status:** done (fix(sig-02))
- **Problem (ar):** كل `store/update/destroy` يستدعي `syncToFundProfile()` (`:59,88,104`)، والتي تسحب الأسماء بـ`LIKE` عابر للأقسام (`:215-219`: `%رئيس%` · `%أمين%` · `%تنفيذي%`/`%مدير%` · `%محاسب%` · `%مراقب%`) دون حصر قسم معيّن، ثم تكتبها في `FundProfile.signers` (`:238`). أي تعديل توقيع في أي قسم قد يعيد كتابة توقيعات ملف الصندوق بأسماء مُلتقطَة من أقسام أخرى (مثلاً `%محاسب%` قد يلتقط صفاً ليس المحاسب الفعلي).
- **Evidence:** `ReportSignatureController.php:59,88,104,208-240`.
- **Fix (ar):** حصر الالتقاط بقسم `general` صراحةً، وتشغيل المزامنة عند الحاجة فقط (زر صريح) لا عند كل CRUD.
- **Verify:** اختبار: تعديل توقيع في قسم فرعي لا يغيّر `FundProfile.signers` بالأسماء المتوقعة.
- **Acceptance:** كتابة `signers` محصورة بمصدر محدد ومقصود.

---

### SIG-03 — P2 — لا قيد تفرد على `(department, sort_order)`
- **status:** done (fix(sig-03))
- **Problem (ar):** `store/update` يتحققان من `sort_order => required|integer|min:1` فقط (`:49,77`) بلا منع تكرار نفس (القسم، الترتيب). فالواجهة (`signatures.blade.php:195,272`) تسمح بإدخال ترتيب مكرر، و`getSignaturesFor` يرتّب بـ`sort_order` فيصبح الترتيب غامضاً عند التعادل.
- **Evidence:** `ReportSignatureController.php:44-50,72-78` · `ReportSignature.php` (`getSignaturesFor` ترتيب بـ`sort_order`).
- **Fix (ar):** قيد `Rule::unique('report_signatures','sort_order')->where('department', ...)` (مع تجاهل السجل الحالي عند التحديث).
- **Verify:** اختبار: تكرار (القسم، الترتيب) ⇒ 422.
- **Acceptance:** لكل قسم ترتيب فريد.

---

### ACC-01 — P2 — `update` يعطّل الحساب بمجرد غياب حقل `is_active`
- **status:** done (fix(acc-01))
- **Problem (ar):** `update` (`AccountController.php:46-50`) يضبط `'is_active' => $request->has('is_active')`. الواجهة الحالية ترسل الخانة (`accounting/_edit_account_modal.blade.php:38-41`)، لكن أي عميل لا يرسلها (تحديث جزئي/API/تكامل) سيُعطّل الحساب **بصمت**، وبما أنّ `ReportController::balanceSheetReport` يفلتر `accounts.is_active = true` (`ReportController.php:83`)، يختفي الحساب من الميزانية = تحريف صامت للقوائم.
- **Evidence:** `AccountController.php:46-50` · `_edit_account_modal.blade.php:38-41` · `ReportController.php:83`.
- **Fix (ar):** اشتراط إرسال الحقل صراحةً للتفعيل/التعطيل (مثلاً `$request->boolean('is_active')` مع تمييز "غير مُرسَل" عن "مُرسَل فارغ")، أو منعه في التحديث الجزئي.
- **Verify:** اختبار: PUT بلا حقل `is_active` لا يغيّر الحالة.
- **Acceptance:** حالة التفعيل لا تتغيّر بغياب الحقل.

---

### ACC-02 — P1 — `store` بتعيين شامل وحقول غير محروسة
- **status:** done (fix(val-05))
- **Problem (ar):** `store` (`:23-34`) يتحقق من `code/name/type` فقط ثم `Account::create($request->all())`:
  - `type` بلا قائمة بيضاء (رغم أن العمود `enum('asset','liability','equity','revenue','expense')`) ⇒ قيمة غير صحيحة (في SQLite تُقبل، وفي MySQL تُخطئ/تُفقد) تُشوّه تصنيف الميزانية.
  - `parent_id` غير مُتحقَّق منه (`exists:accounts,id`) ⇒ خطأ FK 500 أو حذف cascade لاحق للأب.
  - تعيين شامل يعتمد كلياً على `$fillable` (مقبول الآن، لكنه هشّ).
- **Evidence:** `AccountController.php:23-34` · `accounts` migration (`enum type`, `parent_id` FK cascade) · `Account.php` (`$fillable`).
- **Fix (ar):** `Rule::in(['asset','liability','equity','revenue','expense'])` للنوع، و`nullable|exists:accounts,id` للأب، واستبدال `$request->all()` بـ`validated()`.
- **Verify:** اختبار: `type` خارج القائمة ⇒ 422؛ `parent_id` وهمي ⇒ 422.
- **Acceptance:** لا حساب بنوع/أب غير صالح.

---

### ACC-03 — P2 — `accounts.index` بلا بوابة
- **status:** done (fix(acc-03))
- **Problem (ar):** `accounts.index` (`routes/web.php:242`) بلا `can:` بينما store/update/destroy محروسة بـ`can:accounts.manage` (`:243-245`) ⇒ عرض شجرة الحسابات (بيانات مالية) لأي مستخدم مسجّل.
- **Evidence:** `routes/web.php:242-245`.
- **Fix (ar):** بوابة عرض مناسبة (مثل `can:accounts.manage` أو `accounts.view`).
- **Verify:** مستخدم بلا صلاحية ⇒ 403 على `accounts.index`.
- **Acceptance:** كل مسارات شجرة الحسابات محكومة.

---

### ACC-04 — P2 — `destroy` لا يحرس الحسابات المُسنَدة في خريطة العمليات
- **status:** done (fix(acc-04))
- **Problem (ar):** `destroy` (`:56-70`) يمنع الحذف فقط عند وجود `JournalEntryLine` أو أبناء (`:59-66`). لكن الحسابات المرتبطة بخريطة العمليات (المُحلّة عبر `fund_account(...)`، مثل `1101`/`4101`/`4102`) قد تُحذف بلا قيود بعد ⇒ `fund_account` يرمي عند أول صرف/مطابقة لاحقة. (تقاطع مع SET-02.)
- **Evidence:** `AccountController.php:56-70` · غياب أي فحص لخريطة الحسابات.
- **Fix (ar):** منع حذف الحسابات المُسنَدة في خريطة العمليات/الإعدادات، والتعطيل بدل الحذف.
- **Verify:** اختبار: حذف حساب مُسنَد في الخريطة ⇒ مرفوض.
- **Acceptance:** لا `fund_account` يرمي بسبب حذف حساب.

---

### AR-01 — P1 — التقرير السنوي: فلتر العكس يُحتسب بالاتجاه المعاكس
- **status:** done (fix(ar-01))
- **Problem (ar):** `index` يحسب إيراد الاشتراكات من الدفتر بفلتر `where('status', '!=', 'reversed')` (`AnnualReportController.php:32-38`). وبما أنّ `reverseJournalEntry` (`AccountingService.php:214-234`) ينشئ قيداً عكسياً **بأسطر معكوسة** (status=`posted`) ويوسم الأصل `reversed`، فإن استبعاد الأصل مع إبقاء القيد العكسي يجعل زوج العكس يُحتسب بمقدار **معاكس** بدلاً من صفر. فتُشوّه مطابقة `glSubscriptionRevenue` و`subscriptionReconciliationDifference` (`:41,59-60`) لأي اشتراك مُعكوس. (الاختبار القائم `ReportsIntegrityAndReconciliationTest:84` يستخدم قيود `posted` فقط ولا يغطي العكس.)
- **Evidence:** `AnnualReportController.php:32-41,59-60` · `AccountingService.php:202-234` · `JournalEntryReversalTest.php:47-86` (يؤكّد وجود أسطر عكسية) · `ReportsIntegrityAndReconciliationTest.php:84-133`.
- **Fix (ar):** اعتماد سياسة عكس موحّدة (انظر XC-01) داخل الاستعلام، وإضافة اختبار مطابقة يشمل قيداً مُعكوساً.
- **Verify:** اختبار: اشتراك بقيد مُعكوس ⇒ `subscriptionReconciliationDifference` = صفر (لا مضاعف).
- **Acceptance:** صافي القيود المعكوسة صفر في مطابقة التقرير السنوي.

---

### FA-01 — P1 — `FundAssetsProvider` بلا فلتر عكس/فترة موحّد (يغذّي حدّ 20%)
- **status:** done (fix(fa-01))
- **Problem (ar):** `getTotalAssetsAsOf` (`FundAssetsProvider.php:21-52`) يجمع كل أسطر `journal_entry_lines` حتى التاريخ **بلا أي فلتر حالة** (`status`) — بخلاف طبقة التقارير التي تفلتر `!= reversed`. النتيجتان مختلفتان: بلا فلتر يتصفّر زوج العكس، وبالفلتر يُحتسب بالاتجاه المعاكس (AR-01). وبما أنّ المزود يغذّي `fund_total_assets` في `BenefitCalculationService` (`:179-182`) المستخدَم لـ**حدّ الخروج الجماعي/نسبة 20%** ونسبة مطالبة-الأصول (`:188-190`)، فإنّ اختلاف التعريف قد يحرّك قراراً نظامياً/تصنيفياً.
- **Evidence:** `FundAssetsProvider.php:28-39` · `AnnualReportController.php:32-38` · `ReportController.php:87` · `BenefitCalculationService.php:175-190`.
- **Fix (ar):** توحيد تعريف الرصيد عبر سياسة عكس واحدة (XC-01)، واستخدام نفس الفلتر في المزود وطبقة التقارير، مع اختبار تطابق أصول الدفتر/الميزانية.
- **Verify:** اختبار: مزود الأصول = مجموع الأصول في ميزان المراجعة لنفس التاريخ (بعد إصلاح XC-01).
- **Acceptance:** قاعد أصول واحدة موحّدة بين التقارير وحدود الالتزام.

---

### CP-01 — P2 — `ComplianceService`: فلاتر تاريخ/حالة غير متسقة وأكواد مثبّتة
- **status:** done (fix(cp-01))
- **Problem (ar):** داخل `getComplianceMetrics`:
  - رصيد السيولة (`:27-29`) و`pettyCashBalance` (`:77-79`) يجمعان **دون فلتر تاريخ أو حالة** (كل الأوقات، كل الحالات)، بينما مصروفات الإدارة (`:58-64`) يجمعان بمدى زمني لكن **بلا فلتر عكس** ⇒ تباين منهجي بين المقاييس.
  - أكواد الحسابات مثبّتة نصاً (`1102`, استثناء `1103`, `5101`, `11%`, `5%`) بدل خريطة العمليات (`fund_rule`/`fund_account`) ⇒ هشاشة عند تغيير الشجرة.
- **Evidence:** `ComplianceService.php:27-29,58-64,77-79,52,39` · تقاطع SET-02.
- **Fix (ar):** توحيد سياسة التاريخ/الحالة عبر المقاييس (وبعد XC-01)، ومصدر موحّد لأكواد الحسابات المرجعية.
- **Verify:** اختبار: المقاييس متسقة مع تاريخ/حالة موحّدين؛ صفر كود حساب مثبّت (أو موثّق).
- **Acceptance:** مقاييس الالتزام بتعريف موحّد ومصدر حسابات موحّد.

---

### XC-01 — P1 — تعارض معالجة القيود المعكوسة (قرار مطلوب)
- **status:** done (fix(xc-01))
- **Problem (ar):** النظام يُعكس القيود بإنشاء **قيد عكسي بأسطر معكوسة** (`status=posted`, `reference_type=JournalEntry::class`) **ووسم الأصل** `status=reversed` (`AccountingService.php:202-234`). ومنه:
  - استعلامات التقارير تفلتر `status != 'reversed'` (`AnnualReportController:35` · `ReportController:87` · `FinancialReportController:24,39` · `BenefitClaimController:218`) فتُبقي العكس فقط ⇒ صافي الزوج = **معاكس الأصل** لا صفر.
  - خدمات مثل `FundAssetsProvider` و`ComplianceService` **بلا فلتر** ⇒ صافي الزوج = صفر (الأصح حسابياً) لكنها تخالف التقارير.
  ⇒ تعريفان متعارضان لـ"الرصيد" يُنتجان أرقاماً مختلفة لنفس الدفاتر.
- **Evidence:** `AccountingService.php:202-238` · `JournalEntry.php:75-94` (`scopePosted`/`scopeReversed` موجودان بلا استخدام موحّد) · `AnnualReportController.php:32-38` · `ReportController.php:84-95` · `FinancialReportController.php:22-48` · `FundAssetsProvider.php:28-39` · `ComplianceService.php:27-29`.
- **Decision (ar):** **قرار بشري مطلوب** قبل التنفيذ: هل "القيد الفعّال" = (كل الأسطر) أم = (status='posted' **واستبعاد قيود العكس** `reference_type != JournalEntry`). القرار يجب أن يُوثَّق ويُطبَّق عبر scope/كلاس واحد (مثلاً `JournalEntry::effective()`)، ثم يُعاد ضبط كل الاستعلامات المذكورة أعلاه.
- **Fix (ar):** بعد القرار: تعريف مصدر واحد لصافي الرصيد الفعّال، وتطبيقه في كل المواقع، مع **اختبار صافي**: عكس قيد ⇒ صافي الحساب = صفر في كل التقارير والخدمات.
- **Verify:** `php artisan test` أخضر؛ اختبار جديد للصافي المعكوس ينجح عبر التقرير السنوي والميزانية ومزود الأصول.
- **Acceptance:** سياسة عكس واحدة مُوثّقة ومُطبّقة؛ صفر زوج عكس لا يتصفّر.

---

### MF-01 — P2 — `MembershipFeeService::calculateJoiningFee` كود ميت
- **status:** done (fix(mf-01))
- **Problem (ar):** `calculateJoiningFee` (`MembershipFeeService.php:11-45`) **بلا أي مستدعٍ فعلي** (صفر إشارة عدا تعريفه)، بينما جدول `membership_fees` مزروع ومُختبَر (`BylawsComplianceVerificationTest:174-208` · `DatabaseSeedingFreshInstallTest:49,64`) ودالة `getMultipliers` تقرأ أيضاً `Setting('joining_fee_multipliers')` الذي قد لا وجود له. فمنطق رسم الانضمام غير موصول بأي مسار محسوب.
- **Evidence:** `MembershipFeeService.php:11-75` · غياب مستدعين في `app/` · `tests/Feature/Settings/BylawsComplianceVerificationTest.php:174` · `tests/Feature/Settings/DatabaseSeedingFreshInstallTest.php:49`.
- **Fix (ar):** إمّا ربط الخدمة بحساب رسم الانضمام (مع اختبار)، أو توثيق أنها غير مُستخدمة/مُلغاة وحذف ميتتها.
- **Verify:** اختبار يغطّي الاحتساب إن أُبقي؛ أو إزالة موثّقة.
- **Acceptance:** لا خدمة مالية معلّقة بلا مستدعٍ أو توثيق.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **XC-01 يسبق البقية:** لا تنفّذ AR-01/FA-01/CP-01 قبل اعتماد قرار سياسة العكس وتطبيقه موحّداً.
2. **قاعدة الـresources الموحّدة:** أي `Route::resource` يجب أن يطابق دوال المتحكّم (تنفيذ أو `->only/->except`) — تتكرّر (ST-01). راجع الملفات الشقيقة للمسح الشامل.
3. **حاكمية البوابات:** مسار مالي/إعدادي بلا `can:` فجوة — واجهت ST-02 و ACC-03. التزم بأسماء البوابات القائمة (`settings.rules.manage`, `accounts.manage`, `settings.view`).
4. **SET-02 (إشارة فقط):** حلّ الحسابات (ACC-04, CP-01) ووصولية شاشات الإعدادات (INS-01) يتبعان المصادر الموحّدة في ملف الإعدادات. **لا تُدمج السجلات.**
5. **الأرشفة والتعطيل بدل الحذف الصلب:** للبيانات المرجعية (أنواع الاشتراكات، الحسابات، الشرائح) — امتداد لقاعدة LN-02/CMP-02.
6. **السجلات القائمة هي الحارس:** `ReportsIntegrityAndReconciliationTest` و`GovernanceTest` و`JournalEntryReversalTest` لا تُخفض قيمها ولا تُعدَّل لتمرير إصلاح.
7. **صفر PII في المصدر:** أسماء أشخاص في الكود (SIG-01) ممنوعة.

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل · لا تدهور | بعد كل fix |
| `php artisan test --filter=ReportsIntegrityAndReconciliationTest` | أخضر بنفس القيم (15000 / 0.0) + تغطية عكس جديدة | بعد AR-01/XC-01 |
| `php artisan test --filter=GovernanceTest` | أخضر | بعد AR-01 |
| `php artisan test --filter=JournalEntryReversalTest` | أخضر (لم يُعدَّل) | بعد XC-01 |
| `php artisan route:list --path=subscription-types` | بلا مسار بلا دالة + بوابات على الكتابة | بعد ST-01/ST-02 |
| `php artisan route:list --path=insurance` | مسارات موجودة أو قرار موثّق | بعد INS-01 |
| `php artisan route:list --path=accounts` | بوابة على index | بعد ACC-03 |
| `php artisan route:list` | صفر مسار مُعرّف يشير لدالة غائبة | تحقق عام |

> ملاحظة: بيئة المراجعة PowerShell بلا `rg` — مرّر المسار صراحةً للأوامر.

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي قيد قائم (اشتراكات/ميزانية/تقرير سنوي).
- أعمدة مالية `DECIMAL` — ممنوع float/double.
- منطق `AccountingService` التوازني و`reverseJournalEntry` و`FinancialPeriodService::assertOpen` بلا مساس بالسلوك (تُطبَّع **قراءته** فقط بعد قرار XC-01).
- `lockForUpdate` (الأقفال التشاؤمية) بلا إضعاف.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا حذف ملفات من القرص؛ لا `git filter-repo`.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. ST-01..05 · INS-01..02 · SIG-01..03 · ACC-01..04 · AR-01 · MF-01 · FA-01 · CP-01 · XC-01 بحالة `done` (19 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتيجة: `ReportsIntegrityAndReconciliationTest` و`GovernanceTest` بنفس القيم قبل/بعد (عدا اختبارات جديدة مضافة).
4. كل مسار مُعرّف يشير لدالة موجودة؛ كل مسار مالي/إعدادي محكوم ببوابة؛ صفر route مستدعى في view غير معرّف.
5. سياسة العكس موثّقة وموحّدة، وصفر زوج عكس لا يتصفّر في التقارير/الخدمات.
6. صفر أسماء أشخاص في المصدر؛ صفر استبدال صامت لبيانات يدوية.
7. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — أهمّه قرار سياسة العكس XC-01).

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل. **19 ملاحظة (0 P0 · 10 P1 · 9 P2)** في نطاق أنواع الاشتراكات والتأمين وتوقيعات التقارير وشجرة الحسابات والتقرير السنوي والخدمات المساندة. لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة.

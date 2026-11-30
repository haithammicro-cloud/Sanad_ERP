---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
scope: "BenefitController (calculate/memberInfo) · BenefitClaimController (index/create/store/show/edit/update/approve/reject/pay) · BenefitVoucherController (dead) · CheckController (index/cancel/replace/updateTracking) · CheckbookController (resource CRUD) · CheckDisbursementService (issueCheck/disburseLoan) · FundOperatorController (resource CRUD + print) · BrandingIdentityController — authorization, premature settlement, client-trusted calculation inputs, check-state governance, record retention"
standalone: true
related: "Antigravity_Accounting_Reports_Directives.md (XC-02 / reference_type cross-reference only) · Antigravity_HR_Members_Directives.md (HRM-01/HRM-12 cross-reference only) · Antigravity_Governance_Audit_Directives.md (GOV-01 ungated-resource cross-reference only) — do NOT merge backlogs"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 12
severity: "0 P0 · 2 P1 · 10 P2   (BC-01 · CHK-01 · BC-02..04 · CHK-02..05 · BNV-01 · FOP-01..02)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Benefits, Checks & Fund-Operators Directives for Antigravity
# توجيهات المزايا التأمينية والشيكات والقائمين على الإدارة — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة نطاق المطالبات والمزايا التأمينية وصرفها بالشيكات، وإدارة دفاتر/حركات الشيكات، وسجل القائمين على إدارة الصندوق.
> **مستقل تماماً:** مراجع XC-02 / HRM-01 / HRM-12 / GOV-01 إشارات تقاطعية فقط (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي مطالبة/شيك/قيد قائم. الهدف الصلاحيات وسلامة حالة الشيك ومنع التسوية المبكرة والتحقق الخادمي، لا المعادلات التأمينية.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `bootstrap/app.php:19-20` | لا middleware صلاحيات عام؛ `Gate::before` لا يُستدعى إلا عند وجود `can:` |
| `routes/web.php:193-206` | مجموعة `benefits.*`: البوابات فقط على `claims.store/update/approve/reject/pay`؛ `calculate`/`process`/`member_info`/`claims.index/show/create/edit` **بلا بوابة** |
| `routes/web.php:211-218` | `voucher-types`/`checkbooks` كموارد بلا بوابة؛ مجموعة `checks`: `index` بلا بوابة، `cancel/replace/tracking` ببوابة |
| `routes/web.php:391-392` | `fund-operators` (print + resource) بلا بوابة |
| `app/Http/Controllers/BenefitController.php` (127) | `calculate:16` · `memberInfo:69` |
| `app/Http/Controllers/BenefitClaimController.php` (512) | `store:42` (options من العميل 56-63) · `approve:173` (إغلاق القروض/الإجازات 241-257) · `pay:275` (referenceType نصّي 500) |
| `app/Http/Controllers/BenefitVoucherController.php` (27) | `store:10` — **غير موصول بأي مسار** (كود ميت) |
| `app/Http/Controllers/CheckController.php` (239) | `cancel:74` · `replace:122` (مطابقة السندات 207) · `updateTracking:221` (`status` من العميل 226,235) |
| `app/Http/Controllers/CheckbookController.php` (80) | `store:24` · `update:59` · `destroy:70` |
| `app/Http/Controllers/FundOperatorController.php` (291) | `store:111` · `update:204` · `destroy:246` (حذف صلب) |
| `app/Services/CheckDisbursementService.php` (149) | `issueCheck:21` (قفل تشاؤمي) · `disburseLoan:69` |
| `app/Services/BenefitCalculationService.php` (743) | `secondment_delay_interest` من العميل `:166-168` · `unpaid_secondment_contributions` `:158` |
| `app/Models/BenefitClaim.php:17-27` | `calculated_amount`/`amount` = **`float`** (وليست `decimal`) |

**مؤكّد (سلوك صحيح — ليس عيباً):** `CheckDisbursementService::issueCheck` يستخدم `lockForUpdate()` على الدفتر والشيك معاً (`:34-40`) — تخصيص آمن تحت التزامن؛ **لا تُبلّغ عن سباق إصدار الشيكات**.
**مؤكّد (سلوك صحيح — ليس عيباً):** `pay` مشروط بـ`benefitVoucher()->exists() || voucher()->exists()` + قفل المطالبة (`:296-310`) ويفرض maker-checker (`:302-306`) و`assertOpen` (`:293`) — الحماية المالية الأساسية للصرف سليمة.

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase B (P1) ← Phase C (P2).
2. **معرّف واحد = commit واحد** برسالة `fix(bc-NN|chk-NN|bnv-NN|fop-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف ثم `php artisan test` كاملاً.
4. **ثبات النتيجة:** أي إصلاح يمسّ الحساب/الصرف يجب أن يُثبت بقاء القيم المرجعية في `BenefitClaimTest` · `BenefitSettlementFreezingTest` · `BenefitUnpaidLeaveSettlementTest` · `CheckManagementTest` · `ConcurrencyAndStressAuditTest`.
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى.
7. **لا تُغيّر migrations قديمة** — أي قيد جديد عبر migration جديد.
8. **محميات §6 مُلزمة حرفياً.**
9. **السلوك المُختبَر مقصود — لا يُلمَس:** منطق `pay` (القيود الديناميكية وحظر تجاوز 5101 وتسوية الورثة) وحساب `BenefitCalculationService` محروس باختبارات؛ لا تُغيَّر النتائج، فقط أضف بوابات/تحققًا وحُرّاس حالة.

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — لا ملاحظات

### Phase B — هذا الأسبوع (P1) — ملاحظتان

| ID | Sev | النطاق المختصر |
|---|---|---|
| BC-01 | P1 | `BenefitClaimController::approve` يُغلق القروض النشطة ويُوسم أقساطها وإجازات العضو «مدفوعة» خارج طبقة الترحيل ودون عكس → تسوية/إعدام مديونيات بلا أثر محاسبي إن لم يُصرف الطلب |
| CHK-01 | P1 | `CheckController::updateTracking` بصلاحية `checks.issue` يسمح بضبط **أي** حالة للشيك (بما فيها `cancelled`/`available`) → تجاوز صلاحية الإلغاء `checks.cancel` و maker-checker |

### Phase C — هذا الشهر (P2) — 10 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| BC-02 | P2 | `store` يأخذ خيارات الحساب من العميل (`secondment_delay_interest`, `unpaid_secondment_contributions`, `loan_settlement_type`) ويجمّدها في اللقطة بلا تحقق خادمي/`fund_rule` |
| BC-03 | P2 | `benefits.calculate/process/member_info` و`claims.index/show/edit/create` بلا بوابة → كشف PII وكشوف المطالبات لأي مستخدم مُصادَق |
| BC-04 | P2 | شرط الحد الأدنى للموارد (المادة 5) يُتخطّى حين يكون المحصّل = 0 (تعذّر الحساب) بدل الحظر/التنبيه |
| CHK-02 | P2 | `replace` يحدّث السندات بمطابقة `notes LIKE %check_number%` (نص فرعي) → تعديل سندات/شيكات غير مقصودة |
| CHK-03 | P2 | `cancel`/`updateTracking` لا يحرسان حالة `cashed` → إمكان إلغاء/إرجاع شيك مصروف فعلاً |
| CHK-04 | P2 | `checks.index` بلا بوابة → كشف بيانات المستفيدين وأرقامهم القومية والمبالغ |
| CHK-05 | P2 | مورد `checkbooks` بلا بوابة → إنشاء/تعديل/حذف دفاتر الشيكات من أي مستخدم مُصادَق |
| BNV-01 | P2 | `BenefitVoucherController` كود ميت غير موصول يُنشئ سند «approved» من مدخلات العميل مباشرة (خطر كامن إن وُصل) |
| FOP-01 | P2 | مورد `fund-operators` + `print` بلا بوابة → أي مستخدم مُصادَق يعدّل/يحذف السجل التاريخي |
| FOP-02 | P2 | `FundOperatorController::destroy` حذف **صلب** لسجل قانوني/تاريخي بلا SoftDeletes/أرشفة |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### BC-01 — P1 — `approve` يُغلق القروض والإجازات خارج الترحيل ودون عكس
- **status:** done
- **Problem (ar):** `BenefitClaimController::approve` (`:173-261`) داخل المعاملة يُحدِّث **جميع** القروض النشطة للعضو إلى `completed` ويوسم أقساطها `pending/delayed` إلى `paid` (`:241-248`)، ويحوّل `member_unpaid_leaves` غير المدفوعة إلى `paid` مع `remaining_amount=0` (`:250-257`). لكن الاعتماد **لا يمرّ بأي قيد محاسبي** (الترحيل يحدث فقط في `pay` عبر `settledLoan` إلى 1103 و`settledSecondment` إلى 4101). النتيجة: بين `approve` و`pay` — أو إذا لم يُصرف الطلب أبداً — تظهر القروض مُصفّاة والأقساط «مدفوعة» والإجازات مسدّدة دون أي أثر في الدفاتر، والمطالبة بحالة `approved` قابلة للتعديل (لا `paid/rejected`) بلا مسار عكس. خطر: إعدام مديونيات/التزامات صامت عند تعذّر الصرف أو تعديل المطالبة.
- **Evidence:** `app/Http/Controllers/BenefitClaimController.php:173-261` · `:293-310` (أثر الترحيل يبدأ فقط في `pay`) · `tests/Feature/BenefitSettlementFreezingTest.php`.
- **Fix (ar):** انقل تسوية/إغلاق القروض والإجازات إلى `pay` داخل المعاملة **بعد** نجاح الترحيل (حيث تُقفل حالياً)، أو اجعل أثر `approve` غير تدميري (وسم «قيد التسوية» بدل `completed`/`paid`) وأضف مسار عكس عند فشل الصرف.
- **Verify:** اختبار: مطالبة `approved` بلا `pay` ⇒ القروض تبقى `active` وأقساطها غير `paid` والإجازات غير `paid`.
- **Acceptance:** لا تُصفَّى مديونية/التزام مالي إلا بترحيل مطابق في نفس اللحظة.

---

### CHK-01 — P1 — `updateTracking` يتجاوز صلاحية الإلغاء وحارس الصرف
- **status:** done
- **Problem (ar):** `CheckController::updateTracking` (`:221-238`) مُبوّب بصلاحية `checks.issue` (`web.php:218`) ويقبل `status` ضمن مجموعة مسموحة (`:226`)، ثم يطبّقه عبر `$check->update(array_filter($validated, fn($val)=>$val!==null))` (`:235`). لذلك يستطيع حائز `checks.issue` (وليس `checks.cancel`) أن يضبط حالة الشيك مباشرةً إلى `cancelled` بلا `cancellation_reason` وبلا `HasApproval::checkNotSelf` — أي تجاوز صلاحية الإلغاء المحروسة في `cancel` (`:74-117`)؛ أو يرجّع شيكاً `cashed` إلى `available` فيُعاد إصداره؛ أو يعيّن `used/handed_over` اعتباطياً.
- **Evidence:** `app/Http/Controllers/CheckController.php:221-238` مقابل `:74-117` · `routes/web.php:216-218`.
- **Fix (ar):** افصل تحويلات التتبع (delivery/cashing) عن تغيير الحالة اليدوي؛ امنع ضبط `cancelled` إلا عبر `cancel`/`replace` (بالصلاحية والسبب وmaker-checker)، وامنع التراجع من حالات نهائية (`cashed`/`cancelled`) إلا بمسار عكس محروس.
- **Verify:** اختبار: `checks.issue` يحاول `status=cancelled` عبر `tracking` ⇒ مرفوض؛ ولا يمكن إرجاع `cashed` إلى `available`.
- **Acceptance:** إلغاء الشيك/إرجاعه حصري عبر المسار المحروس.

---

### BC-02 — P2 — `store` يثق بخيارات الحساب القادمة من العميل ويجمّدها
- **status:** done
- **Problem (ar):** `store` يقرأ `secondment_delay_interest` (`:61`)، `unpaid_secondment_contributions` (`:59`)، `loan_settlement_type`/`loan_exempt_months` (`:57-58`) من الطلب ويمرّرها كخيارات إلى `calculateForMember`، ثم يخزّن الناتج في `calculated_amount` و`calculation_snapshot`/`snapshot` (`:87-116`). و`BenefitCalculationService` يستخدمها مباشرةً: العائد `secondment_delay_interest` بلا سقف (`:166-168`) والمشاركات `unpaid_secondment_contributions` (`:158`) بلا تقييد بـ`fund_rule`. لا إعادة احتساب خادمية عند `approve`/`pay` (يعتمدان اللقطة المجمّدة). حائز `benefits.create` يستطيع تضخيم/تخفيض المبلغ بتحكمه في معدل العائد/المشاركات.
- **Evidence:** `app/Http/Controllers/BenefitClaimController.php:56-65,87-116` · `app/Services/BenefitCalculationService.php:158,166-168`.
- **Fix (ar):** اهجر القيم الحسّاسة القادمة من العميل لصالح مصدر خادمي (`fund_rule`/الدراسة الاكتوارية)، أو تحقّق منها مقابل السقوف النظامية وأعِد الاحتساب خادمياً قبل التجميد.
- **Verify:** اختبار: إرسال `secondment_delay_interest` مبالغاً فيه ⇒ يتجاهله الخادم ويعتمد القيمة النظامية.
- **Acceptance:** لا مبلغ `calculated_amount` يعتمد على معدل/مبلغ غير مُتحقق منه خادمياً.

---

### BC-03 — P2 — مسارات المزايا الحسّابية والقراءة بلا بوابة
- **status:** done
- **Problem (ar):** `benefits.calculate` (GET/POST) و`benefits.process` و`benefits.create` و`benefits.member_info` و`claims.index/show/edit/create` (`web.php:194-202`) بلا `can:`، ولا `authorize()` بالمتحكم. النتيجة: أي مستخدم مُصادَق يستدعي `member_info` فيحصل على PII العضو (الرقم القومي، الراتب، تفاصيل أقساط القروض) ويتصفّح كشوف المطالبات ومبالغها.
- **Evidence:** `routes/web.php:194-202` · `app/Http/Controllers/BenefitController.php:69-118` · `app/Http/Controllers/BenefitClaimController.php:29-40,121-157`.
- **Fix (ar):** بوابات قراءة/احتساب مناسبة (`can:benefits.view`/`benefits.create`) على `calculate/member_info/claims.index/show/edit/create`.
- **Verify:** `php artisan route:list --path=benefits` يُظهر البوابات؛ غير المصرّح ⇒ 403.
- **Acceptance:** لا كشف PII أو كشوف مطالبات لمستخدم بلا صلاحية.

---

### BC-04 — P2 — تخطّي شرط الحد الأدنى للموارد عند تعذّر الحساب
- **status:** done
- **Problem (ar):** في `approve` (`:194-233`) يُطبّق حظر المادة 5 فقط عند `$fixedSubscriptionsCollected > 0 && $fixedSubscriptionsCollected < $minAnnualResources` (`:230`). إذا تعذّر الحساب (لا حسابات/مصدر بيانات ⇒ `= 0`) **لا يُحظر** الاعتماد. أي أن الضمانة اللائحية تتحوّل إلى «مرور» عند غياب البيانات.
- **Evidence:** `app/Http/Controllers/BenefitClaimController.php:194-233`.
- **Fix (ar):** ميّز بين «صفر حقيقي» و«تعذّر الحساب»: عند تعذّر المصدر اطلب مصدراً بديلاً/رسالة تحقّق بدل المرور الصامت.
- **Verify:** اختبار: غياب بيانات الاشتراكات ⇒ لا اعتماد صامت (رسالة تحقّق/مصدر بديل).
- **Acceptance:** لا يُعتمد مبلغ كامل مع تعذّر إثبات الحد الأدنى للموارد.

---

### CHK-02 — P2 — `replace` يحدّث السندات بمطابقة نصية فرعية
- **status:** done
- **Problem (ar):** لتحديث السندات المرتبطة، يستعلم `replace` عن `Voucher::where('notes','like',"%{$check->check_number}%")` (`:207`) ثم يستبدل النص (`:208-212`). مطابقة رقم الشيك كـ**نص فرعي** تطابق سندات/شيكات أخرى تحتوي الرقم داخل رقم أطول (مثال: `12` يطابق `112`/`120`) → تعديل ملاحظات سندات غير مقصودة.
- **Evidence:** `app/Http/Controllers/CheckController.php:206-212`.
- **Fix (ar):** اربط السندات بمرجع بنيوي (معرّف/علاقة) لا بمطابقة نص الملاحظات؛ وإن تعذّر، فقيّد المطابقة بحدود رقم دقيقة.
- **Verify:** اختبار: شيك رقم `12` لا يمسّ سنداً يحتوي `112`.
- **Acceptance:** لا تعديل عرضي لسندات عبر مطابقة نصية جزئية.

---

### CHK-03 — P2 — غياب حارس حالة `cashed` عند الإلغاء/التتبع
- **status:** done
- **Problem (ar):** `cancel` (`:74-117`) يمنع التكرار (`:80-82`) لكنه **لا يمنع** إلغاء شيك بحالة `cashed` (مصروف فعلاً)؛ و`updateTracking` كذلك يقبل تغيير حالة شيك مصروف. نتيجة: شيك مصروف يمكن إلغاؤه/تعديل تتبعه فينشأ تعارض بين حالة الشيك والسند/القيد.
- **Evidence:** `app/Http/Controllers/CheckController.php:74-117,221-238`.
- **Fix (ar):** امنع إلغاء/تعديل الشيك في الحالات النهائية (`cashed`، و`cancelled`)، أو اشترط مسار عكس محروس مع تسوية السند/القيد.
- **Verify:** اختبار: محاولة إلغاء شيك `cashed` ⇒ مرفوضة.
- **Acceptance:** لا يُلغى شيك مصروف فعلاً بلا مسار عكس.

---

### CHK-04 — P2 — `checks.index` بلا بوابة (كشف بيانات الشيكات)
- **status:** done
- **Problem (ar):** مسار `checks.index` (`web.php:215`) بلا `can:`، ويعرض أسماء المستفيدين وأرقامهم القومية والمبالغ وحالات الشيكات (`CheckController.php:21-68`) لأي مستخدم مُصادَق.
- **Evidence:** `routes/web.php:214-215` · `app/Http/Controllers/CheckController.php:21-68`.
- **Fix (ar):** بوابة قراءة مناسبة (`view-checks` / `can:view-checks` مع إضافة صلاحية `checks.view` ومطابقتها مع بوابات التتبع والتسويات).
- **Verify:** `php artisan test --filter=CheckAuthorizationSecurityTest` · `php artisan route:list --path=checks`؛ غير المصرّح ⇒ 403.
- **Acceptance:** لا كشف لبيانات الشيكات لمستخدم بلا صلاحية.

---

### CHK-05 — P2 — مورد `checkbooks` بلا بوابة
- **status:** done
- **Problem (ar):** `Route::resource('checkbooks', CheckbookController::class)` (`web.php:212`) بلا `can:`، فبإمكان أي مستخدم مُصادَق إنشاء دفتر شيكات وتعديل حالته. (`destroy` يحرس وجود الشيكات `CheckbookController.php:70-74` — جيد.)
- **Evidence:** `routes/web.php:212` · `app/Http/Controllers/CheckbookController.php:24-68`.
- **Fix (ar):** بوابات `can:view-checks` على القراءة (`index`, `show`) و`can:manage-checkbooks` على الإنشاء/التعديل/الحذف في مسارات المورد ومتحكم `CheckbookController`.
- **Verify:** `php artisan test --filter=CheckAuthorizationSecurityTest` · `php artisan route:list --path=checkbooks`؛ غير المصرّح ⇒ 403.
- **Acceptance:** إنشاء/تعديل/حذف دفاتر الشيكات محكوم بصلاحية.

---

### BNV-01 — P2 — `BenefitVoucherController` كود ميت يُنشئ سنداً معتمداً من مدخلات العميل
- **status:** done
- **Problem (ar):** `BenefitVoucherController::store` (`:10-26`) يُنشئ `BenefitVoucher` بحالة `approved` (`:21`) من `amount`/`member_id`/`payment_method`/`payment_date` مباشرةً بلا قيد محاسبي وبلا ربط بمطالبة. الكلاس **غير موصول بأي مسار** (لا مرجع في `routes/`)، لكنه خطر كامن: أي وصل مستقبلي يُنتج «سند صرف معتمد» بلا ترحيل وبلا تحقق. (النمط الحقيقي المعتمد هو داخل `BenefitClaimController::pay`.)
- **Evidence:** `app/Http/Controllers/BenefitVoucherController.php:10-26` · لا مرجع له في `routes/web.php` (تحقّق: `Select-String -Pattern BenefitVoucherController` في `routes/` لا ينتج شيئاً).
- **Fix (ar):** حُذف الكلاس الميت تماماً لمنع أي إنشاء غير نظامي لسندات صرف بدون قيد محاسبي ومطالبة معتمدة.
- **Verify:** `php artisan route:list` بلا مسار له؛ وبعد الحذف `php artisan test` و`php artisan sanad:verify-integrity` خضراء 100%.
- **Acceptance:** لا كود ميت يُنشئ سنداً مالياً معتمداً.

---

### FOP-01 — P2 — مورد `fund-operators` + الطباعة بلا بوابة
- **status:** done
- **Problem (ar):** `fund-operators.print` (`web.php:391`) و`Route::resource('fund-operators', ...)` (`:392`) بلا `can:` → أي مستخدم مُصادَق ينشئ/يعدّل/يحذف القائمين على الإدارة ويطبع السجل التاريخي. (تكرار نمط HRM-01/GOV-01.)
- **Evidence:** `routes/web.php:391-392` · `app/Http/Controllers/FundOperatorController.php:111-290`.
- **Fix (ar):** تم تقييد المسارات ببوابات `can:view-fund-operators` و`can:manage-fund-operators` مع حراسة خادمية دفاعية داخل كل دوال `FundOperatorController`.
- **Verify:** `php artisan test --filter=FundOperatorAuthorizationSecurityTest` · `php artisan route:list --path=fund-operators`؛ غير المصرّح ⇒ 403.
- **Acceptance:** كل مسارات السجل الإداري محكومة بصلاحية.

---

### FOP-02 — P2 — حذف صلب لسجل القائمين على الإدارة
- **status:** done
- **Problem (ar):** `FundOperatorController::destroy` (`:246-251`) يحذف حذفاً **صلباً** بلا SoftDeletes/أرشفة → فقدان سجل تاريخي/قانوني لمن تولّى إدارة الصندوق (تكرار HRM-12). يتقاطع مع FOP-01 (بلا بوابة) فيصبح الحذف متاحاً لأي مستخدم مُصادَق.
- **Evidence:** `app/Http/Controllers/FundOperatorController.php:246-251` · `app/Models/FundOperator.php`.
- **Fix (ar):** تم تطبيق `SoftDeletes` عبر هجرة تزايدية جديدة وإضافة السمة في الموديل وتوثيق تدقيق جنائي `AuditLog` عند الحذف.
- **Verify:** `php artisan test --filter=FundOperatorAuthorizationSecurityTest` (الحذف لا يفقد السجل نهائياً ومتاح بـ`trashed`).
- **Acceptance:** السجل التاريخي قابل للاسترجاع ولا يُحذف صلّباً.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **XC-02 (P0، ملف المحاسبة):** في `pay` استُخدم `referenceType: 'App\Models\BenefitClaim'` (`:500`) وهو مطابق لكلاس الموديل — لا عيب، لكن وافِق سياسة توحيد `reference_type` (راجع HRM-08) وفلترة العكس.
2. **نمط الموارد بلا بوابة (HRM-01/GOV-01/BRC-09):** يتكرّر هنا في CHK-04/CHK-05/BC-03/FOP-01 — القاعدة: كل مورد/مسار كتابة أو قراءة حسّاسة يجب أن يحمل `can:` صريحاً.
3. **حذف السجل القانوني (HRM-12):** يتكرّر هنا في FOP-02.
4. **الثقة بالمدخلات المالية من العميل (HRM-06):** يتكرّر هنا في BC-02 — أي معدل/مبلغ مؤثر يجب أن يُشتق/يُتحقق خادمياً.
5. **الكود الميت الخطر (InsuranceSettingController):** يتكرّر هنا في BNV-01 — راقب الكلاسات غير الموصولة التي تُنشئ أثراً مالياً.
6. **حُرّاس الحالة (State Guards):** CHK-01/CHK-03 — أي انتقال حالة مالية يجب أن يمرّ من نقطة واحدة محروسة، لا عبر تحديث عام.
7. **السجلات القائمة هي الحارس:** لا تُخفَّض قيم اختبارات هذا النطاق ولا تُعدَّل لتمرير إصلاح.

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل | بعد كل fix |
| `php artisan test --filter=BenefitClaimTest` | أخضر بنفس القيم | BC-01/BC-02/BC-04 |
| `php artisan test --filter=BenefitSettlementFreezingTest` | أخضر بنفس القيم | BC-01/BC-02 |
| `php artisan test --filter=BenefitUnpaidLeaveSettlementTest` | أخضر بنفس القيم | BC-01 |
| `php artisan test --filter=CheckManagementTest` | أخضر بنفس القيم | CHK-01..05 |
| `php artisan test --filter=BankingAndCareerTrackingTest` | أخضر | CHK-01/CHK-05 |
| `php artisan test --filter=ConcurrencyAndStressAuditTest` | أخضر | BC-01/CHK-05 |
| `php artisan route:list --path=checks` | بوابة قراءة/كتابة | CHK-01/CHK-04 |
| `php artisan route:list --path=benefits` | بوابة على كل المسارات الحسّاسة | BC-03 |
| `php artisan route:list --path=fund-operators` | بوابة صلاحيات | FOP-01 |

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي مطالبة/شيك/قيد قائم.
- منطق القيود الديناميكية في `pay` (حظر تجاوز 5101، تسوية القرض/الإعارة، تسوية الورثة) بلا مساس بالسلوك (طبقة حوكمة/تحقق فقط).
- `CheckDisbursementService::issueCheck` القفل التشاؤمي (`lockForUpdate`) و`FinancialPeriodService::assertOpen` و`AccountingService` التوازني بلا إضعاف.
- مبدأ maker-checker في `approve`/`pay`/`cancel`/`replace` لا يُضعَف.
- أعمدة مالية `DECIMAL` للتخزين (ملاحظة: `BenefitClaim` يصرّح `float` — قيد تحسين منفصل، لا تغيّره في إطار هذه الدفعة بلا قرار).
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. BC-01..04 · CHK-01..05 · BNV-01 · FOP-01..02 بحالة `done` (12 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتائج في الاختبارات المرجعية قبل/بعد.
4. صفر مورد/مسار مزايا أو شيكات أو سجل إداري بلا بوابة؛ صفر مبلغ محسوب من مدخلات عميل غير مُتحقّقة.
5. صفر تسوية/إغلاق مديونية بلا ترحيل مطابق؛ إلغاء/إرجاع الشيك حصري عبر المسار المحروس.
6. صفر كود ميت يُنشئ أثراً مالياً؛ صفر حذف صلب لسجل قانوني.
7. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — أبرزها: نقل تسوية القروض من `approve` إلى `pay`، وتحويل `BenefitClaim` من `float` إلى `decimal`).

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل (الدفعة الثامنة). **12 ملاحظة (0 P0 · 2 P1 · 10 P2)** في نطاق المزايا التأمينية والمطالبات والشيكات ودفاتر الشيكات وسجل القائمين على الإدارة. تم التحقق الصريح من سلامة القفل التشاؤمي في إصدار الشيكات وحُرّاس الصرف (لا عيوب). لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة بتاريخ 2026-10-19.

---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
scope: "journal entries (manual) · vouchers & voucher-types · financial reports (trial balance / general ledger / income statement) · treasury report · compliance dashboard — authorization, route/resource wiring, reversal-consistency, report parity, SQL-injection, ledger-voucher divergence, tests"
standalone: true
related: "Antigravity_Subscription_Reports_Accounts_Directives.md (AR-01 / FA-01 / XC-01 cross-reference only) · Antigravity_Settings_Actuarial_Directives.md (SET account-map cross-reference only) · Antigravity_Loans_Core_Directives.md (LN-* cross-reference only — do NOT merge backlogs)"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 20
severity: "1 P0 · 10 P1 · 9 P2   (XC-02 · VCH-01..06 · VT-01..03 · FR-01 · FR-04 · TRS-01..03 · CMP-01..03 · JE-01..02)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Accounting Core & Financial Reports Directives for Antigravity
# توجيهات نواة المحاسبة والقوائم المالية (السندات والقيود والتقارير) — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة نطاق نواة المحاسبة: السندات المالية وأنواعها، قيود اليومية اليدوية، تقارير (ميزان المراجعة/الأستاذ العام/قائمة الدخل) وعمليات التصدير، تقرير الخزينة، ولوحة الامتثال.
> **مستقل تماماً:** مرجع AR-01/FA-01/XC-01 و SET و LN إشارات تقاطعية فقط (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي صرف/تحصيل/قيد قائم. الهدف الصلاحيات والمسارات والتحقق واتساق التقارير، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `routes/web.php:209-211` | `vouchers.print` + `Route::resource('vouchers')` + `Route::resource('voucher-types')` — **بلا أي `can:`** |
| `routes/web.php:247-250` | `journal_entries` محروسة (`can:journal_entry.create` / `journal_entry.delete`) — التناقض المرجعي |
| `routes/web.php:279-297` | مجموعة `reports.*` (trial_balance / general_ledger / income_statement / treasury / annual) — **بلا `can:`** |
| `routes/web.php:402-405` | مجموعة `compliance.*` — **بلا أي `can:`** |
| `app/Http/Controllers/VoucherController.php` (410) | `store:35` · `update:228` · `destroy:390` — فحص المادة 18 على المبلغ المُدخل قبل إعادة احتسابه من البنود |
| `app/Http/Controllers/VoucherTypeController.php` (105) | `index:14` · `store:31` · `update:57` · `destroy:83` — لا `create/show/edit` |
| `app/Http/Controllers/FinancialReportController.php` (495) | `trialBalance:14` (فلتر عكس) · `exportTrialBalanceExcel:197` (بلا فلتر) · `generalLedger:108` · `incomeStatement:144` |
| `app/Http/Controllers/TreasuryReportController.php` (39) | `index:11` · `orderBy('voucher_date', $sortDirection):27` بمدخل مستخدم |
| `app/Http/Controllers/ComplianceController.php` (47) | `index:21` · `printReport:32` · `printWarningLetter:43` |
| `app/Http/Controllers/JournalEntryController.php` (155) | `index:14` (إحصاءات عامة) · `store:72` · `destroy:136` |
| `app/Services/AccountingService.php` (239) | `createJournalEntry:26` · `reverseJournalEntry:159` (ينشئ عكساً `status=posted` ويوسم الأصل `reversed`) |
| `app/Models/JournalEntry.php` | `isReversed:75` · `scopeReversed:91` — موجودان بلا استخدام موحّد |
| `database/migrations/..._create_vouchers_table.php` | جدول `vouchers` **بلا عمود `status`** (الإلغاء يُنفَّذ بقيد عكسي + سند مُقاصّ) |
| `database/migrations/2026_10_19_090000_add_maker_checker_approval_columns_to_financial_tables.php` | يضيف `created_by/approved_by/approved_at` لأعمدة السندات والقيود |
| `tests/Feature/FinancialReportsAndReconciliationsTest.php:33` | يختبر ميزان المراجعة/الأستاذ/الدخل + التصدير — **بلا أي قيد مُعكوس** |
| `tests/Feature/TreasuryReportTest.php` | يختبر الخزينة على سندين `posted` فقط (بلا إلغاء) |
| `tests/Feature/Settings/ForensicLedgerAndBankAccountsTest.php:89` | يؤكّد أن القيد العكسي حالته `posted` |

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase A (P0) ← Phase B (P1) ← Phase C (P2). لا قفز.
2. **معرّف واحد = commit واحد** برسالة `fix(xc-NN|vch-NN|vt-NN|fr-NN|trs-NN|cmp-NN|je-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف، ثم `php artisan test` كاملاً. أي كسر = رجوع فوري.
4. **ثبات النتيجة:** أي إصلاح يمسّ تقريراً/رصيداً يجب أن يُثبت أن `FinancialReportsAndReconciliationsTest` و`ReportsIntegrityAndReconciliationTest` و`GovernanceTest` **لم تتغيّر قيمها المرجعية**.
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى. هذا الملف مستقل.
7. **لا تُغيّر migrations قديمة** — أي عمود/قيد جديد عبر migration جديد فقط.
8. **محميات §6 مُلزمة حرفياً.**
9. **XC-02 يسبق FR/AR/TRS:** لا تنفّذ أي إصلاح فلترة تقارير قبل اعتماد سياسة العكس الموحّدة.
10. **VCH-01 حرج:** لا تُصلح أي شيء في مسار السندات قبل تأمين فحص سقف المادة 18 على المبلغ الفعلي (بعد احتساب البنود).

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — ملاحظة واحدة

| ID | Sev | النطاق المختصر |
|---|---|---|
| XC-02 | P0 | [x] استبعاد القيود `reversed` مع إبقاء قيود العكس (`posted`) ⇒ زوج العكس يُحتسب **بالإشارة المعاكسة** لا صفر في ميزان المراجعة والتقارير المالية |

### Phase B — هذا الأسبوع (P1) — 10 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| VCH-01 | P1 | [x] تجاوز سقف الصرف النقدي (المادة 18): الفحص على المبلغ المُدخل قبل إعادة احتسابه من البنود |
| VCH-02 | P1 | [x] `update` بلا بنود يعدّل رأس السند (مبلغ/نوع/تاريخ) دون توليد/عكس القيد ⇒ انفصال السند عن الدفتر |
| VCH-04 | P1 | [x] `Route::resource('vouchers')` و`voucher-types` بلا `can:` بينما `journal-entries` محروسة |
| VT-01 | P1 | [x] `voucher-types` resource يسجّل `create/show/edit` بلا دوال → 500 |
| VT-02 | P1 | [x] كتابة أنواع السندات بلا بوابة (تؤثر في حساب الترحيل الافتراضي للأموال) |
| FR-01 | P1 | [x] تصدير ميزان المراجعة لا يطبّق نفس فلتر الشاشة (`!=reversed` + استبعاد `JV-OPN%`) ⇒ تصدير ≠ شاشة |
| TRS-01 | P1 | [x] اتجاه الترتيب في تقرير الخزينة من مدخل المستخدم بلا قائمة بيضاء → خطر حقن SQL |
| TRS-02 | P1 | [x] مجموعة `reports.*` (ميزان/أستاذ/دخل/خزينة/سنوي) بلا بوابة — بيانات مالية لأي مستخدم مسجّل |
| CMP-01 | P1 | [x] مجموعة `compliance.*` بلا أي بوابة |
| CMP-02 | P1 | [x] `warning_letter/{member}` بلا ملكية/سياسة → IDOR يطبع خطاب إنذار رسمي لأي عضو |

### Phase C — هذا الشهر (P2) — 9 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| JE-01 | P2 | إحصاءات شاشة قيود اليومية عامة وبلا فلتر حالة (تشمل الأصل المعكوس وقيده العكسي) → أرقام مضلّلة |
| JE-02 | P2 | تحقق `store` بتسامح `0.01` و`$totalDebit==0` كـfloat، ثم الخدمة ترفض بدقة bcmath وأسطر صفرية تُحذف |
| VCH-03 | P2 | فرع اتساق نوع السند `empty($request->input('type'))` ميت لأن `type` مطلوب |
| VCH-05 | P2 | ربط حساب الخزينة عبر `Account::firstOrCreate` صامت (تكرار INV-05) يخفي خطأ خريطة العمليات |
| VCH-06 | P2 | `destroy` يترك قيداً عكسياً يشير إلى سند محذوف (مرجع يتيم) ونصّه يذكر رقم السند الممحي |
| FR-04 | P2 | تصدير Excel يبني HTML بدمج نصوص قاعدة البيانات بلا تهريب (خطر XSS/CSV) واسم الملف من مدخلات التاريخ |
| TRS-03 | P2 | تقرير الخزينة إجمالي فقط (قبض/صرف) بلا نموذج عكس/إلغاء، ونافذة تاريخ افتراضية ضمنية |
| VT-03 | P2 | `code` أنواع السندات قابل للفراغ وبلا قيد تفرد → كود نوع غامض/مكرّر |
| CMP-03 | P2 | مقاييس الامتثال مثبّتة على `now()` بلا وسائط فترة → نتائج غير قابلة للتكرار/الرجوع الزمني |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### XC-02 — P0 — فلتر العكس يُحتسب بالإشارة المعاكسة (اتساق التقارير)
- **status:** done (fix(xc-02))
- **Problem (ar):** `reverseJournalEntry` (`AccountingService.php:214-234`) ينشئ قيداً عكسياً **بأسطر معكوسة** وحالته `status='posted'` و`reference_type=JournalEntry::class`، بينما يوسم الأصل `status='reversed'` (`:230-234`). وطبقة التقارير تستبعد الأصل فقط: `where('status','!=','reversed')` في `FinancialReportController.php:24,39` و`AnnualReportController.php:35` و`ReportController.php:87` و`BenefitClaimController.php:218`. فالمعادلة الناتجة = **القيد العكسي وحده** = **سالبة الأصل** بدل صفر. مثال: قبض اشتراك 400 (مدين بنك/دائن إيراد) ثم إلغاؤه ⇒ ميزان المراجعة بالفلتر يُظهر بنك **-400** وإيراد **-400** بدل 0/0 — تحريفاً صامتاً في الميزانية والقوائم. في المقابل الأستاذ العام وقائمة الدخل والتصدير (بلا فلتر) تجمع الأصل والعكس ⇒ تتصفّر (الأصح). أي تعريفان متعارضان للرصيد.
- **Evidence:** `AccountingService.php:202-238` · `FinancialReportController.php:22-48` · `AnnualReportController.php:32-38` · `ReportController.php:84-95` · `BenefitClaimController.php:218` · `JournalEntry.php:75-94` (`isReversed`/`scopeReversed` موجودان بلا استخدام موحّد) · `ForensicLedgerAndBankAccountsTest.php:89` (العكس `posted`).
- **Fix (ar):** قبل أي فلترة: اعتماد سياسة عكس موحّدة — إمّا **جمع الأصل والعكس** (إزالة `!=reversed` لأنّ القيد العكسي يُصفّر الأثر أصلاً)، أو **استبعاد الاثنين** حسب `reference_type != JournalEntry::class`؛ وتطبيقها عبر scope/كلاس واحد (مقترح `JournalEntry::effective()`)، ثم إعادة ضبط كل المواقع المذكورة. **قرار XC-01 (الملف الشقيق) يجب أن يُعتمد أولاً** — هذا بنده التنفيذي.
- **Verify:** `php artisan test --filter=FinancialReportsAndReconciliationsTest` أخضر بنفس القيم؛ + اختبار جديد: عكس قيد ⇒ صافي كل حساب = صفر في ميزان المراجعة والأستاذ والدخل والتقرير السنوي.
- **Acceptance:** زوج العكس يتصفّر في كل التقارير والخدمات؛ صفر تعريف مزدوج للرصيد.

---

### VCH-01 — P1 — تجاوز سقف الصرف النقدي (المادة 18) عبر البنود
- **status:** done (fix(vch-01))
- **Problem (ar):** في `store` يُفحص سقف الصرف النقدي على **المبلغ المُدخل** `$validated['amount']` (`VoucherController.php:56-63`)، ثم يُعاد احتساب `$validated['amount']` من مجموع البنود (`:83-87`). فيمكن إرسال `type=payment, payment_method=cash, amount=50` (≤100) مع بنود مجموعها مثلاً 5000 ⇒ يمرّ الفحص بينما الصرف النقدي الفعلي 5000 = **تجاوز ضابط المادة 18 (BYL-04)**. نفس النمط في `update` (`:257-264` ثم `:269-272`).
- **Evidence:** `VoucherController.php:56-63,83-87` (store) · `:257-264,269-272` (update) · `fund_rule('max_cash_payment_amount', 100.0)`.
- **Fix (ar):** احتساب مبلغ السند من البنود **أولاً**، ثم تطبيق فحص السقف على المبلغ النهائي (في `store` و`update` معاً). لا تغيير في معادلات التوليد، فقط ترتيب الفحص.
- **Verify:** اختبار: سند صرف نقدي ببنود مجموعها > السقف ⇒ مرفوض؛ ≤ السقف ⇒ يُقبل. `php artisan test --filter=VoucherTest`.
- **Acceptance:** لا يمكن إنشاء/تعديل سند صرف نقدي فعّال يتجاوز السقف عبر البنود.

---

### VCH-02 — P1 — `update` بلا بنود يعدّل رأس السند دون مساس بالقيد
- **status:** done (fix(vch-02))
- **Problem (ar):** في `update` يُحدَّث رأس السند (المبلغ/النوع/التاريخ/طريقة الدفع) دائماً (`VoucherController.php:274-283`)، لكن القيد اليومية يُعاد توليده/عكسه فقط داخل `if ($hasItems)` (`:286-378`). فحين يُرسل التعديل **بلا بنود** (مثلاً تغيير المبلغ 100⇒900) يتغيّر السند بينما يبقى القيد المحاسبي على القيمة القديمة ⇒ **انفصال السند عن الدفتر**، ويظهر أثراً في تقرير الخزينة بمبلغ مختلف عن ميزان المراجعة.
- **Evidence:** `VoucherController.php:268-283` مقابل `:286-378`.
- **Fix (ar):** عند تغيّر أي حقل مالي بلا بنود: إمّا عكس القيد القديم وتوليد قيد جديد للقيمة الجديدة، أو منع تعديل الحقول المالية بلا بنود (رسالة واضحة). لا صمت بين السند والدفتر.
- **Verify:** اختبار: `PUT` بمبلغ جديد بلا `items` ⇒ القيد يطابق المبلغ الجديد (أو الطلب مرفوض).
- **Acceptance:** لا سند مالي يخالف قيده المحاسبي المرتبط.

---

### VCH-04 — P1 — موارد السندات وأنواعها بلا أي بوابة
- **status:** done (fix(vch-04))
- **Problem (ar):** `Route::resource('vouchers', ...)` و`Route::resource('voucher-types', ...)` (`routes/web.php:210-211`) **بلا `can:`**، بينما `journal-entries` محروسة (`:247-250`) ونفس نطاق الأموال. فيستطيع أي مستخدم مسجّل إنشاء/تعديل/حذف سندات مالية (حركة نقد فعلية + قيود) وأنواع سندات دون صلاحية.
- **Evidence:** `routes/web.php:209-211` مقابل `:247-250`.
- **Fix (ar):** إخضاع مسارات الكتابة (store/update/destroy) لبوابة مالية موحّدة (مثل `can:vouchers.create` / `vouchers.update` / `vouchers.delete`)، ومسارات العرض لبوابة عرض مناسبة — متسقة مع نمط `journal_entries`.
- **Verify:** `php artisan route:list --path=vouchers` تُظهر `can:`؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل كتابة على السندات محكومة ببوابة.

---

### VT-01 — P1 — أنواع السندات: مسارات `create/show/edit` بلا دوال → 500
- **status:** done (fix(vt-01))
- **Problem (ar):** `Route::resource('voucher-types', ...)` (`routes/web.php:211`) يسجّل المسارات السبعة (تحقّق عبر `php artisan route:list --path=voucher`)، لكن `VoucherTypeController` يعرّف `index/store/update/destroy` فقط (`VoucherTypeController.php:14-104`). أي نداء لـ`voucher-types.create/show/edit` ⇒ 500.
- **Evidence:** `php artisan route:list --path=voucher` (يُظهر `voucher-types.create/show/edit`) · `VoucherTypeController.php:1-105`.
- **Fix (ar):** إمّا تنفيذ الدوال الثلاث (views إن لزم)، أو `->only(['index','store','update','destroy'])`. **لا تحذف ملفات.**
- **Verify:** `php artisan route:list --path=voucher-types` بلا مسار لدالة غائبة؛ صفر 500.
- **Acceptance:** صفر مسار مُعرّف يشير لدالة غائبة.

---

### VT-02 — P1 — كتابة أنواع السندات بلا بوابة (تؤثر في الترحيل الافتراضي)
- **status:** done (fix(vt-02))
- **Problem (ar):** `voucher-types` resource (`routes/web.php:211`) بلا `can:` — أي `store/update/destroy` يستطيع تعديل نوع السند بما فيه `default_account_id` (حساب الترحيل الافتراضي) وحقل `type`، وهذا يؤثر في المحاسبة الفعلية عند استخدام النوع. نفس التناقض مع حاكمية `journal-entries`.
- **Evidence:** `routes/web.php:211` · `VoucherTypeController.php:31-104` · migration `..._create_voucher_types_table_and_add_to_vouchers.php` (`default_account_id`).
- **Fix (ar):** بوابة كتابة موحّدة (مثل `can:settings.rules.manage` أو `vouchers.types.manage`) وعرض مناسب.
- **Verify:** `php artisan route:list --path=voucher-types` تُظهر `can:` على store/update/destroy؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل كتابة على أنواع السندات محكومة ببوابة.

---

### FR-01 — P1 — تصدير ميزان المراجعة ≠ ميزان الشاشة
- **status:** done (fix(fr-01))
- **Problem (ar):** `trialBalance` (الشاشة) يفلتر `status != 'reversed'` **ويستبعد القيود الافتتاحية** `reference_number not like 'JV-OPN%'` (`FinancialReportController.php:22-48`)، بينما `exportTrialBalanceExcel` يجمع بلا فلتر حالة وبلا استبعاد `JV-OPN%` (`:205-215`). فالملف المُصدَّر وأرقام الشاشة **يختلفان** لنفس المدى الزمني (الأرشفة/المراجعة تُبنى على التصدير). (مرتبط مباشرة بـXC-02: يجب أن يكون المصدر واحداً.)
- **Evidence:** `FinancialReportController.php:22-48` مقابل `:205-215` · `:36-48` مقابل `:211-215`.
- **Fix (ar):** بعد اعتماد XC-02، استخراج منطق الفلترة في مصدر واحد يخدم الشاشة والتصدير معاً (نفس السياسة ونفس استبعاد `JV-OPN%`).
- **Verify:** اختبار: تصدير بنفس المعطيات ⇒ مجاميعه تطابق شاشة ميزان المراجعة.
- **Acceptance:** صفر فرق بين الشاشة والتصدير لنفس المدى.

---

### TRS-01 — P1 — اتجاه الترتيب في تقرير الخزينة من مدخل المستخدم (حقن SQL)
- **status:** done (fix(trs-01))
- **Problem (ar):** `$sortDirection = $request->input('sort', 'desc');` ثم `$query->orderBy('voucher_date', $sortDirection)->orderBy('id', $sortDirection)` (`TreasuryReportController.php:26-27`) بلا قائمة بيضاء. اتجاه الترتيب يُمرَّر إلى مُولِّد الاستعلام كنص حر ⇒ سطح حقن SQL عبر معامل `sort`.
- **Evidence:** `TreasuryReportController.php:26-27`.
- **Fix (ar):** `$sortDirection = $request->input('sort') === 'asc' ? 'asc' : 'desc';` (قائمة بيضاء).
- **Verify:** اختبار: `?sort=asc` ينجح؛ `?sort=<payload>` يُعالَج كـ`desc` (أو 422) بلا أثر.
- **Acceptance:** لا مدخل مستخدم يصل مباشرة إلى اتجاه/عمود الترتيب.

---

### TRS-02 — P1 — مجموعة تقارير المالية بلا بوابة
- **status:** done (fix(trs-02))
- **Problem (ar):** مجموعة `reports.*` (`routes/web.php:279-297`) بلا أي `can:` — ميزان المراجعة، الأستاذ العام، قائمة الدخل، الخزينة، والتقرير السنوي كلها مناحة لأي مستخدم مسجّل مسجّل دخوله فقط، بلا صلاحية عرض تقارير.
- **Evidence:** `routes/web.php:279-297`.
- **Fix (ar):** بوابة عرض تقارير موحّدة على المجموعة (مثل `can:reports.view`) دون تغيير سلوك الأرقام.
- **Verify:** `php artisan route:list --path=reports` تُظهر البوابة؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل تقارير المالية محكومة ببوابة عرض.

---

### CMP-01 — P1 — مجموعة الامتثال بلا أي بوابة
- **status:** done (fix(cmp-01))
- **Problem (ar):** مجموعة `compliance.*` (`routes/web.php:402-405`) بلا `can:` — لوحة السلامة الرقابية والطباعة الرسمية وخطاب الإنذار متاحة لأي مستخدم مسجّل.
- **Evidence:** `routes/web.php:402-405` · `ComplianceController.php:21-46`.
- **Fix (ar):** بوابة امتثال/تدقيق موحّدة (مثل `can:compliance.view`) على المجموعة.
- **Verify:** `php artisan route:list --path=compliance` تُظهر البوابة؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل مسارات الامتثال محكومة.

---

### CMP-02 — P1 — `warning_letter/{member}` بلا ملكية/سياسة → IDOR
- **status:** done (fix(cmp-02))
- **Problem (ar):** `printWarningLetter(Member $member)` (`ComplianceController.php:43-46`) يُعيد عرض خطاب إنذار رسمي (المادة 7) لأي `member` بالمعرّف، دون أي فحص نطاق/ملكية/صلاحية (`web.php:405` بلا `can:`). IDOR: طباعة خطاب رسمي يحمل بيانات عضو آخر.
- **Evidence:** `ComplianceController.php:43-46` · `routes/web.php:405`.
- **Fix (ar):** بوابة + تحقق نطاق (عضو داخل نطاق المستخدم/الفرع) قبل الطباعة.
- **Verify:** اختبار: مستخدم بلا صلاحية/خارج النطاق ⇒ 403 لا عرض الخطاب.
- **Acceptance:** لا خطاب إنذار يُطبَع خارج الصلاحية/النطاق.

---

### JE-01 — P2 — إحصاءات شاشة قيود اليومية مضلّلة (عامة وبلا فلتر حالة)
- **status:** done (fix(je-01))
- **Problem (ar):** `index` يحسب `$totalEntriesCount = JournalEntry::count()`, `$totalDebits = JournalEntryLine::sum('debit')`, `$manualCount`, `$systemCount` (`JournalEntryController.php:53-56`) **على كل قاعدة البيانات وبلا فلتر حالة**، بينما القائمة نفسها مُرشّحة/مُصفّاة (`:14-59`). فالأرقام لا تعكس الفلتر، وتشمل الأصل المعكوس وقيده العكسي معاً ⇒ مضاعفة/تضليل بصري.
- **Evidence:** `JournalEntryController.php:14-61`.
- **Fix (ar):** حساب الإحصاءات على نفس استعلام القائمة (نفس الفلاتر/الفترة) وبسياسة الحالة الموحّدة (بعد XC-02).
- **Verify:** اختبار: عند تطبيق فلتر، تطابق الإحصاءات مجموعة القائمة المعروضة.
- **Acceptance:** الإحصاءات متسقة مع العرض المُرشّح.

---

### JE-02 — P2 — تحقق القيود اليدوية: تسامح float ثم رفض bcmath
- **status:** done (fix(je-02))
- **Problem (ar):** `store` يقبل فرق اتزان حتى `0.01` (`JournalEntryController.php:91`) ويعتبر القيد الصفري بمقارنة float (`:94`)، ثم تُحذف الأسطر الصفرية في `:103-105`؛ بينما `createJournalEntry` يرفض أي فرق بدقة bcmath 4 (`AccountingService.php:98-100`) ويرفض القيد الصفري (`:102-104`). النتيجة: قيد بفرق 0.009 يمرّ من المتحكّم ثم يُرفض من الخدمة برسالة أقل وضوحاً؛ وقيد بأسطر جميعها صفرية يُرفض بعد الحذف.
- **Evidence:** `JournalEntryController.php:74-96,103-105` · `AccountingService.php:98-104,38-40`.
- **Fix (ar):** توحيد التحقق في طبقة واحدة (الاعتماد على الخدمة كمصدر حقيقة + تحقق واجهة مطابق) برسائل متسقة، دون تغيير معادلة الاتزان.
- **Verify:** اختبار: قيد غير متزن بفرق دقيق ⇒ 422 برسالة واضحة من الطبقة الموحّدة.
- **Acceptance:** رسالة رفض واحدة متسقة لأي قيد غير متزن/صفري.

---

### VCH-03 — P2 — فرع اتساق نوع السند ميت
- **status:** done (fix(vch-03))
- **Problem (ar):** في `store` يقرأ `if ($vType && empty($request->input('type'))) { $validated['type'] = $vType->type; }` (`VoucherController.php:75-80`)، لكن `type` حقل **مطلوب** في التحقق (`:40`)، فالشرط `empty($request->input('type'))` لا يتحقق أبداً — كود ميت يوهم بسلوك اشتقاق النوع.
- **Evidence:** `VoucherController.php:37-52,75-80`.
- **Fix (ar):** إمّا الاعتماد على `voucher_type_id` كمصدر للنوع (وجعل `type` nullable/مُشتق)، أو حذف الفرع الميت وتوثيق أن النوع يُدخل صراحةً.
- **Verify:** اختبار: عند اختيار نوع سند، يتحدد النوع بمنطق موثّق واحد.
- **Acceptance:** لا فرع منطقي لا يمكن الوصول إليه.

---

### VCH-05 — P2 — ربط حساب الخزينة عبر `firstOrCreate` صامت (INV-05)
- **status:** done (fix(vch-05))
- **Problem (ar):** عند غياب الحساب المرجعي يُنشأ حساب صامتاً: `$treasuryAccount = Account::firstOrCreate(['code' => $treasuryCode], [...])` (`VoucherController.php:109-115` و`:294-300`). هذا يخفي خطأ في خريطة العمليات (`fund_account_id`) وينشئ حسابات لم يوافق عليها المحاسب، في اختلاف عن نمط الخريطة المُتحقَّق. (تكرار ملاحظة INV-05 من الملف الشقيق.)
- **Evidence:** `VoucherController.php:104-115,289-300` · `fund_account_id('default_cash'|'default_bank', ...)`.
- **Fix (ar):** عند غياب الحساب: إيقاف العملية برسالة واضحة (لا إنشاء صامت)، أو توثيق الإنشاء كمسارات مقصودة مع تسجيل تدقيق. لا حسابات بلا اعتماد.
- **Verify:** اختبار: خريطة عمليات ناقصة ⇒ رفض واضح لا إنشاء صامت.
- **Acceptance:** صفر إنشاء حسابات صامت من مسار السند.

---

### VCH-06 — P2 — `destroy` يترك مرجعاً يتيماً ونصاً عن سند ممحي
- **status:** done (fix(vch-06))
- **Problem (ar):** `destroy` يعكس القيد المرتبط (`reference_id = voucher->id`) ثم يحذف السند (`VoucherController.php:399-406`). فيبقى القيد العكسي يحمل `reference_id` لسند **محذوف** (مرجع يتيم)، ونصّ القيد العكسي يذكر رقم السند الممحي `"{$voucher->voucher_number}"`. قد يكسر أي تتبّع لاحق للمرجع.
- **Evidence:** `VoucherController.php:390-409` · `AccountingService.php:214-223`.
- **Fix (ar):** عند الحذف: إمّا منع الحذف الصلب والاعتماد على الإلغاء/التعطيل، أو تنظيف المرجع (تعيين `reference_id=null` أو وضع علامة إلغاء) مع إبقاء رقم السند في النص للتدقيق.
- **Verify:** اختبار: حذف سند ⇒ لا سجل قيد يشير إلى سند غير موجود.
- **Acceptance:** صفر مرجع قيد يشير إلى سند غير موجود.

---

### FR-04 — P2 — تصدير Excel يدمج نصوص قاعدة البيانات بلا تهريب
- **status:** done (fix(fr-04))
- **Problem (ar):** ملفات التصدير تبني HTML بدمج مباشر لنصوص قاعدة البيانات (`$acc->name`، `$line->description`، `memo`) (`FinancialReportController.php:270,346-347,377,448,469`) بلا `htmlspecialchars`. وحُقول محرّرة من المستخدم (أسماء الحسابات/بيانات القيود) قد تحوي HTML/صيغاً ⇒ خطر XSS عند فتح الملف كمستند، وخطر صيغ CSV. كذلك اسم الملف يُدمج من معاملات التاريخ (`:203,316,407`).
- **Evidence:** `FinancialReportController.php:268-277,346-347,369-382,445-451,460-470` · رؤوس `Content-Disposition` `:298-303,392-397,488-493`.
- **Fix (ar):** تهريب كل نص ديناميكي عند بناء HTML (`e()`/`htmlspecialchars`)، وتحييد بادئات الصيغ، وتشذيب/تحقق من معاملات التاريخ المستخدمة في اسم الملف.
- **Verify:** اختبار: اسم حساب يحوي `<b>` لا يُفسَّر كوسم في الملف المُصدَّر.
- **Acceptance:** صفر حقن HTML/صيغ من بيانات المصدَّر.

---

### TRS-03 — P2 — تقرير الخزينة إجمالي بلا نموذج عكس/إلغاء
- **status:** done (fix(trs-03))
- **Problem (ar):** `index` يجمع كل السندات في المدى (`TreasuryReportController.php:18-34`) ويحسب `totalReceipts`/`totalPayments` إجمالاً؛ وجدول `vouchers` **بلا عمود `status`** (الإلغاء يُنفَّذ بقيد عكسي + سند مُقاصّ من الخزينة نفسها عبر مسارات أخرى — مثال `REV-SUB-` في `MonthlySubscriptionController:333`). فالنتيجة **صحيحة صافياً** لكن الإجماليات تُظهر الأصل والمُقاصّ منفصلين (تضخيم)، وبلا مؤشر إلغاء صريح. كذلك نافذة التاريخ الافتراضية (بداية الشهر→اليوم) ضمنية (`:14-15`).
- **Evidence:** `TreasuryReportController.php:11-38` · `..._create_vouchers_table.php` (بلا `status`) · `MonthlySubscriptionController.php:330-347`.
- **Fix (ar):** توثيق تعريف التقرير (إجمالي حركة مقابل صافي)، وإبراز أزواج الإلغاء/المُقاصّ بصرياً، ووضوح النافذة الافتراضية. لا تغيير في قيم الأرقام المرجعية.
- **Verify:** اختبار: سند مُقاصّ ⇒ يظهر بوضوح كإلغاء ويُصفَّر صافيه.
- **Acceptance:** تقرير الخزينة يفرّق بوضوح بين الحركة الإجمالية وصافيها بعد الإلغاء.

---

### VT-03 — P2 — `code` أنواع السندات قابل للفراغ وبلا تفرد
- **status:** done (fix(vt-03))
- **Problem (ar):** `code` مُتحقَّق منه `nullable|string|max:30` فقط (`VoucherTypeController.php:36,62`) والعمود nullable بلا قيد تفرد (migration `..._create_voucher_types_table_and_add_to_vouchers.php`)، فيمكن تكرار/إغفال كود النوع المُستخدم كمرجع تشغيلي.
- **Evidence:** `VoucherTypeController.php:33-44,59-70` · migration `voucher_types.code` nullable.
- **Fix (ar):** إمّا جعل `code` مطلوباً وفريداً (مع تجاهل السجل الحالي عند التحديث)، أو توثيق أنه اختياري غير مرجعي.
- **Verify:** اختبار: كود مكرّر ⇒ 422 عند اعتماد التفرد.
- **Acceptance:** دلالة `code` واضحة (فريد أو موثّق كغير مرجعي).

---

### CMP-03 — P2 — مقاييس الامتثال مثبّتة على `now()` بلا فترة
- **status:** done (fix(cmp-03))
- **Problem (ar):** `ComplianceController::index/printReport` (`ComplianceController.php:21-38`) يستدعيان `getComplianceMetrics()`/`getSmartAlerts()` بلا أي وسائط فترة، فتُحسب دائماً مقابل اللحظة الحالية ⇒ نتائج غير قابلة لإعادة الإنتاج/الرجوع الزمني في التدقيق.
- **Evidence:** `ComplianceController.php:21-38` · `ComplianceService.php` (`getComplianceMetrics:20` · `getSmartAlerts:152`).
- **Fix (ar):** تمرير تاريخ/فترة اختيارية إلى الخدمة (افتراضياً الآن) لدعم التقارير الرقابية الرجعية.
- **Verify:** اختبار: تمرير `as_of` تاريخ سابق يغيّر المقاييس بما يوافق ذلك التاريخ.
- **Acceptance:** مقاييس الامتثال قابلة للتحديد الزمني.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **XC-02 (P0) يسبق FR/AR/TRS/XC-01:** لا تنفّذ أي فلترة تقارير أو مطابقة قبل اعتماد سياسة العكس الموحّدة وتطبيقها في مصدر واحد. هذا الملف يمدّ XC-01 (الأخت) بدليله التنفيذي.
2. **الحاكمية على المالية:** كل مسار مالي (سندات/قيود/تقارير/امتثال) يجب أن يحمل `can:` — واجهت VCH-04 · VT-02 · TRS-02 · CMP-01 · CMP-02. التزم بأسماء البوابات القائمة (`journal_entry.*`, `accounts.manage`, `settings.rules.manage`).
3. **قاعدة الـresources الموحّدة:** أي `Route::resource` يجب أن يطابق دوال المتحكّم (تنفيذ أو `->only/->except`) — تتكرر (VT-01).
4. **لا إنشاء حسابات صامت (INV-05):** امتداد لملفات سابقة — VCH-05.
5. **قاعدة «لا فرع ميت»:** الشروط التي لا تتحقق أبداً تُزال/تُوثّق — VCH-03.
6. **اتساق المدخلات:** لا مدخل مستخدم يصل إلى ترتيب/عمود استعلام بلا قائمة بيضاء — TRS-01.
7. **السجلات القائمة هي الحارس:** `FinancialReportsAndReconciliationsTest` · `ReportsIntegrityAndReconciliationTest` · `GovernanceTest` · `ForensicLedgerAndBankAccountsTest` لا تُخفض قيمها ولا تُعدَّل لتمرير إصلاح.
8. **صفر تغيير رقمي:** لا يغيّر أي إصلاح هنا رقماً نهائياً لأي صرف/تحصيل/قيد قائم (عدا إصلاح تحريف XC-02 نفسه، وهو تصحيح خطأ لا تغيير سياسة).

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل · لا تدهور | بعد كل fix |
| `php artisan test --filter=FinancialReportsAndReconciliationsTest` | أخضر بنفس القيم + تغطية عكس جديدة | بعد XC-02/FR-01 |
| `php artisan test --filter=TreasuryReportTest` | أخضر (1000 / 250) | بعد TRS-01/TRS-03 |
| `php artisan test --filter=VoucherTest` | أخضر + تغطية سقف المادة 18 | بعد VCH-01/VCH-02 |
| `php artisan route:list --path=voucher-types` | بلا مسار بلا دالة + بوابة على الكتابة | بعد VT-01/VT-02 |
| `php artisan route:list --path=vouchers` | بوابة على الكتابة | بعد VCH-04 |
| `php artisan route:list --path=reports` | بوابة عرض | بعد TRS-02 |
| `php artisan route:list --path=compliance` | بوابة | بعد CMP-01 |
| `php artisan route:list` | صفر مسار مُعرّف يشير لدالة غائبة | تحقق عام |

> ملاحظة: بيئة المراجعة PowerShell بلا `rg` — مرّر المسار صراحةً للأوامر.

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي صرف/تحصيل/قيد قائم (عدا تصحيح تحريف XC-02).
- أعمدة مالية `DECIMAL` — ممنوع float/double في الخزن.
- منطق `AccountingService` التوازني (bcmath 4) و`reverseJournalEntry` و`FinancialPeriodService::assertOpen` بلا مساس بالسلوك (تُطبَّع **قراءته** فقط بعد قرار XC-02).
- `lockForUpdate` (الأقفال التشاؤمية) بلا إضعاف.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا حذف ملفات من القرص؛ لا `git filter-repo`.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. XC-02 · VCH-01..06 · VT-01..03 · FR-01 · FR-04 · TRS-01..03 · CMP-01..03 · JE-01..02 بحالة `done` (20 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتيجة: `FinancialReportsAndReconciliationsTest` و`ReportsIntegrityAndReconciliationTest` و`GovernanceTest` بنفس القيم قبل/بعد (عدا اختبارات جديدة مضافة).
4. كل مسار مُعرّف يشير لدالة موجودة؛ كل مسار مالي/تقارير/امتثال محكوم ببوابة؛ صفر route مستدعى في view غير معرّف.
5. سياسة العكس موثّقة وموحّدة (مصدر واحد)، وصفر زوج عكس لا يتصفّر في أي تقرير أو خدمة.
6. سندات مالية مطابقة لقيودها؛ صفر إنشاء حسابات صامت؛ صفر مدخل مستخدم يصل مباشرة إلى ترتيب استعلام.
7. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — أهمّه قرار سياسة العكس XC-02).

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل (الدفعة الرابعة). **20 ملاحظة (1 P0 · 10 P1 · 9 P2)** في نطاق نواة المحاسبة والقوائم المالية: السندات وأنواعها، القيود اليدوية، ميزان المراجعة/الأستاذ/الدخل والتصدير، تقرير الخزينة، ولوحة الامتثال. لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة.

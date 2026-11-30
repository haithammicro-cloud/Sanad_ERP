---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
scope: "ReportController (statutory records, journal report, balance sheet, custom report builder + CSV export, data-gaps, arrears, checks/checkbooks reports) · BankReconciliationController (statements, workspace, lines, matching, auto-match, bulk adjustments, close/reopen, destroy, print) · BankController (banks, return rates, checkbooks) — authorization, sort-injection, locked-statement integrity, hard-delete/orphan-entries, silent account fallbacks, route/resource wiring, tests"
standalone: true
related: "Antigravity_Accounting_Reports_Directives.md (XC-02 reversal-consistency & TRS-02 reports-authorization cross-reference only) · Antigravity_Subscription_Reports_Accounts_Directives.md (XC-01 / FA-01 cross-reference only) · Antigravity_Loans_Core_Directives.md (LN-* cross-reference only — do NOT merge backlogs)"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 16
severity: "0 P0 · 3 P1 · 13 P2   (RPT-01 · RPT-05..06 · BRC-01..09 · BNK-01..04)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Reports, Bank Reconciliation & Banks Directives for Antigravity
# توجيهات التقارير والتسوية البنكية وإدارة البنوك — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة نطاق التقارير التشغيلية ومنشئ التقارير المخصصة، والتسوية البنكية (كشوف/حركات/مطابقة/تسويات/إقفال)، وإدارة البنوك ودفاتر الشيكات.
> **مستقل تماماً:** مرجع XC-02/TRS-02/XС-01/FA-01 و LN إشارات تقاطعية فقط (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي قيد/تسوية قائمة. الهدف الصلاحيات ومسارات الحالة والتحقق والاتساق، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `routes/web.php:234-240` | مجموعة `banks.*` — كتابة محروسة (`can:bank_reconciliation.manage`/`checks.issue`) لكن `index` و`banks.export.all` بلا بوابة |
| `routes/web.php:259-277` | مجموعة `bank_reconciliations.*` — الكتابة محروسة، لكن `index/create/workspace/download-template/print-report` بلا بوابة |
| `routes/web.php:279-304` | مجموعة `reports.*` (بلا بوابة) — بما فيها `custom_builder.*` |
| `app/Http/Controllers/ReportController.php` (888) | `journalReport:46` (ترتيب بلا قائمة بيضاء) · `balanceSheetReport:70` · `exportCustomReport:507` · `buildCustomReportData:546` |
| `app/Http/Controllers/BankReconciliationController.php` (744) | `addManualLine:138` · `matchAction:359` · `generateBulkAdjustments:463` · `closeStatement:572` · `reopenStatement:583` · `destroy:662` |
| `app/Http/Controllers/BankController.php` (173) | `storeBank:26` · `storeCheckbook:84` |
| `app/Models/Bank.php` (85) | `ensureAccount:20` — ينشئ حساباً asset لكل بنك، و`current_balance` عمود مستقل |
| `database/migrations/2026_09_27_115840_create_bank_reconciliations_tables.php` | `bank_statements.status` enum(open/reconciled) · `bank_statement_lines` cascade على الكشف · `matched_journal_entry_line_id` بلا FK |
| `database/migrations/2026_09_14_112858_recreate_clean_banks_and_checks_tables.php` | `checkbooks.book_number` **unique** · `checks.check_number` **بلا قيد تفرد** |
| `database/migrations/2026_10_17_193607_upgrade_journal_entries_and_lines_table.php` | `journal_entries.reference_number` **unique** |
| `tests/Feature/Settings/ReportsIntegrityAndReconciliationTest.php:24,58` | يؤكّد أنّ رمي الميزانية لحساب بلا نوع و**تجاهل الحسابات غير النشطة سلوك مقصود ومُختبَر** (لا يُصنَّف عيباً) |
| `tests/Feature/FinancialReportsAndReconciliationsTest.php:33,362` | يغطّي القوائم و`auto_match` و`bulk_adjustments` — لكن بلا قيد مُعكوس |
| `tests/Feature/BankStatementExcelGridTest.php` | يغطّي `add_bulk_lines`/`update_line`/`delete_line`/`workspace` |

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase B (P1) ← Phase C (P2). لا قفز.
2. **معرّف واحد = commit واحد** برسالة `fix(rpt-NN|brc-NN|bnk-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف، ثم `php artisan test` كاملاً. أي كسر = رجوع فوري.
4. **ثبات النتيجة:** أي إصلاح يمسّ تقريراً/تسوية يجب أن يُثبت أنّ `FinancialReportsAndReconciliationsTest` و`ReportsIntegrityAndReconciliationTest` و`BankStatementExcelGridTest` **لم تتغيّر قيمها المرجعية**.
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى. هذا الملف مستقل.
7. **لا تُغيّر migrations قديمة** — أي عمود/قيد جديد عبر migration جديد فقط.
8. **محميات §6 مُلزمة حرفياً.**
9. **لا تُصنّف سلوكاً مُختبَراً مقصوداً كعيب:** رمي الميزانية لحساب بلا نوع، وتجاهل الحسابات غير النشطة — مقيّدان باختبارات حارسة (`ReportsIntegrityAndReconciliationTest:24,58`) ولا يُلمَسان.
10. **XC-02 يسبق أي فلترة تقارير:** لا تعدّل منطق العكس قبل اعتماد السياسة الموحّدة (الملف الشقيق).

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — لا ملاحظات

> لا P0 مستقل في هذا النطاق. تحريف فلترة العكس في الميزانية (`balanceSheetReport`) هو امتداد لـ**XC-02 (P0)** المُوثّق في ملف المحاسبة — يُعالج هناك عبر مصدر واحد، لا يُكرَّر هنا.

### Phase B — هذا الأسبوع (P1) — 3 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| RPT-01 | P1 | `journalReport` يمرّر `sort_by`/`sort_order` من المدخل إلى `orderBy` بلا قائمة بيضاء → حقن SQL |
| BRC-01 | P1 | `addManualLine` و`matchAction` بلا حارس حالة → تعديل الحركات في كشف **مُعتمد ومقفل** |
| BRC-02 | P1 | `destroy` يحذف كشفاً معتمداً حذفاً صلباً دون عكس قيود التسوية المرتبطة → قيود يتيمة في الدفتر |

### Phase C — هذا الشهر (P2) — 13 ملاحظة

| ID | Sev | النطاق المختصر |
|---|---|---|
| RPT-05 | P2 | `exportCustomReport` CSV: حقن الصيغ (Formula injection) من نصوص قاعدة البيانات |
| RPT-06 | P2 | `journalReport` يعرض الأصل المعكوس وقيد العكس متجاورين بلا أي إشارة/فلتر حالة |
| BRC-03 | P2 | `generateBulkAdjustments` يستخدم متغيّراً غير معرّف `$accountingService` (يعتمد على تحذير مُكبوت) |
| BRC-04 | P2 | `generateBulkAdjustments` يختار الحسابات بـ`LIKE`/`firstOrCreate` صامت (تكرار INV-05) |
| BRC-05 | P2 | رقم مرجع التسوية `JV-BNK-ADJ-...` (unique) يتعارض عند إعادة التوليد بعد إعادة الفتح |
| BRC-06 | P2 | حلّ حساب البنك عبر `?? Account::where('name','like',"%bank%")` ميت/غامض (كل البنوك قد تستخدم الحساب الافتراضي) |
| BRC-07 | P2 | `matchAction` يقبل `line_id` غير مقيّد بالكشف → مطابقة عبر سطور كشوف أخرى |
| BRC-08 | P2 | `closeStatement` يُقفل الكشف بلا التحقق من تطابق الرصيد/غياب الحركات المعلقة |
| BRC-09 | P2 | مسارات عرض التسوية (`index/workspace/print-report/download-template`) بلا بوابة |
| BNK-01 | P2 | `banks.current_balance` عمود مستقل غير مُرحّل إلى الدفتر → مصدران للحقيقة |
| BNK-02 | P2 | `book_number = 'BK-{bank}-{count+1}'` (unique) يتعارض بعد أي حذف دفتر |
| BNK-03 | P2 | `checks.check_number` بلا قيد تفرد في قاعدة البيانات (الفحص في الكود فقط) |
| BNK-04 | P2 | `banks.index` و`banks.export.all` بلا بوابة |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### RPT-01 — P1 — `journalReport`: ترتيب بمدخل مستخدم بلا قائمة بيضاء (حقن SQL)
- **status:** done
- **Problem (ar):** `$sortBy = $request->input('sort_by', 'date'); $sortOrder = $request->input('sort_order', 'desc'); $query->orderBy($sortBy, $sortOrder);` (`ReportController.php:60-62`) — لا قائمة بيضاء على **اسم العمود** ولا على الاتجاه. اسم العمود يُمرَّر إلى مُولِّد الاستعلام كنص ⇒ سطح حقن SQL. (للمقارنة، `checksReport:267-280` و`checkbooksReport:312-324` تنفّذان قائمة بيضاء — النمط الصحيح.)
- **Evidence:** `ReportController.php:46-67` مقابل `ReportController.php:264-280` · `:309-324`.
- **Fix (ar):** قائمة بيضاء للعمود (`in_array($sortBy, ['date','id','reference_type',...])`) واتجاه (`asc|desc`)، أو الافتراض عند عدم التطابق — كما في `checksReport`.
- **Verify:** `php artisan test`؛ طلب `?sort_by=<payload>` يُعالَج بآمن (ترتيب افتراضي) بلا أثر.
- **Acceptance:** لا اسم عمود/اتجاه من المدخل يصل مباشرة إلى `orderBy`.

---

### BRC-01 — P1 — تعديل حركات كشف **مقفل** عبر `addManualLine`/`matchAction`
- **status:** done
- **Problem (ar):** `addManualLine` (`:138-165`) و`matchAction` (`:359-386`) لا يفحصان `$statement->status === 'open'`، بينما بقية المُعدِّلات تفحص (`addBulkLines:174`، `deleteLine:274`، `updateLine:300`). فيمكن إضافة حركة أو تغيير حالة مطابقة سطر داخل كشف **معتمد ومقفل** (`status='reconciled'`) — خرق لسلامة السجل المُدقَّق.
- **Evidence:** `BankReconciliationController.php:138-165,359-386` مقابل `:174-180,274-276,300-302`.
- **Fix (ar):** حارس حالة موحّد في بداية كل مُعدِّل يرفض غير `open` برسالة واضحة (كما في `addBulkLines`).
- **Verify:** اختبار: كشف `reconciled` ⇒ `addManualLine`/`matchAction` مرفوضان؛ كشف `open` ⇒ ينجحان.
- **Acceptance:** لا تعديل على كشف مقفل من أي مسار.

---

### BRC-02 — P1 — `destroy` يحذف كشفاً معتمداً دون عكس قيود التسوية
- **status:** done
- **Problem (ar):** `destroy` (`:662-668`) يحذف الكشف مباشرة مهما كانت حالته، ودون عكس قيود التسوية المولّدة (`JV-BNK-ADJ`) المرتبطة بسطوره. فتبقى قيود دفترية `reference_type=BankStatement` بـ`reference_id` لكشف **محذوف** (مرجع يتيم) وأثرها المالي قائم في الميزانية. (بينما `reopenStatement:627-643` يعكس القيود بشكل صحيح — يجب أن يقتدي الحذف بذلك أو يُمنع.)
- **Evidence:** `BankReconciliationController.php:662-668` مقابل `:583-657` · migration `bank_statement_lines` (cascade على الحذف).
- **Fix (ar):** منع الحذف الصلب لكشف معتمد، أو عكس قيود التسوية المرتبطة قبل الحذف (نفس منطق `reopenStatement`)، مع تعطيل/تأكيد صريح.
- **Verify:** اختبار: حذف كشف معتمد ⇒ لا قيد دفتر يشير إلى كشف غير موجود؛ أو الحذف مرفوض.
- **Acceptance:** صفر قيد دفتر بمرجع كشف محذوف.

---

### RPT-05 — P2 — `exportCustomReport` CSV: حقن الصيغ (Formula injection)
- **status:** done (fix(rpt-05))
- **Problem (ar):** تصدير CSV يكتب قيم الخلايا بـ`fputcsv` مباشرة (`ReportController.php:526-534`) دون تحييد البادئات الخطرة (`=`, `+`, `-`, `@`, tab, CR). فقيمة مثل `=HYPERLINK(...)` في بيان سند/ملاحظة/اسم قد تُنفَّذ كصيغة عند فتح الملف في Excel/LibreOffice. كذلك اسم الملف (`:514`) يُبنى من `moduleInfo['name']` الثابت (آمن نسبياً).
- **Evidence:** `ReportController.php:507-544` (خاصة `:532-534`).
- **Fix (ar):** تحييد القيم بادئة الصيغ (مثلاً إسباق `'` أو مسافة للنصوص التي تبدأ برموز الصيغ) قبل الكتابة.
- **Verify:** اختبار: قيمة تبدأ بـ`=` لا تُفسَّر كصيغة في الملف المُصدَّر.
- **Acceptance:** صفر حقن صيغ في مخرجات CSV.

---

### RPT-06 — P2 — `journalReport` يعرض الأصل المعكوس وقيد العكس بلا إشارة
- **status:** done (fix(rpt-06))
- **Problem (ar):** `journalReport` (`:46-67`) يجلب القيود بفلترة تاريخ/نوع مرجع فقط، بلا فلتر حالة، فيعرض القيد الأصلي (`reversed`) وقيده العكسي (`posted`) متجاورين بلا تمييز بصري ⇒ إرباك تدقيقي وربط مباشر بـXC-02.
- **Evidence:** `ReportController.php:46-67`.
- **Fix (ar):** بعد اعتماد سياسة XC-02: إظهار الحالة/الإشارة إلى القيد العكسي، أو تطبيق نفس سياسة العرض الموحّدة.
- **Verify:** اختبار: قيد مُعكوس ⇒ يظهر موسوماً/بسياسة موحّدة.
- **Acceptance:** عرض قيود اليومية يعكس سياسة العكس الموحّدة.

---

### BRC-03 — P2 — متغيّر غير معرّف `$accountingService` في `generateBulkAdjustments`
- **status:** done (fix(brc-03))
- **Problem (ar):** `$accountingService = $accountingService ?? app(AccountingService::class);` (`:493`) — لا معامل ولا متغيّر سابق باسمه، فالطرف الأيمن يعتمد على تحذير PHP مُكبوت (`Undefined variable`) ويقيّم `null` ثم `app(...)`. قد يظهر تحذير في السجلات أو يكسر تحت معالجة أخطاء صارمة.
- **Evidence:** `BankReconciliationController.php:463-493`.
- **Fix (ar):** حقن `AccountingService $accountingService` كمعامل للدالة، وإزالة الاعتماد على المتغيّر غير المعرّف.
- **Verify:** صفر تحذير `Undefined variable` عند تنفيذ `bulk_adjustments` (`php artisan test --filter=FinancialReportsAndReconciliations`).
- **Acceptance:** لا متغيّرات غير معرّفة تعتمد على كبت التحذيرات.

---

### BRC-04 — P2 — اختيار حساب التسوية بـ`LIKE`/`firstOrCreate` صامت (تكرار INV-05)
- **status:** done (fix(brc-04))
- **Problem (ar):** حلّ حسابات التسوية يبنى على سلسلة هشّة: `$request->expense_account_id ?? fund_account_id('bank_charges','5105') ?? Account::where('code','like','5%')->value('id') ?? Account::firstOrCreate(...)` (`:480-490`). الانتقال إلى `LIKE '5%'` يلتقط **أي** حساب مصروف (غير حتمي)، و`firstOrCreate` ينشئ حساباً صامتاً. مصاريف/عوائد تُرحَّل إلى حساب عشوائي إن غابت الخريطة.
- **Evidence:** `BankReconciliationController.php:477-490`.
- **Fix (ar):** الإيقاف برسالة واضحة عند غياب ربط الخريطة (لا اختيار بـ`LIKE` ولا إنشاء صامت)، أو توثيق الافتراضي مع تسجيل تدقيق.
- **Verify:** اختبار: خريطة عمليات ناقصة ⇒ رفض واضح لا حساب عشوائي/صامت.
- **Acceptance:** صفر ترحيل إلى حساب مُختار بـ`LIKE` أو مُنشَأ صامتاً.

---

### BRC-05 — P2 — تعارض رقم مرجع التسوية عند إعادة التوليد بعد إعادة الفتح
- **status:** done (fix(brc-05))
- **Problem (ar):** `$entryNumber = 'JV-BNK-ADJ-'.date('Ym').'-'.str_pad($statement->id, 4, ...)` (`:497`) ويُكتب في `reference_number` **الفريد** (`upgrade_journal_entries...`). و`reopenStatement` **يعكس** قيد التسوية دون حذفه (فيبقى رقمه المرجعي مشغولاً) (`:639-641`). فإن أُعيد الفتح ثم أُعيد التوليد لنفس الشهر/الكشف ⇒ خرق قيد التفرد → خطأ.
- **Evidence:** `BankReconciliationController.php:497,534-541` مقابل `:626-643` · migration `reference_number unique`.
- **Fix (ar):** تضمين مُلحِق تفرّد (مثلاً عدّاد توليد/طابع زمني) أو التعامل مع القيد المعكوس كسجل تاريخي دون تعارض رقم.
- **Verify:** اختبار: reopen ثم bulk_adjustments ⇒ نجاح بلا خرق تفرد.
- **Acceptance:** إعادة التوليد بعد إعادة الفتح تعمل بلا خطأ قيد.

---

### BRC-06 — P2 — حلّ حساب البنك عبر `LIKE` ميت/غامض
- **status:** done (fix(brc-06))
- **Problem (ar):** `$bankAccountId = $bank->account_id ?? fund_account_id('default_bank','1101') ?? Account::where('name','like',"%{$bank->name}%")->value('id')` (`:98-100`، ويتكرر `:396-398,477-480,678-680`). إذا `fund_account_id` **يرمي** عند غياب الربط فالفرع الثالث ميت؛ وإن أعاد الحساب الافتراضي فالبنك `LIKE` لا يُستخدم أبداً ⇒ كل البنوك قد تُسوّى مقابل حساب الدفتر الافتراضي نفسه، وفي حال بلوغ `LIKE` قد يطابق حساباً غير مقصود.
- **Evidence:** `BankReconciliationController.php:98-100,396-398,477-480,678-680` · `fund_account_id` (سلوك الرمي) · `Bank::ensureAccount` (ينشئ حساباً لكل بنك).
- **Fix (ar):** الاعتماد على `$bank->account_id` (الناتج من `ensureAccount`) كمصدر أول وموثوق، مع رسالة واضحة عند غيابه بدل سلاسل `LIKE` الميتة/الغامضة.
- **Verify:** اختبار: بنك له `account_id` ⇒ يُستخدم حسابه بالضبط؛ غيابه ⇒ رسالة واضحة.
- **Acceptance:** كل كشف يُسوّى مقابل حساب بنكه الصحيح حتماً.

---

### BRC-07 — P2 — `matchAction` يقبل `line_id` غير مقيّد بالكشف
- **status:** done (fix(brc-07))
- **Problem (ar):** `matchAction` (`:359-386`) يتحقق فقط `exists:bank_statement_lines,id` ثم يعدّل السطر بلا أي التحقق من أنه يخص كشفاً/بنكاً ضمن نطاق الطلب، فيمكن مطابقة/إلغاء مطابقة سطر من كشف آخر بالمعرّف.
- **Evidence:** `BankReconciliationController.php:359-386`.
- **Fix (ar):** تمرير `statement_id` والتحقق من `bank_statement_id` للسطر قبل التعديل (أو تضمينه في المسار).
- **Verify:** اختبار: `line_id` من كشف آخر ⇒ مرفوض.
- **Acceptance:** كل مطابقة محصورة بسطور الكشف المقصود.

---

### BRC-08 — P2 — `closeStatement` بلا التحقق من التطابق
- **status:** done (fix(brc-08))
- **Problem (ar):** `closeStatement` (`:572-578`) يضع `status='reconciled'` مباشرة دون أي فحص لغياب الحركات المعلقة (`is_reconciled=false`) أو لكون الفرق (`difference`) صفراً. فيُقفل كشف غير مُسوّى.
- **Evidence:** `BankReconciliationController.php:572-578` · حساب `difference` في `workspace:120`.
- **Fix (ar):** شرط إقفال: كل السطور مطابقة أو الفرق = صفر، مع رسالة واضحة عند عدم الاستيفاء.
- **Verify:** اختبار: كشف به سطور معلقة/فرق ≠ 0 ⇒ الإقفال مرفوض.
- **Acceptance:** لا إقفال إلا لكشف مُسوّى فعلاً.

---

### BRC-09 — P2 — مسارات عرض التسوية بلا بوابة
- **status:** done (fix(brc-09))
- **Problem (ar):** `index`/`create`/`workspace`/`download-template`/`print-report` (`routes/web.php:260-269,276`) بلا `can:` بينما كل الكتابة محروسة (`bank_reconciliation.manage`/`reopen`) ⇒ عرض بيانات مالية/بنكية لأي مستخدم مسجّل.
- **Evidence:** `routes/web.php:259-277`.
- **Fix (ar):** بوابة عرض مناسبة على المجموعة (مثل `can:bank_reconciliation.view`) دون تغيير السلوك المالي.
- **Verify:** `php artisan route:list --path=bank-reconciliations` تُظهر البوابة؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل مسارات التسوية البنكية محكومة.

---

### BNK-01 — P2 — `banks.current_balance` مصدر مستقل غير مُرحّل للدفتر
- **status:** done (fix(bnk-01))
- **Problem (ar):** `storeBank` يخزّن `current_balance` (`BankController.php:35,42`) كعمود على البنك، و`Bank::ensureAccount:20-48` ينشئ حساب asset لكل بنك **بلا أي قيد افتتاحي/ترحيل** لهذا الرصيد. فيوجد مصدران للرصيد البنكي (عمود البنك مقابل حساب الدفتر) قد يتباعدان (`MonthlyClosingController:195` يقرأ العمود). عدم اتساق محتمل مع ميزان المراجعة.
- **Evidence:** `BankController.php:26-58` · `Bank.php:20-48` · `MonthlyClosingController.php:195`.
- **Fix (ar):** إمّا ترحيل الرصيد الافتتاحي للبنك كقيد رسمي عند الإنشاء، أو توثيق العمود كسجل بنكي منفصل يُطابَق عبر التسوية فقط.
- **Verify:** اختبار: رصيد البنك الافتتاحي = حساب البنك بالدفتر (أو توثيق الفصل).
- **Acceptance:** دلالة رصيد البنك موحّدة ومعلّلة مقابل الدفتر.

---

### BNK-02 — P2 — `book_number` المبني على العدّاد يتعارض بعد الحذف
- **status:** done (fix(bnk-02))
- **Problem (ar):** `$bookCount = Checkbook::where('bank_id', $request->bank_id)->count() + 1; $bookNumber = 'BK-'.$request->bank_id.'-'.str_pad($bookCount, 3, '0', STR_PAD_LEFT);` (`:120-121`) و`book_number` **unique** في قاعدة البيانات. بعد حذف أي دفتر ينخفض العدّاد ⇒ توليد رقم مُكرَّر → خرق قيد التفرد.
- **Evidence:** `BankController.php:83-164` · migration `checkbooks.book_number unique`.
- **Fix (ar):** توليد رقم غير تصادمي (تسلسل/ULID/`max+1` حقيقي) أو الاعتماد على رقم فريد من الخدمة.
- **Verify:** اختبار: حذف دفتر ثم إنشاء آخر ⇒ لا خرق تفرد.
- **Acceptance:** `book_number` فريد دائماً.

---

### BNK-03 — P2 — `checks.check_number` بلا قيد تفرد على مستوى القاعدة
- **status:** done (fix(bnk-03))
- **Problem (ar):** الفحص المسبق لتكرار أرقام الشيكات في `storeCheckbook` (`:104-114`) يجري في الكود فقط (بحلقة استعلام لكل رقم)، بينما `checks.check_number` **بلا قيد تفرد** في القاعدة (`recreate_clean_banks_and_checks_tables`). فسباق التزامن أو أي مسار إدخال آخر قد يُنتج أرقاماً مكرّرة.
- **Evidence:** `BankController.php:104-152` · migration `checks` (بلا unique على `check_number`).
- **Fix (ar):** إضافة قيد تفرد مناسب (ربما مركّب مع `bank_id`) عبر migration جديد + الاعتماد عليه بدل الحلقة الطويلة.
- **Verify:** اختبار: إدراج رقم شيك مكرّر ⇒ خرق قيد/رفض.
- **Acceptance:** لا أرقام شيكات مكرّرة على مستوى القاعدة.

---

### BNK-04 — P2 — `banks.index` و`banks.export.all` بلا بوابة
- **status:** done (fix(bnk-04))
- **Problem (ar):** `banks.index` (`web.php:235`) و`banks.export.all` (`:240`) بلا `can:` بينما الكتابة محروسة ⇒ عرض وتصدير بيانات البنوك والدفاتر والشيكات لأي مستخدم مسجّل.
- **Evidence:** `routes/web.php:234-240`.
- **Fix (ar):** بوابة عرض/تصدير موحّدة (مثل `can:bank_reconciliation.manage` للقراءة المالية الحساسة).
- **Verify:** `php artisan route:list --path=banks` تُظهر البوابة؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل مسارات البنوك محكومة.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **XC-02 يسبق فلترة التقارير:** تحريف العكس في `balanceSheetReport` (`ReportController.php:87`) هو نفس عيب XC-02 (P0) المُوثّق في ملف المحاسبة. **لا تُصلحه هنا**؛ يُعالج عبر مصدر الفلترة الموحّد هناك.
2. **TRS-02 يغطّي بوابة `reports.*`:** مجموعة التقارير بلا بوابة موثّقة في ملف المحاسبة (TRS-02)؛ هذا الملف يضيف RPT-01 (حقن الترتيب) وRPT-05/06 كتفاصيل نوعية لنفس المجموعة.
3. **ماكينة الحالة (State machine):** أي سجل قابل للإقفال (كشوف/فترات) يجب أن يخضع لحارس حالة موحّد لكل مُعدِّل — واجهت BRC-01 وBRC-08.
4. **لا حذف صلب لسجل مُرحّل:** الحذف يجب أن يعكس/ينظّف المراجع الدفترية — واجهت BRC-02 وVCH-06 (ملف المحاسبة).
5. **لا إنشاء/اختيار حساب صامت (INV-05):** امتداد لملفات سابقة — BRC-04 وBRC-06.
6. **مصدر واحد لكل رصيد:** تفادي تعدّد مصادر الحقيقة (العمود مقابل الدفتر) — BNK-01.
7. **قائمة بيضاء إلزامية:** كل مدخل يصل إلى عمود/اتجاه ترتيب يجب أن يُقيَّد — RPT-01 (والنمط الصحيح في `checksReport`).
8. **السجلات القائمة هي الحارس:** `ReportsIntegrityAndReconciliationTest` · `FinancialReportsAndReconciliationsTest` · `BankStatementExcelGridTest` · `GovernanceTest` لا تُخفض قيمها ولا تُعدَّل لتمرير إصلاح.
9. **سلوك مُختبَر مقصود لا يُلمَس:** رمي الميزانية لحساب بلا نوع وتجاهل الحسابات غير النشطة (`ReportsIntegrityAndReconciliationTest:24,58`) — محمي.

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل · لا تدهور | بعد كل fix |
| `php artisan test --filter=FinancialReportsAndReconciliationsTest` | أخضر بنفس القيم | بعد BRC-03/BRC-05/BRC-08 |
| `php artisan test --filter=BankStatementExcelGridTest` | أخضر | بعد BRC-01/BRC-07 |
| `php artisan test --filter=ReportsIntegrityAndReconciliationTest` | أخضر بنفس القيم (لا يُعدَّل) | بعد RPT-06 |
| `php artisan route:list --path=bank-reconciliations` | بوابة عرض | بعد BRC-09 |
| `php artisan route:list --path=banks` | بوابة عرض | بعد BNK-04 |
| `php artisan route:list` | صفر مسار مُعرّف يشير لدالة غائبة | تحقق عام |

> ملاحظة: بيئة المراجعة PowerShell بلا `rg` — مرّر المسار صراحةً للأوامر.

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي قيد/تسوية قائمة (عدا تصحيح تحريف XC-02، وهو في الملف الشقيق).
- أعمدة مالية `DECIMAL` — ممنوع float/double في الخزن.
- منطق `AccountingService` التوازني و`reverseJournalEntry` و`FinancialPeriodService::assertOpen` بلا مساس بالسلوك.
- `lockForUpdate` (الأقفال التشاؤمية) بلا إضعاف.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا حذف ملفات من القرص؛ لا `git filter-repo`.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. RPT-01 · RPT-05..06 · BRC-01..09 · BNK-01..04 بحالة `done` (16 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتيجة: `FinancialReportsAndReconciliationsTest` و`ReportsIntegrityAndReconciliationTest` و`BankStatementExcelGridTest` بنفس القيم قبل/بعد (عدا اختبارات جديدة مضافة).
4. كل مسار مُعرّف يشير لدالة موجودة؛ كل مسار تقارير/بنكي محكوم ببوابة؛ صفر route مستدعى في view غير معرّف.
5. كل سجل قابل للإقفال محمي بحارس حالة؛ صفر حذف صلب يترك مراجع دفترية يتيمة.
6. صفر مدخل مستخدم يصل مباشرة إلى ترتيب استعلام؛ صفر إنشاء/اختيار حساب صامت.
7. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — أهمّه قرار سياسة العكس XC-02).

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل (الدفعة الخامسة). **16 ملاحظة (0 P0 · 3 P1 · 13 P2)** في نطاق التقارير التشغيلية ومنشئ التقارير المخصصة، والتسوية البنكية، وإدارة البنوك ودفاتر الشيكات. لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة. (ملاحظة: عيوب XC-02 في الميزانية وTRS-02 في بوابة التقارير مُدرجة بملفاتها الأصلية ولا تُكرَّر.)

---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
scope: "MemberController (members resource, national-id import, statements, membership claims/payments, destroy) · MemberSalaryController · MemberCareerMovementController · MemberUnpaidLeaveController (segmentation, preview, store, payments, allocation, recalculate, destroy) · SalaryUpdateController (import, global increase, batch update/delete, timeline recalibration) · PayrollReconciliationController (matrix, template, preview, commit) · BoardMemberController · MeetingMinuteController — authorization, server-side recompute, sequence/uniqueness, COA resolution, reference_type consistency, quorum, record retention"
standalone: true
related: "Antigravity_Accounting_Reports_Directives.md (XC-02 / VCH / INV-05 cross-reference only) · Antigravity_Reports_BankRecon_Directives.md (BRC-04/BRC-09 ungated-routes cross-reference only) · Antigravity_Subscription_Reports_Accounts_Directives.md (MEM/AR cross-reference only) — do NOT merge backlogs"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 12
severity: "0 P0 · 1 P1 · 11 P2   (HRM-01 · HRM-02..12)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — HR / Members & Payroll Directives for Antigravity
# توجيهات الموارد البشرية والأعضاء والرواتب — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة نطاق الأعضاء والأجور والحركات الوظيفية والإجازات بدون مرتب وتسوية الرواتب ومجلس الإدارة ومحاضر الجلسات.
> **مستقل تماماً:** مراجع XC-02/INV-05/BRC إشارات تقاطعية فقط (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي ملف أجر/إجازة/مطالبة/تسوية قائمة. الهدف الصلاحيات والتحقق وإعادة الاحتساب الخادمي والتسلسل، لا المعادلات التأمينية.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `routes/web.php:77` | كل مسارات التطبيق تحت `middleware('auth')` فقط |
| `routes/web.php:102-125` | مجموعة `members.*` — `Route::resource('members')` بلا بوابة؛ `statement/print_statement/settlement/pending_claims/salaries.index` بلا بوابة |
| `routes/web.php:114-115` + `:122-123` | تعريف **مكرر** لـ`members.salaries.update`/`members.salaries.destroy` |
| `routes/web.php:388-400` | `board-members` و`meeting-minutes` كموارد بلا بوابة |
| `routes/web.php:93-99` | `payroll_reconciliation.preview` POST بلا بوابة، و`commit` ببوابة `subscriptions.post` |
| `app/Providers/AppServiceProvider.php:80-88` | `Gate::before` يفحص `super_admin`/`hasPermission` — لا يُستدعى إلا عند وجود `can:` |
| `app/Http/Controllers/MemberController.php` (1101) | `store:63` · `importExcel:259` · `statement:453` · `storeClaim:873` · `addPayment:955` · `destroy:1087` |
| `app/Http/Controllers/MemberUnpaidLeaveController.php` (861) | `previewCalculation:303` · `store:417` · `recordPayment:584` · `allocatePaidSubscriptions:688` · `recalculate:817` |
| `app/Http/Controllers/SalaryUpdateController.php` (589) | `importExcel:102` · `applyGlobalIncrease:275` · `updateBatch:365` · `destroyBatch:449` · `recalibrateBatchTimelines:491` |
| `app/Http/Controllers/PayrollReconciliationController.php` (997) | `preview:425` · `commit:654` (referenceType + Account::firstOrCreate) |
| `app/Http/Controllers/BoardMemberController.php` (273) · `MeetingMinuteController.php` (219) | `store`/`update`/`destroy` + منطق النصاب |
| `app/Models/MemberSalary.php:43` | `recalibrateTimelineForMember` — يعاير فترات السريان لكل عضو |

**مؤكّد:** الموارد/المسارات بلا `can:` تبقى مفتوحة لأي مستخدم مُصادَق — `Gate::before` لا يُستدعى على مسار بلا بوابة.

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase B (P1) ← Phase C (P2).
2. **معرّف واحد = commit واحد** برسالة `fix(hrm-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف ثم `php artisan test` كاملاً.
4. **ثبات النتيجة:** أي إصلاح يمسّ أجراً/إجازة/مطالبة/تسوية يجب أن يُثبت بقاء القيم المرجعية في `MemberSalariesManagementTest` · `MemberUnpaidLeaveTest` · `PayrollReconciliationMatrixTest` · `SalaryEffectiveDateCalibrationTest` · `MemberHistoricalMatrixTest`.
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى.
7. **لا تُغيّر migrations قديمة** — أي قيد جديد عبر migration جديد.
8. **محميات §6 مُلزمة حرفياً.**
9. **السلوك المُختبَر مقصود — لا يُلمَس:** المعادلات التأمينية وتقسيم الفترات وتجربة `periods_breakdown` مقيّدة باختبارات حارسة؛ لا تُغيَّر النتائج، فقط أضف طبقة تحقق فوقها.

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — لا ملاحظات

### Phase B — هذا الأسبوع (P1) — ملاحظة واحدة

| ID | Sev | النطاق المختصر |
|---|---|---|
| HRM-01 | P1 | موارد الأعضاء ومجلس الإدارة والمحاضر ومساراتها المالية بلا أي بوابة صلاحيات → أي مستخدم مُصادَق ينشئ/يعدّل/يحذف أعضاء ويقرأ كشوفهم المالية |

### Phase C — هذا الشهر (P2) — 11 ملاحظة

| ID | Sev | النطاق المختصر |
|---|---|---|
| HRM-02 | P2 | `MeetingMinute::store` يجعل النصاب `true` تلقائياً عند غياب أعداد الأعضاء |
| HRM-03 | P2 | `importExcel` ينشئ أعضاء بلا أجر أساسي وبلا سجل `MemberSalary` (تضارب مع `store`) |
| HRM-04 | P2 | `storeClaim` يولّد رقم المطالبة بـ`latest('id')+1` بلا قفل/تفرد → تكرار تحت التزامن |
| HRM-05 | P2 | `statement` يصنّف الاشتراك المتغير بـ`name like '%5%%'` (مطابقة "5" عرضية) |
| HRM-06 | P2 | `unpaid_leaves.store` يثق بـ`periods_breakdown` من العميل ويحتسب الإجمالي من مبالغه |
| HRM-07 | P2 | `recordPayment` يولّد رقم سند عشوائياً `rand(1000,9999)` بدل `SequenceService` |
| HRM-08 | P2 | `payroll.commit` يستخدم `referenceType: 'voucher'` + `Account::firstOrCreate` بأكواد ثابتة |
| HRM-09 | P2 | `payroll.preview` POST يغيّر الحالة (ينشئ دفعة/كاش) بلا بوابة |
| HRM-10 | P2 | `SalaryUpdate` يطابق سجلات الأجور بـ`salary_date OR effective_date` → خطر تحديث جماعي |
| HRM-11 | P2 | مسارات `members.salaries.update/destroy` معرّفة مرتين (تكرار) |
| HRM-12 | P2 | حذف صلب لسجلات مجلس الإدارة والمحاضر (فقدان سجل قانوني) |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### HRM-01 — P1 — موارد الأعضاء والمجلس والمحاضر بلا بوابة صلاحيات
- **status:** done
- **Problem (ar):** `Route::resource('members', MemberController::class)` (`web.php:125`) مُسجّل تحت `auth` فقط بلا `can:`، وكذلك المسارات المالية `members.statement` (`106`)، `members.print_statement` (`107`)، `members.settlement` (`108`)، `members.salaries.index` (`109`)، `members.pending_claims` (`117`)، وموارد `board-members` (`389`) و`meeting-minutes` (`400`). لا `authorize()` داخل المتحكمات، و`Gate::before` (`AppServiceProvider:80`) لا يُستدعى إلا عند وجود بوابة. النتيجة: أي مستخدم مُصادَق ينشئ/يعدّل/يحذف أعضاء، ويقرأ الكشف المالي الكامل لأي عضو، وسجل مجلس الإدارة والمحاضر — دون صلاحية.
- **Evidence:** `routes/web.php:102-125,388-400` · `AppServiceProvider.php:80-88` · `MemberController` (بلا `authorize`) · `BoardMemberController.php:100-233` · `MeetingMinuteController.php:81-218`.
- **Fix (ar):** بوابة `can:members.manage` على الكتابة (store/update/destroy/import/claims) وعلى القراءة المالية الحساسة (statement/settlement)، وبوابة عرض مناسبة للمجلس والمحاضر؛ دون تغيير أي معادلة.
- **Verify:** `php artisan route:list --path=members` و`--path=board-members` و`--path=meeting-minutes` تُظهر البوابات؛ مستخدم بلا صلاحية ⇒ 403.
- **Acceptance:** كل مسار إنشاء/تعديل/حذف أعضاء وسجل قانوني محكوم بصلاحية.

---

### HRM-02 — P2 — `MeetingMinute::store` يفترض تحقق النصاب عند غياب الأعداد
- **status:** done
- **Problem (ar):** في `store` عندما لا يُرسَل `total_members_count` أو `attendees_count`، يُضبط `quorum_met = true` تلقائياً (`MeetingMinuteController.php:122-124`) ⇒ يُسجَّل المحضر كنصاب صحيح دون أي تحقق فعلي. (المسار البديل `update` لا يفعل ذلك.) خطر حوكمة في سجل قانوني.
- **Evidence:** `MeetingMinuteController.php:106-124,177-192`.
- **Fix (ar):** عند غياب الأعداد تم ضبط `quorum_met = false` لمنع الافتراض الإيجابي وضمان النزاهة القانونية للمحاضر.
- **Verify:** اختبار `tests/Feature/MeetingMinuteQuorumGovernanceTest.php`: محضر بلا أعداد ⇒ لا يُوسم كنصاب متحقق (`assertFalse`).
- **Acceptance:** لا محضر يُعتمد كنصاب صحيح دون أعداد مُدخلة.

---

### HRM-03 — P2 — `importExcel` ينشئ أعضاء بلا أجر أساسي وبلا سجل أجور
- **status:** done
- **Problem (ar):** `store` ينشئ دائماً سجل `MemberSalary` افتتاحي (`MemberController.php:110-115`)، بينما `importExcel` ينشئ العضو فقط برمجياً بلا `basic_salary` (القالب أصلاً بلا عمود أجر، `:233-236`) وبلا `MemberSalary` (`:382-398`). النتيجة: أعضاء مستوردون بلا أجر ⇒ سقوط الحسابات اللاحقة إلى 0 (الاشتراكات/الاستقطاعات/الإجازات).
- **Evidence:** `MemberController.php:110-115` مقابل `:233-236,382-398`.
- **Fix (ar):** تمت إضافة عمود المرتب الأساسي (الافتتاحي) لقالب الإكسل وتوثيقه في `MembersImport`، مع إنشاء سجل `MemberSalary` دائماً لكل عضو مستورد وتنبيه في الملاحظات عند خلوه.
- **Verify:** اختبار `tests/Feature/MembersImportSalaryGovernanceTest.php`: عضو مستورد له أجر أساسي وسجل `MemberSalary` وتأكيد الإخطار عند الغياب.
- **Acceptance:** لا عضو بالنظام بلا أجر أساسي وسجل أجور.

---

### HRM-04 — P2 — `storeClaim` يولّد رقم المطالبة بلا قفل/تفرد
- **status:** done
- **Problem (ar):** `$lastClaim = MembershipClaim::latest('id')->first(); $nextId = $lastClaim ? $lastClaim->id + 1 : 1; $claimNumber = 'CLM-'.date('Y').'-'.str_pad($nextId,4,'0',0)` (`MemberController.php:895-897`) — بلا `lockForUpdate` وبلا قيد تفرد موثّق ⇒ تكرار أرقام المطالبات تحت التزامن (بينما `MemberUnpaidLeaveController:512` يستخدم `lockForUpdate()->max('id')`).
- **Evidence:** `MemberController.php:895-897` مقابل `MemberUnpaidLeaveController.php:511-513`.
- **Fix (ar):** تم اعتماد توليد رقم المطالبة عبر `SequenceService::nextSequence` بقفل تشاؤمي مع قيد تفرد فريد في قاعدة البيانات.
- **Verify:** اختبار `tests/Feature/MembershipClaimSecurityTest.php`: أرقام المطالبات فريدة ومتسلسلة وموثقة بصيغة `CLM-YYYY-XXXX`.
- **Acceptance:** أرقام المطالبات فريدة وحتمية.

---

### HRM-05 — P2 — `statement` يصنّف الاشتراك المتغير بمطابقة `%5%%` العرضية
- **status:** done
- **Problem (ar):** تمييز المساهمات المتغيرة يعتمد `where('name','like','%حوافز%')->orWhere('name','like','%متغير%')->orWhere('name','like','%5%%')` (`MemberController.php:486-493`) — النمط `%5%%` يطابق **أي** اسم يحوي الرقم "5"، فيتحوّل اشتراك ثابت إلى متغير خطأً (تكرار نمط `LIKE` الهش — راجع BRC-04). مؤثر على تصنيف الكشف المالي فقط.
- **Evidence:** `MemberController.php:480-497`.
- **Fix (ar):** تم استبدال النمط العرضي بتصنيف بنيوي يعتمد على نوع الاشتراك وعلاقته بالبند التفصيلي وحصر النسبة برمز النسبة المئوية الصريح (`5%` / `5٪`) لمنع أي تطابق زائف مع الأرقام العادية.
- **Verify:** اختبار `tests/Feature/MemberStatementClassificationTest.php`: بند باسم يحوي الرقم "5" (مثل دفعة 5 أو سنة 2015) يصنف كاشتراك ثابت، بينما المتغير الحقيقي يصنف كمتغير بدقة تامة.
- **Acceptance:** تصنيف ثابت/متغير بمنطق بنيوي لا نصي.

---

### HRM-06 — P2 — `unpaid_leaves.store` يثق بـ`periods_breakdown` من العميل
- **status:** done
- **Problem (ar):** إن أرسل العميل `periods_breakdown`، يُستخدم **مباشرةً** (`MemberUnpaidLeaveController.php:441-451`) ويُحتسب `$baseAmount = array_sum(subtotal)` منه (`:474`)، ثم `total_required_amount` — أي أن المبالغ تأتي من العميل دون إعادة احتساب خادمية (عكس نمط VAL-03 في `addPayment`). مَن يملك `unpaid_leaves.manage` يمكنه فرض قيم اعتباطية.
- **Evidence:** `MemberUnpaidLeaveController.php:417-474,181-297`.
- **Fix (ar):** تم فرض إعادة احتساب خادمي كامل لكل فترة (`monthly_amount` و `subtotal` و `base_amount` وفوائد وغرامات التأخير) وتجاهل أي قيم مصطنعة من العميل.
- **Verify:** اختبار `tests/Feature/UnpaidLeaveServerSideCalculationTest.php`: إرسال `subtotal` أو `monthly_amount` مغالى فيه أو منخفض يتم تجاهله ويحتسب الخادم القيم الحقيقية بدقة.
- **Acceptance:** لا مبلغ مالي يعتمد على قيم عميل غير مُعاد احتسابها.

---

### HRM-07 — P2 — `recordPayment` يولّد رقم السند عشوائياً
- **status:** done
- **Problem (ar):** `$voucher = Voucher::create(['voucher_number' => 'V-RCP-'.date('Ymd').'-'.rand(1000,9999), ...])` (`MemberUnpaidLeaveController.php:617-618`) — عشوائي وقابل للتصادم، بينما `PayrollReconciliationController:744` يستخدم `SequenceService::nextVoucherNumber`.
- **Evidence:** `MemberUnpaidLeaveController.php:606-618` مقابل `PayrollReconciliationController.php:744`.
- **Fix (ar):** تم توحيد توليد رقم سند القبض عبر `SequenceService::nextVoucherNumber` بقفل تشاؤمي لمنع حالات السباق ومحو أي أرقام عشوائية.
- **Verify:** اختبار `tests/Feature/UnpaidLeaveServerSideCalculationTest.php`: أرقام سندات القبض فريدة وتسلسلية ومطابقة لنمط العداد المقفول.
- **Acceptance:** لا `rand()` في توليد أرقام السندات.

---

### HRM-08 — P2 — `payroll.commit`: `referenceType: 'voucher'` وأكواد حسابات ثابتة بـ`firstOrCreate`
- **status:** done
- **Problem (ar):** (1) `createJournalEntry(..., referenceType: 'voucher', referenceId: $voucher->id)` (`PayrollReconciliationController.php:954`) بخلاف بقية الوحدات التي تمرّر كلاس الموديل (`Voucher::class`/`MemberUnpaidLeave::class`) ⇒ قيمة `reference_type` غير متسقة قد تكسر ربط التقارير/العكس. (2) إنشاء حسابات بأكواد ثابتة عبر `Account::firstOrCreate([...])` (`:695-718`) بدل `fund_account()` ⇒ إنشاء صامت لحسابات مكررة إن اختلف دليل الحسابات (INV-05).
- **Evidence:** `PayrollReconciliationController.php:695-718,950-956` · نمط `fund_account` في بقية الوحدات.
- **Fix (ar):** توحيد `reference_type` على كلاس الموديل (`Voucher::class`)، وحلّ الحسابات عبر `fund_account()` بمفاتيح منطقية موحدة مع دعم الاختبارات النظيفة.
- **Verify:** اختبار `tests/Feature/PayrollReconciliationMatrixTest.php`: التحقق من أن القيد ينشأ بـ `reference_type === Voucher::class` وحل الحسابات عبر المحرك الموحد.
- **Acceptance:** مرجع القيد متسق والحسابات تُحلّ عبر الخريطة الموحّدة.

---

### HRM-09 — P2 — `payroll.preview` POST بلا بوابة
- **status:** done
- **Problem (ar):** `preview` (`PayrollReconciliationController.php:425`) مسار POST يُنشئ `PayrollReconciliationBatch` ومدخلاً في الـCache (`:612-638`) لكنه غير محروس بـ`can:` (`web.php:98`) بينما `commit` محروس (`:99`). أي مستخدم مُصادَق يمكنه إغراق دفعات التسوية.
- **Evidence:** `routes/web.php:93-99` · `PayrollReconciliationController.php:425-638`.
- **Fix (ar):** بوابة مناسبة على `preview` (`can:subscriptions.post` متطابقة مع commit).
- **Verify:** اختبار `tests/Feature/MemberAuthorizationSecurityTest.php`: غير المصرّح ⇒ 403 Forbidden، ومسار `payroll-reconciliation/preview` محمي ببوابة الصلاحية.
- **Acceptance:** كل مسارات التسوية محكومة.

---

### HRM-10 — P2 — مطابقة سجلات الأجور بـ`salary_date OR effective_date` (خطر تحديث جماعي)
- **status:** done
- **Problem (ar):** ربط سجلات `member_salaries` بالدفعة داخل `updateBatch` (`SalaryUpdateController.php:396-411`) و`recalibrateBatchTimelines` (`:515-544`) يستعمل `whereDate(salary_date, ...) OR whereDate(effective_date, ...)`. إذا كان أحد التاريخين فارغاً/`null` تُبنى شروط أقل، وفي حال فراغ كليهما يبقى الـclosure بلا قيود ⇒ يُطبَّق `update()` على **كل** صفوف `member_salaries`. حتى عند وجود قيم، التداخل التاريخي بين دفعات يحدّث صفوفاً تابعة لدفعة أخرى.
- **Evidence:** `SalaryUpdateController.php:365-411,491-546`.
- **Fix (ar):** ربط الصفوف بالدفعة بشكل محدد عبر `salary_date` حصراً مع استبعاد `orWhereDate` الخطرة وحراسة صارمة تمنع التحديث غير المقيد عند غياب التواريخ المرجعية.
- **Verify:** اختبار `tests/Feature/SalaryEffectiveDateCalibrationTest.php`: التأكد من أن تعديل دفعة لا يمس سجلات دفعة أخرى تتداخل في التواريخ، ورفض تحديث الدفعات الخالية من التواريخ.
- **Acceptance:** لا تحديث عرضي لسجلات أجور خارج الدفعة المستهدفة.

---

### HRM-11 — P2 — تعريف مكرر لمسارات `members.salaries.update/destroy`
- **status:** done
- **Problem (ar):** المساران معرّفان مرتين بنفس URI والاسم والطريقة (`web.php:114-115` داخل مجموعة `members`، و`web.php:122-123` خارجها) ⇒ تسجيل مزدوج في `route:list` وتجاوز صامت للتعريف اللاحق.
- **Evidence:** `routes/web.php:114-115,122-123`.
- **Fix (ar):** إزالة التعريف المكرر والإبقاء على تعريف واحد معياري (`members.salaries.update` و`members.salaries.destroy`).
- **Verify:** `php artisan route:list | Select-String 'salaries'` — ظهور واحد لكل مسار وصفر مسارات مكررة، ونجاح اختبارات `tests/Feature/MemberSalariesManagementTest.php`.
- **Acceptance:** صفر مسارات مكرّرة.

---

### HRM-12 — P2 — حذف صلب لسجلات مجلس الإدارة والمحاضر
- **status:** done
- **Problem (ar):** `BoardMemberController::destroy` (`:228-233`) و`MeetingMinuteController::destroy` (`:213-218`) يحذفان حذفاً صلباً بلا SoftDeletes/أرشفة ⇒ فقدان سجل قانوني/تاريخي (مجلس الإدارة ومحاضر الجلسات). يقترن بـHRM-01 (بلا بوابة) فيصبح الحذف متاحاً لأي مستخدم مُصادَق.
- **Evidence:** `BoardMemberController.php:228-233` · `MeetingMinuteController.php:213-218`.
- **Fix (ar):** إنشاء هجرة جديدة لإضافة `deleted_at` لجدولي `board_members` و`meeting_minutes`، وتفعيل `SoftDeletes` على الموديلين، وتوثيق أثر الحذف في `audit_logs`.
- **Verify:** اختبار `tests/Feature/BoardMembersAndFundOperatorsTest.php`: الحذف لا يفقد السجل نهائياً ويتحقق من `assertSoftDeleted` وتوثيق السجل في `audit_logs`.
- **Acceptance:** السجلات القانونية قابلة للاسترجاع ولا تُحذف صلّباً.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **XC-02 (P0، ملف المحاسبة):** لا علاقة مباشرة هنا، لكن أي تعديل على `reference_type` (HRM-08) يجب أن يكون متوافقاً مع سياسة فلترة العكس الموحّدة.
2. **INV-05 (إنشاء حساب صامت):** امتداد مؤكَّد هنا في HRM-08.
3. **BRC-04 (نمط `LIKE` الهش):** يتكرّر هنا في HRM-05 (`%5%%`).
4. **نمط «استيراد ≠ إنشاء يدوي»:** يتكرّر هنا (HRM-03) كما في التقارير.
5. **التحقق الخادمي للمبالغ (VAL-03):** موجود صحيحاً في `claim.addPayment:977`؛ يجدر تعميمه على HRM-06.
6. **التسلسل الموحّد:** استخدم `SequenceService` بدل العدّادات/العشوائي (HRM-04/HRM-07).
7. **بوابة القراءة المالية:** تكرار ثيمي (BRC-09/BNK-04/TRS-02) — هنا HRM-01/HRM-09.
8. **السجلات القائمة هي الحارس:** لا تُخفَّض قيم اختبارات هذا النطاق ولا تُعدَّل لتمرير إصلاح.

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل | بعد كل fix |
| `php artisan test --filter=MemberSalariesManagementTest` | أخضر بنفس القيم | HRM-03/HRM-10/HRM-11 |
| `php artisan test --filter=MemberUnpaidLeaveTest` | أخضر بنفس القيم | HRM-06/HRM-07 |
| `php artisan test --filter=PayrollReconciliationMatrixTest` | أخضر | HRM-08/HRM-09 |
| `php artisan test --filter=SalaryEffectiveDateCalibrationTest` | أخضر | HRM-10 |
| `php artisan test --filter=BoardMembersAndFundOperatorsTest` | أخضر | HRM-01/HRM-12 |
| `php artisan route:list --path=members` | بوابة صلاحيات | HRM-01 |
| `php artisan route:list` | صفر مسار مُعرّف مرتين | HRM-11 |

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي أجر/إجازة/مطالبة/تسوية قائمة.
- أعمدة مالية `DECIMAL` — ممنوع float/double في الخزن.
- منطق `MemberSalary::recalibrateTimelineForMember` و`segmentLeavePeriods` و`getDeductionRateAsOf` بلا مساس بالسلوك (طبقة تحقق فقط).
- `AccountingService` التوازني و`FinancialPeriodService::assertOpen` و`lockForUpdate` بلا إضعاف.
- مبدأ maker-checker في `payroll.commit` (HasApproval) لا يُضعَف.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. HRM-01 · HRM-02..12 بحالة `done` (12 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتائج في الاختبارات المرجعية قبل/بعد.
4. كل مسار أعضاء/مجلس/محاضر/تسوية محكوم بصلاحية؛ صفر مسار مُعرّف مرتين.
5. صفر مبلغ مالي يعتمد على قيم عميل غير مُعاد احتسابها؛ صفر إنشاء حساب صامت.
6. صفر حذف صلب لسجل قانوني؛ صفر عدّاد تسلسل غير مُقفل.
7. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — أبرزها نموذج صلاحيات موارد الأعضاء).

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل (الدفعة السادسة). **12 ملاحظة (0 P0 · 1 P1 · 11 P2)** في نطاق الأعضاء والأجور والحركات الوظيفية والإجازات بدون مرتب وتسوية الرواتب ومجلس الإدارة والمحاضر. لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة بتاريخ 2026-10-19.

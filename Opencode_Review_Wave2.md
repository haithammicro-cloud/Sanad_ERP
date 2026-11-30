---
type: deep-review
wave: 2
status: ready-for-implementation
generated: 2026-10-19
scope: "financial-calculation-accuracy | concurrency-transactions | authorization-depth"
source: "3 parallel explore agents + code-level verification (file:line) — research only, no code changed"
reviewed: "2026-10-19 — evidence spot-verified line-by-line; 12 corrections applied incl. 2 missing sections (see §8)"
independent: "standalone file — does NOT modify or extend Opencode_Agents.md (wave-1: 29 findings)"
baseline: "299 tests | 298 passed | 1 skipped (GoldenBenefitTest:261 sovereign_transfer — legal question L-12)"
---

# Sanad5 — Wave 2 Deep Review: Calculations · Concurrency · Authorization
# مراجعة الموجة الثانية — دقة الحسابات · التزامن · عمق الصلاحيات

> **العلاقة بالملف القديم:** هذا ملف مستقل تماماً. `Opencode_Agents.md` (29 ملاحظة: أمن/مراحل عمل/عرض/تقارير) لم يُمس. معرّفات هذه الموجة جديدة: `CALC-*` / `CONC-*` / `AUTH-*`.
> **اللغة:** المعرّفات والأوامر بالإنجليزي، الشرح بالعربي. كل ملاحظة بـ Evidence (file:line) / Impact / Fix / Verify / Acceptance.
> **مقياس الخطورة:** `P0` حرج فوري · `P1` أسبوع · `P2` شهر. **الإجمالي: 39 ملاحظة (8 P0 · 20 P1 · 11 P2)**.

---

## 0. Agent Processing Rules — تعليمات إلزامية

1. الترتيب حصري: **Phase A (P0) ← Phase B (P1) ← Phase C (P2)**.
2. ملاحظة واحدة لكل commit برسالة `fix(calc-01): ...` / `fix(conc-03): ...` / `fix(auth-02): ...`.
3. بعد كل إصلاح: أمر Verify الخاص بها ثم `php artisan test` كاملاً — أي كسر اختبار = رجوع فوري (قاعدة AGENTS.md §7.2).
4. محميات `Opencode_Agents.md §5` مُلتزمة هنا حرفياً (bcmath/DECIMAL/maker-checker/قيد عكسي/lockForUpdate/migration قديم/حذف من القرص/تاريخ Git).
5. لا تعدّل `Opencode_Agents.md` ولا تدمج ملاحظاته مع هذه.
6. عند الإنجاز: `status: open → done` + `[x]` في خطة المراحل (§4).
7. الأدلة روجعت يدوياً (file:line) قبل النشر — إن اختلف أي مرجع أثناء التنفيذ: **توقّف**، صحّح الملاحظة، ثم واصل. لا تُنفَّذ ملاحظة بمرجع مكسور.

---

## 1. Domain A — Financial Calculation Accuracy / دقة الحسابات المالية

### مصفوفة الامتثال المُختصرة (نتيجة الفحص)

| المسار | الطريقة | الحكم |
|---|---|---|
| `AccountingService` (قيود + بوابة التوازن `bccomp` scale 4) | bcmath | ✅ |
| `BenefitCalculationService` (معادلات المزايا) | bcmath مع `round(2)` عند حدود المكوّنات | ✅ (توافق سياسة P2/P3) |
| `FundAssetsProvider` (أرصدة SQL SUM) | decimal SQL | ✅ |
| `LoanInstallmentService` / `LoanApprovalService` / `LoanController` (فائدة وأقساط) | **float + floor** | ❌ P1 |
| `MonthlySubscriptionController::generate` (أجور الاشتراك — مذكورة صراحة بالسياسة) | **float بلا round** — التقريب يتم ضمن MySQL | ❌ P1 |
| `AcceleratedLoanSettlementService` | float **ولا ينشر قيداً أصلاً** | ❌ P0 |
| `MembershipFeeService` / `SettlementService` / `MemberUnpaidLeaveController` | float | ❌ P1 |
| المهاجرات (كل جداول المال) | `decimal(...)` — صفر float/double | ✅ (سياسة P4) |

> سياسة التقريب: `docs/ROUNDING_POLICY.md` — bcmath scale≥4، التقريب لمنزلتين عند نهاية **المكوّن المستقل فقط**. الـ`round(…,2)` في `BenefitCalculationService:317-323` **متوافق** (ليس خللاً).

---

### [CALC-01] P0 — Accelerated settlement posts NO journal entry / السداد السريع بلا قيد أبداً
- **Status:** `done`
- **Evidence:** `app/Services/AcceleratedLoanSettlementService.php` (155 سطراً كاملاً): لا استيراد ولا استدعاء `AccountingService`؛ `:136-149` ينشئ سند قبض ويميّز كل الأقساط `paid` ويضع القرض `completed` ثم يعود — **بلا `createJournalEntry`**. النقيض: `LoanInstallmentService::payInstallment` ينشر (`:85-91`).
- **Impact:** بعد السداد: حساب 1103 يبقى بمديونيته كاملة، البنك بلا دائن، الإيراد 4104 بلا دائن مبلغ مستحق — **دفتر أستاذ خاطئ بقيمة السداد (مبالغ كبيرة)**؛ `sanad:verify-integrity` فحص 7 (`SanadVerifyIntegrityCommand.php:178-196`) ينبّه للأبد؛ تدفق النقد في الإقفال وأصول الصندوق خاطئة.
- **Fix:** داخل نفس الـ transaction: `AccountingService::createJournalEntry(date: settlementDate, lines: [دين البنك=totalAmount، دائن 1103=unpaidPrincipal، دائن 4104=futureInterest إن>0، دائن 4105=penalty إن>0], referenceType: LoanSettlement::class, referenceId: id)` وحفظ `journal_entry_id` على السداد.
- **Verify:** اختبار: سداد قرض (أصل غير مسدد 1000.00 / فائدة 200.00) ← يوجد قيد واحد متوازن = 1200.00 ورصيد 1103 ينقص 1000.00 بالضبط؛ `php artisan sanad:verify-integrity` فحص 7 PASS.
- **Acceptance:** لا سداد يصل `completed` بلا قيد متوازن مرتبط به.

---

### [CALC-02] P1 — Loan/investment deletion orphans posted JEs / حذف قرض/استثمار يتيمّن قيوده
- **Status:** `done`
- **Evidence:** `LoanController::destroy` (`:439-445`) يحذف بلا `reverseJournalEntry` وبلا `assertOpen`؛ `InvestmentController::destroy` (`:135-140`) يحذف استثماراً قيده (`:50-59`) باقٍ. النمط الصحيح موجود: `VoucherController::destroy:399-404` يعكس أولاً.
- **Impact:** أسطر `journal_entry_lines` تتيمة (reference_id لم يعد موجوداً)؛ تاريخ مالي لا ي reconciliation؛ فحص 7 يعطي انحرافاً كاذباً.
- **Fix:** مرّة على نمط السند: `assertOpen` ← عكس كل القيود المرتبطة بقروض/أقساط مدفوعة ← منع الحذف إن وُجد قيد غير معكوس (أو soft-delete بحالة `void`).
- **Verify:** اختبار: قرض ← سداد قسط ← `DELETE /loans/{id}` ← القيد المعكوس موجود وفحص 7 ينجح.
- **Acceptance:** لا يُحذف جدول مالي يشير إليه قيد غير معكوس.

---

### [CALC-03] P1 — Core loan math is float-based / حسابات القروض float
- **Status:** `done`
- **Evidence:** `LoanInstallmentService:40` (principal+interest+penalty float)، `:141-166` غرامة float مع round أخير `:170`؛ `LoanApprovalService::generateInstallments` (~`:180-190`) `floor()` لجنيهات صحيحة (القسط الأول أكبر حتى ~40 جنيه)؛ `LoanController:247-250,334-366` float+floor؛ `BenefitCalculationService:167` فائدة التفرّغ float.
- **Impact:** الانحراف الفعلي ~1e-12 (تحت القروش عملياً) لكن `floor()` تشوّه حقيقي مرئي (أقساط غير متساوية)؛ السياسة تطلب إثباتاً قابلاً للتدقيق؛ `LoanTest` يثبّت قيماً حالية — أي إصلاح يستوجب تحديث التوقعات بقصد.
- **Fix:** لفّ كل معادلة بـ bcmath scale 4 والتقريك للمكوّن عند الكتابة؛ وزّع باقي `floor()` على **القسط الأخير** بدل الأول (أو وثّق قرار الأول في السياسة).
- **Verify:** Golden vectors: غرامة 1234.56 × 5% × 3 شهور = 185.18؛ جدول 10000/12 شهر/12.5% = 12 قسطاً مجموعها 11250.00 وفروق القسط-للقسط = 0.
- **Acceptance:** صفر `*` و`/` و`floor()` على مبالغ/نسب في الملفات الأربعة (قابل للفحص كـ CI grep)؛ المتجهات الذهبية مطابقة للقروش.

---

### [CALC-04] P1 — Subscription amount: no bcmath/round / مبلغ الاشتراك بلا تقريب صريح
- **Status:** `done`
- **Evidence:** `MonthlySubscriptionController:203-219` — `($salary * $percentage) / 100` float يُكتب مباشرة في `DECIMAL(10,2)`؛ التقريب يحدث ضمن MySQL على تمثيل الـfloat. `ROUNDING_POLICY` يذكر «أجور الاشتراك» صراحة كمنطقة bcmath إلزامية. `basic_salary:217` likewise.
- **Impact:** فرق قروش على حدود .005؛ رقم غير قابل لإعادة الإنتاج خارج DB؛ يغذّي قيد 4101 (`:267-274`) وقيم المطابقة (`PayrollReconciliationController:231,542`) — خطأ منهجي يتضخّم نزولاً.
- **Fix:** `$amount = round((float) bcdiv(bcmul((string)$salary, (string)$percentage, 4), '100', 4), 2);` و`round((float)$salary, 2)` لـ basic_salary قبل الكتابة.
- **Verify:** Golden: راتب 3333.37 × 6% = 200.00؛ 100.05 × 7.5% = 7.50؛ 0 × أي = 0.
- **Acceptance:** لا float خام يصل مصفوفة الإدراج؛ مخرج `generate()` مطابق للحساب المستقل.

---

### [CALC-05] P2 — Compound escalation via float pow() / ترفيع سنوي بـ pow()
- **Status:** `done`
- **Evidence:** `BenefitCalculationService:703-708` `$refSalary * pow(1+$rate, $years)` ثم round(2)؛ و`:167` فائدة تفرّغ float. القيمة المترفّعة تدخل سلسلة `bcmul` اللاحقة (float يدخل bcmath).
- **Impact:** انحراف ~1e-9 لأفق 30 سنة (تحت القروش) لكن غير مُثبت بسياسة؛ يصعد إلى `finalBenefit` — أكبر دفعة تدفعها الجمعية.
- **Fix:** تكرار `bcmul` بـ scale 8 لعدد السنوات؛ معالجة `:167` كذلك.
- **Verify:** 1000.00 × 5% × 20 سنة = 2653.30 مطابقة عبر 1/7/20/30 سنة.
- **Acceptance:** لا `pow()`/`*` على نسب في المساعد؛ النتائج مطابقة للتنفيذ العشري عبر شبكة سنوات×نسب.

---

### [CALC-06] P2 — Voucher item rounding asymmetry / عدم تناظر تقريب بنود السند
- **Status:** `done`
- **Evidence:** `VoucherController` store/update: دائن = `round(Σitems)` بينما بنود الائتمان = `Σ round(item)`؛ تحقق البنود `numeric` بلا `decimal:0,2` (منطقة `:40-220`). عند >2 منازل: `bccomp` (`AccountingService ~:98`) يرفض ويرتد transaction برسالة عامة.
- **Impact:** الفشل آمن (لا يُكتب قيد غير متوازن) لكن المستخدم بلا سبب مفهوم، وإجمالي المعروض قد يختلف عن المسجَّل بقروش.
- **Fix:** `decimal:0,2` على البنود + مصدر واحد للتقريب: `components = items.map(round(2)); debit = Σ components; credits = components`.
- **Verify:** بنود [100.005, 200.005] ← إما قبول 300.01 متوازن أو رفض validation واضح — لا أبداً فشل داخل الخدمة.
- **Acceptance:** لا مسار يبني الدائن والإجمالي من تعبيرين مختلفي تقريب.

---

### [CALC-07] P1 — Excel import: partial payment marked fully paid / سداد جزئي يُعلَّم كاملاً
- **Status:** `done`
- **Evidence:** `app/Imports/InstallmentsImport.php:58-88` — عند `paidAmount < expected` يكتب ملاحظة نصية فقط ثم `is_paid => 1` وينشر قيداً بمبلغ الفعلي.
- **Impact:** قسط 500 يُسدَّد 100 ← يُعتبر مسدداً؛ الجمعية تخسر 400 قبض + كل الغرامات المستقبلية عليه؛ فحص 7 يُظهر انحرافاً كاذباً يخفي CALC-01/02.
- **Fix:** إبقاء `pending` + تراكم `paid_amount` + تقسيم القيد بنسبة فعلي (الآلية موجودة `LoanController:215-224`) والانتقال لـ `paid` عند التراكم ≥ المتوقع.
- **Verify:** استيراد سداد 40% ← القسط pending مع `paid_amount` محفوظاً وقيد 40%؛ الاستيراد الثاني يكمله ← paid والمجموع = القسط كاملاً.
- **Acceptance:** `is_paid` مشتق (`paid_amount >= expected`) وليس علامة استيراد مباشرة.

---

### [CALC-08] P1 — banks.current_balance stored but never maintained / رصيد البنك ثابت لا يتحدّث
- **Status:** `done`
- **Evidence:** `grep current_balance` في `app/**`: **مرجع واحد فقط** خارج fillable — `BankController::storeBank:35,41-42` (validation + `Bank::create`)؛ **لا أي تحديث لاحق** (لا سند، لا مطابقة، لا استثمار، لا رواتب). كل الأرصدة الأخرى مشتقة (`SUM(debit)-SUM(credit)` في `FinancialReportController` و`FundAssetsProvider` و`SanadVerifyIntegrityCommand:181`). الأسوأ: `MonthlyClosingController:192-196` يجمّد العمود الراكد داخل `summary_data` لقطة الإقفال، والواجهات تعرضه مباشرة (`banks/index.blade.php:38,121` مجموع الترويسة و`export.blade.php:29`)، والنموذج `value="0"` إلزامي (`:343`).
- **Impact:** أي شاشة تقرأه تعرض رصيد التأسيس — **دقة عرض مالي خاطئة**.
- **Fix:** (المفضّل) حذف العمود والاشتقاق دائماً، أو تحديثه داخل `AccountingService::createJournalEntry` لحسابات البنك.
- **Verify:** 5 حركات بنك ← المعروض = المشتق صفر فرق.
- **Acceptance:** مصدر واحد للحقيقة: لا عمود مال مخزّن يمكن أن يبلوغ.

---

### [CALC-09] P1 — Monthly closing snapshot: float + محور تاريخ خاطئ / لقطة الإقفال
- **Status:** `done`
- **Evidence:** `MonthlyClosingController:155-201` مجموعات float تُقرَّب عند `:199-201`؛ الأقساط تُجمَّع بـ `due_date` لا `paid_date`؛ السندات مستبعدة من صافي التدفق (اشتراكات+أقساط+قروض+مزايا فقط).
- **Impact:** لقطة الإقفال تختلف عن التقارير المشتقّة لنفس الشهر (قسط مدفوع متأخراً في الشهر الخطأ؛ نقد سندات مفقود) — «فرق تسوية» لا يربطه محاسب.
- **Fix:** اشتقاق المجموعات من SQL aggregates على `journal_entry_lines` بفلتر فئة الحساب وتاريخ القيد؛ `summary_data` = نسخة ذاكرة لا مصدر.
- **Verify:** قسط يستحق M ويُدفع M+1 ← لقطة(M) تستثنيه، لقطة(M+1) تدرجه، الاثنان = الدفتر.
- **Acceptance:** أرقام اللقطة = الاستعلام المستقل فرق 0.00.

---

### [CALC-10] P1 — Unvalidated money inputs + 5% ثابتة مكتوبة / مدخلات بلا تحقق ونسبة مزوّرة
- **Status:** `done`
- **Evidence:** `LoanController::updateInstallment` يقبل `paid_amount`/`penalty` بلا `numeric` (غير الرقمي يصبح 0.0 صامتاً — قد يصفّر مبلغاً محاسباً في `LoanInstallmentService:211-224`)؛ `PayrollReconciliationController:390` يحسب المتوقع بـ `round($basic_salary * 0.05, 2)` — **5% ثابت** تتجاهل نسبة العضو الحقيقية.
- **Impact:** أرقام خاطئة صامتة بلا خطأ.
- **Fix:** `'paid_amount' => 'required|numeric|min:0|decimal:0,2'` و`'penalty' => 'nullable|numeric|min:0|decimal:0,2'`؛ استبدال `0.05` بالنسبة الفعلية (`deduction_percentage` / `age_rate_percentage`).
- **Verify:** مدخل غير رقمي ← 422؛ صف عضو بنسبة 7% ← المتوقع = الراتب×7%.
- **Acceptance:** كل حقل مالي يمرّ `numeric|decimal:0,2`؛ صفر نسب ثابتة في منطق المطابقة.

---

## 2. Domain B — Concurrency & Transactions / التزامن والمعاملات

> ملاحظة نطاق: مشاكل السياسة (maker-checker) في `WF-04` من الملف القديم — هنا **فقط** البنية التقنية: معاملات، أقفال، سباقات، أيتام، تسلسل المعرّفات.
> **نموذجان جاهزان للتقليد (exemplars):** `BenefitClaimController:175-177/289-291` (tx ← قفل ← فحص)، `AcceleratedLoanSettlementService:22-44`، `LoanInstallmentService:25-30`، `SequenceService` كاملاً.

---

### [CONC-01] P0 — importExcel: money import بلا transaction ولا error handling
- **Status:** `done`
- **Evidence:** `MonthlySubscriptionController:482-695` — صفر `DB::transaction` وصفر `try/catch`؛ `is_paid => true` لكل صف `:615` autocommit؛ `Voucher::lockForUpdate()->max('id')` `:642` **خارج أي tx (قفل يُحرَّر فوراً بلا فائدة)**؛ سند `:645` ← قيد `:656` ← ربط `:677` ثلاث عمليات منفصلة؛ فرع الاستبدال يعدّ صفوفاً مدفوعة أصلاً في الإجمالي `:624`.
- **Impact:** أي فشل في المنتصف (فترة مغلقة، تعارض رقم سند، خطأ DB) ← **اشتراكات مدفوعة بلا سند بلا قيد بلا ربط** — إيراد صامت غير منشور؛ إزالة ملف مؤقت تتخطاها؛ وضع الاستبدال يضخّم الإيراد المجمّع.
- **Fix:** تغليف `:580-683` في `DB::transaction` + `try/catch/finally` (finally يحذف الملف)؛ استبدال `:642` بـ `SequenceService::nextVoucherNumber()`؛ في الاستبدال احسب الصفوف غير المدفوعة سابقاً فقط.
- **Verify:** فشل مفروض (period مغلقة) ← صفر صفوف، صفر سند، صفر قيد، ملف محذوف؛ إعادة استيراد شهر مدفوع ← لا قيد جديد يشمله.
- **Acceptance:** الاستيراد كل-أو-لاشيء؛ integrity command لا يجد اشتراكاً مدفوعاً بلا قيد غير معكوس.

---

### [CONC-02] P0 — Payroll commit: إعادة اعتماد + عرض قديم + بلا قفل صفوف
- **Status:** `done`
- **Evidence:** `PayrollReconciliationController:653-905` — `Cache::get:657` وحيد idempotency و`Cache::forget:894` عند النهاية؛ **لا فحص `$batch->status === 'committed'`**؛ تحديثات الصفوف `:749-773` `DB::table()->update()` **بلا `lockForUpdate` وبلا فحص `is_paid`** ببيانات لقطة preview `:667-669`؛ رقم سند `rand(1000,9999)` `:720`؛ طلبان متزامنان ينجح `Cache::get` كلاهما.
- **Impact:** (1) نقرة مزدوجة/إعادة إرسال ← **سند+قيد مجمع ثانٍ للدفعة نفسها** (روابط تُستبدل `:884-891`)؛ (2) أي اشتراك سُدّد فردياً بين preview وcommit يُدفع مرتين ويُحتسب مرتين ← مبالغ مبالغ فيها؛ (3) `rand()` يجعل حاجز التفرد عديم الفائدة.
- **Fix:** رفض عند `status === 'committed'` (+ `Cache::lock`)؛ داخل tx قفل كل صف وتجاوز المدفوع أصلاً وأعد بناء الإجمالي مما انتقل فعلاً؛ رقم السند عبر `SequenceService`.
- **Verify:** إرسال الالتزام مرتين ← سند وقيد واحدان؛ اشتراك سُدّد بين preview وcommit ← مستبعد من القيد المجمع.
- **Acceptance:** لا إعادة اعتماد؛ مجموع القيد = مجموع ما انتقل فعلاً في المعاملة.

---

### [CONC-03] P0 — Loan approval: فحص الحالة قبل tx ولا إعادة فحص تحت القفل + القيد بلا قفل + المذكرة بلا قفل
- **Status:** `done`
- **Evidence:** `LoanApprovalService:105-107` فحص `pending` **قبل** tx `:117`؛ بعد `lockForUpdate:118` **لا إعادة فحص** قبل الاعتماد `:127-134` وتوليد الأقساط `:133` ونشر قيد الصرف `:139-158`؛ اختيار الشيك `:120` **بلا `lockForUpdate`**؛ مسار المذكرة: الحارس `:31` قبل tx `:76` و**لا قفل للمذكرة إطلاقاً** `:90`.
- **Impact:** اعتمادان متزامنان ← **قيد صرف ثانٍ + شيك ثانٍ مُستهلَك** (غالباً نفس الشيك)؛ اعتماد مزدوج للمذكرة ← تكرار صرف **كل قروض المذكرة**. حارس `count()>0` `:176` يمنع تكرار الأقساط فقط.
- **Fix:** بعد `lockForUpdate` أعد قراءة الحالة وارفض إن لم تعد `pending`؛ غطِّ اختيار الشيك بـ`lockForUpdate` داخل tx (نمط `AcceleratedLoanSettlementService:37-38`)؛ في `approveMemo`: قفل `$memo` داخل tx `:76` + إعادة فحص `status === 'draft'` بعد القفل؛ خيار تجميعي: فحص `!exists(JournalEntry reference_type=Loan id)` كحارس أخير قبل النشر.
- **Verify:** عمليتان متزامنتان ← فائز واحد، قيد واحد لكل `reference_id=loan`، شيك واحد `used`.
- **Acceptance:** ≤1 قيد صرف غير معكوس لكل قرض مهما تزامنت المحاولات.

---

### [CONC-04] P0 — Installment idempotency key مكسور + unpay بلا عكس + Excel بلا tx خارجي
- **Status:** `done`
- **Evidence:** `LoanInstallmentService::payInstallment` يكتب `status/paid_date` فقط (`:93-96`) **ولا يكتب `journal_entry_id`** بينما فحص idempotency يعتمد عليه (`:204-206`، يُكتب في المسار الآخر `:290-291`)؛ `LoanController::updateInstallment:545-585` بلا tx/قفل/حارس حالة: `$installment->update(:578)` ثم **ينشر قيداً جديداً فقط `if ($isPaid) :580-582`** — فرع الإلغاء `is_paid=false` **بلا `reverseJournalEntry` إطلاقاً**؛ فشل ما بين `:578` و`:581` ← مدفوع بلا قيد؛ `InstallmentsImport:58-94` صف-بصف بلا tx.
- **Impact:** سداد ثم تعديل عبر مسار آخر ← **سند+قيد ثانٍ للقسط نفسه** (رقم السند يتغير يومياً فلا يمنعه التفرد)؛ unpay يترك القيد منشوراً ← دفتر يبالغ في الإيراد وإعادة السداد تضاعفه؛ فشل بين `:585` و`:588` ← paid بلا قيد.
- **Fix:** اكتب `journal_entry_id` داخل `payInstallment` (القفل والtx موجودان)؛ لف `updateInstallment` tx+قفل+حارس و`reverseJournalEntry` في unpay؛ لف استيراد Excel بمعاملة واحدة.
- **Verify:** سداد ← إلغاء ← إعادة سداد بأي مسار ← قيد غير معكوس واحد في النهاية.
- **Acceptance:** لا قسط `paid` بـ `journal_entry_id` NULL؛ كل unpay يُنتج قيداً أصله `reversed`.

---

### [CONC-05] P1 — addPayment: فاقد تحديث على paid_amount / فقدان زيادة متزامنة
- **Status:** `done`
- **Evidence:** `MemberController:926-1048` — الحارس `:937` قبل tx `:947`؛ لا قفل للـ claim؛ قراءة-تعديل-كتابة `$claim->paid_amount += ...; ->save()` `:993-994`؛ فحص الاكتمال `:996` على قيمة قد تكون قديمة.
- **Impact:** دفعتان متزامنتان ← زيادة واحدة تضيع: العضوية تحت-محصّلة وكل دفعة نشرت قيدها؛ أو فرع الاكتمال/إنشاء العضو `:1001` يُفقد أو يتكرر.
- **Fix:** داخل tx: `$claim = MembershipClaim::lockForUpdate()->findOrFail($id)` وإعادة فحص الحالة بعد القفل.
- **Verify:** دفعتان متزامنتان بالمجموع الكافي ← `paid_amount = Σ` وعضو واحد وإكمال واحد.
- **Acceptance:** `paid_amount` يساوي دائماً `SUM(claim_payments)` حتى تحت التزامن.

---

### [CONC-06] P1 — togglePayment: قرار الحالة قبل tx وبلا قفل
- **Status:** `done`
- **Evidence:** `MonthlySubscriptionController:238-370` — `$newStatus = ! $subscription->is_paid` `:247` **قبل** `if($newStatus) :249` و`beginTransaction :257`؛ لا قفل في المتحكّم كله (القفل الوحيد `:642` عديم الفائدة)؛ التكرار يُوقفه صدفة التفرد `REC-SUB-{Ymd}-{id}` `:264` بـ500 للمستخدم، ويكسر إعادة السداد في نفس اليوم بعد الإلغاء؛ بـ`fund_account()=null` `:262` لا حاجز أصلاً؛ unpay `:346-351` يترك `voucher_id/journal_entry_id` قديمة.
- **Impact:** نقرتان متزامنتتان ← فرع الدفع مرتين (500 أو قيد مزدوج)؛ روابط قديمة تشير لقيد معكوس.
- **Fix:** انقل `:247` داخل tx بعد `lockForUpdate` للصف؛ تصفير المؤشرات في unpay؛ أرقام السندات عبر `SequenceService`.
- **Verify:** طلبان متزامنان ← انتقال واحد؛ سداد←إلغاء←إعادة سداد في يوم واحد تنجح.
- **Acceptance:** واحد فقط من N طلب يقلب الحالة؛ المؤشر يشير دائماً للقيد المطابق.

---

### [CONC-07] P1 — الشيكات: المصدر بلا قفل + الشيك المحصَّل قابل للإلغاء/الاستبدال
- **Status:** `done`
- **Evidence:** `CheckController` — `cancel` الحارس `:80` قبل tx `:87` بلا قفل `$check` وبلا قيد حالة سوى `!== 'cancelled'` (يعبر `cashed/used`!)؛ `replace` الحارس `:133` قبل tx `:140` **يطلق فقط عند `cancelled && replaced_by`** (يعبر cashed والملغى-غير-المستبدل) ويقفل **الشيك الجديد فقط** `:142` أو مرشّحي الدفتر `:145-150` — **المصدر `$check` يُكتب `:177` بلا قفل إطلاقاً**.
- **Impact:** استبدالان متزامنان ← **شيكا استبدال لدفعة واحدة**؛ إلغاء يسابق التحصيل ← `cancelled` بعد حركة نقد فعلية (أو العكس).
- **Fix:** داخل الـtx: إعادة جلب المصدر بـ`lockForUpdate` والتحقق من الحالات المسموحة بعد القفل (إلغاء: ليس `cashed|used`؛ استبدال: ليس مُستبدلاً أصلاً).
- **Verify:** استبدالان متزامنان ← استبدال واحد؛ سباق تحصيل+إلغاء ← حالة نهائية واحدة صحيحة.
- **Acceptance:** لا شيك يخرج من `cashed/used`؛ المصدر يستبدل مرة واحدة مهما تزامن.

---

### [CONC-08] P1 — مسارات الرفض تعدّل حالة معتمَدة بلا tx/قفل
- **Status:** `done`
- **Evidence:** `BenefitClaimController::reject:263-272` — حارس `status !== SUBMITTED` `:266` بلا tx ولا قفل (الـtx في الملف عند `:175,295` فقط لمسارَي pay)؛ `LoanController::reject:298-307` نفس النمط (حارس `:301` ← تحديث `:304` بلا تغليف).
- **Impact:** رفض يسابق اعتماداً ← claim/loan `rejected` بينما قيد الصرف منشور والشيك مُستهلَك — انقسام تجاري/محاسبي.
- **Fix:** tx + `lockForUpdate` + إعادة تحقق الحالة (مرجع: نمط `:175-176`/`:295-296`).
- **Verify:** اعتماد+رفض متزامنان ← فائز واحد؛ لا حالة `rejected` مع قيد صرف حي.
- **Acceptance:** كل تغيير حالة نهائي مسلسل ومتحقق تحت القفل.

---

### [CONC-09] P1 — الإجازات غير المدفوعة: حارس قبل القفل + cascade يبتيم السندات
- **Status:** `done`
- **Evidence:** `MemberUnpaidLeaveController::recalculate:817-860` — حارس `paid_amount>0 || payments>0` `:819` **قبل** `DB::transaction:823` والقفل `:824`، **بلا إعادة فحص بعد القفل**، ثم `remaining_amount = totalReq` `:855` يمسح أي دفع وصل بين `:819` و`:824` (مسار الدفع نفسه `storePayment` يقفل سليماً عند `:597` — الرقمنة هنا هي الثغرة)؛ `destroy:790-812` حارس `:792` قبل tx `:796` بلا إعادة فحص داخله، و`member_unpaid_leave_payments...` **`cascadeOnDelete`** (`2026_10_12_190843...:37`) بينما السند والقيد `nullOnDelete` (`:45-46`).
- **Impact:** دفع يصل بين الحارس والقفل ← remaining خاطئ (تحصيل مبالغ زائدة)؛ destroy متزامن ← صفوف دفع تُحذف بـcascade و**سنداتها وقيودها المنشورة تنجو يتيمة**.
- **Fix:** انتقال الحارس داخل tx بعد القفل؛ `remaining = total - paid` ورفض عند وجود payments تحت القفل؛ إعادة فحص destroy تحت القفل.
- **Verify:** تداخل مبرمج ← recalculate مرفوض أو منسوب للمدفوع فعلاً؛ destroy لا يحذف leave له دفعات.
- **Acceptance:** لا دفع/حذف يترك سند/قيد حياً بلا مصدر؛ `remaining + paid == total` دائماً.

---

### [CONC-10] P1 — VoucherController::destroy: عكس وحذف بمعملتين منفصلتين
- **Status:** `done`
- **Evidence:** `VoucherController:390-409` — الحارس `:394` والفحص `:397` خارج tx؛ `reverseJournalEntry:402` يُرسَخ في tx خاصه (`AccountingService:167`)؛ `$voucher->delete():406` autocommit؛ لا try/catch.
- **Impact:** فشل بينهما ← **سند نشط قيده معكوس** (أو حذف متعذر) — حالة نصف-مطبقة + 500 غير مُعالَج.
- **Fix:** تغليف `:394-406` tx واحد + try/catch + قفل السند وإعادة فحص الروابط.
- **Verify:** فشل مفروض بعد العكس ← صفر تغييرات؛ السند وقيده الأصلي كما كانا.
- **Acceptance:** حذف السند ذرّي: إما (حذف+عكس) أو (لا شيء).

---

### [CONC-11] P1 — اشتراكات: destroy/matrix بلا tx + unpay عبر المصفوفة بلا عكس
- **Status:** `done`
- **Evidence:** `MonthlySubscriptionController:936-954` destroy بلا tx/قفل يسابق `togglePayment:249`؛ `:742-935` حفظ المصفوفة داخل tx لكنه يقلب `is_paid=false` **بلا عكس القيد المؤشر** `journal_entry_id`.
- **Impact:** حذف/تحرير مصفوفي متزامن مع دفع ← سند/قيد يتيمّ؛ إلغاء دفع عبر المصفوفة ← **إيراد منشور لاشتراك غير مدفوع** (لا يكشفه integrity command — انظر CONC-14).
- **Fix:** destroy: tx+قفل+إعادة فحص؛ المصفوفة: عند انتقال مدفوع→غير مدفوع إما رفض أو `reverseJournalEntry` في نفس tx.
- **Verify:** سداد←إلغاء مصفوفي ← الأمر يكشفه/يعالجه؛ destroy+pay متزامنان ← فشل أحدهما لا يتيمّ.
- **Acceptance:** `is_paid=false` ⇐ `journal_entry_id` NULL أو قيده `reversed`.

---

### [CONC-12] P2 — حُرّاس الفترات/الإقفال قبل tx
- **Status:** `done`
- **Evidence:** `MonthlyClosingController:65-129` (حارس `:71` قبل tx `:77`؛ `reopen:105` بلا tx)؛ `FinancialPeriodController:189-350` (حارس `:202` قبل `:209`).
- **Impact:** إقفال/فتح مزدوج متداخل — الضرر محدود (تحديثات idempotent + تفرد `reference_number` حاجز).
- **Fix:** قفل صف الإقفال داخل tx وإعادة فحص الحالة؛ tx لـ `reopen`.
- **Verify:** executeClosing متزامن ← قيد إقفال واحد.
- **Acceptance:** قيد إقفال واحد وعكس واحد لكل فترة تحت التزامن.

---

### [CONC-13] P2 — تفتّت توليد المعرّفات خارج SequenceService
- **Status:** `done`
- **Evidence:** `SequenceService` سليم (tx+قفل، و`system_sequences.name` فريد `2026_10_13_060000:17`) لكنه مُستخدَم في موضعين فقط (`VoucherController:71`, `LoanController:105`). المتبقي يدوي: `MonthlySubscriptionController:642-643` (max خارج tx)، `:264/:330` مركّبات، `MemberUnpaidLeaveController:607` count+1 و`:618` rand، `MemberController:866-868` latest، `BankController:120` count+1، `PayrollReconciliationController:720` rand، `LoanInstallmentService:76`، `CheckDisbursementService:110`.
- **Impact:** السباقات تظهر **500 فريد** (بيانات لا تتكرر بفضل القيود لكن المستخدم يواجه أخطاء والاستيرادات تتوقف — مُضخَّمة مع CONC-01/02).
- **Fix:** توجيه كل رقم مولَّد عبر `SequenceService`.
- **Verify:** اختبار تسلسل باتصالين متوازيين ← أرقام متصلة وفريدة.
- **Acceptance:** لا المتحكّم يبني رقماً من `max/count/latest/rand`.

---

### [CONC-14] P2 — sanad:verify-integrity لا يكشف طبقات الأيتام الجديدة
- **Status:** `done`
- **Evidence:** `SanadVerifyIntegrityCommand:37-217` سبعة فحوص فقط (توازن عام/لكل قيد/سلبيات/فترات مغلقة/تفرد شيكات/maker-checker/1103). **غائب:** سند بلا قيد غير معكوس؛ قيد معلَّق بـ reference_id مفقود؛ صف paid بلا قيد/معكوس؛ قيدان غير معكوسان لنفس المرجع؛ إيصالات بلا سند.
- **Impact:** كل أوتام CONC-01..11 تمرّ «أخضراً» — ضمان زائف.
- **Fix:** إضافة ~6 استعلامات أوتام (مذكورة في Evidence أعلاه) بفشل الأمر عند وجودها.
- **Verify:** زرع صف واحد من كل طبقة ← الأمر FAILURE ويسردّها.
- **Acceptance:** كل طبقة أوتام قابلة للإنتاج من ملاحظات هذه الموجة يكشفها الأمر.

---

### [CONC-15] P2 — لا اختبارات تزامن حقيقية
- **Status:** `done`
- **Evidence:** لا `app/Jobs`؛ صفر `Cache::lock|RateLimiter|withoutOverlapping`؛ `tests/Feature/ConcurrencyAndStressAuditTest.php` يحوي اختبارين تسلسليين أحادي العملية (`:44,:73`) فقط — لا اتصال ثانٍ/pcntl.
- **Impact:** لا سباق يمكن أن يُكتشف انحداراً؛ اسم «Stress Audit» يوهم.
- **Fix:** اختبار باتصال PDO ثانٍ (أو `pcntl_fork`) لكل ملاحظة P0: دفع مزدوج، اعتماد قرض مزدوج، اعادة اعتماد دفعة، `addPayment` متوازٍ.
- **Verify:** اختباران متوازيان فعلاً (مهمتان في نفس الثانية) على سيناريو واحد ← يُسجَّل 100% نسبة الفوز: فائز واحد.
- **Acceptance:** يفشل CI إن أنتج أي سيناريو موازٍ >1 قيد لحدث اقتصادي واحد.

---

### [CONC-16] Verified OK — ما فُحص ووُجد سليماً (لإغلاق المجال)
- أرصدة `accounts` **مشتقة** دائماً (لا عمود مخزّن يبلوغ) — عدا `banks.current_balance` (CALC-08).
- أرقام القيود: auto-increment — لا سباق تسلسل.
- قفل `issueCheck` فعّال لأن كلا المستدعيين يحمل tx مفتوحاً (`LoanApprovalService:76`, `BenefitClaimController:289`).
- `BenefitClaimController::pay/approve` و`AcceleratedLoanSettlementService` و`LoanInstallmentService::payInstallment`: **أنماط معاملة مرجعية صحيحة** (tx ← قفل ← فحص) — **تنطبق على البنية فقط**؛ حساب السداد السريع بلا قيد يبقى CALC-01.
- لا `app/Jobs` أصلاً (لا سباقات خلفية).

---

## 3. Domain C — Authorization Depth / عمق الصلاحيات

### ملخّص الحالة
- **3 كتالوجات متصارعة:** `RolePermissionSeeder:31-56` (22 صلاحية EN)، `UserController:20-31` (10 صلاحيات AR هامشية)، `config/permissions.php` (31 صلاحية — **صفر استخدام**) — والنتيجة على قاعدة مزروعة طازجة: `accountant`/`auditor` **بلا صلاحيات** حتى يزور أحدهم صفحة المستخدمين!
- **48 من 52** متحكّماً بلا أي تحقق داخلي؛ **صفر** `app/Policies`؛ `@can` في كل الـ Blade = **2 فقط**؛ مسارات `can:` = 43 مركّزة في settings/periods.
- الدور «auditor» للقراءة فقط لا يملك `*.view` لأي شيء — لكنه يفتح كل شيء لأن لا شيء مُحكى.

---

### [AUTH-01] P0 — نموذج مسطح: ~95% من مسارات ما بعد تسجيل الدخول متاحة لأي مستخدم
- **Status:** `done`
- **Evidence:** `routes/web.php:77-419` — **44** occurrence لـ `can:` فقط كلها settings/periods/audit/users؛ grep في `app/Http/Controllers` لـ `->authorize(|Gate::|->can(` = **0**؛ `abort_unless` = 9 في **3** متحكّمات فقط (`BackupController×6`, `BankReconciliationController×1`, `FinancialPeriodController×2`)؛ صفر ملفات `app/Policies`؛ `@can` في كل الـ Blade = **2 فقط** (`closing.blade.php:163,182`)؛ `authorize` في `web.php` = 0.
- **Impact:** دور «auditor» (قراءة فقط بالتصميم) و«accountant» يستطيعان: اعتماد مطابقة رواتب، رفع رواتب عالمية، إنشاء/حذف سندات، اعتماد مذكرات قروض، دفع مزايا، إعادة كتابة شجرة الحسابات، تعديل رواتب الأعضاء — إهدار عمودي + إخفاق تدقيق لجمعية خاضعة لقرار 548.
- **Fix:** (1) كتالوج واحد: رقّ `config/permissions.php` إلى seeder واحذف النسختين الأخريين؛ (2) middleware `permission:` في `bootstrap/app.php` وربط كل وحدة؛ (3) `Gate::before` deny-by-default لمجموعات الإدارة؛ (4) Policies دفاع ثانٍ للمال (Voucher/Loan/BenefitClaim/JournalEntry).
- **Verify:** قاعدة طازجة ← دخول بـ auditor ← جولة سكربت على `route:list` تتوقع 403 حيث `can:`؛ مصفوفة اختبار دور×مسار.
- **Acceptance:** كل مسار يغيّر حالة يحمل `can:`؛ auditor يحصل 200 على القراءات فقط.

---

### [AUTH-02] P0 — UserController يمنح super_admin لمن يفتح صفحة المستخدمين
- **Status:** `done`
- **Evidence:** `UserController:87-97` — `autoInitializeAdmin()` تعمل من `index():105` وتنفّذ `syncWithoutDetaching([superAdmin])` لـ `auth()->user() ?? User::first()`.
- **Impact:** أي من يملك `users.manage` **يتصاعد إلى super_admin بمجرد فتح `/settings/users`** — اجتياز صريح لفلسفة maker-checker؛ كتابة بيانات من GET؛ وريث كتالوج صلاحيات ثانٍ متعارض (`:20-31,:59-63`).
- **Fix:** احذف `autoInitializeAdmin()` كاملاً وانقل منطقها إلى seeder/أمر console — لا تُمنح أدوار كأثر جانبي لطلب قراءة.
- **Verify:** اختبار: مستخدم `users.manage` غير super يفتح الصفحة ← أدواره كما كانت.
- **Acceptance:** `GET /settings/users` لا يكتب شيئاً؛ `roles` تتغير بأمر صريح فقط.

---

### [AUTH-03] P1 — كتالوج مزدوج + انحراف زراعة الأدوار
- **Status:** `done`
- **Evidence:** `RolePermissionSeeder:63-67` يزرع `settings.*` فقط لـ `financial_manager` (لا `bank_reconciliation.manage` ولا `financial_period.close` ولا `journal_entry.create`)؛ `accountant/auditor` = صفر حتى `UserController:65-84` يعمل؛ `bank_reconciliation.view` **صفر استخدام** في أي مكان.
- **Impact:** الصلاحيات تعتمد على «هل زار مدير ما صفحة واحدة»؛ التصنيف معكوس (accountant عبر الهامش يغلق كشوف البنك!)؛ بيئات تتشتت.
- **Fix:** مصدر واحد `PermissionCatalogSeeder` بخريطة دور↔صلاحية صريحة؛ احذف نسخة المتحكّم؛ احذف أو وصّل `bank_reconciliation.view`.
- **Verify:** `migrate:fresh --seed` مرتين ← المصفوفة الموثّقة تماماً بلا أي نداء HTTP.
- **Acceptance:** قاعدة طازجة = المصفوفة الموثقة (محاسب=منفّذ، مدير=معتمِد، مراقب=قراءة) بلا اتصالات.

---

### [AUTH-04] P1 — IDOR: أي مستخدم يقرأ كشف العضو المالي كاملاً (PII + مال)
- **Status:** `done`
- **Evidence:** `web.php:106-108` (statement/print/settlement) بلا `can:`؛ `MemberController:439-441,759-761` `findOrFail` بلا فحص مشاهد؛ الكشف يطبع `national_id` (`members/statement.blade.php:86`) وقروضاً ومصفوفة 36 شهراً؛ `web.php:81` بحث AJAX والمورد `:125` كذلك.
- **Impact:** أي مستخدم يعدّل `/members/{n}/statement` ويحصد هويات ورواتب وقروض القاعدة كاملة — بينما `AuditHttpActivity:26-31` يمنع `national_id` من السجلات ثم الواجهة تقدّمه للجميع.
- **Fix:** `can:members.view` فوراً على `:106-108` (+ المورد والبحث)؛ لاحقاً `MemberPolicy::view`.
- **Verify:** اختبار: accountant ← 403 على كشف؛ حائز `members.view` ← 200.
- **Acceptance:** لا شاشة مالية لعضو بلا صلاحية قراءة أعضاء؛ الاختبار يغطي statement/print/settlement/search.

---

### [AUTH-05] P1 — الأرشيف: مستودع مستندات عالمي بلا تحقق ملكية
- **Status:** `done`
- **Evidence:** `web.php:380-386` بلا `can:`؛ `AttachmentController:12-58` index يعرض كل المرفقات+قائمة سندات؛ `preview:86-97`/`download:99-107` أي id؛ `destroy:109-118` حذف أي ملف؛ `store:60-84` يقبل **`attachable_type` من العميل** بلا whitelist (فقط `class_basename` يمنع traversal `:70`).
- **Impact:** تنزيل سندات موقّعة ووثائق مطالبات وفواتير أي عضو + **إничال أدلّة تدقيق**؛ كتابة polymorphic مزوّرة.
- **Fix:** `can:` على المجموعة؛ تقييد index بالنطاق؛ في download/destroy فحص الأصل ومنح صلاحيته؛ whitelist `attachable_type` على `Member|Voucher|BenefitClaim|Loan`.
- **Verify:** auditor ← 403 على ملف وحدة أخرى؛ `attachable_type` مزوّر ← 422.
- **Acceptance:** وصول المرفق == صلاحية الكيان المالك؛ الأنواع المزوّرة مرفوضة.

---

### [AUTH-06] P1 — التقارير والتصدير بلا بوابة — استخراج جماعي بضغطتين
- **Status:** `done`
- **Evidence:** `web.php:285-287` (تصدير Excelميزان/دفتر/دخل — `FinancialReportController:197,309,403` بلا فحوص)، `:302` مُصدّر CSV مخصص يبثّ أعمدة PII (`ReportController:551-588` و`:~480-520`)، `:138` `subscriptions.export`، `:240` `banks.export.all` (`BankController:166-172`)، قوالب `:85,:97,:103,:191,:269`.
- **Impact:** مستخدم منخفض يستخرج البيانات المالية (وبالاشتراك AUTH-04 PII) كملفات — صامت بلا فشل صلاحية.
- **Fix:** `can:` مماثل لكل تصدير لبوابة والده؛ `reports.view` جديدة على المجموعة؛ سجل محاولات الـ403.
- **Verify:** auditor ← 403 على `reports/custom-builder/export` و`subscriptions/export`.
- **Acceptance:** لا تصدير بلا صلاحية قراءة مقابلة؛ المحاولات المرفوضة في سجل التدقيق.

---

### [AUTH-07] P1 — updateRoles: تعيين أدوار بلا تحقق + تصعيد ذاتي + بلا حماية آخر مدير
- **Status:** `done`
- **Evidence:** `UserController:150-156` `sync($request->input('roles', []))` بلا validation (بينما `store:123-124` يتحقق `exists:roles,id`)، بلا منع منح `super_admin`، بلا حماية فك آخر super_admin (`destroy:161-173` يمنع الحذف الذاتي فقط).
- **Impact:** أي حامل `users.manage` ينحت حسابات super_admin أو يقفل الإدارة نهائياً (أدوات الطوارئ `reset_admin_password.bat` و`config/sanad.php:24` تفترض وجود مدير).
- **Fix:** `roles.* => exists:roles,id`؛ منح/سحب super_admin لـ super_admin فقط؛ منع إزالة آخر مدير؛ تسجيل تدقيق بالقدامى/الجدد.
- **Verify:** اختباران: غير-super يمنح super ← 403؛ إزالة آخر super ← 422.
- **Acceptance:** تعديل أدوار محمي ويحافظ دائماً على ≥1 super_admin.

---

### [AUTH-08] P1 — مسارات مُحكاة بلا بوابة تتجاوز المسموح (Resource bypass)
- **Status:** `done`
- **Evidence:** `web.php:345-346` يحكى `can:settings.studies.manage` على مسارَي settings (الداخلين في `prefix('settings')` المُغلق `:347`)، بينما **`web.php:350`** `Route::resource('actuarial-studies', ...)` خارج المجموعة تماماً — أي `GET/POST/PUT/DELETE /actuarial-studies*` كلها **بلا بوابة** (المتحكّم `:57,135,219` بلا فحوص)؛ تعليق `:349` يعترف أنها «مسارات قديمة». أسرة نفسها: `settings/organization` (`:127-131`) و`about/developer` (`:410`) بلا بوابة؛ مورد `financial-periods` (`:224`) بلا `financial_period.view`.
- **Impact:** «بوابة على باب ونافذة مفتوحة» — متجاوز يضرب URI الموازي.
- **Fix:** احذف المورد المكرر أو أضف نفس middleware؛ `can:settings.view` للتنظيم والفترات؛ احكُ `about.developer.update`.
- **Verify:** بلا صلاحية ← `POST /actuarial-studies` = 403 (حالياً 200/302).
- **Acceptance:** لكل إجراء مسار واحد محميّ.

---

### [AUTH-09] P2 — تنقّل بلا فلترة صلاحيات — كل وحدة مُعلنة للجميع
- **Status:** `done`
- **Evidence:** `layouts/navbars/dynamic_nav_menu.blade.php:6-57` يعرض `config('navigation.menu')` بلا `@can`؛ `config/navigation.php:411-489` يعلن «سجل التدقيق» و«إدارة المستخدمين» و«النسخ الاحتياطي» و«الإعدادات» للجميع.
- **Impact:** نمطان فاسدان: زر ظاهر←403 (كشف وجود وحدات) ومسار مفتوح←مُعلن (دعاية لمسار التصعيد) — يكسر قصة «المراقب يرى التقارير فقط».
- **Fix:** مفتاح `'permission'` لكل عقدة قائمة وفلترة في `dynamic_nav_menu`؛ default-denied لما يحمله route بـ`can:`.
- **Verify:** لقطة per role: auditor بلا RBAC/نسخ احتياطي؛ صفر روابط قائمة تنتهي 403.
- **Acceptance:** القائمة = سطح الصلاحيات؛ لا عنصر يقود 403.

---

### [AUTH-10] P0 — صفحة الدخول تشحن بيانات المدير الافتراضية معبّأة + remember مفعّل
- **Status:** `done`
- **Evidence:** `resources/views/auth/login.blade.php:85` `value="{{ old('email','admin@sandoq.local') }}"`، `:92` `value="admin123"` مكتوب حرفاً، `:97` remember **checked**، `:111-113` تذييل يطبع «admin@sandoq.local | admin123»؛ الحساب تنشئه `RolePermissionSeeder:71-78` (`firstOrCreate` + `Hash::make('admin123')` `:76`) بلا إجبار تغيير.
- **Impact:** كل من يصل رابط الدخول يرى بيانات super_admin عاملة — و`SEC-02` في الملف القديم أزال `ensureSuperAdminExists` لكنه **لم يغطِّ هذا**؛ مع `expire_on_close=false` و120 دقيقة (`config/session.php:35-37`) كوكيز طويلة على أجهزة مشتركة.
- **Fix:** احذف القيم الثلاث والتذييل؛ كلمة عشوائية `Str::random(16)` في seeder مع إجبار التغيير أول دخول؛ `remember` غير مفعّل افتراضياً.
- **Verify:** HTML لـ GET /login لا يحوي `admin@sandoq.local` ولا `admin123`.
- **Acceptance:** صفر أسرار معبّأة؛ كلمة المدير المزروعة عشوائية/مُدوَّرة.

---

### [AUTH-11] P2 — سطح الترخيص بلا مصادقة يكشف بصمة الجهاز ويقبل تثبيتات متسلسلة
- **Status:** `done`
- **Evidence:** `web.php:459-461` (license/activate GET+POST وstatus) خارج `auth`؛ `LicenseController::status:54-69` يعيد **HWID + license + ownership** لأي نداء مجهول؛ `activate:26-49` يكتب `storage/app/sanad.license` بلا throttle؛ `SanadLicenseMiddleware:75-87` يُبقيها مفتوحة عند التفعيل.
- **Impact:** كشف بصمة جهاز + تخمين متسلسل/DoS كتابة بلا حد على الإصدارات المواجهة للإنترنت.
- **Fix:** `throttle:5,1` على `license.store`؛ HWID بعد تحدٍّ داخل جلسة تفعيل أو خلف مصادقة؛ تسجيل محاولات.
- **Verify:** 6 POSTs سريعة ← 429؛ ما يُعاد مسبقاً محدود الحقول.
- **Acceptance:** بلا بصمة دون جلسة تفعيل؛ الكتابة محدودة.

---

### [AUTH-12] P2 — دورة حياة الجلسة/كلمة المرور ناقصة
- **Status:** `done`
- **Evidence:** `password_reset_tokens` موجودة (`0001_01_01_000000:24-28`) لكن **صفر** مسار/متحكّم يستخدمها؛ لا تغيير ذاتي لكلمة المرور إطلاقاً؛ تغيير المدير (`UserController:178-194`) **لا يدوّر `remember_token` ولا يحذف جلسات** (جدول sessions موجود و`SESSION_DRIVER=database` `.env:30`)؛ لا `AuthenticateSession` في `bootstrap/app.php:13-21`؛ `SESSION_ENCRYPT=false` `.env:32` مقابل `.env.production.example:60` تُحوِّله true (انحراف dev/prod — مرتبط OPS-03)؛ `SESSION_SECURE_COOKIE` غير مضبوط.
- **Impact:** جهاز مسروق = وصول دائم بكوكيز remember؛ لا إعادة تعيين بلا مدير → ضغط مشاركة كلمات المرور؛ تغيير كلمة لا يقتل جلسات حيّة.
- **Fix:** أضف reset ذاتي + تغيير ذاتي؛ عند أي تغيير: `sessions()->where('user_id',$id)->delete()` + `setRememberToken(Str::random(60))`؛ `AuthenticateSession`؛ حدّ دخول per-email؛ `SESSION_SECURE_COOKIE=true` و`SESSION_ENCRYPT=true` في كل البيئات.
- **Verify:** تغيير كلمة عبر المدير ← كوكيز المستخدم القديم 403 في الطلب التالي.
- **Acceptance:** تغيير الاعتماد يبطل كل الجلسات/remember خلال طلب واحد.

---

### [AUTH-13] P2 — كتالوج ميت يخلق وهم ضابط
- **Status:** `done`
- **Evidence:** `config/permissions.php` (31 صلاحية بينها `loans.approve`, `benefits.approve`, `benefits.pay`, `members.manage`, `checks.cancel`, `journal_entry.reverse`, `forensic_audit.run`) — **صفر مرجع** في app/routes/views (فحص regex مؤكد).
- **Impact:** المراجع يعتقد أن بوابات الأدوار تعمل للموافقات/المدفوعات؛ الحقيقة قاعدة الفصل الذاتي فقط (`LoanApprovalService:39,112`, `BenefitClaimController:185,299`) — **المستخدم B يعتمد معاملة A بغضّ النظر عن دوره**.
- **Fix:** إما وصّل الكتالوج (seeder + `can:`) أو احذف الملف — قرار صريح.
- **Verify:** `rg "config\('permissions"` ← استخدام حقيقي أو الملف مفقود.
- **Acceptance:** كل صلاحية منشورة يفرضها مسار واحد على الأقل.

---

### [AUTH-14] P2 — عارض سجل التدقيق بلا فلاتر/سياسة احتفاظ
- **Status:** `done`
- **Evidence:** المسار مُحكى ✔ `web.php:306`؛ `AuditLogController:11-16` بلا فلاتر سوى `paginate(50)`؛ `audit-logs/index.blade.php:46,225-227` يعرض أسماء/ IPs/ وأحمال `input` كاملة (الحظر `AuditHttpActivity:20-40` يغطي كلمات/هوية/رواتب ✔ لكن رسائل وأسماء وأرقام نصية حرة تبقى)؛ `navigation.php:433-438` يعلنها للجميع (AUTH-09).
- **Impact:** مقبول لـ super_admin؛ مريب إن وُسِّع `audit_logs.view`؛ بلا فلاتر يصعب التحقيق الجنائي (forensics).
- **Fix:** فلاتر تاريخ/مستخدم/إجراء + وثيقة احتفاظ.
- **Verify:** غير الحائز ← 403 بعد إصلاح AUTH-03؛ فلاتر تعمل.
- **Acceptance:** العارض مُفلتر والأدوار الممتدة فقط تراه.

---

## 4. Remediation Plan — خطة المراحل

### Phase A — Immediate / فوري (P0) — 8 ملاحظات
- [x] **CALC-01** — نشر قيد السداد السريع المفقود + اختبار توازن
- [x] **CONC-01** — tx + error handling لاستيراد الاشتراكات Excel
- [x] **CONC-02** — منع إعادة اعتماد مطابقة الرواتب + قفل صفوف + SequenceService
- [x] **CONC-03** — إعادة فحص الحالة تحت القفل في اعتماد القروض/المذكرات + قفل الشيك
- [x] **CONC-04** — كتابة `journal_entry_id` في payInstallment + عكس في unpay + tx للتعديل
- [x] **AUTH-01** — كتالوج صلاحيات واحد + middleware `permission:` + بوابات المسارات المتغيّرة
- [x] **AUTH-02** — حذف `autoInitializeAdmin()` نهائياً
- [x] **AUTH-10** — إفراغ صفحة الدخول من القيم الافتراضية + كلمة seeder عشوائية

### Phase B — This week / هذا الأسبوع (P1) — 20 ملاحظة
- [x] **CALC-02** — عكس قبل حذف القروض/الاستثمارات
- [x] **CALC-03** — bcmath لحسابات القروض الأربعة + golden vectors
- [x] **CALC-04** — bcmath/round لمبلغ الاشتراك
- [x] **CALC-07** — السداد الجزئي لا يُعلَّم كاملاً (paid_amount مشتق)
- [x] **CALC-08** — حذف/اشتقاق `banks.current_balance`
- [x] **CALC-09** — اشتقاق لقطة الإقفال من الدفتر بمحور `paid_date`
- [x] **CALC-10** — `decimal:0,2` على المدخلات + استبدال 5% الثابتة
- [x] **CONC-05** — قفل `addPayment` claim
- [x] **CONC-06** — نقل قرار togglePayment داخل tx بعد القفل + تصفير المؤشرات
- [x] **CONC-07** — قفل مصدر الشيك + قيود حالة الإلغاء/الاستبدال
- [x] **CONC-08** — tx+قفل لمسارات reject
- [x] **CONC-09** — حُرّاس الإجازات تحت القفل + إصلاح cascade يتيمّ
- [x] **CONC-10** — tx واحد لـ VoucherController::destroy
- [x] **CONC-11** — destroy/matrix الاشتراكات tx+عكس
- [x] **AUTH-03** — دمج الكتالوجات في seeder واحد
- [x] **AUTH-04** — `can:members.view` على الأكشاك والبحث والمورد
- [x] **AUTH-05** — بوابات الأرشيف + whitelist attachable_type
- [x] **AUTH-06** — بوابات التصدير
- [x] **AUTH-07** — تحقق updateRoles + حماية آخر super_admin
- [x] **AUTH-08** — إزالة/احتواء الموارد المكررة بلا بوابة

### Phase C — This month / هذا الشهر (P2) — 11 ملاحظة
- [x] **CALC-05** — bcmath بدل pow() للترفيع
- [x] **CALC-06** — مصدر تقريب واحد لبنود السند
- [x] **CONC-12** — حُرّاس الفترات داخل tx
- [x] **CONC-13** — توحيد توليد الأرقام على SequenceService
- [x] **CONC-14** — فحوص أوتام جديدة في `sanad:verify-integrity`
- [x] **CONC-15** — اختبارات تزامن باتصالين لكل P0
- [x] **AUTH-09** — فلترة القائمة بالصلاحيات
- [x] **AUTH-11** — throttle + تقليل كشف HWID
- [x] **AUTH-12** — reset ذاتي + إبطال جلسات عند تغيير كلمة + session hardening
- [x] **AUTH-13** — وصل أو حذف `config/permissions.php`
- [x] **AUTH-14** — فلاتر عارض التدقيق + سياسة احتفاظ

---

## 5. Verification Matrix — مصفوفة التحقق المركزية

شغّلها بعد كل مرحلة:

| الأمر | النتيجة المتوقعة |
|---|---|
| `php artisan test` | 299+ tests / 298+ passed / 1 skipped (لا تدهور أبداً) |
| `php artisan sanad:verify-integrity` | صفر تحذيرات (بعد CALC-01/02 و CONC-14) |
| `grep -rn "admin123\|admin@sandoq.local" resources/views/` | صفر (بعد AUTH-10) |
| `grep -rn "autoInitializeAdmin" app/` | صفر (بعد AUTH-02) |
| `rg "config\('permissions" -g '!config/permissions.php'` | استخدام حقيقي أو الملف محذوف (بعد AUTH-13) |
| اختباران متوازيان لاعتماد قرض واحد | قيد صرف واحد فقط (بعد CONC-03) |
| استيراد Excel بفشل مفروض | صفر صفوف/سندات/قيود (بعد CONC-01) |
| `GET /login` HTML | بلا `admin123` وبلا email معبّأ |
| جولة أدوار (auditor) على `route:list` | 403 على كل مسار تغيير حالة (بعد AUTH-01) |

---

## 6. Definition of Done — شروط إنهاء الموجة

1. المربعات الـ39 في §4 جميعها `[x]` وحالات الملاحظات `done`.
2. `php artisan test` خضراء 100% بلا تدهور.
3. لا P0 مفتوحة.
4. `sanad:verify-integrity` أخضر على قاعدة تحوي سداداً سريعاً واستيرادات ودفعات رواتب.
5. مصفوفة «دور×مسار» موثّقة باختبار: auditor = قراءة فقط.
6. تقرير تسليم مختصر للمستخدم ذيل كل Phase.

---

## 7. Protections — محميات (مُرثاة من `Opencode_Agents.md §5` + إضافات هذه الموجة)

- bcmath scale 4 والتقريب عند نهاية المكوّن المستقل — **تقوية** لا إضعاف (CALC-*).
- أعمدة DECIMAL؛ حذف/تعطيل `banks.current_balance` يجب أن يبقى الاتجاه نحو **اشتقاق** لا تخزين جديد.
- القيد العكسي `reverseJournalEntry` بدل الحذف — التوسع إليه (CALC-02, CONC-04, CONC-11) ضمنياً في القواعد.
- `lockForUpdate` + tx: القاعدة **قفل أولاً ثم فحص** (النمط المرجعي `BenefitClaimController:175-177`).
- لا تعديل migration قديم — كل إصلاح بنية عبر migration جديد.
- لا مساس ببيانات `sanad4` الحقيقية؛ الاختبارات على SQLite in-memory.
- لا تعديل `Opencode_Agents.md` ولا دمج الموجتين في ملف واحد.

---

## 8. Review Log — سجل مراجعة الملف (2026-10-19)

مُراجَع أدلّة الملف سطراً بسطر قبل التنفيذ. ما تم تصحيحه:

| # | الملاحظة | التصحيح |
|---|---|---|
| 1 | CONC-03 | **كان ينقصها قسم Fix** — أُضيف (إعادة فحص تحت القفل + قفل الشيك + قفل المذكرة) |
| 2 | CONC-15 | **كان ينقصها قسم Verify** — أُضيف |
| 3 | CONC-04 | المرجع `updateInstallment:551-592` خاطئ ← `:545-585`؛ فرع الإلغاء ليس له call منفصل بل غياب شرط `if($isPaid) :580-582` |
| 4 | CONC-06 | `beginTransaction` عند `:257` لا `:249` (`:249` هو `if ($newStatus)`) |
| 5 | CONC-08 | رفض المطالبة عند `:263-272` لا `:257-267`؛ tx في الملف `:175,295` لا `:175,289` |
| 6 | CONC-09 | الطريقة `recalculate:817-860` (لا اسم مذكور)؛ أُضيف: `storePayment:597` يقفل سليماً — الثغرة غياب إعادة الفحص بعد قفل `:824` |
| 7 | CONC-07 | حارس `replace:133` أضعف مما وُصف: يطلق فقط عند `cancelled && replaced` |
| 8 | AUTH-01 | `can:` = **44** لا 43؛ `abort_unless` في **3** متحكّمات لا 4 (Backup×6, BankReconciliation×1, FinancialPeriod×2) |
| 9 | AUTH-08 | تعزيز: المورد `:350` خارج مجموعة settings المغلقة `:347` — الـURIs موازية **كاملة** بلا بوابة (تعليق `:349` يعترف بـ«مسارات قديمة») |
| 10 | AUTH-10 | Seeder `:71-78` (وليس `:71-77`) |
| 11 | CALC-08 | أُعيدت صياغة Evidence بعد grep شامل: مرجع واحد `BankController::storeBank:35,41-42`، لا تحديث لاحق، و`MonthlyClosingController:192-196` **يجمّد** العمود (كان مكتوباً «قد يكتبها») |
| 12 | نصوص | إصلاح نصوص ملوّثة (6 أحرف CJK متبقية من التوليد: U+66F4/U+65B0/U+603B/U+989D/U+7D42/U+5C40) + `التforensics` ← «التحقيق الجنائي» + `✅ P4` ← `✅ (سياسة P4)` + توضيح CONC-16 أن «البنية صحيحة» لا تعارض CALC-01 |

**الأدلة الباقية:** روجعت فعلياً في هذه الجولة: CALC-01, CALC-02, CALC-08, CALC-10, CONC-01, CONC-02, CONC-03, CONC-04, CONC-05, CONC-06, CONC-07, CONC-08, CONC-09, CONC-10, CONC-11, CONC-12, CONC-14, CONC-16, AUTH-01, AUTH-02, AUTH-03, AUTH-04, AUTH-05, AUTH-06, AUTH-08, AUTH-10, AUTH-11, AUTH-12, AUTH-13. غير المُراجَعة سطراً (مستندة على الوكيل، تُراجَع عند لمسها): CALC-03 تفصيل floor, CALC-04, CALC-05, CALC-06, CALC-07, CALC-09, CONC-13, CONC-15, AUTH-07, AUTH-09, AUTH-14 — **راجعها أنت قبل تنفيذ ملاحظاتها** (قاعدة §0.7).

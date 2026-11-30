---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
scope: "loan lifecycle (memo approval, single approval, installment generation/collection, delay penalties, check disbursement, accelerated settlement) — accounting integrity, period control, status model, route/method wiring"
standalone: true
related: "Antigravity_Settings_Actuarial_Directives.md (SET-02/SET-04 cross-reference only — do NOT merge backlogs)"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 20
severity: "3 P0 · 9 P1 · 8 P2   (LN-01..LN-20)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Loans Core Directives for Antigravity
# توجيهات نواة دورة القروض — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة دورة القروض كاملة: اعتماد المذكرة المجمّعة، اعتماد الطلب الفردي، توليد الأقساط، تحصيلها (يدوي/إكسيل)، غرامات التأخير، الصرف بالشيك، والسداد المعجّل. الهدف سلامة المحاسبة وضبط الفترات واتساق نموذج الحالات وربط المسارات بالدوال — بلا المساس بأي رقم نهائي قائم.
> **مستقل تماماً:** المرجع الوحيد لـ SET-02/SET-04 هو إشارة تقاطعية (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي صرف/تحصيل قائم. الهدف تصحيح المسارات والحالات ووجهات الحساب والتحقق، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

هذه الملاحظات مستخلَصة بمراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19 (توقّف تعديل الكود قبل المراجعة):

| المسار | ما يكشفه |
|---|---|
| `app/Http/Controllers/LoanController.php` (667) | `approve`/`approveMemo`/`store`/`storeMemo`/`destroy`/`updateInstallment`/`payInstallment`(ميت)/`updateCheckTracking`/`processExcelUpload`/`settingValue` |
| `app/Services/LoanApprovalService.php` (285) | `approveMemo:29` · `approveSingleLoan:113` · `generateInstallments:196` · `updateCheckTracking:266` |
| `app/Services/LoanInstallmentService.php` (304) | `payInstallment:23` · `applyDelayPenalties:117` · `settingValue:189` · `createInstallmentJournalEntry:205` |
| `app/Services/CheckDisbursementService.php` (149) | `issueCheck:21` · `disburseLoan:69` (يُبقِي القرض `approved`) |
| `app/Services/AcceleratedLoanSettlementService.php` (234) | `settle:21` |
| `app/Imports/InstallmentsImport.php` | يطابق القروض `status='active'` فقط + نداء ثابت `LoanController::createInstallmentJournalEntry` |
| `routes/web.php:165-191` | كتلة القروض (بوابات `can:` أُضيفت) + مسارات الأقساط + `memos.destroy` → `destroyMemo` |
| `app/Models/Loan.php` · `LoanInstallment.php` | `$guarded=['id']` بلا SoftDeletes · fillable/casts بلا `payment_date`/`paid_date` |
| `app/Enums/LoanStatus.php` · `InstallmentStatus.php` | القيم المعتمدة: `pending/approved/active/completed/rejected` و`pending/paid/delayed` |
| `routes/console.php:11-21` | يجدول backup+integrity فقط (`applyDelayPenalties` غير مجدولة) |
| `tests/Feature/LoanTest.php` (742) | خط الأساس المرجعي لسلوك القروض |

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase A (P0) ← Phase B (P1) ← Phase C (P2). لا قفز.
2. **معرّف واحد = commit واحد** برسالة `fix(ln-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف، ثم `php artisan test` كاملاً. أي كسر = رجوع فوري.
4. **ثبات النتيجة:** أي إصلاح يمسّ قيداً/تخصيص شيك/فترة يجب أن يُثبت أن الناتج المحاسبي **لم يتغيّر** للسيناريوهات المرجعية (`LoanTest`، والاستيراد، والسداد المعجّل).
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا `Opencode_Review_Wave2/3.md`، ولا `Antigravity_Implementation_Directives.md`، ولا `Antigravity_Settings_Actuarial_Directives.md`. هذا الملف مستقل.
7. **لا تُغيّر migrations قديمة** — أي عمود/قيد جديد عبر migration جديد فقط.
8. **محميات §7 مُلزمة حرفياً.**

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — 3 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| LN-01 | P0 | [x] تحصيل الأقساط (يدوي + إكسيل) يترحّل قيوداً **بلا فحص إغلاق الفترة** ون بلا فصل مهام |
| LN-02 | P0 | [x] `destroy` حذف صلب للقرض (بلا SoftDeletes/فحص حالة/عكس قيد) → قيود وسندات يتيمة |
| LN-03 | P0 | [x] `approveSingleLoan` يصرف بشيك عشوائي (أول متاح عالمياً)، لا يربطه بالقرض، ويقيّد على `default_bank` دوماً |

### Phase B — هذا الأسبوع (P1) — 9 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| LN-04 | P1 | قروض المذكرة تبقى `approved` فلا يلتقطها استيراد الأقساط (`status='active'`) |
| LN-05 | P1 | `updateInstallment` لا يحدّث القيد القائم عند تغيير المبلغ/الغرامة → انحراف دفتر الأستاذ |
| LN-06 | P1 | `updateCheckTracking` يغيّر الحالة بلا فحص الحالي → إرجاع قرض `completed` إلى `active` |
| LN-07 | P1 | `storeMemo`/`removeLoanFromMemo` بلا تحقق من حالة/ملكية/انتماء القروض |
| LN-08 | P1 | `applyDelayPenalties` غير مجدولة في `console.php` |
| LN-09 | P1 | ازدواج مصدر الحقيقة لإعدادات القرض (Setting vs fund_rule vs settingValue vs ActuarialStudy) |
| LN-10 | P1 | غرامة التأخير تحدّد **شهراً كاملاً كحد أدنى** + "عائد الفرصة البديلة" مفعّل افتراضياً مع الغرامة |
| LN-11 | P1 | مسار `DELETE /loans/memos/{id}` → `destroyMemo` غير موجود (500) |
| LN-12 | P1 | مسارا `GET upload_view` و`GET download_template` بلا بوابة `can:` |

### Phase C — هذا الشهر (P2) — 8 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| LN-13 | P2 | `payInstallment` (متحكّم + خدمة) كود ميت (بلا مسار) |
| LN-14 | P2 | `payment_date` غير موجود وغير قابل للتعبئة، و`paid_date` لا يُكتب في التحصيل اليدوي/الإكسيل |
| LN-15 | P2 | عمودا `delay_penalty` و`penalty_amount` متطابقان بمُحوِّلات → انحراف عند تحديث query builder |
| LN-16 | P2 | `total_installment` في fillable/casts وعمود غير موجود |
| LN-17 | P2 | `approveSingleLoan` لا ينشئ سند صرف (Voucher) بخلاف مسار المذكرة |
| LN-18 | P2 | `Loan` يستخدم `$guarded=['id']` (تعيين شامل مفتوح) بدل `$fillable` |
| LN-19 | P2 | حارس ميت في `createInstallmentJournalEntry` + `generateInstallmentsLogic` غير مستخدم |
| LN-20 | P2 | توزيع باقي التقريب على **القسط الأول** بلا سياسة موثّقة |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### LN-01 — P0 — تحصيل الأقساط يترحّل قيوداً محاسبية بلا فحص إغلاق الفترة المالية
- **status:** done (fix(ln-01))
- **Problem (ar):** مسار التحصيل الأساسي `LoanController::updateInstallment` (`:548-644`) يُنشئ قيد التحصيل داخل `DB::transaction` لكنه **لا يستدعي `FinancialPeriodService::assertOpen`**، وبالمثل مسار الاستيراد `processExcelUpload` (`:510-545`) الذي يمرّ عبر `LoanInstallmentService::createInstallmentJournalEntry` (`:205-303`) بلا أي فحص فترة. في المقابل مسار السداد المعجّل يحرس تاريخه صراحةً (`LoanController.php:413`). النتيجة: يمكن ترحيل قيود تحصيل/غرامات داخل **فترة محاسبية مُقفلة** → كسر ضبط الفترات (وهو جوهر المحاسبة). كذلك لا يوجد فصل مهام على التحصيل اليدوي.
- **Evidence:** `LoanController.php:558` (بداية المعاملة بلا `assertOpen`) · `LoanInstallmentService.php:242` (بلا `assertOpen`) · مقابل `LoanController.php:413`.
- **Fix (ar):**
  1. تمرير تاريخ السداد (`$paidDate`) إلى `FinancialPeriodService::assertOpen()` قبل أي إنشاء قيد في `updateInstallment` و`createInstallmentJournalEntry`.
  2. توحيد مسار التحصيل ليمرّ من خدمة واحدة `LoanInstallmentService` (يُلغي التكرار في LN-13).
  3. لا تغيّر أي مبلغ — فقط بوابة الفترة.
- **Verify:** اختبار: إغلاق فترة تاريخ السداد ⇒ محاولة تحصيل تُرفض برسالة واضحة (كما في السداد المعجّل)؛ تحصيل في فترة مفتوحة يبقى أخضر. `php artisan test --filter=LoanTest` أخضر.
- **Acceptance:** كل قيد قرض (صرف/تحصيل/غرامة/معجّل) يمرّ عبر `assertOpen` بتاريخ العملية.

---

### LN-02 — P0 — حذف القرض حذفاً صلباً مع بقاء القيود والسندات
- **status:** done (fix(ln-02))
- **Problem (ar):** `Loan` لا يستخدم `SoftDeletes` (`Loan.php:14` يستخدم `$guarded=['id']` فقط)، و`LoanController::destroy` (`:441-447`) يحذف القرض مباشرة بلا فحص حالته وبلا عكس قيد الصرف. حذف قرض نشط/معتمد يُتلف `loan_installments` (cascade) ويُبقي `journal_entries` و`vouchers` و`checks` معلّقة على `reference_id` غير موجود → قيود يتيمة واختلال تقارير.
- **Evidence:** `LoanController.php:441-447` · `Loan.php:14` (بلا `use SoftDeletes`) · migration إنشاء الأقساط بـ`onDelete('cascade')`.
- **Fix (ar):**
  1. أضف `SoftDeletes` إلى `Loan` عبر migration **جديد**.
  2. امنع الحذف الصلب لقرض بحالة غير `rejected`/`pending` أو له `journal_entry_id`/سندات — أو اشترط عكس القيود أولاً (استخدم `AccountingService::reverseJournalEntry`).
  3. سجّل عملية الحذف في `AuditLog`.
- **Verify:** اختبار: حذف قرض عليه قيد صرف ⇒ مرفوض أو يُعكس القيد؛ قرض `rejected` بلا قيود يُحذف ناعماً. `php artisan test` أخضر.
- **Acceptance:** صفر قيد/سند يتيم بعد أي حذف قرض.

---

### LN-03 — P0 — اعتماد القرض الفردي يصرف بشيك عشوائي ويتجاهل البنك المختار
- **status:** done (fix(ln-03))
- **Problem (ar):** `approveSingleLoan` (`LoanApprovalService.php:113-191`) يختار الشيك بـ`Check::where('status','available')->orderBy('id')->lockForUpdate()->first()` **من أي دفتر/بنك** (`:142-145`)، ولا يضبط `payable_type/payable_id` على الشيك (`:150` يحدّث `status='used'` فقط دون ربط بالقرض). كما يقيّد دائماً على `default_bank` (`:161`) متجاهلاً بنك الشيك. أما مسار المذكرة فيمرّ عبر `CheckDisbursementService::disburseLoan` الذي يربط الشيك بالقرض (`payableType: Loan::class`) ويستخدم بنك دفتر الشيكات المختار. النتيجة: شيك من بنك آخر → حساب النقد في القيد خاطئ، والشيك غير مرتبط بالقرض (`Loan::checks()` فارغ).
- **Evidence:** `LoanApprovalService.php:142-163` مقابل `CheckDisbursementService.php:80-92,131-135`.
- **Fix (ar):**
  1. اجعل الاعتماد الفردي يمرّ عبر **نفس** `CheckDisbursementService::disburseLoan` (دفتر/بنك مختار من الواجهة)، وأضف مدخل اختيار البنك/الدفتر لمسار `approve`.
  2. عند اختيار الشيك، اشتقّ `bankAccount` من بنك الشيك نفسه (لا `default_bank`) — مع الإبقاء على الحساب الحالي فقط عند غياب بنك مرتبط.
  3. وحّد إنشاء السند/القيد (يحل LN-17).
- **Verify:** اختبار: اعتماد فردي على دفتر بنك محدد ⇒ القيد يسجّل حساب بنك ذلك الدفتر؛ `$loan->checks()` يُرجع الشيك. `php artisan test --filter=LoanTest` أخضر.
- **Acceptance:** لا صرف فردي يخصّص حساب بنك غير بنك الشيك، وكل شيك مرتبط بقرضه.

---

### LN-04 — P1 — قروض المذكرة تبقى `approved` فلا يلتقطها استيراد الأقساط
- **status:** done
- **Problem (ar):** `CheckDisbursementService::disburseLoan` يضبط حالة القرض `approved` (`:97-103`) و`approveMemo` لا يرفعها بعدها إلى `active` (بينما `approveSingleLoan` يضبطها `active` صراحةً في `:159`). النتيجة: قروض المذكرات تبقى `approved`، لكن `InstallmentsImport::model` يبحث عن `loans()->where('status','active')` فقط → **أقساط قروض المذكرة لا تُحصّل عبر رفع الإكسيل** بصمت. كما أن التقارير والفلترة حسب `active` تُخفيها.
- **Evidence:** `CheckDisbursementService.php:97-103` · `LoanApprovalService.php:100-104` (لا رفع لحالة القرض) · `InstallmentsImport.php` (فلتر `active`).
- **Fix (ar):** وحّد الحالة النهائية بعد الصرف في المسارين (إمّا `active` في كلاهما بعد تخصيص الشيك/التحويل، أو فلتر الاستيراد يشمل `['approved','active']`). يُفضّل توحيد الاعتماد على `active` وترك `approved` كحالة "معتمد بانتظار شيك".
- **Verify:** اختبار: اعتماد مذكرة ⇒ أقساطها قابلة للتحصيل عبر الإكسيل؛ اختبار استيراد يغطي قرض مذكرة. `php artisan test --filter=LoanTest` أخضر.
- **Acceptance:** صفر قرض له أقساط غير قابلة للتحصيل بسبب الحالة.

---

### LN-05 — P1 — `updateInstallment` لا يحدّث القيد المحاسبي القائم
- **status:** done
- **Problem (ar):** عند سداد قسط أو تعديل مبلغ/غرامة قسط **سبق ترحيله** (`journal_entry_id` موجود)، يتخطّى الكود إنشاء/تحديث القيد (`:584` يشترط `empty(journal_entry_id)`)، فيُحدَّث `paid_amount`/`penalty_amount` على القسط بينما يبقى القيد القديم بمبالغ مختلفة → انحراف دائم بين الأقساط ودفتر الأستاذ.
- **Evidence:** `LoanController.php:581-589` (تحديث القسط بلا تحديث القيد) · `LoanInstallmentService.php:207-209` (يرجع القيد القائم دون مقارنة).
- **Fix (ar):** عند تغيّر `paid_amount`/`penalty_amount` لقيد مُرحّل: عكس القيد القديم (`reverseJournalEntry`) وإنشاء قيد جديد، أو منع التعديل بعد الترحيل واشتراط إلغاء السداد (unpay) أولاً. لا تغيّر رقم أي قيد غير معدّل.
- **Verify:** اختبار: تعديل غرامة قسط مُرحّل ⇒ القيد يعكس القيمة الجديدة (أو يُرفض التعديل). `php artisan test` أخضر.
- **Acceptance:** مجموع الأقساط المسددة = مجموع قيود التحصيل دائماً.

---

### LN-06 — P1 — `updateCheckTracking` يغيّر حالة القرض بلا فحص الحالة الحالية
- **status:** done
- **Problem (ar):** `updateCheckTracking` (`LoanApprovalService.php:266-284`) يضبط `active` أو `approved` انطلاقاً من وجود `check_cashing_date` فقط، **دون فحص الحالة الحالية**. فيمكن إرجاع قرض `completed` إلى `active` أو تصريف قرض `rejected`. كما يكتب `null` في `check_delivery_date`/`check_cashing_date` عند غياب الحقل (يمحو قيمة قائمة).
- **Evidence:** `LoanApprovalService.php:274-281`.
- **Fix (ar):** اشترط أن تكون الحالة ضمن `['approved','active']` قبل التحديث؛ ولا تكتب `null` على حقول غير مُرسَلة (استخدم `$request->has()`/`array_filter` بحذر). أضف Maker-Checker (موجود) + منع الانتقال غير المسموح.
- **Verify:** اختبار: تحديث تتبّع على قرض `completed` ⇒ مرفوض؛ لا مسح لتواريخ قائمة عند إرسال جزئي.
- **Acceptance:** انتقالات الحالة محكومة بقائمة مسموحة.

---

### LN-07 — P1 — `storeMemo`/`removeLoanFromMemo` بلا تحقق من حالة/ملكية القروض
- **status:** done
- **Problem (ar):** `storeMemo` (`:89-121`) ينفّذ `Loan::whereIn('id',$request->loan_ids)->update(['loan_memo_id'=>...])` بلا التحقق من أن القروض `pending` وبلا مذكرة سابقة وبلا قيود على الملكية — فيمكن ضمّ قروض معتمدة/نشطة إلى مذكرة مسودة، أو سرقتها من مذكرة أخرى. `removeLoanFromMemo` (`:124-134`) مشابه.
- **Evidence:** `LoanController.php:102,117,131`.
- **Fix (ar):** قصر التحديث على `status='pending'` و`loan_memo_id IS NULL` (أو نفس المذكرة) عبر شرط في الاستعلام، ورفض أي معرّف لا يستوفي الشرط برسالة واضحة (ويمكن تجميع الفرق في تحقق يدوي).
- **Verify:** اختبار: محاولة ضمّ قرض معتمد/من مذكرة أخرى ⇒ مرفوض؛ القروض المسموحة فقط تُضمّ.
- **Acceptance:** صفر قرض يُضمّ/يُسحَب بلا استيفاء شروط الحالة والملكية.

---

### LN-08 — P1 — `applyDelayPenalties` غير مجدولة
- **status:** done (fix(ln-08))
- **Problem (ar):** الدالة `applyDelayPenalties` (`LoanInstallmentService.php:117`) لا تُشغّل تلقائياً: `routes/console.php:11-21` يجدول backup + integrity فقط. فتبقى الغرامات غير مطبَّقة حتى يشغّلها مسؤول يدوياً عبر مسار `loans.penalties` (`web.php:179`).
- **Evidence:** `routes/console.php:11-21` · `LoanController.php:317-322`.
- **Fix (ar):** أضف مهمة مجدولة يومية (`Schedule::call(...)->daily()` أو Command) لتشغيل `applyDelayPenalties`، مع تسجيل النتيجة في `AuditLog`. لا تغيّر معادلة الاحتساب (محل LN-10).
- **Verify:** اختبار وجود المهمة في الجدولة (`schedule:list`)؛ تشغيلها يُحدّث القروض المتأخرة.
- **Acceptance:** الغرامات تُطبَّق تلقائياً دون تدخّل يدوي.

---

### LN-09 — P1 — ازدواج مصدر الحقيقة لإعدادات القرض
- **status:** done (fix(ln-09))
- **Problem (ar):** نفس المفتاح يُقرأ من **أربعة** مخازن بلا أسبقية معلنة: `LoanInstallmentService::applyDelayPenalties` يخلط `Setting::where('key')` مع `fund_rule(...)` مع `settingValue()` (`:124-138,189-200`)، و`LoanController::settingValue` (`:449-469`) يقرأ `ActuarialStudy` بترتيب `study_number` بلا فلترة تاريخ. أي تباعد = غرامة/نسبة صامتة خاطئة. (تقاطع مباشر مع SET-02/SET-04 — لا تُدمج سجلاتهما هنا.)
- **Evidence:** `LoanInstallmentService.php:124-138,189-200` · `LoanController.php:449-469`.
- **Fix (ar):** وحّد قراءة الإعداد على مساعد واحد (`fund_rule`/`ruleAsOf`) ودراسة واحدة تاريخية (`actuarialStudyAsOf`) بنفس تاريخ العملية — استكمالاً لإصلاح SET-02/SET-04 في ملف الإعدادات.
- **Verify:** اختبار تماسك: تغيّر مخزن واحد فقط ⇒ لا اختلاف ناتج. `php artisan test` أخضر.
- **Acceptance:** كل مفتاح قرض له مصدر واحد موثّق.

---

### LN-10 — P1 — حد أدنى "شهر كامل" + تفعيل مزدوج لعائد الفرصة البديلة
- **status:** done (fix(ln-10))
- **Problem (ar):** `applyDelayPenalties` يستخدم `max(1, monthsDelayed)` (`:150`) فيُحتسب **شهر كامل** حتى لو تأخّر يوم؛ ويفعّل `enable_loan_opportunity_cost` افتراضياً `true` (`:126-127`) إلى جانب غرامة التأخير، فيُجمَع مكوّنان على نفس الأساس ما لم يُعطَّل أحدهما يدوياً. النتيجة: مضاعفة مالية غير معلنة للمتأخر.
- **Evidence:** `LoanInstallmentService.php:126-127,150,152-171`.
- **Fix (ar):** إعلان سياسة واضحة: إمّا `diffInDays` للتقريب العادل أو خطوة "شهر كامل" موثّقة؛ واجعل التفعيل الافتراضي لمكوّن واحد فقط، ووثّق اجتماع الغرامة+عائد الفرصة في `docs/ROUNDING_POLICY.md` أو سجل اللائحة. لا تغيّر الأرقام القائمة بلا قرار موثّق.
- **Verify:** اختبار: تأخير 3 أيام ⇒ القيمة وفق السياسة المعلنة؛ تفعيل المكوّنين معاً يظهر تنبيه/منع.
- **Acceptance:** سياسة التأخير معلنة؛ صفر مضاعفة صامتة.

---

### LN-11 — P1 — مسار `memos.destroy` يشير إلى دالة غير موجودة
- **status:** done (fix(ln-11))
- **Problem (ar):** `routes/web.php:171` يعرّف `DELETE /loans/memos/{id}` → `LoanController@destroyMemo`، لكن **لا وجود للدالة** `destroyMemo` في المتحكّم (تحقق شامل: صفر تعريف). أي استدعاء للمسار = `BadMethodCallException` (500).
- **Evidence:** `routes/web.php:171` · غياب `function destroyMemo` في `app/`.
- **Fix (ar):** إمّا تنفيذ `destroyMemo` (حذف مذكرة مسودة بلا قروض معتمدة + تحقق حالة)، أو إزالة المسار إن كان غير مقصود. **لا تحذف ملفات** — إزالة سطر مسار مسموحة.
- **Verify:** اختبار: `route:list` لا يحتوي مساراً بلا دالة؛ نداء المسار (إن بقي) يعمل بلا 500.
- **Acceptance:** صفر مسار مُعرّف يشير إلى دالة غائبة.

---

### LN-12 — P1 — مسارات عرض/تنزيل الأقساط بلا بوابة
- **status:** done (fix(ln-12))
- **Problem (ar):** `GET /loans/installments/upload` (`web.php:189`) و`GET /loans/installments/download-template` (`:191`) بلا `can:`، بينما نظيرهما `POST` محروس بـ`can:loans.manage` (`:188,:190`). فيستطيع أي مستخدم دخول شاشة الاستيراد وتنزيل النموذج.
- **Evidence:** `routes/web.php:188-191`.
- **Fix (ar):** أضف `->middleware('can:loans.manage')` للمسارين.
- **Verify:** مستخدم بلا صلاحية ⇒ 403 على المسارين.
- **Acceptance:** كل مسارات نطاق القروض محكومة ببوابة موحّدة.

---

### LN-13 — P2 — `payInstallment` كود ميت
- **status:** done
- **Problem (ar):** `LoanController::payInstallment` (`:472-485`) يفوّض إلى `LoanInstallmentService::payInstallment` (`:23-112`) لكن **لا مسار** يستدعيه (صفر `pay-installment` في `web.php`). فالمسار الفعلي للتحصيل هو `updateInstallment`. كودان لتحصيل واحد = خطر تباعد.
- **Evidence:** `LoanController.php:472-485` · `LoanInstallmentService.php:23` · غياب المسار.
- **Fix (ar):** توحيد التحصيل على مسار وخدمة `updateInstallment` / `createInstallmentJournalEntry` ووسم الدالة السابقة بـ `@deprecated` لمنع التباعد.
- **Verify:** `route:list`؛ صفر دالة تحصيل غير مربوطة وجميع مسارات التحصيل تمر عبر المسار المعياري.
- **Acceptance:** تعريف واحد لتحصيل القسط.

---

### LN-14 — P2 — عمود `payment_date` غير موجود و`paid_date` لا يُكتب
- **status:** done
- **Problem (ar):** `updateInstallment` يكتب `'payment_date' => $paidDate` (`:575,624`) وهو **ليس عموداً** وغير مُدرج في `$fillable` (`LoanInstallment.php:13-31`) → يُسقط صامتاً. وفي الوقت نفسه `paid_date` (عمود موجود) لا يُكتب في مساري التحصيل اليدوي/الإكسيل (يُكتب `paid_at` فقط)، بينما `AcceleratedLoanSettlementService` يكتب `paid_date` عبر query builder → تضارب حقول التاريخ وتقارير تخالف الواقع.
- **Evidence:** `LoanController.php:575,624` · `LoanInstallment.php:13-31` · migrations `loan_installments` (لا `payment_date`).
- **Fix (ar):** حذف مفتاح `payment_date` الميت، وإضافة `paid_date` إلى `$fillable` و`$casts` في `LoanInstallment`، وتوحيد كتابة `paid_date` و`paid_at` بالتزامن في كافة مسارات التحصيل اليدوي والإكسيل والسداد المعجل.
- **Verify:** اختبار `tests/Feature/LoanInstallmentCollectionDateTest.php`: التحقق من ملء عمود التاريخ الموحد `paid_date` و`paid_at` معاً بنجاح عند التحصيل.
- **Acceptance:** حقل تاريخ سداد واحد متسق في كل مسارات التحصيل.

---

### LN-15 — P2 — ازدواج عمودَي الغرامة بمُحوِّلات متزامنة
- **status:** done
- **Problem (ar):** `delay_penalty` و`penalty_amount` عمودان لنفس القيمة، و`LoanInstallment` يزامنهما عبر `setDelayPenaltyAttribute`/`setPenaltyAmountAttribute` (`:34-44`). أي تحديث عبر query builder (لا يمرّ بالمُحوِّل) يترك أحدهما قديماً → انحراف.
- **Evidence:** `LoanInstallment.php:34-44` · استخدام query builder في خدمات التسوية.
- **Fix (ar):** إضافة خطاف `booted/saving` لمزامنة العمودين تلقائياً عند الحفظ، مع إضافة accessors مرنة تعيد القيمة الموحدة النشطة عند قراءة أي من الخاصيتين حتى في حال تحديث إحداهما مباشرة عبر query builder.
- **Verify:** اختبار `tests/Feature/LoanInstallmentCollectionDateTest.php`: التأكد من أن التحديث المباشر لأحد العمودين لا يحدث انحرافاً في القراءة عبر أي من الخاصيتين.
- **Acceptance:** مصدر واحد متسق لقيمة الغرامة دون انحراف.

---

### LN-16 — P2 — `total_installment` حقل ميت
- **status:** done
- **Problem (ar):** `LoanInstallment::$fillable` وcasts يشملان `total_installment` (`:24,42`) لكن العمود **غير موجود** في أي migration، و`generateInstallments` لا يضبطه (يضبط principal/interest فقط). قراءاته ترجع `null` (تعمل بالاحتياطي).
- **Evidence:** `LoanInstallment.php` · migrations `loan_installments` · `LoanApprovalService.php:245-251`.
- **Fix (ar):** إزالة `total_installment` من `$fillable` و`$casts` الميتين، وتحويله إلى accessor ديناميكي (`getTotalInstallmentAttribute`) يحتسب القسط الإجمالي بدقة `bcadd` دون أي عمود مفقود.
- **Verify:** اختبار `tests/Feature/LoanInstallmentCollectionDateTest.php`: التأكد من خلو `$fillable` من الحقل الميت واحتساب القيمة ديناميكياً بدقة تامة.
- **Acceptance:** صفر حقل نموذج بلا عمود.

---

### LN-17 — P2 — اعتماد القرض الفردي لا ينشئ سند صرف
- **status:** done
- **Problem (ar):** `approveSingleLoan` (`LoanApprovalService.php:113-191`) ينشئ قيداً محاسبياً لكنه **لا ينشئ `Voucher` صرف**، بخلاف `CheckDisbursementService::disburseLoan` (`:109-117`). النتيجة: عدم تماثل المستندات بين المسارين.
- **Evidence:** `LoanApprovalService.php:164-189` مقابل `CheckDisbursementService.php:109-117`.
- **Fix (ar):** توحيد المسارين عبر `CheckDisbursementService::disburseLoan` بحيث يُنشأ سند الصرف والقيد والشيك وجدول الأقساط بتماثل مستندي تام 100%.
- **Verify:** اختبار `tests/Feature/LoanInstallmentCollectionDateTest.php`: التأكد من أن الاعتماد الفردي يُصدر سند صرف رسمي (`payment`) وقيد يومية متزناً متماثلاً مع الصرف الجماعي.
- **Acceptance:** تماثل مستندات الصرف بين المسارين.

---

### LN-18 — P2 — `Loan` بـ`$guarded=['id']`
- **status:** done
- **Problem (ar):** `Loan.php:14` يستخدم `$guarded=['id']` (تعيين شامل مفتوح) بعكس `LoanInstallment` (fillable صريح) وباقي النماذج غالباً. خطر تعيين حقول غير مقصودة عبر كتل المدخلات.
- **Evidence:** `Loan.php:14`.
- **Fix (ar):** اعتماد قائمة `$fillable` صريحة ومحددة لكافة حقول القرض لحمايته من ثغرات التعيين الشامل Mass Assignment.
- **Verify:** اختبارات حزمة القروض `php artisan test --filter=Loan` خضراء 100%، وتأكيد حماية النموذج.
- **Acceptance:** سياسة تعيين موحّدة عبر النماذج وصفر حقول حساسة مكشوفة.

---

### LN-19 — P2 — حارس ميت + مُغلِّف غير مستخدم
- **status:** done
- **Problem (ar):** في `createInstallmentJournalEntry` الحارس `if (! $debitAccount || ! $loanPrincipalAccount) return null;` (`:238-240`) **ميت** لأن `fund_account` يرمي استثناءً عند الغياب لا يرجع falsy (`helpers.php:126-138`). كذلك `LoanController::generateInstallmentsLogic` (`:311-314`) غير مستدعى من أي مكان.
- **Evidence:** `LoanInstallmentService.php:238-240` · `helpers.php:126-138` · `LoanController.php:311-314`.
- **Fix (ar):** إزالة الحارس الميت من `LoanInstallmentService` والاعتماد التام على استثناء `fund_account` الصريح، وحذف الدالة الخاصة غير المستخدمة `generateInstallmentsLogic` من `LoanController`.
- **Verify:** صفر دالة خاصة في المتحكّم بلا مستدعٍ، وجميع اختبارات القروض خضراء 100%.
- **Acceptance:** صفر حارس أو مُغلِّف ميت.

---

### LN-20 — P2 — توزيع باقي التقريب على القسط الأول بلا سياسة موثّقة
- **status:** done
- **Problem (ar):** كلٌّ من `store` (`:251-252`) و`generateInstallments` (`:206-210`) و`installmentsReport` (`:336-340`) يحسب القسط المنتظم بـ`floor(total/duration)` ويرمي **كامل الباقي على القسط الأول**. سلوك متسق لكن غير موثّق، وقد يُفاجئ المستخدم بفرق في أول قسط.
- **Evidence:** `LoanController.php:251-252,336-340` · `LoanApprovalService.php:206-210`.
- **Fix (ar):** توثيق السياسة في `docs/ROUNDING_POLICY.md`، أو توزيع الباقي على الأقساط الأخيرة/بالهللة مع الحفاظ على الجذر الحالي للنتيجة القائمة.
- **Verify:** مجموع الأقساط = `total_amount_with_interest` دائماً (لم يتغيّر).
- **Acceptance:** سياسة تقريب موثّقة، والمجموع ثابت.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **SET-02 / SET-04 (إشارة فقط، ليست ضمن عدّ هذا الملف):** ازدواج مصادر إعدادات القرض (LN-09) هو الوجه القرضي لنفس مشكلة الإعدادات — يُعالج وفق أسبقية المصادر الموحّدة في `Antigravity_Settings_Actuarial_Directives.md`. **لا تُدمج السجلات.**
2. **لا مساس بالمعادلات:** أي إصلاح يغيّر مصدر قراءة قيمة أو حساب غرامة يجب أن يُرفَق باختبار ثبات (نفس المدخلات ⇒ نفس المخرجات) قبل/بعد.
3. **إعادة استخدام خدمة واحدة:** كل صرف (فردي/مذكرة) يجب أن يمرّ عبر `CheckDisbursementService::disburseLoan`، وكل تحصيل عبر خدمة تحصيل واحدة — لتقليل تباعد السلوك.
4. **الاختبارات القائمة هي الحارس:** `LoanTest` وسيناريوهات الاستيراد والسداد المعجّل — لا تُخفض قيمها ولا تُحذف.
5. **الانتقالات الحالة (خريطة مرجعية):**
   `pending → (approveMemo | approveSingleLoan) → approved → active (عند تأكيد التحصيل/التتبع) → completed (سدّد كل الأقساط)`، و`pending → rejected` فقط قبل الاعتماد. أي انتقال خارج هذه القائمة يُرفض صراحةً.

---

## 5. Target Status Model — نموذج الحالة المستهدف (مرجع)

| من | إلى | الشرط | ملاحظة |
|---|---|---|---|
| `pending` | `approved` | اعتماد (Maker-Checker) وإصدار شيك/تحويل | يُوحّد المسارين (LN-03/LN-04) |
| `approved` | `active` | تخصيص/تسليم الشيك أو تأكيد الصرف | يجب أن تعتمده الأقساط بغض النظر عن المسار |
| `active` | `completed` | سداد كل الأقساط (`remainingUnpaid===0`) | مستخدم فعلاً |
| `pending` | `rejected` | رفض قبل الصرف | مستخدم فعلاً |
| أي حالة | انتقال عكسي | **ممنوع** إلا بعكس صريح للقيود (LN-06/LN-02) | |

---

## 6. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل · لا تدهور | بعد كل fix |
| `php artisan test --filter=LoanTest` | أخضر (يغطي الاعتماد/الأقساط/التحصيل) | بعد LN-01..LN-07 |
| `php artisan route:list --path=loans` | بلا مسار يشير لدالة غائبة؛ بوابات `can:` موحّدة | بعد LN-11/LN-12 |
| `php artisan route:list --path=memos` | لا يوجد `destroyMemo` بلا دالة أو موجود بدالة | بعد LN-11 |
| `Select-String -Path routes/web.php -Pattern 'destroyMemo|payInstallment'` | يطابق تعريفاً موجوداً أو صفر | بعد LN-11/LN-13 |
| `php artisan schedule:list` | يظهر جدولة غرامات التأخير (إن اعتُمدت) | بعد LN-08 |
| `php artisan test --filter=AcceleratedLoanSettlement` | نفس الناتج المرجعي | بعد LN-01/LN-02 |

> ملاحظة: بيئة المراجعة PowerShell بلا `rg` — مرّر المسار صراحةً للأوامر.

---

## 7. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي صرف/تحصيل قائم.
- حسابات `bcmath` ودقّة التقريب (`docs/ROUNDING_POLICY.md`) بلا مساس.
- أعمدة مالية `DECIMAL` — ممنوع float/double.
- منطق `AccountingService` التوازني و`FinancialPeriodService::assertOpen` بلا مساس (بل **يُوسَّع استخدامه**).
- مبدأ Maker-Checker (لا يعتمد المُنشئ معاملته).
- `lockForUpdate` (الأقفال التشاؤمية) بلا إضعاف.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا حذف ملفات من القرص؛ لا `git filter-repo`.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 8. Definition of Done — معيار الإنجاز

1. LN-01..LN-20 بحالة `done` (20 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتيجة: اختبارات القروض/السداد المعجّل/الاستيراد بنفس القيم قبل/بعد.
4. تحقّق: كل صرف/تحصيل يمرّ عبر `assertOpen`، وكل شيك مرتبط بقرضه.
5. صفر مسار يشير لدالة غائبة، وصفر حقل نموذج بلا عمود.
6. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — مثل سياسة التقريب LN-20 وسياسة التأخير LN-10).

---

## 9. Version Log

- **2026-10-19:** إنشاء الملف المستقل. **20 ملاحظة (3 P0 · 9 P1 · 8 P2)** في نطاق نواة دورة القروض. لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة (توقّف تعديل الكود قبل المراجعة).

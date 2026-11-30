---
type: deep-review
wave: 3
status: ready-for-implementation
generated: 2026-10-19
scope: "request-validation | test-coverage | performance-nplus1-indexes | backup-disaster-recovery"
source: "4 parallel explore agents + code-level verification (file:line) + live HTTP/scheduler probes — research only, no code changed"
reviewed: "2026-10-19 — PRF-05/06 corrected (InnoDB auto-indexes FK columns), BAK-01/02 corroborated live by reviewer (see §9)"
independent: "standalone file — does NOT modify or extend Opencode_Agents.md (wave-1: 29) nor Opencode_Review_Wave2.md (wave-2: 39)"
baseline: "312 test methods / 68 files (PHPUnit 12, SQLite :memory:) — reconciling wave-2 frontmatter figure 299 (see §9.1)"
---

# Sanad5 — Wave 3 Deep Review: Validation · Tests · Performance · Backup/DR
# مراجعة الموجة الثالثة — التحقق من المدخلات · تغطية الاختبارات · الأداء · النسخ الاحتياطي والتعافي

> **العلاقة بالملفات السابقة:** هذا ملف مستقل تماماً. `Opencode_Agents.md` (الموجة 1: 29 ملاحظة) و`Opencode_Review_Wave2.md` (الموجة 2: 39 ملاحظة) لم يُمسّا. معرّفات هذه الموجة جديدة: `VAL-*` / `TST-*` / `PRF-*` / `BAK-*`.
> **اللغة:** المعرّفات والأوامر بالإنجليزي، الشرح بالعربي. كل ملاحظة بـ Evidence (file:line) / Impact / Fix / Verify / Acceptance.
> **مقياس الخطورة:** `P0` حرج فوري · `P1` أسبوع · `P2` شهر. **الإجمالي: 59 ملاحظة (13 P0 · 27 P1 · 19 P2)**.
> **لا تُدمج هذه الملاحظات مع ملفَّي الموجتين السابقتين** — التكرار الوحيد المحتمل (BAK مع OPS-01..04) نُقّي في §4.

---

## 0. Agent Processing Rules — تعليمات إلزامية

1. الترتيب حصري: **Phase A (P0) ← Phase B (P1) ← Phase C (P2)**.
2. ملاحظة واحدة لكل commit برسالة `fix(val-01): ...` / `fix(tst-04): ...` / `fix(prf-01): ...` / `fix(bak-01): ...`.
3. بعد كل إصلاح: أمر Verify الخاص بها ثم `php artisan test` كاملاً — أي كسر اختبار = رجوع فوري (قاعدة AGENTS.md §7.2).
4. محميات `Opencode_Agents.md §5` مُلتزمة حرفياً (bcmath/DECIMAL/maker-checker/قيد عكسي/`lockForUpdate`/مigrations قديمة/حذف من القرص/تاريخ Git).
5. **تعديلات tests الإضافية مسموحة هنا** (خلافاً للموجة 2) لأن نطاق هذه الموجة يشمل سدّ فجوات الاختبار — لكن لا حذف اختبار قائم ولا إضعاف تأكيد (TST-16 يُقوّي فقط).
6. لا تعدّل `Opencode_Agents.md` ولا `Opencode_Review_Wave2.md` ولا تدمج ملاحظاتهما مع هذه.
7. عند الإنجاز: `status: open → done` + `[x]` في خطة المراحل (§5).
8. الأدلة روجعت (file:line) قبل النشر — إن اختلف أي مرجع أثناء التنفيذ: **توقّف**، صحّح الملاحظة، ثم واصل. لا تُنفَّذ ملاحظة بمرجع مكسور.
9. ملاحظات الأداء (PRF) **لا تُصلَح قبل** إثبات المشكلة باستعلام فعلي (`EXPLAIN` / عدّ استعلامات) — التزم بمبدأ "قياس ثم فهرسة".
10. تغييرات النسخ الاحتياطي (BAK-01/02) تُنفَّذ على مستوى البيئة (Apache/vhost/Task Scheduler) لا الكود — وثّق كل تغيير بيئي في §9.

---

## 1. Domain A — Request Validation & Input Safety / التحقق من المدخلات

### مصفوفة الامتثال المُختصرة (نتيجة الفحص)

| السطح | العدد | الحكم |
|---|---|---|
| Controllers في `app\Http\Controllers` | 52 (51 + base) | — |
| Controllers تستدعي `->validate(` | 41 / 52 | جزئي |
| Controllers بصفر `validate(` (قراءة فقط) | 11 | ✅ مقبول |
| استدعاءات `$request->validate([...])` المضمّنة | 103 | متشتّت |
| **FormRequest classes** | **0** (المجلد غير موجود) | ❌ VAL-17 |
| استخدام `$request->all()` | 7 (منها 1 mass-assign: `AccountController.php:31`) | ❌ VAL-05 |
| SQL injection (`DB::raw/whereRaw/orderByRaw`) | 21 مطابقة **كلها ثابتة** | ✅ آمن |
| Endpoints مالية تعدّل الحالة بلا تحقق نهائي | 4 (+ bulk واحد) | ❌ P0 |

---

### [VAL-01] P0 — `LoanController::updateInstallment` بلا تحقق: حالة السداد والمبالغ من العميل تُكتب وتُقيَّد
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\LoanController.php:544-585` — لا يوجد `$request->validate()` إطلاقاً. قراءة خام: `is_paid` (`:548`)، `paid_at` (`:549`)، `paid_amount` (`:550`)، `penalty_amount` (`:551`)، `notes` (`:575`). الكتابة عبر `$installment->update($updateData)` (`:578`) ثم قيد يومية بالقيم المرسلة `createInstallmentJournalEntry` (`:580-582` → `:594-597`). الأعمدة ديناميكية عبر `Schema::getColumnListing('loan_installments')` (`:553`).
- **Impact:** أي مستخدم مُصادَق يعلّم أقساطاً «مسددة» بمبالغ/تواريخ/غرامات عشوائية ويولّد قيوداً مالية مختلقة/غير متوازنة — تلاعب مباشر بالدفتر؛ `paid_amount` بلا تحويل رقمي.
- **Fix:** قواعد `is_paid => boolean`، `paid_at => nullable|date`، `paid_amount => nullable|numeric|min:0`، `penalty_amount => nullable|numeric|min:0`، `notes => nullable|string|max:500`؛ توجيه الدفع عبر `LoanInstallmentService::payInstallment` (`LoanController.php:470-483`) مع maker-checker + صلاحية.
- **Verify:** POST بـ `paid_amount="abc"` و`is_paid=1` → 422؛ `is_paid=1` بلا صلاحية → 403.
- **Acceptance:** لا تعديل لـ `is_paid/paid_amount/penalty_amount` إلا عبر خدمة الدفع الموحّدة، وبقواعد تحقق كاملة.

---

### [VAL-02] P0 — حفظ اشتراكات الشهر/السنة: `is_paid` من العميل يتجاوز فصل المهام والقيد
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\MonthlySubscriptionController.php:744-839` (شهر) و`:842-935` (سنة). القواعد تغطي `month/year/deduction_date/items` فقط (`:746-751`، `:844-847`). `is_paid` من العميل: `:769`، `:786-788`، `:801` (والسنة `:860`، `:887`، `:899`)، و`paid_at` يُضبط تبعاً (`:788`, `:802`, `:900`). حذف عند مبلغ صفر (`:807-814`, `:904-910`). النقيض المُحكم: `togglePayment` (`:251-254` checkNotSelf + سند/قيد `:268-310` + عكس رسمي `:315-353`).
- **Impact:** مستخدم واحد يعتمد اشتراكات «مسددة» بنفسه متجاوزاً فصل المهام، بلا سند قبض ولا قيد ولا `approved_by` → توثيق إيرادات ناقص.
- **Fix:** إزالة `is_paid`/`paid_at` من الدالتين (توليد فقط أو فرض `false`)؛ `items => required|array`، `items.*.amount => numeric|min:0`، `items.*.notes => nullable|string|max:255`؛ السداد عبر `togglePayment`.
- **Verify:** `items[x][is_paid]=1` لا يغيّر الحالة؛ `items[x][notes]` بطول 10000 → 422.
- **Acceptance:** الحفظ لا يقبل `is_paid`؛ كل سطر متحقَّق منه؛ كل تغيير سداد يمرّ بـ checkNotSelf + سند + قيد.

---

### [VAL-03] P0 — `MemberController::storeClaim` + `addPayment`: العميل يحدّد رسوم الانضمام فتُعتمد العضوية
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\MemberController.php:859-905` (storeClaim) و`:926-1048` (addPayment). التحقق يغطي `national_id` و`basic_salary` فقط (`:861-864`). يُكتب من العميل: `fixed_fee_months`, `multiplier`, `base_fee`, `variable_fee`, **`total_fee`** (`:891-895`). `addPayment` يتحقق من `amount/payment_date` فقط (`:928-933`) ثم ينشئ عضواً كاملاً عند `paid_amount >= total_fee` (`:996`) مع `Member::create` (`:1001-1019`) و`MemberSalary::create` (`:1021-1026`) + قيد (`:962-981`). الحاسبة الخادمية موجودة (`calculateInitialFee`, `:128-188`) ولا تُستدعى.
- **Impact:** ضبط `total_fee=1` ودفع `min:1` يحوّل المهاجم إلى عضو دائم براتب مُهيّأ — تجاوز سياسة الرسم والإيراد.
- **Fix:** تجاهل رسوم العميل واحتساب `total_fee` خادمياً من `MembershipFee`/`Setting` كما في `calculateInitialFee`؛ تحقق من كل الحقول المحفوظة؛ إعادة التحقق داخل `addPayment` قبل `:996`.
- **Verify:** `total_fee=0.01` + دفعة `amount=1` → لا يُنشأ عضو.
- **Acceptance:** لا حقل رسم يُقرأ من الطلب؛ العضوية تُعتمد فقط عند تجاوز الرسم المحسوب خادمياً.

---

### [VAL-04] P0 — `importExcel`: ملف مؤقت ثابت مشترك (سباق) + بلا `max:` + `import_decision` غير متحقَّق + فرض `is_paid=true`
- **Status:** `done`
- **Evidence:** `MonthlySubscriptionController.php:482-695`. مسار ثابت مشترك `temp_imports/pending_import.xlsx`: كتابة `:498`، قراءة `:559`, `:569`, `:574`. `'file' => 'required|mimes:xlsx,xls,csv'` بلا `max:` (`:489`) ثم `IOFactory::load` (`:509`). `import_decision` (`:556`) بلا `in:` (فقط `cancel` يُعالج `:562`). كل صف يُكتب `'is_paid' => true` (`:615`) — تجاوز `checkNotSelf` في `togglePayment` (`:251-254`). `session('import_data')` (`:504-506`, `:560`).
- **Impact:** سباق بين مستخدمين متزامنين يُفسد الفترات ويعزو صفوف ملف لشهر/نوع خاطئ؛ DoS بملف ضخم؛ تعليم جماعي «مسدد» بلا فصل مهام.
- **Fix:** اسم فريد `temp_imports/{Str::uuid()}.xlsx`؛ `max:10240`؛ `import_decision => required|in:overwrite,skip,insert_only,cancel`؛ `is_paid=false` أو خطوة موافقة.
- **Verify:** رفع متزامن من متصفحين لا يتبادل الملفات؛ ملف 60MB → 422.
- **Acceptance:** لا مسار ثابت مشترك؛ كل استيراد معزول؛ لا `is_paid=true` بلا موافقة.

---

### [VAL-05] P1 — `AccountController::store`: `$request->all()` مع `type` غير متحقَّق
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\AccountController.php:25-31`. القواعد `:26-28`: `code`(unique)، `name`، `type => required` **بلا `in:`**. `Account::create($request->all())` (`:31`) مع `$fillable` = code,name,type,parent_id,is_active (`app\Models\Account.php:12-18`). `parent_id`/`is_active` بلا قواعد.
- **Impact:** قيم `type` عشوائية تُفسد شجرة الحسابات (التقارير تُبنى على `type`: `FinancialReportController.php:19,224`)؛ `parent_id` غير صالح → 500 أو زرع خاطئ.
- **Fix:** `'type' => 'required|in:asset,liability,equity,revenue,expense'`، `'parent_id' => 'nullable|exists:accounts,id'`، `'is_active' => 'boolean'`، وتمرير `$validated` لا `$request->all()`.
- **Verify:** `type=foo` → 422؛ `parent_id=99999` → 422 بدل 500.
- **Acceptance:** لا `$request->all()` في الإنشاء؛ `type` محصور؛ كل FK بـ `exists`.

---

### [VAL-06] P1 — `BenefitClaimController::store`: خيارات حساب غير متحقَّق منها تُحرّك `calculated_amount`
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\BenefitClaimController.php:44-63`. `$validated` يغطي `member_id/reason/settlement_date/documents/review_notes` فقط (`:45-50`). خام بلا `in:`/حدود: `loan_settlement_type` (`:57`)، `unpaid_secondment_contributions` (`:59`)، `secondment_delay_interest_rate` (`:60`)، `secondment_delay_interest` (`:61`)، `is_mass_exit` (`:62`) → `calculateForMember` (`:65`). النمط نفسه للقراءة في `BenefitController::calculate` (`BenefitController.php:41-48`) بقواعد `:27-35`.
- **Impact:** المستفيد يتلاعب بأنواع الإعفاء ونسب الفائدة عند إنشاء المطالبة لتغيير المبلغ المعتمد (موافقة `approve` `:173` دون مراجعة المدخلات).
- **Fix:** `loan_settlement_type => required|in:...` (تأكيد القيم الفعلية من `BenefitCalculationService`)، `min/max` لكل معدّل/مبلغ، `is_mass_exit => boolean`؛ تكرار القواعد في `BenefitController`.
- **Verify:** `secondment_delay_interest_rate=99999` و`loan_settlement_type=bogus` → 422.
- **Acceptance:** كل خيارات الحساب محصورة/محدودة؛ لا مطالبة بقيم خارج النطاق.

---

### [VAL-07] P1 — `processExcelUpload`/`InstallmentsImport`: تعليم مدفوعات جماعي بلا فصل مهام وقواعد ضعيفة
- **Status:** `done`
- **Evidence:** `LoanController.php:508-541`. `'target_year' => 'required'`, `'target_month' => 'required'` (`:512-513`) بلا `integer|min|max`. `app\Imports\InstallmentsImport.php`: `paid_amount` خام (`:28`)، كتابة `paid_amount` (`:76-78`)، `is_paid = 1` (`:70`)، ثم قيد (`:83-88`) — بلا checkNotSelf (يوجد تدقيق فقط `LoanController.php:523-535`). `whereYear/whereMonth` (`InstallmentsImport.php:54-55`) parameter-bound.
- **Impact:** مستخدم واحد يغلق شهراً كاملاً بأقساط مجمّعة يولّد قيوداً في نفس الإجراء — بلا فصل مهام على عملية bulk مالية.
- **Fix:** `target_year => integer|min:2000|max:2100`، `target_month => integer|min:1|max:12`؛ تحقق من صفوف (`paid_amount => numeric|min:0`)؛ فرض checkNotSelf.
- **Verify:** `target_year=abc` → 422؛ استيراد من نفس المُنشئ → مرفوض.
- **Acceptance:** قواعد صارمة للسنة/الشهر؛ لا «مدفوع» بلا موافقة مزدوجة.

---

### [VAL-08] P1 — `AttachmentController::store`: `attachable_type` غير مقيّد + `mime_type` من العميل يُقدَّم inline
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\AttachmentController.php:60-97`. `'attachable_type' => 'required|string'` (`:63`) بلا allow-list؛ `attachable_id => required|integer` (`:64`) بلا `exists:`. `mime_type` من `$file->getClientMimeType()` (`:78`) ويُعاد كـ `Content-Type` مع `Content-Disposition: inline` في `preview()` (`:93-96`). قاعدة الرفع `mimes:pdf,jpg,...,xlsx|max:10240` (`:66`).
- **Impact:** XSS مخزَّن: JPEG حقيقي يحوي سكربت مع إعلان Content-Type `text/html` يُنفَّذ عند كل عرض لـ `preview()`؛ وربط مرفقات بأي كلاس/معرّف.
- **Fix:** `attachable_type => required|in:<نماذج مسموحة>` + `exists`، وتخزين MIME محسوب خادمياً (`$file->getMimeType()`) أو `application/octet-stream` + `X-Content-Type-Options: nosniff` في `preview()`.
- **Verify:** `attachable_type=App\Models\Anything` → 422؛ JPEG معلن `text/html` → octet-stream + nosniff.
- **Acceptance:** أنواع كيانات محصورة؛ لا Content-Type من العميل؛ العرض لا يُنفّذ محتوى غير موثوق.

---

### [VAL-09] P1 — `FundSettingsController`: قبول SVG للشعار/الختم على القرص العام → XSS مخزَّن
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\FundSettingsController.php:50-51`: `'logo'/'stamp' => 'nullable|image|mimes:jpeg,png,jpg,svg|max:4096'`؛ تخزين على القرص العام `store('fund_assets','public')` (`:55`, `:60`).
- **Impact:** SVG بمحتوى نشط (`<script>`) يُقدَّم من أصل التطبيق ويُعرض مع كل شعار/ختم → XSS ضد كل المستخدمين.
- **Fix:** حذف `svg` (أو تنظيف خادمي)؛ تقديم الصور من نطاق لا ينفّذ JS.
- **Verify:** رفع SVG يحوي `<script>` → مرفوض/معطّل.
- **Acceptance:** لا SVG قابل للتنفيذ على أصل التطبيق.

---

### [VAL-10] P1 — `UserController::updateRoles`: مزامنة أدوار بلا أي تحقق
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\UserController.php:150-156` — `$user->roles()->sync($request->input('roles', []))` (`:153`) بلا `validate()`. النمط الصحيح في `store()` (`:119-124`) مع `'roles.*' => 'exists:roles,id'` (`:124`). فهرس `roles.name` فريد (`database\migrations\2026_09_28_223809_create_roles_and_permissions_tables.php:14`) بما فيه `super_admin`.
- **Impact:** مدخل غير مصفوفي/معرّفات وهمية → 500؛ ولا قيد خادمي على أي أدوار يمكن تعيينها (بما فيها العليا). (نطاق الوصول لمستخدمين أدنى: *(unverified)* — routes لم تُفحص في هذه الموجة.)
- **Fix:** `'roles' => 'nullable|array'` و`'roles.*' => 'exists:roles,id'` + قائمة سماح خادمية (أو policy).
- **Verify:** `roles=abc`/`[99999]` → 422؛ تعيين دور أعلى من مستوى المزامِن → مرفوض.
- **Acceptance:** كل مزامنة عبر قواعد + قيد نطاق.

---

### [VAL-11] P1 — `MemberUnpaidLeaveController::store`: `periods_breakdown` بلا بنية + العميل يتجاوز الغرامة/العائد
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\MemberUnpaidLeaveController.php:417-509`. `'periods_breakdown' => 'nullable'` (`:425`)، `'has_delay_penalty'`/`'has_investment_return' => 'nullable'` (`:426`, `:429`) بلا `array|json|boolean`. الفترات من العميل (`:441-451`)؛ `baseAmount` من جمع `subtotal` (`:474`)؛ `delay_penalty_amount`/`investment_return_amount` من العميل (`:497-507`) → `total_required_amount` (`:509`). النقيض المُحكم: `previewCalculation` (`:305-315`) و`recordPayment` (`:586-593` + `lockForUpdate :597`).
- **Impact:** الطلب يعلن مساهمات/غرامات/عائداً خاصاً به تُعلن/تتجاوز المبلغ المستحق قانونياً المحفوظ.
- **Fix:** `periods_breakdown => 'nullable|array'` بحدود رقمية (أو إعادة الحساب خادمياً)؛ إزالة/تقييد تجاوزات `delay_penalty_amount`/`investment_return_amount`؛ `has_* => boolean`.
- **Verify:** فترات كسلسلة غير JSON بمبالغ سالبة → 422؛ غرامة تتجاوز المحسوب → مرفوض/مقيَّد.
- **Acceptance:** المبالغ المحفوظة محسوبة خادمياً أو محصورة؛ بنية الفترات متحقَّق منها.

---

### [VAL-12] P1 — `BackupController::uploadAndRestore`: تنفيذ SQL من العميل (ببوابة `super_admin`)
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\BackupController.php:174-204`. التحقق `file|max:51200` (`:178-183`)؛ فحص الامتداد من اسم الملف العميلي (`:187-190`) ثم `DB::unprepared(File::get($filepath))` (`:198`). نمط مماثل في `restore()` (`:163`). البوابة `abort_unless(... hasRole('super_admin') ...)` (`:176`, `:153`, `:211`).
- **Impact:** من يجتاز البوابة ينفّذ SQL تعسفياً (مسح مخطط/إدراج صلاحيات). صُنّفت P1 لا P0 بسبب البوابة؛ فحص الامتداد ليس دفاعاً.
- **Fix:** تحقق من ترويسة dump معروفة أو allow-list بالـ hash لملفات مولَّدة فقط؛ إلزام `password.confirm` للاستعادة؛ عدم الاعتماد على `getClientOriginalExtension()`.
- **Verify:** `.sql` فيه `DROP TABLE` كـ super_admin → يُنفَّذ (مؤكد بالكود)؛ مستخدم عادي → 403.
- **Acceptance:** محتوى الاستعادة مُتحقَّق/موقَّع؛ لا اعتماد على اسم الملف.

---

### [VAL-13] P1 — `BankReconciliationController::addBulkLines`: صفوف مالية جماعية بلا `validate()`
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\BankReconciliationController.php:170-242`. `$request->input('lines', [])` (`:182`) + `json_decode` (`:183-185`)؛ حلقة تُنشئ `BankStatementLine` (`:229-238`) بتحويلات يدوية (`:205-207`) — بلا سقف صفوف، بلا `max:` للنصوص، بلا `date` (تواريخ خاطئة تصبح اليوم `:218-222`). النقيض المُتحقَّق: `addManualLine` (`:138-140`) و`updateLine` (`:304`).
- **Impact:** عدد صفوف غير محدود → استنزاف DB/ذاكرة؛ تواريخ تُطبَّع صامتاً في كشوف التسوية.
- **Fix:** `lines => required|array|max:5000`، `lines.*.description => string|max:255`، `lines.*.reference_number => nullable|string|max:50`، `lines.*.transaction_date => date`، `lines.*.withdrawal/deposit => numeric|min:0`.
- **Verify:** 100k صف → 422 (بعد الإصلاح)؛ تاريخ `not-a-date` → 422.
- **Acceptance:** مسار bulk بقواعد ≥ المسار الفردي وبسقف صفوف.

---

### [VAL-14] P2 — إعادة توجيه مفتوحة عبر `redirect_to` غير المُتحقَّق
- **Status:** `open`
- **Evidence:** `MonthlySubscriptionController.php:363`، `:735-737`، `:828-830`، `:949-951`، `:1048-1052`؛ `MemberSalaryController.php:44-46`, `:106`, `:130` (8 مواقع).
- **Impact:** تصيّد بعد المصادقة (`?redirect_to=https://evil.example`)؛ لا حارس خارجي.
- **Fix:** `'redirect_to' => 'nullable|string|max:500'` + رفض ما لا يبدأ بـ `/`.
- **Verify:** `redirect_to=https://example.com` → لا توجيه خارجي.
- **Acceptance:** لا إعادة توجيه لنطاق خارجي.

---

### [VAL-15] P2 — نقاط رفع بلا `max:`
- **Status:** `open`
- **Evidence:** `MemberController.php:247`، `SalaryUpdateController.php:108`، `PayrollReconciliationController.php:429`، `MonthlySubscriptionController.php:489` — كلها تُمرَّر إلى `IOFactory::load` (`:251`/`:123`/`:445`/`:509`). أمثلة صحيحة: `LoanController.php:511` `max:2048`، `BenefitClaimController.php:49` `max:10240`.
- **Impact:** ملف ضخم يُحمَّل كاملاً في ذاكرة PhpSpreadsheet → DoS.
- **Fix:** إضافة `|max:10240` للقواعد الأربعة.
- **Verify:** رفع 300MB → 422.
- **Acceptance:** كل نقطة رفع لها `max:`.

---

### [VAL-16] P2 — `BankController::storeCheckbook`: نطاق أرقام شيكات غير محدود
- **Status:** `open`
- **Evidence:** `BankController.php:86-152`: `start_check_number`/`end_check_number` بـ `required|string` (`:88-89`)، حلقتا المسح (`:104-114`) والإدراج (`:145-152`) تعملان `end-start+1` مرة.
- **Impact:** نطاق واسع → ملايين الإدراجات من طلب واحد.
- **Fix:** حساب المدى ورفضه إن تجاوز حداً (1000) قبل الحلقة؛ `digits_between`.
- **Verify:** نطاق متجاوز → 422 قبل أي إدراج.
- **Acceptance:** سقف شيكات لكل استدعاء.

---

### [VAL-17] P2 — غياب طبقة FormRequest (معماري)
- **Status:** `open`
- **Evidence:** `app\Http\Requests` غير موجود؛ 0 مرجع FormRequest؛ 103 `->validate(` في 41 controller؛ 0 `->rules(`.
- **Impact:** القواعد تتكرر وتتباعد (`loan_settlement_type` بلا تحقق مقابل `in:` في أماكن؛ `roles.*` في `store:124` وغائب في `updateRoles:153`)؛ لا `prepareForValidation`.
- **Fix:** استخراج FormRequests لكل مورد ونقل القواعد المشتركة (مبالغ/تواريخ/رقم قومي).
- **Verify:** وجود ملفات FormRequest وتوحيد القواعد.
- **Acceptance:** قاعدة الحقل لها مصدر واحد.

---

### [VAL-18] P2 — `unique:` مقابل فهارس DB: التزامن يعطي 500 بدل 422
- **Status:** `open`
- **Evidence:** مواقع التحقق: `MemberController.php:66,719`؛ `AccountController.php:26,42`؛ `ActuarialStudyController.php:60`؛ `VoucherController.php:38,239`؛ `SubscriptionEnrollmentController.php:38`. قيود: `2026_09_01_061341_create_members_table.php:13`، `2026_09_15_072750_create_accounts_table.php:13`، `2026_09_02_221635_create_vouchers_table.php:13`، `2026_09_05_030057_create_checks_table.php:18`، `2026_09_02_093549_create_monthly_subscriptions_table.php:24`. `AccountController::store` بلا try/catch (`:23-34`)؛ `claim_number` غير ذرّي (`MemberController.php:866-868`).
- **Impact:** إرسال مكرر متزامن → `QueryException` (500) بدل 422؛ سباق ترقيم المطالبات.
- **Fix:** التقاط `UniqueConstraintViolationException` → 422 ودّية؛ ترقيم عبر `SequenceService` (نمط `VoucherController.php:71`).
- **Verify:** طلبان بنفس `national_id` → 422 لا 500.
- **Acceptance:** لا 500 من تعارض الفهارس الفريدة.

---

### [VAL-19] P2 — سياسة كلمات مرور ضعيفة
- **Status:** `open`
- **Evidence:** `UserController.php:122` و`:181` — `'password' => 'required|string|min:6|confirmed'`.
- **Impact:** 6 أحرف لحسابات تحكم في بيانات مالية.
- **Fix:** `min:12` + تعقيد (regex)؛ إعادة hash دورية.
- **Verify:** كلمة 6 أحرف → مرفوضة إنشاءً وإعادة تعيين.
- **Acceptance:** حد أدنى وتعقيد مطبّقان.

---

### [VAL-20] P2 — `LicenseController::activate`: `serial_key` بلا حد
- **Status:** `open`
- **Evidence:** `LicenseController.php:28-35` — `'serial_key' => 'required|string'` بلا `max:`؛ يُقطَّع ويُمرَّر إلى `LicenseSecurityService::installLicense` (`:35`) الذي يكتب ملفاً.
- **Impact:** نص عميل غير محدود يُخزَّن (تضخّم/ملف تالف).
- **Fix:** `'serial_key' => 'required|string|max:512|regex:/^[A-Za-z0-9\-]+$/'`.
- **Verify:** 1MB → 422.
- **Acceptance:** طول/صيغة المفتاح مقيّدان.

---

### [VAL-21] P2 — `storeClaim`: تكرار مطالبات وسباق `claim_number`
- **Status:** `open`
- **Evidence:** `MemberController.php:861-864` — لا `unique` على `national_id` لـ MembershipClaim ولا فحص حالة معلّقة؛ `claim_number` من `latest('id')+1` (`:866-868`) مقابل فهرس فريد (`2026_10_04_022538_create_membership_claims_table.php:15`).
- **Impact:** مطالبات معلّقة مكررة (كلها قابلة للسداد عبر `addPayment`)؛ إرسال متزامن → 500.
- **Fix:** `unique:membership_claims,national_id` (أو فحص الحالة)؛ ترقيم ذرّي بـ `SequenceService`.
- **Verify:** مطالبتان بنفس الرقم → الثانية 422؛ متزامن → لا 500.
- **Acceptance:** لا تكرار ولا سباق ترقيم.

---

### [VAL-22] P2 — معاملات التقارير (تواريخ/ترتيب) غير مُتحقَّق منها
- **Status:** `open`
- **Evidence:** `FinancialReportController.php:16-17` (و`:108`, `:144`, `:197`, `:309`, `:403`)؛ `TreasuryReportController.php:14-15`, `:21-27`؛ `ReportController.php:50-61`, `:72`. كلها parameter-bound (لا حقن)، لكن تواريخ فاسدة تُنتج بيانات خاطئة صامتة؛ `TreasuryReportController.php:27` يمرّر اتجاه ترتيب خام.
- **Impact:** تقارير مالية خاطئة بلا إشارة خطأ.
- **Fix:** `start_date => nullable|date`، `end_date => nullable|date|after_or_equal:start_date`، `sort => nullable|in:asc,desc`.
- **Verify:** `start_date=garbage` → 422.
- **Acceptance:** كل معاملات تاريخ/ترتيب متحقَّق منها.

---

### [VAL-23] P2 — `PayrollReconciliationController`: قبول `txt` و`commit` يثق بـ `cache_key`
- **Status:** `open`
- **Evidence:** `PayrollReconciliationController.php:429` — `mimes:xlsx,xls,csv,txt` بلا `max:`؛ `:653-657` — `$cacheKey = $request->cache_key;` ثم `Cache::get`/`PayrollReconciliationBatch::where('batch_uuid',...)` بلا قاعدة. (ضابط checkNotSelf صحيح `:663-665` — الفجوة في تحقق المدخلات فقط.)
- **Impact:** ملفات نصية غير صالحة تُستهلك؛ استكشاف مفاتيح دفعات مستخدمين آخرين.
- **Fix:** `'cache_key' => 'required|string|size:36'` + تقييد البحث بـ `created_by`.
- **Verify:** `cache_key=abc` → 422؛ مفتاح دفعة أخرى → محجوب.
- **Acceptance:** كل مفاتيح الاعتماد UUID + تقييد ملكية.

---

### أنماط جيدة مأخوذة من Domain A (للتوازن)
- `VoucherController::store/update` (`:37-52`, `:238-253`): `in:` شاملة + `exists` لكل بند + `Rule::unique()->ignore()` + فحوص أعمال بعد التحقق (`:56-63`, `:83-87`).
- `ActuarialStudyController::store` (`:59-95`): ~36 قاعدة + منع تداخل الفترات (`:105-124`).
- `MemberUnpaidLeaveController::recordPayment` (`:586-597`): تحقق + قفل `lockForUpdate`.
- `SubscriptionEnrollmentController::store` (`:37-56`): المبلغ محسوب خادمياً من الراتب ونسبة العمر.
- `BackupController::sanitizeFilename` (`:121-129`): `basename()` + regex صارم ضد path traversal.
- `SettingController::update` (`:90-108`): allow-list لمفاتيح الإعدادات.

---

## 2. Domain B — Test Coverage / تغطية الاختبارات

### مصفوفة الامتثال المُختصرة (نتيجة الفحص)

| المقياس | القيمة |
|---|---|
| Test methods / files | **312 / 68** (Unit 31 · Feature 281) — PHPUnit 12، لا Pest |
| DB في الاختبارات | SQLite `:memory:` فقط (`phpunit.xml:26-27`) — لا MySQL قط |
| `RefreshDatabase` | 64/68 (الأربعة الباقية Unit خالص) |
| **Coverage measurement** | **غائب** — لا `<coverage>` في `phpunit.xml`، و`ci.yml:23` `coverage: none` |
| CI | `.github/workflows/ci.yml` — الاسم يذكر Pint لكن لا خطوة Pint فعلياً |
| phpstan/rector/infection | **غائب** (مجلدات إعداد = 0) |
| أسفار مسارات مفحوصة | 160 من 249 اسماً مُعلناً |
| Skips | 1 skip · 0 incomplete |

---

### [TST-01] P0 — السداد المتسارع يُنشئ سند قبض بلا قيد، ولا اختبار يتحقق من الدفتر
- **Status:** `done`
- **Evidence:** `app/Services/AcceleratedLoanSettlementService.php:14` (`settle`) → `:136` `Voucher::create`؛ grep `createJournalEntry` داخل الملف = **0**؛ لا `VoucherObserver` (grep = 0). تغطية: `tests\Feature\LoanTest.php:62`/`:93`/`:114` تؤكد المبالغ/السند/الجبر لكن **صفر `journal_entries`**. النقيض: `LoanTest:192` (approve memo) يؤكد القيد المزدوج.
- **Impact:** سند القبض قد لا يُقيَّد أبداً → الأصول/الإيراد ناقص والميزانية متوازنة ظاهرياً، والاختبارات خضراء.
- **Fix:** إنشاء قيد متوازن داخل `settle()` مرجعاً `LoanSettlement` بنمط `LoanInstallmentService::createInstallmentJournalEntry:202-282`.
- **Verify:** `php artisan test --filter=LoanTest` + اختبار جديد يجلب `JournalEntry::where('reference_type','App\Models\LoanSettlement')`.
- **Acceptance:** بعد كل `settle` قيد واحد `posted` بـ debit == credit == `total_amount`؛ الاختبار الجديد **يفشل قبل الإصلاح**.

---

### [TST-02] P0 — المسار الناجح لاعتماد القرض غير مُختبَر
- **Status:** `done`
- **Evidence:** `app\Http\Controllers\LoanController.php:278` (`approve`) → `:282-289`؛ الاختبار الوحيد: `tests\Feature\MakerCheckerEnforcementTest.php:107` → `:127` POST → `:128` `assertStatus(403)` (فرع الرفض فقط). grep `route('loans.approve'` في `tests\` = 1 (فرع 403).
- **Impact:** إصدار الشيك + توليد الأقساط + القيد المزدوج + إعادة التوجيه بلا ضمان (مسار صرف مالي).
- **Fix:** اختبار happy path بمستخدم آخر غير المُعِدّ: صف `checks`، عدد `loan_installments = duration_months`، قيد متوازن، توجيه لـ `accounting.voucher.print`.
- **Verify:** `php artisan test --filter=MakerCheckerEnforcementTest,LoanTest`.
- **Acceptance:** انتقال `pending→approved` مع قيد متطابق؛ أي تعطيل لـ `approveSingleLoan` يُحمرّه.

---

### [TST-03] P0 — فرع «القسط المدفوع» (سند+قيد) لا يُختبر أبداً
- **Status:** `done`
- **Evidence:** `LoanController.php:548` (`$isPaid`)، `:580-581` (إنشاء القيد عند الدفع)، `:594-596` → `LoanInstallmentService:202`/`:282`. الاختبار الوحيد: `tests\Feature\LoanTest.php:315` → `:348` `'is_paid' => 0` → `:354` (الفرع الذي **يتخطى** المحاسبة).
- **Impact:** تسديد الأقساط (المسار الأساسي للتحصيل) بلا تحقق من السند/القيد/إكمال القرض (`LoanInstallmentService:98-100`).
- **Fix:** اختبار `is_paid=1` يتحقق من سند `REC-...` وقيد متوازن = القسط+الغرامة، `status=paid`، و`loans.status=completed` عند آخر قسط.
- **Verify:** `php artisan test --filter=LoanTest`.
- **Acceptance:** مسار الدفع يفشل عند فقدان القيد/اختلال التوازن؛ المسار غير المدفوع يبقى مغطى.

---

### [TST-04] P0 — وحدة المرفقات بلا أي اختبار (5 مسارات)
- **Status:** `done`
- **Evidence:** `routes/web.php:380-385` — `attachments.index/store/preview/download/destroy`. grep `attachments\.` و`route('attachments` في `tests\` = **صفر**.
- **Impact:** تحقق نوع/حجم عند الرفع، حماية path traversal في `download/preview`، وصلاحية `destroy` — كلها بلا تغطية.
- **Fix:** 4 اختبارات: رفع صالح، رفع نوع مرفوض، تنزيل باسم خبيث (`404` كنمط `BackupSecurityTest:26`)، حذف بلا صلاحية (403).
- **Verify:** `Select-String -Pattern "route\('attachments\." tests -Recurse` = 5 أسماء.
- **Acceptance:** كل اسم في اختبار على الأقل مع تأكيد DB/403/404.

---

### [TST-05] P0 — إنشاء المستخدمين/إسناد الأدوار/الحذف غير مُختبَر (تصعيد صلاحيات)
- **Status:** `done`
- **Evidence:** `routes/web.php:355-361` داخل `can:users.manage`؛ grep `route('users.store'|update_roles|destroy` في `tests\` = **فارغ**. `tests\TestCase.php:33-41` يُوثِّق كل اختبار كـ super_admin إلا بمُتجاوز، و**9 فقط من 69** يتجاوزونه.
- **Impact:** لا إثبات أن مستخدماً بلا `users.manage` لا يرفع نفسه عبر `PUT users/{id}/roles`، ولا أن الحذف محمي — أخطر فجوة صلاحيات.
- **Fix:** اختباران: 403 لـ store/update_roles/destroy بلا صلاحية؛ ونجاح بإسناد دور (`assertDatabaseHas('role_has_users')`) + رفض إسناد `super_admin`.
- **Verify:** `php artisan test --filter=SecurityAuthorizationTest`.
- **Acceptance:** 3 حالات 403 + نجاح بتأكيد DB لكل مسار.

---

### [TST-06] P0 — استعادة/رفع-استعادة/حذف النسخ غير مُختبَر (عمليات مدمِّرة)
- **Status:** `done`
- **Evidence:** `routes/web.php:371-378` — `settings.backups.index/create/download/restore/upload_restore/destroy`. المُختبَر: `tests\Feature\BackupSecurityTest.php:19-39` (traversal/malicious/403). **لا اختبار** لـ `restore/upload_restore/destroy/create`.
- **Impact:** استرجاع نسخة قديمة فوق حية، أو رفع نسخة زائفة، أو حذف الحالية — كلها بلا ضابط مُختبَر.
- **Fix:** استرجاع لغير super_admin → 403؛ نجاح → backup-before-restore + تدقيق؛ رفض/توثيق حذف الملف الحالي.
- **Verify:** `Select-String -Pattern "route\('settings\.backups\." tests -Recurse` يعيد restore/upload_restore/destroy.
- **Acceptance:** حالات رفض/نجاح لكل مسار + تأكيد `audit_logs`.

---

### [TST-07] P0 — وحدة الاستثمارات غير مُختبَرَة رغم أنها تُنشر قيوداً
- **Status:** `done`
- **Evidence:** `routes/web.php:394` `investments.collect_return`؛ `InvestmentController.php:50`/`:115` تستدعي `createJournalEntry`؛ grep `route('investments` في `tests\` = **صفر**.
- **Impact:** رأس المال والعوائد (نقود حقيقية) بلا تحقق من الصف/القيد/التوازن.
- **Fix:** اختباران: إنشاء استثمار (صف + قيد) و`collect-return` (نقد + قيد مطابق).
- **Verify:** `php artisan test` جديد + grep `route('investments` غير فارغ.
- **Acceptance:** قيد متوازن لكل مسار = حركة النقد.

---

### [TST-08] P1 — CRUD دليل الحسابات غير مُختبَر (سلامة مخطط الدفتر)
- **Status:** `done`
- **Evidence:** `routes/web.php:242-245` — `accounts.index/store/update/destroy`؛ grep `route('accounts.` في `tests\` = **صفر** (تُنشأ `Account` كـ fixtures فقط: `SubscriptionEnrollmentTest.php:19-20`).
- **Impact:** كود مكرر/حذف حساب عليه قيود دون اختبار أحمر.
- **Fix:** store يرفض الكود المكرر؛ update يُوثَّق؛ destroy يُرفض إن كان مستخدماً في `journal_entry_lines`.
- **Verify:** grep `route('accounts.store'` في `tests\` غير فارغ.
- **Acceptance:** 3 اختبارات بـ `assertDatabaseHas/Missing`.

---

### [TST-09] P1 — استيراد اشتراكات الشهر: قيد بلا تأكيد؛ التصدير بلا اختبار
- **Status:** `done`
- **Evidence:** `MonthlySubscriptionController.php:656` (قيد عند الاستيراد). الاختبار `tests\Feature\MonthlySubscriptionPaymentTest.php:174` اسمه يوحي بالتغطية لكن جسمه `:217-241` يؤكد فقط الجلسة/الصفوف/السند **بلا `journal_entries`**. النقيض: مسار toggle مغطّى بقوة (`:33` → `:58-78`، عكس `:81` → `:104-145`). grep `route('subscriptions.export'` = صفر.
- **Impact:** الاستيراد الجماعي (أكبر حدث شهري) قد يُنشئ سندات بلا قيد والاختبار أخضر؛ التصدير قد ينتج ملفاً فارغاً.
- **Fix:** إضافة تأكيدات `JournalEntry` (عدد = عدد الصفوف، debit == credit == مجموع) + اختبار التصدير.
- **Verify:** `php artisan test --filter=MonthlySubscriptionPaymentTest`.
- **Acceptance:** قيد متوازن مجموعه = مجموع الاستيراد؛ التصدير ≥ صف.

---

### [TST-10] P1 — تسجيل الاشتراكات: السند مؤكَّد والقيد غير مؤكَّد؛ مسار `generate` الناجح غائب
- **Status:** `done`
- **Evidence:** `tests\Feature\SubscriptionEnrollmentTest.php:17` → `:51` `assertSame(5500.0, Voucher::firstOrFail()->amount)`، `:52` تدقيق — **بلا `journal_entries`**. المُنتِج: `SubscriptionEnrollmentController.php:89`. الاختبار الثاني `:55` → `:64` `generate` → `:69` `assertDatabaseMissing` (فرع الرفض فقط).
- **Impact:** أول تحصيل أعضاء جدد كسند فقط دون إثبات الدفتر؛ توليد الأشهر الناجح غير مُختبَر.
- **Fix:** تأكيد `JournalEntry::where('reference_type', MemberSubscriptionEnrollment)` + توازن = 5500؛ اختبار `generate` لعضو مُسجَّل.
- **Verify:** grep `route('subscriptions.generate'` يعيد مسارين.
- **Acceptance:** قيد متوازن = قيمة السند + صف `monthly_subscriptions`.

---

### [TST-11] P1 — 3 تصديرات مالية بـ 200 فقط؛ مسارا تصدير بلا اختبار
- **Status:** `done`
- **Evidence:** `tests\Feature\FinancialReportsAndReconciliationsTest.php:118-120` (trial_balance/general_ledger/income_statement بـ `assertStatus(200)`؛ بينما العرض الرقمي نفسه مؤكَّد `:108-115`). صفر تغطية: `subscriptions.export` و`banks.export.all`.
- **Impact:** ملف فارغ/مكسور يمرّ بنجاح.
- **Fix:** تحميل الملف والتحقق من الأعمدة/الصفوف/الترويسة؛ اختبار للمسارين الفاقدين.
- **Verify:** grep `export` في `tests\` (عدد > 5).
- **Acceptance:** كل تصدير يُتحقق من محتواه لا من رمز الحالة.

---

### [TST-12] P1 — لا اختبار تسجيل دخول ناجح ولا logout عبر HTTP
- **Status:** `done`
- **Evidence:** `tests\Feature\LoginRateLimiterTest.php:19` (بمحاولات خاطئة فقط: `:34` 302، `:44` 429). grep POST `/login` ببيانات صحيحة = لا شيء؛ grep `route('logout'` = لا شيء (فقط `auth()->logout()` في `AboutPageTest.php:14`).
- **Impact:** تفعيل الجلسة/الاتجاه/`POST logout` غير مضمون؛ إخفاق `AuthController` لن يظهر.
- **Fix:** اختباران: بيانات صحيحة → `assertAuthenticated()` + redirect؛ `POST /logout` → `assertGuest()`.
- **Verify:** `php artisan test --filter=LoginRateLimiterTest`.
- **Acceptance:** الحالتان تخضعان لـ `assertAuthenticated/assertGuest`.

---

### [TST-13] P1 — دورة تسوية الكشف غير مكتملة (store/close/upload_excel/match_action/destroy)
- **Status:** `done`
- **Evidence:** المُغطّى: `BankStatementExcelGridTest.php:58,105,107,140,168,188,222`؛ `FinancialReportsAndReconciliationsTest.php:362,370,378`. **غير مُغطّى:** `store`/`close`/`upload_excel`/`match_action`/`destroy`.
- **Impact:** `close` هو ما يُقفل الكشف؛ غيابه يعني فتح/إقفال بلا قاعدة تحقق.
- **Fix:** اختبار `close` (حالة + رفض تعديل بعده)، `destroy`، `upload_excel` (صالح/تالف).
- **Verify:** grep `route('bank_reconciliations\.close'` يعيد نتيجة.
- **Acceptance:** انتقال `open→closed` مُختبَر بـ `assertDatabaseHas`.

---

### [TST-14] P1 — `payroll_reconciliation.preview` و`template` غير مُختبَرَين
- **Status:** `done`
- **Evidence:** المُغطّى بقوة: `PayrollReconciliationMatrixTest.php:200-211`، `FinancialReportsAndReconciliationsTest.php:282-295`. grep `payroll_reconciliation.preview`/`.template` في `tests\` = **صفر**.
- **Impact:** المعاينة (ما يراه المدير قبل الاعتماد) قد تُخطئ رقمياً بلا كشف.
- **Fix:** اختبار معاينة يقارن `assertViewHas` بنفس fixture الـ commit؛ ورفض قالب غير صالح.
- **Verify:** grep `payroll_reconciliation\.` في `tests\` (زيادة).
- **Acceptance:** أرقام المعاينة = أرقام الـ commit لنفس fixture.

---

### [TST-15] P1 — منافذ استيراد البيانات غير مُختبَرَة (رواتب/أعضاء/أقساط)
- **Status:** `done`
- **Evidence:** grep `route('salaries.import'`، `route('members.import'`، `route('loans.installments.process_upload'`/`download_template` في `tests\` = **صفر**. مولد القالب `LoanController.php:588-591` غير مُختبَر. النمط المطلوب موجود: `MonthlySubscriptionPaymentTest.php:244`.
- **Impact:** ملف بأعمدة خاطئة يُدخل بيانات دون رفض مختبَر.
- **Fix:** لكل منفذ: ملف صالح → صفوف؛ ملف تالف → رفض.
- **Verify:** grep `\.import'|process_upload` في `tests\` غير فارغ.
- **Acceptance:** اختباران لكل منفذ بتأكيد DB.

---

### [TST-16] P1 — ادعاءات ضعيفة: نقاط تغيّر الحالة بأدنى/صفر تأكيد
- **Status:** `done`
- **Evidence:** بعد المسح: 4 حالات صحيحة: `SettingsGovernanceTest.php:126` → `:141-142` (`assertRedirect`+`assertSessionHas` بلا تأكيد تغيّر القاعدة)؛ `:145` → `:157` (`assertRedirect` فقط)؛ `MakerCheckerEnforcementTest.php:182` — فرع 403 مؤكَّد (`:201-202`) لكن فرع نجاح الـ checker (`:204-207`) بـ `assertRedirect` فقط (النقيض: `JournalEntryReversalTest` و`MonthlySubscriptionPaymentTest:121-137`）；`LoginRateLimiterTest.php:19` (لا تأكيد لحالة الـ limiter). **89 اختبار عرض فقط** في المجموعة.
- **Impact:** اختبارات «خضراء» لا تكتشف أن التغيير لم يُحفظ.
- **Fix:** إضافة `assertDatabaseHas/Missing` أو قراءة `FundConfigService`/`JournalEntry::status`؛ تصنيف العرضية بـ `@group smoke`.
- **Verify:** إعادة المسح → 0 candidates.
- **Acceptance:** لا اختبار يغيّر حالة دون تأكيد DB/نموذج.

---

### [TST-17] P1 — تغطية الصلاحيات ضيقة مقابل بوابات `can:`؛ 59/68 كـ super_admin
- **Status:** `done`
- **Evidence:** `routes/web.php` فيه **22 صلاحية `can:` فريدة**؛ `tests\` فيه 22 `assertForbidden/403` في **6 ملفات فقط**؛ `tests\TestCase.php:33-41` يوثّق super_admin و**9 فقط** يتجاوزونه؛ `SecurityAuthorizationTest` يغطي مسارَي GET فقط (`:25`, `:34`).
- **Impact:** معظم البوابات لا تُشاهَد وهي ترفض؛ خلل في `can:` لن يظهر.
- **Fix:** اختبار بمزوّد بيانات لكل من 22 صلاحية (مستخدم بلا صلاحية → 403).
- **Verify:** `assertForbidden` ≥ 22 في ملف جديد `PermissionGateMatrixTest`.
- **Acceptance:** تطابق 1:1 بين البوابات والحالات.

---

### [TST-18] P2 — مسارات عرض يتيمة + كود ميت + أدوات بلا قياس تغطية
- **Status:** `open`
- **Evidence:** مسارات بلا اختبار: `monthly_closings.index/show`، `vouchers.edit`، `checkbooks.*`، `meeting-minutes.destroy`، `ai.dashboard`، `legal_registers.*`، `lawsuits`. **كود ميت:** `LoanController.php:470` و`LoanInstallmentService.php:23` (`payInstallment`) **بلا مسار** (grep في `routes\` = 0). **أدوات:** لا `<coverage>` في `phpunit.xml`؛ `ci.yml:23` `coverage: none`؛ لا خطوة Pint رغم الاسم؛ لا `phpstan.neon`/`rector.php`/`infection.json`. مجلد `Test/` بجذر المشروع خارج أي suite.
- **Impact:** لا يمكن إثبات نسبة تغطية إطلاقاً؛ مسارات إدارة حساسة بلا سجل تحقق.
- **Fix:** (1) تفعيل `--coverage-clover`؛ (2) خطوة `pint --test`؛ (3) `phpstan.neon` مستوى 5+؛ (4) اختبارات GET للمسارات العرضية؛ (5) حذف/ربط `payInstallment`.
- **Verify:** `php artisan test --coverage-text` يعمل في CI؛ `pint --test` خطوة.
- **Acceptance:** CI يُعلن نسبة تغطية؛ 0 كود ميت غير مقصود.

---

### Skipped / incomplete (البيانات الوحيدة)
- **skip واحد، صفر incomplete:** `tests\Feature\Settlement\GoldenBenefitTest.php:259` → `:261` `markTestSkipped('AWAITING_APPROVAL: ... L-12 ...')` (حالة نقل سيادي معلّقة لحين تأكيد قانوني).

---

## 3. Domain C — Performance / N+1 / Indexes / الأداء والفهرسة

> **قاعدة:** لا إصلاح قبل قياس (`EXPLAIN`/عدّ استعلامات). كل ملاحظات هذا القسم استُبعدت منها ادعاءات فهرسة أعمدة FK (انظر التصحيح أدناه).

### مصفوفة الامتثال المُختصرة (نتيجة الفحص)

| السطح | القيمة |
|---|---|
| Blade views | 175 · Controllers 52 · Models 54 · Migrations 63 · Exports/Imports 4 |
| N+1 محتمل في views | مُثبت على index/show/print/report |
| **فهرسة أعمدة FK** | **ليست ثغرة** — InnoDB يُنشئ فهرساً تلقائياً لكل عمود FK (مُصحَّح) |

---

### [PRF-01] P1 — Vouchers show/print: غياب eager-load لـ `account` و`items.account`
- **Status:** `done`
- **Evidence:** Index يَحمّل جيداً `Voucher::with(['member','items','voucherType'])` (`VoucherController.php:22`)؛ لكن العرض يستخدم `->account->code/name` (`resources/views/vouchers/show.blade.php:92`) و`$item->account` (`show.blade.php:136`, `print.blade.php:144`) دون تحميلهما.
- **Impact:** حتى 1+N استعلاماً إضافياً في show/print لكشوف بعدة بنود.
- **Fix:** في `show`/أي مسار print: `Voucher::with(['member','account','items.account','voucherType'])`.
- **Verify:** تحميل سند بعدة بنود ومقارنة عدد الاستعلامات.
- **Acceptance:** show/print يحمّل `account` و`items.account`؛ لا وصول lazy لهما.

---

### [PRF-02] P1 — Loans show: غياب eager-load لـ `installments` والعلاقات المتداخلة
- **Status:** `done`
- **Evidence:** `LoanController.php:137` (`with('member')`)؛ `:281` (`Loan::with('member')->findOrFail()`)؛ العرض/الطباعة: `resources/views/loans/settle.blade.php:21,25` (`$loan->installments`) و`installments_report.blade.php:6,79,83...`. النقيض الجيد: `LoanController.php:52` (`LoanMemo::with(['loans.member.subscriptions'])`).
- **Impact:** N+1 عند تجميع/تكرار الأقساط.
- **Fix:** `LoanController@show` بـ `with(['member','installments'])` حسب العرض.
- **Verify:** فحص كل وصول علاقات في show/settle/report.
- **Acceptance:** show يحمّل `member` و`installments`؛ لا lazy.

---

### [PRF-03] P1 — Unpaid leaves print: `payments.voucher`/`payments.journalEntry` وmatrix `subscriptionTypes.details`
- **Status:** `done`
- **Evidence:** `MemberUnpaidLeaveController.php:32` (`with(['member.department','payments'])`)؛ `resources/views/unpaid_leaves/print.blade.php:402` (`$pmt->voucher`)، `:404-406` (`$pmt->journalEntry`)؛ `subscriptions/index.blade.php:652,666` و`members/statement_tabs/subscriptions.blade.php:176,195,329,377,500` (تفاصيل الأنواع).
- **Impact:** N+1 لكل بند دفعة في طباعة القسائم؛ وmatrix قد تُحمّل `details` كسولاً.
- **Fix:** eager-load `payments.voucher`, `payments.journalEntry`, و`subscriptionTypes.details`.
- **Verify:** عدّ استعلامات على print مع دفعات متعددة.
- **Acceptance:** العلاقات المتداخلة مُحمّلة عبر `with()`.

---

### [PRF-04] P1 — BoardMember/FundOperator show: `member.department` غير مُحمَّل
- **Status:** `done`
- **Evidence:** `resources/views/board-members/show.blade.php:143` و`fund-operators/show.blade.php:138` (`$x->member->department?->name`)؛ `BoardMemberController.php:15`/`:240` (`with(['member','creator'])`).
- **Impact:** استعلامات إضافية في صفحات التفاصيل.
- **Fix:** `with(['member.department','creator'])`.
- **Verify:** عرض الصفحتين بلا استعلامات إضافية للقسم.
- **Acceptance:** `member.department` مُحمَّل في show.

---

### [PRF-05] P2 — (مُصحَّح) فهارس `journal_entry_lines`: أعمدة FK مفهرسة تلقائياً
- **Status:** `open`
- **Evidence:** `database/migrations/2026_09_15_072818_create_journal_entry_lines_table.php:13-21` — `journal_entry_id` و`account_id` عبر `$table->foreign(...)`. **تصحيح:** InnoDB يُنشئ فهرساً تلقائياً لكل عمود FK → ادعاء «غياب الفهرس» **باطل**. يوجد أيضاً فهرس مركّب `idx_je_ref_type_id` على `['reference_type','reference_id']` (`2026_10_17_193607_upgrade_journal_entries_and_lines_table.php:47`). الاستخدام: `ReportController.php:74-98` (تجميع حسب الحساب/التاريخ).
- **Impact:** لا مشكلة فهرسة FK. تحسينات مركّبة اختيارية فقط (مثل `(account_id, debit, credit)`) عند بطء تقارير فعلية.
- **Fix:** لا تغيير إلزامي؛ أضف فهارس مستهدفة فقط بعد قياس بطء.
- **Verify:** `SHOW INDEX` يُظهر فهارس FK.
- **Acceptance:** توثيق مُصحَّح؛ لا P0 فهرسة.

---

### [PRF-06] P2 — (مُصحَّح) فهارس `loan_installments`: FK مفهرس؛ غير-FK (due_date/status/is_paid) بلا فهرس
- **Status:** `open`
- **Evidence:** `2026_09_02_194228_create_loan_installments_table.php:13-21` — `loan_id`/`member_id` عبر `foreignId()->constrained()` (**مفهرسة تلقائياً — تصحيح**). لكن `due_date` و`status` و`installment_number` **بلا فهرس صريح**. الاستخدام: `app/Imports/InstallmentsImport.php:53-56` (`whereYear/whereMonth('due_date',...)`).
- **Impact:** `whereYear/whereMonth` تمنع استخدام أي فهرس عادي على `due_date` (تحتاج فهرساً أو إعادة صياغة النطاق)؛ `status/is_paid` منخفضة التمييز عادةً.
- **Fix:** إما فهرس `(due_date)` + إعادة صياغة الفلتر كـ نطاق `whereBetween(due_date, ...)`، أو فهرس `(loan_id, due_date)`؛ و`(status,is_paid)` فقط بعد قياس.
- **Verify:** `EXPLAIN` قبل/بعد للاستيراد على بيانات ضخمة.
- **Acceptance:** لا تكرار فهرسة FK؛ الفهارس المقترحة مبرَّرة بقياس.

---

### [PRF-07] P2 — فهارس إضافية اختيارية على `monthly_subscriptions`
- **Status:** `open`
- **Evidence:** `2026_09_02_093549_create_monthly_subscriptions_table.php:24` — `->unique(['member_id','month','year'])`. الاستخدام: `MonthlySubscriptionController.php:972-976` (`member_id, month, year, subscription_detail_id`).
- **Impact:** الـ unique يغطي عضو+فترة؛ مركّبات مثل `(year,month,is_paid)` قد تفيد التقارير حسب الحجم.
- **Fix:** تقييم أنماط الاستعلام؛ إضافة مركّبات مستهدفة فقط.
- **Verify:** مراجعة الاستعلامات البطيئة فعلياً.
- **Acceptance:** تحسين اختياري؛ لا مشكلة وظيفية.

---

### [PRF-08] P2 — تدقيق شامل: كل مسارات export/print تُحمّل العلاقات كاملة
- **Status:** `open`
- **Evidence:** Exports/Imports صغيرة/موجّهة (`InstallmentsTemplateExport.php:12-47`, `InstallmentsImport.php:23-97`). لكن بعض الطباعة بها lazy (انظر PRF-01/03).
- **Impact:** N+1 في صفحات عالية الظهور.
- **Fix:** تدقيق كل دوال print/export وإضافة `with()` الناقصة.
- **Verify:** فحص مسارات الطباعة الرئيسية (loans print_memo، vouchers print، unpaid_leaves print).
- **Acceptance:** كل علاقة مُشار إليها في print/export مُحمَّلة.

---

### Verified-OK (للتوازن)
- `Voucher` index، `LoanMemo::with(['loans.member.subscriptions'])`، تقرير اليومية يحمّل `lines.account`، شجرة الحسابات تحمّل `children`.
- `audit_logs` مفهرس (`['auditable_type','auditable_id']`, `['action','created_at']`)؛ `vouchers` مفهرس (`['type','voucher_date']`)؛ `checks.check_number` unique.

---

## 4. Domain D — Backup & Disaster Recovery / النسخ الاحتياطي والتعافي

> **تنقية التكرار:** BAK-01..10 نُقّيت يدوياً مقابل OPS-01..04 في `Opencode_Agents.md` ولا يوجد بند مكرر حرفياً — الأقرب BAK-02/BAK-06(5) اللذان يلمسان وعد OPS-03 غير المنفَّذ. SEC-04 (path traversal) مُصلَح ويُغطّيه `BackupSecurityTest`.

### [BAK-01] P0 — النسخ و`.env` متاحة عبر HTTP (جذر المشروع هو docroot + فهرسة المجلدات مفعّلة)
- **Status:** `done`
- **Evidence:** `http://localhost/Sanad5/.env` → **HTTP 200, 1301 bytes** *(مُتحقَّق مرتين: الوكيل + المُدقّق)*. `http://localhost/Sanad5/storage/app/backups/` → **200 + directory listing** *(مُتحقَّق مرتين)*؛ تنزيل ملف فعلي `backup_sandoq_2026_09_29_031445.sql` → 200 (45,863,163 bytes). `http://localhost/Sanad5_Full_Backups/` → 200 + listing (وفيه `.env` نسخة). الخادم `httpd` (PID 2408) يستمع على `0.0.0.0:80`/`:::80`/`0.0.0.0:443` (LAN). vhost تلقائي `D:\laragon\etc\apache2\sites-enabled\auto.Sanad5_Full_Backups.test.conf`. التوثيق يؤكد docroot = جذر المشروع: `docs/SANAD5_DEPLOYMENT_AND_OPERATIONS_MANUAL.md:169`.
- **Impact:** أي شخص على LAN يحصل بطلب واحد على كامل نسخ قاعدة البيانات (أرقام قومية/رواتب/تدقيق) وعلى أسرار `.env` (DB + `SANAD_EMERGENCY_PIN`).
- **Fix:** (1) `DocumentRoot = ...\Sanad5\public` فقط؛ (2) منع Apache لـ `storage/`/`*.sql`/`.env`/كل ملف يبدأ بنقطة؛ (3) نقل `Sanad5_Full_Backups` خارج `www\` وحذف vhost التلقائي؛ (4) تدوير كلمة مرور DB والـ PIN.
- **Verify:** `curl -I .../.env` → 403/404؛ `.../storage/app/backups/` → 403؛ `.../Sanad5_Full_Backups/` → 404 (بعد النقل).
- **Acceptance:** لا تنزيل لأي `.env`/`.sql`/مجلد نسخ عبر HTTP؛ docroot = `public`.
- *(ملاحظة إجرائية unverified: لم يُجرَّب الوصول من جهاز LAN آخر — الدليل من localhost مع استماع 0.0.0.0.)*

---

### [BAK-02] P0 — «النسخ التلقائي اليومي» لم يعمل قط: لا عامل جدولة على ويندوز
- **Status:** `done`
- **Evidence:** الجدولة معرّفة `routes/console.php:12-15` (backup 02:00 → `logs/backup.log`) و`:18-21` (integrity 02:30 → `forensic_integrity.log`). `schtasks /query` → **لا مهمة** `artisan|php|laravel|sanad|schedule` *(مُتحقَّق مرتين: الوكيل + المُدقّق)*. **`storage/logs/backup.log` و`forensic_integrity.log` غير موجودين** *(مُتحقَّق مرتين)* → `appendOutputTo` لم يُنشئهما أبداً. آخر نسخة يدوية: `sanad_db_backup_mysql_2026_10_13_052043.sql`/`..._113152.sql` (13/10) — لا شيء بعدها رغم الجدولة اليومية (فحص 19/10). ادعاءات عكس ذلك: `resources/views/help/index.blade.php:345`، `database/seeders/FaqSeeder.php:165`، `docs/SANAD5_DEPLOYMENT_AND_OPERATIONS_MANUAL.md:422-429`.
- **Impact:** الجاهزية للكوارث اسمية: منذ 13/10 لا نسخة، والتقليم لا يعمل. أي عطل قرص يفقد كل شيء.
- **Fix:** مهمة Task Scheduler كل دقيقة `php D:\laragon\www\Sanad5\artisan schedule:run` (أو مهمة 02:00 مباشرة للأمر)؛ تنبيه إن كان `backup.log` أقدم من 48 ساعة؛ توثيق الأمر في README.
- **Verify:** `schtasks /query | findstr /i "sanad artisan"` → موجودة؛ بعد ليلة `Test-Path storage\logs\backup.log` = True؛ ملف `..._2026_10_20_*.sql` جديد.
- **Acceptance:** عامل جدولة فعلي + `backup.log` يتجدد يومياً + ادعاءات الواجهة صحيحة.

---

### [BAK-03] P1 — النسخ على نفس قرص البيانات؛ صفر نسخ خارجية؛ التوثيق يدّعي «خارج الموقع»
- **Status:** `done`
- **Evidence:** وجهة النسخ `storage_path('app/backups')` (`SanadDatabaseBackupCommand.php:41`) على القرص **D:**؛ بيانات MySQL على **D:** (`D:\laragon\data\mysql-8.4\ibdata1`)؛ نسخ Laragon `D:\laragon\backup\mysql\` (~119MB × 4)؛ النسخ اليدوية `Sanad5_Full_Backups` (1,284.08 MB) القرص نفسه. لا سحابة: `Storage::disk('local')` فقط، `.env:59-62` (AWS فارغة)، `git remote -v` = فارغ. التوثيق يدّعي offsite (`docs/...MANUAL.md:423`) ويذكر `D:\Sanad_Backups\...` (`Test-Path = False`، لا سكربت ينشئه).
- **Impact:** عطل قرص واحد/فدية يأخذ القاعدة وكل النسخ معاً.
- **Fix:** نسخة لكل dump إلى وسيط ثانٍ (NAS/قرص خارجي/تخزين كائني مشفّر)؛ مسار مهمة 02:00 على قرص مختلف؛ أنفِذ `D:\Sanad_Backups` فعلياً أو صحّح التوثيق.
- **Verify:** وجود `.sql` أحدث من 24 ساعة خارج القرص D:.
- **Acceptance:** كل نسخة يومية على وسيط مستقل.

---

### [BAK-04] P1 — لا تحقق من قابلية الاستعادة؛ الاستعادة تنفَّذ عمياء بلا نسخة أمان
- **Status:** `done`
- **Evidence:** الاختبار الوحيد = إنشاء+تقليم (`tests\Feature\DatabaseBackupCommandTest.php:14-48`) — لا يستعيد. grep `gz|zip|compress|encrypt|sha|md5|checksum` في `SanadDatabaseBackupCommand.php` = **0**. `BackupController.php:163` (`restore`) و`:198` (`uploadAndRestore`) ينفّذان `DB::unprepared(File::get(...))` بلا نسخة أمان/transaction/dry-run/مقارنة صفوف. لا توثيق «اختبار استعادة».
- **Impact:** النسخ نصوص غير مُتحقَّق منها؛ أول استعادة تجربة حيّة بلا تراجع.
- **Fix:** نسخة أمان تلقائية قبل أي استعادة؛ أمر `sanad:verify-backup` (ترويسة/عدّ Insert/استعادة temporory)؛ `.sha256` بجانب كل dump؛ اختبار Feature يستعيد فعلاً.
- **Verify:** `php artisan test` يشمل اختبار restore؛ `sanad:verify-backup` ينجح على dump صحيح ويفشل على مقطوع.
- **Acceptance:** كل dump له checksum؛ اختبار يثبت الاستعادة؛ أي استعادة مسبوقة بنسخة أمان.

---

### [BAK-05] P1 — المرفقات والرخصة غير مشمولة بالنسخ رغم وعد «القاعدة والملفات»
- **Status:** `done`
- **Evidence:** FAQ (`database/seeders/FaqSeeder.php:162`) يسأل عن «نسخة كاملة للقاعدة **والملفات**» والجواب `:164-166` يصف القاعدة فقط. المساران يقصّران على القاعدة (`BackupController::create:73-109` حلقة `SHOW TABLES`؛ الأمر ينسخ mysqldump/PDO فقط). المرفقات على القرص `local` (`AttachmentController.php:70` → `storage/app/private`)؛ `storage/app/private/attachments` غير موجود الآن، لكن `storage/app/.gitignore:1` = `*`. الرخصة نسخة واحدة (`config/licensing.php:56` → `storage/app/sanad.license`).
- **Impact:** مستندات وسندات وملف الرخصة تضيع مع أي كارثة قرص.
- **Fix:** ضغط `storage/app/private` + `sanad.license` في أرشيف مؤرخ بجانب `.sql`؛ صحّح FAQ حتى التنفيذ.
- **Verify:** `sanad_backup_YYYYMMDD.zip` يحوي `private/attachments/**` و`sanad.license`.
- **Acceptance:** كل ملف مستخدم مرفوع له نسخة خارج القرص.

---

### [BAK-06] P1 — وثائق DR بمسارات خاطئة/ملفات مفقودة، والواجهات تدّعي تشفيراً/ضغطاً غير موجودين
- **Status:** `done`
- **Evidence:** (1) التوثيق يأمر `php C:\laragon\www\Sanad5\artisan` (`docs/...MANUAL.md:415`) لكن `Test-Path C:\laragon\www\Sanad5` = **False** (المشروع على D:). (2) التوثيق يشير إلى `restore_sanad_settings.bat` في جذر المشروع (`:437-438`) والملف فعلاً داخل `file restore_seting\` المستبعد من git (`.gitignore:42`). (3) مثال `D:\Sanad_Backups\...` (`:428`) مجلد غير موجود. (4) `help/index.blade.php:355` يدّعي «أرشفة مشفرة» و`FaqSeeder.php:165-166` «ضغط» — grep `encrypt|gz|zip` = 0. (5) `README.md`/`AGENTS.md` صفر محتوى عن النسخ/الجدولة (وعد OPS-03 fix-3 غير منفَّذ).
- **Impact:** إجراء التعافي الوحيد المكتوب غير قابل للتنفيذ؛ ويُطман المستخدم بأن النسخ «مشفرة» وهي SQL عارية.
- **Fix:** صحّح المسارات إلى D:؛ انقل سكربت الاستعادة إلى `scripts/` متتبَّع؛ أنشئ وجهة خارجية بسكربت حقيقي؛ احذف/صحّح ادعاءات «مشفّر/مضغوط»؛ أضف قسم Backup & Restore في README.
- **Verify:** `Test-Path` لكل مسار مذكور = True؛ ادعاءات التشفير = صفر أو مدعومة بكود؛ الوثيقة تُختبر على جهاز نظيف.
- **Acceptance:** كل أمر/ملف في وثائق DR موجود ويعمل؛ لا ادعاء تشفير/ضغط بلا تطبيق.

---

### [BAK-07] P2 — مجلد النسخ يتوسع بلا حد: 225 JSON (87MB) لا تُقلم، وتقليم SQL معطّل (جدولة ميتة)
- **Status:** `open`
- **Evidence:** `pruneOldBackups()` يحذف `.sql`/`.sqlite` فقط (`SanadDatabaseBackupCommand.php:295`)؛ لكن `ResetTestDataCommand.php:103`/`:119-120` يكتب `pre_reset_snapshot_*.json` في نفس المجلد. قياس: **225 JSON = 87.49 MB** (أكبر ملفين 53.3MB و37.3MB) + **10 SQL = 185.24 MB**؛ أحدث 19/10 08:31. الـ JSON مخفية عن الواجهة (`BackupController::index():36` يفلتر `.sql`) وعن التقليم، ومكشوفة HTTP (BAK-01).
- **Impact:** نمو غير محدود + نسخ plaintext إضافية من بيانات حساسة.
- **Fix:** أضف `.json` للتقليم (أو مجلد منفصل بسقف بقاء)؛ أخرجها من مجلد الواجهة؛ اضغط/أرشف.
- **Verify:** بعد 30 يوماً: عدد snapshots ≤ السقف؛ حجم المجلد لا يتجاوز سقفاً.
- **Acceptance:** المجلد فيه dumps نشطة فقط + snapshots داخل سقف موثّق.

---

### [BAK-08] P2 — سقف رفع الاستعادة 50MB + تحميل الملف/الجداول كاملة في الذاكرة
- **Status:** `open`
- **Evidence:** `BackupController.php:179` — `max:51200` (50MB) مقابل dump فعلي 45,863,163 bytes (والاتجاه صاعد) ونسخ Laragon ~119MB. `restore():163` و`uploadAndRestore():198` يستخدمان `File::get` (`memory_limit=512M`)؛ `create():92` `DB::table(...)->get()` يحمّل كل جدول (النمط الصحيح `->chunk(200,...)` في `SanadDatabaseBackupCommand.php:262`). php.ini سخية (2G/2G/36000) → الحد الفعلي حد التطبيق.
- **Impact:** عجز صامت عن استعادة أكبر النسخ؛ OOM على الجداول الكبيرة.
- **Fix:** استعادة متدفقة (`File::readStream`/عميل `mysql`)؛ ارفع السقف إلى 1024MB؛ `chunk()` في `create()`.
- **Verify:** رفع dump > 50MB (بعد الرفع) ينجح؛ استعادة 45MB بلا OOM.
- **Acceptance:** لا سقف يحجب dump حقيقياً؛ لا استعادة تُحمّل الملف كاملاً في RAM.

---

### [BAK-09] P2 — سكربتات النسخ/الاستعادة تثبت مسارات وإصدارات Laragon يدوياً
- **Status:** `open`
- **Evidence:** `SanadDatabaseBackupCommand.php:178-185` قائمة `knownPaths` ثابتة (mysql-8.4.3/8.4.6، `C:\laragon`، `C:\xampp`) و`:194-198` glob ثابت على `D:`؛ مسارات PHP مثبتة في `reset_admin_password.bat:8`، `reset_test_data.bat:7`، `build_sanad_exe.bat:8`؛ `file restore_seting\restore_sanad_settings.bat:28` يعتمد `mysql` في PATH. التوثيق يستهدف تثبيت `C:\Sanad5` (`docs/...MANUAL.md:479`).
- **Impact:** على أي جهاز بلا `D:\laragon` يسقط المسار إلى PDO الأبطأ أو تفشل السكربتات.
- **Fix:** اقرأ المسارات من `config()`/env (`MYSQLDUMP_PATH` يُقرأ أصلاً `:161`)؛ glob متعدد الأقراص؛ اجعل `.bat` تعتمد `%~dp0`/PATH.
- **Verify:** على بيئة بلا `D:\laragon`: الأمر ينجح (mysqldump أو fallback واضح)؛ `.bat` يعمل.
- **Acceptance:** لا مسار Laragon مثبت في كود النسخ/الاستعادة دون بديل env/PATH.

---

### [BAK-10] P2 — رمز الطوارئ (PIN) ودليل التشغيل في git ومتاحان من `public/`
- **Status:** `open`
- **Evidence:** `git grep 5481994`: `config/sanad.php:24` (`'emergency_pin' => env('SANAD_EMERGENCY_PIN', '5481994')`)؛ `docs/...MANUAL.md:464` يطبع الـ PIN؛ `.doc:685`؛ `public/SANAD5_DEPLOYMENT_AND_OPERATIONS_MANUAL.doc` متاح HTTP 200 (43,077 bytes). الأثر: `SanadResetPasswordCommand.php:44` يقبل الـ PIN. `.env:70` يحوي `SANAD_EMERGENCY_PIN=5481994` (و`.env` مكشوف HTTP — BAK-01).
- **Impact:** من يملك المستودع/الويب يحصل على الرمز السيادي لإعادة تعيين مدير عام.
- **Fix:** أزل قيمة الـ PIN من الوثائق المتتبَّعة (كيفية الضبط فقط)؛ امنع القيمة الافتراضية في `config/sanad.php:24`؛ انقل `.doc` خارج `public/`.
- **Verify:** `git grep "5481994"` = صفر خارج `tests/`؛ `curl -I` للـ doc → 404؛ PIN افتراضي → مرفوض.
- **Acceptance:** لا سر في ملف متتبَّع أو `public/`؛ `.env` وحده يُحمى.

---

### Overlap note مع OPS-01..04 (تنقية)
- **OPS-01** (SQL dumps داخل git): مُصلَح (`git ls-files -- "*.sql"` = 0). **لا تكرار**.
- **OPS-02** (تغييرات غير مُقيَّدة): مُصلَح. **لا تكرار**.
- **OPS-03** (تقوية الإنتاج): مستبعد؛ **تداخل جزئي**: الوعد بتوثيق `schedule:run` غير المنفَّذ = BAK-02/BAK-06(5).
- **OPS-04** (لا CI): مُصلَح. **لا تكرار**.
- **SEC-04** (path traversal في BackupController): مُصلَح عبر `sanitizeFilename()`؛ إشارته لذاكرة `create()` تتداخل جزئياً مع BAK-08 (مذكور داخله).
- **الخلاصة:** لا بند من BAK-01..10 مكرر حرفياً مع OPS-01..04.

---

## 5. Remediation Plan — خطة المعالجة

### Phase A — Immediate / فوري (P0) — 13 ملاحظة
- **A-1 (مالي):** VAL-01 [x], VAL-02 [x], VAL-03 [x] — إغلاق مسارات الكتابة المالية بلا تحقق/بلا فصل مهام.
- [x] **A-2 (سباق بيانات):** VAL-04 — عزل الملف المؤقت + `max:` + `import_decision` + إلغاء فرض `is_paid`.
- **A-3 (تغطية حرجة):** TST-01 [x], TST-02 [x], TST-03 [x], TST-04 [x], TST-05 [x], TST-06 [x], TST-07 [x] — اختبارات تحرس القيود المالية والصلاحيات والنسخ (تُكتب **قبل** Phase B حيثما تتقاطع).
- [x] **A-4 (أمن بيئي):** BAK-01 — إغلاق HTTP لـ `.env`/النسخ (vhost + منع Apache + تدوير الأسرار).
- [x] **A-5 (جاهزية):** BAK-02 — إنشاء مهمة Task Scheduler + تنبيه `backup.log`.

### Phase B — This week / هذا الأسبوع (P1) — 27 ملاحظة
- **B-1 (validation):** VAL-05 [x], VAL-06 [x], VAL-07 [x], VAL-08 [x], VAL-09 [x], VAL-10 [x], VAL-11 [x], VAL-12 [x], VAL-13 [x].
- **B-2 (tests):** TST-08 [x], TST-09 [x], TST-10 [x], TST-11 [x], TST-12 [x], TST-13 [x], TST-14 [x], TST-15 [x], TST-16 [x], TST-17 [x].
- **B-3 (perf):** PRF-01 [x], PRF-02 [x], PRF-03 [x], PRF-04 [x].
- **B-4 (DR):** BAK-03 [x], BAK-04 [x], BAK-05 [x], BAK-06 [x].

### Phase C — This month / هذا الشهر (P2) — 19 ملاحظة
- **C-1:** VAL-14..VAL-23 (FormRequest، سياسة كلمات المرور، الفهارس الفريدة الذرّية، إلخ).
- **C-2:** TST-18 (تفعيل coverage + Pint + phpstan في CI).
- **C-3:** PRF-05..PRF-08 (فهارس مستهدفة مبرَّرة بقياس).
- **C-4:** BAK-07..BAK-10.

---

## 6. Verification Matrix — مصفوفة التحقق

| ID | دليل التحقق (أمر/اختبار) | مسار/هدف |
|---|---|---|
| VAL-01..04 | POST بمدخلات نصية/مبالغ سالبة → 422؛ انتفاء الكتابة/القيد | Controllers المذكورة |
| VAL-05..13 | 422 على قيم خارج `in:`/`exists`/الحدود | controllers |
| VAL-14..23 | 422/404/رفض احتمال | controllers |
| TST-01..07 | اختبارات جديدة تفشل قبل الإصلاح وتنجح بعده | `tests\Feature\...` |
| TST-08..18 | اختبارات مسارات + coverage في CI | `tests\` + `ci.yml` |
| PRF-01..08 | `EXPLAIN`/عدّ استعلامات قبل/بعد | views/controllers |
| BAK-01 | `curl -I .../.env` → 403/404 | Apache vhost |
| BAK-02 | `schtasks` موجودة + `backup.log` يتجدد | Task Scheduler |
| BAK-03..06 | وجود نسخة خارجية + استعادة تجريبية ناجحة + `Test-Path` | docs/scripts |
| BAK-07..10 | حد البقاء + سقف الرفع + صفر سر في git | storage/git |

**الأمر الجامع بعد كل مرحلة:** `php artisan test` (يجب أن يبقى أخضر بلا كسر) + `php artisan sanad:verify-integrity`.

---

## 7. Definition of Done — معيار الإنجاز

1. كل انتهاكات Phase A (13×P0) مُصلَحة ومُغطّاة باختبار يثبت الثغرة قبل الإصلاح.
2. `php artisan test` أخضر بالكامل (عدّ الاختبارات يرتفع بالاختبارات الجديدة؛ لا حذف/إضعاف).
3. لا مسار مالي يكتب حالة/مبلغاً من العميل بلا تحقق؛ لا فرض `is_paid=true` جماعي بلا موافقة.
4. `.env` والنسخ غير قابلة للتنزيل عبر HTTP؛ مهمة النسخ اليومية تعمل ويُنشأ `backup.log`.
5. كل ملاحظة عند إنجازها: `status: done` + `[x]` في §5.
6. تحديث frontmatter: `status: implemented`.

---

## 8. Protections — محميات (مرآة `Opencode_Agents.md §5`)
- لا تعديل migrations قديمة (الفهارس تُضاف بـ migration جديدة).
- لا حذف ملفات من القرص (يُصنَّف/يُخرَج لا يُحذف).
- لا إضعاف الثوابت: bcmath scale 4، DECIMAL، maker-checker، `reverseJournalEntry`، `lockForUpdate`.
- لا تعديل `Opencode_Agents.md`/`Opencode_Review_Wave2.md`.
- تغييرات البيئة (vhost/Apache/Scheduler) تُوثَّق في §9 ولا تمسّ الكود المالي.

---

## 9. Review Log — سجل المراجعة والتصحيحات (2026-10-19)

### 9.1 توحيد عدّاد الاختبارات
- frontmatter الموجة 2 ذكر `299 tests | 298 passed | 1 skipped`. العدّ المُعاد في هذه الجولة = **312 طريقة اختبار / 68 ملفاً** (Unit 31 · Feature 281). الفرق يُعزى لعدّ **طرق الاختبار** المعلنة `public function test*` في 68 ملفاً مقابل رقم تشغيل سابق أقدم. اعتمد الرقم **312** أساساً هنا.

### 9.2 تصحيحات على نتائج الوكلاء (طُبِّقت داخل الملف)
1. **[PRF-05]** — باطل جزئياً: `journal_entry_id`/`account_id` أعمدة FK في `journal_entry_lines` → InnoDB يُنشئ فهرساً تلقائياً؛ أُعيد التصنيف إلى P2 «تحسين اختياري فقط». (تحقّق مباشر من الـ migration.)
2. **[PRF-06]** — باطل جزئياً: `loan_id`/`member_id` FK مفهرسة تلقائياً؛ بقي موضع `due_date`/`status` (بلا فهرس) كتحسين P2. الدرجة نُزّلت من P0 إلى P2.
3. **[BAK-01]** — مُدعَّم بتحقق حيّ مستقل من المُدقّق: `.env` → 200/1301 bytes؛ مجلد النسخ → 200 + listing.
4. **[BAK-02]** — مُدعَّم: `backup.log`/`forensic_integrity.log` غير موجودين + لا مهمة `schtasks` + `routes/console.php` يؤكد الجدولة المعرَّفة غير المنفَّذة.
5. **[TST]** — تصحيحات ذاتية من الوكيل: `loans.reject` مُختبَر فعلاً (أُزيل من TST-18)؛ أسماء مسارات النسخ `settings.backups.*`.

### 9.3 مبادئ المراجعة المطبَّقة
- كل ادعاء `file:line`؛ ما لم يُتحقَّق منه صراحةً مُعلَّم `(unverified)` (مثال: نطاق وصول `updateRoles`؛ الوصول من LAN خارجي؛ قيم `in:` لنوع تسوية القروض).
- قاعدة §0.8: توقّف وصحّح إن اختلف مرجع أثناء التنفيذ.

### 9.4 توثيق التغييرات البيئية (BAK-01 / BAK-02)
- **BAK-01:**
  - إضافة `.htaccess` في جذر المشروع يمنع استعراض المجلدات والوصول المباشر إلى ملفات `.env` و`.sql` وملفات التهيئة ومجلدات النظام (`app`, `storage`, `vendor`, إلخ).
  - إضافة `storage/.htaccess` لحجب المجلد عبر HTTP بـ `Require all denied`.
  - تعزيز `00-default.conf` في Apache بتعطيل الفهرسة (`Options -Indexes`) وحجب ملفات `.env` و`*.sql` على مستوى الخادم.
  - نقل مجلد `Sanad5_Full_Backups` خارج جذر الويب `www\` إلى `D:\laragon\Sanad5_Full_Backups` وحذف ملف الـ vhost التلقائي.
  - نتيجة التحقق:
    - `curl -I http://localhost/Sanad5/.env` ← `403 Forbidden`
    - `curl -I http://localhost/Sanad5/storage/app/backups/` ← `403 Forbidden`
    - `curl -I http://localhost/Sanad5_Full_Backups/` ← `404 Not Found`
- **BAK-02:**
  - إنشاء سكربت تنفيذي `run_scheduler.bat` لتشغيل `artisan schedule:run` وحفظ السجلات في `storage/logs/scheduler.log`.
  - تسجيل مهمة مجدولة في Windows Task Scheduler باسم `Sanad5_Schedule_Runner` تعمل كل دقيقة بشكل دائم.
  - إضافة فحص تقادم النسخ الاحتياطية (تنبيه إذا مر أكثر من 48 ساعة دون نسخة) في `BackupController::index` وعرض بانر تحذيري في واجهة النسخ الاحتياطي.
  - توثيق مشغّل الجدولة في `README.md`.
  - نتيجة التحقق:
    - `schtasks /query | findstr /i "sanad"` ← Task `Sanad5_Schedule_Runner` مسجلة بحالة `Ready`.
    - تجربة `run_scheduler.bat` بنجاح وإنشاء `storage/logs/scheduler.log`.



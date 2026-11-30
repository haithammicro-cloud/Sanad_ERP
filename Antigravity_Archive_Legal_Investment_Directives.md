---
type: implementation-directives
for: Antigravity
status: completed
generated: 2026-10-19
scope: "auxiliary operational registers — electronic archive (attachments), legal registers (complaints, lawsuits, legal-registers hub), investments — authorization, resource/route wiring, financial-period control, accounting integrity, audit"
standalone: true
related: "Antigravity_Implementation_Directives.md (AUTH cross-reference only) · Antigravity_Settings_Actuarial_Directives.md (SET-02 account-map cross-reference only — do NOT merge backlogs)"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 0
severity: "1 P0 · 9 P1 · 9 P2   (ATT-01..05 · CMP-01..03 · LAW-01..03 · LEG-01 · INV-01..07)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Archive, Legal Registers & Investments Directives for Antigravity
# توجيهات الأرشيف والسجلات القانونية والاستثمارات — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة السجلات التشغيلية المساندة: الأرشيف الإلكتروني (المرفقات)، السجلات القانونية (الشكاوى، الدعاوى، مركز السجلات القانونية)، والاستثمارات. الهدف ربط المسارات بدوالها، وضبط الصلاحيات، وسلامة القيود المحاسبية وفتراتها، والأرشفة بدل الحذف الصلب.
> **مستقل تماماً:** مرجع AUTH و SET-02 إشارات تقاطعية فقط (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي قيد قائم. الهدف المسارات والصلاحيات والتحقق والأرشفة، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `app/Http/Controllers/AttachmentController.php` (119) | `index:12` · `store:60` · `preview:86` · `download:99` · `destroy:109` |
| `app/Http/Controllers/ComplaintController.php` (52) | `index/create/store/destroy` فقط — لا `show/edit/update` |
| `app/Http/Controllers/LawsuitController.php` (51) | `index/create/store/destroy` فقط — لا `show/edit/update` |
| `app/Http/Controllers/LegalRegisterController.php` (11) | `index` فقط (عرض بلا بيانات) |
| `app/Http/Controllers/InvestmentController.php` (141) | `index/create/store/update/edit/collectReturn/destroy` — لا `show` |
| `routes/web.php:380-386` | مجموعة `archive` بلا بوابة |
| `routes/web.php:393-398` | `Route::resource('investments')` + `collect_return` + السجلات القانونية بلا بوابة |
| `app/Models/{Attachment,Complaint,Lawsuit,Investment}.php` | Attachment بلا SoftDeletes · Complaint/Lawsuit `$guarded=['id']` · Investment `Auditable` |
| `resources/views/legal_registers/**` | شكاوى/دعاوى: `index`+`create` فقط (لا show/edit) |
| `resources/views/investments/**` | `index`+`create`+`edit` فقط (لا show) |
| `tests/Feature/AttachmentSecurityTest.php` · `tests/Feature/InvestmentLifecycleTest.php` | خط الأساس الحالي (لا اختبارات للشكاوى/الدعاوى/السجل القانوني) |

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase A (P0) ← Phase B (P1) ← Phase C (P2). لا قفز.
2. **معرّف واحد = commit واحد** برسالة `fix(att-NN|cmp-NN|law-NN|inv-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف، ثم `php artisan test` كاملاً. أي كسر = رجوع فوري.
4. **ثبات النتيجة:** أي إصلاح يمسّ قيداً/فترة يجب أن يُثبت أن ناتج `InvestmentLifecycleTest` و`AttachmentSecurityTest` **لم يتغيّر**.
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى. هذا الملف مستقل.
7. **لا تُغيّر migrations قديمة** — أي عمود/قيد جديد عبر migration جديد فقط.
8. **محميات §6 مُلزمة حرفياً.**

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — ملاحظة واحدة

| ID | Sev | النطاق المختصر |
|---|---|---|
| INV-01 | P0 | [x] قيود الاستثمار (store + collectReturn) تُرحَّل **بلا `assertOpen`** على تاريخ العملية |

### Phase B — هذا الأسبوع (P1) — 9 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| ATT-01 | P1 | مجموعة `archive` بلا بوابة: أي مستخدم يعرض/ينزّل/يحذف أي مستند |
| ATT-02 | P1 | ربط متعدد الأشكال حرّ: `attachable_type`/`attachable_id` بلا قائمة بيضاء/وجود |
| CMP-01 | P1 | `Route::resource('complaints')` يسجّل `show/edit/update` بلا دوال → 500 |
| CMP-02 | P1 | الشكاوى بلا `can:` وبلا تدقيق (حذف صلب لسجل قانوني) |
| LAW-01 | P1 | `Route::resource('lawsuits')` يسجّل `show/edit/update` بلا دوال → 500 |
| LAW-02 | P1 | الدعاوى بلا `can:` وبلا تدقيق |
| INV-02 | P1 | `Route::resource('investments')` يسجّل `show` بلا دالة ولا view → 500 |
| INV-03 | P1 | مسارات الاستثمار المالية (store/collect_return/update/destroy) بلا `can:` |
| INV-04 | P1 | حذف الاستثمار يترك قيوداً يتيمة بلا عكس ولا فحص حالة |

### Phase C — هذا الشهر (P2) — 9 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| ATT-03 | P2 | تعارض خريطة الأنواع: الفلتر 4 أنواع/رفع UI نوعان/الـstore يقبل أي شيء |
| ATT-04 | P2 | `preview` يخدم inline بـ`mime_type` من العميل → تزوير Content-Type |
| ATT-05 | P2 | `destroy` يحذف الملف الفيزيائي والصف بلا تدقيق وبلا أرشفة |
| CMP-03 | P2 | لا اختبارات للشكاوى |
| LAW-03 | P2 | لا اختبارات للدعاوى |
| LEG-01 | P2 | `legal_registers.index` عرض ثابت بلا بيانات وبلا بوابة |
| INV-05 | P2 | حلّ حساب غير متسق: `Account::firstOrCreate('1201')` مقابل `fund_account` |
| INV-06 | P2 | `store` بلا سند صرف، و`update` يغيّر النوع/البنك بلا تعديل محاسبي |
| INV-07 | P2 | حارس التكرار في `collectReturn` إيجابيات كاذبة (تاريخ البداية) + سباق خارج المعاملة |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### ATT-01 — P1 — مجموعة الأرشيف بلا بوابة: أي مستخدم يصل لكل مستند
- **status:** done
- **Problem (ar):** مجموعة `archive` (`routes/web.php:380-386`) تقع تحت `auth` فقط بلا أي `can:`، وتشمل العرض والرفع والمعاينة والتنزيل و**الحذف**. فأي مستخدم مسجّل يستطيع تنزيل أو حذف **أي مستند في النظام** (بطاقات هوية، مستندات أعضاء، سندات) عبر `GET /archive/preview/{id}` أو `GET /archive/download/{id}` أو `DELETE /archive/destroy/{id}`.
- **Evidence:** `routes/web.php:380-386` · `AttachmentController.php:86-118` (بلا فحص ملكية/صلاحية).
- **Fix (ar):** حصر المجموعة ببوابة صريحة (مثل `can:attachments.manage` للرفع/الحذف، و`can:attachments.view` للعرض/التنزيل)، أو فحص ملكية/صلاحية داخل المتحكّم. **لا تغيّر السلوك الوظيفي** — فقط بوابة الوصول.
- **Verify:** مستخدم بلا صلاحية ⇒ 403 على `store/preview/download/destroy`. `php artisan test --filter=AttachmentSecurityTest` أخضر.
- **Acceptance:** كل مسار أرشيف محكوم ببوابة موحّدة.

---

### ATT-02 — P1 — ربط المرفق بأي كائن بلا قائمة بيضاء أو تحقق وجود
- **status:** done
- **Problem (ar):** `store` يتحقق من `attachable_type => required|string` و`attachable_id => required|integer` **بلا قائمة بيضاء وبلا `exists`** (`:62-67`). فيمكن لمُهاجم ربط مرفق بأي صنف (`App\Models\User`, `App\Models\Member` بأي رقم) وكائن غير موجود. الواجهة تعرض نوعين فقط (`index.blade.php:164-166`: Member/Voucher) لكن المتحكّم يقبل أي قيمة.
- **Evidence:** `AttachmentController.php:62-81` · `resources/views/attachments/index.blade.php:164-187`.
- **Fix (ar):** قائمة بيضاء صريحة للأنواع المسموحة (`Member, Voucher, BenefitClaim, Loan`) + تحقق وجود المالك (`morph`) قبل الإنشاء. وحّد القائمة مع خريطة الفلتر (يحل ATT-03).
- **Verify:** اختبار: `attachable_type` خارج القائمة أو معرّف غير موجود ⇒ 422؛ الأنواع المسموحة تنجح.
- **Acceptance:** لا مرفق مرتبط بصنف خارج القائمة أو بكائن غير موجود.

---

### ATT-03 — P2 — تعارض خريطة أنواع المرفقات بين الفلتر والرفع والمتحكّم
- **status:** done
- **Problem (ar):** `index` يدعم الفلترة على 4 أنواع (`Member, Voucher, BenefitClaim, Loan` — `:24-35`)، بينما نموذج الرفع يعرض نوعين فقط (`Member, Voucher`)، والمتحكّم يقبل أي نص. ثلاث خريطات غير متطابقة لنفس المفهوم.
- **Evidence:** `AttachmentController.php:24-35` · `attachments/index.blade.php:56-60,164-166`.
- **Fix (ar):** مصدر واحد للأنواع المسموحة (ثابت/Enum) تستخدمه الواجهة والفلتر والتحقق معاً.
- **Verify:** صفر تباين بين أنواع الفلتر وأنواع الرفع.
- **Acceptance:** خريطة أنواع واحدة.

---

### ATT-04 — P2 — `preview` يخدم الملف inline بـ`mime_type` من العميل
- **status:** done
- **Problem (ar):** `store` يخزّن `mime_type` من `$file->getClientMimeType()` (`:78`) وهو **من العميل**، و`preview` يعيده كـ`Content-Type` بـ`Content-Disposition: inline` (`:93-96`). فيمكن تقديم نوع مزيّف inline (احتمال XSS/محتوى مضر داخل أصل الموقع).
- **Evidence:** `AttachmentController.php:78,93-96`.
- **Fix (ar):** اشتقاق `mime_type` من محتوى الملف الفعلي (فحص الخادم) لا من العميل، وإجبار `Content-Disposition: attachment` للأنواع غير الآمنة، أو تقديم كل شيء عبر التنزيل.
- **Verify:** اختبار: مرفق بطابع مزيّف لا يُخدم inline بنوع غير مطابق للمحتوى.
- **Acceptance:** لا استجابة inline بنوع يأتي من العميل بلا فحص.

---

### ATT-05 — P2 — `destroy` بلا تدقيق وبلا أرشفة
- **status:** done
- **Problem (ar):** `destroy` يحذف الملف الفيزيائي ثم الصف (`:109-118`) بلا تسجيل `AuditLog` وبلا SoftDeletes على `Attachment` — فقدان نهائي غير قابل للتتبّع.
- **Evidence:** `AttachmentController.php:109-118` · `Attachment.php` (بلا SoftDeletes).
- **Fix (ar):** تسجيل الحذف في `AuditLog`، والاعتماد على SoftDeletes (عمود جديد عبر migration) مع إتاحة استرجاع/تنظيف دوري.
- **Verify:** اختبار: الحذف يُنشئ سجل تدقيق؛ السجل يبقى قابلاً للاسترجاع.
- **Acceptance:** كل حذف مستند مُدقَّق و(ناعم).

---

### CMP-01 — P1 — الشكاوى: مسارات `show/edit/update` بلا دوال → 500
- **status:** done
- **Problem (ar):** `Route::resource('complaints')` (`routes/web.php:397`) يسجّل 7 مسارات، لكن `ComplaintController` يعرّف `index/create/store/destroy` فقط. أي نداء لـ`complaints.show/edit/update` ⇒ `BadMethodCallException` (500)، كما لا توجد views `show/edit`.
- **Evidence:** `routes/web.php:397` · `ComplaintController.php` (52 سطراً) · غياب `views/legal_registers/complaints/show|edit`.
- **Fix (ar):** إمّا تنفيذ `show/edit/update` (وviews لها)، أو تقييد المسار بـ`->only(['index','create','store','destroy'])` إن لم يكن التعديل مقصوداً. **لا تحذف ملفات.**
- **Verify:** `php artisan route:list --path=complaints` لا يحتوي مساراً بلا دالة؛ صفر 500.
- **Acceptance:** صفر مسار مُعرّف يشير لدالة غائبة.

---

### CMP-02 — P1 — الشكاوى بلا بوابة وبلا تدقيق
- **status:** done
- **Problem (ar):** `Route::resource('complaints')` بلا `can:` (`routes/web.php:397`)، و`destroy` حذف صلب (`ComplaintController.php:46-51`) لسجل قانوني حسّاس (قد يتضمّن بيانات شخصية) بلا تدقيق. والنموذج `$guarded=['id']` (`Complaint.php:11`).
- **Evidence:** `routes/web.php:397` · `ComplaintController.php:28-51` · `Complaint.php:11`.
- **Fix (ar):** بوابة صريحة (مثل `can:legal.complaints.manage`)، و`$fillable` صريح، وأرشفة ناعمة + `AuditLog` بدل الحذف الصلب. (تقاطع مع AUTH — إشارة فقط.)
- **Verify:** مستخدم بلا صلاحية ⇒ 403؛ الحذف مُدقَّق/ناعم.
- **Acceptance:** كل عملية على الشكاوى محكومة ببوابة ومُدقَّقة.

---

### CMP-03 — P2 — لا اختبارات للشكاوى
- **status:** done
- **Problem (ar):** لا يوجد أي اختبار يغطي `complaints.*` (صفر إشارة في `tests/`).
- **Fix (ar):** إضافة اختبارات: إنشاء/عرض/حذف + تحقق الصلاحية + (إن بقي الحذف صلباً) سلوك الحذف.
- **Verify:** `php artisan test --filter=Complaint` أخضر.
- **Acceptance:** تغطية أساسية للشكاوى.

---

### LAW-01 — P1 — الدعاوى: مسارات `show/edit/update` بلا دوال → 500
- **status:** done
- **Problem (ar):** `Route::resource('lawsuits')` (`routes/web.php:398`) يسجّل 7 مسارات، لكن `LawsuitController` يعرّف `index/create/store/destroy` فقط ⇒ 500 على `show/edit/update`، ولا views لها.
- **Evidence:** `routes/web.php:398` · `LawsuitController.php` (51 سطراً) · غياب views `show/edit`.
- **Fix (ar):** تنفيذ الدوال (وviews) أو تقييد المسار بـ`->only([...])`.
- **Verify:** `php artisan route:list --path=lawsuits` بلا مسار بلا دالة.
- **Acceptance:** صفر مسار مُعرّف يشير لدالة غائبة.

---

### LAW-02 — P1 — الدعاوى بلا بوابة وبلا تدقيق
- **status:** done
- **Problem (ar):** `Route::resource('lawsuits')` بلا `can:` (`routes/web.php:398`)، وحذف صلب (`LawsuitController.php:45-50`) لسجل قضائي بلا تدقيق، والنموذج `$guarded=['id']` (`Lawsuit.php:11`).
- **Evidence:** `routes/web.php:398` · `LawsuitController.php:25-50` · `Lawsuit.php:11`.
- **Fix (ar):** بوابة صريحة (مثل `can:legal.lawsuits.manage`)، و`$fillable`، وأرشفة ناعمة + `AuditLog`.
- **Verify:** مستخدم بلا صلاحية ⇒ 403؛ الحذف مُدقَّق/ناعم.
- **Acceptance:** كل عملية على الدعاوى محكومة ببوابة ومُدقَّقة.

---

### LAW-03 — P2 — لا اختبارات للدعاوى
- **status:** done
- **Problem (ar):** صفر اختبار لـ`lawsuits.*`.
- **Fix (ar):** اختبارات إنشاء/عرض/حذف + صلاحيات.
- **Verify:** `php artisan test --filter=Lawsuit` أخضر.
- **Acceptance:** تغطية أساسية للدعاوى.

---

### LEG-01 — P2 — `legal_registers.index` عرض ثابت بلا بيانات وبلا بوابة
- **status:** done
- **Problem (ar):** `LegalRegisterController::index` (`:7-10`) يعيد `view('legal_registers.index')` بلا أي بيانات وبلا `can:` (`routes/web.php:396`)، والصفحة تعرض روابط/أرقاماً ثابتة قد تتباعد عن الواقع.
- **Evidence:** `LegalRegisterController.php:5-10` · `routes/web.php:396`.
- **Fix (ar):** تمرير إحصاءات حيّة (عدد الشكاوى/الدعاوى/الجلسات) + بوابة عرض، أو توضيح أنها لوحة تنقّل فقط.
- **Verify:** الصفحة تعرض أرقاماً مطابقة للجداول؛ بوابة مفعّلة.
- **Acceptance:** لا رقم ثابت مضلّل؛ الصفحة محكومة ببوابة.

---

### INV-01 — P0 — قيود الاستثمار تُرحَّل بلا فحص إغلاق الفترة
- **status:** done (fix(inv-01))
- **Problem (ar):** `store` (`:41-62`) و`collectReturn` (`:109-127`) ينشئان قيداً بتاريخ `start_date`/`return_date` **دون استدعاء `FinancialPeriodService::assertOpen`** (لا أثر لـ`assertOpen` في المتحكّم). فيمكن ترحيل ربط/عائد استثمار داخل **فترة محاسبية مُقفلة** → كسر ضبط الفترات.
- **Evidence:** `InvestmentController.php:28-68,91-133` · غياب `assertOpen` (قائمة المستخدمين: `FinancialPeriodService.php:13`, `VoucherController.php:53`, ... — لا تشمل الاستثمارات).
- **Fix (ar):** استدعاء `$periods->assertOpen($date)` قبل أي `createJournalEntry` في المسارين (مرّر `FinancialPeriodService`).
- **Verify:** اختبار: تاريخ مُقفل ⇒ رفض برسالة واضحة؛ تاريخ مفتوح يبقى كما هو (`InvestmentLifecycleTest` أخضر بنفس القيم).
- **Acceptance:** كل قيد استثمار يمرّ عبر `assertOpen`.

---

### INV-02 — P1 — `investments.show` بلا دالة ولا view → 500
- **status:** done
- **Problem (ar):** `Route::resource('investments')` (`routes/web.php:393`) يسجّل `show`، لكن `InvestmentController` **لا يعرّف `show()`**، ولا يوجد `views/investments/show.blade.php`.
- **Evidence:** `routes/web.php:393` · `InvestmentController.php` (لا `show`) · views: index/create/edit فقط.
- **Fix (ar):** تنفيذ `show` (وview) أو تقييد المسار بـ`->except(['show'])`/`->only([...])`.
- **Verify:** `php artisan route:list --path=investments` بلا مسار بلا دالة.
- **Acceptance:** صفر مسار مُعرّف يشير لدالة غائبة.

---

### INV-03 — P1 — مسارات الاستثمار المالية بلا بوابة
- **status:** done
- **Problem (ar):** `Route::resource('investments')` و`POST /investments/{investment}/collect-return` (`routes/web.php:393-394`) **بلا `can:`**، فهي تكتب قيوداً محاسبية ومبالغ مالية بلا صلاحية مخصّصة (بخلاف القروض/المزايا المحروسة).
- **Evidence:** `routes/web.php:393-394` · غياب أي gate `investments.*` في `app/`.
- **Fix (ar):** بوابة صريحة (مثل `can:investments.manage` للكتابة، `investments.view` للعرض)، مع الحفاظ على maker-checker/تأكيد للتحصيل.
- **Verify:** مستخدم بلا صلاحية ⇒ 403 على الكتابة؛ العرض وفق بوابته.
- **Acceptance:** كل مسار استثمار محكوم ببوابة.

---

### INV-04 — P1 — حذف الاستثمار يترك قيوداً يتيمة
- **status:** done
- **Problem (ar):** `destroy` (`:135-140`) يحذف سجل الاستثمار مباشرة بلا فحص حالته وبلا عكس القيود، فتبقى `journal_entries` (reference `App\Models\Investment`) وقيود `collectReturn` معلّقة على معرّف غير موجود → قيود يتيمة.
- **Evidence:** `InvestmentController.php:135-140` · `store`/`collectReturn` تنشئ قيوداً بمرجعية الاستثمار.
- **Fix (ar):** امنع الحذف لاستثمار له قيود مرحلة، أو اشترط عكسها (`reverseJournalEntry`) أولاً؛ واستخدم SoftDeletes + `AuditLog`.
- **Verify:** اختبار: حذف استثمار له قيود ⇒ إمّا مرفوض أو تُعكس القيود؛ صفر قيد يتيم.
- **Acceptance:** صفر قيد استثماري يتيم بعد الحذف.

---

### INV-05 — P2 — حلّ حساب الاستثمار غير متسق (إنشاء صامت للحساب)
- **status:** done
- **Problem (ar):** `store` يستخدم `fund_account('default_bank','1101')` لكنه يُنشئ حساب الأصل عبر `Account::firstOrCreate(['code'=>'1201'], ...)` (`:45-48`) بإنشاء **صامت** لحساب بكود ثابت، بينما `collectReturn` يستخدم `fund_account('investments_revenue','4102')` (`:113`). أي خلط بين مصدر الخريطة المحاسبية والإنشاء المباشر. (تقاطع مع SET-02 — إشارة فقط.)
- **Evidence:** `InvestmentController.php:44-55,112-113`.
- **Fix (ar):** توحيد حلّ الحسابات عبر `fund_account`/خريطة العمليات (مثل `investments_asset`)، بلا `firstOrCreate` صامت.
- **Verify:** صفر `firstOrCreate` لكود حساب في المتحكّمات المالية.
- **Acceptance:** كل حساب مالي يُحلّ من الخريطة الموحّدة.

---

### INV-06 — P2 — `store` بلا سند صرف، و`update` يتجاهل الأثر المحاسبي
- **status:** done
- **Problem (ar):** `store` ينشئ قيداً لكن **بلا `Voucher`** (بخلاف صرف القرض/المزايا)، و`update` يسمح بتغيير `type/bank_id/annual_return_rate/maturity_date` بلا أي تعديل/عكس للقيد الأصلي → انحراف بين السجل والدفتر.
- **Evidence:** `InvestmentController.php:50-67` (لا Voucher) · `:70-83` (تحديث بلا أثر محاسبي).
- **Fix (ar):** إنشاء `Voucher` لربط الاستثمار، وربط تغييرات البنك/النوع بمعالجة محاسبية (أو منع تعديل الحقول المالية بعد الترحيل).
- **Verify:** اختبار: ربط استثمار ⇒ يوجد سند مرتبط؛ تعديل البنك يظهر أثره/يُرفض.
- **Acceptance:** تماثل المستندات وعدم انحراف القيود عن السجل.

---

### INV-07 — P2 — حارس تكرار التحصيل: إيجابيات كاذبة وسباق
- **status:** done
- **Problem (ar):** حارس `collectReturn` (`:99-107`) يعتبر **أي** قيد استثمار في نفس التاريخ "تحصيلاً مكرراً" — بما فيه قيد `store` إن كان `start_date == return_date` → يمنع أول عائد مشروع. كما يُفحص **خارج** المعاملة (سباق محتمل مع التحصيل المتزامن).
- **Evidence:** `InvestmentController.php:99-107`.
- **Fix (ar):** ميّز قيود العائد عن قيد الربط (وسم/نوع قيد)، واجعل الفحص داخل المعاملة مع قفل مناسب أو فهرس فريد.
- **Verify:** اختبار: ربط بتاريخ يعادل تاريخ تحصيل لاحق ⇒ العائد يُقبل؛ التحصيل المكرر الحقيقي يُرفض.
- **Acceptance:** الحارس يمنع التكرار الفعلي فقط.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **AUTH (إشارة فقط):** غياب البوابات عن الأرشيف/السجلات القانونية/الاستثمارات (ATT-01, CMP-02, LAW-02, INV-03) هو امتداد لفجوة الصلاحيات العامة — إن كانت هناك أسماء بوابات موحّدة في `Antigravity_Implementation_Directives.md` فالتزم بها. **لا تُدمج السجلات.**
2. **SET-02 (إشارة فقط):** حلّ الحسابات (INV-05) يتبع أسبقية المصادر الموحّدة في ملف الإعدادات. **لا تُدمج السجلات.**
3. **قاعدة موحّدة للـresources:** أي `Route::resource` يجب أن يطابق دوال المتحكّم (تنفيذ أو `->only/->except`) — فجوة متكرّرة (CMP-01/LAW-01/INV-02).
4. **الأرشفة بدل الحذف:** السجلات القانونية/الأرشيف/الاستثمارات يجب أن تنزع نحو SoftDeletes + `AuditLog` بدل الحذف الصلب.
5. **الاختبارات القائمة هي الحارس:** `AttachmentSecurityTest` و`InvestmentLifecycleTest` لا تُخفض قيمهما ولا تُحذف.
6. **`assertOpen` موحّد:** كل قيد جديد (استثمار وغيره) يمرّ عبر `FinancialPeriodService::assertOpen` بتاريخ العملية.

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل · لا تدهور | بعد كل fix |
| `php artisan test --filter=InvestmentLifecycleTest` | نفس القيم المرجعية (1000000 / 537500 / رفض المكرر) | بعد INV-01..INV-07 |
| `php artisan test --filter=AttachmentSecurityTest` | أخضر | بعد ATT-01..ATT-05 |
| `php artisan route:list --path=investments` | بلا مسار يشير لدالة غائبة (أو `show` مُنفَّذ) | بعد INV-02 |
| `php artisan route:list --path=complaints` | بلا `show/edit/update` بلا دوال | بعد CMP-01 |
| `php artisan route:list --path=lawsuits` | بلا `show/edit/update` بلا دوال | بعد LAW-01 |
| `php artisan route:list --path=archive` | بوابات `can:` ظاهرة على كل مسار | بعد ATT-01 |
| `php artisan test --filter=Complaint` / `--filter=Lawsuit` | أخضر (بعد إضافة التغطية) | بعد CMP-03/LAW-03 |

> ملاحظة: بيئة المراجعة PowerShell بلا `rg` — مرّر المسار صراحةً للأوامر.

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي قيد قائم (الاستثمار/المرفقات).
- أعمدة مالية `DECIMAL` — ممنوع float/double.
- منطق `AccountingService` التوازني و`FinancialPeriodService::assertOpen` بلا مساس (بل **يُوسَّع استخدامه**).
- `lockForUpdate` (الأقفال التشاؤمية) بلا إضعاف.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا حذف ملفات من القرص؛ لا `git filter-repo`.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. ATT-01..05 · CMP-01..03 · LAW-01..03 · LEG-01 · INV-01..07 بحالة `done` (19 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتيجة: `InvestmentLifecycleTest` و`AttachmentSecurityTest` بنفس القيم قبل/بعد.
4. كل مسار مُعرّف يشير لدالة موجودة؛ كل مسار مالي/حسّاس محكوم ببوابة.
5. صفر قيد استثماري يتيم؛ كل قيد استثمار يمرّ عبر `assertOpen`.
6. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — مثل قرار تنفيذ `show/edit/update` مقابل تقييد المسارات).

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل. **19 ملاحظة (1 P0 · 9 P1 · 9 P2)** في نطاق الأرشيف والسجلات القانونية والاستثمارات. لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة.

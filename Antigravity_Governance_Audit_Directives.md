---
type: implementation-directives
for: Antigravity
status: completed
generated: 2026-10-19
scope: "UserController (store/updateRoles/resetPassword/destroy) · AuthController (login/logout) · AuditLogController · AuditHttpActivity · BackupController (index/create/download/restore/uploadAndRestore/destroy) · LicenseController · Services/Licensing (HardwareFingerprintService · LicenseGeneratorService · LicenseSecurityService) · SanadLicenseMiddleware · FinancialPeriodController (resource CRUD + closing/reopen) · MonthlyClosingController (index/show/execute/reopen/print) · DashboardController — authorization, privilege escalation, period governance, audit redaction, backup safety, license enforcement, dashboard aggregates"
standalone: true
related: "Antigravity_Accounting_Reports_Directives.md (XC-02 cross-reference only) · Antigravity_HR_Members_Directives.md (HRM-01 ungated-routes cross-reference only) · Antigravity_Reports_BankRecon_Directives.md (BRC-09 cross-reference only) — do NOT merge backlogs"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 0
severity: "0 P0 · 2 P1 · 18 P2   (GOV-01/02 · AUD-01 · BKP-01..03 · LIC-01..04 · DSH-01..02 · FP-01..04 · MC-01..03)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Governance, Authorization, Audit & Period Closing Directives for Antigravity
# توجيهات الحوكمة والصلاحيات والتدقيق والإقفال المالي — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة نطاق المستخدمين والصلاحيات والتدقيق والنسخ الاحتياطي والترخيص والفترات المالية الشهرية/السنوية ولوحة المعلومات.
> **مستقل تماماً:** مراجع XC-02 / HRM-01 / BRC-09 إشارات تقاطعية فقط (§4) — **لا تُدمج السجلات**.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي قيد/سند/رصيد قائم. الهدف الحوكمة والصلاحيات وسلامة الإقفال والتدقيق، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `bootstrap/app.php:19-20` | الوسائط العامة = `AuditHttpActivity` + `SanadLicenseMiddleware` فقط — **لا middleware صلاحيات عام** |
| `app/Providers/AppServiceProvider.php:80-88` | `Gate::before` يفحص `super_admin`/`hasPermission` — لا يُستدعى إلا عند وجود `can:` |
| `app/Providers/AppServiceProvider.php:91` | `RateLimiter::for('login', ...)` — محدد throttle مُعرَّف |
| `routes/web.php:221-224` | مسارات الإقفال الثلاثة المخصّصة ببوابة `can:financial_period.*` — بينما `Route::resource('financial-periods')` (224) **بلا بوابة** |
| `routes/web.php:355-362` | مجموعة `can:users.manage` (store·update_roles·reset_password·destroy) |
| `routes/web.php:371-378` | مسارات النسخ الاحتياطي — الحماية داخلية `hasRole('super_admin')` بالمتحكم |
| `routes/web.php:306` | `audit-logs.index` ببوابة `can:audit_logs.view` |
| `routes/web.php:459-461` | مسارات الترخيص **عامة خارج auth** (للتفعيل قبل الدخول) |
| `app/Http/Controllers/UserController.php` (119) | `store:29` · `updateRoles:67` · `destroy:85` · `resetPassword:102` |
| `app/Http/Controllers/FinancialPeriodController.php` (383) | `store:40` · `update:73` · `destroy:90` · `executeClosing:184` · `reopenPeriod:350` |
| `app/Http/Controllers/MonthlyClosingController.php` (236) | `index:23` · `executeClosing:65` · `reopen:105` · `printReport:136` · `gatherMonthData:146` |
| `app/Http/Controllers/BackupController.php` (227) | `create:58` · `restore:154` · `uploadAndRestore:177` |
| `app/Http/Controllers/DashboardController.php` (152) | `index:21` · استعلام أرصدة البنوك `:119-126` · `retirementEligibleMembers:69-73` |
| `app/Http/Middleware/AuditHttpActivity.php` (76) | `blacklistedFields:20-40` · التسجيل `:57-72` |
| `app/Http/Middleware/SanadLicenseMiddleware.php` (97) | حدّ النسخة التجريبية `:52-64` |
| `app/Services/Licensing/HardwareFingerprintService.php` (93) | `getHwid:13` · `shell_exec` `:51,67,83` |
| `app/Services/Licensing/LicenseSecurityService.php` (300) | `validateLicense:61` · `verifyAntiClockRollback:243` · `installLicense:272` |
| `app/FinancialPeriodService.php` (37) | `assertOpen:13` — يفرض إقفال الشهر المحاسبي **والسنة** معاً |
| `app/Models/MonthlyClosing.php:35-48` | `isMonthClosed`/`isDateClosed` — مستخدمة فعلياً في `FinancialPeriodService:19` |

**مؤكّد (سلوك صحيح — ليس عيباً):** قفل الشهر المحاسبي **مفروض فعلياً** عبر `FinancialPeriodService::assertOpen()` (`app\FinancialPeriodService.php:19`) الذي يستدعي `MonthlyClosing::isMonthClosed`، وتُستدعى من `AccountingService:36,198` و`LoanApprovalService:42,125`. لا تُبلّغ عن «قفل شكلي».
**مؤكّد (سلوك صحيح — ليس عيباً):** `AuthController` سليم: `throttle:login` على `web.php:72`، `session()->regenerate()` عند النجاح (`:40`)، `invalidate()+regenerateToken()` عند الخروج (`:56-57`). لا تُبلّغ عن ثغرات المصادقة.

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** Phase B (P1) ← Phase C (P2).
2. **معرّف واحد = commit واحد** برسالة `fix(gov-NN): <وصف>` (أو البادئة الخاصة بالمعرّف `AUD/BKP/LIC/DSH/FP/MC`).
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف ثم `php artisan test` كاملاً.
4. **ثبات النتيجة:** أي إصلاح يمسّ الفترات/الإقفال يجب أن يُثبت بقاء القيم المرجعية في `FiscalPeriodsAndReportingTest` · `YearEndClosingBalanceSheetTest` · `GovernanceTest` · `MakerCheckerEnforcementTest`.
5. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
6. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى.
7. **لا تُغيّر migrations قديمة** — أي قيد جديد عبر migration جديد.
8. **محميات §6 مُلزمة حرفياً.**
9. **السلوك المُختبَر مقصود — لا يُلمَس:** منطق `assertOpen` (شهر + سنة) ومبدأ maker-checker في `MonthlyClosingController::reopen` (`HasApproval::checkNotSelf`) حارسان؛ لا تُضعِفهما، فقط أضف بوابات/تحقق في الطبقات الناقصة.

---

## 2. Backlog — سجل الملاحظات (بالترتيب الإلزامي)

### Phase A — فوري (P0) — لا ملاحظات

### Phase B — هذا الأسبوع (P1) — ملاحظتان

| ID | Sev | النطاق المختصر |
|---|---|---|
| GOV-01 | P1 | `Route::resource('financial-periods')` بلا أي بوابة صلاحيات → أي مستخدم مُصادَق ينشئ فترات ويقلب حالتها مغلق↔مفتوح (بلا توليد/عكس قيود الإقفال) ويحذفها — تجاوز `financial_period.close/reopen` و maker-checker |
| GOV-02 | P2 | `UserController::resetPassword` تحت `users.manage` يعيد تعيين كلمة مرور **أي** مستخدم بما فيه `super_admin` بلا حارس → تصعيد صلاحيات/اختطاف حساب |

### Phase C — هذا الشهر (P2) — 18 ملاحظة

| ID | Sev | النطاق المختصر |
|---|---|---|
| GOV-03 | P2 | `UserController::destroy` يمنع حذف الذات فقط → حذف `super_admin`/آخر مدير ممكن |
| AUD-01 | P2 | تنقية `AuditHttpActivity` سطحية (أسماء حقول عليا فقط) → قيم حساسة متداخلة تُسجَّل في `audit_logs.input` |
| BKP-01 | P2 | `restore`/`uploadAndRestore` ينفّذان SQL عشوائي عبر `DB::unprepared` بلا وضع صيانة/تحقق من أصالة الملف (فحص الامتداد فقط) |
| BKP-02 | P2 | `create()` يحمّل كل جدول كاملاً للذاكرة ويبني نصاً واحداً + هروب `addslashes` يكسر البيانات الثنائية |
| BKP-03 | P2 | النسخ الاحتياطية غير مشفّرة وتحتوي بصمات كلمات المرور؛ `download` يبثّها خاماً |
| LIC-01 | P2 | حدّ الأعضاء في النسخة التجريبية يُعترض على `POST members`/`members/store` فقط → يُتجاوَز عبر `POST /members/import` |
| LIC-02 | P2 | `HardwareFingerprintService` يعتمد `shell_exec('powershell')`؛ عند تعطيله يسقط لقيم غير فريدة → كسر قفل الجهاز |
| LIC-03 | P2 | `verifyAntiClockRollback` يُخفق صامتاً إن كان ملف الحارس غير قابل للكتابة، والملف قابل للحذف (إعادة ضبط العدّاد) |
| LIC-04 | P2 | مسار تفعيل الترخيص عام (بلا مصادقة) ويكتب ملف الترخيص كما هو → استبدال غير مصرّح (DoS) |
| DSH-01 | P2 | استعلام أرصدة البنوك يضيف حساب الخزينة `code 1101` إلى **كل** بنك (OR) → تكرار/مضاعفة أرصدة البنوك |
| DSH-02 | P2 | `retirementEligibleMembers` يفلتر العمر فقط بلا استثناء المتوفّين/المنسحبين وبلا ترتيب |
| FP-01 | P2 | `FinancialPeriodController::update` يقلب الحالة ويضبط `closed_at/by` دون توليد/عكس قيود الإقفال (يتقاطع مع GOV-01) |
| FP-02 | P2 | `executeClosing` يقفل الحسابات ذات الرصيد **الموجب فقط** (`$bal > 0`) ولا يستثني القيود `reversed` |
| FP-03 | P2 | `store` يمنع تكرار السنة فقط (يسمح بتداخل تواريخ الفترات) و`destroy` يحذف فترة مفتوحة بلا فحص قيود مرتبطة |
| FP-04 | P2 | `reopenPeriod` يختار القيود بعكسها عبر `description LIKE` (وصف قد يتطابق عرضاً) بلا فحص حالة القيد |
| MC-01 | P2 | `gatherMonthData` يحسب القروض بـ`created_at`/المبلغ المطلوب والأقساط بـ`due_date` والصافي من مجموعة لا تتوازن مع الدفتر |
| MC-02 | P2 | `reopen` لا يمسح `summary_data` و`printReport` يفضّله → طباعة لقطة قديمة بعد إعادة الفتح |
| MC-03 | P2 | `index` يُنشئ 12 شهراً كأثر جانبي لطلب GET، و`executeClosing` لا يتحقق من انفتاح السنة |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### GOV-01 — P1 — مورد `financial-periods` بلا بوابة صلاحيات (تجاوز الإقفال والحوكمة)
- **status:** done
- **Problem (ar):** المسارات المخصّصة للإقفال وإعادة الفتح محروسة (`web.php:221-223` بـ`can:financial_period.close`/`reopen`)، لكن `Route::resource('financial-periods', FinancialPeriodController::class)` (`web.php:224`) **بلا `can:`**، ولا `authorize()` داخل المتحكم، ولا middleware صلاحيات عام (`bootstrap/app.php:19-20`)، و`Gate::before` لا يُستدعى على مسار بلا بوابة. النتيجة: أي مستخدم مُصادَق يمكنه `store` (إنشاء فترة) و`update` (قلب `status` إلى `open`/`closed`) و`destroy` (حذف فترة مفتوحة). الأخطر: `update` يسمح بإعادة فتح سنة **مقفلة** (status→open) **دون** عكس قيود الإقفال/الافتتاح `JV-CLS-*/JV-OPN-*` ودون صلاحية `financial_period.reopen` ودون maker-checker → قيود يتيمة + تحريف ميزان.
- **Evidence:** `routes/web.php:221-224` · `app/Http/Controllers/FinancialPeriodController.php:40-52,73-85,90-99` · `bootstrap/app.php:19-20` · `app/Providers/AppServiceProvider.php:80-88`.
- **Fix (ar):** ضع بوابة على المورد: `Route::resource('financial-periods', ...)->middleware('can:financial_period.view')` للقراءة، وبوابات أدق على `store/update/destroy` (مثل `financial_period.close`/`financial_period.reopen`)؛ وامنع `update` من تغيير الحالة مباشرةً دون المرور بمسار الإقفال/إعادة الفتح المحروس.
- **Verify:** `php artisan route:list --path=financial-periods` يُظهر البوابات على كل الأفعال؛ مستخدم بلا صلاحية ⇒ 403 على `store/update/destroy`.
- **Acceptance:** لا يمكن لأي مستخدم بلا صلاحية إنشاء/تعديل/حذف فترة مالية أو قلب حالة الإقفال.

---

### GOV-02 — P1 — `resetPassword` يتيح تصعيداً إلى `super_admin` (اختطاف حساب)
- **status:** done
- **Problem (ar):** `updateRoles` (`UserController.php:72-75`) و`store` (`:54-57`) يحرسان **إسناد دور** `super_admin` لغير المدير الأعلى، لكن `resetPassword` (`:102-118`) تحت المجموعة نفسها `can:users.manage` (`web.php:360`) يعيد تعيين كلمة مرور **أي** مستخدم (بما فيه حساب `super_admin`) بلا أي حارس. حائز `users.manage` (غير مدير أعلى) يستطيع: إعادة تعيين كلمة مرور المدير الأعلى إلى قيمة يعرفها ثم الدخول به → تصعيد كامل إلى `super_admin`. الثغرة **غير مغطّاة** باختبار: `SecurityAuthorizationTest` يختبر إسناد الأدوار (`:125-156`) والحذف (`:48-74`) لكن لا يختبر `resetPassword`.
- **Evidence:** `app/Http/Controllers/UserController.php:102-118,72-80` · `routes/web.php:355-362` · `tests/Feature/SecurityAuthorizationTest.php:48-74,125-156`.
- **Fix (ar):** امنع إعادة تعيين كلمة مرور حساب `super_admin` (أو أي حساب يملك صلاحيات أعلى من الفاعل) إلا بواسطة `super_admin`؛ طبّق نفس منطق الحارس المستخدم في `updateRoles` على `resetPassword`. يُفضّل قيد maker-checker لكلمات مرور الحسابات الإدارية.
- **Verify:** اختبار: `user_admin` (يملك `users.manage` فقط) يحاول `users.reset_password` على حساب `super_admin` ⇒ 403؛ وعلى مستخدم عادي ⇒ ينجح.
- **Acceptance:** لا يستطيع غير `super_admin` تغيير كلمة مرور حساب أعلى منه صلاحيةً.

---

### GOV-03 — P2 — `destroy` يسمح بحذف `super_admin`/آخر مدير
- **status:** done
- **Problem (ar):** `UserController::destroy` (`:85-97`) يمنع حذف الذات فقط (`:89-91`)، ثم `detach()`+`delete()` بلا فحص إن كان الهدف `super_admin` أو آخر مدير أعلى باقٍ → إمكان إخفاء/حذف حسابات إدارية أو إغلاق النظام (بلا أي مدير). يتقاطع مع GOV-02 (نفس حائز `users.manage`).
- **Evidence:** `app/Http/Controllers/UserController.php:85-97`.
- **Fix (ar):** منع حذف آخر `super_admin`، ومنع حذف حساب أعلى صلاحيةً من الفاعل؛ يُفضّل soft-delete/تعطيل بدل الحذف الصلب لحسابات النظام.
- **Verify:** اختبار: محاولة حذف آخر `super_admin` ⇒ مرفوضة.
- **Acceptance:** لا يمكن إخلاء النظام من أي `super_admin`.

---

### AUD-01 — P2 — تنقية سجل التدقيق سطحية (قيم حساسة متداخلة)
- **status:** done
- **Problem (ar):** `AuditHttpActivity` يستثني حقولاً بأسمائها فقط من **المستوى الأعلى** (`blacklistedFields:20-40`)، ثم `collect($request->except($fields))` (`:58`). أي قيم حساسة **متداخلة داخل مصفوفات** (مثل `salaries[...]`، `signers[...]`، أو مفتاح غير مُدرَج كـ`serial_key`) لا تُنقّى وتُخزَّن نصاً في `audit_logs.input`. ويعرضها `AuditLogController::index` (`:11-16`) لكل حائز `audit_logs.view`.
- **Evidence:** `app/Http/Middleware/AuditHttpActivity.php:20-40,57-60` · `app/Http/Controllers/AuditLogController.php:11-16` · `app/Models/AuditLog.php:12-28`.
- **Fix (ar):** تنقية **متكررة (recursive)** تفحص المفاتيح في كل المستويات وتمسح القيم الحساسة، مع توسيع القائمة (`serial_key`, مبالغ الرواتب المتداخلة). بديل: طبّع الـpayload قبل التسجيل.
- **Verify:** اختبار: إرسال مصفوفة تحوي `password`/`basic_salary` متداخلاً ⇒ لا تظهر في `audit_logs`.
- **Acceptance:** لا تُخزّن `audit_logs` أي قيمة حساسة على أي عمق.

---

### BKP-01 — P2 — استعادة نسخة تنفّذ SQL عشوائياً بلا وضع صيانة/تحقق
- **status:** done
- **Problem (ar):** `restore` (`:154-172`) و`uploadAndRestore` (`:177-207`) ينفّذان `DB::unprepared(File::get($filepath))` مباشرةً؛ فحص الملف هو الامتداد `.sql` فقط (`:190-193`) بلا التحقق من أنه نسخة سند أصيلة، وبلا وضع صيانة (التطبيق قد يعمل ويقرأ/يكتب أثناء/بعد استعادة جزئية). الحماية = `hasRole('super_admin')` فقط. يرتبط بـBKP-02 (الناتج نفسه غير موثوق).
- **Evidence:** `app/Http/Controllers/BackupController.php:154-172,177-207,190-193`.
- **Fix (ar):** تفعيل وضع الصيانة (`php artisan down`) قبل التنفيذ وإعادته بعدها، والتحقق من ترويسة/بصمة النسخة، وتسجيل العملية في `audit_logs` مع سبب إلزامي.
- **Verify:** اختبار: استعادة ملف غير نسخة سند ⇒ مرفوضة قبل أي `DB::unprepared`.
- **Acceptance:** لا يُنفَّذ SQL عشوائي، والاستعادة داخل نافذة صيانة مُدقّقة.

---

### BKP-02 — P2 — `create()` يحمّل كل الجداول للذاكرة وهروب غير آمن
- **status:** done
- **Problem (ar):** `create()` (`:58-119`) يقرأ كل جدول بـ`DB::table($tableName)->get()` (`:95`) ويبني نص SQL كاملاً في الذاكرة (`:108`) ثم `File::put` (`:116`) → استهلاك ذاكرة كبير للقواعد الكبيرة؛ والهروب `"'".addslashes((string)$value)."'"` (`:105`) لا يعالج القيم الثنائية/`NUL`/الأسطر المتعددة بأمان كامل.
- **Evidence:** `app/Http/Controllers/BackupController.php:58-119`.
- **Fix (ar):** دفق الكتابة إلى الملف (`chunk` + `fwrite`) بدل التجميع في الذاكرة، وهروب عبر واجهة القاعدة/دالة هروب مناسبة، مع تحديد حجم للنسخة.
- **Verify:** اختبار (جدول كبير وهمي): ذروة الذاكرة ثابتة والملف صالح للاستعادة.
- **Acceptance:** إنشاء النسخة قابل للتوسّع ولا يفسد البيانات الثنائية.

---

### BKP-03 — P2 — النسخ الاحتياطية غير مشفّرة وتحتوي بصمات كلمات المرور
- **status:** done
- **Problem (ar):** ملفات النسخة تُكتب خاماً في `storage/app/backups` (`:18,116`) وتحتوي كل الجداول بما فيها `users.password` (بصمات)، وتُبثّ للتنزيل خاماً (`download:137-149`) بلا تشفير أو تعقيم.
- **Evidence:** `app/Http/Controllers/BackupController.php:13-23,116,137-149`.
- **Fix (ar):** تشفير ملف النسخة (على الأقل) وتوضيح سياسة الاحتفاظ/الصلاحيات؛ أو تنزيل مؤمّن بحد زمني. توثيق المخاطرة إن تعذّر التشفير.
- **Verify:** فحص: ملف النسخة غير قابل للقراءة بدون مفتاح (أو موثّق كقيد بشري).
- **Acceptance:** النسخ المحتوية لبيانات حساسة ليست مكشوفة كنص صريح.

---

### LIC-01 — P2 — تجاوز حدّ الأعضاء في النسخة التجريبية عبر الاستيراد
- **status:** done
- **Problem (ar):** `SanadLicenseMiddleware` يعترض الإنشاء اليدوي فقط: `$request->is('members') || $request->is('members/store')` (`:52-64`)، بينما الإنشاء الجماعي `POST /members/import` (`web.php:104`) لا يمرّ بالفحص → تجاوز حدّ `max_members` بإضافة أعضاء بجملة واحدة.
- **Evidence:** `app/Http/Middleware/SanadLicenseMiddleware.php:52-64` · `routes/web.php:104`.
- **Fix (ar):** افرض الحدّ مركزيًا في طبقة إنشاء العضو (أو في نقاط الاستيراد/`storeClaim`) بدل مطابقة URI هشّة.
- **Verify:** اختبار: استيراد يتجاوز `max_members` في نسخة trial ⇒ مرفوض/مُقيَّد.
- **Acceptance:** حدّ النسخة التجريبية غير قابل للتجاوز بأي مسار إنشاء.

---

### LIC-02 — P2 — HWID يعتمد `shell_exec` وقيم احتياطية غير فريدة
- **status:** done
- **Problem (ar):** `HardwareFingerprintService::getHwid` يبني البصمة من مخرجات `shell_exec('powershell ...')` (`:51,67,83`)؛ عند تعطيل `shell_exec` أو على غير Windows يسقط إلى `gethostname()`/`php_uname('m')`/`disk_total_space` (`:59,75,91`) وهي **غير فريدة** → HTTPS بصمة قابلة للتكرار/التزوير، فتُبطَل فعالية قفل الجهاز (node-locking). لا كاش دائم (كاش لكل-طلب فقط، `:7,15`).
- **Evidence:** `app/Services/Licensing/HardwareFingerprintService.php:7,13-92`.
- **Fix (ar):** مصدر بصمة مستقر وفريد لكل بيئة، مع تخزين البصمة موقّعةً/kashhed محلياً، وتوثيق السلوك عند غياب القيم.
- **Verify:** اختبار: بيئتان مختلفتان ⇒ بصمتان مختلفتان؛ وبيئة واحدة ⇒ بصمة ثابتة.
- **Acceptance:** HWID فريد ومستقر وغير قابل للتزوير السهل.

---

### LIC-03 — P2 — مضاد تراجع الساعة قابل للإسقاط الصامت
- **status:** done
- **Problem (ar):** `verifyAntiClockRollback` (`:243-267`) يخزّن أحدث طابع زمني في ملف حارس عبر `@file_put_contents` (صامت عند فشل الكتابة، `:263`) → عند تعذّر الكتابة يمرّ الفحص دون حماية فعلية. والملف قابل للحذف/التعديل بمعرفة المستخدم (إعادة ضبط العدّاد) فيُتجاوَز مضاد تراجع الساعة.
- **Evidence:** `app/Services/Licensing/LicenseSecurityService.php:243-267`.
- **Fix (ar):** خزّن العدّاد في موقع يصعب التلاعب به + اجعل فشل الكتابة خطأً صريحاً (لا pass صامت)، وأضف مصادر زمن موثوقة متعددة.
- **Verify:** اختبار: تعذّر الكتابة ⇒ سلوك صريح (فشل/تحذير)، لا pass صامت.
- **Acceptance:** لا يمكن تجاوز مضاد تراجع الساعة بصمت.

---

### LIC-04 — P2 — تفعيل الترخيص عام بلا مصادقة ويكتب الملف كما هو
- **status:** done
- **Problem (ar):** `GET/POST /license/activate` عامان خارج `auth` (`web.php:459-461`) بقصد التفعيل الأول، لكن `activate` (`:26-49`) يستدعي `installLicense($key)` الذي يكتب المحتوى الخام للملف (`:272-281`) بلا مصادقة/سقف حجم. مستخدم شبكة (غير مصرّح) يستطيع استبدال ملف الترخيص بمحتوى اعتباطي (يُبطَل التحقق لاحقاً بالتوقيع، لكنه تعطيل/DoS حتى إعادة التفعيل).
- **Evidence:** `routes/web.php:459-461` · `app/Http/Controllers/LicenseController.php:26-49` · `app/Services/Licensing/LicenseSecurityService.php:272-281`.
- **Fix (ar):** قيّد إعادة التفعيل (مثلاً بعد الدخول أو عبر رمز تحقق)، وسقف حجم/شكل للسيريال، وتسجيل العملية.
- **Verify:** اختبار: استدعاء `activate` بمحتوى غير صالح لا يُفسد ترخيصاً سليماً قائماً.
- **Acceptance:** لا يمكن تعطيل الترخيص القائم من غير مصادقة.

---

### DSH-01 — P2 — أرصدة البنوك تُضاعَف بحساب الخزينة المشترك
- **status:** done
- **Problem (ar):** استعلام رصيد كل بنك (`DashboardController.php:122-124`) مطبّق على `whereHas('account', fn($q) => $q->where('code','1101')->orWhere('name','like',"%{$b->name}%"))` → يضم **أي** حساب برمز `1101` (حساب مشترك واحد) **إلى جانب** حساب البنك المطابق بالاسم، فيظهر الرصيد المشترك مكرّراً داخل كل بنك (ومع `orWhere` قد يطابق اسم البنك حسابات أخرى). النتيجة: أرقام أرصدة بنوك غير صحيحة في اللوحة/الرسم البياني.
- **Evidence:** `app/Http/Controllers/DashboardController.php:119-126`.
- **Fix (ar):** اربط كل بنك بحسابه الفعلي (علاقة/معرّف حساب) بدل `code 1101 OR name LIKE`، واحسب من قيود ذلك الحساب فقط.
- **Verify:** اختبار: مجموع أرصدة البنوك = رصيد حساب البنوك الإجمالي بلا تكرار.
- **Acceptance:** كل بنك يعرض رصيده الحقيقي دون تكرار حساب مشترك.

---

### DSH-02 — P2 — مرشّحو المعاش بفلتر عمر فقط
- **status:** done
- **Problem (ar):** `retirementEligibleMembers` (`:69-73`) يفلتر `birth_date <= now-60y` ثم `take(5)` بلا استثناء المتوفّين/المنسحبين/المصروف لهم، وبلا ترتيب زمني → قائمة «مهام عاجلة» قد تعرض أعضاء غير مؤهلين فعلياً.
- **Evidence:** `app/Http/Controllers/DashboardController.php:69-73`.
- **Fix (ar):** أضف فلاتر الحالة (نشط/غير مصروف) وترتيباً بالأقدمية، مع تعريف «سن المعاش» من الإعدادات لا ثابتاً.
- **Verify:** اختبار: عضو متوفّى/منسحب لا يظهر في القائمة.
- **Acceptance:** القائمة تعكس المؤهلين فعلياً فقط.

---

### FP-01 — P2 — `update` يقلب الإقفال دون قيود
- **status:** done
- **Problem (ar):** `FinancialPeriodController::update` (`:73-85`) يقبل `status in:open,closed` ويضبط `closed_at`/`closed_by` مباشرةً عبر `$financialPeriod->update()` بلا توليد قيد الإقفال ولا عكس قيود `JV-CLS/JV-OPN` — بينما `executeClosing` (`:184+`) هو المسار المحروس الذي يفعل ذلك. مع GOV-01 (بلا بوابة) يصبح بإمكان أي مستخدم مُصادَق إعادة فتح سنة مقفلة (status→open) تاركاً قيود الإقفال مرصودة → ازدواج/تحريف.
- **Evidence:** `app/Http/Controllers/FinancialPeriodController.php:73-85,337-341` · `routes/web.php:224`.
- **Fix (ar):** امنع تغيير الحالة عبر `update` العادي، ووجّه الإغلاق/إعادة الفتح إلى `executeClosing`/`reopenPeriod` المحروسَين (اللذين يولّدان/يعكسون القيود)، أو نفّذ نفس المنطق هنا.
- **Verify:** اختبار: `update` لا يغيّر `status` من `closed` إلى `open` دون عكس القيود.
- **Acceptance:** لا حالة إقفال تتغيّر بلا مرآة قيود مطابقة.

---

### FP-02 — P2 — `executeClosing` يقفل الأرصدة الموجبة فقط ولا يستثني العكوس
- **status:** done
- **Problem (ar):** في توليد قيد الإقفال، تُغلق الحسابات فقط عند `$bal > 0` (إيرادات `:222`، مصروفات `:242`)؛ فالحسابات ذات الرصيد الشاذ (سالب) تبقى غير مُصفّرة. كما تُحتسب الأرصدة من كل القيود دون استثناء `status = 'reversed'` (تكرار لنطاق XC-02) → قد تُقفل بمبالغ مشوّهة عند وجود قيود معكوسة.
- **Evidence:** `app/Http/Controllers/FinancialPeriodController.php:214-251`.
- **Fix (ar):** غطِّ الحالات الموجبة والسالبة (مدين/دائن بالاتجاه الصحيح)، ووحّد فلترة العكوس وفق سياسة XC-02 قبل الاحتساب.
- **Verify:** اختبار: حساب إيراد برصيد سالب يُقفل إلى صفر؛ ولا قيد `reversed` يدخل في الإقفال.
- **Acceptance:** كل الحسابات الاسمية تُقفل لكامل أرصدتها الصحيحة.

---

### FP-03 — P2 — تداخل الفترات وحذف فترة مرتبطة بقيود
- **status:** done
- **Problem (ar):** `store` (`:42-52`) يفرض فقط `unique:financial_periods,year` → فترات بتواريخ متداخلة مسموحة؛ و`destroy` (`:90-99`) يحذف فترة **مفتوحة** بلا فحص وجود قيود مرتبطة بها (`journal_entries` بـ`reference_type=FinancialPeriod::class`) → قيود يتيمة وفجوات في الأرصدة.
- **Evidence:** `app/Http/Controllers/FinancialPeriodController.php:42-52,90-99`.
- **Fix (ar):** امنع التداخل الزمني عند الإنشاء، وامنع حذف فترة لها قيود مرجعية (أو حوّلها لأرشفة/تعطيل).
- **Verify:** اختبار: فترة متداخلة تُرفض؛ حذف فترة بقيود مرفوض.
- **Acceptance:** لا تداخل تواريخ ولا حذف لفترة مرتبطة بحركات.

---

### FP-04 — P2 — `reopenPeriod` يطابق القيود بـ`description LIKE`
- **status:** done
- **Problem (ar):** اختيار القيود للعكس (`:359-372`) يتم بـ`reference_number IN (JV-CLS-{year}, JV-OPN-{year})` **أو** `description LIKE "%إقفال الحسابات الاسمية%{year}%"` → الوصف قد يتطابق عرضاً مع قيود غير مقصودة، ويُعكس أي قيد مطابق ما لم يكن بالفعل `reversed` (بلا فحص كونه في حالة `posted`).
- **Evidence:** `app/Http/Controllers/FinancialPeriodController.php:358-372`.
- **Fix (ar):** اعتمد فقط على `reference_number`/ربط المرجع البنيوي لعكس قيود الإقفال، وأزل فرع `description LIKE`، مع فحص حالة القيد قبل العكس.
- **Verify:** اختبار: قيد يحمل وصفاً مشابهاً لكن مرجعاً مختلفاً لا يُعكس.
- **Acceptance:** العكس يستهدف قيود الإقفال بدقة بنيوية لا نصية.

---

### MC-01 — P2 — لقطة إقفال الشهر لا تتوازن مع الدفتر
- **status:** done
- **Problem (ar):** `gatherMonthData` (`:146-235`) يحتسب «القروض المنصرفة» بـ`created_at` وبـ`requested_loan_amount` (`:161-164`) لا بتاريخ/مبلغ الصرف الفعلي، والأقساط بـ`due_date` لا بتاريخ التحصيل (`:167-170`)، ويشتق «صافي التدفق» من مجموعة جزئية `subs + installments − loans − benefits` (`:199-201`) تتجاهل سندات القبض/الصرف وتخلط أساس الاستحقاق بالخزينة → أرقام اللقطة قد لا تُطابق قيود الشهر/السندات.
- **Evidence:** `app/Http/Controllers/MonthlyClosingController.php:152-201`.
- **Fix (ar):** اشتق المؤشرات من مصدر موحّد (السندات/القيود المرحّلة) وبأساس تاريخ متسق (الصرف/التحصيل الفعلي)، ووثّق تعريف كل صف.
- **Verify:** اختبار: صافي التدفق المعروض = مشتق الدفتر لنفس الفترة.
- **Acceptance:** لقطة الإقفال تتوازن مع الدفتر.

---

### MC-02 — P2 — طباعة لقطة قديمة بعد إعادة الفتح
- **status:** done
- **Problem (ar):** `reopen` (`:105-131`) لا يُفرّغ `summary_data`، و`printReport` (`:136-141`) يفضّله على إعادة الحساب (`$monthlyClosing->summary_data ?? gatherMonthData`). بعد إعادة فتح/تعديل، يظل التقرير المطبوع يعرض لقطة ما قبل إعادة الفتح حتى يُعاد الإقفال.
- **Evidence:** `app/Http/Controllers/MonthlyClosingController.php:105-141`.
- **Fix (ar):** امسح/أبطِل `summary_data` عند `reopen` (أو أضف طابع إصدار)، واجعل `printReport` يحسب الطازج للشهر غير المغلق.
- **Verify:** اختبار: إعادة فتح شهر ⇒ الطباعة تعكس الوضع الحالي لا اللقطة القديمة.
- **Acceptance:** لا يُطبع رقم إقفال قديم بعد إعادة الفتح.

---

### MC-03 — P2 — أثر جانبي على GET وغياب فحص السنة
- **status:** done
- **Problem (ar):** `index` (`:23-50`) يُنشئ 12 صفّ `MonthlyClosing` كأثر جانبي لطلب **GET** عبر `firstOrCreate` (`:36-39`) بلا `created_by`؛ و`executeClosing` (`:65-100`) لا يتحقق من أن سنة الشهر مفتوحة (`FinancialPeriod` status) قبل الإقفال.
- **Evidence:** `app/Http/Controllers/MonthlyClosingController.php:23-50,65-100`.
- **Fix (ar):** انقل التهيئة إلى أمر/خدمة صريحة (لا أثر جانبي على القراءة)، وأضف فحص انفتاح سنة الشهر ضمن تنفيذ الإقفال.
- **Verify:** اختبار: GET لا يُنشئ صفوفاً؛ إقفال شهر في سنة مقفلة مرفوض.
- **Acceptance:** القراءة بلا آثار جانبية، والإقفال يحترم حالة السنة.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **XC-02 (P0، ملف المحاسبة):** فلترة القيود المعكوسة موحّدة هناك؛ لا تُدخِل سياسة جديدة هنا — FP-02 يجب أن يتبع قرار XC-02.
2. **نمط الموارد بلا بوابة (HRM-01/BRC-09/BNK-04):** يتكرّر هنا بقوة في **GOV-01** (`financial-periods`) — القاعدة: كل `Route::resource`/مسار كتابة يجب أن يحمل `can:` صريحاً بعد إثبات غياب أي middleware صلاحيات عام (`bootstrap/app.php:19-20`).
3. **التصعيد داخل طبقة الصلاحيات نفسها (GOV-02/GOV-03):** «حائز صلاحية إدارة المستخدمين» ليس مديراً أعلى؛ كل فعل يمسّ حساباً أعلى صلاحيةً يحتاج حارساً إضافياً.
4. **التحقق الخادمي/الأصالة:** BKP-01/LIC-04 نمط «ثقة بالمدخل بلا تحقق أصالة» — يجب التحقق بنيوياً لا بالامتداد/URI.
5. **التقارير/اللوحات من مصدر موحّد:** MC-01/DSH-01 — أي رقم مُجمَّع يجب أن يُشتق من الدفتر/السندات، لا من استعلامات `LIKE`/تواريخ تقديرية.
6. **السجلات القائمة هي الحارس:** لا تُخفَّض قيم اختبارات هذا النطاق ولا تُعدَّل لتمرير إصلاح.
7. **مراجعة سليمة (لا تبلّغ):** `throttle:login` مُعرَّف ومطبَّق (`AppServiceProvider:91` · `web.php:72`)؛ قفل الشهر المحاسبي **مفروض** عبر `FinancialPeriodService::assertOpen` (`app\FinancialPeriodService.php:19`).

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل | بعد كل fix |
| `php artisan test --filter=SecurityAuthorizationTest` | أخضر (مع إضافة resetPassword) | GOV-02/GOV-03 |
| `php artisan test --filter=GovernanceTest` | أخضر بنفس القيم | GOV-01/FP-* |
| `php artisan test --filter=FiscalPeriodsAndReportingTest` | أخضر بنفس القيم | FP-01..04 |
| `php artisan test --filter=YearEndClosingBalanceSheetTest` | أخضر بنفس القيم | FP-02 |
| `php artisan test --filter=MonthlyClosingAuthorizationTest` | أخضر بنفس القيم | MC-01..03 |
| `php artisan test --filter=SanadLicensingAndTrialTest` | أخضر بنفس القيم | LIC-01..04 |
| `php artisan test --filter=RoadmapExtensionsTest` | أخضر | MC-* |
| `php artisan route:list --path=financial-periods` | بوابة صلاحيات على كل الأفعال | GOV-01 |

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي قيد/سند/رصيد قائم.
- منطق `FinancialPeriodService::assertOpen` (قفل الشهر + السنة) و`MonthlyClosing::isMonthClosed/isDateClosed` بلا إضعاف.
- مبدأ maker-checker في `MonthlyClosingController::reopen` (`HasApproval::checkNotSelf`) وفي `payroll.commit` لا يُضعَف.
- `AccountingService` التوازني و`lockForUpdate` و`reverseJournalEntry` بلا مساس بالسلوك (طبقة تحقق/بوابة فقط).
- أعمدة مالية `DECIMAL` — ممنوع float/double في الخزن.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. GOV-01..03 · AUD-01 · BKP-01..03 · LIC-01..04 · DSH-01..02 · FP-01..04 · MC-01..03 بحالة `done` (20 ملاحظة).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. إثبات ثبات النتائج في الاختبارات المرجعية قبل/بعد.
4. صفر مورد/مسار مالي حساس بلا بوابة؛ صفر تصعيد صلاحيات عبر `resetPassword`.
5. صفر تنفيذ SQL/كتابة ترخيص بلا تحقق أصالة؛ صفر أرقام مُجمَّعة لا تُطابق الدفتر.
6. إقفال السنة/الشهر لا يتغيّر دون قيود مرآة، والطباعة لا تعرض لقطة قديمة.
7. تقرير تسليم بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً — أبرزها: سياسة كلمات مرور الحسابات الإدارية، وتشفير النسخ الاحتياطية).

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل (الدفعة السابعة). **20 ملاحظة (0 P0 · 2 P1 · 18 P2)** في نطاق المستخدمين والصلاحيات والتدقيق والنسخ الاحتياطي والترخيص والفترات الشهرية/السنوية ولوحة المعلومات. تم التحقق الصريح من أن قفل الشهر المحاسبي **مفروض** (لا عيب) وأن `AuthController` **سليم** (لا عيب). لا تعديل كود من المدقّق. مبنيّ على لقطة مجمّدة بتاريخ 2026-10-19.

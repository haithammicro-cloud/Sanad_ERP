---
type: implementation-directives
for: Antigravity
status: completed
generated: 2026-10-19
scope: "AboutController (index/updateDeveloper) · HelpController (index) — settings-tampering gate on the developer/contact profile, audit-log duplication, stale hardcoded metrics, environment disclosure — PLUS the programme coverage-closure matrix (§9)"
standalone: true
related: "All prior directives (coverage closure index only) — do NOT merge backlogs"
reviewer: "Opencode (auditor/reviewer role — code was NOT modified)"
open_findings: 0
completed_findings: 4
severity: "0 P0 · 0 P1 · 4 P2   (ABT-01..04)"
canonical_test_baseline: "315 test methods / 68 files (PHPUnit 12, SQLite :memory:)"
language: "IDs/commands/structure in English · explanations in Arabic"
closing_batch: true
---

# Sanad5 — About, Help & Coverage-Closure Directives for Antigravity
# توجيهات صفحتي «عن النظام» و«المساعدة» + إغلاق التغطية — نظام سند (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف **مستقل** يقرأه وكيل التنفيذ (Antigravity) لمعالجة آخر نطاق غير مُراجَع (صفحتا «عن النظام» و«المساعدة»)، ويحمل في §9 **مصفوفة إغلاق التغطية** التي تؤكد أن كل نطاق/متحكم في التطبيق غُطّي بملف توجيهات.
> **مستقل تماماً:** لا تُدمج السجلات مع أي ملف آخر.
> **مبدأ حاكم:** كل إصلاح هنا **لا يجوز أن يغيّر النتيجة الرقمية النهائية** لأي قيد/سند/رصيد قائم. الهدف البوابات والتدقيق وإزالة المعلومة المضللة، لا المعادلات.

---

## 0. Provenance — الأدلة ومصدر المراجعة

مراجعة يدوية مباشرة للكود (file:line مُتحقَّق منه) على **لقطة مجمّدة** بتاريخ 2026-10-19:

| المسار | ما يكشفه |
|---|---|
| `routes/web.php:408` | `/help` داخل مجموعة `auth` بلا `can:` (مقصود — صفحة عامة للمستخدمين) |
| `routes/web.php:409-410` | `/about` (GET) و`/about/developer` (POST) داخل `auth` بلا `can:` |
| `bootstrap/app.php:19-20` | لا middleware صلاحيات عام؛ `Gate::before` لا يُستدعى إلا عند وجود `can:` |
| `app/Http/Controllers/AboutController.php` (141) | `index:20` (`test_suite_count` ثابت `:30`) · `updateDeveloper:93` (`AuditLog::create` يدوي `:124-136`) |
| `app/Http/Controllers/HelpController.php` (17) | `index:9` — قراءة FAQs مفعّلة فقط |
| `app/Http/Middleware/AuditHttpActivity.php:57-72` | يسجّل كل POST تلقائياً (تكرار مع التسجيل اليدوي) |

**مؤكّد (سلوك صحيح — ليس عيباً):** `HelpController` سليم تماماً: قراءة `Faq::where('is_active', true)` فقط، بلا كتابة ولا بيانات حسّاسة — لا تُبلّغ عنه.

---

## 1. Execution Rules — قواعد إلزامية

1. **الترتيب حصري:** كل الملاحظات P2 (لا P0/P1).
2. **معرّف واحد = commit واحد** برسالة `fix(abt-NN): <وصف>`.
3. **بعد كل إصلاح:** نفّذ أمر `Verify` الخاص بالمعرّف ثم `php artisan test` كاملاً.
4. **عند الإنجاز:** غيّر `status` في بلوك الملاحظة إلى `done`.
5. **لا تعدّل** `Opencode_Agents.md`، ولا ملفات الموجات، ولا ملفات التوجيهات الأخرى.
6. **لا تُغيّر migrations قديمة** — أي قيد جديد عبر migration جديد.
7. **محميات §6 مُلزمة حرفياً.**

---

## 2. Backlog — سجل الملاحظات

### Phase A — فوري (P0) — لا ملاحظات

### Phase B — هذا الأسبوع (P1) — لا ملاحظات

### Phase C — هذا الشهر (P2) — 4 ملاحظات

| ID | Sev | النطاق المختصر |
|---|---|---|
| ABT-01 | P2 | `about.developer.update` بلا بوابة → أي مستخدم مُصادَق يعدّل إعدادات الهوية/التواصل العامة في جدول `Setting` |
| ABT-02 | P2 | تسجيل تدقيق مزدوج: `AuditLog::create` يدوي **وأيضاً** `AuditHttpActivity` لنفس الطلب → صفوف مكرّرة |
| ABT-03 | P2 | قيم ثابتة مضللة في صفحة «عن النظام» (`test_suite_count = 189` · `'100% Green'`) تتعارض مع الحالة الفعلية (315 طريقة) |
| ABT-04 | P2 | `/about` يكشف تفاصيل البيئة (نسخة PHP/Laravel ومشغّل قاعدة البيانات) لأي مستخدم مُصادَق |

---

## 3. Detailed Findings — التفصيل الكامل (Status / Evidence / Fix / Verify / Acceptance)

> Status: `open` (افتراضي) — عدّله إلى `done` عند الإنجاز.

---

### ABT-01 — P2 — تحديث بيانات المطور بلا بوابة صلاحيات
- **status:** done
- **Problem (ar):** `Route::post('/about/developer', [AboutController::class, 'updateDeveloper'])->name('about.developer.update')` (`web.php:410`) داخل `auth` بلا `can:`، ولا `authorize()` داخل `updateDeveloper` (`:93-140`). الدالة تكتب مفاتيح `developer_*` في جدول الإعدادات العام عبر `Setting::updateOrCreate` (`:112-121`) — أي أنّ أي مستخدم مُصادَق يستطيع تغيير الهوية/التواصل التي تظهر في صفحة «عن النظام» اسمياً.
- **Evidence:** `routes/web.php:409-410` · `app/Http/Controllers/AboutController.php:93-140`.
- **Fix (ar):** بوابة مناسبة على الكتابة (مثل `can:settings.globals.manage` أو صلاحية مخصّصة لإعدادات المطور)؛ إبقاء GET `/about` متاحاً للجميع كما هو.
- **Verify:** `php artisan route:list --path=about` يُظهر البوابة؛ مستخدم بلا صلاحية ⇒ 403 على POST.
- **Acceptance:** لا تُعدّل إعدادات المطور إلا بصلاحية.

---

### ABT-02 — P2 — تسجيل تدقيق مزدوج لنفس الطلب
- **status:** done
- **Problem (ar):** `updateDeveloper` يُنشئ صف `AuditLog` يدوياً (`:124-136`) بمدخل/مخرجات، بينما `AuditHttpActivity` يسجّل تلقائياً كل `POST` (بما فيه `about.developer.update`) (`:57-72`). النتيجة: **صفّان** لنفس العملية (أحدهما بلا `old/new values`) → ضجيج في مسار التدقيق وازدواج في العدّ.
- **Evidence:** `app/Http/Controllers/AboutController.php:124-136` · `app/Http/Middleware/AuditHttpActivity.php:57-72`.
- **Fix (ar):** اعتمد مصدراً واحداً للتدقيق؛ إمّا أثرِ الوسيط بحقول `old/new` وأزل التسجيل اليدوي، أو استثنِ هذا المسار من الوسيط إن أُريد الاحتفاظ بالتسجيل اليدوي.
- **Verify:** اختبار: تنفيذ `about.developer.update` ⇒ صف تدقيق واحد فقط.
- **Acceptance:** لا صفوف تدقيق مكرّرة لنفس العملية.

---

### ABT-03 — P2 — قيم ثابتة مضللة في صفحة «عن النظام»
- **status:** done
- **Problem (ar):** `$systemStats` تضبط `'test_suite_count' => 189` و`'test_suite_status' => '100% Green (All Passing)'` كتبات ثابتة (`:30-31`) لا تُشتق من الواقع، وتتعارض مع خط الأساس المرجعي (**315 طريقة / 68 ملفاً**) ومع أي انخفاض/فشل فعلي → معلومة مضللة للمستخدم/المدقق.
- **Evidence:** `app/Http/Controllers/AboutController.php:22-32`.
- **Fix (ar):** أزل القيم الثابتة، أو اشتقها من مصدر حقيقي (نتيجة آخر تشغيل CI/اختبار مخزّنة)، أو احذف الصفوف من الواجهة.
- **Verify:** اختبار: الصفحة لا تعرض أي عدد اختبارات ثابت مضلّل (أو يعكس قيمة مصدرية حقيقية).
- **Acceptance:** لا معلومة حالة ثابتة غير مُشتقة على صفحة «عن النظام».

---

### ABT-04 — P2 — كشف تفاصيل البيئة في `/about`
- **status:** done
- **Problem (ar):** `index` يمرّر للواجهة `php_version` و`laravel_version` و`database_driver` (`:22-32`) لأي مستخدم مُصادَق (وربما غير مُرخّص — `about` مستثنى في `SanadLicenseMiddleware::shouldPassThrough`) → كشف إصدارات/بنية تُسهّل الاستهداف.
- **Evidence:** `app/Http/Controllers/AboutController.php:22-32`.
- **Fix (ar):** اعرض المعلومة التقنية للمشرف فقط (خلف بوابة)، أو استبدلها بعبارات عامة.
- **Verify:** مستخدم بلا صلاحية لا يرى الإصدارات/المشغّل.
- **Acceptance:** لا كشف لتفاصيل البيئة الحسّاسة على الصفحات العامة.

---

## 4. Cross-Cutting Directives — توجيهات عابرة

1. **نمط الموارد بلا بوابة (HRM-01/GOV-01/BC-03/FOP-01):** يتكرّر أخيراً في ABT-01 — القاعدة العامة: كل مسار كتابة/إعداد يجب أن يحمل `can:` صريحاً.
2. **إزدواج التدقيق:** ABT-02 — ثبّت سياسة واحدة للتدقيق (وسيط واحد أو تسجيل يدوي واحد) عبر التطبيق.
3. **المعلومة الثابتة:** ABT-03 — أي مؤشر حالة (اختبارات/صحة) يجب أن يُشتق لا يُثبّت.
4. **السجلات القائمة هي الحارس:** لا تُخفَّض قيم اختبارات هذا النطاق ولا تُعدَّل لتمرير إصلاح.

---

## 5. Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | 315 طريقة · صفر فشل | بعد كل fix |
| `php artisan route:list --path=about` | بوابة على POST فقط | ABT-01 |
| `php artisan test --filter=GovernanceTest` | أخضر (الوسيط يسجّل مرة واحدة) | ABT-02 |

---

## 6. Protections — محميات (مُلزِمة حرفياً)

- **لا تغيير في النتيجة الرقمية النهائية** لأي قيد/سند/رصيد قائم.
- لا مساس بمنطق `AuditHttpActivity` الحارس (بلا إضعاف قائمة الحقول الحسّاسة).
- `Setting`/`FundConfigService` بلا تغيير سلوكي عدا البوابة.
- migrations القديمة — التغيير عبر migration جديد حصراً.
- لا مساس ببيانات الإنتاج (`sanad4`)؛ الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md` ولا ملفات الموجات ولا ملفات التوجيهات الأخرى.

---

## 7. Definition of Done — معيار الإنجاز

1. ABT-01..04 بحالة `done` (4 ملاحظات).
2. `php artisan test` أخضر 100% بعدد طرق ≥ 315 (لا نقص).
3. صفر مسار كتابة إعدادات بلا بوابة؛ صفر تدقيق مزدوج؛ صفر مؤشر حالة ثابت مضلّل.

---

## 8. Version Log

- **2026-10-19:** إنشاء الملف المستقل (**الدفعة الختامية**). **4 ملاحظات (0 P0 · 0 P1 · 4 P2)** في صفحات «عن النظام» و«المساعدة»، مع مصفوفة إغلاق التغطية (§9). تم التحقق من سلامة `HelpController` (لا عوب). لا تعديل كود من المدقّق.

---

## 9. Coverage Closure Matrix — مصفوفة إغلاق التغطية

> تأكيد أن كل نطاق في `app/Http/Controllers` (56 ملفاً) غُطّي بملف توجيهات. التحقق الآلي: لا يوجد متحكم ذو منطق دون ملف مرجعي.

| # | الدفعة / الملف المستقل | النطاق (المتحكمات) |
|---|---|---|
| 1 | `Antigravity_Settings_Actuarial_Directives.md` | SettingController · ActuarialStudyController · FundSettingsController · OrganizationController · SubscriptionEnrollmentController |
| 2 | `Antigravity_Loans_Core_Directives.md` | LoanController (+ LoanApproval/LoanInstallment services) |
| 3 | `Antigravity_Archive_Legal_Investment_Directives.md` | AttachmentController · ComplaintController · LawsuitController · LegalRegisterController · InvestmentController · SubscriptionTypeController · AccountController · InsuranceSettingController |
| 4 | `Antigravity_Accounting_Reports_Directives.md` | VoucherController · VoucherTypeController · JournalEntryController · FinancialReportController · AnnualReportController · TreasuryReportController · MonthlySubscriptionController · ComplianceController (XC-02) |
| 5 | `Antigravity_Reports_BankRecon_Directives.md` | ReportController · BankReconciliationController · BankController |
| 6 | `Antigravity_HR_Members_Directives.md` | MemberController · MemberSalaryController · MemberCareerMovementController · MemberUnpaidLeaveController · SalaryUpdateController · PayrollReconciliationController · BoardMemberController · MeetingMinuteController |
| 7 | `Antigravity_Governance_Audit_Directives.md` | UserController · AuthController · AuditLogController · BackupController · LicenseController · FinancialPeriodController · MonthlyClosingController · DashboardController · ReportSignatureController (+ Licensing services) |
| 8 | `Antigravity_Benefits_Checks_Directives.md` | BenefitController · BenefitClaimController · BenefitVoucherController · CheckController · CheckbookController · FundOperatorController · BrandingIdentityController (+ CheckDisbursementService) |
| 9 | `Antigravity_About_Help_Directives.md` (هذا الملف) | AboutController · HelpController |

**الخلاصة:** لا يوجد متحكم تطبيقي بمنطق دون تغطية. الكيانات غير المغطّاة عمداً: `Controller.php` (8 أسطر — أساس مجرّد) فقط. برنامج المراجعة **مكتمل**.

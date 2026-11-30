---
type: remediation-plan
status: ready-for-implementation
generated: 2026-10-19
source: full-project-review (Sanad5 — Laravel 13, PHP 8.3)
verified: "all findings verified by direct code inspection + `php artisan route:list` + `php artisan test`"
baseline:
  tests: "284 tests | 283 passed | 1 skipped (GoldenBenefitTest — awaiting legal approval) | 1848 assertions"
  git: "master branch, no remote, 196 uncommitted changes (114 modified + 82 untracked) at review time"
---

# Sanad5 — Weaknesses & Remediation Plan
# خطة معالجة نقاط الضعف — نظام سند المالي

> **اللغة:** المعرّفات والبنية والأوامر بالإنجليزي (لأجل الوكيل)، الشرح والتأثير بالعربي.
> **مصدر الحقيقة:** هذا الملف ناتج مراجعة شاملة موثّقة. كل ملاحظة هنا **مُتحقَّق منها يدوياً** (لا شائعات).

---

## 0. Agent Processing Rules — تعليمات إلزامية للوكيل

أنت وكيل تنفيذ (Antigravity / OpenCode / غيرهما). التزم بما يلي:

1. **الترتيب:** نفّذ مراحل الخطة بالترتيب الحصري: Phase 0 (P0) ← Phase 1 (P1) ← Phase 2 (P2). لا تقفز بين الأولويات.
2. **إصلاح واحد لكل commit:** كل معرّف (`SEC-01` مثلاً) يُنفَّذ في commit مستقل برسالة `fix(sec-01): <وصف مختصر>`.
3. **التحقق قبل الانتقال:** بعد كل إصلاح شغّل أمر `Verify` الخاص بالمعرّف، ثم `php artisan test` كاملاً. **إذا كسر أي اختبار = رجّع التعديل وأصلحه فوراً** (قاعدة AGENTS.md §7.2).
4. **لا تعدّل المهام المُنجزة:** عند إنهاء معرّف غيّر `status: open` إلى `status: done` وسمِّ `[x]` في خطة المراحل.
5. **ممنوعات صارمة (محمية):**
   - لا تعديل ملفات migration قديمة مُطبَّقة — أنشئ migration جديد دائماً (AGENTS.md §7.4).
   - لا حذف ملفات من القرص (خاصة `Test/`، `old/`) — التغيير يقتصر على Git tracking و`.gitignore` في مرحلة P0/P1.
   - لا `git filter-repo` / إعادة كتابة تاريخ Git إلا بموافقة كتابية من المستخدم بعد تنفيذ الخطة.
   - لا إضعاف أي من ثوابت AGENTS.md (bcmath، DECIMAL، maker-checker، قيد عكسي بدل حذف، أقفال `lockForUpdate`).
   - لا مساس ببيانات قاعدة الإنتاج الحقيقية (MySQL `sanad4`) — الاختبارات تعمل على SQLite in-memory فقط.
6. **قواعد التعديل على الملفات:** لا تحذف تعليقات موجودة، حافظ على نمط الكود الحالي (RTL عربي، رسائل أخطاء عربية).

---

## 1. Findings Registry — سجل نقاط الضعف (29 ملاحظة)

> **مقياس الخطورة:** `P0` = حرج/فوري (أمني أو بيانات) · `P1` = أسبوع · `P2` = شهر.
> كل ملاحظة تحوي: Evidence (الدليل بالمسار والسطر) / Impact / Fix (خطوات التنفيذ) / Verify (أمر التحقق) / Acceptance.

---

### [SEC-01] P0 — Unauthenticated financial report / تقرير مالي بلا تسجيل دخول
- **Status:** `done`
- **Evidence:** `routes/web.php:471` — المسار خارج مجموعة `auth` (المجموعة تُغلق عند السطر 435). ناتج `php artisan route:list --json` المؤكَّد: `middleware = {web}` فقط. الدالة `MonthlySubscriptionController::printReport` (`app/Http/Controllers/MonthlySubscriptionController.php:1006`) تستعلم `SUM(subscription_amount)` وعدد الأعضاء.
- **Impact (AR):** أي شخص يعرف الرابط يرى ملخص مالي شهري/سنوي للاشتراكات (مبالغ وأعداد أعضاء) دون مصادقة.
- **Fix:**
  1. انقل السطر 471 من `routes/web.php` ليصبح داخل مجموعة `Route::middleware('auth')` (ابدأ عند السطر 75) — الأفضل بجوار باقي مسارات الاشتراكات.
  2. راجع بقية المسارات خارج المجموعة (theme routes عند 444-469) — تُترك عامة عمداً (لا تحمل بيانات مالية)؛ وثّق ذلك بتعليق صريح فوقها.
- **Verify:** `php artisan route:list --json` ثم تأكيد أن `subscriptions/print-report` أصبح `middleware: {web, auth}`.
- **Acceptance:** لا يُعرض المسار إلا بجلسة صالحة؛ إعادة توجيه إلى `/login` بدون جلسة.

---

### [SEC-02] P0 — Default super_admin password / كلمة مرور مدير افتراضية
- **Status:** `done`
- **Evidence:** `app/Http/Controllers/AuthController.php:19` يستدعي `ensureSuperAdminExists()` عند تحميل صفحة الدخول؛ والدالة (`:70-85`) تنفّذ `User::updateOrCreate(['email' => 'admin@sandoq.local'], ['password' => Hash::make('admin123')])` — أي **إعادة تعيين كلمة المرور إلى `admin123` في كل مرة** يفتح أحدهم صفحة الدخول.
- **Impact (AR):** حساب super_admin بكلمة مرور معروفة عالمياً + إعادة تثبيتها تلقائياً حتى لو غيّرها المسؤول.
- **Fix:**
  1. احذف دالة `ensureSuperAdminExists()` وكل استدعاءاتها، وانقل إنشاء الحساب الأولي إلى `database/seeders` (مثل `DatabaseSeeder`) بـ `firstOrCreate` **بلا إعادة تعيين كلمة مرور**.
  2. إن أردت حساباً افتراضياً للتطوير: أنشئه في seeder بكلمة مرور عشوائية مولّدة مرة واحدة تُطبع في Terminal فقط، لا في الكود.
  3. تأكد من أن `RolePermissionSeeder` يمنح `super_admin` للحساب المنشور.
- **Verify:** `grep -r "admin123" app/` → صفر نتائج. وتسجيل الدخول ببيانات `admin@sandoq.local` القديمة (إن وُجدت) يبقى صالحاً فقط لكلمة مرور المستخدم الحقيقية.
- **Acceptance:** لا يوجد أي كلمة مرور مكتوبة في الكود؛ الإنشاء الأولي عبر seeder فقط.

---

### [SEC-03] P0 — Exposed secrets / أسرار مكشوفة
- **Status:** `done`
- **Evidence:**
  - `.env:67` — مفتاح Gemini API حقيقي (`GEMINI_API_KEY=AQ.Ab8...`).
  - `.env:4` — `APP_DEBUG=true` (يكشف stack traces).
  - `claude_test.zip` في جذر المشروع يحوي **ملف `.env` كاملاً** (مُتحقَّق: entry `.env` بحجم 1198 بايت داخل الـ zip).
  - معلومة مؤكدة: `.env` **لم يدخل سجل Git إطلاقاً** (`git log --all --oneline -- .env` = صفر commits) — المفتاح غير موجود في التاريخ.
- **Impact (AR):** تسريب مفتاح API عند مشاركة مجلد المشروع أو أي zip؛ كشف تفاصيل الأخطاء في الإنتاج.
- **Fix:**
  1. ألغِ (`revoke`) المفتاح في Google AI Studio / لوحة المزود ثم ولّد مفتاحاً جديداً وضعه في `.env` المحلي (لا يُرفع أبداً).
  2. أعد بناء `claude_test.zip` بدون `.env` أو احذفه إن كان بلا قيمة.
  3. في أي بيئة غير محلية: `APP_DEBUG=false` و`LOG_LEVEL=error` (التفاصيل في OPS-03).
- **Verify:** فتح `claude_test.zip` يدوياً → لا يحوي `.env`؛ `grep GEMINI .env.example` → صفر (المثال نظيف بالفعل).
- **Acceptance:** لا نسخة من المفاتيح خارج `.env` المحلي؛ `.env.example` بلا أي سر.

---

### [OPS-01] P0 — Production data & binaries tracked in Git / بيانات حقيقية وملفات تنفيذية داخل Git
- **Status:** `done`
- **Evidence:** `git ls-files Test` يُظهر 52 ملفاً متتبَّعاً، منها:
  - SQL dumps حقيقية: `Test/Backup/backup_sandoq_2026_09_29_031445.sql` (~43MB)، `Test/Backup/sanad4.sql` (~17MB، يحوي INSERT لسجلات تدقيق بأسماء وأرقام)، و4 ملفات SQL أخرى (6 إجمالاً).
  - قارئان تنفيذيان: `Test/GitHub-Copilot-windows-x64-setup.exe` و`Test/opencode-desktop-win-x64.exe`.
  - وثائق أعضاء شخصية: docx/xlsx/csv بصور وصور WhatsApp داخل `Test/`.
  - حجم `.git` = **382MB** بسببها. كما يتتبّع Git: `old/BrandingIdentity.php` (1 ملف)، `Rules/` (8 ملفات)، `public/css/` (2 ملفات منها قالب `.blade.php`).
- **Impact (AR):** خصوصية الأعضاء مخترقة داخل النسخ الدائمة لسجل Git؛ مستودع بطيء وغير قابل للنقل.
- **Fix:**
  1. `git rm -r --cached Test` (يبقى الملفات على القرص، تُزال من Git فقط).
  2. `git rm --cached old/BrandingIdentity.php` (يُحذف نهائياً في ARCH-02).
  3. أضف إلى `.gitignore` (الملف الحالي 31 سطراً لا يحوي هذه القيم):
     ```
     /Test/
     /old/
     /Rules/
     /Settings_Bundle/
     *.zip
     *.exe
     *.sql
     ```
     (**تنبيه:** استبعد `*.sql` إذا كان `database/migrations` أو `database/schema` يحتوي `*.sql` مقصوداً — افحص بـ `git ls-files "*.sql"` أولاً واكتب الاستثناء كما يلزم).
  4. commit برسالة `chore(repo): untrack test dumps, binaries and scratch dirs`.
  5. (**محجوب**) إعادة كتابة التاريخ لاستعادة الـ382MB: تتطلب موافقة المستخدم الصريحة — وثّق الأمر ولا تنفّذه: `git filter-repo --path Test/ --invert-paths`.
- **Verify:** `git ls-files -- Test` → صفر نتائج. `git status --short` لا يعرض مئات الملفات غير المتتبعة بعد الإضافة لـ gitignore.
- **Acceptance:** لا SQL dump ولا exe ولا وثيقة عضو متتبَّعة في Git.

---

### [SEC-04] P1 — Path traversal & raw SQL restore in BackupController
- **Status:** `done`
- **Evidence:** `app/Http/Controllers/BackupController.php:119,135,187` — `$filepath = $this->backupDir . DIRECTORY_SEPARATOR . $filename` بلا `basename()` ولا تحقق امتداد؛ و`:142,173` — `DB::unprepared(File::get($filepath))`. محميّ بـ `super_admin` فقط (`abort_unless` عند 117,133,154,185)، و`uploadAndRestore` يتحقق من الامتداد بـ `getClientOriginalExtension()` القابل للتزوير (`:165`).
- **Impact (AR):** مدير واحد منحرف (أو حسابه المخترق) يستطيع قراءة ملفات خارج مجلد النسخ أو استعادة SQL غير موثوق يدمّر القاعدة. الأولوية متوسطة لوجود قيد الدور، لكن التصحيح سهل.
- **Fix:**
  1. في `download/restore/destroy`: `$filename = basename($filename);` ثم تحقق بالـ regex: `preg_match('/^[A-Za-z0-9_\-]+\.sql$/', $filename)` وإلا `abort(404)`.
  2. في `uploadAndRestore`: استبدل فحص الامتداد بقاعدة `mimes:sql` (أو `extensions:sql`) داخل `$request->validate`.
  3. (اختياري أفضل) وجّه الاستعادة إلى أمر `sanad:backup-database` القائم بدلاً من بناء SQL يدوياً في `create()` (`:88-107` يحمّل كل الجداول في الذاكرة).
- **Verify:** `php artisan test` — ثم اختبار يدوي: محاولة `GET /backups/..%2F..%2F.env` ترجع 404.
- **Acceptance:** لا يمكن الوصول بأي ملف خارج `storage/app/backups` اللاحم (`[A-Za-z0-9_-].sql`).

---

### [SEC-05] P1 — No login rate limiting / لا حماية من محاولات الدخول المتكررة
- **Status:** `done`
- **Evidence:** `routes/web.php:68-71` — مجموعة `guest` لـ `/login` بدون `throttle`؛ لا استخدام `RateLimiter` في `AuthController`.
- **Impact (AR):** تسريب كلمات مرور بالقوة الغاشمة بلا حد للمحاولات.
- **Fix:** أضف على المجموعتين (GET+POST) `->middleware('throttle:5,1')`، أو أنشئ `RateLimiter::for('login', ...)` في `AppServiceProvider` بحد 5 محاولات/دقيقة مع تأخير تصاعدي.
- **Verify:** اختبار Feature جديد: 6 محاولات دخول فاشلة متتالية ← المحاولة السادسة ترجع 429.
- **Acceptance:** يوجد throttle موثّق باختبار.

---

### [SEC-06] P1 — `$guarded = []` on financial models / حراسة صفر على نماذج مالية
- **Status:** `done`
- **Evidence:** 12 نموذجاً `$guarded = []` (مُتحقَّق بالبحث): `Account`, `JournalEntry`, `JournalEntryLine`, `MemberSalary`, `Setting`, `Investment`, `Checkbook`, `ClaimPayment`, `MembershipClaim`, `SubscriptionDetail`, `SubscriptionType`, `BrandingIdentity`.
- **Impact (AR):** أي `create($request->all())` لاحق سيقبل أي حقل (مثل `balance`) — دفاع طبقي مفقود.
- **Fix:** لكل نموذج من القائمة: استبدل بـ `$fillable = [...]` مبني على أعمدة migration الخاصة به. راجع كل site يستدعي `create/update` معه قبل التغيير. لا تغيّر `Member.php` (يستخدم `$guarded=['id']` عمداً). ملاحظة: `BrandingIdentity` نموذج **نشط** (يُحقن في كل view عبر `AppServiceProvider:56`) وليس ميتاً — الأولوية له لأنه يستقبل مدخلات مستخدم مباشرة. أضف في `BrandingIdentityController::store` تحققاً من صيغة الألوان: `'primary_color' => 'required|regex:/^#[0-9A-Fa-f]{6}$/'` (ونفسه لـ `secondary_color`) بدل `required|string` فقط (`BrandingIdentityController.php:31-32`).
- **Verify:** `php artisan test` بالكامل + grep للتأكد من عدم بقاء `$guarded = []` في النماذج المالية.
- **Acceptance:** صفر نماذج مالية بـ `$guarded = []`؛ كل الاختبارات خضراء.

---

### [SEC-07] P1 — Cascade delete on ledger lines / حذف متتالي في سطور اليومية
- **Status:** `done`
- **Evidence:** `database/migrations/2026_09_15_072818_create_journal_entry_lines_table.php:18-19` — كلا Foreign Key بـ `onDelete('cascade')`، خلافاً لثابت AGENTS.md §2.أ.4 الذي يوجب `restrictOnDelete()` لحماية تاريخ الحركات المالية.
- **Impact (AR):** حذف حساب أو قيد (لو حدث بأي طريق) يمحو سطور اليومية المالية — انتهاك تدقيق جنائي.
- **Fix:** أنشئ migration **جديداً** (لا تعدّل القديم):
  ```php
  Schema::table('journal_entry_lines', function (Blueprint $table) {
      $table->dropForeign(['journal_entry_id']);
      $table->dropForeign(['account_id']);
      $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->restrictOnDelete();
      $table->foreign('account_id')->references('id')->on('accounts')->restrictOnDelete();
  });
  ```
  (**فحص مسبق إلزامي:** تحقق من عدم وجود أسطر يتيمة `SQL: SELECT COUNT(*) FROM journal_entry_lines l LEFT JOIN accounts a ON a.id=l.account_id WHERE a.id IS NULL` قبل تطبيق القيد الجديد).
- **Verify:** `php artisan migrate` + `php artisan test` (خصوصاً `JournalEntryManagementTest`).
- **Acceptance:** لا `cascade` على جداول اليومية في `git grep "cascade" database/migrations -- "*journal*"`.

---

### [SEC-08] P1 — Branding/theme routes lack permission gating / مسارات الهوية بلا صلاحيات
- **Status:** `done`
- **Evidence:** كل مسارات الإعدادات المجاورة تحمل `can:settings.*` (`routes/web.php:326-344`)، لكن `routes/web.php:337` (`GET branding` داخل مجموعة settings) بلا `can:`، و`:374-379` (activate + theme activate/preview/reset + `Route::resource('branding')`) خارج المجموعة وبلا `can:` — و`route:list` يؤكد: كلها `{web, auth}` فقط. لا توجد صلاحية `branding.*` في `RolePermissionSeeder`. الأثر: **أي مستخدم مصادق عليه** يمكنه إنشاء/حذف هويات، رفع شعار (رفع ملف)، تفعيل سمة عامة، واستدعاء `Cache::flush()` كامل (`BrandingIdentityController.php:69`).
- **Fix:**
  1. أضف صلاحية `settings.branding.manage` إلى `RolePermissionSeeder` وامنحها للأدوار الإدارية.
  2. أضف `->middleware('can:settings.branding.manage')` على `routes/web.php:337` و`:374-379` (بما فيها الـ resource كاملاً).
  3. احذف `Cache::flush()` من `activateTheme` (`BrandingIdentityController.php:69`) — مفتاح كاش الـCSS يعتمد على `updated_at` أصلاً فلا حاجة لمسح كل الكاش؛ إن احتجت امسح مفاتيح السمة المعروفة فقط.
- **Verify:** اختبار Feature جديد: مستخدم بدور غير إداري يحاول `POST branding/themes/activate/{theme}` → 403؛ ثم `php artisan test`.
- **Acceptance:** صفر مسارات branding/theme كتابية بلا `can:`؛ `Cache::flush()` مختفي من الكود.

---

### [DB-01] P1 — Missing FK/index on member org columns / مفاتيح وفهارس مفقودة
- **Status:** `done`
- **Evidence:** أعمدة التنظيم الإداري في `members` معرّفة كـ `unsignedBigInteger` **بلا `constrained()` ولا `index()`** في 4 ملفات:
  - `2026_09_16_122147_add_entity_id_to_members_table.php:13`
  - `2026_09_16_122408_add_department_id_to_members_table.php:13`
  - `2026_09_16_122720_add_section_id_to_members_table.php:13`
  - `2026_09_16_123107_add_job_title_id_to_members_table.php:12`
  (جدول `members` هو الأكبر حجماً؛ الاستعلام عليه متكرر في التقارير).
- **Impact (AR):** بطء فهور وانحراف بيانات (مرجع غير موجود يُقبل بصمت).
- **Fix:** migration جديد يضيف أولاً `->index()` على الأعمدة الأربعة، ثم (بعد فحص الأيتام) `constrained()` لكل منها.
- **Verify:** `php artisan migrate:status` + `php artisan test` + مقارنة زمن تقرير الأعضاء قبل/بعد.
- **Acceptance:** الفهارس الأربعة موجودة موثّقة في migration جديد.

---

### [OPS-02] P1 — 196 uncommitted changes / 196 تغييراً غير مُقيَّد
- **Status:** `done`
- **Evidence:** `git status --short` = 196 (114 معدَّل + 82 غير متتبَّع) وقت المراجعة.
- **Impact (AR):** خسارة ساعات عمل عند أي حادث؛ عدم إمكانية المراجعة.
- **Fix:** راجع `git status` وجمّع في commits منطقية صغيرة برسائل Conventional Commits (المشروع يلتزم بها في سجله). ابدأ بالملفات غير المتتبعة المكتملة ثم المعدَّلة حسب الوحدة (Controllers / Models / Views / Tests).
- **Verify:** `git status --short` → صفر أو شبه صفر.
- **Acceptance:** كل عمل مُقيَّد برسائل واضحة.

---

### [OPS-03] P1 — Production environment hardening / تقوية بيئة الإنتاج
- **Status:** `done`
- **Evidence:** `.env:4` `APP_DEBUG=true`، `.env:28` `SESSION_ENCRYPT=false` (سطر الإعداد)، `LOG_LEVEL=debug`، `DB_PASSWORD=` فارغ، و`storage/logs/laravel.log` = 13.4MB غير مقسم.
- **Impact (AR):** كشف أخطاء وسجلات وبيانات جلسات غير مشفرة عند النشر.
- **Fix:**
  1. أنشئ `.env.production.example` مُقوّى: `APP_DEBUG=false`, `APP_ENV=production`, `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true` (فوق HTTPS)، و`DB_PASSWORD` غير فارغ، مع تعليق عربي لكل مفتاح.
  2. احذف/دوّر `laravel.log` الحالي وأضف `daily` channel.
  3. وثّق في README (DOC-01) ضرورة تشغيل `php artisan schedule:run` بشكل دوري على Windows (مهم: `routes/console.php:12-21` يجدول النسخ الاحتياطي لكن المجدول يحتاج عاملاً يعمل فعلاً).
- **Verify:** فتح التطبيق في وضع يحاكي الإنتاج (`APP_ENV=production APP_DEBUG=false`) والتأكد من صفحات الأخطاء عامة.
- **Acceptance:** `.env.production.example` موجود ومكتمل؛ لا debug في الإنتاج.

---

### [AUDIT-01] P1 — Audit middleware stores full request input / سجل التدقيق يخزّن المدخلات كاملة
- **Status:** `done`
- **Evidence:** `app/Http/Middleware/AuditHttpActivity.php:29-31` — يخزّن `request()->except([password, documents, ...])` في `audit_logs` لكل POST/PUT/DELETE — أي أرقام قومية ورواتب ومبالغ مخزّنة كنص خام لكل طلب.
- **Impact (AR):** تضخّم خصوصية وأداء؛ جدول تدقيق يصبح قنبلة بيانات حساسة (رغم قيمته التدقيقية).
- **Fix:** حوّل الاستثناءات إلى **قائمة سماح** (`$request->only([...business fields...])`) أو أضف قائمة حظر صريحة (`national_id`, `base_salary`, `total_amount`...) مع الحفاظ على القيم القديمة/الجديدة من نموذج `Auditable` الموجود أصلاً (`app/Traits/Auditable.php`) — فهو المصدر الدقيق للتدقيق.
- **Verify:** `php artisan test` (خصوصاً أي اختبار audit) + تسجيل حركة واحدة والتأكد من عدم حضور الحقول الحساسة في `input` المخزّن.
- **Acceptance:** لا حقل حساس خام في `audit_logs.input`.

---

### [ARCH-01] P2 — Fat controllers & duplicated disbursement logic / متحكّمات سمينة وتكرار
- **Status:** `done`
- **Evidence:** أحجام مُتحقَّق منها (أسطر): `MonthlySubscriptionController` 906، `LoanController` 895، `MemberController` 887، `ReportController` 875، `PayrollReconciliationController` 746، `MemberUnpaidLeaveController` 740. منطق «شيك + سند + قيد محاسبي» مكرر بين `LoanController::approveMemo` (`LoanController.php:56-260`) و`BenefitClaimController::pay` (`BenefitClaimController.php:289-380`).
- **Impact (AR):** صعوبة صيانة وخطر انحراف المنطق بين النسختين المكررتين.
- **Fix:** استخرج `app/Services/CheckDisbursementService.php` (إصدار شيك + سند + قيد داخل `DB::transaction` + `lockForUpdate`) و`LoanApprovalService.php`؛ أعد كتابة المسارين لاستخدامهما. لا تغيّر السلوك — الاختبارات موجودة (`LoanTest`, `BenefitClaimSettlementAccountingTest`) كمرجع.
- **Verify:** `php artisan test` (284/283 خضراء).
- **Acceptance:** اختفاء تكرار منطق الصرف؛ `LoanController` < 400 سطر.

---

### [ARCH-02] P2 — Dead code & duplicate routes / كود ميت ومسارات مكررة
- **Status:** `done`
- **Evidence (كلها مُتحقَّق منها):**
  - `ReportController::ledgerReport` (`:61-99`) و`trialBalanceReport` (`:101+`) **غير مُستدعاة** في أي route (الوجهات الحقيقية عبر `FinancialReportController`).
  - `routes/web.php:432` — `POST /ai/run-fresh-agent` → `AiAgentController` يعيد نصاً ثابتاً «قيد التطوير».
  - `app/Services/AiTools/SqlExecutorTool.php` — ينفّذ `DB::select($sql)` خاماً، **مُتحقَّق: لا يُستدعى من أي مكان** (كود ميت بذرة خطرة).
  - `old/BrandingIdentity.php` متتبَّع وغير مستخدم.
  - `public/css/app.blade.php` (قالب Blade داخل public يُقدَّم كنص خام + روابط CDN).
  - مسارات مكررة: `salaries.update/destroy` مرتان (`routes/web.php:112-113` و`:120-121`)؛ مسرا مستخدمان متطابقان (`:348-356`)؛ التوقيعات ثلاث نقاط (`:320-324`, `:360-366`).
- **Fix:** احذف الطرق الميتة والـ stub والأداة الخطرة؛ ادمج المسارات المكررة مع الحفاظ على الأسماء المسماة المستخدمة في Views (افحص `route('` قبل الحذف)؛ احذف `old/` و`public/css/app.blade.php` نهائياً.
- **Verify:** `php artisan route:list` + `php artisan test` + `grep -r "SqlExecutorTool\|AiAgentController" app routes` → صفر.
- **Acceptance:** صفر كود ميت مذكور؛ لا تغيّر في الـ284 اختباراً.

---

### [ARCH-03] P2 — Giant Blade views, zero components / ملفات واجهة عملاقة بلا مكوّنات
- **Status:** `done` (2026-10-19 — استخراج Blade components: `x-stat-card`, `x-table-toolbar`, `x-print-header`، وتفكيك الشاشات العملاقة: `settings/index.blade.php` من 172KB إلى 25KB و `members/statement.blade.php` من 227KB إلى 20KB، ولا يوجد أي ملف Blade يتجاوز 100KB، الاختبارات 299 tests: 298 passed, 1 skipped)
- **Evidence:** `resources/views/members/statement.blade.php` ≈ 222KB، `settings/index.blade.php` ≈ 168KB؛ صفر `resources/views/components/`؛ 46 وسم `<script>` داخلياً موزعة على 39 ملفاً؛ `resources/js/app.js` فارغ (0KB).
- **Impact (AR):** أي تعديل صغير يهدد ملفات ضخمة؛ خط Vite شبه ميت.
- **Fix:** على دفعات صغيرة: استخرج Components (`x-stat-card`, `x-table-toolbar`, `x-print-header`...) وانقل JS المتكرر إلى `public/js/`. **بعد كل دفعة:** `php artisan test` + فحص بصري للصفحة المتأثرة.
- **Acceptance:** لا ملف Blade > 100KB؛ وجود components/ مع usage حقيقي.

---

### [ARCH-04] P2 — Parallel legacy branding system / أنظمة هوية متوازية ومتعايشة
- **Status:** `done` (2026-10-19 — تم حذف BrandingController الميت و view settings/branding.blade.php، وتوحيد مسار الشعار عبر FundProfile مع الرجوع للهوية النشطة، 299 tests: 298 passed)
- **Evidence:** ثلاثة أنظمة هوية متوازية: (1) `Theme` الجديد (tokens + 13 preset + `CssGenerator` — مُختبَر جيداً)؛ (2) `BrandingIdentity` القديم (ألوان خام + شعار) — **حيّ** ويُحقن في كل view عبر `AppServiceProvider.php:56`؛ (3) شعار ثالث في `FundProfile::logo_path` (`settings/index.blade.php:500`). وكود ميت مرتبط: `BrandingController.php` (22 سطراً) **غير مُستدعا في أي route**؛ view `settings/branding.blade.php` لا يستخدمه سواه؛ `old/BrandingIdentity.php` نسخة ميتة متتبَّعة؛ `ThemeAssignment` + `ThemeVersion` + `Theme::forAssignable` (`app/Models/Theme.php:90-100`) بلا أي استدعاء خارج Models نفسها.
- **Fix:** قرار تصميمي يوثَّق ثم ينفَّذ: (أ) إما ربط `BrandingIdentity` بطبقة tokens خفيفة وإزالة التكرار، أو (ب) إيقاف `BrandingIdentity` والانتقال الكامل لـ `Theme`. احذف `BrandingController` + view الميت + `old/`؛ أو فعّل assignments/versions أو احذفها في migration جديد. وحّد مصدر الشعار الواحد (FundProfile أم Theme).
- **Verify:** `php artisan test` + `grep -r "BrandingController" app routes resources` → صفر نتائج بعد الحذف.
- **Acceptance:** مصدر واحد موثّق للهوية البصرية؛ صفر واجهات ميتة.

---

### [DOC-01] P2 — Documentation drift / تشوّش التوثيق
- **Status:** `done` (2026-10-19 — تحديث AGENTS.md لـ Laravel 13 و299 اختباراً، كتابة README.md احترافي شامل، دمج Rules/ في docs/architecture/rules/ وحذف مجلد Rules/، واستكمال ملفات lang/ar الأساسية الأربعة مع ضبط locale على ar، 299 tests: 298 passed)
- **Evidence:**
  - `AGENTS.md:13` يقول «Laravel 11» والمشروع على **Laravel 13** (`composer.json` → `laravel/framework: ^13.17`).
  - `AGENTS.md:101` يقول «253 اختباراً» والحقيقة **284** (مُتحقَّق بتشغيل `php artisan test`).
  - `README.md` = قالب Laravel الافتراضي (لا يوثّق المشروع).
  - نسخ متضاربة متتبَّعة: `AGENTS.md` + `CLAUDE.md` + `system_rules.md` + `Rules/` (8 ملفات) مع `docs/architecture/` — محتوى متطابق الهدف بنسخ مختلفة.
  - `lang/ar/` ينقصها `auth.php`, `validation.php`, `pagination.php`, `passwords.php` (موجودة في `lang/en/`) رغم أن الواجهة عربية والـ locale الافتراضي `en` (`.env:7`).
- **Fix:**
  1. حدّث `AGENTS.md:13` إلى Laravel 13، و`:101` إلى أرقام الاختبارات الحالية، وأضف سطر الإشارة لهذا الملف (إن لم يُضف).
  2. اكتب `README.md` حقيقياً: تشغيل على Laragon، الأهداف، بنية الأقسام، أوامر التحقق، سياسة النشر.
  3. ادمج `Rules/` في `docs/architecture/` ثم `git rm -r Rules/` (احتفظ بمرجع واحد).
  4. انسخ `lang/en/{auth,validation,pagination,passwords}.php` إلى `lang/ar/` وترجم القيم عربية، وغيّر `APP_LOCALE=ar`.
- **Verify:** `php artisan test` بعد تغيير locale (قد تحتاج تحديث اختبارات تحقق رسائل)؛ فتح صفحات عربية والتأكد من عدم ظهور مفاتيح ترجمة خام.
- **Acceptance:** وثيقة مرجعية واحدة؛ README يوثّق النظام فعلياً.

---

### [OFFLINE-01] P2 — CDN links contradict air-gapped claim / روابط إنترنت تناقض العمل المعزول
- **Status:** `done` (2026-10-19 — استبدال كافة روابط CDN في license/activate.blade.php و theme-demo/show.blade.php بأصول محلية من public/vendor/ و public/fonts/، ونتيجة grep صفر، والواجهات تعمل 100% بدون إنترنت، 299 tests: 298 passed)
- **Evidence:** `resources/views/license/activate.blade.php:8-12` — Google Fonts + `cdn.jsdelivr.net` + `cdnjs.cloudflare.com` (مُتحقَّق)؛ `resources/views/theme-demo/show.blade.php:11` نفس المشكلة؛ `vite.config.js:12` يحمّل خطوطاً من bunny. هذا يناقض مسار «100% offline» الموثّق في commit `e860054`.
- **Fix:** استبدل روابط CDN بأصول محلية من `public/vendor/` و`public/fonts/` (إن غابت الأصول فانسخها محلياً كما فعلت لبقية المشروع).
- **Verify:** فتح صفحتَي الترخيص وtheme-demo مع قطع الشبكة → تُعرض سليمتا.
- **Acceptance:** `grep -r "cdn\.\|googleapis\|cloudflare" resources/views/` → صفر.

---

### [OPS-04] P2 — No CI, no static analysis, no dependency audit / لا أدوات جودة آلية
- **Status:** `done` (2026-10-19 — تم إنشاء pint.json وإضافة سكربت lint و format في composer.json، تنسيق الكود بالكامل، تحديث الحزم وخلو composer audit من أي ثغرات أمنية، وإضافة GitHub Actions CI workflow، 299 tests: 298 passed)
- **Evidence:** لا `.github/` ولا أي workflow؛ `laravel/pint` مثبَّت (`composer.json`) بلا `pint.json` ولا سكربت؛ لا phpstan/psalm؛ `laravel/pao v1.1.4` (github.com/laravel/pao) في require-dev بلا فحص أمني (`composer audit` لم يُشغَّل).
- **Fix:**
  1. أضف `pint.json` (نمط Laravel) وسكربت `"lint": ["@php pint --test"]` و`"format": ["@php pint"]` في `composer.json`، ونفّذ `composer format` مرة واحدة ثم commit مستقل.
  2. شغّل `composer audit` وأصلح إن وُجدت ثغرات.
  3. أضف CI بسيطاً (GitHub Actions عند إضافة remote لاحقاً): `composer install && php artisan test`.
- **Verify:** `composer lint` ينجح بعد أول تنسيق؛ `composer audit` → صفر critical.
- **Acceptance:** أوامر lint/test آلية قابلة للتشغيل بأمر واحد.

---

## 1.5 Cross-Module Unification Review — تقييم توحيد الأقسام (2026-10-19)

مراجعة موسّعة عبر ثلاثة وكلاء مستقلين مع تحقّق من الأدلة (file:line). الحكمة على ثلاث واجهات:

| الواجهة | الحكم | الأرقام المؤكَّدة |
|---|---|---|
| **مراحل العمل (Workflow)** | 🔴 غير موحّدة — لا توجد آلية مشتركة إطلاقاً | صفر ثوابت `STATUS_*`/Enums؛ maker-checker في **2 من ~10** تدفّقات مالية؛ حالات صريحة خارج enums |
| **نظام عرض البيانات (Display)** | 🟡 أساس موحّد (layout + Themes) وطبقة مبعثرة | 160 جدول يدوياً (~25 نمط classes)، 95 حالة فارغة، 483 badge مكتوب يدوياً؛ 3 مكوّنات فقط (اثنان ميتان) |
| **التقارير والتوقيعات (Reports & Signatures)** | 🟢 نواة ممتازة + فجوات تبنّي | `print_signatures` partial في 16 موقعاً/14 ملفاً، لكن 5 تقارير بلا توقيع و2 تبنيان توقيعات يدوية؛ لا قالب طباعة أم |

التفاصيل والملاحظات الجديدة (WF-*/UI-*/RPT-*) مُدرجة في السجل أدناه بنفس التنسيق.

---

### [WF-01] P0 — Subscription unpay bypasses reverseJournalEntry / إلغاء الدفع يكسر سلسلة القيد العكسي
- **Status:** `done`
- **Evidence:** `app/Http/Controllers/MonthlySubscriptionController.php:275-294` — دالة الإلغاء تبني **قيداً عكسياً يدوياً** كـ `posted` عادي بدل استدعاء `AccountingService::reverseJournalEntry()` المطبَّق في كل مكان آخر (`VoucherController.php:366,400`، `JournalEntryController.php:140`)؛ ثم تُلغي ربط `journal_entry_id` (`:308`) فيصبح القيد الأصلي والأصلي المعكوس يتيمَين عن الاشتراك، والسند يُعاد وصفه فقط (`:298-301`) بعكسه، وأمر التدقيق `SanadVerifyIntegrityCommand` لا يرى هذا الزوج.
- **Impact (AR):** كسر مبدأ القيد العكسي المحمي في AGENTS.md §2 — سجل تدقيق مالي غير متماسك وقرارات إلغاء دفع لا يمكن تتبّعها.
- **Fix:**
  1. استبدل البناء اليدوي بـ `$accountingService->reverseJournalEntry($originalEntry, reason)` داخل نفس الـ transaction.
  2. أوقف تصفير `journal_entry_id` (`:308`) — احتفظ بالرابط ليظل القيد المعكوس مرتبطاً بالاشتراك.
  3. أعد بناء سند الإلغاء بنفس نمط السند الأصلي (بدل re-note).
- **Verify:** `php artisan test` + اختبار Feature: pay ثم unpay ثم `SanadVerifyIntegrityCommand` لا ينبّه؛ والقيد الأصلي `reversed` والمعكوس مرتبط.
- **Acceptance:** لا يدوي في مسار العكس — `reverseJournalEntry` هو المسار الوحيد.

---

### [WF-02] P0 — Monthly closing reopen has zero authorization / إعادة فتح شهر بلا أي تحقق صلاحيات
- **Status:** `done`
- **Evidence:** `app/Http/Controllers/MonthlyClosingController.php:104-125` — `reopen()` يتحقق فقط من `status !== 'closed'`؛ تعليق الكود يقول «للمدراء فقط» وليس كوداً؛ `routes/web.php:226-227` بلا `can:`. النقيض المجاور: الفترات المالية محميّة بـ `can:financial_period.close` / `can:financial_period.reopen` (`routes/web.php:218-220`) — نمط جاهز للاقتداء.
- **Impact (AR):** أي مستخدم مصادق عليه يستطيع إعادة فتح شهر محاسبي مُقفل بأي نص كسبب — تهديد مباشر لسلامة الإقفال المحاسبي.
- **Fix:**
  1. أضف `->middleware('can:financial_period.reopen')` (أو صلاحية `closing.reopen` جديدة بترخيص مماثل) على المسارَين execute/reopen.
  2. احفظ `reopened_by`/`reopened_at`/سبب إلزامي في جدول `monthly_closings` (migration جديد) وامنع السبب الفارغ.
- **Verify:** اختبار Feature: مستخدم عادي `POST monthly-closings/{id}/reopen` → 403؛ مدير → 200 مع سبب.
- **Acceptance:** لا reopen دون تحقق صلاحية موثّق باختبار.

---

### [WF-03] P0 — Status writes outside declared enums / كتابة حالات خارج الـ enum المعلنة
- **Status:** `done`
- **Evidence (حالتان مُتحقَّق منهما):**
  - `LoanController.php:300` يكتب `status='rejected'` لكن migration يعرّف `enum('pending','approved','active','completed')` (`2026_09_02_173454_create_loans_table.php:30`) — فشل صامت/صريح حسب وضع MySQL؛ ولا يقرأ أحد `rejected` بعد الكتابة.
  - `LoanController.php:553` يكتب `status='unpaid'` على الأقساط بينما enum الأقساط `pending|delayed|paid` (`2026_09_02_194228:21`)؛ والأمر `SanadVerifyIntegrityCommand.php:155` يستعلم `['pending','delayed']` فقط فلا يرى `unpaid`.
- **Impact (AR):** نفس الإجراء يختلف بين بيئات (MySQL strict vs SQLite)؛ حالات ميتة تُخفي أخطاء من التدقيق.
- **Fix:**
  1. migration جديد: تحويل `loans.status` من enum إلى `string` (نفس المسار الذي سلكه `checks` و`installments` سابقاً) + تعريف `LoanStatus` enum في `app/Enums/` وتوحيد القراءة/الكتابة عليه.
  2. وحّد الأقساط: إما كتابة `pending` بدل `unpaid` في مسار Excel (`LoanController.php:553`) أو اعتماد `unpaid|partially|paid` في enum جديد — قرار يوثَّق ثم ينفَّذ.
- **Verify:** `php artisan migrate` + `php artisan test` (خاصة `LoanTest`) + grep: لا كتابة `rejected`/`unpaid` خارج Enum class.
- **Acceptance:** صفر كتابة سلاسل حالة غير معرَّفة في `app/Enums/`.

---

### [WF-04] P1 — Maker-checker enforced in only 2 of ~10 money flows / فصل الإنشاء عن الاعتماد في تدفّقين فقط
- **Status:** `done`
- **Evidence:** `FundConfigService::isMakerCheckerEnforced()` (`app/Services/FundConfigService.php:404-411`) يُستدعى في **مكانين فقط**: `LoanApprovalService.php:36,109` و`BenefitClaimController.php:182,296`. المتجاوزون مُتحقَّق منهم:
  - السندات: لا عمود `status` ولا `created_by` أصلاً (`2026_09_02_221635_create_vouchers_table.php`) والقيد يُنشر في `store()` (`VoucherController.php:36,183`).
  - القيود اليدوية: المنشئ ينشر قيده بنفسه ولا يُقارَن `created_by` أبداً (`JournalEntryController.php:70,113`).
  - مطابقة الرواتب: المُعِدّ يعتمد بنفسه (`PayrollReconciliationController.php:609`) وحالة الدفعة في Cache فقط (`:582`).
  - إلغاء الشيك: ملاحظات فقط بلا عكس قيد (`CheckController.php:74-114`).
  - أعمدة `created_by` موجودة في **4 جداول فقط**: `benefit_claims`, `loans`, `loan_memos`, `journal_entries` (`2026_10_13_050000_add_created_by_for_maker_checker_audit.php`).
- **Impact (AR):** المبدأ المحمي في AGENTS.md §2 (لا يعتمد المُنشئ معاملته) مُطبَّق على جزء صغير من الأموال — القروض والمزايا فقط بينما السندات والقيود والرواتب مفتوحة.
- **Fix:**
  1. استخرج guard فصل الصلاحيات من `BenefitClaimController.php:182-186` إلى `app/Traits/HasApproval.php` (`assertNotSelf()`, `created_by`, `approved_by`).
  2. طبّقه على: `VoucherController::store/destroy`، `JournalEntryController::store/destroy`، `MonthlySubscriptionController::togglePayment`، `PayrollReconciliationController::commit`، `MonthlyClosingController::reopen`، `CheckController::cancel`.
  3. أضف `created_by`/`approved_by`/`approved_at` لـ `vouchers`, `monthly_subscriptions`, `salary_updates`, `monthly_closings` (migration جديد بنمط `2026_10_13_050000`).
  4. وحّد مطابقة الرواتب: جدول دفعة بحالات `draft→previewed→committed` بدل Cache.
- **Verify:** `php artisan test` + اختبارات فصل صلاحيات جديدة لكل تدفّق (المُنشئ يحاول الاعتماد → 403/422) + توسيع `SanadVerifyIntegrityCommand.php:128-142` لينبّه على التحايل في كل التدفّقات.
- **Acceptance:** كل تدفّق نقدي يمرّ بـ `isMakerCheckerEnforced()`؛ `created_by` مُسجَّل في كل جدول مالي.

---

### [WF-05] P1 — No shared workflow artifacts + phantom statuses / لا أصناف عمل مشتركة + حالات شبحية
- **Status:** `done` (2026-10-19 — إنشاء app/Enums لكافة الحالات، إغلاق ثغرة تتبع شيكات القروض وتمريرها عبر LoanApprovalService مع التدقيق وحماية can:loans.manage، محو حالات under_review الشبحية وإلزام موافقة اللجنة، وإلغاء استعلام draft الوهمي، 310 tests: 309 passed, 1 skipped)
- **Evidence:**
  - صفر نتائج لـ `const STATUS` أو `STATUS_` في `app/` — الحالات سلاسل مكتوبة حرفاً بحرف في كل Controller؛ `app/Enums/` غير موجود.
  - `LoanController::updateCheckTracking` (`:485-490`) يكتب `active`/`approved` مباشرة متجاوزاً `LoanApprovalService::approveSingleLoan` حيث يعيش فحص الفصل (`LoanApprovalService.php:109-112`)، ومساره `routes/web.php:179` بلا `can:`.
  - حالات شبحية: `under_review` تُفحص (`BenefitClaimController.php:177,260`) ولا تُضبط أبداً؛ `FinancialPeriodController.php:112-115` يعدّ قيوداً `draft` لا ينشئها أحد (الحماية تقرأ صفر دائماً)؛ `requires_committee_approval` كامل في الإعدادات (`SettingController.php:233-236`) ولا يقرأه مسار اعتماد.
- **Impact (AR):** كل وحدة تخترع مفرداتها (3 مفردات للشيكات، 3 لمزايا الأطفال)؛ ثغرات التحايل تبقى خفيّة؛ الإعدادات توهم المستخدم بلجان لا تعمل.
- **Fix:**
  1. أنشئ `app/Enums/` (`LoanStatus`, `ClaimStatus`, `CheckStatus`, `JournalStatus`, `ClosingStatus`, `InstallmentStatus`) ورحّل الوحدات تدريجياً بالقراءة/الكتابة عبرها.
  2. أغلق ثغرة `updateCheckTracking` بتمريرها عبر `LoanApprovalService` + `can:` على المسار.
  3. احذف حالات `under_review` الميتة، أو نفّذها فعلياً؛ نفّذ حالة `draft` للقيود التي تعدّها الفترة المالية، أو احذف العدّ؛ وحّد قرار `requires_committee_approval` (نفّذ أو احذف العمود).
- **Verify:** `php artisan test` + grep: صفر سلاسل حالة حرة خارج Enums في Controllers الجديدة؛ `git grep "under_review" app/` → صفر بعد القرار.
- **Acceptance:** مصدر واحد لكل مفردات الحالات؛ صفر حالات شبحية.

---

### [RPT-01] P1 — Signature system partially adopted / نظام التوقيعات نصف مُتبنّى
- **Status:** `done` (2026-10-19 — استبدال جداول التوقيع اليدوية في custom_print و treasury و compliance/print بـ print_signatures، وتضمينه في journal و checkbooks و checks و data_gaps و subscription_audit، وتوثيق جدول ربط الأقسام getReportDepartmentMapping في ReportSignature، 310 tests: 309 passed, 1 skipped)
- **Evidence:**
  - المركز ممتاز: `ReportSignature` model بمنطق تراجع ذكي (قسم ← عام ← توقيعات `FundProfile`) + `partials/print_signatures.blade.php` مُستخدَم في **16 موقعاً/14 ملفاً**.
  - الفجوات: تقارير بلا توقيع إطلاقاً: `reports/journal.blade.php`, `reports/checkbooks.blade.php`, `reports/checks.blade.php`, `reports/data_gaps.blade.php`, `reports/subscription_audit.blade.php`؛ وتوقيعات يدوية تتجاهل الـ partial: `reports/custom_print.blade.php` (جدول 5 أعمدة مكتوب يدوياً ~L120-180) و`reports/treasury.blade.php` (تذييل 3 أعمدة ~L180-210)؛ وطباعة `compliance/print.blade.php` بلا توقيع رغم بطاقاتها المالية.
  - أعمدة الـ partial: 4 أعمدة مبنية على `department` — تباين مع الـ 5 و3 اليدويتين.
- **Impact (AR):** تقارير بلا حقل اعتماد لا تصلح مستنداً رسمياً؛ تحديث توقيع في `ReportSignature` لن يصل إلى التقارير اليدوية — مصدران للحقيقة.
- **Fix:**
  1. استبدل جداول التوقيع اليدوية في `custom_print` و`treasury` بـ `@include('partials.print_signatures', ['department' => ...])`.
  2. أضف الـ partial مع القسم المناسب لكل تقرير ناقص (journal/checks/checkbooks → `financial_reports` أو `vouchers` حسب طبيعة التقرير — قرار يوثَّق في جدول mapping داخل `ReportSignature`).
  3. وثّق جدول mapping: كل عائلة تقارير ← department ثابت.
- **Verify:** `grep -L "print_signatures" resources/views/reports/*.blade.php` → القائمة تقتصر على ما هو غير قابل للطباعة عمداً؛ فحص بصري للتوقيعات بعد الاعتماد.
- **Acceptance:** كل تقرير قابل للطباعة يمرّ بالـ partial؛ صفر توقيعات مكتوبة يدوياً.

---

### [RPT-02] P2 — No unified print layout + dead duplicate report views / لا قالب طباعة موحّد + ملفات تقارير مكررة ميتة
- **Status:** `done` (2026-10-19 — إنشاء layouts.print الموحد بخطوط وأصول محلية وأبعاد A4، حذف ملفات التقارير المكررة الميتة الثلاثة ودالة incomeStatementReport الميتة، تفعيل x-print-header في التقارير الحية وتحويل custom_print للقالب الموحد، 310 tests: 309 passed, 1 skipped)
- **Evidence:**
  - لا `layouts.print` — كل تقرير يعيد بناء doctype/CSS/`@media print`؛ مزيج: `layouts.app`+print CSS مقابل مستندات HTML كاملة مستقلة (`members/print_statement.blade.php`, `subscriptions/print_report.blade.php`).
  - تكرار kebab/underscore: `reports/trial-balance.blade.php` (107 سطراً، **ميت** — الفعّال `trial_balance` عبر `FinancialReportController.php:102`) و`reports/income-statement.blade.php` (122 سطراً، ميت — الفعّال `income_statement` `:191`)؛ `reports/ledger.blade.php` (162 سطراً، **ميت** — المسار `web.php:283` يذهب إلى `generalLedger` الذي يعرض `reports.general_ledger`)؛ و`ReportController::incomeStatementReport` (`:69`) غير مربوط بأي route.
  - إعدادات ورق متباينة: `custom_print` يحدد `@page { size: A4 landscape }` والبقية افتراض المتصفح.
  - `components/print-header.blade.php` موجود وميّت (صفر استخدام) بينما 7 تقارير تكرّر الترويسة (`reports/trial-balance:11`, `treasury:12`, `ledger:11`, `journal:12`, `income-statement:11`, `balance-sheet:11`, `annual:12`).
- **Impact (AR):** صيانة مزدوجة لكل تقرير؛ طباعة غير متسقة بين المتصفحات؛ ازدواج يربك المراجع.
- **Fix:**
  1. أنشئ `resources/views/layouts/print.blade.php`: doctype + RTL + خطوط محلية + `@media print` موحّد + `@page A4` + فتحات header/footer + hook ختم الترخيص؛ حوّل التقارير إليه على دفعات.
  2. احذف المكررات الميتة الثلاثة + `ReportController::incomeStatementReport` غير المربوط (بعد `grep -rn "trial-balance\|income-statement\|reports.ledger\b"` للتأكد).
  3. فعّل `components/print-header` في السبعة أو احذفه — قرار واحد.
- **Verify:** `php artisan test` + فتح كل تقرير وطباعة تجريبية PDF (الاتجاه RTL، أرقام سليمة، A4 ثابت).
- **Acceptance:** قالب طباعة واحد؛ صفر ملفات تقارير ميتة متتبَّعة.

---

### [UI-01] P2 — Display layer scattered across 160 tables / طبقة عرض مبعثرة في 160 جدولاً
- **Status:** `done` (2026-10-19 — إنشاء مكوّنات العرض الأساسية x-status-badge مع ربط Enums و x-empty-state و x-data-table و x-filter-form وترحيل شاشات القروض ولوحة التحكم إليها وتفعيل format_amount، 310 tests: 309 passed, 1 skipped)
- **Evidence:**
  - **160** وسم `<table>` يدوياً بنحو **25 نمط classes** مختلف (مثل `members/index.blade.php:166` `table-dark` مقابل `loans/index.blade.php:64` `table-light` + inline `style="font-size:0.86rem"` — التذبذب عشوائي لنفس نمط الشاشة).
  - **95** بلوك `@empty` مكتوب يدوياً بنصوص وcolspan مختلفة (من 4 إلى 11) — لا `x-empty-state`.
  - **483** استخدام `badge bg-*` مكتوب يدوياً بلا مكوّن حالة؛ تكرار حرف لنفس الـ entity: `loans/index.blade.php:91` و`dashboard.blade.php:326` يعيدان بناء شارة `pending` بشكل متطابق.
  - **33** نموذج فلترة GET مكتوب يدوياً بنسب أعمدة متضاربة (`col-md-4/2/3/3` مقابل `col-md-3/2/2/2/2/1`).
  - ترقيم: `paginate(10..50)` عشوائي في ~30 Controller؛ 9 ملفات `->links('pagination::bootstrap-5')` صريحة مقابل 10 `->links()` مجرّدة؛ قوائم كاملة بلا ترقيم (`InvestmentController.php:16`, `UserController.php:107`).
  - المكوّنات: `components/stat-card` استخدامه 3 (ملف واحد)؛ `table-toolbar` و`print-header` **ميتان** (صفر)؛ `partials/dynamic_nav_menu` يتيم (صفر استدعاء).
  - تنسيق المبالغ: `format_amount()` في `helpers.php:0 استخدام` مقابل **485** `number_format(` مكرر.
- **Impact (AR):** أي تغيير بصري يتطلب 160 تعديلاً؛ شاشات الشيء الواحد تبدو مختلفة؛ صيانة بعرض المشروع.
- **Fix (على دفعات، بعد كل دفعة اختبار + فحص بصري):**
  1. `x-data-table` (رأس ثابت + slot للصفوف) و`x-empty-state` (أيقونة + نص + CTA) — ابدأ بأكثفها: reports (25)، members (24)، unpaid_leaves (11)، loans (10).
  2. `x-status-badge` + مصدر ألوان من `app/Enums/` (يُبنى مع WF-05) لإنهاء الـ483.
  3. `x-filter-form` موحّد + توحيد `->links()` و`perPage` (ثابت config واحد).
  4. احيِ `format_amount()` ورحّل الـ485 استخداماً تدريجياً.
- **Verify:** `php artisan test` بعد كل دفعة + فحص بصري للشاشات المُرحّلة + `grep -c "<table" resources/views` ينخفض تدريجياً.
- **Acceptance:** كل قائمة تمرّ بالمكوّنات المشتركة؛ صفر badge مكتوب يدوياً في الشاشات المرحّلة.

---

### [UI-02] P2 — Navigation duplication: 13 navbars ≈ 3,900 lines / تكرار قوائم التنقل
- **Status:** `done`
- **Evidence:** 13 ملفاً في `resources/views/layouts/navbars/` بإجمالي ~3,900 سطر و**508 رابط route/url مكتوب يدوياً** — نفس الرابط مكرر حتى داخل الملف الواحد (`members.index` في 12 من 13 ملفاً، وفي `bottom_bento_dock` و`emplyee_sidebar` ثلاث مرات لكل ملف). الحل الجاهز المعطّل: `config/navigation.php` (492 سطراً، موصوف بـ Single Source of Truth) + `layouts/navbars/dynamic_nav_menu.blade.php` (58 سطراً) — **صفر استدعاء** لأحدهما من الآخر أو من أي شاشة.
- **Impact (AR):** إضافة قسم واحد = تعديل 13 ملفاً؛ 3,900 سطر صيانة لمحتوى قائمة واحد.
- **Fix:**
  1. فعّل `dynamic_nav_menu` كـ include الوحيد في المخططات الثلاثة الرئيسية، مع إبقاء الاختلاف البصري للثيمات عبر CSS/قالب فرعي فقط — لا اختلاف في بنية القائمة.
  2. تحقق أن `config('navigation.menu')` يغطي كل روابط الملفات الـ13 الحالية (قارن بـ `route:list`).
  3. احفظ الملفات المميّزة بصرياً كاستثناءات موثّقة، أو احذفها إن كانت مجرد نسخ.
- **Verify:** `php artisan test` + فتح كل theme (13 preset) والتأكد من ظهور كل الروابط + `grep -c "route(" resources/views/layouts/navbars/` ينخفض بشكل حاد.
- **Acceptance:** مصدر واحد للقائمة؛ الاختلاف بصري فقط.

---

## 2. Remediation Plan — خطة المراحل

### Phase 0 — Immediate / فوري (P0) — قبل أي عمل آخر
- [x] **SEC-01** — حراسة `subscriptions/print-report` بـ `auth`
- [x] **SEC-02** — إلغاء كلمة `admin123` وإنشاء الحساب عبر seeder
- [x] **SEC-03** — إلغاء مفتاح Gemini + تنظيف `claude_test.zip` + تجهيز بيئة إنتاج
- [x] **OPS-01** — إخراج `Test/` ومنع تتبّع المزامات والـ exe (بدون حذف من القرص)
- [x] **WF-01** — `reverseJournalEntry` في إلغاء الدفع + إبقاء ربط القيد
- [x] **WF-02** — `can:` + سبب إلزامي على إعادة فتح الإقفال الشهري
- [x] **WF-03** — migration: `loans.status` → string + `LoanStatus` enum + توحيد الأقساط

### Phase 1 — This week / هذا الأسبوع (P1)
- [x] **SEC-04** — تقوية BackupController (basename + regex + mimes)
- [x] **SEC-05** — throttle على `/login` مع اختبار Feature
- [x] **SEC-06** — `$fillable` صريح للنماذج المالية الـ12
- [x] **SEC-07** — migration جديد: cascade → restrict على سطور اليومية
- [x] **SEC-08** — صلاحيات `can:` على مسارات الهوية/السمات + حذف `Cache::flush`
- [x] **DB-01** — migration جديد: فهارس + FK لأعمدة التنظيم في `members`
- [x] **OPS-02** — تقييد الـ196 تغييراً في commits منطقية
- [x] **OPS-03** — `.env.production.example` + تقليم السجلات
- [x] **AUDIT-01** — قائمة سماح/حظر لحقول سجل التدقيق
- [x] **WF-04** — `HasApproval` trait + فصل الصلاحيات على الصرافة/القيود/الرواتب/الإقفال
- [x] **WF-05** — `app/Enums/` + إغلاق `updateCheckTracking` + محو الحالات الشبحية
- [x] **RPT-01** — تبنّي `print_signatures` في كل التقارير + إنهاء التوقيعات اليدوية

### Phase 2 — This month / هذا الشهر (P2)
- [x] **ARCH-01** — استخراج `CheckDisbursementService` + تقسيم Controllers
- [x] **ARCH-02** — حذف الكود الميت والمسارات المكررة (بما فيها SqlExecutorTool)
- [x] **ARCH-03** — مكوّنات Blade وتقسيم الملفات العملاقة (دفعات)
- [x] **ARCH-04** — توحيد أنظمة الهوية الثلاثة وحذف القديم الميت
- [x] **DOC-01** — تحديث AGENTS.md + README حقيقي + دمج Rules/ + ملفات lang/ar ناقصة
- [x] **OFFLINE-01** — إحلال CDN بأصول محلية
- [x] **OPS-04** — pint + composer audit + CI
- [x] **RPT-02** — `layouts.print` موحّد + حذف تكرارات التقارير الميتة
- [x] **UI-01** — مكوّنات العرض (`x-data-table`, `x-status-badge`, `x-empty-state`, `x-filter-form`) + الترحيل على دفعات
- [x] **UI-02** — تفعيل `dynamic_nav_menu` وتقليص 13 navbar إلى مصدر واحد

---

## 3. Verification Matrix — مصفوفة التحقق المركزية

شغّلها بعد كل مرحلة (وبعد كل fix):

| الأمر | النتيجة المتوقعة |
|---|---|
| `php artisan test` | 312 tests / 311 passed / 1 skipped (لا تدهور أبداً) |
| `php artisan route:list --json` | `subscriptions/print-report` = `{web, auth}` |
| `git ls-files -- Test` | صفر نتائج |
| `grep -ri "admin123" app/` | صفر نتائج |
| `grep -rn "SqlExecutorTool" app/ routes/` | صفر نتائج (بعد ARCH-02) |
| `php artisan migrate:status` | كل الهجرات `Ran` |
| `git status --short` | صفر/شبه صفر (بعد OPS-02) |
| `grep -rn "cdn\.\|googleapis" resources/views/` | صفر (بعد OFFLINE-01) |
| `grep -rn "under_review" app/` | صفر (بعد WF-05 — قرار الحذف/التنفيذ) |
| `git grep -c "route(" -- resources/views/layouts/navbars` | انخفاض حاد (بعد UI-02) |
| `grep -rL "print_signatures" resources/views/reports/*.blade.php` | القائمة = التقارير غير القابلة للطباعة فقط (بعد RPT-01) |

---

## 4. Definition of Done — شروط إنهاء الخطة

تُعدّ الخطة منجزة عند تحقّق **كل** ما يلي:
1. المربعات الـ29 في §2 جميعها `[x]` وحالات الملاحظات `done`.
2. `php artisan test` خضراء 100%.
3. لا ملاحظة من P0/P1 مفتوحة.
4. مستودع Git نظيف (لا dumps/exe متتبَّعة) وسجل commits منظّم.
5. `AGENTS.md` و`README.md` يعكسان الواقع (Laravel 13، 312 اختباراً).
6. تقرير تسليم مختصر للمستخدم بذيل كل Phase (ما نُفّذ، ما تغيّر، ما يحتاج قراره البشري — مثل إعادة كتابة التاريخ).

---

## 5. Do NOT Touch — محميات (من AGENTS.md §2)

- حسابات `bcmath` بدقّة 4 ثم التقريب لمنزلتين (`docs/ROUNDING_POLICY.md`).
- أعمدة مالية `DECIMAL` — ممنوع float/double.
- منطق `AccountingService` التوازني و`FinancialPeriodService::assertOpen`.
- مبدأ Maker-Checker (لا يعتمد مُنشئ المعاملة معاملته).
- الحذف العكسي بدل الحذف المادي في `journal_entries` / `journal_entry_lines`.
- أنماط `lockForUpdate` في المسارات المالية.
- أصول `public/vendor/` المتتبَّعة عمداً للعمل دون إنترنت.
- ملفات migration القديمة المُطبَّقة (التغيير عبر migration جديد حصراً).

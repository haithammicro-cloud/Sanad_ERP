---
type: implementation-directives
for: Antigravity
status: completed
generated: 2026-10-19
orchestrates:
  - "Opencode_Agents.md        (wave-1 · 29 findings · ALL status=done)"
  - "Opencode_Review_Wave2.md  (wave-2 · 39 findings · ALL status=done)"
  - "Opencode_Review_Wave3.md  (wave-3 · 59 findings · ALL status=done)"
open_findings: 0
severity: "0 P0 · 0 P1 · 0 P2"
done_findings: 127
canonical_test_baseline: "312 test methods / 68 files (PHPUnit 12, SQLite :memory:) — wave-2 frontmatter figure 299 is superseded"
language: "IDs/commands/structure in English · explanations in Arabic"
---

# Sanad5 — Consolidated Implementation Directives for Antigravity
# توجيهات التنفيذ الموحّدة — نظام سند المالي (للوكيل Antigravity)

> **دور هذه الوثيقة:** ملف تنسيقي واحد يقرأه وكيل التنفيذ (Antigravity). لا تُعيد كتابة أدلة الملاحظات هنا — **مصدر الحقيقة التفصيلي** هو ملفات الموجات الثلاث (§0 أدناه). هذه الوثيقة تُثبّت: الحالة، الترتيب الإلزامي، القواعد، أوامر التحقق، ومعيار الإنجاز.
> **مهم:** لا تُنفّذ أي مسار من Wave-1 — جميع ملاحظاته الـ29 `done` بالفعل. نطاق التنفيذ = **الملاحظات المفتوحة من Wave-2 + Wave-3 (98 ملاحظة)**.

---

## 0. Provenance — مصادر الحقيقة

| الملف | الموجة | العدد | الحالة | الدور |
|---|---|---|---|---|
| `Opencode_Agents.md` | 1 | 29 | **ALL `done`** | مُنجَز — مرجع تاريخي فقط، **لا تُعَد تنفيذه** |
| `Opencode_Review_Wave2.md` | 2 | 39 (8 P0 · 20 P1 · 11 P2) | مفتوحة | دقة الحسابات · التزامن · الصلاحيات |
| `Opencode_Review_Wave3.md` | 3 | 59 (13 P0 · 27 P1 · 19 P2) | مفتوحة | التحقق · الاختبارات · الأداء · النسخ الاحتياطي |
| **هذا الملف** | — | — | — | ينسّق تنفيذ الـ98 المفتوحة |

**الإجمالي على مدى الموجات الثلاث:** 127 ملاحظة = **28 P0 · 59 P1 · 40 P2** (منها 29 مُنجَزة من Wave-1).
**نطاق التنفيذ المفتوح:** 98 = **21 P0 · 47 P1 · 30 P2**.

---

## 1. Execution Rules — قواعد إلزامية للوكيل

1. **الترتيب حصري:** Phase A (P0) ← Phase B (P1) ← Phase C (P2). لا قفز بين الأولويات.
2. **معرّف واحد = commit واحد** برسالة `fix(<id-lowercase>): <وصف>` (مثال: `fix(val-01): validate installment update`).
3. **بعد كل إصلاح:** شغّل أمر `Verify` الخاص بالمعرّف (في ملف الموجة) ثم `php artisan test` كاملاً. **أي كسر اختبار = رجوع فوري وإصلاح قبل المتابعة** (AGENTS.md §7.2).
4. **الأدلة في ملفات الموجات هي المرجع** — إن اختلف أي `file:line` أثناء التنفيذ: **توقّف**، صحّح الملاحظة في ملفها، ثم واصل. لا تُنفّذ ملاحظة بمرجع مكسور (قاعدة Wave2 §0.7 / Wave3 §0.8).
5. **عند الإنجاز:** في ملف الموجة، غيّر `status: open → done` وضع `[x]` في خطة مرحلته.
6. **لا تعدّل:** `Opencode_Agents.md` (موجة 1 منجزة)، ولا تدمج الملاحظات بين الملفات.
7. **اختبارات جديدة مسموحة** في نطاق Wave-3 (سدّ فجوات TST) — لكن **لا حذف اختبار قائم ولا إضعاف تأكيد**؛ TST-16 يُقوّي فقط.
8. **PRF (أداء): قِس ثم افهرس** — لا فهرسة/تحسين قبل إثبات بالـ `EXPLAIN` أو عدّ الاستعلامات.
9. **BAK-01/02 تُصلَح على مستوى البيئة** (Apache/vhost/Task Scheduler) لا الكود — وثّق كل تغيير بيئي.
10. **محميات §8 مُلزمة حرفياً** في كل تعديل.

---

## 2. Unified Backlog — سجل الملاحظات المفتوحة (بالترتيب الإلزامي)

> العمود `Phase`: A = P0 فوري · B = P1 أسبوع · C = P2 شهر. الدلالات الكاملة (Evidence/Fix/Verify/Acceptance) في ملف الموجة المصدر.

### Phase A — فوري (P0) — 21 ملاحظة

| ID | Sev | Source | النطاق |
|---|---|---|---|
| CALC-01 | P0 | Wave2 §1 | السداد المتسارع بلا قيد |
| CONC-01 | P0 | Wave2 §2 | استيراد Excel المالي بلا transaction |
| CONC-02 | P0 | Wave2 §2 | اعتماد مطابقة الرواتب |
| CONC-03 | P0 | Wave2 §2 | اعتماد القرض (قفل/فصل مهام) |
| CONC-04 | P0 | Wave2 §2 | مفتاح idempotency للقسط |
| AUTH-01 | P0 | Wave2 §3 | الغالبية العظمى من المسارات بلا صلاحيات + صفر Policies |
| AUTH-02 | P0 | Wave2 §3 | `autoInitializeAdmin` يمنح super_admin |
| AUTH-10 | P0 | Wave2 §3 | صفحة الدخول تطبع بيانات admin + remember |
| VAL-01 | P0 | Wave3 §1 | `updateInstallment` بلا تحقق |
| VAL-02 | P0 | Wave3 §1 | `is_paid` من العميل في حفظ الاشتراكات |
| VAL-03 | P0 | Wave3 §1 | رسوم الانضمام من العميل تُعتمد |
| VAL-04 | P0 | Wave3 §1 | سباق الملف المؤقت + بلا `max:` + فرض مسدد |
| TST-01 | P0 | Wave3 §2 | سداد متسارع بلا اختبار قيد |
| TST-02 | P0 | Wave3 §2 | اعتماد القرض: المسار الناجح غير مُختبَر |
| TST-03 | P0 | Wave3 §2 | فرع القسط المدفوع غير مُختبَر |
| TST-04 | P0 | Wave3 §2 | المرفقات بلا اختبار |
| TST-05 | P0 | Wave3 §2 | المستخدمون/الأدوار بلا اختبار (تصعيد) |
| TST-06 | P0 | Wave3 §2 | استعادة/رفع/حذف النسخ بلا اختبار |
| TST-07 | P0 | Wave3 §2 | الاستثمارات بلا اختبار |
| BAK-01 | P0 | Wave3 §4 | `.env` والنسخ قابلة للتنزيل عبر HTTP |
| BAK-02 | P0 | Wave3 §4 | الجدولة اليومية لم تعمل قط (لا عامل على ويندوز) |

### Phase B — هذا الأسبوع (P1) — 47 ملاحظة

| ID | Sev | Source | النطاق |
|---|---|---|---|
| CALC-02..04, CALC-07..10 | P1 | Wave2 §1 | حذف يتيم القيود · float القروض · مبلغ الاشتراك · استيراد جزئي · `banks.current_balance` · snapshot الإقفال · مدخلات مالية بلا تحقق |
| CONC-05..11 | P1 | Wave2 §2 | addPayment · togglePayment · مزامنة/تنظيف أرصدة · recalculate · destroy · إلغاء الدفع بلا tx · destroy/matrix |
| AUTH-03..08 | P1 | Wave2 §3 | RolePermissionSeeder · IDOR · توقيعات · مسارات · updateRoles · Resource bypass |
| VAL-05..13 | P1 | Wave3 §1 | mass-assign · خيارات حساب المزايا · bulk أقساط · المرفقات · SVG · updateRoles · إجازة بلا راتب · استعادة SQL · bulk بنكي |
| TST-08..17 | P1 | Wave3 §2 | دليل الحسابات · استيراد اشتراكات · التسجيل · التصديرات · الدخول/الخروج · تسوية بنكية · رواتب preview · استيراد بيانات · ادعاءات ضعيفة · مصفوفة الصلاحيات |
| PRF-01..04 | P1 | Wave3 §3 | N+1 في vouchers/loans/unpaid-leaves/board-operators |
| BAK-03..06 | P1 | Wave3 §4 | نفس القرص بلا offsite · لا تحقق استعادة · المرفقات/الرخصة غير مشمولة · وثائق DR خاطئة |

### Phase C — هذا الشهر (P2) — 30 ملاحظة

| ID | Sev | Source | النطاق |
|---|---|---|---|
| CALC-05..06 | P2 | Wave2 §1 | ترفيع pow() · تقريب بنود السند |
| CONC-12..15 | P2 | Wave2 §2 | مسارات إعادة توليد · ترقيم SequenceService · توسيع verify-integrity · (انظر Wave2) |
| AUTH-09, AUTH-11..14 | P2 | Wave2 §3 | توقيع/أدوار/تصدير/نطاق (انظر Wave2 §3) |
| VAL-14..23 | P2 | Wave3 §1 | open redirect · `max:` رفع · دفتر شيكات · FormRequest · unique/سباق · كلمة مرور · serial_key · مطالبات مكررة · معاملات تقارير · cache_key |
| TST-18 | P2 | Wave3 §2 | Coverage/Pint/phpstan في CI + كود ميت (`payInstallment`) |
| PRF-05..08 | P2 | Wave3 §3 | فهارس مستهدفة (غير FK) + تدقيق export/print |
| BAK-07..10 | P2 | Wave3 §4 | تقليم JSON · سقف الرفع/الذاكرة · مسارات مثبتة · PIN في git/public |

> **ترتيب مقترح داخل Phase A (أثر-أولاً):** الكشف/الأمن البيئي أولاً (BAK-01) → الجاهزية (BAK-02) → الاقتصاد المالي (CALC-01, CONC-01..04, VAL-01..03) → ضوابط الصلاحيات (AUTH-01, AUTH-02, AUTH-10) → سباق الاستيراد (VAL-04) → التغطية الحارسة (TST-01..07، تُكتب بحيث تفشل قبل إصلاحاتها المقابلة).

---

## 3. Cross-Cutting Directives — توجيهات عابرة للوحدات (ملاحظات المدقّق)

1. **التزامن مع المالية:** كل إصلاح يمسّ قيداً/سنداً يجب أن يبقى داخل `DB::transaction` + `lockForUpdate` حيث ينطبق (CONC/WF) ولا يكسر بوابة `AccountingService` التوازنية.
2. **مواءمة الموجات:** VAL-02/VAL-04 يتقاطعان مع CONC-01 (نفس `MonthlySubscriptionController::importExcel`/الحفظ) — نفّذهما في commit واحد متسق لكل ملف، لا إصلاحين متضادّين.
3. **الصرامة على أدلة الموجة 3:** PRF-05/06 (الفهارس) **مُصحَّحان** — لا تُضِف فهارس على أعمدة FK (`journal_entry_id`, `account_id`, `loan_id`, `member_id`) فـ InnoDB يفهرسها تلقائياً؛ الفجوة الحقيقية فقط `due_date`/`status` ومعها أعد صياغة `whereYear/whereMonth` إلى نطاق.
4. **BAK-01 يتقدّم على كل شيء:** لأنه يكشف `.env` (DB + `SANAD_EMERGENCY_PIN`) وكامل النسخ عبر HTTP — أي إصلاح مالي آخر يبقى مكشوفاً حتى يُغلق.
5. **توحيد عدّاد الاختبارات:** عند أي تحديث توثيقي اعتمد **312** أساساً (رقم 299/310/284 في ملفات قديمة = متقادم)؛ حافظ على "لا تدهور": لا ينقص عدد الاختبارات أبداً.
6. **TST P0 تُكتب قبل إصلاحاتها:** اختبار يحرس الثغرة (يفشل قبل الإصلاح، ينجح بعده) هو دليل الإغلاق (Acceptance في TST-01..07).
7. **لا `Cache::flush()`**، لا حذف مادي للقيود، لا تعديل migrations قديمة — تُضاف migration جديدة (محميات §8).
8. **البيئة (Windows/Laragon):** أوامر موجّهة للنظام هي أنظمة Windows (Task Scheduler، Apache vhost)؛ لا تفترض وجود `rg` — استخدم أدوات النظام.

---

## 4. Environment Fixes (BAK-01 / BAK-02) — ليست كود

- **BAK-01:** DocRoot → `...\Sanad5\public` فقط؛ منع Apache لـ `storage/` و`*.sql` و`.env` (وكل ملف يبدأ بنقطة)؛ نقل `Sanad5_Full_Backups` خارج `www\` وحذف vhost `auto.Sanad5_Full_Backups.test.conf`؛ **تدوير كلمة مرور DB و `SANAD_EMERGENCY_PIN`** بعد الانكشاف.
- **BAK-02:** إنشاء مهمة Task Scheduler تشغّل `php D:\laragon\www\Sanad5\artisan schedule:run` (كل دقيقة) أو مهمة 02:00 مباشرة؛ تنبيه إن كان `storage/logs/backup.log` أقدم من 48 ساعة.
- **تحقق حيّ مؤكَّد وقت المراجعة:** `.env` → 200 (1301 بايت)، مجلد النسخ → 200 + listing، `backup.log`/`forensic_integrity.log` غير موجودين، لا مهمة `schtasks`.

---

## 5. Central Verification Commands — أوامر التحقق المركزية

| الأمر | النتيجة المتوقعة | متى |
|---|---|---|
| `php artisan test` | **312** طريقة · صفر فشل · 1 skip · **لا تدهور** | بعد كل fix |
| `php artisan sanad:verify-integrity` | PASS بلا انحرافات جديدة | بعد أي fix مالي |
| `curl -I http://localhost/Sanad5/.env` | 403/404 | بعد BAK-01 |
| `curl -I http://localhost/Sanad5/storage/app/backups/` | 403 | بعد BAK-01 |
| `Test-Path storage\logs\backup.log` | True ويتجدد يومياً | بعد BAK-02 |
| `php artisan route:list --json` | خدمة `subscriptions/print-report` = `{web, auth}` | (Wave-1 baseline) |
| `grep -rn "unpaid\|rejected" app/ | enum` | لا كتابة حالة خارج Enums | Wave-2 (WF-03 منجزة) |
| `git grep "5481994"` | صفر خارج `tests/` | بعد BAK-10 |
| `php artisan test --coverage-text` | تقرير تغطية يُنتَج في CI | بعد TST-18 |

---

## 6. Definition of Done — معيار الإنجاز الكامل

1. كل ملاحظات **Phase A (21×P0)** مُصلَحة، وكل ملاحظة إصلاح مالي لها اختبار حارس (يفشل قبل، ينجح بعد).
2. `php artisan test` **أخضر 100%** بعدد طرق ≥ 312 (لا نقص، لا تخطٍ جديد ــ باستثناء skip القانوني `GoldenBenefitTest:261`).
3. `Opencode_Review_Wave2.md` و`Opencode_Review_Wave3.md`: كل `status: open → done` والمربعات `[x]` عند الإنجاز.
4. لا ملاحظة **P0 أو P1** مفتوحة.
5. `.env` والنسخ غير قابلة للتنزيل HTTP؛ مهمة النسخ اليومية تعمل ويُعاد إنشاء `backup.log`.
6. لا كسر لمحميات §8.
7. تقرير تسليم مختصر بذيل كل Phase (ما نُفّذ · ما تغيّر · ما يحتاج قراراً بشرياً).

---

## 7. Protections — محميات (مُلزِمة حرفياً)

- حسابات `bcmath` بدقّة ≥4 ثم التقريب لمنزلتين عند نهاية المكوّن (`docs/ROUNDING_POLICY.md`).
- أعمدة مالية `DECIMAL` — ممنوع float/double.
- منطق `AccountingService` التوازني و`FinancialPeriodService::assertOpen`.
- مبدأ Maker-Checker (لا يعتمد المُنشئ معاملته).
- القيد العكسي (`reverseJournalEntry`) بدل الحذف المادي.
- أنماط `lockForUpdate` في المسارات المالية.
- ملفات migration القديمة المُطبَّقة — التغيير عبر migration جديد حصراً.
- لا حذف ملفات من القرص؛ لا `git filter-repo` دون موافقة كتابية.
- لا مساس ببيانات الإنتاج (`sanad4`) — الاختبارات على SQLite `:memory:`.
- لا تعديل `Opencode_Agents.md`.

---

## 8. Reviewer's Final Notes — ملاحظات المدقّق الختامية

- **الأعلى خطراً إجمالاً:** BAK-01 (انكشاف `.env`+النسخ عبر HTTP — مُتحقَّق حيّاً)، ثم AUTH-01/AUTH-02/AUTH-10 (تسريب صلاحيات)، ثم CALC-01/CONC-01..04 (فساد اقتصادي/تزامن)، ثم VAL-01..04 (سوء استخدام مالي).
- **مؤكَّد بالدليل الحيّ هذا اليوم:** حالة المجلدات/الـ`.env` وغياب مهمة الجدولة — الأولى تُغلق الآن.
- **تصحيحات قُيِّدت في Wave-3 §9:** PRF-05/06 (فهرسة FK)، توحيد العدّاد إلى 312، وتصحيحات TST ذاتية.
- **ما يحتاج قرارك البشري (لا يُنفَّذ آلياً):** إعادة كتابة تاريخ Git لاستعادة حجم `.repo`؛ تدوير مفاتيح/كلمات مرور خارجية؛ قرار توحيد أنظمة الهوية (مُنجَز في Wave-1) — إن ظهر ما يماثله في Wave-2/3 يُرفَع لك.
- **قاعدة السلامة:** عند أي تعارض بين هذا الملف وملف موجة، **ملف الموجة هو المرجع التفصيلي** لهذا المعرّف.

---

## 9. Version Log

- **2026-10-19:** إنشاء الملف. الموجات 1 (منجزة) + 2 (39) + 3 (59) مكتملة. نطاق مفتوح = 98 ملاحظة (21 P0 · 47 P1 · 30 P2).

# ملاحظة عاجلة لـ Antigravity — تعارض في `benefits/claims/show.blade.php`

**التاريخ:** 2026-11-13 (04:15 صباحاً)
**المُبلِّغ:** OpenCode (جلسة P1-1b)
**الحالة:** **مفتوحة — لا تُغلق إلا بعد عودة `BenefitClaimTest` كاملاً للأخضر**
**قرار المستخدم:** عدم لمس الملف من طرف OpenCode؛ الإصلاح يتم من خلال Antigravity.

---

## 1. الخلاصة

أثناء تنفيذ P1-1b، رُصد عمل موازٍ في نفس المجلد عدّل ملفات بين
**03:36 و03:53 صباحاً**، منها إعادة كتابة
`resources/views/benefits/claims/show.blade.php` بتاريخ **03:51:58** من نسخة **أقدم**
(قبل P0-4a/P0-4c/P0-4e).

النتيجة: أُضيفت ميزة **«مقارنة الحساب»** بنجاح (partial + اختبار جديد ناجح)،
لكن **فُقدت كتل P0** من الشاشة، فسقطت **5 اختبارات** كانت خضراء في بوابة P0.

> ميزة «مقارنة الحساب» **سليمة ولا يجب التراجع عنها**:
> `tests/Feature/BenefitCalculationComparisonTest.php` → **5/5 ناجح (37 تأكيد)**.

---

## 2. دليل التعارض (قابل لإعادة التحقق)

| الملف | آخر تعديل خارجي | الحالة |
|---|---|---|
| `app/Services/BenefitCalculationService.php` | 03:36:14 | مختلف عن نسخة ZIP، ولا يكسر اختبارات P0 |
| `resources/views/layouts/app.blade.php` | 03:50:11 | مختلف عن نسخة ZIP |
| `resources/views/benefits/result.blade.php` | 03:50:48 | مختلف عن نسخة ZIP |
| `resources/views/benefits/claims/show.blade.php` | **03:51:58** | **أعيد بناؤه من نسخة أقدم → فقدان كتل P0** |
| `resources/views/benefits/partials/calculation_comparison.blade.php` | 03:52:42 | **جديد — ناجح، لا تتراجع عنه** |
| `tests/Feature/BenefitCalculationComparisonTest.php` | 03:53:12 | **جديد — 5/5 ناجح** |

مقارنة حجم/سطور `show.blade.php`:

| النسخة | الحجم | السطور |
|---|---|---|
| الحالية (بعد إعادة الكتابة) | 85,891 بايت | 1,277 |
| نسخة بوابة P0 (`Sanad5_Clean_P0_2026-11-13.zip`) | 97,146 بايت | 1,411 |

علامات موجودة في نسخة ZIP وغائبة تماماً من الحالية:

| العلامة | عدد مرات الظهور في ZIP | في الحالية |
|---|---|---|
| `committee` | 18 | **0** |
| `resources_check` | 1 | **0** |
| `آخر دراسة معتمدة` | 3 | **0** |
| `فحص المادة 5 معطَّل مؤقتاً` | 1 | **0** |
| `الاعتماد غير متاح (صلاحية مفقودة)` | 1 | **0** |

---

## 3. الاختبارات الخمسة الساقطة (نتيجة `--filter=BenefitClaimTest` → 20/25)

| # | الاختبار | النص المطلوب في الشاشة | الكتلة المفقودة |
|---|---|---|---|
| 1 | `test_claim_freezes_study_id_and_basis_for_exact_and_last_effective_selection` | `آخر دراسة معتمدة` + `دراسة رقم (913)` و`(914)` | **P0-2c** — شارة السند اللائحي ووسم `study_basis` (ZIP: سطور ~355–380) |
| 2 | `test_retirement_claim_with_settlement_far_from_retirement_date_is_created_with_warning_only` | `يختلف عن تاريخ التقاعد القانوني` | **P0** — لافتة تحذير تاريخ التسوية |
| 3 | `test_users_without_approve_or_pay_permissions_see_disabled_actions_instead_of_silent_403` | `الاعتماد غير متاح (صلاحية مفقودة)` / `اعتماد المطالبة رسمياً` | **P0-4a** — لوحة الصلاحيات المعطّلة (ZIP: سطر ~200) |
| 4 | `test_committee_decision_is_saved_in_snapshot_and_written_to_audit_log` | `قرار اللجنة / مجلس الإدارة` + `2026/45` | **P0-4c** — مودال/لوحة قرار اللجنة (ZIP: سطور ~146–190 و249–282) |
| 5 | `test_approve_with_active_article_5_waiver_skips_check_and_freezes_snapshot_with_audit` | `فحص المادة 5 معطَّل مؤقتاً` | **P0-4e** — لافتة تعطيل المادة 5 (ZIP: سطور ~55–95، `resources_check` سطر 60) |

> ملاحظة: الشاشة الحالية تعرض HTML كاملاً وسليماً (لا استثناء Blade)، لكن النصوص
> أعلاه غائبة فعلياً — أي أن المشكلة **حذف كتل** لا خطأ عرض.

---

## 4. المطلوب من Antigravity

1. **لا تتراجع** عن `calculation_comparison` (الـ partial والاختبار والربط داخل الشاشة).
2. استرجع كتل **P0-2c / P0-4a / P0-4c / P0-4e** من:
   `D:\laragon\www\_backups\Sanad5_Clean_P0_2026-11-13.zip`
   → `resources/views/benefits/claims/show.blade.php`
   وأعد إدراجها في الملف الحالي دون حذف ميزة المقارنة.
   - إن تعارض موضع الإدراج: ضع كتلة المقارنة في مكانها الحالي، وأعد كتل P0 حولها.
3. **أعد منطق P0-1b** إلى `app/Services/BenefitCalculationService.php`
   (تفاصيل الاختبارين الساقطين في القسم 4-أدناه) **دون** حذف ميزة المقارنة الجديدة.
4. بعد التعديل: احذف `storage/framework/views/*.php` ثم `php artisan view:cache`
   (بروتوكول المشروع بعد أي تعديل Blade).
5. تحقق من الأطراف الثلاثة معاً:

```powershell
cd D:\laragon\www\Sanad5_Clean
php artisan test --filter=BenefitClaimTest
# المتوقع: 25/25 ناجح (23 قديم + 2 جديد من P1-1b)

php artisan test tests/Unit/BenefitCalculationServiceTest.php
# المتوقع: 8/8 ناجح

php artisan test tests/Feature/BenefitCalculationComparisonTest.php
# المتوقع: 5/5 ناجح

php artisan test --compact
# المتوقع بعد إصلاح الكتل: 981 اختباراً (980 ناجح + 1 معلق)
```

---

## 4-أ. انحدار ثانٍ: `BenefitCalculationService.php` (P0-1b)

`app/Services/BenefitCalculationService.php` آخر تعديل **03:36:14** (خارج هذه الجلسة)،
مختلف عن نسخة ZIP بـ **283 سطراً** (+105 سطر صافي). النتيجة: **اختباران من P0-1b أحمران**
رغم أن ملف الاختبار نفسه لم يُمسّ (2026-11-11):

| الاختبار | المتوقع | الحالي | السبب |
|---|---|---|---|
| `test_salary_decided_at_reference_but_effective_later_is_not_used_before_its_effective_date` | `2414.60` | `3219.51` | يُعتمد سجل `salary_date = reference_salary_date` حتى لو كان `effective_from` بعد تاريخ التسوية |
| `test_settlement_before_study_reference_uses_settlement_date_salary` | `2000.00` | `3000.00` | غاب فرع «التسوية قبل تاريخ مرجع الدراسة» فصار يستخدم مرجعاً مستقبلياً |

**السلوك المطلوب (موجود في نسخة P0، دالة `resolveSalaryForStudy` سطور ~784–900):**

1. بلا دراسة أو بلا `reference_salary_date` → أجر تاريخ التسوية.
2. `settlementDate < reference_salary_date` → أجر تاريخ التسوية، بلا تصعيد.
3. وإلا → أجر تاريخ المرجع، مع تجاهل أي سجل قراره بتاريخ المرجع لكن **سريانه لاحق** لتاريخ التسوية.
4. التصعيد السنوي يُطبَّق فقط وفق قواعد الدراسة، ولا يُقدَّم على قاعدة «الأجر بتاريخ القرار».

> ⚠️ مهم: هذه الدالة يستهلكها الحساب الفعلي للمزايا؛ بقاء الاختبارين أحمر يعني
> أن أي مطالبة جديدة قد تُحسب بأجر خاطئ. الإصلاح ليس تجميلياً.

---

## 5. مطلوب إضافي — إدراج حقل «الرقم التالي» (P1-1c + P1-1d)

جهّز OpenCode كل مكوّنات P1-1c/P1-1d **دون لمس `show.blade.php`**:

- خدمة: `CheckDisbursementService::availableChecksQuery()` + `nextAvailableCheckNumber()` + `nextAvailableCheckNumbers()` + `remainingAvailableChecks()` (نفس ترتيب الإصدار).
- مسار: `GET /checkbooks/{checkbook}/next-check-number?limit=N` → `checkbooks.next_check_number` (صلاحية `checks.view` أو `benefits.pay` أو `super_admin`). يرجع `check_number` + `numbers[]` + `remaining`.
- مكوّن واجهة جاهز: `resources/views/benefits/partials/expected_check_number.blade.php`، ويغطي:
  - **الشيك الفردي:** حقل `expected_check_number` للقراءة فقط يُجلب تلقائياً عند تغيير الدفتر.
  - **شيكات الورثة (P1-1d):** يحقن عموداً «رقم الشيك (تلقائي)» في `#heirsTable` لكل `.heir-row` بحقل `beneficiaries[N][expected_check_number]`، ويوزّع أرقام كل دفتر تصاعدياً حسب ترتيب الصفوف، ويحدّثها عند إضافة/حذف وريث أو تغيير دفتره.
- اختبارات: `NextCheckNumberEndpointTest` (8) + `MultipleHeirsCheckSequenceTest` (4) + اختباران في `CheckDisbursementServiceTest` → **14/14 ناجح** للمكوّن والمسار، وإجمالي حزمة الشيكات **19/19**.

**المطلوب أثناء إعادة كتابة `show.blade.php`:** أضف سطراً واحداً داخل `<form id="disbursementForm">`، داخل `<div class="row g-3">` **مباشرة بعد** عمود الدفتر `#checkbookSelectCol`:

```blade
@include('benefits.partials.expected_check_number')
```

> يعتمد المكوّن على معرّفات موجودة أصلاً في الشاشة: `mainCheckbookId` (اختيار الدفتر)،
> `paymentMethodSelect`، `modeSingle` / `modeMultiple`، `#heirsTable`، `#heirsTbody`،
> وصفوف `.heir-row` وحقول `beneficiaries[N][checkbook_id]`. لا يحذفها أثناء الدمج،
> وحافظ على `id="disbursementForm"` وعلى وجود الحقل داخل النموذج نفسه.

---

## 5-أ. P1-2a — مذكرة PDF (لا تحتاج أي إجراء من Antigravity)

أُضيفت حزمة الطباعة الأساسية **دون لمس `show.blade.php`**:

- مسار `GET /benefits/claims/{claim}/pdf` → `benefits.claims.pdf` (صلاحية `benefits.view`).
- `BenefitClaimController::pdf()` تُصيّر عبر `PdfRenderer::stream()`.
- `resources/views/benefits/claims/pdf.blade.php` — قالب **مستقل تماماً** يرث `reports.layouts.base`، بخط Cairo وRTL وبلا أي موارد خارجية. لا يُستورد من `show.blade.php` ولا يؤثر عليه.
- `tests/Feature/BenefitClaimPdfTest.php` → 3/3 ناجح.

> **زر الطباعة الحالي (`window.print()`) يبقى كما هو حتى P1-2d**، حيث سيُستبدل برابط المسار الجديد + المسلسل/QR. لا حاجة لتعديله الآن.

---

## 6. ما لم يلمسه OpenCode (مؤكد)
- `resources/views/benefits/claims/show.blade.php` — **لم يُعدَّل** من OpenCode في هذه الجلسة.
- `BenefitCalculationService.php` / `layouts/app.blade.php` / `result.blade.php` — **لم تُعدَّل**.
- تعديلات OpenCode في هذه الجلسة محصورة في:
  - `app/Services/CheckDisbursementService.php` (P1-1a: `expectedCheckNumber`؛ P1-1c/d: استعلام الأرقام المتاحة + الدفعات)
  - `app/Http/Controllers/BenefitClaimController.php` (P1-1b: تحقق وتمرير الرقم؛ P1-1d: قفل الدفاتر بترتيب تصاعدي + منع التكرار)
  - `app/Http/Controllers/CheckbookController.php` + `routes/web.php` (P1-1c/d: مسار الرقم التالي + `limit`)
  - `resources/views/benefits/partials/expected_check_number.blade.php` (جديد، P1-1c/d)
  - `tests/Feature/CheckDisbursementServiceTest.php` (P1-1a/c)
  - `tests/Feature/NextCheckNumberEndpointTest.php` (جديد، P1-1c/d)
  - `tests/Feature/MultipleHeirsCheckSequenceTest.php` (جديد، P1-1d)
  - `resources/views/benefits/claims/pdf.blade.php` (جديد، P1-2a)
  - `tests/Feature/BenefitClaimPdfTest.php` (جديد، P1-2a)
  - `tests/Feature/BenefitClaimTest.php` (اختباران جديدان فقط في P1-1b)
  - `docs/*` (توثيق)

# خريطة أسبقية مصادر الحقيقة للقواعد والنسب اللائحية والاكتوارية (SET-02)
## صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)

> **وثيقة معمارية حاسمة:**  
> تحدد هذه الوثيقة خريطة أسبقية واحدة وحصرية (Single Source of Truth) لكافة القواعد والنسب والمعاملات المالية في نظام "سند"، منعاً لأي ازدواجية أو تعارض صامت بين المخازن المتعددة.

---

## 1. هرمية مصادر الحقيقة حسب طبيعة البيانات (Precedence Hierarchy)

### أ. معاملات المزايا التأمينية ومكافأة نهاية الخدمة (Benefit Calculation Parameters)
المعاملات: `actual_service_factor` (معامل الخدمة الفعلية), `credited_service_factor` (معامل الخدمة السابقة), `resignation_refund_percentage` (نسبة رد اشتراكات الاستقالة), `resignation_refund_type` (نوع رد الاستقالة).

1. **الأولوية الأولى (Primary):** الدراسة الاكتوارية السارية في تاريخ التسوية (`FundConfigService::actuarialStudyAsOf($settlementDate)`).
   - إذا وجدت دراسة اكتوارية نشطة تغطي تاريخ الواقعة (المعاش/الوفاة/الاستقالة)، تُعتمد معاملاتها حصرياً.
2. **الأولوية الثانية (Fallback):** النسخة اللائحية السارية في تاريخ التسوية (`FundConfigService::ruleAsOf($key, $settlementDate)`).
   - في حال عدم وجود دراسة اكتوارية صريحة لتاريخ محدد، يُرجع لقيم جدول النسخ اللائحية `bylaw_versions`.
3. **الأولوية الثالثة (Baseline):** القواعد المرجعية للائحة التأسيسية (`FundConfigService::defaultBylawRules()`).
   - القيم الصادرة بقرار وزير الاقتصاد رقم 548 لسنة 1994.

### ب. القواعد والضوابط اللائحية العامة (29 قاعدة لائحية)
القواعد الموثقة في `docs/RULES_REGISTER.md` وتشمل:
`has_founder_privilege`, `fund_start_date`, `founder_cutoff_date`, `past_service_cutoff_date`, `past_service_max_years`, `retirement_age`, `min_death_disability_months`, `partial_disability_percentage`, `short_service_threshold_years`, `mass_exit_threshold_percentage`, `admin_expenses_limit`, `max_loan_percentage_fund`, `max_loan_percentage_member`, `loan_max_multiplier`, `loan_max_term_months`, `loan_interest_rate`, إلخ.

1. **الأولوية الأولى (Primary):** نسخة اللائحة السارية تاريخياً من جدول `bylaw_versions` عبر `FundConfigService::ruleAsOf($key, $date)`.
2. **الأولوية الثانية (Fallback):** قواعد هوية الصندوق `FundProfile::bylaw_rules`.
3. **الأولوية الثالثة (Baseline):** الافتراضات التأسيسية لقرار 548 لسنة 1994 (`defaultBylawRules()`).

### ج. نسب اشتراكات الأعضاء بالخدمة (Monthly Contribution Rates)
- **المصدر الوحيد للحقيقة (Sole Source of Truth):** جدول `contribution_rates` (وفق الفئات العمرية وسنة السريان).
- **حقول `actuarial_studies.member_rate_*`:** حقول غير مستخدمة ومصنفة كـ `@deprecated` وتمت إزالتها من شاشات العرض والإدخال وفقاً للتوجيه `SET-01`.

### د. نسب اشتراكات الإعارات والإجازات بدون مرتب (Secondment & Unpaid Leave Rates)
- **المصدر الوحيد للحقيقة:** جدول `secondment_rates`.
- **حقول `actuarial_studies.secondment_rate_*`:** حقول غير مستخدمة ومصنفة كـ `@deprecated` وفقاً للتوجيه `SET-01`.

### هـ. نسب سن الخروج ومكافأة مدة الخدمة المؤهلة (Exit Age Percentages)
- **المصدر الوحيد للحقيقة:** جدول `exit_age_percentages` (المادة 9 والمادة 20).

### و. رسوم الانضمام والعضوية الجديدة (Membership Fees)
- **المصدر الوحيد للحقيقة:** جدول `membership_fees` وقاعدة `new_member_fixed_fee_months`.

### ز. مخزن الإعدادات المتوازي لقواعد السلف والقروض (`settings` Table)
- **طبيعة المخزن:** مرآة تشغيلية متزامنة (Operational Synchronized Mirror) للمفاتيح الثمانية (`loan_interest_rate`, `loan_max_multiplier`, `loan_max_term_months`, `loan_delay_penalty_percentage`, `enable_loan_delay_penalty`, `enable_loan_opportunity_cost`, `loan_delay_calculation_mode`, `loan_delay_base`).
- **آلية التزامن:** تُحدّث تلقائياً عند حفظ وتعديل القواعد اللائحية في `FundSettingsController::updateRules`.
- **حماية التماسك:** يوفر `FundConfigService::checkParallelStoresConsistency()` فحصاً برمجياً آلياً للتأكد من عدم وجود أي تباعد بين جدول `settings` والنسخة اللائحية السارية `bylaw_versions`.

---

## 2. جدول حسم الازدواجية والمصادر

| المفهوم المالي | المخازن السابقة | المصدر المعتمد الحصري | الدالة / المسار البرمجي المعتمد |
|---|---|---|---|
| نسب اشتراكات الأعضاء | `contribution_rates` + `actuarial_studies` | `contribution_rates` | `Member::getContributionRate()` & `BenefitCalculationService` |
| نسب اشتراكات الإعارات | `secondment_rates` + `actuarial_studies` | `secondment_rates` | جدول `secondment_rates` |
| معاملات المزايا ومكافأة التقاعد | `actuarial_studies` + `bylaw_versions` | `actuarialStudyAsOf` ثم `ruleAsOf` | `BenefitCalculationService::calculate()` |
| قواعد السلف والمهل وغرامات التأخير | `bylaw_versions` + `settings` + `actuarial_studies` | `bylaw_versions` (ومرآة `settings` المتزامنة) | `FundConfigService::ruleAsOf()` |
| نسب مكافأة سن الخروج | `exit_age_percentages` | `exit_age_percentages` | `BenefitCalculationService::getAgeExitPercentage()` |

---

## 3. التحقق الآلي من التماسك (Automated Consistency Verification)

- تم إدراج فحص التماسك في اختبارات النظام `tests/Feature/Settings/SingleSourceOfTruthConsistencyTest.php`.
- يمنع النظام وجود أي تباعد غير موثق بين النسخ اللائحية والمخازن المتوازية.

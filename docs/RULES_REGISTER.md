# سجل القواعد والنسب اللائحية الرسمية (Rules Register)
## صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)

> **وثيقة مرجعية ملزمة (Single Source of Truth):**  
> يوثق هذا السجل كافة القواعد والنسب اللائحية والاكتوارية المخزنة والمفعلة عبر جدول النسخ اللائحية `bylaw_versions` في نظام "سند" المالي.
> تخضع كافة هذه القواعد لمتطلبات التدقيق الجنائي المالي (Forensic Financial Audit)، وقرار وزير الاقتصاد رقم **548 لسنة 1994**، وأحكام القانون رقم **54 لسنة 1975** وتعديلاته.
> للاطلاع على خريطة أسبقية المصادر الكاملة ومعالجة الازدواجية البرمجية، راجع وثيقة [خريطة أسبقية مصادر الحقيقة (SET-02)](SINGLE_SOURCE_OF_TRUTH_HIERARCHY.md).

---

## 1. فهرس القواعد اللائحية (30 قاعدة لائحية)

| # | المفتاح البرمجي (`Key`) | الوصف بالعربية | المادة القانونية والمستند | مكان التطبيق في الكود | الاختبار المقابل | الحالة القانونية |
|---|---|---|---|---|---|---|
| 1 | `subscription_rate_basic` | نسبة اشتراك العضو من الأجر الأساسي شهرياً | المادة 7 (فقرة أ) من القرار 548 لسنة 1994 | `MemberHistoricalMatrixService::calculateExpected()` | `Phase2DeadSettingsAndPrecisionTest` & `MemberSubscriptionsSmartGridTest` | **بانتظار قرار (L-02)** (3% لائحياً مقابل 4-7% وفق شرائح السن) |
| 2 | `subscription_rate_variable` | نسبة اشتراك العضو من الأجور المتغيرة والبدلات | المادة 7 (فقرة ب) من القرار 548 لسنة 1994 | `MemberHistoricalMatrixService::calculateExpected()` | `MemberSubscriptionsSmartGridTest` | **مؤكدة** (5% من الأجور الإضافية والمتغيرة) |
| 3 | `has_founder_privilege` | ميزة العضو المؤسس (إعفاء من رسوم الانضمام واحتساب الخدمة السابقة) | المادة 4 والمادة 24 من القرار 548 لسنة 1994 | `BenefitCalculationService::calculate()` | `BenefitCalculationServiceTest` | **مؤكدة** (تمنح لمن انضم قبل 1-9-1994) |
| 4 | `fund_start_date` | تاريخ التأسيس الفعلي وسريان اللائحة التأسيسية للصندوق | المادة الأولى من القرار 548 لسنة 1994 (1 يونيو 1994) | `FundConfigService` & `BenefitCalculationService` | `BylawVersioningTest` | **مؤكدة** (`1994-06-01`) |
| 5 | `founder_cutoff_date` | آخر موعد قانوني لاعتبار العضو مؤسساً (مهلة 3 أشهر) | المادة 4 من القرار 548 لسنة 1994 (1 سبتمبر 1994) | `BenefitCalculationService::calculate()` | `BenefitCalculationServiceTest` | **مؤكدة** (`1994-09-01`) |
| 6 | `past_service_cutoff_date` | أقصى تاريخ رجعي لاحتساب مدة الخدمة السابقة المحتسبة | المادة 8 من القرار 548 لسنة 1994 (20 سنة قبل التأسيس) | `BenefitCalculationService::calculate()` | `BenefitManualAcceptanceTest` | **مؤكدة** (`1974-06-01`) |
| 7 | `past_service_max_years` | الحد الأقصى لسنوات الخدمة السابقة المحتسبة للعضو المؤسس | المادة 8 من القرار 548 لسنة 1994 (20 سنة كحد أقصى) | `BenefitCalculationService::calculate()` | `BenefitManualAcceptanceTest` | **مؤكدة** (20 سنة) |
| 8 | `retirement_age` | سن التقاعد القانوني وبلوغ سن المعاش الإلزامي | المادة 8 (بند 1) من القرار 548 لسنة 1994 وقانون الخدمة المدنية | `BenefitCalculationService::resolveCaseType()` | `GoldenBenefitTest` | **مؤكدة** (60 سنة) |
| 9 | `actual_service_factor` | معامل مكافأة نهاية الخدمة عن كل سنة خدمة فعلية بالصندوق | المادة 8 (بند 1) من القرار 548 لسنة 1994 (شهر ونصف) | `BenefitCalculationService::calculate()` | `GoldenBenefitTest` | **مؤكدة** (1.5 شهر / سنة) |
| 10 | `previous_service_factor` | معامل مكافأة الخدمة السابقة على التأسيس عن كل سنة | المادة 8 (بند 1) من القرار 548 لسنة 1994 (20% من شهر) | `BenefitCalculationService::calculate()` | `GoldenBenefitTest` | **مؤكدة** (0.20 شهر / سنة) |
| 11 | `min_death_disability_months` | الحد الأدنى لشهور مكافأة الوفاة أو العجز الكلي المستديم | المادة 8 (بند 2) من القرار 548 لسنة 1994 (10 أشهر) | `BenefitCalculationService::calculate()` | `GoldenBenefitTest` & `BenefitClaimTest` | **مؤكدة (L-11)** (10 أشهر كحد أدنى للمكافأة) |
| 12 | `partial_disability_percentage` | نسبة استحقاق مكافأة العجز الجزئي المنهي للخدمة | المادة 8 (بند 3) من القرار 548 لسنة 1994 | `BenefitCalculationService::calculate()` | `GoldenBenefitTest` | **مؤكدة** (50% من مكافأة العجز الكلي) |
| 13 | `resignation_refund_percentage` | نسبة رد الاشتراكات عند الاستقالة قبل بلوغ المعاش | المادة 9 من القرار 548 لسنة 1994 | `BenefitCalculationService::calculate()` | `GoldenBenefitTest` | **مؤكدة (L-06)** (80% من إجمالي الاشتراكات المسددة) |
| 14 | `short_service_threshold_years` | الحد الأدنى لسنوات الخدمة لاستحقاق المكافأة التناسبية | المادة 9 من القرار 548 لسنة 1994 | `BenefitCalculationService::resolveCaseType()` | `Phase2DeadSettingsAndPrecisionTest` | **مؤكدة (T-19)** (5 سنوات تفصل بين رد الاشتراكات والمكافأة) |
| 15 | `mass_exit_threshold_percentage` | نسبة انسحاب الأعضاء المعتبرة خروجاً جماعياً مهدداً للصندوق | المادة 23 من القرار 548 لسنة 1994 (خروج 20% فأكثر) | `BenefitCalculationService::resolveCaseType()` | `GoldenBenefitTest` | **مؤكدة (L-09)** (20% من جملة الأعضاء) |
| 16 | `admin_expenses_limit` | الحد الأقصى للمصروفات الإدارية السنوية من حصيلة الاشتراكات | المادة 21 من القرار 548 لسنة 1994 (3% كحد أقصى) | `ComplianceService::checkAdminExpenses()` | `Phase2DeadSettingsAndPrecisionTest` | **مؤكدة (T-18)** (3% من إجمالي إيرادات الاشتراكات) |
| 17 | `max_loan_percentage_fund` | سقف محفظة السلف الإجمالية كنسبة من أموال الصندوق المودعة | المادة 17 من القرار 548 لسنة 1994 (25% كحد أقصى) | `ComplianceService::checkLoanPortfolioLimit()` | `Phase2DeadSettingsAndPrecisionTest` | **مؤكدة (T-18/L-05)** (25% من إجمالي الودائع والسيولة) |
| 18 | `max_loan_percentage_member` | سقف القرض للعضو الفرد كنسبة من رصيد اشتراكاته | المادة 12 من لائحة السلف والقروض | `LoanController::store()` | `LoanTest` | **مؤكدة (T-18)** (75% من رصيد اشتراكات العضو) |
| 19 | `loan_max_multiplier` | أقصى مضاعف لمرتب العضو لمنح القرض الحسن | لائحة السلف والقروض وقرارات مجلس الإدارة | `LoanController::store()` | `LoanTest` | **مؤكدة** (5 أضعاف صافي المرتب الشهري) |
| 20 | `loan_max_term_months` | الحد الأقصى لعدد شهور سداد القرض | المادة 13 من لائحة السلف والقروض | `LoanController::store()` | `LoanTest` | **مؤكدة** (36 شهراً) |
| 21 | `loan_interest_rate` | العائد الإداري والتكافلي السنوي على القروض والسلف | المادة 14 من لائحة السلف وقرارات مجلس الإدارة | `LoanController` & `LoanSettlement` | `LoanTest` | **مؤكدة** (12.5% سنوياً متناقصة / بسيطة) |
| 22 | `loan_delay_penalty_percentage` | غرامة التأخير الشهرية عن الأقساط المتعثرة | المادة 16 من لائحة السلف والقروض | `LoanController` & `LoanSettlement` | `LoanTest` | **بانتظار قرار (L-03)** (5% شهرياً مقابل 12.5% سنوياً) |
| 23 | `loan_delay_rate` | معدل فائدة التأخير السنوية المحجوزة للتعثر | لائحة السلف وتعديلات مجلس الإدارة | `LoanController` (محجوزة لحين حسم L-03) | `Phase2DeadSettingsAndPrecisionTest` | **بانتظار قرار (L-03)** (12.5% سنوياً) |
| 24 | `secondment_delay_interest_rate` | فائدة التأخير السنوية على اشتراكات الإعارات والإجازات الخاصة | المادتان 10 و 12 من القرار 548 لسنة 1994 | `MemberUnpaidLeaveController` & `MonthlySubscriptionController` | `MemberUnpaidLeaveTest` | **مؤكدة** (12.5% سنوياً) |
| 25 | `waive_future_interest_on_early_settle` | إسقاط الفوائد المستقبلية عند السداد المعجل للقرض | قرارات مجلس الإدارة ومبدأ الشريعة في حظر الربا | `AcceleratedLoanSettlementService::settle()` | `LoanTest` | **مؤكدة** (`true` - يسقط العائد عن المدة المتبقية) |
| 26 | `enable_maker_checker` | تفعيل مبدأ الفصل بين مهام المنشئ والمعتمد (Maker-Checker) | معايير الحوكمة الرقابية للهيئة العامة للرقابة المالية | `VoucherController` & `JournalEntryController` | `SettingsGovernanceTest` | **مؤكدة** (`true` - يمنع اعتماد المنشئ لحركته) |
| 27 | `max_cash_payment_amount` | الحد الأقصى لأي عملية صرف نقدي فردية من الخزينة | المادة 18 من القرار 548 لسنة 1994 (500 جنيه) | `VoucherController::store()` | `Phase2DeadSettingsAndPrecisionTest` | **مؤكدة (T-22/L-04)** (500.00 ج.م وما زاد بشيك مصرفي) |
| 28 | `max_cash_on_hand` | سقف العهدة النقدية المستديمة المسموح ببقائها بالخزينة | المادة 18 وقرارات الرقابة المالية للعهدة المستديمة | `VoucherController` & `ComplianceService` | `Phase2DeadSettingsAndPrecisionTest` | **مؤكدة (T-22/L-04)** (10,000.00 ج.م كحد أقصى للعهدة) |
| 29 | `new_member_fixed_fee_months` | رسم القيد الثابت للأعضاء الجدد (معادل أجر نصف شهر) | المادة 6 من القرار 548 لسنة 1994 | `SettingController::storeMembershipFee()` | `Phase2DeadSettingsAndPrecisionTest` | **مؤكدة** (0.5 شهر من أجر بدء الاشتراك) |
| 30 | `allocate_loan_fractions_to_first_installment` | جمع كسور أقساط القرض وإضافتها للقسط الأول لتساوي باقي الأقساط | لائحة السلف وسياسة التقريب LN-20 | `FundConfigService::calculateLoanInstallmentSchedule()` | `LoanTest::test_ln20_allocate_fractions_setting_can_be_toggled_with_effective_from_date` | **مؤكدة ومَرنة بتاريخ سريان** (`true` افتراضياً وتقبل التفعيل/التعطيل) |
| 31 | `pensionable_wage_rule` | قاعدة ومصدر وعاء احتساب الميزة التأمينية (الأجر الوظيفي الساري / متوسط N شهراً / دراسة اكتوارية بسقف مالي) | المادتان 12 و14 من القرار 548 لسنة 1994 ومحرك وعاء الأجر | `PensionableWageRuleService::resolvePensionableWage()` | `PensionableWageRulesEngineTest` | **مؤكدة ومَرنة بحسب التتابع الزمني وسقف الوعاء** |
| 32 | `enable_manual_check_selection` | إتاحة اختيار/إدخال رقم الشيك يدوياً بدلاً من الالتزام بالتسلسل الآلي الإلزامي للدفتر | سياسة إدارة الخزينة والصرف بالصندوق | `FundConfigService::isManualCheckSelectionEnabled()` & `CheckDisbursementService` | `CheckDisbursementServiceTest` | **مؤكدة ومَرنة** (`true` افتراضياً وتقبل التبديل من الإعدادات) |
| 33 | `enable_benefit_fraction_deduction` | خصم الكسور العشرية (القروش) من صافي الميزة التأمينية المنصرفة وتوجيهها لحساب إيرادات أخرى (`4201`) | سياسة الصرف البنكي وتفقيط الشيكات | `BenefitCalculationService::splitWholeAndFraction()` & `BenefitClaimController::pay()` | `BenefitClaimSettlementAccountingTest` | **مؤكدة ومَرنة** (`true` افتراضياً وتقبل التبديل من الإعدادات) |

---

## 2. جدول المسائل القانونية المعلقة (Pending Legal Decisions)

وفقاً لخطة المعالجة `SANAD_SETTINGS_FIX_SPEC.md`، يتم الحفاظ على الحياد البرمجي والتوثيقي التام دون أي افتراض عشوائي للمسائل المعلقة التالية:

| الرمز | المسألة | القيمة الحالية بالنظام | الخيارات المطروحة | الإجراء المطلوب للحسم |
|---|---|---|---|---|
| **L-01** | القانون الحاكم المنظم | قانون 54 لسنة 1975 | قانون 54 لسنة 1975 أم قانون التأمين الموحد 155 لسنة 2024 | إفادة رسمية من المستشار القانوني للصندوق حول توفيق الأوضاع |
| **L-02** | نسبة اشتراك العضو الأساسي | 3% باللائحة، 4-7% بشرائح السن | 3% ثابتة أم تدرج حسب سن الاشتراك (4%، 5%، 6%، 7%) | قرار جمعية عمومية / موافقة الرقابة المالية على الدراسة الاكتوارية |
| **L-03** | فائدة/غرامة التأخير على القروض | 5% شهرياً و 12.5% سنوياً | اعتماد إحدى النسبتين أو إلغاء الغرامة الربوية | اعتماد مجلس الإدارة لتحديث لائحة السلف والقروض |
| **L-08** | الاستقالة قبل 5 سنوات خدمة | رد 80% من الاشتراكات | عدم الصرف مطلقاً أم رد الاشتراكات بدون عائد | إفادة مجلس الإدارة بالرأي اللائحي الحاكم للخروج المبكر |
| **L-12** | النقل السيادي للجهات الحكومية الأخرى | تسوية كاستقالة أو معاش | نقل اشتراكات للصندوق الآخر أم صرف استحقاق كامل | مراجعة قرارات الضم الحكومي والتبادل بين الصناديق |

---

## 3. آلية استدعاء القواعد في محركات النظام

1. **الاستدعاء اللائحي التاريخي:**
   يتم عبر المحرك المركزي `FundConfigService`:
   ```php
   // استرجاع القيمة السارية في تاريخ واقعة محددة (تاريخ الوفاة، الخروج، أو صرف القرض)
   $ruleValue = FundConfigService::ruleAsOf('subscription_rate_basic', $effectiveDate);
   ```
2. **الاسترجاع الآمن مع الحماية من الغياب:**
   في حال غياب المفتاح، يفشل النظام صراحة بـ `BylawRuleMissingException` ويمنع التخمين أو استخدام قيم افتراضية غير موثقة.
3. **تجميد النسخة المطبقة (Freezing):**
   عند حفظ مطالبة الميزة `BenefitClaim`، تُحفظ القواعد المطبقة كـ JSON في عمود `bylaw_snapshot` لمنع أي تعديل لاحق.

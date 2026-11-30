# تقرير التدقيق المعماري وتجربة المستخدم الشامل (READ-ONLY UX AUDIT)
## نظام سند المالي — صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)

> **تاريخ التدقيق:** نوفمبر 2026  
> **طبيعة الفحص:** فحص قراءة فقط (READ-ONLY) لهندسة الواجهات وتدفق العمليات والربط المحاسبي التلقائي.  
> **الضوابط الأمنية:** التقرير خالٍ تماماً من أي بيانات حقيقية، أو أسرار اعتماد، أو قيم `.env`.

---

## الفهرس العام للتقرير
1. **القسم الأول: خريطة المسارات والمتحكمات والواجهات (Task Areas Mapping)**
   - تشمل مجالات العمل الـ 13 المحددة مع جداول المسارات والمتحكمات والنوافذ المنبثقة.
2. **القسم الثاني: رحلات المستخدم الرئيسية وحساب الشاشات والنقرات (User Workflows & Click Audits)**
   - التدفق التفصيلي لـ 6 عمليات أساسية مع إجمالي عدد الشاشات والنقرات والنوافذ.
3. **القسم الثالث: هندسة القوالب وتوزيع المساحة البصرية (Layout, Paradigms & Space Waste)**
   - ملفات التخطيط (`layouts/app`, `layouts/print`)، أنماط فتح النوافذ، ومناطق اختناق المساحة.
4. **القسم الرابع: الشجرة الكاملة للإعدادات والمفاتيح (Complete Settings Tree & Flagged Duplicates)**
   - شجرة الإعدادات الموحدة والمستقلة، جداول المفاتيح، ورصد التكرارات والخلل الهيكلي.
5. **القسم الخامس: تدقيق التوجيه المحاسبي الآلي والقيود المزدوجة (Forensic Accounting Auto-Posting)**
   - التحقق الجنائي من الترحيل التلقائي للاشتراكات، السلف، الأقساط، المزايا، والإيداعات.

---

# القسم الأول: خريطة المسارات والمتحكمات والواجهات (Task Areas Mapping)

يوثق هذا القسم كافة المكونات البرمجية المسؤولة عن تشغيل كل نطاق من نطاقات العمل الـ 13 بالنظام:

### 1. ملف وهوية الصندوق (Fund Profile)
- **الغرض المؤسسي:** ضبط البيانات القانونية للصندوق (القرار الوزاري 548 لسنة 1994، رقم التسجيل بالهيئة، الشعار، الترويسات الرسمية).
- **المتحكم المسؤول:** `App\Http\Controllers\FundSettingsController`
- **المسارات:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `settings/fund` | `settings.fund.index` | `FundSettingsController@index` | `settings.index` (Tab `#identity`) |
  | `POST` | `settings/fund/profile` | `settings.fund.profile.update` | `FundSettingsController@updateProfile` | إعادة توجيه مع رسالة نجاح |
- **النوافذ المنبثقة والواجهات:**
  - يتم استعراضه ضمن التبويب الأول في مركز الإعدادات الموحد `settings/tabs/identity.blade.php`.
  - نافذة تعديل بيانات الهوية والشعار المؤسسي (`#editFundProfileModal`).

---

### 2. أعضاء مجلس الإدارة ومحاضر الجلسات (Board Members & Meeting Minutes)
- **الغرض المؤسسي:** حوكمة إدارة الصندوق، توثيق تشكيل مجلس الإدارة المعتمد، وجلسات اتخاذ القرارات ومحاضر الاجتماعات.
- **المتحكمات:** `BoardMemberController`, `MeetingMinuteController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `board-members` | `board-members.index` | `BoardMemberController@index` | `board-members.index` |
  | `GET` | `board-members/create` | `board-members.create` | `BoardMemberController@create` | `board-members.create` |
  | `POST` | `board-members` | `board-members.store` | `BoardMemberController@store` | إعادة توجيه |
  | `GET` | `board-members/{id}/edit`| `board-members.edit` | `BoardMemberController@edit` | `board-members.edit` |
  | `POST` | `board-members/reorder` | `board-members.reorder`| `BoardMemberController@reorder` | استجابة JSON |
  | `GET` | `board-members/print` | `board-members.print` | `BoardMemberController@print` | `board-members.print` |
  | `GET` | `meeting-minutes` | `meeting-minutes.index`| `MeetingMinuteController@index` | `legal_registers.meeting_minutes.index` |
  | `GET` | `meeting-minutes/create`| `meeting-minutes.create`| `MeetingMinuteController@create`| `legal_registers.meeting_minutes.create` |
  | `GET` | `meeting-minutes/{id}` | `meeting-minutes.show` | `MeetingMinuteController@show` | `legal_registers.meeting_minutes.show` |
  | `GET` | `meeting-minutes/{id}/print`| `meeting-minutes.print`| `MeetingMinuteController@printMinute`| `legal_registers.meeting_minutes.print` |

---

### 3. مديرو ومشغلو الصندوق والمستخدمين (Fund Managers & User Access)
- **الغرض المؤسسي:** إدارة الفريق التنفيذي والمحاسبي، مشغلي الصندوق، وسجل الصلاحيات والفصل بين المهام (Maker-Checker).
- **المتحكمات:** `FundOperatorController`, `UserController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `fund-operators` | `fund-operators.index` | `FundOperatorController@index` | `fund-operators.index` |
  | `GET` | `fund-operators/create` | `fund-operators.create` | `FundOperatorController@create` | `fund-operators.create` |
  | `POST` | `fund-operators` | `fund-operators.store` | `FundOperatorController@store` | إعادة توجيه |
  | `GET` | `fund-operators/{id}/edit`| `fund-operators.edit` | `FundOperatorController@edit` | `fund-operators.edit` |
  | `GET` | `fund-operators/print` | `fund-operators.print` | `FundOperatorController@print` | `fund-operators.print` |
  | `GET` | `users` | `users.index` | `UserController@index` | `users.index` |
  | `GET` | `users/create` | `users.create` | `UserController@create` | `users.create` |
  | `GET` | `users/{id}/edit` | `users.edit` | `UserController@edit` | `users.edit` |

---

### 4. بيانات الأعضاء والتدرج الوظيفي وتاريخ الأجور (Member Data & Careers)
- **الغرض المؤسسي:** إدارة سجلات 32 عاماً للأعضاء المشتركين بالصندوق، التدرج الوظيفي، جهات العمل، وتدرج الأجور التأمينية.
- **المتحكمات:** `MemberController`, `MemberSalaryController`, `MemberCareerMovementController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `members` | `members.index` | `MemberController@index` | `members.index` |
  | `GET` | `members/create` | `members.create` | `MemberController@create` | `members.create` |
  | `POST` | `members` | `members.store` | `MemberController@store` | إعادة توجيه إلى `members.show` |
  | `GET` | `members/{id}` | `members.show` | `MemberController@show` | `members.show` |
  | `GET` | `members/{id}/edit` | `members.edit` | `MemberController@edit` | `members.edit` |
  | `GET` | `members/{id}/statement` | `members.statement` | `MemberController@statement` | `members.statement` |
  | `GET` | `members/{id}/print-statement` | `members.print_statement` | `MemberController@printStatement` | `members.print_statement` |
  | `GET` | `member-salaries` | `member-salaries.index` | `MemberSalaryController@index` | `members.salaries.index` |
  | `POST` | `members/import` | `members.import` | `MemberController@importExcel` | إعادة توجيه |
  | `GET` | `members/template/download` | `members.template` | `MemberController@downloadTemplate` | تنزيل ملف Excel |
  | `GET` | `members/search/ajax` | `members.search.ajax` | `MemberController@ajaxSearch` | استجابة JSON للبحث السريع |

---

### 5. الاشتراكات الشهرية وتسوية المرتبات (Monthly Subscriptions & Payroll)
- **الغرض المؤسسي:** توريد واحتساب ومطابقة اشتراكات الأعضاء شهرياً، استيراد كشوف المرتبات، والتحصيل عبر الخزينة.
- **المتحكمات:** `MonthlySubscriptionController`, `PayrollReconciliationController`, `SubscriptionEnrollmentController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `payroll-reconciliation` | `payroll_reconciliation.index` | `PayrollReconciliationController@index` | `salaries.reconciliation.index` |
  | `GET` | `payroll-reconciliation/matrix` | `payroll_reconciliation.matrix` | `PayrollReconciliationController@matrix` | `salaries.reconciliation.matrix` |
  | `POST` | `payroll-reconciliation/preview` | `payroll_reconciliation.preview` | `PayrollReconciliationController@preview` | `salaries.reconciliation.preview` |
  | `POST` | `payroll-reconciliation/commit` | `payroll_reconciliation.commit` | `PayrollReconciliationController@commit` | إعادة توجيه + قيد آلي |
  | `GET` | `subscriptions` | `subscriptions.index` | `MonthlySubscriptionController@index` | `subscriptions.index` |
  | `GET` | `subscriptions/counter-collection` | `subscriptions.counter-collection` | `MonthlySubscriptionController@counterCollectionView` | `subscriptions.counter_collection` |
  | `POST` | `subscriptions/counter-collection` | `subscriptions.post-counter-payment` | `MonthlySubscriptionController@postCounterPayment` | إعادة توجيه + قيد آلي |
  | `GET` | `subscriptions/department-batch` | `subscriptions.department-batch` | `MonthlySubscriptionController@departmentBatchView` | `subscriptions.department_batch` |
  | `POST` | `subscriptions/department-batch` | `subscriptions.post-department-batch` | `MonthlySubscriptionController@postDepartmentBatchPayment` | إعادة توجيه + قيد آلي |
  | `POST` | `subscriptions/generate` | `subscriptions.generate` | `MonthlySubscriptionController@generate` | إعادة توجيه |

---

### 6. الإجازات بدون مرتب ورد الاشتراكات (Unpaid Leaves & Non-Payment)
- **الغرض المؤسسي:** توثيق الإجازات الخاصة والإعارات ورعاية الطفل، معالجة فترات الانقطاع، ومتابعة سداد الاشتراكات المتأخرة.
- **المتحكم المسؤول:** `MemberUnpaidLeaveController`, `RefundController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `unpaid-leaves` | `unpaid-leaves.index` | `MemberUnpaidLeaveController@index` | `unpaid_leaves.index` |
  | `POST` | `unpaid-leaves` | `unpaid-leaves.store` | `MemberUnpaidLeaveController@store` | إعادة توجيه |
  | `GET` | `unpaid-leaves/report` | `unpaid-leaves.report` | `MemberUnpaidLeaveController@report` | `unpaid_leaves.report` |
  | `GET` | `unpaid-leaves/print` | `unpaid-leaves.print` | `MemberUnpaidLeaveController@printReport` | `unpaid_leaves.print` |
  | `GET` | `payroll-reconciliation/refunds` | `payroll_reconciliation.refunds.index` | `RefundController@index` | `payroll-reconciliation.refunds.index` |
  | `GET` | `payroll-reconciliation/refunds/create` | `payroll_reconciliation.refunds.create` | `RefundController@create` | `payroll-reconciliation.refunds.create` |

---

### 7. السلف والقروض ومذكرات الاعتماد (Loans & Memos)
- **الغرض المؤسسي:** إدارة دورة السلف بالصندوق (تقديم الطلب، فحص الأهلية والضامن، إعداد مذكرة الصرف، إصدار الشيكات، وسداد الأقساط).
- **المتحكمات:** `LoanController`, `LoanMemoController`, `LoanInstallmentController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `loans` | `loans.index` | `LoanController@index` | `loans.index` |
  | `GET` | `loans/create/{memberId?}` | `loans.create` | `LoanController@create` | `loans.create` |
  | `POST` | `loans` | `loans.store` | `LoanController@store` | إعادة توجيه إلى `loans.show` |
  | `GET` | `loans/{id}` | `loans.show` | `LoanController@show` | `loans.show` |
  | `GET` | `loans/approvals` | `loans.approvals` | `LoanController@approvals` | `loans.approvals` |
  | `POST` | `loans/{id}/approve` | `loans.approve` | `LoanController@approve` | إعادة توجيه + قيد آلي |
  | `POST` | `loans/memos` | `loans.memos.store` | `LoanController@storeMemo` | إعادة توجيه |
  | `GET` | `loans/memos/{id}/print` | `loans.memos.print` | `LoanController@printMemo` | `loans.print_memo` |
  | `POST` | `loans/memos/{id}/approve` | `loans.memos.approve` | `LoanController@approveMemo` | إعادة توجيه + قيد آلي |
  | `POST` | `loans/{id}/pay-installment` | `loans.pay-installment` | `LoanController@payInstallment` | إعادة توجيه + قيد آلي |
  | `GET` | `loans/{id}/settlement` | `loans.settlement.create` | `LoanController@settlementForm` | `loans.settle` |
  | `POST` | `loans/{id}/settle` | `loans.settle` | `LoanController@settle` | `loans.settlement` + قيد آلي |

---

### 8. المزايا التأمينية ومطالبات الصرف والورثة (Insurance Benefits & Claims)
- **الغرض المؤسسي:** احتساب مكافأة نهاية الخدمة وفق القرار 548 لسنة 1994، تسوية المستحقات، مقاصة القروض، والصرف للورثة الشرعيين.
- **المتحكمات:** `BenefitController`, `BenefitClaimController`, `OverpaymentRecoveryController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `benefits/claims` | `benefits.claims.index` | `BenefitClaimController@index` | `benefits.claims.index` |
  | `GET` | `benefits/claims/create` | `benefits.claims.create` | `BenefitClaimController@create` | `benefits.claims.create` (يتضمن `shared_form`) |
  | `POST` | `benefits/claims/preview` | `benefits.claims.preview` | `BenefitClaimController@preview` | استجابة JSON للحساب المباشر |
  | `POST` | `benefits/claims` | `benefits.claims.store` | `BenefitClaimController@store` | إعادة توجيه إلى `claims.show` |
  | `GET` | `benefits/claims/{claim}` | `benefits.claims.show` | `BenefitClaimController@show` | `benefits.claims.show` |
  | `POST` | `benefits/claims/{claim}/approve` | `benefits.claims.approve` | `BenefitClaimController@approve` | إعادة توجيه |
  | `POST` | `benefits/claims/{claim}/pay` | `benefits.claims.pay` | `BenefitClaimController@pay` | إعادة توجيه + قيد آلي |
  | `POST` | `benefits/claims/{claim}/sync-snapshot` | `benefits.claims.sync_snapshot` | `BenefitClaimController@syncSnapshot` | إعادة توجيه (مزامنة الملاحظة 16) |
  | `GET` | `benefits/claims/{claim}/dossier` | `benefits.claims.dossier` | `BenefitClaimController@dossier` | `benefits.claims.dossier` |
  | `GET` | `benefits/claims/retroactive` | `benefits.claims.retroactive` | `BenefitClaimController@retroactiveDifferences` | `benefits.claims.retroactive` |

---

### 9. الاستثمارات والودائع وأذون الخزانة (Investments & Term Deposits)
- **الغرض المؤسسي:** إدارة المحفظة الاستثمارية للصندوق، الودائع البنكية، شهادات الاستثمار، وحساب عوائد الفوائد الدورية.
- **المتحكم المسؤول:** `InvestmentController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `investments` | `investments.index` | `InvestmentController@index` | `investments.index` |
  | `GET` | `investments/create` | `investments.create` | `InvestmentController@create` | `investments.create` |
  | `POST` | `investments` | `investments.store` | `InvestmentController@store` | إعادة توجيه |
  | `GET` | `investments/{id}/edit` | `investments.edit` | `InvestmentController@edit` | `investments.edit` |
  | `PUT` | `investments/{id}` | `investments.update` | `InvestmentController@update` | إعادة توجيه |

---

### 10. الإيداعات البنكية، الشيكات، وأوامر الدفع (Deposits, Checks & Vouchers)
- **الغرض المؤسسي:** إدارة حركة المقبوضات والمدفوعات، سندات القبض والصرف، دفاتر الشيكات وحالاتها (تحت التسليم، تحصيل، إلغاء، استبدال).
- **المتحكمات:** `VoucherController`, `CheckController`, `CheckbookController`, `VoucherTypeController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `vouchers` | `vouchers.index` | `VoucherController@index` | `vouchers.index` |
  | `GET` | `vouchers/create` | `vouchers.create` | `VoucherController@create` | `vouchers.create` |
  | `POST` | `vouchers` | `vouchers.store` | `VoucherController@store` | إعادة توجيه + قيد آلي |
  | `GET` | `vouchers/{voucher}` | `vouchers.show` | `VoucherController@show` | `vouchers.show` |
  | `GET` | `vouchers/{voucher}/print` | `vouchers.print` | `VoucherController@print` | `vouchers.print` |
  | `GET` | `checks` | `checks.index` | `CheckController@index` | `checks.index` |
  | `POST` | `checks/{check}/clear` | `checks.clear` | `CheckController@clear` | إعادة توجيه |
  | `POST` | `checks/{check}/replace` | `checks.replace` | `CheckController@replace` | إعادة توجيه |
  | `GET` | `checkbooks` | `checkbooks.index` | `CheckbookController@index` | `checkbooks.index` |
  | `GET` | `checkbooks/create` | `checkbooks.create` | `CheckbookController@create` | `checkbooks.create` |

---

### 11. البنوك، الحسابات البنكية، والتسويات (Banks, Accounts & Reconciliation)
- **الغرض المؤسسي:** مراقبة أرصدة الحسابات الجارية والاستثمارية لدى البنوك، مطابقة كشوف الحساب، والتسوية البنكية الشهرية.
- **المتحكمات:** `BankController`, `BankReconciliationController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `banks` | `banks.index` | `BankController@index` | `banks.index` |
  | `POST` | `banks/store` | `banks.store` | `BankController@storeBank` | إعادة توجيه |
  | `GET` | `bank-reconciliations` | `bank-reconciliations.index` | `BankReconciliationController@index` | `bank_reconciliations.index` |
  | `GET` | `bank-reconciliations/create` | `bank-reconciliations.create` | `BankReconciliationController@create` | `bank_reconciliations.create` |
  | `GET` | `bank-reconciliations/{id}/workspace` | `bank-reconciliations.workspace` | `BankReconciliationController@workspace` | `bank_reconciliations.workspace` |
  | `GET` | `bank-reconciliations/{id}/print` | `bank-reconciliations.print` | `BankReconciliationController@printReport` | `bank_reconciliations.print_report` |

---

### 12. دليل الحسابات، قيود اليومية، والفترات المالية (Chart of Accounts & GL)
- **الغرض المؤسسي:** محرك القيد المزدوج الإلزامي، شجرة الحسابات المحاسبية المؤسسية، فترات الإقفال المالي، وميزان المراجعة.
- **المتحكمات:** `AccountController`, `JournalEntryController`, `FinancialPeriodController`, `MonthlyClosingController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `accounting/accounts` | `accounting.accounts` | `AccountController@index` | `accounting.accounts` |
  | `POST` | `accounting/accounts` | `accounting.accounts.store` | `AccountController@store` | إعادة توجيه |
  | `GET` | `accounting/journal-entries` | `accounting.journal-entries.index` | `JournalEntryController@index` | `accounting.journal_entries.index` |
  | `GET` | `accounting/journal-entries/{id}` | `accounting.journal-entries.show` | `JournalEntryController@show` | `accounting.journal_entries.show` |
  | `GET` | `financial-periods` | `financial-periods.index` | `FinancialPeriodController@index` | `financial-periods.index` |
  | `GET` | `financial-periods/{id}/closing`| `financial-periods.closing` | `FinancialPeriodController@closingWizard` | `financial-periods.closing` |
  | `GET` | `monthly-closings` | `monthly_closings.index` | `MonthlyClosingController@index` | `monthly-closings.index` |
  | `GET` | `monthly-closings/{id}` | `monthly_closings.show` | `MonthlyClosingController@show` | `monthly-closings.show` |

---

### 13. التقارير المالية والاكتوارية وميزان المراجعة (Reports & Analytics)
- **الغرض المؤسسي:** تقارير المركز المالي، القوائم الختامية، استخراج ميزان المراجعة، الأستاذ العام، والنماذج الرقابية لهيئة الرقابة المالية (FRA).
- **المتحكمات:** `ReportEngineController`, `FinancialReportController`, `TreasuryReportController`, `RegulatoryReportController`
- **المسارات الأساسية:**
  | الطريقة | المسار (URI) | اسم المسار | الدالة (Action) | الواجهة (View) |
  | :--- | :--- | :--- | :--- | :--- |
  | `GET` | `reports` | `reports.index` | `ReportEngineController@index` | `reports.engine.index` |
  | `GET` | `reports/dashboard` | `reports.dashboard` | `ReportEngineController@dashboard` | `reports.dashboard.index` |
  | `GET` | `reports/trial-balance` | `reports.trial-balance` | `FinancialReportController@trialBalance` | `reports.trial_balance` |
  | `GET` | `reports/general-ledger` | `reports.general-ledger` | `FinancialReportController@generalLedger` | `reports.general_ledger` |
  | `GET` | `reports/income-statement` | `reports.income-statement` | `FinancialReportController@incomeStatement` | `reports.income_statement` |
  | `GET` | `reports/balance-sheet` | `reports.balance-sheet` | `FinancialReportController@balanceSheet` | `reports.balance-sheet` |
  | `GET` | `treasury-reports` | `treasury_reports.index` | `TreasuryReportController@index` | `reports.treasury` |
  | `GET` | `reports/regulatory` | `reports.regulatory.index` | `RegulatoryReportController@index` | `reports.regulatory.index` |

---

# القسم الثاني: رحلات المستخدم الرئيسية وحساب الشاشات والنقرات (User Workflows)

يوثق هذا القسم التدفق الفعلي للمستخدم خطوة بخطوة من شاشة البداية وحتى اعتماد الحركة والقيد المحاسبي لـ 6 عمليات جوهرية:

---

### (أ) تسجيل اشتراك شهري لعضو واحد (Record One Monthly Subscription)
**المسار الأكثر استخداماً: عبر شاشة التحصيل المباشر بالخزينة (Counter Collection)**
1. **الشاشة 1:** من القائمة العلوية/الجانبية، النقر على قسم "الاشتراكات" -> اختيار "التحصيل المباشر بالخزينة" (`/subscriptions/counter-collection`). (نقرة 1)
2. **الشاشة 1 (نفس الصفحة):** البحث عن العضو في حقل Select2 Ajax عبر إدخال الاسم أو الرقم القومي واختيار العضو من القائمة المنسدلة. (نقرة 2)
3. يتم تحميل بيانات العضو والشهور غير المسددة ومبالغ الاشتراكات تلقائياً عبر Ajax.
4. تحديد الشهر/البند المطلوب سداده (Checkboxes). (نقرة 3)
5. اختيار طريقة الدفع (نقدي / شيك / بنك) وتاريخ السداد. (نقرة 4)
6. النقر على زر "حفظ وسداد الاشتراك وإصدار إيصال التوريد". (نقرة 5)
7. **النتيجة:** ينشئ النظام سند قبض ويولد قيداً يومياً مزدوجاً آلياً (مدين الصندوق/البنك 1101، دائن الاشتراكات 4101/4102) مع إعادة توجيه إلى إيصال التوريد.
- **إجمالي عدد الشاشات:** **1 شاشة تفاعلية**
- **إجمالي عدد النقرات:** **5 نقرات فعلية**

---

### (ب) تحصيل وتسوية الاشتراكات لكافة الأعضاء مجمعة (Collect Subscriptions for ALL Members)
**المسار: منصة مطابقة كشف المرتبات الشهري (Payroll Reconciliation Matrix & Upload)**
1. **الشاشة 1:** الدخول إلى "مطابقة المرتبات الشهرية" من القائمة (`/payroll-reconciliation`). (نقرة 1)
2. النقر على زر "استيراد ملف خصومات المرتبات الشهري". (نقرة 2) -> تفتح نافذة منبثقة أو شاشة الرفع.
3. النقر على حقل اختيار الملف وتحديد ملف Excel/CSV الصادر من الهيئة. (نقرة 3)
4. تحديد شهر وسنة الاستقطاع وتاريخ استلام الإشعار. (نقرة 4)
5. النقر على زر "رفع وفحص ومطابقة الملف استباقياً". (نقرة 5)
6. **الشاشة 2:** شاشة المعاينة الذكية (`/payroll-reconciliation/preview`):
   - تعرض المطابقات المؤكدة، والوفورات، والغياب، وفروق الاشتراكات، وحالات عدم التطابق.
7. مراجعة إجمالي المبالغ والتحقق من التوازن، ثم النقر على زر "تأكيد واعتماد التوريد وترحيل القيود". (نقرة 6)
8. تظهر نافذة تأكيد نهائية (Modal Confirmation)، النقر على "نعم، اعتمد التوريد الآن". (نقرة 7)
9. **النتيجة:** معالجة جماعية لكافة الأعضاء في المعاملة الذرية (Atomic Transaction)، تحديث سجلات الاشتراكات، وإنشاء قيد اليومية المجمع تلقائياً.
- **إجمالي عدد الشاشات:** **2 شاشتان (شاشة الرفع + شاشة المعاينة والمطابقة)**
- **إجمالي عدد النقرات:** **7 نقرات فعلية**

---

### (ج) إصدار وصرف سلفة لعضو (Issue a Loan)
**المسار: دورة طلب السلفة -> فحص الضوابط -> الاعتماد وصرف الشيك**
1. **الشاشة 1:** الدخول إلى شاشة "السلف والقروض" (`/loans`). (نقرة 1)
2. النقر على زر "طلب سلفة جديد" (`/loans/create`). (نقرة 2)
3. **الشاشة 2:** شاشة تسجيل السلفة:
   - اختيار العضو عبر محرك بحث Select2 Ajax. (نقرة 3)
   - يقوم النظام آلياً بفحص الأهلية اللائحية (سن العضو، مدة الخدمة، السلف السابقة، أقصى حد مالي مسموح).
   - إدخال مبلغ السلفة المطلوب وتحديد مدة التقسيط بالشهور. (نقرة 4)
   - اختيار العضو الضامن عبر Select2 Ajax. (نقرة 5)
   - النقر على زر "احتساب جدول الأقساط ومعاينة الطلب". (نقرة 6)
   - مراجعة جدول السداد، ثم النقر على زر "حفظ وتقديم الطلب للاعتماد". (نقرة 7)
4. **الشاشة 3:** الانتقال إلى ملف السلفة (`/loans/{id}`):
   - يظهر الطلب بحالة "بانتظار الاعتماد المالي".
   - النقر على زر "اعتماد وصرف السلفة" (نقرة 8) -> تفتح نافذة الاعتماد والصرف (`#disburseLoanModal`).
5. **النافذة المنبثقة (Modal 1):**
   - اختيار الحساب البنكي المسحوب عليه الشيك. (نقرة 9)
   - إدخال رقم الشيك يدوياً أو اختياره من القائمة المنسدلة للشيكات المتاحة (الملاحظة 14). (نقرة 10)
   - النقر على زر "تأكيد الاعتماد والصرف وترحيل القيد". (نقرة 11)
6. **النتيجة:** حرق الشيك، تفعيل السلفة وجدول الأقساط، وتوليد القيد المزدوج فوراً (مدين سلف الأعضاء 1103، دائن البنك 1101).
- **إجمالي عدد الشاشات:** **3 شاشات + نافذة منبثقة واحدة**
- **إجمالي عدد النقرات:** **11 نقرة فعلية**

---

### (د) سداد قسط سلفة لعضو (Record a Loan Installment Payment)
**المسار: عبر ملف السلفة الفردي**
1. **الشاشة 1:** الدخول إلى ملف السلفة إما من قائمة السلف أو من صفحة العضو (`/loans/{id}`). (نقرة 1)
2. التمرير إلى جدول الأقساط الشهرية (Installments Schedule).
3. تحديد القسط المستحق، والنقر على أيقونة "سداد / تحصيل القسط" أمام الشهر المحدد. (نقرة 2)
4. **النافذة المنبثقة (Modal 1):** تفتح نافذة تحصيل القسط (`#payInstallmentModal`):
   - التحقق من المبلغ وتاريخ السداد واختيار طريقة التوريد (نقدي / استقطاع مرتب / بنك). (نقرة 3)
   - النقر على زر "تأكيد السداد والترحيل". (نقرة 4)
5. **النتيجة:** تحديث حالة القسط إلى "مسدد"، تحديث رصيد السلفة المتبقي، وإنشاء قيد محاسبي تلقائي (مدين الصندوق/البنك 1101، دائن سلف الأعضاء 1103).
- **إجمالي عدد الشاشات:** **1 شاشة + نافذة منبثقة واحدة**
- **إجمالي عدد النقرات:** **4 نقرات فعلية**

---

### (هـ) احتساب وصرف ميزة تأمينية (Disburse an Insurance Benefit)
**المسار: طلب تسوية -> المعاينة واللقطة المالية -> التدقيق والاعتماد -> صرف الشيك (مع دعم الورثة الشرعيين)**
1. **الشاشة 1:** الدخول إلى "المزايا التأمينية ومطالبات الصرف" (`/benefits/claims`). (نقرة 1)
2. النقر على زر "تسوية وصرف ميزة تأمينية جديدة" (`/benefits/claims/create`). (نقرة 2)
3. **الشاشة 2:** شاشة الحساب والتسوية الشاملة (`shared_form`):
   - اختيار العضو عبر Select2 Ajax. (نقرة 3)
   - اختيار سبب الخروج (بلوغ سن التقاعد، استقالة، عجز كلي، وفاة). (نقرة 4)
   - إدخال تاريخ انتهاء الخدمة وآخر أجر اشتراك أساسي. (نقرة 5)
   - النقر على زر "معاينة واحتساب استحقاق الميزة". (نقرة 6) -> ينفذ النظام الحساب الاكتواري الفوري، يسترجع رصيد السلف المسواة، ويعرض صافي الاستحقاق.
   - إذا كان الصرف لورثة: تفعيل خيار الورثة الشرعيين وتوزيع النسب (اختياري).
   - النقر على زر "حفظ واعتماد المطالبة وتجميد اللقطة المالية". (نقرة 7)
4. **الشاشة 3:** صفحة ملف المطالبة المعتمدة (`/benefits/claims/{claim}`):
   - تعرض اللقطة المالية المجمدة (Frozen Snapshot) ومصفوفة الأجور ومقاصة السلفة.
   - (إذا كان المستخدم مدققاً/Checker): النقر على زر "اعتماد المطالبة". (نقرة 8)
   - النقر على زر "صرف الشيك وإصدار سند الصرف" (نقرة 9) -> تفتح نافذة الصرف المالي المنبثقة (`#payClaimModal`).
5. **النافذة المنبثقة (Modal 1):**
   - اختيار البنك المسحوب عليه. (نقرة 10)
   - تحديد رقم الشيك يدوياً أو من القائمة (الملاحظة 14)، وفي حالة الورثة يحدد شيك لكل وريث. (نقرة 11)
   - النقر على زر "تأكيد الصرف وترحيل القيد المحاسبي النهائي". (نقرة 12)
6. **النتيجة:** حرق الشيكات، تسوية أقساط القرض المتبقية بالكامل، وإنشاء القيد المركب المتوازن (مدين مصروفات المزايا 5101، دائن سلف الأعضاء 1103، دائن البنك 1101، دائن الكسور 4201).
- **إجمالي عدد الشاشات:** **3 شاشات + نافذة منبثقة واحدة**
- **إجمالي عدد النقرات:** **12 نقرة فعلية**

---

### (و) تسجيل إيداع بنكي / شيك / سند صرف (Record a Bank Deposit / Check / Payment Voucher)
**المسار: منظومة السندات المحاسبية (Vouchers Hub)**
1. **الشاشة 1:** الدخول إلى شاشة السندات المالية (`/vouchers`). (نقرة 1)
2. النقر على زر "إنشاء سند مالي جديد" (`/vouchers/create`). (نقرة 2)
3. **الشاشة 2:** شاشة تحرير السند:
   - اختيار نوع السند: "سند قبض بنكي (إيداع)" أو "سند صرف (شيك)". (نقرة 3)
   - اختيار الحساب البنكي / الصندوق. (نقرة 4)
   - إدخال المبلغ الإجمالي والتاريخ والبيان المحاسبي. (نقرة 5)
   - إدخال رقم الإشعار البنكي / رقم الشيك. (نقرة 6)
   - اختيار الحساب المحاسبي المقابل من دليل الحسابات عبر Select2. (نقرة 7)
   - النقر على زر "حفظ وترحيل السند". (نقرة 8)
4. **الشاشة 3:** الانتقال إلى عرض السند المعتمد (`/vouchers/{id}`) مع إمكانية الطباعة الفورية.
- **إجمالي عدد الشاشات:** **3 شاشات**
- **إجمالي عدد النقرات:** **8 نقرات فعلية**

---

# القسم الثالث: هندسة القوالب وتوزيع المساحة البصرية (Layout, Paradigms & Space Waste)

### 1. ملفات القوالب المعتمدة (Layout Files)
يحتوي النظام على ملفي تخطيط رئيسيين:
1. **`resources/views/layouts/app.blade.php` (Master Application Layout):**
   - هو القالب الأساسي لكافة واجهات النظام التفاعلية.
   - يدعم تبديل الهويات البصرية والشريط العلوي والجانبي عبر 18 قالباً جزئياً في مجلد `layouts/navbars/`.
   - يتضمن محركات Bootstrap 5 RTL, FontAwesome, Select2, Flatpickr, و Chart.js محلياً بالكامل (Offline-first).
2. **`resources/views/layouts/print.blade.php` (Official Printing Layout):**
   - مخصص حصرياً للطباعة والتقارير الرسمية وفق أبعاد A4 (Portrait و Landscape).
   - اقتصادي الحبر، عالي التباين، يزيل كافة أشرطة التنقل والأزرار ويضبط فواصل الصفحات تلقائياً.

---

### 2. أنماط فتح النوافذ والصفحات (Opening Paradigms)
- **الانتقال العادي (Standard Full Page GET):** لصفحات الفهارس، النماذج الكبيرة، والسجلات التاريخية.
- **النوافذ المنبثقة (Bootstrap 5 Modals):** تُستخدم بكثافة للعمليات المالية السريعة (الصرف، التحصيل، المزامنة، الاستبدال، تسوية السلفة).
  - *تحسين تقني حاسم في `app.blade.php`:* يحتوي القالب على دالة JavaScript مخصصة `relocateModalsToBody()` تقوم بنقل كافة النوافذ المنبثقة آلياً إلى `document.body` فور تحميل الصفحة أو فتح النافذة، لمنع مشاكل تقييد العرض (CSS Stacking Context) الناتجة عن بطاقات الجداول والتحويلات الحركية (Transforms).
- **الفتح في تبويب مستقل (`target="_blank"`):**
  - معاينة طباعة السندات (`vouchers/{id}/print`).
  - طباعة ملف المطالبة والدوسيه الاكتواري (`benefits/claims/{id}/dossier`).
  - مذكرات السلف المجمعة (`loans/memos/{id}/print`).
  - مصفوفة المرتبات الشهرية (`payroll-reconciliation/print`).
  - استخراج تقارير الأستاذ العام وميزان المراجعة.

---

### 3. تحليل اختناق المساحة البصرية والواجهات المقيدة (Width Constraints & Space Waste)

كشف التدقيق الجنائي للواجهات عن **41 واجهة** تعاني من قيود هيكلية في استغلال مساحة الشاشات العريضة (1080p, 1440p, 4K):

#### أ. استخدام `.container` الثابت بدلاً من `.container-fluid`:
بينما يعتمد القالب الأساسي `app.blade.php` على `content-wrapper` بعرض كامل، توجد واجهات هامة تعيد تغليف محتواها بـ `class="container"` مما يحد عرضها الأقصى بـ `1140px` أو `1320px` ويترك مساحات بيضاء فارغة هائلة على الجانبين الأيمن والأيسر:
- `resources/views/benefits/create.blade.php`
- `resources/views/loans/installments_report.blade.php`
- `resources/views/help/index.blade.php`
- `resources/views/accounting/vouchers/print.blade.php`
- `resources/views/bank_reconciliations/print_report.blade.php`

#### ب. تقييد العرض الأقصى بـ `max-width` ثابت في ملفات CSS المضمنة:
تم رصد واجهات مالية رئيسية تفرض `max-width` بالبكسل يحرم المحاسب من استعراض الجداول الممتدة:
1. **شاشة عرض المطالبة التأمينية (`benefits/claims/show.blade.php`):**
   - مقيدة بـ `max-width: 1100px; margin: 0 auto;`.
   - *الأثر السلبي:* عند عرض مصفوفة الاشتراكات لـ 32 عاماً أو تسوية سلفة متعددة الأقساط، تضيق الأعمدة وتحدث تمريرات أفقية خانقة بينما ثلثا الشاشة فارغان!
2. **شاشة ملف المطالبة الاكتواري (`benefits/claims/dossier.blade.php`):**
   - مقيدة بـ `max-width: 960px;`.
3. **شاشة استرداد المزايا الزائدة (`benefits/overpayment_recoveries/show.blade.php`):**
   - مقيدة بـ `max-width: 1100px;`.
4. **شاشة نتيجة الحساب الاكتواري (`benefits/result.blade.php`):**
   - مقيدة بـ `max-width: 720px;`.
5. **شاشة استوديو الهويات البصرية (`branding/index.blade.php`):**
   - محصورة بـ `.studio-shell { max-width: 1440px; margin: 0 auto; }`.

#### ج. إهدار المساحة الرأسية (Vertical Real Estate):
- بطاقات رأسية ضخمة (Hero Banners) في شاشات الإعدادات ومطابقة المرتبات تستهلك ما بين `180px` إلى `240px` من الارتفاع الرأسي في نصوص ترحيبية ووصف مكرر، مما يجبر المستخدم على التمرير لأسفل لرؤية أول صف في الجدول المالي.

---

# القسم الرابع: الشجرة الكاملة للإعدادات والمفاتيح (Complete Settings Tree)

### 1. الهيكل الهرمي لمراكز الإعدادات (Settings Tree Structure)

```
مركز إدارة وتكويد النظام والقواعد اللائحية
│
├── 🏛️ مركز الإعدادات الموحد (/settings -> settings/index.blade.php)
│   ├── [شريط التحكم اللائحي الموحد]: Bylaw Versioning, Approval Dates, Master Effective From
│   ├── التبويب 1: الهوية المؤسسية واللوجو (#identity)
│   ├── التبويب 2: اللائحة وسجل الدراسات الاكتوارية الـ 14 (#actuarial-studies)
│   ├── التبويب 3: قواعد ونسب الاشتراكات ورسوم الانضمام (#subscriptions)
│   ├── التبويب 4: معادلات المزايا وسن الخروج - مرآة اللائحة (#benefits)
│   ├── التبويب 5: قواعد السلف والرقابة - مرآة اللائحة (#loans)
│   ├── التبويب 6: الخريطة المحاسبية الآلية (#mappings)
│   ├── التبويب 7: التوقيعات الرسمية والحوكمة (#signers) [يحول إلى المسار المستقل]
│   └── التبويب 8: قاموس مصطلحات ومسميات النظام (#terminologies)
│
└── 🧩 موديولات الإعدادات التكميلية والمستقلة (Standalone Settings Modules)
    ├── ✍️ التوقيعات الرسمية على الشيكات والتقارير (/settings/signatures)
    ├── 🏢 الهيكل التنظيمي والجهات والإدارات (/organization)
    ├── 💵 جدول بدلات الإدارة (/settings/management-allowances)
    ├── 📜 قواعد الأجر التأميني والحدود القصوى (/settings/pensionable-wage-rules)
    ├── 💾 النسخ الاحتياطي والطوارئ (/settings/backups أو /backups)
    ├── 🎨 الهويات البصرية والسمات (/branding)
    ├── 📑 بنود وأنواع الاشتراكات (/subscription-types)
    ├── 💳 طرق الدفع وربط الحسابات (/payment-methods)
    ├── 🔒 إغلاق الفترات والشهور المحاسبية (/monthly-closings)
    ├── 🚀 منصة الهجرة التاريخية وتدقيق البيانات (/migration)
    └── 👥 المستخدمون والأدوار والصلاحيات (/users)
```

---

### 2. سجل مفاتيح الإعدادات (Settings Key Registry)

| مفتاح الإعداد (Key) | النوع (Type) | جدول التخزين | الوصف ومكان الاستخدام في النظام |
| :--- | :--- | :--- | :--- |
| `retirement_age` | number | `settings` | سن المعاش القانوني (الافتراضي 60 سنة) - مستخدم في `BenefitCalculationService` |
| `min_annual_resources` | number | `settings` | الحد الأدنى للموارد السنوية للصندوق - مستخدم في الرقابة والتقارير الاكتوارية |
| `admin_expenses_limit` | decimal | `settings` | الحد الأقصى للمصروفات الإدارية (نسبة مئوية) - مستخدم في مراقبة الموازنة |
| `loan_interest_rate` | decimal | `settings` | معدل عائد / مصاريف السلفة - مستخدم في `LoanController` |
| `loan_max_duration_months`| number | `settings` | الحد الأقصى لمدة سداد السلفة بالشهور (سلفة عادية) |
| `loan_max_months` | text | `settings` | أقصى مدة بالشهور لسداد السلفة (قيمة مطابقة مكررة) |
| `loan_delay_rate` | decimal | `settings` | غرامة التأخير الشهرية على أقساط السلف المتعثرة |
| `loan_delay_penalty_percentage` | decimal | `settings` | نسبة غرامة التأخير (مكررة مع `loan_delay_rate`) |
| `enable_loan_delay_penalty` | boolean | `settings` | تفعيل/تعطيل احتساب غرامات التأخير آلياً |
| `enable_loan_opportunity_cost` | boolean | `settings` | تفعيل/تعطيل احتساب تكلفة الفرصة البديلة |
| `loan_delay_calculation_mode` | text | `settings` | نمط حساب التأخير (بسيط / تراكمي) |
| `loan_delay_base` | text | `settings` | وعاء احتساب التأخير (القسط فقط / الرصيد المتبقي) |
| `allocate_loan_fractions_to_first_installment` | boolean | `settings` | ترحيل كسور القسط لأول قسط بدلاً من توزيعها |
| `waive_future_interest_on_early_settle` | boolean | `settings` | إسقاط العائد المستقبلي عند السداد المعجل للسلفة |
| `max_loan_percentage_fund`| decimal | `settings` | أقصى نسبة سلف مسموح بها من إجمالي أموال الصندوق |
| `max_loan_percentage_member`| decimal | `settings` | أقصى نسبة سلفة مسموح بها من مستحقات العضو |
| `enable_maker_checker` | boolean | `settings` | فرض رقابة الثنائية والمطابقة قبل الاعتماد المالي |
| `new_member_fixed_fee_months`| text | `settings` | رسم الانضمام الثابت (عدد شهور من الأجر الأساسي) |
| `base_salary_date` | text | `settings` | تاريخ الأجر المرجعي المعتمد بالدراسة الاكتوارية |
| `active_salary_date` | text | `settings` | تاريخ سريان الأجر التأميني النشط (مكرر جزئياً) |
| `active_salary_title` | text | `settings` | مسمى جدول الأجور النشط (مثال: أجور يوليو 2024) |
| `salary_effective_date` | text | `settings` | تاريخ تطبيق جدول الأجور (مكرر مع `active_salary_date`) |
| `mass_exit_threshold_percentage` | text | `settings` | نسبة الاستقالات الجماعية الموجبة لإعادة الفحص الاكتواري |
| `developer_*` (11 مفتاحاً)| text | `settings` | بيانات المطور التقني (الاسم، الشركة، الهاتف، البريد...) |
| `short_service_threshold_years` | rule | `bylaw_versions` / `fund_profiles` | الحد الفاصل لمدة الخدمة القصيرة للخروج من الصندوق |
| `normal_retirement_multiplier` | rule | `bylaw_versions` / `fund_profiles` | معامل حساب مكافأة المعاش (شهور عن كل سنة خدمة) |
| `early_retirement_multiplier` | rule | `bylaw_versions` / `fund_profiles` | معامل حساب مكافأة التقاعد المبكر |
| `death_multiplier` | rule | `bylaw_versions` / `fund_profiles` | معامل حساب استحقاق الوفاة أثناء الخدمة |
| `disability_multiplier` | rule | `bylaw_versions` / `fund_profiles` | معامل حساب استحقاق العجز الكلي المستديم |

---

### 3. رصد التكرارات والخلل الهيكلي (Flagged Duplicates & Misgroupings)

1. **ازدواجية مفاتيح السلف (Loan Keys Redundancy):**
   - يوجد في جدول `settings` المفتاحان: `loan_max_months` و `loan_max_duration_months` وكلاهما يعبر عن أقصى مدة للتقسيط.
   - يوجد المفتاحان: `loan_delay_penalty_percentage` و `loan_delay_rate` وكلاهما يعبر عن غرامة التأخير.
2. **ازدواجية تواريخ الأجور المرجعية (Salary Dates Triplication):**
   - يوجد 3 مفاتيح متشابهة: `base_salary_date`، `active_salary_date`، و `salary_effective_date`. يؤدي هذا التشتت إلى ارتباك المستخدم في تحديد التاريخ الحاكم لحساب الميزة ومصفوفة الاشتراكات.
3. **تشتت إدارة التوقيعات (Signers Fragmentation):**
   - التبويب 7 في صفحة الإعدادات يحمل اسم "التوقيعات الرسمية"، ولكنه يحتوي على تحويل فوري:
     `if (request('tab') === 'signers') { return redirect()->route('settings.signatures.index'); }`
   - هذا يكسر تجربة المستخدم بخروجه المفاجئ من التبويبات إلى صفحة مستقلة.
   - بالإضافة إلى وجود مصدرين لتخزين التوقيعات: عمود `signers` (JSON) في جدول `fund_profiles` وجدول مستقل `report_signatures`، مما استدعى عمل مسار خاص لمزامنتهما (`settings.signatures.sync_fund_profile`).
4. **عزل قواعد الأجر التأميني وبدلات الإدارة:**
   - توجد شاشة مستقلة لقواعد الأجر التأميني (`/settings/pensionable-wage-rules`) وكان الأولى دمجها ضمن تبويب الاشتراكات (التبويب 3) أو المزايا (التبويب 4) لأنها تؤثر مباشرة في وعاء الاشتراك.
5. **خلط بيانات المطور بالسياسات المالية (Developer Metadata Anti-Pattern):**
   - يتم تخزين 11 مفتاحاً لمعلومات المطور الشخصية (`developer_name`, `developer_phone`, `developer_email`...) في جدول `settings` بجوار محددات الحسابات الاكتوارية وأسعار الفائدة وغرامات السلف.

---

# القسم الخامس: تدقيق التوجيه المحاسبي الآلي والقيود المزدوجة (Forensic Accounting Auto-Posting)

### السؤال الرقابي: هل تُرحل العمليات المالية تلقائياً إلى دفتر اليومية العامة، أم يتعين على المستخدم إعادة إدخالها يدوياً؟

### الإجابة القاطعة والمثبتة كودياً:
**نظام سند المالي هو نظام محاسبي آلي مغلق 100% (Fully Automated Double-Entry Ledger).**  
**لا يحتاج المستخدم نهائياً إلى إعادة إدخال أي حركة مالية كقيد يومية يدوي.** كافة العمليات المالية الخمس تولد قيود يومية متوازنة في نفس اللحظة عبر معاملات ذرية محصنة (`DB::transaction`).

---

### الإثبات الفني والأدلة الجنائية من الكود المصدري:

#### 1. الاشتراكات الشهرية (Subscriptions):
- **في توريد الإدارات المجمع (`MonthlySubscriptionController@postDepartmentBatchPayment`):**
  - يستدعي مباشرة:
    ```php
    $journalEntry = $accountingService->createJournalEntry(
        date: $payDate,
        description: "إثبات تحصيل وتوريد اشتراكات شهر ({$month}/{$year}) لإدارة {$dept->name}",
        lines: [
            ['account_id' => $bankAccountId, 'debit' => $totalAmount, 'credit' => 0],
            ['account_id' => $subscriptionsAccountId, 'debit' => 0, 'credit' => $totalAmount],
        ],
        ...
    );
    ```
- **في السداد عبر الخزينة (`postCounterPayment`):** يولد قيد يومية فوري لإثبات النقدية وإيراد الاشتراك.
- **في استيراد كشف المرتبات (`PayrollReconciliationController@commit`):** يولد قيد اليومية المجمع دفعة واحدة بمجرد الضغط على زر الاعتماد.
- **في حالة الإلغاء أو التراجع الجزئي:** لا يحذف القيد القديم، بل ينشئ قيداً عكسياً جزئياً (`$reversalEntry`) موثقاً للتدقيق الجنائي.

#### 2. صرف السلف والقروض (Loan Issuance):
- في كود `LoanApprovalService@approveSingleLoan` ومذكرات السلف المجمعة:
  - محاط بقفل تشاؤمي `lockForUpdate()` ومعاملة قاعدة بيانات ذرية.
  - يستدعي `CheckDisbursementService` الذي يولد سند الصرف ويستدعي `AccountingService::createJournalEntry`:
    - **مدين:** حساب سلف وقروض العاملين `1103` (بإجمالي أصل السلفة).
    - **دائن:** حساب البنك / الشيكات المسحوبة `1101` (بصافي المبلغ المنصرف).
  - يتم تخزين `journal_entry_id` في جدول السلفة لمنع تكرار القيد.

#### 3. تحصيل وسداد أقساط السلف (Loan Installments):
- في كود `LoanInstallmentService` و `LoanController@payInstallment`:
  - عند النقر على سداد القسط أو الخصم المجمع من المرتبات:
    - **مدين:** حساب البنك أو الخزينة `1101` (بمبلغ القسط المحصل).
    - **دائن:** حساب سلف وقروض العاملين `1103` (لتخفيض مديونية العضو).
    - **دائن:** حساب عوائد/فوائد السلف `4202` (إذا تضمن القسط فوائد أو غرامات تأخير).

#### 4. صرف المزايا التأمينية ومكافأة نهاية الخدمة (Benefit Payments):
- في كود `BenefitClaimController@pay`:
  - ينفذ قيداً مركباً متزناً عبقرياً يمنع المقاصة الصامتة:
    - **مدين:** حساب مصروفات المزايا التأمينية `5101` (بإجمالي استحقاق الميزة كاملاً قبل أي خصم).
    - **دائن:** حساب سلف العاملين `1103` (بإجمالي رصيد القرض المتبقي الذي تمت تسويته ومقاصته آلياً).
    - **دائن:** حساب تسوية الكسور والتقريب `4201` (بكسور الجنيه وفق سياسة التقريب المعتمدة).
    - **دائن:** حساب البنك / أوراق الدفع `1101` (بصافي الشيك المنصرف للعضو أو ورثته).

#### 5. الإيداعات والسندات البنكية (Bank Deposits & Vouchers):
- في كود `VoucherController@store`:
  - بمجرد حفظ سند القبض (إيداع) أو سند الصرف، يستدعي تلقائياً محرك القيود:
    - سند القبض: مدين البنك / دائن الحساب المختص.
    - سند الصرف: مدين الحساب المصروف أو الوسيط / دائن البنك.

---

## ملخص التوصيات الهندسية لترقية تجربة المستخدم (UX Recommendations)

1. **إلغاء قيود العرض وتوسيع شاشة عرض الميزة:**
   - إزالة `max-width: 1100px` من `resources/views/benefits/claims/show.blade.php` واستبدالها بعرض كامل مستجيب يتيح قراءة مصفوفة الـ 32 عاماً بوضوح.
2. **توحيد التوقيعات داخل مركز الإعدادات:**
   - تضمين واجهة إدارة التوقيعات مباشرة في التبويب رقم 7 بمركز الإعدادات بدلاً من إعادة توجيه المستخدم لمسار خارجي.
3. **تنظيف مفاتيح الإعدادات المكررة:**
   - توحيد مفاتيح مدد السلف وغرامات التأخير وتواريخ الأجور الأساسية في مفتاح واحد موحد لكل بند.
4. **تقليل الخطوات والنقرات في صرف السلفة:**
   - إتاحة صرف السلفة المعتمدة في خطوة واحدة عند عدم الحاجة لمذكرة تجميعية، مما يقلل النقرات من 11 إلى 6 نقرات.
5. **ضغط المساحات الرأسية (Header Banners):**
   - تقليص ارتفاع الترويسات الزخرفية في صفحات الجداول والتقارير لمنح مساحة فورية للجداول المالية دون الحاجة للتمرير.

---
**نهاية تقرير التدقيق المعماري وتجربة المستخدم — نظام سند المالي (قرار 548 لسنة 1994)**

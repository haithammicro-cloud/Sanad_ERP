# رسم توضيحي لهيكل مشروع Sanad5

## 1. نظرة عامة على المشروع

مشروع **Sanad5** هو نظام صندوق تأمين خاص مخصص لإدارة الأعضاء والاشتراكات والمزايا والقروض والعمليات المحاسبية، وفقًا للائحة التنفيذية والدراسات الاكتوارية المعتمدة. يُبنى النظام على إطار عمل **Laravel** ويعتمد على فصل واضح بين العرض (Views)، التحكم (Controllers)، منطق الأعمال (Services)، والنماذج (Models).

## 2. مخطط الهيكل العام

`mermaid
flowchart TB
  subgraph UI["واجهة المستخدم (Blade Views)"]
    A[لوحة التحكم الرئيسية]
    M[إدارة الأعضاء]
    S[الاشتراكات]
    Bcalc[حاسبة المزايا /calculate]
    Bc[مطالبات المزايا /claims]
    L[القروض والسلف]
    Ac[المحاسبة]
    R[التقارير]
    St[الإعدادات]
  end

  subgraph ROUTES["مسارات النظام (Web Routes)"]
    R1[web.php]
  end

  subgraph CTRL["تحكم (Controllers)"]
    C_M[MembersController]
    C_S[SubscriptionsController]
    C_B[BenefitController]
    C_BC[BenefitClaimController]
    C_L[LoansController]
    C_A[AccountingController]
    C_R[ReportsController]
    C_St[SettingsController]
  end

  subgraph SRV["خدمات منطق الأعمال (Services)"]
    SvCalc[BenefitCalculationService]
    SvLoan[LoanService]
    SvChk[CheckDisbursementService]
    SvFin[FinancialPeriodService]
  end

  subgraph MOD["نماذج البيانات (Models/Eloquent)"]
    MoM[Member]
    MoSub[Subscription]
    MoClaim[BenefitClaim]
    MoLoan[Loan]
    MoInst[LoanInstallment]
    MoAcc[Account]
    MoJE[JournalEntry]
    MoAS[ActuarialStudy]
    MoFP[FundProfile]
  end

  subgraph DB["قاعدة البيانات (MySQL/SQLite)"]
    T1[members]
    T2[subscriptions]
    T3[benefit_claims]
    T4[loans]
    T5[journal_entries]
    T6[accounts]
  end

  subgraph SEC["الأمان والصلاحيات"]
    POL[Policies]
    GAT[Gates]
    AUD[AuditLogs]
  end

  A --> M
  A --> S
  A --> Bcalc
  A --> Bc
  A --> L
  A --> Ac
  A --> R
  A --> St

  UI --> ROUTES --> CTRL
  CTRL --> SRV
  CTRL --> MOD
  SRV --> MOD
  MOD --> DB
  CTRL --> SEC
  SRV --> SEC

  Bcalc --> SvCalc
  Bc --> SvCalc
  L --> SvLoan
  Ac --> SvFin
  Bc --> SvChk

  style UI fill:#f8f9fa,stroke:#0d6efd
  style CTRL fill:#e7f5ff,stroke:#339af0
  style SRV fill:#f4fce3,stroke:#74b816
  style MOD fill:#fff4e6,stroke:#fd7e14
  style DB fill:#f8f0fc,stroke:#be4bdb
  style SEC fill:#fff5f5,stroke:#ff6b6b
` 

## 3. شرح المكونات الرئيسية

| مكون | الوصف |
|---|---|
| **واجهة المستخدم (Blade)** | صفحات العرض مقسّمة حسب الأقسام، مع تبويبات وبطاقات منظمة لتسهيل الإدخال والعرض. |
| **المسارات (Routes)** | تعريف جميع المسارات في web.php مع أسماء مسارات واضحة (outes names) وربطها بالـControllers. |
| **المتحكمات (Controllers)** | تتولى استقبال الطلبات، استدعاء الخدمات، وإرجاع Views أو JSON حسب الحاجة. |
| **الخدمات (Services)** | تحتوي على منطق الأعمال المعقد مثل حساب المزايا، إدارة القروض، صرف الشيكات، وحفظ القيود المحاسبية. |
| **النماذج (Models)** | تمثيل جداول قاعدة البيانات باستخدام Eloquent مع العلاقات (hasMany/belongsTo). |
| **قاعدة البيانات (DB)** | تخزن بيانات الأعضاء، الاشتراكات، المطالبات، القروض، الحسابات، وقيود اليومية. |
| **الأمان والصلاحيات** | يعتمد على Policies وGates مع نظام AuditLogs لتسجيل النشاطات. |

## 4. تدفق عمل المزايا (مهم جداً)

يوضح الفرق بين الحاسبة والمطالبات:

`mermaid
flowchart LR
  A[اختيار عضو] --> B[حاسبة المزايا\nbenefits/calculate]
  B --> C[عرض احتساب أولي\nللاطلاع فقط]
  C --> D[الانتقال لمطالبات المزايا\nbenefits/claims/create]
  D --> E[إنشاء مطالبة رسمية\nBenefitClaim]
  E --> F[مراجعة / موافقة]
  F --> G[صرف الميزة\npay]
  G --> H[إنشاء قيد محاسبي\nJournalEntry]
`

**ملاحظات:**
- enefits/calculate = **احتساب مبدئي** (لا يحفظ مطالبة)
- enefits/claims = **سير عمل كامل** (يحفظ، يوافق، يصرف)

## 5. خريطة تبويبات الإعدادات

`mermaid
flowchart TB
  ST[صفحة الإعدادات /settings] --> ID[الهوية المؤسسية]
  ST --> AS[الدراسات الاكتوارية]
  ST --> SUB[الاشتراكات ونسب الانضمام]
  ST --> BEN[المزايا وسن الخروج]
  ST --> LO[السلف وأرشيف الرقابة]
  ST --> MAP[الخريطة المحاسبية]
  ST --> SGN[التوقيعات]
`

## 6. ملاحظات نهائية

- النظام يركز على **عدم الازدواجية**: الحاسبة منفصلة عن دورة المطالبات الرسمية.
- يعتمد على **فصل المسؤوليات**: Controllers خفيفة، Services غنية بالمنطق.
- يدعم **سير العمل الرقابي** (موافقة/رفض/صرف) مع توثيق كامل.
- إعدادات الصندوق منظمة في بطاقات لسهولة القراءة والتعديل.
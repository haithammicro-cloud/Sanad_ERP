# رسم توضيحي تفصيلي: علاقات أقسام مشروع Sanad5 ومراحل التنفيذ

## 1. العلاقات بين الأقسام الرئيسية

`mermaid
flowchart TD
  subgraph CORE["أساس النظام"]
    FUND[إعدادات الصندوق\nFundProfile + Settings]
    ORG[الهيكل التنظيمي\nEntities/Depts/Sections]
    STUD[الدراسات الاكتوارية\nActuarialStudy]
    ACCTREE[دليل الحسابات\nChart of Accounts]
  end

  subgraph MEMBERS["شؤون الأعضاء"]
    MEM[الأعضاء\nMembers]
    HIST[سجل الخدمة والتعديلات]
    SUBS[الاشتراكات\nSubscriptions]
  end

  subgraph BENEFITS["المزايا التأمينية"]
    CALC[حاسبة المزايا\nbenefits/calculate]
    CLAIM[مطالبات المزايا\nbenefits/claims]
    APPR[الموافقة/الرفض]
    PAY[صرف الميزة]
  end

  subgraph LOANS["القروض والسلف"]
    REQ[طلب القرض]
    APRL[اعتماد القرض]
    INST[أقساط القرض\nInstallments]
    PEN[غرامات التأخير]
  end

  subgraph ACCOUNTING["الحسابات والقيود"]
    MAP[خريطة الربط المحاسبي\nMappings]
    JE[قيود يومية\nJournalEntries]
    VCH[السندات\nVouchers]
    PER[الفترات المالية\nFinancial Periods]
  end

  subgraph REPORTS["التقارير والحوكمة"]
    RPT[التقارير المالية]
    LEG[السجلات القانونية]
    AUD[سجل التدقيق\nAuditLogs]
    SIG[التوقيعات المعتمدة]
  end

  FUND --> STUD
  FUND --> MAP
  ORG --> MEM
  STUD --> CALC
  ACCTREE --> MAP
  ACCTREE --> JE

  MEM --> SUBS
  MEM --> REQ
  MEM --> CALC

  CALC --> CLAIM
  CLAIM --> APPR
  APPR --> PAY

  REQ --> APRL
  APRL --> INST
  INST --> PEN

  SUBS --> JE
  PAY --> JE
  INST --> JE
  VCH --> JE

  MAP --> JE
  PER --> JE
  PER --> CLAIM
  PER --> APRL

  JE --> RPT
  RPT --> LEG
  CLAIM --> AUD
  APRL --> AUD
  PAY --> AUD
  JE --> AUD

  SIG --> CLAIM
  SIG --> VCH
  SIG --> RPT
`

## 2. مراحل التنفيذ العملية حسب الأولوية

`mermaid
flowchart LR
  subgraph PHASE1["المرحلة 1: الأساس والتأسيس"]
    P1A[1. إعدادات الصندوق\nFundProfile]
    P1B[2. الهيكل التنظيمي]
    P1C[3. دليل الحسابات]
    P1D[4. الدراسات الاكتوارية]
  end

  subgraph PHASE2["المرحلة 2: شؤون الأعضاء"]
    P2A[5. تسجيل الأعضاء]
    P2B[6. الاشتراكات الشهرية]
    P2C[7. التحقق من الرصيد]
  end

  subgraph PHASE3["المرحلة 3: القروض والسلف"]
    P3A[8. إعداد قواعد القروض]
    P3B[9. طلب واعتماد القرض]
    P3C[10. جداول الأقساط]
    P3D[11. متابعة المتأخرات]
  end

  subgraph PHASE4["المرحلة 4: المزايا"]
    P4A[12. إعداد معادلات المزايا]
    P4B[13. حاسبة المزايا]
    P4C[14. مطالبات المزايا]
    P4D[15. سير عمل الموافقة/الصرف]
  end

  subgraph PHASE5["المرحلة 5: المحاسبة والتكامل"]
    P5A[16. خريطة الربط المحاسبي]
    P5B[17. القيود التلقائية]
    P5C[18. السندات والتوقيعات]
    P5D[19. إقفال الفترات]
  end

  subgraph PHASE6["المرحلة 6: التقارير والحوكمة"]
    P6A[20. تقارير شاملة]
    P6B[21. السجلات القانونية]
    P6C[22. تدقيق النشاطات]
    P6D[23. اختبارات نهائية]
  end

  P1A --> P1B --> P1C --> P1D
  P1D --> P2A
  P2A --> P2B --> P2C
  P2C --> P3A
  P3A --> P3B --> P3C --> P3D
  P3D --> P4A
  P4A --> P4B --> P4C --> P4D
  P4D --> P5A
  P5A --> P5B --> P5C --> P5D
  P5D --> P6A
  P6A --> P6B --> P6C --> P6D
`

## 3. خريطة تدفق البيانات بين الأقسام

`mermaid
flowchart LR
  MEM[الأعضاء] -->|بيانات أساسية| SUB[اشتراكات]
  MEM -->|طلب قرض| LOAN[قروض]
  MEM -->|بيانات خروج| CALC[احتساب مزايا]
  
  SUB -->|رصيد/تسويات| CALC
  LOAN -->|رصيد القرض| CALC
  CALC -->|نتيجة احتساب| CLAIM[مطالبة رسمية]
  
  CLAIM -->|موافقة| DISB[صرف]
  LOAN -->|أقساط| COLL[تحصيل]
  
  SUB -->|قيد| GL[دفتر الأستاذ]
  DISB -->|قيد| GL
  COLL -->|قيد| GL
  LOAN -->|قيد مبدئي| GL
  
  GL -->|تجميع| REP[تقارير]
  GL -->|توثيق| AUD[تدقيق]
`

## 4. مصفوفة تبعيات التنفيذ (Critical Path)

| الترتيب | القسم | يعتمد على | ملاحظات |
|---|---|---|---|
| **١.** | إعدادات الصندوق + الهيكل التنظيمي | - | قاعدة النظام |
| **٢.** | دليل الحسابات | ١ | ضروري للربط المحاسبي |
| **٣.** | الدراسات الاكتوارية | ١ | أساس حساب المزايا |
| **٤.** | الأعضاء | ٢ | المدخل الرئيسي |
| **٥.** | الاشتراكات | ٤ | توليد قيود تلقائية |
| **٦.** | قواعد القروض والسلف | ٤،٢ | مع ربط محاسبي |
| **٧.** | المزايا (حاسبة + مطالبات) | ٣،٤،٥،٦ | التكامل الأهم |
| **٨.** | الخرائط المحاسبية | ٢،٦،٧ | يربط كل شيء بالقيود |
| **٩.** | الفترات المالية + السندات | ٨ | قبل الإقفال |
| **١٠.** | التقارير + الحوكمة + التدقيق | ٩ | المرحلة النهائية |
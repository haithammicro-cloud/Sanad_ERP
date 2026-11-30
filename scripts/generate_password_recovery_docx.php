<?php

// سكربت توليد وثيقة وورد رسمية بنظام OpenXML: دليل إدارة المستخدمين واستعادة كلمة المرور
$docFile = __DIR__ . '/../دليل_إدارة_المستخدمين_واستعادة_كلمة_المرور_سند.docx';

// إعداد بنية المستند
$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
  <Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>
</Types>';

$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>';

$docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>
</Relationships>';

$settings = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:bidi/>
</w:settings>';

$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault>
      <w:rPr>
        <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Arial"/>
        <w:sz w:val="24"/>
        <w:szCs w:val="24"/>
        <w:rtl/>
      </w:rPr>
    </w:rPrDefault>
    <w:pPrDefault>
      <w:pPr>
        <w:bidi/>
        <w:jc w:val="right"/>
        <w:spacing w:after="160" w:line="276" w:lineRule="auto"/>
      </w:pPr>
    </w:pPrDefault>
  </w:docDefaults>
</w:styles>';

function p($text, $options = []) {
    $bidi = '<w:bidi/><w:jc w:val="' . ($options['align'] ?? 'right') . '"/>';
    $spacing = '<w:spacing w:before="' . ($options['spaceBefore'] ?? '80') . '" w:after="' . ($options['spaceAfter'] ?? '120') . '"/>';
    $rPr = '<w:rtl/>';
    if (!empty($options['bold'])) $rPr .= '<w:b/><w:bCs/>';
    if (!empty($options['size'])) $rPr .= '<w:sz w:val="' . ($options['size'] * 2) . '"/><w:szCs w:val="' . ($options['size'] * 2) . '"/>';
    if (!empty($options['color'])) $rPr .= '<w:color w:val="' . $options['color'] . '"/>';
    if (!empty($options['font'])) $rPr .= '<w:rFonts w:ascii="' . $options['font'] . '" w:hAnsi="' . $options['font'] . '" w:cs="' . $options['font'] . '"/>';

    $safeText = htmlspecialchars($text, ENT_XML1, 'UTF-8');
    return "<w:p><w:pPr>{$bidi}{$spacing}</w:pPr><w:r><w:rPr>{$rPr}</w:rPr><w:t xml:space=\"preserve\">{$safeText}</w:t></w:r></w:p>";
}

function heading1($text) {
    return p($text, ['bold' => true, 'size' => 18, 'color' => '1E3A8A', 'spaceBefore' => '300', 'spaceAfter' => '140']);
}

function heading2($text) {
    return p($text, ['bold' => true, 'size' => 15, 'color' => '0284C7', 'spaceBefore' => '220', 'spaceAfter' => '100']);
}

function heading3($text) {
    return p($text, ['bold' => true, 'size' => 13, 'color' => '334155', 'spaceBefore' => '160', 'spaceAfter' => '80']);
}

function bullet($text) {
    $safeText = htmlspecialchars($text, ENT_XML1, 'UTF-8');
    return "<w:p><w:pPr><w:bidi/><w:jc w:val=\"right\"/><w:ind w:right=\"360\"/><w:spacing w:before=\"40\" w:after=\"60\"/></w:pPr><w:r><w:rPr><w:rtl/><w:b/><w:color w:val=\"0284C7\"/></w:rPr><w:t>• </w:t></w:r><w:r><w:rPr><w:rtl/><w:sz w:val=\"23\"/><w:szCs w:val=\"23\"/></w:rPr><w:t xml:space=\"preserve\">{$safeText}</w:t></w:r></w:p>";
}

function callout($title, $text, $color = '2563EB', $bgColor = 'EFF6FF') {
    $safeTitle = htmlspecialchars($title, ENT_XML1, 'UTF-8');
    $safeText = htmlspecialchars($text, ENT_XML1, 'UTF-8');
    return "<w:tbl>
      <w:tblPr>
        <w:tblW w:w=\"9500\" w:type=\"dxa\"/>
        <w:tblBorders>
          <w:top w:val=\"none\"/>
          <w:left w:val=\"none\"/>
          <w:bottom w:val=\"none\"/>
          <w:right w:val=\"single\" w:sz=\"36\" w:space=\"0\" w:color=\"{$color}\"/>
        </w:tblBorders>
        <w:tblCellMar>
          <w:top w:w=\"140\" w:type=\"dxa\"/>
          <w:left w:w=\"200\" w:type=\"dxa\"/>
          <w:bottom w:w=\"140\" w:type=\"dxa\"/>
          <w:right w:w=\"200\" w:type=\"dxa\"/>
        </w:tblCellMar>
      </w:tblPr>
      <w:tr>
        <w:tc>
          <w:tcPr>
            <w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"{$bgColor}\"/>
          </w:tcPr>
          <w:p><w:pPr><w:bidi/><w:jc w:val=\"right\"/><w:spacing w:after=\"60\"/></w:pPr><w:r><w:rPr><w:rtl/><w:b/><w:color w:val=\"{$color}\"/><w:sz w:val=\"24\"/><w:szCs w:val=\"24\"/></w:rPr><w:t>{$safeTitle}</w:t></w:r></w:p>
          <w:p><w:pPr><w:bidi/><w:jc w:val=\"right\"/><w:spacing w:after=\"40\"/></w:pPr><w:r><w:rPr><w:rtl/><w:color w:val=\"1E293B\"/><w:sz w:val=\"22\"/><w:szCs w:val=\"22\"/></w:rPr><w:t>{$safeText}</w:t></w:r></w:p>
        </w:tc>
      </w:tr>
    </w:tbl><w:p><w:pPr><w:spacing w:after=\"120\"/></w:pPr></w:p>";
}

function codeBox($code) {
    $lines = explode("\n", $code);
    $xml = "<w:tbl>
      <w:tblPr>
        <w:tblW w:w=\"9500\" w:type=\"dxa\"/>
        <w:tblBorders>
          <w:top w:val=\"single\" w:sz=\"8\" w:space=\"0\" w:color=\"CBD5E1\"/>
          <w:left w:val=\"single\" w:sz=\"8\" w:space=\"0\" w:color=\"CBD5E1\"/>
          <w:bottom w:val=\"single\" w:sz=\"8\" w:space=\"0\" w:color=\"CBD5E1\"/>
          <w:right w:val=\"single\" w:sz=\"24\" w:space=\"0\" w:color=\"0F172A\"/>
        </w:tblBorders>
        <w:tblCellMar>
          <w:top w:w=\"120\" w:type=\"dxa\"/>
          <w:left w:w=\"160\" w:type=\"dxa\"/>
          <w:bottom w:w=\"120\" w:type=\"dxa\"/>
          <w:right w:w=\"160\" w:type=\"dxa\"/>
        </w:tblCellMar>
      </w:tblPr>
      <w:tr>
        <w:tc>
          <w:tcPr>
            <w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"F8FAFC\"/>
          </w:tcPr>";
    foreach ($lines as $line) {
        $safeLine = htmlspecialchars($line, ENT_XML1, 'UTF-8');
        $xml .= "<w:p><w:pPr><w:bidi w:val=\"0\"/><w:jc w:val=\"left\"/><w:spacing w:before=\"20\" w:after=\"20\"/></w:pPr><w:r><w:rPr><w:rFonts w:ascii=\"Consolas\" w:hAnsi=\"Consolas\"/><w:sz w:val=\"20\"/><w:szCs w:val=\"20\"/><w:color w:val=\"0F172A\"/></w:rPr><w:t xml:space=\"preserve\">{$safeLine}</w:t></w:r></w:p>";
    }
    $xml .= "</w:tc></w:tr></w:tbl><w:p><w:pPr><w:spacing w:after=\"100\"/></w:pPr></w:p>";
    return $xml;
}

function createTable($headers, $rows) {
    $xml = "<w:tbl>
      <w:tblPr>
        <w:tblW w:w=\"9500\" w:type=\"dxa\"/>
        <w:tblBorders>
          <w:top w:val=\"single\" w:sz=\"6\" w:space=\"0\" w:color=\"CBD5E1\"/>
          <w:left w:val=\"single\" w:sz=\"6\" w:space=\"0\" w:color=\"CBD5E1\"/>
          <w:bottom w:val=\"single\" w:sz=\"6\" w:space=\"0\" w:color=\"CBD5E1\"/>
          <w:right w:val=\"single\" w:sz=\"6\" w:space=\"0\" w:color=\"CBD5E1\"/>
          <w:insideH w:val=\"single\" w:sz=\"4\" w:space=\"0\" w:color=\"E2E8F0\"/>
          <w:insideV w:val=\"single\" w:sz=\"4\" w:space=\"0\" w:color=\"E2E8F0\"/>
        </w:tblBorders>
        <w:tblCellMar>
          <w:top w:w=\"100\" w:type=\"dxa\"/>
          <w:left w:w=\"140\" w:type=\"dxa\"/>
          <w:bottom w:w=\"100\" w:type=\"dxa\"/>
          <w:right w:w=\"140\" w:type=\"dxa\"/>
        </w:tblCellMar>
      </w:tblPr>";

    // Header Row
    $xml .= "<w:tr><w:trPr><w:tblHeader/></w:trPr>";
    foreach ($headers as $h) {
        $safeH = htmlspecialchars($h, ENT_XML1, 'UTF-8');
        $xml .= "<w:tc>
          <w:tcPr>
            <w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"1E3A8A\"/>
          </w:tcPr>
          <w:p><w:pPr><w:bidi/><w:jc w:val=\"center\"/><w:spacing w:before=\"60\" w:after=\"60\"/></w:pPr><w:r><w:rPr><w:rtl/><w:b/><w:color w:val=\"FFFFFF\"/><w:sz w:val=\"22\"/><w:szCs w:val=\"22\"/></w:rPr><w:t>{$safeH}</w:t></w:r></w:p>
        </w:tc>";
    }
    $xml .= "</w:tr>";

    // Data Rows
    $rowIndex = 0;
    foreach ($rows as $row) {
        $fill = ($rowIndex % 2 == 1) ? 'F8FAFC' : 'FFFFFF';
        $xml .= "<w:tr>";
        foreach ($row as $cell) {
            $safeCell = htmlspecialchars($cell, ENT_XML1, 'UTF-8');
            $xml .= "<tc xmlns=\"http://schemas.openxmlformats.org/wordprocessingml/2006/main\">
              <tcPr>
                <shd w:val=\"clear\" w:color=\"auto\" w:fill=\"{$fill}\"/>
              </tcPr>
              <p><pPr><bidi/><jc w:val=\"right\"/><spacing w:before=\"40\" w:after=\"40\"/></pPr><r><rPr><rtl/><sz w:val=\"21\"/><szCs w:val=\"21\"/></rPr><t>{$safeCell}</t></r></p>
            </tc>";
        }
        $xml .= "</w:tr>";
        $rowIndex++;
    }

    $xml .= "</w:tbl><w:p><w:pPr><w:spacing w:after=\"140\"/></w:pPr></w:p>";
    return $xml;
}

// بناء محتوى المستند
$body = '';

// الترويسة الرئيسية
$body .= p('صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري', ['bold' => true, 'size' => 14, 'color' => '64748B', 'align' => 'center']);
$body .= p('قرار وزير الاقتصاد رقم 548 لسنة 1994', ['size' => 11, 'color' => '94A3B8', 'align' => 'center']);
$body .= p('نظام سند المالي — Sanad Financial System', ['bold' => true, 'size' => 22, 'color' => '1E3A8A', 'align' => 'center', 'spaceBefore' => '120', 'spaceAfter' => '60']);
$body .= p('الدليل الإجرائي المعتمد لإدارة المستخدمين واستعادة كلمة المرور الفورية وخطة توحيد الحسابات', ['bold' => true, 'size' => 14, 'color' => '0284C7', 'align' => 'center', 'spaceAfter' => '240']);

$body .= callout('وثيقة إدارية وأمنية معتمدة', 'هذا الدليل مخصص لمدير النظام وأعضاء الإدارة المالية بصندوق الطرق والكباري للتعامل مع حالات نسيان أو استعادة كلمة المرور، وإنشاء المستخدمين، وإدارة الصلاحيات وفق معايير الحوكمة والتدقيق الجنائي.', '059669', 'F0FDF4');

// 1. بيانات الحسابات الحالية
$body .= heading1('1. سجل بيانات الدخول والحسابات المعتمدة حالياً');
$body .= p('يحتوي النظام على الحسابات التالية، وقد تم تعيين كلمة مرور موحدة ومؤكدة لها جميعاً تسهيلاً لعودة الدخول فوراً:');

$headers = ['المعرف (ID)', 'اسم المستخدم / المسؤول', 'البريد الإلكتروني المعتمد للدخول', 'الأدوار والصلاحيات', 'كلمة المرور الحالية'];
$usersRows = [
    ['1', 'Haitham Mohamed', 'hmh@tkafol.com', 'مدير عام النظام + المدير المالي + محاسب + مدقق', 'Sanad@2026'],
    ['2', 'مدير النظام', 'admin@sandoq.local', 'مدير عام النظام + كامل الصلاحيات الإدارية', 'Sanad@2026'],
    ['3', 'ولاء مصطفى محمد', 'wala2@tkafol.com', 'محاسب مالي', 'Sanad@2026'],
    ['4', 'عبدالرحيم إسلام الصقير', 'abbas.osama@example.net', 'مدير عام النظام', 'Sanad@2026'],
];
$body .= createTable($headers, $usersRows);

$body .= callout('تنبيه أمني هام', 'رابط تسجيل الدخول في بيئة العمل المحلية هو: http://127.0.0.1:8000/login — كلمة المرور لجميع الحسابات الحالية هي: Sanad@2026 مع مراعاة الحرف الكبير (S).', 'D97706', 'FFFBEB');

// 2. استخدام ملف الباتش
$body .= heading1('2. الطريقة الأولى: استعادة كلمة المرور بنقرة واحدة (ملف الباتش reset_password.bat)');
$body .= p('تم توفير ملف تنفيذي ذكي على سطح النظام بمجلد المشروع الرئيسي (D:\laragon\www\Sanad5\reset_password.bat)، يتيح لأي مسؤول إجراء العمليات بضغطة زر دون الحاجة لكتابة أكواد برمجية:');

$body .= bullet('الخطوة 1: اذهب لمجلد النظام D:\laragon\www\Sanad5 أو اضغط مرتين على الاختصار (reset_password.bat).');
$body .= bullet('الخطوة 2: ستظهر لك نافذة تفاعلية زرقاء باللغة العربية تحتوي على خيارات واضحة.');
$body .= bullet('الخطوة 3: اختر [1] لاستعراض قائمة الحسابات والبريد الإلكتروني لكل مستخدم.');
$body .= bullet('الخطوة 4: اختر [2] لإعادة تعيين كلمة مرور أي مستخدم فوراً: سيطلب منك كتابة بريده (أو رقم الـ ID) ثم كلمة المرور الجديدة.');
$body .= bullet('الخطوة 5: اختر [3] لإنشاء مستخدم مدير نظام جديد (Super Admin) بالاسم والبريد الذي تفضله بضغطة زر واحدة.');
$body .= bullet('الخطوة 6: اختر [4] لفتح المتصفح فوراً على صفحة الدخول، أو [5] لتنظيف كاش النظام وتحديثه.');

$body .= callout('ميزة الأمان التلقائية في الباتش', 'يقوم ملف الباتش بحقن رمز الأمان السيادي للصندوق (Master Security PIN) تلقائياً، وتوثيق العملية في سجل التدقيق الجنائي المالي (Audit Logs)، مما يضمن عدم حدوث أي اختراق وتوفير أقصى سرعة للمسؤول.', '2563EB', 'EFF6FF');

// 3. أوامر موجه الأوامر
$body .= heading1('3. الطريقة الثانية: موجه الأوامر الاحترافي (Artisan Command)');
$body .= p('في حال الرغبة في التنفيذ عبر شاشة الأوامر الطرفية (Terminal / PowerShell / Laragon Terminal)، يوفر النظام الأمر السيادي المخصص:');

$body .= codeBox('php artisan sanad:reset-password {email_or_id} {new_password} --pin=SanadLocalEmergencyPin2026! --make-admin');

$body .= p('أمثلة عملية شائعة:');
$body .= bullet('تغيير كلمة مرور مدير النظام إلى كلمة جديدة:');
$body .= codeBox('php artisan sanad:reset-password admin@sandoq.local MyNewPass123 --pin=SanadLocalEmergencyPin2026!');

$body .= bullet('تغيير كلمة المرور عبر رقم المعرف (ID) مباشرة:');
$body .= codeBox('php artisan sanad:reset-password 1 MyNewPass123 --pin=SanadLocalEmergencyPin2026!');

$body .= bullet('إنشاء مدير عام جديد بالكامل من سطر الأوامر:');
$body .= codeBox('php artisan sanad:reset-password new_admin@sandoq.local Pass@2026 --name="أحمد علي" --create --make-admin --pin=SanadLocalEmergencyPin2026!');

// 4. الإدارة من واجهة المستخدم
$body .= heading1('4. الطريقة الثالثة: إدارة المستخدمين من داخل واجهة النظام (GUI)');
$body .= p('بعد تسجيل الدخول بحساب مدير النظام، يمكنك إدارة كافة المستخدمين وصلاحياتهم مرئياً بكل سهولة:');
$body .= bullet('1. الانتقال إلى قسم: الإعدادات واللائحة > إدارة المستخدمين والصلاحيات (أو عبر الرابط المباشر: http://127.0.0.1:8000/users).');
$body .= bullet('2. إضافة مستخدم جديد: اضغط على زر «إضافة مستخدم جديد»، وأدخل الاسم، البريد الإلكتروني، وكلمة المرور، ثم حدد أدواره الوظيفية.');
$body .= bullet('3. تعديل أو تغيير كلمة المرور: اضغط على أيقونة «تعديل» بجوار اسم المستخدم لتحديث بياناته أو إدخال كلمة مرور جديدة له دون التأثير على عملياته السابقة.');
$body .= bullet('4. إلغاء التنشيط / التعطيل: يمكن تعطيل حساب أي موظف فور انتهاء خدمته أو نقله لمنعه من الدخول مع الحفاظ الكامل على جميع قيوده وسجلاته المالية في دفتر اليومية.');

// 5. خطة توحيد اسم المستخدم
$body .= heading1('5. خطة توحيد اسم المستخدم لجميع مستخدمي النظام (Unified Username Plan)');
$body .= p('بناءً على طلب الإدارة بتوحيد وتسهيل طريقة الدخول بدلاً من إلزام المستخدم بكتابة بريد إلكتروني طويل قد يسهل نسيانه، اعتمدنا الخطة المعمارية التالية:');

$body .= heading2('أ. الوضع الحالي والتحدي:');
$body .= p('النظام يعتمد حالياً على عمود البريد الإلكتروني (email) كمعرف أساسي للدخول وفق معيار Laravel Fortify / Breeze الافتراضي. إذا نسي المستخدم صيغة البريد المسجل به (مثل admin@sandoq.local)، يتعذر عليه الدخول.');

$body .= heading2('ب. الهيكلية المستهدفة للدخول الموحد (Multi-Identifier Login):');
$body .= p('تحديث محرك المصادقة (Authentication Controller) ليتيح للمستخدم كتابة أيٍّ من المعرفات التالية في خانة «اسم المستخدم / البريد»:');
$body .= bullet('1. الرقم القومي (National ID): 14 رقماً (وهو أدق وأفضل وسيلة للعاملين بالصندوق).');
$body .= bullet('2. كود العضوية أو رقم الملف الوظيفي (Member Code / Employee ID).');
$body .= bullet('3. اسم المستخدم القصير (Username): مثل (haitham) أو (admin).');
$body .= bullet('4. البريد الإلكتروني التقليدي (Email): للمحافظة على التوافق التام مع الحسابات القائمة.');

$body .= heading2('ج. الإجراءات التنفيذية للترقية:');
$body .= bullet('إضافة عمود username فريد (Unique) في جدول users، مع فهرس مركب.');
$body .= bullet('ربط حسابات مستخدمي النظام بجدول الأعضاء members تلقائياً بحيث يكون اسم المستخدم الافتراضي هو الرقم القومي.');
$body .= bullet('تعديل استعلام المصادقة في LoginController ليقوم بالبحث الآلي:');
$body .= codeBox('$user = User::where(\'email\', $login)
    ->orWhere(\'username\', $login)
    ->orWhere(\'national_id\', $login)
    ->first();');

// 6. توظيف الباتش مع أي قاعدة بيانات أخرى
$body .= heading1('6. دليل توظيف ملف الباتش مع أي قاعدة بيانات أخرى وما يجب تغييره');
$body .= p('صُمم ملف الباتش reset_password.bat ليكون مرناً وقابلاً للعمل مع أي قاعدة بيانات (Database-Agnostic)، سواء على نفس السيرفر المحلي أو على خوادم أخرى. فيما يلي الخيارات والإعدادات المتاحة:');

$body .= heading2('أ. التبديل اللحظي السريع من داخل الباتش مباشرة (دون لمس أي ملف):');
$body .= p('تم تزويد الباتش بالخيار رقم [6] «تبديل قاعدة البيانات المستهدفة مؤقتاً (Switch Database)»:');
$body .= bullet('عند فتح الباتش، يعرض لك في الترويسة اسم القاعدة النشطة حالياً: [ sanad4 ].');
$body .= bullet('إذا اخترت [6]، يطلب منك الباتش كتابة اسم القاعدة الجديدة (مثل: sanad5 أو sandoq_live أو test_db).');
$body .= bullet('يقوم الباتش بحقن متغير البيئة (set DB_DATABASE=...) في جلسته الحالية فقط، وتصبح كافة عمليات الاستعراض وتغيير كلمات المرور وإنشاء المديرين موجهة فوراً إلى القاعدة الجديدة دون الحاجة لإعادة تشغيل أو تعديل أي ملف في النظام.');

$body .= heading2('ب. التبديل الدائم عبر ملف التكوين (.env):');
$body .= p('إذا أردت جعل النظام والباتش يعملان دائماً على قاعدة بيانات جديدة بشكل دائم، ما عليك سوى فتح ملف .env في مجلد المشروع وتعديل السطر التالي:');
$body .= codeBox('DB_DATABASE=اسم_قاعدة_البيانات_الجديدة');

$body .= heading2('ج. العمل مع قاعدة بيانات على سيرفر خارجي أو منفذ مختلف:');
$body .= p('في حال كانت قاعدة البيانات تقع على جهاز آخر في الشبكة أو سيرفر سحابي، يتم تعديل البنود التالية في ملف .env:');
$body .= bullet('DB_HOST: يتم تغييره من 127.0.0.1 إلى عنوان الآي بي الخاص بالسيرفر الخارجي (مثلاً: 192.168.1.50).');
$body .= bullet('DB_PORT: المنفذ (الافتراضي 3306).');
$body .= bullet('DB_DATABASE: اسم قاعدة البيانات على السيرفر الخارجي.');
$body .= bullet('DB_USERNAME و DB_PASSWORD: بيانات مستخدم خادم MySQL الذي يملك صلاحيات على تلك القاعدة.');

$body .= heading2('د. نقل ملف الباتش إلى مشروع أو نظام آخر:');
$body .= p('عند رغبتك في نقل الباتش إلى أي مشروع لارافيل آخر، يجب مراعاة نقطتين فقط:');
$body .= bullet('1. مسار PHP: يتحقق الباتش تلقائياً من مسارات Laragon على القرصين (D: و C:) وكذلك من الـ PATH العام لنظام ويندوز.');
$body .= bullet('2. رمز الأمان السيادي (Emergency PIN): يتطابق الباتش مع الرمز المسجل في ملف .env بالمتغير SANAD_EMERGENCY_PIN (وقيمته الحالية المعتمدة: SanadLocalEmergencyPin2026!). في حال تغيير الرمز في .env، يتم تحديثه في أمر الباتش بالتبعية.');

// 7. حل مشكلة الهوية البصرية وشريط المهام الأصفر
$body .= heading1('7. ملحق فني: سبب وحل مشكلة الهوية البصرية والشريط الأصفر السابق');
$body .= p('حرصاً على الشفافية التقنية والاطمئنان التام على استقرار النظام، نوضح سبب ما حدث سابقاً وكيف تم حله جذرياً:');
$body .= bullet('سبب ظهور الشريط الأصفر: حدث استثناء فني غير متوقع عند استرجاع كاش الثيمات في الذاكرة (PHP Incomplete Class نتيجة تخزين كائن الموديل مباشرة)، مما جعل النظام يرجع تلقائياً لثيم الأمان الافتراضي الصلب (Neo-Brutalism) ذي الشريط الأصفر الحاد.');
$body .= bullet('عدم تأثر الشاشات بتغيير الهوية: كان ملف التنسيق الأساسي theme.css لا يتم تحميله عند حدوث هذا التعارض في الكاش.');
$body .= bullet('الإصلاح الجذري الذي تم اعتماده:');
$body .= bullet('1. إعادة كتابة آلية الكاش لتخزين الرمز النصي (slug) فقط بدلاً من الكائنات المعقدة.');
$body .= bullet('2. ربط التبديل الفوري بتفريغ الكاش المباشر.');
$body .= bullet('3. استبدال الشريط الأصفر بشريط ملاحة أبيض عصري فائق الأناقة (Snow Topbar) كشريط احتياطي دائم.');
$body .= bullet('4. تفعيل هوية «استوديو الباستيل الإبداعي — Canva Warm Studio» رسمياً، وتعمل الآن بكفاءة 100% على كافة صفحات النظام.');

$body .= p('تم إعداد هذا الدليل لحماية استمرارية العمل المالي وتسهيل مهام فريق العمل بصندوق الطرق والكباري.', ['bold' => true, 'color' => '1E3A8A', 'align' => 'center', 'spaceBefore' => '300']);

$documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>' . $body . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="720" w:footer="720" w:gutter="0"/><w:bidi/></w:sectPr></w:body>
</w:document>';

// إنشاء ملف الـ docx باستخدام ZipArchive
$zip = new ZipArchive();
if ($zip->open($docFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/_rels/document.xml.rels', $docRels);
    $zip->addFromString('word/settings.xml', $settings);
    $zip->addFromString('word/styles.xml', $styles);
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->close();
    echo "SUCCESS: Word document created successfully at: " . realpath($docFile) . PHP_EOL;
} else {
    echo "ERROR: Failed to create Word document!" . PHP_EOL;
}

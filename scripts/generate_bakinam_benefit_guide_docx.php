<?php

// سكربت توليد وثيقة وورد رسمية بنظام OpenXML:
// دليل حساب وصرف الميزة التأمينية وفروق الأثر الرجعي للعضو (باكينام علي جمال)
// والإجابة القانونية والمحاسبية عن توقيت خصم الاستقطاعات

$targetPath = __DIR__ . '/../دليل_حساب_وصرف_الميزة_التأمينية_وفروق_الأثر_الرجعي_باكينام_علي_جمال.docx';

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
        <w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Traditional Arabic"/>
        <w:sz w:val="26"/>
        <w:szCs w:val="28"/>
        <w:rtl/>
      </w:rPr>
    </w:rPrDefault>
    <w:pPrDefault>
      <w:pPr>
        <w:bidi/>
        <w:jc w:val="right"/>
        <w:spacing w:after="140" w:line="280" w:lineRule="auto"/>
      </w:pPr>
    </w:pPrDefault>
  </w:docDefaults>
</w:styles>';

function p($text, $options = []) {
    $align = $options['align'] ?? 'right';
    $bidi = '<w:bidi/><w:jc w:val="' . $align . '"/>';
    $spaceBefore = $options['spaceBefore'] ?? '60';
    $spaceAfter = $options['spaceAfter'] ?? '100';
    $spacing = '<w:spacing w:before="' . $spaceBefore . '" w:after="' . $spaceAfter . '"/>';
    
    $rPr = '<w:rtl/>';
    if (!empty($options['bold'])) $rPr .= '<w:b/><w:bCs/>';
    if (!empty($options['size'])) {
        $sz = $options['size'] * 2;
        $rPr .= '<w:sz w:val="' . $sz . '"/><w:szCs w:val="' . ($sz + 2) . '"/>';
    }
    if (!empty($options['color'])) $rPr .= '<w:color w:val="' . $options['color'] . '"/>';
    if (!empty($options['font'])) $rPr .= '<w:rFonts w:ascii="' . $options['font'] . '" w:hAnsi="' . $options['font'] . '" w:cs="' . $options['font'] . '"/>';

    $safeText = htmlspecialchars($text, ENT_XML1, 'UTF-8');
    return "<w:p><w:pPr>{$bidi}{$spacing}</w:pPr><w:r><w:rPr>{$rPr}</w:rPr><w:t xml:space=\"preserve\">{$safeText}</w:t></w:r></w:p>";
}

function heading1($text) {
    return p($text, ['bold' => true, 'size' => 17, 'color' => '1E3A8A', 'spaceBefore' => '320', 'spaceAfter' => '140']);
}

function heading2($text) {
    return p($text, ['bold' => true, 'size' => 14, 'color' => '0284C7', 'spaceBefore' => '220', 'spaceAfter' => '90']);
}

function heading3($text) {
    return p($text, ['bold' => true, 'size' => 13, 'color' => '0F766E', 'spaceBefore' => '160', 'spaceAfter' => '70']);
}

function bullet($text) {
    $safeText = htmlspecialchars($text, ENT_XML1, 'UTF-8');
    return "<w:p><w:pPr><w:bidi/><w:jc w:val=\"right\"/><w:ind w:right=\"360\"/><w:spacing w:before=\"40\" w:after=\"60\"/></w:pPr><w:r><w:rPr><w:rtl/><w:b/><w:color w:val=\"0284C7\"/></w:rPr><w:t>◄ </w:t></w:r><w:r><w:rPr><w:rtl/><w:sz w:val=\"24\"/><w:szCs w:val=\"26\"/></w:rPr><w:t xml:space=\"preserve\">{$safeText}</w:t></w:r></w:p>";
}

function callout($title, $text, $color = '1E3A8A', $bgColor = 'EFF6FF') {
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
          <w:p><w:pPr><w:bidi/><w:jc w:val=\"right\"/><w:spacing w:after=\"60\"/></w:pPr><w:r><w:rPr><w:rtl/><w:b/><w:color w:val=\"{$color}\"/><w:sz w:val=\"26\"/><w:szCs w:val=\"28\"/></w:rPr><w:t>{$safeTitle}</w:t></w:r></w:p>
          <w:p><w:pPr><w:bidi/><w:jc w:val=\"right\"/><w:spacing w:after=\"40\"/></w:pPr><w:r><w:rPr><w:rtl/><w:color w:val=\"1E293B\"/><w:sz w:val=\"24\"/><w:szCs w:val=\"26\"/></w:rPr><w:t>{$safeText}</w:t></w:r></w:p>
        </w:tc>
      </w:tr>
    </w:tbl><w:p><w:pPr><w:spacing w:after=\"120\"/></w:pPr></w:p>";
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

    // Header
    $xml .= "<w:tr><w:trPr><w:tblHeader/></w:trPr>";
    foreach ($headers as $h) {
        $safeH = htmlspecialchars($h, ENT_XML1, 'UTF-8');
        $xml .= "<w:tc>
          <w:tcPr>
            <w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"1E3A8A\"/>
          </w:tcPr>
          <w:p><w:pPr><w:bidi/><w:jc w:val=\"center\"/><w:spacing w:before=\"60\" w:after=\"60\"/></w:pPr><w:r><w:rPr><w:rtl/><w:b/><w:color w:val=\"FFFFFF\"/><w:sz w:val=\"24\"/><w:szCs w:val=\"26\"/></w:rPr><w:t>{$safeH}</w:t></w:r></w:p>
        </w:tc>";
    }
    $xml .= "</w:tr>";

    // Rows
    $rowIndex = 0;
    foreach ($rows as $row) {
        $fill = ($rowIndex % 2 == 1) ? 'F8FAFC' : 'FFFFFF';
        $xml .= "<w:tr>";
        foreach ($row as $idx => $cell) {
            $safeCell = htmlspecialchars($cell, ENT_XML1, 'UTF-8');
            $align = ($idx == 0) ? 'right' : 'center';
            $bold = ($idx == 0 || $idx == count($row) - 1) ? '<w:b/><w:bCs/>' : '';
            $xml .= "<w:tc>
              <w:tcPr>
                <w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"{$fill}\"/>
              </w:tcPr>
              <w:p><w:pPr><w:bidi/><w:jc w:val=\"{$align}\"/><w:spacing w:before=\"40\" w:after=\"40\"/></w:pPr><w:r><w:rPr><w:rtl/>{$bold}<w:sz w:val=\"23\"/><w:szCs w:val=\"25\"/></w:rPr><w:t>{$safeCell}</w:t></w:r></w:p>
            </w:tc>";
        }
        $xml .= "</w:tr>";
        $rowIndex++;
    }

    $xml .= "</w:tbl><w:p><w:pPr><w:spacing w:after=\"140\"/></w:pPr></w:p>";
    return $xml;
}

// -------------------------------------------------------------
// بناء متن الوثيقة
// -------------------------------------------------------------
$body = '';

// الترويسة الرئيسية
$body .= p('صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري', ['bold' => true, 'size' => 18, 'color' => '1E3A8A', 'align' => 'center', 'spaceBefore' => '100', 'spaceAfter' => '40']);
$body .= p('المشهر بقرار وزير الاقتصاد رقم 548 لسنة 1994 وخاضع لرقابة الهيئة العامة للرقابة المالية (FRA)', ['bold' => false, 'size' => 12, 'color' => '64748B', 'align' => 'center', 'spaceAfter' => '140']);

$body .= p('مذكرة تدقيق مالي واكتواري ومحاسبي شاملة', ['bold' => true, 'size' => 20, 'color' => '0F766E', 'align' => 'center', 'spaceBefore' => '100', 'spaceAfter' => '60']);
$body .= p('ملف تسوية الميزة التأمينية وفروق الأثر الرجعي لقرارات الرقابة المالية', ['bold' => true, 'size' => 15, 'color' => '1E293B', 'align' => 'center', 'spaceAfter' => '60']);
$body .= p('حالة العضو: باكينام علي جمال الدين طه محمد (رقم قومي: 26804200100221)', ['bold' => true, 'size' => 13, 'color' => '0284C7', 'align' => 'center', 'spaceAfter' => '240']);

// 1. البيانات الأساسية
$body .= heading1('1. البيانات الأساسية وتاريخ الاستحقاق للعضو');
$body .= p('تم استخراج البيانات الرسمية للعضو من واقع سجلات الصندوق وتدرج الأجور والمصفوفة التاريخية على النحو التالي:');

$body .= createTable(
    ['البيان', 'القيمة المسجلة بالنظام', 'المستند / السند اللائحي'],
    [
        ['اسم العضو رباعياً', 'باكينام علي جمال الدين طه محمد', 'بطاقة الرقم القومي وسجل العضوية'],
        ['كود العضو الداخلي', '3422', 'قاعدة بيانات الأعضاء'],
        ['الرقم القومي', '26804200100221', 'شهادة الميلاد والقومي (مواليد 20-04-1968)'],
        ['جهة العمل والإدارة', 'مناطق / وسط الدلتا', 'الهيئة العامة للطرق والكباري'],
        ['تاريخ التعيين بالهيئة', '06-01-1990', 'قرار التعيين الرسمي بالهيئة'],
        ['تاريخ الاشتراك بالصندوق', '01-06-1994', 'تاريخ تأسيس الصندوق (عضو مؤسس)'],
        ['تاريخ انتهاء الخدمة / التسوية', '03-11-2025', 'قرار إنهاء الخدمة للعجز الجزئي'],
        ['سبب الاستحقاق المعتمد', 'العجز الجزئي المستديم (المادة 10 / بند 3.3)', 'قرار اللجنة الطبية العامة للتأمين الصحي'],
        ['السن عند انتهاء الخدمة', '57 سنة كاملة (خروج مبكر صحي)', 'المادة 9 (جدول سن الخروج: 79%)']
    ]
);

// 2. الإجابة الفاصلة على السؤال الجوهري
$body .= heading1('2. الإجابة القانونية والمحاسبية والاكتوارية الفاصلة على السؤال الجوهري');

$body .= callout(
    'السؤال المطروح للتدقيق المالي:',
    'هل المفترض خصم قيمة الاستقطاعات من أصل المبلغ قبل تحديد النسبة حسب الجدول (79%)، أم يتم حساب المستحق الفعلي بعد ضرب النسبة (79%) في قيمة الميزة الإجمالية ثم يتم طرح قيمة الاستقطاعات من إجمالي المستحق الفعلي؟',
    'B45309',
    'FFFBEB'
);

$body .= p('القاعدة الصريحة والإلزامية المعتمدة لائحياً وقانونياً ومحاسبياً واكتوارياً:', ['bold' => true, 'size' => 14, 'color' => '15803D']);
$body .= p('يجب حتماً ولائحياً احتساب إجمالي المستحق القانوني الفعلي للميزة التأمينية أولاً بضرب نسبة سن الخروج (79%) في قيمة الميزة الأساسية، ثم في مرحلة التسوية والصرف النهائية يتم طرح الاستقطاعات بالكامل من هذا الإجمالي المستحق.', ['bold' => true, 'color' => '1E3A8A']);

$body .= heading2('أسباب وسند هذا الإجراء اللائحي وحظر الخصم قبل تطبيق النسبة:');

$body .= bullet('1. الطبيعة الاكتوارية لنسبة سن الخروج (79%):');
$body .= p('نسبة الـ 79% الواردة بجدول المادة (9) هي معامل تخفيض اكتواري (Actuarial Reduction Factor) صُمم لموازنة الخروج قبل سن الستين لتعويض الصندوق عن التوقف المبكر لسداد الاشتراكات الشهرية وعوائد استثمارها. هذه النسبة تطبق حصراً على "وعاء الحق التأميني" الناتج عن سنوات الخدمة والأجر، ولا علاقة لها بأي ديون أو التزامات شخصية على العضو.');

$body .= bullet('2. طبيعة الاستقطاعات (القروض والمصاريف الإدارية والديون):');
$body .= p('الاستقطاعات (سلفة/قرض 1050 ج.م ومصاريف إدارية 273.25 ج.م) هي ديون والتزامات مالية شخصية ثابتة في ذمة العضو لصالح الصندوق ومقررة بأصل قيمتها الكاملة.');

$body .= bullet('3. الأثر المالي والجنائي للخصم قبل النسبة (إهدار أموال الصندوق ومخالفة جسيمة):');
$body .= p('لو افترضنا جدلاً خصم الاستقطاعات (1,323.25 ج.م) من أصل الميزة قبل ضرب الـ 79%:');
$body .= p('• المبلغ المخصوم فعلياً من العضو = 1,323.25 × 79% = 1,045.37 ج.م فقط!');
$body .= p('• الفارق الضائع = 1,323.25 - 1,045.37 = 277.88 ج.م أسقطها الصندوق وتحملها من أمواله دون أي سند قانوني!');
$body .= p('وفي حالات القروض الكبيرة (مثلاً قرض 60,000 ج.م)، الخصم قبل ضرب النسبة يعني إعفاء العضو من 21% من أصل قرضه (أي 12,600 ج.م ضائعة على الصندوق)، وهو ما يمثل مخالفة مالية جسيمة وإهداراً لأموال الصندوق يترتب عليها مساءلة قانونية وملاحظات حتمية من الجهاز المركزي للمحاسبات والهيئة العامة للرقابة المالية.');

$body .= bullet('4. معيار اليومية العامة وحظر المقاصة المطلقة:');
$body .= p('يقضي دستور النظام المالي وقواعد المحاسبة بإثبات مصروف الميزة بإجمالي استحقاقها القانوني، وتسوية القرض بإجمالي رصيده الدائن، وصرف الصافي بشيك مسحوب على البنك:');
$body .= p('• مدين: ح/ مصروفات المزايا التأمينية 5101 (بإجمالي الاستحقاق: 158,480.84 ج.م)');
$body .= p('• دائن: ح/ سلف وقروض الأعضاء 1103 (بإجمالي القرض المسوى: 1,050.00 ج.م)');
$body .= p('• دائن: ح/ إيرادات مصاريف إدارية 4201 (بإجمالي المصاريف: 273.25 ج.م)');
$body .= p('• دائن: ح/ البنك - شيكات صادرة 1101 (بصافي الشيك المنصرف: 157,157.59 ج.م)');

// 3. الحساب الاكتواري خطوة بخطوة
$body .= heading1('3. الحساب الاكتواري والمالي التفصيلي لمستحقات العضو خطوة بخطوة');

$body .= heading2('الخطوة الأولى: احتساب مدد الاشتراك والخدمة بدقة اليوم والشهر:');
$body .= bullet('مدة الاشتراك الفعلي بالصندوق: من 01-06-1994 حتى 03-11-2025:');
$body .= p('المدة الزمنية الدقيقة = 31 سنة و 5 أشهر و 2 يوم = 378 شهراً كاملاً (31.5 سنة).');
$body .= bullet('مدة الخدمة السابقة للمؤسس (قبل التأسيس): من 06-01-1990 حتى 31-05-1994:');
$body .= p('المدة الزمنية الدقيقة = 4 سنوات و 4 أشهر و 25 يوماً = 53 شهراً كاملاً (4.4167 سنة).');

$body .= heading2('الخطوة الثانية: تحديد وعاء الأجر الأساسي المعتمد في الحسبة:');
$body .= bullet('تاريخ خروج العضو: 03-11-2025.');
$body .= bullet('الدراسة الاكتوارية السارية المنطبقة: الدراسة الاكتوارية رقم (14).');
$body .= bullet('تاريخ سريان الدراسة الاكتوارية رقم 14: تبدأ رسمياً وقانونياً من 30-07-2025.');
$body .= bullet('تاريخ الأجر المرجعي المعتمد بالدراسة: 01-07-2024.');
$body .= bullet('الأجر الوظيفي المسجل والمعتمد للعضو بتاريخ 01-07-2024: 4,167.77 جنيهاً مصرياً.');

$body .= heading2('الخطوة الثالثة: تطبيق المعادلة الأساسية لاحتساب الميزة بالأشهر:');
$body .= p('تطبيقاً لسياسة منع تآكل القروش وحساب الميزة بالأشهر المعتمدة بالصندوق:');
$body .= bullet('1. ميزة الاشتراك الفعلي = أجر الاشتراك × (أشهر الاشتراك الفعلي × معامل الخدمة 1.5 ÷ 12):');
$body .= p('المستحق عن الفعلي = 4,167.77 × (378 × 1.5 ÷ 12) = 4,167.77 × 47.25 شهر = 196,927.13 ج.م.');
$body .= bullet('2. ميزة الخدمة السابقة للمؤسس = أجر الاشتراك × (أشهر الخدمة السابقة × معامل الخدمة 0.2 ÷ 12):');
$body .= p('المستحق عن السابق = 4,167.77 × (53 × 0.2 ÷ 12) = 4,167.77 × 0.883333 شهر = 3,681.53 ج.م.');
$body .= bullet('3. إجمالي الميزة الأساسية الكاملة بنسبة 100% (قبل تطبيق سن الخروج):');
$body .= p('الميزة الأساسية الكاملة = 196,927.13 + 3,681.53 = 200,608.66 جنيهاً مصرياً.');

$body .= heading2('الخطوة الرابعة: تطبيق المادة (10) بند (3.3) للعجز الجزئي المستديم (المقارنة وقاعدة الأفضل):');
$body .= p('تنص المادة (10) من اللائحة على أن العضو المنتهية خدمته بعجز جزئي مستديم يُخير ويُمنح الأفضل بين حسبتين:');
$body .= bullet('الحسبة (أ): 50% من ميزة العجز الكلي المستديم:');
$body .= p('• ميزة العجز الكلي = الميزة الأساسية كاملة (200,608.66 ج.م) لأنها تجاوزت الحد الأدنى 10 أشهر (41,677.70 ج.م).');
$body .= p('• الناتج المستحق بالحسبة (أ) = 200,608.66 × 50% = 100,304.33 جنيهاً مصرياً.');
$body .= bullet('الحسبة (ب): المعاملة طبقاً للمادة (9) وجدول سن الخروج:');
$body .= p('• سن العضو عند الخروج = 57 سنة.');
$body .= p('• النسبة المقابلة لسن 57 سنة بجدول المادة (9) = 79%.');
$body .= p('• الناتج المستحق بالحسبة (ب) = 200,608.66 × 79% = 158,480.84 جنيهاً مصرياً.');
$body .= callout(
    'قرار المفاضلة والاعتماد القانوني:',
    'بما أن الحسبة (ب) البالغة 158,480.84 ج.م أكبر من الحسبة (أ) البالغة 100,304.33 ج.م، تم اعتماد الحسبة (ب) رسمياً تطبيقاً لصريح نص المادة 10 (إعمال قاعدة الأفضل مالياً للعضو).\nإجمالي الميزة المستحقة قانوناً قبل الاستقطاعات = 158,480.84 جنيهاً مصرياً.',
    '0F766E',
    'F0FDF4'
);

$body .= heading2('الخطوة الخامسة: تسوية الاستقطاعات والديون واحتساب الصافي النهائي:');
$body .= bullet('إجمالي الميزة القانونية المستحقة للعضو: 158,480.84 ج.م.');
$body .= bullet('الاستقطاعات الواجبة الخصم:');
$body .= p('• تسوية سلفة / قرض مستحق على العضو: 1,050.00 ج.م.');
$body .= p('• مصاريف إدارية ودمغات مقررة: 273.25 ج.م.');
$body .= p('• إجمالي الاستقطاعات المخصومة: 1,050.00 + 273.25 = 1,323.25 ج.م.');
$body .= bullet('صافي المبلغ المستحق للصرف النهائي للعضو:');
$body .= p('الصافي النهائي المستحق = 158,480.84 - 1,323.25 = 157,157.59 جنيهاً مصرياً.');
$body .= p('فقط وقدره مائة وسبعة وخمسون ألفاً ومائة وسبعة وخمسون جنيهاً مصرياً وتسعة وخمسون قرشاً لا غير.', ['bold' => true, 'color' => '15803D']);

// 4. واقعة الصرف الأولي وفروق الأثر الرجعي
$body .= heading1('4. تحليل واقعة الصرف الفعلي الأول وقت الخروج وفروق الأثر الرجعي');

$body .= heading2('أ. ما تم صرفه فعلياً وقت إنهاء الخدمة في نوفمبر 2025:');
$body .= p('نظراً لأن قرار الهيئة العامة للرقابة المالية باعتماد الدراسة الاكتوارية رقم 14 وتحديثات الأجور لعام 2024 لم يكن قد صدر بعد وقت خروج العضو في نوفمبر 2025، فقد قامت إدارة الصندوق بالصرف المؤقت وفق الدراسة السارية وقتها (أجر 01-07-2023 + 3% = 3,902.54 ج.م):');
$body .= bullet('الميزة الأساسية على الأجر المؤقت (3,902.54 ج.م) = 187,842.26 ج.م.');
$body .= bullet('المستحق بنسبة سن الخروج 79% = 187,842.26 × 79% = 148,395.39 ج.م.');
$body .= bullet('الاستقطاعات المسواة وقتها = سلفة 1050 + مصاريف 273.25 = 1,323.25 ج.م.');
$body .= bullet('صافي المبلغ المنصرف فعلياً للعضو بالشيك الأول = 147,072.14 جنيهاً مصرياً.');

$body .= heading2('ب. تسوية فروق الأثر الرجعي بعد صدور قرار الرقابة المالية:');
$body .= p('بعد صدور قرار الرقابة المالية باعتماد الدراسة رقم 14 وتطبيقها بأثر رجعي اعتباراً من 30-07-2025، أصبحت العضو مستحقة لإعادة الحساب على الأجر الوظيفي 01-07-2024 (4,167.77 ج.م):');

$body .= createTable(
    ['بيان البند', 'الصرف الفعلي الأول (أجر 2023+3%)', 'الاستحقاق القانوني بالقرار (أجر 2024)', 'الفارق الواجب صرفه (فروق الأثر الرجعي)'],
    [
        ['الأجر الوظيفي المعتمد', '3,902.54 ج.م', '4,167.77 ج.م', '+ 265.23 ج.م'],
        ['ميزة الاشتراك الفعلي (378 شهر)', '184,395.02 ج.م', '196,927.13 ج.م', '+ 12,532.11 ج.م'],
        ['ميزة الخدمة السابقة (53 شهر)', '3,447.24 ج.م', '3,681.53 ج.م', '+ 234.29 ج.م'],
        ['إجمالي الميزة الأساسية (100%)', '187,842.26 ج.م', '200,608.66 ج.م', '+ 12,766.40 ج.م'],
        ['المستحق اللائحي بنسبة 79%', '148,395.39 ج.م', '158,480.84 ج.م', '+ 10,085.45 ج.م'],
        ['خصم تسوية سلفة / قرض', '(1,050.00) ج.م', '(1,050.00) ج.م', '0.00 ج.م (مسوى بالكامل)'],
        ['خصم مصاريف إدارية مقررة', '(273.25) ج.م', '(273.25) ج.م', '0.00 ج.م (مسوى بالكامل)'],
        ['إجمالي الاستقطاعات', '1,323.25 ج.م', '1,323.25 ج.م', '0.00 ج.م'],
        ['صافي المبلغ المستحق للعضو', '147,072.14 ج.م', '157,157.59 ج.م', '+ 10,085.45 ج.م']
    ]
);

$body .= callout(
    'خلاصة التكييف المالي لفروق الأثر الرجعي:',
    'المبلغ الواجب استخراجه وصرفه للعضو بشيك مستقل تحت مسمى «فروق تسوية ميزة تأمينية لقرارات الرقابة المالية» هو بالضبط:\n10,085.45 جنيهاً مصرياً\n(فقط وقدره عشرة آلاف وخمسة وثمانون جنيهاً مصرياً وخمسة وأربعون قرشاً لا غير).',
    '15803D',
    'F0FDF4'
);

// 5. القيود المحاسبية
$body .= heading1('5. المعالجة المحاسبية والقيود اليومية في دفاتر الصندوق');

$body .= heading2('القيد الأول: إثبات الصرف الفعلي الأول وقت الخروج (نوفمبر 2025):');
$body .= bullet('من مذكورين:');
$body .= p('• 148,395.39 ج.م من ح/ مصروفات المزايا التأمينية (5101)');
$body .= bullet('إلى مذكورين:');
$body .= p('• 1,050.00 ج.م إلى ح/ سلف وقروض الأعضاء - تسوية قروض (1103)');
$body .= p('• 273.25 ج.م إلى ح/ إيرادات أخرى - مصاريف إدارية مقررة (4201)');
$body .= p('• 147,072.14 ج.م إلى ح/ البنك - شيكات صادرة للصرف الأول (1101)');
$body .= p('(إثبات صرف الميزة المبدئية للعضو باكينام علي جمال بعد تسوية السلفة والمصاريف)');

$body .= heading2('القيد الثاني: إثبات وصرف فروق الأثر الرجعي بعد صدور قرار الرقابة المالية (ديسمبر 2026):');
$body .= bullet('من ح/ مصروفات المزايا التأمينية - فروق قرارات الرقابة (5101): 10,085.45 ج.م');
$body .= bullet('إلى ح/ البنك - شيكات صادرة لصرف الفروق (1101): 10,085.45 ج.م');
$body .= p('(إثبات صرف شيك الفروق المستحقة للعضو باكينام علي جمال نفاذاً لقرار الرقابة المالية)');

$body .= heading2('المطابقة الختامية لحسابات الصندوق:');
$body .= p('• إجمالي مصروف الميزة المثبت بالدفاتر = 148,395.39 + 10,085.45 = 158,480.84 ج.م (مطابق للاستحقاق القانوني 100%).');
$body .= p('• إجمالي ما خرج من حساب البنك فعلياً = 147,072.14 + 10,085.45 = 157,157.59 ج.م.');
$body .= p('• إجمالي ما تم توريده وتسويته للصندوق = 1,050.00 (سداد قرض) + 273.25 (مصاريف) = 1,323.25 ج.م.');
$body .= p('• توازن القيد العام: المدين (158,480.84) = الدائن (157,157.59 + 1,323.25 = 158,480.84 ج.م). ميزان المراجعة متزن تماماً بالقرش.');

// الخاتمة والتوقيعات
$body .= heading1('6. الاعتماد الإداري والمالي');
$body .= p('تم إعداد هذا التقرير التفصيلي والتدقيق المالي استناداً لأحكام القرار 548 لسنة 1994 والقرارات الرقابية الصادرة من الهيئة العامة للرقابة المالية، وضوابط المعايير المحاسبية للصناديق الخاصة.', ['spaceAfter' => '180']);

$body .= createTable(
    ['المحاسب المسؤول', 'المراجع المالي', 'مدير عام الصندوق', 'رئيس مجلس الإدارة'],
    [
        ['......................', '......................', '......................', '......................']
    ]
);

$documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>' . $body . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="720" w:footer="720" w:gutter="0"/><w:bidi/></w:sectPr></w:body>
</w:document>';

$zip = new ZipArchive();
if ($zip->open($targetPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/_rels/document.xml.rels', $docRels);
    $zip->addFromString('word/settings.xml', $settings);
    $zip->addFromString('word/styles.xml', $styles);
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->close();
    echo "SUCCESS: Document generated at: " . realpath($targetPath) . PHP_EOL;
} else {
    echo "ERROR: Failed to create docx file" . PHP_EOL;
}

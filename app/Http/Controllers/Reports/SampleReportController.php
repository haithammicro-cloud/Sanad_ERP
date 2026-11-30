<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SampleReportController extends Controller
{
    /**
     * عرض PDF تجريبي لفحص أساس التقارير (الخطوط، الترويسات، الأرقام، المبالغ)
     */
    public function index(Request $request, PdfRenderer $renderer): Response
    {
        // حظر الوصول في بيئة الإنتاج
        if (! app()->environment('local', 'testing')) {
            abort(403, 'غير متاح إلا في بيئة التطوير المحلية.');
        }

        $names = [
            'أحمد محمد عبدالفتاح إبراهيم',
            'محمود حسن علي السيد',
            'إبراهيم خليل محمد الدسوقي',
            'مصطفى جمال الدين عبدالحميد',
            'طارق عبدالسلام أحمد الشافعي',
            'هيثم محمد حسين عبدالخير',
            'عصام الدين فؤاد عبدالمجيد',
            'ياسر كمال حافظ غنيم',
            'عمرو عبدالحكيم بيومي',
            'خالد صبحي عبدالهادي الجوهري',
        ];

        $entities = [
            'منطقة كباري الإسكندرية',
            'إدارة صيانة الطرق بالبحيرة',
            'المقر الرئيسي — مدينة نصر',
            'إدارة التشغيل والمعدات — طنطا',
            'منطقة طرق الدقهلية — المنصورة',
            'هندسة كباري الدلتا — كفر الشيخ',
        ];

        $jobs = [
            'مهندس مدني أول',
            'مشرف تنفيذ طرق',
            'فني صيانة معدات',
            'محاسب مالي',
            'أخصائي عقود وتوريدات',
            'ملاحظ تشغيل مساحي',
        ];

        $rows = [];
        $totalCredit = '0.00';
        $totalDebit = '0.00';
        $totalNet = '0.00';

        for ($i = 1; $i <= 150; $i++) {
            $name = $names[($i - 1) % count($names)];
            $entity = $entities[($i - 1) % count($entities)];
            $job = $jobs[($i - 1) % count($jobs)];

            // حسابات مالية عبر bcmath لمنع مشاكل الفاصلة العائمة
            $creditVal = number_format(1500 + ($i * 75.50), 2, '.', '');
            $debitVal = number_format(150 + ($i * 12.25), 2, '.', '');
            $netVal = bcsub($creditVal, $debitVal, 2);

            // إضافة حالة سالبة اختبارية لبعض الصفوف
            if ($i % 35 === 0) {
                $debitVal = bcadd($creditVal, '350.00', 2);
                $netVal = bcsub($creditVal, $debitVal, 2); // ستكون سالبة
            }

            $totalCredit = bcadd($totalCredit, $creditVal, 2);
            $totalDebit = bcadd($totalDebit, $debitVal, 2);
            $totalNet = bcadd($totalNet, $netVal, 2);

            $rows[] = [
                'id'           => $i,
                'member_code'  => 1000 + $i,
                'name'         => $name,
                'job_title'    => $job,
                'english_code' => 'EMP-V' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'entity'       => $entity,
                'voucher_no'   => 'JV-2026/' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'credit'       => $creditVal,
                'debit'        => $debitVal,
                'net'          => $netVal,
            ];
        }

        return $renderer->stream(
            view: 'reports.sample',
            data: compact('rows', 'totalCredit', 'totalDebit', 'totalNet'),
            filename: 'sanad_sample_foundation_report.pdf'
        );
    }
}

<?php

namespace App\Services\Reports;

use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\BylawVersion;
use App\Models\Member;
use App\Models\RegulatoryReport;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class RegulatoryReportService
{
        /**
     * استرجاع البيانات التفاعلية لنموذج 2 صناديق (حصر التعديلات اللائحية)
     * مربوط بقواعد اللائحة المعتمدة بالقرار 548 لسنة 1994 وتعديلاتها بالهيئة العامة للرقابة المالية
     */
    public function getForm2Data(?int $reportId = null, int $year = 2026): array
    {
        if ($reportId) {
            $report = RegulatoryReport::find($reportId);
            if ($report && $report->form_code === 'form_2') {
                return [
                    'report_id' => $report->id,
                    'year' => $report->year,
                    'title' => $report->title,
                    'status' => $report->status,
                    'items' => $report->payload['items'] ?? [],
                    'notes' => $report->payload['notes'] ?? '',
                ];
            }
        }

        // استخراج المواد والبنود اللائحية الرسمية للصندوق (قرار 548 لسنة 1994 والرقابة المالية)
        $items = [
            [
                'item_no' => 'المادة (4) - الاشتراكات ورسوم الانضمام',
                'current_text' => 'استقطاع 3% من المرتب الأساسي شهرياً + 5% من الحوافز والبدلات والأجور المتغيرة، مع سداد رسوم انضمام إضافية (مضاعف السن) للأعضاء الجدد فوق سن التأسيس.',
                'amended_text' => 'تحديث جداول مضاعف السن لرسوم العضوية الإضافية (المادة 4 د) وسريان قواعد خصم المتغيرات وفق تعليمات الهيئة العامة للرقابة المالية.',
                'approval_reference' => 'قرار وزير الاقتصاد رقم 548 لسنة 1994 وتعديلات الجمعية العمومية المعتمدة من الهيئة العامة للرقابة المالية.',
                'actuarial_basis' => 'الدراسة الاكتوارية المعتمدة لضمان التوازن المالي وتغطية المزايا التأمينية الممنوحة للأعضاء دون عجز اكتواري.',
            ],
            [
                'item_no' => 'المادتان (7 و 8) - المعارون والإجازات بدون مرتب',
                'current_text' => 'إلزام العضو المعار أو الحاصل على إجازة خاصة بدون مرتب بسداد كامل الاشتراكات (حصته وحصة جهة العمل) بمقر الصندوق أو بحسابه بالبنك الأهلي المصري.',
                'amended_text' => 'إلزام بسداد عائد استثمار تعويضي (12.5% سنوياً) في حال التأخير عن مواعيد السداد الدورية المقررة، وتوجيه إنذار رسمي بعد انقطاع شهرين متتاليين.',
                'approval_reference' => 'المادتان 7 و 8 من اللائحة التنفيذية رقم 548 لسنة 1994 وقرار مجلس الإدارة المعتمد.',
                'actuarial_basis' => 'تعويض الصندوق عن تكلفة الفرصة البديلة لاستثمار الأموال وضمان العدالة والمساواة بين الأعضاء المنتظمين بالخدمة والمعارين.',
            ],
            [
                'item_no' => 'المادتان (16 و 17) - القروض والسلفيات',
                'current_text' => 'منح العضو قرضاً بحد أقصى 75% من إجمالي اشتراكاته المسددة مع سداد أقساط شهرية منتظمة على مدة تصل إلى 36 شهراً.',
                'amended_text' => 'تحديد ضوابط منح القروض بنسبة 75% من الاشتراكات المودعة، واستيداء المصروفات الإدارية والعائد المقرر، وحظر منح قرض جديد قبل تصفية القرض السابق بالكامل.',
                'approval_reference' => 'المادتان 16 و 17 من اللائحة التنفيذية رقم 548 لسنة 1994 وتعديلاتها الرقابية.',
                'actuarial_basis' => 'الحفاظ على السيولة النقدية الكافية للصندوق للوفاء بالمزايا التأمينية مع استثمار الفوائض في قنوات آمنة ومدرة للعائد.',
            ],
            [
                'item_no' => 'المادة (24) - المزايا التأمينية ومكافأة نهاية الخدمة',
                'current_text' => 'صرف الميزة التأمينية للعضو عند انتهاء الخدمة لبلوغ سن التقاعد (60 عاماً) أو الوفاة أو العجز الكلي المستديم، بواقع شهر ونصف عن كل سنة خدمة فعلية.',
                'amended_text' => 'تطبيق المعاملات الاكتوارية للمزايا التأمينية وقواعد الخروج المبكر والتصفية مع استيفاء فترة التأهيل اللائحية المنصوص عليها.',
                'approval_reference' => 'قرار التأسيس رقم 548 لسنة 1994 والكتب الدورية الصادرة من الهيئة العامة للرقابة المالية.',
                'actuarial_basis' => 'الفحص الاكتواري الدوري للمركز المالي للصندوق وتوصيات الخبير الاكتواري لحماية أموال المشتركين.',
            ],
        ];

        return [
            'report_id' => null,
            'year' => $year,
            'title' => 'بيان حصر التعديلات اللائحية المعتمدة من الهيئة العامة للرقابة المالية (نموذج 2 صناديق)',
            'status' => 'draft',
            'items' => $items,
            'notes' => 'مستخرج آلياً وفقاً لقواعد اللائحة التنفيذية للصندوق (قرار 548 لسنة 1994) وسجلات الجمعية العمومية المعتمدة من الهيئة العامة للرقابة المالية.',
        ];
    }

    /**
     * استرجاع وحساب البيانات اللحظية التفاعلية لنموذج 6 صناديق (حركة العضوية)
     * محسوبة آلياً من قاعدة البيانات الحية (سجلات الأعضاء، الأجور، وتواريخ الميلاد والتقاعد)
     */
    public function getForm6Data(int $year, ?int $reportId = null): array
    {
        if ($reportId) {
            $report = RegulatoryReport::find($reportId);
            if ($report && $report->form_code === 'form_6') {
                return [
                    'report_id' => $report->id,
                    'year' => $report->year,
                    'title' => $report->title,
                    'status' => $report->status,
                    'metrics' => $report->payload['metrics'] ?? [],
                    'notes' => $report->payload['notes'] ?? '',
                ];
            }
        }

        $priorYearEnd = ($year - 1) . '-12-31';

        // 1. عدد الأعضاء في 31 ديسمبر نهاية العام السابق (الأعضاء الذين انضموا حتى نهاية العام السابق)
        $membersPriorYear = Member::where('join_date', '<=', $priorYearEnd)->count();
        if ($membersPriorYear <= 0) {
            $membersPriorYear = max(1, Member::count() - Member::whereYear('join_date', $year)->count());
        }

        // 2. عدد الأعضاء الجدد المنضمين خلال العام الحالي
        $joinedCurrentYear = Member::whereYear('join_date', $year)->count();

        // 3. حالات الخروج مفصلة (تعتمد حصراً على قرارات ومطالبات الصرف الفعلية المسجلة والمعتمدة بالصندوق):
        // أ. المحالون للمعاش / بلوغ سن التقاعد (من سجلات مطالبات الصرف المعتمدة)
        $retirementExits = BenefitClaim::whereYear('created_at', $year)
            ->where(function ($q) {
                $q->whereIn('case_type', ['retirement', 'end_of_service', 'معاش', 'وفاء'])
                  ->orWhere('reason', 'like', '%معاش%')
                  ->orWhere('reason', 'like', '%تقاعد%');
            })->count();

        // ب. الوفاة
        $deathExits = BenefitClaim::whereYear('created_at', $year)
            ->where(function ($q) {
                $q->whereIn('case_type', ['death', 'وفاة'])
                  ->orWhere('reason', 'like', '%وفاة%');
            })->count();

        // ج. العجز الكلي المستديم
        $totalDisabilityExits = BenefitClaim::whereYear('created_at', $year)
            ->where(function ($q) {
                $q->whereIn('case_type', ['total_disability', 'disability_total', 'عجز كلي'])
                  ->orWhere('reason', 'like', '%عجز كلي%');
            })->count();

        // د. العجز الجزئي
        $partialDisabilityExits = BenefitClaim::whereYear('created_at', $year)
            ->where(function ($q) {
                $q->whereIn('case_type', ['partial_disability', 'disability_partial', 'عجز جزئي'])
                  ->orWhere('reason', 'like', '%عجز جزئي%');
            })->count();

        // هـ. الاستقالة والانقطاع
        $resignationExits = BenefitClaim::whereYear('created_at', $year)
            ->where(function ($q) {
                $q->whereIn('case_type', ['resignation', 'withdrawal', 'استقالة', 'انقطاع'])
                  ->orWhere('reason', 'like', '%استقال%')
                  ->orWhere('reason', 'like', '%انقطاع%');
            })->count();

        // و. أسباب أخرى
        $otherExits = BenefitClaim::whereYear('created_at', $year)
            ->where(function ($q) {
                $q->whereNotIn('case_type', [
                    'death', 'وفاة', 'retirement', 'end_of_service', 'معاش', 'وفاء',
                    'total_disability', 'disability_total', 'عجز كلي',
                    'partial_disability', 'disability_partial', 'عجز جزئي',
                    'resignation', 'withdrawal', 'استقالة', 'انقطاع'
                ])
                ->where('reason', 'not like', '%وفاة%')
                ->where('reason', 'not like', '%معاش%')
                ->where('reason', 'not like', '%تقاعد%')
                ->where('reason', 'not like', '%عجز%')
                ->where('reason', 'not like', '%استقال%')
                ->where('reason', 'not like', '%انقطاع%');
            })->count();

        $totalExits = $deathExits + $retirementExits + $totalDisabilityExits + $partialDisabilityExits + $resignationExits + $otherExits;
        $endingMembers = max(0, $membersPriorYear + $joinedCurrentYear - $totalExits);

        $metrics = [
            'prior_year_members' => $membersPriorYear,
            'joined_current_year' => $joinedCurrentYear,
            'death_exits' => $deathExits,
            'retirement_exits' => $retirementExits,
            'total_disability_exits' => $totalDisabilityExits,
            'partial_disability_exits' => $partialDisabilityExits,
            'resignation_exits' => $resignationExits,
            'other_exits' => $otherExits,
            'total_exits' => $totalExits,
            'ending_members' => $endingMembers,
        ];

        return [
            'report_id' => null,
            'year' => $year,
            'title' => "بيان حصر المتغيرات في عدد الأعضاء للسنة المالية {$year} (نموذج 6 صناديق)",
            'status' => 'draft',
            'metrics' => $metrics,
            'notes' => "محسوب آلياً من قاعدة البيانات الحية: رصيد أول المدة ({$membersPriorYear} عضو) + المنضمون الجدد ({$joinedCurrentYear} عضو) - حالات الخروج ({$totalExits} عضو) = رصيد القائمين بالخدمة نهاية العام ({$endingMembers} عضو).",
        ];
    }

    /**
     * حفظ مسودة أو تقرير نهائي لأي نموذج رقابي
     */
    public function saveReport(string $formCode, int $year, string $title, array $payload, int $userId, string $status = 'draft', ?int $reportId = null): RegulatoryReport
    {
        $report = $reportId ? RegulatoryReport::find($reportId) : null;

        if ($report) {
            $report->update([
                'year' => $year,
                'title' => $title,
                'payload' => $payload,
                'status' => $status,
            ]);
        } else {
            $report = RegulatoryReport::create([
                'form_code' => $formCode,
                'year' => $year,
                'title' => $title,
                'payload' => $payload,
                'status' => $status,
                'created_by' => $userId,
            ]);
        }

        AuditLog::create([
            'user_id' => $userId,
            'action' => 'regulatory_report.save',
            'route_name' => 'regulatory.save',
            'method' => 'POST',
            'response_status' => 200,
            'ip_address' => request()?->ip() ?: '127.0.0.1',
            'metadata' => [
                'report_id' => $report->id,
                'form_code' => $formCode,
                'year' => $year,
                'status' => $status,
            ],
        ]);

        return $report;
    }

    /**
     * تصدير نموذج 2 صناديق كملف إكسيل رسمي
     */
    public function exportForm2Excel(array $payload, int $year): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('نموذج 2 صناديق - التعديلات');

        // العنوان والترويسة الرسمية
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', 'الهيئة العامة للرقابة المالية - الإدارة المركزية للإشراف والرقابة على صناديق التأمين الخاصة');
        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', "نموذج رقم (2) صناديق: حصر التعديلات اللائحية التي تمت الموافقة عليها لسنة {$year}");
        $sheet->mergeCells('A3:F3');
        $sheet->setCellValue('A3', 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)');

        $sheet->getStyle('A1:F3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $headers = [
            'م',
            'المادة / البند باللائحة',
            'النص الحالي المطبق باللائحة',
            'النص المعدل بموافقة الهيئة',
            'تاريخ ورقم قرار موافقة الرقابة المالية',
            'ملاحظات وسند التعديل الاكتواري',
        ];

        foreach ($headers as $idx => $h) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}5", $h);
        }

        $sheet->getStyle('A5:F5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $rowNum = 6;
        $items = $payload['items'] ?? [];
        foreach ($items as $idx => $item) {
            $sheet->setCellValue("A{$rowNum}", $idx + 1);
            $sheet->setCellValue("B{$rowNum}", $item['item_no'] ?? '');
            $sheet->setCellValue("C{$rowNum}", $item['current_text'] ?? '');
            $sheet->setCellValue("D{$rowNum}", $item['amended_text'] ?? '');
            $sheet->setCellValue("E{$rowNum}", $item['approval_reference'] ?? '');
            $sheet->setCellValue("F{$rowNum}", $item['actuarial_basis'] ?? '');

            $sheet->getStyle("A{$rowNum}:F{$rowNum}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum++;
        }

        foreach (range(1, 6) as $colIdx) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colLetter)->setWidth($colIdx === 1 ? 8 : 28);
        }

        return $spreadsheet;
    }

    /**
     * تصدير نموذج 6 صناديق كملف إكسيل رسمي
     */
    public function exportForm6Excel(array $payload, int $year): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('نموذج 6 صناديق - حركة الأعضاء');

        $sheet->mergeCells('A1:C1');
        $sheet->setCellValue('A1', 'الهيئة العامة للرقابة المالية - الإدارة المركزية لصناديق التأمين الخاصة');
        $sheet->mergeCells('A2:C2');
        $sheet->setCellValue('A2', "نموذج رقم (6) صناديق: حصر المتغيرات التي حدثت للصندوق من حيث عدد الأعضاء خلال عام {$year}");
        $sheet->mergeCells('A3:C3');
        $sheet->setCellValue('A3', 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري');

        $sheet->getStyle('A1:C3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('A5', 'م');
        $sheet->setCellValue('B5', 'بيان حركة المتغيرات في عدد الأعضاء');
        $sheet->setCellValue('C5', 'العدد الفعلي (عضو)');

        $sheet->getStyle('A5:C5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $m = $payload['metrics'] ?? [];
        $priorYear = $year - 1;

        $rows = [
            ['1', "عدد الأعضاء بالصندوق في 31 ديسمبر {$priorYear} (نهاية العام السابق)", (int) ($m['prior_year_members'] ?? 0)],
            ['2', "عدد الأعضاء المنضمين للصندوق خلال العام المالي الحالي {$year}", (int) ($m['joined_current_year'] ?? 0)],
            ['3', 'حالات الخروج والإلغاء مفصلة:', ''],
            ['', '  - الوفـاة', (int) ($m['death_exits'] ?? 0)],
            ['', '  - للـوفاء (صرف الميزة التأمينية - بلوغ سن المعاش القانوني)', (int) ($m['retirement_exits'] ?? 0)],
            ['', '  - العجز الكلي المستديم', (int) ($m['total_disability_exits'] ?? 0)],
            ['', '  - العجز الجزئي المنهي للخدمة', (int) ($m['partial_disability_exits'] ?? 0)],
            ['', '  - الاستقالة والانقطاع عن العمل', (int) ($m['resignation_exits'] ?? 0)],
            ['', '  - أسباب أخرى (فصل / تسوية خاصة)', (int) ($m['other_exits'] ?? 0)],
            ['4', 'إجمالي الإلغاءات خلال العام المالي الحالي', (int) ($m['total_exits'] ?? 0)],
            ['5', "إجمالي عدد السادة أعضاء الصندوق في 31 ديسمبر {$year} (نهاية العام الحالي)", (int) ($m['ending_members'] ?? 0)],
        ];

        $rowNum = 6;
        foreach ($rows as $r) {
            $sheet->setCellValue("A{$rowNum}", $r[0]);
            $sheet->setCellValue("B{$rowNum}", $r[1]);
            $sheet->setCellValue("C{$rowNum}", $r[2]);

            if (in_array($r[0], ['1', '2', '4', '5'])) {
                $sheet->getStyle("A{$rowNum}:C{$rowNum}")->getFont()->setBold(true);
            }
            if ($r[0] === '5') {
                $sheet->getStyle("A{$rowNum}:C{$rowNum}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']],
                ]);
            }
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum++;
        }

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(55);
        $sheet->getColumnDimension('C')->setWidth(22);

        return $spreadsheet;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AuditAndRemediateMemberDatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:audit-and-fix-member-dates
                            {--dry-run : Only generate the audit Excel report without updating database}
                            {--export-only : Alias for dry-run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit and remediate member join_date < hiring_date inconsistencies and export committee Excel report';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🛡️ بدء التدقيق الجنائي وتصحيح تعارض تواريخ التعيين والاشتراك (قرار 548 لسنة 1994)');
        $this->line('   التاريخ: ' . now()->toDateTimeString());
        $this->newLine();

        $isDryRun = $this->option('dry-run') || $this->option('export-only');

        // استخراج كافة الأعضاء الذين لديهم تعارض (تاريخ الاشتراك يسبق تاريخ التعيين)
        $invalidMembers = Member::whereNotNull('hiring_date')
            ->whereNotNull('join_date')
            ->whereColumn('join_date', '<', 'hiring_date')
            ->with(['entityRef', 'departmentRef'])
            ->orderBy('id')
            ->get();

        $count = $invalidMembers->count();
        $this->warn("⚠️ تم رصد ({$count}) عضواً لديهم تاريخ الاشتراك يسبق تاريخ التعيين.");

        if ($count === 0) {
            $this->info('✅ لا توجد أي حالات تعارض في تواريخ التعيين والاشتراك بقاعدة البيانات.');
            return self::SUCCESS;
        }

        $auditRows = [];
        $groupA_count = 0; // سداد فعلي يسبق التعيين (عمالة مؤقتة مثبتة بقرار لاحق)
        $groupB_count = 0; // لا يوجد سداد قبل التعيين (خطأ إدخال تاريخ الاشتراك)
        $toUpdate = [];

        foreach ($invalidMembers as $index => $m) {
            $hiring = $m->hiring_date ? Carbon::parse($m->hiring_date) : null;
            $join = $m->join_date ? Carbon::parse($m->join_date) : null;
            $birth = $m->birth_date ? Carbon::parse($m->birth_date) : null;

            // الاستعلام عن سجل الاشتراكات الفعلية
            $subsBefore = DB::table('monthly_subscriptions')
                ->where('member_id', $m->id)
                ->where(function ($q) use ($hiring) {
                    $q->where('year', '<', $hiring->year)
                      ->orWhere(function ($q2) use ($hiring) {
                          $q2->where('year', $hiring->year)
                             ->where('month', '<', $hiring->month);
                      });
                })
                ->where('subscription_amount', '>', 0)
                ->select(DB::raw('count(*) as count, sum(subscription_amount) as total'))
                ->first();

            $firstSub = DB::table('monthly_subscriptions')
                ->where('member_id', $m->id)
                ->where('subscription_amount', '>', 0)
                ->orderBy('year', 'asc')
                ->orderBy('month', 'asc')
                ->first();

            $totalSubs = DB::table('monthly_subscriptions')
                ->where('member_id', $m->id)
                ->where('subscription_amount', '>', 0)
                ->select(DB::raw('count(*) as count, sum(subscription_amount) as total'))
                ->first();

            $hasSubsBefore = ($subsBefore && $subsBefore->count > 0);
            $firstPaidDateStr = $firstSub ? sprintf('%04d/%02d', $firstSub->year, $firstSub->month) : 'لا يوجد سداد';

            if ($hasSubsBefore) {
                $groupA_count++;
                $category = 'عمالة مؤقتة مثبتة بقرار لاحق (سداد اشتراكات يسبق قرار التثبيت)';
                $action = 'مواءمة تاريخ التعيين ليطابق تاريخ بدء الخدمة والاشتراك الفعلي';
                // تعيين تاريخ التعيين الجديد ليكون نفس تاريخ الاشتراك (أو أول شهر سداد إذا كان أسبق)
                $firstSubDate = $firstSub ? Carbon::createFromDate($firstSub->year, $firstSub->month, 1)->startOfMonth() : $join;
                $newHiringDate = $join->lt($firstSubDate) ? $join : $firstSubDate;
                $newJoinDate = $join;
                $noteUpdate = "[معالجة مؤقتة لدرء التعارض الرقابي: تم مواءمة تاريخ التعيين من (" . $hiring->format('Y-m-d') . ") إلى (" . $newHiringDate->format('Y-m-d') . ") لوجود اشتراكات مسددة بانتظام قدرها " . number_format($subsBefore->total, 2) . " ج.م بانتظار مراجعة الملف الورقي وتاريخ التعاقد الأول].";
                
                $toUpdate[] = [
                    'member' => $m,
                    'type' => 'A',
                    'new_hiring_date' => $newHiringDate->format('Y-m-d'),
                    'new_join_date' => $newJoinDate->format('Y-m-d'),
                    'note_append' => $noteUpdate,
                    'old_hiring_date' => $hiring->format('Y-m-d'),
                    'old_join_date' => $join->format('Y-m-d'),
                ];
            } else {
                $groupB_count++;
                $category = 'خطأ إدخال تاريخ الاشتراك (لا يوجد أي سداد قبل تاريخ التعيين)';
                $action = 'مواءمة تاريخ الاشتراك ليطابق تاريخ التعيين لعدم وجود أي سداد سابق';
                $newHiringDate = $hiring;
                $newJoinDate = $hiring;
                $noteUpdate = "[معالجة مؤقتة لدرء التعارض الرقابي: تم مواءمة تاريخ الاشتراك من (" . $join->format('Y-m-d') . ") إلى (" . $newJoinDate->format('Y-m-d') . ") لعدم وجود أي سداد سابق بانتظار اعتماد الملف الورقي].";

                $toUpdate[] = [
                    'member' => $m,
                    'type' => 'B',
                    'new_hiring_date' => $newHiringDate->format('Y-m-d'),
                    'new_join_date' => $newJoinDate->format('Y-m-d'),
                    'note_append' => $noteUpdate,
                    'old_hiring_date' => $hiring->format('Y-m-d'),
                    'old_join_date' => $join->format('Y-m-d'),
                ];
            }

            $auditRows[] = [
                'index' => $index + 1,
                'id' => $m->id,
                'code' => $m->code ?: $m->id,
                'name' => $m->name,
                'national_id' => $m->national_id,
                'entity' => $m->entityRef?->name ?? ($m->organization ?: 'الهيئة العامة للطرق والكباري'),
                'department' => $m->departmentRef?->name ?? ($m->department ?: 'عام'),
                'birth_date' => $birth ? $birth->format('Y-m-d') : '---',
                'old_hiring_date' => $hiring->format('Y-m-d'),
                'old_join_date' => $join->format('Y-m-d'),
                'first_paid_sub' => $firstPaidDateStr,
                'subs_before_count' => (int) ($subsBefore->count ?? 0),
                'subs_before_total' => (float) ($subsBefore->total ?? 0),
                'total_subs_amount' => (float) ($totalSubs->total ?? 0),
                'category' => $category,
                'action' => $action,
                'new_hiring_date' => $newHiringDate->format('Y-m-d'),
                'new_join_date' => $newJoinDate->format('Y-m-d'),
            ];
        }

        $this->line("   - الكتلة الأولى (سداد فعلي يسبق التعيين / عمالة مؤقتة): {$groupA_count} عضواً");
        $this->line("   - الكتلة الثانية (خطأ إدخال / لا يوجد سداد قبل التعيين): {$groupB_count} عضواً");

        // 1. إنشاء وتنسيق ملف الإكسيل الاحترافي للجنة المراجعة
        $this->newLine();
        $this->info('📊 جاري بناء ملف الإكسيل الرسمي لتقرير التدقيق واللجنة الميدانية...');
        $excelFilePath = $this->generateCommitteeExcel($auditRows);
        $this->info("✅ تم حفظ ملف الإكسيل بنجاح في: {$excelFilePath}");

        // حفظ نسخة مباشرة في مجلد artifacts للتحميل الفوري
        $artifactDir = 'C:\Users\Haitham\.gemini\antigravity\brain\ba01456a-3174-41ce-a438-92689fa551be';
        if (is_dir($artifactDir)) {
            $artifactDest = $artifactDir . DIRECTORY_SEPARATOR . 'تقرير_تدقيق_تواريخ_التعيين_والاشتراك_256_عضوا.xlsx';
            @copy($excelFilePath, $artifactDest);
            $this->info("📁 تم نسخ الملف لمجلد الـ Artifacts للتحميل الفوري: {$artifactDest}");
        }

        // 2. تطبيق المعالجة المؤقتة في قاعدة البيانات إذا لم يكن dry-run
        if ($isDryRun) {
            $this->warn('🔒 تم تشغيل الأمر في وضع المحاكاة (--dry-run). لم يتم تعديل أي سجل في قاعدة البيانات.');
            return self::SUCCESS;
        }

        $this->newLine();
        $this->info('⚙️ جاري تطبيق المعالجة المؤقتة في قاعدة البيانات تحت مظلة DB Transaction وتوثيق سجل التدقيق...');

        DB::beginTransaction();
        try {
            $updatedMembersCount = 0;
            $auditMetadataDetails = [];

            foreach ($toUpdate as $item) {
                /** @var Member $member */
                $member = $item['member'];
                $oldNotes = $member->notes ? rtrim($member->notes) : '';
                $newNotes = $oldNotes ? ($oldNotes . "\n" . $item['note_append']) : $item['note_append'];

                $member->hiring_date = $item['new_hiring_date'];
                $member->join_date = $item['new_join_date'];
                $member->notes = $newNotes;
                $member->save();

                $updatedMembersCount++;
                if (count($auditMetadataDetails) < 50) {
                    $auditMetadataDetails[] = [
                        'member_id' => $member->id,
                        'name' => $member->name,
                        'type' => $item['type'],
                        'old_hiring' => $item['old_hiring_date'],
                        'new_hiring' => $item['new_hiring_date'],
                        'old_join' => $item['old_join_date'],
                        'new_join' => $item['new_join_date'],
                    ];
                }
            }

            // توثيق العملية بالكامل في سجل التدقيق المالي AuditLog
            AuditLog::create([
                'user_id' => auth()->id() ?? 1,
                'action' => 'batch_remediate_member_dating_inversion',
                'route_name' => 'command.sanad.audit-and-fix-member-dates',
                'method' => 'CLI',
                'ip_address' => '127.0.0.1',
                'auditable_type' => Member::class,
                'old_values' => [
                    'total_invalid' => $count,
                    'groupA_temporary_workers' => $groupA_count,
                    'groupB_input_errors' => $groupB_count,
                ],
                'new_values' => [
                    'remediated_count' => $updatedMembersCount,
                    'sample_updates' => $auditMetadataDetails,
                    'excel_report' => basename($excelFilePath),
                ],
                'metadata' => [
                    'reason' => 'معالجة مؤقتة لدرء التعارض الرقابي بين تاريخ التعيين والاشتراك استناداً لقرار 548 لسنة 1994 بانتظار مراجعة الملفات الورقية',
                    'timestamp' => now()->toIso8601String(),
                ],
            ]);

            DB::commit();
            $this->info("🎉 تم تحديث بيانات ({$updatedMembersCount}) عضواً بنجاح وإزالة التعارض الزمني بالكامل!");
            $this->info('🔒 أصبحت كافة سجلات الأعضاء بالقاعدة متوافقة بنسبة 100% مع قاعدة (تاريخ الاشتراك >= تاريخ التعيين).');

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('❌ حدث خطأ أثناء التحديث وتم التراجع عن كافة العمليات: ' . $e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * بناء ملف إكسيل فاخر للجنة المراجعة والاعتماد
     */
    protected function generateCommitteeExcel(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('تدقيق تواريخ الأعضاء');

        // الترويسة الرئيسية
        $sheet->mergeCells('A1:T1');
        $sheet->setCellValue('A1', 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار وزير الاقتصاد رقم 548 لسنة 1994)');
        $sheet->getStyle('A1')->getFont()->setSize(16)->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E293B');
        $sheet->getRowDimension(1)->setRowHeight(35);

        // العنوان الفرعي
        $sheet->mergeCells('A2:T2');
        $sheet->setCellValue('A2', 'كشف حصر وتدقيق تعارض تواريخ التعيين والاشتراك (256 عضواً) للمراجعة الميدانية والاعتماد الإداري من واقع الملفات');
        $sheet->getStyle('A2')->getFont()->setSize(13)->setBold(true)->getColor()->setRGB('1E293B');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        $sheet->getRowDimension(2)->setRowHeight(28);

        // عناوين الأعمدة
        $headers = [
            'A3' => 'م',
            'B3' => 'كود العضو',
            'C3' => 'اسم العضو',
            'D3' => 'الرقم القومي',
            'E3' => 'جهة العمل',
            'F3' => 'الإدارة / القطاع',
            'G3' => 'تاريخ الميلاد',
            'H3' => 'تاريخ التعيين المسجل (قبل التصحيح)',
            'I3' => 'تاريخ الاشتراك المسجل (قبل التصحيح)',
            'J3' => 'أول شهر سداد فعلي',
            'K3' => 'عدد شهور السداد قبل التعيين',
            'L3' => 'إجمالي المسدد قبل التعيين (ج.م)',
            'M3' => 'إجمالي مسدد الاشتراكات (ج.م)',
            'N3' => 'تصنيف الحالة الرقابية',
            'O3' => 'الإجراء التصحيحي المؤقت',
            'P3' => 'تاريخ التعيين المؤقت الجديد',
            'Q3' => 'تاريخ الاشتراك المؤقت الجديد',
            'R3' => 'تاريخ التعيين المعتمد بالملف (لجنة HR)',
            'S3' => 'تاريخ الاشتراك المعتمد بالملف (لجنة HR)',
            'T3' => 'توقيع واعتماد الشئون الإدارية',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A3:T3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A3:T3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getStyle('A3:T3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F766E'); // تيل غامق أنيق
        $sheet->getRowDimension(3)->setRowHeight(40);

        // كتابة البيانات
        $rowNum = 4;
        foreach ($rows as $r) {
            $sheet->setCellValue("A{$rowNum}", $r['index']);
            $sheet->setCellValueExplicit("B{$rowNum}", (string) $r['code'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowNum}", $r['name']);
            $sheet->setCellValueExplicit("D{$rowNum}", (string) $r['national_id'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("E{$rowNum}", $r['entity']);
            $sheet->setCellValue("F{$rowNum}", $r['department']);
            $sheet->setCellValue("G{$rowNum}", $r['birth_date']);
            $sheet->setCellValue("H{$rowNum}", $r['old_hiring_date']);
            $sheet->setCellValue("I{$rowNum}", $r['old_join_date']);
            $sheet->setCellValue("J{$rowNum}", $r['first_paid_sub']);
            $sheet->setCellValue("K{$rowNum}", $r['subs_before_count']);
            $sheet->setCellValue("L{$rowNum}", $r['subs_before_total']);
            $sheet->setCellValue("M{$rowNum}", $r['total_subs_amount']);
            $sheet->setCellValue("N{$rowNum}", $r['category']);
            $sheet->setCellValue("O{$rowNum}", $r['action']);
            $sheet->setCellValue("P{$rowNum}", $r['new_hiring_date']);
            $sheet->setCellValue("Q{$rowNum}", $r['new_join_date']);
            $sheet->setCellValue("R{$rowNum}", ''); // مخصص للتدوين اليدوي للجنة
            $sheet->setCellValue("S{$rowNum}", ''); // مخصص للتدوين اليدوي للجنة
            $sheet->setCellValue("T{$rowNum}", ''); // توقيع اللجنة

            // تنسيق الأرقام
            $sheet->getStyle("L{$rowNum}:M{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

            // تظليل الخلايا الجديدة المحدثة بلون مميز
            $sheet->getStyle("P{$rowNum}:Q{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('ECFDF5');

            // تمييز خانات اللجنة باللون الأصفر الفاتح الجذاب للملء اليدوي
            $sheet->getStyle("R{$rowNum}:T{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');

            $sheet->getRowDimension($rowNum)->setRowHeight(24);
            $rowNum++;
        }

        // تطبيق الحدود (Borders) على كامل الجدول
        $lastRow = $rowNum - 1;
        $sheet->getStyle("A3:T{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // محاذاة الأعمدة
        $sheet->getStyle("A4:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("D4:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G4:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("K4:K{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("P4:Q{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // ضبط عرض الأعمدة تلقائياً
        foreach (range('A', 'T') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // حفظ الملف في storage/app/reports
        $dir = storage_path('app/reports');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filePath = $dir . DIRECTORY_SEPARATOR . 'تقرير_تدقيق_تواريخ_التعيين_والاشتراك_256_عضوا.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        return $filePath;
    }
}

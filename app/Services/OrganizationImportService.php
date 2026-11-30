<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Entity;
use App\Models\JobTitle;
use App\Models\Member;
use App\Models\Section;
use App\Services\NationalIdService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class OrganizationImportService
{
    /**
     * توليد قالب إكسيل مؤسسي مخصص لاستيراد وتحديث الهيكل التنظيمي
     */
    public function generateTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('الهيكل التنظيمي والجهات');

        // تنسيق عمود الرقم القومي كنص دائم
        $sheet->getStyle('F:F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $headers = [
            'الجهة (إلزامي)',
            'نوع الجهة (داخلية / خارجية)',
            'القطاع / الإدارة التابعة (إلزامي)',
            'القسم (اختياري)',
            'المسمى الوظيفي (اختياري)',
            'الرقم القومي للعضو (14 رقماً - اختياري للربط)',
            'اسم العضو (استرشادي)',
        ];

        $samples = [
            ['الهيئة العامة للطرق والكباري', 'داخلية', 'قطاع الكباري', 'قسم المشروعات الهندسية', 'مهندس كباري ثالث', '28001011234567', 'أحمد محمود علي إبراهيم'],
            ['الهيئة العامة للطرق والكباري', 'داخلية', 'الإدارة المركزية للشئون المالية', 'إدارة الحسابات العامة', 'محاسب أول', '28503150101234', 'محمود حسن عبد الله السيد'],
            ['الهيئة العامة للطرق والكباري', 'داخلية', 'منطقة كباري القليوبية', 'قسم الصيانة الدورية', 'فني صيانة وتشغيل', '', ''],
            ['وزارة النقل', 'خارجية', 'قطاع النقل البري واللوجستيات', 'الإدارة العامة للتخطيط', 'مدير عام', '', ''],
        ];

        // كتابة الترويسة
        foreach ($headers as $colIdx => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}1", $header);
            $sheet->getColumnDimension($colLetter)->setWidth(max(20, mb_strlen($header) + 4));
        }

        // تنسيق ترويسة الجدول كحلي أنيق
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // سطور العينات
        $rowNum = 2;
        foreach ($samples as $sampleRow) {
            foreach ($sampleRow as $colIdx => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                if ($colIdx === 5) {
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", (string) $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue("{$colLetter}{$rowNum}", (string) $val);
                }
            }
            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '555555']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => ($rowNum % 2 == 0) ? 'F9FAFB' : 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $rowNum++;
        }

        return $spreadsheet;
    }

    /**
     * استيراد ملف الإكسيل وبناء الهيكل التنظيمي مع الربط الذكي بالأعضاء
     */
    public function import(UploadedFile $file, bool $linkMembers = true, int $userId = 1): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        if ($highestRow < 2) {
            throw new \InvalidArgumentException('ملف الإكسيل فارغ ولا يحتوي على أي بيانات للهيكل التنظيمي.');
        }

        $stats = [
            'total_rows' => 0,
            'entities_created' => 0,
            'departments_created' => 0,
            'sections_created' => 0,
            'job_titles_created' => 0,
            'members_linked' => 0,
            'errors' => [],
        ];

        DB::transaction(function () use ($sheet, $highestRow, $linkMembers, $userId, &$stats) {
            for ($rowIdx = 2; $rowIdx <= $highestRow; $rowIdx++) {
                $entityName = trim((string) $sheet->getCell("A{$rowIdx}")->getValue());
                $entityTypeRaw = trim((string) $sheet->getCell("B{$rowIdx}")->getValue());
                $deptName = trim((string) $sheet->getCell("C{$rowIdx}")->getValue());
                $secName = trim((string) $sheet->getCell("D{$rowIdx}")->getValue());
                $jobTitleName = trim((string) $sheet->getCell("E{$rowIdx}")->getValue());
                $nidRaw = trim((string) $sheet->getCell("F{$rowIdx}")->getValue());

                // تجاهل السطور الفارغة تماماً
                if (empty($entityName) && empty($deptName) && empty($secName) && empty($jobTitleName) && empty($nidRaw)) {
                    continue;
                }

                $stats['total_rows']++;

                // 1. معالجة الجهة
                $entity = null;
                if (!empty($entityName)) {
                    $entityType = (in_array($entityTypeRaw, ['خارجية', 'external', 'انتداب']) || str_contains($entityTypeRaw, 'خارج')) ? 'external' : 'internal';
                    $entity = Entity::firstOrCreate(
                        ['name' => $entityName],
                        ['type' => $entityType]
                    );
                    if ($entity->wasRecentlyCreated) {
                        $stats['entities_created']++;
                    }
                }

                // 2. معالجة القطاع / الإدارة
                $department = null;
                if (!empty($deptName)) {
                    $department = Department::firstOrCreate(
                        ['name' => $deptName, 'entity_id' => $entity?->id]
                    );
                    if ($department->wasRecentlyCreated) {
                        $stats['departments_created']++;
                    } elseif ($entity && !$department->entity_id) {
                        // تحديث ربط الإدارة بالجهة إذا كانت غير مرتبطة
                        $department->update(['entity_id' => $entity->id]);
                    }
                }

                // 3. معالجة القسم
                $section = null;
                if (!empty($secName)) {
                    $section = Section::firstOrCreate(['name' => $secName]);
                    if ($section->wasRecentlyCreated) {
                        $stats['sections_created']++;
                    }
                }

                // 4. معالجة المسمى الوظيفي
                $jobTitle = null;
                if (!empty($jobTitleName)) {
                    $jobTitle = JobTitle::firstOrCreate(['name' => $jobTitleName]);
                    if ($jobTitle->wasRecentlyCreated) {
                        $stats['job_titles_created']++;
                    }
                }

                // 5. ربط العضو إذا توفر الرقم القومي وفُعّل خيار الربط
                if ($linkMembers && !empty($nidRaw)) {
                    $cleanNid = NationalIdService::normalize($nidRaw);
                    if (strlen($cleanNid) === 14) {
                        $member = Member::where('national_id', $cleanNid)->first();
                        if ($member) {
                            $memberUpdates = [];
                            if ($entity && $member->entity_id !== $entity->id) {
                                $memberUpdates['entity_id'] = $entity->id;
                            }
                            if ($department && $member->department_id !== $department->id) {
                                $memberUpdates['department_id'] = $department->id;
                            }
                            if ($section && $member->section_id !== $section->id) {
                                $memberUpdates['section_id'] = $section->id;
                            }
                            if ($jobTitle && $member->job_title_id !== $jobTitle->id) {
                                $memberUpdates['job_title_id'] = $jobTitle->id;
                            }

                            if (!empty($memberUpdates)) {
                                $member->update($memberUpdates);
                                $stats['members_linked']++;
                            }
                        }
                    }
                }
            }

            // توثيق مسار التدقيق الجنائي
            AuditLog::create([
                'user_id' => $userId,
                'action' => 'organization.import',
                'route_name' => 'organization.import',
                'method' => 'POST',
                'response_status' => 200,
                'ip_address' => request()?->ip() ?: '127.0.0.1',
                'metadata' => [
                    'total_rows' => $stats['total_rows'],
                    'entities_created' => $stats['entities_created'],
                    'departments_created' => $stats['departments_created'],
                    'sections_created' => $stats['sections_created'],
                    'job_titles_created' => $stats['job_titles_created'],
                    'members_linked' => $stats['members_linked'],
                ],
            ]);
        });

        // مزامنة ذكية وتلقائية لربط الأعضاء غير المرتبطين بعد تحديث الهيكل التنظيمي
        \App\Console\Commands\LinkMemberOrganizations::syncMembers();

        return $stats;
    }
}

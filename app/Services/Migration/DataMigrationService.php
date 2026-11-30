<?php

namespace App\Services\Migration;

use App\Models\AuditLog;
use App\Models\DataMigrationBatch;
use App\Models\DataMigrationRow;
use App\Models\Department;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MonthlySubscription;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Services\NationalIdService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class DataMigrationService
{
    /**
     * توليد قالب إكسيل مبسط ونظيف لنوع الاستيراد المحدد
     */
    public function generateTemplate(string $type): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        // تنسيق العمود A كـ نص صريح لمنع إكسيل من حذف الصفر أو استخدام الترميز العلمي (2.8E+13)
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        switch ($type) {
            case 'members':
                $sheet->setTitle('سجل الأعضاء الأساسي');
                $headers = [
                    'الرقم القومي (14 رقماً إلزامياً)',
                    'اسم العضو الرباعي',
                    'رقم الملف / الكود الوظيفي',
                    'تاريخ التعيين بالهيئة (YYYY-MM-DD)',
                    'تاريخ الاشتراك بالصندوق (YYYY-MM-DD)',
                    'الأجر الأساسي الحالي (جنيه)',
                ];
                $samples = [
                    ['28001011234567', 'محمد أحمد علي إبراهيم', 'EMP-1001', '2005-07-01', '2005-07-01', '5400.00'],
                    ['28503150101234', 'محمود حسن عبد الله السيد', 'EMP-1002', '2010-03-15', '2010-03-15', '4850.00'],
                ];
                break;

            case 'salaries':
                $sheet->setTitle('تدرج الأجور الوظيفية');
                $headers = [
                    'الرقم القومي للعضو (14 رقماً)',
                    'اسم العضو (استرشادي)',
                    'الأجر الأساسي الجديد (جنيه)',
                ];
                $samples = [
                    ['28001011234567', 'أحمد محمود علي إبراهيم', 6200.00],
                    ['28503150101234', 'محمود حسن عبد الله السيد', 5400.00],
                ];
                break;

            case 'subscriptions':
                $sheet->setTitle('مصفوفة الاشتراكات السنوية');
                $headers = [
                    'الرقم القومي للعضو (14 رقماً)',
                    'اسم العضو (استرشادي)',
                    'يناير (1)',
                    'فبراير (2)',
                    'مارس (3)',
                    'أبريل (4)',
                    'مايو (5)',
                    'يونيو (6)',
                    'يوليو (7)',
                    'أغسطس (8)',
                    'سبتمبر (9)',
                    'أكتوبر (10)',
                    'نوفمبر (11)',
                    'ديسمبر (12)',
                ];
                $samples = [
                    ['28001011234567', 'أحمد محمود علي إبراهيم', 150.00, 150.00, 150.00, 150.00, 150.00, 150.00, 150.00, 150.00, 150.00, 150.00, 150.00, 150.00],
                    ['28503150101234', 'محمود حسن عبد الله السيد', 175.00, 175.00, 175.00, 175.00, 175.00, 175.00, 175.00, 175.00, 175.00, 175.00, 175.00, 175.00],
                ];
                break;

            case 'loans':
                $sheet->setTitle('القروض والسلف السارية');
                $headers = [
                    'الرقم القومي للعضو (14 رقماً)',
                    'اسم العضو (استرشادي)',
                    'أصل مبلغ القرض المعتمد (جنيه)',
                    'رصيد القرض المتبقي الفعلي (جنيه)',
                    'قيمة القسط الشهري (جنيه)',
                    'عدد الأقساط المتبقية',
                    'تاريخ بداية القرض (اختياري - YYYY-MM-DD)',
                    'رقم الشيك (اختياري)',
                ];
                $samples = [
                    ['28001011234567', 'أحمد محمود علي إبراهيم', 20000.00, 8000.00, 500.00, 16, '2024-01-01', 'CHK-88901'],
                    ['28503150101234', 'محمود حسن عبد الله السيد', 15000.00, 5000.00, 500.00, 10, '2024-06-01', 'CHK-88902'],
                ];
                break;

            default:
                throw new \InvalidArgumentException("نوع الاستيراد '{$type}' غير معتمد.");
        }

        // كتابة الترويسة
        foreach ($headers as $colIdx => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}1", $header);
            $sheet->getColumnDimension($colLetter)->setWidth(max(18, mb_strlen($header) + 4));
        }

        // تنسيق ترويسة الجدول
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // سطور العينات الاسترشادية لتوضيح التنسيق للمستخدم
        $rowNum = 2;
        foreach ($samples as $sampleRow) {
            foreach ($sampleRow as $colIdx => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                if ($colIdx === 0) {
                    // الرقم القومي كنص صريح دائماً لمنع التحول للصيغة العلمية (2.8E+13)
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", (string) $val, DataType::TYPE_STRING);
                } elseif (is_numeric($val) && !is_string($val)) {
                    // أرقام مالية فعلية بصيغة رقمية لمنع ظهور مثلث التحذير الأخضر بالإكسيل
                    $sheet->setCellValue("{$colLetter}{$rowNum}", $val);
                    if (is_int($val)) {
                        $sheet->getStyle("{$colLetter}{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
                    } else {
                        $sheet->getStyle("{$colLetter}{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
                    }
                } else {
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", (string) $val, DataType::TYPE_STRING);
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
     * رفع ملف الاستيراد وإجراء الفحص الاستباقي الشامل وحفظ النتائج في منطقة الانتظار (Staging Area)
     */
    public function parseAndValidate(UploadedFile $file, string $type, array $uiParams, int $userId): DataMigrationBatch
    {
        $batchCode = 'MIG-' . strtoupper(substr($type, 0, 3)) . '-' . date('Ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $originalFilename = $file->getClientOriginalName();

        $batch = DataMigrationBatch::create([
            'batch_code' => $batchCode,
            'migration_type' => $type,
            'original_filename' => $originalFilename,
            'status' => 'validated',
            'parameters' => $uiParams,
            'user_id' => $userId,
        ]);

        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();

        // 1. كشف سطر الترويسة ومطابقة الأعمدة الذكية (Smart Column Mapping)
        $headerInfo = $this->detectHeaderAndMapping($sheet, $type);
        $startRow = $headerInfo['data_start_row'];
        $mapping = $headerInfo['mapping'];

        $validCount = 0;
        $invalidCount = 0;
        $warningCount = 0;

        $seenNidsInFile = [];

        // معالجة كل سطر (بدءاً من أول سطر بيانات حقيقي)
        for ($rowIdx = $startRow; $rowIdx <= $highestRow; $rowIdx++) {
            $rawRow = $this->readSheetRow($sheet, $rowIdx, $type, $mapping);

            // تخطي السطور الفارغة تماماً
            if ($this->isEmptyRow($rawRow)) {
                continue;
            }

            // تخطي سطر العينة الاسترشادي في حال تم رفع القالب دون حذفه
            $testNid = NationalIdService::normalize(trim((string) ($rawRow[0] ?? '')));
            if (in_array($testNid, ['28001011234567', '28503150101234']) && (
                str_contains($rawRow[1] ?? '', 'محمد أحمد') ||
                str_contains($rawRow[1] ?? '', 'محمود حسن') ||
                str_contains($rawRow[1] ?? '', 'عينة') ||
                str_contains($rawRow[1] ?? '', 'مثال')
            )) {
                continue;
            }

            // فحص وتطهير السطر
            $validation = $this->validateRow($type, $rawRow, $rowIdx, $seenNidsInFile, $uiParams);

            $nid = !empty($validation['national_id']) ? mb_substr((string) $validation['national_id'], 0, 100) : null;
            if ($nid) {
                $seenNidsInFile[$nid] = ($seenNidsInFile[$nid] ?? 0) + 1;
            }

            DataMigrationRow::create([
                'batch_id' => $batch->id,
                'row_index' => $rowIdx,
                'national_id' => $nid,
                'raw_data' => $rawRow,
                'parsed_data' => $validation['parsed_data'],
                'validation_status' => $validation['status'],
                'validation_messages' => $validation['messages'],
            ]);

            if ($validation['status'] === 'valid') {
                $validCount++;
            } elseif ($validation['status'] === 'error') {
                $invalidCount++;
            } elseif ($validation['status'] === 'warning') {
                $warningCount++;
            }
        }

        $total = $validCount + $invalidCount + $warningCount;

        $batch->update([
            'total_rows' => $total,
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidCount,
            'warning_rows' => $warningCount,
        ]);

        return $batch;
    }

    /**
     * فحص سطر مفرد وفق قواعد النوع المحدد
     */
    protected function validateRow(string $type, array $row, int $rowIdx, array $seenNids, array $uiParams): array
    {
        $messages = [];
        $status = 'valid';
        $parsed = [];

        $rawNid = trim((string) ($row[0] ?? ''));
        $cleanNid = NationalIdService::normalize($rawNid);

        // 1. الفحص الصارم للرقم القومي (المعيار الأساسي المشترك)
        if (str_contains($cleanNid, '/') || str_contains($cleanNid, ' ') || str_contains($cleanNid, '-') || strlen($cleanNid) > 14) {
            $messages[] = ['type' => 'error', 'text' => "الرقم القومي غير صالح: الخلية تحتوي على أكثر من رقم قومي أو نصوص شاذة [{$rawNid}]. يرجى فصل كل عضو في سطر مستقل."];
            $status = 'error';
        } else {
            $nidCheck = NationalIdService::validate($cleanNid);
            if (!$nidCheck['is_valid']) {
                $messages[] = ['type' => 'error', 'text' => "الرقم القومي غير صالح: {$nidCheck['error']}"];
                $status = 'error';
            } else {
                // كشف التكرار داخل نفس الملف المرفوع
                if (isset($seenNids[$cleanNid])) {
                    $messages[] = ['type' => 'error', 'text' => "الرقم القومي مكرر أكثر من مرة في نفس الملف (تكرار رقم {$seenNids[$cleanNid]})."];
                    $status = 'error';
                }
            }
        }

        // 2. الفحوصات التخصصية لكل نوع
        if ($type === 'members') {
            $name = trim((string) ($row[1] ?? ''));
            $empCode = trim((string) ($row[2] ?? ''));
            $hiringDate = $this->parseDateValue($row[3] ?? null);
            $joinDate = $this->parseDateValue($row[4] ?? null);
            $salary = $this->parseMoneyValue($row[5] ?? 0);

            if (empty($name)) {
                $messages[] = ['type' => 'error', 'text' => 'اسم العضو الرباعي مطلوب ولا يجوز تركه فارغاً.'];
                $status = 'error';
            }

            // استخراج تاريخ الميلاد والنوع والمحافظة وتاريخ التقاعد تلقائياً من الرقم القومي
            $nidInfo = $nidCheck['data'] ?? null;
            $birthDate = $nidInfo['birth_date'] ?? null;
            $gender = $nidInfo['gender'] ?? 'ذكر';
            $retirementDate = $nidInfo['retirement_date'] ?? null;

            // فحص وجود العضو مسبقاً في قاعدة البيانات
            if ($cleanNid && Member::where('national_id', $cleanNid)->exists()) {
                $messages[] = ['type' => 'warning', 'text' => 'العضو مسجل بالفعل في قاعدة البيانات (سيتم تحديث بياناته الأساسية).'];
                if ($status !== 'error') {
                    $status = 'warning';
                }
            }

            if ($joinDate && $hiringDate && $joinDate->lt($hiringDate)) {
                $messages[] = ['type' => 'error', 'text' => 'تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ التعيين بالهيئة.'];
                $status = 'error';
            }

            if ($joinDate && $joinDate->lt(Carbon::parse('1994-06-01'))) {
                $messages[] = ['type' => 'warning', 'text' => 'تاريخ الاشتراك يسبق تاريخ صدور قرار إنشاء الصندوق (1 يونيو 1994).'];
                if ($status !== 'error') {
                    $status = 'warning';
                }
            }

            $birthDateStr = is_string($birthDate) ? $birthDate : ($birthDate instanceof Carbon ? $birthDate->format('Y-m-d') : null);
            $retirementDateStr = is_string($retirementDate) ? $retirementDate : ($retirementDate instanceof Carbon ? $retirementDate->format('Y-m-d') : null);

            $parsed = [
                'national_id' => $cleanNid,
                'name' => $name,
                'employee_id' => $empCode,
                'hiring_date' => $hiringDate?->format('Y-m-d'),
                'join_date' => $joinDate?->format('Y-m-d'),
                'birth_date' => $birthDateStr,
                'retirement_date' => $retirementDateStr,
                'gender' => $gender,
                'basic_salary' => $salary,
                'department_id' => $uiParams['department_id'] ?? null,
            ];
        } elseif ($type === 'salaries') {
            $salary = $this->parseMoneyValue($row[1] ?? 0);
            $providedName = trim((string) ($row[2] ?? ''));

            // التحقق من وجود العضو
            $member = $cleanNid ? Member::where('national_id', $cleanNid)->first() : null;
            if (!$member) {
                $messages[] = ['type' => 'error', 'text' => "العضو صاحب الرقم القومي [{$cleanNid}] غير موجود بقاعدة بيانات الصندوق. يجب استيراد بيانات العضو أولاً."];
                $status = 'error';
            }

            if ($salary <= 0) {
                $messages[] = ['type' => 'error', 'text' => 'مبلغ الأجر الوظيفي الأساسي يجب أن يكون أكبر من الصفر.'];
                $status = 'error';
            }

            $parsed = [
                'national_id' => $cleanNid,
                'name' => $providedName ?: $member?->name,
                'member_id' => $member?->id,
                'basic_salary' => $salary,
                'effective_date' => $uiParams['effective_date'] ?? date('Y-m-01'),
                'notes' => $uiParams['notes'] ?? 'تحديث الأجر الوظيفي التاريخي',
            ];
        } elseif ($type === 'subscriptions') {
            $providedName = trim((string) ($row[13] ?? ''));
            $rowTypeName = trim((string) ($row[14] ?? ''));
            $rowDetailName = trim((string) ($row[15] ?? ''));

            $member = $cleanNid ? Member::where('national_id', $cleanNid)->first() : null;
            if (!$member) {
                $messages[] = ['type' => 'error', 'text' => "العضو صاحب الرقم القومي [{$cleanNid}] غير موجود بقاعدة البيانات."];
                $status = 'error';
            }

            $monthsData = [];
            $year = (int) ($uiParams['year'] ?? date('Y'));
            for ($m = 1; $m <= 12; $m++) {
                $val = $this->parseMoneyValue($row[$m] ?? 0);
                $monthsData[$m] = $val;
            }

            // تحديد نوع وبند الاشتراك: من السطر أو من معلمات الدفعة المرفوعة
            $subTypeId = !empty($uiParams['subscription_type_id']) ? (int) $uiParams['subscription_type_id'] : null;
            $subDetailId = !empty($uiParams['subscription_detail_id']) ? (int) $uiParams['subscription_detail_id'] : null;

            if ($rowTypeName) {
                $matchedType = SubscriptionType::where('name', 'LIKE', "%{$rowTypeName}%")->first();
                if ($matchedType) {
                    $subTypeId = $matchedType->id;
                }
            }
            if ($rowDetailName) {
                $matchedDetail = SubscriptionDetail::where('name', 'LIKE', "%{$rowDetailName}%")->first();
                if ($matchedDetail) {
                    $subDetailId = $matchedDetail->id;
                    if (!$subTypeId && $matchedDetail->subscription_type_id) {
                        $subTypeId = $matchedDetail->subscription_type_id;
                    }
                }
            }

            // في حال عدم التحديد، محاولة التعيين الافتراضي للنوع الثابت والبند الأساسي
            if (!$subTypeId && !$subDetailId) {
                $defaultType = SubscriptionType::where('name', 'LIKE', '%ثابت%')->first() ?? SubscriptionType::first();
                $defaultDetail = SubscriptionDetail::where('name', 'LIKE', '%اساسي%')->orWhere('name', 'LIKE', '%أساسي%')->first()
                    ?? ($defaultType ? SubscriptionDetail::where('subscription_type_id', $defaultType->id)->first() : null);
                $subTypeId = $defaultType?->id;
                $subDetailId = $defaultDetail?->id;
            }

            $typeModel = $subTypeId ? SubscriptionType::find($subTypeId) : null;
            $detailModel = $subDetailId ? SubscriptionDetail::find($subDetailId) : null;

            $parsed = [
                'national_id' => $cleanNid,
                'name' => $providedName ?: $member?->name,
                'member_id' => $member?->id,
                'year' => $year,
                'months' => $monthsData,
                'is_paid' => (bool) ($uiParams['is_paid'] ?? true),
                'subscription_type_id' => $subTypeId,
                'subscription_detail_id' => $subDetailId,
                'type_name' => $typeModel?->name ?? 'الاشتراكات الثابتة',
                'detail_name' => $detailModel?->name ?? 'المرتب الأساسي',
            ];
        } elseif ($type === 'loans') {
            $member = $cleanNid ? Member::where('national_id', $cleanNid)->first() : null;
            if (!$member) {
                $messages[] = ['type' => 'error', 'text' => "العضو صاحب الرقم القومي [{$cleanNid}] غير مسجل في قاعدة البيانات."];
                $status = 'error';
            }

            $principal = $this->parseMoneyValue($row[1] ?? 0);
            $balance = $this->parseMoneyValue($row[2] ?? 0);
            $installment = $this->parseMoneyValue($row[3] ?? 0);
            $remainingCount = (int) ($row[4] ?? 0);
            $checkNumber = trim((string) ($row[5] ?? ''));
            $providedName = trim((string) ($row[6] ?? ''));
            $loanDateVal = $this->parseDateValue($row[7] ?? null);

            if ($principal <= 0 || $balance < 0) {
                $messages[] = ['type' => 'error', 'text' => 'أصل القرض والرصيد المتبقي يجب أن تكون أرقاماً مالية موجبة صحيحة.'];
                $status = 'error';
            }

            if ($remainingCount <= 0 && $balance > 0) {
                $messages[] = ['type' => 'error', 'text' => 'يوجد رصيد متبقي للقرض ولكن عدد الأقساط المتبقية صفر أو غير محدد.'];
                $status = 'error';
            }

            $parsed = [
                'national_id' => $cleanNid,
                'name' => $providedName ?: $member?->name,
                'member_id' => $member?->id,
                'loan_amount' => $principal,
                'remaining_balance' => $balance,
                'monthly_installment' => $installment,
                'remaining_installments' => $remainingCount,
                'loan_date' => $loanDateVal ? $loanDateVal->format('Y-m-d') : null,
                'check_number' => $checkNumber,
                'interest_rate' => (float) ($uiParams['interest_rate'] ?? 0.0),
            ];
        }

        return [
            'national_id' => $cleanNid,
            'status' => $status,
            'messages' => $messages,
            'parsed_data' => $parsed,
        ];
    }

    /**
     * اعتماد وترحيل الصفوف السليمة من منطقة الانتظار إلى قاعدة البيانات الحية ذرياً (Atomic Commit)
     */
    public function commitBatch(int $batchId, bool $skipErrors = true, int $userId = 1): array
    {
        $batch = DataMigrationBatch::with(['rows' => function ($q) use ($skipErrors) {
            if ($skipErrors) {
                $q->whereIn('validation_status', ['valid', 'warning']);
            }
        }])->findOrFail($batchId);

        if (in_array($batch->status, ['committed', 'partially_committed'])) {
            throw new \DomainException('هذه الدفعة تم ترحيلها واعتمادها مسبقاً بالفعل.');
        }

        if ($batch->rows->isEmpty()) {
            throw new \DomainException('لا توجد أي صفوف سليمة قابلة للترحيل في هذه الدفعة.');
        }

        $type = $batch->migration_type;
        $committedCount = 0;

        DB::transaction(function () use ($batch, $type, &$committedCount) {
            foreach ($batch->rows as $row) {
                if ($row->is_committed) {
                    continue;
                }

                $data = $row->parsed_data;

                if ($type === 'members') {
                    $this->commitMemberRow($data);
                } elseif ($type === 'salaries') {
                    $this->commitSalaryRow($data);
                } elseif ($type === 'subscriptions') {
                    $this->commitSubscriptionRow($data);
                } elseif ($type === 'loans') {
                    $this->commitLoanRow($data);
                }

                $row->update([
                    'is_committed' => true,
                    'committed_at' => now(),
                ]);

                $committedCount++;
            }

            $batch->update([
                'status' => ($batch->invalid_rows > 0) ? 'partially_committed' : 'committed',
                'committed_at' => now(),
            ]);

            // توثيق عملية الترحيل الجنائية في سجل التدقيق
            AuditLog::create([
                'user_id' => auth()->id() ?: $batch->user_id,
                'action' => 'data_migration.commit',
                'route_name' => 'migration.commit',
                'method' => 'POST',
                'response_status' => 200,
                'ip_address' => request()?->ip() ?: '127.0.0.1',
                'metadata' => [
                    'batch_code' => $batch->batch_code,
                    'migration_type' => $type,
                    'committed_count' => $committedCount,
                    'skipped_errors' => $batch->invalid_rows,
                ],
            ]);
        });

        if ($type === 'members') {
            // إعادة الفحص التلقائي لأي دفعات قروض أو اشتراكات أو أجور معلقة لمطابقتها مع الأعضاء الجدد فورياً
            $pendingBatches = DataMigrationBatch::whereIn('migration_type', ['loans', 'subscriptions', 'salaries'])
                ->whereIn('status', ['validated', 'partially_committed'])
                ->where('invalid_rows', '>', 0)
                ->get();

            foreach ($pendingBatches as $pb) {
                try {
                    $this->recheckBatch($pb->id);
                } catch (\Throwable) {
                    // تفادي مقاطعة العملية
                }
            }
        }

        return [
            'batch_code' => $batch->batch_code,
            'committed_count' => $committedCount,
            'skipped_count' => $batch->invalid_rows,
        ];
    }

    /**
     * إعادة فحص وتدقيق دفعة معلقة ومطابقة صفوفها المرفوضة مع قاعدة البيانات الحية الحالية
     */
    public function recheckBatch(int $batchId): array
    {
        $batch = DataMigrationBatch::with(['rows' => function ($q) {
            $q->where('is_committed', false);
        }])->findOrFail($batchId);

        if ($batch->status === 'committed') {
            throw new \DomainException('لا يمكن إعادة فحص دفعة تم اعتمادها وترحيلها بالكامل مسبقاً.');
        }

        $type = $batch->migration_type;
        $uiParams = $batch->parameters ?? [];

        $validCount = 0;
        $invalidCount = 0;
        $warningCount = 0;
        $resolvedCount = 0;

        $seenNidsInBatch = [];
        // حصر الأرقام القومية للأسطر المعتمدة مسبقاً في هذه الدفعة إن وُجدت
        $committedRows = DataMigrationRow::where('batch_id', $batch->id)->where('is_committed', true)->get();
        foreach ($committedRows as $cr) {
            if ($cr->national_id) {
                $seenNidsInBatch[$cr->national_id] = ($seenNidsInBatch[$cr->national_id] ?? 0) + 1;
            }
            $validCount++;
        }

        foreach ($batch->rows as $row) {
            $rawRow = $row->raw_data;
            $oldStatus = $row->validation_status;

            // إعادة فحص السطر وفق بيانات الإنتاج الحالية
            $validation = $this->validateRow($type, $rawRow, $row->row_index, $seenNidsInBatch, $uiParams);

            $nid = !empty($validation['national_id']) ? mb_substr((string) $validation['national_id'], 0, 100) : null;
            if ($nid) {
                $seenNidsInBatch[$nid] = ($seenNidsInBatch[$nid] ?? 0) + 1;
            }

            $newStatus = $validation['status'];
            if ($oldStatus === 'error' && in_array($newStatus, ['valid', 'warning'])) {
                $resolvedCount++;
            }

            $row->update([
                'national_id' => $nid,
                'parsed_data' => $validation['parsed_data'],
                'validation_status' => $newStatus,
                'validation_messages' => $validation['messages'],
            ]);

            if ($newStatus === 'valid') {
                $validCount++;
            } elseif ($newStatus === 'error') {
                $invalidCount++;
            } elseif ($newStatus === 'warning') {
                $warningCount++;
            }
        }

        $batch->update([
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidCount,
            'warning_rows' => $warningCount,
            'total_rows' => $validCount + $invalidCount + $warningCount,
        ]);

        AuditLog::create([
            'user_id' => auth()->id() ?: $batch->user_id,
            'action' => 'data_migration.recheck',
            'route_name' => 'migration.recheck',
            'method' => 'POST',
            'response_status' => 200,
            'ip_address' => request()?->ip() ?: '127.0.0.1',
            'metadata' => [
                'batch_code' => $batch->batch_code,
                'migration_type' => $type,
                'resolved_count' => $resolvedCount,
                'valid_rows' => $validCount,
                'invalid_rows' => $invalidCount,
            ],
        ]);

        return [
            'batch' => $batch->fresh(),
            'resolved_count' => $resolvedCount,
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidCount,
            'warning_rows' => $warningCount,
        ];
    }

    protected function commitMemberRow(array $data): void
    {
        $deptName = null;
        if (!empty($data['department_id'])) {
            $deptName = Department::find($data['department_id'])?->name;
        }

        $joinDate = !empty($data['join_date']) ? Carbon::parse($data['join_date']) : null;
        $isFounder = $joinDate && $joinDate->lte(Carbon::parse('1994-07-01'));

        $member = Member::updateOrCreate(
            ['national_id' => $data['national_id']],
            [
                'name' => $data['name'],
                'employee_id' => $data['employee_id'] ?? null,
                'hiring_date' => $data['hiring_date'] ?? null,
                'join_date' => $data['join_date'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'retirement_date' => $data['retirement_date'] ?? null,
                'gender' => $data['gender'] ?? 'male',
                'basic_salary' => $data['basic_salary'] ?? 0.0,
                'department_id' => $data['department_id'] ?? null,
                'department' => $deptName,
                'is_founder' => $isFounder,
            ]
        );

        if (!empty($data['basic_salary']) && $data['basic_salary'] > 0) {
            $effectiveDate = $data['join_date'] ?? date('Y-m-d');
            MemberSalary::firstOrCreate(
                [
                    'member_id' => $member->id,
                    'effective_date' => $effectiveDate,
                ],
                [
                    'effective_from' => $effectiveDate,
                    'basic_salary' => $data['basic_salary'],
                    'notes' => 'أجر الانضمام / الرصيد المنقول',
                ]
            );
            MemberSalary::recalibrateTimelineForMember($member->id);
        }
    }

    protected function commitSalaryRow(array $data): void
    {
        MemberSalary::updateOrCreate(
            [
                'member_id' => $data['member_id'],
                'effective_date' => $data['effective_date'],
            ],
            [
                'effective_from' => $data['effective_date'],
                'basic_salary' => $data['basic_salary'],
                'notes' => $data['notes'] ?? 'تدرج وظيفي',
            ]
        );

        // إعادة ضبط ومعايرة السلسلة الزمنية للأجور وتحديث الأجر الأساسي الحالي للعضو
        MemberSalary::recalibrateTimelineForMember($data['member_id']);
    }

    protected function commitSubscriptionRow(array $data): void
    {
        $memberId = $data['member_id'];
        $year = $data['year'];
        $isPaid = $data['is_paid'];
        $member = Member::find($memberId);
        $basicSalary = (float) ($member?->basic_salary ?: 0.0);
        $deductionPercentage = 7.0; // النسبة اللائحية الرسمية (قرار 548)

        $subscriptionTypeId = $data['subscription_type_id'] ?? null;
        $subscriptionDetailId = $data['subscription_detail_id'] ?? null;
        $detailName = $data['detail_name'] ?? null;

        // إذا لم يتم تحديد النوع والبند، يتم إسناد النوع الثابت والبند الأساسي افتراضياً
        if (!$subscriptionTypeId && !$subscriptionDetailId) {
            $defaultType = SubscriptionType::where('name', 'LIKE', '%ثابت%')->first() ?? SubscriptionType::first();
            $defaultDetail = SubscriptionDetail::where('name', 'LIKE', '%اساسي%')->orWhere('name', 'LIKE', '%أساسي%')->first()
                ?? ($defaultType ? SubscriptionDetail::where('subscription_type_id', $defaultType->id)->first() : null);
            $subscriptionTypeId = $defaultType?->id;
            $subscriptionDetailId = $defaultDetail?->id;
            $detailName = $defaultDetail?->name;
        }

        foreach ($data['months'] as $month => $amount) {
            if ($amount <= 0) {
                continue;
            }

            $match = [
                'member_id' => $memberId,
                'year' => $year,
                'month' => $month,
            ];
            if (!empty($subscriptionDetailId)) {
                $match['subscription_detail_id'] = $subscriptionDetailId;
            }

            MonthlySubscription::updateOrCreate(
                $match,
                [
                    'subscription_type_id' => $subscriptionTypeId,
                    'subscription_detail_id' => $subscriptionDetailId,
                    'deduction_date' => sprintf('%04d-%02d-01', $year, $month),
                    'basic_salary' => $basicSalary,
                    'deduction_percentage' => $deductionPercentage,
                    'subscription_amount' => $amount,
                    'is_paid' => $isPaid,
                    'paid_at' => $isPaid ? sprintf('%04d-%02d-28', $year, $month) : null,
                    'notes' => 'رصيد اشتراك تاريخي منقول' . ($detailName ? " ({$detailName})" : ''),
                ]
            );
        }
    }

    protected function commitLoanRow(array $data): void
    {
        $loanDate = !empty($data['loan_date']) ? Carbon::parse($data['loan_date'])->toDateString() : now()->toDateString();
        $loan = Loan::create([
            'member_id' => $data['member_id'],
            'total_paid_subscriptions' => $data['loan_amount'],
            'requested_loan_amount' => $data['loan_amount'],
            'allowed_loan_amount' => $data['loan_amount'],
            'interest_rate' => (float) ($data['interest_rate'] ?? 0.0),
            'total_amount_with_interest' => $data['loan_amount'],
            'monthly_installment' => $data['monthly_installment'],
            'duration_months' => $data['remaining_installments'],
            'status' => 'active',
            'check_number' => $data['check_number'] ?? null,
            'loan_date' => $loanDate,
        ]);

        // توليد الأقساط المتبقية للقرض
        $currentDate = Carbon::now()->startOfMonth();
        for ($i = 1; $i <= $data['remaining_installments']; $i++) {
            LoanInstallment::create([
                'loan_id' => $loan->id,
                'member_id' => $data['member_id'],
                'installment_number' => $i,
                'due_date' => $currentDate->copy()->addMonths($i - 1)->format('Y-m-25'),
                'principal_amount' => $data['monthly_installment'],
                'interest_amount' => 0.0,
                'delay_penalty' => 0.0,
                'penalty_amount' => 0.0,
                'paid_amount' => 0.0,
                'is_paid' => false,
                'status' => 'pending',
            ]);
        }
    }

    /**
     * استخراج ملف إكسيل يحوي حصراً الصفوف ذات الأخطاء مع توضيح سبب الخطأ لمطابقتها مع الدفاتر الورقية
     */
    public function exportErrorsExcel(int $batchId): Spreadsheet
    {
        $batch = DataMigrationBatch::with(['rows' => function ($q) {
            $q->where('validation_status', 'error');
        }])->findOrFail($batchId);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('تقرير الأخطاء والتناقضات');

        $headers = ['رقم السطر في الملف الأصلي', 'الرقم القومي المدخل', 'بيان وتفاصيل الخطأ وتوجيه التصحيح'];
        foreach ($headers as $idx => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}1", $header);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->getStyle("A1:C1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C00000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rowIdx = 2;
        foreach ($batch->rows as $row) {
            $errorTexts = [];
            foreach ($row->validation_messages ?? [] as $msg) {
                if (($msg['type'] ?? '') === 'error') {
                    $errorTexts[] = $msg['text'];
                }
            }
            $reason = implode(' | ', $errorTexts);

            $sheet->setCellValue("A{$rowIdx}", $row->row_index);
            $sheet->setCellValueExplicit("B{$rowIdx}", $row->national_id ?: 'غير محدد', DataType::TYPE_STRING);
            $sheet->setCellValue("C{$rowIdx}", $reason);

            $rowIdx++;
        }

        return $spreadsheet;
    }

    /**
     * كشف سطر الترويسة وبناء خريطة مطابقة الأعمدة الذكية (Smart Column Mapping)
     */
    protected function detectHeaderAndMapping($sheet, string $type): array
    {
        $highestCol = $sheet->getHighestDataColumn();
        $highestColIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

        $headerRowIdx = null;
        $columnTitles = [];

        // فحص السطور الخمسة الأولى للبحث عن سطر الترويسة الذي يحوي عمود الرقم القومي
        $maxCheckRows = min(5, (int) $sheet->getHighestDataRow());
        for ($r = 1; $r <= $maxCheckRows; $r++) {
            $rowTexts = [];
            for ($c = 1; $c <= $highestColIdx; $c++) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $val = trim((string) $sheet->getCell("{$colLetter}{$r}")->getValue());
                if (!empty($val)) {
                    $rowTexts[$c] = $val;
                }
            }

            // فحص وجود كلمات دلالية للرقم القومي
            foreach ($rowTexts as $c => $txt) {
                $norm = str_replace([' ', '_', '-'], '', mb_strtolower($txt));
                if (str_contains($norm, 'القومي') || str_contains($norm, 'national') || str_contains($norm, 'بطاقة') || str_contains($norm, 'الرقم_القومي')) {
                    $headerRowIdx = $r;
                    $columnTitles = $rowTexts;
                    break 2;
                }
            }
        }

        // إذا لم يتم العثور على ترويسة صريحة، نعتمد السطر 1 كترويسة افتراضية ويبدأ البيان من السطر 2
        if (!$headerRowIdx) {
            return [
                'header_row' => 1,
                'data_start_row' => 2,
                'mapping' => null,
            ];
        }

        // بناء خريطة الأعمدة من عناوين السطر المكتشف
        $mapping = [];
        foreach ($columnTitles as $cIdx => $title) {
            $norm = str_replace([' ', '_', '-'], '', mb_strtolower($title));

            if (!isset($mapping['national_id']) && (str_contains($norm, 'القومي') || str_contains($norm, 'national') || str_contains($norm, 'بطاقة'))) {
                $mapping['national_id'] = $cIdx;
                continue;
            }

            // كشف عمود اسم العضو المشترك لكافة الأنواع (استرشادي لسهولة المراجعة)
            if (!isset($mapping['name']) && (str_contains($norm, 'الاسم') || str_contains($norm, 'اسم') || str_contains($norm, 'name') || str_contains($norm, 'العضو'))) {
                $mapping['name'] = $cIdx;
                continue;
            }

            if ($type === 'members') {
                if (!isset($mapping['employee_id']) && (str_contains($norm, 'كود') || str_contains($norm, 'ملف') || str_contains($norm, 'code'))) {
                    $mapping['employee_id'] = $cIdx;
                } elseif (!isset($mapping['hiring_date']) && (str_contains($norm, 'تعيين') || str_contains($norm, 'hiring') || str_contains($norm, 'hire'))) {
                    $mapping['hiring_date'] = $cIdx;
                } elseif (!isset($mapping['join_date']) && (str_contains($norm, 'اشتراك') || str_contains($norm, 'join') || str_contains($norm, 'subscrip'))) {
                    $mapping['join_date'] = $cIdx;
                } elseif (!isset($mapping['basic_salary']) && (str_contains($norm, 'أجر') || str_contains($norm, 'مرتب') || str_contains($norm, 'أساسي') || str_contains($norm, 'salary'))) {
                    $mapping['basic_salary'] = $cIdx;
                }
            } elseif ($type === 'salaries') {
                if (!isset($mapping['basic_salary']) && (str_contains($norm, 'أجر') || str_contains($norm, 'مرتب') || str_contains($norm, 'أساسي') || str_contains($norm, 'salary') || str_contains($norm, 'جديد'))) {
                    $mapping['basic_salary'] = $cIdx;
                }
            } elseif ($type === 'subscriptions') {
                if (!isset($mapping['subscription_type']) && (str_contains($norm, 'نوع') || str_contains($norm, 'النوع') || str_contains($norm, 'type'))) {
                    $mapping['subscription_type'] = $cIdx;
                }
                if (!isset($mapping['subscription_detail']) && (str_contains($norm, 'بند') || str_contains($norm, 'البند') || str_contains($norm, 'detail') || str_contains($norm, 'item'))) {
                    $mapping['subscription_detail'] = $cIdx;
                }
                $monthKeywordsMap = [
                    1 => ['يناير', 'jan'],
                    2 => ['فبراير', 'feb'],
                    3 => ['مارس', 'mar'],
                    4 => ['أبريل', 'ابريل', 'apr'],
                    5 => ['مايو', 'may'],
                    6 => ['يونيو', 'jun'],
                    7 => ['يوليو', 'jul'],
                    8 => ['أغسطس', 'اغسطس', 'aug'],
                    9 => ['سبتمبر', 'sep'],
                    10 => ['أكتوبر', 'اكتوبر', 'oct'],
                    11 => ['نوفمبر', 'nov'],
                    12 => ['ديسمبر', 'dec'],
                ];
                foreach ($monthKeywordsMap as $mNum => $kws) {
                    if (!isset($mapping["month_{$mNum}"])) {
                        foreach ($kws as $kw) {
                            if (str_contains($norm, $kw) || $norm === (string) $mNum) {
                                $mapping["month_{$mNum}"] = $cIdx;
                                break;
                            }
                        }
                    }
                }
            } elseif ($type === 'loans') {
                if (!isset($mapping['principal']) && (str_contains($norm, 'أصل') || str_contains($norm, 'مبلغ') || str_contains($norm, 'المعتمد') || str_contains($norm, 'principal'))) {
                    $mapping['principal'] = $cIdx;
                } elseif (!isset($mapping['balance']) && (str_contains($norm, 'متبقي') || str_contains($norm, 'الرصيد') || str_contains($norm, 'balance'))) {
                    $mapping['balance'] = $cIdx;
                } elseif (!isset($mapping['installment']) && (str_contains($norm, 'قسط') || str_contains($norm, 'installment'))) {
                    $mapping['installment'] = $cIdx;
                } elseif (!isset($mapping['remaining_installments']) && (str_contains($norm, 'عدد') || str_contains($norm, 'اقساط') || str_contains($norm, 'أقساط') || str_contains($norm, 'count'))) {
                    $mapping['remaining_installments'] = $cIdx;
                } elseif (!isset($mapping['loan_date']) && (str_contains($norm, 'تاريخ') || str_contains($norm, 'بداية') || str_contains($norm, 'منح') || str_contains($norm, 'date'))) {
                    $mapping['loan_date'] = $cIdx;
                } elseif (!isset($mapping['check_number']) && (str_contains($norm, 'شيك') || str_contains($norm, 'check'))) {
                    $mapping['check_number'] = $cIdx;
                }
            }
        }

        return [
            'header_row' => $headerRowIdx,
            'data_start_row' => $headerRowIdx + 1,
            'mapping' => $mapping,
        ];
    }

    /**
     * قراءة سطر من ورقة الإكسيل كمصفوفة نصية مع دعم القوالب المرنة
     */
    protected function readSheetRow($sheet, int $rowIdx, string $type, ?array $mapping = null): array
    {
        if ($mapping) {
            return $this->readMappedSheetRow($sheet, $rowIdx, $type, $mapping);
        }

        $colCount = match ($type) {
            'members' => 6,
            'salaries' => 3,
            'subscriptions' => 14,
            'loans' => 8,
            default => 6,
        };

        $row = [];
        for ($col = 1; $col <= $colCount; $col++) {
            $row[] = $this->getCellValue($sheet, $col, $rowIdx);
        }

        if ($type === 'salaries') {
            // التوافق العكسي: إذا كان العمود 2 رقمياً بحتاً ولا يوجد عمود 3
            if (is_numeric(str_replace(',', '', (string) ($row[1] ?? ''))) && empty($row[2])) {
                return [$row[0], $row[1], null];
            }
            return [$row[0], $row[2] ?? $row[1], $row[1]];
        }

        if ($type === 'subscriptions') {
            // التوافق العكسي: إذا كان العمود 2 رقمياً (يناير)
            if (is_numeric(str_replace(',', '', (string) ($row[1] ?? ''))) && !empty($row[12])) {
                return array_slice($row, 0, 13);
            }
            $nid = $row[0] ?? null;
            $name = $row[1] ?? null;
            $months = array_slice($row, 2, 12);
            return array_merge([$nid], $months, [$name, null, null]);
        }

        if ($type === 'loans') {
            // التوافق العكسي: إذا كان العمود 2 رقمياً (أصل القرض)
            if (is_numeric(str_replace(',', '', (string) ($row[1] ?? ''))) && !empty($row[4])) {
                return [
                    $row[0] ?? null,
                    $row[1] ?? null,
                    $row[2] ?? null,
                    $row[3] ?? null,
                    $row[4] ?? null,
                    $row[5] ?? null,
                    null,
                    null,
                ];
            }
            return [
                $row[0] ?? null,
                $row[2] ?? null,
                $row[3] ?? null,
                $row[4] ?? null,
                $row[5] ?? null,
                $row[7] ?? $row[6] ?? null,
                $row[1] ?? null,
                $row[6] ?? null,
            ];
        }

        return $row;
    }

    /**
     * قراءة السطر استناداً إلى خريطة الأعمدة المكتشفة ذكياً
     */
    protected function readMappedSheetRow($sheet, int $rowIdx, string $type, array $mapping): array
    {
        if ($type === 'members') {
            return [
                isset($mapping['national_id']) ? $this->getCellValue($sheet, $mapping['national_id'], $rowIdx) : $this->getCellValue($sheet, 1, $rowIdx),
                isset($mapping['name']) ? $this->getCellValue($sheet, $mapping['name'], $rowIdx) : $this->getCellValue($sheet, 2, $rowIdx),
                isset($mapping['employee_id']) ? $this->getCellValue($sheet, $mapping['employee_id'], $rowIdx) : $this->getCellValue($sheet, 3, $rowIdx),
                isset($mapping['hiring_date']) ? $this->getCellValue($sheet, $mapping['hiring_date'], $rowIdx) : $this->getCellValue($sheet, 4, $rowIdx),
                isset($mapping['join_date']) ? $this->getCellValue($sheet, $mapping['join_date'], $rowIdx) : $this->getCellValue($sheet, 5, $rowIdx),
                isset($mapping['basic_salary']) ? $this->getCellValue($sheet, $mapping['basic_salary'], $rowIdx) : $this->getCellValue($sheet, 6, $rowIdx),
            ];
        }

        if ($type === 'salaries') {
            $nid = isset($mapping['national_id']) ? $this->getCellValue($sheet, $mapping['national_id'], $rowIdx) : $this->getCellValue($sheet, 1, $rowIdx);
            $hasName = isset($mapping['name']) && $mapping['name'] == 2;
            $salCol = $mapping['basic_salary'] ?? ($hasName ? 3 : 2);
            $sal = $this->getCellValue($sheet, $salCol, $rowIdx);
            $name = isset($mapping['name']) ? $this->getCellValue($sheet, $mapping['name'], $rowIdx) : null;
            return [$nid, $sal, $name];
        }

        if ($type === 'subscriptions') {
            $nid = isset($mapping['national_id']) ? $this->getCellValue($sheet, $mapping['national_id'], $rowIdx) : $this->getCellValue($sheet, 1, $rowIdx);
            $hasName = isset($mapping['name']);
            $monthOffset = $hasName ? 2 : 1;
            if (isset($mapping['subscription_type'])) {
                $monthOffset++;
            }
            if (isset($mapping['subscription_detail'])) {
                $monthOffset++;
            }

            $months = [];
            for ($m = 1; $m <= 12; $m++) {
                $col = $mapping["month_{$m}"] ?? ($m + $monthOffset);
                $months[] = $this->getCellValue($sheet, $col, $rowIdx);
            }
            $name = $hasName ? $this->getCellValue($sheet, $mapping['name'], $rowIdx) : null;
            $typeName = isset($mapping['subscription_type']) ? $this->getCellValue($sheet, $mapping['subscription_type'], $rowIdx) : null;
            $detailName = isset($mapping['subscription_detail']) ? $this->getCellValue($sheet, $mapping['subscription_detail'], $rowIdx) : null;

            return array_merge([$nid], $months, [$name, $typeName, $detailName]);
        }

        if ($type === 'loans') {
            $nid = isset($mapping['national_id']) ? $this->getCellValue($sheet, $mapping['national_id'], $rowIdx) : $this->getCellValue($sheet, 1, $rowIdx);
            $hasName = isset($mapping['name']);
            $offset = $hasName ? 1 : 0;

            $principal = isset($mapping['principal']) ? $this->getCellValue($sheet, $mapping['principal'], $rowIdx) : $this->getCellValue($sheet, 2 + $offset, $rowIdx);
            $balance = isset($mapping['balance']) ? $this->getCellValue($sheet, $mapping['balance'], $rowIdx) : $this->getCellValue($sheet, 3 + $offset, $rowIdx);
            $installment = isset($mapping['installment']) ? $this->getCellValue($sheet, $mapping['installment'], $rowIdx) : $this->getCellValue($sheet, 4 + $offset, $rowIdx);
            $remaining = isset($mapping['remaining_installments']) ? $this->getCellValue($sheet, $mapping['remaining_installments'], $rowIdx) : $this->getCellValue($sheet, 5 + $offset, $rowIdx);
            $loanDate = isset($mapping['loan_date']) ? $this->getCellValue($sheet, $mapping['loan_date'], $rowIdx) : ($hasName ? $this->getCellValue($sheet, 6 + $offset, $rowIdx) : null);
            $checkNum = isset($mapping['check_number']) ? $this->getCellValue($sheet, $mapping['check_number'], $rowIdx) : ($hasName ? $this->getCellValue($sheet, 7 + $offset, $rowIdx) : $this->getCellValue($sheet, 6, $rowIdx));
            $name = $hasName ? $this->getCellValue($sheet, $mapping['name'], $rowIdx) : null;

            return [
                $nid,
                $principal,
                $balance,
                $installment,
                $remaining,
                $checkNum,
                $name,
                $loanDate,
            ];
        }

        return $this->readSheetRow($sheet, $rowIdx, $type, null);
    }

    /**
     * استخراج وتطهير قيمة الخلية ومعالجة التواريخ التسلسلية لإكسيل
     */
    protected function getCellValue($sheet, int $colIdx, int $rowIdx): mixed
    {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
        $cell = $sheet->getCell("{$colLetter}{$rowIdx}");
        $val = $cell->getValue();

        if (ExcelDate::isDateTime($cell)) {
            try {
                return ExcelDate::excelToDateTimeObject($val)->format('Y-m-d');
            } catch (\Throwable) {
                return $val;
            }
        }

        return $val;
    }

    protected function isEmptyRow(array $row): bool
    {
        foreach ($row as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return false;
            }
        }
        return true;
    }

    protected function parseDateValue(mixed $val): ?Carbon
    {
        if (empty($val)) {
            return null;
        }

        if ($val instanceof \DateTimeInterface) {
            return Carbon::instance($val);
        }

        $val = trim((string) $val);

        // إذا كان التاريخ بصيغة d/m/Y أو d-m-Y أو d.m.Y (الأسلوب المصري المعتاد)
        if (preg_match('/^(\d{1,2})[\/\.-](\d{1,2})[\/\.-](\d{4})$/', $val, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return Carbon::create($year, $month, $day);
            }
        }

        // إذا كان التاريخ بصيغة Y/m/d أو Y-m-d أو Y.m.d
        if (preg_match('/^(\d{4})[\/\.-](\d{1,2})[\/\.-](\d{1,2})$/', $val, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return Carbon::create($year, $month, $day);
            }
        }

        try {
            return Carbon::parse($val);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function parseMoneyValue(mixed $val): float
    {
        if (empty($val)) {
            return 0.0;
        }

        $cleaned = str_replace([',', ' ', 'ج.م', 'EGP'], '', (string) $val);
        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\MemberSalary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SalaryUpdateController extends Controller
{
    // عرض صفحة إدارة وتحديث الأجور مع معالجة آمنة لفراغ البيانات
    public function index()
    {
        $today = date('Y-m-d');

        // جلب الأجر المعتمد الساري حالياً في النظام (الذي يسبق أو يوافق تاريخ سريانه تاريخ اليوم)
        $activeBatch = DB::table('salary_updates')
            ->where('effective_date', '<=', $today)
            ->orderBy('effective_date', 'desc')
            ->first();

        // في حال عدم وجود أي دفعة تسبق أو توافق تاريخ اليوم، نأخذ أول دفعة مسجلة كاحتياطي
        if (! $activeBatch) {
            $activeBatch = DB::table('salary_updates')->orderBy('effective_date', 'asc')->first();
        }

        $activeSalaryTitle = $activeBatch->title ?? '';
        $activeSalaryDate = $activeBatch->salary_date ?? '';
        $salaryEffectiveDate = $activeBatch->effective_date ?? '';
        $activeSalaryDecision = $activeBatch->decision_number ?? '';
        $activeSalaryApprovalDate = $activeBatch->approval_date ?? '';

        // جلب أول دفعة مستقبلية مجدولة إن وجدت للتنبيه والعرض الواضح
        $futureBatch = DB::table('salary_updates')
            ->where('effective_date', '>', $today)
            ->orderBy('effective_date', 'asc')
            ->first();

        // ترتيب جدول الأرشيف ترتيباً زمنياً تنازلياً مع جلب بيانات الدفعة الأصلية المشتق منها
        $salaryBatches = DB::table('salary_updates as s')
            ->leftJoin('salary_updates as b', 's.base_salary_update_id', '=', 'b.id')
            ->select('s.*', 'b.title as base_title', 'b.salary_date as base_salary_date')
            ->orderBy('s.effective_date', 'desc')
            ->get();

        // القائمة المنسدلة للأجر المرجعي للزيادات المئوية: مرتبة زمنياً وفق تاريخ السريان والنفاذ الفعلي (الأحدث أولاً)
        $existingSalaries = DB::table('salary_updates')
            ->select('id', 'title', 'salary_date', 'effective_date')
            ->orderBy('effective_date', 'desc')
            ->get();

        // كشف الأجور الوظيفية المسجلة للأعضاء وغير المدرجة في جدول دفعات الأرشيف (للتعافي التلقائي وإعادة الربط)
        $unlinkedSalaries = DB::table('member_salaries')
            ->select(
                'salary_date',
                DB::raw('count(*) as total_members'),
                DB::raw('round(avg(basic_salary), 2) as avg_salary'),
                DB::raw('min(notes) as suggested_title')
            )
            ->whereNotNull('salary_date')
            ->where('basic_salary', '>', 0)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('salary_updates')
                    ->whereColumn('salary_updates.salary_date', 'member_salaries.salary_date');
            })
            ->groupBy('salary_date')
            ->orderBy('salary_date', 'desc')
            ->get();

        return view('salaries.batch', compact(
            'activeSalaryTitle',
            'activeSalaryDate',
            'salaryEffectiveDate',
            'activeSalaryDecision',
            'activeSalaryApprovalDate',
            'futureBatch',
            'salaryBatches',
            'existingSalaries',
            'unlinkedSalaries'
        ));
    }

    // تنزيل نموذج الإكسيل بالأعمدة الأربعة المحددة
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        $headers = [
            'الرقم القومي (١٤ رقم)',
            'اسم العضو',
            'رقم العضو',
            'الأجر الوظيفي',
        ];

        foreach ($headers as $index => $header) {
            $col = chr(65 + $index);
            $sheet->setCellValue($col.'1', $header);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // تنسيق الرأس
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="salary_import_template.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    // استيراد الأجر الوظيفي وربطه ببيانات النموذج مع تقرير الأخطاء
    public function importExcel(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:150',
            'salary_date' => 'required|date',
            'effective_date' => 'required|date',
            'approval_date' => 'nullable|date',
            'decision_number' => 'nullable|string|max:150',
            'legal_reference' => 'nullable|string|max:255',
            'file' => 'required|mimes:xlsx,xls|max:10240',
        ], [
            'title.required' => 'يرجى إدخال مسمى الأجر الوظيفي.',
            'salary_date.required' => 'يرجى تحديد تاريخ الأجر.',
            'effective_date.required' => 'يرجى تحديد تاريخ سريان الأجر في النظام.',
            'file.required' => 'يرجى اختيار ملف الإكسيل.',
            'file.mimes' => 'صيغة الملف يجب أن تكون xlsx أو xls.',
            'file.max' => 'حجم ملف الإكسيل لا يمكن أن يتجاوز 10 ميجابايت.',
        ]);

        $title = trim($request->title);
        $salaryDate = $request->salary_date;
        $effectiveDate = $request->effective_date;
        $approvalDate = $request->input('approval_date');
        $decisionNumber = $request->input('decision_number');
        $legalReference = $request->input('legal_reference');
        $file = $request->file('file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            if (empty($rows) || count($rows) < 2) {
                return back()->withErrors(['error' => 'الملف المرفوع فارغ أو لا يحتوي على صفوف بيانات.']);
            }

            // فحص خريطة الأعمدة من الصف الأول
            $headerMap = [];
            foreach ($rows[0] as $colIndex => $colName) {
                if ($colName !== null) {
                    $cleaned = trim(preg_replace('/\s+/', ' ', (string) $colName));
                    $headerMap[$cleaned] = $colIndex;
                }
            }

            $getValue = function ($row, $candidates, $defaultIndex) use ($headerMap) {
                foreach ($candidates as $candidate) {
                    if (isset($headerMap[$candidate]) && isset($row[$headerMap[$candidate]])) {
                        $val = trim((string) $row[$headerMap[$candidate]]);
                        if ($val !== '') {
                            return $val;
                        }
                    }
                }

                return isset($row[$defaultIndex]) ? trim((string) $row[$defaultIndex]) : null;
            };

            unset($rows[0]); // تجاوز سطر العناوين

            DB::beginTransaction();

            // تسجيل الدفعة في جدول أرشيف فترات الأجور أولاً للحصول على معرف الدفعة
            DB::table('salary_updates')->updateOrInsert(
                [
                    'salary_date' => $salaryDate,
                    'effective_date' => $effectiveDate,
                ],
                [
                    'title' => $title,
                    'derivation_type' => 'absolute',
                    'status' => 'active',
                    'approval_date' => $approvalDate,
                    'decision_number' => $decisionNumber,
                    'legal_reference' => $legalReference,
                    'updated_at' => now(),
                ]
            );

            $batchRecord = DB::table('salary_updates')
                ->where('salary_date', $salaryDate)
                ->where('effective_date', $effectiveDate)
                ->first();
            $batchId = $batchRecord?->id;

            $totalUpdated = 0;
            $sumSalaries = 0;
            $skipped = 0;
            $errorLog = []; // مصفوفة لتسجيل تقرير الأخطاء
            $excelRowNumber = 1; // رقم الصف في الإكسيل

            foreach ($rows as $row) {
                $excelRowNumber++;

                $nationalId = $getValue($row, ['الرقم القومي (١٤ رقم)', 'الرقم القومي', 'القومي'], 0);
                $employeeId = $getValue($row, ['رقم العضو', 'كود الموظف', 'رقم الموظف'], 2);
                $salaryVal = $getValue($row, ['الأجر الوظيفي', 'الاجر الوظيفي', 'الأجر', 'الراتب'], 3);
                $memberName = $getValue($row, ['اسم العضو', 'الاسم'], 1) ?? 'غير مدرج بالملف';

                if (empty($salaryVal) || ! is_numeric($salaryVal)) {
                    $errorLog[] = [
                        'row' => $excelRowNumber,
                        'name' => $memberName,
                        'national_id' => $nationalId ?? $employeeId ?? 'فارغ',
                        'reason' => 'قيمة الأجر فارغة أو تحتوي على نصوص بدلاً من الأرقام.',
                    ];
                    $skipped++;

                    continue;
                }

                $cleanSalary = (float) $salaryVal;
                $nationalIdClean = ! empty($nationalId) ? preg_replace('/[^0-9]/', '', (string) $nationalId) : null;

                // مطابقة العضو أولاً بالرقم القومي ثم برقم الموظف
                $member = null;
                if (! empty($nationalIdClean) && strlen($nationalIdClean) === 14) {
                    $member = Member::where('national_id', $nationalIdClean)->first();
                }

                if (! $member && ! empty($employeeId)) {
                    $member = Member::where('employee_id', trim($employeeId))->first();
                }

                if (! $member) {
                    $errorLog[] = [
                        'row' => $excelRowNumber,
                        'name' => $memberName,
                        'national_id' => $nationalIdClean ?? $employeeId ?? 'فارغ',
                        'reason' => 'لم يتم العثور على الموظف في قاعدة البيانات بهذا الرقم.',
                    ];
                    $skipped++;

                    continue;
                }

                // تسجيل الأجر الوظيفي وتمرير الحقول مع effective_from و effective_date وربطه بالدفعة كأجر أصيل
                MemberSalary::updateOrCreate(
                    [
                        'member_id' => $member->id,
                        'salary_date' => $salaryDate,
                    ],
                    [
                        'salary_update_id' => $batchId,
                        'derivation_type' => 'absolute',
                        'basic_salary' => $cleanSalary,
                        'effective_date' => $effectiveDate,
                        'effective_from' => $effectiveDate,
                        'title' => $title,
                        'notes' => $title,
                    ]
                );

                $totalUpdated++;
                $sumSalaries += $cleanSalary;
            }

            if ($totalUpdated === 0) {
                DB::rollBack();

                return back()->withErrors(['error' => 'لم يتم تحديث أي موظف. راجع تقرير الأخطاء وتأكد من مطابقة الأرقام القومية.']);
            }

            $avgSalary = round($sumSalaries / $totalUpdated, 2);

            // تحديث إحصائيات الدفعة في جدول أرشيف فترات الأجور
            if ($batchId) {
                DB::table('salary_updates')->where('id', $batchId)->update([
                    'total_members' => $totalUpdated,
                    'avg_salary' => $avgSalary,
                ]);

                // تسلسل التحديث وإعادة احتساب أي دفعات أجور مشتقة من هذه الدفعة تلقائياً
                self::cascadeDownstreamBatches($batchId);
            }

            DB::commit();

            // إعادة ضبط ومعايرة فترات سريان وانتهاء الأجور وتحديث إعدادات الأجر الساري حالياً تلقائياً
            self::recalibrateBatchTimelines();

            $isFutureBatch = ($effectiveDate > date('Y-m-d'));
            if ($isFutureBatch) {
                $msg = "تم بنجاح تسجيل الأجر المستقبلي المجدول ($title) لعدد ($totalUpdated) عضو اعتباراً من ($effectiveDate) لحسابات الفترات والإجازات دون المساس بالأجر الساري حالياً.";
            } else {
                $msg = "تم بنجاح تحديث وتسجيل الأجر ($title) لعدد ($totalUpdated) عضو بمتوسط أجر ($avgSalary ج.م).";
            }

            if ($skipped > 0) {
                return back()->with('success', $msg)->with('import_errors', $errorLog)->with('skipped_count', $skipped);
            }

            return back()->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء معالجة ملف الأجور: '.$e->getMessage()]);
        }
    }

    // التعديل: تطبيق زيادة مئوية بناءً على أجر مرجعي محدد
    public function applyGlobalIncrease(Request $request)
    {
        $request->validate([
            'base_salary_date' => 'required|date', // جلب الأجر بناءً على تاريخه كمرجع
            'title' => 'required|string|max:150',
            'percentage' => 'required|numeric|min:0.1',
            'salary_date' => 'required|date',
            'effective_date' => 'required|date',
            'approval_date' => 'nullable|date',
            'decision_number' => 'nullable|string|max:150',
            'legal_reference' => 'nullable|string|max:255',
        ]);

        @set_time_limit(300);

        // جلب الأعمدة الخاصة بالأجر المرجعي المختار فقط
        $referenceSalaries = MemberSalary::whereDate('salary_date', $request->base_salary_date)->get();

        if ($referenceSalaries->isEmpty()) {
            return back()->withErrors(['error' => 'لم يتم العثور على أجور مسجلة في التاريخ المرجعي المحدد.']);
        }

        DB::beginTransaction();

        try {
            // جلب الدفعة المرجعية لربط شجرة النسب والتبعية
            $baseBatch = DB::table('salary_updates')->whereDate('salary_date', $request->base_salary_date)->first();

            DB::table('salary_updates')->updateOrInsert(
                [
                    'salary_date' => $request->salary_date,
                    'effective_date' => $request->effective_date,
                ],
                [
                    'base_salary_update_id' => $baseBatch?->id,
                    'title' => $request->title,
                    'percentage' => $request->percentage,
                    'derivation_rate' => $request->percentage,
                    'derivation_type' => 'percentage',
                    'status' => 'active',
                    'approval_date' => $request->input('approval_date'),
                    'decision_number' => $request->input('decision_number'),
                    'legal_reference' => $request->input('legal_reference'),
                    'updated_at' => now(),
                ]
            );

            $batchRecord = DB::table('salary_updates')
                ->where('salary_date', $request->salary_date)
                ->where('effective_date', $request->effective_date)
                ->first();
            $batchId = $batchRecord?->id;

            $count = 0;
            $sum = 0;
            $factor = 1 + ($request->percentage / 100);

            foreach ($referenceSalaries as $refSalary) {
                $currentSalary = $refSalary->basic_salary;
                if ($currentSalary <= 0) {
                    continue;
                }

                $newSalary = round($currentSalary * $factor, 2);

                MemberSalary::updateOrCreate(
                    [
                        'member_id' => $refSalary->member_id,
                        'salary_date' => $request->salary_date,
                    ],
                    [
                        'salary_update_id' => $batchId,
                        'parent_salary_id' => $refSalary->id,
                        'derivation_type' => 'percentage',
                        'derivation_rate' => $request->percentage,
                        'title' => $request->title,
                        'basic_salary' => $newSalary,
                        'effective_date' => $request->effective_date,
                        'effective_from' => $request->effective_date,
                        'notes' => $request->title,
                    ]
                );

                $count++;
                $sum += $newSalary;
            }

            $avg = $count > 0 ? round($sum / $count, 2) : 0;

            if ($batchId) {
                DB::table('salary_updates')->where('id', $batchId)->update([
                    'total_members' => $count,
                    'avg_salary' => $avg,
                ]);
            }

            DB::commit();

            // إعادة معايرة وضبط تواريخ انتهاء السريان لجميع الدفعات المسجلة
            self::recalibrateBatchTimelines();

            $isFutureBatch = ($request->effective_date > date('Y-m-d'));
            if ($isFutureBatch) {
                $msg = "تم تطبيق الزيادة ($request->percentage%) وجدولتها كأجر مستقبلي يبدأ في ($request->effective_date) لعدد ($count) عضو بنجاح لحسابات الإجازات والفترات الممتدة دون المساس بالأجر الساري حالياً.";
            } else {
                $msg = "تم تطبيق الزيادة ($request->percentage%) بنجاح لعدد ($count) عضو بالاعتماد على الأجر المرجعي المحدد.";
            }

            return back()->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء تطبيق الزيادة: '.$e->getMessage()]);
        }
    }

    /**
     * تعديل بيانات دفعة الأجور الوظيفية (المسمى، تاريخ الاعتماد، وتاريخ السريان)
     * وإعادة احتساب وتصحيح تاريخ انتهاء السريان تلقائياً لجميع الدفعات والأعضاء
     */
    public function updateBatch(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'salary_date' => 'required|date',
            'effective_date' => 'required|date',
            'approval_date' => 'nullable|date',
            'decision_number' => 'nullable|string|max:150',
            'legal_reference' => 'nullable|string|max:255',
            'derivation_type' => 'nullable|string|in:absolute,percentage',
            'base_salary_update_id' => 'nullable|integer',
            'percentage' => 'nullable|numeric|min:0',
        ], [
            'title.required' => 'يرجى إدخال مسمى الأجر الوظيفي.',
            'salary_date.required' => 'يرجى تحديد تاريخ اعتماد الأجر.',
            'effective_date.required' => 'يرجى تحديد تاريخ سريان الأجر في النظام.',
        ]);

        $batch = DB::table('salary_updates')->where('id', $id)->first();
        if (! $batch) {
            return back()->withErrors(['error' => 'لم يتم العثور على سجل دفعة الأجور المحددة.']);
        }

        $oldSalaryDate = $batch->salary_date;
        $oldEffectiveDate = $batch->effective_date;

        if (empty($oldSalaryDate) && empty($oldEffectiveDate)) {
            return back()->withErrors(['error' => 'سجل دفعة الأجور غير صالح لعدم احتوائه على تواريخ مرجعية.']);
        }

        $derivationType = $request->input('derivation_type', $batch->derivation_type ?? 'absolute');
        $baseUpdateId = $request->input('base_salary_update_id');
        $percentage = $request->input('percentage');

        if ($derivationType === 'percentage') {
            if (empty($baseUpdateId) || (int) $baseUpdateId === (int) $id) {
                return back()->withErrors(['error' => 'يرجى تحديد دفعة أصلية مرجعية صالحة ومختلفة للاشتقاق منها.']);
            }
            if ($percentage === null || $percentage === '') {
                return back()->withErrors(['error' => 'يرجى إدخال نسبة الزيادة المئوية.']);
            }
        }

        DB::beginTransaction();
        try {
            // تحديث السجل في جدول دفعات الأجور
            DB::table('salary_updates')->where('id', $id)->update([
                'title' => trim($validated['title']),
                'salary_date' => $validated['salary_date'],
                'effective_date' => $validated['effective_date'],
                'approval_date' => $request->input('approval_date'),
                'decision_number' => $request->input('decision_number'),
                'legal_reference' => $request->input('legal_reference'),
                'derivation_type' => $derivationType,
                'base_salary_update_id' => $derivationType === 'percentage' ? (int) $baseUpdateId : null,
                'percentage' => $derivationType === 'percentage' ? (float) $percentage : null,
                'derivation_rate' => $derivationType === 'percentage' ? (float) $percentage : null,
                'updated_at' => now(),
            ]);

            // تحديث سجلات أجور الأعضاء المرتبطة حصراً بهذه الدفعة دون تداخل أو تحديث غير مقيد (HRM-10)
            $salariesQuery = DB::table('member_salaries');
            if (! empty($oldSalaryDate)) {
                $salariesQuery->whereDate('salary_date', $oldSalaryDate);
            } else {
                $salariesQuery->whereDate('effective_date', $oldEffectiveDate);
            }

            $salariesQuery->update([
                'salary_date' => $validated['salary_date'],
                'effective_date' => $validated['effective_date'],
                'effective_from' => $validated['effective_date'],
                'notes' => trim($validated['title']),
                'title' => trim($validated['title']),
                'updated_at' => now(),
            ]);

            // ربط أو فك ارتباط سجلات أجور الأعضاء وفق نوع الاشتقاق
            if ($derivationType === 'percentage' && ! empty($baseUpdateId)) {
                $rate = (float) $percentage;
                self::linkAndRecalculateBatch((int) $baseUpdateId, (int) $id, $rate);
            } else {
                DB::table('member_salaries')
                    ->where('salary_update_id', $id)
                    ->update([
                        'parent_salary_id' => null,
                        'derivation_type' => 'absolute',
                        'derivation_rate' => null,
                        'updated_at' => now(),
                    ]);
            }

            // تسلسل المعايرة لجميع الدفعات المشتقة التابعة
            self::cascadeDownstreamBatches((int) $id);

            // تحديث إحصاءات الدفعة
            $count = DB::table('member_salaries')->where('salary_update_id', $id)->count();
            $avg = DB::table('member_salaries')->where('salary_update_id', $id)->avg('basic_salary') ?? 0;
            DB::table('salary_updates')->where('id', $id)->update([
                'total_members' => $count,
                'avg_salary' => round($avg, 2),
            ]);

            DB::commit();

            // إعادة ضبط ومعايرة تواريخ انتهاء السريان تسلسلياً لجميع الدفعات وسجلات الأعضاء
            self::recalibrateBatchTimelines();

            // توثيق العملية في سجل التدقيق
            if (class_exists(AuditLog::class) && auth()->check()) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'تعديل تاريخ سريان دفعة أجور وتصحيح الفترات: '.$validated['title'],
                    'route_name' => 'salaries.batch.update',
                    'method' => 'PUT',
                    'response_status' => 200,
                    'ip_address' => $request->ip(),
                    'input' => $validated,
                    'metadata' => [
                        'batch_id' => $id,
                        'old_salary_date' => $oldSalaryDate,
                        'old_effective_date' => $oldEffectiveDate,
                        'new_effective_date' => $validated['effective_date'],
                        'derivation_type' => $derivationType,
                        'base_salary_update_id' => $baseUpdateId,
                        'percentage' => $percentage,
                    ],
                ]);
            }

            return back()->with('success', "تم بنجاح تعديل بيانات وتاريخ سريان الأجر ({$validated['title']}) ومزامنة شجرة الارتباط وإعادة احتساب الأجور تسلسلياً.");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء تعديل تاريخ سريان الأجر: '.$e->getMessage()]);
        }
    }

    /**
     * حذف دفعة أجور وظيفية من الأرشيف وإعادة معايرة الفترات
     */
    public function destroyBatch(Request $request, $id)
    {
        $batch = DB::table('salary_updates')->where('id', $id)->first();
        if (! $batch) {
            return back()->withErrors(['error' => 'دفعة الأجور غير موجودة.']);
        }

        DB::beginTransaction();
        try {
            // تحصين تاريخ أجور الأعضاء: يُمنع منعاً باتاً الحذف المادي لسجلات أجور الأعضاء
            // يتم فك الارتباط فقط وتحويلها لأجور محفوظة ومستقلة دون المساس بقيمها التاريخية
            DB::table('member_salaries')
                ->where('salary_update_id', $id)
                ->orWhere('salary_date', $batch->salary_date)
                ->update([
                    'salary_update_id' => null,
                ]);

            // فك ارتباط أي دفعات أخرى كانت منسبة من هذه الدفعة
            DB::table('salary_updates')
                ->where('base_salary_update_id', $id)
                ->update(['base_salary_update_id' => null]);

            // حذف سجل الدفعة الإدارية من الأرشيف
            DB::table('salary_updates')->where('id', $id)->delete();

            DB::commit();

            // إعادة معايرة التتابع الزمني للدفعات المتبقية
            self::recalibrateBatchTimelines();

            return back()->with('success', "تم حذف دفعة الأجر الإدارية ({$batch->title}) بنجاح مع التحصين الكامل لسجلات وتاريخ أجور الأعضاء في قاعدة البيانات.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء حذف الدفعة: '.$e->getMessage()]);
        }
    }

    /**
     * إعادة اعتماد وربط أجور وظيفية محفوظة للأعضاء غير مدرجة بالأرشيف
     */
    public function relinkBatch(Request $request)
    {
        $validated = $request->validate([
            'salary_date' => 'required|date',
            'title' => 'required|string|max:150',
            'effective_date' => 'required|date',
            'approval_date' => 'nullable|date',
            'decision_number' => 'nullable|string|max:150',
            'legal_reference' => 'nullable|string|max:255',
        ], [
            'salary_date.required' => 'يرجى تحديد تاريخ الأجر المالي.',
            'title.required' => 'يرجى إدخال مسمى الأجر الوظيفي.',
            'effective_date.required' => 'يرجى تحديد تاريخ بداية سريان الأجر.',
        ]);

        $salaryDate = $validated['salary_date'];
        $title = trim($validated['title']);
        $effectiveDate = $validated['effective_date'];

        $count = DB::table('member_salaries')->whereDate('salary_date', $salaryDate)->count();
        if ($count === 0) {
            return back()->withErrors(['error' => 'لم يتم العثور على أجور مسجلة للأعضاء في التاريخ المحدد.']);
        }

        $avg = DB::table('member_salaries')->whereDate('salary_date', $salaryDate)->avg('basic_salary') ?? 0;

        DB::beginTransaction();
        try {
            $batchId = DB::table('salary_updates')->insertGetId([
                'title' => $title,
                'salary_date' => $salaryDate,
                'effective_date' => $effectiveDate,
                'approval_date' => $request->input('approval_date'),
                'decision_number' => $request->input('decision_number'),
                'legal_reference' => $request->input('legal_reference'),
                'total_members' => $count,
                'avg_salary' => round($avg, 2),
                'status' => 'active',
                'derivation_type' => 'absolute',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('member_salaries')
                ->whereDate('salary_date', $salaryDate)
                ->update([
                    'salary_update_id' => $batchId,
                    'notes' => $title,
                    'effective_date' => $effectiveDate,
                    'effective_from' => $effectiveDate,
                    'updated_at' => now(),
                ]);

            DB::commit();

            // إعادة معايرة وضبط التتابع الزمني لجميع الدفعات بعد إعادة الربط
            self::recalibrateBatchTimelines();

            return back()->with('success', "تم بنجاح إعادة اعتماد وربط دفعة الأجر ({$title}) لعدد ({$count}) عضو وتحديث جدول فترات السريان في الأرشيف.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء إعادة ربط الدفعة: '.$e->getMessage()]);
        }
    }

    /**
     * إعادة معايرة وضبط تواريخ انتهاء السريان لجميع دفعات الأجور وسجلات الأعضاء
     */
    public function recalibrateBatches()
    {
        self::recalibrateBatchTimelines();

        return back()->with('success', 'تمت إعادة معايرة وضبط فترات سريان وانتهاء جميع الأجور الوظيفية في الأرشيف بنجاح.');
    }

    /**
     * مزامنة وربط شجرة الأجور المشتقة وإعادة احتسابها لجميع الدفعات والأعضاء
     */
    public function syncDerivedBatches(Request $request)
    {
        @set_time_limit(300);
        DB::beginTransaction();
        try {
            $batches = DB::table('salary_updates')->orderBy('effective_date', 'asc')->get();
            $syncedBatchesCount = 0;
            $totalLinkedMembers = 0;

            foreach ($batches as $batch) {
                $baseId = $batch->base_salary_update_id;
                $rate = (float) ($batch->percentage ?? $batch->derivation_rate ?? 0);

                // استنتاج الدفعة الأصلية والنسبة من المسمى إن لم تكن مسجلة
                if (empty($baseId) || $rate <= 0) {
                    if (preg_match('/\+\s*([0-9]+(?:\.[0-9]+)?)\s*%/u', $batch->title, $matches)) {
                        $rate = (float) $matches[1];
                        $candidateBase = $batches->filter(function ($b) use ($batch) {
                            return $b->effective_date < $batch->effective_date && $b->id != $batch->id;
                        })->last();

                        if ($candidateBase) {
                            $baseId = $candidateBase->id;
                            DB::table('salary_updates')->where('id', $batch->id)->update([
                                'base_salary_update_id' => $baseId,
                                'derivation_type' => 'percentage',
                                'percentage' => $rate,
                                'derivation_rate' => $rate,
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }

                if (! empty($baseId) && $rate > 0) {
                    self::linkAndRecalculateBatch((int) $baseId, (int) $batch->id, $rate);

                    $linkedCount = DB::table('member_salaries')
                        ->where('salary_update_id', $batch->id)
                        ->whereNotNull('parent_salary_id')
                        ->count();

                    $avg = DB::table('member_salaries')
                        ->where('salary_update_id', $batch->id)
                        ->avg('basic_salary') ?? 0;

                    DB::table('salary_updates')->where('id', $batch->id)->update([
                        'derivation_type' => 'percentage',
                        'base_salary_update_id' => $baseId,
                        'percentage' => $rate,
                        'derivation_rate' => $rate,
                        'avg_salary' => round($avg, 2),
                        'total_members' => $linkedCount,
                    ]);

                    $syncedBatchesCount++;
                    $totalLinkedMembers += $linkedCount;
                }
            }

            DB::commit();

            // إعادة ضبط ومعايرة الفترات
            self::recalibrateBatchTimelines();

            // تسجيل التدقيق
            if (class_exists(AuditLog::class) && auth()->check()) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'مزامنة وربط شجرة الأجور المشتقة وإعادة احتسابها',
                    'route_name' => 'salaries.batch.sync_derived',
                    'method' => 'POST',
                    'response_status' => 200,
                    'ip_address' => $request->ip(),
                    'input' => [],
                    'metadata' => [
                        'synced_batches_count' => $syncedBatchesCount,
                        'total_linked_members' => $totalLinkedMembers,
                    ],
                ]);
            }

            return back()->with('success', "تم بنجاح مزامنة وربط شجرة الأجور المشتقة لعدد ({$syncedBatchesCount}) دفعة وتحديث واحتساب ({$totalLinkedMembers}) سجل أجر وظيفي لجميع الأعضاء وتفعيل شارات الأنساب بالكامل.");

        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء مزامنة شجرة الأجور: '.$e->getMessage()]);
        }
    }

    /**
     * تسلسل المعايرة وإعادة احتساب أجور الدفعات المشتقة التابعة تكرارياً (Cascading Downstream Batches)
     */
    public static function cascadeDownstreamBatches(int $parentBatchId): void
    {
        $childBatches = DB::table('salary_updates')
            ->where('base_salary_update_id', $parentBatchId)
            ->where('derivation_type', 'percentage')
            ->get();

        foreach ($childBatches as $childBatch) {
            $rate = (float) ($childBatch->percentage ?? $childBatch->derivation_rate ?? 0);
            if ($rate <= 0) {
                continue;
            }

            // تحديث أجور الأعضاء المشتقة التابعة
            self::linkAndRecalculateBatch($parentBatchId, (int) $childBatch->id, $rate);

            // تحديث متوسط وإحصاءات الدفعة التابعة
            $count = DB::table('member_salaries')->where('salary_update_id', $childBatch->id)->count();
            $avg = DB::table('member_salaries')->where('salary_update_id', $childBatch->id)->avg('basic_salary') ?? 0;
            DB::table('salary_updates')->where('id', $childBatch->id)->update([
                'total_members' => $count,
                'avg_salary' => round($avg, 2),
            ]);

            // النزول التكراري للأحفاد (Recursive cascading)
            self::cascadeDownstreamBatches($childBatch->id);
        }
    }

    /**
     * ربط وإعادة احتساب أجور الأعضاء لدفعة تابعة من دفعة أصلية (متوافق مع MySQL و SQLite)
     */
    protected static function linkAndRecalculateBatch(int $parentBatchId, int $childBatchId, float $rate): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                UPDATE member_salaries child
                INNER JOIN member_salaries parent 
                    ON child.member_id = parent.member_id 
                    AND parent.salary_update_id = ?
                SET 
                    child.parent_salary_id = parent.id,
                    child.derivation_type = 'percentage',
                    child.derivation_rate = ?,
                    child.basic_salary = ROUND(parent.basic_salary * (1 + ? / 100), 2),
                    child.updated_at = NOW()
                WHERE child.salary_update_id = ?
                  AND (child.is_locked_by_settlement = 0 OR child.is_locked_by_settlement IS NULL)
            ", [$parentBatchId, $rate, $rate, $childBatchId]);
        } else {
            $parents = DB::table('member_salaries')
                ->where('salary_update_id', $parentBatchId)
                ->pluck('id', 'member_id');

            $parentSalaries = DB::table('member_salaries')
                ->where('salary_update_id', $parentBatchId)
                ->pluck('basic_salary', 'member_id');

            $children = DB::table('member_salaries')
                ->where('salary_update_id', $childBatchId)
                ->where(function ($q) {
                    $q->where('is_locked_by_settlement', 0)->orWhereNull('is_locked_by_settlement');
                })
                ->get();

            foreach ($children as $child) {
                if (isset($parents[$child->member_id])) {
                    $parentVal = (float) ($parentSalaries[$child->member_id] ?? 0);
                    $newVal = round($parentVal * (1 + $rate / 100), 2);
                    DB::table('member_salaries')->where('id', $child->id)->update([
                        'parent_salary_id' => $parents[$child->member_id],
                        'derivation_type' => 'percentage',
                        'derivation_rate' => $rate,
                        'basic_salary' => $newVal,
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * المحرك الرياضي لمعايرة فترات سريان وانتهاء الأجور تسلسلياً لجميع الدفعات
     */
    public static function recalibrateBatchTimelines(): void
    {
        $batches = DB::table('salary_updates')
            ->orderBy('effective_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $count = $batches->count();
        if ($count === 0) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $currentBatch = $batches[$i];
            $currentEffective = $currentBatch->effective_date;

            if ($i < $count - 1) {
                $nextBatch = $batches[$i + 1];
                $calculatedTo = date('Y-m-d', strtotime($nextBatch->effective_date.' -1 day'));

                if (strtotime($calculatedTo) < strtotime($currentEffective)) {
                    $calculatedTo = $currentEffective;
                }

                if (empty($currentBatch->salary_date) && empty($currentBatch->effective_date)) {
                    continue;
                }

                $batchQuery = DB::table('member_salaries');
                if (! empty($currentBatch->salary_date)) {
                    $batchQuery->whereDate('salary_date', $currentBatch->salary_date);
                } else {
                    $batchQuery->whereDate('effective_date', $currentBatch->effective_date);
                }

                $batchQuery->update([
                    'effective_date' => $currentEffective,
                    'effective_from' => $currentEffective,
                    'effective_to' => $calculatedTo,
                ]);
            } else {
                // الدفعة الأحدث السارية حالياً
                if (empty($currentBatch->salary_date) && empty($currentBatch->effective_date)) {
                    continue;
                }

                $batchQuery = DB::table('member_salaries');
                if (! empty($currentBatch->salary_date)) {
                    $batchQuery->whereDate('salary_date', $currentBatch->salary_date);
                } else {
                    $batchQuery->whereDate('effective_date', $currentBatch->effective_date);
                }

                $batchQuery->update([
                    'effective_date' => $currentEffective,
                    'effective_from' => $currentEffective,
                    'effective_to' => null,
                ]);
            }
        }

        // تحديد الدفعة السارية والمعتمدة حالياً في النظام (التي يسبق أو يوافق تاريخ سريانها تاريخ اليوم)
        $today = date('Y-m-d');
        $activeBatch = $batches->filter(function ($b) use ($today) {
            return ! empty($b->effective_date) && $b->effective_date <= $today;
        })->last();

        // في حال عدم وجود أي دفعة تاريخ سريانها <= اليوم (حالة نادرة)، نأخذ أول دفعة كاحتياطي
        if (! $activeBatch) {
            $activeBatch = $batches->first();
        }

        if ($activeBatch) {
            try {
                $settingsToUpdate = [
                    'active_salary_title' => ['val' => $activeBatch->title, 'name' => 'مسمى الأجر المعتمد'],
                    'active_salary_date' => ['val' => $activeBatch->salary_date, 'name' => 'تاريخ اعتماد الأجر'],
                    'salary_effective_date' => ['val' => $activeBatch->effective_date, 'name' => 'تاريخ سريان الأجر'],
                ];

                foreach ($settingsToUpdate as $keyName => $data) {
                    $exists = DB::table('settings')->where('key', $keyName)->exists();
                    if ($exists) {
                        DB::table('settings')->where('key', $keyName)->update([
                            'value' => $data['val'],
                            'updated_at' => now(),
                        ]);
                    } else {
                        DB::table('settings')->insert([
                            'key' => $keyName,
                            'value' => $data['val'],
                            'display_name' => $data['name'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // تجاهل أخطاء جدول الإعدادات
            }
        }
    }
}

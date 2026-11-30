<?php

namespace App\Imports;

use App\Models\Member;
use App\Models\MemberSalary;
use App\Services\NationalIdService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class MembersImport implements ToModel, WithHeadingRow
{
    protected string $duplicateDecision;

    protected array $imported = [];

    protected array $updated = [];

    protected array $skipped = [];

    protected array $errors = [];

    public function __construct(string $duplicateDecision = 'skip')
    {
        $this->duplicateDecision = in_array($duplicateDecision, ['skip', 'update', 'reject'], true)
            ? $duplicateDecision
            : 'skip';
    }

    /**
     * Implementation for Maatwebsite Excel ToModel interface.
     */
    public function model(array $row): ?Model
    {
        $parsed = self::extractRowAttributes($row);
        if (! $parsed) {
            return null;
        }

        $nidValidation = NationalIdService::validate($parsed['national_id']);
        if (! $nidValidation['is_valid']) {
            $this->errors[] = [
                'name' => $parsed['name'],
                'national_id' => $parsed['national_id'],
                'reason' => $nidValidation['error'],
            ];

            return null;
        }

        $existing = Member::where('national_id', $parsed['national_id'])->first();
        if ($existing) {
            if ($this->duplicateDecision === 'reject') {
                throw ValidationException::withMessages([
                    'file' => "الرقم القومي [{$parsed['national_id']}] للعضو [{$parsed['name']}] مسجل مسبقاً بالنظام.",
                ]);
            }

            if ($this->duplicateDecision === 'update') {
                $existing->update(array_filter([
                    'employee_id' => $parsed['employee_id'] ?: $existing->employee_id,
                    'department' => $parsed['department'] ?: $existing->department,
                    'organization' => $parsed['organization'] ?: $existing->organization,
                    'job_title' => $parsed['job_title'] ?: $existing->job_title,
                    'is_seconded' => $parsed['is_seconded'],
                    'notes' => $parsed['notes'] ?: $existing->notes,
                ]));
                $this->updated[] = $existing;

                return $existing;
            }

            $this->skipped[] = [
                'name' => $parsed['name'],
                'national_id' => $parsed['national_id'],
                'reason' => 'مسجل مسبقاً بالنظام (تم التخطي لمنع التعديل التلقائي).',
            ];

            return null;
        }

        // تدقيق العلاقات الزمنية الصارمة (تاريخ الاشتراك لا يسبق التعيين ولا تاريخ إنشاء الصندوق 1994)
        if (!empty($parsed['hiring_date']) && !empty($parsed['join_date'])) {
            try {
                $hiringDate = self::normalizeDate($parsed['hiring_date']);
                $joinDate = self::normalizeDate($parsed['join_date']);

                if (Carbon::parse($joinDate)->lt(Carbon::parse($hiringDate))) {
                    $this->errors[] = [
                        'name' => $parsed['name'],
                        'national_id' => $parsed['national_id'],
                        'reason' => "خطأ لائحـي: تاريخ الاشتراك بالصندوق ({$joinDate}) لا يمكن أن يسبق تاريخ التعيين بالجهة ({$hiringDate}).",
                    ];
                    return null;
                }

                if (Carbon::parse($joinDate)->lt(Carbon::parse('1994-06-01'))) {
                    $this->errors[] = [
                        'name' => $parsed['name'],
                        'national_id' => $parsed['national_id'],
                        'reason' => "خطأ لائحـي: تاريخ الاشتراك بالصندوق ({$joinDate}) لا يمكن أن يسبق إنشاء الصندوق (1994/06/01).",
                    ];
                    return null;
                }

                $parsed['hiring_date'] = $hiringDate;
                $parsed['join_date'] = $joinDate;
            } catch (\Exception $e) {
                $this->errors[] = [
                    'name' => $parsed['name'],
                    'national_id' => $parsed['national_id'],
                    'reason' => 'خطأ في تنسيق صيغة تاريخ التعيين أو تاريخ الاشتراك.',
                ];
                return null;
            }
        }

        $member = self::createMemberRecord($parsed, $nidValidation['data']);
        $this->imported[] = $member;

        return $member;
    }

    /**
     * Process raw rows extracted from a spreadsheet with full validation and duplicate decision governance.
     *
     * @param array $rows
     * @param string $duplicateDecision 'skip' | 'update' | 'reject'
     * @return array
     * @throws ValidationException
     */
    public static function processRows(array $rows, string $duplicateDecision = 'skip'): array
    {
        $duplicateDecision = in_array($duplicateDecision, ['skip', 'update', 'reject'], true)
            ? $duplicateDecision
            : 'skip';

        if (empty($rows)) {
            return [
                'imported_count' => 0,
                'updated_count' => 0,
                'skipped_count' => 0,
                'error_log' => [],
                'imported_members' => [],
            ];
        }

        // Determine if first row is header
        $headerMap = [];
        $firstRow = $rows[0] ?? [];
        $hasHeader = false;

        foreach ($firstRow as $colIdx => $val) {
            $cleaned = trim((string) $val);
            if (in_array($cleaned, ['الرقم القومي', 'الرقم_القومي', 'national_id', 'اسم العضو', 'اسم_العضو', 'name'], true)) {
                $hasHeader = true;
                break;
            }
        }

        $dataRows = $rows;
        if ($hasHeader) {
            foreach ($rows[0] as $colIdx => $val) {
                if ($val !== null) {
                    $headerMap[trim(preg_replace('/\s+/', ' ', (string) $val))] = $colIdx;
                }
            }
            unset($dataRows[0]);
        }

        // Preload existing National IDs for O(1) in-memory lookup
        $candidateNids = [];
        foreach ($dataRows as $r) {
            $nid = trim((string) ($r[0] ?? $r['national_id'] ?? $r['الرقم_القومي'] ?? ''));
            if ($nid !== '') {
                $candidateNids[] = $nid;
            }
        }
        $existingMembers = Member::whereIn('national_id', array_unique($candidateNids))
            ->get()
            ->keyBy('national_id');

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $errorLog = [];
        $importedMembers = [];
        $rowNum = $hasHeader ? 1 : 0;

        DB::beginTransaction();
        try {
            foreach ($dataRows as $row) {
                $rowNum++;
                if (empty(array_filter($row, fn ($v) => $v !== null && trim((string) $v) !== ''))) {
                    continue;
                }

                $parsed = self::extractRowAttributes($row, $headerMap);
                if (! $parsed) {
                    continue;
                }

                $nidValidation = NationalIdService::validate($parsed['national_id']);
                if (! $nidValidation['is_valid']) {
                    if (count($errorLog) < 100) {
                        $errorLog[] = [
                            'row' => $rowNum,
                            'name' => $parsed['name'] ?: 'غير مسمى',
                            'field' => 'الرقم القومي',
                            'value' => $parsed['national_id'] ?: 'فارغ',
                            'reason' => $nidValidation['error'],
                        ];
                    }
                    $skippedCount++;
                    continue;
                }
                $nationalId = $nidValidation['data']['national_id'];

                if ($existingMembers->has($nationalId)) {
                    if ($duplicateDecision === 'reject') {
                        throw ValidationException::withMessages([
                            'file' => "السطر {$rowNum}: العضو [{$parsed['name']}] بالرقم القومي [{$nationalId}] مسجل مسبقاً بالنظام (تم رفض استيراد الدفعة وفق الإعداد المحدد).",
                        ]);
                    }

                    if ($duplicateDecision === 'update') {
                        $existing = $existingMembers->get($nationalId);
                        $existing->update(array_filter([
                            'employee_id' => $parsed['employee_id'] ?: $existing->employee_id,
                            'department' => $parsed['department'] ?: $existing->department,
                            'organization' => $parsed['organization'] ?: $existing->organization,
                            'job_title' => $parsed['job_title'] ?: $existing->job_title,
                            'is_seconded' => $parsed['is_seconded'],
                            'notes' => $parsed['notes'] ?: $existing->notes,
                        ]));
                        $updatedCount++;
                        continue;
                    }

                    // Decision = 'skip'
                    if (count($errorLog) < 100) {
                        $errorLog[] = [
                            'row' => $rowNum,
                            'name' => $parsed['name'],
                            'field' => 'الرقم القومي',
                            'value' => $nationalId,
                            'reason' => 'مسجل مسبقاً بالنظام (تم التخطي لمنع التعديل التلقائي).',
                        ];
                    }
                    $skippedCount++;
                    continue;
                }

                if (empty($parsed['hiring_date']) || empty($parsed['join_date'])) {
                    if (count($errorLog) < 100) {
                        $errorLog[] = [
                            'row' => $rowNum,
                            'name' => $parsed['name'],
                            'field' => 'التواريخ',
                            'value' => 'فارغ',
                            'reason' => 'تاريخ التعيين أو الاشتراك مفقود.',
                        ];
                    }
                    $skippedCount++;
                    continue;
                }

                try {
                    $hiringDate = self::normalizeDate($parsed['hiring_date']);
                    $joinDate = self::normalizeDate($parsed['join_date']);
                } catch (\Exception $e) {
                    if (count($errorLog) < 100) {
                        $errorLog[] = [
                            'row' => $rowNum,
                            'name' => $parsed['name'],
                            'field' => 'صيغة التاريخ',
                            'value' => "{$parsed['hiring_date']} / {$parsed['join_date']}",
                            'reason' => 'خطأ في تنسيق صيغة التاريخ.',
                        ];
                    }
                    $skippedCount++;
                    continue;
                }

                $parsed['hiring_date'] = $hiringDate;
                $parsed['join_date'] = $joinDate;

                // تدقيق العلاقات الزمنية الصارمة (تاريخ الاشتراك لا يسبق التعيين ولا إنشاء الصندوق)
                if (Carbon::parse($joinDate)->lt(Carbon::parse($hiringDate))) {
                    if (count($errorLog) < 100) {
                        $errorLog[] = [
                            'row' => $rowNum,
                            'name' => $parsed['name'],
                            'field' => 'تاريخ الاشتراك',
                            'value' => "التعيين: {$hiringDate} / الاشتراك: {$joinDate}",
                            'reason' => "خطأ لائحـي: تاريخ الاشتراك بالصندوق ({$joinDate}) لا يمكن أن يسبق تاريخ التعيين بالجهة ({$hiringDate}).",
                        ];
                    }
                    $skippedCount++;
                    continue;
                }

                if (Carbon::parse($joinDate)->lt(Carbon::parse('1994-06-01'))) {
                    if (count($errorLog) < 100) {
                        $errorLog[] = [
                            'row' => $rowNum,
                            'name' => $parsed['name'],
                            'field' => 'تاريخ الاشتراك',
                            'value' => $joinDate,
                            'reason' => "خطأ لائحـي: تاريخ الاشتراك بالصندوق ({$joinDate}) لا يمكن أن يسبق تاريخ إنشاء الصندوق (1994/06/01).",
                        ];
                    }
                    $skippedCount++;
                    continue;
                }

                try {
                    $newMember = self::createMemberRecord($parsed, $nidValidation['data']);
                    $existingMembers->put($nationalId, $newMember);
                    $importedMembers[] = $newMember;
                    $importedCount++;
                } catch (\Exception $dbEx) {
                    if (count($errorLog) < 100) {
                        $errorLog[] = [
                            'row' => $rowNum,
                            'name' => $parsed['name'],
                            'field' => 'قاعدة البيانات',
                            'value' => $nationalId,
                            'reason' => 'تعذر الحفظ: ' . $dbEx->getMessage(),
                        ];
                    }
                    $skippedCount++;
                }
            }

            DB::commit();

            // مزامنة ذكية لربط الأعضاء المستوردين فوراً مع الهيكل التنظيمي المعتمد
            \App\Console\Commands\LinkMemberOrganizations::syncMembers();

            return [
                'imported_count' => $importedCount,
                'updated_count' => $updatedCount,
                'skipped_count' => $skippedCount,
                'error_log' => $errorLog,
                'imported_members' => $importedMembers,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Extract attributes from row array using either associative keys or positional indexes.
     */
    protected static function extractRowAttributes(array $row, array $headerMap = []): ?array
    {
        $getVal = function ($candidates, $defaultIdx) use ($row, $headerMap) {
            foreach ($candidates as $cand) {
                if (isset($headerMap[$cand]) && isset($row[$headerMap[$cand]])) {
                    $val = trim((string) $row[$headerMap[$cand]]);
                    if ($val !== '') {
                        return $val;
                    }
                }
                if (isset($row[$cand])) {
                    $val = trim((string) $row[$cand]);
                    if ($val !== '') {
                        return $val;
                    }
                }
            }

            return isset($row[$defaultIdx]) ? trim((string) $row[$defaultIdx]) : '';
        };

        $nationalId = $getVal(['الرقم القومي', 'الرقم_القومي', 'national_id', 'alrkm_alkwmy'], 0);
        $name = $getVal(['اسم العضو', 'اسم_العضو', 'الاسم', 'name', 'asm_alaadw'], 1) ?: 'غير محدد';
        $employeeId = $getVal(['رقم الموظف', 'كود_الموظف', 'كود الموظف', 'employee_id', 'kwd_almothf'], 2);
        $hiringDate = $getVal(['تاريخ التعيين', 'تاريخ_التعيين', 'hiring_date', 'tarykh_altaayyn'], 3);
        $joinDate = $getVal(['تاريخ الاشتراك', 'تاريخ_الاشتراك', 'join_date', 'tarykh_alashtrak'], 4);
        $basicSalaryRaw = $getVal(['المرتب الأساسي', 'المرتب_الأساسي', 'المرتب الأساسي (الافتتاحي)', 'الأجر الأساسي', 'الأجر_الأساسي', 'الاجر الاساسي', 'basic_salary', 'salary'], null);
        $basicSalary = (is_numeric($basicSalaryRaw) && (float) $basicSalaryRaw >= 0) ? (float) $basicSalaryRaw : null;
        $department = $getVal(['الإدارة', 'الادارة', 'القطاع / الإدارة', 'department', 'aladart'], 5);
        $organization = $getVal(['الجهة', 'organization', 'alght'], 6);
        $jobTitle = $getVal(['الوظيفة', 'المسمى الوظيفي', 'job_title', 'alwthyft'], 7);
        $secVal = $getVal(['منتدب', 'هل منتدب', 'منتدب - بالجهة', 'is_seconded', 'mntdb'], 8);
        $isSeconded = (! empty($secVal) && (mb_strpos($secVal, 'نعم') !== false || $secVal === '1' || mb_strpos($secVal, 'منتدب') !== false)) ? 1 : 0;
        $notes = $getVal(['ملاحظات', 'notes', 'mlahthat'], 9);

        if (empty($nationalId) && empty($name)) {
            return null;
        }

        return [
            'national_id' => $nationalId,
            'name' => $name,
            'employee_id' => $employeeId,
            'hiring_date' => $hiringDate,
            'join_date' => $joinDate,
            'basic_salary' => $basicSalary,
            'department' => $department,
            'organization' => $organization,
            'job_title' => $jobTitle,
            'is_seconded' => $isSeconded,
            'notes' => $notes,
        ];
    }

    /**
     * Create member record using validated National ID demographic data.
     */
    protected static function createMemberRecord(array $parsed, array $demographics): Member
    {
        $joinDate = $parsed['join_date'];
        $hiringDate = $parsed['hiring_date'];

        if (!empty($hiringDate) && !empty($joinDate)) {
            if (Carbon::parse($joinDate)->lt(Carbon::parse($hiringDate))) {
                throw new \DomainException("خطأ لائحـي: تاريخ الاشتراك بالصندوق ({$joinDate}) لا يمكن أن يسبق تاريخ التعيين بالجهة ({$hiringDate}).");
            }
        }

        $isFounder = Carbon::parse($joinDate)->between(
            Carbon::parse('1994-06-01'),
            Carbon::parse('1994-09-01')
        ) ? 1 : 0;

        $basicSalary = $parsed['basic_salary'] ?? null;
        $notes = $parsed['notes'] ?: null;
        if ($basicSalary === null) {
            $notice = '[تنبيه: تم الاستيراد بدون أجر أساسي - يتطلب تحديث سجل الأجور]';
            $notes = $notes ? ($notes . ' ' . $notice) : $notice;
        }

        $member = Member::create([
            'national_id' => $demographics['national_id'],
            'employee_id' => $parsed['employee_id'] ?: null,
            'name' => $parsed['name'],
            'hiring_date' => $parsed['hiring_date'],
            'join_date' => $parsed['join_date'],
            'department' => $parsed['department'] ?: null,
            'organization' => $parsed['organization'] ?: null,
            'job_title' => $parsed['job_title'] ?: null,
            'is_seconded' => $parsed['is_seconded'],
            'birth_date' => $demographics['birth_date'],
            'retirement_date' => $demographics['retirement_date'],
            'gender' => $demographics['gender'],
            'is_founder' => $isFounder,
            'basic_salary' => $basicSalary ?? 0,
            'notes' => $notes,
            'status' => 'active',
        ]);

        // دائماً نوثق سجل MemberSalary افتتاحي وفق ضوابط النزاهة المحاسبية (HRM-03)
        MemberSalary::create([
            'member_id' => $member->id,
            'basic_salary' => $basicSalary ?? 0,
            'effective_from' => $parsed['join_date'],
            'reason' => $basicSalary !== null
                ? 'أجر الانضمام للصندوق (استيراد جماعي)'
                : 'أجر افتتاحي معلق (استيراد بلا أجر - يتطلب استكمال البيانات)',
        ]);

        return $member;
    }

    /**
     * Normalize date string or excel timestamp into standard Y-m-d.
     */
    protected static function normalizeDate(string|int|float $val): string
    {
        if (is_numeric($val) && (float) $val > 1000) {
            return Date::excelToDateTimeObject($val)->format('Y-m-d');
        }

        return Carbon::parse($val)->format('Y-m-d');
    }
}

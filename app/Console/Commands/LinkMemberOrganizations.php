<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Entity;
use App\Models\JobTitle;
use App\Models\Member;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LinkMemberOrganizations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'members:link-organization {--force : Re-link even members with existing foreign keys}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'مزامنة وربط جهات العمل والإدارات والمسميات الوظيفية للأعضاء مع الجداول المعتمدة';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('بدء مزامنة الهيكل التنظيمي والوظائف لبيانات الأعضاء...');

        $stats = self::syncMembers($this->option('force'), function ($msg) {
            $this->line($msg);
        });

        $this->info("تمت العملية بنجاح:");
        $this->table(
            ['البيان', 'العدد', 'النسبة'],
            [
                ['إجمالي الأعضاء', $stats['total'], '100%'],
                ['جهات العمل المرتبطة', $stats['entities_linked'], $stats['entities_pct'] . '%'],
                ['الإدارات والقطاعات المرتبطة', $stats['depts_linked'], $stats['depts_pct'] . '%'],
                ['المسميات الوظيفية المرتبطة', $stats['jobs_linked'], $stats['jobs_pct'] . '%'],
            ]
        );

        return Command::SUCCESS;
    }

    /**
     * تنفيذ الربط التلقائي والذكي
     */
    public static function syncMembers(bool $force = false, ?callable $logger = null): array
    {
        $log = $logger ?: function () {};

        $entities = Entity::all();
        $departments = Department::all();
        $jobTitles = JobTitle::all();

        // 1. قواميس الجهات
        $entityMap = [];
        foreach ($entities as $e) {
            $norm = self::normalizeAr($e->name);
            $entityMap[$norm] = $e->id;
        }

        // 2. قواميس الإدارات
        $deptMap = [];
        foreach ($departments as $d) {
            $norm = self::normalizeAr($d->name);
            $deptMap[$norm] = $d->id;
        }

        // 3. قواميس المسميات الوظيفية
        $jobMap = [];
        foreach ($jobTitles as $j) {
            $norm = self::normalizeAr($j->name);
            $jobMap[$norm] = $j->id;
        }

        $query = Member::query();
        if (!$force) {
            $query->where(function ($q) {
                $q->whereNull('entity_id')
                    ->orWhereNull('department_id')
                    ->orWhereNull('job_title_id');
            });
        }

        $members = $query->get();
        $updatedCount = 0;

        foreach ($members as $m) {
            $updates = [];

            // مطابقة جهة العمل
            if (($force || !$m->entity_id) && !empty($m->organization)) {
                $mOrgNorm = self::normalizeAr($m->organization);
                $matchedEntId = $entityMap[$mOrgNorm] ?? null;

                if (!$matchedEntId) {
                    foreach ($entityMap as $nameNorm => $id) {
                        if (str_contains($mOrgNorm, $nameNorm) || str_contains($nameNorm, $mOrgNorm)) {
                            $matchedEntId = $id;
                            break;
                        }
                    }
                }

                if ($matchedEntId && $m->entity_id !== $matchedEntId) {
                    $updates['entity_id'] = $matchedEntId;
                }
            }

            // مطابقة الإدارة
            if (($force || !$m->department_id) && !empty($m->department)) {
                $mDeptNorm = self::normalizeAr($m->department);
                $matchedDeptId = $deptMap[$mDeptNorm] ?? null;

                if (!$matchedDeptId) {
                    // معالجة المترادفات والاختصارات الشائعة في الهيئة
                    if (str_contains($mDeptNorm, 'اسيوط') && isset($deptMap[self::normalizeAr('أسيوط - المنيا')])) {
                        $matchedDeptId = $deptMap[self::normalizeAr('أسيوط - المنيا')];
                    } elseif (str_contains($mDeptNorm, 'بحيره') && isset($deptMap[self::normalizeAr('البحيرة - كفر الشيخ')])) {
                        $matchedDeptId = $deptMap[self::normalizeAr('البحيرة - كفر الشيخ')];
                    } else {
                        foreach ($deptMap as $nameNorm => $id) {
                            if (str_contains($mDeptNorm, $nameNorm) || str_contains($nameNorm, $mDeptNorm)) {
                                $matchedDeptId = $id;
                                break;
                            }
                        }
                    }
                }

                if ($matchedDeptId && $m->department_id !== $matchedDeptId) {
                    $updates['department_id'] = $matchedDeptId;
                }
            }

            // مطابقة المسمى الوظيفي
            if (($force || !$m->job_title_id) && !empty($m->job_title)) {
                $mJobNorm = self::normalizeAr($m->job_title);
                $matchedJobId = $jobMap[$mJobNorm] ?? null;

                if (!$matchedJobId) {
                    foreach ($jobMap as $nameNorm => $id) {
                        if ($nameNorm === $mJobNorm || str_contains($mJobNorm, $nameNorm)) {
                            $matchedJobId = $id;
                            break;
                        }
                    }
                }

                if ($matchedJobId && $m->job_title_id !== $matchedJobId) {
                    $updates['job_title_id'] = $matchedJobId;
                }
            }

            if (!empty($updates)) {
                $m->update($updates);
                $updatedCount++;
            }
        }

        $totalMembers = Member::count();
        $entitiesLinked = Member::whereNotNull('entity_id')->count();
        $deptsLinked = Member::whereNotNull('department_id')->count();
        $jobsLinked = Member::whereNotNull('job_title_id')->count();

        return [
            'total' => $totalMembers,
            'updated_in_pass' => $updatedCount,
            'entities_linked' => $entitiesLinked,
            'entities_pct' => $totalMembers > 0 ? round(($entitiesLinked / $totalMembers) * 100, 1) : 0,
            'depts_linked' => $deptsLinked,
            'depts_pct' => $totalMembers > 0 ? round(($deptsLinked / $totalMembers) * 100, 1) : 0,
            'jobs_linked' => $jobsLinked,
            'jobs_pct' => $totalMembers > 0 ? round(($jobsLinked / $totalMembers) * 100, 1) : 0,
        ];
    }

    /**
     * توحيد الأحرف العربية وإزالة التشكيل
     */
    public static function normalizeAr(?string $str): string
    {
        if (empty($str)) {
            return '';
        }
        $s = trim($str);
        // إزالة التشكيل والتطويل
        $s = preg_replace('/[ـًٌٍَُِّْ]/u', '', $s);
        // توحيد الألف
        $s = preg_replace('/[أإآٱ]/u', 'ا', $s);
        // توحيد التاء المربوطة
        $s = preg_replace('/ة/u', 'ه', $s);
        // توحيد الياء
        $s = preg_replace('/[ىي]/u', 'ي', $s);
        // مسافات مفردة
        $s = preg_replace('/\s+/u', ' ', $s);

        return trim($s);
    }
}

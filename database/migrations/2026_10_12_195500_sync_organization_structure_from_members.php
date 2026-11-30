<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. مزامنة الهيئات / الجهات (Entities) من حقل organization بجدول الأعضاء
        $organizations = DB::table('members')
            ->whereNotNull('organization')
            ->where('organization', '!=', '')
            ->distinct()
            ->pluck('organization');

        foreach ($organizations as $org) {
            $trimmed = trim($org);
            if ($trimmed !== '') {
                DB::table('entities')->updateOrInsert(
                    ['name' => $trimmed],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        // 2. مزامنة الإدارات (Departments) من حقل department بجدول الأعضاء
        $departments = DB::table('members')
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->pluck('department');

        foreach ($departments as $dept) {
            $trimmed = trim($dept);
            if ($trimmed !== '') {
                DB::table('departments')->updateOrInsert(
                    ['name' => $trimmed],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        // 3. مزامنة الأقسام (Sections)
        $sections = DB::table('members')
            ->whereNotNull('section')
            ->where('section', '!=', '')
            ->distinct()
            ->pluck('section');

        foreach ($sections as $sec) {
            $trimmed = trim($sec);
            if ($trimmed !== '') {
                DB::table('sections')->updateOrInsert(
                    ['name' => $trimmed],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        // 4. مزامنة المسميات الوظيفية (Job Titles)
        $jobTitles = DB::table('members')
            ->whereNotNull('job_title')
            ->where('job_title', '!=', '')
            ->distinct()
            ->pluck('job_title');

        foreach ($jobTitles as $jt) {
            $trimmed = trim($jt);
            if ($trimmed !== '') {
                DB::table('job_titles')->updateOrInsert(
                    ['name' => $trimmed],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        // 5. ربط المفاتيح الأجنبية لجميع الأعضاء الحاليين
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                UPDATE members m
                INNER JOIN entities e ON TRIM(m.organization) = e.name
                SET m.entity_id = e.id
                WHERE m.entity_id IS NULL AND m.organization IS NOT NULL AND m.organization != ''
            ");

            DB::statement("
                UPDATE members m
                INNER JOIN departments d ON TRIM(m.department) = d.name
                SET m.department_id = d.id
                WHERE m.department_id IS NULL AND m.department != ''
            ");

            DB::statement("
                UPDATE members m
                INNER JOIN sections s ON TRIM(m.section) = s.name
                SET m.section_id = s.id
                WHERE m.section_id IS NULL AND m.section IS NOT NULL AND m.section != ''
            ");

            DB::statement("
                UPDATE members m
                INNER JOIN job_titles jt ON TRIM(m.job_title) = jt.name
                SET m.job_title_id = jt.id
                WHERE m.job_title_id IS NULL AND m.job_title IS NOT NULL AND m.job_title != ''
            ");
        } else {
            foreach (DB::table('entities')->pluck('id', 'name') as $name => $id) {
                DB::table('members')->where('organization', $name)->whereNull('entity_id')->update(['entity_id' => $id]);
            }
            foreach (DB::table('departments')->pluck('id', 'name') as $name => $id) {
                DB::table('members')->where('department', $name)->whereNull('department_id')->update(['department_id' => $id]);
            }
            foreach (DB::table('sections')->pluck('id', 'name') as $name => $id) {
                DB::table('members')->where('section', $name)->whereNull('section_id')->update(['section_id' => $id]);
            }
            foreach (DB::table('job_titles')->pluck('id', 'name') as $name => $id) {
                DB::table('members')->where('job_title', $name)->whereNull('job_title_id')->update(['job_title_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        // الاحتفاظ بالبيانات لسلامة التاريخ المالي والإداري
    }
};

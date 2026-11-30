<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة نوع الجهة (داخلية / خارجية)
        Schema::table('entities', function (Blueprint $table) {
            if (! Schema::hasColumn('entities', 'type')) {
                $table->string('type', 20)->default('internal')->after('name');
            }
        });

        // 2. تصنيف الجهات الحالية إلى داخلية وخارجية
        $externalKeywords = ['وزارة', 'مترو', 'مديرية', 'مدرية', 'الموارد المائية'];
        $entities = DB::table('entities')->get();
        foreach ($entities as $entity) {
            $isExternal = false;
            foreach ($externalKeywords as $kw) {
                if (mb_strpos($entity->name, $kw) !== false) {
                    $isExternal = true;
                    break;
                }
            }
            DB::table('entities')->where('id', $entity->id)->update([
                'type' => $isExternal ? 'external' : 'internal',
            ]);
        }

        // 3. إضافة حقل entity_id إلى جدول departments لربط الإدارات بالجهات التابعة لها
        Schema::table('departments', function (Blueprint $table) {
            if (! Schema::hasColumn('departments', 'entity_id')) {
                $table->foreignId('entity_id')->nullable()->after('id')->constrained('entities')->nullOnDelete();
            }
        });

        // 4. تعيين entity_id لكل إدارة بناءً على انتشارها في بيانات الأعضاء
        $departments = DB::table('departments')->get();
        foreach ($departments as $dept) {
            // أولاً: إذا كان اسم الإدارة يطابق اسم جهة تماماً، نربطها بتلك الجهة مباشرة
            $matchingEntity = DB::table('entities')->where('name', $dept->name)->first();
            if ($matchingEntity) {
                DB::table('departments')->where('id', $dept->id)->update(['entity_id' => $matchingEntity->id]);

                continue;
            }

            // ثانياً: نأخذ الجهة الأكثر تسجيلاً لهذه الإدارة في جدول الأعضاء
            $topEntity = DB::table('members')
                ->select('entity_id', DB::raw('count(*) as count'))
                ->where('department_id', $dept->id)
                ->whereNotNull('entity_id')
                ->groupBy('entity_id')
                ->orderByDesc('count')
                ->first();

            if ($topEntity) {
                DB::table('departments')->where('id', $dept->id)->update(['entity_id' => $topEntity->entity_id]);
            } else {
                // افتراضياً تتبع الإدارة العامة إذا لم ترتبط بعضو
                $defaultEntity = DB::table('entities')->where('name', 'الادارة العامة')->first();
                if ($defaultEntity) {
                    DB::table('departments')->where('id', $dept->id)->update(['entity_id' => $defaultEntity->id]);
                }
            }
        }

        // 5. التأكد من أن كل جهة خارجية تملك إدارة واحدة على الأقل
        $externalEntities = DB::table('entities')->where('type', 'external')->get();
        foreach ($externalEntities as $ext) {
            $hasDept = DB::table('departments')->where('entity_id', $ext->id)->exists();
            if (! $hasDept) {
                DB::table('departments')->insert([
                    'entity_id' => $ext->id,
                    'name' => 'ديوان عام '.$ext->name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (Schema::hasColumn('departments', 'entity_id')) {
                $table->dropForeign(['entity_id']);
                $table->dropColumn('entity_id');
            }
        });

        Schema::table('entities', function (Blueprint $table) {
            if (Schema::hasColumn('entities', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};

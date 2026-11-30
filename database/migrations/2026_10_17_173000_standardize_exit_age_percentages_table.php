<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * توحيد وضبط جدول نسب سن الخروج (T-20):
     * 1. التأكد من وجود عمودي age و exit_age وتطابقهما
     * 2. تطهير النسب المخزنة لتكون كسراً بين 0 و 1 حصراً
     * 3. إضافة قيد التحقق CHECK لمنع إدخال قيم خارج النطاق [0, 1]
     */
    public function up(): void
    {
        if (! Schema::hasTable('exit_age_percentages')) {
            return;
        }

        // 1. التأكد من وجود عمود exit_age إذا كان مفقوداً
        if (! Schema::hasColumn('exit_age_percentages', 'exit_age')) {
            Schema::table('exit_age_percentages', function (Blueprint $table) {
                $table->integer('exit_age')->nullable()->after('age');
            });
        }

        // 2. مزامنة عمودي age و exit_age
        DB::table('exit_age_percentages')
            ->whereNull('exit_age')
            ->whereNotNull('age')
            ->update(['exit_age' => DB::raw('age')]);

        DB::table('exit_age_percentages')
            ->whereNull('age')
            ->whereNotNull('exit_age')
            ->update(['age' => DB::raw('exit_age')]);

        // 3. تطهير أي نسب مسجلة أكبر من 1.0 (تحويلها إلى كسر عشري)
        DB::table('exit_age_percentages')
            ->where('percentage', '>', 1.0)
            ->update(['percentage' => DB::raw('percentage / 100')]);

        // 4. إضافة قيد التحقق CHECK إذا كانت قاعدة البيانات تدعمه
        try {
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE `exit_age_percentages` ADD CONSTRAINT `chk_exit_age_percentage_range` CHECK (`percentage` >= 0.0000 AND `percentage` <= 1.0000)');
            }
        } catch (Throwable $e) {
            // بعض إصدارات MySQL القديمة أو القيود المسبقة قد تمنع إضافة القيد
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('exit_age_percentages')) {
            return;
        }

        try {
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE `exit_age_percentages` DROP CONSTRAINT `chk_exit_age_percentage_range`');
            }
        } catch (Throwable $e) {
            // تجاهل إن لم يكن القيد موجوداً
        }
    }
};

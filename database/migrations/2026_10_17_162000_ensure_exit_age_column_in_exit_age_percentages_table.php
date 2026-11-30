<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exit_age_percentages')) {
            // 1. إذا كان عمود exit_age غير موجود، نقوم بإضافته ونسخ القيم من age
            if (! Schema::hasColumn('exit_age_percentages', 'exit_age')) {
                Schema::table('exit_age_percentages', function (Blueprint $table) {
                    $table->integer('exit_age')->nullable()->after('id');
                });
                DB::table('exit_age_percentages')->update([
                    'exit_age' => DB::raw('age'),
                ]);
            }

            // 2. إذا كان عمود age غير موجود (مثل قاعدة بيانات الإنتاج الأصلية)، نقوم بإضافته ونسخ القيم من exit_age
            if (! Schema::hasColumn('exit_age_percentages', 'age')) {
                Schema::table('exit_age_percentages', function (Blueprint $table) {
                    $table->integer('age')->nullable()->after('id');
                });
                DB::table('exit_age_percentages')->update([
                    'age' => DB::raw('exit_age'),
                ]);
            }
        }
    }

    public function down(): void
    {
        // نحتفظ بكلا العمودين لضمان عدم فقدان البيانات
    }
};

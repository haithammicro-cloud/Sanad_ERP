<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations (T-13: توحيد جدول الإصدار الاكتواري وربط actuarial_settings بدراسات الصندوق).
     */
    public function up(): void
    {
        if (Schema::hasTable('actuarial_settings') && ! Schema::hasColumn('actuarial_settings', 'actuarial_study_id')) {
            Schema::table('actuarial_settings', function (Blueprint $table) {
                $table->foreignId('actuarial_study_id')
                    ->nullable()
                    ->after('is_active')
                    ->constrained('actuarial_studies')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('actuarial_settings') && Schema::hasColumn('actuarial_settings', 'actuarial_study_id')) {
            Schema::table('actuarial_settings', function (Blueprint $table) {
                $table->dropForeign(['actuarial_study_id']);
                $table->dropColumn('actuarial_study_id');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة القيد الفريد على جدول settings لمنع تكرار نفس المفتاح بنفس تاريخ السريان (T-12)
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->unique(['key', 'effective_from'], 'settings_key_effective_from_unique');
            });
        }

        // 2. إضافة حقول تجميد اللقطة وإصدارات القواعد إلى جدول المطالبات والتسويات benefit_claims (T-11)
        if (Schema::hasTable('benefit_claims')) {
            Schema::table('benefit_claims', function (Blueprint $table) {
                if (! Schema::hasColumn('benefit_claims', 'bylaw_version_id')) {
                    $table->foreignId('bylaw_version_id')->nullable()->after('rule_version')->constrained('bylaw_versions')->nullOnDelete();
                }
                if (! Schema::hasColumn('benefit_claims', 'actuarial_study_id')) {
                    $table->foreignId('actuarial_study_id')->nullable()->after('bylaw_version_id')->constrained('actuarial_studies')->nullOnDelete();
                }
                if (! Schema::hasColumn('benefit_claims', 'exit_age_table_version')) {
                    $table->string('exit_age_table_version', 50)->nullable()->after('actuarial_study_id');
                }
                if (! Schema::hasColumn('benefit_claims', 'calculation_snapshot')) {
                    $table->json('calculation_snapshot')->nullable()->after('snapshot');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropUnique('settings_key_effective_from_unique');
            });
        }

        if (Schema::hasTable('benefit_claims')) {
            Schema::table('benefit_claims', function (Blueprint $table) {
                if (Schema::hasColumn('benefit_claims', 'bylaw_version_id')) {
                    $table->dropConstrainedForeignId('bylaw_version_id');
                }
                if (Schema::hasColumn('benefit_claims', 'actuarial_study_id')) {
                    $table->dropConstrainedForeignId('actuarial_study_id');
                }
                if (Schema::hasColumn('benefit_claims', 'exit_age_table_version')) {
                    $table->dropColumn('exit_age_table_version');
                }
                if (Schema::hasColumn('benefit_claims', 'calculation_snapshot')) {
                    $table->dropColumn('calculation_snapshot');
                }
            });
        }
    }
};

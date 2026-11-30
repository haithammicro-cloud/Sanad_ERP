<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. إضافة حقول الاعتماد الرقابي والجريدة الرسمية لإصدارات اللائحة
        Schema::table('bylaw_versions', function (Blueprint $table) {
            if (! Schema::hasColumn('bylaw_versions', 'approval_date')) {
                $table->date('approval_date')->nullable()->after('effective_to')->index();
            }
            if (! Schema::hasColumn('bylaw_versions', 'decision_number')) {
                $table->string('decision_number')->nullable()->after('approval_date');
            }
            if (! Schema::hasColumn('bylaw_versions', 'gazette_number')) {
                $table->string('gazette_number')->nullable()->after('decision_number');
            }
            if (! Schema::hasColumn('bylaw_versions', 'gazette_date')) {
                $table->date('gazette_date')->nullable()->after('gazette_number');
            }
        });

        // 2. إضافة حقول دعم الإدخال التاريخي المركب وفروق الأثر الرجعي لمطالبات المزايا
        Schema::table('benefit_claims', function (Blueprint $table) {
            if (! Schema::hasColumn('benefit_claims', 'original_disbursed_amount')) {
                $table->decimal('original_disbursed_amount', 18, 4)->nullable()->after('calculated_amount');
            }
            if (! Schema::hasColumn('benefit_claims', 'retroactive_difference_amount')) {
                $table->decimal('retroactive_difference_amount', 18, 4)->nullable()->after('original_disbursed_amount');
            }
            if (! Schema::hasColumn('benefit_claims', 'historical_entry_mode')) {
                $table->boolean('historical_entry_mode')->default(false)->after('retroactive_difference_amount')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('benefit_claims', function (Blueprint $table) {
            $table->dropColumn([
                'original_disbursed_amount',
                'retroactive_difference_amount',
                'historical_entry_mode',
            ]);
        });

        Schema::table('bylaw_versions', function (Blueprint $table) {
            $table->dropColumn([
                'approval_date',
                'decision_number',
                'gazette_number',
                'gazette_date',
            ]);
        });
    }
};

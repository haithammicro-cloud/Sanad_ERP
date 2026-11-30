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
        if (Schema::hasTable('salary_updates')) {
            Schema::table('salary_updates', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_updates', 'approval_date')) {
                    $table->date('approval_date')->nullable()->after('effective_date')->comment('تاريخ صدور قرار زيادة أو اعتماد الأجر');
                }
                if (! Schema::hasColumn('salary_updates', 'decision_number')) {
                    $table->string('decision_number', 150)->nullable()->after('approval_date')->comment('رقم القرار الحاكم لزيادة أو اعتماد الأجر');
                }
                if (! Schema::hasColumn('salary_updates', 'legal_reference')) {
                    $table->string('legal_reference', 255)->nullable()->after('decision_number')->comment('السند القانوني أو جهة إصدار القرار');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('salary_updates')) {
            Schema::table('salary_updates', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('salary_updates', 'legal_reference')) $cols[] = 'legal_reference';
                if (Schema::hasColumn('salary_updates', 'decision_number')) $cols[] = 'decision_number';
                if (Schema::hasColumn('salary_updates', 'approval_date')) $cols[] = 'approval_date';

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

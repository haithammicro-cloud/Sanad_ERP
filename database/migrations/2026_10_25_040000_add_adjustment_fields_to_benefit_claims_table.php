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
        Schema::table('benefit_claims', function (Blueprint $table) {
            if (! Schema::hasColumn('benefit_claims', 'claim_type')) {
                $table->string('claim_type')->default('original')->after('status');
            }
            if (! Schema::hasColumn('benefit_claims', 'parent_claim_id')) {
                $table->foreignId('parent_claim_id')
                    ->nullable()
                    ->after('claim_type')
                    ->constrained('benefit_claims')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('benefit_claims', 'adjustment_reason')) {
                $table->text('adjustment_reason')->nullable()->after('parent_claim_id');
            }
            if (! Schema::hasColumn('benefit_claims', 'adjustment_ref')) {
                $table->string('adjustment_ref')->nullable()->after('adjustment_reason');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('benefit_claims', function (Blueprint $table) {
            if (Schema::hasColumn('benefit_claims', 'parent_claim_id')) {
                $table->dropForeign(['parent_claim_id']);
                $table->dropColumn('parent_claim_id');
            }
            if (Schema::hasColumn('benefit_claims', 'claim_type')) {
                $table->dropColumn('claim_type');
            }
            if (Schema::hasColumn('benefit_claims', 'adjustment_reason')) {
                $table->dropColumn('adjustment_reason');
            }
            if (Schema::hasColumn('benefit_claims', 'adjustment_ref')) {
                $table->dropColumn('adjustment_ref');
            }
        });
    }
};

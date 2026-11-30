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
        if (Schema::hasTable('benefit_claims') && ! Schema::hasColumn('benefit_claims', 'created_by')) {
            Schema::table('benefit_claims', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('snapshot')->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('loans') && ! Schema::hasColumn('loans', 'created_by')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('loan_memos') && ! Schema::hasColumn('loan_memos', 'created_by')) {
            Schema::table('loan_memos', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('journal_entries') && ! Schema::hasColumn('journal_entries', 'created_by')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('reference_id')->constrained('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('journal_entries') && Schema::hasColumn('journal_entries', 'created_by')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }

        if (Schema::hasTable('loan_memos') && Schema::hasColumn('loan_memos', 'created_by')) {
            Schema::table('loan_memos', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }

        if (Schema::hasTable('loans') && Schema::hasColumn('loans', 'created_by')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }

        if (Schema::hasTable('benefit_claims') && Schema::hasColumn('benefit_claims', 'created_by')) {
            Schema::table('benefit_claims', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }
    }
};

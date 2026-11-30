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
        if (Schema::hasTable('loans') && ! Schema::hasColumn('loans', 'approved_by')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            });
        }

        if (Schema::hasTable('loan_memos') && ! Schema::hasColumn('loan_memos', 'approved_by')) {
            Schema::table('loan_memos', function (Blueprint $table) {
                $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('loan_memos') && Schema::hasColumn('loan_memos', 'approved_by')) {
            Schema::table('loan_memos', function (Blueprint $table) {
                $table->dropConstrainedForeignId('approved_by');
                $table->dropColumn('approved_at');
            });
        }

        if (Schema::hasTable('loans') && Schema::hasColumn('loans', 'approved_by')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->dropConstrainedForeignId('approved_by');
                $table->dropColumn('approved_at');
            });
        }
    }
};

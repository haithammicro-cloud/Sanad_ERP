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
        Schema::table('report_signatures', function (Blueprint $table) {
            if (! Schema::hasColumn('report_signatures', 'department')) {
                $table->string('department')->default('general')->after('id');
                $table->index(['department', 'sort_order']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_signatures', function (Blueprint $table) {
            if (Schema::hasColumn('report_signatures', 'department')) {
                $table->dropIndex(['department', 'sort_order']);
                $table->dropColumn('department');
            }
        });
    }
};

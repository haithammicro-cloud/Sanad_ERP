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
        if (Schema::hasTable('fund_operators') && ! Schema::hasColumn('fund_operators', 'deleted_at')) {
            Schema::table('fund_operators', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('fund_operators') && Schema::hasColumn('fund_operators', 'deleted_at')) {
            Schema::table('fund_operators', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

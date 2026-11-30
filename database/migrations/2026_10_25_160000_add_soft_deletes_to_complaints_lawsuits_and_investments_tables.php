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
        if (Schema::hasTable('complaints') && ! Schema::hasColumn('complaints', 'deleted_at')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('lawsuits') && ! Schema::hasColumn('lawsuits', 'deleted_at')) {
            Schema::table('lawsuits', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('investments') && ! Schema::hasColumn('investments', 'deleted_at')) {
            Schema::table('investments', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('complaints') && Schema::hasColumn('complaints', 'deleted_at')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('lawsuits') && Schema::hasColumn('lawsuits', 'deleted_at')) {
            Schema::table('lawsuits', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('investments') && Schema::hasColumn('investments', 'deleted_at')) {
            Schema::table('investments', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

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
        if (Schema::hasTable('board_members') && ! Schema::hasColumn('board_members', 'deleted_at')) {
            Schema::table('board_members', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('meeting_minutes') && ! Schema::hasColumn('meeting_minutes', 'deleted_at')) {
            Schema::table('meeting_minutes', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('board_members') && Schema::hasColumn('board_members', 'deleted_at')) {
            Schema::table('board_members', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('meeting_minutes') && Schema::hasColumn('meeting_minutes', 'deleted_at')) {
            Schema::table('meeting_minutes', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

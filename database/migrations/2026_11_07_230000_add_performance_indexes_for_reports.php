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
        Schema::table('members', function (Blueprint $table) {
            $table->index('hiring_date', 'idx_members_hiring_date');
            $table->index('join_date', 'idx_members_join_date');
            $table->index('birth_date', 'idx_members_birth_date');
        });

        Schema::table('member_unpaid_leaves', function (Blueprint $table) {
            $table->index(['member_id', 'start_date', 'end_date'], 'idx_unpaid_leaves_member_dates');
        });

        Schema::table('member_career_movements', function (Blueprint $table) {
            $table->index(['member_id', 'start_date', 'end_date'], 'idx_career_member_dates');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex('idx_members_hiring_date');
            $table->dropIndex('idx_members_join_date');
            $table->dropIndex('idx_members_birth_date');
        });

        Schema::table('member_unpaid_leaves', function (Blueprint $table) {
            $table->dropIndex('idx_unpaid_leaves_member_dates');
        });

        Schema::table('member_career_movements', function (Blueprint $table) {
            $table->dropIndex('idx_career_member_dates');
        });
    }
};

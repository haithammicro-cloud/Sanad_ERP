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
        Schema::table('monthly_subscriptions', function (Blueprint $table) {
            $table->index(['member_id', 'year', 'month'], 'idx_member_year_month');
            $table->index(['year', 'month', 'is_paid'], 'idx_year_month_paid');
        });

        Schema::table('member_salaries', function (Blueprint $table) {
            $table->index(['member_id', 'effective_date'], 'idx_member_effective_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monthly_subscriptions', function (Blueprint $table) {
            $table->dropIndex('idx_member_year_month');
            $table->dropIndex('idx_year_month_paid');
        });

        Schema::table('member_salaries', function (Blueprint $table) {
            $table->dropIndex('idx_member_effective_date');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            // في SQLite، حذف الفهرس القديم
            try {
                Schema::table('monthly_subscriptions', function (Blueprint $table) {
                    $table->dropUnique(['member_id', 'month', 'year']);
                });
            } catch (Throwable $e) {
                // الفهرس غير موجود
            }

            try {
                Schema::table('monthly_subscriptions', function (Blueprint $table) {
                    $table->unique(['member_id', 'year', 'month', 'subscription_detail_id'], 'idx_member_year_month_detail_unique');
                });
            } catch (Throwable $e) {
                // الفهرس موجود بالفعل
            }
        } else {
            // في MySQL
            $indexes = collect(DB::select('SHOW INDEX FROM monthly_subscriptions'))->pluck('Key_name')->unique();

            if ($indexes->contains('monthly_subscriptions_member_id_month_year_unique')) {
                Schema::table('monthly_subscriptions', function (Blueprint $table) {
                    $table->dropUnique(['member_id', 'month', 'year']);
                });
            }

            $indexesAfter = collect(DB::select('SHOW INDEX FROM monthly_subscriptions'))->pluck('Key_name')->unique();
            if (! $indexesAfter->contains('idx_member_year_month_detail_unique')) {
                Schema::table('monthly_subscriptions', function (Blueprint $table) {
                    $table->unique(['member_id', 'year', 'month', 'subscription_detail_id'], 'idx_member_year_month_detail_unique');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            try {
                Schema::table('monthly_subscriptions', function (Blueprint $table) {
                    $table->dropUnique('idx_member_year_month_detail_unique');
                });
            } catch (Throwable $e) {
            }
        } else {
            $indexes = collect(DB::select('SHOW INDEX FROM monthly_subscriptions'))->pluck('Key_name')->unique();
            if ($indexes->contains('idx_member_year_month_detail_unique')) {
                Schema::table('monthly_subscriptions', function (Blueprint $table) {
                    $table->dropUnique('idx_member_year_month_detail_unique');
                });
            }
        }
    }
};

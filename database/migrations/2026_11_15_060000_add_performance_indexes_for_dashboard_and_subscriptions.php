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
        // 1. فهارس تسريع الاشتراكات الشهرية وتجميع الوعاء (787,000 حركة)
        if (Schema::hasTable('monthly_subscriptions')) {
            Schema::table('monthly_subscriptions', function (Blueprint $table) {
                if (! $this->hasIndex('monthly_subscriptions', 'idx_sub_is_paid_amount')) {
                    $table->index(['is_paid', 'subscription_amount'], 'idx_sub_is_paid_amount');
                }
                if (! $this->hasIndex('monthly_subscriptions', 'idx_sub_member_year_month_paid')) {
                    $table->index(['member_id', 'year', 'month', 'is_paid'], 'idx_sub_member_year_month_paid');
                }
            });
        }

        // 2. فهارس تسريع أقساط القروض ومتابعة التعثر والمتأخرات
        if (Schema::hasTable('loan_installments')) {
            Schema::table('loan_installments', function (Blueprint $table) {
                if (! $this->hasIndex('loan_installments', 'idx_installments_is_paid_due')) {
                    $table->index(['is_paid', 'due_date'], 'idx_installments_is_paid_due');
                }
                if (! $this->hasIndex('loan_installments', 'idx_installments_is_paid_paid_at')) {
                    $table->index(['is_paid', 'paid_at'], 'idx_installments_is_paid_paid_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('monthly_subscriptions')) {
            Schema::table('monthly_subscriptions', function (Blueprint $table) {
                if ($this->hasIndex('monthly_subscriptions', 'idx_sub_is_paid_amount')) {
                    $table->dropIndex('idx_sub_is_paid_amount');
                }
                if ($this->hasIndex('monthly_subscriptions', 'idx_sub_member_year_month_paid')) {
                    $table->dropIndex('idx_sub_member_year_month_paid');
                }
            });
        }

        if (Schema::hasTable('loan_installments')) {
            Schema::table('loan_installments', function (Blueprint $table) {
                if ($this->hasIndex('loan_installments', 'idx_installments_is_paid_due')) {
                    $table->dropIndex('idx_installments_is_paid_due');
                }
                if ($this->hasIndex('loan_installments', 'idx_installments_is_paid_paid_at')) {
                    $table->dropIndex('idx_installments_is_paid_paid_at');
                }
            });
        }
    }

    /**
     * فحص وجود الفهرس لتفادي الأخطاء التكرارية عبر بيئات MySQL و SQLite
     */
    protected function hasIndex(string $table, string $indexName): bool
    {
        try {
            $driver = DB::getDriverName();
            if ($driver === 'sqlite') {
                $indexes = DB::select("PRAGMA index_list('{$table}')");
                foreach ($indexes as $idx) {
                    if (($idx->name ?? '') === $indexName) {
                        return true;
                    }
                }
                return false;
            }

            $indexes = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            return ! empty($indexes);
        } catch (\Throwable $e) {
            return false;
        }
    }
};

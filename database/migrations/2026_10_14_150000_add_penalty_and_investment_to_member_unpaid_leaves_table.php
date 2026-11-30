<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_unpaid_leaves', function (Blueprint $table) {
            $table->decimal('base_amount', 15, 2)->default(0.00)->after('monthly_subscription_amount')->comment('أصل الاشتراكات الأساسية المستحقة عن المدة');
            $table->boolean('has_delay_penalty')->default(false)->after('base_amount')->comment('هل تم تطبيق غرامة تأخير');
            $table->decimal('delay_penalty_rate', 5, 2)->default(0.00)->after('has_delay_penalty')->comment('نسبة غرامة التأخير (%)');
            $table->decimal('delay_penalty_amount', 15, 2)->default(0.00)->after('delay_penalty_rate')->comment('قيمة غرامة التأخير (ج.م)');
            $table->boolean('has_investment_return')->default(false)->after('delay_penalty_amount')->comment('هل تم تطبيق عائد الاستثمار وفق المادة 7');
            $table->decimal('investment_return_rate', 5, 2)->default(0.00)->after('has_investment_return')->comment('معدل الاستثمار السنوي (%)');
            $table->decimal('investment_return_amount', 15, 2)->default(0.00)->after('investment_return_rate')->comment('قيمة عائد الاستثمار المحسوب (ج.م)');
        });

        // تحديث السجلات القديمة لتكون base_amount مساوية لـ total_required_amount
        DB::table('member_unpaid_leaves')
            ->where('base_amount', 0)
            ->update([
                'base_amount' => DB::raw('total_required_amount'),
            ]);
    }

    public function down(): void
    {
        Schema::table('member_unpaid_leaves', function (Blueprint $table) {
            $table->dropColumn([
                'base_amount',
                'has_delay_penalty',
                'delay_penalty_rate',
                'delay_penalty_amount',
                'has_investment_return',
                'investment_return_rate',
                'investment_return_amount',
            ]);
        });
    }
};

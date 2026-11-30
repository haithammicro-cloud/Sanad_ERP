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
            // التحقق قبل الإضافة لتجنب خطأ التكرار
            if (! Schema::hasColumn('monthly_subscriptions', 'deduction_date')) {
                $table->date('deduction_date')->nullable()->after('year')->comment('تاريخ الاستقطاع');
            }

            if (! Schema::hasColumn('monthly_subscriptions', 'subscription_type_id')) {
                $table->foreignId('subscription_type_id')->nullable()->after('deduction_date')->constrained('subscription_types')->nullOnDelete();
            }

            if (! Schema::hasColumn('monthly_subscriptions', 'subscription_detail_id')) {
                $table->foreignId('subscription_detail_id')->nullable()->after('subscription_type_id')->constrained('subscription_details')->nullOnDelete();
            }
        });
    }
};

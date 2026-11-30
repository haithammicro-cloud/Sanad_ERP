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
        Schema::create('report_summary_monthly', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('period', 7)->comment('شهر وسنة الملخص بصيغة YYYY-MM');
            $table->decimal('subscriptions_due', 15, 2)->default(0.00)->comment('إجمالي الاشتراكات المستحقة');
            $table->decimal('subscriptions_paid', 15, 2)->default(0.00)->comment('إجمالي الاشتراكات المسددة');
            $table->decimal('loan_balance', 15, 2)->default(0.00)->comment('رصيد القروض المتبقي القائم');
            $table->json('account_balances')->nullable()->comment('ملخص أرصدة الحسابات');
            $table->timestamp('generated_at')->nullable()->comment('تاريخ ووقت احتساب الملخص');
            $table->timestamps();

            $table->unique(['member_id', 'period'], 'uq_rep_sum_member_period');
            $table->index('period', 'idx_rep_sum_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_summary_monthly');
    }
};

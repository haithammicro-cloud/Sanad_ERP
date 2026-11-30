<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');

            // بيانات الاستحقاق وقت الطلب
            $table->decimal('total_paid_subscriptions', 10, 2)->comment('إجمالي الاشتراكات المسددة وقت الطلب');
            $table->decimal('allowed_loan_amount', 10, 2)->comment('الحد الأقصى المسموح به للقرض 75%');

            // بيانات القرض الأساسية
            $table->decimal('requested_loan_amount', 10, 2)->comment('قيمة القرض المطلوبة');
            $table->decimal('interest_rate', 5, 2)->comment('نسبة الفائدة السنوية وقت الطلب');
            $table->integer('duration_months')->comment('مدة القرض بالشهور');

            // بيانات الأقساط
            $table->decimal('total_amount_with_interest', 10, 2)->comment('إجمالي القرض بالفوائد');
            $table->decimal('monthly_installment', 10, 2)->comment('قسط الشهر العادي');
            $table->decimal('first_installment', 10, 2)->nullable()->comment('القسط الأول مضافاً إليه الكسور');

            // حالة القرض وتواريخه
            $table->enum('status', ['pending', 'approved', 'active', 'completed'])->default('pending')->comment('حالة القرض');
            $table->date('loan_date')->comment('تاريخ الطلب أو الصرف');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('loans');
    }
};

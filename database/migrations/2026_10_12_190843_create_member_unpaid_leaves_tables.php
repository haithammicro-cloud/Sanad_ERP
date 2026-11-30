<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول طلبات وسجلات الإجازات بدون مرتب
        Schema::create('member_unpaid_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('request_number', 50)->unique()->comment('رقم طلب/سجل الإجازة');
            $table->string('leave_type', 100)->default('إجازة خاصة بدون مرتب');
            $table->date('start_date')->comment('تاريخ بدء الإجازة');
            $table->date('end_date')->comment('تاريخ انتهاء الإجازة');
            $table->integer('months_count')->default(1)->comment('عدد الشهور المحسوبة للإجازة');
            $table->decimal('basic_salary', 15, 2)->comment('الأجر الأساسي المعتمد لحساب اشتراك الإجازة');
            $table->decimal('contribution_percentage', 5, 2)->comment('نسبة الاشتراك المطبقة (حصة العضو + حصة الهيئة)');
            $table->decimal('monthly_subscription_amount', 15, 2)->comment('القسط الشهري للاشتراك');
            $table->decimal('total_required_amount', 15, 2)->comment('إجمالي المبالغ المطلوبة للسداد عن مدة الإجازة');
            $table->decimal('paid_amount', 15, 2)->default(0.00)->comment('إجمالي المبلغ المسدد حتى الآن');
            $table->decimal('remaining_amount', 15, 2)->default(0.00)->comment('المبلغ المتبقي المطلوب سداده');
            $table->string('payment_status', 30)->default('unpaid')->comment('حالة السداد: unpaid, partially_paid, paid');
            $table->string('decision_number', 100)->nullable()->comment('رقم وتاريخ القرار الإداري بالإجازة');
            $table->text('notes')->nullable()->comment('ملاحظات وبيان الطلب');
            $table->foreignId('career_movement_id')->nullable()->constrained('member_career_movements')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 2. جدول إيصالات ودفعات سداد اشتراكات الإجازة بدون مرتب (السداد على أجزاء أو دفعة واحدة)
        Schema::create('member_unpaid_leave_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_unpaid_leave_id')->constrained('member_unpaid_leaves')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('payment_number', 50)->unique()->comment('رقم إيصال أو دفعة السداد');
            $table->date('payment_date')->comment('تاريخ السداد الفعلي');
            $table->decimal('amount', 15, 2)->comment('المبلغ المسدد في هذه الدفعة');
            $table->string('payment_method', 30)->default('cash')->comment('طريقة السداد: cash, bank_transfer, cheque');
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->string('check_number', 50)->nullable()->comment('رقم الشيك أو الحوالة إن وجد');
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_unpaid_leave_payments');
        Schema::dropIfExists('member_unpaid_leaves');
    }
};

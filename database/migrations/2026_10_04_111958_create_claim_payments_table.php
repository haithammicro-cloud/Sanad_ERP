<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة عمود "المبلغ المدفوع" لجدول المطالبات لتسهيل الحسابات
        Schema::table('membership_claims', function (Blueprint $table) {
            $table->decimal('paid_amount', 10, 2)->default(0)->after('total_fee')->comment('إجمالي ما تم سداده حتى الآن');
        });

        // 2. إنشاء جدول حركات السداد (لدعم السداد على دفعات)
        Schema::create('claim_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('membership_claims')->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->comment('قيمة الدفعة المسددة');
            $table->date('payment_date')->comment('تاريخ إيصال السداد الفعلي');
            $table->string('receipt_number')->nullable()->comment('رقم الإيصال / الحافظة');
            $table->string('bank_name')->nullable()->comment('اسم البنك أو الخزينة');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_payments');
        Schema::table('membership_claims', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
        });
    }
};

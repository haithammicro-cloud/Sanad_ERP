<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->onDelete('cascade');
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');
            $table->integer('installment_number'); // رقم القسط
            $table->decimal('principal_amount', 10, 2); // مبلغ القسط الأساسي
            $table->decimal('interest_amount', 10, 2)->default(0); // عائد الاستثمار / الفائدة (12.5%)
            $table->decimal('delay_penalty', 10, 2)->default(0); // غرامة التأخير (5%)
            $table->date('due_date'); // تاريخ الاستحقاق
            $table->date('paid_date')->nullable(); // تاريخ السداد الفعلي
            $table->enum('status', ['pending', 'paid', 'delayed'])->default('pending'); // حالة القسط
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_installments');
    }
};

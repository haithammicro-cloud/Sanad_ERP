<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benefit_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');
            $table->decimal('amount', 12, 2); // قيمة الميزة أو الشيك
            $table->string('payment_method'); // طريقة الصرف (شيك، تحويل بنكي، نقدد)
            $table->string('cheque_number')->nullable(); // رقم الشيك إن وجد
            $table->date('payment_date'); // تاريخ الإصدار أو الصرف
            $table->string('status')->default('pending'); // الحالة (معلق، معتمد، مصروف)
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benefit_vouchers');
    }
};

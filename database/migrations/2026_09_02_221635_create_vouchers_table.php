<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number')->unique();
            $table->enum('type', ['receipt', 'payment']); // قبض أو صرف
            $table->decimal('amount', 10, 2);
            $table->unsignedBigInteger('member_id')->nullable();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'cheque'])->default('cash');
            $table->text('notes')->nullable();
            $table->date('voucher_date');
            $table->timestamps();

            // تحسين الأداء وفهارس البحث
            $table->index(['type', 'voucher_date']);

            // ربط المفتاح الأجنبي بجدول الأعضاء مع الحفاظ على سلامة البيانات
            $table->foreign('member_id')->references('id')->on('members')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};

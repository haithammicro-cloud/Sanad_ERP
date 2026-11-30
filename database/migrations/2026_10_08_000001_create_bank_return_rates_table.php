<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_return_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('banks')->cascadeOnDelete();
            $table->decimal('rate', 5, 2); // نسبة الفائدة / العائد الدوري المئوية (مثل 18.50%)
            $table->date('effective_from'); // تاريخ بدء سريان نسبة العائد
            $table->date('effective_to')->nullable(); // تاريخ انتهاء السريان إن وجد
            $table->string('return_period')->default('شهري'); // شهري، ربع سنوي، سنوي
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_return_rates');
    }
};

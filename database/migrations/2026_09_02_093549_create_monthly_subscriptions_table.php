<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');
            $table->integer('month'); // الشهر (1-12)
            $table->integer('year');  // السنة (مثل 2026)
            $table->decimal('basic_salary', 10, 2); // الأجر الأساسي الساري في هذا الشهر
            $table->decimal('deduction_percentage', 5, 2); // نسبة الخصم المطبقة
            $table->decimal('subscription_amount', 10, 2); // قيمة الاشتراك المستقطعة
            $table->boolean('is_paid')->default(false); // حالة السداد
            $table->string('notes')->nullable();
            $table->timestamps();

            // لمنع تكرار نفس العضو في نفس الشهر والسنة
            $table->unique(['member_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_subscriptions');
    }
};

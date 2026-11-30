<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_settings', function (Blueprint $table) {
            $table->id();
            $table->string('category_name'); // اسم الفئة العمرية (مثلاً: أقل من 30، من 30 إلى 40)
            $table->integer('age_from');     // العمر البدء
            $table->integer('age_to');       // العمر حتى
            $table->decimal('discount_rate', 5, 2); // نسبة الاستحقاق أو الخصم (مثل 1.00 أو 0.95)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_settings');
    }
};

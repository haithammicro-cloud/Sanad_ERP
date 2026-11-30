<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_updates', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم دفعة الأجر مثل: علاوة 01/07/2023
            $table->date('effective_date'); // تاريخ السريان
            $table->decimal('percentage', 5, 2)->nullable(); // نسبة الزيادة إن وجدت
            $table->string('source_type')->default('manual'); // نسبة مئوية أو ملف اكسيل
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_updates');
    }
};

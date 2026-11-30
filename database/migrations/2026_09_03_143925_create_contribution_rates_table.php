<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contribution_rates', function (Blueprint $table) {
            $table->id();
            $table->string('age_category'); // وصف الفئة (أقل من 20، من 20 إلى أقل من 40، إلخ)
            $table->integer('age_from');
            $table->integer('age_to');
            $table->decimal('member_rate', 5, 2); // نسبة اشتراك العضو (يعمل بالجهة)
            $table->decimal('full_rate', 5, 2); // المعدل الكامل (منتدب خارج الجهة)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contribution_rates');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exit_age_percentages', function (Blueprint $table) {
            $table->id();
            $table->integer('age')->unique(); // العمر من 20 إلى 60
            $table->decimal('percentage', 5, 4); // النسبة (مثل 0.0500 أو 1.0000)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exit_age_percentages');
    }
};

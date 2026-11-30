<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('age_category_deductions', function (Blueprint $table) {
            $table->id();
            $table->integer('min_age');
            $table->integer('max_age')->nullable();
            $table->decimal('deduction_percentage', 5, 2);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('age_category_deductions');
    }
};

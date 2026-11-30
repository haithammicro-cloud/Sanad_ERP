<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actuarial_settings', function (Blueprint $table) {
            $table->id();
            $table->string('version_name')->default('لائحة 2026'); // مثل لائحة 2026
            $table->date('effective_date'); // تاريخ التفعيل
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actuarial_settings');
    }
};

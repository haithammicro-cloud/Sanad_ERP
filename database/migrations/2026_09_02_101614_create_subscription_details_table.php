<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_type_id')->constrained('subscription_types')->onDelete('cascade');
            $table->string('name'); // اسم البند الفرعي
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_details');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('system_terminologies', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50)->index();
            $table->string('term_key', 100)->unique();
            $table->string('default_label');
            $table->string('custom_label')->nullable();
            $table->string('context')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_terminologies');
    }
};

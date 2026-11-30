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
        Schema::create('checkbooks', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name');
            $table->string('account_number')->nullable();
            $table->string('book_number')->unique();
            $table->string('prefix')->nullable();
            $table->unsignedInteger('first_number');
            $table->unsignedInteger('last_number');
            $table->unsignedInteger('next_number');
            $table->enum('status', ['active', 'closed', 'exhausted'])->default('active');
            $table->date('issued_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkbooks');
    }
};

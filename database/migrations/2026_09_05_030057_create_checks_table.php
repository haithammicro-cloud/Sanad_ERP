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
        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkbook_id')->constrained('checkbooks')->restrictOnDelete();
            $table->foreignId('benefit_voucher_id')->nullable()->unique()->constrained('benefit_vouchers')->nullOnDelete();
            $table->string('check_number')->unique();
            $table->enum('status', ['issued', 'void', 'returned'])->default('issued');
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('payee')->nullable();
            $table->date('issued_at');
            $table->date('cleared_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checks');
    }
};

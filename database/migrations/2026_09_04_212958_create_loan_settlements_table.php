<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->date('settlement_date');
            $table->boolean('include_future_interest')->default(false);
            $table->string('delay_penalty_responsibility')->default('none');
            $table->decimal('unpaid_principal_amount', 12, 2);
            $table->decimal('future_interest_amount', 12, 2)->default(0);
            $table->decimal('delay_penalty_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('clearance_number')->unique();
            $table->string('rule_version');
            $table->json('snapshot');
            $table->timestamps();

            $table->unique('loan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_settlements');
    }
};

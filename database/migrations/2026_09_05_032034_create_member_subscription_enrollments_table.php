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
        Schema::create('member_subscription_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('first_payment_date')->nullable();
            $table->decimal('salary_at_enrollment', 12, 2);
            $table->decimal('salary_share_percentage', 5, 2)->default(50);
            $table->decimal('age_rate_percentage', 5, 2);
            $table->decimal('initial_claim_amount', 12, 2);
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_subscription_enrollments');
    }
};

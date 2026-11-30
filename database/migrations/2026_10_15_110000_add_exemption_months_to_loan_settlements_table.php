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
        Schema::table('loan_settlements', function (Blueprint $table) {
            if (! Schema::hasColumn('loan_settlements', 'total_remaining_months')) {
                $table->unsignedSmallInteger('total_remaining_months')->nullable()->after('delay_penalty_responsibility');
            }
            if (! Schema::hasColumn('loan_settlements', 'exempt_months')) {
                $table->unsignedSmallInteger('exempt_months')->default(0)->after('total_remaining_months');
            }
            if (! Schema::hasColumn('loan_settlements', 'interest_paid_months')) {
                $table->unsignedSmallInteger('interest_paid_months')->default(0)->after('exempt_months');
            }
            if (! Schema::hasColumn('loan_settlements', 'waived_interest_amount')) {
                $table->decimal('waived_interest_amount', 12, 2)->default(0)->after('future_interest_amount');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loan_settlements', function (Blueprint $table) {
            $table->dropColumn([
                'total_remaining_months',
                'exempt_months',
                'interest_paid_months',
                'waived_interest_amount',
            ]);
        });
    }
};

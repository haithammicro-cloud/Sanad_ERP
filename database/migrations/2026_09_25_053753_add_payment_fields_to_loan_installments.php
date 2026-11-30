<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_installments', function (Blueprint $table) {
            if (! Schema::hasColumn('loan_installments', 'is_paid')) {
                $table->boolean('is_paid')->default(false)->after('installment_number');
            }
            if (! Schema::hasColumn('loan_installments', 'paid_at')) {
                $table->date('paid_at')->nullable();
            }
            if (! Schema::hasColumn('loan_installments', 'penalty_amount')) {
                $table->decimal('penalty_amount', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('loan_installments', 'status')) {
                $table->string('status', 30)->default('unpaid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('loan_installments', function (Blueprint $table) {
            $table->dropColumn(array_filter([
                Schema::hasColumn('loan_installments', 'is_paid') ? 'is_paid' : null,
                Schema::hasColumn('loan_installments', 'paid_at') ? 'paid_at' : null,
                Schema::hasColumn('loan_installments', 'penalty_amount') ? 'penalty_amount' : null,
                Schema::hasColumn('loan_installments', 'status') ? 'status' : null,
            ]));
        });
    }
};

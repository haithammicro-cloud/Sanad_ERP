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
        // 1. فهارس جدول القروض
        Schema::table('loans', function (Blueprint $table) {
            $table->index('status', 'idx_loans_status');
            $table->index('loan_date', 'idx_loans_loan_date');
            $table->index(['status', 'loan_date'], 'idx_loans_status_date');
        });

        // 2. فهارس جدول أقساط القروض
        Schema::table('loan_installments', function (Blueprint $table) {
            $table->index('due_date', 'idx_installments_due_date');
            $table->index('paid_date', 'idx_installments_paid_date');
            $table->index('status', 'idx_installments_status');
            $table->index(['loan_id', 'due_date'], 'idx_installments_loan_due');
            $table->index(['loan_id', 'paid_date'], 'idx_installments_loan_paid');
            $table->index(['status', 'due_date'], 'idx_installments_status_due');
        });

        // 3. فهارس جدول مطالبات المزايا التأمينية
        Schema::table('benefit_claims', function (Blueprint $table) {
            $table->index('case_type', 'idx_claims_case_type');
            $table->index('status', 'idx_claims_status');
            $table->index('settlement_date', 'idx_claims_settlement_date');
            $table->index('claim_type', 'idx_claims_claim_type');
            $table->index(['status', 'settlement_date'], 'idx_claims_status_date');
        });

        // 4. فهارس جدول سندات صرف المزايا
        Schema::table('benefit_vouchers', function (Blueprint $table) {
            $table->index('payment_date', 'idx_bv_payment_date');
            $table->index('status', 'idx_bv_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('benefit_vouchers', function (Blueprint $table) {
            $table->dropIndex('idx_bv_payment_date');
            $table->dropIndex('idx_bv_status');
        });

        Schema::table('benefit_claims', function (Blueprint $table) {
            $table->dropIndex('idx_claims_case_type');
            $table->dropIndex('idx_claims_status');
            $table->dropIndex('idx_claims_settlement_date');
            $table->dropIndex('idx_claims_claim_type');
            $table->dropIndex('idx_claims_status_date');
        });

        Schema::table('loan_installments', function (Blueprint $table) {
            $table->dropIndex('idx_installments_due_date');
            $table->dropIndex('idx_installments_paid_date');
            $table->dropIndex('idx_installments_status');
            $table->dropIndex('idx_installments_loan_due');
            $table->dropIndex('idx_installments_loan_paid');
            $table->dropIndex('idx_installments_status_due');
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->dropIndex('idx_loans_status');
            $table->dropIndex('idx_loans_loan_date');
            $table->dropIndex('idx_loans_status_date');
        });
    }
};

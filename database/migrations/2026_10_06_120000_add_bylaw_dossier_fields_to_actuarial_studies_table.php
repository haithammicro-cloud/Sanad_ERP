<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actuarial_studies', function (Blueprint $table) {
            // تنظيمات نظام القروض وعوائدها (مادة 17 بند 12)
            $table->decimal('max_loan_percentage_of_contributions', 5, 2)->default(75.00)->after('min_death_disability_months');
            $table->unsignedInteger('max_loan_duration_months')->default(36)->after('max_loan_percentage_of_contributions');
            $table->decimal('loan_interest_rate', 5, 2)->default(12.50)->after('max_loan_duration_months');
            $table->decimal('loan_delay_penalty_rate', 5, 2)->default(12.50)->after('loan_interest_rate');
            $table->boolean('loan_settlement_waive_interest')->default(true)->after('loan_delay_penalty_rate');

            // تنظيمات الإعارات والإجازات بدون مرتب والندب (مادة 12 ومكرراتها)
            $table->decimal('secondment_rate_under_20', 5, 2)->default(10.50)->after('loan_settlement_waive_interest');
            $table->decimal('secondment_rate_20_40', 5, 2)->default(13.00)->after('secondment_rate_under_20');
            $table->decimal('secondment_rate_40_50', 5, 2)->default(15.50)->after('secondment_rate_20_40');
            $table->decimal('secondment_rate_50_plus', 5, 2)->default(18.00)->after('secondment_rate_40_50');
            $table->decimal('secondment_delay_interest_rate', 5, 2)->default(12.50)->after('secondment_rate_50_plus');
            $table->boolean('secondment_advance_annual_payment')->default(true)->after('secondment_delay_interest_rate');

            // نسب اشتراكات الأعضاء الأساسية (مادة 5 بند أ)
            $table->decimal('member_rate_under_20', 5, 2)->default(4.00)->after('secondment_advance_annual_payment');
            $table->decimal('member_rate_20_40', 5, 2)->default(5.00)->after('member_rate_under_20');
            $table->decimal('member_rate_40_50', 5, 2)->default(6.00)->after('member_rate_20_40');
            $table->decimal('member_rate_50_plus', 5, 2)->default(7.00)->after('member_rate_40_50');

            // ضوابط مالية ورقابية (مادة 12 مكرر 3، مادة 18، مادة 21)
            $table->decimal('mass_exit_threshold_percentage', 5, 2)->default(20.00)->after('member_rate_50_plus');
            $table->decimal('max_admin_expenses_percentage', 5, 2)->default(3.00)->after('mass_exit_threshold_percentage');
            $table->decimal('petty_cash_limit', 8, 2)->default(500.00)->after('max_admin_expenses_percentage');
            $table->decimal('cash_disbursement_limit', 8, 2)->default(100.00)->after('petty_cash_limit');
            $table->decimal('membership_fee_base_months', 4, 2)->default(0.50)->after('cash_disbursement_limit');
        });
    }

    public function down(): void
    {
        Schema::table('actuarial_studies', function (Blueprint $table) {
            $table->dropColumn([
                'max_loan_percentage_of_contributions',
                'max_loan_duration_months',
                'loan_interest_rate',
                'loan_delay_penalty_rate',
                'loan_settlement_waive_interest',
                'secondment_rate_under_20',
                'secondment_rate_20_40',
                'secondment_rate_40_50',
                'secondment_rate_50_plus',
                'secondment_delay_interest_rate',
                'secondment_advance_annual_payment',
                'member_rate_under_20',
                'member_rate_20_40',
                'member_rate_40_50',
                'member_rate_50_plus',
                'mass_exit_threshold_percentage',
                'max_admin_expenses_percentage',
                'petty_cash_limit',
                'cash_disbursement_limit',
                'membership_fee_base_months',
            ]);
        });
    }
};

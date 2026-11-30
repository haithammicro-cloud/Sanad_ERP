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
        Schema::table('loans', function (Blueprint $table) {
            $table->boolean('is_refinance')->default(false)->after('status')->index();
            $table->unsignedBigInteger('settled_loan_id')->nullable()->after('is_refinance')->index();
            $table->decimal('settlement_amount', 18, 4)->default(0)->after('settled_loan_id');
            $table->decimal('settlement_principal', 18, 4)->default(0)->after('settlement_amount');
            $table->decimal('settlement_interest', 18, 4)->default(0)->after('settlement_principal');
            $table->decimal('settlement_waived_interest', 18, 4)->default(0)->after('settlement_interest');
            $table->decimal('net_disbursed_amount', 18, 4)->nullable()->after('settlement_waived_interest');

            $table->foreign('settled_loan_id')->references('id')->on('loans')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['settled_loan_id']);
            $table->dropColumn([
                'is_refinance',
                'settled_loan_id',
                'settlement_amount',
                'settlement_principal',
                'settlement_interest',
                'settlement_waived_interest',
                'net_disbursed_amount',
            ]);
        });
    }
};

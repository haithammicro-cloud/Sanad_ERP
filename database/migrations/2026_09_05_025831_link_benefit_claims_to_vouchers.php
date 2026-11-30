<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('benefit_vouchers', function (Blueprint $table) {
            $table->foreignId('benefit_claim_id')->unique()->after('id')->constrained('benefit_claims')->cascadeOnDelete();
            $table->foreignId('voucher_id')->nullable()->after('benefit_claim_id')->constrained('vouchers')->nullOnDelete();
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->foreignId('benefit_claim_id')->nullable()->unique()->after('member_id')->constrained('benefit_claims')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropForeign(['benefit_claim_id']);
            $table->dropUnique(['benefit_claim_id']);
            $table->dropColumn('benefit_claim_id');
        });

        Schema::table('benefit_vouchers', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropForeign(['benefit_claim_id']);
            $table->dropUnique(['benefit_claim_id']);
            $table->dropColumn(['voucher_id', 'benefit_claim_id']);
        });
    }
};

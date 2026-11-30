<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('monthly_subscriptions', 'voucher_id')) {
                $table->foreignId('voucher_id')->nullable()->after('notes')->constrained('vouchers')->nullOnDelete();
            }
            if (! Schema::hasColumn('monthly_subscriptions', 'journal_entry_id')) {
                $table->foreignId('journal_entry_id')->nullable()->after('voucher_id')->constrained('journal_entries')->nullOnDelete();
            }
            if (! Schema::hasColumn('monthly_subscriptions', 'paid_at')) {
                $table->date('paid_at')->nullable()->after('journal_entry_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('monthly_subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('monthly_subscriptions', 'voucher_id')) {
                $table->dropForeign(['voucher_id']);
                $table->dropColumn('voucher_id');
            }
            if (Schema::hasColumn('monthly_subscriptions', 'journal_entry_id')) {
                $table->dropForeign(['journal_entry_id']);
                $table->dropColumn('journal_entry_id');
            }
            if (Schema::hasColumn('monthly_subscriptions', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
        });
    }
};

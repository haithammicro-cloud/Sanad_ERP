<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contribution_rates') && ! Schema::hasColumn('contribution_rates', 'effective_from')) {
            Schema::table('contribution_rates', function (Blueprint $table) {
                $table->date('effective_from')->nullable()->after('full_rate');
            });
        }

        if (Schema::hasTable('secondment_rates') && ! Schema::hasColumn('secondment_rates', 'effective_from')) {
            Schema::table('secondment_rates', function (Blueprint $table) {
                $table->date('effective_from')->nullable()->after('total_rate');
            });
        }

        if (Schema::hasTable('exit_age_percentages') && ! Schema::hasColumn('exit_age_percentages', 'effective_from')) {
            Schema::table('exit_age_percentages', function (Blueprint $table) {
                $table->date('effective_from')->nullable()->after('percentage');
            });
        }

        if (Schema::hasTable('membership_fees') && ! Schema::hasColumn('membership_fees', 'effective_from')) {
            Schema::table('membership_fees', function (Blueprint $table) {
                $table->date('effective_from')->nullable()->after('multiplier_months');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contribution_rates') && Schema::hasColumn('contribution_rates', 'effective_from')) {
            Schema::table('contribution_rates', function (Blueprint $table) {
                $table->dropColumn('effective_from');
            });
        }

        if (Schema::hasTable('secondment_rates') && Schema::hasColumn('secondment_rates', 'effective_from')) {
            Schema::table('secondment_rates', function (Blueprint $table) {
                $table->dropColumn('effective_from');
            });
        }

        if (Schema::hasTable('exit_age_percentages') && Schema::hasColumn('exit_age_percentages', 'effective_from')) {
            Schema::table('exit_age_percentages', function (Blueprint $table) {
                $table->dropColumn('effective_from');
            });
        }

        if (Schema::hasTable('membership_fees') && Schema::hasColumn('membership_fees', 'effective_from')) {
            Schema::table('membership_fees', function (Blueprint $table) {
                $table->dropColumn('effective_from');
            });
        }
    }
};

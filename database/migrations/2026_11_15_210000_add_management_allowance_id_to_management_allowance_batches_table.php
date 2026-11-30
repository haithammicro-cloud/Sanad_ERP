<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('management_allowance_batches', function (Blueprint $table) {
            $table->foreignId('management_allowance_id')
                ->nullable()
                ->after('batch_number')
                ->constrained('management_allowances')
                ->nullOnDelete();

            $table->index(['management_allowance_id', 'year', 'month'], 'mgt_batches_allowance_year_month_idx');
        });
    }

    public function down(): void
    {
        Schema::table('management_allowance_batches', function (Blueprint $table) {
            $table->dropForeign(['management_allowance_id']);
            $table->dropIndex('mgt_batches_allowance_year_month_idx');
            $table->dropColumn('management_allowance_id');
        });
    }
};

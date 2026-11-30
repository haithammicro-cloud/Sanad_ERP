<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('loans') && ! Schema::hasColumn('loans', 'deleted_at')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('loan_installments') && ! Schema::hasColumn('loan_installments', 'deleted_at')) {
            Schema::table('loan_installments', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('loan_installments') && Schema::hasColumn('loan_installments', 'deleted_at')) {
            Schema::table('loan_installments', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('loans') && Schema::hasColumn('loans', 'deleted_at')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};

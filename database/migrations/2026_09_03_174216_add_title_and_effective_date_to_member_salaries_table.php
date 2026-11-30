<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_salaries', function (Blueprint $table) {
            if (! Schema::hasColumn('member_salaries', 'title')) {
                $table->string('title', 150)->nullable()->after('member_id');
            }
            if (! Schema::hasColumn('member_salaries', 'salary_date')) {
                $table->date('salary_date')->nullable()->after('basic_salary');
            }
            if (! Schema::hasColumn('member_salaries', 'effective_date')) {
                $table->date('effective_date')->nullable()->after('salary_date');
            }
            if (! Schema::hasColumn('member_salaries', 'notes')) {
                $table->text('notes')->nullable()->after('reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('member_salaries', function (Blueprint $table) {
            foreach (['title', 'salary_date', 'effective_date', 'notes'] as $column) {
                if (Schema::hasColumn('member_salaries', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_updates', function (Blueprint $table) {
            if (Schema::hasColumn('salary_updates', 'name')) {
                $table->string('name')->nullable()->change();
            }
            if (! Schema::hasColumn('salary_updates', 'title')) {
                $table->string('title')->nullable()->after('id');
            }
            if (! Schema::hasColumn('salary_updates', 'salary_date')) {
                $table->date('salary_date')->nullable()->after('title');
            }
            if (! Schema::hasColumn('salary_updates', 'total_members')) {
                $table->integer('total_members')->default(0)->after('effective_date');
            }
            if (! Schema::hasColumn('salary_updates', 'avg_salary')) {
                $table->decimal('avg_salary', 15, 2)->default(0)->after('total_members');
            }
        });
    }

    public function down(): void
    {
        Schema::table('salary_updates', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['title', 'salary_date', 'total_members', 'avg_salary'] as $col) {
                if (Schema::hasColumn('salary_updates', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};

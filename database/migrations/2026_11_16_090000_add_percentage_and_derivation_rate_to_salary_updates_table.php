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
        Schema::table('salary_updates', function (Blueprint $table) {
            if (! Schema::hasColumn('salary_updates', 'percentage')) {
                $table->decimal('percentage', 8, 4)->nullable()->after('title');
            }
            if (! Schema::hasColumn('salary_updates', 'derivation_rate')) {
                $table->decimal('derivation_rate', 8, 4)->nullable()->after('percentage');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salary_updates', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('salary_updates', 'derivation_rate')) {
                $cols[] = 'derivation_rate';
            }
            if (Schema::hasColumn('salary_updates', 'percentage')) {
                $cols[] = 'percentage';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

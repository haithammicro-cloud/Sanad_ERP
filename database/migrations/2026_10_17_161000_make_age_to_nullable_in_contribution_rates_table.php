<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->integer('age_to')->nullable()->change();
        });

        // تحديث الفئة العمرية الأخيرة لتكون مفتوحة السن (age_to = null)
        DB::table('contribution_rates')
            ->where('age_category', 'like', '%50%')
            ->update(['age_to' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('contribution_rates')
            ->whereNull('age_to')
            ->update(['age_to' => 70]);

        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->integer('age_to')->nullable(false)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_unpaid_leaves', function (Blueprint $table) {
            $table->json('periods_breakdown')->nullable()->after('months_count')->comment('تفصيل فترات الإجازة وتدرج الأجور لكل فترة');
        });
    }

    public function down(): void
    {
        Schema::table('member_unpaid_leaves', function (Blueprint $table) {
            $table->dropColumn('periods_breakdown');
        });
    }
};

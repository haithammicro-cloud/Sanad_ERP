<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fund_profiles', function (Blueprint $table) {
            $table->boolean('is_configured')->default(false)->after('is_active')->comment('محدد هل تم ضبط وتهيئة بيانات الصندوق واعتمادها رسمياً أم أنها بيانات افتراضية');
        });
    }

    public function down(): void
    {
        Schema::table('fund_profiles', function (Blueprint $table) {
            $table->dropColumn('is_configured');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_career_movements', function (Blueprint $table) {
            $table->decimal('contribution_percentage', 5, 2)->nullable()->after('destination_entity')
                ->comment('نسبة الخصم / الاستقطاع الشهري المطبقة خلال هذه المرحلة');
            $table->string('financial_impact_type', 50)->nullable()->default('normal_member_share')->after('contribution_percentage')
                ->comment('نوع الأثر المالي: normal_member_share, full_share, custom_rate, exempt');
        });
    }

    public function down(): void
    {
        Schema::table('member_career_movements', function (Blueprint $table) {
            $table->dropColumn(['contribution_percentage', 'financial_impact_type']);
        });
    }
};

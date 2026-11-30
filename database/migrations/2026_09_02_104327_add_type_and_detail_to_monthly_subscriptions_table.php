<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_subscriptions', function (Blueprint $table) {
            $table->foreignId('subscription_type_id')->nullable()->constrained('subscription_types')->nullOnDelete();
            $table->foreignId('subscription_detail_id')->nullable()->constrained('subscription_details')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('monthly_subscriptions', function (Blueprint $table) {
            $table->dropForeign(['subscription_type_id']);
            $table->dropForeign(['subscription_detail_id']);
            $table->dropColumn(['subscription_type_id', 'subscription_detail_id']);
        });
    }
};

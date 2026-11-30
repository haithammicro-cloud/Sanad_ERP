<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_types', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
        });

        Schema::table('subscription_details', function (Blueprint $table) {
            $table->string('name_en')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_types', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });

        Schema::table('subscription_details', function (Blueprint $table) {
            $table->dropColumn('name_en');
        });
    }
};

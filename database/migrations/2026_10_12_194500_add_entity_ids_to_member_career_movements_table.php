<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_career_movements', function (Blueprint $table) {
            $table->foreignId('from_entity_id')->nullable()->after('destination_entity')->constrained('entities')->nullOnDelete();
            $table->foreignId('to_entity_id')->nullable()->after('from_entity_id')->constrained('entities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('member_career_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('from_entity_id');
            $table->dropConstrainedForeignId('to_entity_id');
        });
    }
};

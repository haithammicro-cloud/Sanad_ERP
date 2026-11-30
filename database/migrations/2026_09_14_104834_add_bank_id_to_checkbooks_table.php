<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkbooks', function (Blueprint $table) {
            if (! Schema::hasColumn('checkbooks', 'bank_id')) {
                $table->foreignId('bank_id')->nullable()->constrained('banks')->onDelete('cascade');
            }
            if (! Schema::hasColumn('checkbooks', 'start_check_number')) {
                $table->string('start_check_number')->nullable();
            }
            if (! Schema::hasColumn('checkbooks', 'end_check_number')) {
                $table->string('end_check_number')->nullable();
            }
            if (! Schema::hasColumn('checkbooks', 'total_checks')) {
                $table->integer('total_checks')->default(0);
            }
            if (! Schema::hasColumn('checkbooks', 'status')) {
                $table->string('status')->default('active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('checkbooks', function (Blueprint $table) {
            $table->dropForeign(['bank_id']);
            $table->dropColumn(['bank_id', 'start_check_number', 'end_check_number', 'total_checks', 'status']);
        });
    }
};

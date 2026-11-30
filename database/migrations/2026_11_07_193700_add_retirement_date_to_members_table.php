<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('members', 'retirement_date')) {
            Schema::table('members', function (Blueprint $table) {
                $table->date('retirement_date')->nullable()->after('birth_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('members', 'retirement_date')) {
            Schema::table('members', function (Blueprint $table) {
                $table->dropColumn('retirement_date');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // إضافة كود الموظف إذا لم يكن موجوداً
            if (! Schema::hasColumn('members', 'code')) {
                $table->string('code', 50)->nullable()->unique()->after('id');
            }
            // إضافة الرقم القومي إذا لم يكن موجوداً
            if (! Schema::hasColumn('members', 'national_id')) {
                $table->string('national_id', 14)->nullable()->unique()->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (Schema::hasColumn('members', 'code')) {
                $table->dropColumn('code');
            }
            if (Schema::hasColumn('members', 'national_id')) {
                $table->dropColumn('national_id');
            }
        });
    }
};

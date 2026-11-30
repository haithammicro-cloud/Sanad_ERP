<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branding_identities', function (Blueprint $table) {
            // إضافة عمود التفعيل إذا لم يكن موجوداً
            if (! Schema::hasColumn('branding_identities', 'is_active')) {
                $table->boolean('is_active')->default(false)->after('id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branding_identities', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};

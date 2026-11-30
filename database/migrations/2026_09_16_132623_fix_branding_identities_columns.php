<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branding_identities', function (Blueprint $table) {
            // إضافة عمود name إذا لم يكن موجوداً
            if (! Schema::hasColumn('branding_identities', 'name')) {
                $table->string('name')->nullable()->after('id');
            }
            // التأكد من وجود الأعمدة الأساسية الأخرى
            if (! Schema::hasColumn('branding_identities', 'company_title')) {
                $table->string('company_title')->nullable();
            }
            if (! Schema::hasColumn('branding_identities', 'primary_color')) {
                $table->string('primary_color')->nullable();
            }
            if (! Schema::hasColumn('branding_identities', 'secondary_color')) {
                $table->string('secondary_color')->nullable();
            }
            if (! Schema::hasColumn('branding_identities', 'footer_text')) {
                $table->text('footer_text')->nullable();
            }
            if (! Schema::hasColumn('branding_identities', 'logo_path')) {
                $table->string('logo_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        // لا داعي لحذف الأعمدة لتجنب فقدان البيانات
    }
};

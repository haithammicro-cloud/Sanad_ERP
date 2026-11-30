<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // في بيئة اختبارات SQLite في الذاكرة: تفريغ الجدول فقط لتفادي كسر تحقق المفاتيح الأجنبية الهيكلية لـ SQLite
            if (Schema::hasTable('branding_identities')) {
                DB::table('branding_identities')->truncate();
            }
        } else {
            // في البيئة الفعلية (MySQL): إسقاط القيد والعمود ثم حذف الجدول نهائياً
            if (Schema::hasTable('themes') && Schema::hasColumn('themes', 'branding_identity_id')) {
                Schema::table('themes', function (Blueprint $table) {
                    $table->dropForeign(['branding_identity_id']);
                    $table->dropColumn('branding_identity_id');
                });
            }

            Schema::dropIfExists('branding_identities');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('branding_identities')) {
            Schema::create('branding_identities', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('company_title')->nullable();
                $table->string('primary_color')->nullable();
                $table->string('secondary_color')->nullable();
                $table->string('logo_path')->nullable();
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }

        if (DB::getDriverName() !== 'sqlite') {
            if (Schema::hasTable('themes') && ! Schema::hasColumn('themes', 'branding_identity_id')) {
                Schema::table('themes', function (Blueprint $table) {
                    $table->foreignId('branding_identity_id')->nullable()->constrained('branding_identities')->nullOnDelete();
                });
            }
        }
    }
};

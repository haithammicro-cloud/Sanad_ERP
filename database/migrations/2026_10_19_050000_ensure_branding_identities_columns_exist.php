<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('branding_identities')) {
            Schema::table('branding_identities', function (Blueprint $table) {
                if (! Schema::hasColumn('branding_identities', 'name')) {
                    $table->string('name')->nullable()->after('id');
                }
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op to prevent data loss
    }
};

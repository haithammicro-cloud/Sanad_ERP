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
        Schema::create('report_fields', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // e.g. member.national_id
            $table->string('label_ar');
            $table->string('domain', 50)->index(); // member | loan | subscription | claim | investment | accounting | meeting | complaint | lawsuit
            $table->string('source_type', 30)->default('column'); // column | computed | projected
            $table->string('source_ref'); // actual column or resolver method name
            $table->string('data_type', 30)->default('string'); // string | date | money | percent | enum | boolean | integer
            $table->string('sensitivity', 30)->default('internal'); // public | internal | restricted
            $table->json('allowed_aggregates')->nullable(); // [sum, avg, count, min, max]
            $table->json('allowed_filter_ops')->nullable(); // [eq, ne, range, in, contains]
            $table->json('relation_path')->nullable(); // e.g. ["member"] or ["loans"]
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_fields');
    }
};

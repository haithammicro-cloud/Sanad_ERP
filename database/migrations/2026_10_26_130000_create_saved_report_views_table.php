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
        Schema::create('saved_report_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name')->comment('اسم القالب المحفوظ');
            $table->json('query_spec')->comment('مواصفة الاستعلام بتنسيق JSON');
            $table->string('domain', 50)->default('general')->comment('المجال الرئيسي للتقرير');
            $table->boolean('is_shared')->default(false)->comment('هل القالب متاح ومشارك للمستخدمين المصرح لهم؟');
            $table->timestamps();

            $table->index('user_id', 'idx_saved_rep_user');
            $table->index('is_shared', 'idx_saved_rep_shared');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saved_report_views');
    }
};

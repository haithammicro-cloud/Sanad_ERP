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
        Schema::create('regulatory_reports', function (Blueprint $table) {
            $table->id();
            $table->string('form_code', 30)->comment('كود النموذج: form_2 أو form_6');
            $table->unsignedInteger('year')->comment('السنة المالية المستهدفة');
            $table->string('title')->comment('عنوان التقرير أو المذكرة الرقابية');
            $table->json('payload')->comment('بيانات ومدخلات النموذج التفاعلية بتنسيق JSON');
            $table->string('status', 30)->default('draft')->comment('حالة النموذج: draft أو submitted أو approved');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['form_code', 'year'], 'idx_reg_form_year');
            $table->index('status', 'idx_reg_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('regulatory_reports');
    }
};

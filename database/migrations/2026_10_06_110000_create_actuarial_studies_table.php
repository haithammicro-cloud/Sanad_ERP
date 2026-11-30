<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actuarial_studies', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('study_number')->unique(); // 1 إلى 14
            $table->string('study_name'); // اسم الدراسة / اللائحة
            $table->date('effective_from'); // تاريخ بدء سريان الميزة
            $table->date('effective_to')->nullable(); // تاريخ انتهاء السريان (null للإصدار الساري حالياً)

            // معاملات الميزة في تاريخ سريان الدراسة
            $table->decimal('actual_service_factor', 4, 2)->default(1.50); // معامل سنة الاشتراك الفعلي (شهور)
            $table->decimal('credited_service_factor', 4, 2)->default(0.20); // معامل سنة المدة الاعتبارية (شهور)

            // الأجر المحسوب عليه الميزة
            $table->string('salary_type')->default('functional'); // basic (أساسي) أو functional (وظيفي)
            $table->date('reference_salary_date')->nullable(); // تاريخ المرتب المحسوب عليه الميزة
            $table->string('salary_description')->nullable(); // وصف الأجر (بدون ضم علاوة، ضم 5 علاوات، ...)

            // التصعيد والزيادة السنوية للمرتب
            $table->decimal('annual_escalation_rate', 4, 2)->default(0.00); // نسبة الزيادة السنوية (مثال 3% أو 3.5%)
            $table->date('escalation_start_date')->nullable(); // تاريخ بدء سريان الزيادة السنوية للأجر

            // قواعد الاستقالة
            $table->string('resignation_refund_type')->default('contributions_percentage'); // contributions_percentage أو salary_percentage
            $table->decimal('resignation_refund_percentage', 5, 2)->default(80.00); // 60%, 50%, 85%, 100%, 80%

            // حدود المزايا الأخرى
            $table->unsignedInteger('min_death_disability_months')->default(10); // حد أدنى للوفاة والعجز بالشهور
            $table->text('notes')->nullable(); // ملاحظات الشروط والخصم
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actuarial_studies');
    }
};

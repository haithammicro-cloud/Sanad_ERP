<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('benefit_types', function (Blueprint $table) {
            $table->id();
            // 1. هوية الميزة
            $table->string('name');
            $table->string('code');
            $table->string('calculation_method'); // الدالة البرمجية المسئولة عن الحساب

            // 2. النطاق الزمني للائحة (Temporal Data)
            $table->date('effective_from');
            $table->date('effective_to')->nullable(); // Null تعني سارية حتى الآن

            // 3. الثوابت المالية المرتبطة بهذه اللائحة حصرياً (Financial Constants)
            $table->decimal('actual_service_factor', 8, 2)->nullable()->comment('معامل سنوات الاشتراك الفعلي (مثال: 1.5)');
            $table->decimal('previous_service_factor', 8, 2)->nullable()->comment('معامل سنوات الخدمة السابقة (مثال: 0.2)');
            $table->integer('min_months_limit')->nullable()->comment('الحد الأدنى بالشهور (مثال: 10 للوفاة)');
            $table->decimal('percentage_of_other_benefit', 5, 2)->nullable()->comment('نسبة من ميزة أخرى (مثال: 50 للعجز الجزئي)');
            $table->decimal('refund_percentage', 5, 2)->nullable()->comment('نسبة الاسترداد (مثال: 80 للاستقالة)');
            $table->integer('min_years_threshold')->nullable()->comment('الحد الأدنى للسنوات (مثال: 5)');

            // 4. الرقابة والحالة
            $table->boolean('requires_committee_approval')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('benefit_types');
    }
};

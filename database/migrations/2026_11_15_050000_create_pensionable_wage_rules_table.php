<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pensionable_wage_rules')) {
            Schema::create('pensionable_wage_rules', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('code', 50)->unique();
                $table->string('calculation_method', 50)->default('latest_effective');
                // طرق الحساب: latest_effective, average_months, average_years, actuarial_study_escalated, highest_historical
                $table->unsignedInteger('months_count')->nullable(); // عدد الأشهر في حال المتوسط الشهري (مثل 12, 24, 36)
                $table->unsignedInteger('years_count')->nullable();  // عدد السنوات في حال المتوسط السنوي (مثل 2, 3, 5)
                $table->decimal('cap_amount', 15, 2)->nullable();    // سقف الحد الأقصى للأجر المحسوب اكتوارياً
                $table->decimal('min_amount', 15, 2)->nullable();    // الحد الأدنى للأجر المعتمد
                $table->decimal('max_annual_growth_cap_pct', 8, 4)->nullable(); // سقف أقصى نسبة زيادة سنوية مسموح بها
                $table->foreignId('bylaw_version_id')->nullable()->constrained('bylaw_versions')->nullOnDelete();
                $table->date('approval_date')->nullable();
                $table->string('decision_number', 150)->nullable();
                $table->string('legal_reference', 255)->nullable();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->json('extra_parameters')->nullable(); // معاملات مرنة إضافية للمعادلات المخصصة
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('effective_from');
                $table->index(['effective_from', 'effective_to']);
                $table->index('is_active');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pensionable_wage_rules');
    }
};

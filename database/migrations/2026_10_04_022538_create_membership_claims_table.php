<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_claims', function (Blueprint $table) {
            $table->id();

            // التوثيق المرجعي
            $table->string('claim_number')->unique()->comment('رقم المطالبة المرجعي CLM-YYYY-XXXX');

            // البيانات الشخصية والإدارية (كافة الحقول)
            $table->string('national_id', 14)->index();
            $table->string('name');
            $table->string('employee_id')->nullable();
            $table->string('organization')->nullable();
            $table->string('department')->nullable();
            $table->string('section')->nullable();
            $table->string('job_title')->nullable();
            $table->boolean('is_seconded')->default(0);
            $table->date('hiring_date')->nullable();
            $table->date('join_date')->nullable(); // تاريخ طلب الانضمام المستهدف
            $table->date('note_date')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('basic_salary', 10, 2);

            // البيانات الاكتوارية
            $table->date('birth_date')->nullable();
            $table->date('retirement_date')->nullable();
            $table->integer('age_years')->nullable();
            $table->integer('remaining_years')->nullable();
            $table->boolean('is_founder')->default(0);

            // التفصيل المالي
            $table->decimal('fixed_fee_months', 8, 2)->default(0.5);
            $table->decimal('multiplier', 8, 2)->default(0);
            $table->decimal('base_fee', 10, 2)->default(0);
            $table->decimal('variable_fee', 10, 2)->default(0);
            $table->decimal('total_fee', 10, 2)->default(0);

            // حالة المطالبة ومسؤول الإصدار
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending')->comment('حالة السداد');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_claims');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_operators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('name'); // اسم الموظف / القائم على الإدارة
            $table->string('national_id', 14); // الرقم القومي (14 رقم)
            $table->string('work_nature'); // طبيعة العمل (مدير تنفيذي، مدير مالي، مراجع، باحث، ...)
            $table->text('authorities')->nullable(); // الصلاحيات والمسؤوليات
            $table->string('employment_type', 100)->default('ندب من الهيئة'); // طبيعة التكليف (ندب من الهيئة، تعاقد مباشر، إعارة، ...)
            $table->date('start_date'); // تاريخ بداية العمل بالصندوق
            $table->date('end_date')->nullable(); // تاريخ نهاية العمل بالصندوق
            $table->boolean('is_active')->default(true); // على رأس العمل حالياً
            $table->string('phone', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('notes')->nullable(); // ملاحظات إدارية
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('national_id');
            $table->index('is_active');
            $table->index('start_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_operators');
    }
};

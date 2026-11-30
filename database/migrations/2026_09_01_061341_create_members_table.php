<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('national_id', 14)->unique(); // المفتاح الرئيسي الفريد لعدم التكرار
            $table->string('employee_id')->nullable(); // رقم الموظف بالجهة الرئيسية
            $table->string('name'); // اسم الموظف
            $table->string('department')->nullable(); // الإدارة
            $table->string('section')->nullable(); // القسم
            $table->date('hiring_date')->nullable(); // تاريخ التعيين
            $table->date('join_date')->nullable(); // تاريخ الاشتراك بالصندوق
            $table->date('birth_date')->nullable(); // تاريخ الميلاد
            $table->boolean('is_founder')->default(false); // عضو مؤسس (بين 01/06/1994 و 01/09/1994)
            $table->string('gender')->nullable(); // النوع (يُستنتج من الرقم القومي)
            $table->decimal('basic_salary', 10, 2)->default(0); // الأجر الوظيفي
            $table->boolean('is_seconded')->default(false); // منتدب بالجهة
            $table->string('organization')->nullable(); // الجهة
            $table->string('job_title')->nullable(); // الوظيفة
            $table->text('notes')->nullable(); // ملاحظات
            $table->date('note_date')->nullable(); // تاريخ الملاحظة
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};

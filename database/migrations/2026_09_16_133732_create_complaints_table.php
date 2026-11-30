<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete(); // العضو مقدم الشكوى (إن وجد)
            $table->string('complainant_name')->nullable(); // اسم المشتكي إن لم يكن عضواً مسجلاً
            $table->string('subject'); // موضوع الشكوى
            $table->text('details'); // تفاصيل الشكوى
            $table->date('submission_date'); // تاريخ تقديم الشكوى
            $table->enum('status', ['new', 'under_investigation', 'resolved', 'closed'])->default('new'); // حالة الشكوى
            $table->text('resolution_notes')->nullable(); // نتائج التحقيق أو الحل
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};

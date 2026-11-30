<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lawsuits', function (Blueprint $table) {
            $table->id();
            $table->string('case_number'); // رقم الدعوى / القضية
            $table->string('court_name'); // اسم المحكمة (مثلاً: محكمة القضاء الإداري)
            $table->string('plaintiff'); // المدعي
            $table->string('defendant'); // المدعى عليه
            $table->string('subject'); // موضوع الدعوى باختصار
            $table->date('filing_date'); // تاريخ رفع الدعوى
            $table->date('next_session_date')->nullable(); // تاريخ الجلسة القادمة
            $table->enum('status', ['active', 'postponed', 'judged', 'appealed'])->default('active'); // حالة الدعوى
            $table->text('ruling_details')->nullable(); // منطوق الحكم أو القرارات الصادرة
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lawsuits');
    }
};

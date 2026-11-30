<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_minutes', function (Blueprint $table) {
            $table->id();
            $table->enum('meeting_type', ['board', 'general_assembly'])->default('board'); // نوع الاجتماع (مجلس إدارة / جمعية عمومية)
            $table->string('session_number'); // رقم الجلسة
            $table->date('meeting_date'); // تاريخ الانعقاد
            $table->string('location')->nullable(); // مكان الانعقاد
            $table->text('agenda')->nullable(); // جدول الأعمال
            $table->text('decisions'); // القرارات والتوصيات
            $table->enum('status', ['draft', 'approved', 'published'])->default('draft'); // حالة المحضر
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_minutes');
    }
};

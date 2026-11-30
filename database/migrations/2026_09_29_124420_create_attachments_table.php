<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            // علاقة متعددة الأشكال (Polymorphic Relation)
            $table->string('attachable_type');
            $table->unsignedBigInteger('attachable_id');

            $table->string('title')->nullable();          // وصف المستند: إيصال سداد / أمر دفع / تقرير طبي
            $table->string('file_path');                  // مسار التخزين الداخلي المحمي
            $table->string('file_name');                  // اسم الملف الأصلي
            $table->string('mime_type')->nullable();       // نوع الملف (PDF, Image, etc.)
            $table->unsignedBigInteger('file_size')->default(0); // حجم الملف بالبايت

            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // فهرسة سريعة للبحث
            $table->index(['attachable_type', 'attachable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};

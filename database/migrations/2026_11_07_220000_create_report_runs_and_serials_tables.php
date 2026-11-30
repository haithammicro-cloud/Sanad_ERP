<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تشييد جداول سجل تشغيل التقارير والعداد التسلسلي المقفول
     */
    public function up(): void
    {
        if (! Schema::hasTable('report_serials')) {
            Schema::create('report_serials', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year')->unique()->comment('سنة التقرير المالية');
                $table->unsignedInteger('last_no')->default(0)->comment('آخر رقم تسلسلي تم إصداره');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('report_runs')) {
            Schema::create('report_runs', function (Blueprint $table) {
                $table->id();
                $table->string('serial_no', 50)->nullable()->unique()->comment('الرقم المسلسل المعتمد للتقارير الرسمية RPT-YYYY-NNNNNN');
                $table->string('report_key', 100)->index()->comment('معرف التقرير');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('المستخدم الذي أصدر التقرير');
                $table->json('filters')->nullable()->comment('الفلاتر المطبقة وقت الاستخراج');
                $table->string('format', 20)->default('html')->comment('صيغة الاستخراج: html, pdf, xlsx, csv');
                $table->string('status', 20)->default('done')->comment('حالة التشغيل: queued, running, done, failed');
                $table->unsignedInteger('rows_count')->nullable()->comment('عدد الصفوف المستخرجة');
                $table->unsignedInteger('duration_ms')->nullable()->comment('زمن التنفيذ بالمللي ثانية');
                $table->string('file_path')->nullable()->comment('مسار الملف المحفوظ بالقرص إن وُجد');
                $table->text('error')->nullable()->comment('رسالة الخطأ عند الفشل');
                $table->string('ip', 45)->nullable()->comment('عنوان IP لمصدر الطلب');
                $table->timestamp('finished_at')->nullable()->comment('وقت اكتمال التوليد');
                $table->timestamps();
            });
        }
    }

    /**
     * تراجع
     */
    public function down(): void
    {
        Schema::dropIfExists('report_runs');
        Schema::dropIfExists('report_serials');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('data_migration_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 30)->unique()->comment('كود الدفعة الفريد');
            $table->string('migration_type', 30)->comment('نوع الاستيراد: members, salaries, subscriptions, loans');
            $table->string('original_filename')->comment('اسم الملف الأصلي المرفوع');
            $table->unsignedInteger('total_rows')->default(0)->comment('إجمالي عدد الصفوف المقروءة');
            $table->unsignedInteger('valid_rows')->default(0)->comment('الصفوف السليمة الجاهزة للترحيل');
            $table->unsignedInteger('invalid_rows')->default(0)->comment('الصفوف التي تحوي أخطاء مانعة');
            $table->unsignedInteger('warning_rows')->default(0)->comment('صفوف تحوي تحذيرات غير مانعة');
            $table->string('status', 30)->default('validated')->comment('حالة الدفعة: validated, partially_committed, committed, cancelled');
            $table->json('parameters')->nullable()->comment('معاملات الترحيل المحددة من الواجهة');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->comment('المستخدم القائم بالرفع');
            $table->timestamp('committed_at')->nullable()->comment('تاريخ ووقت الاعتماد النهائي');
            $table->timestamps();

            $table->index('migration_type', 'idx_mig_batch_type');
            $table->index('status', 'idx_mig_batch_status');
        });

        Schema::create('data_migration_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('data_migration_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_index')->comment('رقم السطر في ملف الإكسيل الأصلي');
            $table->string('national_id', 14)->nullable()->index()->comment('الرقم القومي للعضو');
            $table->json('raw_data')->comment('البيانات الخام كما قرئت من الملف');
            $table->json('parsed_data')->nullable()->comment('البيانات المعالجة والمطهرة');
            $table->string('validation_status', 20)->default('valid')->comment('حالة السطر: valid, warning, error');
            $table->json('validation_messages')->nullable()->comment('قائمة الأخطاء والتحذيرات بالعربية');
            $table->boolean('is_committed')->default(false)->comment('هل تم ترحيل السطر للإنتاج؟');
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();

            $table->index(['batch_id', 'validation_status'], 'idx_mig_row_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_migration_rows');
        Schema::dropIfExists('data_migration_batches');
    }
};

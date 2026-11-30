<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * سجل الإصدارات — يمنحك Rollback كامل.
     * كل حفظ للسمة = صف جديد هنا يحمل نسخة كاملة من tokens.
     */
    public function up(): void
    {
        Schema::create('theme_versions', function (Blueprint $table) {
            $table->id();

            // السمة الأم — تُحذف معها كل إصداراتها
            $table->foreignId('theme_id')
                ->constrained('themes')
                ->cascadeOnDelete();

            // من قام بالتعديل (اختياري)
            // nullOnDelete: لو حُذف المستخدم، تبقى الإصدارات للأرشيف
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // لقطة كاملة لـ tokens في لحظة الحفظ
            $table->json('snapshot');

            // ملاحظة توضيحية: "تعديل الألوان"، "Rollback إلى #12"...
            $table->string('note')->nullable();

            $table->timestamps();

            // لتسريع: "أحدث إصدارات هذه السمة"
            $table->index(['theme_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_versions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * جدول السمات — قلب النظام.
     * كل صف يمثّل "لغة تصميم" كاملة (Brutalist, Glass, Terminal...).
     */
    public function up(): void
    {
        Schema::create('themes', function (Blueprint $table) {
            // ★ المفتاح الأساسي أولًا
            $table->id();

            // ★ ربط اختياري بهوية علامة معيّنة.
            // أُزيل ->after('id') لأنه غير صالح في CREATE TABLE.
            // الترتيب يأتي تلقائيًا من ترتيب التعريف هنا.
            $table->foreignId('branding_identity_id')
                ->nullable()
                ->constrained('branding_identities')
                ->nullOnDelete();

            // معرّف نصي آمن للاستخدام في الرابط: /theme/brutalist.css
            $table->string('slug')->unique();

            // الاسم المعروض في بطاقة السمة
            $table->string('name');

            // التصنيف: editorial / tech / minimal / luxury / custom
            $table->string('family')->default('custom');

            // وصف قصير يظهر للمستخدم
            $table->text('description')->nullable();

            // true = سمة جاهزة مضمّنة في الكود، false = أنشأها المستخدم
            $table->boolean('is_system')->default(false);

            // هل السمة متاحة للاختيار في الواجهة؟
            $table->boolean('is_active')->default(true);

            // هل هي السمة الافتراضية للنظام؟ (واحدة فقط)
            $table->boolean('is_default')->default(false);

            // ★ قلب السمة: كل قيم التصميم بصيغة JSON
            $table->json('tokens');

            // بيانات إضافية: tags, dark_mode, thumbnails...
            $table->json('meta')->nullable();

            // صورة مصغّرة اختيارية
            $table->string('preview_image')->nullable();

            // للترتيب في شبكة العرض
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            // فهارس لتسريع الاستعلامات الشائعة
            $table->index(['is_active', 'sort_order']);
            $table->index('is_default');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('themes');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تعيين السمات — يسمح لكل عضو/فريق/مستخدم بسمة مختلفة.
     * علاقة polymorphic: assignable_type + assignable_id
     */
    public function up(): void
    {
        Schema::create('theme_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('theme_id')
                ->constrained('themes')
                ->cascadeOnDelete();

            // Morphs ينشئ عمودين تلقائيًا:
            //   assignable_type (VARCHAR) → اسم الموديل
            //   assignable_id   (BIGINT)  → معرّفه
            // مثال: ('App\Models\Member', 42)  أو  ('App\Models\User', 7)
            $table->morphs('assignable');

            $table->timestamps();

            // منع تكرار التعيين لنفس الكيان بنفس السمة
            $table->unique(
                ['theme_id', 'assignable_type', 'assignable_id'],
                'theme_assignments_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_assignments');
    }
};

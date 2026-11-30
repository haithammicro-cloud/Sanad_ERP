<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('board_members', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم العضو
            $table->string('position'); // المنصب
            $table->json('permissions')->nullable(); // الصلاحيات
            $table->date('start_date'); // تاريخ بداية المنصب
            $table->date('end_date')->nullable(); // تاريخ النهاية
            $table->boolean('is_active')->default(true); // حالة العضوية
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_members');
    }
};

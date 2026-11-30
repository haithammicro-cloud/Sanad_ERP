<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key'); // تم إزالة unique لتسمح بالتكرار التاريخي
            $table->text('value')->nullable();
            $table->string('display_name');
            $table->string('type')->default('text');
            $table->date('effective_from'); // تاريخ بداية السريان
            $table->date('effective_to')->nullable(); // تاريخ النهاية (فارغ = ساري حالياً)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

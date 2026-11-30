<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');
            $table->decimal('basic_salary', 10, 2); // الأجر الوظيفي في هذه الفترة
            $table->date('effective_from'); // تاريخ بداية السريان
            $table->date('effective_to')->nullable(); // تاريخ نهاية السريان (إذا انتهى أو تم تعديله)
            $table->string('reason')->nullable(); // سبب التعديل (علاوة دورية يوليو، استثناء أبريل، تعيين، إلخ)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_salaries');
    }
};

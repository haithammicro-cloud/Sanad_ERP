<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->date('date'); // تاريخ القيد
            $table->string('description'); // بيان القيد
            $table->string('reference_type')->nullable(); // نوع الحركة المرتبطة
            $table->unsignedBigInteger('reference_id')->nullable(); // رقم الحركة المرتبطة
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('journal_entries');
    }
};

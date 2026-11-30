<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('report_signatures', function (Blueprint $table) {
            $table->id();
            $table->string('role');       // المسمى الوظيفي (مثل: المدير / الاعتماد)
            $table->string('title')->nullable(); // اللقب (مثل: دكتور /)
            $table->string('name')->nullable();  // الاسم (مثل: طارق عبد العزيز)
            $table->integer('sort_order')->default(0); // ترتيب التوقيع من اليمين لليسار
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('report_signatures');
    }
};

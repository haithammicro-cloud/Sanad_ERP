<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('membership_fees', function (Blueprint $table) {
            $table->id();
            $table->integer('age')->comment('سن الاشتراك');
            $table->integer('remaining_years')->comment('المدة المتبقية على بلوغ سن التقاعد');
            $table->decimal('multiplier_months', 8, 2)->comment('رسوم العضوية كمضاعف للأجر بالشهور');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('membership_fees');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('secondment_rates')) {
            Schema::create('secondment_rates', function (Blueprint $table) {
                $table->id();
                $table->string('age_category');
                $table->decimal('member_share', 5, 2);
                $table->decimal('total_rate', 5, 2);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('secondment_rates');
    }
};

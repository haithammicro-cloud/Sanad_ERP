<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('financial_setting_archives', function (Blueprint $table) {
            $table->id();
            $table->string('batch_title')->comment('مسمى الإصدار الاكتواري');
            $table->date('effective_date')->comment('تاريخ سريان الإصدار');
            $table->decimal('mass_exit_threshold_percentage', 5, 2)->comment('عتبة الخروج الجماعي');
            $table->integer('loan_max_months')->comment('الحد الأقصى لمدة القرض');
            $table->decimal('loan_delay_penalty_percentage', 5, 2)->comment('غرامة تأخير القسط');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('financial_setting_archives');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->string('check_number')->nullable()->after('status')->comment('رقم الشيك المصدر');
            $table->date('check_issue_date')->nullable()->after('check_number')->comment('تاريخ تحرير الشيك');
            $table->date('check_delivery_date')->nullable()->after('check_issue_date')->comment('تاريخ تسليم الشيك للعضو');
            $table->date('check_cashing_date')->nullable()->after('check_delivery_date')->comment('تاريخ صرف الشيك الفعلي من البنك');
        });
    }

    public function down()
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn([
                'check_number',
                'check_issue_date',
                'check_delivery_date',
                'check_cashing_date',
            ]);
        });
    }
};

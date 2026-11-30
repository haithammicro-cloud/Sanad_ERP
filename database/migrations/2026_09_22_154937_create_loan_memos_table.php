<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1. إنشاء جدول المذكرات المجمعة
        Schema::create('loan_memos', function (Blueprint $table) {
            $table->id();
            $table->string('serial_number')->unique()->comment('السيريال الشهري للمذكرة'); // مثال: 2026-09-001
            $table->date('memo_date')->comment('تاريخ المذكرة');
            $table->enum('status', ['draft', 'approved', 'rejected'])->default('draft')->comment('حالة المذكرة');
            $table->text('notes')->nullable()->comment('ملاحظات المذكرة');
            $table->timestamps();
        });

        // 2. ربط القروض بالمذكرة
        Schema::table('loans', function (Blueprint $table) {
            $table->unsignedBigInteger('loan_memo_id')->nullable()->after('id')->comment('معرف المذكرة التابع لها القرض');
            $table->foreign('loan_memo_id')->references('id')->on('loan_memos')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropForeign(['loan_memo_id']);
            $table->dropColumn('loan_memo_id');
        });
        Schema::dropIfExists('loan_memos');
    }
};

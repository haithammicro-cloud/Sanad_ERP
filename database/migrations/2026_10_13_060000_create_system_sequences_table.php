<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('system_sequences')) {
            Schema::create('system_sequences', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique()->comment('معرف العداد مثل vouchers_receipt أو loan_memos');
                $table->string('prefix', 20)->nullable()->comment('البادئة الاختيارية مثل REC أو MEMO');
                $table->unsignedSmallInteger('year')->nullable()->comment('السنة المالية المقترنة لتصفير العداد سنوياً');
                $table->unsignedBigInteger('current_value')->default(0)->comment('القيمة الحالية المقفولة تشاؤمياً');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_sequences');
    }
};

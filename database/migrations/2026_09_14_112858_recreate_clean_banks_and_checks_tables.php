<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. حذف الجداول القديمة تماماً بكل ما تحويه لتنظيف قاعدة البيانات
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('checks');
        Schema::dropIfExists('checkbooks');
        Schema::dropIfExists('banks');
        Schema::enableForeignKeyConstraints();

        // 2. إنشاء جدول البنوك بالهيكل النظيف
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('branch');
            $table->string('account_type');
            $table->string('account_number')->unique();
            $table->string('swift_code')->nullable();
            $table->string('iban')->unique();
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->timestamps();
        });

        // 3. إنشاء جدول دفاتر الشيكات بالهيكل النظيف
        Schema::create('checkbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('banks')->onDelete('cascade');
            $table->string('bank_name');
            $table->string('book_number')->unique();
            $table->string('start_check_number');
            $table->string('end_check_number');
            $table->integer('total_checks');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        // 4. إنشاء جدول الشيكات الفردية بالهيكل النظيف
        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('banks')->onDelete('cascade');
            $table->foreignId('checkbook_id')->constrained('checkbooks')->onDelete('cascade');
            $table->string('check_number');

            $table->decimal('amount', 15, 2)->nullable();
            $table->date('writing_date')->nullable();
            $table->string('beneficiary_name')->nullable();
            $table->date('delivery_date')->nullable();
            $table->date('cashing_date')->nullable();

            $table->string('status')->default('available'); // available, used, cancelled
            $table->nullableMorphs('payable');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('checks');
        Schema::dropIfExists('checkbooks');
        Schema::dropIfExists('banks');
        Schema::enableForeignKeyConstraints();
    }
};

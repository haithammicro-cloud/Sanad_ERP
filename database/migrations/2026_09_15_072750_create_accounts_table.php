<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // كود الحساب
            $table->string('name'); // اسم الحساب
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense']); // نوع الحساب
            $table->unsignedBigInteger('parent_id')->nullable(); // لربط الحسابات الرئيسية والفرعية
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('accounts')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('accounts');
    }
};

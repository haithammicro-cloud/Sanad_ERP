<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // اسم الاستثمار
            $table->enum('type', [
                'bank_deposit',
                'treasury_bills',
                'stocks',
                'real_estate',
                'funds',
                'other',
            ]);
            $table->decimal('capital', 15, 2); // رأس المال المستثمر
            $table->decimal('current_value', 15, 2); // القيمة الحالية
            $table->decimal('annual_return_rate', 5, 2); // العائد السنوي
            $table->date('start_date'); // تاريخ بدء الاستثمار
            $table->date('maturity_date')->nullable(); // الاستحقاق
            $table->string('manager_name')->nullable(); // مدير الاستثمار
            $table->enum('status', ['active', 'matured', 'liquidated'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};

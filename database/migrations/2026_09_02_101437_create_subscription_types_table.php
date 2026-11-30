<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم نوع الاشتراك (مثل: أساسي، إضافي، استثنائي)
            $table->decimal('discount_percentage', 5, 2); // نسبة الخصم الخاصة بهذا النوع
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_types');
    }
};

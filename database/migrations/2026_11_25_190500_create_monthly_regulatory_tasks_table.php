<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('monthly_regulatory_tasks')) {
            Schema::create('monthly_regulatory_tasks', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->string('task_code', 80);
                $table->string('title', 255);
                $table->string('category', 50)->index();
                $table->string('target_entity', 255)->nullable();
                $table->date('due_date')->index();
                $table->string('status', 30)->default('pending')->index();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->string('delivery_reference', 120)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['year', 'month', 'task_code'], 'uniq_regulatory_task_period_code');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_regulatory_tasks');
    }
};

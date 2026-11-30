<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('disbursement_letter_templates')) {
            Schema::create('disbursement_letter_templates', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('category', 60)->index();
                $table->string('name', 200);
                $table->string('title', 255);
                $table->string('addressee', 255)->nullable();
                $table->string('subject_line', 255)->nullable();
                $table->text('preamble_text');
                $table->text('closing_text')->nullable();
                $table->string('default_title', 255);
                $table->string('default_addressee', 255)->nullable();
                $table->string('default_subject_line', 255)->nullable();
                $table->text('default_preamble_text');
                $table->text('default_closing_text')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('disbursement_letter_templates');
    }
};

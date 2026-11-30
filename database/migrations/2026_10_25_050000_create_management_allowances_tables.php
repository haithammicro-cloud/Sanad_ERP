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
        if (! Schema::hasTable('management_allowances')) {
            Schema::create('management_allowances', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('allowance_type')->default('fixed'); // fixed, percentage, formula
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('frequency')->default('monthly'); // monthly, quarterly, annual
                $table->boolean('is_active')->default(true);
                $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->integer('sort_order')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('management_allowance_assignments')) {
            Schema::create('management_allowance_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('management_allowance_id')->constrained('management_allowances')->cascadeOnDelete();
                $table->string('assignable_type');
                $table->unsignedBigInteger('assignable_id');
                $table->decimal('amount_override', 15, 2)->nullable();
                $table->boolean('is_active')->default(true);
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['assignable_type', 'assignable_id'], 'mgt_allowance_assignable_idx');
            });
        }

        if (! Schema::hasTable('management_allowance_batches')) {
            Schema::create('management_allowance_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_number')->unique();
                $table->integer('year');
                $table->integer('month');
                $table->date('payment_date');
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->integer('recipients_count')->default(0);
                $table->json('items_snapshot')->nullable();
                $table->string('status')->default('submitted'); // submitted, approved, paid, cancelled
                $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['year', 'month']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('management_allowance_batches');
        Schema::dropIfExists('management_allowance_assignments');
        Schema::dropIfExists('management_allowances');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 50)->default('computers'); // computers, printers, furniture, vehicles, devices
            $table->date('purchase_date');
            $table->decimal('purchase_cost', 15, 2);
            $table->decimal('depreciation_rate', 5, 2)->default(25.00); // e.g. 25% or 20%
            $table->string('depreciation_method', 50)->default('straight_line'); // straight_line
            $table->decimal('salvage_value', 15, 2)->default(1.00); // 1.00 EGP memorial value
            $table->string('status', 30)->default('in_service'); // in_service, fully_depreciated, disposed, scrapped
            $table->string('location', 100)->nullable();
            $table->string('custodian', 100)->nullable(); // اسم أمين العهدة / الموظف
            $table->string('serial_number', 100)->nullable();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('depreciation_expense_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'status']);
            $table->index('purchase_date');
        });

        Schema::create('fixed_asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained('fixed_assets')->cascadeOnDelete();
            $table->integer('financial_year');
            $table->decimal('opening_book_value', 15, 2);
            $table->decimal('depreciation_amount', 15, 2);
            $table->decimal('accumulated_depreciation', 15, 2);
            $table->decimal('ending_book_value', 15, 2);
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->boolean('is_posted')->default(false);
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['fixed_asset_id', 'financial_year'], 'asset_year_unique');
            $table->index('financial_year');
            $table->index('is_posted');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_asset_depreciations');
        Schema::dropIfExists('fixed_assets');
    }
};

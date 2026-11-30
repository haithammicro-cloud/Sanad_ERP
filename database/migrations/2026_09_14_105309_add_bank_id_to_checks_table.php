<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            if (! Schema::hasColumn('checks', 'bank_id')) {
                $table->foreignId('bank_id')->nullable()->constrained('banks')->onDelete('cascade');
            }
            if (! Schema::hasColumn('checks', 'checkbook_id')) {
                $table->foreignId('checkbook_id')->nullable()->constrained('checkbooks')->onDelete('cascade');
            }
            if (! Schema::hasColumn('checks', 'check_number')) {
                $table->string('check_number')->nullable();
            }
            if (! Schema::hasColumn('checks', 'amount')) {
                $table->decimal('amount', 15, 2)->nullable();
            }
            if (! Schema::hasColumn('checks', 'writing_date')) {
                $table->date('writing_date')->nullable();
            }
            if (! Schema::hasColumn('checks', 'beneficiary_name')) {
                $table->string('beneficiary_name')->nullable();
            }
            if (! Schema::hasColumn('checks', 'delivery_date')) {
                $table->date('delivery_date')->nullable();
            }
            if (! Schema::hasColumn('checks', 'cashing_date')) {
                $table->date('cashing_date')->nullable();
            }
            if (! Schema::hasColumn('checks', 'status')) {
                $table->string('status')->default('available');
            }
        });
    }

    public function down(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            $table->dropColumn([
                'bank_id', 'checkbook_id', 'check_number', 'amount',
                'writing_date', 'beneficiary_name', 'delivery_date',
                'cashing_date', 'status',
            ]);
        });
    }
};

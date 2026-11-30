<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benefit_memos', function (Blueprint $table) {
            $table->id();
            $table->string('serial_number')->unique();
            $table->date('memo_date');
            $table->enum('status', ['draft', 'approved', 'rejected'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'memo_date']);
        });

        Schema::table('benefit_claims', function (Blueprint $table) {
            $table->foreignId('benefit_memo_id')
                ->nullable()
                ->after('parent_claim_id')
                ->constrained('benefit_memos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('benefit_claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('benefit_memo_id');
        });

        Schema::dropIfExists('benefit_memos');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول جلسات / كشوف الحسابات البنكية
        Schema::create('bank_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('banks')->onDelete('cascade');
            $table->string('statement_number')->nullable(); // رقم مرجع كشف الحساب
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('opening_balance', 15, 2)->default(0); // الرصيد الافتتاحي في الكشف
            $table->decimal('closing_balance', 15, 2)->default(0); // الرصيد الختامي في الكشف
            $table->enum('status', ['open', 'reconciled'])->default('open'); // حالة الكشف
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. جدول تفاصيل حركات كشف الحساب البنكي
        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_statement_id')->constrained('bank_statements')->onDelete('cascade');
            $table->foreignId('bank_id')->constrained('banks')->onDelete('cascade');
            $table->date('transaction_date');
            $table->string('description'); // بيان الحركة
            $table->string('reference_number')->nullable(); // رقم الشيك أو إشعار التحويل
            $table->decimal('withdrawal', 15, 2)->default(0); // مسحوبات / مدين في حساب البنك
            $table->decimal('deposit', 15, 2)->default(0);    // إيداعات / دائن في حساب البنك
            $table->decimal('balance', 15, 2)->nullable();    // الرصيد اللحظي بعد الحركة
            $table->boolean('is_reconciled')->default(false); // هل طوبق مع الدفاتر؟
            $table->date('reconciled_at')->nullable();
            $table->unsignedBigInteger('matched_journal_entry_line_id')->nullable(); // القيد الدفتري المطابق
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_lines');
        Schema::dropIfExists('bank_statements');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_methods')) {
            Schema::create('payment_methods', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 150);
                $table->foreignId('account_id')
                    ->nullable()
                    ->constrained('accounts')
                    ->restrictOnDelete();
                $table->string('operation_key', 60)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->string('description', 500)->nullable();
                $table->timestamps();
            });
        }

        // تحويل عمود payment_method في جدول السندات من ENUM مقيد إلى نص مرن لدعم طرق الدفع الديناميكية
        if (Schema::hasTable('vouchers') && Schema::hasColumn('vouchers', 'payment_method')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->string('payment_method', 50)->default('cash')->change();
            });
        }

        // بذر طرق الدفع الأساسية وربطها افتراضياً بدليل الحسابات (1101 البنك، 1102 الخزينة)
        $bankAccountId = Schema::hasTable('accounts')
            ? DB::table('accounts')->where('code', '1101')->value('id')
            : null;
        $cashAccountId = Schema::hasTable('accounts')
            ? DB::table('accounts')->where('code', '1102')->value('id')
            : null;

        $now = now();
        $defaults = [
            [
                'code' => 'bank_transfer',
                'name' => 'تحويل بنكي',
                'account_id' => $bankAccountId,
                'operation_key' => 'default_bank',
                'sort_order' => 1,
                'is_system' => true,
                'is_active' => true,
                'description' => 'التحصيل أو الصرف عبر التحويلات المصرفية لحساب الصندوق.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'cash',
                'name' => 'نقدي (خزينة الصندوق)',
                'account_id' => $cashAccountId,
                'operation_key' => 'default_cash',
                'sort_order' => 2,
                'is_system' => true,
                'is_active' => true,
                'description' => 'التحصيل أو الصرف النقدي عبر الخزينة الرئيسية (وفق حد الصرف النقدي اللائحي).',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'cheque',
                'name' => 'شيك مصرفي',
                'account_id' => $bankAccountId,
                'operation_key' => 'default_bank',
                'sort_order' => 3,
                'is_system' => true,
                'is_active' => true,
                'description' => 'التحصيل أو الصرف بواسطة الشيكات البنكية المرتبطة بدفاتر الصندوق.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('payment_methods')->updateOrInsert(
                ['code' => $row['code']],
                $row
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vouchers') && Schema::hasColumn('vouchers', 'payment_method')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->enum('payment_method', ['cash', 'bank_transfer', 'cheque'])->default('cash')->change();
            });
        }

        Schema::dropIfExists('payment_methods');
    }
};

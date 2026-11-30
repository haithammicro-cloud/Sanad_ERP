<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('voucher_types')) {
            Schema::create('voucher_types', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // اسم نوع السند
                $table->enum('type', ['receipt', 'payment'])->default('receipt'); // نوع السند: قبض أو صرف
                $table->string('code')->nullable(); // كود أو بادئة السند
                $table->text('description')->nullable(); // بيان أو وصف نوع السند
                $table->foreignId('default_account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            // بذور أولية للأنواع الافتراضية
            DB::table('voucher_types')->insert([
                ['name' => 'سند قبض عام', 'type' => 'receipt', 'code' => 'REC-GEN', 'description' => 'إيصال تحصيل وقبض نقدي أو بنكي عام', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'إيصال توريد اشتراكات شهرية', 'type' => 'receipt', 'code' => 'REC-SUB', 'description' => 'توريد الاشتراكات الدورية للهيئة والأعضاء', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'سند تحصيل أقساط قروض وسلف', 'type' => 'receipt', 'code' => 'REC-LOAN', 'description' => 'تحصيل أقساط وعوائد السلف والقروض الحسنة', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'سند تحصيل رسوم عضوية وانضمام', 'type' => 'receipt', 'code' => 'REC-MEM', 'description' => 'رسوم اشتراك وقيد الأعضاء الجدد بالصندوق', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'سند صرف عام', 'type' => 'payment', 'code' => 'PAY-GEN', 'description' => 'إذن صرف وسند مدفوعات عام', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'إذن صرف مصاريف إدارية وتشغيلية', 'type' => 'payment', 'code' => 'PAY-ADM', 'description' => 'صرف المصروفات الإدارية والمطبوعات والأدوات', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'سند صرف مزايا وتعويضات تأمينية', 'type' => 'payment', 'code' => 'PAY-BEN', 'description' => 'صرف المزايا التأمينية ومكافآت نهاية الخدمة والوفاة', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (! Schema::hasColumn('vouchers', 'voucher_type_id')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->foreignId('voucher_type_id')->nullable()->after('type')->constrained('voucher_types')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('voucher_items', 'payment_method')) {
            Schema::table('voucher_items', function (Blueprint $table) {
                $table->string('payment_method')->nullable()->after('amount'); // وسيلة سداد محددة للبند (اختياري)
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('voucher_items', 'payment_method')) {
            Schema::table('voucher_items', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }

        if (Schema::hasColumn('vouchers', 'voucher_type_id')) {
            Schema::table('vouchers', function (Blueprint $table) {
                $table->dropForeign(['voucher_type_id']);
                $table->dropColumn('voucher_type_id');
            });
        }

        Schema::dropIfExists('voucher_types');
    }
};

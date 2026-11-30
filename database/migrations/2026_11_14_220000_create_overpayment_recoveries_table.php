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
        // 1. التأكد من وجود حساب المديونيات في شجرة الحسابات (أصول متداولة / أرصدة مدينة)
        if (Schema::hasTable('accounts') && ! app()->environment('testing')) {
            $parentAccount = \App\Models\Account::where('code', '11')->first();
            \App\Models\Account::firstOrCreate(
                ['code' => '1105'],
                [
                    'name' => 'مديونيات مزايا منصرفة بالزيادة لأعضاء سابقين',
                    'type' => 'asset',
                    'parent_id' => $parentAccount?->id,
                    'is_active' => true,
                ]
            );
        }

        // تنظيف أي جدول جزئي قبل الإنشاء
        Schema::dropIfExists('overpayment_recovery_installments');
        Schema::dropIfExists('overpayment_recoveries');

        // 2. جدول ملفات استرداد المزايا المنصرفة بالزيادة
        Schema::create('overpayment_recoveries', function (Blueprint $table) {
            $table->id();
            $table->string('recovery_number', 50)->unique()->comment('كود ملف الاسترداد مثل: REC-OVP-2026-0001');
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('benefit_claim_id')->nullable()->constrained('benefit_claims')->nullOnDelete();
            $table->foreignId('bylaw_version_id')->nullable()->constrained('bylaw_versions')->nullOnDelete();

            // المبالغ المالية بدقة 4 أرقام عشرية
            $table->decimal('theoretical_entitlement', 18, 4)->comment('المستحق اللائحي النظري الصحيح');
            $table->decimal('actual_disbursed_amount', 18, 4)->comment('المبلغ المنصرف فعلياً بالشيك بالماضي');
            $table->decimal('overpayment_amount', 18, 4)->comment('إجمالي مبلغ الزيادة الواجب استرداده');
            $table->decimal('recovered_amount', 18, 4)->default(0)->comment('المبلغ المسترد والمحصل فعلياً');
            $table->decimal('balance_due', 18, 4)->comment('المتبقي الواجب تحصيله');

            // التواريخ الحاكمة
            $table->date('settlement_date')->comment('تاريخ الصرف الفعلي الأصلي');
            $table->date('discovery_date')->comment('تاريخ الفحص الجنائي واكتشاف الخطأ');
            $table->date('formal_notice_date')->nullable()->comment('تاريخ إرسال خطاب المطالبة الرسمي');
            $table->date('due_date')->nullable()->comment('تاريخ انتهاء مهلة السداد المحددة');

            // الحالة الإدارية والقانونية
            $table->string('status', 50)->default('draft')->comment('draft, approved, partially_recovered, recovered, legal_referred, written_off');

            // بيانات مرجعية لعدم الرجوع لأي مستند خارجي
            $table->decimal('functional_salary', 15, 2)->nullable()->comment('الأجر الوظيفي المعتمد وقت الخروج');
            $table->integer('service_months')->nullable()->comment('مدة الخدمة المحسوبة بالشهور');
            $table->string('original_check_number', 100)->nullable()->comment('رقم الشيك الأصلي المنصرف');
            $table->date('original_check_date')->nullable()->comment('تاريخ الشيك الأصلي');
            $table->text('reason')->nullable()->comment('سبب الخطأ الحسابي والانحراف التاريخي');
            $table->text('legal_notes')->nullable()->comment('ملاحظات المتابعة والشئون القانونية');

            // الجدولة والربط المحاسبي
            $table->boolean('is_installment')->default(false)->comment('هل تم الاتفاق على جدولة المبلغ؟');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();

            // الحوكمة والاعتماد (Maker-Checker)
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();

            // لقطة الفحص الجنائي المحفوظة بصيغة JSON
            $table->json('audit_snapshot')->nullable()->comment('لقطة مكتفية ذاتياً لبيانات العضو، والأجور، وحسابات اللائحة');

            $table->timestamps();
            $table->index(['member_id', 'status']);
            $table->index('recovery_number');
        });

        // 3. جدول أقساط وجدولة استرداد المديونية مع اسم قيد أجنبي قصير
        Schema::create('overpayment_recovery_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('overpayment_recovery_id')
                ->constrained('overpayment_recoveries', 'id', 'fk_ovp_inst_rec_id')
                ->cascadeOnDelete();
            $table->integer('installment_number')->comment('رقم القسط');
            $table->date('due_date')->comment('تاريخ استحقاق القسط');
            $table->decimal('amount', 18, 4)->comment('قيمة القسط');
            $table->string('status', 30)->default('pending')->comment('pending, paid, delayed');
            $table->date('paid_at')->nullable()->comment('تاريخ السداد الفعلي');
            $table->string('bank_receipt_number', 100)->nullable()->comment('رقم إشعار أو إيصال الإيداع البنكي');
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['overpayment_recovery_id', 'status'], 'idx_ovp_inst_rec_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('overpayment_recovery_installments');
        Schema::dropIfExists('overpayment_recoveries');
    }
};

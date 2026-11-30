<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول الأدوار (Roles)
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();          // مثل: super_admin, financial_manager, accountant, auditor
            $table->string('display_name');            // الاسم المعروض: مدير عام، مدير مالي، محاسب
            $table->string('description')->nullable(); // وصف مختصر للدور
            $table->timestamps();
        });

        // 2. جدول الصلاحيات التفصيلية (Permissions)
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();          // مثل: reopen_bank_reconciliation, close_period
            $table->string('display_name');            // مثل: إلغاء قفل تسوية البنك
            $table->string('group')->default('عام');    // لتجميع الصلاحيات في الواجهة (البنوك، المالية، القروض...)
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // 3. جدول الربط بين الأدوار والصلاحيات (role_permission)
        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->foreignId('permission_id')->constrained('permissions')->onDelete('cascade');
            $table->primary(['role_id', 'permission_id']);
        });

        // 4. جدول الربط بين المستخدمين والأدوار (user_role)
        Schema::create('user_role', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->primary(['user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};

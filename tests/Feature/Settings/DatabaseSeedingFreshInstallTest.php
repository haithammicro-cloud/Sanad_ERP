<?php

namespace Tests\Feature\Settings;

use App\Models\Account;
use App\Models\BenefitType;
use App\Models\MembershipFee;
use App\Models\Permission;
use App\Models\ReportSignature;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSeedingFreshInstallTest extends TestCase
{
    use RefreshDatabase;

    /**
     * T-33: التحقق من التثبيت النظيف واستدعاء كافة البذور واكتمال الجداول الإلزامية
     */
    public function test_database_seeder_populates_all_required_tables_with_exact_counts(): void
    {
        // 1. تشغيل البذور لأول مرة
        Artisan::call('db:seed');

        // 2. التحقق من شجرة الحسابات (أكثر من صفر وبها الحسابات الإلزامية)
        $this->assertGreaterThan(0, Account::count());
        $this->assertNotNull(Account::where('code', '1101')->first());
        $this->assertNotNull(Account::where('code', '1102')->first());
        $this->assertNotNull(Account::where('code', '1103')->first());
        $this->assertNotNull(Account::where('code', '1104')->first());
        $this->assertNotNull(Account::where('code', '4101')->first());
        $this->assertNotNull(Account::where('code', '4102')->first());
        $this->assertNotNull(Account::where('code', '4103')->first());
        $this->assertNotNull(Account::where('code', '4104')->first());
        $this->assertNotNull(Account::where('code', '4105')->first());
        $this->assertNotNull(Account::where('code', '5101')->first());
        $this->assertNotNull(Account::where('code', '5105')->first());

        // 3. التحقق من جدول نسب سن الخروج (41 صفاً من سن 20 إلى سن 60)
        $this->assertEquals(41, DB::table('exit_age_percentages')->count());

        // 4. التحقق من جدول شرائح الاشتراكات (4 شرائح عمرية)
        $this->assertEquals(4, DB::table('contribution_rates')->count());

        // 5. التحقق من رسوم الانضمام (40 صفاً للأعمار 21 إلى 60)
        $this->assertEquals(40, MembershipFee::count());

        // 6. التحقق من أنواع المزايا التأمينية (غير فارغ وله 7 أنواع أساسية)
        $this->assertGreaterThanOrEqual(7, BenefitType::count());

        // 7. التحقق من خلو التوقيعات الافتراضية (تُضاف يدوياً عبر الإعدادات فقط) واكتمال الأدوار والصلاحيات
        $this->assertEquals(0, ReportSignature::count());
        $this->assertGreaterThan(0, Role::count());
        $this->assertGreaterThan(0, Permission::count());

        // 8. تشغيل البذر مرة ثانية للتأكد التام من Idempotency وعدم تكرار الصفوف
        Artisan::call('db:seed');

        $this->assertEquals(41, DB::table('exit_age_percentages')->count());
        $this->assertEquals(4, DB::table('contribution_rates')->count());
        $this->assertEquals(40, MembershipFee::count());
        $this->assertGreaterThanOrEqual(7, BenefitType::count());
    }
}

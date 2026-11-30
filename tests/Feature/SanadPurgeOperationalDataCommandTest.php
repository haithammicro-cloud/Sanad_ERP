<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Department;
use App\Models\Entity;
use App\Models\FundProfile;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanadPurgeOperationalDataCommandTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seedFundProfile = false;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_purge_command_clears_operational_data_while_strictly_preserving_rules_and_settings(): void
    {
        $user = User::factory()->create();

        // 1. إنشاء بيانات لائحية محمية
        $account = Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $entity = Entity::create(['name' => 'إدارة الكباري المركزية', 'type' => 'internal']);
        $department = Department::create(['name' => 'إدارة التشغيل', 'entity_id' => $entity->id]);

        FundProfile::create([
            'name' => 'صندوق التأمين الخاص للعاملين بهيئة الطرق والكباري',
            'decree_number' => '548 لسنة 1994',
            'bylaw_rules' => [
                'subscription_rate_basic' => 3.0,
                'subscription_rate_variable' => 5.0,
                'loan_interest_rate' => 12.5,
            ],
        ]);

        // 2. إنشاء بيانات تشغيلية يراد تفريغها
        Member::create([
            'membership_number' => 'MEM-DEL-01',
            'national_id' => '29001011122334',
            'name' => 'عضو تجريبي للحذف',
            'birth_date' => '1985-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000.00,
            'status' => 'active',
        ]);

        $this->assertEquals(1, Member::count());
        $this->assertEquals(1, Account::count());
        $this->assertEquals(1, FundProfile::count());

        // 3. تشغيل أمر التفريغ
        $this->artisan('sanad:purge-operational-data', ['--force' => true])
            ->expectsOutputToContain('اكتمل تفريغ البيانات التشغيلية بنجاح')
            ->assertExitCode(0);

        // 4. التحقق من تفريغ البيانات التشغيلية
        $this->assertEquals(0, Member::count(), 'يجب تفريغ جدول الأعضاء');

        // 5. التحقق الصارم من بقاء القواعد والنسب والهيكل
        $this->assertEquals(1, Account::count(), 'يجب الحفاظ على دليل الحسابات');
        $this->assertEquals(1, FundProfile::count(), 'يجب الحفاظ على ملف الصندوق وقواعده ولائحته');
        $this->assertEquals(1, Entity::count(), 'يجب الحفاظ على الجهات');
        $this->assertDatabaseHas('fund_profiles', [
            'name' => 'صندوق التأمين الخاص للعاملين بهيئة الطرق والكباري',
            'decree_number' => '548 لسنة 1994',
        ]);
        $fp = FundProfile::first();
        $this->assertEquals(3.0, $fp->bylaw_rules['subscription_rate_basic']);
        $this->assertEquals(12.5, $fp->bylaw_rules['loan_interest_rate']);
    }

    public function test_purge_command_with_include_org_and_banks_clears_banks_and_organizations_while_preserving_chart_of_accounts_and_rules(): void
    {
        $user = User::factory()->create();

        $account = Account::create(['code' => '1101', 'name' => 'البنك التجاري', 'type' => 'asset', 'is_active' => true]);
        $bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'فرع مدينة نصر',
            'account_number' => '1100223344',
            'account_type' => 'جاري',
            'iban' => 'EG123456789012345678901234567',
            'current_balance' => 500000.00,
        ]);
        $entity = Entity::create(['name' => 'إدارة الكباري المركزية', 'type' => 'internal']);
        $department = Department::create(['name' => 'إدارة التشغيل', 'entity_id' => $entity->id]);

        FundProfile::create([
            'name' => 'صندوق التأمين الخاص للعاملين بهيئة الطرق والكباري',
            'decree_number' => '548 لسنة 1994',
            'bylaw_rules' => [
                'subscription_rate_basic' => 3.0,
            ],
        ]);

        $this->assertEquals(1, Bank::count());
        $this->assertEquals(1, Entity::count());
        $this->assertEquals(1, Department::count());
        $this->assertEquals(1, Account::count());

        // تشغيل أمر التفريغ مع تضمين البنوك والجهات والإدارات
        $this->artisan('sanad:purge-operational-data', [
            '--force' => true,
            '--include-org-and-banks' => true,
        ])
            ->expectsOutputToContain('تم تفعيل خيار تفريغ حسابات البنوك ودفاتر الشيكات وكافة الجهات والإدارات التابعة')
            ->expectsOutputToContain('اكتمل تفريغ البيانات التشغيلية بنجاح')
            ->assertExitCode(0);

        // التحقق من تفريغ البنوك والجهات والإدارات
        $this->assertEquals(0, Bank::count(), 'يجب تفريغ جدول البنوك');
        $this->assertEquals(0, Entity::count(), 'يجب تفريغ جدول الجهات');
        $this->assertEquals(0, Department::count(), 'يجب تفريغ جدول الإدارات');

        // التحقق من بقاء شجرة الحسابات وقواعد الصندوق
        $this->assertEquals(1, Account::count(), 'يجب الحفاظ الصارم على دليل الحسابات');
        $this->assertEquals(1, FundProfile::count(), 'يجب الحفاظ الصارم على ملف الصندوق ولائحته');
    }
}

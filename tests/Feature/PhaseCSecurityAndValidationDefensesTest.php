<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Member;
use App\Models\Role;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseCSecurityAndValidationDefensesTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected Bank $bank;
    protected Account $bankAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::where('name', 'super_admin')->first();
        if (!$role) {
            $role = Role::create(['name' => 'super_admin', 'display_name' => 'مدير النظام الأعلى']);
        }
        $this->superAdmin = User::factory()->create(['password' => Hash::make('password123')]);
        $this->superAdmin->roles()->syncWithoutDetaching([$role->id]);

        $this->bankAccount = Account::create([
            'code' => '1101',
            'name' => 'حساب البنك الرئيسي',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $this->bank = Bank::create([
            'name' => 'بنك مصر',
            'account_number' => '123456789',
            'account_type' => 'جاري',
            'iban' => 'EG99MISR0000000000001',
            'branch' => 'الفرع الرئيسي',
            'account_id' => $this->bankAccount->id,
            'is_active' => true,
        ]);
    }

    /**
     * VAL-14: منع إعادة التوجيه المفتوح عبر redirect_to الخارجي
     */
    public function test_val14_open_redirect_is_prevented_in_salary_controller(): void
    {
        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'عضو تجريبي للتوجيه',
            'basic_salary' => 5000,
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-01-01',
            'status' => 'active',
        ]);

        // محاولة تمرير رابط تصيّد خارجي
        $response = $this->actingAs($this->superAdmin)->post(route('members.salaries.store', $member->id), [
            'basic_salary' => 6000,
            'effective_from' => '2026-01-01',
            'reason' => 'علاوة دورية',
            'redirect_to' => 'https://evil.example.com/phishing',
        ]);

        // يجب عدم التوجيه إلى الموقع الخارجي بل إلى المسار الداخلي الافتراضي
        $response->assertRedirect(route('members.salaries.index', $member->id));
        $this->assertFalse(str_contains($response->headers->get('Location') ?? '', 'evil.example.com'));
    }

    /**
     * VAL-16: سقف توليد دفاتر الشيكات لمنع استنزاف الموارد (> 1000)
     */
    public function test_val16_bank_controller_rejects_checkbook_with_more_than_1000_checks(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('banks.checkbooks.store'), [
            'bank_id' => $this->bank->id,
            'start_check_number' => '1',
            'end_check_number' => '1500', // 1500 شيك > 1000
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseMissing('checkbooks', [
            'bank_id' => $this->bank->id,
            'start_check_number' => '1',
        ]);
    }

    /**
     * VAL-19: سياسة كلمات المرور بحد أدنى 8 خانات
     */
    public function test_val19_user_password_requires_at_least_8_characters(): void
    {
        // 7 خانات -> يجب أن تفشل
        $response = $this->actingAs($this->superAdmin)->post(route('users.store'), [
            'name' => 'مستخدم جديد',
            'email' => 'user7chars@sandoq.test',
            'password' => 'short77',
            'password_confirmation' => 'short77',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'user7chars@sandoq.test']);

        // 8 خانات -> تنجح
        $responseSuccess = $this->actingAs($this->superAdmin)->post(route('users.store'), [
            'name' => 'مستخدم صالح',
            'email' => 'valid8user@sandoq.test',
            'password' => 'pass8888',
            'password_confirmation' => 'pass8888',
        ]);

        $responseSuccess->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('users', ['email' => 'valid8user@sandoq.test']);
    }

    /**
     * VAL-22: التحقق من معاملات التاريخ في التقارير المالية
     */
    public function test_val22_financial_reports_reject_invalid_date_formats(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('reports.trial_balance', [
            'start_date' => 'not-a-valid-date',
            'end_date' => '2026-12-31',
        ]));

        $response->assertSessionHasErrors('start_date');
    }

    /**
     * VAL-22: التحقق من معاملات الخزينة
     */
    public function test_val22_treasury_reports_reject_invalid_date_or_type(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('reports.treasury', [
            'from' => 'garbage-date',
            'type' => 'invalid_type',
        ]));

        $response->assertSessionHasErrors(['from', 'type']);
    }

    /**
     * VAL-23: اعتماد تسوية الرواتب يتطلب cache_key صالح
     */
    public function test_val23_payroll_commit_requires_valid_cache_key(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('payroll_reconciliation.commit'), [
            'cache_key' => '',
        ]);

        $response->assertSessionHasErrors('cache_key');
    }
}

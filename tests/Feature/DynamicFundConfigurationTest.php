<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Services\FundConfigService;
use Database\Seeders\FundProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicFundConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FundConfigService::clearCache();
        $this->seed(FundProfileSeeder::class);
    }

    public function test_fund_settings_index_is_accessible(): void
    {
        $response = $this->get(route('settings.fund.index'));

        $response->assertOk();
        $response->assertSee('مركز إدارة وتكويد الصندوق والقواعد اللائحية');
        $response->assertSee('الهوية المؤسسية واللوجو');
        $response->assertSee('قواعد ونسب الاشتراكات');
        $response->assertSee('معادلات المزايا');
        $response->assertSee('الخريطة المحاسبية الآلية');
    }

    public function test_master_settings_index_is_accessible_and_unified(): void
    {
        $response = $this->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('مركز إدارة وتكويد الصندوق والقواعد اللائحية والتنفيذية');
        $response->assertSee('1. الهوية المؤسسية واللوجو');
        $response->assertSee('2. اللائحة وسجل الدراسات الاكتوارية');
        $response->assertSee('3. قواعد ونسب الاشتراكات والانضمام');
        $response->assertSee('4. معادلات المزايا وسن الخروج (مرآة اللائحة)');
        $response->assertSee('5. قواعد السلف والرقابة (مرآة اللائحة)');
        $response->assertSee('6. الخريطة المحاسبية الآلية');
        $response->assertSee('7. التوقيعات الرسمية والحوكمة');
    }

    public function test_can_update_fund_profile_and_helpers_reflect_changes(): void
    {
        $payload = [
            'name' => 'صندوق التكافل الاجتماعي للعاملين بالهيئة العامة لموانئ البحر الأحمر',
            'short_name' => 'صندوق موانئ البحر الأحمر',
            'entity_name' => 'الهيئة العامة لموانئ البحر الأحمر',
            'decree_number' => '1024',
            'decree_year' => '2005',
            'decree_text' => 'قرار وزير المالية رقم 1024 لسنة 2005',
            'registration_number' => 'REG-9988',
            'tax_number' => 'TAX-123456',
            'address' => 'السويس - بورتوفيق',
            'phone' => '0623190000',
            'email' => 'info@redseaports-fund.org',
            'website' => 'https://redseaports-fund.org',
            'currency_name' => 'جنيه مصري',
            'currency_symbol' => 'ج.م',
            'fiscal_year_start_month' => 7,
            'fiscal_year_start_day' => 1,
            'supervisory_authority' => 'الهيئة العامة للرقابة المالية (FRA)',
            'governing_law' => 'قانون صناديق التأمين الخاصة رقم 54 لسنة 1975',
        ];

        $response = $this->post(route('settings.fund.profile.update'), $payload);

        $response->assertRedirect(route('settings.fund.index', ['tab' => 'identity']));
        $response->assertSessionHas('success');

        // التحقق من قاعدة البيانات
        $this->assertDatabaseHas('fund_profiles', [
            'name' => 'صندوق التكافل الاجتماعي للعاملين بالهيئة العامة لموانئ البحر الأحمر',
            'decree_number' => '1024',
            'decree_year' => '2005',
        ]);

        // التحقق من الدوال المساعدة والمحرك الديناميكي
        $this->assertEquals('صندوق التكافل الاجتماعي للعاملين بالهيئة العامة لموانئ البحر الأحمر', fund_name());
        $this->assertEquals('صندوق موانئ البحر الأحمر', fund_short_name());
        $this->assertEquals('الهيئة العامة لموانئ البحر الأحمر', fund_entity());
        $this->assertEquals('1024', FundConfigService::get()->decree_number);
    }

    public function test_can_update_bylaw_rules_and_reflected_immediately(): void
    {
        $rulesPayload = [
            'rules' => [
                'subscription_rate_basic' => 14.5,
                'subscription_rate_variable' => 6.0,
                'retirement_age' => 62,
                'actual_service_factor' => 2.5,
                'previous_service_factor' => 1.2,
                'loan_max_multiplier' => 7,
                'loan_max_term_months' => 48,
                'loan_interest_rate' => 3.5,
                'secondment_delay_interest_rate' => 12.0,
            ],
        ];

        $response = $this->post(route('settings.fund.rules.update'), $rulesPayload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // فحص قراءة القواعد من محرك القواعد
        $this->assertEquals(14.5, (float) fund_rule('subscription_rate_basic'));
        $this->assertEquals(6.0, (float) fund_rule('subscription_rate_variable'));
        $this->assertEquals(62, (int) fund_rule('retirement_age'));
        $this->assertEquals(2.5, (float) fund_rule('actual_service_factor'));
        $this->assertEquals(1.2, (float) fund_rule('previous_service_factor'));
        $this->assertEquals(7, (int) fund_rule('loan_max_multiplier'));
        $this->assertEquals(48, (int) fund_rule('loan_max_term_months'));
        $this->assertEquals(3.5, (float) fund_rule('loan_interest_rate'));
        $this->assertEquals(12.0, (float) fund_rule('secondment_delay_interest_rate'));
    }

    public function test_can_update_chart_of_accounts_mappings_and_resolve_correctly(): void
    {
        // إنشاء حسابات تجريبية في الدليل المحاسبي
        $bankAccount = Account::create([
            'code' => '110199',
            'name' => 'بنك مصر - الحساب التجريبي الجديد',
            'type' => 'asset',
            'is_active' => true,
        ]);

        $benefitExpenseAccount = Account::create([
            'code' => '510199',
            'name' => 'مصروفات مزايا الصندوق الجديد',
            'type' => 'expense',
            'is_active' => true,
        ]);

        $mappingsPayload = [
            'mappings' => [
                'default_bank' => $bankAccount->id,
                'benefit_settlement_expense' => $benefitExpenseAccount->id,
            ],
        ];

        $response = $this->post(route('settings.fund.mappings.update'), $mappingsPayload);

        $response->assertRedirect(route('settings.fund.index', ['tab' => 'mappings']));
        $response->assertSessionHas('success');

        // التحقق من أن الاستعلام عن المعرف يرجع الحساب الجديد المربوط
        $this->assertEquals($bankAccount->id, fund_account_id('default_bank'));
        $this->assertEquals($benefitExpenseAccount->id, fund_account_id('benefit_settlement_expense'));
    }

    public function test_can_update_signers_governance(): void
    {
        $signersPayload = [
            'signers' => [
                'board_chairman' => [
                    'name' => 'اللواء أ.ح / أحمد عبد الله',
                    'title' => 'رئيس مجلس الإدارة',
                ],
                'treasurer' => [
                    'name' => 'المحاسب / إبراهيم كمال',
                    'title' => 'أمين الصندوق',
                ],
                'fund_manager' => [
                    'name' => 'الأستاذة / منى عبد الرحمن',
                    'title' => 'مدير عام الصندوق',
                ],
            ],
        ];

        $response = $this->post(route('settings.fund.signers.update'), $signersPayload);

        $response->assertRedirect(route('settings.fund.index', ['tab' => 'signers']));
        $response->assertSessionHas('success');

        $this->assertEquals('اللواء أ.ح / أحمد عبد الله', fund_signer('board_chairman'));
        $this->assertEquals('المحاسب / إبراهيم كمال', fund_signer('treasurer'));
        $this->assertEquals('الأستاذة / منى عبد الرحمن', fund_signer('fund_manager'));
    }

    public function test_fund_profile_update_rejects_svg_uploads(): void
    {
        $svgFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('malicious.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $payload = [
            'name' => 'صندوق الاختبار',
            'currency_name' => 'جنيه مصري',
            'currency_symbol' => 'ج.م',
            'fiscal_year_start_month' => 7,
            'fiscal_year_start_day' => 1,
            'logo' => $svgFile,
            'stamp' => $svgFile,
        ];

        $response = $this->post(route('settings.fund.profile.update'), $payload);

        $response->assertSessionHasErrors(['logo', 'stamp']);
    }
}


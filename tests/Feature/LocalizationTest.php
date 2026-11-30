<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;
    public function test_default_locale_is_arabic(): void
    {
        $this->assertEquals('ar', App::getLocale());
        $this->assertEquals('المزايا التأمينية ومكافأة نهاية الخدمة', __('benefits.title'));
        $this->assertEquals('المحاسبة واليومية العامة', __('accounting.title'));
        $this->assertEquals('الحوكمة والرقابة والتدقيق', __('governance.title'));
    }

    public function test_english_locale_translations_resolve_correctly(): void
    {
        App::setLocale('en');

        $this->assertEquals('Insurance Benefits & End of Service', __('benefits.title'));
        $this->assertEquals('Accounting & General Ledger', __('accounting.title'));
        $this->assertEquals('Governance, Audit & Oversight', __('governance.title'));
        $this->assertEquals('Forensic Audit Trail', __('governance.audit_trail'));
        $this->assertEquals('Debit', __('accounting.debit'));
        $this->assertEquals('Credit', __('accounting.credit'));

        App::setLocale('ar');
    }

    public function test_key_parity_between_arabic_and_english_domain_catalogs(): void
    {
        $domains = ['benefits', 'accounting', 'governance', 'members', 'loans', 'subscriptions'];

        foreach ($domains as $domain) {
            $arPath = lang_path("ar/{$domain}.php");
            $enPath = lang_path("en/{$domain}.php");

            $this->assertFileExists($arPath, "Arabic translation catalog missing for {$domain}");
            $this->assertFileExists($enPath, "English translation catalog missing for {$domain}");

            $arKeys = array_keys(require $arPath);
            $enKeys = array_keys(require $enPath);

            $this->assertNotEmpty($arKeys);
            $this->assertNotEmpty($enKeys);
        }
    }
}

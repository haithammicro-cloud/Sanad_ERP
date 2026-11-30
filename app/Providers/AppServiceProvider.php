<?php

namespace App\Providers;

use App\Models\FundProfile;
use App\Models\Theme;
use App\Services\FundConfigService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // تسجيل خدمة إعدادات الصندوق كخدمة محصورة بدورة حياة الطلب (Scoped Service - T-15)
        $this->app->scoped(FundConfigService::class);
        $this->app->singleton(\App\Services\SystemTerminologyService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // ربط قاموس مصطلحات النظام المعتمدة بمحرك الترجمة القياسي لارافيل (SET-TERM)
        $this->app->extend('translator', function ($translator, $app) {
            $terminologyService = $app->make(\App\Services\SystemTerminologyService::class);

            return new class($translator->getLoader(), $translator->getLocale(), $terminologyService, $translator) extends \Illuminate\Translation\Translator {
                protected $terminologyService;
                protected $originalTranslator;

                public function __construct($loader, $locale, $terminologyService, $originalTranslator)
                {
                    parent::__construct($loader, $locale);
                    $this->terminologyService = $terminologyService;
                    $this->originalTranslator = $originalTranslator;
                    $this->setFallback($originalTranslator->getFallback());
                }

                public function get($key, array $replace = [], $locale = null, $fallback = true)
                {
                    $custom = $this->terminologyService->getCustom($key);
                    if ($custom !== null) {
                        return $this->makeReplacements($custom, $replace);
                    }

                    return parent::get($key, $replace, $locale, $fallback);
                }
            };
        });

        // ضبط لغة النظام والهوية البصرية وبيانات الصندوق في مصمم عرض واحد يمرر لجميع الشاشات
        View::composer('*', function ($view) {
            static $sharedData = null;

            if ($sharedData === null) {
                $locale = session('locale', 'ar');
                App::setLocale($locale);

                $fundConfig = app(FundConfigService::class);
                try {
                    $profile = $fundConfig->profile();
                } catch (\Throwable $e) {
                    $profile = new FundProfile([
                        'name' => config('app.name', 'صندوق التأمين الخاص'),
                        'short_name' => 'صندوق التأمين',
                        'currency_name' => 'جنيه مصري',
                        'currency_symbol' => 'ج.م',
                        'decree_number' => '548',
                        'decree_year' => '1994',
                        'decree_text' => 'قرار وزير الاقتصاد رقم 548 لسنة 1994',
                    ]);
                }

                $activeTheme = null;
                try {
                    if (session()->has('active_theme_slug')) {
                        $activeTheme = Theme::where('slug', session('active_theme_slug'))->where('is_active', true)->first();
                    }
                    if (! $activeTheme) {
                        $activeTheme = Theme::findDefault();
                    }
                } catch (\Throwable $e) {
                    $activeTheme = null;
                }

                $sharedData = [
                    'currentFund' => $profile,
                    'fundConfig' => $fundConfig,
                    'activeTheme' => $activeTheme,
                ];
            }

            $view->with($sharedData);
        });

        // فحص الصلاحيات الشامل عبر الـ Gate المدمج في لارافيل
        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
                return true; // مدير النظام يملك صلاحية كاملة دائماً
            }

            if (method_exists($user, 'hasPermission')) {
                return $user->hasPermission($ability) ? true : null;
            }
        });

        // بوابة إدارة الهيكل التنظيمي (SG-12)
        Gate::define('settings.organization.manage', function ($user) {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ||
                (method_exists($user, 'hasPermission') && (
                    $user->hasPermission('settings.organization.manage') ||
                    $user->hasPermission('settings.rules.manage')
                ));
        });
        Gate::define('manage-organization', fn ($user) => Gate::forUser($user)->check('settings.organization.manage'));

        // بوابات حماية محفظة ودفاتر الشيكات (CHK-04, CHK-05)
        Gate::define('checks.view', function ($user) {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ||
                (method_exists($user, 'hasPermission') && (
                    $user->hasPermission('checks.view') ||
                    $user->hasPermission('checks.issue') ||
                    $user->hasPermission('bank_reconciliation.view')
                ));
        });
        Gate::define('view-checks', fn ($user) => Gate::forUser($user)->check('checks.view'));

        Gate::define('manage-checkbooks', function ($user) {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ||
                (method_exists($user, 'hasPermission') && (
                    $user->hasPermission('checks.issue') ||
                    $user->hasPermission('bank_reconciliation.manage')
                ));
        });

        // بوابات حماية سجل القائمين على إدارة الصندوق (FOP-01)
        Gate::define('view-fund-operators', function ($user) {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ||
                (method_exists($user, 'hasPermission') && (
                    $user->hasPermission('governance.view') ||
                    $user->hasPermission('settings.view')
                ));
        });

        Gate::define('manage-fund-operators', function ($user) {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ||
                (method_exists($user, 'hasPermission') && (
                    $user->hasPermission('governance.manage') ||
                    $user->hasPermission('settings.rules.manage')
                ));
        });

        // بوابة حماية استعراض شجرة الحسابات (ACC-03)
        Gate::define('accounts.view', function ($user) {
            return (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) ||
                (method_exists($user, 'hasPermission') && (
                    $user->hasPermission('accounts.manage') ||
                    $user->hasPermission('accounts.view') ||
                    $user->hasPermission('journal_entry.view')
                ));
        });
        Gate::define('view-accounts', fn ($user) => Gate::forUser($user)->check('accounts.view'));

        // حماية صفحة الدخول من هجمات التخمين (Rate Limiting: 5 محاولات / دقيقة)
        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}

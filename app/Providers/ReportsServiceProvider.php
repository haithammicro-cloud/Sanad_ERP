<?php

namespace App\Providers;

use App\Reports\Contracts\ReportDefinition;
use App\Reports\Support\ReportRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

class ReportsServiceProvider extends ServiceProvider
{
    /**
     * تسجيل خدمات محرك التقارير
     */
    public function register(): void
    {
        $this->app->singleton(ReportRegistry::class, function () {
            $registry = new ReportRegistry();
            $this->discoverReports($registry);
            return $registry;
        });
    }

    /**
     * إقلاع الحزمة وتعيين البوابات والصلاحيات التلقائية
     */
    public function boot(): void
    {
        /** @var ReportRegistry $registry */
        $registry = $this->app->make(ReportRegistry::class);

        // 1. بوابة الوصول العامة لفهرس التقارير
        Gate::define('reports.access', function ($user) {
            if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
                return true;
            }
            if (method_exists($user, 'hasPermission')) {
                return $user->hasPermission('reports.view')
                    || $user->hasPermission('reports.access')
                    || $user->hasPermission('reports.export');
            }
            return false;
        });

        // 2. تسجيل بوابات الفحص التلقائية لكل تقرير مسجل
        foreach ($registry->all() as $report) {
            $permission = $report->permission();
            if (! Gate::has($permission)) {
                Gate::define($permission, function ($user) use ($permission) {
                    if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
                        return true;
                    }
                    if (method_exists($user, 'hasPermission')) {
                        return (bool) ($user->hasPermission($permission) || $user->hasPermission('reports.view'));
                    }
                    return false;
                });
            }
        }
    }

    /**
     * الاكتشاف الآلي لكافة فئات التقارير في مجلد app/Reports
     */
    protected function discoverReports(ReportRegistry $registry): void
    {
        $reportsPath = app_path('Reports');
        if (! is_dir($reportsPath)) {
            return;
        }

        $finder = (new Finder())->files()->in($reportsPath)->name('*.php');

        foreach ($finder as $file) {
            $relativePath = str_replace(['/', '\\'], '\\', $file->getRelativePathname());
            $className = 'App\\Reports\\' . substr($relativePath, 0, -4);

            if (! class_exists($className)) {
                continue;
            }

            $reflector = new ReflectionClass($className);
            if (! $reflector->isAbstract() && ! $reflector->isInterface() && $reflector->implementsInterface(ReportDefinition::class)) {
                $registry->register($className);
            }
        }
    }
}

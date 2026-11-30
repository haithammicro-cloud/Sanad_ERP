<?php

namespace App\Http\Middleware;

use App\Models\Member;
use App\Services\Licensing\LicenseSecurityService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanadLicenseMiddleware
{
    /**
     * التحقق من سلامة الترخيص وبصمة الجهاز والحد الأقصى للنسخة التجريبية
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. تجاوز الفحص بالكامل إذا كانت حماية التراخيص معطلة في بيئة التطوير الأساسية
        if (! config('licensing.enabled', false)) {
            return $next($request);
        }

        // 2. السماح بمسارات التفعيل والتحقق من الهوية والأصول الثابتة
        if ($this->shouldPassThrough($request)) {
            return $next($request);
        }

        // 3. فحص صلاحية الترخيص
        $licenseState = LicenseSecurityService::validateLicense();

        // 4. إذا كان الترخيص غير صالح أو منتهي أو غير مطابق للجهاز
        if (! $licenseState['valid']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'license_required',
                    'message' => $licenseState['message'],
                    'status' => $licenseState['status'],
                    'hwid' => $licenseState['hwid'],
                ], 403);
            }

            return redirect()->route('license.activate')
                ->with('license_error', $licenseState['message'])
                ->with('license_status', $licenseState['status']);
        }

        // 5. مشاركة بيانات الترخيص مع جميع قوالب العرض (Blade Views) لإظهار شريط التجربة والعلامة المائية
        view()->share('sanadLicense', $licenseState);

        // 6. فرض قيود النسخة التجريبية (الحد الأقصى للأعضاء) (LIC-01)
        if (($licenseState['type'] ?? '') === 'trial' && ! empty($licenseState['max_members'])) {
            $isCreatingMember = $request->isMethod('POST') && (
                $request->is('members') ||
                $request->is('members/*') ||
                $request->is('claims*')
            );
            if ($isCreatingMember) {
                $currentMembersCount = Member::count();
                if ($currentMembersCount >= $licenseState['max_members']) {
                    $limitMsg = "عفواً، لقد وصلت إلى الحد الأقصى المسموح به في النسخة التجريبية وهو ({$licenseState['max_members']} عضواً). للتمكن من إضافة بيانات كافة أعضاء الصندوق دون قيود، يرجى تفعيل النسخة الكاملة.";
                    if ($request->expectsJson()) {
                        return response()->json(['error' => $limitMsg], 422);
                    }

                    return back()->withInput()->withErrors(['trial_limit' => $limitMsg]);
                }
            }
        }

        return $next($request);
    }

    /**
     * المسارات المستثناة من الحظر للسماح بالتفعيل وإدخال السيريال
     */
    protected function shouldPassThrough(Request $request): bool
    {
        $allowedPatterns = [
            'license/*',
            'license',
            'about',
            'login',
            'logout',
            'css/*',
            'js/*',
            'images/*',
            'build/*',
            'vendor/*',
            'up',
        ];

        foreach ($allowedPatterns as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }
}

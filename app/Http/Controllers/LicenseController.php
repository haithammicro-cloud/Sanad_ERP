<?php

namespace App\Http\Controllers;

use App\Services\Licensing\HardwareFingerprintService;
use App\Services\Licensing\LicenseSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LicenseController extends Controller
{
    /**
     * عرض شاشة التفعيل وحالة الترخيص
     */
    public function showActivationForm()
    {
        session()->put('license_activation_session', true);
        $hwid = HardwareFingerprintService::getHwid();
        $licenseState = LicenseSecurityService::validateLicense();
        $ownership = LicenseSecurityService::verifyOwnershipCertificate();

        return view('license.activate', compact('hwid', 'licenseState', 'ownership'));
    }

    /**
     * معالجة وتثبيت كود التفعيل (السيريال) (LIC-04)
     */
    public function activate(Request $request)
    {
        $request->validate([
            'serial_key' => 'required|string|max:4096',
        ], [
            'serial_key.required' => 'يرجى إدخال كود التفعيل (السيريال).',
            'serial_key.max' => 'كود التفعيل يتجاوز الحد الأقصى المسموح به لحجم حزمة الترخيص.',
        ]);

        // 1. إذا كان الترخيص الحالي سارياً بالفعل، يُشترط أن يكون المستخدم مسجلاً بصلاحية مدير عام لمنع تعطيل الترخيص القائم بلا مصادقة (LIC-04)
        $currentState = LicenseSecurityService::validateLicense();
        if ($currentState['valid']) {
            if (! auth()->check()) {
                return back()->withErrors(['serial_key' => 'النظام مفعل بالفعل بترخيص سارٍ. يتطلب استبدال الترخيص أو تجديده تسجيل الدخول بصلاحية مدير النظام.']);
            }
            if (! auth()->user()->hasRole('super_admin')) {
                abort(403, 'تجديد أو استبدال الترخيص الساري مقتصر على مدير عام النظام.');
            }
        }

        $key = trim($request->serial_key);

        // 2. التحقق من سلامة وصلاحية كود الترخيص قبل كتابته على القرص لمنع تخريب الترخيص الحالي (LIC-04)
        $candidateState = LicenseSecurityService::validateLicenseString($key);
        if (! $candidateState['valid']) {
            Log::warning('License activation rejected: invalid serial key', [
                'ip' => $request->ip(),
                'reason' => $candidateState['message'] ?? 'unknown',
            ]);

            return back()->withErrors(['serial_key' => $candidateState['message']]);
        }

        // 3. تثبيت الترخيص الصالح فقط بعد اجتياز التحقق الكامل
        $installed = LicenseSecurityService::installLicense($key);

        if (! $installed) {
            Log::warning('License installation failed: unable to write license file', [
                'ip' => $request->ip(),
            ]);

            return back()->withErrors(['serial_key' => 'تعذر حفظ ملف الترخيص على الخادم. يرجى مراجعة الصلاحيات.']);
        }

        // 4. تسجيل تدقيق أمني بالعملية
        try {
            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'license_activated',
                'route_name' => 'license.activate',
                'method' => 'POST',
                'ip_address' => $request->ip(),
                'auditable_type' => 'SystemLicense',
                'metadata' => [
                    'client_name' => $candidateState['client_name'] ?? 'مجهول',
                    'type' => $candidateState['type'] ?? 'commercial',
                    'status' => $candidateState['status'] ?? 'active',
                    'expires_at' => $candidateState['expires_at'] ?? null,
                ],
            ]);
        } catch (\Throwable) {
            // تجاهل أي خطأ في التدقيق أثناء الإعداد الأولي
        }

        Log::info('License activated successfully', [
            'ip' => $request->ip(),
        ]);

        return redirect()->route('dashboard')->with('success', 'تم تفعيل وتنشيط ترخيص البرنامج بنجاح!');
    }

    /**
     * فحص حالة الترخيص برمجياً (JSON API)
     */
    public function status(Request $request)
    {
        $hasSession = (bool) session('license_activation_session', false);
        $isAuthenticated = auth()->check();

        $state = LicenseSecurityService::validateLicense();
        $ownership = LicenseSecurityService::verifyOwnershipCertificate();

        // حجب البصمة الرقمية التفصيلية عن الطلبات المجهولة خارج جلسات التفعيل المعتمدة
        $hwid = ($isAuthenticated || $hasSession)
            ? HardwareFingerprintService::getHwid()
            : null;

        return response()->json([
            'is_activated' => (bool) ($state['valid'] ?? false),
            'status' => $state['status'] ?? 'unknown',
            'message' => $state['message'] ?? '',
            'hwid' => $hwid,
            'ownership' => [
                'verified' => $ownership['verified'] ?? false,
                'developer' => $ownership['certificate']['developer'] ?? '',
                'copyright' => $ownership['certificate']['copyright_notice'] ?? '',
            ],
        ]);
    }
}

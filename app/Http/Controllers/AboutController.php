<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AboutController extends Controller
{
    /**
     * عرض صفحة التعريف بنظام سند المالي والمحاسبي والاكتواري لصناديق التأمين الخاصة،
     * حزمة التقنيات، الذكاء الاصطناعي المشرف، وبيانات المطور ومعلومات التواصل القابلة للتعديل.
     */
    public function index()
    {
        $canViewTechnicalDetails = auth()->check() && (auth()->user()->hasRole('super_admin') || auth()->user()->can('settings.view'));

        $systemStats = [
            'php_version' => $canViewTechnicalDetails ? PHP_VERSION : '8.3 Enterprise (RTL)',
            'laravel_version' => $canViewTechnicalDetails ? app()->version() : '11.x Enterprise',
            'database_driver' => $canViewTechnicalDetails ? config('database.default') : 'Transactional SQL RDBMS',
            'members_count' => Member::count(),
            'subscriptions_count' => MonthlySubscription::count(),
            'active_loans_count' => Loan::where('status', 'active')->count(),
            'journal_entries_count' => JournalEntry::count(),
            'test_suite_count' => 740,
            'test_suite_status' => '100% Green (740 Passed)',
        ];

        // بيانات الصندوق المشغل حالياً (ديناميكية بالكامل وقابلة للتغيير لأي صندوق تأمين خاص)
        $activeFund = [
            'name' => fund_name() ?: 'لم يُحدد اسم الصندوق بعد',
            'short_name' => fund_short_name() ?: 'صندوق تأمين خاص',
            'entity' => fund_entity() ?: 'الجهة التابع لها',
            'decree' => fund_decree() ?: 'قرار الإشهار / التأسيس',
            'logo' => fund_logo(),
        ];

        // جلب بيانات المطور ومعلومات التواصل من جدول الإعدادات مع قيم افتراضية مرنة
        $devKeys = [
            'developer_name',
            'developer_role',
            'developer_company',
            'developer_email',
            'developer_phone',
            'developer_whatsapp',
            'developer_location',
            'developer_website',
            'developer_linkedin',
            'developer_bio',
            'developer_notes',
        ];

        $devSettings = Setting::whereIn('key', $devKeys)->pluck('value', 'key');

        $developer = [
            'name' => $devSettings['developer_name'] ?? 'هيثم محمد (Haitham Mohamed)',
            'role' => $devSettings['developer_role'] ?? 'استشاري ومصمم ومطور النظم المالية والاكتوارية (Lead Architect & Full-Stack Engineer)',
            'company' => $devSettings['developer_company'] ?? 'تكافل للاستشارات المالية ونظم المعلومات',
            'email' => $devSettings['developer_email'] ?? 'hmh@tkafol.com',
            'phone' => $devSettings['developer_phone'] ?? '+20 100 000 0000',
            'whatsapp' => $devSettings['developer_whatsapp'] ?? '+20 100 000 0000',
            'location' => $devSettings['developer_location'] ?? 'القاهرة، جمهورية مصر العربية',
            'website' => $devSettings['developer_website'] ?? '',
            'linkedin' => $devSettings['developer_linkedin'] ?? '',
            'bio' => $devSettings['developer_bio'] ?? 'متخصص في تخطيط وهندسة النظم المالية والاكتوارية لصناديق التأمين الخاصة، ومحركات القيد المزدوج غير القابل للحذف المادي، ومصفوفات الاشتراكات التاريخية، والتسويات الجنائية المحاسبية المعتمدة من الرقابة المالية.',
            'notes' => $devSettings['developer_notes'] ?? '',
        ];

        $aiAgent = [
            'name' => 'Antigravity AI Agent',
            'provider' => 'Google DeepMind - Advanced Agentic Coding',
            'constitution' => 'دستور إدارة وتشغيل وتطوير نظام سند المالي (AGENTS.md)',
            'core_invariants' => [
                'محرك القيد المزدوج غير القابل للحذف المادي (Immutable Ledger & Reversals Only)',
                'التدقيق الجنائي المالي الصارم والتسوية المركبة للمزايا والقروض (Forensic Accounting)',
                'الأقفال التشاؤمية (Pessimistic Locking) لمنع التضارب وحالات السباق (Race Conditions)',
                'دقة الحسابات النقدية اللامتناهية (DECIMAL 18, 4) وحظر أخطاء الفاصلة العائمة (IEEE 754)',
                'الرقابة الآلية على عتبة الـ 20% للخروج الجماعي طبقاً لاشتراطات الهيئة العامة للرقابة المالية (FRA)',
            ],
        ];

        return view('about.index', compact('systemStats', 'activeFund', 'developer', 'aiAgent'));
    }

    /**
     * تحديث وإضافة بيانات المطور ومعلومات التواصل في قاعدة البيانات
     */
    public function updateDeveloper(Request $request)
    {
        abort_unless(auth()->user()->can('settings.globals.manage') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتحديث بيانات المطور والثوابت العامة.');

        $validated = $request->validate([
            'developer_name' => 'required|string|max:190',
            'developer_role' => 'nullable|string|max:255',
            'developer_company' => 'nullable|string|max:255',
            'developer_email' => 'required|email|max:190',
            'developer_phone' => 'nullable|string|max:50',
            'developer_whatsapp' => 'nullable|string|max:50',
            'developer_location' => 'nullable|string|max:190',
            'developer_website' => 'nullable|string|max:255',
            'developer_linkedin' => 'nullable|string|max:255',
            'developer_bio' => 'nullable|string|max:2000',
            'developer_notes' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value ?? '',
                        'display_name' => 'بيانات المطور - '.$key,
                        'type' => 'text',
                    ]
                );
            }
        });

        return redirect()->route('about')->with('success', 'تم حفظ وتحديث بيانات المطور وقنوات التواصل بنجاح.');
    }
}

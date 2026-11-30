<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AttachmentController extends Controller
{
    /**
     * القائمة المركزية الموحدة للأنواع المسموح بربط المستندات بها (ATT-03)
     */
    public const ATTACHABLE_TYPES = [
        'members' => [
            'class' => Member::class,
            'label' => 'مستندات الأعضاء والاشتراكات',
            'short_label' => 'ملف عضو',
            'view_perm' => 'members.view',
            'manage_perm' => 'members.manage',
        ],
        'vouchers' => [
            'class' => Voucher::class,
            'label' => 'إيصالات السداد وأوامر الدفع',
            'short_label' => 'سند مالي / أمر دفع',
            'view_perm' => 'journal_entry.view',
            'manage_perm' => 'journal_entry.create',
        ],
        'claims' => [
            'class' => BenefitClaim::class,
            'label' => 'مطالبات المزايا والمكافآت',
            'short_label' => 'مطالبة ميزة تأمينية',
            'view_perm' => 'benefits.view',
            'manage_perm' => 'benefits.create',
        ],
        'loans' => [
            'class' => Loan::class,
            'label' => 'عقود القروض والضمانات',
            'short_label' => 'ملف قرض / ضمان',
            'view_perm' => 'loans.view',
            'manage_perm' => 'loans.manage',
        ],
    ];

    /**
     * القائمة البيضاء للنماذج المسموح بربط المستندات بها
     */
    public const ALLOWED_ATTACHABLE_TYPES = [
        'App\Models\Member' => Member::class,
        'App\Models\Voucher' => Voucher::class,
        'App\Models\BenefitClaim' => BenefitClaim::class,
        'App\Models\Loan' => Loan::class,
        'Member' => Member::class,
        'Voucher' => Voucher::class,
        'BenefitClaim' => BenefitClaim::class,
        'Loan' => Loan::class,
        'members' => Member::class,
        'vouchers' => Voucher::class,
        'claims' => BenefitClaim::class,
        'loans' => Loan::class,
    ];

    /**
     * تحويل نوع المرفق إلى الصنف الفعلي
     */
    protected function resolveAttachableType(?string $type): ?string
    {
        if (! $type) {
            return null;
        }

        return self::ALLOWED_ATTACHABLE_TYPES[$type] ?? null;
    }

    /**
     * التحقق من صلاحية الوصول للمستند بناءً على الكيان الأصلي المرتبط به
     */
    protected function checkAttachmentAccess(Attachment $attachment, string $action = 'view'): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'غير مصرح بالوصول.');
        }

        if ($user->hasRole('super_admin')) {
            return;
        }

        $type = $this->resolveAttachableType($attachment->attachable_type) ?? $attachment->attachable_type;

        if ($action === 'view') {
            $canAccess = match ($type) {
                Member::class => $user->can('members.view'),
                Voucher::class => $user->can('journal_entry.view'),
                BenefitClaim::class => $user->can('benefits.view'),
                Loan::class => $user->can('loans.view'),
                default => false,
            };
        } else { // 'delete'
            $canAccess = match ($type) {
                Member::class => $user->can('members.manage'),
                Voucher::class => $user->can('journal_entry.create') || $user->can('journal_entry.delete'),
                BenefitClaim::class => $user->can('benefits.create') || $user->can('benefits.manage') || $user->can('benefits.approve'),
                Loan::class => $user->can('loans.manage') || $user->can('loans.create'),
                default => false,
            };
        }

        abort_unless($canAccess, 403, 'غير مصرح لك بإجراء هذه العملية على المستند.');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $allowedTypesForUser = [];

        if ($user && $user->hasRole('super_admin')) {
            $allowedTypesForUser = [
                Member::class,
                Voucher::class,
                BenefitClaim::class,
                Loan::class,
                'Member',
                'Voucher',
                'BenefitClaim',
                'Loan',
            ];
        } elseif ($user) {
            if ($user->can('members.view')) {
                $allowedTypesForUser[] = Member::class;
                $allowedTypesForUser[] = 'Member';
            }
            if ($user->can('journal_entry.view')) {
                $allowedTypesForUser[] = Voucher::class;
                $allowedTypesForUser[] = 'Voucher';
            }
            if ($user->can('benefits.view')) {
                $allowedTypesForUser[] = BenefitClaim::class;
                $allowedTypesForUser[] = 'BenefitClaim';
            }
            if ($user->can('loans.view')) {
                $allowedTypesForUser[] = Loan::class;
                $allowedTypesForUser[] = 'Loan';
            }
        }

        if (empty($allowedTypesForUser)) {
            abort(403, 'غير مصرح لك بالاطلاع على الأرشيف الإلكتروني.');
        }

        $query = Attachment::with(['uploader', 'attachable'])
            ->whereIn('attachable_type', $allowedTypesForUser)
            ->latest();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('file_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('type')) {
            $typeMap = [
                'members' => Member::class,
                'vouchers' => Voucher::class,
                'claims' => BenefitClaim::class,
                'loans' => Loan::class,
            ];

            if (isset($typeMap[$request->type])) {
                $resolvedFilter = $typeMap[$request->type];
                if (! in_array($resolvedFilter, $allowedTypesForUser, true)) {
                    abort(403, 'غير مصرح لك باستعراض مرفقات هذا القسم.');
                }
                $query->where(function ($q) use ($resolvedFilter) {
                    $q->where('attachable_type', $resolvedFilter)
                        ->orWhere('attachable_type', class_basename($resolvedFilter));
                });
            }
        }

        $attachments = $query->paginate(20)->appends($request->all());

        $totalFiles = Attachment::whereIn('attachable_type', $allowedTypesForUser)->count();
        $totalSizeBytes = Attachment::whereIn('attachable_type', $allowedTypesForUser)->sum('file_size');
        $totalSizeFormatted = $totalSizeBytes >= 1048576
            ? number_format($totalSizeBytes / 1048576, 2).' ميجابايت'
            : number_format($totalSizeBytes / 1024, 1).' كيلوبايت';

        $pdfCount = Attachment::whereIn('attachable_type', $allowedTypesForUser)->where('mime_type', 'application/pdf')->count();
        $imageCount = Attachment::whereIn('attachable_type', $allowedTypesForUser)->where('mime_type', 'like', 'image/%')->count();

        $vouchers = ($user && ($user->hasRole('super_admin') || $user->can('journal_entry.view')))
            ? Voucher::select('id', 'voucher_number', 'amount')->latest()->take(30)->get()
            : collect();

        $claims = ($user && ($user->hasRole('super_admin') || $user->can('benefits.view')))
            ? BenefitClaim::with('member')->latest()->take(30)->get()
            : collect();

        $loans = ($user && ($user->hasRole('super_admin') || $user->can('loans.view')))
            ? Loan::with('member')->latest()->take(30)->get()
            : collect();

        return view('attachments.index', compact(
            'attachments',
            'totalFiles',
            'totalSizeFormatted',
            'pdfCount',
            'imageCount',
            'vouchers',
            'claims',
            'loans'
        ));
    }

    public function store(Request $request)
    {
        $allowedKeys = array_keys(self::ALLOWED_ATTACHABLE_TYPES);

        $request->validate([
            'attachable_type' => ['required', 'string', Rule::in($allowedKeys)],
            'attachable_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx|max:10240',
        ]);

        $resolvedType = self::ALLOWED_ATTACHABLE_TYPES[$request->attachable_type];

        // التحقق من وجود الكيان المطلوب إرفاق المستند إليه
        $targetModel = $resolvedType::find($request->attachable_id);
        if (! $targetModel) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'attachable_id' => 'السجل المطلوب إرفاق المستند إليه غير موجود.',
            ]);
        }

        // التحقق من صلاحية الحفظ/الإدارة على الكيان المرتبط
        $user = auth()->user();
        if ($user && ! $user->hasRole('super_admin')) {
            $canStore = match ($resolvedType) {
                Member::class => $user->can('members.manage'),
                Voucher::class => $user->can('journal_entry.create') || $user->can('vouchers.manage'),
                BenefitClaim::class => $user->can('benefits.create') || $user->can('benefits.manage'),
                Loan::class => $user->can('loans.manage') || $user->can('loans.create'),
                default => false,
            };
            abort_unless($canStore, 403, 'غير مصرح لك بإرفاق مستندات لهذا السجل.');
        }

        $file = $request->file('file');
        $filePath = $file->store('attachments/'.strtolower(class_basename($resolvedType)));

        // احتساب نوع الوسائط الحقيقي من محتوى الملف خادمياً بدلاً من الاعتماد على رأس العميل غير الموثوق
        $serverMimeType = $file->getMimeType() ?: 'application/octet-stream';

        Attachment::create([
            'attachable_type' => $resolvedType,
            'attachable_id' => $request->attachable_id,
            'title' => $request->title,
            'file_path' => $filePath,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $serverMimeType,
            'file_size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);

        return back()->with('success', 'تم حفظ وأرشفة المستند الإلكتروني بنجاح.');
    }

    public function preview($id)
    {
        $attachment = Attachment::findOrFail($id);
        $this->checkAttachmentAccess($attachment, 'view');

        if (! Storage::exists($attachment->file_path)) {
            abort(404, 'الملف غير موجود');
        }

        $fileBytes = Storage::get($attachment->file_path);

        $safeExtensionMimeMap = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];

        $ext = strtolower(pathinfo($attachment->file_name, PATHINFO_EXTENSION));
        $expectedMime = $safeExtensionMimeMap[$ext] ?? null;

        // فحص هل المحتوى يحتوي وسوم HTML أو كود برمجي غير آمن للمعاينة المباشرة (ATT-04)
        $head = substr($fileBytes, 0, 1024);
        $hasHtmlOrScript = (bool) preg_match('/<\s*(script|html|body|svg|xml|iframe|embed|object|applet|\?php)/i', $head);

        $isSafeInline = $expectedMime !== null &&
            $expectedMime === $attachment->mime_type &&
            ! $hasHtmlOrScript;

        $disposition = $isSafeInline ? 'inline' : 'attachment';
        $contentType = $isSafeInline ? $expectedMime : 'application/octet-stream';

        return response($fileBytes, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => $disposition.'; filename="'.$attachment->file_name.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download($id)
    {
        $attachment = Attachment::findOrFail($id);
        $this->checkAttachmentAccess($attachment, 'view');

        if (! Storage::exists($attachment->file_path)) {
            return back()->with('error', 'الملف غير موجود.');
        }

        return Storage::download($attachment->file_path, $attachment->file_name);
    }

    public function destroy($id)
    {
        $attachment = Attachment::findOrFail($id);
        $this->checkAttachmentAccess($attachment, 'delete');

        $oldValues = $attachment->toArray();

        // توثيق عملية الحذف في سجل التدقيق المالي الجنائي (ATT-05)
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'attachment.delete',
            'auditable_type' => Attachment::class,
            'auditable_id' => $attachment->id,
            'metadata' => [
                'title' => $attachment->title,
                'file_name' => $attachment->file_name,
                'attachable_type' => $attachment->attachable_type,
                'attachable_id' => $attachment->attachable_id,
                'old_values' => $oldValues,
            ],
        ]);

        // أرشفة ناعمة (Soft Delete) للمستند مع الحفاظ على الملف التوثيقي لأغراض التدقيق
        $attachment->delete();

        return back()->with('success', 'تم حذف المستند ونقله إلى سلة المحذوفات بالأرشيف بنجاح.');
    }
}

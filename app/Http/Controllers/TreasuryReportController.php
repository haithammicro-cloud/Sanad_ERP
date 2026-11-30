<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TreasuryReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'type' => 'nullable|in:receipt,payment',
        ]);

        // 1. تحديد تواريخ افتراضية مع وضوح مؤشر النافذة الافتراضية للمستخدم (TRS-03)
        $isDefaultPeriod = ! $request->filled('from') && ! $request->filled('to');
        $from = $request->input('from', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $to = $request->input('to', Carbon::now()->format('Y-m-d'));

        // 2. بناء الاستعلام لجلب السندات ضمن هذه الفترة مع تحميل العلاقات المرجعية
        $query = Voucher::with(['member', 'journalEntry'])->whereBetween('voucher_date', [$from, $to]);

        // 3. تطبيق فلتر (نوع السند: قبض أو صرف) إذا اختاره المستخدم
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // 4. تطبيق الترتيب (الأحدث أو الأقدم) عبر قائمة بيضاء صارمة لمنع حقن SQL (TRS-01)
        $sortDirection = strtolower((string) $request->input('sort', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy('voucher_date', $sortDirection)->orderBy('id', $sortDirection);

        // 5. تنفيذ الاستعلام وجلب البيانات
        $vouchers = $query->get();

        // 6. حساب الإجماليات (مع الحفاظ الدقيق على الأرقام المرجعية وصافي السيولة بعد الإلغاء) (TRS-03)
        $totalReceipts = (float) $vouchers->where('type', 'receipt')->sum('amount');
        $totalPayments = (float) $vouchers->where('type', 'payment')->sum('amount');
        $netCashMovement = round($totalReceipts - $totalPayments, 2);

        // تمييز وحصر سندات التسوية العكسية والإلغاء
        $cancelledVouchersCount = $vouchers->filter->isOffsetOrCancelled()->count();
        $cancelledAmount = (float) $vouchers->filter->isOffsetOrCancelled()->sum('amount');

        // 7. إرسال البيانات إلى شاشة العرض
        return view('reports.treasury', compact(
            'vouchers',
            'from',
            'to',
            'isDefaultPeriod',
            'totalReceipts',
            'totalPayments',
            'netCashMovement',
            'cancelledVouchersCount',
            'cancelledAmount'
        ));
    }
}

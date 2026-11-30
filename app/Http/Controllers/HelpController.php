<?php

namespace App\Http\Controllers;

use App\Models\Faq;

class HelpController extends Controller
{
    public function index()
    {
        // جلب الأسئلة الشائعة المفعلة مرتبة ومقسمة حسب التصنيف
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->get();
        $faqCategories = $faqs->groupBy(fn ($item) => $item->category ?: 'عام');

        return view('help.index', compact('faqs', 'faqCategories'));
    }
}

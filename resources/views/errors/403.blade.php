@extends('layouts.app')

@section('content')
@php
    $path = request()->path();
    $msg = $exception->getMessage() ?: '';
    $isBenefitClaim = str_contains($path, 'benefits') || str_contains($path, 'claims') || str_contains($msg, 'المطالبة');
    $isLoan = str_contains($path, 'loans') || str_contains($path, 'memos') || str_contains($msg, 'القروض') || str_contains($msg, 'المذكرة') || str_contains($msg, 'قرض');

    $itemType = $isBenefitClaim ? 'مطالبة الميزة التأمينية' : ($isLoan ? 'مذكرة القروض' : 'المعاملة المالية');
    $listRoute = $isBenefitClaim ? route('benefits.claims.index') : ($isLoan ? route('loans.approvals') : url('/'));
    $listLabel = $isBenefitClaim ? 'سجل مطالبات المزايا التأمينية' : ($isLoan ? 'مذكرات القروض والاعتمادات' : 'الرئيسية');
    $listIcon = $isBenefitClaim ? 'fa-file-invoice-dollar' : ($isLoan ? 'fa-file-signature' : 'fa-home');
    $settingsTab = $isBenefitClaim ? 'benefits' : 'loans';
@endphp

<div class="container py-5 text-center" dir="rtl">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-8">
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                <div class="card-header bg-danger text-white py-4">
                    <i class="fas fa-user-shield fa-4x mb-3"></i>
                    <h2 class="fw-bold mb-0">خطأ 403 - إجراء غير مصرح به</h2>
                </div>
                <div class="card-body p-4 p-md-5 bg-white">
                    <div class="alert alert-danger py-3 px-4 mb-4 fs-5 fw-bold text-dark border-2 border-danger text-start">
                        <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                        {{ $msg ?: 'ليس لديك الصلاحية الكافية لتنفيذ هذا الإجراء.' }}
                    </div>

                    @if(str_contains($msg, 'Maker-Checker') || str_contains($msg, 'الفصل بين المهام'))
                    <div class="card border border-warning bg-light p-4 mb-4 text-start rounded-3 shadow-sm">
                        <h5 class="fw-bold text-dark mb-2">
                            <i class="fas fa-info-circle text-warning me-2"></i> توضيح رقابي ولائحي (مبدأ الفصل بين المهام Maker-Checker):
                        </h5>
                        <p class="text-muted mb-3 leading-relaxed">
                            يطبق النظام المالي للصندوق واشتراطات الهيئة العامة للرقابة المالية (قرار 548 لسنة 1994) مبدأ <strong>الفصل بين المهام والرقابة الثنائية (Four-Eyes Principle / Maker-Checker)</strong>.
                            بموجب هذا المبدأ الرقابي الحاكم، <u>لا يجوز للمستخدم الذي قام بإنشاء أو إدخال {{ $itemType }} أن يعتمدها أو يصرفها بنفسه</u>، حتى وإن كان يحمل صلاحيات مدير عام النظام، لضمان التدقيق الداخلي المزدوج ومنع الانفراد بالقرار المالي.
                        </p>
                        <h6 class="fw-bold text-dark mb-2">كيفية إتمام الاعتماد:</h6>
                        <ol class="text-muted mb-0 small ps-3">
                            <li class="mb-2"><strong>تسجيل الدخول بحساب مستخدم آخر:</strong> يقوم مراجع أو محاسب آخر يحمل صلاحية الاعتماد (Checker) بمراجعة {{ $itemType }} واعتمادها رسمياً.</li>
                            <li><strong>أو إلغاء تفعيل مبدأ الفصل بين المهام:</strong> إذا كنت تدير النظام بمفردك أو في بيئة تجريبية، يمكنك إلغاء تفعيل هذا المبدأ الرقابي عبر مفتاح التبديل من <a href="{{ route('settings.fund.index', ['tab' => $settingsTab]) }}" class="fw-bold text-primary text-decoration-underline">إعدادات الصندوق ({{ $isBenefitClaim ? 'تبويب معادلات المزايا' : 'تبويب نظام القروض' }})</a>.</li>
                        </ol>
                    </div>
                    @endif

                    <div class="d-flex justify-content-center flex-wrap gap-2 mt-4">
                        <button onclick="window.history.back()" class="btn btn-secondary px-4 py-2 fw-bold">
                            <i class="fas fa-arrow-right me-1"></i> العودة للصفحة السابقة
                        </button>
                        <a href="{{ $listRoute }}" class="btn btn-primary px-4 py-2 fw-bold">
                            <i class="fas {{ $listIcon }} me-1"></i> {{ $listLabel }}
                        </a>
                        <a href="{{ route('settings.fund.index', ['tab' => $settingsTab]) }}" class="btn btn-outline-dark px-4 py-2 fw-bold">
                            <i class="fas fa-sliders-h me-1"></i> إعدادات الصندوق والرقابة
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

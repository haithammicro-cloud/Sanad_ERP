@extends('layouts.app')

@section('content')
<style>
    .tree-root { list-style-type: none; padding: 0; margin: 0; }
    .tree-child { list-style-type: none; padding-right: 20px; border-right: 2px solid #d1d7db; margin-right: 12px; margin-top: 5px; }
    .account-item { background: #fff; padding: 8px 12px; margin-bottom: 6px; border-radius: 6px; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; transition: 0.2s;}
    .account-item:hover { background-color: #f8fafc; border-color: #cbd5e1; box-shadow: 0 2px 4px rgba(0,0,0,0.04); }
    .account-code { font-weight: bold; color: #475569; display: inline-block; width: 65px; }
    .parent-node { font-weight: bold; background-color: #f8fafc; }
    .btn-edit { font-size: 0.78rem; padding: 2px 10px; }
    
    /* ألوان تمييز أنواع الحسابات */
    .type-asset { border-right: 5px solid #0d6efd; }
    .type-liability { border-right: 5px solid #dc3545; }
    .type-equity { border-right: 5px solid #ffc107; }
    .type-revenue { border-right: 5px solid #198754; }
    .type-expense { border-right: 5px solid #6c757d; }
</style>

<div class="container-fluid px-3 px-md-4 py-3" dir="rtl"> 

    <!-- Header & Breadcrumbs -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('journal_entries.index') }}" class="text-decoration-none">المالية والحسابات</a></li>
                    <li class="breadcrumb-item active" aria-current="page">دليل وشجرة الحسابات</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-1">📊 دليل وشجرة الحسابات المالية (Chart of Accounts)</h2>
            <p class="text-muted mb-0">الأساس المحاسبي السيادي لتعريف بنود الحسابات (البنوك، الخزينة، الاشتراكات، القروض، المزايا) وتحديد طبيعتها (مدين أم دائن) لتوليد القيود والسندات.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('journal_entries.index') }}" class="btn btn-outline-dark fw-bold shadow-sm">
                <i class="fas fa-book me-1"></i> دفتر اليومية العامة
            </a>
            <button class="btn btn-success px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addAccountModal">
                <i class="fas fa-plus-circle me-1"></i> + إضافة حساب مالي جديد
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm fw-bold" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger shadow-sm fw-bold">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- بطاقة توضيحية لقواعد طبيعة الحسابات (المدين والدائن) -->
    <div class="card shadow-sm border-0 mb-4 bg-white border-start border-4 border-primary">
        <div class="card-body p-3">
            <div class="row g-2 text-center align-items-center">
                <div class="col-lg-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-light">
                        <span class="badge bg-primary px-2 py-1 mb-1">مدين (Debit) ⬆️</span>
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">الأصول والممتلكات (1)</div>
                        <small class="text-muted" style="font-size: 0.72rem;">البنوك، الخزينة، القروض</small>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-light">
                        <span class="badge bg-danger px-2 py-1 mb-1">دائن (Credit) ⬇️</span>
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">الخصوم والالتزامات (2)</div>
                        <small class="text-muted" style="font-size: 0.72rem;">الأمانات، مستحقات الصرف</small>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <div class="p-2 border rounded bg-light">
                        <span class="badge bg-warning text-dark px-2 py-1 mb-1">دائن (Credit) ⬇️</span>
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">حقوق الملكية (3)</div>
                        <small class="text-muted" style="font-size: 0.72rem;">المال الاحتياطي، رأس المال</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-6">
                    <div class="p-2 border rounded bg-light">
                        <span class="badge bg-success px-2 py-1 mb-1">دائن (Credit) ⬇️</span>
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">الإيرادات والموارد (4)</div>
                        <small class="text-muted" style="font-size: 0.72rem;">الاشتراكات، عوائد القروض والاستثمار</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="p-2 border rounded bg-light">
                        <span class="badge bg-secondary px-2 py-1 mb-1">مدين (Debit) ⬆️</span>
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">المصروفات والمزايا (5)</div>
                        <small class="text-muted" style="font-size: 0.72rem;">المزايا التأمينية، المصروفات الإدارية</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $groupedAccounts = $mainAccounts->groupBy('type');
        
        $types = [
            'asset'     => [
                'title' => 'الأصول والممتلكات',
                'nature' => 'طبيعته: مدين (Debit)',
                'rule' => 'يزيد بالمدين / ينقص بالدائن',
                'nature_badge' => 'bg-primary',
                'color' => 'primary',
                'icon' => '🏢',
                'css' => 'type-asset',
                'code_prefix' => 'كود يبدأ بـ (1)',
            ],
            'liability' => [
                'title' => 'الخصوم والالتزامات',
                'nature' => 'طبيعته: دائن (Credit)',
                'rule' => 'يزيد بالدائن / ينقص بالمدين',
                'nature_badge' => 'bg-danger',
                'color' => 'danger',
                'icon' => '⚖️',
                'css' => 'type-liability',
                'code_prefix' => 'كود يبدأ بـ (2)',
            ],
            'equity'    => [
                'title' => 'حقوق الملكية والاحتياطيات',
                'nature' => 'طبيعته: دائن (Credit)',
                'rule' => 'يزيد بالدائن / ينقص بالمدين',
                'nature_badge' => 'bg-warning text-dark',
                'color' => 'warning text-dark',
                'icon' => '💎',
                'css' => 'type-equity',
                'code_prefix' => 'كود يبدأ بـ (3)',
            ],
            'revenue'   => [
                'title' => 'الإيرادات والموارد',
                'nature' => 'طبيعته: دائن (Credit)',
                'rule' => 'يزيد بالدائن / ينقص بالمدين',
                'nature_badge' => 'bg-success',
                'color' => 'success',
                'icon' => '📈',
                'css' => 'type-revenue',
                'code_prefix' => 'كود يبدأ بـ (4)',
            ],
            'expense'   => [
                'title' => 'المصروفات والمزايا التأمينية',
                'nature' => 'طبيعته: مدين (Debit)',
                'rule' => 'يزيد بالمدين / ينقص بالدائن',
                'nature_badge' => 'bg-secondary',
                'color' => 'secondary',
                'icon' => '📉',
                'css' => 'type-expense',
                'code_prefix' => 'كود يبدأ بـ (5)',
            ],
        ];
    @endphp

    <div class="row">
        @foreach($types as $typeKey => $typeData)
            @if($groupedAccounts->has($typeKey))
                <div class="col-lg-6 col-xl-4 mb-4"> 
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-header bg-{{ $typeData['color'] }} bg-gradient text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fs-5 me-1">{{ $typeData['icon'] }}</span>
                                <span>{{ $typeData['title'] }}</span>
                            </div>
                            <span class="badge bg-white text-dark shadow-sm" style="font-size: 0.72rem;">
                                {{ $typeData['nature'] }}
                            </span>
                        </div>
                        <div class="card-body p-3 bg-white">
                            <div class="small text-muted mb-2 border-bottom pb-1 d-flex justify-content-between">
                                <span>{{ $typeData['code_prefix'] }}</span>
                                <span class="fw-bold">{{ $typeData['rule'] }}</span>
                            </div>
                            <ul class="tree-root">
                                @foreach($groupedAccounts[$typeKey] as $mainAccount)
                                    <li>
                                        <div class="account-item parent-node {{ $typeData['css'] }}">
                                            <div>
                                                <span class="account-code text-primary font-monospace">[{{ $mainAccount->code }}]</span> 
                                                <strong>{{ $mainAccount->name }}</strong>
                                                @if(!$mainAccount->is_active)
                                                    <span class="badge bg-danger ms-1" style="font-size:0.6rem;">موقوف</span>
                                                @endif
                                            </div>
                                            <button class="btn btn-sm btn-outline-primary btn-edit bg-white shadow-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $mainAccount->id }}">
                                                <i class="fas fa-edit"></i> تعديل
                                            </button>
                                        </div>

                                        @if($mainAccount->children->count() > 0)
                                            <ul class="tree-child">
                                                @foreach($mainAccount->children as $child)
                                                    <li>
                                                        <div class="account-item">
                                                            <div>
                                                                <span class="account-code text-secondary font-monospace">[{{ $child->code }}]</span> 
                                                                {{ $child->name }}
                                                                @if(!$child->is_active) 
                                                                    <span class="badge bg-danger ms-1" style="font-size:0.6rem;">موقوف</span> 
                                                                @endif
                                                            </div>
                                                            <button class="btn btn-sm btn-outline-secondary btn-edit shadow-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $child->id }}">
                                                                <i class="fas fa-edit"></i> تعديل
                                                            </button>
                                                        </div>
                                                    </li>
                                                    @include('accounting._edit_account_modal', ['account' => $child, 'typeData' => $typeData])
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                    @include('accounting._edit_account_modal', ['account' => $mainAccount, 'typeData' => $typeData])
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>

<!-- نافذة إضافة حساب مالي جديد (Modal) -->
<div class="modal fade" id="addAccountModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('accounts.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-1"></i> تعريف حساب مالي جديد بالدليل</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="fw-bold mb-1 text-dark">كود الحساب (رقم الحساب) <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control font-monospace" required placeholder="مثال: 1104 أو 5103">
                        <small class="text-muted">يبدأ بـ 1 للأصول، 2 للخصوم، 3 للملكية، 4 للإيرادات، 5 للمصروفات</small>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold mb-1 text-dark">اسم الحساب المالي <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="مثال: البنك الأهلي - حساب جاري أو مصروفات بوفية ونظافة">
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold mb-1 text-dark">طبيعة الحساب والتصنيف المالي <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" id="accountTypeSelector" required onchange="updateNatureText()">
                            <option value="asset" data-nature="مدين (Debit)" data-rule="يزيد بالمدين وينقص بالدائن (مثل البنوك والخزينة)">1. أصول وممتلكات [طبيعته: مدين Debit] (البنوك، الخزينة، القروض)</option>
                            <option value="liability" data-nature="دائن (Credit)" data-rule="يزيد بالدائن وينقص بالمدين (مثل الأمانات ومستحقات الموردين)">2. خصوم والتزامات [طبيعته: دائن Credit] (الأمانات، المستحقات)</option>
                            <option value="equity" data-nature="دائن (Credit)" data-rule="يزيد بالدائن وينقص بالمدين (مثل المال الاحتياطي للصندوق)">3. حقوق ملكية واحتياطيات [طبيعته: دائن Credit] (المال الاحتياطي)</option>
                            <option value="revenue" data-nature="دائن (Credit)" data-rule="يزيد بالدائن وينقص بالمدين (مثل الاشتراكات وعوائد الاستثمار)">4. إيرادات وموارد [طبيعته: دائن Credit] (الاشتراكات، عوائد القروض)</option>
                            <option value="expense" data-nature="مدين (Debit)" data-rule="يزيد بالمدين وينقص بالدائن (مثل المزايا التأمينية والمصروفات الإدارية)">5. مصروفات ومزايا [طبيعته: مدين Debit] (المزايا المنصرفة، المصروفات)</option>
                        </select>
                        <div id="natureInfoBox" class="p-2 mt-2 rounded bg-light border small text-primary fw-bold">
                            ℹ️ طبيعة هذا الحساب: مدين (Debit) — يزيد عند تسجيله كطرف مَدين، وينقص عند تسجيله كطرف دائن.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold mb-1 text-dark">يتفرع من (الحساب الأب - اختياري)</label>
                        <select name="parent_id" class="form-select">
                            <option value="">-- حساب رئيسي مستقل (مستوى أول) --</option>
                            @foreach($allAccounts as $acc)
                                <option value="{{ $acc->id }}">[{{ $acc->code }}] {{ $acc->name }} ({{ $acc->type }})</option>
                            @endforeach
                        </select>
                        <small class="text-muted">إذا كان حساباً فرعياً اختر الحساب الرئيسي التابع له</small>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">
                        <i class="fas fa-save me-1"></i> حفظ وإضافة الحساب للدليل
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function updateNatureText() {
        const sel = document.getElementById('accountTypeSelector');
        const opt = sel.options[sel.selectedIndex];
        const nature = opt.getAttribute('data-nature');
        const rule = opt.getAttribute('data-rule');
        document.getElementById('natureInfoBox').innerHTML = 
            `ℹ️ طبيعة هذا الحساب: <strong>${nature}</strong> — القاعدة المحاسبية: ${rule}.`;
    }
</script>
@endsection
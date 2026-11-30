@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl">
    
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1"><i class="fas fa-receipt text-success me-2"></i>إنشاء سند مالي (قبض / صرف) مجمع ومتعدد البنود</h3>
            <p class="text-muted mb-0">التحكم في نوع السند ورقم السند يدوياً أو آلياً، مع إمكانية إضافة وتوزيع أكثر من نوع سداد وبند في السند الواحد.</p>
        </div>
        <div class="d-flex gap-2">
            @can('settings.view')
                <a href="{{ route('payment-methods.index') }}" class="btn btn-outline-dark btn-sm fw-bold shadow-sm">
                    <i class="fas fa-credit-card me-1"></i> طرق الدفع والحسابات
                </a>
            @endcan
            <a href="{{ route('voucher-types.index') }}" class="btn btn-outline-primary btn-sm fw-bold shadow-sm">
                <i class="fas fa-tags me-1"></i> إدارة أنواع السندات
            </a>
            <a href="{{ route('vouchers.index') }}" class="btn btn-secondary btn-sm fw-bold shadow-sm">
                ← العودة لسجل السندات
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger shadow-sm py-2 fw-bold">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm bg-white">
        <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
            <span><i class="fas fa-edit me-1"></i> تفاصيل السند المالي وتوزيعه المحاسبي</span>
            <div class="btn-group btn-group-sm" role="group">
                <input type="radio" class="btn-check" name="voucher_mode" id="mode_single" value="single" autocomplete="off" checked>
                <label class="btn btn-outline-light" for="mode_single">سند بسيط (بند واحد)</label>

                <input type="radio" class="btn-check" name="voucher_mode" id="mode_multi" value="multi" autocomplete="off">
                <label class="btn btn-outline-warning" for="mode_multi">سند متعدد البنود وأنواع السداد 📑</label>
            </div>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('vouchers.store') }}" method="POST" id="voucherForm">
                @csrf

                <!-- صف النوع ورقم السند والتاريخ -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <label for="voucher_type_id" class="form-label fw-bold text-dark">
                            فئة ونوع السند المالي
                        </label>
                        <select name="voucher_type_id" id="voucher_type_id" class="form-select">
                            <option value="">-- اختياري (تحديد فئة مخصصة) --</option>
                            @foreach($voucherTypes as $vt)
                                <option value="{{ $vt->id }}" 
                                        data-type="{{ $vt->type }}"
                                        data-account="{{ $vt->default_account_id }}"
                                        {{ old('voucher_type_id') == $vt->id ? 'selected' : '' }}>
                                    [{{ $vt->type === 'receipt' ? 'قبض' : 'صرف' }}] {{ $vt->name }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">تحديد مسمى ونوع السند المالي</small>
                    </div>

                    <div class="col-md-3">
                        <label for="type" class="form-label fw-bold text-dark">طبيعة السند <span class="text-danger">*</span></label>
                        <select name="type" id="type" class="form-select font-monospace" required>
                            <option value="receipt" {{ old('type') == 'receipt' ? 'selected' : '' }}>سند قبض (توريد / تحصيل خزينة/بنك)</option>
                            <option value="payment" {{ old('type') == 'payment' ? 'selected' : '' }}>سند صرف (أمر دفع / مصروف / ميزة)</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="voucher_number" class="form-label fw-bold text-dark">رقم السند (دفتري / يدوي)</label>
                        <input type="text" name="voucher_number" id="voucher_number" class="form-control font-monospace" 
                               value="{{ old('voucher_number') }}" 
                               placeholder="توليد تلقائي إذا تُرك فارغاً...">
                        <small class="text-muted d-block mt-1">أدخل الرقم يدوياً أو اتركه لتوليده تلقائياً</small>
                    </div>

                    <div class="col-md-3">
                        <label for="voucher_date" class="form-label fw-bold text-dark">تاريخ السند <span class="text-danger">*</span></label>
                        <input type="date" name="voucher_date" id="voucher_date" class="form-control" value="{{ old('voucher_date', date('Y-m-d')) }}" required>
                    </div>
                </div>

                <!-- صف العضو وطريقة الدفع والمبلغ -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <label for="member_id" class="form-label fw-bold text-dark">العضو المعني (اختياري)</label>
                        <select name="member_id" id="member_id" class="form-select select2-ajax-members" style="width: 100%;">
                            <option value="">-- بدون ارتباط بعضو محدد (ابحث هنا) --</option>
                        </select>
                        <small class="text-muted d-block mt-1"><i class="fas fa-search text-primary"></i> ابحث بالاسم، الرقم القومي، أو الكود.</small>
                    </div>

                    <div class="col-md-4">
                        <label for="payment_method" class="form-label fw-bold text-dark">طريقة الدفع / التحصيل <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-select" required>
                            @include('partials.payment_method_options', ['selectedCode' => old('payment_method', 'cash'), 'showAccount' => true])
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="amount" class="form-label fw-bold text-dark">المبلغ الإجمالي للسند <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control font-monospace fs-5 fw-bold" value="{{ old('amount') }}" required min="0.01" placeholder="0.00">
                            <span class="input-group-text bg-light fw-bold">ج.م</span>
                        </div>
                        <small class="text-muted" id="amount_hint">في السند متعدد البنود، يتم احتساب المبلغ الإجمالي تلقائياً من مجموع البنود.</small>
                    </div>
                </div>

                <!-- جدول البنود وأنواع السداد المتعددة (يظهر في نمط السند المجمع) -->
                <div id="multi_items_section" class="mb-4 d-none">
                    <div class="card border border-primary bg-light shadow-sm mb-3">
                        <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                            <span>📋 بنود وتوزيعات السند المالي وأنواع السداد (Itemized Payment Lines)</span>
                            <button type="button" class="btn btn-sm btn-light fw-bold text-primary" id="btn_add_item">
                                <i class="fas fa-plus-circle me-1"></i> إضافة نوع سداد / بند جديد
                            </button>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0 text-center" id="items_table">
                                <thead class="table-secondary">
                                    <tr>
                                        <th style="width: 20%;">نوع السداد / البند</th>
                                        <th style="width: 30%;">البيان التفصيلي للبند</th>
                                        <th style="width: 20%;">الحساب الدفتري المقابل</th>
                                        <th style="width: 12%;">وسيلة السداد</th>
                                        <th style="width: 13%;">المبلغ (ج.م)</th>
                                        <th style="width: 5%;">حذف</th>
                                    </tr>
                                </thead>
                                <tbody id="items_tbody">
                                    <!-- Dynamic rows inserted here -->
                                </tbody>
                                <tfoot class="table-dark">
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold">إجمالي بنود وأنواع السداد:</td>
                                        <td class="fw-bold font-monospace fs-6" id="items_total_display">0.00 ج.م</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="notes" class="form-label fw-bold text-dark">البيان العام / الوصف التفصيلي <span class="text-danger">*</span></label>
                    <textarea name="notes" id="notes" rows="2" class="form-control" required placeholder="اكتب وصفاً أو بياناً شاملاً للسند المالي...">{{ old('notes') }}</textarea>
                </div>

                <hr class="text-muted">

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="small text-muted">
                        💡 سيتم قيد العملية محاسبياً بنظام القيد المزدوج المتوازن في دفتر اليومية فور الحفظ.
                    </span>
                    <button type="submit" class="btn btn-success fw-bold px-5 py-2 shadow-sm fs-6">
                        <i class="fas fa-save me-1"></i> حفظ وتوليد السند المالي
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Template for dynamic item row -->
<template id="item_row_template">
    <tr class="item-row">
        <td>
            <select name="items[INDEX][category]" class="form-select form-select-sm item-category" required>
                <option value="subscription">اشتراك شهري (حـ 4101)</option>
                <option value="loan_installment">قسط قرض - أصل (حـ 1103)</option>
                <option value="loan_interest">عائد وفائدة قرض (حـ 4103)</option>
                <option value="membership_fee">رسم اشتراك وعضوية (حـ 4102)</option>
                <option value="admin_expense">مصاريف إدارية (حـ 5102)</option>
                <option value="bank_charges">عمولات ومصاريف بنكية (حـ 5105)</option>
                <option value="other">بند / نوع سداد مخصص</option>
            </select>
        </td>
        <td>
            <input type="text" name="items[INDEX][description]" class="form-control form-control-sm" placeholder="بيان البند..." required>
        </td>
        <td>
            <select name="items[INDEX][account_id]" class="form-select form-select-sm item-account">
                <option value="">-- تلقائي حسب التصنيف --</option>
                @foreach($accounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="items[INDEX][payment_method]" class="form-select form-select-sm item-payment-method">
                <option value="">-- حسب السند --</option>
                @include('partials.payment_method_options')
            </select>
        </td>
        <td>
            <input type="number" step="0.01" min="0.01" name="items[INDEX][amount]" class="form-control form-control-sm item-amount font-monospace text-center fw-bold" placeholder="0.00" required>
        </td>
        <td>
            <button type="button" class="btn btn-outline-danger btn-sm btn-remove-row"><i class="fas fa-trash-alt"></i></button>
        </td>
    </tr>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let itemIndex = 0;
    const modeSingle = document.getElementById('mode_single');
    const modeMulti = document.getElementById('mode_multi');
    const multiSection = document.getElementById('multi_items_section');
    const amountInput = document.getElementById('amount');
    const amountHint = document.getElementById('amount_hint');
    const itemsTbody = document.getElementById('items_tbody');
    const template = document.getElementById('item_row_template');
    const totalDisplay = document.getElementById('items_total_display');
    const voucherTypeSelect = document.getElementById('voucher_type_id');
    const typeSelect = document.getElementById('type');

    // مزامنة طبيعة السند (قبض / صرف) تلقائياً عند اختيار نوع السند
    if (voucherTypeSelect) {
        voucherTypeSelect.addEventListener('change', function() {
            const selectedOpt = this.options[this.selectedIndex];
            const vtType = selectedOpt.getAttribute('data-type');
            if (vtType) {
                typeSelect.value = vtType;
            }
        });
    }

    function toggleMode() {
        if (modeMulti.checked) {
            multiSection.classList.remove('d-none');
            amountInput.readOnly = true;
            amountHint.textContent = '🔒 المبلغ الإجمالي محسوب آلياً من مجموع البنود أدناه.';
            if (itemsTbody.children.length === 0) {
                addItemRow('subscription', 'سداد اشتراك شهري');
                addItemRow('loan_installment', 'سداد قسط قرض');
            }
            recalcTotal();
        } else {
            multiSection.classList.add('d-none');
            amountInput.readOnly = false;
            amountHint.textContent = 'أدخل المبلغ الإجمالي مباشرة.';
            itemsTbody.innerHTML = '';
        }
    }

    modeSingle.addEventListener('change', toggleMode);
    modeMulti.addEventListener('change', toggleMode);

    function addItemRow(defaultCategory = 'subscription', defaultDesc = '') {
        const html = template.innerHTML.replaceAll('INDEX', itemIndex);
        const tempDiv = document.createElement('tbody');
        tempDiv.innerHTML = html;
        const row = tempDiv.firstElementChild;

        if (defaultCategory) {
            row.querySelector('.item-category').value = defaultCategory;
        }
        if (defaultDesc) {
            row.querySelector('input[type="text"]').value = defaultDesc;
        }

        row.querySelector('.btn-remove-row').addEventListener('click', function() {
            row.remove();
            recalcTotal();
        });

        row.querySelector('.item-amount').addEventListener('input', recalcTotal);

        itemsTbody.appendChild(row);
        itemIndex++;
        recalcTotal();
    }

    document.getElementById('btn_add_item').addEventListener('click', function() {
        addItemRow('other', '');
    });

    function recalcTotal() {
        if (!modeMulti.checked) return;
        let sum = 0;
        document.querySelectorAll('.item-amount').forEach(inp => {
            const val = parseFloat(inp.value) || 0;
            sum += val;
        });
        amountInput.value = sum.toFixed(2);
        totalDisplay.textContent = sum.toFixed(2) + ' ج.م';
    }
});
</script>
@endsection
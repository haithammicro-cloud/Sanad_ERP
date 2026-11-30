@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">
    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">⚖️ مطابقة وتسوية استقطاعات المرتبات الشهرية</h2>
            <p class="text-muted mb-0">محرك الفحص والمطابقة الآلية: فحص خصومات المرتبات الواردة من جهة الصرف ومطابقتها مع التزامات الأعضاء وتوليد القيود وسندات القبض.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('payroll_reconciliation.matrix') }}" class="btn btn-outline-primary fw-bold shadow-sm">
                📊 مصفوفة الاستحقاقات اللحظية
            </a>
            <a id="btnDownloadTemplate" href="{{ route('payroll_reconciliation.template', ['month' => $currentMonth, 'year' => $currentYear, 'stream' => 'all']) }}" class="btn btn-outline-success fw-bold shadow-sm">
                📥 تحميل النموذج الموحد (4 أعمدة)
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger fw-bold shadow-sm mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success fw-bold shadow-sm mb-4">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif

    <!-- مسار مراحل التحميل والمطابقة (Multi-Stage Stepper) -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body py-3">
            <div class="row text-center g-2 align-items-center">
                <div class="col-md-3">
                    <div class="p-2 rounded bg-primary text-white fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-white text-primary rounded-pill fs-6">1</span>
                        <span>المرحلة الأولى: تحديد البند ورفع الملف</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 rounded bg-light text-muted fw-bold border d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-secondary text-white rounded-pill fs-6">2</span>
                        <span>المرحلة الثانية: الفحص والمطابقة الذكية</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 rounded bg-light text-muted fw-bold border d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-secondary text-white rounded-pill fs-6">3</span>
                        <span>المرحلة الثالثة: الاعتماد المالي وسند القبض</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 rounded bg-light text-muted fw-bold border d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-secondary text-white rounded-pill fs-6">4</span>
                        <span>المرحلة الرابعة: الحزمة المالية الشاملة والقيود</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- كارت رفع الملف المباشر -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center py-3">
                    <span><i class="fas fa-upload text-primary me-2"></i>المرحلة الأولى: إعداد معايير المطابقة ورفع كشف الخصومات</span>
                    <span class="badge bg-primary">نموذج 4 أعمدة موحد</span>
                </div>
                <div class="card-body p-4 bg-light">
                    <form action="{{ route('payroll_reconciliation.preview') }}" method="POST" enctype="multipart/form-data" id="reconciliationForm">
                        @csrf
                        
                        <!-- 1. الفترة المالية -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">شهر الاستحقاق <span class="text-danger">*</span></label>
                                <select name="month" id="selectMonth" class="form-select form-select-lg" required onchange="syncTemplateLink()">
                                    @for($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}" {{ $currentMonth == $m ? 'selected' : '' }}>شهر {{ $m }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">السنة المالية <span class="text-danger">*</span></label>
                                <input type="number" name="year" id="inputYear" class="form-control form-control-lg" value="{{ $currentYear }}" min="1994" max="2050" required onchange="syncTemplateLink()">
                            </div>
                        </div>

                        <!-- 2. تحديد البند ومسار الاستقطاع (من خلال البرنامج) -->
                        <div class="card border border-primary-subtle shadow-xs mb-3 bg-white">
                            <div class="card-body p-3">
                                <label class="form-label fw-bold text-primary fs-6 mb-2">
                                    <i class="fas fa-filter me-1"></i> تحديد بند ونوع الاستقطاع المراد مطابقته <span class="text-danger">*</span>
                                </label>
                                <div class="row g-2">
                                    <div class="col-md-12 mb-2">
                                        <select name="stream" id="selectStream" class="form-select form-select-lg fw-bold" required onchange="toggleStreamDetails(); syncTemplateLink();">
                                            <option value="all" selected>🌟 كافة الاستحقاقات مجمعة (اشتراكات شهرية + أقساط قروض)</option>
                                            <option value="subscriptions">📑 اشتراكات شهرية فقط (ثابتة / متغيرة)</option>
                                            <option value="loans">💰 أقساط قروض وسلف الأعضاء فقط</option>
                                        </select>
                                        <small class="text-muted d-block mt-1">يتم تحديد البند المستقطع هنا في البرنامج وليس من ملف الإكسيل لتوحيد هيكل ملفات الإكسيل لكافة العمليات.</small>
                                    </div>
                                </div>

                                <!-- تفاصيل نوع وبند الاشتراك عند اختيار اشتراكات فقط -->
                                <div id="subscriptionStreamDetails" class="row g-2 mt-1 pt-2 border-top" style="display: none;">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-secondary">نوع الاشتراك</label>
                                        <select name="subscription_type_id" id="selectSubscriptionType" class="form-select" onchange="updateDetailsDropdown(); syncTemplateLink();">
                                            <option value="">-- كافة أنواع الاشتراكات --</option>
                                            @foreach($subscriptionTypes as $type)
                                                <option value="{{ $type->id }}" data-details='@json($type->details)'>{{ $type->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small text-secondary">بند الاشتراك الفرعي</label>
                                        <select name="subscription_detail_id" id="selectSubscriptionDetail" class="form-select" onchange="syncTemplateLink();">
                                            <option value="">-- كافة البنود الفرعية --</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. رقم أمر الدفع / إذن التوريد (اختياري لربط سند القبض) -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">
                                <i class="fas fa-receipt me-1"></i> رقم أمر الدفع / إذن التوريد الصادر من جهة الصرف <span class="badge bg-light text-muted">اختياري</span>
                            </label>
                            <input type="text" name="payment_reference" class="form-control" placeholder="مثال: أمر دفع رقم 5482 لسنة 2026 أو شيك رقم 9011...">
                            <small class="text-muted">إذا تم إدخاله، سيتم ربطه بسند القبض المحاسبي الرسمي وقيد اليومية.</small>
                        </div>

                        <!-- 4. ملف الإكسيل المعياري -->
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark">ملف الإكسيل الوارد (.xlsx / .xls / .csv) <span class="text-danger">*</span></label>
                            <input type="file" name="file" class="form-control form-control-lg" accept=".xlsx,.xls,.csv" required>
                            
                            <div class="bg-white p-3 rounded mt-2 border small text-muted lh-base">
                                <strong class="text-primary"><i class="fas fa-info-circle me-1"></i> هيكل القالب المعياري الموحد (4 أعمدة بالضبط):</strong><br>
                                <span class="badge bg-dark me-1">A</span> <strong>الرقم القومي:</strong> الرقم القومي للعضو (١٤ رقماً)<br>
                                <span class="badge bg-dark me-1">B</span> <strong>اسم العضو:</strong> الاسم الرباعي للعضو<br>
                                <span class="badge bg-dark me-1">C</span> <strong>كود العضو:</strong> رقم الموظف أو كود العضوية<br>
                                <span class="badge bg-dark me-1">D</span> <strong>المبلغ المخصوم:</strong> القيمة المخصومة فعلياً والمحولة للصندوق (ج.م)
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm py-3">
                            <i class="fas fa-search me-2"></i> الانتقال للمرحلة الثانية: فحص ومطابقة الكشف آلياً
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- كارت الدورة المستندية والضوابط الرقابية -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100 bg-white">
                <div class="card-header bg-secondary text-white fw-bold py-3">
                    <i class="fas fa-shield-alt me-2"></i>الضوابط الرقابية والمعالجة المحاسبية التلقائية
                </div>
                <div class="card-body p-4">
                    <h6 class="fw-bold text-dark mb-3">كيف يعالج النظام الفروق وغير المشتركين؟</h6>
                    <ul class="list-unstyled lh-lg small mb-4">
                        <li class="mb-3 d-flex align-items-start gap-2">
                            <span class="badge bg-success rounded-circle mt-1">1</span>
                            <div>
                                <strong>تحديد البند من البرنامج:</strong>
                                <div class="text-muted">يتم توحيد ملفات الإكسيل لجميع العمليات لتتكون من (الرقم القومي، الاسم، الكود، المبلغ) فقط، مع اختيار نوع الاستقطاع من شاشة البرنامج مباشرة.</div>
                            </div>
                        </li>
                        <li class="mb-3 d-flex align-items-start gap-2">
                            <span class="badge bg-danger rounded-circle mt-1">2</span>
                            <div>
                                <strong>معالجة العجز (نقص الخصم):</strong>
                                <div class="text-muted">المبالغ المستحقة التي لم يتم استقطاعها ترحل آلياً إلى حساب <code class="text-danger fw-bold">1205 (عجز تسويات المرتبات)</code> كمطالبة للمتابعة.</div>
                            </div>
                        </li>
                        <li class="mb-3 d-flex align-items-start gap-2">
                            <span class="badge bg-warning text-dark rounded-circle mt-1">3</span>
                            <div>
                                <strong>معالجة الزيادة في الاستقطاع:</strong>
                                <div class="text-muted">المبالغ المخصومة بالزيادة عن المستحق ترحل إلى حساب <code class="text-dark fw-bold">2205 (زيادة تسويات المرتبات)</code> كأمانات دائنة.</div>
                            </div>
                        </li>
                        <li class="mb-3 d-flex align-items-start gap-2">
                            <span class="badge bg-info text-dark rounded-circle mt-1">4</span>
                            <div>
                                <strong>أشخاص غير مسجلين (خصم بالخطأ):</strong>
                                <div class="text-muted">إذا احتوى الكشف على أسماء غير أعضاء بالصندوق، تُكتشف تلقائياً وتثبت كأمانات دائنة بحساب <code class="text-dark fw-bold">2205</code> لردها دون المساس بسجلات الأعضاء.</div>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <span class="badge bg-dark rounded-circle mt-1">5</span>
                            <div>
                                <strong>سند القبض وقيد اليومية:</strong>
                                <div class="text-muted">عند الاعتماد بالمرحلة الثالثة، يتولد سند قبض رسمي ورقم قيد يومية مركب متوازن 100% يغلق الأقساط والاشتراكات آلياً.</div>
                            </div>
                        </li>
                    </ul>

                    <div class="d-grid gap-2">
                        <a href="{{ route('payroll_reconciliation.matrix') }}" class="btn btn-outline-dark fw-bold py-2">
                            <i class="fas fa-table me-2"></i> الذهاب للمصفوفة واستعراض الاستحقاقات عند الطلب
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- سجل دفعات التسوية المعتمدة وتوليد الحزم المالية (All-in-One Dossiers) -->
    @if(isset($recentBatches) && $recentBatches->count() > 0)
    <div class="card shadow-sm border-0 mt-4 bg-white">
        <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold fs-6">
                <i class="fas fa-history text-primary me-2"></i> سجل دفعات تسوية المرتبات والحزم المالية المعتمدة (Dossiers)
            </span>
            <span class="badge bg-primary px-3 py-2 font-monospace">{{ $recentBatches->count() }} دفعة مسجلة</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0" style="font-size: 0.9rem;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 6%;">#</th>
                            <th style="width: 14%;">فترة الاستحقاق</th>
                            <th style="width: 18%;">مسار الاستقطاع</th>
                            <th style="width: 14%;">إجمالي التحصيل</th>
                            <th style="width: 12%;">الحالة</th>
                            <th style="width: 16%;">سند القبض / القيد</th>
                            <th style="width: 20%;">الحزمة المالية الشاملة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBatches as $batchItem)
                        @php
                            $bSum = $batchItem->summary ?? [];
                            $bTotal = (float) (($bSum['total_actual'] ?? 0) + ($bSum['unidentified_amount'] ?? 0));
                        @endphp
                        <tr>
                            <td class="font-monospace fw-bold">{{ $batchItem->id }}</td>
                            <td class="font-monospace fw-bold text-primary">شهر {{ $batchItem->month }} / {{ $batchItem->year }}</td>
                            <td class="fw-semibold">
                                @if($batchItem->stream == 'subscriptions')
                                    📑 اشتراكات ({{ $batchItem->subscriptionType->name ?? 'عام' }})
                                @elseif($batchItem->stream == 'loans')
                                    💰 أقساط قروض
                                @else
                                    🌟 اشتراكات + قروض
                                @endif
                            </td>
                            <td class="font-monospace fw-bold text-success">{{ number_format($bTotal, 2) }} ج.م</td>
                            <td>
                                @if($batchItem->status == 'committed')
                                    <span class="badge bg-success-subtle text-success border border-success px-2 py-1">✓ معتمد ومرحل</span>
                                @else
                                    <span class="badge bg-warning-subtle text-dark border border-warning px-2 py-1">⏳ قيد المراجعة</span>
                                @endif
                            </td>
                            <td class="font-monospace small">
                                @if($batchItem->voucher)
                                    <div><i class="fas fa-receipt text-muted me-1"></i>{{ $batchItem->voucher->voucher_number }}</div>
                                @endif
                                @if($batchItem->journal_entry_id)
                                    <div class="text-primary"><i class="fas fa-book text-muted me-1"></i>قيد #{{ $batchItem->journal_entry_id }}</div>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('payroll_reconciliation.dossier', $batchItem->id) }}" class="btn btn-sm btn-outline-dark fw-bold px-3 py-1 shadow-sm">
                                    📑 عرض الحزمة المالية والقيود
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

<script>
    function toggleStreamDetails() {
        const stream = document.getElementById('selectStream').value;
        const detailsDiv = document.getElementById('subscriptionStreamDetails');
        if (stream === 'subscriptions') {
            detailsDiv.style.display = 'flex';
        } else {
            detailsDiv.style.display = 'none';
            document.getElementById('selectSubscriptionType').value = '';
            document.getElementById('selectSubscriptionDetail').innerHTML = '<option value="">-- كافة البنود الفرعية --</option>';
        }
    }

    function updateDetailsDropdown() {
        const typeSelect = document.getElementById('selectSubscriptionType');
        const detailSelect = document.getElementById('selectSubscriptionDetail');
        detailSelect.innerHTML = '<option value="">-- كافة البنود الفرعية --</option>';

        const selectedOption = typeSelect.options[typeSelect.selectedIndex];
        if (selectedOption && selectedOption.dataset.details) {
            try {
                const details = JSON.parse(selectedOption.dataset.details);
                details.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    detailSelect.appendChild(opt);
                });
            } catch (e) {
                console.error(e);
            }
        }
    }

    function syncTemplateLink() {
        const month = document.getElementById('selectMonth').value;
        const year = document.getElementById('inputYear').value;
        const stream = document.getElementById('selectStream').value;
        const typeId = document.getElementById('selectSubscriptionType')?.value || '';
        const detailId = document.getElementById('selectSubscriptionDetail')?.value || '';

        let url = "{{ route('payroll_reconciliation.template') }}?month=" + month + "&year=" + year + "&stream=" + stream;
        if (typeId) url += "&subscription_type_id=" + typeId;
        if (detailId) url += "&subscription_detail_id=" + detailId;

        document.getElementById('btnDownloadTemplate').setAttribute('href', url);
    }
</script>
@endsection
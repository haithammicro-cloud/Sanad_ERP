@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <!-- الترويسة الرئيسية وأزرار الإجراءات -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-balance-scale text-primary me-2"></i>لوحة تسوية كشف: {{ $statement->bank->name }}
            </h4>
            <small class="text-muted">
                رقم الكشف: <strong>{{ $statement->statement_number }}</strong> | 
                الفترة من: <strong>{{ \Carbon\Carbon::parse($statement->start_date)->format('Y-m-d') }}</strong> 
                إلى: <strong>{{ \Carbon\Carbon::parse($statement->end_date)->format('Y-m-d') }}</strong>
            </small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if($statement->status === 'open')
                <!-- زر المطابقة الآلية الذكية -->
                <form action="{{ route('bank_reconciliations.auto_match', $statement->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تشغيل محرك المطابقة الآلي لمطابقة الشيكات والإيداعات المتطابقة تلقائياً؟');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-3">
                        <i class="fas fa-magic me-1"></i> مطابقة آلية ذكية
                    </button>
                </form>

                <!-- زر تسوية الحركات المعلقة بقيد مجمع -->
                @if($unreconciledLinesCount > 0)
                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold px-3" data-bs-toggle="modal" data-bs-target="#bulkAdjustmentsModal">
                        <i class="fas fa-file-invoice-dollar me-1"></i> تسوية الحركات المعلقة (قيد مجمع)
                    </button>
                @endif

                <!-- زر جدول إدخال الحركات السريع (نمط Excel) -->
                <button type="button" class="btn btn-sm btn-success fw-bold px-3 shadow-sm" onclick="switchToExcelGrid()">
                    <i class="fas fa-file-excel me-1"></i> جدول الإدخال السريع (Excel Grid)
                </button>

                <!-- زر إضافة حركة مفردة -->
                <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-2" data-bs-toggle="modal" data-bs-target="#manualLineModal" title="إضافة حركة مفردة يدوياً">
                    <i class="fas fa-plus me-1"></i> حركة مفردة
                </button>

                <!-- زر رفع إكسيل -->
                <button type="button" class="btn btn-sm btn-primary fw-bold px-3" data-bs-toggle="modal" data-bs-target="#uploadExcelModal">
                    <i class="fas fa-upload me-1"></i> استيراد ملف إكسيل
                </button>

                <!-- زر إغلاق واعتماد الكشف -->
                <form action="{{ route('bank_reconciliations.close', $statement->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد إغلاق واعتماد كشف الحساب البنكي وتسويته نهائياً؟');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold px-3">
                        <i class="fas fa-lock me-1"></i> اعتماد وإقفال
                    </button>
                </form>
            @else
                <span class="badge bg-success fs-6 px-3 py-2">
                    <i class="fas fa-check-double me-1"></i> هذا الكشف معتمد ومقفل
                </span>

                <!-- زر إعادة فتح الكشف للتعديل -->
                <form action="{{ route('bank_reconciliations.reopen', $statement->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد إلغاء قفل كشف الحساب وإعادة فتحه لإجراء تعديلات؟');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-warning fw-bold px-3">
                        <i class="fas fa-unlock me-1"></i> إلغاء القفل وإعادة الفتح
                    </button>
                </form>
            @endif

            <!-- زر طباعة مذكرة التسوية الرسمية (متاح دائماً وبدون target="_blank") -->
            <a href="{{ route('bank_reconciliations.print_report', $statement->id) }}" class="btn btn-sm btn-outline-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة مذكرة التسوية
            </a>

            <a href="{{ route('bank_reconciliations.index') }}" class="btn btn-sm btn-secondary fw-bold px-3">
                ← قائمة الكشوف
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm">{{ session('error') }}</div> @endif

    <!-- بطاقات المؤشرات المالية لحساب البنك -->
    <div class="row g-2 mb-3">
        <div class="col-md-2">
            <div class="card border-0 shadow-sm bg-light text-center p-2">
                <small class="text-muted fw-bold">الرصيد الافتتاحي</small>
                <h5 class="fw-bold text-dark mb-0">{{ number_format($statement->opening_balance, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm bg-light text-center p-2">
                <small class="text-success fw-bold">إجمالي الإيداعات (+)</small>
                <h5 class="fw-bold text-success mb-0">{{ number_format($totalDeposits, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm bg-light text-center p-2">
                <small class="text-danger fw-bold">إجمالي المسحوبات (-)</small>
                <h5 class="fw-bold text-danger mb-0">{{ number_format($totalWithdrawals, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm bg-light text-center p-2">
                <small class="text-primary fw-bold">رصيد الكشف الختامي</small>
                <h5 class="fw-bold text-primary mb-0">{{ number_format($statement->closing_balance, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm bg-light text-center p-2">
                <small class="text-muted fw-bold">الرصيد المحسوب</small>
                <h5 class="fw-bold text-secondary mb-0">{{ number_format($calculatedBankBalance, 2) }}</h5>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm {{ $difference == 0 ? 'bg-success text-white' : 'bg-danger text-white' }} text-center p-2">
                <small class="fw-bold">فارق التسوية (الفرق)</small>
                <h5 class="fw-bold mb-0">{{ number_format($difference, 2) }}</h5>
            </div>
        </div>
    </div>

    <!-- لوحة المطابقة المقسمة لتبويبات تفاعلية -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white p-0 border-bottom">
            <ul class="nav nav-tabs card-header-tabs m-0" id="reconcileTabs" role="tablist">
                @if($statement->status === 'open')
                <li class="nav-item">
                    <button class="nav-link active fw-bold text-dark py-2 px-3" id="tab-excel-btn" data-bs-toggle="tab" data-bs-target="#excelGridTab">
                        <i class="fas fa-file-excel me-1 text-success"></i> جدول إدخال الحركات (نمط Excel)
                    </button>
                </li>
                @endif
                <li class="nav-item">
                    <button class="nav-link {{ $statement->status !== 'open' ? 'active' : '' }} fw-bold text-dark py-2 px-3" id="tab-bank-btn" data-bs-toggle="tab" data-bs-target="#bankTab">
                        <i class="fas fa-university me-1 text-primary"></i> حركات كشف حساب البنك المسجلة والمطابقة ({{ $statement->lines->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold text-dark py-2 px-3" id="tab-books-btn" data-bs-toggle="tab" data-bs-target="#booksTab">
                        <i class="fas fa-book me-1 text-success"></i> حركات دفتر اليومية العامة لنفس البنك ({{ $bookEntries->count() }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-0">
            <div class="tab-content" id="reconcileTabsContent">
                
                @if($statement->status === 'open')
                <!-- 1. تبويب جدول الإدخال السريع بنمط Excel -->
                <div class="tab-pane fade show active p-3" id="excelGridTab">
                    <!-- شريط أدوات جدول الإكسيل السريع -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 p-2 bg-light border rounded">
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            <span class="fw-bold text-dark me-2 small">
                                <i class="fas fa-file-excel text-success me-1"></i> أدوات الجدول:
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="addExcelRow()">
                                <i class="fas fa-plus me-1"></i> إضافة صف
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" onclick="addExcelMultipleRows(5)">
                                +5 صفوف
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" onclick="addExcelMultipleRows(10)">
                                +10 صفوف
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success fw-bold" data-bs-toggle="modal" data-bs-target="#pasteExcelModal">
                                <i class="fas fa-paste me-1"></i> استيراد من الحافظة (Paste)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="clearEmptyExcelRows()">
                                <i class="fas fa-eraser me-1"></i> مسح الفارغ
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3 shadow-sm" onclick="submitExcelGrid()">
                                <i class="fas fa-save me-1"></i> حفظ وتثبيت الحركات (Ctrl + S)
                            </button>
                        </div>
                    </div>

                    <!-- شريط إرشادات واختصارات التنقل كصفحة إكسيل -->
                    <div class="alert alert-info py-2 px-3 mb-2 small d-flex justify-content-between align-items-center border-0 shadow-sm" style="font-size: 0.82rem;">
                        <div>
                            <i class="fas fa-keyboard text-primary me-2"></i>
                            <strong>اختصارات التنقل كـ Excel:</strong> 
                            مفتاح <kbd>Enter</kbd> ينقلك للسطر التالي (أو يضيف سطراً جديداً تلقائياً عند آخر صف)، 
                            مفتاح <kbd>Tab</kbd> ينقلك بين الأعمدة، 
                            مفاتيح <kbd>الأسهم</kbd> للتحرك بين الخلايا، 
                            و <kbd>Ctrl + V</kbd> للصق جدول كامل منسوخ من Excel مباشرة في أي خلية.
                        </div>
                        <div class="text-nowrap ms-2">
                            <span class="badge bg-primary px-2 py-1"><i class="fas fa-bolt me-1"></i> إدخال سريع وفوري</span>
                        </div>
                    </div>

                    <!-- جدول الإدخال السريع التفاعلي -->
                    <form id="excelGridForm" action="{{ route('bank_reconciliations.add_bulk_lines', $statement->id) }}" method="POST">
                        @csrf
                        <div class="table-responsive border rounded bg-white shadow-sm" style="max-height: 520px; overflow-y: auto;">
                            <table class="table table-bordered table-sm mb-0 align-middle excel-sheet-table" id="excelGridTable">
                                <thead class="table-dark text-nowrap sticky-top text-center" style="font-size: 0.84rem; z-index: 10;">
                                    <tr>
                                        <th style="width: 45px;">#</th>
                                        <th style="width: 155px;">التاريخ (Date)</th>
                                        <th style="min-width: 280px;">البيان البنكي (كما في كشف البنك)</th>
                                        <th style="width: 170px;">رقم الشيك / المرجع</th>
                                        <th style="width: 150px; background-color: #842029;">سحب - مدين بنك (خصم)</th>
                                        <th style="width: 150px; background-color: #0f5132;">إيداع - دائن بنك (إضافة)</th>
                                        <th style="width: 50px;">حذف</th>
                                    </tr>
                                </thead>
                                <tbody id="excelGridTbody">
                                    <!-- يتم توليد الصفوف تلقائياً عبر JavaScript -->
                                </tbody>
                            </table>
                        </div>

                        <!-- شريط الحسابات الفوري أسفل الجدول -->
                        <div class="card border-0 bg-dark text-white p-2 mt-2 shadow-sm rounded">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 px-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div>
                                        <small class="text-white-50 d-block">الحركات المدخلة بالجدول:</small>
                                        <span class="fw-bold fs-6 text-warning" id="liveValidCount">0</span> حركة
                                    </div>
                                    <div class="border-end border-secondary pe-3">
                                        <small class="text-white-50 d-block">إجمالي المسحوبات (الجدول):</small>
                                        <span class="fw-bold fs-6 text-danger" id="liveTotalWithdrawals">0.00</span> ج.م
                                    </div>
                                    <div class="border-end border-secondary pe-3">
                                        <small class="text-white-50 d-block">إجمالي الإيداعات (الجدول):</small>
                                        <span class="fw-bold fs-6 text-success" id="liveTotalDeposits">0.00</span> ج.م
                                    </div>
                                    <div>
                                        <small class="text-white-50 d-block">صافي أثر الحركات بالجدول:</small>
                                        <span class="fw-bold fs-6" id="liveNetMovement">0.00</span> ج.م
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="submit" class="btn btn-success fw-bold px-4 py-2 shadow" id="btnSubmitGrid">
                                        <i class="fas fa-check-circle me-1"></i> حفظ وتثبيت كافة الحركات في الكشف
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                @endif

                <!-- 2. تبويب حركات كشف حساب البنك المسجلة -->
                <div class="tab-pane fade {{ $statement->status !== 'open' ? 'show active' : '' }}" id="bankTab">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover table-sm mb-0 text-center align-middle" style="font-size: 0.86rem;">
                            <thead class="table-light align-middle text-nowrap">
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th style="width: 10%;">التاريخ</th>
                                    <th style="width: 25%; text-align: right; padding-right: 10px;">البيان البنكي</th>
                                    <th style="width: 12%;">رقم الشيك / المرجع</th>
                                    <th style="width: 11%;">سحب (مدين بنك)</th>
                                    <th style="width: 11%;">إيداع (دائن بنك)</th>
                                    <th style="width: 12%;">حالة المطابقة</th>
                                    <th style="width: 15%;">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($statement->lines as $line)
                                <tr class="{{ $line->is_reconciled ? 'table-success bg-opacity-25' : '' }}">
                                    <td class="fw-bold">{{ $loop->iteration }}</td>
                                    <td>{{ \Carbon\Carbon::parse($line->transaction_date)->format('Y-m-d') }}</td>
                                    <td class="text-end pe-2 fw-bold text-dark">{{ $line->description }}</td>
                                    <td class="font-monospace fw-bold text-primary">{{ $line->reference_number ?? '---' }}</td>
                                    <td class="text-danger fw-bold">{{ $line->withdrawal > 0 ? number_format($line->withdrawal, 2) : '-' }}</td>
                                    <td class="text-success fw-bold">{{ $line->deposit > 0 ? number_format($line->deposit, 2) : '-' }}</td>
                                    <td>
                                        @if($line->is_reconciled)
                                            <span class="badge bg-success px-2 py-1"><i class="fas fa-check-circle me-1"></i> مطابق دفترياً</span>
                                            @if($line->matched_journal_entry_line_id)
                                                <div class="small text-muted mt-1">بند قيد #{{ $line->matched_journal_entry_line_id }}</div>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary px-2 py-1"><i class="fas fa-question-circle me-1"></i> معلق (غير مطابق)</span>
                                        @endif
                                    </td>
                                    <td class="p-1">
                                        @if($statement->status === 'open')
                                            <div class="d-flex justify-content-center align-items-center gap-1">
                                                @if($line->is_reconciled)
                                                    <form action="{{ route('bank_reconciliations.match_action') }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="statement_id" value="{{ $statement->id }}">
                                                        <input type="hidden" name="line_id" value="{{ $line->id }}">
                                                        <input type="hidden" name="action" value="unmatch">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning fw-bold py-0 px-2" style="font-size: 0.8rem;" title="إلغاء المطابقة">
                                                            <i class="fas fa-undo"></i> إلغاء
                                                        </button>
                                                    </form>
                                                @else
                                                    <form action="{{ route('bank_reconciliations.match_action') }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="statement_id" value="{{ $statement->id }}">
                                                        <input type="hidden" name="line_id" value="{{ $line->id }}">
                                                        <input type="hidden" name="action" value="match">
                                                        <button type="submit" class="btn btn-sm btn-outline-success fw-bold py-0 px-2" style="font-size: 0.8rem;" title="تأكيد المطابقة يدوياً">
                                                            <i class="fas fa-check"></i> مطابقة
                                                        </button>
                                                    </form>
                                                @endif

                                                <!-- زر تعديل الحركة -->
                                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.8rem;" 
                                                        onclick="openEditLineModal({{ $line->id }}, '{{ \Carbon\Carbon::parse($line->transaction_date)->format('Y-m-d') }}', '{{ addslashes($line->description) }}', '{{ addslashes($line->reference_number ?? '') }}', {{ (float)$line->withdrawal }}, {{ (float)$line->deposit }})" 
                                                        title="تعديل بيانات الحركة">
                                                    <i class="fas fa-pencil-alt"></i>
                                                </button>

                                                <!-- زر حذف الحركة -->
                                                <form action="{{ route('bank_reconciliations.delete_line', [$statement->id, $line->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد حذف هذه الحركة البنكية نهائياً من الكشف؟');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.8rem;" title="حذف الحركة">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-muted small">مقفل</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="py-4 text-muted fw-bold">لا توجد حركات في كشف الحساب حتى الآن. يمكنك إضافة حركات بالجدول السريع أعلاه أو رفع ملف إكسيل.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. تبويب حركات دفتر اليومية لنفس البنك -->
                <div class="tab-pane fade" id="booksTab">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover table-sm mb-0 text-center align-middle" style="font-size: 0.86rem;">
                            <thead class="table-light align-middle text-nowrap">
                                <tr>
                                    <th style="width: 8%;">رقم القيد</th>
                                    <th style="width: 10%;">التاريخ</th>
                                    <th style="width: 38%; text-align: right; padding-right: 10px;">بيان القيد المحاسبي</th>
                                    <th style="width: 14%;">مدين (إيداع بالدفتر)</th>
                                    <th style="width: 14%;">دائن (سحب بالدفتر)</th>
                                    <th style="width: 16%;">سند القيد</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($bookEntries as $entry)
                                <tr>
                                    <td class="fw-bold font-monospace text-primary">#{{ $entry->journal_entry_id }}</td>
                                    <td>{{ $entry->journalEntry->date ? \Carbon\Carbon::parse($entry->journalEntry->date)->format('Y-m-d') : '---' }}</td>
                                    <td class="text-end pe-2">
                                        {{ $entry->description ?? ($entry->memo ?? ($entry->journalEntry->description ?? '---')) }}
                                    </td>
                                    <td class="text-success fw-bold">{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '-' }}</td>
                                    <td class="text-danger fw-bold">{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '-' }}</td>
                                    <td class="p-1">
                                        <!-- إزالة target="_blank" للانتقال داخل نفس الصفحة -->
                                        <a href="{{ route('accounting.voucher.print', $entry->journal_entry_id) }}" class="btn btn-sm btn-light border text-primary fw-bold py-0 px-2" style="font-size: 0.8rem;">
                                            <i class="fas fa-print me-1"></i> طباعة السند
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-muted fw-bold">لا توجد حركات دائنة أو مدينة مسجلة في دفتر اليومية لنفس البنك خلال هذه الفترة.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- مودال 1: إضافة حركة يدوية -->
<div class="modal fade text-start" id="manualLineModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold"><i class="fas fa-plus-circle me-1"></i> إضافة حركة بنكية يدوية</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('bank_reconciliations.add_line', $statement->id) }}" method="POST">
                @csrf
                <div class="modal-body py-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">تاريخ الحركة</label>
                        <input type="date" name="transaction_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">بيان الحركة (كما يظهر في كشف البنك)</label>
                        <input type="text" name="description" class="form-control form-control-sm" placeholder="مثال: صرف شيك رقم 1024 / عمولة بنكية" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">رقم الشيك أو المرجع (إن وجد)</label>
                        <input type="text" name="reference_number" class="form-control form-control-sm" placeholder="---">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold small mb-1">نوع الحركة</label>
                            <select name="type" class="form-select form-select-sm fw-bold" required>
                                <option value="withdrawal">سحب (خصم من الرصيد)</option>
                                <option value="deposit">إيداع (إضافة للرصيد)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold small mb-1">المبلغ (ج.م)</label>
                            <input type="number" step="0.01" name="amount" class="form-control form-control-sm fw-bold text-primary" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold">حفظ الحركة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- مودال 2: رفع ملف كشف الحساب إكسيل -->
<div class="modal fade text-start" id="uploadExcelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fw-bold"><i class="fas fa-file-excel me-1"></i> رفع كشف الحساب من ملف إكسيل</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('bank_reconciliations.upload_excel', $statement->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body py-3">
                    <div class="alert alert-info py-2 small mb-3 border-0">
                        <i class="fas fa-info-circle me-1"></i> يرجى التأكد من تطابق أعمدة الملف مع النموذج المعتمد (تاريخ الحركة، البيان، رقم الشيك/المرجع، سحب، إيداع، الرصيد).
                    </div>
                    <div class="mb-3 text-center">
                        <a href="{{ route('bank_reconciliations.download_template') }}" class="btn btn-sm btn-outline-success fw-bold">
                            <i class="fas fa-download me-1"></i> تحميل نموذج الإكسيل (.xlsx) أولاً
                        </a>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">اختر ملف الإكسيل (.xlsx, .xls, .csv)</label>
                        <input type="file" name="excel_file" class="form-control form-control-sm" accept=".xlsx, .xls, .csv" required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold">بدء الاستيراد</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- مودال 3: توليد قيود التسوية المجمعة للمصاريف والإيرادات البنكية -->
<div class="modal fade text-start" id="bulkAdjustmentsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark py-2">
                <h6 class="modal-title fw-bold">
                    <i class="fas fa-file-invoice-dollar me-1"></i> توليد قيد تسوية مجمع للحركات المعلقة
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('bank_reconciliations.bulk_adjustments', $statement->id) }}" method="POST">
                @csrf
                <div class="modal-body py-3">
                    <div class="alert alert-info py-2 small mb-3 border-0">
                        <i class="fas fa-info-circle me-1"></i> سيقوم النظام بإنشاء قيد يومية متوازن واحد لكافة الحركات البنكية المعلقة (العمولات، المصاريف، الفوائد) ومطابقتها دفترياً دفعة واحدة.
                    </div>

                    <!-- ملخص المبالغ المعلقة -->
                    <div class="row g-2 mb-3 text-center">
                        <div class="col-6">
                            <div class="p-2 border rounded bg-light">
                                <small class="text-danger fw-bold d-block">إجمالي المصاريف والمسحوبات المعلقة</small>
                                <span class="fs-5 fw-bold text-danger">
                                    {{ number_format($statement->lines->where('is_reconciled', false)->sum('withdrawal'), 2) }} ج.م
                                </span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 border rounded bg-light">
                                <small class="text-success fw-bold d-block">إجمالي الإيرادات والإيداعات المعلقة</small>
                                <span class="fs-5 fw-bold text-success">
                                    {{ number_format($statement->lines->where('is_reconciled', false)->sum('deposit'), 2) }} ج.م
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark mb-1">تاريخ تسجيل القيد المحاسبي</label>
                        <input type="date" name="entry_date" class="form-control form-control-sm" value="{{ \Carbon\Carbon::parse($statement->end_date)->format('Y-m-d') }}" required>
                    </div>

                    <!-- توجيه الحسابات -->
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark mb-1">حساب المصاريف والعمولات البنكية (مدين)</label>
                            <select name="expense_account_id" class="form-select form-select-sm">
                                @foreach(\App\Models\Account::where('name', 'like', '%مصروف%')->orWhere('name', 'like', '%عمول%')->orWhere('code', 'like', '5%')->get() as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark mb-1">حساب الإيرادات والفوائد البنكية (دائن)</label>
                            <select name="income_account_id" class="form-select form-select-sm">
                                @foreach(\App\Models\Account::where('name', 'like', '%إيراد%')->orWhere('name', 'like', '%فوائد%')->orWhere('code', 'like', '4%')->get() as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->code }} - {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark fw-bold">
                        <i class="fas fa-check-circle me-1"></i> توليد القيد ومطابقة الحركات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- مودال 4: استيراد ولصق حركات إكسيل المنسوخة من الحافظة -->
<div class="modal fade text-start" id="pasteExcelModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fw-bold">
                    <i class="fas fa-paste me-1"></i> لصق حركات مباشرة من جدول Microsoft Excel
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body py-3">
                <div class="alert alert-info py-2 small mb-2 border-0">
                    <i class="fas fa-info-circle me-1"></i>
                    انسخ الأعمدة والصفوف مباشرة من ملف Excel المفتوح لديك (Ctrl+C)، ثم الصقها في الصندوق أدناه (Ctrl+V).<br>
                    <strong>ترتيب الأعمدة المتوقع من الإكسيل:</strong> 
                    <code>[التاريخ]</code> ثم <code>[البيان]</code> ثم <code>[رقم الشيك/المرجع]</code> ثم <code>[سحب]</code> ثم <code>[إيداع]</code>.
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark mb-1">البيانات المنسوخة من Excel:</label>
                    <textarea id="rawExcelClipboardText" class="form-control font-monospace" rows="8" placeholder="الصق هنا البيانات المنسوخة من إكسيل (Ctrl + V)..." style="font-size: 0.85rem; direction: ltr; text-align: left;"></textarea>
                </div>
                <div class="d-flex justify-content-between align-items-center small text-muted">
                    <span id="pasteStatsText">لم يتم لصق أي بيانات بعد.</span>
                    <span class="badge bg-light text-dark border">يدعم آلاف الصفوف دفعة واحدة</span>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-sm btn-success fw-bold px-4" onclick="applyClipboardModalData()">
                    <i class="fas fa-check me-1"></i> إدراج الحركات في الجدول الآن
                </button>
            </div>
        </div>
    </div>
</div>

<!-- مودال 5: تعديل حركة بنكية محفوظة -->
<div class="modal fade text-start" id="editLineModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title fw-bold">
                    <i class="fas fa-edit me-1"></i> تعديل بيانات الحركة البنكية
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editLineForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body py-3">
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">تاريخ الحركة</label>
                        <input type="date" name="transaction_date" id="edit_transaction_date" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">البيان البنكي</label>
                        <input type="text" name="description" id="edit_description" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small mb-1">رقم الشيك أو المرجع</label>
                        <input type="text" name="reference_number" id="edit_reference_number" class="form-control form-control-sm">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold small text-danger mb-1">سحب - مدين بنك (ج.م)</label>
                            <input type="number" step="0.01" name="withdrawal" id="edit_withdrawal" class="form-control form-control-sm text-danger fw-bold">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold small text-success mb-1">إيداع - دائن بنك (ج.م)</label>
                            <input type="number" step="0.01" name="deposit" id="edit_deposit" class="form-control form-control-sm text-success fw-bold">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* تنسيقات جدول الإدخال السريع بنمط Excel الفائق */
.excel-sheet-table {
    border-collapse: collapse !important;
    font-family: inherit;
}
.excel-sheet-table th {
    border: 1px solid #475569 !important;
    padding: 6px 4px !important;
    font-weight: 700;
}
.excel-sheet-table td {
    padding: 0 !important;
    border: 1px solid #cbd5e1 !important;
    background-color: #fff;
    position: relative;
}
.excel-input {
    width: 100% !important;
    height: 35px !important;
    border: 1px solid transparent !important;
    border-radius: 0 !important;
    padding: 3px 6px !important;
    font-size: 0.88rem !important;
    background-color: transparent !important;
    box-shadow: none !important;
}
.excel-input:focus {
    border: 2px solid #0d6efd !important;
    background-color: #ffffff !important;
    outline: none !important;
    z-index: 5 !important;
    position: relative !important;
    box-shadow: inset 0 0 0 1px #0d6efd, 0 0 5px rgba(13, 110, 253, 0.4) !important;
}
.excel-input.excel-withdrawal {
    color: #dc3545 !important;
    font-weight: bold;
    text-align: right;
    direction: ltr;
}
.excel-input.excel-deposit {
    color: #198754 !important;
    font-weight: bold;
    text-align: right;
    direction: ltr;
}
.excel-row-idx {
    background-color: #f8fafc !important;
    color: #64748b;
    font-weight: bold;
    font-size: 0.82rem;
    text-align: center;
    user-select: none;
    line-height: 35px;
    border-left: 1px solid #cbd5e1 !important;
}
.excel-sheet-table tr:hover td {
    background-color: #f8fafc;
}
.excel-btn-del {
    border: none;
    background: transparent;
    color: #94a3b8;
    width: 100%;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
}
.excel-btn-del:hover {
    color: #ef4444;
    background-color: #fee2e2;
}
</style>

<script>
let excelRowCount = 0;
const defaultStartDate = "{{ \Carbon\Carbon::parse($statement->start_date)->format('Y-m-d') }}";
const statementClosingBalance = {{ (float)$statement->closing_balance }};
const statementOpeningBalance = {{ (float)$statement->opening_balance }};
const currentSavedDeposits = {{ (float)$totalDeposits }};
const currentSavedWithdrawals = {{ (float)$totalWithdrawals }};

// 1. الانتقال الفوري لتبويب جدول الإكسيل
function switchToExcelGrid() {
    const tabBtn = document.getElementById('tab-excel-btn');
    if (tabBtn) {
        bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        // التركيز على أول خلية بيان في الجدول
        setTimeout(() => {
            const firstInput = document.querySelector('.excel-input[data-row="0"][data-col="1"]') 
                            || document.querySelector('.excel-input');
            if (firstInput) {
                firstInput.focus();
                firstInput.select && firstInput.select();
            }
        }, 150);
    }
}

// 2. إضافة صف جديد إلى جدول الإكسيل
function addExcelRow(dateVal = '', descVal = '', refVal = '', withdrawalVal = '', depositVal = '') {
    const tbody = document.getElementById('excelGridTbody');
    if (!tbody) return;

    const rowIndex = excelRowCount;
    const txDate = dateVal || defaultStartDate;

    const tr = document.createElement('tr');
    tr.id = `excel_row_${rowIndex}`;
    tr.innerHTML = `
        <td class="excel-row-idx">${rowIndex + 1}</td>
        <td>
            <input type="date" name="lines[${rowIndex}][transaction_date]" 
                   class="form-control excel-input excel-date" 
                   data-row="${rowIndex}" data-col="0" 
                   value="${txDate}">
        </td>
        <td>
            <input type="text" name="lines[${rowIndex}][description]" 
                   class="form-control excel-input excel-desc" 
                   data-row="${rowIndex}" data-col="1" 
                   placeholder="بيان الحركة البنكية..." 
                   value="${descVal}">
        </td>
        <td>
            <input type="text" name="lines[${rowIndex}][reference_number]" 
                   class="form-control excel-input excel-ref" 
                   data-row="${rowIndex}" data-col="2" 
                   placeholder="رقم الشيك أو المرجع" 
                   value="${refVal}">
        </td>
        <td>
            <input type="number" step="0.01" name="lines[${rowIndex}][withdrawal]" 
                   class="form-control excel-input excel-withdrawal" 
                   data-row="${rowIndex}" data-col="3" 
                   placeholder="0.00" 
                   value="${withdrawalVal > 0 ? withdrawalVal : ''}">
        </td>
        <td>
            <input type="number" step="0.01" name="lines[${rowIndex}][deposit]" 
                   class="form-control excel-input excel-deposit" 
                   data-row="${rowIndex}" data-col="4" 
                   placeholder="0.00" 
                   value="${depositVal > 0 ? depositVal : ''}">
        </td>
        <td class="text-center p-0">
            <button type="button" class="excel-btn-del" onclick="deleteExcelRow(${rowIndex})" title="حذف هذا الصف">
                <i class="fas fa-times"></i>
            </button>
        </td>
    `;

    tbody.appendChild(tr);
    excelRowCount++;
    attachExcelKeyboardListeners(tr);
    updateExcelCalculations();
}

// 3. إضافة عدة صفوف
function addExcelMultipleRows(count = 5) {
    for (let i = 0; i < count; i++) {
        addExcelRow();
    }
}

// 4. حذف صف معين
function deleteExcelRow(rowIndex) {
    const rowEl = document.getElementById(`excel_row_${rowIndex}`);
    if (rowEl) {
        rowEl.remove();
        reindexExcelRows();
        updateExcelCalculations();
    }
}

// 5. إعادة ترقيم الصفوف
function reindexExcelRows() {
    const rows = document.querySelectorAll('#excelGridTbody tr');
    rows.forEach((tr, index) => {
        tr.id = `excel_row_${index}`;
        const idxCell = tr.querySelector('.excel-row-idx');
        if (idxCell) idxCell.textContent = index + 1;

        tr.querySelectorAll('.excel-input').forEach(input => {
            input.setAttribute('data-row', index);
            const col = input.getAttribute('data-col');
            const fieldName = ['transaction_date', 'description', 'reference_number', 'withdrawal', 'deposit'][col];
            input.setAttribute('name', `lines[${index}][${fieldName}]`);
        });

        const delBtn = tr.querySelector('.excel-btn-del');
        if (delBtn) delBtn.setAttribute('onclick', `deleteExcelRow(${index})`);
    });
    excelRowCount = rows.length;
}

// 6. تفريغ ومسح الصفوف الفارغة بالكامل
function clearEmptyExcelRows() {
    const rows = document.querySelectorAll('#excelGridTbody tr');
    rows.forEach(tr => {
        const desc = tr.querySelector('.excel-desc')?.value.trim() || '';
        const ref = tr.querySelector('.excel-ref')?.value.trim() || '';
        const withVal = parseFloat(tr.querySelector('.excel-withdrawal')?.value) || 0;
        const depVal = parseFloat(tr.querySelector('.excel-deposit')?.value) || 0;

        if (desc === '' && ref === '' && withVal === 0 && depVal === 0) {
            tr.remove();
        }
    });

    if (document.querySelectorAll('#excelGridTbody tr').length === 0) {
        addExcelMultipleRows(5);
    } else {
        reindexExcelRows();
    }
    updateExcelCalculations();
}

// 7. حساب الإجماليات اللحظية للجدول
function updateExcelCalculations() {
    let validCount = 0;
    let totalWithdrawals = 0;
    let totalDeposits = 0;

    const rows = document.querySelectorAll('#excelGridTbody tr');
    rows.forEach(tr => {
        const desc = tr.querySelector('.excel-desc')?.value.trim() || '';
        const ref = tr.querySelector('.excel-ref')?.value.trim() || '';
        const withVal = parseFloat(tr.querySelector('.excel-withdrawal')?.value) || 0;
        const depVal = parseFloat(tr.querySelector('.excel-deposit')?.value) || 0;

        if (desc !== '' || ref !== '' || withVal > 0 || depVal > 0) {
            validCount++;
            totalWithdrawals += withVal;
            totalDeposits += depVal;
        }
    });

    const netMovement = totalDeposits - totalWithdrawals;

    const validCountEl = document.getElementById('liveValidCount');
    const totalWithEl = document.getElementById('liveTotalWithdrawals');
    const totalDepEl = document.getElementById('liveTotalDeposits');
    const netMovEl = document.getElementById('liveNetMovement');

    if (validCountEl) validCountEl.textContent = validCount;
    if (totalWithEl) totalWithEl.textContent = totalWithdrawals.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (totalDepEl) totalDepEl.textContent = totalDeposits.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (netMovEl) {
        netMovEl.textContent = netMovement.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        netMovEl.className = 'fw-bold fs-6 ' + (netMovement >= 0 ? 'text-success' : 'text-danger');
    }
}

// 8. التنقل السريع بلوحة المفاتيح كالـ Excel (Enter, Tab, Arrows, Paste, Ctrl+S)
function attachExcelKeyboardListeners(container) {
    const inputs = container.querySelectorAll('.excel-input');
    inputs.forEach(input => {
        input.addEventListener('input', updateExcelCalculations);

        input.addEventListener('keydown', function(e) {
            const row = parseInt(this.getAttribute('data-row'));
            const col = parseInt(this.getAttribute('data-col'));

            // اختصار الحفظ الفوري Ctrl + S
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S' || e.key === 'س')) {
                e.preventDefault();
                submitExcelGrid();
                return;
            }

            // مفتاح Enter: النزول للسطر المقابل بالصف التالي أو إضافة سطر جديد تلقائياً
            if (e.key === 'Enter') {
                e.preventDefault();
                const nextRow = row + 1;
                let nextCell = document.querySelector(`.excel-input[data-row="${nextRow}"][data-col="${col}"]`);
                if (!nextCell) {
                    addExcelRow();
                    nextCell = document.querySelector(`.excel-input[data-row="${nextRow}"][data-col="${col}"]`);
                }
                if (nextCell) {
                    nextCell.focus();
                    nextCell.select && nextCell.select();
                }
            }

            // مفتاح Tab: الانتقال الأفقي وعند الوصول لآخر عمود بالصف ينزل لأول عمود بالصف التالي
            else if (e.key === 'Tab') {
                if (!e.shiftKey && col === 4) {
                    e.preventDefault();
                    const nextRow = row + 1;
                    let nextCell = document.querySelector(`.excel-input[data-row="${nextRow}"][data-col="0"]`);
                    if (!nextCell) {
                        addExcelRow();
                        nextCell = document.querySelector(`.excel-input[data-row="${nextRow}"][data-col="0"]`);
                    }
                    if (nextCell) {
                        nextCell.focus();
                        nextCell.select && nextCell.select();
                    }
                } else if (e.shiftKey && col === 0 && row > 0) {
                    e.preventDefault();
                    const prevCell = document.querySelector(`.excel-input[data-row="${row - 1}"][data-col="4"]`);
                    if (prevCell) {
                        prevCell.focus();
                        prevCell.select && prevCell.select();
                    }
                }
            }

            // الأسهم: الانتقال لأعلى وأسفل كالـ Excel
            else if (e.key === 'ArrowDown') {
                const nextRow = row + 1;
                let nextCell = document.querySelector(`.excel-input[data-row="${nextRow}"][data-col="${col}"]`);
                if (!nextCell && (this.value || col === 1)) {
                    addExcelRow();
                    nextCell = document.querySelector(`.excel-input[data-row="${nextRow}"][data-col="${col}"]`);
                }
                if (nextCell) {
                    e.preventDefault();
                    nextCell.focus();
                    nextCell.select && nextCell.select();
                }
            } else if (e.key === 'ArrowUp' && row > 0) {
                const prevCell = document.querySelector(`.excel-input[data-row="${row - 1}"][data-col="${col}"]`);
                if (prevCell) {
                    e.preventDefault();
                    prevCell.focus();
                    prevCell.select && prevCell.select();
                }
            }
        });

        // التقاط اللصق المباشر من Excel عبر Ctrl + V
        input.addEventListener('paste', function(e) {
            const clipData = (e.clipboardData || window.clipboardData)?.getData('text');
            if (clipData && (clipData.includes('\t') || clipData.includes('\n'))) {
                e.preventDefault();
                parseAndFillExcelData(clipData, this);
            }
        });
    });
}

// 9. تفكيك وتحليل البيانات المنسوخة من Microsoft Excel وتعبئتها بالجدول
function parseAndFillExcelData(rawText, startInput = null) {
    if (!rawText || !rawText.trim()) return;

    let startRow = 0;
    if (startInput) {
        startRow = parseInt(startInput.getAttribute('data-row')) || 0;
    }

    const lines = rawText.trim().split(/\r?\n/);
    if (lines.length === 0) return;

    let appliedCount = 0;

    lines.forEach((lineStr, lineIdx) => {
        if (!lineStr.trim()) return;

        // فحص إذا كان السطر الأول ترويسة أعمدة لتجاهله
        if (lineIdx === 0 && (lineStr.includes('تاريخ') || lineStr.includes('بيان') || lineStr.toLowerCase().includes('date') || lineStr.toLowerCase().includes('desc'))) {
            return;
        }

        const cols = lineStr.split('\t').map(c => c.trim().replace(/^["']|["']$/g, ''));
        const targetRowIndex = startRow + appliedCount;

        // إذا لم يكن الصف موجوداً يتم إنشاؤه تلقائياً
        while (excelRowCount <= targetRowIndex) {
            addExcelRow();
        }

        const tr = document.getElementById(`excel_row_${targetRowIndex}`);
        if (!tr) return;

        let dateVal = '', descVal = '', refVal = '', withVal = '', depVal = '';

        if (cols.length >= 5) {
            // [تاريخ، بيان، مرجع، سحب، إيداع]
            dateVal = cleanDateString(cols[0]);
            descVal = cols[1];
            refVal  = cols[2];
            withVal = cleanNumberString(cols[3]);
            depVal  = cleanNumberString(cols[4]);
        } else if (cols.length === 4) {
            // [تاريخ، بيان، سحب، إيداع]
            dateVal = cleanDateString(cols[0]);
            descVal = cols[1];
            refVal  = '';
            withVal = cleanNumberString(cols[2]);
            depVal  = cleanNumberString(cols[3]);
        } else if (cols.length === 3) {
            // [تاريخ، بيان، مبلغ]
            dateVal = cleanDateString(cols[0]);
            descVal = cols[1];
            const amt = parseFloat(cleanNumberString(cols[2])) || 0;
            if (amt < 0) {
                withVal = Math.abs(amt);
            } else {
                depVal = amt;
            }
        } else if (cols.length === 2) {
            // [بيان، مبلغ]
            dateVal = defaultStartDate;
            descVal = cols[0];
            const amt = parseFloat(cleanNumberString(cols[1])) || 0;
            if (amt < 0) {
                withVal = Math.abs(amt);
            } else {
                depVal = amt;
            }
        } else if (cols.length === 1) {
            descVal = cols[0];
        }

        if (dateVal) tr.querySelector('.excel-date').value = dateVal;
        if (descVal) tr.querySelector('.excel-desc').value = descVal;
        if (refVal) tr.querySelector('.excel-ref').value = refVal;
        if (withVal) tr.querySelector('.excel-withdrawal').value = withVal;
        if (depVal) tr.querySelector('.excel-deposit').value = depVal;

        appliedCount++;
    });

    updateExcelCalculations();

    // إشعار سريع بالاكتمال
    if (appliedCount > 0) {
        showExcelToast(`تم استيراد ولصق (${appliedCount}) حركة بنكية في الجدول بنجاح.`);
    }
}

// 10. تنظيف وتنسيق نصوص التواريخ المنسوخة
function cleanDateString(val) {
    if (!val) return defaultStartDate;
    val = val.trim();
    // تحويل YYYY/MM/DD أو DD/MM/YYYY إلى YYYY-MM-DD
    const matchSlash = val.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
    if (matchSlash) {
        const d = matchSlash[1].padStart(2, '0');
        const m = matchSlash[2].padStart(2, '0');
        const y = matchSlash[3];
        return `${y}-${m}-${d}`;
    }
    const matchIso = val.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
    if (matchIso) {
        const y = matchIso[1];
        const m = matchIso[2].padStart(2, '0');
        const d = matchIso[3].padStart(2, '0');
        return `${y}-${m}-${d}`;
    }
    return defaultStartDate;
}

// 11. تنظيف الأرقام من الفواصل
function cleanNumberString(val) {
    if (!val) return '';
    return val.replace(/,/g, '').replace(/[^\d.-]/g, '');
}

// 12. تطبيق البيانات من نافذة اللصق
function applyClipboardModalData() {
    const raw = document.getElementById('rawExcelClipboardText')?.value;
    if (!raw || !raw.trim()) {
        alert('الرجاء لصق البيانات المنسوخة أولاً.');
        return;
    }
    parseAndFillExcelData(raw);
    const modalEl = document.getElementById('pasteExcelModal');
    if (modalEl) {
        bootstrap.Modal.getInstance(modalEl)?.hide();
    }
    document.getElementById('rawExcelClipboardText').value = '';
}

// 13. إشعار منبثق لطيف
function showExcelToast(msg) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success position-fixed shadow-lg fw-bold py-2 px-3';
    alertDiv.style.bottom = '20px';
    alertDiv.style.left = '20px';
    alertDiv.style.zIndex = '99999';
    alertDiv.innerHTML = `<i class="fas fa-check-circle me-1"></i> ${msg}`;
    document.body.appendChild(alertDiv);
    setTimeout(() => alertDiv.remove(), 3500);
}

// 14. إرسال وحفظ الجدول دفعة واحدة
function submitExcelGrid() {
    clearEmptyExcelRows();
    const rows = document.querySelectorAll('#excelGridTbody tr');
    let hasValidData = false;

    rows.forEach(tr => {
        const desc = tr.querySelector('.excel-desc')?.value.trim();
        const withVal = parseFloat(tr.querySelector('.excel-withdrawal')?.value) || 0;
        const depVal = parseFloat(tr.querySelector('.excel-deposit')?.value) || 0;
        if (desc || withVal > 0 || depVal > 0) hasValidData = true;
    });

    if (!hasValidData) {
        alert('الرجاء إدخال حركة بنكية واحدة على الأقل في الجدول قبل الحفظ.');
        return;
    }

    const btn = document.getElementById('btnSubmitGrid');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> جارٍ حفظ حركات الكشف...';
    }

    document.getElementById('excelGridForm').submit();
}

// 15. فتح نافذة تعديل حركة محفوظة
function openEditLineModal(id, date, desc, ref, withdrawal, deposit) {
    const form = document.getElementById('editLineForm');
    if (!form) return;

    form.action = "{{ url('bank-reconciliations/' . $statement->id . '/lines') }}/" + id;
    document.getElementById('edit_transaction_date').value = date;
    document.getElementById('edit_description').value = desc;
    document.getElementById('edit_reference_number').value = ref;
    document.getElementById('edit_withdrawal').value = withdrawal > 0 ? withdrawal : '';
    document.getElementById('edit_deposit').value = deposit > 0 ? deposit : '';

    new bootstrap.Modal(document.getElementById('editLineModal')).show();
}

// 16. التهيئة التلقائية عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    const tbody = document.getElementById('excelGridTbody');
    if (tbody && tbody.children.length === 0) {
        // إنشاء 10 صفوف أولية جاهزة للمستخدم
        addExcelMultipleRows(10);
    }

    // رصد عدد الصفوف عند اللصق في نافذة pasteExcelModal
    const pasteArea = document.getElementById('rawExcelClipboardText');
    if (pasteArea) {
        pasteArea.addEventListener('input', function() {
            const count = this.value.trim().split(/\r?\n/).filter(l => l.trim().length > 0).length;
            const stats = document.getElementById('pasteStatsText');
            if (stats) stats.textContent = `تم رصد (${count}) صف بيانات جاهزة للإدراج.`;
        });
    }
});
</script>
@endsection
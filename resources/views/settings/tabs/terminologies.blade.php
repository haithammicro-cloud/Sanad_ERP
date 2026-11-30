        <!-- 8. قاموس مصطلحات ومسميات النظام (SET-TERM) -->
        <div class="tab-pane fade {{ $activeTab === 'terminologies' ? 'show active' : '' }}" id="terminologies">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-spell-check text-warning me-2"></i> قاموس مصطلحات ومسميات وحالات النظام
                        </h5>
                        <small class="text-white-50">
                            التحكم الكامل في كافة المسميات العربية الظاهرة في الواجهات، الحالات، القوائم، والمطالبات، دون المساس بالأكواد البرمجية أو الحسابات.
                        </small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                            <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                        </button>
                    </div>
                </div>

                <div class="card-body p-4 bg-light">
                    <!-- صندوق البحث وتصفية الأقسام -->
                    <div class="row g-3 align-items-center mb-4">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted"><i class="fas fa-search"></i></span>
                                <input type="text" id="termSearchInput" class="form-control" placeholder="ابحث في المفتاح البرمجي، المسمى، أو سياق الاستخدام..." onkeyup="filterTerminologyTable()">
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="d-flex flex-wrap gap-1 justify-content-md-end" id="termCategoryFilters">
                                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 active term-filter-btn" data-category="all" onclick="filterByCategory('all', this)">الكل ({{ $terminologies->count() }})</button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 term-filter-btn" data-category="benefits" onclick="filterByCategory('benefits', this)">المزايا ({{ $terminologies->where('category', 'benefits')->count() }})</button>
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2 term-filter-btn" data-category="loans" onclick="filterByCategory('loans', this)">السلف ({{ $terminologies->where('category', 'loans')->count() }})</button>
                                <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-2 term-filter-btn" data-category="accounting" onclick="filterByCategory('accounting', this)">المحاسبة ({{ $terminologies->where('category', 'accounting')->count() }})</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 term-filter-btn" data-category="members" onclick="filterByCategory('members', this)">الأعضاء ({{ $terminologies->where('category', 'members')->count() }})</button>
                                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2 term-filter-btn" data-category="checks" onclick="filterByCategory('checks', this)">الشيكات ({{ $terminologies->where('category', 'checks')->count() }})</button>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 term-filter-btn" data-category="navigation" onclick="filterByCategory('navigation', this)">القوائم والأقسام ({{ $terminologies->where('category', 'navigation')->count() }})</button>
                                <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-2 term-filter-btn" data-category="common" onclick="filterByCategory('common', this)">عام ({{ $terminologies->where('category', 'common')->count() }})</button>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('settings.terminologies.update') }}" method="POST" id="terminologiesForm">
                        @csrf
                        <div class="table-responsive rounded-3 border bg-white shadow-sm mb-3">
                            <table class="table table-hover align-middle mb-0 text-center" id="terminologiesTable" style="font-size: 0.9rem;">
                                <thead class="table-dark">
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th style="width: 140px;">القسم / الوحدة</th>
                                        <th style="width: 220px;" class="text-start">المعرف البرمجي (الكود الثابت)</th>
                                        <th style="width: 200px;" class="text-start">المسمى الافتراضي</th>
                                        <th class="text-start">المسمى المعتمد حالياً (قابل للتعديل)</th>
                                        <th style="width: 260px;" class="text-start">سياق الاستخدام</th>
                                        <th style="width: 90px;">استعادة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($terminologies as $term)
                                    <tr class="term-row" data-category="{{ $term->category }}">
                                        <td class="text-muted small">{{ $term->id }}</td>
                                        <td>
                                            @php
                                                $badgeClass = match($term->category) {
                                                    'benefits' => 'bg-primary',
                                                    'loans' => 'bg-success',
                                                    'accounting' => 'bg-info text-dark',
                                                    'members' => 'bg-secondary',
                                                    'checks' => 'bg-warning text-dark',
                                                    'navigation' => 'bg-danger text-white',
                                                    default => 'bg-dark',
                                                };
                                            @endphp
                                            <span class="badge {{ $badgeClass }}">{{ $term->category_name }}</span>
                                        </td>
                                        <td class="text-start font-monospace small text-primary fw-bold">
                                            <code>{{ $term->term_key }}</code>
                                        </td>
                                        <td class="text-start text-muted">
                                            {{ $term->default_label }}
                                        </td>
                                        <td class="text-start">
                                            <div class="input-group input-group-sm">
                                                <input type="text" 
                                                       name="terms[{{ $term->id }}]" 
                                                       class="form-control fw-bold {{ $term->custom_label ? 'border-primary text-primary bg-primary bg-opacity-10' : '' }}" 
                                                       value="{{ $term->custom_label ?? $term->default_label }}"
                                                       placeholder="{{ $term->default_label }}">
                                                @if($term->custom_label)
                                                    <span class="input-group-text bg-primary text-white small" title="مسمى مخصص معتمد">
                                                        <i class="fas fa-check"></i>
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-start small text-muted">
                                            {{ $term->context ?? '---' }}
                                        </td>
                                        <td>
                                            @if($term->custom_label)
                                                <button type="button" class="btn btn-sm btn-outline-danger p-1 px-2 settings-action-btn" title="استعادة المسمى الافتراضي" onclick="resetTerm({{ $term->id }}, '{{ addslashes($term->default_label) }}')">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            @else
                                                <span class="text-muted small">افتراضي</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">لا توجد مصطلحات مسجلة حالياً.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 text-end settings-submit-container">
                            <div class="settings-locked-notice align-items-center justify-content-end gap-2 text-muted small py-2">
                                <i class="fas fa-lock text-secondary"></i>
                                <span>المسميات في وضع العرض فقط. اضغط على <strong>زر التعديل</strong> بالأعلى لتنشيط الخلايا وتعديل أي مسمى.</span>
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="fas fa-save me-1"></i> حفظ وتعميم المسميات المعتمدة على كافة الشاشات
                            </button>
                        </div>
                    </form>

                    <!-- نموذج استعادة الافتراضي المخفي -->
                    <form id="resetTermForm" method="POST" style="display: none;">
                        @csrf
                    </form>
                </div>
            </div>
        </div>

        <script>
            function filterTerminologyTable() {
                const query = (document.getElementById('termSearchInput').value || '').toLowerCase();
                const activeCategory = document.querySelector('.term-filter-btn.active')?.dataset.category || 'all';
                const rows = document.querySelectorAll('#terminologiesTable .term-row');

                rows.forEach(row => {
                    const category = row.dataset.category;
                    const text = row.innerText.toLowerCase();
                    const matchesCategory = (activeCategory === 'all' || category === activeCategory);
                    const matchesQuery = !query || text.includes(query);

                    row.style.display = (matchesCategory && matchesQuery) ? '' : 'none';
                });
            }

            function filterByCategory(category, btn) {
                document.querySelectorAll('.term-filter-btn').forEach(b => {
                    b.classList.remove('active', 'btn-dark', 'btn-primary', 'btn-success', 'btn-info', 'btn-secondary', 'btn-warning');
                    if (!b.classList.contains('btn-outline-primary') && 
                        !b.classList.contains('btn-outline-success') && 
                        !b.classList.contains('btn-outline-info') && 
                        !b.classList.contains('btn-outline-secondary') && 
                        !b.classList.contains('btn-outline-warning') && 
                        !b.classList.contains('btn-outline-dark')) {
                        b.classList.add('btn-outline-dark');
                    }
                });

                btn.classList.add('active');
                if (category === 'all') btn.classList.add('btn-dark');
                else if (category === 'benefits') btn.classList.add('btn-primary');
                else if (category === 'loans') btn.classList.add('btn-success');
                else if (category === 'accounting') btn.classList.add('btn-info');
                else if (category === 'members') btn.classList.add('btn-secondary');
                else if (category === 'checks') btn.classList.add('btn-warning');
                else btn.classList.add('btn-dark');

                filterTerminologyTable();
            }

            function resetTerm(id, defaultName) {
                if (confirm(`هل أنت متأكد من استعادة المسمى الافتراضي: "${defaultName}"؟`)) {
                    const form = document.getElementById('resetTermForm');
                    form.action = `/settings/terminologies/reset/${id}`;
                    form.submit();
                }
            }
        </script>

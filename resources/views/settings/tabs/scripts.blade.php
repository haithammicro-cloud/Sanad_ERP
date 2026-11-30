<script>
    // التحقق من صلاحية المستخدم على الخادم لمنع التحرير الوهمي (SG-11)
    const canManageSettings = @json((bool) ($canManageAnySetting ?? false));

    // حالة وضع التعديل (افتراضياً: مغلق / وضع العرض)
    let isSettingsEditMode = false;

    /**
     * تحديث واجهة المستخدم وأزرار التحكم بناءً على حالة الوضع (نشط / مقفول)
     */
    function updateSettingsModeUI(active) {
        isSettingsEditMode = active;
        const container = document.getElementById('masterSettingsTabsContent');
        const statusPill = document.getElementById('settingsModeStatusPill');
        const statusIcon = document.getElementById('settingsModeStatusIcon');
        const statusText = document.getElementById('settingsModeStatusText');
        const masterBtn = document.getElementById('btnMasterSettingsEdit');
        const masterBtnIcon = document.getElementById('btnMasterSettingsEditIcon');
        const masterBtnText = document.getElementById('btnMasterSettingsEditText');
        const editBanner = document.getElementById('settingsEditActiveBanner');
        const sectionButtons = document.querySelectorAll('.btn-section-edit-toggle');

        if (!container) return;

        if (active) {
            // 1. تفعيل وضع التعديل
            container.classList.remove('settings-locked-mode');
            container.classList.add('settings-active-mode');

            // شريط الحالة العلوي
            if (statusPill) {
                statusPill.className = 'd-flex align-items-center gap-2 px-3 py-2 rounded-pill border bg-warning bg-opacity-25 border-warning shadow-xs';
            }
            if (statusIcon) {
                statusIcon.className = 'fas fa-unlock-alt text-warning';
            }
            if (statusText) {
                statusText.className = 'small fw-bold text-dark';
                statusText.textContent = 'وضع التعديل (نشط)';
            }

            // الزر الرئيسي بالترويسة
            if (masterBtn) {
                masterBtn.className = 'btn btn-secondary px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-2';
            }
            if (masterBtnIcon) {
                masterBtnIcon.className = 'fas fa-lock';
            }
            if (masterBtnText) {
                masterBtnText.textContent = 'قفل الخلايا (وضع العرض)';
            }

            // بنر التنبيه
            if (editBanner) {
                editBanner.classList.remove('d-none');
                editBanner.classList.add('d-flex');
            }

            // أزرار ترويسات الأقسام
            sectionButtons.forEach(btn => {
                btn.className = 'btn btn-sm btn-secondary fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle';
                btn.innerHTML = '<i class="fas fa-lock me-1"></i> <span>قفل</span>';
            });
        } else {
            // 2. وضع العرض المحمي
            container.classList.remove('settings-active-mode');
            container.classList.add('settings-locked-mode');

            // شريط الحالة العلوي
            if (statusPill) {
                statusPill.className = 'd-flex align-items-center gap-2 px-3 py-2 rounded-pill border bg-light shadow-xs';
            }
            if (statusIcon) {
                statusIcon.className = 'fas fa-lock text-secondary';
            }
            if (statusText) {
                statusText.className = 'small fw-bold text-secondary';
                statusText.textContent = 'وضع العرض (محمي)';
            }

            // الزر الرئيسي بالترويسة
            if (masterBtn) {
                masterBtn.className = 'btn btn-warning px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-2';
            }
            if (masterBtnIcon) {
                masterBtnIcon.className = 'fas fa-edit';
            }
            if (masterBtnText) {
                masterBtnText.textContent = 'تعديل الإعدادات';
            }

            // بنر التنبيه
            if (editBanner) {
                editBanner.classList.remove('d-flex');
                editBanner.classList.add('d-none');
            }

            // أزرار ترويسات الأقسام
            sectionButtons.forEach(btn => {
                btn.className = 'btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle';
                btn.innerHTML = '<i class="fas fa-edit me-1"></i> <span>تعديل</span>';
            });
        }
    }

    /**
     * تفعيل وضع التعديل وتنشيط كافة الخلايا والحقول
     */
    function enableSettingsEditMode() {
        const container = document.getElementById('masterSettingsTabsContent');
        if (!container) return;

        // تنشيط كافة الحقول ما عدا الحقول المحمية دائماً بصلاحيات عليا (مثل Maker-Checker لغير المدير العام)
        const inputs = container.querySelectorAll('input:not([type="hidden"]), select, textarea');
        inputs.forEach(el => {
            if (!el.dataset.permanentDisabled) {
                el.disabled = false;
            }
        });

        // تنشيط حقول شريط الإصدار اللائحي الموحد
        const masterInputs = document.querySelectorAll('#masterSettingsBylawHeader input');
        masterInputs.forEach(el => el.disabled = false);

        updateSettingsModeUI(true);
    }

    /**
     * تحديث شارات الحالة البصرية لجميع السويتشات فورياً
     */
    function refreshAllSwitchBadges() {
        document.querySelectorAll('.sanad-switch').forEach(sw => {
            const badge = document.querySelector(`.switch-status-badge[data-for="${sw.id}"]`);
            const wrapper = sw.closest('.sanad-switch-wrapper');
            if (sw.checked) {
                if (badge) {
                    badge.className = 'badge bg-success text-white px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs';
                    const icon = badge.querySelector('i');
                    if (icon) icon.className = 'fas fa-check-circle me-1';
                    const label = badge.querySelector('.status-label');
                    if (label) label.textContent = 'مفعل حالياً';
                }
                if (wrapper) wrapper.classList.add('is-checked');
            } else {
                if (badge) {
                    badge.className = 'badge bg-secondary text-white px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs';
                    const icon = badge.querySelector('i');
                    if (icon) icon.className = 'fas fa-times-circle me-1';
                    const label = badge.querySelector('.status-label');
                    if (label) label.textContent = 'معطل';
                }
                if (wrapper) wrapper.classList.remove('is-checked');
            }
        });
    }

    /**
     * تبديل السويتش عند النقر على أي جزء من البطاقة الحاضنة
     */
    function toggleSwitchViaWrapper(event, switchId) {
        if (!isSettingsEditMode) return;
        if (event.target.tagName.toLowerCase() === 'input' || event.target.tagName.toLowerCase() === 'label') return;
        const sw = document.getElementById(switchId);
        if (sw && !sw.disabled && !sw.dataset.permanentDisabled) {
            sw.checked = !sw.checked;
            sw.dispatchEvent(new Event('change'));
        }
    }

    /**
     * مزامنة حقول شريط الإصدار اللائحي الموحد مع نماذج التبويبات تلقائياً
     */
    function syncMasterBylawFields() {
        const masterDateEl = document.getElementById('master_effective_from');
        const masterRefEl = document.getElementById('master_legal_reference');
        const masterReasonEl = document.getElementById('master_reason');

        if (masterDateEl && masterDateEl.value) {
            document.querySelectorAll('.tab-sync-effective-from').forEach(el => el.value = masterDateEl.value);
            document.querySelectorAll('.sync-display-date').forEach(el => el.textContent = masterDateEl.value);
        }
        if (masterRefEl && masterRefEl.value) {
            document.querySelectorAll('.tab-sync-legal-reference').forEach(el => el.value = masterRefEl.value);
        }
        if (masterReasonEl && masterReasonEl.value) {
            document.querySelectorAll('.tab-sync-reason').forEach(el => el.value = masterReasonEl.value);
        }
    }

    /**
     * قفل وضع التعديل والعودة لوضع العرض مع إمكانية التراجع عن التعديلات غير المحفوظة
     */
    function disableSettingsEditMode(resetValues = false) {
        const container = document.getElementById('masterSettingsTabsContent');
        if (!container) return;

        if (resetValues) {
            // إعادة ضبط النماذج للقيم الأصلية في حال التراجع
            const forms = container.querySelectorAll('form');
            forms.forEach(form => {
                form.reset();
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.classList.remove('btn-needs-save');
                    if (submitBtn.dataset.originalHtml) {
                        submitBtn.innerHTML = submitBtn.dataset.originalHtml;
                    }
                }
            });
            refreshAllSwitchBadges();
        }

        // تعطيل كافة الحقول (باستثناء الحقول المخفية)
        const inputs = container.querySelectorAll('input:not([type="hidden"]), select, textarea');
        inputs.forEach(el => {
            el.disabled = true;
        });

        // تعطيل حقول شريط الإصدار اللائحي الموحد
        const masterInputs = document.querySelectorAll('#masterSettingsBylawHeader input');
        masterInputs.forEach(el => el.disabled = true);

        updateSettingsModeUI(false);
    }

    /**
     * التبديل بين وضع العرض ووضع التعديل
     */
    function toggleSettingsEditMode() {
        if (!canManageSettings) {
            return;
        }
        if (isSettingsEditMode) {
            disableSettingsEditMode(false);
        } else {
            enableSettingsEditMode();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // إذا كان المستخدم لا يملك أي صلاحيات تعديل، يتم إخفاء أزرار التعديل بالأقسام نهائياً (SG-11)
        if (!canManageSettings) {
            document.querySelectorAll('.btn-section-edit-toggle').forEach(btn => btn.remove());
        }
        // تحديث عنوان URL عند تغيير التبويب لتسهيل استرجاع نفس التبويب بعد الحفظ
        const tabButtons = document.querySelectorAll('#masterSettingsTabs button[data-bs-toggle="tab"]');
        tabButtons.forEach(btn => {
            btn.addEventListener('shown.bs.tab', function (e) {
                const target = e.target.getAttribute('data-bs-target').replace('#', '');
                const url = new URL(window.location);
                url.searchParams.set('tab', target);
                window.history.replaceState({}, '', url);
            });
        });

        // مراقبة التغيير في سويتشات التفعيل والتعطيل وتحديث شارات الحالة ولفت انتباه المستخدم لزر الحفظ
        document.querySelectorAll('.sanad-switch').forEach(sw => {
            sw.addEventListener('change', function () {
                const badge = document.querySelector(`.switch-status-badge[data-for="${this.id}"]`);
                if (badge) {
                    const label = badge.querySelector('.status-label');
                    const icon = badge.querySelector('i');
                    if (this.checked) {
                        badge.className = 'badge bg-success text-white px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs';
                        if (icon) icon.className = 'fas fa-check-circle me-1';
                        if (label) label.textContent = 'مفعل حالياً';
                    } else {
                        badge.className = 'badge bg-secondary text-white px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs';
                        if (icon) icon.className = 'fas fa-times-circle me-1';
                        if (label) label.textContent = 'معطل';
                    }
                }

                // تمييز زر الحفظ الخاص بالفورم بالوميض وتعديل نصه ليعلم المستخدم بضرورة الحفظ
                const parentForm = this.closest('form');
                if (parentForm) {
                    const submitBtn = parentForm.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.classList.add('btn-needs-save');
                        if (!submitBtn.dataset.originalHtml) {
                            submitBtn.dataset.originalHtml = submitBtn.innerHTML;
                        }
                        submitBtn.innerHTML = '<i class="fas fa-save me-1"></i> حفظ واعتماد التعديل لائحياً (مطلوب)';
                    }
                }
            });
        });

        // ربط حقول شريط الإصدار اللائحي الموحد وتحديث النماذج تلقائياً عند تغييرها
        ['master_effective_from', 'master_legal_reference', 'master_reason'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', syncMasterBylawFields);
                el.addEventListener('change', syncMasterBylawFields);
            }
        });
        syncMasterBylawFields();

        // حارس الإرسال: قبل إرسال أي فورم، مزامنة حقول الإصدار وتفعيل الحقول لتضمينها في طلب الـ POST وعدم إسقاطها
        const settingsForms = document.querySelectorAll('#masterSettingsTabsContent form');
        settingsForms.forEach(form => {
            form.addEventListener('submit', function () {
                syncMasterBylawFields();
                form.querySelectorAll('input, select, textarea').forEach(el => {
                    if (!el.dataset.permanentDisabled) {
                        el.disabled = false;
                    }
                });
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.classList.remove('btn-needs-save');
                }
            });
        });

        // الحالة الابتدائية عند تحميل الصفحة:
        // إذا كان هناك أخطاء تحقق مدخلات ($errors->any())، نقوم بتفعيل وضع التعديل تلقائياً للمراجعة
        // وفي غير ذلك، تبدأ الصفحة مقفولة في وضع العرض فقط
        const hasValidationErrors = {{ $errors->any() ? 'true' : 'false' }};
        if (hasValidationErrors) {
            enableSettingsEditMode();
        } else {
            disableSettingsEditMode(false);
        }
    });
</script>


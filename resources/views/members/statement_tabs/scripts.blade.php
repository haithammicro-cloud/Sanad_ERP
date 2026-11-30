
<script>
let stmtCurrentRemaining = 0;
const memberBirthDate = "{{ $member->birth_date ? $member->birth_date->format('Y-m-d') : '' }}";
const contributionRatesData = @json($contributionRates ?? []);
const allEntities = @json($entities ?? []);
const allDepartments = @json($departments ?? []);

// ==========================================
// 1. دوال إدارة التبويبات وحفظ موضع العرض
// ==========================================
document.addEventListener('DOMContentLoaded', function () {
    // تفعيل التبويب المختار من الرابط أو التصفية
    const urlParams = new URLSearchParams(window.location.search);
    const hash = window.location.hash;

    if (urlParams.has('year') || urlParams.has('page') || hash === '#tab-subscriptions') {
        const subTab = document.getElementById('tab-subscriptions-btn');
        if (subTab) bootstrap.Tab.getOrCreateInstance(subTab).show();
    } else if (hash) {
        const targetTab = document.querySelector(`button[data-bs-target="${hash}"]`);
        if (targetTab) bootstrap.Tab.getOrCreateInstance(targetTab).show();
    }

    // حفظ التبويب النشط في الرابط (Hash) عند التبديل
    const tabButtons = document.querySelectorAll('#statementTab button[data-bs-toggle="pill"]');
    tabButtons.forEach(btn => {
        btn.addEventListener('shown.bs.tab', function (e) {
            const targetHash = e.target.getAttribute('data-bs-target');
            if (history.replaceState) {
                history.replaceState(null, null, targetHash);
            } else {
                window.location.hash = targetHash;
            }
        });
    });

    // تهيئة القوائم المنسدلة للجهات والإدارات عند تحميل الصفحة
    const fromEntSelect = document.getElementById('career_from_entity');
    if (fromEntSelect && fromEntSelect.value) {
        handleFromEntityChange(fromEntSelect, "{{ $member->department_id }}");
    }

    const mvTypeSelect = document.getElementById('career_movement_type');
    if (mvTypeSelect) {
        updateEntitiesForMovementType(mvTypeSelect.value);
    }
});

// ==========================================
// 2. دوال الربط الهرمي للجهات والإدارات (Cascading)
// ==========================================
function populateDepartmentSelect(deptSelectElem, entityId, selectedDeptId = null) {
    if (!deptSelectElem) return;
    deptSelectElem.innerHTML = '';
    
    if (!entityId) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '-- يرجى اختيار الجهة أولاً --';
        deptSelectElem.appendChild(opt);
        deptSelectElem.disabled = true;
        return;
    }
    
    deptSelectElem.disabled = false;
    const defaultOpt = document.createElement('option');
    defaultOpt.value = '';
    defaultOpt.textContent = '-- اختر الإدارة التابعة للجهة --';
    deptSelectElem.appendChild(defaultOpt);
    
    const matchingDepts = allDepartments.filter(d => d.entity_id == entityId);
    if (matchingDepts.length === 0) {
        defaultOpt.textContent = '-- لا توجد إدارات مسجلة لهذه الجهة --';
        return;
    }
    
    matchingDepts.forEach(d => {
        const opt = document.createElement('option');
        opt.value = d.id;
        opt.textContent = d.name;
        if (selectedDeptId && selectedDeptId == d.id) {
            opt.selected = true;
        }
        deptSelectElem.appendChild(opt);
    });
}

function handleFromEntityChange(entitySelect, preselectedDeptId = null) {
    const fromDeptSelect = document.getElementById('career_from_dept');
    populateDepartmentSelect(fromDeptSelect, entitySelect.value, preselectedDeptId);
}

function handleToEntityChange(entitySelect) {
    const toDeptSelect = document.getElementById('career_to_dept');
    populateDepartmentSelect(toDeptSelect, entitySelect.value);
    
    const selectedOpt = entitySelect.options[entitySelect.selectedIndex];
    const textInput = document.getElementById('career_dest_entity');
    if (selectedOpt && selectedOpt.value) {
        textInput.value = selectedOpt.getAttribute('data-name') || selectedOpt.text.replace(/\s*\(.*?\)/, '');
    }
}

function updateEntitiesForMovementType(movementType) {
    const toEntitySelect = document.getElementById('career_to_entity');
    const toEntityHint = document.getElementById('to_entity_hint');
    if (!toEntitySelect) return;
    
    const currentVal = toEntitySelect.value;
    toEntitySelect.innerHTML = '<option value="">-- اختر الجهة المنقول / المنتدب إليها --</option>';
    
    let filteredEntities = allEntities;
    if (movementType === 'secondment' || movementType === 'deputation') {
        filteredEntities = allEntities.filter(e => e.type === 'external');
        if (toEntityHint) {
            toEntityHint.innerHTML = '<i class="fas fa-external-link-alt text-warning me-1"></i> <strong class="text-dark">مقيد بالجهات والوزارات الخارجية:</strong> الانتداب والإعارة مسموح بهما حصراً للجهات الخارجية التابعة للوزارات والهيئات الأخرى.';
            toEntityHint.className = 'alert alert-warning py-2 small mb-3 border';
        }
    } else if (movementType === 'transfer') {
        filteredEntities = allEntities.filter(e => e.type === 'internal');
        if (toEntityHint) {
            toEntityHint.innerHTML = '<i class="fas fa-building text-primary me-1"></i> <strong class="text-dark">مقيد بالقطاعات والإدارات الداخلية:</strong> النقل متاح فقط بين القطاعات والإدارات التابعة للهيئة العامة للطرق والكباري.';
            toEntityHint.className = 'alert alert-info py-2 small mb-3 border';
        }
    } else {
        if (toEntityHint) {
            toEntityHint.innerHTML = '<i class="fas fa-info-circle me-1"></i> يتم تحديد الأثر المالي واللائحي للقرار وفقاً للشريحة العمرية ونوع الحركة.';
            toEntityHint.className = 'alert alert-light py-2 small mb-3 border';
        }
    }
    
    filteredEntities.forEach(ent => {
        const opt = document.createElement('option');
        opt.value = ent.id;
        opt.setAttribute('data-type', ent.type);
        opt.setAttribute('data-name', ent.name);
        const typeBadge = ent.type === 'external' ? ' (جهة خارجية)' : ' (هيئة داخلية)';
        opt.textContent = ent.name + typeBadge;
        if (currentVal == ent.id) {
            opt.selected = true;
        }
        toEntitySelect.appendChild(opt);
    });
    
    // إعادة ضبط قائمة الإدارات التابعة للجهة المختارة
    const toDeptSelect = document.getElementById('career_to_dept');
    populateDepartmentSelect(toDeptSelect, toEntitySelect.value);
}

// ==========================================
// 3. احتساب السن والأثر المالي للحركات الوظيفية
// ==========================================
function getMemberAgeAsOf(dateStr) {
    if (!memberBirthDate || !dateStr) return 0;
    const b = new Date(memberBirthDate);
    const d = new Date(dateStr);
    let age = d.getFullYear() - b.getFullYear();
    const m = d.getMonth() - b.getMonth();
    if (m < 0 || (m === 0 && d.getDate() < b.getDate())) {
        age--;
    }
    return Math.max(0, age);
}

function getRateRecordForAge(age) {
    if (!contributionRatesData || contributionRatesData.length === 0) {
        return { age_category: 'عامة', member_rate: 5.0, full_rate: 13.0 };
    }
    let found = contributionRatesData.find(r => age >= r.age_from && age <= r.age_to);
    if (!found) {
        found = contributionRatesData[contributionRatesData.length - 1];
    }
    return found;
}

function handleMovementTypeChange(val) {
    updateEntitiesForMovementType(val);

    const startDateVal = document.getElementById('career_start_date')?.value || new Date().toISOString().slice(0, 10);
    const age = getMemberAgeAsOf(startDateVal);
    const rateRec = getRateRecordForAge(age);

    const impactSelect = document.getElementById('financial_impact_type');
    const rateInput = document.getElementById('career_rate_input');
    const rateDisplay = document.getElementById('career_rate_display');
    const rateInfo = document.getElementById('career_rate_info');

    if (!impactSelect || !rateInput) return;

    if (val === 'secondment' || val === 'unpaid_leave' || val === 'deputation') {
        impactSelect.value = 'full_share';
        rateInput.value = Number(rateRec.full_rate).toFixed(2);
        if (rateDisplay) {
            rateDisplay.innerText = Number(rateRec.full_rate).toFixed(2) + '% (حصة كاملة)';
            rateDisplay.className = 'badge bg-warning text-dark fs-6 font-monospace';
        }
        if (rateInfo) {
            rateInfo.innerHTML = `سن العضو وقت سريان الحركة: <strong>${age} سنة</strong> (شريحة: ${rateRec.age_category}) — يتحمل <strong>الحصة الكاملة</strong> (العضو + جهة العمل) بنسبة <strong>${rateRec.full_rate}%</strong> وفقاً للائحة.`;
        }
        document.getElementById('custom_rate_div').style.opacity = '1';
    } else if (val === 'secondment_end' || val === 'unpaid_leave_end' || val === 'deputation_end') {
        impactSelect.value = 'standard';
        rateInput.value = Number(rateRec.member_rate).toFixed(2);
        if (rateDisplay) {
            rateDisplay.innerText = Number(rateRec.member_rate).toFixed(2) + '% (اعتيادي)';
            rateDisplay.className = 'badge bg-success fs-6 font-monospace';
        }
        if (rateInfo) {
            rateInfo.innerHTML = `سن العضو وقت سريان الحركة: <strong>${age} سنة</strong> (شريحة: ${rateRec.age_category}) — <strong>عودة للاستقطاع الاعتيادي</strong> (حصة العضو فقط) بنسبة <strong>${rateRec.member_rate}%</strong>.`;
        }
        document.getElementById('custom_rate_div').style.opacity = '1';
    } else if (val === 'transfer' || val === 'promotion') {
        impactSelect.value = 'standard';
        rateInput.value = Number(rateRec.member_rate).toFixed(2);
        if (rateDisplay) {
            rateDisplay.innerText = Number(rateRec.member_rate).toFixed(2) + '% (حصة عضو)';
            rateDisplay.className = 'badge bg-info text-dark fs-6 font-monospace';
        }
        if (rateInfo) {
            rateInfo.innerHTML = `سن العضو: <strong>${age} سنة</strong> — استقطاع اعتيادي بالهيكل الداخلي بحصة العضو <strong>${rateRec.member_rate}%</strong>.`;
        }
        document.getElementById('custom_rate_div').style.opacity = '1';
    }
}

function handleImpactTypeChange(val) {
    const rateInput = document.getElementById('career_rate_input');
    const rateDisplay = document.getElementById('career_rate_display');
    const rateInfo = document.getElementById('career_rate_info');
    const startDateVal = document.getElementById('career_start_date')?.value || new Date().toISOString().slice(0, 10);
    const age = getMemberAgeAsOf(startDateVal);
    const rateRec = getRateRecordForAge(age);

    if (val === 'exempt') {
        rateInput.value = '0.00';
        if (rateDisplay) {
            rateDisplay.innerText = '0.00% (إعفاء)';
            rateDisplay.className = 'badge bg-secondary fs-6';
        }
        if (rateInfo) {
            rateInfo.innerHTML = 'تم اختيار <strong>إعفاء العضو من استقطاع الاشتراكات</strong> بالكامل خلال هذه الفترة.';
        }
        document.getElementById('custom_rate_div').style.opacity = '0.5';
    } else if (val === 'standard') {
        rateInput.value = Number(rateRec.member_rate).toFixed(2);
        if (rateDisplay) {
            rateDisplay.innerText = Number(rateRec.member_rate).toFixed(2) + '% (اعتيادي)';
            rateDisplay.className = 'badge bg-success fs-6 font-monospace';
        }
        if (rateInfo) {
            rateInfo.innerHTML = `تطبيق نسبة اللائحة الاعتيادية لحصة العضو: <strong>${rateRec.member_rate}%</strong>.`;
        }
        document.getElementById('custom_rate_div').style.opacity = '1';
    } else if (val === 'full_share') {
        rateInput.value = Number(rateRec.full_rate).toFixed(2);
        if (rateDisplay) {
            rateDisplay.innerText = Number(rateRec.full_rate).toFixed(2) + '% (حصة كاملة)';
            rateDisplay.className = 'badge bg-warning text-dark fs-6 font-monospace';
        }
        if (rateInfo) {
            rateInfo.innerHTML = `تطبيق الحصة الكاملة (العضو + جهة العمل): <strong>${rateRec.full_rate}%</strong>.`;
        }
        document.getElementById('custom_rate_div').style.opacity = '1';
    } else if (val === 'custom_percentage' || val === 'custom_rate') {
        const customVal = parseFloat(rateInput.value) || 0;
        if (rateDisplay) {
            rateDisplay.innerText = customVal.toFixed(2) + '% (مخصص)';
            rateDisplay.className = 'badge bg-primary fs-6 font-monospace';
        }
        if (rateInfo) {
            rateInfo.innerHTML = 'نسبة استقطاع مخصصة مدخلة يدوياً بقرار إداري استثنائي.';
        }
        document.getElementById('custom_rate_div').style.opacity = '1';
    }
}

// ==========================================
// 4. احتساب وسداد الإجازات بدون مرتب
// ==========================================
function calculateMonthsCount(startDateStr, endDateStr) {
    if (!startDateStr || !endDateStr) return 0;
    const start = new Date(startDateStr);
    const end = new Date(endDateStr);
    if (end < start) return 0;

    // نهاية مشمولة (Inclusive): إضافة يوم لحساب الفترة اللائحية بدقة
    const effectiveEnd = new Date(end.getTime());
    effectiveEnd.setDate(effectiveEnd.getDate() + 1);

    let months = (effectiveEnd.getFullYear() - start.getFullYear()) * 12 + (effectiveEnd.getMonth() - start.getMonth());
    const anchor = new Date(start.getTime());
    anchor.setMonth(anchor.getMonth() + months);
    if (anchor > effectiveEnd) {
        months--;
        anchor.setTime(start.getTime());
        anchor.setMonth(anchor.getMonth() + months);
    }

    const diffMs = effectiveEnd - anchor;
    const leftoverDays = Math.round(diffMs / (1000 * 60 * 60 * 24));
    if (leftoverDays > 15) {
        months++;
    }

    return Math.max(1, months);
}

let mCurrentPeriods = [];

function mToggleDelayPenalty() {
    const isChecked = document.getElementById('m_has_delay_penalty_check').checked;
    const fields = document.getElementById('m_delay_penalty_fields');
    fields.style.display = isChecked ? 'block' : 'none';
    recalcMemberLeaveLocally();
}

function mToggleInvestmentReturn() {
    const isChecked = document.getElementById('m_has_investment_return_check').checked;
    const fields = document.getElementById('m_investment_return_fields');
    fields.style.display = isChecked ? 'block' : 'none';
    recalcMemberLeaveLocally();
}

function mRecalculateCustomTotals() {
    const base = parseFloat(document.getElementById('m_calc_base').dataset.raw || 0);
    const hasPenalty = document.getElementById('m_has_delay_penalty_check').checked;
    const penaltyAmt = hasPenalty ? (parseFloat(document.getElementById('m_delay_penalty_amount_input').value) || 0) : 0;
    const hasInvest = document.getElementById('m_has_investment_return_check').checked;
    const investAmt = hasInvest ? (parseFloat(document.getElementById('m_investment_return_amount_input').value) || 0) : 0;

    const grandTotal = Math.round((base + penaltyAmt + investAmt) * 100) / 100;
    document.getElementById('m_calc_total').innerText = `${grandTotal.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;
    mRenderStepsList(base, penaltyAmt, investAmt, grandTotal);
}

function recalcMemberLeave(isManualInput = false) {
    const startVal = document.getElementById('m_leave_start').value;
    const endVal = document.getElementById('m_leave_end').value;
    const hasPenalty = document.getElementById('m_has_delay_penalty_check').checked ? 1 : 0;
    const pRate = document.getElementById('m_delay_penalty_rate_input').value || 5.0;
    const hasInvest = document.getElementById('m_has_investment_return_check').checked ? 1 : 0;
    const iRate = document.getElementById('m_investment_return_rate_input').value || 12.5;

    if (!startVal) return;

    if (startVal && endVal) {
        const sYear = new Date(startVal).getFullYear();
        const eYear = new Date(endVal).getFullYear();
        if (isNaN(sYear) || isNaN(eYear) || sYear < 1994 || sYear > 2040 || eYear < 1994 || eYear > 2040) {
            return;
        }
    }

    if (!isManualInput) {
        const effectiveStart = startVal || new Date().toISOString().slice(0, 10);
        const effectiveEnd = endVal || effectiveStart;
        fetch(`/unpaid-leaves/preview-calculation?member_id={{ $member->id }}&start_date=${effectiveStart}&end_date=${effectiveEnd}&has_delay_penalty=${hasPenalty}&delay_penalty_rate=${pRate}&has_investment_return=${hasInvest}&investment_return_rate=${iRate}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    mCurrentPeriods = data.periods || [];
                    document.getElementById('m_periods_breakdown_input').value = mCurrentPeriods.length > 0 ? JSON.stringify(mCurrentPeriods) : '';

                    document.getElementById('m_leave_salary').value = data.basic_salary;
                    document.getElementById('m_leave_pct').value = data.contribution_percentage;

                    if (data.is_multi_period) {
                        // عرض قسم الفترات المتعددة
                        document.getElementById('m_multi_periods_section').style.display = 'block';
                        document.getElementById('m_multi_periods_badge').innerText = `${mCurrentPeriods.length} فترات متدرجة`;

                        let tbodyHtml = '';
                        mCurrentPeriods.forEach((p, idx) => {
                            tbodyHtml += `<tr>
                                <td class="fw-bold">${idx + 1}</td>
                                <td>${p.start_date}</td>
                                <td>${p.end_date}</td>
                                <td class="fw-bold">${p.months_count} شهر</td>
                                <td class="fw-bold text-dark">${Number(p.basic_salary).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م</td>
                                <td>${p.contribution_percentage}%</td>
                                <td class="text-secondary">${Number(p.monthly_amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م</td>
                                <td class="fw-bold text-primary">${Number(p.subtotal).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م</td>
                            </tr>`;
                        });
                        document.getElementById('m_multi_periods_tbody').innerHTML = tbodyHtml;
                        document.getElementById('m_multi_periods_total_months').innerText = `${data.months_count} شهر`;
                        document.getElementById('m_multi_periods_total_base').innerText = `${Number(data.base_amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;

                        document.getElementById('m_rate_hint').innerHTML = `<span class="text-success fw-bold"><i class="fas fa-check-double me-1"></i> تم تقسيم الإجازة تلقائياً إلى ${mCurrentPeriods.length} فترات أجور بحسب تدرج الأجر الوظيفي الساري في كل فترة.</span>`;
                    } else {
                        // إخفاء قسم الفترات المتعددة
                        document.getElementById('m_multi_periods_section').style.display = 'none';
                        document.getElementById('m_rate_hint').innerText = `السن وقت الإجازة: ${data.age_at_leave} سنة (${data.age_category}) | الأجر التاريخي: ${data.basic_salary} ج.م | النسبة: ${data.contribution_percentage}%`;
                    }

                    document.getElementById('m_calc_base').dataset.raw = data.base_amount;
                    recalcMemberLeaveLocally();
                }
            })
            .catch(() => recalcMemberLeaveLocally());
    } else {
        recalcMemberLeaveLocally();
    }
}

function recalcMemberLeaveLocally() {
    const startVal = document.getElementById('m_leave_start').value;
    const endVal = document.getElementById('m_leave_end').value;
    const salary = parseFloat(document.getElementById('m_leave_salary').value) || 0;
    const percentage = parseFloat(document.getElementById('m_leave_pct').value) || 0;

    if (!startVal || !endVal) {
        document.getElementById('m_calc_months').innerText = '0 شهر';
        document.getElementById('m_calc_monthly').innerText = '0.00 ج.م';
        document.getElementById('m_calc_base').innerText = '0.00 ج.م';
        document.getElementById('m_calc_total').innerText = '0.00 ج.م';
        document.getElementById('m_calculation_steps_list').innerHTML = '<li class="text-muted">• بانتظار استكمال التواريخ...</li>';
        return;
    }

    const start = new Date(startVal);
    const end = new Date(endVal);

    if (end < start) {
        document.getElementById('m_calc_months').innerText = 'خطأ بالتواريخ';
        return;
    }

    const sYear = start.getFullYear();
    const eYear = end.getFullYear();
    if (isNaN(sYear) || isNaN(eYear) || sYear < 1994 || sYear > 2040 || eYear < 1994 || eYear > 2040) {
        return;
    }

    const months = calculateMonthsCount(startVal, endVal);
    const isMultiPeriod = mCurrentPeriods && mCurrentPeriods.length > 1;

    let baseAmount = 0;
    let monthlySub = 0;

    if (isMultiPeriod) {
        baseAmount = mCurrentPeriods.reduce((acc, p) => acc + (parseFloat(p.subtotal) || 0), 0);
        baseAmount = Math.round(baseAmount * 100) / 100;
        monthlySub = mCurrentPeriods[0] ? mCurrentPeriods[0].monthly_amount : 0;
        document.getElementById('m_calc_monthly').innerText = 'متدرج بالأجور';
    } else {
        monthlySub = Math.round((salary * (percentage / 100)) * 100) / 100;
        baseAmount = Math.round((monthlySub * months) * 100) / 100;
        document.getElementById('m_calc_monthly').innerText = `${monthlySub.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;
    }

    document.getElementById('m_calc_months').innerText = `${months} شهر`;
    document.getElementById('m_calc_base').innerText = `${baseAmount.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;
    document.getElementById('m_calc_base').dataset.raw = baseAmount;

    // غرامة التأخير
    const hasPenalty = document.getElementById('m_has_delay_penalty_check').checked;
    let penaltyAmt = 0;
    if (hasPenalty) {
        const pRate = parseFloat(document.getElementById('m_delay_penalty_rate_input').value) || 0;
        penaltyAmt = Math.round((baseAmount * (pRate / 100)) * 100) / 100;
        document.getElementById('m_delay_penalty_amount_input').value = penaltyAmt.toFixed(2);
    } else {
        document.getElementById('m_delay_penalty_amount_input').value = '0.00';
    }

    // عائد الاستثمار (المادة 7 - تكلفة الفرصة البديلة)
    const hasInvest = document.getElementById('m_has_investment_return_check').checked;
    let investAmt = 0;
    if (hasInvest) {
        const iRate = parseFloat(document.getElementById('m_investment_return_rate_input').value) || 0;
        investAmt = Math.round((baseAmount * (iRate / 100) * (months / 12)) * 100) / 100;
        document.getElementById('m_investment_return_amount_input').value = investAmt.toFixed(2);
    } else {
        document.getElementById('m_investment_return_amount_input').value = '0.00';
    }

    const grandTotal = Math.round((baseAmount + penaltyAmt + investAmt) * 100) / 100;
    document.getElementById('m_calc_total').innerText = `${grandTotal.toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م`;

    mRenderStepsList(baseAmount, penaltyAmt, investAmt, grandTotal, salary, percentage, monthlySub, months);
}

function mRenderStepsList(baseAmount, penaltyAmt, investAmt, grandTotal, salary, percentage, monthlySub, months) {
    if (!salary) salary = parseFloat(document.getElementById('m_leave_salary').value) || 0;
    if (!percentage) percentage = parseFloat(document.getElementById('m_leave_pct').value) || 0;
    if (!months) {
        const startVal = document.getElementById('m_leave_start').value;
        const endVal = document.getElementById('m_leave_end').value;
        months = calculateMonthsCount(startVal, endVal);
    }

    let html = '';
    const isMultiPeriod = mCurrentPeriods && mCurrentPeriods.length > 1;

    if (isMultiPeriod) {
        html += `<li class="text-primary"><strong>1. تقسيم مدة الإجازة (${months} شهر) إلى ${mCurrentPeriods.length} فترات بحسب تدرج الأجور:</strong></li>`;
        mCurrentPeriods.forEach((p, idx) => {
            html += `<li class="ms-3">• فترة ${idx + 1} [${p.start_date} إلى ${p.end_date}]: ${p.months_count} شهر × ${Number(p.basic_salary).toFixed(2)} ج.م (نسبة ${p.contribution_percentage}%) = <strong>${Number(p.subtotal).toFixed(2)} ج.م</strong></li>`;
        });
        html += `<li><strong>2. إجمالي أصل الاشتراكات عن كافة الفترات:</strong> <strong>${Number(baseAmount).toFixed(2)} ج.م</strong></li>`;
    } else {
        if (!monthlySub) monthlySub = Math.round((salary * (percentage / 100)) * 100) / 100;
        html += `<li><strong>1. تحديد أجر الاشتراك والنسبة:</strong> ${Number(salary).toFixed(2)} ج.م × ${percentage}% = <strong>${Number(monthlySub).toFixed(2)} ج.م/شهر</strong></li>`;
        html += `<li><strong>2. أصل الاشتراكات عن المدة (${months} شهر):</strong> ${Number(monthlySub).toFixed(2)} ج.م × ${months} شهر = <strong>${Number(baseAmount).toFixed(2)} ج.م</strong></li>`;
    }

    if (penaltyAmt > 0) {
        const pRate = document.getElementById('m_delay_penalty_rate_input').value;
        html += `<li class="text-danger"><strong>3. غرامة التأخير المطبقة (${pRate}%):</strong> + ${Number(penaltyAmt).toFixed(2)} ج.م</li>`;
    } else {
        html += `<li class="text-muted"><strong>3. غرامة التأخير:</strong> غير مطبقة (0.00 ج.م)</li>`;
    }

    if (investAmt > 0) {
        const iRate = document.getElementById('m_investment_return_rate_input').value;
        html += `<li class="text-primary"><strong>4. عائد الاستثمار (المادة 7) (${iRate}% سنوياً):</strong> + ${Number(investAmt).toFixed(2)} ج.م</li>`;
    } else {
        html += `<li class="text-muted"><strong>4. عائد الاستثمار (المادة 7):</strong> غير مضاف (0.00 ج.م)</li>`;
    }

    html += `<li class="text-success border-top pt-1 mt-1 fs-6"><strong>5. الإجمالي المطلوب النهائي:</strong> <strong>${Number(grandTotal).toFixed(2)} ج.م</strong></li>`;

    document.getElementById('m_calculation_steps_list').innerHTML = html;
}

function openStatementPaymentModal(leaveId, reqNumber, remaining) {
    stmtCurrentRemaining = remaining;
    const form = document.getElementById('stmtPaymentForm');
    form.action = `/unpaid-leaves/${leaveId}/payments`;

    document.getElementById('stmt_modal_req').innerText = `طلب رقم: ${reqNumber}`;
    document.getElementById('stmt_modal_remaining').innerText = `${remaining.toFixed(2)} ج.م`;
    document.getElementById('stmt_amount_input').value = remaining.toFixed(2);
    document.getElementById('stmt_amount_input').max = remaining;

    const modal = new bootstrap.Modal(document.getElementById('statementPaymentModal'));
    modal.show();
}

function payFullStatementRemaining() {
    document.getElementById('stmt_amount_input').value = stmtCurrentRemaining.toFixed(2);
}

function toggleStmtBankFields(val) {
    const bankDiv = document.getElementById('stmt_bank_fields');
    if (val === 'cash') {
        bankDiv.style.display = 'none';
    } else {
        bankDiv.style.display = 'block';
    }
}

// ==========================================
// 5. تصفية عقود مصفوفة الـ 32 عاماً
// ==========================================
function filterHeatmapDecade(decade, btn) {
    document.querySelectorAll('.decade-filter-btn').forEach(b => {
        b.classList.remove('btn-primary', 'active');
        b.classList.add('btn-outline-secondary');
    });
    btn.classList.remove('btn-outline-secondary');
    btn.classList.add('btn-primary', 'active');

    const rows = document.querySelectorAll('.heatmap-year-row');
    rows.forEach(row => {
        if (decade === 'all' || row.classList.contains('decade-' + decade)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function showMonthDetails(year, month, label, amount, status) {
    document.getElementById('monthModalTitle').innerText = '📅 تفاصيل شهر ' + month + ' / ' + year;
    document.getElementById('monthModalDesc').innerText = label;
    document.getElementById('monthModalYear').innerText = year;
    document.getElementById('monthModalMonth').innerText = month;
    document.getElementById('monthModalAmount').innerText = (amount > 0 ? Number(amount).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م' : 'لا يوجد استقطاع مسجل');
    document.getElementById('monthModalStatus').innerText = status;
    document.getElementById('monthModalFilterBtn').href = '{{ route("members.statement", $member->id) }}?year=' + year + '#tab-subscriptions';

    const modal = new bootstrap.Modal(document.getElementById('monthDetailModal'));
    modal.show();
}

// ==========================================
// 6. ربط نوع وبند الاشتراك وتفعيل المودالات
// ==========================================
document.addEventListener('DOMContentLoaded', function () {
    const subTypesData = @json($subscriptionTypes);

    // ربط النوع بالبند في نافذة الإضافة الفردية
    const addTypeSelect = document.getElementById('add_sub_type');
    const addDetailSelect = document.getElementById('add_sub_detail');

    if (addTypeSelect && addDetailSelect) {
        addTypeSelect.addEventListener('change', function () {
            const selectedTypeId = this.value;
            addDetailSelect.innerHTML = '<option value="">-- اختر بند الاشتراك --</option>';

            const foundType = subTypesData.find(t => t.id == selectedTypeId);
            if (foundType && foundType.details && foundType.details.length > 0) {
                foundType.details.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d.id;
                    opt.textContent = d.name;
                    addDetailSelect.appendChild(opt);
                });
            }
        });
    }

    // ربط النوع بالبند في نوافذ التعديل
    document.querySelectorAll('.edit-type-select').forEach(function (selectElem) {
        selectElem.addEventListener('change', function () {
            const subId = this.getAttribute('data-sub-id');
            const detailSelect = document.getElementById('edit_detail_' + subId);
            if (!detailSelect) return;

            const selectedTypeId = this.value;
            detailSelect.innerHTML = '<option value="">-- اختر بند الاشتراك --</option>';

            const foundType = subTypesData.find(t => t.id == selectedTypeId);
            if (foundType && foundType.details && foundType.details.length > 0) {
                foundType.details.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d.id;
                    opt.textContent = d.name;
                    detailSelect.appendChild(opt);
                });
            }
        });
    });

    // تفعيل الاحتساب الفوري عند فتح نافذة تسجيل حركة وظيفية
    const careerModal = document.getElementById('addCareerMovementModal');
    if (careerModal) {
        careerModal.addEventListener('shown.bs.modal', function () {
            const mvTypeSelect = document.getElementById('career_movement_type');
            if (mvTypeSelect) {
                handleMovementTypeChange(mvTypeSelect.value);
            }
        });
    }

    // تفعيل الاحتساب الفوري عند فتح نافذة تسجيل إجازة بدون مرتب
    const unpaidModal = document.getElementById('addMemberUnpaidLeaveModal');
    if (unpaidModal) {
        unpaidModal.addEventListener('shown.bs.modal', function () {
            recalcMemberLeave(false);
        });
    }

    // التنقل بين خلايا المصفوفة بالأسهم ومفتاح Enter
    document.addEventListener('keydown', function(e) {
        const active = document.activeElement;
        if (!active || !active.classList.contains('matrix-cell-input')) return;
        
        const currentMonth = parseInt(active.getAttribute('data-month'));
        const currentDetail = parseInt(active.getAttribute('data-detail'));
        
        if (e.key === 'ArrowDown' || e.key === 'Enter') {
            e.preventDefault();
            const nextMonth = currentMonth < 12 ? currentMonth + 1 : 1;
            const target = document.querySelector(`.matrix-cell-input[data-month="${nextMonth}"][data-detail="${currentDetail}"]`);
            if (target) {
                target.focus();
                target.select();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            const prevMonth = currentMonth > 1 ? currentMonth - 1 : 12;
            const target = document.querySelector(`.matrix-cell-input[data-month="${prevMonth}"][data-detail="${currentDetail}"]`);
            if (target) {
                target.focus();
                target.select();
            }
        }
    });
});

// =========================================================================
// منظومة إدارة وحماية مصفوفة الاشتراكات الذكية (Safe Read-Only & Mode-Based Architecture)
// =========================================================================
let hasUnsavedChanges = false;
let isFullYearEditActive = false;
const activeEditMonths = new Set();

// P0-5a: أُلغي التفعيل التلقائي لوضع التعديل عند تحميل سنة فارغة.
// المصفوفة تفتح دائماً للقراءة فقط، ولا يُفعَّل التعديل إلا بضغط المستخدم الصريح على زر التعديل.

// منع المفاتيح غير الرقمية والرموز السالبة وعلامة e
function preventInvalidNumberKeys(e) {
    if (['-', '+', 'e', 'E'].includes(e.key)) {
        e.preventDefault();
        return false;
    }
}

let matrixToastTimer = null;

// إشعار توست سريع للتنبيهات
function showMatrixToast(msg, isSuccess = true) {
    const alertBox = document.getElementById('matrixToastAlert');
    const msgBox = document.getElementById('matrixToastMsg');
    if (!alertBox || !msgBox) {
        if (!isSuccess) alert(msg);
        return;
    }

    msgBox.textContent = msg;
    alertBox.className = 'alert alert-dismissible fade show py-2 px-4 fw-bold shadow-lg position-fixed top-0 start-50 translate-middle-x mt-3 ' + (isSuccess ? 'alert-success' : 'alert-danger');
    alertBox.classList.remove('d-none');

    if (matrixToastTimer) clearTimeout(matrixToastTimer);
    matrixToastTimer = setTimeout(() => {
        alertBox.classList.add('d-none');
    }, isSuccess ? 4500 : 9000);
}

// تبديل حالة السداد لصف الشهر عبر نموذج مستقل خارج #fullYearMatrixForm
function toggleMatrixMonthPayment(actionUrl, isPaid, redirectUrl) {
    const confirmMsg = isPaid
        ? 'هل أنت متأكد من إلغاء سداد هذا الاشتراك وعكس القيد؟'
        : 'هل أنت متأكد من تسجيل سداد هذا الاشتراك وإثبات القيد؟';
    if (!confirm(confirmMsg)) {
        return;
    }
    const form = document.getElementById('matrixRowToggleForm');
    const redirectInput = document.getElementById('matrixRowToggleRedirect');
    if (form && redirectInput) {
        form.setAttribute('action', actionUrl);
        redirectInput.value = redirectUrl;
        form.submit();
    }
}

// سداد كافة البنود المستحقة لشهر محدد مع إصدار سندات القبض وترحيل القيود المحاسبية
function payMatrixMonthPending(actionUrl, monthNum, yearNum, formattedUnpaid, monthName, redirectUrl) {
    const confirmMsg = `تأكيد سداد وترحيل كافة البنود المستحقة لشهر (${monthName} / ${yearNum}) بإجمالي (${formattedUnpaid} ج.م)؟\nسيقوم النظام تلقائياً بإصدار سند القبض وترحيل القيد المحاسبي المزدوج في اليومية العامة.`;
    if (!confirm(confirmMsg)) {
        return;
    }
    const form = document.getElementById('matrixRowPayMonthForm');
    const mInput = document.getElementById('matrixRowPayMonth');
    const yInput = document.getElementById('matrixRowPayYear');
    const rInput = document.getElementById('matrixRowPayRedirect');
    if (form && mInput && yInput && rInput) {
        form.setAttribute('action', actionUrl);
        mInput.value = monthNum;
        yInput.value = yearNum;
        rInput.value = redirectUrl;
        form.submit();
    }
}

// تحسين استجابة زر السجل الزمني المسطح وإبراز حالته
document.addEventListener('DOMContentLoaded', function () {
    const flatCollapse = document.getElementById('flatSubscriptionsCollapse');
    const flatBtn = document.getElementById('btnFlatSubscriptionsCollapse');
    if (flatCollapse && flatBtn) {
        flatCollapse.addEventListener('shown.bs.collapse', function () {
            flatBtn.classList.remove('btn-outline-secondary');
            flatBtn.classList.add('btn-secondary', 'text-white');
            flatCollapse.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
        flatCollapse.addEventListener('hidden.bs.collapse', function () {
            flatBtn.classList.remove('btn-secondary', 'text-white');
            flatBtn.classList.add('btn-outline-secondary');
        });
    }
});

// 1. تفعيل وضع التعديل لكامل شهور السنة دفعة واحدة
function enableFullYearEditMode(silent = false) {
    isFullYearEditActive = true;

    // إظهار شريط التحذير والأزرار العلوية وشريط الحفظ السفلي الموحد
    document.getElementById('matrixEditModeBanner')?.classList.remove('d-none');
    document.getElementById('matrixBottomSaveBar')?.classList.remove('d-none');
    document.getElementById('btnEnableEditFullYear')?.classList.add('d-none');
    document.getElementById('badgeViewOnlyMode')?.classList.add('d-none');
    document.getElementById('btnSaveFullYear')?.classList.remove('d-none');
    document.getElementById('btnCancelFullYear')?.classList.remove('d-none');

    // تفعيل كافة الشهور من 1 إلى 12
    for (let m = 1; m <= 12; m++) {
        activeEditMonths.add(m);
        activateMonthUI(m);
    }

    if (!silent) {
        showMatrixToast('تم تنشيط وضع الإدخال لكامل شهور السنة. أدخل المبالغ ثم اضغط زر الحفظ الموحد.', true);
    }
}

// 2. إلغاء وضع التعديل السنوي والتراجع عن أي تغييرات غير محفوظة
function cancelFullYearEditMode() {
    if (hasUnsavedChanges) {
        if (!confirm('هل أنت متأكد من إلغاء التعديلات والتراجع عن كافة التغييرات المدخلة لكامل السنة؟')) {
            return;
        }
    }

    // استرجاع القيم الأصلية لكافة الشهور
    for (let m = 1; m <= 12; m++) {
        revertMonthUI(m);
    }

    activeEditMonths.clear();
    isFullYearEditActive = false;
    hasUnsavedChanges = false;

    // إعادة ضبط الأزرار والشريط العلوي والسفلي
    document.getElementById('matrixEditModeBanner')?.classList.add('d-none');
    document.getElementById('matrixBottomSaveBar')?.classList.add('d-none');
    document.getElementById('btnEnableEditFullYear')?.classList.remove('d-none');
    document.getElementById('badgeViewOnlyMode')?.classList.remove('d-none');
    document.getElementById('btnSaveFullYear')?.classList.add('d-none');
    document.getElementById('btnCancelFullYear')?.classList.add('d-none');

    recalcAllTotalsFromDOM();
    showMatrixToast('تم التراجع وإلغاء وضع التعديل والعودة لوضع العرض الآمن المحمي.', true);
}

// 3. تفعيل وضع التعديل لشهر محدد فقط
function enableMonthEditMode(m) {
    activeEditMonths.add(m);
    activateMonthUI(m);
    
    const row = document.getElementById(`matrixRow_${m}`);
    if (row) {
        row.classList.add('table-warning', 'bg-warning-subtle', 'bg-opacity-25');
    }
    
    // تبديل أزرار الصف
    document.getElementById(`btnEditRow_${m}`)?.classList.add('d-none');
    document.getElementById(`btnSaveRow_${m}`)?.classList.remove('d-none');
    document.getElementById(`btnCancelRow_${m}`)?.classList.remove('d-none');
}

// 4. إلغاء وتراجع عن تعديل شهر محدد فقط
function cancelMonthEditMode(m, skipConfirm = false) {
    const rowInputs = document.querySelectorAll(`input[name^="months[${m}][items]"]`);
    let monthChanged = false;
    rowInputs.forEach(inp => {
        if (inp.value !== (inp.getAttribute('data-original') ?? '')) {
            monthChanged = true;
        }
    });

    if (!skipConfirm && monthChanged) {
        if (!confirm(`هل أنت متأكد من التراجع عن تعديلات شهر ${m} والعودة للقيم المسجلة مسبقاً؟`)) {
            return;
        }
    }
    
    revertMonthUI(m);
    activeEditMonths.delete(m);
    
    const row = document.getElementById(`matrixRow_${m}`);
    if (row) {
        row.classList.remove('table-warning', 'bg-warning-subtle', 'bg-opacity-25');
    }
    
    // استعادة أزرار الصف
    document.getElementById(`btnEditRow_${m}`)?.classList.remove('d-none');
    document.getElementById(`btnSaveRow_${m}`)?.classList.add('d-none');
    document.getElementById(`btnCancelRow_${m}`)?.classList.add('d-none');
    
    checkGlobalUnsavedChanges();
    recalcAllTotalsFromDOM();
}

// تفعيل عناصر واجهة المستخدم لشهر محدد
function activateMonthUI(m) {
    const rowViews = document.querySelectorAll(`#matrixRow_${m} .matrix-cell-view`);
    rowViews.forEach(v => v.classList.add('d-none'));
    
    const rowInputs = document.querySelectorAll(`#matrixRow_${m} .matrix-cell-input`);
    rowInputs.forEach(inp => {
        inp.classList.remove('d-none');
        inp.disabled = false;
    });
    
    const isPaidSwitch = document.getElementById(`isPaid_${m}`);
    if (isPaidSwitch) {
        isPaidSwitch.disabled = false;
        isPaidSwitch.style.cursor = 'pointer';
    }
}

// إعادة عناصر واجهة المستخدم لشهر محدد لوضع العرض واسترجاع القيم الأصلية
function revertMonthUI(m) {
    const rowInputs = document.querySelectorAll(`#matrixRow_${m} .matrix-cell-input`);
    rowInputs.forEach(inp => {
        const orig = inp.getAttribute('data-original') || '';
        inp.value = orig;
        inp.classList.remove('border-primary', 'bg-warning-subtle', 'border-success');
        inp.classList.add('d-none');
        inp.disabled = true;
        
        // تحديث نص العرض
        const detId = inp.getAttribute('data-detail');
        const viewSpan = document.getElementById(`view_${m}_${detId}`);
        if (viewSpan) {
            viewSpan.textContent = orig !== '' && parseFloat(orig) > 0 ? parseFloat(orig).toFixed(2) : '-';
            viewSpan.classList.remove('d-none');
        }
    });
    
    const isPaidSwitch = document.getElementById(`isPaid_${m}`);
    if (isPaidSwitch) {
        isPaidSwitch.disabled = true;
        isPaidSwitch.style.cursor = 'not-allowed';
    }
}

// مراقبة تعديل أي خلية رقمية
function onMatrixCellChange(input, month, detailId) {
    hasUnsavedChanges = true;
    input.classList.add('border-primary', 'bg-warning-subtle');
    
    // إعادة احتساب إجمالي الشهر (الصف)
    let rowTotal = 0;
    const rowInputs = document.querySelectorAll(`input[name^="months[${month}][items]"]`);
    rowInputs.forEach(inp => {
        const val = parseFloat(inp.value);
        if (!isNaN(val) && val > 0) {
            rowTotal += val;
        }
    });
    
    const rowTotalSpan = document.getElementById(`rowTotalVal_${month}`);
    if (rowTotalSpan) {
        rowTotalSpan.textContent = rowTotal.toFixed(2);
    }
    
    // تحديث حالة الشهر المقترحة
    const isPaidCheck = document.getElementById(`isPaid_${month}`);
    const badgeStatus = document.getElementById(`badgeStatus_${month}`);
    if (badgeStatus) {
        if (isPaidCheck && isPaidCheck.checked) {
            badgeStatus.textContent = 'مسدد';
            badgeStatus.className = 'badge bg-success px-1 py-0';
        } else if (rowTotal > 0) {
            badgeStatus.textContent = 'مستحق';
            badgeStatus.className = 'badge bg-danger px-1 py-0';
        } else {
            badgeStatus.textContent = 'فارغ';
            badgeStatus.className = 'badge bg-light text-muted border px-1 py-0';
        }
    }
    
    // تحديث إجمالي العمود للبند
    let colTotal = 0;
    const colInputs = document.querySelectorAll(`.matrix-cell-input[data-detail="${detailId}"]`);
    colInputs.forEach(inp => {
        const val = parseFloat(inp.value);
        if (!isNaN(val) && val > 0) {
            colTotal += val;
        }
    });
    const colTotalCell = document.getElementById(`colTotal_${detailId}`);
    if (colTotalCell) {
        colTotalCell.textContent = colTotal.toFixed(2);
    }
    
    // تحديث إجمالي السنة بالكامل
    recalcAllTotalsFromDOM();
}

// إعادة احتساب كافة الإجماليات من شجرة الـ DOM
function recalcAllTotalsFromDOM() {
    let yearTotal = 0;
    const allInputs = document.querySelectorAll('.matrix-cell-input');
    allInputs.forEach(inp => {
        const val = parseFloat(inp.value);
        if (!isNaN(val) && val > 0) {
            yearTotal += val;
        }
    });
    
    const yearTotalCell = document.getElementById('yearTotalCell');
    if (yearTotalCell) {
        yearTotalCell.textContent = yearTotal.toFixed(2) + ' ج.م';
    }
    const statYearTotalAmount = document.getElementById('statYearTotalAmount');
    if (statYearTotalAmount) {
        statYearTotalAmount.textContent = yearTotal.toFixed(2) + ' ج.م';
    }
}

function checkGlobalUnsavedChanges() {
    let changed = false;
    const allInputs = document.querySelectorAll('.matrix-cell-input');
    allInputs.forEach(inp => {
        if (inp.value !== inp.getAttribute('data-original')) {
            changed = true;
        }
    });
    hasUnsavedChanges = changed;
}

// 5. حفظ اشتراكات شهر محدد بالـ AJAX
function saveMatrixSingleMonth(m) {
    const rowInputs = document.querySelectorAll(`input[name^="months[${m}][items]"]`);
    const isPaidBefore = document.getElementById(`badgeStatus_${m}`)?.textContent.includes('مسدد');
    let paidCellModified = false;

    rowInputs.forEach(inp => {
        const origRaw = inp.getAttribute('data-original') || '';
        const origNum = origRaw !== '' ? parseFloat(origRaw).toFixed(2) : '';
        const curNum = (inp.value !== '' && !isNaN(parseFloat(inp.value)) && parseFloat(inp.value) > 0)
            ? parseFloat(inp.value).toFixed(2)
            : '';
        if (inp.classList.contains('is-paid') && origNum !== curNum) {
            paidCellModified = true;
        }
    });

    if (paidCellModified) {
        if (!confirm(`تنبيه محاسبي: القيم المسددة في شهر ${m} مقيدة بدفتر اليومية العامة. هل تؤكد إرسال التعديل؟ (سيتم رفض تعديل أي بند مسدد ومقيد دفترياً إلا بعد إلغاء سداده وعكس القيد أولاً).`)) {
            return;
        }
    } else if (isPaidBefore) {
        if (!confirm(`تنبيه هام: اشتراكات شهر ${m} تحتوي على بنود مسددة ومثبتة محاسبياً. سيتم حفظ البنود المضافة أو غير المسددة دون المساس بالبنود المسددة. هل تؤكد الحفظ؟`)) {
            return;
        }
    }

    const saveBtn = document.getElementById(`btnSaveRow_${m}`);
    const saveIcon = document.getElementById(`saveIcon_${m}`);
    if (saveIcon) saveIcon.className = 'fas fa-spinner fa-spin';
    if (saveBtn) saveBtn.disabled = true;

    const token = document.querySelector('#fullYearMatrixForm input[name="_token"]')?.value
        || document.querySelector('input[name="_token"]')?.value
        || document.querySelector('meta[name="csrf-token"]')?.content
        || '';
    const deductionDate = document.querySelector(`input[name="months[${m}][deduction_date]"]`)?.value || '';
    const isPaid = document.getElementById(`isPaid_${m}`)?.checked ? 1 : 0;

    const formData = new FormData();
    formData.append('_token', token);
    formData.append('month', m);
    formData.append('year', '{{ $smartGridYear }}');
    formData.append('deduction_date', deductionDate);
    formData.append('is_paid', isPaid);

    rowInputs.forEach(inp => {
        const detId = inp.getAttribute('data-detail');
        if (detId) {
            formData.append(`items[${detId}][amount]`, inp.value);
        }
    });

    fetch('{{ route("subscriptions.save_member_month", $member->id) }}', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(async res => {
        let data = {};
        try {
            data = await res.json();
        } catch (e) {}

        if (!res.ok || data.success === false) {
            let errMsg = data.error || data.message || `تعذر حفظ اشتراكات شهر ${m} (رمز ${res.status}).`;
            if (data.errors) {
                const firstErr = Object.values(data.errors).flat()[0];
                if (firstErr) errMsg = firstErr;
            }
            throw new Error(errMsg);
        }

        return data;
    })
    .then(data => {
        if (saveIcon) saveIcon.className = 'fas fa-save';
        if (saveBtn) saveBtn.disabled = false;

        const paidDetailIds = Array.isArray(data.paid_detail_ids) ? data.paid_detail_ids.map(Number) : [];

        // تحديث القيم الأصلية ونصوص العرض وحالات البنود بمطابقة تامة لتجنب أي تحذير تراجع وهمي
        rowInputs.forEach(inp => {
            const num = parseFloat(inp.value);
            const newVal = (inp.value !== '' && !isNaN(num) && num > 0) ? num.toFixed(2) : '';
            inp.value = newVal;
            inp.setAttribute('data-original', newVal);
            inp.classList.remove('border-primary', 'bg-warning-subtle', 'is-paid', 'is-unpaid');

            const detId = parseInt(inp.getAttribute('data-detail'), 10);
            const isDetPaid = paidDetailIds.includes(detId);
            const viewSpan = document.getElementById(`view_${m}_${detId}`);
            const cellTd = document.getElementById(`cell_${m}_${detId}`);

            if (newVal !== '') {
                inp.classList.add(isDetPaid ? 'is-paid' : 'is-unpaid');
            }

            if (viewSpan) {
                viewSpan.textContent = newVal !== '' ? newVal : '-';
                viewSpan.classList.remove('text-success', 'text-primary', 'text-muted');
                viewSpan.classList.add(newVal !== '' ? (isDetPaid ? 'text-success' : 'text-primary') : 'text-muted');
            }

            if (cellTd) {
                cellTd.classList.remove('bg-success-subtle', 'bg-warning-subtle', 'bg-opacity-10');
                if (newVal !== '') {
                    cellTd.classList.add(isDetPaid ? 'bg-success-subtle' : 'bg-warning-subtle', 'bg-opacity-10');
                }
            }
        });

        const badgeStatus = document.getElementById(`badgeStatus_${m}`);
        const isPaidCheckbox = document.getElementById(`isPaid_${m}`);
        if (badgeStatus && data.month_status) {
            if (data.month_status === 'paid') {
                badgeStatus.textContent = 'مسدد';
                badgeStatus.className = 'badge bg-success px-1 py-0';
                if (isPaidCheckbox) isPaidCheckbox.checked = true;
            } else if (data.month_status === 'partial') {
                badgeStatus.textContent = 'جزئي';
                badgeStatus.className = 'badge bg-warning text-dark px-1 py-0';
                if (isPaidCheckbox) isPaidCheckbox.checked = false;
            } else if (data.month_status === 'unpaid') {
                badgeStatus.textContent = 'مستحق';
                badgeStatus.className = 'badge bg-danger px-1 py-0';
                if (isPaidCheckbox) isPaidCheckbox.checked = false;
            } else {
                badgeStatus.textContent = 'فارغ';
                badgeStatus.className = 'badge bg-light text-muted border px-1 py-0';
                if (isPaidCheckbox) isPaidCheckbox.checked = false;
            }
        }

        // تحديث زر السداد السريع بالصف فور الحفظ لإظهار زر سداد المستحق دون انتظار إعادة التحميل
        const paySlot = document.getElementById(`payActionSlot_${m}`);
        if (paySlot && typeof data.unpaid_amount === 'number') {
            if (data.unpaid_amount > 0) {
                const formatted = data.unpaid_amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const payUrl = '{{ route("subscriptions.pay_member_month", $member->id) }}';
                const backUrl = '{{ route("members.statement", ["id" => $member->id, "year" => $smartGridYear]) }}#tab-subscriptions';
                paySlot.innerHTML = `<button type="button" class="btn btn-sm btn-success fw-bold px-2 py-0 shadow-xs" style="font-size: 0.7rem;" title="سداد المستحق (${formatted} ج.م) وإصدار سند القبض والقيد المحاسبي" onclick="payMatrixMonthPending('${payUrl}', ${m}, {{ $smartGridYear }}, '${formatted}', 'شهر ${m}', '${backUrl}')"><i class="fas fa-check me-1"></i> سداد (${formatted})</button>`;
            } else if (paidDetailIds.length === 0) {
                paySlot.innerHTML = '';
            }
        }

        // إغلاق وضع التعديل لهذا الشهر دون تنبيه التراجع
        cancelMonthEditMode(m, true);

        showMatrixToast(data.message || `تم حفظ اشتراكات شهر ${m} بنجاح!`, true);
        checkGlobalUnsavedChanges();
    })
    .catch(err => {
        console.error(err);
        if (saveIcon) saveIcon.className = 'fas fa-exclamation-triangle';
        if (saveBtn) saveBtn.disabled = false;
        showMatrixToast(err.message || `حدث خطأ أثناء حفظ شهر ${m}. يرجى المحاولة ثانية.`, false);
        setTimeout(() => {
            if (saveIcon) saveIcon.className = 'fas fa-save';
        }, 2500);
    });
}

// 6. حفظ كامل السنة دفعة واحدة (زر حفظ موحد)
function saveFullYearMatrix() {
    if (!isFullYearEditActive) {
        enableFullYearEditMode();
        return;
    }

    const form = document.getElementById('fullYearMatrixForm');
    if (!form) return;

    if (!confirm('تأكيد حفظ وتثبيت كافة اشتراكات سنة {{ $smartGridYear }} للعضو دفعة واحدة؟')) {
        return;
    }

    ['btnSaveFullYear', 'btnSaveFullYearBottom'].forEach(id => {
        const b = document.getElementById(id);
        if (b) {
            b.disabled = true;
            b.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> جاري الحفظ والمعالجة...';
        }
    });

    hasUnsavedChanges = false;
    form.submit();
}

// 7. اعتراض مغادرة الصفحة عند وجود تعديلات غير محفوظة
window.addEventListener('beforeunload', function (e) {
    if (hasUnsavedChanges) {
        e.preventDefault();
        e.returnValue = 'لديك تعديلات غير محفوظة على مصفوفة الاشتراكات!';
        return e.returnValue;
    }
});

// اعتراض النقر على الروابط والتبويبات
document.querySelectorAll('.custom-statement-nav .nav-link, a[href*="members/statement"]').forEach(el => {
    el.addEventListener('click', function(e) {
        if (hasUnsavedChanges) {
            if (!confirm('تنبيه: لديك تعديلات غير محفوظة على مصفوفة الاشتراكات! هل أنت متأكد من مغادرة الصفحة وتجاهل التعديلات؟')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
            hasUnsavedChanges = false;
        }
    });
});
</script>


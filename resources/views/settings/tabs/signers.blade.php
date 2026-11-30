        <div class="tab-pane fade {{ $activeTab === 'signers' ? 'show active' : '' }}" id="signers">
            <div class="card shadow-sm border-0 mb-4 text-center p-5 bg-light rounded-4">
                <div class="mb-3">
                    <span class="badge bg-primary-subtle text-primary p-3 rounded-circle fs-3">
                        <i class="fas fa-file-signature"></i>
                    </span>
                </div>
                <h4 class="fw-bold text-dark">تم توحيد وإطلاق مركز إدارة التوقيعات المعتمدة المستقل</h4>
                <p class="text-muted mx-auto mb-4" style="max-width: 650px;">
                    حرصاً على ضبط الحوكمة وتفادي تكرار إدخال البيانات في أكثر من موضع، تم تخصيص قسم متكامل لإدارة التوقيعات الرسمية وتوزيعها آلياً حسب اختصاصات العمل (المزايا التأمينية، القروض والسلف، الاشتراكات الشهرية، الميزانية والقوائم المالية، وسندات الخزينة).
                </p>
                <div>
                    <a href="{{ route('settings.signatures.index') }}" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
                        <i class="fas fa-external-link-alt me-2"></i> الانتقال إلى مركز التوقيعات الرسمية الموحد
                    </a>
                </div>
            </div>
        </div>

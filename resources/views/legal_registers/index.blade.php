@extends('layouts.app')

@section('content')
<div class="text-center mb-5">
    <h2 class="fw-bold" style="color: var(--forest-deep);">⚖️ السجلات القانونية للصندوق</h2>
    <p class="text-muted">السجلات العشرة الإلزامية المعتمدة لتقديمها للجهات الرقابية طبقاً لنص المادة (23) من اللائحة</p>
</div>

<div class="row g-4">
    <!-- 1. سجل العضوية -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">1. سجل العضوية</h5>
                <p class="card-text text-muted small mb-3">سجل تفصيلي ببيانات الأعضاء المشتركين والمؤسسين.</p>
                <span class="badge bg-light text-primary border mb-3">{{ number_format($stats['members_count'] ?? 0) }} عضو مسجل</span>
                <a href="{{ route('members.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 2. سجل المحاضر -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">2. سجل المحاضر</h5>
                <p class="card-text text-muted small mb-3">محاضر جلسات مجلس الإدارة والجمعية العمومية.</p>
                <!-- مربوط مؤقتاً بأعضاء المجلس حتى نبرمج جدول المحاضر -->
                <span class="badge bg-light text-primary border mb-3">{{ number_format($stats['meeting_minutes_count'] ?? 0) }} محضر معتمد</span>
                <a href="{{ route('meeting-minutes.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 3. سجل الأموال (الاستثمارات) -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">3. سجل الأموال</h5>
                <p class="card-text text-muted small mb-3">سجل الأموال المملوكة للصندوق وقنوات الاستثمار وتغيراتها.</p>
                <span class="badge bg-light text-primary border mb-3">{{ number_format($stats['investments_count'] ?? 0) }} وعاء استثماري</span>
                <a href="{{ route('investments.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 4. سجل الإيرادات -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">4. سجل الإيرادات</h5>
                <p class="card-text text-muted small mb-3">حصر الإيرادات المحققة والواردة للصندوق.</p>
                <!-- مربوط بمركز التقارير المالية حالياً -->
                <a href="{{ route('reports.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 5. سجل الاشتراكات -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">5. سجل الاشتراكات</h5>
                <p class="card-text text-muted small mb-3">حصيلة اشتراكات الأعضاء الدورية المسددة.</p>
                <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 6. سجل المطالبات (المزايا) -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">6. سجل المطالبات</h5>
                <p class="card-text text-muted small mb-3">مطالبات الأعضاء والتعويضات والمزايا المنصرفة.</p>
                <span class="badge bg-light text-primary border mb-3">{{ number_format($stats['claims_count'] ?? 0) }} مطالبة مسجلة</span>
                <a href="{{ route('benefits.claims.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 7. سجل المصروفات -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">7. سجل المصروفات</h5>
                <p class="card-text text-muted small mb-3">المصروفات الإدارية والعمومية وتفصيلاتها.</p>
                <!-- مربوط بمركز التقارير المالية حالياً -->
                <a href="{{ route('reports.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 8. سجل القروض -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">8. سجل القروض</h5>
                <p class="card-text text-muted small mb-3">سجل تفصيلي بالقروض الممنوحة للأعضاء وأقساطها.</p>
                <span class="badge bg-light text-primary border mb-3">{{ number_format($stats['active_loans_count'] ?? 0) }} قرض نشط</span>
                <a href="{{ route('loans.approvals') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 9. سجل الشكاوى -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">9. سجل الشكاوى</h5>
                <p class="card-text text-muted small mb-3">شكاوى وتظلمات الأعضاء والإجراءات المتخذة حيالها.</p>
                <span class="badge bg-light text-primary border mb-3">{{ number_format($stats['complaints_count'] ?? 0) }} شكوى مسجلة</span>
                <a href="{{ route('complaints.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>

    <!-- 10. سجل الدعاوى -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0">
            <div class="card-body text-center">
                <h5 class="card-title fw-bold text-primary">10. سجل الدعاوى</h5>
                <p class="card-text text-muted small mb-3">الدعاوى القضائية المتداولة من أو ضد الصندوق.</p>
                <span class="badge bg-light text-primary border mb-3">{{ number_format($stats['lawsuits_count'] ?? 0) }} دعوى ({{ $stats['active_lawsuits_count'] ?? 0 }} متداولة)</span>
                <a href="{{ route('lawsuits.index') }}" class="btn btn-outline-primary btn-sm w-100 fw-bold">عرض السجل</a>
            </div>
        </div>
    </div>
</div>

<!-- سجلات الحوكمة والإدارة التاريخية -->
<div class="text-center mt-5 mb-4 pt-3 border-top">
    <h3 class="fw-bold" style="color: var(--forest-deep);">🏛️ سجلات الحوكمة والتنظيم الإداري</h3>
    <p class="text-muted">السجلات التاريخية والتوثيقية للقيادة والإدارة التنفيذية بالصندوق منذ التأسيس عام 1994</p>
</div>

<div class="row g-4 mb-4">
    <!-- سجل أعضاء مجلس الإدارة -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 border-top border-4 border-primary">
            <div class="card-body text-center p-4">
                <div class="display-6 mb-2">👔</div>
                <h5 class="card-title fw-bold text-dark">سجل أعضاء مجلس الإدارة</h5>
                <p class="card-text text-muted small mb-3">السجل التاريخي لجميع أعضاء مجلس الإدارة، المناصب، الصلاحيات، والمدد منذ التأسيس وحتى تاريخه.</p>
                <a href="{{ route('board-members.index') }}" class="btn btn-primary btn-sm w-100 fw-bold shadow-sm">
                    <i class="fas fa-users-cog me-1"></i> فتح السجل التاريخي
                </a>
            </div>
        </div>
    </div>

    <!-- سجل القائمين على إدارة الصندوق -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 border-top border-4 border-success">
            <div class="card-body text-center p-4">
                <div class="display-6 mb-2">💼</div>
                <h5 class="card-title fw-bold text-dark">سجل القائمين على إدارة الصندوق</h5>
                <p class="card-text text-muted small mb-3">السجل التاريخي للجهاز التنفيذي والإداري والمالي القائم على إدارة الصندوق وطبيعة التكليف والمسؤوليات.</p>
                <a href="{{ route('fund-operators.index') }}" class="btn btn-success btn-sm w-100 fw-bold shadow-sm">
                    <i class="fas fa-id-card-alt me-1"></i> فتح السجل التاريخي
                </a>
            </div>
        </div>
    </div>

    <!-- سجل محاضر الاجتماعات والجمعيات -->
    <div class="col-md-4">
        <div class="card h-100 shadow-sm border-0 border-top border-4 border-dark">
            <div class="card-body text-center p-4">
                <div class="display-6 mb-2">🏛️</div>
                <h5 class="card-title fw-bold text-dark">محاضر المجلس والجمعية العمومية</h5>
                <p class="card-text text-muted small mb-3">التوثيق القانوني والرسمي للجلسات والقرارات والتوصيات والنصاب طبقاً للائحة الصندوق المعتمدة.</p>
                <a href="{{ route('meeting-minutes.index') }}" class="btn btn-dark btn-sm w-100 fw-bold shadow-sm">
                    <i class="fas fa-file-signature me-1"></i> فتح سجل المحاضر
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
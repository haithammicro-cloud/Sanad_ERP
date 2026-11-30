@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    
    <!-- الترويسة الرئيسية -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-user-shield text-primary me-2"></i>إدارة المستخدمين ومصفوفة الصلاحيات
            </h4>
            <small class="text-muted">التحكم في أدوار موظفي النظام، تعيين المسؤوليات، ومطابقة الصلاحيات الرقابية</small>
        </div>
        <div class="d-flex gap-2">
            <!-- زر فتح نافذة إضافة مستخدم جديد -->
            <button class="btn btn-sm btn-primary fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-user-plus me-1"></i> إضافة مستخدم جديد
            </button>
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                ← العودة للرئيسية
            </a>
        </div>
    </div>

    @if(session('success')) 
        <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">{{ session('success') }}</div> 
    @endif

    @if(session('error')) 
        <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">{{ session('error') }}</div> 
    @endif

    @if($errors->any())
        <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        
        <!-- القسم الأول: جدول حسابات المستخدمين -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-users me-2"></i> حسابات موظفي النظام</span>
                    <span class="badge bg-primary">{{ count($users) }} مستخدم</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover table-sm mb-0 align-middle" style="font-size: 0.9rem;">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width: 25%;">المستخدم</th>
                                    <th style="width: 30%;">البريد الإلكتروني</th>
                                    <th style="width: 25%;">الدور الوظيفي الحالي</th>
                                    <th style="width: 20%;">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $user)
                                <tr>
                                    <td class="fw-bold text-dark">
                                        <i class="fas fa-user-circle text-primary me-1"></i> {{ $user->name }}
                                    </td>
                                    <td class="font-monospace small">{{ $user->email }}</td>
                                    <td>
                                        @forelse($user->roles as $role)
                                            <span class="badge bg-primary mb-1">{{ $role->display_name }}</span>
                                        @empty
                                            <span class="badge bg-secondary">مستخدم بدون دور</span>
                                        @endforelse
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <!-- زر تعديل الأدوار -->
                                            <button class="btn btn-sm btn-outline-primary fw-bold py-0 px-2" data-bs-toggle="modal" data-bs-target="#userRoleModal{{ $user->id }}" title="تعديل الأدوار">
                                                <i class="fas fa-user-tag me-1"></i> الأدوار
                                            </button>

                                            <!-- زر إعادة تعيين كلمة المرور -->
                                            <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-bold py-0 px-2" data-bs-toggle="modal" data-bs-target="#resetPasswordModal{{ $user->id }}" title="إعادة تعيين كلمة المرور">
                                                <i class="fas fa-key me-1 text-warning"></i> كلمة المرور
                                            </button>

                                            <!-- زر الحذف -->
                                            @if(!auth()->check() || auth()->id() !== $user->id)
                                            <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم نهائياً؟');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="حذف المستخدم">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted fw-bold">
                                        لا يوجد مستخدمين مسجلين حتى الآن. انقر على زر "إضافة مستخدم جديد" أعلاه.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- القسم الثاني: مصفوفة الصلاحيات المعتمدة للأدوار -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-white fw-bold py-2">
                    <i class="fas fa-shield-alt me-1"></i> مصفوفة الصلاحيات حسب الأدوار
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 550px;">
                    <div class="accordion" id="rolesAccordion">
                        @foreach($roles as $role)
                        <div class="accordion-item mb-2 border">
                            <h2 class="accordion-header" id="heading{{ $role->id }}">
                                <button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $role->id }}">
                                    <i class="fas fa-key text-warning me-2"></i> {{ $role->display_name }} ({{ $role->name }})
                                </button>
                            </h2>
                            <div id="collapse{{ $role->id }}" class="accordion-collapse collapse">
                                <div class="accordion-body p-2 bg-light">
                                    <small class="text-muted d-block mb-2">{{ $role->description }}</small>
                                    <div class="d-flex flex-wrap gap-1">
                                        @if($role->name === 'super_admin')
                                            <span class="badge bg-success p-2">كافة صلاحيات النظام غير مقيدة (Super Access)</span>
                                        @else
                                            @forelse($role->permissions as $perm)
                                                <span class="badge bg-white text-dark border p-1" style="font-size: 0.8rem;">
                                                    <i class="fas fa-check text-success me-1"></i> {{ $perm->display_name }}
                                                </span>
                                            @empty
                                                <span class="badge bg-secondary">لا توجد صلاحيات معينة لهذا الدور</span>
                                            @endforelse
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal نافذة إضافة مستخدم جديد -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-end">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold"><i class="fas fa-user-plus me-1"></i> إضافة مستخدم جديد للمنظومة</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">اسم المستخدم الكامل</label>
                        <input type="text" name="name" class="form-control form-control-sm" required placeholder="مثال: أحمد محمد علي">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-dark">البريد الإلكتروني (لتسجيل الدخول)</label>
                        <input type="email" name="email" class="form-control form-control-sm text-start" required placeholder="name@domain.com">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">كلمة المرور</label>
                            <input type="password" name="password" class="form-control form-control-sm" required placeholder="******">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">تأكيد كلمة المرور</label>
                            <input type="password" name="password_confirmation" class="form-control form-control-sm" required placeholder="******">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small text-dark">تحديد الدور الوظيفي</label>
                        @foreach($roles as $role)
                        <div class="form-check mb-1 p-2 border rounded bg-light">
                            <input class="form-check-input ms-2 me-0" type="checkbox" name="roles[]" value="{{ $role->id }}" id="new_role_{{ $role->id }}">
                            <label class="form-check-label fw-bold text-dark me-4" for="new_role_{{ $role->id }}">
                                {{ $role->display_name }}
                            </label>
                            <small class="text-muted d-block me-4">{{ $role->description }}</small>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">حفظ وإنشاء الحساب</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- نوافذ تعديل الأدوار للمستخدمين (بالمستوى الرئيسي) -->
@foreach($users as $user)
<div class="modal fade" id="userRoleModal{{ $user->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-end">
            <form action="{{ route('users.update_roles', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-dark text-white py-2">
                    <h6 class="modal-title fw-bold">تعيين أدوار: {{ $user->name }}</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <p class="small text-muted mb-3">حدد الدور أو الأدوار الممنوحة لهذا المستخدم:</p>
                    
                    @foreach($roles as $role)
                    <div class="form-check mb-2 p-2 border rounded bg-light">
                        <input class="form-check-input ms-2 me-0" type="checkbox" name="roles[]" value="{{ $role->id }}" id="role_{{ $user->id }}_{{ $role->id }}" {{ $user->roles->contains('id', $role->id) ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-dark me-4" for="role_{{ $user->id }}_{{ $role->id }}">
                            {{ $role->display_name }}
                        </label>
                        <div class="small text-muted me-4">{{ $role->description }}</div>
                    </div>
                    @endforeach
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold px-3">حفظ الأدوار</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- نافذة إعادة تعيين كلمة المرور للمستخدم -->
<div class="modal fade" id="resetPasswordModal{{ $user->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-end">
            <form action="{{ route('users.reset_password', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-warning text-dark py-2">
                    <h6 class="modal-title fw-bold">
                        <i class="fas fa-key me-1"></i> إعادة تعيين كلمة المرور: {{ $user->name }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-shield-alt me-1"></i>
                        سيتم تحديث كلمة المرور فقط مع <strong>الحفاظ التام على كامل الأدوار والصلاحيات</strong> الممنوحة للمستخدم دون أي تغيير.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">اسم الحساب / البريد الإلكتروني</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="{{ $user->email }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">كلمة المرور الجديدة <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" required minlength="6" placeholder="أدخل كلمة مرور جديدة (6 خانات كحد أدنى)">
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">تأكيد كلمة المرور <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control form-control-sm" required minlength="6" placeholder="أعد إدخال كلمة المرور للتأكيد">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-bold px-3 text-dark">
                        <i class="fas fa-check me-1"></i> تعيين كلمة المرور الجديدة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection
@php
    $permissionLabels = [
        'view products' => 'عرض الأصناف',
        'create products' => 'إضافة الأصناف',
        'edit products' => 'تعديل الأصناف',
        'delete products' => 'حذف الأصناف',
        'view sales' => 'عرض المبيعات',
        'create sales' => 'إنشاء المبيعات',
        'cancel sales' => 'إلغاء المبيعات',
        'view stock' => 'عرض المخزون',
        'manage stock' => 'إدارة المخزون',
        'view attendance' => 'عرض الحضور والانصراف',
        'manage attendance' => 'إدارة الحضور والانصراف',
        'view reports' => 'عرض التقارير',
        'view suppliers' => 'عرض الموردين',
        'manage suppliers' => 'إدارة الموردين',
        'view purchases' => 'عرض المشتريات',
        'create purchases' => 'إنشاء المشتريات',
        'view categories' => 'عرض الأقسام',
        'manage categories' => 'إدارة الأقسام',
        'view warehouses' => 'عرض المستودعات',
        'manage warehouses' => 'إدارة المستودعات',
        'view distributors' => 'عرض الموزعين',
        'manage distributors' => 'إدارة الموزعين',
        'view transfers' => 'عرض التحويلات',
        'manage transfers' => 'إدارة التحويلات',
        'manage users' => 'إدارة المستخدمين',
        'view dashboard' => 'عرض لوحة التحكم',
    ];
@endphp

<fieldset class="border rounded-3 p-3">
    <legend class="float-none w-auto px-2 fs-6 fw-600 mb-0">صلاحيات الحساب</legend>
    <p class="small text-muted mb-3">الدور للتصنيف فقط ولا يمنح صلاحيات تلقائيًا. حدد صلاحيات هذا الحساب بشكل مستقل؛ وعند التعديل تظهر أيضًا صلاحيات الحساب الحالية. لا يؤثر التعديل على مستخدمين آخرين.</p>
    <div class="row g-2">
        @forelse($permissions as $permission)
        <div class="col-md-6 col-lg-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="permission-{{ $permission->id }}" {{ in_array($permission->name, $selectedPermissions, true) ? 'checked' : '' }}>
                <label class="form-check-label" for="permission-{{ $permission->id }}">{{ $permissionLabels[$permission->name] ?? $permission->name }}</label>
            </div>
        </div>
        @empty
        <div class="col-12 text-muted small">لا توجد صلاحيات متاحة للاختيار.</div>
        @endforelse
    </div>
</fieldset>

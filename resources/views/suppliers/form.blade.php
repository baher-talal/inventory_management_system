<div class="row justify-content-center"><div class="col-lg-8">
<div class="card"><div class="card-body">
    <form method="POST" action="{{ $supplier ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
        @csrf
        @if($supplier) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">اسم المورد *</label><input name="name" class="form-control" value="{{ old('name', $supplier ? $supplier->name : '') }}" required maxlength="255"></div>
            <div class="col-md-6"><label class="form-label">رقم الهاتف</label><input name="phone" class="form-control" value="{{ old('phone', $supplier ? $supplier->phone : '') }}" maxlength="30"></div>
            <div class="col-md-6"><label class="form-label">البريد الإلكتروني</label><input type="email" name="email" class="form-control" value="{{ old('email', $supplier ? $supplier->email : '') }}"></div>
            <div class="col-md-6"><label class="form-label">العنوان</label><input name="address" class="form-control" value="{{ old('address', $supplier ? $supplier->address : '') }}" maxlength="255"></div>
            @if($supplier)
            <div class="col-md-6"><label class="form-label">الحالة</label><select name="is_active" class="form-select"><option value="1" {{ old('is_active', $supplier->is_active) ? 'selected' : '' }}>نشط</option><option value="0" {{ !old('is_active', $supplier->is_active) ? 'selected' : '' }}>غير نشط</option></select></div>
            @endif
            <div class="col-12"><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control" rows="3">{{ old('notes', $supplier ? $supplier->notes : '') }}</textarea></div>
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary">حفظ البيانات</button><a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">إلغاء</a></div>
    </form>
</div></div>
</div></div>

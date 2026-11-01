<div class="row g-3">
    <div class="col-md-6"><label class="form-label">اسم الموزع <span class="text-danger">*</span></label><input name="name" class="form-control" value="{{ old('name', isset($distributor) ? $distributor->name : '') }}" required></div>
    <div class="col-md-6"><label class="form-label">الهاتف</label><input name="phone" class="form-control" value="{{ old('phone', isset($distributor) ? $distributor->phone : '') }}"></div>
    <div class="col-md-6"><label class="form-label">البريد الإلكتروني</label><input type="email" name="email" class="form-control" value="{{ old('email', isset($distributor) ? $distributor->email : '') }}"></div>
    <div class="col-md-6"><label class="form-label">العنوان</label><input name="address" class="form-control" value="{{ old('address', isset($distributor) ? $distributor->address : '') }}"></div>
    <div class="col-12"><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control" rows="3">{{ old('notes', isset($distributor) ? $distributor->notes : '') }}</textarea></div>
    <div class="col-12"><div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" class="form-check-input" id="distributorActive" name="is_active" value="1" {{ old('is_active', isset($distributor) ? $distributor->is_active : true) ? 'checked' : '' }}><label class="form-check-label" for="distributorActive">موزع نشط</label></div></div>
</div>
<div class="d-flex gap-2 mt-4"><button class="btn btn-primary">حفظ</button><a href="{{ route('distributors.index') }}" class="btn btn-outline-secondary">إلغاء</a></div>

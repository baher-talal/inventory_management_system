<div class="mb-3"><label class="form-label">اسم المستودع <span class="text-danger">*</span></label><input name="name" class="form-control" value="{{ old('name', isset($warehouse) ? $warehouse->name : '') }}" required maxlength="255"></div>
<div class="mb-3"><label class="form-label">الموقع</label><input name="location" class="form-control" value="{{ old('location', isset($warehouse) ? $warehouse->location : '') }}" maxlength="255"></div>
<div class="form-check mb-3">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" class="form-check-input" id="warehouseActive" name="is_active" value="1" {{ old('is_active', isset($warehouse) ? $warehouse->is_active : true) ? 'checked' : '' }} {{ isset($warehouse) && $warehouse->is_default ? 'disabled' : '' }}>
    <label class="form-check-label" for="warehouseActive">مستودع نشط</label>
    @if(isset($warehouse) && $warehouse->is_default)<input type="hidden" name="is_active" value="1">@endif
</div>
<div class="d-flex gap-2"><button class="btn btn-primary">حفظ</button><a href="{{ route('warehouses.index') }}" class="btn btn-outline-secondary">إلغاء</a></div>

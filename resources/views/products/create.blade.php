@extends('layouts.app')
@section('title', 'إضافة صنف')
@section('page-title', 'إضافة صنف جديد')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header py-3"><i class="bi bi-plus-circle me-2 text-primary"></i>بيانات الصنف</div>
    <div class="card-body">
        <form method="POST" action="{{ route('products.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-600">اسم الصنف <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">SKU</label>
                    <input type="text" name="sku" class="form-control" value="{{ old('sku') }}" placeholder="يُولَّد تلقائياً">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">الباركود</label>
                    <input type="text" name="barcode" class="form-control" value="{{ old('barcode') }}" maxlength="100" autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600" for="categorySelect">الفئة</label>
                    <div class="input-group">
                    <select id="categorySelect" name="category_id" class="form-select">
                        <option value="">-- اختر فئة --</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @can('create products')
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickCategoryModal" title="إضافة فئة جديدة" aria-label="إضافة فئة جديدة">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                    @endcan
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">وحدة القياس <span class="text-danger">*</span></label>
                    <select name="unit" class="form-select">
                        @foreach(['قطعة','كيلوجرام','لتر','متر','صندوق','كرتونة','دزينة','طقم'] as $u)
                        <option value="{{ $u }}" {{ old('unit') == $u ? 'selected' : '' }}>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">الكمية الافتتاحية <span class="text-danger">*</span></label>
                    <input type="number" name="quantity" class="form-control" value="{{ old('quantity', 0) }}" min="0" required>
                    <div class="form-text text-muted"><i class="bi bi-info-circle me-1"></i>ستُسجَّل كـ<strong>رصيد افتتاحي</strong> في سجل حركة المخزون تلقائياً</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">الحد الأدنى للتنبيه <span class="text-danger">*</span></label>
                    <input type="number" name="min_quantity" class="form-control" value="{{ old('min_quantity', 5) }}" min="0" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">سعر البيع (ج) <span class="text-danger">*</span></label>
                    <input type="number" name="price" class="form-control" value="{{ old('price', 0) }}" min="0" step="0.01" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">سعر التكلفة (ج) <span class="text-danger">*</span></label>
                    <input type="number" name="cost" class="form-control" value="{{ old('cost', 0) }}" min="0" step="0.01" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">وصف (اختياري)</label>
                    <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> حفظ الصنف</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">إلغاء</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>
@include('categories.quick-create')
@endsection

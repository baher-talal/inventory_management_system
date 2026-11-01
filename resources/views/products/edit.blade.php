@extends('layouts.app')
@section('title', 'تعديل صنف')
@section('page-title', 'تعديل الصنف')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header py-3"><i class="bi bi-pencil me-2 text-primary"></i>تعديل: {{ $product->name }}</div>
    <div class="card-body">
        <form method="POST" action="{{ route('products.update', $product) }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-600">اسم الصنف <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">SKU <span class="text-danger">*</span></label>
                    <input type="text" name="sku" class="form-control" value="{{ old('sku', $product->sku) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">الباركود</label>
                    <input type="text" name="barcode" class="form-control" value="{{ old('barcode', $product->barcode) }}" maxlength="100" autocomplete="off">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600" for="categorySelect">الفئة</label>
                    <div class="input-group">
                    <select id="categorySelect" name="category_id" class="form-select">
                        <option value="">-- اختر فئة --</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @canany(['create products', 'edit products'])
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickCategoryModal" title="إضافة فئة جديدة" aria-label="إضافة فئة جديدة">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                    @endcanany
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">وحدة القياس <span class="text-danger">*</span></label>
                    <select name="unit" class="form-select">
                        @foreach(['قطعة','كيلوجرام','لتر','متر','صندوق','كرتونة','دزينة','طقم'] as $u)
                        <option value="{{ $u }}" {{ old('unit', $product->unit) == $u ? 'selected' : '' }}>{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">الكمية الحالية</label>
                    <input type="text" class="form-control bg-light" value="{{ $product->quantity }} {{ $product->unit }}" readonly>
                    <small class="text-muted">لتعديل الكمية استخدم إضافة/تسوية مخزون</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">الحد الأدنى للتنبيه <span class="text-danger">*</span></label>
                    <input type="number" name="min_quantity" class="form-control" value="{{ old('min_quantity', $product->min_quantity) }}" min="0" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">حالة الصنف</label>
                    <select name="is_active" class="form-select">
                        <option value="1" {{ $product->is_active ? 'selected' : '' }}>نشط ✅</option>
                        <option value="0" {{ !$product->is_active ? 'selected' : '' }}>غير نشط</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">سعر البيع (ج) <span class="text-danger">*</span></label>
                    <input type="number" name="price" class="form-control" value="{{ old('price', $product->price) }}" min="0" step="0.01" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">سعر التكلفة (ج) <span class="text-danger">*</span></label>
                    <input type="number" name="cost" class="form-control" value="{{ old('cost', $product->cost) }}" min="0" step="0.01" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">وصف</label>
                    <textarea name="description" class="form-control" rows="2">{{ old('description', $product->description) }}</textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> حفظ التعديلات</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">إلغاء</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>
@include('categories.quick-create')
@endsection

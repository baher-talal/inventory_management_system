@extends('layouts.app')
@section('title', 'الأصناف')
@section('page-title', 'إدارة الأصناف')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="mb-1 fw-700">الأصناف</h5>
        <small class="text-muted">إجمالي: {{ $products->total() }} صنف</small>
    </div>
    @can('create products')
    <a href="{{ route('products.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> إضافة صنف
    </a>
    @endcan
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="بحث بالاسم أو SKU أو باركود..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">كل الفئات</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">كل الحالات</option>
                    <option value="low" {{ request('status') == 'low' ? 'selected' : '' }}>⚠️ تحت الحد الأدنى</option>
                    <option value="out" {{ request('status') == 'out' ? 'selected' : '' }}>❌ نفد المخزون</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary btn-sm flex-grow-1">بحث</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm">✕</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>الصنف</th>
                        <th>SKU</th>
                        <th>الفئة</th>
                        <th>الكمية</th>
                        <th>الحد الأدنى</th>
                        <th>سعر البيع</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($products as $product)
                <tr>
                    <td>
                        <div class="fw-600">{{ $product->name }}</div>
                        @if($product->description)
                        <small class="text-muted">{{ Str::limit($product->description, 40) }}</small>
                        @endif
                    </td>
                    <td><code class="small">{{ $product->sku }}</code>@if($product->barcode)<br><small class="text-muted">{{ $product->barcode }}</small>@endif</td>
                    <td><span class="badge bg-light text-dark">{{ $product->category->name ?? '—' }}</span></td>
                    <td>
                        <span class="fw-700 {{ $product->quantity == 0 ? 'text-danger' : ($product->isLowStock() ? 'text-warning' : 'text-success') }}">
                            {{ number_format($product->quantity) }}
                        </span>
                        <small class="text-muted"> {{ $product->unit }}</small>
                    </td>
                    <td class="text-muted">{{ $product->min_quantity }} {{ $product->unit }}</td>
                    <td class="fw-600">{{ number_format($product->price, 2) }} ج</td>
                    <td>
                        @if($product->quantity == 0)
                            <span class="badge bg-danger">نفد المخزون</span>
                        @elseif($product->isLowStock())
                            <span class="badge bg-warning text-dark">⚠️ تحت الحد</span>
                        @else
                            <span class="badge bg-success">متوفر ✅</span>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-outline-info" title="تفاصيل"><i class="bi bi-eye"></i></a>
                            @can('edit products')
                            <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary" title="تعديل"><i class="bi bi-pencil"></i></a>
                            @endcan
                            @can('delete products')
                            <form action="{{ route('products.destroy', $product) }}" method="POST" onsubmit="return confirm('تأكيد الحذف؟')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>لا توجد أصناف
                </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($products->hasPages())
        <div class="px-3 py-2 border-top">{{ $products->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection

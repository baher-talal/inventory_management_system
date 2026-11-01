@extends('layouts.app')
@section('title', 'تفاصيل الصنف')
@section('page-title', 'تفاصيل الصنف')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center py-4">
                <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px">
                    <i class="bi bi-box-seam text-primary fs-1"></i>
                </div>
                <h5 class="fw-700">{{ $product->name }}</h5>
                <code class="small text-muted">{{ $product->sku }}</code>
                @if($product->barcode)<div><small class="text-muted">باركود: {{ $product->barcode }}</small></div>@endif
                <div class="mt-3">
                    @if($product->quantity == 0)
                        <span class="badge bg-danger fs-6">❌ نفد المخزون</span>
                    @elseif($product->isLowStock())
                        <span class="badge bg-warning text-dark fs-6">⚠️ تحت الحد الأدنى</span>
                    @else
                        <span class="badge bg-success fs-6">✅ متوفر</span>
                    @endif
                </div>
            </div>
            <div class="card-body border-top">
                <table class="table table-sm mb-0">
                    <tr><td class="text-muted">الفئة</td><td class="fw-600">{{ $product->category->name ?? '—' }}</td></tr>
                    <tr><td class="text-muted">الكمية</td><td class="fw-700 text-primary fs-5">{{ $product->quantity }} {{ $product->unit }}</td></tr>
                    <tr><td class="text-muted">الحد الأدنى</td><td>{{ $product->min_quantity }} {{ $product->unit }}</td></tr>
                    <tr><td class="text-muted">سعر البيع</td><td class="fw-600 text-success">{{ number_format($product->price, 2) }} ج</td></tr>
                    <tr><td class="text-muted">سعر التكلفة</td><td>{{ number_format($product->cost, 2) }} ج</td></tr>
                    <tr><td class="text-muted">هامش الربح</td><td class="fw-600 text-info">{{ number_format((($product->price - $product->cost) / max($product->cost,1)) * 100, 1) }}%</td></tr>
                </table>
            </div>
            <div class="card-body border-top">
                <h6 class="fw-600 mb-2">الرصيد حسب المستودع</h6>
                @forelse($warehouses as $warehouse)
                @php $stock = $product->warehouseStocks->firstWhere('warehouse_id', $warehouse->id); @endphp
                <div class="d-flex justify-content-between border-bottom py-1 small">
                    <span>{{ $warehouse->name }}</span><strong>{{ $stock->quantity ?? 0 }} {{ $product->unit }}</strong>
                </div>
                @empty<div class="text-muted small">لا يوجد رصيد مسجل في المستودعات</div>@endforelse
            </div>
            <div class="card-body border-top d-flex gap-2">
                @can('edit products')
                <a href="{{ route('products.edit', $product) }}" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-pencil me-1"></i> تعديل</a>
                @endcan
                @can('manage stock')
                <button class="btn btn-success btn-sm flex-grow-1" data-bs-toggle="modal" data-bs-target="#addStockModal">
                    <i class="bi bi-plus-circle me-1"></i> إضافة مخزون
                </button>
                @endcan
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header py-3 d-flex justify-content-between">
                <span><i class="bi bi-clock-history me-2"></i>سجل الحركات</span>
                <span class="badge bg-secondary">{{ $movements->total() }} حركة</span>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>النوع</th><th>المستودع</th><th>الكمية</th><th>قبل</th><th>بعد</th><th>السبب</th><th>المستخدم</th><th>التاريخ</th></tr></thead>
                    <tbody>
                    @forelse($movements as $mv)
                    <tr>
                        <td><span class="badge bg-{{ $mv->type_color }}">{{ $mv->type_label }}</span></td>
                        <td>{{ $mv->warehouse->name ?? '—' }}@if($mv->relatedWarehouse)<div class="small text-muted">↔ {{ $mv->relatedWarehouse->name }}</div>@endif</td>
                        <td class="fw-700 {{ $mv->type === 'in' ? 'text-success' : 'text-danger' }}">
                            {{ $mv->type === 'in' ? '+' : '-' }}{{ $mv->quantity }}
                        </td>
                        <td class="text-muted">{{ $mv->quantity_before }}</td>
                        <td class="fw-600">{{ $mv->quantity_after }}</td>
                        <td><small>{{ $mv->reason }}</small></td>
                        <td><small>{{ $mv->user->name }}</small></td>
                        <td><small class="text-muted">{{ $mv->created_at->format('d/m/Y H:i') }}</small></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-3 text-muted">لا توجد حركات</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @if($movements->hasPages())
                <div class="px-3 py-2 border-top">{{ $movements->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@can('manage stock')
<div class="modal fade" id="addStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">إضافة مخزون - {{ $product->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form action="{{ route('stock.add') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-600">المستودع <span class="text-danger">*</span></label>
                        <select name="warehouse_id" class="form-select" required>
                            @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" {{ $defaultWarehouse->id == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">الكمية المضافة <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">السبب <span class="text-danger">*</span></label>
                        <select name="reason" class="form-select" required>
                            <option value="شراء">شراء من المورد</option>
                            <option value="مرتجع">مرتجع من عميل</option>
                            <option value="تحويل">تحويل من مخزن آخر</option>
                            <option value="رصيد افتتاحي">رصيد افتتاحي</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">ملاحظات</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i> إضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

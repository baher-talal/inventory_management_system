@extends('layouts.app')
@section('title', 'التسويات')
@section('page-title', 'تسويات المخزون')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">التسويات</h5><small class="text-muted">تسجيل الرصيد الفعلي بعد الجرد لكل مستودع</small></div>
    <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i>حركة المخزون</a>
</div>
@can('manage stock')
<form method="POST" action="{{ route('stock.adjustment') }}" class="card mb-4" id="adjustmentForm">
    @csrf
    <div class="card-header"><i class="bi bi-sliders me-2"></i>تسوية جرد</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">المستودع <span class="text-danger">*</span></label>
                <select name="warehouse_id" id="adjustWarehouse" class="form-select" required>
                    @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" {{ $defaultWarehouse->id == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">الصنف <span class="text-danger">*</span></label>
                <select name="product_id" id="adjustProduct" class="form-select" required>
                    <option value="">اختر صنفًا</option>
                    @foreach($products as $product)
                    <option value="{{ $product->id }}" data-stocks="{{ $product->warehouseStocks->pluck('quantity', 'warehouse_id')->toJson() }}" data-unit="{{ $product->unit }}">{{ $product->name }} ({{ $product->sku }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">الرصيد الفعلي <span class="text-danger">*</span></label>
                <input type="number" name="new_quantity" id="adjustQuantity" class="form-control" min="0" required>
                <div class="form-text" id="adjustCurrent"></div>
            </div>
            <div class="col-12">
                <label class="form-label">سبب التسوية <span class="text-danger">*</span></label>
                <textarea name="notes" class="form-control" rows="2" required placeholder="مثال: جرد دوري"></textarea>
            </div>
        </div>
    </div>
    <div class="card-footer text-end"><button class="btn btn-warning"><i class="bi bi-check-lg me-1"></i>حفظ التسوية</button></div>
</form>
@endcan
<div class="card">
    <div class="card-header">سجل التسويات</div>
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>التاريخ</th><th>الصنف</th><th>المستودع</th><th>قبل</th><th>بعد</th><th>السبب</th><th>المستخدم</th></tr></thead>
        <tbody>
        @forelse($adjustments as $movement)
        <tr>
            <td>{{ $movement->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ $movement->product->name ?? 'صنف محذوف' }}</td>
            <td>{{ $movement->warehouse->name ?? '—' }}</td>
            <td>{{ $movement->quantity_before }}</td><td class="fw-600">{{ $movement->quantity_after }}</td>
            <td>{{ $movement->notes ?: $movement->reason }}</td><td>{{ $movement->user->name ?? '—' }}</td>
        </tr>
        @empty<tr><td colspan="7" class="text-center py-4 text-muted">لا توجد تسويات مسجلة</td></tr>@endforelse
        </tbody>
    </table></div>
    @if($adjustments->hasPages())<div class="card-body border-top">{{ $adjustments->links() }}</div>@endif
</div>
@endsection
@push('scripts')
<script>
(function () {
    var warehouse = document.getElementById('adjustWarehouse');
    var product = document.getElementById('adjustProduct');
    var quantity = document.getElementById('adjustQuantity');
    var current = document.getElementById('adjustCurrent');
    function updateCurrent() {
        var option = product.options[product.selectedIndex];
        if (!option || !option.value) {
            current.textContent = '';
            return;
        }
        var stocks = JSON.parse(option.dataset.stocks || '{}');
        var value = parseInt(stocks[warehouse.value] || 0, 10);
        current.textContent = 'الرصيد الحالي: ' + value + ' ' + (option.dataset.unit || '');
    }
    if (warehouse) warehouse.addEventListener('change', updateCurrent);
    if (product) product.addEventListener('change', updateCurrent);
}());
</script>
@endpush

@extends('layouts.app')
@section('title', 'تحويل جديد')
@section('page-title', 'تحويل مخزون بين المستودعات')
@section('content')
<form method="POST" action="{{ route('transfers.store') }}" id="transferForm">
    @csrf
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">من المستودع <span class="text-danger">*</span></label>
            <select name="from_warehouse_id" id="fromWarehouse" class="form-select" required>
                <option value="">اختر المستودع المصدر</option>
                @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-6"><label class="form-label">إلى المستودع <span class="text-danger">*</span></label>
            <select name="to_warehouse_id" class="form-select" required>
                <option value="">اختر المستودع المستلم</option>
                @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-12"><div class="card"><div class="card-header d-flex justify-content-between align-items-center"><span>الأصناف</span><button type="button" class="btn btn-sm btn-outline-primary" id="addTransferRow"><i class="bi bi-plus-lg me-1"></i>إضافة صنف</button></div>
            <div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>الصنف</th><th>الكمية المتاحة</th><th>الكمية المحولة</th><th></th></tr></thead><tbody id="transferRows"></tbody></table></div>
        </div></div>
        <div class="col-12"><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-arrow-left-right me-1"></i>تأكيد التحويل</button><a href="{{ route('transfers.index') }}" class="btn btn-outline-secondary">إلغاء</a></div>
    </div>
</form>
<template id="transferProductOptions"><option value="">اختر صنفًا</option>@foreach($products as $product)<option value="{{ $product->id }}" data-stocks="{{ $product->warehouseStocks->pluck('quantity', 'warehouse_id')->toJson() }}" data-unit="{{ $product->unit }}">{{ $product->name }} ({{ $product->sku }})</option>@endforeach</template>
@endsection
@push('scripts')
<script>
(function () {
    var rows = document.getElementById('transferRows');
    var index = 0;
    function refreshAvailability(row) {
        var select = row.querySelector('.transfer-product');
        var option = select.options[select.selectedIndex];
        var stocks = option && option.value ? JSON.parse(option.dataset.stocks || '{}') : {};
        var amount = parseInt(stocks[document.getElementById('fromWarehouse').value] || 0, 10);
        row.querySelector('.available').textContent = amount + (option && option.dataset.unit ? ' ' + option.dataset.unit : '');
        var quantity = row.querySelector('.transfer-quantity');
        quantity.max = amount;
        quantity.disabled = amount < 1;
    }
    function addRow() {
        var row = document.createElement('tr');
        row.innerHTML = '<td><select required class="form-select transfer-product" name="items[' + index + '][product_id]">' + document.getElementById('transferProductOptions').innerHTML + '</select></td>' +
            '<td class="available text-muted">—</td><td><input required type="number" min="1" value="1" class="form-control transfer-quantity" name="items[' + index + '][quantity]"></td>' +
            '<td><button type="button" class="btn btn-outline-danger remove-row" aria-label="حذف الصنف"><i class="bi bi-x-lg"></i></button></td>';
        rows.appendChild(row);
        index++;
        refreshAvailability(row);
    }
    document.getElementById('addTransferRow').addEventListener('click', addRow);
    document.getElementById('fromWarehouse').addEventListener('change', function () {
        rows.querySelectorAll('tr').forEach(refreshAvailability);
    });
    rows.addEventListener('change', function (event) {
        if (event.target.classList.contains('transfer-product')) refreshAvailability(event.target.closest('tr'));
    });
    rows.addEventListener('click', function (event) {
        var button = event.target.closest('.remove-row');
        if (button) button.closest('tr').remove();
    });
    addRow();
}());
</script>
@endpush

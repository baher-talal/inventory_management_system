@extends('layouts.app')
@section('title', 'تسجيل توريد')
@section('page-title', 'تسجيل فاتورة توريد')
@section('content')
<form method="POST" action="{{ route('purchases.store') }}" id="purchaseForm">
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3"><div class="card-header">أصناف التوريد</div><div class="card-body">
                <div class="table-responsive"><table class="table align-middle" id="purchaseItems"><thead><tr><th>الصنف</th><th>الكمية</th><th>تكلفة الوحدة</th><th></th></tr></thead><tbody id="purchaseRows"></tbody></table></div>
                <button type="button" class="btn btn-outline-primary btn-sm" id="addPurchaseRow"><i class="bi bi-plus-lg me-1"></i>إضافة صنف</button>
            </div></div>
        </div>
        <div class="col-lg-4"><div class="card"><div class="card-header">بيانات الفاتورة</div><div class="card-body">
            <div class="mb-3"><label class="form-label">المستودع <span class="text-danger">*</span></label><select name="warehouse_id" class="form-select" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" {{ old('warehouse_id', $defaultWarehouse->id) == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label">المورد</label><select name="supplier_id" class="form-select"><option value="">مورد غير محدد</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control" rows="3"></textarea></div>
            <div class="alert alert-info d-flex justify-content-between"><span>الإجمالي التقديري</span><strong id="purchaseTotal">0.00 ج</strong></div>
            <button type="submit" class="btn btn-success w-100" id="savePurchase" disabled>تأكيد التوريد وإضافة المخزون</button>
        </div></div></div>
    </div>
</form>
<template id="productOptions"><option value="">اختر صنفًا</option>@foreach($products as $product)<option value="{{ $product->id }}" data-cost="{{ $product->cost }}">{{ $product->name }} ({{ $product->sku }}) — إجمالي الرصيد {{ $product->quantity }} {{ $product->unit }}</option>@endforeach</template>
@endsection
@push('scripts')
<script>
(function () {
    var rows = document.getElementById('purchaseRows');
    var index = 0;
    function addRow() {
        var row = document.createElement('tr');
        row.innerHTML = '<td><select required class="form-select product-select" name="items[' + index + '][product_id]">' + document.getElementById('productOptions').innerHTML + '</select></td>' +
            '<td><input required type="number" min="1" value="1" class="form-control quantity-input" name="items[' + index + '][quantity]"></td>' +
            '<td><input required type="number" min="0" step="0.01" class="form-control cost-input" name="items[' + index + '][unit_cost]"></td>' +
            '<td><button type="button" class="btn btn-outline-danger remove-row" aria-label="حذف الصنف"><i class="bi bi-x-lg"></i></button></td>';
        rows.appendChild(row);
        index++;
        updateTotal();
    }
    function updateTotal() {
        var total = 0;
        rows.querySelectorAll('tr').forEach(function (row) {
            var quantity = parseInt(row.querySelector('.quantity-input').value, 10) || 0;
            var cost = parseFloat(row.querySelector('.cost-input').value) || 0;
            total += quantity * cost;
        });
        document.getElementById('purchaseTotal').textContent = total.toFixed(2) + ' ج';
        document.getElementById('savePurchase').disabled = rows.children.length === 0;
    }
    document.getElementById('addPurchaseRow').addEventListener('click', addRow);
    rows.addEventListener('change', function (event) {
        if (event.target.classList.contains('product-select')) {
            var cost = event.target.options[event.target.selectedIndex].getAttribute('data-cost');
            event.target.closest('tr').querySelector('.cost-input').value = cost || '';
        }
        updateTotal();
    });
    rows.addEventListener('input', updateTotal);
    rows.addEventListener('click', function (event) {
        var button = event.target.closest('.remove-row');
        if (button) {
            button.closest('tr').remove();
            updateTotal();
        }
    });
    addRow();
}());
</script>
@endpush

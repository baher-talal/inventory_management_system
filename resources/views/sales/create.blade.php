@extends('layouts.app')
@section('title', 'بيع جديد')
@section('page-title', 'تسجيل عملية بيع جديدة')

@section('content')
<form method="POST" action="{{ route('sales.store') }}" id="saleForm">
@csrf
<div class="row g-3">
    {{-- Products Selection --}}
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cart3 me-2 text-primary"></i>الأصناف</span>
                <div class="d-flex flex-column flex-sm-row gap-2" style="max-width:440px">
                    <input type="text" id="barcodeSearch" class="form-control form-control-sm" placeholder="امسح الباركود ثم Enter" autocomplete="off" autofocus>
                    <input type="search" id="productSearch" class="form-control form-control-sm" placeholder="بحث بالاسم أو الكود...">
                </div>
            </div>
            <div class="px-3 pt-2"><small id="barcodeFeedback" class="text-muted" aria-live="polite">يدعم قارئ الباركود الذي يعمل كلوحة مفاتيح</small></div>
            <div class="card-body p-0" style="max-height:340px;overflow-y:auto" id="productsList">
                <table class="table table-hover mb-0">
                    <thead class="table-light sticky-top"><tr><th>الصنف</th><th>متوفر</th><th>السعر</th><th></th></tr></thead>
                    <tbody id="productsTableBody">
                    @foreach($products as $product)
                    <tr class="product-row" data-name="{{ strtolower($product->name) }}" data-sku="{{ strtolower($product->sku) }}" data-barcode="{{ strtolower($product->barcode ?? '') }}" data-stock="{{ $product->warehouseStocks->pluck('quantity', 'warehouse_id')->toJson() }}">
                        <td>
                            <div class="fw-600 small">{{ $product->name }}</div>
                            <code class="text-muted" style="font-size:.7rem">{{ $product->sku }}</code>
                            @if($product->barcode)<small class="text-muted d-block">{{ $product->barcode }}</small>@endif
                        </td>
                        <td>
                            <span class="warehouse-quantity text-success fw-600">
                                {{ $product->warehouseStocks->firstWhere('warehouse_id', $defaultWarehouse->id)->quantity ?? 0 }}
                            </span>
                            <small class="text-muted"> {{ $product->unit }}</small>
                        </td>
                        <td class="fw-600">{{ number_format($product->price, 2) }} ج</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-primary add-to-cart"
                                data-id="{{ $product->id }}"
                                data-name="{{ $product->name }}"
                                data-price="{{ $product->price }}"
                                data-unit="{{ $product->unit }}"
                                data-max="{{ $product->warehouseStocks->firstWhere('warehouse_id', $defaultWarehouse->id)->quantity ?? 0 }}">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Cart --}}
        <div class="card">
            <div class="card-header py-3"><i class="bi bi-bag-check me-2 text-success"></i>سلة المشتريات</div>
            <div class="card-body p-0">
                <table class="table mb-0" id="cartTable">
                    <thead class="table-light"><tr><th>الصنف</th><th style="width:120px">الكمية</th><th>السعر</th><th>الإجمالي</th><th></th></tr></thead>
                    <tbody id="cartBody">
                        <tr id="emptyCart"><td colspan="5" class="text-center py-4 text-muted">
                            <i class="bi bi-cart-x fs-2 d-block mb-1"></i>السلة فارغة - اختر أصناف من القائمة
                        </td></tr>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <td colspan="3" class="text-end fw-700">الإجمالي:</td>
                            <td class="fw-700 text-success fs-5" id="totalDisplay">0.00 ج</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- Sale Details --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header py-3"><i class="bi bi-person me-2"></i>بيانات العملية</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-600">المستودع <span class="text-danger">*</span></label>
                    <select name="warehouse_id" id="warehouseSelect" class="form-select" required>
                        @foreach($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" {{ old('warehouse_id', $defaultWarehouse->id) == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">الشريك الموزع</label>
                    <select name="distributor_id" class="form-select">
                        <option value="">بدون موزع مرتبط</option>
                        @foreach($distributors as $distributor)
                        <option value="{{ $distributor->id }}">{{ $distributor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">اسم العميل</label>
                    <input type="text" name="customer_name" class="form-control" placeholder="عميل نقدي">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">رقم الهاتف</label>
                    <input type="tel" name="customer_phone" class="form-control" placeholder="01xxxxxxxxx">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">طريقة الدفع <span class="text-danger">*</span></label>
                    <select name="payment_method" class="form-select" required>
                        <option value="cash">💵 نقدي</option>
                        <option value="card">💳 بطاقة</option>
                        <option value="transfer">🏦 تحويل</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">خصم (ج)</label>
                    <input type="number" name="discount" class="form-control" id="discountInput" min="0" step="0.01" value="0">
                    <div class="invalid-feedback">الخصم لا يمكن أن يتجاوز إجمالي الفاتورة.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">ملاحظات</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>

                <div class="alert alert-info py-2">
                    <div class="d-flex justify-content-between"><span>الإجمالي:</span><strong id="subTotalSide">0.00 ج</strong></div>
                    <div class="d-flex justify-content-between"><span>الخصم:</span><strong id="discountSide" class="text-danger">0.00 ج</strong></div>
                    <hr class="my-1">
                    <div class="d-flex justify-content-between fs-5"><span class="fw-700">الصافي:</span><strong class="text-success" id="netTotalSide">0.00 ج</strong></div>
                </div>

                <button type="submit" class="btn btn-success w-100 py-3 fw-700 fs-5" id="submitBtn" disabled>
                    <i class="bi bi-check-circle me-2"></i>تأكيد البيع
                </button>
            </div>
        </div>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var cart = {};
    var cartBody = document.getElementById('cartBody');
    var barcodeInput = document.getElementById('barcodeSearch');
    var feedback = document.getElementById('barcodeFeedback');
    var discountInput = document.getElementById('discountInput');
    var warehouseSelect = document.getElementById('warehouseSelect');
    var previousWarehouseId = warehouseSelect.value;

    function formatNum(value) { return Number(value).toFixed(2) + ' ج'; }
    function button(label, className, title, action) {
        var element = document.createElement('button');
        element.type = 'button';
        element.className = className;
        element.textContent = label;
        element.title = title;
        element.addEventListener('click', action);
        return element;
    }

    function updateCart() {
        var ids = Object.keys(cart);
        var total = 0;
        cartBody.querySelectorAll('.cart-item').forEach(function (row) { row.remove(); });
        document.getElementById('emptyCart').style.display = ids.length ? 'none' : '';

        ids.forEach(function (id, index) {
            var item = cart[id];
            var subtotal = item.price * item.qty;
            total += subtotal;
            var row = document.createElement('tr');
            row.className = 'cart-item';

            var nameCell = document.createElement('td');
            var name = document.createElement('div');
            name.className = 'fw-600 small';
            name.textContent = item.name;
            nameCell.appendChild(name);
            var productField = document.createElement('input');
            productField.type = 'hidden';
            productField.name = 'items[' + index + '][product_id]';
            productField.value = id;
            nameCell.appendChild(productField);

            var quantityCell = document.createElement('td');
            var group = document.createElement('div');
            group.className = 'input-group input-group-sm';
            group.appendChild(button('-', 'btn btn-outline-secondary', 'تقليل الكمية', function () { changeQty(id, -1); }));
            var quantityField = document.createElement('input');
            quantityField.type = 'number';
            quantityField.name = 'items[' + index + '][quantity]';
            quantityField.className = 'form-control text-center';
            quantityField.min = 1;
            quantityField.max = item.max;
            quantityField.value = item.qty;
            quantityField.required = true;
            quantityField.addEventListener('change', function () { setQty(id, this.value); });
            group.appendChild(quantityField);
            group.appendChild(button('+', 'btn btn-outline-secondary', 'زيادة الكمية', function () { changeQty(id, 1); }));
            quantityCell.appendChild(group);

            var priceCell = document.createElement('td');
            priceCell.textContent = formatNum(item.price);
            var subtotalCell = document.createElement('td');
            subtotalCell.className = 'fw-600 text-success';
            subtotalCell.textContent = formatNum(subtotal);
            var removeCell = document.createElement('td');
            removeCell.appendChild(button('×', 'btn btn-sm btn-outline-danger', 'حذف الصنف', function () { removeItem(id); }));
            row.appendChild(nameCell);
            row.appendChild(quantityCell);
            row.appendChild(priceCell);
            row.appendChild(subtotalCell);
            row.appendChild(removeCell);
            cartBody.appendChild(row);
        });

        var discount = parseFloat(discountInput.value) || 0;
        var validDiscount = discount <= total;
        discountInput.classList.toggle('is-invalid', !validDiscount);
        document.getElementById('submitBtn').disabled = ids.length === 0 || !validDiscount;
        document.getElementById('totalDisplay').textContent = formatNum(total);
        document.getElementById('subTotalSide').textContent = formatNum(total);
        document.getElementById('discountSide').textContent = formatNum(discount);
        document.getElementById('netTotalSide').textContent = formatNum(total - discount);
    }

    function addProduct(buttonElement) {
        var id = buttonElement.dataset.id;
        var max = parseInt(buttonElement.dataset.max, 10);
        if (cart[id]) {
            if (cart[id].qty < max) cart[id].qty++;
        } else {
            cart[id] = {
                name: buttonElement.dataset.name,
                price: parseFloat(buttonElement.dataset.price),
                qty: 1,
                max: max
            };
        }
        updateCart();
    }
    function changeQty(id, delta) {
        if (!cart[id]) return;
        var qty = cart[id].qty + delta;
        if (qty >= 1 && qty <= cart[id].max) {
            cart[id].qty = qty;
            updateCart();
        }
    }
    function setQty(id, value) {
        if (!cart[id]) return;
        cart[id].qty = Math.min(Math.max(1, parseInt(value, 10) || 1), cart[id].max);
        updateCart();
    }
    function removeItem(id) {
        delete cart[id];
        updateCart();
    }

    function updateWarehouseAvailability() {
        var warehouseId = warehouseSelect.value;
        document.querySelectorAll('.product-row').forEach(function (row) {
            var stock = JSON.parse(row.dataset.stock || '{}');
            var available = parseInt(stock[warehouseId] || 0, 10);
            row.querySelector('.warehouse-quantity').textContent = available;
            var addButton = row.querySelector('.add-to-cart');
            addButton.dataset.max = available;
            addButton.disabled = available < 1;
            if (cart[addButton.dataset.id]) {
                if (available < 1) {
                    delete cart[addButton.dataset.id];
                } else {
                    cart[addButton.dataset.id].max = available;
                    cart[addButton.dataset.id].qty = Math.min(cart[addButton.dataset.id].qty, available);
                }
            }
        });
        updateCart();
    }

    document.querySelectorAll('.add-to-cart').forEach(function (buttonElement) {
        buttonElement.addEventListener('click', function () { addProduct(this); });
    });
    discountInput.addEventListener('input', updateCart);
    warehouseSelect.addEventListener('change', function () {
        if (Object.keys(cart).length && !window.confirm('تغيير المستودع سيعيد ضبط الكميات في السلة. هل تريد المتابعة؟')) {
            warehouseSelect.value = previousWarehouseId;
            return;
        }
        cart = {};
        previousWarehouseId = warehouseSelect.value;
        updateWarehouseAvailability();
    });
    document.getElementById('productSearch').addEventListener('input', function () {
        var value = this.value.toLowerCase().trim();
        document.querySelectorAll('.product-row').forEach(function (row) {
            row.style.display = row.dataset.name.includes(value) || row.dataset.sku.includes(value) || row.dataset.barcode.includes(value) ? '' : 'none';
        });
    });
    barcodeInput.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        var code = this.value.trim().toLowerCase();
        if (!code) return;
        var match = Array.prototype.find.call(document.querySelectorAll('.product-row'), function (row) {
            return row.dataset.barcode === code || row.dataset.sku === code;
        });
        if (match) {
            var addButton = match.querySelector('.add-to-cart');
            if (addButton.disabled) {
                feedback.textContent = 'الصنف غير متاح في المستودع المحدد.';
                feedback.className = 'text-danger';
            } else {
                addButton.click();
                feedback.textContent = 'تمت إضافة الصنف إلى السلة.';
                feedback.className = 'text-success';
            }
        } else {
            feedback.textContent = 'لم يتم العثور على صنف بهذا الباركود أو SKU.';
            feedback.className = 'text-danger';
        }
        this.value = '';
        this.focus();
    });
    updateWarehouseAvailability();
}());
</script>
@endpush

@extends('layouts.app')
@section('title', 'حركة المخزون')
@section('page-title', 'سجل حركة المخزون')

@section('content')

{{-- Header Info --}}
<div class="alert alert-info py-2 small mb-3">
    <i class="bi bi-info-circle me-1"></i>
    كل حركة مخزون — سواء من <strong>إضافة صنف جديد</strong> أو <strong>سجل الحركات</strong> أو <strong>فواتير التوريد</strong> أو <strong>البيع</strong> — تُسجَّل هنا تلقائياً في مكان واحد.
</div>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-700 mb-0">حركة المخزون</h5>
    @can('manage stock')
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('purchases.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-truck me-1"></i> توريد جديد
        </a>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addStockModal">
            <i class="bi bi-plus-circle me-1"></i> إضافة يدوية
        </button>
        <a href="{{ route('stock.adjustments') }}" class="btn btn-warning btn-sm">
            <i class="bi bi-sliders me-1"></i> تسوية جرد
        </a>
    </div>
    @endcan
</div>

{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <select name="product_id" class="form-select form-select-sm">
                    <option value="">كل الأصناف</option>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select form-select-sm">
                    <option value="">كل الأنواع</option>
                    <option value="in"         {{ request('type') == 'in'         ? 'selected' : '' }}>📥 إضافة</option>
                    <option value="out"        {{ request('type') == 'out'        ? 'selected' : '' }}>📤 صرف/بيع</option>
                    <option value="adjustment" {{ request('type') == 'adjustment' ? 'selected' : '' }}>⚖️ تسوية</option>
                    <option value="return"     {{ request('type') == 'return'     ? 'selected' : '' }}>↩️ مرتجع</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="warehouse_id" class="form-select form-select-sm">
                    <option value="">كل المستودعات</option>
                    @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" placeholder="من">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" placeholder="إلى">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary btn-sm flex-grow-1">بحث</button>
                <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary btn-sm">✕</a>
            </div>
        </form>
    </div>
</div>

{{-- Movements Table --}}
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>الصنف</th>
                    <th>النوع</th>
                    <th>المستودع</th>
                    <th>الكمية</th>
                    <th>قبل</th>
                    <th>بعد</th>
                    <th>السبب / المصدر</th>
                    <th>المستخدم</th>
                    <th>التاريخ</th>
                </tr>
            </thead>
            <tbody>
            @forelse($movements as $mv)
            <tr>
                <td>
                    <a href="{{ route('products.show', $mv->product) }}" class="text-decoration-none">
                        <div class="fw-600 small">{{ $mv->product->name }}</div>
                        <code class="text-muted" style="font-size:.7rem">{{ $mv->product->sku }}</code>
                    </a>
                </td>
                <td>
                    <span class="badge bg-{{ $mv->type_color }}">{{ $mv->type_label }}</span>
                </td>
                <td class="small">{{ $mv->warehouse->name ?? '—' }}@if($mv->relatedWarehouse)<div class="text-muted">↔ {{ $mv->relatedWarehouse->name }}</div>@endif</td>
                <td class="fw-700 {{ $mv->type === 'in' ? 'text-success' : ($mv->type === 'adjustment' ? 'text-warning' : 'text-danger') }}">
                    {{ $mv->type === 'in' ? '+' : ($mv->type === 'adjustment' ? '±' : '-') }}{{ $mv->quantity }}
                    <small class="text-muted fw-400"> {{ $mv->product->unit }}</small>
                </td>
                <td class="text-muted small">{{ $mv->quantity_before }}</td>
                <td class="fw-600 small">{{ $mv->quantity_after }}</td>
                <td>
                    <div class="small fw-600">{{ $mv->reason }}</div>
                    @if($mv->reference)
                        {{-- رابط ذكي: لو مرجع فاتورة توريد يروح لها، لو مرجع بيع يروح للفاتورة --}}
                        @if(str_starts_with($mv->reference, 'PUR-'))
                            <a href="{{ route('purchases.index') }}" class="text-decoration-none">
                                <code class="text-primary" style="font-size:.7rem">{{ $mv->reference }}</code>
                            </a>
                        @elseif(str_starts_with($mv->reference, 'SALE-'))
                            <code class="text-danger" style="font-size:.7rem">{{ $mv->reference }}</code>
                        @else
                            <code class="text-muted" style="font-size:.7rem">{{ $mv->reference }}</code>
                        @endif
                    @endif
                    @if($mv->notes)
                        <div class="text-muted" style="font-size:.7rem">{{ Str::limit($mv->notes, 40) }}</div>
                    @endif
                </td>
                <td><small class="text-muted">{{ $mv->user->name }}</small></td>
                <td><small class="text-muted">{{ $mv->created_at->format('d/m H:i') }}</small></td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                    لا توجد حركات بعد
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
        </div>
        @if($movements->hasPages())
        <div class="px-3 py-2 border-top">{{ $movements->withQueryString()->links() }}</div>
        @endif
    </div>
</div>

@can('manage stock')

{{-- ===== Modal: إضافة يدوية ===== --}}
<div class="modal fade" id="addStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success bg-opacity-10">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2 text-success"></i>إضافة مخزون يدوية</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('stock.add') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-light border small py-2">
                        <i class="bi bi-info-circle me-1 text-primary"></i>
                        للتوريد من مورد، استخدم <a href="{{ route('purchases.create') }}">فاتورة توريد</a> لتتبع أفضل.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">المستودع <span class="text-danger">*</span></label>
                        <select name="warehouse_id" class="form-select" required>
                            @foreach($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" {{ $defaultWarehouse->id == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">الصنف <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select" required>
                            <option value="">-- اختر صنف --</option>
                            @foreach($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} — إجمالي الرصيد: {{ $p->quantity }} {{ $p->unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">الكمية المضافة <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">السبب <span class="text-danger">*</span></label>
                        <select name="reason" class="form-select" required>
                            <option value="شراء نقدي">شراء نقدي</option>
                            <option value="مرتجع من عميل">مرتجع من عميل</option>
                            <option value="تحويل من مخزن آخر">تحويل من مخزن آخر</option>
                            <option value="رصيد افتتاحي">رصيد افتتاحي</option>
                            <option value="تصحيح خطأ">تصحيح خطأ</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">ملاحظات</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="تفاصيل إضافية..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-plus-circle me-1"></i> إضافة للمخزون
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endcan
@endsection

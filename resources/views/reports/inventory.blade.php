@extends('layouts.app')
@section('title', 'تقرير المخزون')
@section('page-title', 'تقرير المخزون الكامل')

@section('content')
<div class="d-flex justify-content-end mb-3"><a href="{{ route('reports.inventory.export') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-download me-1"></i>تصدير CSV</a></div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card text-center py-3"><div class="fs-3 fw-700 text-primary">{{ $totalProducts }}</div><small class="text-muted">إجمالي الأصناف</small></div></div>
    <div class="col-md-4"><div class="card text-center py-3"><div class="fs-3 fw-700 text-success">{{ number_format($totalValue, 2) }} ج</div><small class="text-muted">قيمة المخزون (بالتكلفة)</small></div></div>
    <div class="col-md-4"><div class="card text-center py-3"><div class="fs-3 fw-700 text-danger">{{ $lowStock }}</div><small class="text-muted">أصناف تحت الحد الأدنى</small></div></div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>الصنف</th><th>SKU</th><th>الباركود</th><th>الفئة</th><th>الكمية</th><th>الحد الأدنى</th><th>سعر البيع</th><th>التكلفة</th><th>قيمة المخزون</th><th>الحالة</th></tr></thead>
            <tbody>
            @foreach($products as $product)
            <tr>
                <td class="fw-600">{{ $product->name }}</td>
                <td><code class="small">{{ $product->sku }}</code></td>
                <td><code class="small">{{ $product->barcode ?: '—' }}</code></td>
                <td><span class="badge bg-light text-dark">{{ $product->category->name ?? '—' }}</span></td>
                <td class="fw-700 {{ $product->quantity == 0 ? 'text-danger' : ($product->isLowStock() ? 'text-warning' : 'text-success') }}">{{ $product->quantity }} {{ $product->unit }}</td>
                <td class="text-muted">{{ $product->min_quantity }}</td>
                <td>{{ number_format($product->price, 2) }} ج</td>
                <td>{{ number_format($product->cost, 2) }} ج</td>
                <td class="fw-600">{{ number_format($product->quantity * $product->cost, 2) }} ج</td>
                <td>
                    @if($product->quantity == 0)<span class="badge bg-danger">نفد</span>
                    @elseif($product->isLowStock())<span class="badge bg-warning text-dark">⚠️ منخفض</span>
                    @else<span class="badge bg-success">✅ طبيعي</span>@endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

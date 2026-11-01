@extends('layouts.app')
@section('title', $warehouse->name)
@section('page-title', 'مخزون ' . $warehouse->name)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">{{ $warehouse->name }}</h5><small class="text-muted">{{ $warehouse->location ?: 'لا يوجد موقع محدد' }}</small></div>
    <div class="d-flex gap-2">
        @can('manage transfers')<a href="{{ route('transfers.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-arrow-left-right me-1"></i>تحويل مخزون</a>@endcan
        <a href="{{ route('warehouses.index') }}" class="btn btn-outline-secondary btn-sm">المستودعات</a>
    </div>
</div>
<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>الصنف</th><th>SKU</th><th>الرصيد</th><th>الحد الأدنى</th></tr></thead>
        <tbody>
        @forelse($stocks as $stock)
        <tr>
            <td><a href="{{ route('products.show', $stock->product) }}" class="text-decoration-none">{{ $stock->product->name }}</a></td>
            <td><code>{{ $stock->product->sku }}</code></td><td class="fw-600">{{ $stock->quantity }} {{ $stock->product->unit }}</td>
            <td>{{ $stock->product->min_quantity }} {{ $stock->product->unit }}</td>
        </tr>
        @empty<tr><td colspan="4" class="text-center py-4 text-muted">لا يوجد رصيد حالي في هذا المستودع</td></tr>@endforelse
        </tbody>
    </table>
</div>@if($stocks->hasPages())<div class="card-body border-top">{{ $stocks->links() }}</div>@endif</div>
@endsection

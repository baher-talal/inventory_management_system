@extends('layouts.app')
@section('title', 'المشتريات')
@section('page-title', 'فواتير التوريد')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">فواتير التوريد</h5><small class="text-muted">إجمالي: {{ $purchases->total() }} فاتورة</small></div>
    @can('create purchases')<a href="{{ route('purchases.create') }}" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i>تسجيل توريد</a>@endcan
</div>
<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>المورد</th><th>المستودع</th><th>الأصناف</th><th>الإجمالي</th><th>المسجل</th></tr></thead>
        <tbody>
        @forelse($purchases as $purchase)
        <tr>
            <td><a href="{{ route('purchases.show', $purchase) }}" class="fw-600 text-decoration-none">{{ $purchase->reference }}</a></td>
            <td>{{ $purchase->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ $purchase->supplier->name ?? 'مورد غير محدد' }}</td>
            <td>{{ $purchase->warehouse->name ?? '—' }}</td>
            <td><span class="badge bg-secondary">{{ $purchase->items->count() }}</span></td>
            <td class="fw-600">{{ number_format($purchase->total, 2) }} ج</td>
            <td>{{ $purchase->user->name ?? '—' }}</td>
        </tr>
        @empty<tr><td colspan="7" class="text-center py-5 text-muted">لا توجد فواتير توريد</td></tr>@endforelse
        </tbody>
    </table>
</div>@if($purchases->hasPages())<div class="px-3 py-2 border-top">{{ $purchases->links() }}</div>@endif</div>
@endsection

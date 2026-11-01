@extends('layouts.app')
@section('title', 'فاتورة توريد')
@section('page-title', 'تفاصيل فاتورة التوريد')
@section('content')
<div class="card mb-3"><div class="card-body d-flex flex-wrap justify-content-between gap-3">
    <div><small class="text-muted">رقم الفاتورة</small><h5>{{ $purchase->reference }}</h5></div>
    <div><small class="text-muted">المورد</small><div class="fw-600">{{ $purchase->supplier->name ?? 'مورد غير محدد' }}</div></div>
    <div><small class="text-muted">المستودع</small><div class="fw-600">{{ $purchase->warehouse->name ?? '—' }}</div></div>
    <div><small class="text-muted">التاريخ</small><div>{{ $purchase->created_at->format('d/m/Y H:i') }}</div></div>
    <div><small class="text-muted">المسجل</small><div>{{ $purchase->user->name ?? '—' }}</div></div>
</div></div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead class="table-light"><tr><th>الصنف</th><th>الكمية</th><th>تكلفة الوحدة</th><th>الإجمالي</th></tr></thead>
    <tbody>@foreach($purchase->items as $item)<tr><td>{{ $item->product->name ?? 'صنف محذوف' }}</td><td>{{ $item->quantity }}</td><td>{{ number_format($item->unit_cost, 2) }} ج</td><td>{{ number_format($item->subtotal, 2) }} ج</td></tr>@endforeach</tbody>
    <tfoot><tr><th colspan="3" class="text-end">الإجمالي</th><th>{{ number_format($purchase->total, 2) }} ج</th></tr></tfoot>
</table></div>@if($purchase->notes)<div class="card-body border-top"><strong>ملاحظات:</strong> {{ $purchase->notes }}</div>@endif</div>
<a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary mt-3">العودة لفواتير التوريد</a>
@endsection

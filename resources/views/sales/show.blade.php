@extends('layouts.app')
@section('title', 'تفاصيل الفاتورة')
@section('page-title', 'تفاصيل الفاتورة')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header d-flex justify-content-between py-3">
        <span class="fw-700 fs-5">فاتورة: {{ $sale->reference }}</span>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i> طباعة</button>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-md-6">
                <h6 class="text-muted mb-2">بيانات العميل</h6>
                <div><strong>الاسم:</strong> {{ $sale->customer_name ?? 'عميل نقدي' }}</div>
                @if($sale->customer_phone)<div><strong>الهاتف:</strong> {{ $sale->customer_phone }}</div>@endif
                @if($sale->distributor)<div><strong>الموزع:</strong> {{ $sale->distributor->name }}</div>@endif
            </div>
            <div class="col-md-6 text-md-end">
                <h6 class="text-muted mb-2">بيانات الفاتورة</h6>
                <div><strong>التاريخ:</strong> {{ $sale->created_at->format('d/m/Y H:i') }}</div>
                <div><strong>المحرر:</strong> {{ $sale->user->name }}</div>
                <div><strong>المستودع:</strong> {{ $sale->warehouse->name ?? '—' }}</div>
                <div><strong>الدفع:</strong> {{ ['cash'=>'نقدي','card'=>'بطاقة','transfer'=>'تحويل'][$sale->payment_method] }}</div>
            </div>
        </div>

        <table class="table table-bordered">
            <thead class="table-light"><tr><th>#</th><th>الصنف</th><th>السعر</th><th>الكمية</th><th>الإجمالي</th></tr></thead>
            <tbody>
            @foreach($sale->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $item->product->name }}<br><small class="text-muted">{{ $item->product->sku }}</small></td>
                <td>{{ number_format($item->price, 2) }} ج</td>
                <td>{{ $item->quantity }}</td>
                <td class="fw-600">{{ number_format($item->subtotal, 2) }} ج</td>
            </tr>
            @endforeach
            </tbody>
            <tfoot class="table-light">
                <tr><td colspan="4" class="text-end fw-600">الإجمالي</td><td class="fw-600">{{ number_format($sale->total, 2) }} ج</td></tr>
                @if($sale->discount > 0)
                <tr><td colspan="4" class="text-end text-danger fw-600">الخصم</td><td class="text-danger fw-600">- {{ number_format($sale->discount, 2) }} ج</td></tr>
                @endif
                <tr class="table-success"><td colspan="4" class="text-end fw-700 fs-5">الصافي</td><td class="fw-700 fs-5">{{ number_format($sale->net_total, 2) }} ج</td></tr>
            </tfoot>
        </table>

        @if($sale->notes)<div class="alert alert-light"><strong>ملاحظات:</strong> {{ $sale->notes }}</div>@endif

        <div class="d-flex gap-2 mt-3">
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right me-1"></i> العودة</a>
        </div>
    </div>
</div>
</div>
</div>
@endsection

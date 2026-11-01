@extends('layouts.app')
@section('title', 'المبيعات')
@section('page-title', 'سجل المبيعات')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="mb-1 fw-700">المبيعات</h5>
        <small class="text-muted">إجمالي مبيعات اليوم: <strong class="text-success">{{ number_format($todayTotal, 2) }} ج</strong></small>
    </div>
    @can('create sales')
    <a href="{{ route('sales.create') }}" class="btn btn-success"><i class="bi bi-cart-plus me-1"></i> بيع جديد</a>
    @endcan
</div>

<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="🔍 رقم الفاتورة / العميل..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" placeholder="من">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" placeholder="إلى">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">كل الحالات</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>مكتملة</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>ملغاة</option>
                    <option value="returned" {{ request('status') == 'returned' ? 'selected' : '' }}>مرتجعة</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary btn-sm flex-grow-1">بحث</button>
                <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">✕</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>رقم الفاتورة</th><th>العميل / الموزع</th><th>المستودع</th><th>الأصناف</th><th>الإجمالي</th><th>الخصم</th><th>الصافي</th><th>الدفع</th><th>الحالة</th><th>التاريخ</th><th></th></tr>
            </thead>
            <tbody>
            @forelse($sales as $sale)
            <tr>
                <td><a href="{{ route('sales.show', $sale) }}" class="fw-700 text-decoration-none">{{ $sale->reference }}</a></td>
                <td>{{ $sale->distributor->name ?? $sale->customer_name ?? 'عميل نقدي' }}</td>
                <td>{{ $sale->warehouse->name ?? '—' }}</td>
                <td><span class="badge bg-secondary">{{ $sale->items->count() }} صنف</span></td>
                <td>{{ number_format($sale->total, 2) }} ج</td>
                <td class="text-danger">{{ $sale->discount > 0 ? number_format($sale->discount, 2) . ' ج' : '—' }}</td>
                <td class="fw-700 text-success">{{ number_format($sale->net_total, 2) }} ج</td>
                <td>
                    @php $pm = ['cash'=>'💵 نقدي','card'=>'💳 بطاقة','transfer'=>'🏦 تحويل']; @endphp
                    <small>{{ $pm[$sale->payment_method] ?? $sale->payment_method }}</small>
                </td>
                <td>
                    @php $sc = ['completed'=>'success','cancelled'=>'danger','returned'=>'warning']; @endphp
                    <span class="badge bg-{{ $sc[$sale->status] ?? 'secondary' }}">
                        {{ ['completed'=>'مكتملة','cancelled'=>'ملغاة','returned'=>'مرتجعة'][$sale->status] ?? $sale->status }}
                    </span>
                </td>
                <td><small class="text-muted">{{ $sale->created_at->format('d/m/Y H:i') }}</small></td>
                <td><a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
            </tr>
            @empty
            <tr><td colspan="11" class="text-center py-5 text-muted"><i class="bi bi-receipt fs-2 d-block mb-2"></i>لا توجد مبيعات</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($sales->hasPages())
        <div class="px-3 py-2 border-top">{{ $sales->withQueryString()->links() }}</div>
        @endif
    </div>
</div>
@endsection

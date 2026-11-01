@extends('layouts.app')
@section('title', 'تقرير المبيعات')
@section('page-title', 'تقرير المبيعات')

@section('content')
<div class="card mb-3">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small">من</label><input type="date" name="date_from" class="form-control form-control-sm" value="{{ $from->format('Y-m-d') }}"></div>
            <div class="col-md-3"><label class="form-label small">إلى</label><input type="date" name="date_to" class="form-control form-control-sm" value="{{ $to->format('Y-m-d') }}"></div>
            <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">عرض</button></div>
            <div class="col-md-3"><a class="btn btn-outline-success btn-sm w-100" href="{{ route('reports.sales.export', request()->only('date_from', 'date_to')) }}"><i class="bi bi-download me-1"></i>تصدير CSV</a></div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card text-center py-3"><div class="fs-3 fw-700 text-success">{{ number_format($totalRevenue, 2) }} ج</div><small class="text-muted">إجمالي الإيرادات</small></div></div>
    <div class="col-md-4"><div class="card text-center py-3"><div class="fs-3 fw-700 text-danger">{{ number_format($totalCost, 2) }} ج</div><small class="text-muted">إجمالي التكلفة</small></div></div>
    <div class="col-md-4"><div class="card text-center py-3"><div class="fs-3 fw-700 text-primary">{{ number_format($totalProfit, 2) }} ج</div><small class="text-muted">صافي الربح</small></div></div>
</div>

<div class="card">
    <div class="card-header py-3 d-flex justify-content-between">
        <span><i class="bi bi-table me-2"></i>تفاصيل المبيعات ({{ $sales->count() }} فاتورة)</span>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>الفاتورة</th><th>التاريخ</th><th>العميل</th><th>الأصناف</th><th>الإجمالي</th><th>الخصم</th><th>الصافي</th><th>المحرر</th></tr></thead>
            <tbody>
            @forelse($sales as $sale)
            <tr>
                <td><a href="{{ route('sales.show', $sale) }}" class="fw-700 text-decoration-none">{{ $sale->reference }}</a></td>
                <td><small>{{ $sale->created_at->format('d/m/Y H:i') }}</small></td>
                <td>{{ $sale->customer_name ?? 'نقدي' }}</td>
                <td><span class="badge bg-secondary">{{ $sale->items->count() }}</span></td>
                <td>{{ number_format($sale->total, 2) }} ج</td>
                <td class="text-danger">{{ $sale->discount > 0 ? number_format($sale->discount, 2) . ' ج' : '—' }}</td>
                <td class="fw-700 text-success">{{ number_format($sale->net_total, 2) }} ج</td>
                <td><small>{{ $sale->user->name ?? '—' }}</small></td>
            </tr>
            @empty
            <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد مبيعات في هذه الفترة</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

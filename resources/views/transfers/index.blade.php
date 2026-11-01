@extends('layouts.app')
@section('title', 'التحويلات')
@section('page-title', 'تحويلات المخزون')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">التحويلات</h5><small class="text-muted">نقل الأصناف بين المستودعات مع تسجيل حركتي الصرف والإضافة</small></div>
    @can('manage transfers')<a href="{{ route('transfers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>تحويل جديد</a>@endcan
</div>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>المرجع</th><th>من</th><th>إلى</th><th>الأصناف</th><th>المستخدم</th><th>التاريخ</th><th>ملاحظات</th></tr></thead>
        <tbody>
        @forelse($transfers as $transfer)
        <tr>
            <td><code>{{ $transfer->reference }}</code></td>
            <td>{{ $transfer->fromWarehouse->name }}</td><td>{{ $transfer->toWarehouse->name }}</td>
            <td>
                @foreach($transfer->items as $item)
                <div class="small">{{ $item->product->name }}: {{ $item->quantity }} {{ $item->product->unit }}</div>
                @endforeach
            </td>
            <td>{{ $transfer->user->name ?? '—' }}</td><td>{{ $transfer->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ $transfer->notes ?: '—' }}</td>
        </tr>
        @empty<tr><td colspan="7" class="text-center py-5 text-muted">لا توجد تحويلات مسجلة</td></tr>@endforelse
        </tbody>
    </table>
</div>@if($transfers->hasPages())<div class="card-body border-top">{{ $transfers->links() }}</div>@endif</div>
@endsection

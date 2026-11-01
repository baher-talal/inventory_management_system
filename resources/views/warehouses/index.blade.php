@extends('layouts.app')
@section('title', 'المستودعات')
@section('page-title', 'المستودعات')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">المستودعات</h5><small class="text-muted">إدارة مواقع وأرصدة المخزون</small></div>
    @can('manage warehouses')<a href="{{ route('warehouses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>إضافة مستودع</a>@endcan
</div>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>المستودع</th><th>الموقع</th><th>الحالة</th><th>الأصناف ذات الرصيد</th>@can('manage warehouses')<th></th>@endcan</tr></thead>
        <tbody>
        @forelse($warehouses as $warehouse)
        <tr>
            <td class="fw-600"><a href="{{ route('warehouses.show', $warehouse) }}" class="text-decoration-none">{{ $warehouse->name }}</a> @if($warehouse->is_default)<span class="badge bg-primary ms-1">رئيسي</span>@endif</td>
            <td>{{ $warehouse->location ?: '—' }}</td>
            <td><span class="badge bg-{{ $warehouse->is_active ? 'success' : 'secondary' }}">{{ $warehouse->is_active ? 'نشط' : 'غير نشط' }}</span></td>
            <td>{{ $warehouse->stocked_products_count }}</td>
            @can('manage warehouses')<td><a href="{{ route('warehouses.edit', $warehouse) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a></td>@endcan
        </tr>
        @empty<tr><td colspan="5" class="text-center py-4 text-muted">لا توجد مستودعات</td></tr>@endforelse
        </tbody>
    </table>
</div>@if($warehouses->hasPages())<div class="card-body border-top">{{ $warehouses->links() }}</div>@endif</div>
@endsection

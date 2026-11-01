@extends('layouts.app')
@section('title', 'الشركاء الموزعين')
@section('page-title', 'الشركاء الموزعين')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">الشركاء الموزعين</h5><small class="text-muted">إجمالي: {{ $distributors->total() }} موزع</small></div>
    @can('manage distributors')<a href="{{ route('distributors.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>إضافة موزع</a>@endcan
</div>
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>الاسم</th><th>الهاتف</th><th>البريد</th><th>المبيعات</th><th>الحالة</th>@can('manage distributors')<th>إجراءات</th>@endcan</tr></thead>
        <tbody>
        @forelse($distributors as $distributor)
        <tr>
            <td class="fw-600">{{ $distributor->name }}</td><td>{{ $distributor->phone ?: '—' }}</td><td>{{ $distributor->email ?: '—' }}</td>
            <td><span class="badge bg-secondary">{{ $distributor->sales_count }}</span></td>
            <td><span class="badge bg-{{ $distributor->is_active ? 'success' : 'secondary' }}">{{ $distributor->is_active ? 'نشط' : 'غير نشط' }}</span></td>
            @can('manage distributors')
            <td class="d-flex gap-1">
                <a href="{{ route('distributors.edit', $distributor) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <form method="POST" action="{{ route('distributors.destroy', $distributor) }}" onsubmit="return confirm('حذف هذا الموزع؟')">
                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" {{ $distributor->sales_count ? 'disabled title=الموزع مرتبط بمبيعات' : '' }}><i class="bi bi-trash"></i></button>
                </form>
            </td>
            @endcan
        </tr>
        @empty<tr><td colspan="6" class="text-center py-4 text-muted">لا يوجد موزعون مسجلون</td></tr>@endforelse
        </tbody>
    </table>
</div>@if($distributors->hasPages())<div class="card-body border-top">{{ $distributors->links() }}</div>@endif</div>
@endsection

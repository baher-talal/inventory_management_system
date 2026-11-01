@extends('layouts.app')
@section('title', 'الموردون')
@section('page-title', 'إدارة الموردين')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">الموردون</h5><small class="text-muted">إجمالي: {{ $suppliers->total() }} مورد</small></div>
    @can('manage suppliers')
    <a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>إضافة مورد</a>
    @endcan
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>المورد</th><th>الهاتف</th><th>البريد الإلكتروني</th><th>فواتير التوريد</th><th>الحالة</th><th>إجراءات</th></tr></thead>
            <tbody>
            @forelse($suppliers as $supplier)
            <tr>
                <td class="fw-600">{{ $supplier->name }}</td>
                <td>{{ $supplier->phone ?: '—' }}</td>
                <td>{{ $supplier->email ?: '—' }}</td>
                <td><span class="badge bg-secondary">{{ $supplier->purchases_count }}</span></td>
                <td><span class="badge {{ $supplier->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $supplier->is_active ? 'نشط' : 'غير نشط' }}</span></td>
                <td>
                    @can('manage suppliers')
                    <div class="d-flex gap-1">
                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-primary" title="تعديل"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" onsubmit="return confirm('حذف هذا المورد؟')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="حذف"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                    @else — @endcan
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center py-5 text-muted">لا يوجد موردون مسجلون بعد</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($suppliers->hasPages())<div class="px-3 py-2 border-top">{{ $suppliers->links() }}</div>@endif
</div>
@endsection

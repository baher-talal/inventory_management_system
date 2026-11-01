@extends('layouts.app')
@section('title', 'الأقسام')
@section('page-title', 'الأقسام')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h5 class="mb-1 fw-700">الأقسام</h5><small class="text-muted">تنظيم الأصناف حسب القسم</small></div>
</div>
@can('manage categories')
<form method="POST" action="{{ route('categories.store') }}" class="card card-body mb-3">
    @csrf
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label">اسم القسم</label><input name="name" class="form-control" maxlength="255" required></div>
        <div class="col-md-6"><label class="form-label">الوصف</label><input name="description" class="form-control"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>إضافة قسم</button></div>
    </div>
</form>
@endcan
<div class="card"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>القسم</th><th>عدد الأصناف</th>@cannot('manage categories')<th>الوصف</th>@endcannot @can('manage categories')<th>إجراءات</th>@endcan</tr></thead>
        <tbody>
        @forelse($categories as $category)
        <tr>
            <td class="fw-600">
                @can('manage categories')
                <form method="POST" action="{{ route('categories.update', $category) }}" class="d-flex flex-wrap gap-2">
                    @csrf @method('PUT')
                    <input name="name" class="form-control form-control-sm" value="{{ $category->name }}" required>
                    <input name="description" class="form-control form-control-sm" value="{{ $category->description }}" placeholder="الوصف">
                    <button class="btn btn-sm btn-outline-primary" title="حفظ"><i class="bi bi-check-lg"></i></button>
                </form>
                @else
                <span class="fw-600">{{ $category->name }}</span>
                @endcan
            </td>
            <td><span class="badge bg-secondary">{{ $category->products_count }}</span></td>
            @cannot('manage categories')<td>{{ $category->description ?: '—' }}</td>@endcannot
            @can('manage categories')
            <td>
                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('حذف هذا القسم؟')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" {{ $category->products_count ? 'disabled' : '' }} title="حذف القسم"><i class="bi bi-trash"></i></button>
                </form>
            </td>
            @endcan
        </tr>
        @empty
        <tr><td colspan="3" class="text-center py-4 text-muted">لا توجد أقسام مسجلة</td></tr>
        @endforelse
        </tbody>
    </table>
</div>@if($categories->hasPages())<div class="card-body border-top">{{ $categories->links() }}</div>@endif</div>
@endsection

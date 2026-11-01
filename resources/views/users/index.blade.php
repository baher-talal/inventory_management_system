@extends('layouts.app')
@section('title', 'المستخدمون')
@section('page-title', 'إدارة المستخدمين')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-700 mb-0">المستخدمون</h5>
    <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> إضافة مستخدم</a>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>الاسم</th><th>البريد الإلكتروني</th><th>الهاتف</th><th>الدور</th><th>الحالة</th><th>إجراءات</th></tr></thead>
            <tbody>
            @forelse($users as $user)
            <tr>
                <td class="fw-600">{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->phone ?? '—' }}</td>
                <td>
                    @foreach($user->roles as $role)
                    <span class="badge bg-primary">{{ $role->display_name ?? $role->name }}</span>
                    @endforeach
                </td>
                <td>
                    @if($user->is_active)<span class="badge bg-success">نشط</span>
                    @else<span class="badge bg-secondary">غير نشط</span>@endif
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        @if($user->id !== auth()->id())
                        <form action="{{ route('users.destroy', $user) }}" method="POST" onsubmit="return confirm('تأكيد الحذف؟')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center py-4 text-muted">لا توجد مستخدمون</td></tr>
            @endforelse
            </tbody>
        </table>
        @if($users->hasPages())<div class="px-3 py-2 border-top">{{ $users->links() }}</div>@endif
    </div>
</div>
@endsection

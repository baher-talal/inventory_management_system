@extends('layouts.app')
@section('title', 'تعديل مستخدم')
@section('page-title', 'تعديل المستخدم')

@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
<div class="card">
    <div class="card-header py-3"><i class="bi bi-pencil me-2 text-primary"></i>تعديل: {{ $user->name }}</div>
    <div class="card-body">
        <form method="POST" action="{{ route('users.update', $user) }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label fw-600">الاسم *</label><input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
                <div class="col-md-6"><label class="form-label fw-600">البريد الإلكتروني *</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
                <div class="col-md-6"><label class="form-label fw-600">رقم الهاتف</label><input type="tel" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div>
                <div class="col-md-6"><label class="form-label fw-600">الدور *</label>
                    <select name="role" class="form-select" required>
                        @foreach($roles as $role)<option value="{{ $role->name }}" {{ $user->hasRole($role->name) ? 'selected' : '' }}>{{ $role->display_name ?? $role->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label fw-600">كلمة المرور الجديدة <small class="text-muted">(اتركها فارغة للإبقاء)</small></label><input type="password" name="password" class="form-control" minlength="8"></div>
                <div class="col-md-6"><label class="form-label fw-600">تأكيد كلمة المرور</label><input type="password" name="password_confirmation" class="form-control"></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" {{ $user->is_active ? 'checked' : '' }}><label class="form-check-label" for="isActive">حساب نشط</label></div></div>
                <div class="col-12">@include('users._permissions', ['selectedPermissions' => old('permissions', $selectedPermissions)])</div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary px-4">حفظ التعديلات</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">إلغاء</a>
            </div>
        </form>
    </div>
</div>
</div></div>
@endsection

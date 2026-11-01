@extends('layouts.app')
@section('title', 'إضافة مستخدم')
@section('page-title', 'إضافة مستخدم جديد')

@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
<div class="card">
    <div class="card-header py-3"><i class="bi bi-person-plus me-2 text-primary"></i>بيانات المستخدم</div>
    <div class="card-body">
        <form method="POST" action="{{ route('users.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label fw-600">الاسم *</label><input type="text" name="name" class="form-control" value="{{ old('name') }}" required></div>
                <div class="col-md-6"><label class="form-label fw-600">البريد الإلكتروني *</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
                <div class="col-md-6"><label class="form-label fw-600">رقم الهاتف</label><input type="tel" name="phone" class="form-control" value="{{ old('phone') }}"></div>
                <div class="col-md-6"><label class="form-label fw-600">الدور *</label>
                    <select name="role" class="form-select" required>
                        <option value="">-- اختر دور --</option>
                        @foreach($roles as $role)<option value="{{ $role->name }}" {{ old('role') === $role->name ? 'selected' : '' }}>{{ $role->display_name ?? $role->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label fw-600">كلمة المرور *</label><input type="password" name="password" class="form-control" required minlength="8"></div>
                <div class="col-md-6"><label class="form-label fw-600">تأكيد كلمة المرور *</label><input type="password" name="password_confirmation" class="form-control" required></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" checked><label class="form-check-label" for="isActive">حساب نشط</label></div></div>
                <div class="col-12">@include('users._permissions', ['selectedPermissions' => old('permissions', [])])</div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary px-4">حفظ</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">إلغاء</a>
            </div>
        </form>
    </div>
</div>
</div></div>
@endsection

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام إدارة المخزون</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Cairo', sans-serif; }
        body { background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #1565c0 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #fff; border-radius: 20px; padding: 40px; width: 100%; max-width: 420px; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
        .login-logo { width: 70px; height: 70px; background: linear-gradient(135deg, #1a237e, #1565c0); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .form-control { border-radius: 10px; padding: 12px 16px; border: 2px solid #e9ecef; }
        .form-control:focus { border-color: #1a237e; box-shadow: 0 0 0 .2rem rgba(26,35,126,.15); }
        .btn-login { background: linear-gradient(135deg, #1a237e, #1565c0); border: none; border-radius: 10px; padding: 13px; font-size: 1.05rem; font-weight: 700; }
        .btn-login:hover { opacity: .9; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-logo">
        <i class="bi bi-boxes text-white fs-2"></i>
    </div>
    <h4 class="text-center fw-700 mb-1">نظام إدارة المخزون</h4>
    <p class="text-center text-muted mb-4 small">سجّل دخولك للمتابعة</p>

    @if(session('error'))
        <div class="alert alert-danger small">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-600">البريد الإلكتروني</label>
            <div class="input-group">
                <span class="input-group-text border-2 border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" name="email" class="form-control border-2 border-start-0 @error('email') is-invalid @enderror"
                    value="{{ old('email') }}" placeholder="admin@inventory.com" required autofocus>
            </div>
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label class="form-label fw-600">كلمة المرور</label>
            <div class="input-group">
                <span class="input-group-text border-2 border-end-0"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" name="password" class="form-control border-2 border-start-0 @error('password') is-invalid @enderror"
                    placeholder="••••••••" required>
            </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label small" for="remember">تذكرني</label>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-login w-100 text-white">
            <i class="bi bi-box-arrow-in-right me-2"></i> تسجيل الدخول
        </button>
    </form>
    <div class="text-center mt-4 small text-muted">
        <i class="bi bi-info-circle me-1"></i> admin@inventory.com / Admin@123
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

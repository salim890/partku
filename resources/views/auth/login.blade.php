@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 12px;">
                <h4 class="fw-bold text-center mb-1">Masuk ke PartKu</h4>
                <p class="text-muted text-center small mb-4">Gunakan email & password akun Anda</p>

                @auth
                    <div class="alert alert-info small d-flex justify-content-between align-items-center mb-3">
                        <div>
                            Saat ini Anda login sebagai <strong>{{ Auth::user()->name }}</strong> ({{ ucfirst(Auth::user()->role) }}).
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="m-0">
                            @csrf
                            <button class="btn btn-outline-danger btn-sm py-0 px-2">Logout</button>
                        </form>
                    </div>
                @endauth

                {{-- Tombol 1-Click Demo Login --}}
                <div class="bg-light p-3 rounded-3 mb-3 border text-center">
                    <div class="small fw-bold text-muted mb-2"><i class="bi bi-key-fill text-danger me-1"></i> Akun Uji Coba Cepat:</div>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="fillCredentials('customer@partku.com', 'password')">
                            <i class="bi bi-person-fill"></i> Customer
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-bold" onclick="fillCredentials('admin@partku.com', 'password')">
                            <i class="bi bi-shield-lock-fill"></i> Admin
                        </button>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success small mb-3">{{ session('success') }}</div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger small mb-3">{{ session('error') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" id="loginForm">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" name="email" id="emailInput" class="form-control border-start-0" placeholder="nama@email.com" value="{{ old('email', 'customer@partku.com') }}" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small mb-0">Password</label>
                            <a href="{{ route('password.request') }}" class="text-muted small text-decoration-none">Lupa Password?</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" name="password" id="passwordInput" class="form-control border-start-0 border-end-0" placeholder="••••••••" value="password" required>
                            <button type="button" class="input-group-text bg-white border-start-0" onclick="togglePasswordVisibility()">
                                <i class="bi bi-eye text-muted" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" checked>
                        <label class="form-check-label small text-muted" for="rememberMe">
                            Ingat saya di perangkat ini
                        </label>
                    </div>

                    <button type="submit" class="btn btn-danger w-100 fw-bold py-2 shadow-sm" id="submitLoginBtn">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                    </button>
                </form>

                <div class="text-center mt-4 small text-muted">
                    Belum punya akun? <a href="{{ route('register') }}" class="text-danger fw-bold text-decoration-none">Daftar Akun Baru</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function fillCredentials(email, password) {
        document.getElementById('emailInput').value = email;
        document.getElementById('passwordInput').value = password;
        const btn = document.getElementById('submitLoginBtn');
        btn.classList.add('btn-dark');
        setTimeout(() => btn.classList.remove('btn-dark'), 300);
    }

    function togglePasswordVisibility() {
        const input = document.getElementById('passwordInput');
        const icon = document.getElementById('togglePasswordIcon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }
</script>
@endsection

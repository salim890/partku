@extends('layouts.app')
@section('title', 'Masuk ke Akun Resmi PartKu')
@section('content')
<div class="container py-5" style="min-height: 75vh;">
    <div class="row justify-content-center align-items-center">
        <div class="col-md-6 col-lg-5">
            <div class="glass-panel border-0 shadow-sm p-4 p-md-5 rounded-4 bg-white">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 mb-3" style="width: 60px; height: 60px;">
                        <img src="{{ asset('images/honda-logo.png') }}" alt="PartKu Indonesia" style="height: 32px; object-fit: contain;">
                    </div>
                    <h4 class="fw-black mb-1">Masuk ke PartKu</h4>
                    <p class="text-muted small mb-0">Portal resmi pelanggan &amp; administrator PT PartKu Indonesia</p>
                </div>

                @auth
                    <div class="alert alert-info small d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 rounded-3">
                        <div>
                            Sesi aktif sebagai <strong>{{ Auth::user()->name }}</strong> ({{ ucfirst(Auth::user()->role) }}).
                        </div>
                        <div class="d-flex gap-1">
                            <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('customer.orders') }}" class="btn btn-primary btn-sm py-0 px-2">Lanjut</a>
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button class="btn btn-outline-danger btn-sm py-0 px-2">Keluar</button>
                            </form>
                        </div>
                    </div>
                @endauth

                @if(session('info'))
                    <div class="alert alert-info small mb-3 rounded-3">
                        <i class="bi bi-info-circle-fill me-1"></i> {{ session('info') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger small mb-3 rounded-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" id="loginForm" autocomplete="on">
                    @csrf
                    <div class="mb-3">
                        <label for="emailInput" class="form-label fw-bold small">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" name="email" id="emailInput" class="form-control border-start-0" placeholder="Masukkan alamat email terdaftar" value="{{ old('email') }}" autocomplete="email" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="passwordInput" class="form-label fw-bold small mb-0">Password</label>
                            <a href="{{ route('password.request') }}" class="text-danger small text-decoration-none fw-semibold">Lupa Password?</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" name="password" id="passwordInput" class="form-control border-start-0 border-end-0" placeholder="Masukkan password Anda" autocomplete="current-password" required>
                            <button type="button" class="input-group-text bg-white border-start-0" onclick="togglePasswordVisibility()" aria-label="Tampilkan atau sembunyikan password">
                                <i class="bi bi-eye text-muted" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
                        <label class="form-check-label small text-muted" for="rememberMe">
                            Tetap masuk di perangkat pribadi ini
                        </label>
                    </div>

                    <button type="submit" class="btn btn-danger rounded-pill w-100 fw-bold py-2 shadow-sm" id="submitLoginBtn">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top small text-muted">
                    Belum memiliki akun PartKu?
                    <a href="{{ route('register') }}" class="text-danger fw-bold text-decoration-none">Daftar Sekarang</a>
                </div>
                <div class="text-center mt-3 text-muted" style="font-size: 0.72rem;">
                    <i class="bi bi-shield-lock-fill text-success me-1"></i> Koneksi terenkripsi &amp; dilindungi standar keamanan sesi modern.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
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

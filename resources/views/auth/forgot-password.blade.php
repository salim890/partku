@extends('layouts.app')
@section('title', 'Lupa Password')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 12px;">
                <h4 class="fw-bold text-center mb-2">Lupa Password?</h4>
                <p class="text-muted text-center small mb-4">Masukkan email yang terdaftar. Kami akan mengirimkan tautan pembuatan password baru via mail server resmi PartKu.</p>
                
                @if(session('success'))
                    <div class="alert alert-success small mb-3">
                        <i class="bi bi-envelope-check-fill me-1"></i> {{ session('success') }}
                        
                        @if(session('reset_url'))
                            <div class="mt-3 pt-2 border-top text-center">
                                <a href="{{ session('reset_url') }}" class="btn btn-danger btn-sm fw-bold">
                                    <i class="bi bi-key-fill me-1"></i> Klik untuk Reset Password Sekarang
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('password.email') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Email Terdaftar</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="{{ old('email', 'sadalidim@gmail.com') }}" required autofocus>
                        </div>
                        <div class="form-text small text-muted">
                            Tip pengujian Mail Server Resend: Gunakan <strong>sadalidim@gmail.com</strong> atau email akun Anda.
                        </div>
                    </div>
                    <button type="submit" class="btn btn-danger w-100 fw-bold py-2 shadow-sm">
                        <i class="bi bi-send-fill me-1"></i> Kirim Link Reset Password
                    </button>
                </form>
                <div class="text-center mt-3 small">
                    <a href="{{ route('login') }}" class="text-muted text-decoration-none">
                        <i class="bi bi-arrow-left"></i> Kembali ke Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

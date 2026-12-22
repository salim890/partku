@extends('layouts.app')
@section('title', 'Verifikasi OTP')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 12px;">
                <div class="text-center mb-3">
                    <i class="bi bi-shield-check text-danger" style="font-size: 3rem;"></i>
                    <h4 class="fw-bold mt-2 mb-1">Verifikasi Email Akun</h4>
                    <p class="text-muted small mb-0">Kode OTP 6 digit telah dikirim ke <strong>{{ session('verify_email') }}</strong></p>
                </div>

                @if(session('success'))
                    <div class="alert alert-success small mb-3">
                        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                    </div>
                @endif

                @if(app()->environment('local', 'testing') && session('otp_hint'))
                    <div class="alert alert-info small mb-3 text-center">
                        <div>Kode OTP (Mode Pengembangan Lokal):</div>
                        <div class="fs-3 fw-bold text-dark my-1">{{ session('otp_hint') }}</div>
                        <button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="document.getElementById('otpInput').value='{{ session('otp_hint') }}'">
                            Isi Otomatis
                        </button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('verify.otp.submit') }}" method="POST">
                    @csrf
                    <div class="mb-4 text-center">
                        <label for="otpInput" class="form-label fw-bold small text-muted">Masukkan 6 Digit Kode OTP</label>
                        <input type="text" name="otp_code" id="otpInput" inputmode="numeric" pattern="[0-9]{6}" class="form-control text-center fs-2 fw-bold" maxlength="6" placeholder="000000" style="letter-spacing: 8px;" required autofocus autocomplete="one-time-code">
                        <small class="text-muted d-block mt-2">Maksimal 5 kali percobaan. Kode berlaku selama 10 menit.</small>
                    </div>
                    <button type="submit" class="btn btn-danger rounded-pill w-100 fw-bold py-2 shadow-sm">
                        <i class="bi bi-check-lg me-1"></i> Verifikasi Sekarang
                    </button>
                </form>

                <hr class="my-3">
                <form action="{{ route('verify.otp.resend') }}" method="POST" class="text-center">
                    @csrf
                    <p class="small text-muted mb-2">Tidak menerima kode atau kode sudah kedaluwarsa?</p>
                    <button type="submit" class="btn btn-outline-dark btn-sm rounded-pill px-4 fw-bold">
                        <i class="bi bi-arrow-clockwise me-1"></i> Kirim Ulang OTP (Cooldown 60 dtk)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

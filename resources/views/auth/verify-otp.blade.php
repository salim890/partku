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
                    <p class="text-muted small mb-0">Kode OTP telah dikirim melalui Mail Server PartKu ke <strong>{{ session('verify_email') }}</strong></p>
                </div>
                
                @if(session('success'))
                    <div class="alert alert-success small mb-3">
                        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                    </div>
                @endif

                @if(session('otp_hint'))
                    <div class="alert alert-info small mb-3 text-center">
                        <div>Kode verifikasi OTP untuk pengujian:</div>
                        <div class="fs-3 fw-bold text-dark letter-spacing-2 my-1">{{ session('otp_hint') }}</div>
                        <button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="document.getElementById('otpInput').value='{{ session('otp_hint') }}'">
                            Gunakan Kode Ini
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
                        <label class="form-label fw-bold small text-muted">Masukkan 6 Digit Kode OTP</label>
                        <input type="text" name="otp_code" id="otpInput" class="form-control text-center fs-2 fw-bold tracking-widest" maxlength="6" placeholder="000000" style="letter-spacing: 8px;" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-danger w-100 fw-bold py-2 shadow-sm">
                        <i class="bi bi-check-lg me-1"></i> Verifikasi Sekarang
                    </button>
                </form>

                <div class="text-center mt-3 small text-muted">
                    Tidak menerima kode? Periksa folder Spam atau hubungi admin.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

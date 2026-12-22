@extends('layouts.app')
@section('title', 'Daftar Akun Resmi PartKu')
@section('content')
<div class="container py-5" style="min-height: 75vh;">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="glass-panel border-0 shadow-sm p-4 p-md-5 rounded-4 bg-white">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 mb-3" style="width: 60px; height: 60px;">
                        <img src="{{ asset('images/honda-logo.png') }}" alt="PartKu Indonesia" style="height: 32px; object-fit: contain;">
                    </div>
                    <h4 class="fw-black mb-1">Buat Akun PartKu</h4>
                    <p class="text-muted small mb-0">Daftar untuk kemudahan belanja, lacak pesanan, dan layanan mekanik resmi</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger p-3 small mb-3 rounded-3">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('register') }}" method="POST" autocomplete="on">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Sesuai nama penerima pesanan" autocomplete="name" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="Masukkan alamat email aktif" autocomplete="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nomor HP / WhatsApp (Opsional)</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="Contoh: 081234567890" autocomplete="tel">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" autocomplete="new-password" required minlength="6">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Ulangi password Anda" autocomplete="new-password" required minlength="6">
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="terms" id="terms" required>
                        <label class="form-check-label small text-muted" for="terms">
                            Saya menyetujui <a href="{{ route('kebijakan') }}" target="_blank" class="text-danger fw-semibold">Kebijakan Privasi</a> dan <a href="{{ route('syarat') }}" target="_blank" class="text-danger fw-semibold">Syarat &amp; Ketentuan</a> PT PartKu Indonesia.
                        </label>
                    </div>
                    <button type="submit" class="btn btn-danger rounded-pill w-100 fw-bold py-2 shadow-sm">
                        <i class="bi bi-person-plus-fill me-1"></i> Daftar Akun Baru
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top small text-muted">
                    Sudah memiliki akun? <a href="{{ route('login') }}" class="text-danger fw-bold text-decoration-none">Masuk Sekarang</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

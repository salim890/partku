@extends(auth()->user()->role === 'admin' ? 'layouts.admin' : 'layouts.app')

@section('title', 'Profil & Keamanan Akun')

@section('content')
<div class="{{ auth()->user()->role === 'admin' ? 'container-fluid px-0' : 'container py-5' }}">
    <div class="mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            @if(auth()->user()->role !== 'admin')
                <span class="m3-chip mb-2"><i class="bi bi-shield-lock me-1"></i> PENGATURAN AKUN</span>
            @endif
            <h3 class="fw-bold mb-1">Profil &amp; Keamanan Akun</h3>
            <p class="text-muted small mb-0">Kelola informasi pribadi dan perbarui password akun <strong>{{ auth()->user()->name }}</strong> ({{ ucfirst(auth()->user()->role) }}).</p>
        </div>
        <a href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('customer.orders') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold">
            <i class="bi bi-arrow-left me-1"></i> {{ auth()->user()->role === 'admin' ? 'Kembali ke Dashboard' : 'Pesanan Saya' }}
        </a>
    </div>

    <div class="row g-4">
        {{-- Kartu Ringkasan Akun & Update Profil --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
                <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
                    <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center fw-bold fs-4 flex-shrink-0" style="width: 56px; height: 56px;">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h5 class="fw-bold mb-0 text-truncate">{{ $user->name }}</h5>
                        <div class="small text-muted text-truncate">{{ $user->email }}</div>
                        <span class="badge {{ $user->role === 'admin' ? 'bg-danger' : 'bg-dark' }} mt-1">
                            <i class="bi {{ $user->role === 'admin' ? 'bi-shield-check' : 'bi-person' }} me-1"></i>
                            {{ $user->role === 'admin' ? 'Administrator Resmi' : 'Pelanggan Terdaftar' }}
                        </span>
                    </div>
                </div>

                <h6 class="fw-bold mb-3"><i class="bi bi-person-lines-fill text-danger me-2"></i>Informasi Profil</h6>
                <form action="{{ route('profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Nomor HP / WhatsApp</label>
                        <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="Contoh: 081234567890">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-dark rounded-pill w-100 fw-bold py-2">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Profil
                    </button>
                </form>
            </div>
        </div>

        {{-- Kartu Ganti Password --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
                <div class="pb-3 mb-4 border-bottom">
                    <h5 class="fw-bold mb-1"><i class="bi bi-key-fill text-danger me-2"></i>Keamanan &amp; Ganti Password</h5>
                    <p class="small text-muted mb-0">Pastikan Anda menggunakan password yang kuat dan tidak membagikan kepada siapa pun.</p>
                </div>

                <form action="{{ route('profile.password') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password Lama <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="current_password" id="currPwd" class="form-control @error('current_password') is-invalid @enderror" placeholder="Masukkan password saat ini" required autocomplete="current-password">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePwdField('currPwd', this)"><i class="bi bi-eye"></i></button>
                        </div>
                        @error('current_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password" id="newPwd" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required minlength="8" autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePwdField('newPwd', this)" aria-label="Tampilkan password baru"><i class="bi bi-eye"></i></button>
                        </div>
                        @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="password_confirmation" id="cfmPwd" class="form-control" placeholder="Ulangi password baru" required minlength="8" autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePwdField('cfmPwd', this)" aria-label="Tampilkan konfirmasi password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>

                    <div class="alert alert-light border small text-muted mb-4">
                        <i class="bi bi-info-circle-fill text-primary me-1"></i>
                        Password akan divalidasi terhadap password lama Anda dan disimpan terenkripsi menggunakan algoritma <strong>bcrypt</strong>. Sesi aktif Anda akan diregenerasi otomatis setelah berhasil diubah.
                    </div>

                    <button type="submit" class="btn btn-danger rounded-pill w-100 fw-bold py-2">
                        <i class="bi bi-shield-check me-1"></i> Perbarui Password Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function togglePwdField(id, btn) {
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>
@endpush

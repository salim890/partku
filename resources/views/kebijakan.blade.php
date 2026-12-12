@extends('layouts.app')

@section('title', 'Kebijakan Privasi')
@section('meta_description', 'Kebijakan Privasi resmi PartKu dalam pengelolaan dan perlindungan data pribadi pelanggan sesuai UU PDP.')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="glass-panel p-4 p-md-5 rounded-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <span class="m3-chip mb-2"><i class="bi bi-shield-lock-fill me-1"></i> DOKUMEN RESMI</span>
                        <h1 class="display-6 fw-bold mb-1">Kebijakan Privasi PartKu</h1>
                        <p class="text-muted small mb-0">Terakhir diperbarui: 12 Desember 2026 • Sesuai UU No. 27 Tahun 2022 (UU PDP)</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('syarat') }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">Syarat & Ketentuan</a>
                        <a href="{{ route('faq') }}" class="btn btn-outline-danger btn-sm rounded-pill px-3">FAQ</a>
                    </div>
                </div>
                <hr class="opacity-25">

                <div class="row g-4 mt-2">
                    <div class="col-md-6">
                        <div class="m3-surface-card p-4 h-100">
                            <h5 class="fw-bold d-flex align-items-center gap-2 mb-3">
                                <span class="m3-icon-badge"><i class="bi bi-person-vcard"></i></span>
                                1. Data yang Kami Kumpulkan
                            </h5>
                            <p class="text-muted small mb-0">
                                PartKu mengumpulkan data yang diperlukan untuk memproses transaksi secara akurat: nama lengkap, alamat email, nomor WhatsApp aktif, alamat pengiriman, serta bukti transfer yang Anda unggah secara sukarela pada proses checkout.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="m3-surface-card p-4 h-100">
                            <h5 class="fw-bold d-flex align-items-center gap-2 mb-3">
                                <span class="m3-icon-badge"><i class="bi bi-truck"></i></span>
                                2. Penggunaan & Pengiriman
                            </h5>
                            <p class="text-muted small mb-0">
                                Data pribadi Anda digunakan untuk verifikasi pesanan, pengiriman melalui mitra ekspedisi resmi (JNE, J&amp;T Express, SiCepat), layanan purnajual, serta konsultasi teknis mekanik PartKu. Kami tidak pernah menjual data Anda kepada pihak ketiga.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="m3-surface-card p-4 h-100">
                            <h5 class="fw-bold d-flex align-items-center gap-2 mb-3">
                                <span class="m3-icon-badge"><i class="bi bi-lock-fill"></i></span>
                                3. Keamanan & Enkripsi
                            </h5>
                            <p class="text-muted small mb-0">
                                Seluruh kredensial akun dienkripsi dengan hashing standar industri (Bcrypt), rute administratif dilindungi kontrol akses berbasis peran, transaksi pembayaran dilengkapi validasi integritas server-side, dan webhook diverifikasi menggunakan HMAC-SHA256.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="m3-surface-card p-4 h-100">
                            <h5 class="fw-bold d-flex align-items-center gap-2 mb-3">
                                <span class="m3-icon-badge"><i class="bi bi-check2-circle"></i></span>
                                4. Hak Subjek Data
                            </h5>
                            <p class="text-muted small mb-0">
                                Anda berhak mengakses, memperbarui, atau mengajukan penghapusan data pribadi Anda kapan saja dengan menghubungi layanan pelanggan resmi kami di <a href="mailto:halo@partku.id" class="text-danger fw-semibold">halo@partku.id</a> atau melalui halaman <a href="{{ route('kontak') }}" class="text-danger fw-semibold">Kontak Resmi</a>.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

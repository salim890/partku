@extends('layouts.app')

@section('title', 'Tentang Kami')
@section('meta_description', 'Mengenal PartKu Indonesia: toko sparepart motor matic Honda 100% original dengan layanan konsultasi mekanik gratis sejak 2024.')

@section('content')
<div class="container py-5">
    <div class="glass-dark rounded-4 p-4 p-md-5 mb-5 text-white">
        <span class="m3-chip m3-chip-dark mb-3"><i class="bi bi-shop me-1"></i> TENTANG PARTKU</span>
        <h1 class="display-5 fw-black mb-2 split-reveal">Sparepart Tepat, Konsultasi Gratis.</h1>
        <p class="text-white text-opacity-75 mb-0" style="max-width: 600px;">
            Lahir dari pengalaman bengkel nyata untuk membantu pemilik motor matic Honda mendapatkan part 100% original tanpa takut salah beli.
        </p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="glass-panel rounded-4 p-4 p-md-5 mb-4">
                <h3 class="fw-black mb-3">Cerita Kami</h3>
                <p class="text-muted">PartKu lahir dari pengalaman sederhana: sulitnya mencari sparepart original Honda untuk motor matic di pasar online tanpa risiko barang tiruan, dan minimnya tempat bertanya saat motor bermasalah.</p>
                <p class="text-muted">Berawal dari bengkel kecil di tahun 2024, kami membawa keahlian mekanik langsung ke ranah digital. Misi kami sederhana: <strong>menyediakan sparepart original Honda yang pasti asli, dengan harga wajar, didampingi konsultasi gratis</strong> untuk setiap pelanggan.</p>
                <p class="text-muted mb-0">Sampai hari ini, PartKu telah melayani ratusan pelanggan di seluruh Indonesia dengan sistem katalog berbasis diagram skema resmi.</p>
            </div>

            <div class="row g-4 mb-4" data-motion-stagger>
                <div class="col-md-6" data-motion-item>
                    <div class="glass-panel rounded-4 p-4 h-100 tactile-card">
                        <span class="m3-icon-badge mb-3"><i class="bi bi-eye-fill"></i></span>
                        <h4 class="fw-black">Visi</h4>
                        <p class="text-muted mb-0">Menjadi toko sparepart motor Honda matic online paling terpercaya di Indonesia, dengan pelayanan konsultasi yang ramah, akurat, dan solutif.</p>
                    </div>
                </div>
                <div class="col-md-6" data-motion-item>
                    <div class="glass-panel rounded-4 p-4 h-100 tactile-card">
                        <span class="m3-icon-badge mb-3"><i class="bi bi-bullseye"></i></span>
                        <h4 class="fw-black">Misi</h4>
                        <ul class="text-muted mb-0 ps-3 vstack gap-1 small">
                            <li>Menyediakan sparepart original Honda 100% asli bergaransi.</li>
                            <li>Memberikan konsultasi diagnosa gratis untuk setiap pengendara.</li>
                            <li>Menghadirkan diagram part interaktif agar tidak salah kode part.</li>
                            <li>Mengirim pesanan cepat dengan standar packing aman.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="{{ route('katalog') }}" class="btn btn-danger btn-lg rounded-pill px-5 fw-bold">
                    <i class="bi bi-grid me-2"></i>Jelajahi Katalog PartKu
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

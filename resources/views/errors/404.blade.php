@extends('layouts.app')

@section('title', '404 - Halaman Tidak Ditemukan')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="glass-panel rounded-4 p-5 text-center my-4">
                <span class="m3-chip mb-3"><i class="bi bi-compass me-1"></i> ERROR 404</span>
                <div class="display-1 fw-black text-danger mb-2" style="letter-spacing: -0.05em;">404</div>
                <h2 class="fw-bold mb-3">Jalur Suku Cadang Tidak Ditemukan</h2>
                <p class="text-muted mb-4">
                    Halaman atau produk yang Anda cari mungkin telah dipindahkan, diganti kode part-nya, atau URL tidak sesuai.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('home') }}" class="btn btn-danger rounded-pill px-4 py-2 fw-bold">
                        <i class="bi bi-house-door-fill me-1"></i> Kembali ke Beranda
                    </a>
                    <a href="{{ route('katalog') }}" class="btn btn-outline-dark rounded-pill px-4 py-2 fw-bold">
                        <i class="bi bi-grid me-1"></i> Jelajahi Katalog
                    </a>
                    <button type="button" class="btn btn-light rounded-pill px-4 py-2 fw-bold border" onclick="window.openCommandPalette && window.openCommandPalette()">
                        <i class="bi bi-search me-1"></i> Cari Cepat (Ctrl+K)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

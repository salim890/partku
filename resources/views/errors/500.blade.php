@extends('layouts.app')

@section('title', '500 - Gangguan Server')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="glass-panel rounded-4 p-5 text-center my-4">
                <span class="m3-chip mb-3"><i class="bi bi-wrench-adjustable-circle me-1"></i> ERROR 500</span>
                <div class="display-1 fw-black text-danger mb-2" style="letter-spacing: -0.05em;">500</div>
                <h2 class="fw-bold mb-3">Sedang Ada Pemeliharaan Mesin Server</h2>
                <p class="text-muted mb-4">
                    Terjadi gangguan teknis sementara di server kami. Tim teknisi PartKu sedang menanganinya. Silakan muat ulang dalam beberapa saat.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('home') }}" class="btn btn-danger rounded-pill px-4 py-2 fw-bold">
                        <i class="bi bi-arrow-clockwise me-1"></i> Kembali ke Beranda
                    </a>
                    <a href="{{ route('kontak') }}" class="btn btn-outline-dark rounded-pill px-4 py-2 fw-bold">
                        <i class="bi bi-headset me-1"></i> Hubungi Bantuan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

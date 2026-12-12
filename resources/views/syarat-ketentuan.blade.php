@extends('layouts.app')

@section('title', 'Syarat & Ketentuan')
@section('meta_description', 'Syarat dan Ketentuan transaksi, garansi keaslian suku cadang Honda, pengiriman, dan pengembalian di PartKu.')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="glass-panel p-4 p-md-5 rounded-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <span class="m3-chip mb-2"><i class="bi bi-file-earmark-text-fill me-1"></i> KETENTUAN LAYANAN</span>
                        <h1 class="display-6 fw-bold mb-1">Syarat &amp; Ketentuan</h1>
                        <p class="text-muted small mb-0">Berlaku untuk seluruh transaksi di platform PartKu</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('kebijakan') }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">Kebijakan Privasi</a>
                        <a href="{{ route('faq') }}" class="btn btn-outline-danger btn-sm rounded-pill px-3">FAQ</a>
                    </div>
                </div>
                <hr class="opacity-25">

                <div class="vstack gap-3 mt-4">
                    <div class="m3-surface-card p-4">
                        <h5 class="fw-bold mb-2">1. Keaslian Produk (100% Honda Genuine Parts)</h5>
                        <p class="text-muted small mb-0">
                            Seluruh suku cadang yang dijual melalui PartKu dijamin keasliannya sesuai spesifikasi Honda Genuine Parts (HGP) / Astra Honda Motor. Setiap part number tervalidasi dengan sistem diagram katalog resmi kami.
                        </p>
                    </div>
                    <div class="m3-surface-card p-4">
                        <h5 class="fw-bold mb-2">2. Pemesanan, Harga &amp; Pembayaran</h5>
                        <p class="text-muted small mb-0">
                            Harga produk dan biaya pengiriman dihitung secara akurat oleh server pada saat checkout. Pesanan dengan metode transfer manual atau QRIS wajib diselesaikan maksimal dalam 24 jam. Pesanan yang melewati batas waktu 24 jam akan dibatalkan otomatis oleh sistem agar stok kembali tersedia untuk pelanggan lain.
                        </p>
                    </div>
                    <div class="m3-surface-card p-4">
                        <h5 class="fw-bold mb-2">3. Pengiriman &amp; Pelacakan Resi</h5>
                        <p class="text-muted small mb-0">
                            Pesanan yang telah terverifikasi lunas akan dikemas dengan proteksi aman (bubble wrap &amp; kardus standar bengkel) dan dikirim pada hari kerja yang sama untuk pembayaran sebelum pukul 15.00 WIB. Nomor resi dapat dipantau kapan saja melalui menu <a href="{{ route('order.track') }}" class="text-danger fw-semibold">Lacak Pesanan</a>.
                        </p>
                    </div>
                    <div class="m3-surface-card p-4">
                        <h5 class="fw-bold mb-2">4. Garansi Retur &amp; Kesesuaian Part</h5>
                        <p class="text-muted small mb-0">
                            Klaim pengembalian atau penukaran diterima maksimal 3x24 jam setelah barang diterima dengan menyertakan video unboxing utuh serta kondisi segel kemasan part belum dibuka atau dipasang. Jika kesalahan berasal dari rekomendasi PartKu, biaya retur 100% ditanggung oleh kami.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

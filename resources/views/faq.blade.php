@extends('layouts.app')

@section('title', 'FAQ - Pertanyaan Umum')
@section('meta_description', 'Jawaban lengkap seputar keaslian sparepart Honda PartKu, konsultasi mekanik gratis, pengiriman, dan cara lacak pesanan.')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="text-center mb-5">
                <span class="m3-chip mb-2"><i class="bi bi-question-circle-fill me-1"></i> PUSAT BANTUAN</span>
                <h1 class="display-5 fw-bold mb-2">Frequently Asked Questions</h1>
                <p class="text-muted mx-auto" style="max-width: 600px;">
                    Temukan jawaban cepat seputar suku cadang Honda Genuine Parts, proses pemesanan, hingga layanan konsultasi mekanik PartKu.
                </p>
            </div>

            @php
                $faqs = [
                    [
                        'q' => 'Apakah semua sparepart di PartKu 100% Original Honda (AHM)?',
                        'a' => 'Ya, 100% original. Setiap produk memiliki kode part resmi (Part Number) yang dapat Anda cocokkan langsung melalui fitur Diagram Part interaktif kami maupun kemasan resmi Astra Honda Motor.',
                    ],
                    [
                        'q' => 'Bagaimana jika saya bingung menentukan kode part yang cocok untuk motor saya?',
                        'a' => 'Anda bisa menggunakan fitur Diagram Part berdasarkan model motor (Beat, Vario, PCX, Scoopy, Genio, ADV) atau langsung menghubungi mekanik kami melalui Live Chat Konsultasi secara gratis sebelum membeli.',
                    ],
                    [
                        'q' => 'Apakah saya bisa belanja tanpa membuat akun terlebih dahulu?',
                        'a' => 'Bisa. PartKu mendukung Guest Checkout tanpa login. Setelah checkout, simpan Nomor Order dan Email Anda untuk mengunggah bukti transfer dan memantau pengiriman di halaman Lacak Pesanan.',
                    ],
                    [
                        'q' => 'Berapa lama batas waktu pembayaran setelah checkout?',
                        'a' => 'Batas waktu pembayaran adalah 24 jam sejak pesanan dibuat. Setelah mengunggah bukti transfer di halaman invoice, admin kami akan segera memverifikasi dan memproses pengemasan.',
                    ],
                    [
                        'q' => 'Bagaimana cara menggunakan kode promo PARTKU10?',
                        'a' => 'Masukkan kode PARTKU10 pada kolom Kode Promo di halaman Checkout. Sistem akan otomatis memotong 10% dari total harga produk Anda.',
                    ],
                    [
                        'q' => 'Apakah bisa ambil langsung di bengkel/toko (COD)?',
                        'a' => 'Tentu! Pilih metode pengiriman "Ambil di Tempat / COD (Rp 0)" saat checkout dan kunjungi toko kami di Gamer, Kec. Pekalongan Timur, Kota Pekalongan pada jam operasional.',
                    ],
                ];
            @endphp

            <div class="accordion vstack gap-3" id="faqAccordion">
                @foreach($faqs as $idx => $item)
                    <div class="accordion-item glass-panel border-0 rounded-4 overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button {{ $idx === 0 ? '' : 'collapsed' }} fw-bold bg-transparent shadow-none py-4 px-4" type="button" data-bs-toggle="collapse" data-bs-target="#faqItem{{ $idx }}">
                                <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill me-3 px-2 py-1">0{{ $idx + 1 }}</span>
                                {{ $item['q'] }}
                            </button>
                        </h2>
                        <div id="faqItem{{ $idx }}" class="accordion-collapse collapse {{ $idx === 0 ? 'show' : '' }}" data-bs-parent="#faqAccordion">
                            <div class="accordion-body pt-0 pb-4 px-4 text-muted">
                                {{ $item['a'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="glass-panel rounded-4 p-4 mt-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h5 class="fw-bold mb-1">Masih ada pertanyaan teknis?</h5>
                    <p class="text-muted small mb-0">Tim mekanik & CS kami siap membantu diagnosa kerusakan maupun cek kecocokan part.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('konsultasi') }}" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="bi bi-chat-dots-fill me-1"></i> Konsultasi Gratis
                    </a>
                    <a href="{{ route('kontak') }}" class="btn btn-outline-dark rounded-pill px-4 fw-bold">
                        Kontak Resmi
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

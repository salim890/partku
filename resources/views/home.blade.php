@extends('layouts.app')

@section('title', 'Toko Sparepart Original Honda AHM & Konsultasi Mekanik Gratis')
@section('meta_description', 'PartKu - Toko sparepart original Honda matic resmi AHM (Beat, Vario, PCX, Scoopy, Genio, ADV) bergaransi dengan diagram part interaktif, lacak pesanan, dan konsultasi mekanik gratis.')

@section('content')

{{-- ==========================================
     1. HERO SECTION (VANTA.JS NET + PARALLAX + SPLIT TEXT + ROUGH NOTATION + SCRAMBLE)
     ========================================== --}}
<section class="hero-vanta-shell">
    <div id="hero-vanta-bg" aria-hidden="true"></div>
    <div class="hero-radial-glow" aria-hidden="true"></div>

    <div class="container hero-content-layer" id="hero-foreground-parallax">
        <div class="row align-items-center g-5">
            <div class="col-lg-7 text-center text-lg-start">
                <div class="d-inline-flex align-items-center gap-2 m3-chip m3-chip-dark mb-4">
                    <span class="rounded-circle bg-danger d-inline-block" style="width: 8px; height: 8px;"></span>
                    <span data-scramble data-scramble-duration="850">GENUINE HONDA PARTS // ID-PK-2026</span>
                </div>

                <h1 class="display-3 fw-black mb-4 lh-1 split-reveal">
                    Sparepart <span class="text-danger" data-rough-notation="highlight" data-rough-color="rgba(255, 46, 0, 0.35)">Original</span>,<br>
                    Performa <span data-rough-notation="underline" data-rough-color="#f59e0b">Presisi</span><br>
                    Tanpa Kompromi.
                </h1>

                <p class="fs-5 text-white text-opacity-75 mb-4 mx-auto mx-lg-0" style="max-width: 560px;">
                    Temukan suku cadang resmi Honda matic untuk Beat, Vario, PCX, Scoopy, hingga ADV. Bingung diagnosa? Konsultasi langsung dengan mekanik <span class="text-white fw-bold">PartKu</span> — gratis!
                </p>

                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start mb-4">
                    <a href="{{ route('katalog') }}" class="btn btn-danger btn-lg rounded-pill px-4 py-3 fw-bold scramble-hover">
                        <i class="bi bi-grid-fill me-2"></i>Jelajahi Katalog
                    </a>
                    <a href="{{ route('konsultasi') }}"
                       class="btn btn-outline-light btn-lg rounded-pill px-4 py-3 fw-bold"
                       onclick="if(window.openCustomerChat){ event.preventDefault(); window.openCustomerChat(); }">
                        <i class="bi bi-chat-dots-fill me-2"></i>Konsultasi Gratis
                    </a>
                    <button type="button"
                            class="btn btn-dark border border-white border-opacity-25 btn-lg rounded-pill px-4 py-3 fw-bold"
                            onclick="window.openCommandPalette && window.openCommandPalette()">
                        <i class="bi bi-search me-2 text-warning"></i>Cari Part <span class="kbd-badge ms-1 text-dark">Ctrl+K</span>
                    </button>
                </div>

                <div class="d-flex flex-wrap gap-4 justify-content-center justify-content-lg-start pt-2 small text-white text-opacity-75 font-mono-tech">
                    <span><i class="bi bi-patch-check-fill text-danger me-1"></i>100% AHM GENUINE</span>
                    <span><i class="bi bi-lightning-fill text-warning me-1"></i>SAME-DAY DISPATCH</span>
                    <span><i class="bi bi-shield-lock-fill text-info me-1"></i>GARANSI RETUR 3X24 JAM</span>
                </div>
            </div>

            <div class="col-lg-5 d-none d-lg-block">
                <div class="glass-dark rounded-4 p-4" id="hero-visual-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="font-mono-tech small text-warning">TELEMETRY // KATALOG LIVE</span>
                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 rounded-pill">ONLINE</span>
                    </div>
                    <div class="p-4 rounded-4 text-center mb-3" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);">
                        <i class="bi bi-scooter text-danger" style="font-size: 7.5rem; filter: drop-shadow(0 0 28px rgba(255,46,0,0.45));"></i>
                        <div class="mt-2 font-display fw-bold fs-4">PartKu Garage Hub</div>
                        <div class="small text-white text-opacity-75">Presisi Kode Part &amp; Diagram Skema</div>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-2 rounded-3" style="background: rgba(255,255,255,0.05);">
                                <div class="fs-5 fw-black text-white font-mono-tech" data-scramble>{{ $totalProductsCount ?? 40 }}+</div>
                                <div class="text-white text-opacity-50" style="font-size: 0.7rem;">SKU PART</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3" style="background: rgba(255,255,255,0.05);">
                                <div class="fs-5 fw-black text-warning font-mono-tech" data-scramble>6 MODEL</div>
                                <div class="text-white text-opacity-50" style="font-size: 0.7rem;">MATIC HONDA</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3" style="background: rgba(255,255,255,0.05);">
                                <div class="fs-5 fw-black text-danger font-mono-tech" data-scramble>10% OFF</div>
                                <div class="text-white text-opacity-50" style="font-size: 0.7rem;">PARTKU10</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ==========================================
     2. INFINITE SMOOTH MARQUEE
     ========================================== --}}
<div class="partku-marquee" aria-label="Model Motor & Keunggulan PartKu">
    <div class="partku-marquee-track">
        @for($loopCopy = 0; $loopCopy < 2; $loopCopy++)
            <div class="marquee-item"><i class="bi bi-lightning-charge-fill text-danger"></i> HONDA BEAT FI / ESP</div>
            <div class="marquee-item"><i class="bi bi-gear-fill text-warning"></i> HONDA VARIO 125 / 150 / 160</div>
            <div class="marquee-item"><i class="bi bi-shield-check text-danger"></i> 100% AHM GENUINE PARTS</div>
            <div class="marquee-item"><i class="bi bi-scooter text-warning"></i> HONDA PCX 150 / 160</div>
            <div class="marquee-item"><i class="bi bi-disc-fill text-danger"></i> HONDA SCOOPY &amp; GENIO</div>
            <div class="marquee-item"><i class="bi bi-compass-fill text-warning"></i> HONDA ADV 150 / 160</div>
            <div class="marquee-item"><i class="bi bi-chat-dots-fill text-danger"></i> KONSULTASI MEKANIK GRATIS</div>
        @endfor
    </div>
</div>

{{-- ==========================================
     3. BENTO GRID LAYOUT (MATERIAL YOU + GLASSMORPHISM)
     ========================================== --}}
<section class="py-5">
    <div class="container py-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
            <div>
                <span class="m3-chip mb-2">BENTO OVERVIEW</span>
                <h2 class="display-6 fw-black mb-0 split-reveal">Ekosistem <span data-rough-notation="underline" data-rough-color="#e11d48">PartKu</span></h2>
            </div>
            <a href="{{ route('katalog') }}" class="btn btn-outline-dark rounded-pill px-4 fw-bold btn-sm">
                Semua Produk <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="bento-grid" data-motion-stagger>
            {{-- Bento 1: Promo Voucher Interactive Card --}}
            <div class="bento-card bento-span-7 glass-dark d-flex flex-column justify-content-between" data-motion-item>
                <div class="d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <span class="m3-chip m3-chip-dark mb-3">PROMO AKTIF // VOUCHER</span>
                        <h3 class="display-6 fw-black mb-2">Diskon 10% Semua Part Original</h3>
                        <p class="text-white text-opacity-75 mb-4" style="max-width: 440px;">
                            Gunakan kode promo resmi saat checkout untuk potongan langsung 10% tanpa minimum belanja.
                        </p>
                    </div>
                    <i class="bi bi-ticket-perforated-fill text-danger d-none d-sm-block" style="font-size: 3.5rem; opacity: 0.85;"></i>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <button type="button" class="btn btn-light rounded-pill px-4 py-2 fw-black font-mono-tech text-danger" onclick="copyVoucherCode('PARTKU10')">
                        <i class="bi bi-clipboard-check me-2"></i>PARTKU10
                    </button>
                    <button type="button" class="btn btn-outline-light rounded-pill px-4 py-2 fw-bold btn-sm" onclick="window.openBottomSheet && window.openBottomSheet('promoBottomSheet')">
                        Syarat &amp; Cara Pakai
                    </button>
                </div>
            </div>

            {{-- Bento 2: Diagram Part Interaktif --}}
            <div class="bento-card bento-span-5 glass-panel d-flex flex-column justify-content-between" data-motion-item>
                <div>
                    <span class="m3-chip mb-3">SKEMA KOMPONEN</span>
                    <h4 class="fw-black mb-2">Cari Lewat Diagram Part</h4>
                    <p class="text-muted small mb-3">
                        Pilih model motor Anda dan temukan kode part presisi berdasarkan skema Mesin, CVT, Pengereman, atau Kelistrikan.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach(['Beat', 'Vario', 'PCX', 'Scoopy'] as $motorShortcut)
                        <a href="{{ route('diagram.show', [$motorShortcut, 'CVT']) }}" class="btn btn-sm btn-light border rounded-pill fw-bold px-3">
                            {{ $motorShortcut }}
                        </a>
                    @endforeach
                    <a href="{{ route('diagram') }}" class="btn btn-sm btn-danger rounded-pill fw-bold px-3 ms-auto">
                        Buka Diagram <i class="bi bi-arrow-up-right"></i>
                    </a>
                </div>
            </div>

            {{-- Bento 3-6: 4 Kategori Unggulan --}}
            @foreach($categories as $cat)
                <a href="{{ route('katalog', ['category' => $cat['name']]) }}"
                   class="bento-card bento-span-3 m3-surface-card text-decoration-none text-dark d-flex flex-column justify-content-between"
                   data-motion-item>
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="rounded-4 d-inline-flex align-items-center justify-content-center"
                             style="width: 56px; height: 56px; background: {{ $cat['color'] }}18; color: {{ $cat['color'] }};">
                            <i class="bi {{ $cat['icon'] }} fs-3"></i>
                        </div>
                        <i class="bi bi-arrow-up-right text-muted"></i>
                    </div>
                    <div>
                        <h5 class="fw-black mb-1">{{ $cat['name'] }}</h5>
                        <p class="text-muted small mb-0">{{ $cat['desc'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ==========================================
     4. PINNED FEATURE SECTION + LOTTIE ANIMATION
     ========================================== --}}
<section class="container my-4">
    <div class="pinned-features-section p-4 p-lg-5" id="pinned-features-wrapper">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <span class="m3-chip m3-chip-dark mb-3">ENGINEERING WORKFLOW</span>
                <h2 class="display-6 fw-black mb-4">Kenapa Pengendara Honda Memilih PartKu?</h2>

                @php
                    $features = [
                        [
                            'badge' => 'STEP 01 // AUTENTIKASI',
                            'title' => '100% Original Honda Genuine Parts',
                            'desc'  => 'Setiap suku cadang diverifikasi berdasarkan Part Number resmi AHM untuk daya tahan maksimal dan presisi pemasangan.',
                            'metric'=> 'VERIFIED AHM',
                        ],
                        [
                            'badge' => 'STEP 02 // SKEMA DIAGRAM',
                            'title' => 'Anti Salah Beli Berkat Diagram Part',
                            'desc'  => 'Cocokkan komponen langsung dari skema motor Beat, Vario, PCX, Scoopy, Genio, dan ADV sebelum memesan.',
                            'metric'=> '6 MODEL MATIC',
                        ],
                        [
                            'badge' => 'STEP 03 // LIVE MEKANIK',
                            'title' => 'Diagnosa & Konsultasi Gratis',
                            'desc'  => 'CVT gredek, tarikan berat, atau aki soak? Kirim keluhan ke tim mekanik PartKu lewat Live Chat secara gratis.',
                            'metric'=> 'RESPON CEPAT',
                        ],
                        [
                            'badge' => 'STEP 04 // LOGISTIK',
                            'title' => 'Lacak Pesanan & Garansi Retur',
                            'desc'  => 'Pantau nomor resi secara real-time, keamanan transaksi terenkripsi, dan garansi retur 3x24 jam jika part tidak sesuai.',
                            'metric'=> 'GARANSI 3X24J',
                        ],
                    ];
                @endphp

                <div class="vstack gap-2">
                    @foreach($features as $idx => $feat)
                        <div class="pinned-step-item {{ $idx === 0 ? 'is-active' : '' }}"
                             data-badge="{{ $feat['badge'] }}"
                             data-title="{{ $feat['title'] }}"
                             data-desc="{{ $feat['desc'] }}"
                             data-metric="{{ $feat['metric'] }}">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">{{ $feat['title'] }}</span>
                                <span class="font-mono-tech small text-warning">{{ sprintf('0%d', $idx + 1) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-6">
                <div class="glass-dark rounded-4 p-4 p-lg-5 text-center">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="font-mono-tech small text-danger" id="pinnedStageBadge">{{ $features[0]['badge'] }}</span>
                        <span class="badge bg-warning text-dark rounded-pill font-mono-tech" id="pinnedStageMetric">{{ $features[0]['metric'] }}</span>
                    </div>

                    {{-- Lottie Slow Loop Illustration --}}
                    <div id="partku-lottie-container" class="mx-auto my-2" style="width: 220px; height: 220px;" aria-label="Animasi Teknikal PartKu"></div>

                    <h3 class="fw-black mt-3 mb-2" id="pinnedStageTitle">{{ $features[0]['title'] }}</h3>
                    <p class="text-white text-opacity-75 mb-4" id="pinnedStageDesc">{{ $features[0]['desc'] }}</p>

                    <a href="{{ route('konsultasi') }}" class="btn btn-danger rounded-pill px-4 fw-bold">
                        Mulai Konsultasi Sekarang <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ==========================================
     5. HORIZONTAL SCROLL SHOWCASE (FLAGSHIP PARTS)
     ========================================== --}}
<section class="horizontal-showcase-section py-5" id="horizontal-showcase-wrapper">
    <div class="container mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
            <div>
                <span class="m3-chip mb-2">HORIZONTAL GARAGE SHOWCASE</span>
                <h2 class="display-6 fw-black mb-1 split-reveal">Katalog Pilihan Mekanik</h2>
                <p class="text-muted mb-0">Geser ke samping untuk menelusuri suku cadang paling diminati.</p>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-pill overflow-hidden d-none d-lg-block" style="width: 140px; height: 6px; background: rgba(0,0,0,0.1);">
                    <div id="horizontalProgressFill" style="width: 0%; height: 100%; background: var(--md-primary);"></div>
                </div>
                <a href="{{ route('katalog') }}" class="btn btn-outline-danger rounded-pill btn-sm fw-bold px-3">Buka Katalog</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="horizontal-track" id="horizontal-track">
            @foreach($showcaseProducts as $product)
                <div class="horizontal-card">
                    <div class="card product-card h-100 tactile-card">
                        <div class="media-shimmer-wrap d-flex align-items-center justify-content-center p-3 border-bottom" style="height: 200px;">
                            <img src="{{ $product->image_url }}"
                                 class="shimmer-img"
                                 loading="lazy"
                                 decoding="async"
                                 style="max-width: 100%; max-height: 100%; object-fit: contain;"
                                 alt="{{ $product->name }}">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill" style="font-size: 0.7rem;">{{ $product->category }}</span>
                                <span class="part-number-badge">{{ $product->part_number }}</span>
                            </div>
                            <a href="{{ route('produk.detail', $product->slug) }}" class="text-decoration-none text-dark">
                                <div class="product-title mb-2">{{ $product->name }}</div>
                            </a>
                            <div class="mt-auto pt-2">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-black fs-5 text-danger">{{ $product->formatted_price }}</span>
                                    <small class="text-success fw-bold"><i class="bi bi-check-circle-fill"></i> {{ $product->total_stock }} pcs</small>
                                </div>
                                <form action="{{ route('cart.add', $product->id) }}" method="POST" class="js-ajax-cart">
                                    @csrf
                                    <input type="hidden" name="qty" value="1">
                                    <button type="submit" class="btn btn-danger btn-sm rounded-pill w-100 fw-bold">
                                        <i class="bi bi-cart-plus me-1"></i> Tambah ke Keranjang
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ==========================================
     6. PRODUK POPULER GRID (SKELETON SHIMMER + MOTION ONE + ANCHORED POPOVER)
     ========================================== --}}
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="m3-chip mb-2">TOP PICKS</span>
                <h2 class="display-6 fw-black mb-1 split-reveal">Produk Populer</h2>
                <p class="text-muted mb-0">Suku cadang original paling sering dipesan oleh bengkel &amp; pemilik motor</p>
            </div>
            <button type="button"
                    class="btn btn-light border rounded-pill btn-sm fw-bold px-3"
                    data-popover-trigger="authenticityPopover"
                    onclick="window.toggleAnchoredPopover && window.toggleAnchoredPopover(this, 'authenticityPopover')">
                <i class="bi bi-patch-check-fill text-danger me-1"></i> Info Keaslian
            </button>
        </div>

        <div class="row g-4" data-motion-stagger>
            @forelse ($popularProducts as $product)
                <div class="col-12 col-sm-6 col-md-4 col-lg-3" data-motion-item>
                    <div class="card product-card h-100 tactile-card">
                        <div class="media-shimmer-wrap d-flex align-items-center justify-content-center p-3 border-bottom" style="height: 210px;">
                            <img src="{{ $product->image_url }}"
                                 class="shimmer-img"
                                 loading="lazy"
                                 decoding="async"
                                 style="max-width: 100%; max-height: 100%; object-fit: contain;"
                                 alt="{{ $product->name }}">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <span class="badge bg-danger bg-opacity-10 text-danger mb-2 align-self-start rounded-pill" style="font-size: 0.7rem;">{{ $product->category }}</span>
                            <a href="{{ route('produk.detail', $product->slug) }}" class="text-decoration-none text-dark">
                                <div class="product-title mb-2">{{ $product->name }}</div>
                            </a>
                            <div class="part-number-badge mb-2 align-self-start">{{ $product->part_number }}</div>
                            <div class="d-flex align-items-center gap-1 mb-2" style="font-size: 0.75rem;">
                                <span class="text-warning">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi bi-star{{ $i <= round($product->average_rating) ? '-fill' : '' }}"></i>
                                    @endfor
                                </span>
                                <span class="text-muted ms-1">{{ $product->review_count }} ulasan</span>
                            </div>
                            <div class="mt-auto">
                                <div class="fw-black fs-5 text-danger mb-1">{{ $product->formatted_price }}</div>
                                <div class="text-success small fw-bold mb-2"><i class="bi bi-check-circle-fill"></i> READY STOK</div>
                                <form action="{{ route('cart.add', $product->id) }}" method="POST" class="js-ajax-cart">
                                    @csrf
                                    <input type="hidden" name="qty" value="1">
                                    <button type="submit" class="btn btn-danger btn-sm rounded-pill w-100 fw-bold">
                                        <i class="bi bi-cart-plus me-1"></i> Tambah
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><p class="text-muted">Belum ada produk populer.</p></div>
            @endforelse
        </div>
    </div>
</section>

{{-- Anchored Popover: Authenticity Guarantee --}}
<div class="partku-popover glass-panel" id="authenticityPopover" role="dialog" aria-label="Jaminan Keaslian Produk">
    <div class="d-flex align-items-center gap-2 mb-2">
        <span class="m3-icon-badge"><i class="bi bi-patch-check-fill"></i></span>
        <div class="fw-bold small">Jaminan 100% AHM Original</div>
    </div>
    <p class="small text-muted mb-2">
        Setiap produk dilengkapi Part Number resmi Honda dan garansi retur 3x24 jam jika tidak sesuai spesifikasi.
    </p>
    <a href="{{ route('syarat') }}" class="btn btn-danger btn-sm rounded-pill w-100 fw-bold">Lihat Syarat Garansi</a>
</div>

{{-- ==========================================
     7. PRODUK TERMURAH & LOKASI TOKO BENTO
     ========================================== --}}
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <span class="m3-chip mb-2">BEST VALUE</span>
                <h2 class="display-6 fw-black mb-1 split-reveal">Harga Terbaik</h2>
                <p class="text-muted mb-0">Sparepart perawatan rutin paling hemat</p>
            </div>
            <a href="{{ route('katalog', ['sort' => 'price_low']) }}" class="btn btn-outline-danger btn-sm rounded-pill fw-bold px-3">
                Lihat Semua <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="row g-4 mb-5" data-motion-stagger>
            @foreach ($cheapestProducts as $product)
                <div class="col-12 col-sm-6 col-md-3" data-motion-item>
                    <div class="card product-card h-100 tactile-card">
                        <div class="media-shimmer-wrap d-flex align-items-center justify-content-center p-3 border-bottom" style="height: 185px;">
                            <img src="{{ $product->image_url }}"
                                 class="shimmer-img"
                                 loading="lazy"
                                 decoding="async"
                                 style="max-width: 100%; max-height: 100%; object-fit: contain;"
                                 alt="{{ $product->name }}">
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <a href="{{ route('produk.detail', $product->slug) }}" class="text-decoration-none text-dark">
                                <div class="product-title mb-2">{{ $product->name }}</div>
                            </a>
                            <div class="mt-auto">
                                <div class="fw-black text-danger mb-2">{{ $product->formatted_price }}</div>
                                <a href="{{ route('produk.detail', $product->slug) }}" class="btn btn-outline-danger btn-sm rounded-pill w-100 fw-bold">Lihat Detail</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Store Location Bento --}}
        <div class="glass-panel rounded-4 p-4 p-lg-5 animate-on-scroll">
            <div class="row align-items-center g-4">
                <div class="col-lg-5">
                    <span class="m3-chip mb-2"><i class="bi bi-geo-alt-fill me-1"></i> BENGKEL &amp; TOKO FISIK</span>
                    <h3 class="fw-black mb-3">Kunjungi Toko PartKu</h3>
                    <p class="text-muted mb-4">Ingin ambil pesanan langsung (COD tanpa ongkir) atau konsultasi tatap muka? Datang langsung ke bengkel mitra resmi kami.</p>

                    <div class="vstack gap-3 mb-4">
                        <div class="d-flex align-items-start gap-3">
                            <span class="m3-icon-badge"><i class="bi bi-geo-alt-fill"></i></span>
                            <div>
                                <div class="fw-bold small">Alamat Resmi</div>
                                <div class="text-muted small">Gamer, Kec. Pekalongan Tim., Kota Pekalongan, Jawa Tengah 51123</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <span class="m3-icon-badge"><i class="bi bi-clock-fill"></i></span>
                            <div>
                                <div class="fw-bold small">Jam Operasional</div>
                                <div class="text-muted small">Senin – Sabtu: 08.00 – 20.00 WIB</div>
                            </div>
                        </div>
                    </div>

                    <a href="https://www.google.com/maps/dir/?api=1&destination=-6.889785701689057,109.69861334479359" target="_blank" rel="noopener" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="bi bi-map me-1"></i> Buka Rute Google Maps
                    </a>
                </div>
                <div class="col-lg-7">
                    <div class="ratio ratio-16x9 rounded-4 overflow-hidden border shadow-sm">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.006398270272!2d109.69605437441913!3d-6.88983596741928!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7025eed5e2fd39%3A0x2faad061242c3c92!2sAHASS%20ANUGERAH!5e0!3m2!1sid!2sid!4v1793951366472!5m2!1sid!2sid"
                                title="Lokasi Toko PartKu"
                                style="border:0;"
                                allowfullscreen=""
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Bottom Sheet: Promo Details --}}
<div class="partku-bottom-sheet glass-panel" id="promoBottomSheet" role="dialog" aria-modal="true" aria-label="Detail Promo Voucher">
    <div class="sheet-handle"></div>
    <div class="p-4 text-center">
        <span class="m3-chip mb-2">KODE PROMO RESMI</span>
        <h3 class="fw-black mb-2">Diskon 10% Kode: PARTKU10</h3>
        <p class="text-muted small mb-4">Masukkan kode <strong>PARTKU10</strong> pada halaman Checkout untuk potongan langsung 10% dari total harga produk.</p>
        <div class="d-flex justify-content-center gap-2">
            <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" onclick="copyVoucherCode('PARTKU10'); window.closeBottomSheet && window.closeBottomSheet('promoBottomSheet');">
                Salin Kode &amp; Tutup
            </button>
            <a href="{{ route('katalog') }}" class="btn btn-outline-dark rounded-pill px-4 fw-bold">Belanja Sekarang</a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function copyVoucherCode(code) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(code).then(function () {
                if (window.PartKuToast) {
                    window.PartKuToast.show('Kode promo ' + code + ' berhasil disalin!', 'success');
                }
            });
        } else if (window.PartKuToast) {
            window.PartKuToast.show('Gunakan kode promo: ' + code + ' saat checkout.', 'info');
        }
    }
</script>
@endpush

@endsection

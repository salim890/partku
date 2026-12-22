<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#e11d48">

    <title>@yield('title', 'PartKu') — Sparepart Original Honda</title>
    <meta name="description" content="@yield('meta_description', 'PartKu - Toko Sparepart Original Honda Online Terlengkap. Suku cadang resmi AHM bergaransi dengan konsultasi mekanik gratis.')">
    <meta name="keywords" content="@yield('meta_keywords', 'sparepart honda, honda genuine parts, oli ahm, v-belt vario, kampas rem beat, partku')">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- OpenGraph & Social SEO --}}
    <meta property="og:title" content="@yield('title', 'PartKu') — Sparepart Original Honda">
    <meta property="og:description" content="@yield('meta_description', 'PartKu - Toko Sparepart Original Honda Online Terlengkap. Sparepart Tepat, Konsultasi Gratis.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="PartKu Indonesia">
    <meta property="og:image" content="@yield('og_image', asset('images/honda-logo.png'))">
    <meta name="twitter:card" content="summary_large_image">
    <noscript>
        <style>
            .animate-on-scroll, [data-motion-item], .split-reveal {
                opacity: 1 !important;
                transform: none !important;
                visibility: visible !important;
            }
        </style>
    </noscript>

    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🔧</text></svg>">

    {{-- Google Fonts: Syne (Display), Plus Jakarta Sans (Body), JetBrains Mono (Part Numbers) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@700;800&display=swap" rel="stylesheet">

    {{-- Bootstrap 5.3 + Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    {{-- Vite Material You + Glass + Motion Bundle --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Keep floating WhatsApp compatible with chat widget */
        .wa-float {
            position: fixed;
            width: 56px;
            height: 56px;
            bottom: 30px;
            right: 28px;
            background: linear-gradient(135deg, #25d366 0%, #128c7e 100%);
            color: #fff;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            box-shadow: 0 10px 24px rgba(37, 211, 102, 0.35);
            z-index: 1025;
            text-decoration: none;
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .wa-float:hover {
            color: #fff;
            transform: translateY(-3px) scale(1.06);
        }
        .wa-float:active {
            transform: scale(0.94);
        }
    </style>

    @stack('styles')
</head>
<body>

{{-- Subtle Grain Texture Layer --}}
<div class="partku-grain-overlay" aria-hidden="true"></div>

@php
    $cartItems = session('cart', []);
    $cartCount = 0;
    foreach ($cartItems as $c) {
        $cartCount += is_array($c) ? ($c['qty'] ?? 1) : (int) $c;
    }
@endphp

{{-- ==========================================
     FLOATING PILL NAVBAR
     ========================================== --}}
<header class="partku-nav-wrapper">
    <nav class="partku-floating-nav d-flex align-items-center justify-content-between gap-2" id="partkuFloatingNav" aria-label="Navigasi Utama">
        {{-- Brand --}}
        <a class="d-flex align-items-center gap-2 text-decoration-none text-dark flex-shrink-0" href="{{ route('home') }}">
            <img src="{{ asset('images/honda-logo.png') }}" alt="PartKu Honda" style="height: 30px; object-fit: contain;">
            <span class="font-display fw-black fs-4 lh-1">Part<span class="text-danger">Ku</span></span>
        </a>

        {{-- Center Pill Links (Desktop) --}}
        <div class="d-none d-lg-flex align-items-center gap-1">
            <a class="pill-nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
            <a class="pill-nav-link {{ request()->routeIs('katalog') || request()->routeIs('produk.detail') ? 'active' : '' }}" href="{{ route('katalog') }}">Katalog</a>
            <a class="pill-nav-link {{ request()->routeIs('diagram*') ? 'active' : '' }}" href="{{ route('diagram') }}">Diagram</a>
            <a class="pill-nav-link {{ request()->routeIs('konsultasi') ? 'active' : '' }}" href="{{ route('konsultasi') }}">Konsultasi</a>
            <a class="pill-nav-link {{ request()->routeIs('order.track*') ? 'active' : '' }}" href="{{ route('order.track') }}">Lacak</a>
        </div>

        {{-- Right Actions --}}
        <div class="d-flex align-items-center gap-2">
            {{-- Command Palette Trigger --}}
            <button type="button" class="cmdk-trigger-pill d-none d-md-inline-flex" onclick="window.openCommandPalette && window.openCommandPalette()" aria-label="Buka Pencarian Cepat">
                <i class="bi bi-search text-danger"></i>
                <span>Cari part...</span>
                <span class="kbd-badge">Ctrl K</span>
            </button>
            <button type="button" class="nav-icon-pill d-md-none" onclick="window.openCommandPalette && window.openCommandPalette()" aria-label="Cari Cepat">
                <i class="bi bi-search"></i>
            </button>

            {{-- Cart Side Drawer Trigger --}}
            <button type="button" class="nav-icon-pill" onclick="window.openSideDrawer && window.openSideDrawer('cartSideDrawer')" aria-label="Buka Keranjang">
                <i class="bi bi-cart3 fs-5"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger js-cart-badge {{ $cartCount > 0 ? '' : 'd-none' }}" style="font-size: 0.65rem;">
                    {{ $cartCount }}
                </span>
            </button>

            {{-- Account Anchored Popover Trigger --}}
            <button type="button"
                    class="btn btn-sm rounded-pill fw-bold px-3 py-2 d-flex align-items-center gap-2 {{ auth()->check() ? 'btn-dark' : 'btn-danger' }}"
                    data-popover-trigger="accountPopover"
                    onclick="window.toggleAnchoredPopover && window.toggleAnchoredPopover(this, 'accountPopover')">
                <i class="bi {{ auth()->check() ? 'bi-person-check-fill' : 'bi-person-circle' }}"></i>
                <span class="d-none d-sm-inline">{{ auth()->check() ? Str::limit(Auth::user()->name, 12) : 'Akun' }}</span>
                <i class="bi bi-chevron-down small opacity-75"></i>
            </button>
        </div>
    </nav>
</header>

{{-- ==========================================
     ANCHORED POPOVER (ACCOUNT & QUICK HUB)
     ========================================== --}}
<div class="partku-popover glass-panel" id="accountPopover" role="dialog" aria-label="Menu Akun">
    @auth
        <div class="px-2 py-2 border-bottom mb-2">
            <div class="fw-bold small text-truncate">{{ Auth::user()->name }}</div>
            <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ Auth::user()->email }}</div>
            <span class="badge bg-danger bg-opacity-10 text-danger mt-1 font-mono-tech" style="font-size: 0.65rem;">{{ strtoupper(Auth::user()->role) }}</span>
        </div>
        <div class="vstack gap-1">
            @if(Auth::user()->role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="cmdk-item py-2 px-2">
                    <span class="small fw-bold"><i class="bi bi-speedometer2 me-2 text-danger"></i>Dashboard Admin</span>
                </a>
                <a href="{{ route('admin.chat.index') }}" class="cmdk-item py-2 px-2">
                    <span class="small fw-bold"><i class="bi bi-chat-dots me-2 text-danger"></i>Live Super Chat</span>
                </a>
            @else
                <a href="{{ route('customer.orders') }}" class="cmdk-item py-2 px-2">
                    <span class="small fw-bold"><i class="bi bi-bag-check me-2 text-danger"></i>Pesanan Saya &amp; Lacak</span>
                </a>
            @endif
            <a href="{{ route('profile.edit') }}" class="cmdk-item py-2 px-2">
                <span class="small fw-bold"><i class="bi bi-person-gear me-2 text-dark"></i>Profil &amp; Keamanan Akun</span>
            </a>
            <a href="{{ route('cart.index') }}" class="cmdk-item py-2 px-2">
                <span class="small fw-bold"><i class="bi bi-cart3 me-2 text-dark"></i>Halaman Keranjang</span>
            </a>
            <a href="{{ route('faq') }}" class="cmdk-item py-2 px-2">
                <span class="small fw-bold"><i class="bi bi-question-circle me-2 text-dark"></i>FAQ &amp; Bantuan</span>
            </a>
            <hr class="my-1 opacity-25">
            <form action="{{ route('logout') }}" method="POST" class="m-0 js-logout-form">
                @csrf
                <button type="submit" class="cmdk-item py-2 px-2 w-100 border-0 bg-transparent text-danger text-start">
                    <span class="small fw-bold"><i class="bi bi-box-arrow-right me-2"></i>Logout</span>
                </button>
            </form>
        </div>
    @else
        <div class="px-2 py-2 border-bottom mb-2">
            <div class="fw-bold small">Selamat Datang di PartKu</div>
            <div class="text-muted" style="font-size: 0.75rem;">Masuk untuk lacak riwayat &amp; konsultasi</div>
        </div>
        <div class="d-grid gap-2 mb-2">
            <a href="{{ route('login') }}" class="btn btn-danger btn-sm rounded-pill fw-bold">Masuk Akun</a>
            <a href="{{ route('register') }}" class="btn btn-outline-dark btn-sm rounded-pill fw-bold">Daftar Baru</a>
        </div>
        <div class="vstack gap-1 border-top pt-2">
            <a href="{{ route('order.track') }}" class="cmdk-item py-2 px-2"><span class="small fw-semibold"><i class="bi bi-truck me-2"></i>Lacak Pesanan</span></a>
            <a href="{{ route('faq') }}" class="cmdk-item py-2 px-2"><span class="small fw-semibold"><i class="bi bi-question-circle me-2"></i>FAQ</span></a>
            <a href="{{ route('kontak') }}" class="cmdk-item py-2 px-2"><span class="small fw-semibold"><i class="bi bi-telephone me-2"></i>Kontak Resmi</span></a>
        </div>
    @endauth
</div>

{{-- ==========================================
     MOBILE BOTTOM TAB BAR (ERGONOMIC THUMB ZONE)
     ========================================== --}}
<nav class="partku-bottom-bar d-lg-none" aria-label="Navigasi Bawah Mobile">
    <a href="{{ route('home') }}" class="bottom-tab-item {{ request()->routeIs('home') ? 'active' : '' }}">
        <i class="bi bi-house-door-fill"></i>
        <span>Home</span>
    </a>
    <a href="{{ route('katalog') }}" class="bottom-tab-item {{ request()->routeIs('katalog*') || request()->routeIs('produk*') ? 'active' : '' }}">
        <i class="bi bi-grid-fill"></i>
        <span>Katalog</span>
    </a>
    <button type="button" class="bottom-tab-item" aria-label="Cari sparepart" onclick="window.openCommandPalette && window.openCommandPalette()">
        <i class="bi bi-search" aria-hidden="true"></i>
        <span>Cari</span>
    </button>
    <button type="button" class="bottom-tab-item" aria-label="Buka keranjang belanja" onclick="window.openSideDrawer && window.openSideDrawer('cartSideDrawer')">
        <i class="bi bi-cart3" aria-hidden="true"></i>
        <span>Keranjang</span>
        <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-danger js-cart-badge {{ $cartCount > 0 ? '' : 'd-none' }}" style="font-size:0.6rem;transform:translate(-15%, 10%) !important;">{{ $cartCount }}</span>
    </button>
    <button type="button" class="bottom-tab-item" aria-label="Buka menu navigasi mobile" onclick="window.openBottomSheet && window.openBottomSheet('mobileNavSheet')">
        <i class="bi bi-sliders2" aria-hidden="true"></i>
        <span>Menu</span>
    </button>
</nav>

{{-- ==========================================
     GLOBAL POP-UPS: BACKDROP, TOAST, CMD-K, DRAWER, BOTTOM SHEET
     ========================================== --}}
<div class="partku-overlay-backdrop" id="partkuGlobalBackdrop"></div>
<div class="partku-toast-stack" id="partkuToastStack" aria-live="polite"></div>

{{-- Command Palette (Ctrl+K / Cmd+K) --}}
<div class="partku-cmdk-dialog glass-panel" id="partkuCmdkDialog" role="dialog" aria-modal="true" aria-label="Pencarian Cepat Command Palette">
    <div class="p-3 border-bottom d-flex align-items-center gap-2 bg-white bg-opacity-75">
        <i class="bi bi-search text-danger fs-5 ms-1" aria-hidden="true"></i>
        <label for="partkuCmdkInput" class="visually-hidden">Cari sparepart, kode part, motor, atau halaman</label>
        <input type="text" id="partkuCmdkInput" class="form-control border-0 shadow-none bg-transparent fw-semibold" placeholder="Ketik nama sparepart, kode part, motor (Vario/Beat), atau halaman..." autocomplete="off">
        <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 font-mono-tech" aria-label="Tutup pencarian cepat" onclick="window.closeCommandPalette && window.closeCommandPalette()">ESC</button>
    </div>
    <div class="p-2 overflow-auto" id="partkuCmdkResults" style="max-height: 56vh;"></div>
    <div class="px-3 py-2 border-top bg-light bg-opacity-75 d-flex justify-content-between align-items-center small text-muted font-mono-tech" style="font-size: 0.72rem;">
        <span>↑↓ Navigasi • Enter Buka</span>
        <span>PartKu Smart Search</span>
    </div>
</div>

{{-- Side Drawer: Live Mini Cart --}}
<aside class="partku-side-drawer glass-panel" id="cartSideDrawer" role="dialog" aria-modal="true" aria-label="Keranjang Belanja Cepat">
    <div class="p-4 border-bottom d-flex align-items-center justify-content-between bg-white bg-opacity-50">
        <div>
            <span class="m3-chip mb-1">LIVE CART</span>
            <h5 class="fw-bold mb-0">Keranjang Belanja</h5>
        </div>
        <button type="button" class="btn btn-light border rounded-circle" onclick="window.closeSideDrawer && window.closeSideDrawer('cartSideDrawer')" aria-label="Tutup Keranjang">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="p-3 flex-grow-1 overflow-auto d-flex flex-column" id="cartDrawerBody"></div>
    <div class="p-4 border-top bg-white bg-opacity-75">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="text-muted fw-semibold">Subtotal</span>
            <span class="fs-5 fw-black text-danger" id="cartDrawerTotal">Rp 0</span>
        </div>
        <div class="d-grid gap-2">
            <a href="{{ route('checkout') }}" id="cartDrawerCheckoutBtn" class="btn btn-danger rounded-pill fw-bold py-2">
                Lanjut Checkout <i class="bi bi-arrow-right ms-1"></i>
            </a>
            <a href="{{ route('cart.index') }}" class="btn btn-outline-dark btn-sm rounded-pill fw-semibold">
                Kelola Keranjang Lengkap
            </a>
        </div>
    </div>
</aside>

{{-- Bottom Sheet: Mobile Quick Menu & Legal Hub --}}
<div class="partku-bottom-sheet glass-panel" id="mobileNavSheet" role="dialog" aria-modal="true" aria-label="Menu Navigasi Cepat">
    <div class="sheet-handle"></div>
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0">Menu PartKu</h5>
            <small class="text-muted">Akses cepat katalog, diagram, konsultasi &amp; bantuan</small>
        </div>
        <button type="button" class="btn btn-sm btn-light border rounded-circle" onclick="window.closeBottomSheet && window.closeBottomSheet('mobileNavSheet')">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="p-4 overflow-auto">
        <div class="row g-2 mb-4">
            <div class="col-6">
                <a href="{{ route('diagram') }}" class="m3-surface-card p-3 d-block text-decoration-none text-dark h-100">
                    <i class="bi bi-diagram-3-fill text-danger fs-4 d-block mb-1"></i>
                    <div class="fw-bold small">Diagram Part</div>
                    <small class="text-muted" style="font-size:0.72rem;">Skema komponen motor</small>
                </a>
            </div>
            <div class="col-6">
                <a href="{{ route('konsultasi') }}" class="m3-surface-card p-3 d-block text-decoration-none text-dark h-100">
                    <i class="bi bi-chat-dots-fill text-danger fs-4 d-block mb-1"></i>
                    <div class="fw-bold small">Konsultasi</div>
                    <small class="text-muted" style="font-size:0.72rem;">Tanya mekanik gratis</small>
                </a>
            </div>
            <div class="col-6">
                <a href="{{ route('order.track') }}" class="m3-surface-card p-3 d-block text-decoration-none text-dark h-100">
                    <i class="bi bi-truck text-danger fs-4 d-block mb-1"></i>
                    <div class="fw-bold small">Lacak Order</div>
                    <small class="text-muted" style="font-size:0.72rem;">Pantau resi &amp; status</small>
                </a>
            </div>
            <div class="col-6">
                <a href="{{ route('faq') }}" class="m3-surface-card p-3 d-block text-decoration-none text-dark h-100">
                    <i class="bi bi-question-circle-fill text-danger fs-4 d-block mb-1"></i>
                    <div class="fw-bold small">FAQ &amp; Garansi</div>
                    <small class="text-muted" style="font-size:0.72rem;">Pusat bantuan resmi</small>
                </a>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ route('tentang') }}" class="btn btn-light border btn-sm rounded-pill px-3">Tentang Kami</a>
            <a href="{{ route('kontak') }}" class="btn btn-light border btn-sm rounded-pill px-3">Kontak</a>
            <a href="{{ route('kebijakan') }}" class="btn btn-light border btn-sm rounded-pill px-3">Privasi</a>
            <a href="{{ route('syarat') }}" class="btn btn-light border btn-sm rounded-pill px-3">Syarat &amp; Ketentuan</a>
        </div>
        @guest
            <div class="d-grid gap-2">
                <a href="{{ route('login') }}" class="btn btn-danger rounded-pill fw-bold">Masuk / Daftar Akun</a>
            </div>
        @endguest
    </div>
</div>

{{-- Flash Alerts (Accessible + Toast Synced) --}}
@if (session('success'))
    <div class="container mt-3">
        <div class="alert alert-success glass-panel border-success border-opacity-25 rounded-4 alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
@endif

@if (session('error'))
    <div class="container mt-3">
        <div class="alert alert-danger glass-panel border-danger border-opacity-25 rounded-4 alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
@endif

@if (session('info'))
    <div class="container mt-3">
        <div class="alert alert-info glass-panel border-info border-opacity-25 rounded-4 alert-dismissible fade show">
            <i class="bi bi-info-circle-fill me-2"></i>{{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
@endif

@if (auth()->check() && auth()->user()->role === 'admin')
    <div class="container mt-2 no-print">
        <div class="py-2 px-3 rounded-pill bg-dark text-white small d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm">
            <span><i class="bi bi-shield-lock-fill text-warning me-1"></i> Anda sedang membuka tampilan toko dengan sesi <strong>Administrator</strong> ({{ auth()->user()->name }}).</span>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill py-0 px-3">Kembali ke Panel Admin</a>
        </div>
    </div>
@endif

<main>
    @yield('content')
</main>

{{-- ==========================================
     FOOTER
     ========================================== --}}
<footer class="partku-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="{{ asset('images/honda-logo.png') }}" alt="PartKu" style="height: 32px; object-fit: contain;">
                    <span class="font-display fw-black fs-4 text-white">Part<span class="text-danger">Ku</span></span>
                </div>
                <p class="small mb-3">
                    Pusat suku cadang original Honda (AHM) bergaransi dengan konsultasi mekanik gratis dan pelacakan pengiriman transparan.
                </p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-light btn-sm rounded-pill px-3" onclick="window.openCommandPalette && window.openCommandPalette()">
                        <i class="bi bi-search me-1"></i> Pencarian Cepat (Ctrl+K)
                    </button>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white fw-bold mb-3">Belanja</h6>
                <ul class="list-unstyled vstack gap-2 small">
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('katalog') }}">Katalog Produk</a></li>
                    <li><a href="{{ route('diagram') }}">Diagram Part</a></li>
                    <li><a href="{{ route('order.track') }}">Lacak Pesanan</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="text-white fw-bold mb-3">Informasi &amp; Legal</h6>
                <ul class="list-unstyled vstack gap-2 small">
                    <li><a href="{{ route('tentang') }}">Tentang PartKu</a></li>
                    <li><a href="{{ route('faq') }}">FAQ / Pertanyaan Umum</a></li>
                    <li><a href="{{ route('kebijakan') }}">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('syarat') }}">Syarat &amp; Ketentuan</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="text-white fw-bold mb-3">Kontak Resmi</h6>
                <ul class="list-unstyled vstack gap-2 small">
                    <li><i class="bi bi-geo-alt text-danger me-2"></i>Gamer, Pekalongan Timur, Jawa Tengah</li>
                    <li><i class="bi bi-whatsapp text-success me-2"></i><a href="{{ route('whatsapp') }}">0821-2962-6596</a></li>
                    <li><i class="bi bi-envelope text-danger me-2"></i><a href="mailto:halo@partku.id">halo@partku.id</a></li>
                    <li><i class="bi bi-clock text-warning me-2"></i>Senin–Sabtu 08.00–20.00 WIB</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary border-opacity-25 my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small">
            <p class="mb-0">© {{ date('Y') }} PartKu Indonesia. All rights reserved.</p>
            <span class="font-mono-tech opacity-75">HONDA GENUINE PARTS // VERIFIED STORE</span>
        </div>
    </div>
</footer>

{{-- Floating WhatsApp --}}
<a href="{{ route('whatsapp') }}" class="wa-float" title="Chat Admin via WhatsApp" aria-label="Chat WhatsApp PartKu">
    <i class="bi bi-whatsapp"></i>
</a>

{{-- Live Support Chat Widget --}}
@include('components.chat-widget')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        @if(session('success'))
            if (window.PartKuToast) window.PartKuToast.show(@json(session('success')), 'success');
        @endif
        @if(session('error'))
            if (window.PartKuToast) window.PartKuToast.show(@json(session('error')), 'error');
        @endif
        @if(session('info'))
            if (window.PartKuToast) window.PartKuToast.show(@json(session('info')), 'info');
        @endif

        // Sinkronisasi status logout antar tab agar tidak membingungkan
        document.querySelectorAll('.js-logout-form').forEach(form => {
            form.addEventListener('submit', function () {
                try { localStorage.setItem('partku_session_event', 'logout:' + Date.now()); } catch (e) {}
            });
        });

        window.addEventListener('storage', function (e) {
            if (e.key === 'partku_session_event' && e.newValue && e.newValue.startsWith('logout:')) {
                if (window.PartKuToast) {
                    window.PartKuToast.show('Sesi login telah diakhiri dari tab lain. Halaman ini akan diperbarui.', 'error');
                }
                setTimeout(() => { window.location.reload(); }, 1800);
            }
        });
    });
</script>

@stack('scripts')
</body>
</html>

@extends('layouts.app')

@section('title', 'Katalog Produk')
@section('meta_description', 'Katalog lengkap suku cadang original Honda matic (Beat, Vario, PCX, Scoopy, Genio, ADV) dengan filter model, kategori, dan harga.')

@section('content')
<div class="container py-4 pb-5">
    {{-- Page Header --}}
    <div class="glass-panel rounded-4 p-4 mb-4 animate-on-scroll">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                        <li class="breadcrumb-item active fw-semibold">Katalog Sparepart</li>
                    </ol>
                </nav>
                <h1 class="display-6 fw-black mb-0 split-reveal">Katalog Sparepart <span data-rough-notation="underline" data-rough-color="#e11d48">Honda</span></h1>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-dark rounded-pill px-3 fw-bold d-lg-none" onclick="window.openBottomSheet && window.openBottomSheet('catalogFilterSheet')">
                    <i class="bi bi-funnel-fill me-1"></i> Filter Produk
                </button>
                <button type="button" class="btn btn-outline-danger rounded-pill px-3 fw-bold" onclick="window.openCommandPalette && window.openCommandPalette()">
                    <i class="bi bi-search me-1"></i> Cari Cepat
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Desktop Filter Sidebar --}}
        <div class="col-lg-3 d-none d-lg-block">
            <div class="glass-panel rounded-4 p-4 sticky-top" style="top: 94px;">
                <h6 class="fw-black mb-3 d-flex align-items-center gap-2">
                    <span class="m3-icon-badge"><i class="bi bi-funnel-fill"></i></span> Filter Produk
                </h6>

                <form method="GET" action="{{ route('katalog') }}">
                    <div class="mb-3">
                        <label for="catalogSearchDesktop" class="form-label small fw-bold text-muted">Cari Produk</label>
                        <input type="text" id="catalogSearchDesktop" name="search" class="form-control form-control-sm rounded-3" placeholder="Nama / Part Number" value="{{ request('search') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Model Motor</label>
                        <select name="motor" class="form-select form-select-sm rounded-3">
                            <option value="">Semua Model</option>
                            @foreach ($motors as $motor)
                                <option value="{{ $motor }}" {{ request('motor') == $motor ? 'selected' : '' }}>Honda {{ $motor }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Kategori</label>
                        <select name="category" class="form-select form-select-sm rounded-3">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Rentang Harga</label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="number" name="min_price" class="form-control form-control-sm rounded-3" placeholder="Min" value="{{ request('min_price') }}">
                            <span class="text-muted">-</span>
                            <input type="number" name="max_price" class="form-control form-control-sm rounded-3" placeholder="Max" value="{{ request('max_price') }}">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-danger btn-sm rounded-pill w-100 fw-bold py-2">
                        Terapkan Filter
                    </button>
                    <a href="{{ route('katalog') }}" class="btn btn-light border btn-sm rounded-pill w-100 mt-2 text-muted fw-semibold">
                        Reset Filter
                    </a>
                </form>
            </div>
        </div>

        {{-- Product Grid --}}
        <div class="col-lg-9">
            <div class="glass-panel rounded-4 p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="small">
                    Menampilkan <strong>{{ $products->firstItem() ?? 0 }} – {{ $products->lastItem() ?? 0 }}</strong> dari <strong>{{ $products->total() }}</strong> produk
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="text-muted text-nowrap small mb-0">Urutkan:</label>
                    <form method="GET" action="{{ route('katalog') }}" id="sortForm" class="m-0">
                        @foreach(request()->except('sort', 'page') as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <select name="sort" class="form-select form-select-sm rounded-pill px-3" onchange="document.getElementById('sortForm').submit()" style="min-width: 170px;">
                            <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>Harga Terendah</option>
                            <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>Harga Tertinggi</option>
                            <option value="name_asc" {{ request('sort') == 'name_asc' ? 'selected' : '' }}>Nama (A-Z)</option>
                        </select>
                    </form>
                </div>
            </div>

            @if ($products->count() > 0)
                <div class="row g-4" data-motion-stagger>
                    @foreach ($products as $product)
                        <div class="col-12 col-sm-6 col-md-4" data-motion-item>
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
                                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill mb-2 align-self-start" style="font-size: 0.7rem;">{{ $product->category }}</span>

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
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-black fs-5 text-danger">{{ $product->formatted_price }}</span>
                                            <small class="text-muted"><i class="bi bi-box-seam"></i> {{ $product->total_stock }}</small>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('produk.detail', $product->slug) }}" class="btn btn-outline-dark btn-sm rounded-pill flex-grow-1 fw-semibold">
                                                Detail
                                            </a>
                                            <form action="{{ route('cart.add', $product->id) }}" method="POST" class="js-ajax-cart">
                                                @csrf
                                                <input type="hidden" name="qty" value="1">
                                                <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold" title="Tambah ke Keranjang">
                                                    <i class="bi bi-cart-plus"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 d-flex justify-content-center">
                    {{ $products->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="glass-panel rounded-4 text-center py-5">
                    <i class="bi bi-search text-muted" style="font-size: 3.5rem; opacity: 0.35;"></i>
                    <h4 class="fw-bold mt-3">Produk Tidak Ditemukan</h4>
                    <p class="text-muted">Coba ubah kata kunci atau hapus filter yang aktif.</p>
                    <a href="{{ route('katalog') }}" class="btn btn-danger rounded-pill px-4 mt-2 fw-bold">Hapus Semua Filter</a>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Mobile Bottom Sheet Filter --}}
<div class="partku-bottom-sheet glass-panel" id="catalogFilterSheet" role="dialog" aria-modal="true" aria-label="Filter Katalog Mobile">
    <div class="sheet-handle"></div>
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Filter Sparepart</h5>
        <button type="button" class="btn btn-sm btn-light border rounded-circle" onclick="window.closeBottomSheet && window.closeBottomSheet('catalogFilterSheet')">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="p-4 overflow-auto">
        <form method="GET" action="{{ route('katalog') }}">
            <div class="mb-3">
                <label class="form-label small fw-bold">Cari Produk</label>
                <input type="text" name="search" class="form-control rounded-3" placeholder="Nama / Part Number" value="{{ request('search') }}">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">Model Motor</label>
                <select name="motor" class="form-select rounded-3">
                    <option value="">Semua Model</option>
                    @foreach ($motors as $motor)
                        <option value="{{ $motor }}" {{ request('motor') == $motor ? 'selected' : '' }}>Honda {{ $motor }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">Kategori</label>
                <select name="category" class="form-select rounded-3">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold">Rentang Harga</label>
                <div class="d-flex gap-2">
                    <input type="number" name="min_price" class="form-control rounded-3" placeholder="Min" value="{{ request('min_price') }}">
                    <input type="number" name="max_price" class="form-control rounded-3" placeholder="Max" value="{{ request('max_price') }}">
                </div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-danger rounded-pill fw-bold py-2">Terapkan Filter</button>
                <a href="{{ route('katalog') }}" class="btn btn-light border rounded-pill fw-semibold">Reset Filter</a>
            </div>
        </form>
    </div>
</div>
@endsection

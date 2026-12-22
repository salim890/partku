@extends('layouts.app')

@section('title', $product->name)
@section('meta_description', Str::limit($product->description, 150))
@section('meta_keywords', $product->name . ', ' . $product->part_number . ', ' . $product->category . ', sparepart honda')

@push('styles')
<style>
    .variant-btn {
        display: inline-block;
        padding: 9px 20px;
        border: 2px solid var(--md-outline);
        border-radius: 999px;
        cursor: pointer;
        margin-right: 8px;
        margin-bottom: 8px;
        transition: all 0.2s ease;
        font-weight: 700;
        font-size: 0.88rem;
        background: #fff;
    }
    .variant-btn:hover { border-color: var(--md-primary); color: var(--md-primary); }
    .variant-radio:checked + .variant-btn {
        border-color: var(--md-primary);
        background: var(--md-primary-container);
        color: var(--md-primary-dark);
    }
    .variant-radio:focus-visible + .variant-btn {
        outline: 3px solid #0d6efd;
        outline-offset: 2px;
    }
</style>
@endpush

@push('styles')
@php
    $schemaPrice = $product->variants->count() > 0 ? $product->variants->first()->price : $product->price;
    $schemaStock = $product->variants->count() > 0 ? $product->variants->sum('stock') : $product->stock;
    $jsonLdProduct = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => $product->name,
        'image'       => [$product->image_url],
        'description' => $product->description ?: ('Suku cadang original Honda ' . $product->name . ' (' . $product->part_number . ')'),
        'sku'         => $product->part_number,
        'mpn'         => $product->part_number,
        'brand'       => ['@type' => 'Brand', 'name' => 'Honda Genuine Parts (AHM)'],
        'offers'      => [
            '@type'         => 'Offer',
            'url'           => url()->current(),
            'priceCurrency' => 'IDR',
            'price'         => (string) $schemaPrice,
            'availability'  => $schemaStock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller'        => ['@type' => 'Organization', 'name' => 'PT PartKu Indonesia'],
        ],
    ];
    if ($product->review_count > 0) {
        $jsonLdProduct['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => (string) $product->average_rating,
            'reviewCount' => (string) $product->review_count,
        ];
    }
    $jsonLdBreadcrumb = [
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Katalog', 'item' => route('katalog')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name, 'item' => url()->current()],
        ],
    ];
    $jsonLdOrg = [
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        'name'     => 'PT PartKu Indonesia',
        'url'      => route('home'),
        'logo'     => asset('images/honda-logo.png'),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($jsonLdProduct, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($jsonLdBreadcrumb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($jsonLdOrg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="container py-4 pb-5">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('katalog') }}" class="text-decoration-none text-muted">Katalog</a></li>
            <li class="breadcrumb-item active fw-semibold">{{ Str::limit($product->name, 36) }}</li>
        </ol>
    </nav>

    <div class="glass-panel rounded-4 p-4 p-lg-5 mb-5">
        <div class="row g-4 align-items-center">
            {{-- Left: Image with Skeleton Shimmer --}}
            <div class="col-lg-6">
                <div class="media-shimmer-wrap rounded-4 border d-flex align-items-center justify-content-center p-4" style="height: 390px;">
                    <img src="{{ $product->image_url }}" class="shimmer-img" alt="{{ $product->name }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                </div>
            </div>

            {{-- Right: Product Details --}}
            <div class="col-lg-6">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="m3-chip">{{ $product->category }}</span>
                    <span class="part-number-badge" data-scramble>{{ $product->part_number }}</span>
                </div>

                <h1 class="display-6 fw-black mb-2">{{ $product->name }}</h1>

                <div class="d-flex align-items-center gap-2 mb-3 small">
                    <span class="text-warning">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi bi-star{{ $i <= round($product->average_rating) ? '-fill' : '' }}"></i>
                        @endfor
                    </span>
                    <span class="text-muted">
                        {{ $product->average_rating > 0 ? $product->average_rating : 'Belum ada rating' }} ({{ $product->review_count }} ulasan)
                    </span>
                    <button type="button"
                            class="btn btn-link btn-sm text-danger fw-bold p-0 ms-auto text-decoration-none"
                            data-popover-trigger="detailWarrantyPopover"
                            onclick="window.toggleAnchoredPopover && window.toggleAnchoredPopover(this, 'detailWarrantyPopover')">
                        <i class="bi bi-shield-check"></i> Garansi Keaslian
                    </button>
                </div>

                @php
                    $hasVariants = $product->variants->count() > 0;
                    $defaultVariant = $hasVariants ? $product->variants->first() : null;
                    $displayPrice = $defaultVariant ? $defaultVariant->price : $product->price;
                    $displayStock = $defaultVariant ? $defaultVariant->stock : $product->stock;
                @endphp

                <div class="display-6 fw-black text-danger mb-3" id="main-price">Rp {{ number_format($displayPrice, 0, ',', '.') }}</div>

                @if($product->description)
                    <p class="text-muted small mb-4">{{ $product->description }}</p>
                @endif

                <form action="{{ route('cart.add', $product->id) }}" method="POST" class="js-ajax-cart">
                    @csrf
                    @if($hasVariants)
                        <div class="mb-3" role="radiogroup" aria-label="Pilih Varian Produk">
                            <div class="fw-bold small text-muted mb-2 d-block">Pilih Varian:</div>
                            @foreach($product->variants as $index => $variant)
                                <input type="radio" name="variant_id" value="{{ $variant->id }}"
                                       id="variant-{{ $variant->id }}" class="visually-hidden variant-radio"
                                       data-price="{{ $variant->price }}" data-stock="{{ $variant->stock }}"
                                       {{ $index === 0 ? 'checked' : '' }}
                                       onchange="updateVariantInfo(this)">
                                <label for="variant-{{ $variant->id }}" class="variant-btn">{{ $variant->name }}</label>
                            @endforeach
                        </div>
                    @endif

                    <div class="text-success small fw-bold mb-3" id="main-stock">
                        <i class="bi bi-check-circle-fill me-1"></i>Stok tersedia: {{ $displayStock }} pcs
                    </div>

                    <div class="d-flex gap-2 align-items-stretch" style="max-width: 420px;">
                        <input type="number" name="qty" class="form-control text-center fw-bold rounded-pill" style="width: 90px;" value="1" min="1" max="{{ max(1, $displayStock) }}">
                        <button type="submit" class="btn btn-danger rounded-pill flex-grow-1 fw-bold py-2 px-4">
                            <i class="bi bi-cart-plus me-1"></i> Beli Sekarang
                        </button>
                    </div>
                </form>

                <hr class="my-4 opacity-25">

                <div class="row g-2 small mb-3">
                    <div class="col-4 text-muted">Kode Part</div>
                    <div class="col-8 fw-bold font-mono-tech">{{ $product->part_number }}</div>
                    <div class="col-4 text-muted">Kategori</div>
                    <div class="col-8 fw-bold">{{ $product->category }}</div>
                </div>

                @if(!empty($product->motor_models_array))
                    <div class="small fw-bold mb-2">Kompatibel untuk motor:</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($product->motor_models_array as $motor)
                            <span class="badge bg-dark text-white rounded-pill px-3 py-2">Honda {{ $motor }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Recommendations --}}
    @if(isset($recommendations) && $recommendations->count() > 0)
        <div class="mt-4">
            <h3 class="fw-black mb-4"><i class="bi bi-cart-check text-danger me-2"></i>Sering Dibeli Bersama</h3>
            <div class="row g-3" data-motion-stagger>
                @foreach($recommendations as $rec)
                    <div class="col-12 col-sm-6 col-md-3" data-motion-item>
                        <div class="card product-card h-100 tactile-card">
                            <div class="media-shimmer-wrap p-3 d-flex align-items-center justify-content-center border-bottom" style="height: 150px;">
                                <img src="{{ $rec->image_url }}" class="shimmer-img" loading="lazy" alt="{{ $rec->name }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            </div>
                            <div class="card-body p-3 text-center d-flex flex-column">
                                <div class="product-title mb-2">{{ $rec->name }}</div>
                                <div class="text-danger fw-black mb-2 mt-auto">{{ $rec->formatted_price }}</div>
                                <a href="{{ route('produk.detail', $rec->slug) }}" class="btn btn-outline-danger btn-sm rounded-pill w-100 fw-bold">Lihat</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

{{-- Anchored Popover: Warranty --}}
<div class="partku-popover glass-panel" id="detailWarrantyPopover" role="dialog">
    <div class="fw-bold small mb-1"><i class="bi bi-patch-check-fill text-danger me-1"></i> Garansi Original AHM</div>
    <p class="small text-muted mb-2">Jika part tidak sesuai dengan tipe motor Anda, pengembalian diterima maksimal 3x24 jam (segel utuh).</p>
    <a href="{{ route('konsultasi') }}" class="btn btn-dark btn-sm rounded-pill w-100 fw-bold">Tanya Mekanik Dulu</a>
</div>

@push('scripts')
<script>
    function updateVariantInfo(radio) {
        let price = radio.getAttribute('data-price');
        let stock = radio.getAttribute('data-stock');
        let formatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 });
        document.getElementById('main-price').innerText = formatter.format(price);
        document.getElementById('main-stock').innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Stok tersedia: ' + stock + ' pcs';
        document.querySelector('input[name="qty"]').setAttribute('max', Math.max(1, stock));
    }
</script>
@endpush
@endsection

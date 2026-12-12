@extends('layouts.app')

@section('title', 'Keranjang Belanja')

@section('content')
<div class="container py-5">
    <div class="mb-4">
        <span class="m3-chip mb-2">CART SUMMARY</span>
        <h1 class="display-6 fw-black mb-0">Keranjang Belanja</h1>
    </div>

    @if (count($items) > 0)
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="glass-panel rounded-4 p-3 p-md-4">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr class="small text-muted text-uppercase">
                                    <th>Produk</th>
                                    <th class="text-center">Harga</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="{{ $item['product']->image_url }}" class="rounded-3 border bg-white p-1" style="width: 72px; height: 72px; object-fit: contain;" alt="{{ $item['product']->name }}">
                                                <div>
                                                    <a href="{{ route('produk.detail', $item['product']->slug) }}" class="fw-bold text-dark text-decoration-none d-block">
                                                        {{ $item['product']->name }}
                                                    </a>
                                                    @if($item['variant_name'])
                                                        <span class="badge bg-dark rounded-pill mt-1">{{ $item['variant_name'] }}</span>
                                                    @endif
                                                    <div class="small text-muted font-mono-tech mt-1">{{ $item['product']->part_number }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-semibold">Rp {{ number_format($item['price'], 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <form action="{{ route('cart.update', $item['key']) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <input type="number" name="qty" value="{{ $item['qty'] }}"
                                                       min="1"
                                                       max="{{ max(1, $item['max_stock']) }}"
                                                       class="form-control form-control-sm text-center mx-auto rounded-pill"
                                                       style="width: 72px;"
                                                       onchange="this.form.submit()">
                                            </form>
                                        </td>
                                        <td class="text-end fw-black text-danger">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                        <td class="text-end">
                                            <form action="{{ route('cart.remove', $item['key']) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-light border btn-sm rounded-circle text-danger" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between gap-2 mt-4">
                    <a href="{{ route('katalog') }}" class="btn btn-outline-dark rounded-pill px-4 fw-bold">
                        <i class="bi bi-arrow-left me-1"></i> Lanjut Belanja
                    </a>
                    <form action="{{ route('cart.clear') }}" method="POST" onsubmit="return confirm('Yakin mau kosongkan keranjang?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-light border rounded-pill text-danger fw-semibold px-4">
                            <i class="bi bi-trash me-1"></i> Kosongkan Keranjang
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="glass-panel rounded-4 p-4 sticky-top" style="top: 94px;">
                    <h5 class="fw-black mb-4">Ringkasan Belanja</h5>
                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Total Item</span>
                        <span class="fw-bold text-dark">{{ array_sum(array_column($items, 'qty')) }} pcs</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 small text-muted">
                        <span>Subtotal</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                    <hr class="opacity-25">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fw-bold">Total</span>
                        <span class="fs-4 fw-black text-danger">Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                    <a href="{{ route('checkout') }}" class="btn btn-danger rounded-pill w-100 py-3 fw-bold">
                        Lanjut Checkout <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <div class="text-center mt-3 small text-muted">
                        <i class="bi bi-shield-check text-success me-1"></i> Transaksi Aman &amp; Terenkripsi
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="glass-panel rounded-4 text-center py-5">
            <i class="bi bi-cart-x text-muted opacity-50" style="font-size: 4.5rem;"></i>
            <h4 class="mt-3 fw-black">Keranjang Kamu Kosong</h4>
            <p class="text-muted mb-4">Yuk, cari sparepart original Honda untuk motormu!</p>
            <a href="{{ route('katalog') }}" class="btn btn-danger rounded-pill px-5 py-2 fw-bold">Mulai Belanja</a>
        </div>
    @endif
</div>
@endsection

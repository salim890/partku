@extends('layouts.app')

@section('title', 'Diagram Part ' . $motor)

@section('content')
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <span class="m3-chip mb-2">HONDA {{ strtoupper($motor) }} // {{ strtoupper($category) }}</span>
            <h1 class="display-6 fw-black mb-0">Diagram Part Honda {{ $motor }}</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @foreach(['Mesin', 'CVT', 'Pengereman', 'Kelistrikan'] as $cat)
                <a href="{{ route('diagram.show', [$motor, $cat]) }}"
                   class="btn rounded-pill px-3 fw-bold btn-sm {{ $category == $cat ? 'btn-danger' : 'btn-light border' }}">
                    Diagram {{ $cat }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="glass-panel rounded-4 p-4 text-center">
                <h5 class="fw-bold mb-3 text-start">Skema: Honda {{ $motor }} — {{ $category }}</h5>
                @php
                    $imgName = 'diagram-' . strtolower($motor) . '-' . strtolower($category) . '.png';
                    $imgPath = public_path('images/' . $imgName);
                @endphp

                @if(file_exists($imgPath))
                    <div class="media-shimmer-wrap rounded-4 overflow-hidden border bg-white p-2">
                        <img src="{{ asset('images/' . $imgName) }}" class="img-fluid shimmer-img" alt="Diagram Honda {{ $motor }} {{ $category }}">
                    </div>
                @else
                    <div class="rounded-4 border border-2 border-dashed d-flex align-items-center justify-content-center p-5 bg-light" style="min-height: 360px;">
                        <div class="text-center text-muted">
                            <i class="bi bi-image fs-1 mb-2 d-block"></i>
                            <p class="mb-1 fw-bold">Gambar Diagram Belum Tersedia</p>
                            <small>File target: <strong class="text-danger font-mono-tech">{{ $imgName }}</strong></small>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-5">
            <div class="glass-panel rounded-4 p-4">
                <h5 class="fw-bold mb-3">Daftar Part {{ $category }}</h5>
                <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
                    <table class="table table-hover align-middle small mb-0">
                        <thead class="sticky-top bg-white">
                            <tr>
                                <th>No. Part</th>
                                <th>Deskripsi</th>
                                <th width="60" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $p)
                            <tr>
                                <td>
                                    <a href="{{ route('produk.detail', $p->slug) }}" class="fw-bold text-danger font-mono-tech text-decoration-none">
                                        {{ $p->part_number }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('produk.detail', $p->slug) }}" class="text-decoration-none text-dark d-block fw-semibold">
                                        {{ $p->name }}
                                    </a>
                                    <span class="text-danger fw-bold">Rp {{ number_format($p->price, 0, ',', '.') }}</span>
                                </td>
                                <td class="text-center">
                                    <form action="{{ route('cart.add', $p->id) }}" method="POST" class="js-ajax-cart">
                                        @csrf
                                        <input type="hidden" name="qty" value="1">
                                        <button type="submit" class="btn btn-sm btn-danger rounded-circle" title="Tambah ke Keranjang">
                                            <i class="bi bi-cart-plus"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    <i class="bi bi-box-seam fs-2 d-block mb-2 opacity-50"></i>
                                    Belum ada produk di kategori ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

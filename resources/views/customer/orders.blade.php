@extends('layouts.app')
@section('title', 'Pesanan Saya & Pelacakan')

@section('content')
<div class="container py-4 py-md-5" style="min-height: 75vh;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <span class="m3-chip mb-1"><i class="bi bi-bag-check-fill me-1"></i> PESANAN SAYA</span>
            <h2 class="fw-black mb-0">Pesanan &amp; Lacak Pengiriman</h2>
            <p class="text-muted small mb-0">Klik kartu pesanan untuk membuka timeline pengiriman, upload bukti bayar, konfirmasi diterima, atau cetak invoice.</p>
        </div>
        <a href="{{ route('katalog') }}" class="btn btn-outline-danger rounded-pill px-4 fw-bold btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Belanja Lagi
        </a>
    </div>

    @include('components.order-tracker-list', [
        'orders'      => $orders,
        'tabCounts'   => $tabCounts,
        'activeTab'   => $activeTab,
        'search'      => $search,
        'routeTarget' => route('customer.orders'),
        'isGuest'     => false,
    ])
</div>
@endsection

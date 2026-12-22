@extends('layouts.app')
@section('title', 'Lacak Pesanan')

@section('content')
<div class="container py-4 py-md-5" style="min-height: 75vh;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <span class="m3-chip mb-1"><i class="bi bi-truck me-1"></i> ORDER TRACKING</span>
            <h2 class="fw-black mb-0">Lacak Pesanan PartKu</h2>
            <p class="text-muted small mb-0">
                @auth
                    Menampilkan pesanan akun <strong>{{ auth()->user()->name }}</strong>. Cari cepat atau filter berdasarkan status di bawah.
                @else
                    Cari cepat berdasarkan Nomor Order, Nama Produk, atau Email checkout Anda — tanpa form bertingkat.
                @endauth
            </p>
        </div>
        @guest
            <a href="{{ route('login') }}" class="btn btn-dark rounded-pill px-4 fw-bold btn-sm">
                <i class="bi bi-box-arrow-in-right me-1"></i>Login untuk Lihat Semua
            </a>
        @endguest
    </div>

    @include('components.order-tracker-list', [
        'orders'      => $orders,
        'tabCounts'   => $tabCounts,
        'activeTab'   => $activeTab,
        'search'      => $search,
        'routeTarget' => route('order.track'),
        'isGuest'     => $isGuest,
    ])
</div>
@endsection

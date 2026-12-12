@extends('layouts.app')

@section('title', 'Lacak Pesanan')

@section('content')
<div class="container py-5" style="min-height: 70vh;">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="glass-panel rounded-4 p-4 p-md-5">
                <div class="text-center mb-4">
                    <span class="m3-chip mb-2"><i class="bi bi-truck me-1"></i> ORDER TRACKING</span>
                    <h2 class="fw-black mb-1">Lacak Pesanan</h2>
                    <p class="text-muted small mb-0">Masukkan Nomor Order dan Email yang digunakan saat checkout.</p>
                </div>

                <form action="{{ route('order.track.result') }}" method="POST" class="mb-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor Order</label>
                        <input type="text" name="order_number" class="form-control rounded-3 font-mono-tech" placeholder="Contoh: PK-20261212-AB12" value="{{ old('order_number') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email (Saat Checkout)</label>
                        <input type="email" name="email" class="form-control rounded-3" placeholder="Contoh: budi@gmail.com" value="{{ old('email') }}" required>
                    </div>

                    <button type="submit" class="btn btn-danger rounded-pill w-100 fw-bold py-2">
                        <i class="bi bi-search me-1"></i> Lacak Pesanan
                    </button>
                </form>

                @if(isset($order))
                    <hr class="opacity-25">
                    <div class="alert alert-success rounded-4 border-success border-opacity-25">
                        <h6 class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-1"></i> Pesanan Ditemukan!</h6>
                        <p class="mb-0 small">Status Saat Ini: <strong class="font-mono-tech">{{ strtoupper($order->status) }}</strong></p>
                    </div>

                    <div class="m3-surface-card p-3">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">No. Order</span>
                            <strong class="font-mono-tech">{{ $order->order_number }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Tanggal</span>
                            <strong>{{ $order->created_at->format('d M Y H:i') }} WIB</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Total</span>
                            <strong class="text-danger">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                        </div>
                        @if($order->tracking_number)
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">No. Resi</span>
                                <strong class="font-mono-tech text-primary">{{ $order->tracking_number }}</strong>
                            </div>
                        @endif
                        <hr class="opacity-25">
                        <h6 class="fw-bold small mb-2">Item Pesanan:</h6>
                        <ul class="small text-muted mb-0 ps-3">
                            @foreach($order->items as $item)
                                <li>{{ $item->product_name_snapshot ?? ($item->product->name ?? 'Produk') }} ({{ $item->qty }}x)</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

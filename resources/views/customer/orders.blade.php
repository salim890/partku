@extends('layouts.app')
@section('title', 'Pesanan Saya')

@push('styles')
<style> 
    body { background-color: #f4f4f4; } 
    .modal-backdrop { z-index: 1040; }
</style>
@endpush

@section('content')
<div class="container py-5">
    <h3 class="fw-bold mb-4">Riwayat Pesanan Saya</h3>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @forelse($orders as $order)
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 8px;">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                <div>
                    <strong class="text-dark">{{ $order->order_number }}</strong><br>
                    <small class="text-muted">{{ $order->created_at->format('d M Y, H:i') }}</small>
                </div>
                                <div>
                    @php
                        $normStatus = \App\Enums\OrderStatus::normalize((string) $order->status)->value;
                    @endphp
                    @if($normStatus == 'pending')
                        <span class="badge bg-warning text-dark">MENUNGGU PEMBAYARAN</span>
                    @elseif($normStatus == 'paid')
                        <span class="badge bg-success">LUNAS (DIBAYAR)</span>
                    @elseif($normStatus == 'packed')
                        <span class="badge bg-primary">SEDANG DIKEMAS</span>
                    @elseif($normStatus == 'shipped')
                        <span class="badge bg-info text-dark">SEDANG DIKIRIM</span>
                    @elseif($normStatus == 'completed')
                        <span class="badge bg-success">SELESAI</span>
                    @else
                        <span class="badge bg-danger">DIBATALKAN</span>
                    @endif
                </div>
            </div>
            
            <div class="card-body">
                {{-- Visual Sequential Progress Bar --}}
                @if($normStatus !== 'cancelled')
                    @php
                        $steps = ['pending' => 'Order Dibuat', 'paid' => 'Lunas', 'packed' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai'];
                        $stepKeys = array_keys($steps);
                        $currentIdx = array_search($normStatus, $stepKeys, true);
                        $currentIdx = $currentIdx === false ? 0 : $currentIdx;
                    @endphp
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 p-2 rounded-3 bg-light border small">
                        @foreach($steps as $sKey => $sLabel)
                            @php $sIdx = array_search($sKey, $stepKeys, true); @endphp
                            <span class="badge rounded-pill {{ $sIdx <= $currentIdx ? 'bg-danger' : 'bg-secondary bg-opacity-25 text-muted' }}">
                                {{ $sIdx + 1 }}. {{ $sLabel }}
                            </span>
                            @if(!$loop->last)
                                <i class="bi bi-chevron-right text-muted d-none d-sm-inline" style="font-size: 0.7rem;"></i>
                            @endif
                        @endforeach
                    </div>
                @endif
                {{-- Tampilkan Resi Jika Ada --}}
                @if($order->tracking_number)
                    <div class="alert alert-info py-2 mb-3 d-flex align-items-center">
                        <i class="bi bi-truck me-2 fs-5"></i> 
                        <span>No. Resi Pengiriman: <strong>{{ $order->tracking_number }}</strong> ({{ $order->shipping_method }})</span>
                    </div>
                @endif

                {{-- Status Bukti Pembayaran --}}
                @if($order->payment_proof)
                    <div class="alert alert-success py-2 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-receipt text-success me-2 fs-5"></i>
                            <span class="small">Bukti pembayaran transfer telah diunggah.</span>
                        </div>
                        <button type="button" onclick="showCustomerProofModal('{{ route('order.proof.show', $order->id) }}', '{{ $order->order_number }}')" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-eye me-1"></i> Lihat Bukti
                        </button>
                    </div>
                @elseif($order->status === 'pending')
                    <div class="alert alert-warning py-2 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-exclamation-circle text-warning me-2 fs-5"></i>
                            <span class="small">Menunggu bukti pembayaran transfer Anda.</span>
                        </div>
                        <a href="{{ route('customer.order.detail', $order->id) }}" class="btn btn-sm btn-warning text-dark fw-bold">
                            <i class="bi bi-upload me-1"></i> Unggah Bukti
                        </a>
                    </div>
                @endif
                @foreach($order->items as $item)
                    <div class="d-flex align-items-center mb-3 border-bottom pb-3">
                        <img src="{{ $item->product->image_url }}" style="width: 60px; height: 60px; object-fit: contain;" class="me-3 border rounded">
                        <div class="flex-grow-1">
                            <div class="fw-bold">{{ $item->product->name }}</div>
                            <small class="text-muted">{{ $item->qty }} barang x Rp {{ number_format($item->price, 0, ',', '.') }}</small>
                            
                            {{-- TOMBOL ULASAN (Hanya muncul jika status 'selesai' / 'completed') --}}
                            @if(in_array($order->status, ['completed', 'selesai']))
                                @php
                                    $sudahReview = \App\Models\Review::where('user_id', auth()->id())->where('product_id', $item->product_id)->where('order_id', $order->id)->exists();
                                @endphp
                                
                                @if(!$sudahReview)
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-warning fw-bold" data-bs-toggle="modal" data-bs-target="#reviewModal-{{ $order->id }}-{{ $item->product_id }}">
                                            <i class="bi bi-star-fill"></i> Beri Ulasan
                                        </button>
                                    </div>

                                    <!-- Modal Ulasan -->
                                    <div class="modal fade" id="reviewModal-{{ $order->id }}-{{ $item->product_id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form action="{{ route('review.store', [$order->id, $item->product_id]) }}" method="POST" class="modal-content">
                                                @csrf
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Ulasan untuk {{ $item->product->name }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Rating Bintang</label>
                                                        <select name="rating" class="form-select" required>
                                                            <option value="5">⭐⭐⭐⭐⭐ (Sangat Bagus)</option>
                                                            <option value="4">⭐⭐⭐⭐ (Bagus)</option>
                                                            <option value="3">⭐⭐⭐ (Cukup)</option>
                                                            <option value="2">⭐⭐ (Kurang)</option>
                                                            <option value="1">⭐ (Sangat Kurang)</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Komentar (Opsional)</label>
                                                        <textarea name="comment" class="form-control" rows="3" placeholder="Ceritakan pengalamanmu menggunakan produk ini..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="submit" class="btn btn-warning fw-bold w-100">Kirim Ulasan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @else
                                    <span class="badge bg-success mt-2">Sudah Diulas</span>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach

                <hr>
                
                {{-- Total dan Tombol Detail --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <span class="text-muted">Total Belanja:</span>
                    <div class="d-flex align-items-center gap-3">
                        <strong class="text-danger fs-5">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                        <a href="{{ route('customer.order.detail', $order->id) }}" class="btn btn-outline-danger btn-sm fw-bold">
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="text-center py-5 bg-white rounded shadow-sm">
            <i class="bi bi-box-seam text-muted" style="font-size: 4rem;"></i>
            <h5 class="mt-3">Belum ada pesanan</h5>
            <a href="{{ route('katalog') }}" class="btn btn-danger mt-3">Mulai Belanja</a>
        </div>
    @endforelse
</div>

{{-- MODAL PREVIEW BUKTI TRANSFER UNTUK PEMBELI --}}
<div class="modal fade" id="customerProofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0 rounded-4">
            <div class="modal-header border-bottom py-3">
                <h6 class="modal-title fw-bold mb-0" id="customerProofModalTitle">Bukti Pembayaran Transfer</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3 bg-light">
                <div id="customerProofLoading" class="py-4">
                    <div class="spinner-border text-danger" role="status"></div>
                    <div class="small text-muted mt-2">Memuat gambar bukti...</div>
                </div>
                <img id="customerProofModalImg" src="" alt="Bukti Transfer" class="img-fluid rounded border shadow-sm d-none" style="max-height: 480px; object-fit: contain; width: 100%;" onload="document.getElementById('customerProofLoading').classList.add('d-none'); this.classList.remove('d-none');" onerror="this.classList.add('d-none'); document.getElementById('customerProofLoading').innerHTML = '<div class=\'alert alert-warning mb-0 small\'>Gagal memuat gambar bukti transfer.</div>';">
            </div>
            <div class="modal-footer border-top py-2 d-flex justify-content-between">
                <a id="customerProofDirectLink" href="#" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Ukuran Penuh
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function showCustomerProofModal(url, orderNumber) {
    document.getElementById('customerProofModalTitle').textContent = 'Bukti Pembayaran #' + orderNumber;
    document.getElementById('customerProofModalImg').classList.add('d-none');
    document.getElementById('customerProofLoading').classList.remove('d-none');
    document.getElementById('customerProofModalImg').src = url;
    document.getElementById('customerProofDirectLink').href = url;
    
    const myModal = new bootstrap.Modal(document.getElementById('customerProofModal'));
    myModal.show();
}
</script>
@endpush
@endsection
@php
    $routeTarget = $routeTarget ?? route('customer.orders');
    $tabs = [
        'all'       => ['label' => 'Semua',        'icon' => 'bi-grid'],
        'pending'   => ['label' => 'Belum Bayar',  'icon' => 'bi-wallet2'],
        'packed'    => ['label' => 'Dikemas',      'icon' => 'bi-box-seam'],
        'shipped'   => ['label' => 'Dikirim',      'icon' => 'bi-truck'],
        'completed' => ['label' => 'Selesai',      'icon' => 'bi-patch-check'],
        'returned'  => ['label' => 'Pengembalian', 'icon' => 'bi-arrow-return-left'],
        'cancelled' => ['label' => 'Dibatalkan',   'icon' => 'bi-x-circle'],
    ];
@endphp

@push('styles')
<style>
    .shopee-tabs-scroll {
        display: flex;
        overflow-x: auto;
        gap: 6px;
        scrollbar-width: thin;
        padding-bottom: 4px;
    }
    .shopee-tab {
        white-space: nowrap;
        border-radius: 999px;
        padding: 9px 16px;
        font-size: 0.85rem;
        font-weight: 700;
        text-decoration: none;
        color: #495057;
        background: #fff;
        border: 1px solid #e5e7eb;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .shopee-tab:hover {
        border-color: #dc3545;
        color: #dc3545;
    }
    .shopee-tab.active {
        background: #dc3545;
        border-color: #dc3545;
        color: #fff;
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.25);
    }
    .shopee-order-card {
        border-radius: 16px;
        border: 1px solid rgba(20, 20, 24, 0.08);
        background: #fff;
        transition: all 0.2s;
        cursor: pointer;
    }
    .shopee-order-card:hover {
        border-color: #dc3545;
        transform: translateY(-2px);
        box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.12);
    }
    .track-timeline {
        position: relative;
        padding-left: 28px;
    }
    .track-timeline::before {
        content: '';
        position: absolute;
        left: 9px;
        top: 6px;
        bottom: 6px;
        width: 2px;
        background: #e5e7eb;
    }
    .track-step {
        position: relative;
        padding-bottom: 18px;
    }
    .track-step:last-child { padding-bottom: 0; }
    .track-step-dot {
        position: absolute;
        left: -28px;
        top: 2px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #e5e7eb;
        border: 3px solid #fff;
        box-shadow: 0 0 0 1px #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
        color: #fff;
    }
    .track-step.done .track-step-dot {
        background: #16a34a;
        box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.25);
    }
    .track-step.current .track-step-dot {
        background: #dc3545;
        box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.22);
    }
    .track-step.failed .track-step-dot {
        background: #6c757d;
        box-shadow: 0 0 0 3px rgba(108, 117, 125, 0.2);
    }
</style>
@endpush

{{-- 1. SEARCH BAR MUDAH (Satu input cepat) --}}
<div class="glass-panel rounded-4 p-3 p-md-4 mb-3 bg-white shadow-sm">
    <form action="{{ $routeTarget }}" method="GET" class="row g-2 align-items-center">
        <input type="hidden" name="status" value="{{ $activeTab }}">
        <div class="col-md-9 col-lg-10">
            <div class="input-group input-group-lg">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-danger"></i></span>
                <input type="text"
                       name="search"
                       class="form-control border-start-0 fs-6"
                       placeholder="Cari Nomor Order (PK-...), Nama Produk, atau Email..."
                       value="{{ $search }}"
                       autocomplete="off">
                @if($search !== '')
                    <a href="{{ $routeTarget }}?status={{ $activeTab }}" class="btn btn-outline-secondary d-flex align-items-center" title="Hapus pencarian">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </div>
        <div class="col-md-3 col-lg-2 d-grid">
            <button type="submit" class="btn btn-danger btn-lg fw-bold fs-6 rounded-pill">
                <i class="bi bi-search me-1"></i> Cari
            </button>
        </div>
    </form>
</div>

{{-- 2. TAB STATUS PESANAN HORIZONTAL ALA SHOPEE / TOKOPEDIA --}}
<div class="shopee-tabs-scroll mb-4">
    @foreach($tabs as $tabKey => $tabInfo)
        @php
            $cnt = $tabCounts[$tabKey] ?? 0;
            $isActive = $activeTab === $tabKey;
        @endphp
        <a href="{{ $routeTarget }}?status={{ $tabKey }}{{ $search !== '' ? '&search=' . urlencode($search) : '' }}"
           class="shopee-tab {{ $isActive ? 'active' : '' }}">
            <i class="bi {{ $tabInfo['icon'] }}"></i>
            <span>{{ $tabInfo['label'] }}</span>
            <span class="badge rounded-pill {{ $isActive ? 'bg-white text-danger' : 'bg-light text-dark border' }}" style="font-size: 0.72rem;">{{ $cnt }}</span>
        </a>
    @endforeach
</div>

{{-- 3. DAFTAR KARTU PESANAN RINGKAS --}}
@forelse($orders as $order)
    @php
        $normEnum = \App\Enums\OrderStatus::normalize((string) $order->status);
        $normStatus = $normEnum->value;
        $firstItem = $order->items->first();
        $totalQty = $order->items->sum('qty');
        $otherItemsCount = max(0, $order->items->count() - 1);
    @endphp
    <div class="shopee-order-card p-3 p-md-4 mb-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#orderDetailModal-{{ $order->id }}">
        {{-- Card Top Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-bag-fill text-danger"></i>
                <strong class="font-mono-tech text-dark">{{ $order->order_number }}</strong>
                <span class="text-muted small d-none d-sm-inline">&bull; {{ $order->created_at->format('d M Y, H:i') }} WIB</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if($order->tracking_number)
                    <span class="badge bg-info bg-opacity-10 text-primary border border-info-subtle font-mono-tech d-none d-md-inline">
                        <i class="bi bi-truck me-1"></i>{{ $order->tracking_number }}
                    </span>
                @endif
                <span class="badge {{ $normEnum->badgeClass() }} rounded-pill px-3 py-1">
                    {{ strtoupper($normEnum->label()) }}
                </span>
            </div>
        </div>

        {{-- Compact Product Preview --}}
        <div class="d-flex align-items-center gap-3">
            <img src="{{ $firstItem && $firstItem->product ? $firstItem->product->image_url : 'https://api.iconify.design/mdi:cog.svg?color=%23666666&width=100&height=100' }}"
                 alt="Produk"
                 class="rounded-3 border bg-white p-1 flex-shrink-0"
                 style="width: 72px; height: 72px; object-fit: contain;">
            <div class="flex-grow-1 min-w-0">
                <div class="fw-bold text-dark text-truncate">
                    {{ $firstItem ? ($firstItem->product_name_snapshot ?? ($firstItem->product->name ?? 'Suku Cadang')) : 'Pesanan PartKu' }}
                </div>
                <div class="small text-muted">
                    {{ $totalQty }} barang @if($otherItemsCount > 0) <span class="badge bg-light text-dark border">+{{ $otherItemsCount }} produk lainnya</span> @endif
                </div>
                @if($normStatus === 'pending' && !$order->hasPaymentProof())
                    <div class="small text-warning-emphasis fw-semibold mt-1">
                        <i class="bi bi-exclamation-circle me-1"></i>Menunggu upload bukti transfer
                    </div>
                @elseif($normStatus === 'pending' && $order->hasPaymentProof())
                    <div class="small text-success fw-semibold mt-1">
                        <i class="bi bi-check-circle me-1"></i>Bukti transfer diunggah — menunggu verifikasi admin
                    </div>
                @elseif($normStatus === 'shipped' && $order->tracking_number)
                    <div class="small text-primary fw-semibold mt-1">
                        <i class="bi bi-truck me-1"></i>{{ $order->courier_name ?: $order->shipping_method }} &bull; Resi: <span class="font-mono-tech">{{ $order->tracking_number }}</span>
                    </div>
                @endif
            </div>
            <div class="text-end flex-shrink-0">
                <div class="small text-muted">Total Pesanan</div>
                <div class="fs-5 fw-black text-danger">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                <span class="small text-danger fw-bold">Lihat Lacak &amp; Rincian <i class="bi bi-chevron-right"></i></span>
            </div>
        </div>
    </div>

    {{-- 4. MODAL / DRAWER RINCIAN LENGKAP & TIMELINE ALA SHOPEE --}}
    <div class="modal fade" id="orderDetailModal-{{ $order->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-dark text-white py-3">
                    <div>
                        <h6 class="modal-title fw-bold mb-0 font-mono-tech">{{ $order->order_number }}</h6>
                        <small class="opacity-75">{{ $order->created_at->format('d F Y, H:i') }} WIB &bull; {{ $order->payment_method }}</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge {{ $normEnum->badgeClass() }}">{{ strtoupper($normEnum->label()) }}</span>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                </div>

                <div class="modal-body p-4">
                    {{-- Timeline Perjalanan Paket Step-by-Step --}}
                    <div class="p-3 rounded-4 bg-light border mb-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt-fill text-danger me-1"></i> Timeline Perjalanan Pesanan</h6>
                        @php
                            $orderRank = match ($normStatus) {
                                'pending'   => 1,
                                'paid'      => 2,
                                'packed'    => 3,
                                'shipped'   => 4,
                                'completed' => 5,
                                default     => 0,
                            };
                        @endphp

                        @if(in_array($normStatus, ['cancelled', 'returned'], true))
                            <div class="track-timeline">
                                <div class="track-step done">
                                    <div class="track-step-dot"><i class="bi bi-check"></i></div>
                                    <div class="fw-bold small">Pesanan Dibuat</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $order->created_at->format('d M Y, H:i') }} WIB</div>
                                </div>
                                <div class="track-step failed">
                                    <div class="track-step-dot"><i class="bi {{ $normStatus === 'returned' ? 'bi-arrow-return-left' : 'bi-x' }}"></i></div>
                                    <div class="fw-bold small text-danger">
                                        {{ $normStatus === 'returned' ? 'Pengembalian Barang (Retur)' : 'Pesanan Dibatalkan' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        @if($normStatus === 'returned' && $order->returned_at)
                                            {{ $order->returned_at->format('d M Y, H:i') }} WIB
                                        @elseif($normStatus === 'cancelled' && $order->cancelled_at)
                                            {{ $order->cancelled_at->format('d M Y, H:i') }} WIB
                                        @endif
                                        — Stok produk otomatis dikembalikan.
                                    </div>
                                    @if($order->return_reason)
                                        <div class="small bg-white border rounded-3 p-2 mt-1"><strong>Alasan:</strong> {{ $order->return_reason }}</div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="track-timeline">
                                <div class="track-step {{ $orderRank > 1 ? 'done' : ($orderRank === 1 ? 'current' : '') }}">
                                    <div class="track-step-dot"><i class="bi {{ $orderRank >= 1 ? 'bi-check' : '' }}"></i></div>
                                    <div class="fw-bold small">1. Pesanan Dibuat</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $order->created_at->format('d M Y, H:i') }} WIB</div>
                                </div>
                                <div class="track-step {{ $orderRank > 2 ? 'done' : ($orderRank === 2 ? 'current' : '') }}">
                                    <div class="track-step-dot"><i class="bi {{ $orderRank >= 2 ? 'bi-check' : '' }}"></i></div>
                                    <div class="fw-bold small">2. Pembayaran Diverifikasi</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $order->paid_at ? $order->paid_at->format('d M Y, H:i') . ' WIB' : ($orderRank >= 2 ? 'Lunas terverifikasi' : 'Menunggu transfer & verifikasi admin') }}
                                    </div>
                                </div>
                                <div class="track-step {{ $orderRank > 3 ? 'done' : ($orderRank === 3 ? 'current' : '') }}">
                                    <div class="track-step-dot"><i class="bi {{ $orderRank >= 3 ? 'bi-check' : '' }}"></i></div>
                                    <div class="fw-bold small">3. Sedang Dikemas</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $order->packed_at ? $order->packed_at->format('d M Y, H:i') . ' WIB' : ($orderRank >= 3 ? 'Pesanan disiapkan tim gudang PartKu' : 'Belum diproses') }}
                                    </div>
                                </div>
                                <div class="track-step {{ $orderRank > 4 ? 'done' : ($orderRank === 4 ? 'current' : '') }}">
                                    <div class="track-step-dot"><i class="bi {{ $orderRank >= 4 ? 'bi-check' : '' }}"></i></div>
                                    <div class="fw-bold small">4. Diserahkan ke Kurir</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $order->courier_name ?: $order->shipping_method }}
                                        @if($order->tracking_number)
                                            &bull; Resi: <strong class="font-mono-tech text-primary">{{ $order->tracking_number }}</strong>
                                        @endif
                                        @if($order->shipped_at)
                                            ({{ $order->shipped_at->format('d M Y, H:i') }} WIB)
                                        @endif
                                    </div>
                                </div>
                                <div class="track-step {{ $orderRank === 5 ? 'done' : '' }}">
                                    <div class="track-step-dot"><i class="bi {{ $orderRank === 5 ? 'bi-check' : '' }}"></i></div>
                                    <div class="fw-bold small">5. Pesanan Selesai</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $order->completed_at ? $order->completed_at->format('d M Y, H:i') . ' WIB' : ($orderRank === 5 ? 'Diterima oleh pembeli' : 'Menunggu konfirmasi penerimaan') }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Alamat & Info Pengiriman --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border h-100 small">
                                <div class="fw-bold text-danger mb-1"><i class="bi bi-geo-alt me-1"></i>Alamat Pengiriman</div>
                                <div class="fw-bold text-dark">{{ $order->customer_name }}</div>
                                <div class="text-muted">{{ $order->customer_phone }} &bull; {{ $order->customer_email }}</div>
                                <div class="mt-1 text-dark">{{ $order->customer_address }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border h-100 small">
                                <div class="fw-bold text-danger mb-1"><i class="bi bi-receipt me-1"></i>Rincian Biaya</div>
                                @php
                                    $itemSubtotal = $order->items->sum(fn($it) => ($it->price_snapshot ?? $it->price) * $it->qty);
                                    $discountAmt = max(0, $itemSubtotal + $order->shipping_cost - $order->total_amount);
                                @endphp
                                <div class="d-flex justify-content-between mb-1"><span>Subtotal Produk</span><strong>Rp {{ number_format($itemSubtotal, 0, ',', '.') }}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Ongkos Kirim</span><strong>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</strong></div>
                                @if($discountAmt > 0)
                                    <div class="d-flex justify-content-between mb-1 text-success"><span>Diskon Voucher</span><strong>- Rp {{ number_format($discountAmt, 0, ',', '.') }}</strong></div>
                                @endif
                                <hr class="my-2">
                                <div class="d-flex justify-content-between fs-6"><strong>Grand Total</strong><strong class="text-danger">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong></div>
                            </div>
                        </div>
                    </div>

                    {{-- Daftar Produk --}}
                    <h6 class="fw-bold mb-2">Rincian Produk ({{ $totalQty }} pcs)</h6>
                    <div class="border rounded-3 p-2 mb-4">
                        @foreach($order->items as $item)
                            <div class="d-flex align-items-center gap-3 p-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <img src="{{ $item->product ? $item->product->image_url : 'https://api.iconify.design/mdi:cog.svg?color=%23666666&width=80&height=80' }}"
                                     style="width: 52px; height: 52px; object-fit: contain;" class="border rounded bg-white p-1">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-bold small text-dark">{{ $item->product_name_snapshot ?? ($item->product->name ?? 'Produk') }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">{{ $item->qty }} x Rp {{ number_format($item->price_snapshot ?? $item->price, 0, ',', '.') }}</div>
                                </div>
                                <div class="fw-bold small text-dark text-nowrap">
                                    Rp {{ number_format(($item->price_snapshot ?? $item->price) * $item->qty, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Upload Bukti Bayar (Khusus Belum Bayar) --}}
                    @if($normStatus === 'pending')
                        <div class="p-3 rounded-4 border border-warning bg-warning bg-opacity-10 mb-3">
                            <h6 class="fw-bold mb-2"><i class="bi bi-cloud-arrow-up-fill text-danger me-1"></i>Bukti Transfer Pembayaran</h6>
                            @if($order->hasPaymentProof())
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <span class="small text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Bukti transfer telah terunggah.</span>
                                    <a href="{{ $order->payment_proof_url }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill">
                                        <i class="bi bi-eye me-1"></i>Lihat Bukti
                                    </a>
                                </div>
                            @endif
                            <form action="{{ route('order.upload.proof', $order->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="input-group input-group-sm">
                                    <input type="file" name="payment_proof" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                    <button type="submit" class="btn btn-danger fw-bold">
                                        <i class="bi bi-upload me-1"></i>{{ $order->hasPaymentProof() ? 'Ganti Bukti' : 'Upload Bukti Bayar' }}
                                    </button>
                                </div>
                                <small class="text-muted">JPG/PNG/WEBP, maks. 3MB. Tersimpan aman di server &amp; database.</small>
                            </form>
                        </div>
                    @elseif($order->hasPaymentProof())
                        <div class="d-flex justify-content-between align-items-center p-2 px-3 bg-success bg-opacity-10 border border-success-subtle rounded-3 mb-3 small">
                            <span class="text-success fw-semibold"><i class="bi bi-patch-check-fill me-1"></i>Bukti transfer tersimpan</span>
                            <a href="{{ $order->payment_proof_url }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill py-0 px-3">Lihat Bukti</a>
                        </div>
                    @endif

                    {{-- Ajukan Pengembalian (jika Dikirim / Selesai) --}}
                    @if(in_array($normStatus, ['shipped', 'completed'], true))
                        <details class="border rounded-3 p-3 bg-light mb-2">
                            <summary class="small fw-bold text-secondary" style="cursor: pointer;">
                                <i class="bi bi-arrow-return-left me-1"></i>Ada kendala? Ajukan Pengembalian Barang
                            </summary>
                            <form action="{{ route('order.return', $order->id) }}" method="POST" class="mt-2" onsubmit="return confirm('Yakin ingin mengajukan pengembalian pesanan ini? Stok barang akan dikembalikan.')">
                                @csrf
                                <textarea name="return_reason" class="form-control form-control-sm mb-2" rows="2" placeholder="Tuliskan alasan pengembalian (minimal 5 karakter)..." required minlength="5"></textarea>
                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">Kirim Pengajuan Pengembalian</button>
                            </form>
                        </details>
                    @endif

                    {{-- Review Produk jika Selesai & Login --}}
                    @if($normStatus === 'completed' && auth()->check())
                        <div class="mt-3">
                            @foreach($order->items as $item)
                                @if($item->product)
                                    @php
                                        $sudahReview = \App\Models\Review::where('user_id', auth()->id())->where('product_id', $item->product_id)->where('order_id', $order->id)->exists();
                                    @endphp
                                    @if(!$sudahReview)
                                        <form action="{{ route('review.store', [$order->id, $item->product_id]) }}" method="POST" class="p-3 bg-light border rounded-3 mb-2">
                                            @csrf
                                            <div class="small fw-bold mb-2"><i class="bi bi-star-fill text-warning me-1"></i>Beri Ulasan: {{ $item->product->name }}</div>
                                            <div class="row g-2">
                                                <div class="col-sm-4">
                                                    <select name="rating" class="form-select form-select-sm" required>
                                                        <option value="5">⭐⭐⭐⭐⭐ (5)</option>
                                                        <option value="4">⭐⭐⭐⭐ (4)</option>
                                                        <option value="3">⭐⭐⭐ (3)</option>
                                                        <option value="2">⭐⭐ (2)</option>
                                                        <option value="1">⭐ (1)</option>
                                                    </select>
                                                </div>
                                                <div class="col-sm-6">
                                                    <input type="text" name="comment" class="form-control form-control-sm" placeholder="Komentar singkat...">
                                                </div>
                                                <div class="col-sm-2 d-grid">
                                                    <button type="submit" class="btn btn-sm btn-warning fw-bold">Kirim</button>
                                                </div>
                                            </div>
                                        </form>
                                    @else
                                        <span class="badge bg-success me-1 mb-1"><i class="bi bi-check2 me-1"></i>{{ $item->product->name }} sudah diulas</span>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Footer Action Buttons --}}
                <div class="modal-footer flex-wrap justify-content-between gap-2 bg-light">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ auth()->check() && (int) $order->user_id === (int) auth()->id() ? route('customer.order.detail', $order->id) : route('order.success', $order->id) }}"
                           class="btn btn-sm btn-outline-dark rounded-pill fw-bold" target="_blank">
                            <i class="bi bi-printer me-1"></i>Cetak Invoice
                        </a>
                        @if($normStatus === 'pending')
                            <form action="{{ route('order.cancel', $order->id) }}" method="POST" class="m-0" onsubmit="return confirm('Batalkan pesanan {{ $order->order_number }}?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill fw-bold">
                                    <i class="bi bi-x-circle me-1"></i>Batalkan Pesanan
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="d-flex gap-2">
                        @if($normStatus === 'shipped')
                            <form action="{{ route('order.confirm.received', $order->id) }}" method="POST" class="m-0" onsubmit="return confirm('Pastikan paket sudah Anda terima dalam kondisi baik. Konfirmasi selesai?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success rounded-pill fw-bold px-3">
                                    <i class="bi bi-check2-circle me-1"></i>Konfirmasi Pesanan Diterima
                                </button>
                            </form>
                        @endif
                        <button type="button" class="btn btn-sm btn-secondary rounded-pill" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="glass-panel rounded-4 text-center py-5 bg-white shadow-sm">
        <i class="bi bi-box-seam text-muted opacity-50" style="font-size: 4rem;"></i>
        <h5 class="mt-3 fw-bold">
            @if($search !== '')
                Pesanan "{{ $search }}" tidak ditemukan
            @elseif($activeTab !== 'all')
                Tidak ada pesanan pada tab "{{ $tabs[$activeTab]['label'] ?? $activeTab }}"
            @elseif(isset($isGuest) && $isGuest)
                Masukkan Nomor Order, Nama Produk, atau Email di atas
            @else
                Belum ada riwayat pesanan
            @endif
        </h5>
        <p class="text-muted small mb-3">
            @if(isset($isGuest) && $isGuest && $search === '')
                Login ke akun Anda untuk melihat seluruh riwayat pesanan secara otomatis tanpa mengetik pencarian.
            @else
                Coba ubah tab status atau kata kunci pencarian Anda.
            @endif
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            @if(isset($isGuest) && $isGuest)
                <a href="{{ route('login') }}" class="btn btn-danger rounded-pill px-4 fw-bold">Masuk Akun</a>
            @endif
            <a href="{{ route('katalog') }}" class="btn btn-outline-dark rounded-pill px-4 fw-bold">Mulai Belanja</a>
        </div>
    </div>
@endforelse

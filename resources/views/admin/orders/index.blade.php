@extends('layouts.admin')

@section('title', 'Penjualan / Transaksi')

@push('styles')
<style>
    .status-pill {
        border-radius: 50rem;
        padding: 6px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .status-pill.active { box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
    .table th { background: #f8f9fa; font-size: 0.82rem; color: #555; text-transform: uppercase; letter-spacing: 0.5px; }
    .table td { font-size: 0.86rem; vertical-align: middle; }
    .proof-zoom-viewport {
        overflow: auto;
        max-height: 62vh;
        background: #141720;
        border-radius: 10px;
        padding: 12px;
        text-align: center;
    }
    #proofModalImg {
        transition: transform 0.2s ease;
        transform-origin: center top;
        max-width: 100%;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    {{-- HEADER & STATS PILLS --}}
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.orders.index') }}" class="status-pill {{ !request('status') || request('status') == 'all' ? 'btn btn-dark active' : 'btn btn-outline-secondary' }}">
            Semua <span class="badge bg-secondary ms-1">{{ $statusCounts['all'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'pending'])) }}" class="status-pill {{ request('status') == 'pending' ? 'btn btn-warning text-dark active' : 'btn btn-outline-warning text-dark' }}">
            Belum Bayar <span class="badge bg-dark ms-1">{{ $statusCounts['pending'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'paid'])) }}" class="status-pill {{ request('status') == 'paid' ? 'btn btn-success active' : 'btn btn-outline-success' }}">
            Lunas <span class="badge bg-light text-dark ms-1">{{ $statusCounts['paid'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'packed'])) }}" class="status-pill {{ request('status') == 'packed' ? 'btn btn-primary active' : 'btn btn-outline-primary' }}">
            Dikemas <span class="badge bg-light text-dark ms-1">{{ $statusCounts['packed'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'shipped'])) }}" class="status-pill {{ request('status') == 'shipped' ? 'btn btn-info text-dark active' : 'btn btn-outline-info text-dark' }}">
            Dikirim <span class="badge bg-dark ms-1">{{ $statusCounts['shipped'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'completed'])) }}" class="status-pill {{ request('status') == 'completed' ? 'btn btn-success active' : 'btn btn-outline-success' }}">
            Selesai <span class="badge bg-light text-dark ms-1">{{ $statusCounts['completed'] }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'returned'])) }}" class="status-pill {{ request('status') == 'returned' ? 'btn btn-secondary active' : 'btn btn-outline-secondary' }}">
            Pengembalian <span class="badge bg-light text-dark ms-1">{{ $statusCounts['returned'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['status' => 'cancelled'])) }}" class="status-pill {{ request('status') == 'cancelled' ? 'btn btn-danger active' : 'btn btn-outline-danger' }}">
            Batal <span class="badge bg-light text-dark ms-1">{{ $statusCounts['cancelled'] }}</span>
        </a>
    </div>

    {{-- KARTU FILTER & PENCARIAN --}}
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius: 10px;">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="status" value="{{ request('status', 'all') }}">

            <div class="col-md-4">
                <label class="form-label small fw-bold text-muted">Cari Transaksi</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-danger"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="No. Order, Nama, Email, Telp, Resi..." value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}">
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-danger w-100 fw-bold">
                    <i class="bi bi-funnel"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'start_date', 'end_date']) || (request('status') && request('status') !== 'all'))
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- TABEL TRANSAKSI --}}
    <div class="card border-0 shadow-sm p-4" style="border-radius: 10px;">
        <div class="table-responsive">
            <table class="table table-hover border align-middle mb-0">
                <thead>
                    <tr>
                        <th>No. Order &amp; Tanggal</th>
                        <th>Pembeli</th>
                        <th>Item Barang</th>
                        <th>Total &amp; Bukti Transfer</th>
                        <th>Status &amp; Pengiriman</th>
                        <th style="min-width: 240px;">Ubah Status / Ekspedisi / Resi</th>
                        <th width="90" class="text-center">Nota &amp; Resi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                    @php
                        $currentEnum = \App\Enums\OrderStatus::normalize((string) $order->status);
                        $isFinal = $currentEnum->isFinal();
                        $allowedNext = array_map(fn($s) => $s->value, $currentEnum->allowedNextStatuses());
                        $allOptions = [
                            'pending'   => 'Belum Bayar',
                            'paid'      => 'Dibayar (Lunas)',
                            'packed'    => 'Dikemas',
                            'shipped'   => 'Dikirim',
                            'completed' => 'Selesai',
                            'returned'  => 'Pengembalian (Retur)',
                            'cancelled' => 'Dibatalkan',
                        ];
                    @endphp
                    <tr>
                        <td>
                            <strong class="text-dark font-monospace">{{ $order->order_number }}</strong>
                            <div class="text-muted small">
                                <i class="bi bi-clock me-1"></i>{{ $order->created_at->format('d M Y, H:i') }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->customer_name }}</div>
                            <small class="text-muted d-block">{{ $order->customer_phone }}</small>
                            <small class="text-muted">{{ $order->customer_email }}</small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $order->items->sum('qty') }} pcs</span>
                            <div class="small text-muted mt-1 text-truncate" style="max-width: 210px;">
                                @foreach($order->items as $it)
                                    <div>• {{ $it->product_name_snapshot ?? ($it->product->name ?? 'Produk') }} ({{ $it->qty }}x)</div>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            <span class="text-danger fw-bold fs-6">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                            <div class="small text-muted">{{ $order->payment_method }}</div>
                            @if($order->hasPaymentProof())
                                <div class="mt-1">
                                    <button type="button"
                                        onclick="showProofModal({
                                            url: '{{ $order->payment_proof_url }}',
                                            orderId: {{ $order->id }},
                                            orderNumber: '{{ $order->order_number }}',
                                            customer: '{{ addslashes($order->customer_name) }}',
                                            total: 'Rp {{ number_format($order->total_amount, 0, ',', '.') }}',
                                            isPending: {{ $currentEnum->value === 'pending' ? 'true' : 'false' }},
                                            verifyUrl: '{{ route('admin.order.status', $order->id) }}'
                                        })"
                                        class="btn btn-sm btn-success py-0 px-2 fw-bold mt-1"
                                        style="font-size: 0.74rem;"
                                        title="Klik untuk zoom & verifikasi bukti transfer">
                                        <i class="bi bi-image me-1"></i>Lihat &amp; Verifikasi
                                    </button>
                                </div>
                            @elseif($currentEnum->value === 'pending')
                                <div class="mt-1">
                                    <span class="badge bg-secondary bg-opacity-10 text-muted border border-secondary-subtle py-1 px-2" style="font-size: 0.72rem;">Belum unggah bukti</span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $currentEnum->badgeClass() }}">{{ strtoupper($currentEnum->label()) }}</span>
                            @if($order->courier_name || $order->shipping_method)
                                <div class="small text-muted mt-1"><i class="bi bi-truck me-1"></i>{{ $order->courier_name ?: $order->shipping_method }}</div>
                            @endif
                            @if($order->tracking_number)
                                <div class="small text-primary font-monospace fw-bold">Resi: {{ $order->tracking_number }}</div>
                            @endif
                            @if($order->return_reason)
                                <div class="small text-danger mt-1" style="max-width: 180px;"><strong>Alasan Retur:</strong> {{ $order->return_reason }}</div>
                            @endif
                        </td>
                        <td>
                            @if($isFinal)
                                <div class="p-2 rounded-3 bg-light border text-center">
                                    <span class="badge {{ $currentEnum->badgeClass() }} d-block mb-1">
                                        <i class="bi bi-lock-fill me-1"></i>{{ $currentEnum->label() }}
                                    </span>
                                    <small class="text-muted d-block" style="font-size: 0.7rem;">Status final (stok sudah dikembalikan)</small>
                                </div>
                            @else
                                <form action="{{ route('admin.order.status', $order->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="d-flex flex-column gap-1">
                                        <select name="status" class="form-select form-select-sm">
                                            @foreach($allOptions as $optVal => $optLabel)
                                                @php
                                                    $isCurrent = ($currentEnum->value === $optVal);
                                                    $isNextAllowed = in_array($optVal, $allowedNext, true);
                                                @endphp
                                                <option value="{{ $optVal }}"
                                                        {{ $isCurrent ? 'selected' : '' }}
                                                        {{ (!$isCurrent && !$isNextAllowed) ? 'disabled' : '' }}>
                                                    {{ $optLabel }}{{ $isNextAllowed ? ' →' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="courier_name" class="form-control form-control-sm" placeholder="Ekspedisi (JNE / J&T / SiCepat)" value="{{ $order->courier_name ?: $order->shipping_method }}">
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="tracking_number" class="form-control font-monospace" placeholder="No. Resi Pengiriman" value="{{ $order->tracking_number }}">
                                            <button type="submit" class="btn btn-danger fw-bold" title="Simpan Status & Resi"><i class="bi bi-save"></i></button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.order.invoice', $order->id) }}" class="btn btn-sm btn-outline-dark" target="_blank" title="Cetak Nota / Invoice & Resi">
                                <i class="bi bi-printer me-1"></i>Cetak
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            Tidak ada transaksi ditemukan pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="mt-4 d-flex justify-content-end">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>

{{-- MODAL PREVIEW BUKTI TRANSFER (ZOOM + QUICK VERIFY) --}}
<div class="modal fade" id="proofPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0 rounded-4">
            <div class="modal-header border-bottom py-3">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="proofModalTitle">Bukti Transfer Pembayaran</h6>
                    <small class="text-muted" id="proofModalSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 bg-light">
                <div class="d-flex justify-content-center gap-2 mb-2">
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="zoomProof(-0.25)"><i class="bi bi-zoom-out"></i> Perkecil</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetZoomProof()"><span id="zoomPercentLabel">100%</span></button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="zoomProof(0.25)"><i class="bi bi-zoom-in"></i> Perbesar</button>
                </div>
                <div class="proof-zoom-viewport">
                    <div id="proofLoading" class="py-5 text-white">
                        <div class="spinner-border text-danger" role="status"></div>
                        <div class="small mt-2">Memuat gambar bukti transfer...</div>
                    </div>
                    <img id="proofModalImg" src="" alt="Bukti Transfer" class="d-none rounded shadow">
                </div>
            </div>
            <div class="modal-footer border-top py-2 d-flex flex-wrap justify-content-between gap-2">
                <a id="proofModalDirectLink" href="#" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Penuh
                </a>
                <div class="d-flex gap-2">
                    <form id="proofQuickVerifyForm" action="#" method="POST" class="d-none m-0">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="paid">
                        <button type="submit" class="btn btn-sm btn-success fw-bold">
                            <i class="bi bi-patch-check-fill me-1"></i> Verifikasi Pembayaran (Lunas)
                        </button>
                    </form>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentZoom = 1;

function applyProofZoom() {
    const img = document.getElementById('proofModalImg');
    img.style.transform = `scale(${currentZoom})`;
    document.getElementById('zoomPercentLabel').textContent = Math.round(currentZoom * 100) + '%';
}
function zoomProof(delta) {
    currentZoom = Math.min(3, Math.max(0.5, currentZoom + delta));
    applyProofZoom();
}
function resetZoomProof() {
    currentZoom = 1;
    applyProofZoom();
}

function showProofModal(cfg) {
    currentZoom = 1;
    applyProofZoom();

    document.getElementById('proofModalTitle').textContent = 'Bukti Transfer #' + cfg.orderNumber;
    document.getElementById('proofModalSubtitle').textContent = cfg.customer + ' • ' + cfg.total;

    const img = document.getElementById('proofModalImg');
    const loading = document.getElementById('proofLoading');
    img.classList.add('d-none');
    loading.classList.remove('d-none');
    loading.innerHTML = '<div class="spinner-border text-danger" role="status"></div><div class="small mt-2">Memuat gambar bukti transfer...</div>';

    img.onload = function () {
        loading.classList.add('d-none');
        img.classList.remove('d-none');
    };
    img.onerror = function () {
        img.classList.add('d-none');
        loading.innerHTML = '<div class="alert alert-warning mb-0 small">Gagal memuat gambar bukti transfer. File mungkin belum tersedia.</div>';
    };
    img.src = cfg.url;
    document.getElementById('proofModalDirectLink').href = cfg.url;

    const verifyForm = document.getElementById('proofQuickVerifyForm');
    if (cfg.isPending) {
        verifyForm.action = cfg.verifyUrl;
        verifyForm.classList.remove('d-none');
    } else {
        verifyForm.classList.add('d-none');
    }

    const myModal = new bootstrap.Modal(document.getElementById('proofPreviewModal'));
    myModal.show();
}
</script>
@endpush
